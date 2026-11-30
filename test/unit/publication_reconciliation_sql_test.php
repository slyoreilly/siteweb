<?php
// Reproduction : insertion MyISAM réussie, contrôle historique de précision
// échoué avant création du registre. Le moteur courant ne recrée pas ce défaut.
// Saison en précision 6, abonnements en précision 0 : structure du défaut.
function verifierReconciliationFixture(bool $equipeExistante, bool $identiteExistante = false, bool $historique = false): void {
global $bd, $m;
$bd->query('ALTER TABLE TableSaison MODIFY premierMatch DATETIME(6), MODIFY dernierMatch DATETIME(6)');
$p = planFixture($historique ? 24450 : ($identiteExistante ? 412 : ($equipeExistante ? 411 : 410)));
$clePublication = 'reconciliation-date';
if ($equipeExistante) {
    if (!$identiteExistante) {
        $bd->query("INSERT INTO Ligue VALUES (105,'Ligue T112')");
        $bd->query("INSERT INTO TableSaison VALUES (667,105,'2026-10-16 08:00:00','2027-10-07 08:00:00')");
        // La ligne Legacy préexiste et ne possède aucun marqueur de création.
        $bd->query("INSERT INTO TableEquipe (equipe_id,nom_equipe,logo,ligue_equipe_ref,ficId,equipeActive) VALUES (1969,'Équipe Legacy T112','historique',105,42,1)");
        $bd->query("INSERT INTO abonEquipeLigue (abonEqLig,equipeId,ligueId,permission,debutAbon,finAbon) VALUES (2352,1969,105,10,'2026-10-16 08:00:00','2027-10-07 08:00:00')");
        $bd->query('ALTER TABLE TableJoueur AUTO_INCREMENT=16085');
        $bd->query('ALTER TABLE abonJoueurEquipe AUTO_INCREMENT=15665');
    }
    $p['Destination'] = ['Instance'=>'fixture-locale','LigueId'=>105,'SaisonId'=>667,'EquipeId'=>1969,'CreerEquipe'=>false];
    $p['NomEquipe'] = 'Équipe Legacy T112';
    $p['CleEquipe'] = 'equipe:'.$p['EquipeId'].':ligue:105:saison:667';
    $clePublication = '76875624-106b-4535-b0ee-8c0c4bce42c2';
    if ($identiteExistante) {
        // Identité explicitement sélectionnée et association antérieure réutilisée
        // dans le préfixe, avant une nouvelle identité portant le conflit cible.
        $bd->query("INSERT INTO TableJoueur (joueur_id,NomJoueur,NumeroJoueur,position,Equipe,nom,prenom,taille,poids,anneeNaissance,villeOrigine,ficIdJoueur,ficIdPortrait,proprio) VALUES (16086,'Identité préexistante','19','C','historique','Legacy','Test',0,0,0,'',95,95,0)");
        $bd->query("INSERT INTO abonJoueurEquipe (abonJouEq,joueurId,equipeId,permission,debutAbon,finAbon) VALUES (15666,16086,1969,12,'2026-01-01','2027-12-31')");
        $precedent = planFixture(413)['Joueurs'][0];
        $precedent['JoueurId'] = uuidFixture(1411);
        $precedent['CreerIdentite'] = false; $precedent['LegacyId'] = 16086;
        $precedent['Numero'] = null; $precedent['Position'] = null;
        array_unshift($p['Joueurs'], $precedent);
        $clePublication .= '-prefixe';
    }
    $p = revisionFixture($p);
}
if ($historique) {
    $p['Version']=PUBLICATION_VERSION_HISTORIQUE;
    $p['Destination']['CreerAbonnementEquipeLigue']=true;
    $p=revisionFixture($p); $clePublication.='-v3';
}
$indexCible = $identiteExistante ? 1 : 0;
$c = commandeFixture($p, $clePublication);
$env = json_decode($c, true);
[$code] = terminerFixture(cliFixture($c, 'insert:joueur-equipe'));
exigerFixture($code === 86, 'Insertion interrompue avant registre');
$o = $bd->query("SELECT * FROM sync_publication_operations WHERE cleIdempotence='$clePublication'")->fetch_assoc();
$op = (int)$o['operationId'];
$contexte = json_decode($o['contexteJson'], true);
foreach (['debut','fin'] as $borne)
    exigerFixture(str_ends_with($contexte['periode'][$borne], '.000000'), 'Contexte DATETIME(6) réel : '.$contexte['periode'][$borne]);
$contexteJson = $o['contexteJson'];
$q = $bd->prepare("UPDATE sync_publication_operations SET contexteJson=?,etat='conflit',diagnostic='CREATION_DIVERGENTE:debutAbon' WHERE operationId=?");
$q->bind_param('si', $contexteJson, $op); $q->execute();
$cle = 'joueur-equipe:' . $p['Joueurs'][$indexCible]['JoueurId'];
$bd->query("UPDATE sync_publication_sous_operations SET etat='conflit' WHERE operationId=$op AND cleSousOperation='$cle'");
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
$cleIdentite = 'identite:'.$p['Joueurs'][$indexCible]['JoueurId'];
$identite = (int)$bd->query("SELECT legacyId FROM sync_publication_sous_operations WHERE operationId=$op AND cleSousOperation='$cleIdentite'")->fetch_row()[0];
$eqLig = (int)$bd->query("SELECT inscriptionId FROM sync_publication_sous_operations WHERE operationId=$op AND type='equipe-ligue'")->fetch_row()[0];
// Le registre équipe-ligue provient lui aussi des paramètres durables historiques.
$colonnes = ['equipeId'=>$eq,'ligueId'=>$p['Destination']['LigueId'],'permission'=>30,'debutAbon'=>$contexte['periode']['debut'],'finAbon'=>$contexte['periode']['fin']];
if ($historique) $colonnes['finAbon']=PUBLICATION_FIN_EQUIPE_LIGUE;
$hash = strtoupper(hash('sha256', jsonFixture($colonnes)));
$bd->query("UPDATE sync_publication_cles SET empreinteParametres='$hash' WHERE type='equipe-ligue' AND legacyId=$eqLig");
$ab = (int)$bd->query("SELECT abonJouEq FROM abonJoueurEquipe WHERE joueurId=$identite AND equipeId=$eq")->fetch_row()[0];
if ($equipeExistante && !$identiteExistante) {
    exigerFixture([$eq,$eqLig,$identite,$ab] === [1969,2352,16085,15665], 'Identifiants du cas réel reproduits');
    exigerFixture($bd->query('SELECT syncCreationPublication FROM TableEquipe WHERE equipe_id=1969')->fetch_row()[0] === null, 'Équipe préexistante sans marqueur');
    exigerFixture($bd->query('SELECT syncCreationPublication FROM abonEquipeLigue WHERE abonEqLig=2352')->fetch_row()[0] === null, 'Association préexistante sans marqueur');
    exigerFixture($bd->query("SELECT preuveJson FROM sync_publication_sous_operations WHERE operationId=$op AND type='equipe'")->fetch_row()[0] === null, 'Preuve équipe NULL normale');
}
$a = ['operateur'=>'Propriétaire test', 'motif'=>'T112 précision dates', 'decision'=>'reconcilier-dates-equivalentes',
    'contexteJson'=>$contexteJson,'sousOperation'=>$cle,'equipeId'=>$eq,'equipeLigueId'=>$eqLig,'identiteId'=>$identite,'abonnementId'=>$ab];
$comptes = [compteFixture('TableEquipe'),compteFixture('abonEquipeLigue'),compteFixture('TableJoueur'),compteFixture('abonJoueurEquipe')];
exigerFixture($m->executer($c)[0] === 409, 'Conflit jamais repris automatiquement');
$snapshot = static function () use ($bd, $op): array {
    return [$bd->query("SELECT * FROM sync_publication_operations WHERE operationId=$op")->fetch_all(MYSQLI_ASSOC),
        $bd->query("SELECT * FROM sync_publication_sous_operations WHERE operationId=$op ORDER BY ordinal")->fetch_all(MYSQLI_ASSOC),
        $bd->query('SELECT * FROM sync_publication_cles ORDER BY marqueur')->fetch_all(MYSQLI_ASSOC),
        $bd->query('SELECT * FROM sync_publication_reconciliations ORDER BY reconciliationId')->fetch_all(MYSQLI_ASSOC),
        $bd->query('SELECT * FROM TableEquipe ORDER BY equipe_id')->fetch_all(MYSQLI_ASSOC),
        $bd->query('SELECT * FROM TableJoueur ORDER BY joueur_id')->fetch_all(MYSQLI_ASSOC),
        $bd->query('SELECT * FROM abonEquipeLigue ORDER BY abonEqLig')->fetch_all(MYSQLI_ASSOC),
        $bd->query('SELECT * FROM abonJoueurEquipe ORDER BY abonJouEq')->fetch_all(MYSQLI_ASSOC)];
};
if ($equipeExistante) {
    foreach (['equipe-journal','registre-equipe','registre-equipe-absent','empreinte-equipe','preuve-association','permission-association','destination-association','periode-association','association-multiple'] as $cas) {
        $retablir = null;
        if ($cas === 'equipe-journal') {
            $bd->query("UPDATE sync_publication_sous_operations SET legacyId=10 WHERE operationId=$op AND type='equipe'");
            $retablir = "UPDATE sync_publication_sous_operations SET legacyId=$eq WHERE operationId=$op AND type='equipe'";
        }
        $registre = $bd->query("SELECT * FROM sync_publication_cles WHERE type='equipe' AND legacyId=$eq")->fetch_assoc();
        if ($cas === 'registre-equipe') {
            $bd->query("UPDATE sync_publication_cles SET legacyId=10 WHERE marqueur='".$registre['marqueur']."'");
            $retablir = "UPDATE sync_publication_cles SET legacyId=$eq WHERE marqueur='".$registre['marqueur']."'";
        }
        if ($cas === 'registre-equipe-absent') {
            $bd->query("UPDATE sync_publication_cles SET marqueur=REPEAT('F',64) WHERE marqueur='".$registre['marqueur']."'");
            $retablir = "UPDATE sync_publication_cles SET marqueur='".$registre['marqueur']."' WHERE marqueur=REPEAT('F',64)";
        }
        if ($cas === 'empreinte-equipe') {
            $bd->query("UPDATE sync_publication_cles SET empreinteParametres=REPEAT('0',64) WHERE marqueur='".$registre['marqueur']."'");
            $retablir = "UPDATE sync_publication_cles SET empreinteParametres='".$registre['empreinteParametres']."' WHERE marqueur='".$registre['marqueur']."'";
        }
        if ($cas === 'preuve-association') {
            $preuveInitiale = $bd->query("SELECT preuveJson FROM sync_publication_sous_operations WHERE operationId=$op AND type='equipe-ligue'")->fetch_row()[0];
            $bd->query("UPDATE sync_publication_sous_operations SET preuveJson=NULL WHERE operationId=$op AND type='equipe-ligue'");
            $retablir = $bd->prepare("UPDATE sync_publication_sous_operations SET preuveJson=? WHERE operationId=$op AND type='equipe-ligue'");
            $retablir->bind_param('s', $preuveInitiale);
        }
        if ($cas === 'permission-association') $bd->query("UPDATE abonEquipeLigue SET permission=11 WHERE abonEqLig=$eqLig");
        if ($cas === 'destination-association') $bd->query("UPDATE abonEquipeLigue SET ligueId=1 WHERE abonEqLig=$eqLig");
        if ($cas === 'periode-association') $bd->query("UPDATE abonEquipeLigue SET finAbon='2027-10-06 08:00:00' WHERE abonEqLig=$eqLig");
        if ($cas === 'association-multiple') $bd->query("INSERT INTO abonEquipeLigue (equipeId,ligueId,permission,debutAbon,finAbon) SELECT equipeId,ligueId,permission,debutAbon,finAbon FROM abonEquipeLigue WHERE abonEqLig=$eqLig");
        $doublon = $cas === 'association-multiple' ? (int)$bd->insert_id : null;
        $avant = $snapshot();
        exigerFixture($m->reconcilierDates($c,$a)[0] === 409, 'Réutilisation divergente refusée : '.$cas);
        exigerFixture($snapshot() === $avant, 'Refus sans aucune mutation : '.$cas);
        if (is_string($retablir)) $bd->query($retablir);
        elseif ($retablir !== null) $retablir->execute();
        if ($doublon !== null) $bd->query("DELETE FROM abonEquipeLigue WHERE abonEqLig=$doublon");
        $bd->query("UPDATE abonEquipeLigue SET permission=10,ligueId=105,debutAbon='2026-10-16 08:00:00',finAbon='2027-10-07 08:00:00' WHERE abonEqLig=$eqLig");
    }
}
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
        $bd->query("UPDATE sync_publication_sous_operations SET legacyId=7 WHERE operationId=$op AND cleSousOperation='$cleIdentite'");
        $retablir = "UPDATE sync_publication_sous_operations SET legacyId=$identite WHERE operationId=$op AND cleSousOperation='$cleIdentite'";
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
$metier = array_slice($snapshot(), 4);
[$statut,$resultat] = $m->reconcilierDates($c,$a);
exigerFixture($statut === 202, 'Réconciliation autorisée : '.jsonFixture($resultat));
exigerFixture(array_slice($snapshot(), 4) === $metier, 'Réconciliation sans mutation des quatre tables métier');
exigerFixture($bd->query("SELECT diagnostic FROM sync_publication_operations WHERE operationId=$op")->fetch_row()[0] === 'CREATION_DIVERGENTE:debutAbon', 'Diagnostic historique conservé');
$audit = json_decode($bd->query("SELECT decisionJson FROM sync_publication_reconciliations WHERE operationId=$op")->fetch_row()[0], true);
exigerFixture($audit['autorisation'] === $a && $audit['sousOperationAvant']['etat'] === 'conflit', 'Décision explicite et état historique journalisés');
[$statut,$recu] = $m->executer($c);
exigerFixture($statut === 200 && $recu['Termine'] && $recu['EquipeId'] === $eq && $recu['Joueurs'][$indexCible]['InscriptionId'] === $ab, 'Poursuite jusqu’au reçu original');
exigerFixture($m->executer($c) === [200,$recu], 'Reprise idempotente du reçu');
exigerFixture($comptes === [compteFixture('TableEquipe'),compteFixture('abonEquipeLigue'),compteFixture('TableJoueur'),compteFixture('abonJoueurEquipe')], 'Aucun doublon équipe, identité ou abonnement');
exigerFixture($m->reconcilierDates($c,$a)[0] === 409, 'Réconciliation terminée non réappliquée');
}
verifierReconciliationFixture(false);
verifierReconciliationFixture(true);
verifierReconciliationFixture(true, true);

verifierReconciliationFixture(false, false, true);
