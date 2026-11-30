<?php
declare(strict_types=1);
// Chargé par la suite SQL isolée ; mêmes verrous, journaux et marqueurs réels.
foreach ([['2020-01-01','2020-09-01','2020-06-01','2020-12-31'],
    ['2030-03-01','2030-09-01','2030-01-01','2030-12-31']] as [$a,$b,$c,$d]) {
    $couverture=publicationCouvertureAbonnement(['debut'=>$a,'fin'=>$b],['debut'=>$c,'fin'=>$d]);
    exigerFixture($couverture===['debut'=>publicationDateAbonnement(min($a,$c)),'fin'=>publicationDateAbonnement(max($b,$d))],'Passé ou futur : invariant indépendant de maintenant');
}
try {
    publicationCouvertureAbonnement(['debut'=>'2024-01-01','fin'=>'2024-12-31'],['debut'=>'2026-01-01','fin'=>'2026-12-31']);
    exigerFixture(false,'Fusion disjointe acceptée');
} catch (PublicationConflit $e) { exigerFixture($e->getMessage()==='PERIODES_DISJOINTES','Fusion disjointe refusée'); }
exigerFixture(publicationCouvertureAbonnement(['debut'=>'2026-01-01','fin'=>'2026-06-01'],['debut'=>'2026-06-01','fin'=>'2026-12-31'])['fin']==='2026-12-31 00:00:00','Bornes inclusives au point commun');
exigerFixture(!publicationValeurCreationEgale('debutAbon','2026-01-02 00:00:00','2026-01-01'),'Date réellement divergente refusée');

foreach ([
    ['2025-10-01 00:00:00','2026-12-31 23:59:59','2025-10-01 00:00:00','2026-12-31 23:59:59'],
    ['2026-01-01 00:00:00','2027-03-01 00:00:00','2026-01-01 00:00:00','2027-03-01 00:00:00'],
    ['2026-03-01 00:00:00','2026-09-01 00:00:00','2026-01-01 00:00:00','2026-12-31 23:59:59'],
    ['2025-01-01 00:00:00','2027-01-01 00:00:00','2025-01-01 00:00:00','2027-01-01 00:00:00'],
] as $i => [$debut,$fin,$debutAttendu,$finAttendue]) {
    $p=planFixture(200+$i); $cle='monotone-initiale-'.$i;
    [$s,$recu]=$m->executer(commandeFixture($p,$cle));
    exigerFixture($s===200,'Préparer abonnement monotone');
    $ab=$recu['Joueurs'][0]['InscriptionId'];
    $bd->query("UPDATE abonJoueurEquipe SET debutAbon='$debut',finAbon='$fin',permission=10 WHERE abonJouEq=$ab");
    $p=revisionFixture($p); $c=commandeFixture($p,'monotone-'.$i);
    $nombre=compteFixture('abonJoueurEquipe');
    if ($i===2) exigerFixture(terminerFixture(cliFixture($c,'update:joueur-equipe'))[0]===86,'Interruption après extension MyISAM');
    [$s,$r]=$m->executer($c);
    exigerFixture($s===200,'Publication monotone '.jsonFixture($r));
    exigerFixture($bd->query("SELECT debutAbon,finAbon,permission FROM abonJoueurEquipe WHERE abonJouEq=$ab")->fetch_row()===[$debutAttendu,$finAttendue,'10'],'Couverture élargie ou conservée, permission conservée');
    exigerFixture($m->executer($c)===[200,$r] && compteFixture('abonJoueurEquipe')===$nombre,'Répétition sans doublon');
}

// L'extension équipe-ligue conserve elle aussi le début et la permission.
$p=planFixture(205); [$s,$r]=$m->executer(commandeFixture($p,'ligue-initiale'));
exigerFixture($s===200,'Préparer extension équipe-ligue');
$eq=$r['EquipeId'];
$bd->query("UPDATE abonEquipeLigue SET debutAbon='2025-01-01',finAbon='2026-06-01',permission=10 WHERE equipeId=$eq");
$p=revisionFixture($p);
exigerFixture($m->executer(commandeFixture($p,'ligue-extension'))[0]===200,'Extension équipe-ligue acceptée');
exigerFixture($bd->query("SELECT debutAbon,finAbon,permission FROM abonEquipeLigue WHERE equipeId=$eq")->fetch_row()===['2025-01-01 00:00:00','2026-12-31 23:59:59','10'],'Équipe-ligue : historique et permission conservés');

