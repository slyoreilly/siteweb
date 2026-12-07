<?php
declare(strict_types=1);
require __DIR__ . '/../../api/lib/publication_sportive.php';
mysqli_report(MYSQLI_REPORT_ERROR | MYSQLI_REPORT_STRICT);
$bd = new mysqli('127.0.0.1', 'root', 'fixture-sportive', 'sportif');
$bd->set_charset('utf8mb4');
$nombre = 0;
function verifier($ok, $message): void {
    global $nombre;
    $nombre++;
    if (!$ok) throw new RuntimeException($message);
}
function ligne($table, $id): array {
    global $bd;
    $pk = $table === 'TableMatch' ? 'match_id' : 'event_id';
    return $bd->query("SELECT * FROM $table WHERE $pk=$id")->fetch_assoc();
}
function demande($ops, $selection = null): array {
    $d = ['version'=>'publication-sportive-v1', 'matchLegacyId'=>1, 'matchIdRef'=>'ref', 'operations'=>$ops];
    if ($selection !== null) $d['selection']=$selection;
    return $d;
}
function modification($cle, $id, $valeurs): array {
    return ['cle'=>$cle, 'confirmee'=>true, 'action'=>'modifier_evenement', 'eventId'=>$id,
        'avant'=>ligne('TableEvenement0', $id), 'valeurs'=>$valeurs];
}
function etats($r): array { return array_column($r['operations'], 'etat', 'cle'); }
$moteur = new PublicationSportive($bd);
$videos = $bd->query('SELECT * FROM Video ORDER BY videoId')->fetch_all(MYSQLI_ASSOC);
$chrono = ligne('TableEvenement0',1)['chrono'];
$buteur = modification('buteur',1,['joueur_event_ref'=>102]);
$penalite = modification('penalite',3,['joueur_event_ref'=>102, 'souscode'=>9]);
$score = ['cle'=>'score','action'=>'modifier_match','confirmee'=>true,'avant'=>ligne('TableMatch',1),
    'valeurs'=>['score_dom'=>5,'score_vis'=>2,'alignementDom'=>'[101,102]','gardienDom'=>101]];
$passe = ['cle'=>'passe','action'=>'ajouter_assistance','confirmee'=>true,'butId'=>1,'valeurs'=>['joueur_event_ref'=>101]];
$retrait = ['cle'=>'retrait','action'=>'retirer_evenement','confirmee'=>true,'eventId'=>2,'avant'=>ligne('TableEvenement0',2)];
$ops=[$buteur,$penalite,$score,$passe,$retrait];
$r=$moteur->publier(demande($ops));
verifier(count(array_filter(etats($r),fn($e)=>$e==='appliquee'))===5,'Application complète');
verifier(ligne('TableEvenement0',1)['joueur_event_ref']==102,'Buteur corrigé');
verifier(ligne('TableEvenement0',2)['code']==15,'Retrait sans suppression');
$idPasse=$r['operations'][3]['cibleId'];
verifier($idPasse>=1000,'Compteur AUTO_INCREMENT canonique respecté malgré IDs historiques supprimés');
$a=ligne('TableEvenement0',$idPasse); $b=ligne('TableEvenement0',1);
foreach (['chrono','noSequence','souscode','equipe_event_id'] as $c) verifier($a[$c]===$b[$c],'Conventions assistance '.$c);
verifier(ligne('TableEvenement0',1)['chrono']===$chrono,'Chrono capture conservé');
verifier($videos===$bd->query('SELECT * FROM Video ORDER BY videoId')->fetch_all(MYSQLI_ASSOC),'Toutes associations vidéo conservées');
verifier($bd->query('SELECT COUNT(*) FROM TableEvenement0')->fetch_row()[0]==4,'Une seule assistance');
$r2=$moteur->publier(demande($ops));
verifier(array_column($r2['operations'],'rejouee')===[true,true,true,true,true],'Reçu idempotent complet');
verifier($bd->query('SELECT COUNT(*) FROM TableEvenement0')->fetch_row()[0]==4,'Pas de doublon au rejeu');

