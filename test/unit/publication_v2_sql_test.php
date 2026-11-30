<?php
declare(strict_types=1);
require_once __DIR__ . '/../../api/lib/publication_moteur.php';
mysqli_report(MYSQLI_REPORT_ERROR | MYSQLI_REPORT_STRICT);
$base = $argv[1];
function connexionFixture(): mysqli { global $base; $bd=new mysqli('127.0.0.1','root','fixture-publication',$base);$bd->set_charset('utf8mb4');return $bd; }
function moteurFixture(?callable $pause = null): PublicationMoteurLocal {
    return new PublicationMoteurLocal(connexionFixture(),'fixture-locale',['equipe-ligue'=>30,'joueur-equipe'=>30],$pause);
}
function jsonFixture($v): string { return json_encode($v, JSON_THROW_ON_ERROR | JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES); }
function commandeFixture(array $p, string $cle): string {
    $json = jsonFixture($p); return jsonFixture(['cleIdempotence'=>$cle,'empreinte'=>strtoupper(hash('sha256',$json)),'planJson'=>$json]);
}
function uuidFixture(int $n): string { return sprintf('00000001-0000-0000-0000-%012d',$n); }
function planFixture(int $n, bool $creerEquipe = true, bool $creerIdentite = true): array {
    $d = ['Instance'=>'fixture-locale','LigueId'=>1,'SaisonId'=>2,'EquipeId'=>$creerEquipe ? null : 10,'CreerEquipe'=>$creerEquipe];
    $equipeCanonique = $creerEquipe ? $n : 999;
    $personneCanonique = $creerIdentite ? $n+2000 : 2007;
    $p = ['Version'=>'publication-equipe-v2-recuperable','EquipeId'=>uuidFixture($equipeCanonique),'Destination'=>$d,
        'NomEquipe'=>$creerEquipe ? 'Équipe '.$n : 'Existante','CleEquipe'=>'equipe:'.uuidFixture($equipeCanonique).':ligue:1:saison:2','RevisionCanonique'=>'opaque-canonique',
        'RevisionLegacy'=>'','Joueurs'=>[['JoueurId'=>uuidFixture($n+1000),'PersonneId'=>uuidFixture($n+2000),
        'CleIdentite'=>'personne:'.uuidFixture($personneCanonique),'LegacyId'=>$creerIdentite ? null : 7,'CreerIdentite'=>$creerIdentite,
        'Nom'=>$creerIdentite ? 'Identité '.$n : 'Existant','Prenom'=>'Test','Numero'=>'12','Position'=>'D']], 'Avertissements'=>[]];
    $p['Joueurs'][0]['PersonneId']=uuidFixture($personneCanonique);
    return revisionFixture($p);
}
function revisionFixture(array $p): array {
    $d=$p['Destination']; $ids=array_values(array_filter(array_column($p['Joueurs'],'LegacyId'),static fn($x)=>$x!==null)); sort($ids);
    [$sql,$types,$v]=publicationRequeteVerification($d['LigueId'],$d['SaisonId'],$d['EquipeId'],$ids);
    $p['RevisionLegacy']=publicationConstruireVerification('fixture-locale',$d['LigueId'],$d['SaisonId'],$d['EquipeId'],$ids,publicationLire(connexionFixture(),$sql,$types,$v), $p['Version'] === PUBLICATION_VERSION_HISTORIQUE)['revision'];
    return $p;
}
$total=0;
function exigerFixture(bool $ok, string $message): void { global $total; if (!$ok) throw new RuntimeException($message); ++$total; }
function compteFixture(string $table): int { return (int)connexionFixture()->query("SELECT COUNT(*) FROM $table")->fetch_row()[0]; }
function cliFixture(string $commande, ?string $point = null): array {
    global $base;
    $f=tempnam('/tmp','publication-commande-'); file_put_contents($f,$commande);
    $p=proc_open([PHP_BINARY,__FILE__,$base,'enfant',$f,$point??''],[1=>['pipe','w'],2=>['pipe','w']],$canaux);
    return [$p,$canaux,$f];
}
function terminerFixture(array $enfant): array {
    [$p,$canaux,$f]=$enfant; $sortie=stream_get_contents($canaux[1]); $err=stream_get_contents($canaux[2]);
    fclose($canaux[1]);fclose($canaux[2]); $code=proc_close($p);unlink($f);return [$code,$sortie,$err];
}
if (($argv[2]??'')==='enfant') {
    $point=$argv[4]; $m=moteurFixture(static function($p) use($point):void { if($p===$point) exit(86); });
    echo jsonFixture($m->executer(file_get_contents($argv[3]))); exit;
}
if (($argv[2]??'')==='historique') {
    fwrite(STDOUT,'debut');fflush(STDOUT);
    connexionFixture()->query('UPDATE TableJoueur SET NumeroJoueur=NumeroJoueur WHERE joueur_id=8');
    echo 'historique-termine';exit;
}

