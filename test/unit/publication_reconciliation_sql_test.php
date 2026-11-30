<?php
// Reproduction : insertion MyISAM réussie, contrôle historique de précision
// échoué avant création du registre. Le moteur courant ne recrée pas ce défaut.
// Saison en précision 6, abonnements en précision 0 : structure du défaut.
$bd->query('ALTER TABLE TableSaison MODIFY premierMatch DATETIME(6), MODIFY dernierMatch DATETIME(6)');
$p = planFixture(410);
$c = commandeFixture($p, 'reconciliation-date');
$env = json_decode($c, true);
[$code] = terminerFixture(cliFixture($c, 'insert:joueur-equipe'));
exigerFixture($code === 86, 'Insertion interrompue avant registre');
$o = $bd->query("SELECT * FROM sync_publication_operations WHERE cleIdempotence='reconciliation-date'")->fetch_assoc();
$op = (int)$o['operationId'];
$contexte = json_decode($o['contexteJson'], true);
foreach (['debut','fin'] as $borne)
    exigerFixture(str_ends_with($contexte['periode'][$borne], '.000000'), 'Contexte DATETIME(6) réel : '.$contexte['periode'][$borne]);
$contexteJson = $o['contexteJson'];
$q = $bd->prepare("UPDATE sync_publication_operations SET contexteJson=?,etat='conflit',diagnostic='CREATION_DIVERGENTE:debutAbon' WHERE operationId=?");
$q->bind_param('si', $contexteJson, $op); $q->execute();
$cle = 'joueur-equipe:' . $p['Joueurs'][0]['JoueurId'];
$bd->query("UPDATE sync_publication_sous_operations SET etat='conflit' WHERE operationId=$op AND type='joueur-equipe'");
// Paramètres durables de la tentative historique, précision comprise.
$etapes = $bd->query("SELECT * FROM sync_publication_sous_operations WHERE operationId=$op")->fetch_all(MYSQLI_ASSOC);
foreach ($etapes as $e) {
    $params = json_decode($e['parametresJson'], true);
    if ($e['type'] === 'equipe-ligue') $params[3] = $contexte['periode'];
    elseif ($e['type'] === 'joueur-equipe') $params[4] = $contexte['periode'];
    else continue;
    $json = jsonFixture($params); $hash = strtoupper(hash('sha256', $json));
    $q = $bd->prepare('UPDATE sync_publication_sous_operations SET parametresJson=?,empreinteParametres=? WHERE operationId=? AND cleSousOperation=?');
    $q->bind_param('ssis', $json, $hash, $op, $e['cleSousOperation']); $q->execute();
}
$eq = (int)$bd->query("SELECT legacyId FROM sync_publication_sous_operations WHERE operationId=$op AND type='equipe'")->fetch_row()[0];
$identite = (int)$bd->query("SELECT legacyId FROM sync_publication_sous_operations WHERE operationId=$op AND type='identite'")->fetch_row()[0];
$eqLig = (int)$bd->query("SELECT inscriptionId FROM sync_publication_sous_operations WHERE operationId=$op AND type='equipe-ligue'")->fetch_row()[0];
// Le registre équipe-ligue provient lui aussi des paramètres durables historiques.
$colonnes = ['equipeId'=>$eq,'ligueId'=>1,'permission'=>30,'debutAbon'=>$contexte['periode']['debut'],'finAbon'=>$contexte['periode']['fin']];
$hash = strtoupper(hash('sha256', jsonFixture($colonnes)));
$bd->query("UPDATE sync_publication_cles SET empreinteParametres='$hash' WHERE type='equipe-ligue' AND legacyId=$eqLig");
$ab = (int)$bd->query("SELECT abonJouEq FROM abonJoueurEquipe WHERE joueurId=$identite AND equipeId=$eq")->fetch_row()[0];
$a = ['operateur'=>'Propriétaire test', 'motif'=>'T112 précision dates', 'decision'=>'reconcilier-dates-equivalentes',
    'contexteJson'=>$contexteJson,'sousOperation'=>$cle,'equipeId'=>$eq,'equipeLigueId'=>$eqLig,'identiteId'=>$identite,'abonnementId'=>$ab];
