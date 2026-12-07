<?php
declare(strict_types=1);
// Vrais endpoints dans un serveur local jetable ; connexions remplacées par la fixture.
$racine = dirname(__DIR__, 2);
$temp = sys_get_temp_dir() . '/publication-generique-' . bin2hex(random_bytes(8));
mkdir($temp . '/scriptsphp', 0700, true);
mkdir($temp . '/intranet/scriptsintranet', 0700, true);
foreach (['scriptsphp/setGenerique.php', 'intranet/scriptsintranet/setGenerique.php'] as $f) {
    copy($racine . '/' . $f, $temp . '/' . $f);
}
file_put_contents($temp . '/scriptsphp/defenvvar.php', '<?php $conn=new mysqli("127.0.0.1","root","fixture-sportive","sportif");');
// L'API mysql retirée de PHP est adaptée uniquement dans ce banc de test.
file_put_contents($temp . '/compatibilite.php', '<?php
function mysql_connect($h,$u,$p) { $GLOBALS["fixture"]=new mysqli("127.0.0.1","root","fixture-sportive","sportif"); return true; }
function mysql_select_db($n) { return true; }
function mysql_query($sql) { return $GLOBALS["fixture"]->query($sql); }
function mysql_error() { return $GLOBALS["fixture"]->error; }
');
$socket=stream_socket_server('tcp://127.0.0.1:0',$errno,$erreur);
$adresse=stream_socket_get_name($socket,false);fclose($socket);
$serveur=proc_open([PHP_BINARY,'-d','auto_prepend_file="'.str_replace('\\','/',$temp).'/compatibilite.php"','-S',$adresse,'-t',$temp],
    [0=>['pipe','r'],1=>['file',$temp.'/serveur.log','a'],2=>['file',$temp.'/serveur.log','a']],$canaux,$temp);
$total=0;
function verifierGenerique($ok,$message): void {
    global $total;
    $total++;
    if (!$ok) throw new RuntimeException($message);
}
function appelerGenerique($route,$mode,$valeurs,$critere,$statut=200): string {
    global $adresse;
    $corps=http_build_query(['table'=>'TableEvenement0','mode'=>$mode,'valeur'=>json_encode($valeurs),'critere'=>$critere]);
    $contexte=stream_context_create(['http'=>['method'=>'POST','header'=>"Content-Type: application/x-www-form-urlencoded\r\n",
        'content'=>$corps,'ignore_errors'=>true,'timeout'=>3]]);
    $sortie=file_get_contents('http://'.$adresse.'/'.$route,false,$contexte);
    verifierGenerique(str_contains($http_response_header[0],(string)$statut),'Statut HTTP '.$route.' '.$mode.' : '.$sortie);
    return $sortie;
}
try {
    for($i=0;$i<50;$i++) {
        $pret=@stream_socket_client('tcp://'.$adresse,$errno,$erreur,.1);
        if($pret){fclose($pret);break;}
        usleep(100000);
    }
    $bd=new mysqli('127.0.0.1','root','fixture-sportive','sportif');
    $bd->query("INSERT INTO TableEvenement0 (event_id,match_event_id,joueur_event_ref,code,chrono,publicationSportiveCle) VALUES (90001,'generique',101,0,123,REPEAT('b',64))");
    $lire=fn()=>$bd->query('SELECT * FROM TableEvenement0 WHERE event_id=90001')->fetch_assoc();
    foreach (['scriptsphp/setGenerique.php','intranet/scriptsintranet/setGenerique.php'] as $route) {
        foreach ($route==='scriptsphp/setGenerique.php'?['creer','modif','ecrase']:['creer','modif'] as $mode) {
            foreach (['publicationSportiveCle','PUBLICATIONSPORTIVECLE','`publicationSportiveCle`'] as $champ) {
                foreach ([null,str_repeat('a',64)] as $valeur) {
                    $avant=$lire();
                    $sortie=appelerGenerique($route,$mode,['joueur_event_ref'=>103,$champ=>$valeur],'event_id=90001',422);
                    verifierGenerique($sortie==='CHAMP_PUBLICATION_SPORTIVE_RESERVE','Refus explicite du champ réservé');
                    verifierGenerique($lire()===$avant,'Refus sans écriture partielle');
                }
            }
        }
        appelerGenerique($route,'modif',['joueur_event_ref'=>102],'event_id=90001');
        verifierGenerique($lire()['joueur_event_ref']==102 && $lire()['publicationSportiveCle']===str_repeat('b',64),'Correction historique autorisée et clé préservée');
        $bd->query('UPDATE TableEvenement0 SET joueur_event_ref=101 WHERE event_id=90001');
        if ($route==='scriptsphp/setGenerique.php') {
            appelerGenerique($route,'ecrase',['joueur_event_ref'=>103],'event_id=90001');
            verifierGenerique($lire()['joueur_event_ref']==103 && $lire()['publicationSportiveCle']===str_repeat('b',64),'Mode ecrase historique préservé');
        }
        $id=$route==='scriptsphp/setGenerique.php'?90002:90003;
        appelerGenerique($route,'creer',['event_id'=>$id,'match_event_id'=>'generique','joueur_event_ref'=>101],'event_id='.$id);
        verifierGenerique($bd->query("SELECT publicationSportiveCle FROM TableEvenement0 WHERE event_id=$id")->fetch_assoc()===['publicationSportiveCle'=>null],'Création historique avec clé NULL');
    }
    appelerGenerique('scriptsphp/setGenerique.php','efface',[],'event_id=90001');
    verifierGenerique($lire()===null,'Suppression historique toujours autorisée');
    echo "$total vérifications endpoints génériques : OK\n";
} finally {
    proc_terminate($serveur);fclose($canaux[0]);proc_close($serveur);
    $fichiers=new RecursiveIteratorIterator(new RecursiveDirectoryIterator($temp,FilesystemIterator::SKIP_DOTS),RecursiveIteratorIterator::CHILD_FIRST);
    foreach($fichiers as $f) $f->isDir()?rmdir($f->getPathname()):unlink($f->getPathname());
    rmdir($temp);
}
