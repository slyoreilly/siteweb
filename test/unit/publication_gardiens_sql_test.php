<?php
declare(strict_types=1);
require __DIR__ . '/../../api/lib/publication_sportive.php';
mysqli_report(MYSQLI_REPORT_ERROR | MYSQLI_REPORT_STRICT);
$bd = new mysqli('127.0.0.1', 'root', 'fixture-sportive', 'sportif');
$bd->set_charset('utf8mb4');
$bd->query('CREATE DATABASE IF NOT EXISTS recette_presence_gardien');
$bd->select_db('recette_presence_gardien');
function executerScript(mysqli $bd, string $sql): void {
    $bd->multi_query($sql);
    do { if ($r = $bd->store_result()) $r->free(); }
    while ($bd->more_results() && $bd->next_result());
}
if ($bd->query("SHOW TABLES LIKE 'TableMatch'")->num_rows === 0) {
    executerScript($bd, file_get_contents(__DIR__ . '/../sql/publication_sportive_fixture.sql'));
    executerScript($bd, file_get_contents(__DIR__ . '/../../db/2026-12-05_publication_sportive.sql'));
}
// Même requête dans les deux phases : le refus ancien n'a réservé aucun contenu.
$gardien = ['cle'=>'presence-gardien-officielle','action'=>'ajouter_evenement','confirmee'=>true,
    'conventionsNativesConfirmees'=>true,
    'valeurs'=>['code'=>3,'souscode'=>5,'chrono'=>1796260000001,'noSequence'=>0,'joueur_event_ref'=>102,'equipe_event_id'=>71]];
$voisine = ['cle'=>'presence-voisine','action'=>'ajouter_evenement','confirmee'=>true,
    'conventionsNativesConfirmees'=>true,
    'valeurs'=>['code'=>3,'souscode'=>0,'chrono'=>1796260000001,'noSequence'=>0,'joueur_event_ref'=>103,'equipe_event_id'=>83]];