$bd=connexionFixture();
exigerFixture((int)$bd->query('SELECT @@innodb_flush_log_at_trx_commit')->fetch_row()[0]===2,'Réglage local de durabilité identique au paramètre communiqué');
$session=connexionFixture();new PublicationMoteurLocal($session,'fixture-locale',['equipe-ligue'=>30,'joueur-equipe'=>30]);
$mode=$session->query('SELECT @@session.sql_mode,@@autocommit,@@character_set_connection')->fetch_row();
exigerFixture(str_contains($mode[0],'STRICT_ALL_TABLES') && str_contains($mode[0],'NO_ENGINE_SUBSTITUTION') && $mode[1]==='1' && $mode[2]==='utf8mb4','Session stricte, autocommit, utf8mb4');
$objetSql=json_decode($bd->query("SELECT JSON_OBJECT('absence',NULL,'id',7)")->fetch_row()[0],true);
exigerFixture(array_key_exists('absence',$objetSql) && $objetSql['absence']===null && $objetSql['id']===7,'JSON_OBJECT SQL compatible : NULL et entier');
foreach(json_decode(file_get_contents(__DIR__.'/../sql/publication_v2_vecteurs.json'),true) as $vecteur) {
    exigerFixture(strtoupper(hash('sha256',$vecteur['parametresJson']))===$vecteur['empreinteParametres'],'Vecteur paramètres PHP/interservices');
    exigerFixture(jsonFixture(json_decode($vecteur['parametresJson'],true))===$vecteur['parametresJson'],'Sérialisation exacte du vecteur');
    if($vecteur['marqueurHex']!==null) exigerFixture(strtoupper(hash('sha256',$vecteur['type']."\0fixture-locale\0".$vecteur['cleOpaqueCreation']))===$vecteur['marqueurHex'],'Vecteur marqueur technique');
}
$affiliations=$bd->query('SELECT * FROM abonJoueurEquipe ORDER BY abonJouEq')->fetch_all(MYSQLI_ASSOC);
$ligues=$bd->query('SELECT * FROM abonJoueurLigue')->fetch_all(MYSQLI_ASSOC);
$nonSelectionne=$bd->query('SELECT * FROM TableJoueur WHERE joueur_id=8')->fetch_assoc();
foreach(['sync_publication_operations','sync_publication_cles','sync_publication_sous_operations'] as $t)
    exigerFixture($bd->query("SHOW TABLE STATUS LIKE '$t'")->fetch_assoc()['Engine']==='InnoDB','Journal réellement InnoDB '.$t);
foreach (['TableEquipe','TableJoueur','abonEquipeLigue','abonJoueurEquipe'] as $t) {
    exigerFixture($bd->query("SHOW TABLE STATUS LIKE '$t'")->fetch_assoc()['Engine']==='MyISAM','Moteur réel '.$t);
    $index=$bd->query("SHOW INDEX FROM $t WHERE Column_name='syncCreationPublication'")->fetch_assoc();
    exigerFixture($index!==null && (int)$index['Non_unique']===0,'Index réellement unique '.$t);
    $colonne=$bd->query("SHOW COLUMNS FROM $t LIKE 'syncCreationPublication'")->fetch_assoc();
    exigerFixture($colonne['Type']==='binary(32)' && $colonne['Null']==='YES','Marqueur binaire nullable '.$t);
}
$m=moteurFixture(); $p=planFixture(1);$c=commandeFixture($p,'initiale');
foreach(['version','instance','identite','ordre','decision','position'] as $erreur) {
    $invalide=$p;
    if($erreur==='position')$invalide['Joueurs'][0]['Position']='DEF';
    if($erreur==='version')$invalide['Version']='publication-equipe-v1';
    if($erreur==='instance')$invalide['Destination']['Instance']='autre-instance';
    if($erreur==='identite')$invalide['Joueurs'][0]['LegacyId']=7;
    if($erreur==='ordre'){$invalide['Joueurs'][]=$invalide['Joueurs'][0];}
    if($erreur==='decision')$invalide['Destination']['CreerEquipe']=false;
    try{$m->executer(commandeFixture($invalide,'invalide-'.$erreur));exigerFixture(false,'Plan incorrect accepté '.$erreur);}
    catch(InvalidArgumentException $e){exigerFixture(true,'Plan incorrect refusé '.$erreur);}
}
[$statut,$recu]=$m->executer($c);exigerFixture($statut===200,'Création complète '.jsonFixture($recu));
exigerFixture($recu['Termine'] && $recu['EquipeId']>0 && $recu['Joueurs'][0]['InscriptionId']>0,'Reçu complet');
$equipeCreee=$bd->query('SELECT logo,ligue_equipe_ref,ficId,equipeActive FROM TableEquipe WHERE equipe_id='.(int)$recu['EquipeId'])->fetch_assoc();
exigerFixture($equipeCreee===['logo'=>'blanc','ligue_equipe_ref'=>'1','ficId'=>'16','equipeActive'=>'1'],'Champs obligatoires équipe');
$joueurCree=$bd->query('SELECT * FROM TableJoueur WHERE joueur_id='.(int)$recu['Joueurs'][0]['LegacyId'])->fetch_assoc();
foreach(['nom'=>'Identité 1','prenom'=>'Test','Equipe'=>'aucune','taille'=>'0','poids'=>'0','anneeNaissance'=>'0','villeOrigine'=>'','sexe'=>'','ficIdJoueur'=>'95','ficIdPortrait'=>'95','proprio'=>'0','NumeroJoueur'=>'12','position'=>'D'] as $champ=>$valeur)
    exigerFixture($joueurCree[$champ]===$valeur,'Champ obligatoire joueur '.$champ);