$comptes = [compteFixture('TableJoueur'),compteFixture('abonJoueurEquipe')];
exigerFixture($m->executer($c)[0] === 409, 'Conflit jamais repris automatiquement');
$snapshot = static function () use ($bd, $op): array {
    return [$bd->query("SELECT * FROM sync_publication_operations WHERE operationId=$op")->fetch_all(MYSQLI_ASSOC),
        $bd->query("SELECT * FROM sync_publication_sous_operations WHERE operationId=$op ORDER BY ordinal")->fetch_all(MYSQLI_ASSOC),
        compteFixture('sync_publication_cles'),compteFixture('sync_publication_reconciliations')];
};
foreach (['identite','permission','marqueur','debut','fin','equipe','preuve-appliquee','contexte','plan','decision'] as $cas) {
    $autorisation = $a; $commande = $c;
    $ligne = $bd->query("SELECT * FROM abonJoueurEquipe WHERE abonJouEq=$ab")->fetch_assoc();
    $retablir = null;
    if ($cas === 'identite') $bd->query("UPDATE abonJoueurEquipe SET joueurId=7 WHERE abonJouEq=$ab");
    if ($cas === 'permission') $bd->query("UPDATE abonJoueurEquipe SET permission=29 WHERE abonJouEq=$ab");
    if ($cas === 'marqueur') $bd->query("UPDATE abonJoueurEquipe SET syncCreationPublication=NULL WHERE abonJouEq=$ab");
    if ($cas === 'debut') $bd->query("UPDATE abonJoueurEquipe SET debutAbon='2026-01-01 00:00:01' WHERE abonJouEq=$ab");
    if ($cas === 'fin') $bd->query("UPDATE abonJoueurEquipe SET finAbon='2026-12-31 23:59:58' WHERE abonJouEq=$ab");
    if ($cas === 'equipe') $bd->query("UPDATE abonJoueurEquipe SET equipeId=10 WHERE abonJouEq=$ab");
    if ($cas === 'preuve-appliquee') {
        $bd->query("UPDATE sync_publication_sous_operations SET legacyId=7 WHERE operationId=$op AND type='identite'");
        $retablir = "UPDATE sync_publication_sous_operations SET legacyId=$identite WHERE operationId=$op AND type='identite'";
    }
    if ($cas === 'contexte') $autorisation['contexteJson'] .= ' ';
    if ($cas === 'plan') { $autre = $p; $autre['NomEquipe'] .= ' autre'; $commande = commandeFixture($autre, $env['cleIdempotence']); }
    if ($cas === 'decision') $autorisation['decision'] = 'automatique';
    $avant = $snapshot();
    try { $resultat = $m->reconcilierDates($commande, $autorisation); exigerFixture($resultat[0] === 409, 'Divergence refusée : '.$cas); }
    catch (InvalidArgumentException $e) { exigerFixture($cas === 'decision', 'Décision invalide refusée'); }
    exigerFixture($snapshot() === $avant, 'Refus sans mutation des journaux : '.$cas);
    if ($retablir !== null) $bd->query($retablir);
    $q = $bd->prepare('UPDATE abonJoueurEquipe SET joueurId=?,equipeId=?,permission=?,debutAbon=?,finAbon=?,syncCreationPublication=? WHERE abonJouEq=?');
    $q->bind_param('iiisssi',$ligne['joueurId'],$ligne['equipeId'],$ligne['permission'],$ligne['debutAbon'],$ligne['finAbon'],$ligne['syncCreationPublication'],$ab); $q->execute();
}
$avant = $snapshot();
try {
    $interruption = moteurFixture(static function ($point): void {
        if ($point === 'reconciliation:avant-validation') throw new RuntimeException('PANNE_RECONCILIATION_SIMULEE');
    })->reconcilierDates($c, $a);
    throw new LogicException('Interruption attendue avant COMMIT : '.jsonFixture($interruption));
} catch (RuntimeException $e) {
    exigerFixture($e->getMessage() === 'PANNE_RECONCILIATION_SIMULEE', 'Interruption de validation reproduite : '.$e->getMessage());
}
exigerFixture($snapshot() === $avant, 'Réparation et audit annulés ensemble après interruption');
[$statut,$resultat] = $m->reconcilierDates($c,$a);
exigerFixture($statut === 202, 'Réconciliation autorisée : '.jsonFixture($resultat));
exigerFixture($bd->query("SELECT diagnostic FROM sync_publication_operations WHERE operationId=$op")->fetch_row()[0] === 'CREATION_DIVERGENTE:debutAbon', 'Diagnostic historique conservé');
$audit = json_decode($bd->query("SELECT decisionJson FROM sync_publication_reconciliations WHERE operationId=$op")->fetch_row()[0], true);
exigerFixture($audit['autorisation'] === $a && $audit['sousOperationAvant']['etat'] === 'conflit', 'Décision explicite et état historique journalisés');
[$statut,$recu] = $m->executer($c);
exigerFixture($statut === 200 && $recu['Termine'] && $recu['Joueurs'][0]['InscriptionId'] === $ab, 'Poursuite jusqu’au reçu original');
exigerFixture($m->executer($c) === [200,$recu], 'Reprise idempotente du reçu');
exigerFixture($comptes === [compteFixture('TableJoueur'),compteFixture('abonJoueurEquipe')], 'Aucun doublon identité ou abonnement');
exigerFixture($m->reconcilierDates($c,$a)[0] === 409, 'Réconciliation terminée non réappliquée');