$x=modification('selection-a',1,['joueur_event_ref'=>101]);
$y=modification('selection-b',3,['joueur_event_ref'=>101]);
$r=$moteur->publier(demande([$x,$y],['selection-a']));
verifier(etats($r)===['selection-a'=>'appliquee','selection-b'=>'ignoree'],'Sous-ensemble');
$y['valeurs']['joueur_event_ref']=103; // Proposition éditée avant application.
verifier(etats($moteur->publier(demande([$y])))['selection-b']==='appliquee','Reprise proposition éditée');
$x['valeurs']['joueur_event_ref']=103;
verifier(etats($moteur->publier(demande([$x])))['selection-a']==='intervention','Clé immuable après application');
$ex=modification('exclue',1,['joueur_event_ref'=>102]); $ex['decision']='exclure';
$incertaine=modification('incertaine',3,['joueur_event_ref'=>101]); $incertaine['confirmee']=false;
$ind=modification('independante',1,['joueur_event_ref'=>103]);
$r=$moteur->publier(demande([$ex,$incertaine,$ind]));
verifier(etats($r)===['exclue'=>'ignoree','incertaine'=>'intervention','independante'=>'appliquee'],'Incertitude locale, exclusion explicite');
unset($ex['decision']); $ex['avant']=ligne('TableEvenement0',1);
verifier(etats($moteur->publier(demande([$ex])))['exclue']==='appliquee','Correction exclue reprise plus tard');

foreach (['avant-ecriture','apres-ecriture'] as $point) {
    $cle='panne-'.$point;
    $op=modification($cle,1,['joueur_event_ref'=>$point==='avant-ecriture'?101:102]);
    $suite=modification('suite-'.$point,3,['joueur_event_ref'=>$point==='avant-ecriture'?101:102]);
    $panne=new PublicationSportive($bd, static function($p,$c) use($point,$cle) { if ($p===$point && $c===$cle) throw new RuntimeException('PANNE_SIMULEE'); });
    $r=$panne->publier(demande([$op,$suite]));
    verifier(etats($r)[$cle]==='echouee' && etats($r)['suite-'.$point]==='appliquee','Échec partiel isolé '.$point);
    $connexionReprise=new mysqli('127.0.0.1','root','fixture-sportive','sportif');
    verifier(etats((new PublicationSportive($connexionReprise))->publier(demande([$op])))[$cle]==='appliquee','Reprise sur nouvelle connexion après panne '.$point);
    $connexionReprise->close();
}
$creation=['cle'=>'nouveau-but','action'=>'ajouter_evenement','confirmee'=>true,'conventionsNativesConfirmees'=>true,
    'valeurs'=>['code'=>0,'chrono'=>1796260000999,'noSequence'=>17,'souscode'=>49,'equipe_event_id'=>71,'joueur_event_ref'=>103]];
$assistance=['cle'=>'nouvelle-passe','action'=>'ajouter_assistance','confirmee'=>true,'butOperation'=>'nouveau-but',
    'dependances'=>['nouveau-but'],'valeurs'=>['joueur_event_ref'=>101]];
