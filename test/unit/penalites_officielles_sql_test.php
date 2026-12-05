<?php
declare(strict_types=1);
require __DIR__ . '/../../api/lib/publication_sportive.php';
require __DIR__ . '/../../api/lib/matchs_lecture_sportive.php';
require __DIR__ . '/../../api/lib/migration_publication_sportive.php';
mysqli_report(MYSQLI_REPORT_ERROR | MYSQLI_REPORT_STRICT);
$bd = new mysqli('127.0.0.1', 'root', 'fixture-sportive', 'sportif');
$bd->set_charset('utf8mb4');
$total = 0;
function controler($condition, string $message): void {
    global $total;
    $total++;
    if (!$condition) throw new RuntimeException($message);
}
function scriptSql(mysqli $bd, string $sql): void {
    $bd->multi_query($sql);
    do { if ($resultat = $bd->store_result()) $resultat->free(); }
    while ($bd->more_results() && $bd->next_result());
}
// Base propre créée uniquement dans le serveur jetable du lanceur.
scriptSql($bd, 'CREATE DATABASE recette_sportive; USE recette_sportive;
CREATE TABLE TableMatch (match_id INT PRIMARY KEY, matchId VARCHAR(100), matchIdRef VARCHAR(100), eq_dom INT, eq_vis INT,
 date DATETIME, dateFin DATETIME, ligueRef INT, arenaId INT, score_dom INT, score_vis INT, statut VARCHAR(16),
 alignementDom TEXT, alignementVis TEXT, gardienDom INT, gardienVis INT) ENGINE=MyISAM;
CREATE TABLE TableEvenement0 (event_id INT AUTO_INCREMENT PRIMARY KEY, match_event_id VARCHAR(100),
 equipe_event_id INT, joueur_event_ref INT, chrono BIGINT, code INT, souscode INT, noSequence INT) ENGINE=MyISAM;
CREATE TABLE TableJoueur (joueur_id INT PRIMARY KEY, NomJoueur VARCHAR(100), NumeroJoueur VARCHAR(10), position VARCHAR(10)) ENGINE=MyISAM;
CREATE TABLE EventType (Code INT, Subcode INT) ENGINE=MyISAM;
CREATE TABLE EventTypeDetail (Code INT, Subcode INT) ENGINE=MyISAM;
CREATE TABLE TableEquipe (equipe_id INT PRIMARY KEY, nom_equipe VARCHAR(100));
CREATE TABLE Ligue (ID_Ligue INT PRIMARY KEY, Nom_Ligue VARCHAR(100), sportId INT);
INSERT INTO Ligue VALUES (19,\'Hockey recette\',1);
CREATE TABLE TableArena (arenaId INT PRIMARY KEY, nomArena VARCHAR(100), nomGlace VARCHAR(100));
CREATE TABLE Video (videoId INT PRIMARY KEY, reference INT, type INT, nomMatch VARCHAR(100), emplacement VARCHAR(100), nomFichier VARCHAR(100)) ENGINE=MyISAM;
INSERT INTO EventType VALUES (0,49),(1,49),(3,0),(3,5);');
$demande = json_decode(file_get_contents(__DIR__ . '/../sql/recette_sportive_backend_44.json'), true, 64, JSON_THROW_ON_ERROR);
$natif = $demande['operations'][0]['avant'];
$colonnes = array_column($bd->query('SHOW COLUMNS FROM TableMatch')->fetch_all(MYSQLI_ASSOC), 'Field');
$requete = $bd->prepare('INSERT INTO TableMatch (`' . implode('`,`', $colonnes) . '`) VALUES (' . implode(',', array_fill(0, count($colonnes), '?')) . ')');
$valeurs = array_map(fn($c) => $natif[$c], $colonnes);
$requete->bind_param(str_repeat('s', count($valeurs)), ...$valeurs);
$requete->execute();
for ($id = 101; $id <= 129; $id++) $bd->query("INSERT INTO TableJoueur VALUES ($id,'Joueur recette','$id','A')");
$butsAvant = [];
foreach ($demande['operations'] as $operation) {
    if ($operation['action'] !== 'modifier_evenement') continue;
    $but = $operation['avant'];
    $butsAvant[] = $but;
    $colonnes = array_keys($but);
    $q = $bd->prepare('INSERT INTO TableEvenement0 (`' . implode('`,`', $colonnes) . '`) VALUES (' . implode(',', array_fill(0, count($colonnes), '?')) . ')');
    $v = array_values($but); $q->bind_param(str_repeat('s', count($v)), ...$v); $q->execute();
    $id = $but['event_id'];
    $bd->query("INSERT INTO Video VALUES ($id,$id,0,'ref-distincte',NULL,'but-$id.mp4')");
}
scriptSql($bd, file_get_contents(__DIR__ . '/../../db/2026-12-05_publication_sportive.sql'));
// La relecture doit aussi conserver un marqueur réel non NULL, jamais le compléter arbitrairement.
$marqueurBut=hash('sha256','but-publication-precedente');
$bd->query("UPDATE TableEvenement0 SET publicationSportiveCle='$marqueurBut' WHERE event_id=1");
$moteur = new PublicationSportive($bd);
$r = $moteur->publier($demande);
// La simulation Backend n'inclut pas la colonne nullable ajoutée par la migration v1.
controler(count(array_filter($r['operations'], fn($r) => $r['etat'] === 'appliquee')) === 38, 'Payload simulé : 38/44, six préconditions incomplètes');
controler(count(array_filter($r['operations'], fn($r) => $r['motif'] === 'PRECONDITION_NATIVE_INCOMPLETE')) === 6, 'Écart exact de la simulation : six buts');
controler(count(array_filter($r['operations'],fn($r)=>($r['contenuReserve'] ?? null) === false)) === 6, 'Six refus certifiés avant réservation du contenu');
controler($bd->query("SELECT COUNT(*) FROM sync_publication_sportive WHERE etat='preparee'")->fetch_row()[0]==0, 'Six refus sans plan préparé ni réservation');
foreach ($demande['operations'] as &$operation) {
    if ($operation['action'] === 'modifier_evenement') {
        // Relecture réelle exigée par v1, sans inventer la précondition manquante.
        $operation['avant'] = $bd->query('SELECT * FROM TableEvenement0 WHERE event_id=' . (int)$operation['eventId'])->fetch_assoc();
    }
}
unset($operation);
$videos = $bd->query('SELECT * FROM Video ORDER BY videoId')->fetch_all(MYSQLI_ASSOC);
$r = $moteur->publier($demande);
controler(count(array_filter($r['operations'], fn($r) => $r['etat'] === 'appliquee')) === 44, '44/44 après relecture native des six préconditions');
controler($bd->query('SELECT publicationSportiveCle FROM TableEvenement0 WHERE event_id=1')->fetch_row()[0]===$marqueurBut, 'Marqueur non NULL relu et conservé');
$compte = $bd->query('SELECT COUNT(*) FROM TableEvenement0')->fetch_row()[0];
$rejeu = $moteur->publier($demande);
controler(array_column($rejeu['operations'], 'rejouee') === array_fill(0,44,true), '44 reçus rejoués');
controler($compte === $bd->query('SELECT COUNT(*) FROM TableEvenement0')->fetch_row()[0], 'Aucun doublon');
controler($bd->query('SELECT COUNT(*) FROM TableEvenement0 WHERE code=3')->fetch_row()[0] == 29, '29 présences');
controler($bd->query('SELECT COUNT(*) FROM TableEvenement0 WHERE code=1')->fetch_row()[0] == 5, 'Cinq assistances');
foreach ($demande['operations'] as $operation) {
    if ($operation['action'] !== 'modifier_evenement') continue;
    $but = $bd->query('SELECT * FROM TableEvenement0 WHERE event_id=' . (int)$operation['eventId'])->fetch_assoc();
    controler((int)$but['joueur_event_ref'] === $operation['valeurs']['joueur_event_ref'], 'Buteur corrigé');
    foreach (['event_id','chrono','noSequence','match_event_id'] as $champ) controler((string)$but[$champ] === (string)$operation['avant'][$champ], 'Capture du but intacte : ' . $champ);
}

controler(!PenalitesOfficielles::disponibles($bd), 'Schéma v1 avant migration normale v2');
MigrationPublicationSportive::installer($bd);
MigrationPublicationSportive::installer($bd);
controler(PenalitesOfficielles::disponibles($bd), 'Migration répétable et disponibilité normale');
$officielles = [];
foreach (['A53','A61','A80','A52','A44'] as $i => $code) {
    $officielles[] = ['cle'=>'recette:officielle:'.$i,'action'=>'ajouter_penalite_officielle','confirmee'=>true,
        'valeurs'=>['joueur_event_ref'=>in_array($i,[1,4],true)?119:103,'equipe_event_id'=>in_array($i,[1,4],true)?83:71,'categorieOfficielle'=>'MINEURE',
            'codeOfficiel'=>$code,'periodeOfficielle'=>'1','tempsOfficiel'=>'07:00'],
        'source'=>['type'=>'feuille_acroform_confirmee','matchBackendId'=>'00000000-0000-0000-0000-000000000001',
            'empreinteOfficielle'=>str_repeat('a',64),'ligne'=>(string)($i+1)]];
}
$lot = ['version'=>'publication-sportive-v1','matchLegacyId'=>24116,'matchIdRef'=>'ref-distincte','operations'=>$officielles];
controler($moteur->publier($lot)['operations'][0]['motif'] === 'CONVENTION_PENALITE_NON_CAPTUREE_REQUISE', 'v1 refuse les faits sans capture');
$lot['version'] = 'publication-sportive-v2';
controler($moteur->publier($lot)['operations'][0]['motif'] === 'CORRESPONDANCE_OFFICIELLE_NON_ATTESTEE:A53', 'Catalogue natif absent : refus précis');
// Motifs réellement utilisés par les producteurs Legacy, sans correspondance inventée.
foreach ([1,3,4,10,27] as $sc) $bd->query("INSERT INTO EventTypeDetail VALUES (4,$sc)");
controler(array_column(PenalitesOfficielles::motifsDisponibles($bd,$natif),'souscode','codeOfficiel') ===
    ['A44'=>4,'A52'=>1,'A53'=>10,'A61'=>3,'A80'=>27], 'Catalogue HQ livré avec ses cinq projections Legacy');
$lot['selection'] = [];
controler(array_column($moteur->publier($lot)['operations'],'etat') === array_fill(0,5,'ignoree'), 'Sélection vide sans écriture');
unset($lot['selection']);
$panne = new PublicationSportive($bd, static function($point,$cle) { if ($point === 'apres-ecriture' && $cle === 'recette:officielle:0') throw new RuntimeException('PANNE_FIXTURE'); });
controler($panne->publier($lot)['operations'][0]['etat'] === 'echouee', 'Panne après insertion officielle');
$r = $moteur->publier($lot);
controler(array_column($r['operations'],'etat') === array_fill(0,5,'appliquee'), 'Cinq faits appliqués après reprise');
controler(array_column($r['operations'],'typeCible') === array_fill(0,5,'penalite_officielle'), 'IDs distincts des captures');
controler(array_column($moteur->publier($lot)['operations'],'rejouee') === array_fill(0,5,true), 'Cinq reçus sans doublon');
$bd->query('START TRANSACTION READ ONLY');
$lecture = consulterMatchSportif($bd, 24116);
$bd->rollback();
controler(array_column($lecture['penalitesOfficielles'],'codeOfficiel') === ['A53','A61','A80','A52','A44'], 'Codes exacts relus par la lecture réelle');
foreach ($lecture['penalitesOfficielles'] as $fait) {
    controler($fait['natureHorodatage'] === 'sans_capture' && !isset($fait['chrono']) && $fait['noSequence'] == 0, 'Aucun faux instant de capture');
    controler($fait['periodeOfficielle'] === '1' && $fait['tempsOfficiel'] === '07:00' && $fait['categorieOfficielle'] === 'MINEURE', 'Faits sans perte');
    controler($fait['source'] === $officielles[0]['source'] || in_array($fait['source'],array_column($officielles,'source'),true), 'Provenance intacte');
}
controler($compte === $bd->query('SELECT COUNT(*) FROM TableEvenement0')->fetch_row()[0], 'Aucun événement de capture ajouté par v2');
controler($videos === $bd->query('SELECT * FROM Video ORDER BY videoId')->fetch_all(MYSQLI_ASSOC), 'Vidéos des six buts intactes');
$invalide = $officielles[0]; $invalide['cle'] = 'source-invalide'; unset($invalide['source']);
$lot['operations'] = [$invalide];
controler($moteur->publier($lot)['operations'][0]['motif'] === 'PROVENANCE_OFFICIELLE_INVALIDE', 'Source obligatoire');
$invalide = $officielles[0]; $invalide['valeurs']['chrono'] = 0; $invalide['cle'] = 'faux-chrono';
$lot['operations'] = [$invalide];
controler($moteur->publier($lot)['operations'][0]['motif'] === 'FAITS_OFFICIELS_INCOMPLETS', 'Ancrage synthétique client interdit');
$invalide = $officielles[0]; $invalide['source']['ligne'] = '99';
$lot['operations'] = [$invalide];
controler($moteur->publier($lot)['operations'][0]['motif'] === 'CLE_REUTILISEE_AVEC_AUTRE_CONTENU', 'Source immuable après publication');
$bd->query('DELETE FROM EventTypeDetail WHERE Code=4 AND Subcode=10');
controler($moteur->publier(['version'=>'publication-sportive-v2','matchLegacyId'=>24116,'matchIdRef'=>'ref-distincte',
    'operations'=>[$officielles[0]]])['operations'][0]['rejouee'], 'Reçu durable après retrait du catalogue');
$invalide = $officielles[0]; $invalide['cle'] = 'code-retire'; $lot['operations'] = [$invalide];
controler($moteur->publier($lot)['operations'][0]['motif'] === 'CORRESPONDANCE_OFFICIELLE_NON_ATTESTEE:A53', 'Nouvelle création refusée pour code retiré');
$avantInsertion = $officielles[1]; $avantInsertion['cle'] = 'panne-avant-insert'; $lot['operations'] = [$avantInsertion];
$panne = new PublicationSportive($bd, static function($point,$cle) { if ($point === 'avant-ecriture' && $cle === 'panne-avant-insert') throw new RuntimeException('PANNE_FIXTURE'); });
controler($panne->publier($lot)['operations'][0]['etat'] === 'echouee', 'Plan réservé avant insertion officielle');
$contenuModifie=$lot;$contenuModifie['operations'][0]['source']['ligne']='99';
$refusReserve=$moteur->publier($contenuModifie)['operations'][0];
controler($refusReserve['motif']==='CLE_REUTILISEE_AVEC_AUTRE_CONTENU' && $refusReserve['contenuReserve']===true, 'Contenu réservé non régénérable même après panne');
$bd->query('DELETE FROM EventTypeDetail WHERE Code=4 AND Subcode=3');
controler($moteur->publier($lot)['operations'][0]['etat'] === 'appliquee', 'Reprise du plan durable même après changement de catalogue');
$bd->query('INSERT INTO EventTypeDetail VALUES (4,10),(4,3)');
$bd->query('UPDATE Ligue SET sportId=2 WHERE ID_Ligue=19');
$lot['operations'][0]['cle'] = 'sport-incompatible';
controler($moteur->publier($lot)['operations'][0]['motif'] === 'SPORT_PENALITE_OFFICIELLE_NON_PRIS_EN_CHARGE', 'Aucune correspondance hockey appliquée au baseball');
$bd->query('UPDATE Ligue SET sportId=1 WHERE ID_Ligue=19');
$bd->query("UPDATE TableMatch SET date='2027-12-02 19:50:00' WHERE match_id=24116");
controler($moteur->publier($lot)['operations'][0]['motif'] === 'CATALOGUE_HQ_NON_PRIS_EN_CHARGE', 'Aucune extrapolation du catalogue à une autre édition');
$bd->query("UPDATE TableMatch SET date='2026-12-02 19:50:00' WHERE match_id=24116");

// Recette complète sur un second match vierge : 49 opérations dans un même lot.
$bd->query("INSERT INTO TableMatch SELECT 24117,matchId,'recette49',eq_dom,eq_vis,date,dateFin,ligueRef,arenaId,score_dom,score_vis,statut,'[]','[]',NULL,NULL FROM TableMatch WHERE match_id=24116");
foreach ($butsAvant as $but) {
    $id = (int)$but['event_id'] + 2000;
    $q=$bd->prepare("INSERT INTO TableEvenement0 (event_id,match_event_id,equipe_event_id,joueur_event_ref,chrono,code,souscode,noSequence) VALUES (?,'recette49',?,?,?,0,49,?)");
    $v=[$id,$but['equipe_event_id'],$but['joueur_event_ref'],$but['chrono'],$but['noSequence']];
    $q->bind_param('sssss',...$v);$q->execute();
    $bd->query("INSERT INTO Video VALUES ($id,$id,0,'recette49',NULL,'but-$id.mp4')");
}
$complet = $demande;
$complet['version']='publication-sportive-v2';$complet['matchLegacyId']=24117;$complet['matchIdRef']='recette49';
foreach ($complet['operations'] as &$operation) {
    $operation['cle']='recette49:'.$operation['cle'];
    if ($operation['action']==='modifier_match') $operation['avant']=$bd->query('SELECT * FROM TableMatch WHERE match_id=24117')->fetch_assoc();
    if (isset($operation['eventId'])) {
        $operation['eventId']+=2000;
        $operation['avant']=$bd->query('SELECT * FROM TableEvenement0 WHERE event_id='.(int)$operation['eventId'])->fetch_assoc();
    }
    if (isset($operation['butId'])) $operation['butId']+=2000;
}
unset($operation);
foreach ($officielles as $operation) { $operation['cle']='recette49:'.$operation['cle'];$complet['operations'][]=$operation; }
$complet['selection']=array_column($complet['operations'],'cle');
$videosAvant=$bd->query("SELECT * FROM Video WHERE nomMatch='recette49' ORDER BY videoId")->fetch_all(MYSQLI_ASSOC);
$r=$moteur->publier($complet);
controler(count($r['operations'])===49 && array_column($r['operations'],'etat')===array_fill(0,49,'appliquee'), '49/49 appliquées ensemble sur match vierge');
controler(array_column($r['operations'],'rejouee')===array_fill(0,49,false), 'Première application réelle des 49 corrections');
controler(array_column($moteur->publier($complet)['operations'],'rejouee')===array_fill(0,49,true), '49/49 rejouées sans réécriture');
controler($bd->query("SELECT COUNT(*) FROM TableEvenement0 WHERE match_event_id='recette49' AND code=3")->fetch_row()[0]==29, 'Recette complète : 29 présences');
controler($bd->query("SELECT COUNT(*) FROM TableEvenement0 WHERE match_event_id='recette49' AND code=1")->fetch_row()[0]==5, 'Recette complète : cinq assistances');
$bd->query('START TRANSACTION READ ONLY');$lecture=consulterMatchSportif($bd,24117);$bd->rollback();
controler(array_column($lecture['penalitesOfficielles'],'souscode')==[10,3,27,1,4], 'Souscodes Legacy réels relus sans perte des faits HQ');
controler(array_column($lecture['penalitesOfficielles'],'codeOfficiel')===['A53','A61','A80','A52','A44'], 'Cinq codes HQ exacts après application collective');
controler($videosAvant===$bd->query("SELECT * FROM Video WHERE nomMatch='recette49' ORDER BY videoId")->fetch_all(MYSQLI_ASSOC), 'Six vidéos inchangées dans la recette collective');
foreach ($complet['operations'] as $operation) {
    if ($operation['action']!=='modifier_evenement') continue;
    $actuel=$bd->query('SELECT * FROM TableEvenement0 WHERE event_id='.(int)$operation['eventId'])->fetch_assoc();
    foreach (['event_id','chrono','noSequence','match_event_id'] as $champ) controler((string)$actuel[$champ]===(string)$operation['avant'][$champ], 'Capture du but préservée dans la recette collective');
}

// Installation complète depuis le schéma historique, répétition et protection des données.
$bd->query('CREATE DATABASE migration_vierge');$bd->select_db('migration_vierge');
$bd->query('CREATE TABLE TableEvenement0 (event_id INT AUTO_INCREMENT PRIMARY KEY, chrono BIGINT) ENGINE=MyISAM');
$bd->query('INSERT INTO TableEvenement0 (chrono) VALUES (1796260000001)');
MigrationPublicationSportive::installer($bd);MigrationPublicationSportive::installer($bd);
controler(PenalitesOfficielles::disponibles($bd), 'Migration normale complète v1 et v2 sur schéma historique');
controler($bd->query('SELECT chrono FROM TableEvenement0 WHERE event_id=1')->fetch_row()[0]=='1796260000001', 'Données historiques préservées pendant migration');
$bd->query('ALTER TABLE sync_penalites_officielles DROP INDEX uq_creation');
controler(!PenalitesOfficielles::disponibles($bd), 'Schéma sans unicité non annoncé comme disponible');
try { MigrationPublicationSportive::installer($bd); controler(false,'Schéma incomplet refusé'); }
catch (RuntimeException $e) { controler($e->getMessage()==='INDEX_MIGRATION_INCOMPATIBLE:sync_penalites_officielles:uq_creation','Une table préexistante sans unicité ne valide pas la migration'); }

echo "$total vérifications recette Backend et pénalités officielles : OK (correspondances HQ/Legacy livrées)\n";