// Deux périodes disjointes restent deux lignes, sans combler le vide historique.
$p=planFixture(210); [$s,$r]=$m->executer(commandeFixture($p,'disjointe-initiale'));
exigerFixture($s===200,'Préparer période disjointe');
$id=$r['Joueurs'][0]['LegacyId']; $eq=$r['EquipeId'];
$bd->query("INSERT INTO abonJoueurEquipe (joueurId,equipeId,permission,debutAbon,finAbon) VALUES ($id,$eq,10,'2024-01-01','2024-12-31')");
$historique=$bd->query("SELECT * FROM abonJoueurEquipe WHERE joueurId=$id ORDER BY abonJouEq")->fetch_all(MYSQLI_ASSOC);
$p=revisionFixture($p);
exigerFixture($m->executer(commandeFixture($p,'disjointe-preservee'))[0]===200,'Période distincte ignorée');
exigerFixture($historique===$bd->query("SELECT * FROM abonJoueurEquipe WHERE joueurId=$id ORDER BY abonJouEq")->fetch_all(MYSQLI_ASSOC),'Aucune fusion disjointe');

// Un diagnostic durable n'est jamais débloqué par le correctif.
$p=planFixture(211); $c=commandeFixture($p,'conflit-durable-date');
terminerFixture(cliFixture($c,'insert:joueur-equipe'));
$operation=$bd->query("SELECT operationId FROM sync_publication_operations WHERE cleIdempotence='conflit-durable-date'")->fetch_row()[0];
$bd->query("UPDATE sync_publication_operations SET etat='conflit',diagnostic='CREATION_DIVERGENTE:debutAbon' WHERE operationId=$operation");
$bd->query("UPDATE sync_publication_sous_operations SET etat='conflit' WHERE operationId=$operation AND type='joueur-equipe'");
$nombre=compteFixture('TableJoueur');
exigerFixture($m->executer($c)[0]===409 && compteFixture('TableJoueur')===$nombre,'Conflit durable : identité survivante jamais recréée');
exigerFixture($bd->query("SELECT diagnostic FROM sync_publication_operations WHERE operationId=$operation")->fetch_row()[0]==='CREATION_DIVERGENTE:debutAbon','Diagnostic historique conservé');

// Reproduction du défaut DATE -> DATETIME : création et reprise après INSERT.
$bd->query('ALTER TABLE TableSaison MODIFY premierMatch DATE, MODIFY dernierMatch DATE');
try {
    foreach ([null,'insert:joueur-equipe'] as $i=>$point) {
        $p=planFixture(220+$i); $c=commandeFixture($p,'date-seule-'.$i);
        if ($point!==null) exigerFixture(terminerFixture(cliFixture($c,$point))[0]===86,'Arrêt avec date seule insérée');
        $nombre=compteFixture('TableJoueur');
        [$s,$r]=$m->executer($c);
        exigerFixture($s===200,'DATE et DATETIME équivalents acceptés '.jsonFixture($r));
        if ($point!==null) exigerFixture(compteFixture('TableJoueur')===$nombre,'Identité créée avant arrêt réutilisée');
        $ab=$r['Joueurs'][0]['InscriptionId'];
        exigerFixture($bd->query("SELECT debutAbon FROM abonJoueurEquipe WHERE abonJouEq=$ab")->fetch_row()[0]==='2026-01-01 00:00:00','Minuit SQL attendu');
        exigerFixture($bd->query("SELECT debutAbon FROM abonJoueurEquipe WHERE abonJouEq=$ab")->fetch_row()[0] !== '2026-01-01','Ancienne comparaison stricte reproduit la divergence de format');
        exigerFixture($m->executer($c)===[200,$r],'DATE : reçu idempotent');
    }
} finally {
    $bd->query('ALTER TABLE TableSaison MODIFY premierMatch DATETIME, MODIFY dernierMatch DATETIME');
    $bd->query("UPDATE TableSaison SET dernierMatch='2026-12-31 23:59:59'");
}