$demande = static fn($operations) => ['version'=>'publication-sportive-v1','matchLegacyId'=>1,'matchIdRef'=>'ref','operations'=>$operations];
$moteur = new PublicationSportive($bd);
$nombre = 0;
function verifierGardien($ok, string $message): void {
    global $nombre;
    $nombre++;
    if (!$ok) throw new RuntimeException($message);
}
$bd->query('DELETE FROM EventType WHERE Code=3 AND Subcode=5');
$bd->query('DELETE FROM EventTypeDetail WHERE Code=3 AND Subcode=5');
$videos = $bd->query('SELECT * FROM Video ORDER BY videoId')->fetch_all(MYSQLI_ASSOC);
$historiques = $bd->query('SELECT * FROM TableEvenement0 WHERE event_id<=3 ORDER BY event_id')->fetch_all(MYSQLI_ASSOC);
$match = $bd->query('SELECT * FROM TableMatch WHERE match_id=1')->fetch_assoc();
$voisinApplique = $moteur->publier($demande([$voisine]))['operations'][0];
verifierGardien($voisinApplique['etat']==='appliquee','Présence voisine appliquée indépendamment');
$recuVoisin = $bd->query("SELECT * FROM sync_publication_sportive WHERE cle='presence-voisine'")->fetch_assoc();
$lot = $demande([$voisine,$gardien]);$lot['selection']=[$gardien['cle']];
$r = $moteur->publier($lot);
verifierGardien($r['operations'][0]['etat']==='ignoree','Succès voisin exclu de la reprise ciblée');
if (($argv[1] ?? '') === '--avant-correction' || getenv('PUBLICATION_GARDIEN_AVANT_CORRECTION') === '1') {
    verifierGardien($r['operations'][1]['motif']==='CODE_SOUSCODE_NON_ATTESTE_PAR_CATALOGUE','Reproduction du refus initial sans catalogue 3/5');
    verifierGardien($r['operations'][1]['contenuReserve']===false,'Refus initial avant réservation');
    verifierGardien($bd->query("SELECT COUNT(*) FROM sync_publication_sportive WHERE cle='presence-gardien-officielle'")->fetch_row()[0]==0,'Aucun journal gardien après refus');
    echo "$nombre vérifications avant correction : refus reproduit, succès voisin conservé\n";
    exit;
}
verifierGardien($r['operations'][1]['etat']==='appliquee','Présence gardien identifiée admise sans catalogue 3/5');
verifierGardien($recuVoisin===$bd->query("SELECT * FROM sync_publication_sportive WHERE cle='presence-voisine'")->fetch_assoc(),'Reçu voisin antérieur inchangé');
$id = (int)$r['operations'][1]['cibleId'];
$ligne = $bd->query("SELECT * FROM TableEvenement0 WHERE event_id=$id")->fetch_assoc();
verifierGardien($id>=1000,'Identifiant canonique du compteur natif');
foreach ($gardien['valeurs'] as $champ=>$valeur) verifierGardien((string)$ligne[$champ]===(string)$valeur,'Fait natif gardien conservé : '.$champ);
verifierGardien($ligne['match_event_id']==='ref','Association au match conservée');
verifierGardien($ligne['publicationSportiveCle']===hash('sha256','1:'.$gardien['cle']),'Marqueur de création conservé');
$avant = $bd->query('SELECT * FROM TableEvenement0 ORDER BY event_id')->fetch_all(MYSQLI_ASSOC);
$journal = $bd->query('SELECT * FROM sync_publication_sportive ORDER BY cle')->fetch_all(MYSQLI_ASSOC);
$rejeu = $moteur->publier($demande([$voisine,$gardien]));
verifierGardien(array_column($rejeu['operations'],'rejouee')===[true,true],'Rejeu exact des deux succès');
verifierGardien($rejeu['operations'][1]['cibleId']===$id,'Identifiant stable au rejeu');
verifierGardien($avant===$bd->query('SELECT * FROM TableEvenement0 ORDER BY event_id')->fetch_all(MYSQLI_ASSOC),'Rejeu sans écriture ni duplication');
verifierGardien($journal===$bd->query('SELECT * FROM sync_publication_sportive ORDER BY cle')->fetch_all(MYSQLI_ASSOC),'Reçus inchangés au rejeu');
foreach ([['joueur_event_ref'=>999],['equipe_event_id'=>999],['souscode'=>6],['code'=>0],['code'=>4]] as $i=>$changement) {
    $invalide=$gardien;$invalide['cle']='gardien-invalide-'.$i;
    $invalide['valeurs']=array_replace($gardien['valeurs'],$changement);
    $refus=$moteur->publier($demande([$invalide]))['operations'][0];
    $motif=$i===0?'IDENTITE_LEGACY_A_CONFIRMER':($i===1?'EQUIPE_HORS_MATCH':'CODE_SOUSCODE_NON_ATTESTE_PAR_CATALOGUE');
    verifierGardien($refus['etat']==='intervention' && $refus['motif']===$motif,'Contrôle conservé : '.$motif);
    verifierGardien($refus['contenuReserve']===false,'Refus sans réservation : '.$i);
}
$invalide=$gardien;$invalide['cle']='gardien-conventions-non-confirmees';unset($invalide['conventionsNativesConfirmees']);
verifierGardien($moteur->publier($demande([$invalide]))['operations'][0]['motif']==='HORODATAGE_SEQUENCE_EQUIVALENCES_A_ARBITRER','Conventions natives toujours requises');
$invalide=$gardien;$invalide['cle']='gardien-non-confirme';$invalide['confirmee']=false;
verifierGardien($moteur->publier($demande([$invalide]))['operations'][0]['motif']==='PROPOSITION_A_CONFIRMER','Confirmation de la proposition toujours requise');
$invalide=$gardien;$invalide['cle']='gardien-chrono-non-natif';$invalide['valeurs']['chrono']='1796260000001';
verifierGardien($moteur->publier($demande([$invalide]))['operations'][0]['motif']==='VALEUR_NATIVE_INVALIDE','Chrono natif entier toujours requis');
$invalide=$gardien;$invalide['cle']='gardien-duree-interdite';$invalide['valeurs']['dureeJeu']=3600;
verifierGardien($moteur->publier($demande([$invalide]))['operations'][0]['motif']==='EVENEMENT_NATIF_INCOMPLET','Aucune durée de jeu introduite');
$modification=['cle'=>'gardien-modification-hors-mandat','action'=>'modifier_evenement','confirmee'=>true,
    'eventId'=>$id,'avant'=>$ligne,'valeurs'=>['souscode'=>5]];
verifierGardien($moteur->publier($demande([$modification]))['operations'][0]['motif']==='CODE_SOUSCODE_NON_ATTESTE_PAR_CATALOGUE','Exception limitée à ajouter_evenement');
$modifie=$gardien;$modifie['valeurs']['joueur_event_ref']=103;
$refus=$moteur->publier($demande([$modifie]))['operations'][0];
verifierGardien($refus['motif']==='CLE_REUTILISEE_AVEC_AUTRE_CONTENU' && $refus['contenuReserve']===true,'Clé appliquée et contenu réservé toujours protégés');
verifierGardien($match===$bd->query('SELECT * FROM TableMatch WHERE match_id=1')->fetch_assoc(),'Aucun changement de gardienDom/Vis ou du match');
verifierGardien($historiques===$bd->query('SELECT * FROM TableEvenement0 WHERE event_id<=3 ORDER BY event_id')->fetch_all(MYSQLI_ASSOC),'Événements historiques et chronos conservés');
verifierGardien($videos===$bd->query('SELECT * FROM Video ORDER BY videoId')->fetch_all(MYSQLI_ASSOC),'Vidéos et associations conservées');
verifierGardien($bd->query('SELECT COUNT(*) FROM EventType WHERE Code=3 AND Subcode=5')->fetch_row()[0]==0
    && $bd->query('SELECT COUNT(*) FROM EventTypeDetail WHERE Code=3 AND Subcode=5')->fetch_row()[0]==0,'Aucun enrichissement implicite du catalogue');
echo "$nombre vérifications présence gardien sans catalogue 3/5 : OK\n";