foreach(['abonEquipeLigue'=>'abonEqLig','abonJoueurEquipe'=>'abonJouEq'] as $table=>$pk) {
    $id=$table==='abonEquipeLigue' ? $bd->query('SELECT inscriptionId FROM sync_publication_sous_operations WHERE cleSousOperation=\'equipe-ligue\' LIMIT 1')->fetch_row()[0] : $recu['Joueurs'][0]['InscriptionId'];
    exigerFixture((int)$bd->query("SELECT permission FROM $table WHERE $pk=".(int)$id)->fetch_row()[0]===30,'Permission historique de création '.$table);
}
// Les attributs absents conservent les conventions initiales, sans NULL interdit.
$neutre=planFixture(9);$neutre['Joueurs'][0]['Prenom']=null;$neutre['Joueurs'][0]['Numero']=null;$neutre['Joueurs'][0]['Position']=null;
[$statutNeutre,$recuNeutre]=$m->executer(commandeFixture($neutre,'creation-attributs-absents'));
exigerFixture($statutNeutre===200,'Création sans prénom ni attributs');
$idNeutre=(int)$recuNeutre['Joueurs'][0]['LegacyId'];
exigerFixture($bd->query("SELECT prenom,NumeroJoueur,position FROM TableJoueur WHERE joueur_id=$idNeutre")->fetch_row()===['','0','A'],'Conventions initiales sans données personnelles inventées');
$comptes=[compteFixture('TableEquipe'),compteFixture('TableJoueur'),compteFixture('abonJoueurEquipe')];
exigerFixture($m->executer($c)===[200,$recu],'Répétition exacte');
exigerFixture($bd->query("SELECT identiteLegacyId=legacyId FROM sync_publication_cles WHERE type='identite' LIMIT 1")->fetch_row()[0]==='1','Colonne STORED calculée');
try {
    $bd->query("INSERT INTO sync_publication_cles (marqueur,instance,type,legacyId,empreinteParametres)
        SELECT REPEAT('F',64),instance,type,legacyId,empreinteParametres FROM sync_publication_cles WHERE type='identite' LIMIT 1");
    exigerFixture(false,'Unicité inverse identité absente');
} catch(mysqli_sql_exception $e){exigerFixture($e->getCode()===1062,'Index UNIQUE de colonne générée effectif');}
try {
    $bd->query("INSERT INTO sync_publication_sous_operations (operationId,cleSousOperation,ordinal,type,parametresJson,empreinteParametres,etat)
        VALUES (999999999,'orpheline',0,'equipe','[]',REPEAT('A',64),'preparee')");
    exigerFixture(false,'FK interne absente');
} catch(mysqli_sql_exception $e){exigerFixture($e->getCode()===1452,'FK interne effective');}
$enveloppe=json_decode($c,true);exigerFixture($m->consulter('initiale',$enveloppe['empreinte'])===[200,$recu],'Réponse perdue récupérable');
$autre=$p;$autre['NomEquipe']='Divergence';exigerFixture($m->executer(commandeFixture($autre,'initiale'))[0]===409,'Même clé autre empreinte');
exigerFixture($m->consulter('absente',str_repeat('A',64))[0]===404,'Absence durable');
exigerFixture($m->consulter('initiale',str_repeat('A',64))[0]===409,'Empreinte différente GET');
$p=revisionFixture($p);exigerFixture($m->executer(commandeFixture($p,'nouvelle-identites-stables'))[0]===200,'Nouvelle commande réutilise marqueurs');
exigerFixture($comptes===[compteFixture('TableEquipe'),compteFixture('TableJoueur'),compteFixture('abonJoueurEquipe')],'Aucun doublon nouvelle commande');

foreach (['insert:equipe','insert:equipe-ligue','insert:identite','insert:joueur-equipe','update:attributs','avant-recu','apres-recu','intentions'] as $i=>$point) {
    $p=planFixture(20+$i);$cle='interruption-'.$i;$c=commandeFixture($p,$cle);$env=json_decode($c,true);
    [$code,$out,$err]=terminerFixture(cliFixture($c,$point));
    exigerFixture($code===86 && $err==='','Interruption processus '.$point.' '.$err);
    $avant=[compteFixture('TableEquipe'),compteFixture('TableJoueur'),compteFixture('abonJoueurEquipe')];
    [$s,$progression]=$m->consulter($cle,$env['empreinte']);
    exigerFixture($s===($point==='apres-recu'?200:202),'GET après interruption '.$point);
    if($s===202) {
        exigerFixture(count($progression['sousOperations'])===5,'Toutes intentions présentes');
        foreach($progression['sousOperations'] as $e) exigerFixture((bool)preg_match('/^[A-F0-9]{64}$/D',$e['empreinteParametres']),'Empreinte étape');
    }
    [$s,$r]=$m->executer($c);exigerFixture($s===200,'Reprise '.$point.' '.jsonFixture($r));
    exigerFixture($m->executer($c)===[200,$r],'Reprise stable '.$point);
    $eq=(int)$r['EquipeId'];$jo=(int)$r['Joueurs'][0]['LegacyId'];
    exigerFixture((int)$bd->query("SELECT COUNT(*) FROM TableEquipe WHERE nom_equipe='Équipe ".(20+$i)."'")->fetch_row()[0]===1,'Une seule équipe après arrêt '.$point);
    exigerFixture((int)$bd->query("SELECT COUNT(*) FROM TableJoueur WHERE NomJoueur='Test Identité ".(20+$i)."'")->fetch_row()[0]===1,'Une seule identité après arrêt '.$point);
    exigerFixture((int)$bd->query("SELECT COUNT(*) FROM abonJoueurEquipe WHERE joueurId=$jo AND equipeId=$eq")->fetch_row()[0]===1,'Une seule inscription après arrêt '.$point);
    foreach(['TableEquipe','TableJoueur','abonJoueurEquipe'] as $t) {
        $col=$t==='TableEquipe'?'equipe_id':($t==='TableJoueur'?'joueur_id':'abonJouEq');
        $id=$t==='TableEquipe'?$r['EquipeId']:($t==='TableJoueur'?$r['Joueurs'][0]['LegacyId']:$r['Joueurs'][0]['InscriptionId']);
        exigerFixture((int)$bd->query("SELECT COUNT(*) FROM $t WHERE $col=$id")->fetch_row()[0]===1,'Effet unique '.$point.' '.$t);
    }
}

// Simulation logique de perte de journaux, uniquement dans la base jetable.
// Ce ne sont ni un crash serveur ni une preuve de résistance à une panne système.
$perte=planFixture(101);$commandePerte=commandeFixture($perte,'perte-etapes-registre');
exigerFixture(terminerFixture(cliFixture($commandePerte,'insert:identite'))[0]===86,'Effets MyISAM avant perte simulée');
$operationPerte=(int)$bd->query("SELECT operationId FROM sync_publication_operations WHERE cleIdempotence='perte-etapes-registre'")->fetch_row()[0];
$comptesPerte=[compteFixture('TableEquipe'),compteFixture('TableJoueur')];
$bd->query("DELETE FROM sync_publication_sous_operations WHERE operationId=$operationPerte");
foreach(['equipe'=>$perte['CleEquipe'],'identite'=>$perte['Joueurs'][0]['CleIdentite']] as $type=>$cle) {
    $marqueur=hash('sha256',$type."\0fixture-locale\0".$cle);
    $bd->query("DELETE FROM sync_publication_cles WHERE marqueur='$marqueur'");
}
[$s,$recuPerte]=$m->executer($commandePerte);
exigerFixture($s===200,'Reconstruction des étapes depuis le contexte conservé et les marqueurs');
exigerFixture($comptesPerte===[compteFixture('TableEquipe'),compteFixture('TableJoueur')],'Aucun doublon après perte simulée du registre');
exigerFixture($m->executer($commandePerte)===[200,$recuPerte],'Ancienne clé conservée après reconstruction');

$perteComplete=planFixture(102,false,false);$perteComplete['Joueurs'][0]['Numero']='102';
$commandeComplete=commandeFixture($perteComplete,'perte-contexte');$enveloppeComplete=json_decode($commandeComplete,true);
exigerFixture(terminerFixture(cliFixture($commandeComplete,'avant-recu'))[0]===86,'Attribut appliqué avant perte simulée du contexte');
$operationPerdue=(int)$bd->query("SELECT operationId FROM sync_publication_operations WHERE cleIdempotence='perte-contexte'")->fetch_row()[0];
$bd->query("DELETE FROM sync_publication_sous_operations WHERE operationId=$operationPerdue");
$bd->query("DELETE FROM sync_publication_operations WHERE operationId=$operationPerdue");
exigerFixture($m->consulter('perte-contexte',$enveloppeComplete['empreinte'])[0]===404,'404 signifie journal absent, sans prouver absence des effets');
exigerFixture($m->executer($commandeComplete)[0]===409,'Contexte perdu et révision modifiée : reprise automatique impossible');
exigerFixture($bd->query('SELECT NumeroJoueur FROM TableJoueur WHERE joueur_id=7')->fetch_row()[0]==='102','Refus préserve les effets survivants');

// Une collision SQL réelle est refusée par chaque index du moteur MyISAM.
foreach (['TableEquipe'=>'nom_equipe','TableJoueur'=>'NomJoueur','abonEquipeLigue'=>'equipeId','abonJoueurEquipe'=>'joueurId'] as $table=>$colonne) {
    $champs = array_column($bd->query("SHOW COLUMNS FROM $table")->fetch_all(MYSQLI_ASSOC), 'Field');
    array_shift($champs); // Exclure la PK pour tester uniquement la collision du marqueur.
    $liste = implode(',', $champs);
    try {
        $bd->query("INSERT INTO $table ($liste) SELECT $liste FROM $table WHERE syncCreationPublication IS NOT NULL LIMIT 1");
        exigerFixture(false,'Collision SQL non refusée '.$table);
    } catch(mysqli_sql_exception $e) {exigerFixture($e->getCode()===1062,'Contrainte UNIQUE SQL '.$table);}
}

// Plusieurs sélections, dont une identité déjà créée ; attributs nuls préservés.
$p=planFixture(40);$autre=planFixture(41)['Joueurs'][0];$p['Joueurs'][]=$autre;$p=revisionFixture($p);
[$s,$r]=$m->executer(commandeFixture($p,'plusieurs'));exigerFixture($s===200 && count($r['Joueurs'])===2,'Plusieurs joueurs sélectionnés');
$p['Destination']['EquipeId']=$r['EquipeId'];$p['Destination']['CreerEquipe']=false;
foreach($p['Joueurs'] as $i=>&$j){$j['LegacyId']=$r['Joueurs'][$i]['LegacyId'];$j['CreerIdentite']=false;$j['Numero']=null;$j['Position']=null;}unset($j);
$p=revisionFixture($p);$c=commandeFixture($p,'references-creees');
[$code]=terminerFixture(cliFixture($c,'avant-recu'));exigerFixture($code===86,'Snapshot attributs nuls');
$id=$r['Joueurs'][0]['LegacyId'];$bd->query("UPDATE TableJoueur SET NumeroJoueur='88',position='G' WHERE joueur_id=$id");
exigerFixture($m->executer($c)[0]===200,'Réutilisation IDs créés et préservation attributs nuls');
exigerFixture($bd->query("SELECT NumeroJoueur,position FROM TableJoueur WHERE joueur_id=$id")->fetch_row()===['88','G'],'Attributs nuls jamais écrasés');

// Deux processus avec la même commande puis deux clés visant la même identité/équipe.
$p=planFixture(50);$c=commandeFixture($p,'concurrente');
$a=cliFixture($c);$b=cliFixture($c);$ra=terminerFixture($a);$rb=terminerFixture($b);
exigerFixture($ra[0]===0 && $rb[0]===0 && $ra[1]===$rb[1],'Concurrence même commande '.$ra[2].$rb[2]);
$p=planFixture(51);$a=cliFixture(commandeFixture($p,'concurrente-a'));$b=cliFixture(commandeFixture($p,'concurrente-b'));
$ra=terminerFixture($a);$rb=terminerFixture($b);
exigerFixture($ra[0]===0 && $rb[0]===0,'Concurrence deux clés');
$ra=json_decode($ra[1],true);$rb=json_decode($rb[1],true);
exigerFixture($ra[0]===200 && $rb[0]===200 && $ra[1]['EquipeId']===$rb[1]['EquipeId'] && $ra[1]['Joueurs']===$rb[1]['Joueurs'],'Réutilisation concurrente');

// Identité existante avec plusieurs affiliations, aucune clôture ou transfert.
$p=planFixture(60,false,false);$c=commandeFixture($p,'existante');[$s,$r]=$m->executer($c);
exigerFixture($s===200,'Identité existante '.jsonFixture($r));
$p=revisionFixture($p);[$s,$r2]=$m->executer(commandeFixture($p,'existante-bis'));
exigerFixture($s===200 && $r['Joueurs']===$r2['Joueurs'],'Inscription existante réutilisée');
exigerFixture($bd->query('SELECT * FROM abonJoueurEquipe WHERE abonJouEq IN (70,71,72) ORDER BY abonJouEq')->fetch_all(MYSQLI_ASSOC)===$affiliations,'Affiliations préservées ligne par ligne');
exigerFixture($bd->query('SELECT * FROM abonJoueurLigue')->fetch_all(MYSQLI_ASSOC)===$ligues,'Autres ligues inchangées');
exigerFixture($bd->query('SELECT * FROM TableJoueur WHERE joueur_id=8')->fetch_assoc()===$nonSelectionne,'Non sélectionné intact');

// Une même équipe peut appartenir à deux ligues : l'inscription joueur-équipe
// globale est compatible avec les deux destinations, sans unicité inverse fictive.
$bd->query("INSERT INTO TableSaison VALUES (3,2,'2026-01-01 00:00:00','2026-12-31 23:59:59')");
$bd->query("INSERT INTO abonEquipeLigue (equipeId,ligueId,permission,debutAbon,finAbon) VALUES (10,2,10,'2026-01-01','2026-12-31 23:59:59')");
$p=planFixture(68,false,false);$p['Destination']['LigueId']=2;$p['Destination']['SaisonId']=3;
$p['CleEquipe']='equipe:'.$p['EquipeId'].':ligue:2:saison:3';$p=revisionFixture($p);
[$s,$multiLigue]=$m->executer(commandeFixture($p,'meme-equipe-deux-ligues'));
exigerFixture($s===200 && $multiLigue['Joueurs'][0]['InscriptionId']===$r['Joueurs'][0]['InscriptionId'],'Même inscription réutilisée dans deux ligues');

// La révision globale a changé après des effets confirmés : contrôler l'étape.
$p=planFixture(62,false,false);$p['Joueurs'][0]['Numero']='32';$c=commandeFixture($p,'attribut-attente');
terminerFixture(cliFixture($c,'avant-attributs'));$bd->query("UPDATE TableJoueur SET NumeroJoueur='99' WHERE joueur_id=7");
exigerFixture($m->executer($c)[0]===409,'Modification concurrente refusée');
exigerFixture($bd->query('SELECT NumeroJoueur FROM TableJoueur WHERE joueur_id=7')->fetch_row()[0]==='99','Ancienne valeur jamais écrasée');
exigerFixture($m->executer($c)[0]===409,'Conflit durable');
$p=planFixture(63,false,false);$c=commandeFixture($p,'attribut-applique');
terminerFixture(cliFixture($c,'avant-recu'));$bd->query("UPDATE TableJoueur SET NumeroJoueur='54' WHERE joueur_id=7");
exigerFixture($m->executer($c)[0]===409,'Divergence après attribut appliqué');
$p=planFixture(64,false,false);$c=commandeFixture($p,'revision-avant-effet');
terminerFixture(cliFixture($c,'intentions'));$bd->query("UPDATE TableJoueur SET NumeroJoueur='55' WHERE joueur_id=7");
exigerFixture($m->executer($c)[0]===409,'Révision changée avant premier effet');

$pA=planFixture(67,false,false);$pA['Joueurs'][0]['Numero']='74';$pB=$pA;$pB['Joueurs'][0]['Numero']='75';
$cA=commandeFixture($pA,'meme-joueur-a');$cB=commandeFixture($pB,'meme-joueur-b');
terminerFixture(cliFixture($cA,'avant-attributs'));terminerFixture(cliFixture($cB,'avant-attributs'));
exigerFixture($m->executer($cA)[0]===200,'Première commande même joueur appliquée');
exigerFixture($m->executer($cB)[0]===409,'Deuxième commande attributs incompatibles refusée');
exigerFixture($bd->query('SELECT NumeroJoueur FROM TableJoueur WHERE joueur_id=7')->fetch_row()[0]==='74','Valeur concurrente préservée');

// Une inscription réutilisée puis modifiée ne conserve pas sa preuve initiale.
$p=planFixture(65,false,false);$c=commandeFixture($p,'abonnement-modifie');
terminerFixture(cliFixture($c,'avant-recu'));
$abonnement=(int)$bd->query('SELECT abonJouEq FROM abonJoueurEquipe WHERE joueurId=7 AND equipeId=10')->fetch_row()[0];
$bd->query("UPDATE abonJoueurEquipe SET permission=20 WHERE abonJouEq=$abonnement");
exigerFixture($m->executer($c)[0]===409,'Divergence inscription appliquée');
$bd->query("UPDATE abonJoueurEquipe SET permission=10 WHERE abonJouEq=$abonnement");

// Un writer historique n'utilisant pas notre moteur est effectivement bloqué.
$historique=null;
$p=planFixture(66);$c=commandeFixture($p,'verrou-historique');
$mVerrou=moteurFixture(static function($point) use (&$historique,$base):void {
    if($point!=='intentions')return;
    $p=proc_open([PHP_BINARY,__FILE__,$base,'historique'],[1=>['pipe','w'],2=>['pipe','w']],$canaux);
    $historique=[$p,$canaux];
    exigerFixture(fread($canaux[1],5)==='debut','Writer historique arrivé à sa requête SQL');
    usleep(150000);
    exigerFixture(proc_get_status($p)['running'],'Writer historique bloqué par verrou MyISAM');
});
exigerFixture($mVerrou->executer($c)[0]===200,'Publication avec writer historique en attente');
[$processus,$canaux]=$historique;$sortie=stream_get_contents($canaux[1]);$erreurs=stream_get_contents($canaux[2]);
fclose($canaux[1]);fclose($canaux[2]);$code=proc_close($processus);
exigerFixture($code===0 && $sortie==='historique-termine' && $erreurs==='','Writer libéré après section critique');

$p=planFixture(70);$p['Destination']['SaisonId']=999;$p['CleEquipe']='equipe:'.$p['EquipeId'].':ligue:1:saison:999';$p=revisionFixture($p);
exigerFixture($m->executer(commandeFixture($p,'saison-invalide'))[0]===409,'Saison invalide');
$bd->query("INSERT INTO abonEquipeLigue (equipeId,ligueId,permission,debutAbon,finAbon) VALUES (10,1,10,'2026-01-01','2026-12-31 23:59:59')");
$p=planFixture(71,false,false);exigerFixture($m->executer(commandeFixture($p,'ambigue'))[0]===409,'Périodes ambiguës');
$bd->query('DELETE FROM abonEquipeLigue WHERE abonEqLig=(SELECT MAX(abonEqLig) FROM (SELECT abonEqLig FROM abonEquipeLigue) AS temporaire)');
$bd->query('UPDATE abonEquipeLigue SET permission=50 WHERE abonEqLig=10');
$p=planFixture(72,false,false);exigerFixture($m->executer(commandeFixture($p,'permission-invalide'))[0]===409,'Permission invalide');
$bd->query('UPDATE abonEquipeLigue SET permission=10 WHERE abonEqLig=10');
$bd->query("INSERT INTO abonJoueurEquipe (joueurId,equipeId,permission,debutAbon,finAbon) VALUES (7,10,10,'2026-01-01','2026-12-31 23:59:59')");
$doublon=(int)$bd->insert_id;$p=planFixture(73,false,false);
exigerFixture($m->executer(commandeFixture($p,'joueur-periodes-multiples'))[0]===409,'Périodes joueur ambiguës refusées');
$bd->query("DELETE FROM abonJoueurEquipe WHERE abonJouEq=$doublon");
try {new PublicationMoteurLocal(connexionFixture(),'fixture-locale',[]);exigerFixture(false,'Permission explicite requise');} catch(InvalidArgumentException $e){exigerFixture(true,'Permission non configurée refusée');}

// Route HTTP réelle, authentification et injection CLI locale ; aucun port hôte.
file_put_contents('/tmp/publication-fixture.json',jsonFixture(['base'=>$base]));
$serveur=proc_open([PHP_BINARY,'-d','auto_prepend_file=/projet/test/unit/publication_v2_prepend.php','-S','127.0.0.1:18765','-t','/projet'],[1=>['file','/tmp/publication-http.log','a'],2=>['file','/tmp/publication-http.log','a']],$pipes);
try {
    for($i=0;$i<100;$i++){ $sock=@fsockopen('127.0.0.1',18765);if($sock){fclose($sock);break;}usleep(20000); }
    $http=static function(string $methode,string $url,?string $corps=null,string $jeton='fixture-secrete-locale'):array {
        $ctx=stream_context_create(['http'=>['method'=>$methode,'header'=>"Authorization: Bearer $jeton\r\nContent-Type: application/json\r\n",'content'=>$corps??'','ignore_errors'=>true,'timeout'=>10]]);
        $texte=file_get_contents('http://127.0.0.1:18765/api/sync/publication-equipe.php'.$url,false,$ctx);
        preg_match('/HTTP\/\S+ (\d+)/',$http_response_header[0],$m);return [(int)$m[1],json_decode($texte,true)];
    };
    exigerFixture($http('GET','?cleIdempotence=absente&empreinte='.str_repeat('A',64))[0]===404,'HTTP GET absence');
    exigerFixture($http('GET','?cleIdempotence[]=a&empreinte='.str_repeat('A',64))[0]===400,'HTTP GET tableau refusé');
    exigerFixture($http('GET','?cleIdempotence=%20%20&empreinte='.str_repeat('A',64))[0]===400,'HTTP GET clé blanche refusée');
    exigerFixture($http('GET','?cleIdempotence='.str_repeat('a',129).'&empreinte='.str_repeat('A',64))[0]===400,'HTTP GET clé trop longue refusée');
    exigerFixture($http('POST','', '{}','incorrect')[0]===401,'HTTP secret refusé');
    exigerFixture($http('POST','', '{}')[0]===422,'HTTP enveloppe invalide');
    $p=planFixture(80);$c=commandeFixture($p,'http-reelle');$env=json_decode($c,true);
    [$s,$r]=$http('POST','',$c);exigerFixture($s===200,'HTTP POST SQL réel '.jsonFixture([$s,$r]));
    exigerFixture($http('GET','?cleIdempotence=http-reelle&empreinte='.$env['empreinte'])===[200,$r],'HTTP GET reçu durable');
    exigerFixture($http('POST','',$c)===[200,$r],'HTTP répétition');
    exigerFixture($http('GET','?cleIdempotence=http-reelle&empreinte='.str_repeat('A',64))[0]===409,'HTTP conflit');
    $partiel=planFixture(81);$cp=commandeFixture($partiel,'http-partielle');$ep=json_decode($cp,true);
    terminerFixture(cliFixture($cp,'insert:identite'));
    [$s,$progression]=$http('GET','?cleIdempotence=http-partielle&empreinte='.$ep['empreinte']);
    exigerFixture($s===202 && $progression['etat']==='partielle','HTTP GET progression réelle');
    exigerFixture($http('POST','',$cp)[0]===200,'HTTP POST reprend processus interrompu');
    $bd->query('RENAME TABLE sync_publication_operations TO sync_publication_operations_indisponible');
    try {exigerFixture($http('GET','?cleIdempotence=absente&empreinte='.str_repeat('A',64))[0]===503,'HTTP stockage indisponible jamais 404');}
    finally {$bd->query('RENAME TABLE sync_publication_operations_indisponible TO sync_publication_operations');}
} finally {proc_terminate($serveur);proc_close($serveur);}
$p=planFixture(91);$c=commandeFixture($p,'preuve-alteree');terminerFixture(cliFixture($c,'insert:identite'));
$marqueur=hash('sha256','identite'."\0fixture-locale\0".$p['Joueurs'][0]['CleIdentite']);
$bd->query("UPDATE TableJoueur SET NomJoueur='Altération concurrente' WHERE syncCreationPublication=UNHEX('$marqueur')");
$avant=compteFixture('TableJoueur');exigerFixture($m->executer($c)[0]===409,'Marqueur retrouvé mais effet divergent refusé');
exigerFixture(compteFixture('TableJoueur')===$avant,'Effet divergent jamais recréé');
$p=planFixture(90);$avant=compteFixture('TableEquipe');
$bd->query('ALTER TABLE TableJoueur DROP INDEX uq_joueur_creation_publication');
try {
    try {$m->executer(commandeFixture($p,'contrainte-manquante'));exigerFixture(false,'Index manquant accepté');}
    catch(RuntimeException $e){exigerFixture(str_starts_with($e->getMessage(),'CONTRAINTE_UNIQUE_MANQUANTE:'),'Index UNIQUE obligatoire avant effet');}
    exigerFixture(compteFixture('TableEquipe')===$avant,'Aucun effet sans contrainte SQL');
} finally {$bd->query('ALTER TABLE TableJoueur ADD UNIQUE KEY uq_joueur_creation_publication(syncCreationPublication)');}
$bd->query('ALTER TABLE TableJoueur DROP INDEX uq_joueur_creation_publication, ADD UNIQUE KEY uq_joueur_creation_publication(syncCreationPublication(31))');
try {
    try {$m->executer(commandeFixture(planFixture(103),'index-prefixe'));exigerFixture(false,'Index préfixé accepté');}
    catch(RuntimeException $e){exigerFixture(str_starts_with($e->getMessage(),'CONTRAINTE_UNIQUE_MANQUANTE:'),'Index préfixé refusé avant effet');}
} finally {$bd->query('ALTER TABLE TableJoueur DROP INDEX uq_joueur_creation_publication, ADD UNIQUE KEY uq_joueur_creation_publication(syncCreationPublication)');}
require __DIR__ . '/publication_abonnements_sql_test.php';
require __DIR__ . '/publication_historique_sql_test.php';
require __DIR__ . '/publication_activation_sql_test.php';
require __DIR__ . '/publication_reconciliation_sql_test.php';
echo "$total vérifications SQL/HTTP réelles réussies sur MyISAM isolé : ".$bd->server_info.".\n";
