<?php
declare(strict_types=1);
// Les vraies routes sont copiées dans un document root jetable, sans secrets réels.
$racine = dirname(__DIR__, 2);
$temp = sys_get_temp_dir() . '/publication-sportive-' . bin2hex(random_bytes(8));
mkdir($temp . '/api/sync', 0700, true);
mkdir($temp . '/api/lib', 0700, true);
mkdir($temp . '/scriptsphp', 0700, true);
foreach (['api/sync/publication-sportive.php', 'api/lib/publication_sportive.php', 'api/lib/penalites_officielles.php',
    'api/lib/publication_lecture.php', 'api/lib/publication_activation.php'] as $f) {
    copy($racine . '/' . $f, $temp . '/' . $f);
}
file_put_contents($temp . '/scriptsphp/chargeSecrets.php', '<?php /* aucun secret */');
file_put_contents($temp . '/scriptsphp/defenvvar.php', '<?php $conn=new mysqli("127.0.0.1","root","fixture-sportive","sportif");');
$serveur = proc_open([PHP_BINARY, '-S', '127.0.0.1:18739', '-t', $temp],
    [0=>['pipe','r'],1=>['file',$temp.'/serveur.log','a'],2=>['file',$temp.'/serveur.log','a']],
    $canaux, $temp, array_replace(getenv(), ['LEGACY_MATCH_ACTIF_TOKEN'=>'fixture']));
$total=0;
function appeler(string $methode, string $corps, int $attendu, ?string $jeton='fixture'): array {
    global $total;
    $entetes="Content-Type: application/json\r\n" . ($jeton===null?'':"Authorization: Bearer $jeton\r\n");
    $contexte=stream_context_create(['http'=>['method'=>$methode,'header'=>$entetes,'content'=>$corps,'ignore_errors'=>true,'timeout'=>3]]);
    $json=file_get_contents('http://127.0.0.1:18739/api/sync/publication-sportive.php',false,$contexte);
    if (!str_contains($http_response_header[0], (string)$attendu)) throw new RuntimeException('Statut : '.implode(' / ',$http_response_header).' '.$json);
    if (!in_array('Cache-Control: no-store',$http_response_header,true)) throw new RuntimeException('Cache HTTP');
    $total++;
    return json_decode($json,true,64,JSON_THROW_ON_ERROR);
}
try {
    for($i=0;$i<50;$i++) {
        $socket=@fsockopen('127.0.0.1',18739,$errno,$erreur,.1);
        if($socket){fclose($socket);break;}
        usleep(100000);
    }
    appeler('GET','',405);
    appeler('POST','{}',401,null);
    appeler('POST','{}',401,'incorrect');
    appeler('POST','{',422);
    appeler('POST','null',422);
    appeler('POST',str_repeat('a',1048577),413);
    $bd=new mysqli('127.0.0.1','root','fixture-sportive','sportif');
    $avant=$bd->query('SELECT * FROM TableMatch WHERE match_id=1')->fetch_assoc();
    $d=['version'=>'publication-sportive-v1','matchLegacyId'=>1,'matchIdRef'=>'ref',
        'operations'=>[['cle'=>'route-score','action'=>'modifier_match','confirmee'=>true,'avant'=>$avant,'valeurs'=>['score_vis'=>8]]]];
    $corps=json_encode($d,JSON_THROW_ON_ERROR);
    $r=appeler('POST',$corps,200);
    if($r['operations'][0]['etat']!=='appliquee') throw new RuntimeException('Publication HTTP réelle');
    $r=appeler('POST',$corps,200);
    if(!$r['operations'][0]['rejouee']) throw new RuntimeException('Rejeu HTTP');
    $d['matchIdRef']='autre';
    appeler('POST',json_encode($d),409);
    file_put_contents($temp.'/scriptsphp/defenvvar.php','<?php throw new RuntimeException("CONNEXION_INTERDITE");');
    appeler('POST','{}',401,'incorrect'); // L'authentification précède toute connexion.
    echo "$total vérifications route publication sportive : OK\n";
} finally {
    proc_terminate($serveur); fclose($canaux[0]); proc_close($serveur);
    $fichiers=new RecursiveIteratorIterator(new RecursiveDirectoryIterator($temp,FilesystemIterator::SKIP_DOTS),RecursiveIteratorIterator::CHILD_FIRST);
    foreach($fichiers as $f) $f->isDir()?rmdir($f->getPathname()):unlink($f->getPathname());
    rmdir($temp);
}