$r=$moteur->publier(demande([$assistance,$creation],['nouvelle-passe']));
verifier(etats($r)['nouvelle-passe']==='intervention','Dépendance non sélectionnée');
$panne=new PublicationSportive($bd,static function($p,$c){if($p==='apres-ecriture' && $c==='nouveau-but') throw new RuntimeException('PANNE_INSERT');});
$r=$panne->publier(demande([$assistance,$creation]));
verifier(etats($r)['nouveau-but']==='echouee' && etats($r)['nouvelle-passe']==='intervention','Dépendance échouée');
$compte=$bd->query('SELECT COUNT(*) FROM TableEvenement0')->fetch_row()[0];
$r=$moteur->publier(demande([$assistance,$creation]));
verifier(etats($r)['nouveau-but']==='appliquee' && etats($r)['nouvelle-passe']==='appliquee','Reprise création et dépendance ordre inverse');
verifier($bd->query('SELECT COUNT(*) FROM TableEvenement0')->fetch_row()[0]==$compte+1,'Création sans doublon après panne');
$obsolete=modification('obsolete',1,['joueur_event_ref'=>103]);
$bd->query('UPDATE TableEvenement0 SET joueur_event_ref=101 WHERE event_id=1');
verifier(etats($moteur->publier(demande([$obsolete])))['obsolete']==='intervention','Concurrence détectée');
$interdit=modification('chrono-interdit',1,['chrono'=>9]);
verifier(etats($moteur->publier(demande([$interdit])))['chrono-interdit']==='intervention','Capture non modifiable');
$creation['cle']='sans-equivalence'; unset($creation['conventionsNativesConfirmees']);
verifier(etats($moteur->publier(demande([$creation])))['sans-equivalence']==='intervention','Pas de conversion temporelle inventée');
verifier($videos===$bd->query('SELECT * FROM Video ORDER BY videoId')->fetch_all(MYSQLI_ASSOC),'Vidéo intacte après échecs et reprise');
$presence=['cle'=>'presence','action'=>'ajouter_evenement','confirmee'=>true,'conventionsNativesConfirmees'=>true,
    'valeurs'=>['code'=>3,'chrono'=>1796260001000,'noSequence'=>18,'souscode'=>0,'equipe_event_id'=>71,'joueur_event_ref'=>101]];
verifier(etats($moteur->publier(demande([$presence])))['presence']==='appliquee','Présence manquante représentée par code 3');
$inconnue=modification('identite-inconnue',1,['joueur_event_ref'=>999]);
$bonne=modification('bonne-independante',3,['joueur_event_ref'=>103]);
$r=$moteur->publier(demande([$inconnue,$bonne]));
verifier(etats($r)===['identite-inconnue'=>'intervention','bonne-independante'=>'appliquee'],'Identité inconnue isolée');
$arret=modification('arret',3,['joueur_event_ref'=>102]);
$panne=new PublicationSportive($bd,static function($p,$c){if($p==='avant-ecriture' && $c==='arret') throw new RuntimeException('ARRET');});
$panne->publier(demande([$arret]));
$nouvelle=modification('autre-cle-meme-cible',3,['joueur_event_ref'=>101]);
verifier(etats($moteur->publier(demande([$nouvelle])))['autre-cle-meme-cible']==='intervention','Pas de contournement opération préparée');
$bd->query('UPDATE TableEvenement0 SET joueur_event_ref=101 WHERE event_id=3');
verifier(etats($moteur->publier(demande([$arret])))['arret']==='intervention','Divergence après préparation non écrasée');
$retirerBut=['cle'=>'retirer-but','confirmee'=>true,'action'=>'retirer_evenement','eventId'=>1,'avant'=>ligne('TableEvenement0',1)];
verifier(etats($moteur->publier(demande([$retirerBut])))['retirer-but']==='intervention','But avec assistance active demande décision');
$retirerPasse=['cle'=>'retirer-passe','confirmee'=>true,'action'=>'retirer_evenement','eventId'=>$idPasse,'avant'=>ligne('TableEvenement0',$idPasse)];
$retirerBut['dependances']=['retirer-passe'];
$r=$moteur->publier(demande([$retirerBut,$retirerPasse]));
verifier(etats($r)===['retirer-but'=>'appliquee','retirer-passe'=>'appliquee'],'Retrait but et assistance avec dépendance explicite');
verifier(ligne('TableEvenement0',1)['chrono']===$chrono,'Capture conservée après retrait');
verifier($videos===$bd->query('SELECT * FROM Video ORDER BY videoId')->fetch_all(MYSQLI_ASSOC),'Vidéos conservées après retrait du but');
$cycle1=['cle'=>'cycle1','dependances'=>['cycle2'],'confirmee'=>false];
$cycle2=['cle'=>'cycle2','dependances'=>['cycle1'],'confirmee'=>false];
verifier(etats($moteur->publier(demande([$cycle1,$cycle2])))===['cycle1'=>'intervention','cycle2'=>'intervention'],'Cycle isolé');
$autreMatch=modification('hors-match',3,['joueur_event_ref'=>102]);
$autreMatch['eventId']=9999;
verifier(etats($moteur->publier(demande([$autreMatch])))['hors-match']==='intervention','Événement absent refusé sans création implicite');
$ordre=array_reverse($ops[0],true);
verifier($moteur->publier(demande([$ordre]))['operations'][0]['motif']==='CIBLE_APPLIQUEE_MODIFIEE','Ancien reçu désormais divergent après corrections légitimes');
$decision=modification('decision-invalide',3,['joueur_event_ref'=>103]); $decision['decision']='ne_pas_appliquer';
verifier(etats($moteur->publier(demande([$decision])))['decision-invalide']==='intervention','Décision inconnue jamais appliquée');
$gardienAvant=ligne('TableMatch',1);
$mauvaisAlignement=['cle'=>'alignement-inconnu','action'=>'modifier_match','confirmee'=>true,'avant'=>$gardienAvant,'valeurs'=>['alignementDom'=>'[999]']];
verifier(etats($moteur->publier(demande([$mauvaisAlignement])))['alignement-inconnu']==='intervention','Alignement avec identité inconnue refusé');
$selectionNulle=demande([]); $selectionNulle['selection']=null;
try { $moteur->publier($selectionNulle); verifier(false,'Selection nulle refusée'); }
catch (InvalidArgumentException $e) { verifier(true,'Selection nulle refusée'); }
$baseMatch=ligne('TableMatch',1);
$scoreSepare=['cle'=>'score-separe','action'=>'modifier_match','confirmee'=>true,'avant'=>$baseMatch,'valeurs'=>['score_dom'=>7]];
$alignementSepare=['cle'=>'alignement-separe','action'=>'modifier_match','confirmee'=>true,'avant'=>$baseMatch,'valeurs'=>['alignementVis'=>'[103]']];
verifier(etats($moteur->publier(demande([$scoreSepare,$alignementSepare])))===['score-separe'=>'appliquee','alignement-separe'=>'appliquee'],'Champs indépendants de même ligne depuis même lecture');
$collision=['cle'=>'collision-id','action'=>'ajouter_evenement','confirmee'=>true,'conventionsNativesConfirmees'=>true,
    'valeurs'=>['code'=>0,'chrono'=>1796260002000,'noSequence'=>20,'souscode'=>49,'equipe_event_id'=>71,'joueur_event_ref'=>103]];
$panne=new PublicationSportive($bd,static function($p,$c){if($p==='avant-ecriture' && $c==='collision-id') throw new RuntimeException('PANNE_AVANT_INSERT');});
$panne->publier(demande([$collision]));
$reserve=(int)$bd->query("SELECT cibleId FROM sync_publication_sportive WHERE cle='collision-id'")->fetch_row()[0];
$bd->query("INSERT INTO TableEvenement0 (event_id,match_event_id,equipe_event_id,joueur_event_ref,chrono,code,souscode,noSequence) VALUES ($reserve,'ref',71,103,1796260002000,0,49,20)");
verifier(etats($moteur->publier(demande([$collision])))['collision-id']==='intervention','Capture identique sans marqueur jamais attribuée à la publication');
verifier(ligne('TableEvenement0',$reserve)['publicationSportiveCle']===null,'Capture concurrente préservée');
verifier(ligne('TableEvenement0',1)['captureOrigine']==='capture-benevole','Métadonnée de capture inconnue préservée');
// Le rejeu constate l'état présent sans restaurer une ancienne vérité sportive.
$bd->query("UPDATE TableEvenement0 SET code=1 WHERE event_id=$idPasse"); // Réactivation historique légitime.
$avantPasse=ligne('TableEvenement0',$idPasse);
$correctionPasse=modification('corriger-assistance',$r2['operations'][3]['cibleId'],['joueur_event_ref'=>103]);
verifier(etats($moteur->publier(demande([$correctionPasse])))['corriger-assistance']==='appliquee','Assisteur corrigé sur le même identifiant');
$id=$correctionPasse['eventId'];
$attendu=ligne('TableEvenement0',$id);
foreach (['event_id','match_event_id','chrono','noSequence','code','equipe_event_id','souscode','publicationSportiveCle'] as $champ) {
    verifier($attendu[$champ]===$avantPasse[$champ],'Correction assistance préserve '.$champ);
}
$journalAvant=$bd->query("SELECT * FROM sync_publication_sportive WHERE cle='corriger-assistance'")->fetch_assoc();
foreach (['joueur_event_ref'=>101,'equipe_event_id'=>83,'code'=>15,'souscode'=>0,'chrono'=>9,'noSequence'=>99,'match_event_id'=>'autre'] as $champ=>$valeur) {
    $q=$bd->prepare("UPDATE TableEvenement0 SET `$champ`=? WHERE event_id=?");
    $q->bind_param('si',$valeur,$id);$q->execute();
    $divergent=ligne('TableEvenement0',$id);
    $rejeu=$moteur->publier(demande([$correctionPasse]))['operations'][0];
    verifier($rejeu['etat']==='intervention' && $rejeu['motif']==='CIBLE_APPLIQUEE_MODIFIEE','Divergence sportive détectée : '.$champ);
    verifier(ligne('TableEvenement0',$id)===$divergent,'Écriture historique non écrasée : '.$champ);
    $valeur=$attendu[$champ];$q->execute();
}
$bd->query("UPDATE TableEvenement0 SET captureOrigine='annotation-historique' WHERE event_id=$id");
$ordre=array_reverse($correctionPasse,true);
verifier($moteur->publier(demande([$ordre]))['operations'][0]['rejouee']===true,'Métadonnée indépendante et ordre JSON sans effet sur rejeu');
$bd->query("DELETE FROM TableEvenement0 WHERE event_id=$id");
$supprime=$moteur->publier(demande([$correctionPasse]))['operations'][0];
verifier($supprime['etat']==='intervention' && $supprime['motif']==='CIBLE_APPLIQUEE_SUPPRIMEE','Cible corrigée supprimée détectée');
verifier($bd->query("SELECT COUNT(*) FROM TableEvenement0 WHERE event_id=$id")->fetch_row()[0]==0,'Cible corrigée jamais recréée');
verifier($journalAvant===$bd->query("SELECT * FROM sync_publication_sportive WHERE cle='corriger-assistance'")->fetch_assoc(),'Journal passé inchangé après divergences');
$creation['cle']='creation-supprimee';$creation['conventionsNativesConfirmees']=true;
$cree=$moteur->publier(demande([$creation]))['operations'][0];
verifier($cree['etat']==='appliquee','Création pour rejeu après suppression');
$id=$cree['cibleId'];$bd->query("DELETE FROM TableEvenement0 WHERE event_id=$id");
verifier($moteur->publier(demande([$creation]))['operations'][0]['motif']==='CIBLE_APPLIQUEE_SUPPRIMEE','Création publiée supprimée détectée');
verifier($bd->query("SELECT COUNT(*) FROM TableEvenement0 WHERE event_id=$id")->fetch_row()[0]==0,'Création publiée jamais réinsérée');
verifier($moteur->publier(demande([$scoreSepare]))['operations'][0]['rejouee']===true,'Alignement ultérieur indépendant du score au rejeu');
$bd->query('UPDATE TableMatch SET score_dom=9 WHERE match_id=1');
verifier($moteur->publier(demande([$scoreSepare]))['operations'][0]['motif']==='CIBLE_APPLIQUEE_MODIFIEE','Score divergent détecté');
verifier(ligne('TableMatch',1)['score_dom']==9,'Score historique conservé');
verifier($videos===$bd->query('SELECT * FROM Video ORDER BY videoId')->fetch_all(MYSQLI_ASSOC),'Associations vidéo conservées après divergences');
echo "$nombre vérifications publication sportive : OK\n";
