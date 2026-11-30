<?php
// Routes de découverte réelles, authentifiées ; comparaison de toutes les tables métier/journaux.
$photographier=static function() use($bd):array {
    $etat=[];
    foreach(['TableEquipe','TableJoueur','abonEquipeLigue','abonJoueurEquipe','abonJoueurLigue','sync_publication_operations','sync_publication_cles','sync_publication_sous_operations'] as $table)
        $etat[$table]=$bd->query("SELECT * FROM $table")->fetch_all(MYSQLI_ASSOC);
    return $etat;
};
$avant=$photographier();
$serveur=proc_open([PHP_BINARY,'-d','auto_prepend_file=/projet/test/unit/publication_v2_prepend.php','-S','127.0.0.1:18765','-t','/projet'],[1=>['file','/tmp/publication-http.log','a'],2=>['file','/tmp/publication-http.log','a']],$pipes);
try {
    for($i=0;$i<100;$i++){ $sock=@fsockopen('127.0.0.1',18765);if($sock){fclose($sock);break;}usleep(20000); }
    $lire=static function(string $parametres):array {
        $ctx=stream_context_create(['http'=>['header'=>"Authorization: Bearer fixture-secrete-locale\r\n",'ignore_errors'=>true,'timeout'=>10]]);
        $texte=file_get_contents('http://127.0.0.1:18765/api/getPublicationEquipes.php?'.$parametres,false,$ctx);
        preg_match('/HTTP\/\S+ (\d+)/',$http_response_header[0],$m);
        return [(int)$m[1],json_decode($texte,true)];
    };
    [$s,$r]=$lire('ligueId=1&saisonId=2&mode=historique');
    exigerFixture($s===200 && count($r['equipes'])===10 && $r['total']>10 && $r['aSuivante'] && !$r['listeExhaustive'],'Pagination historique compacte explicite '.jsonFixture([$s,$r]));
    [$s,$suivante]=$lire('ligueId=1&saisonId=2&mode=historique&page=2');
    exigerFixture($s===200 && !array_intersect(array_column($r['equipes'],'id'),array_column($suivante['equipes'],'id')),'Pages sans doublon');
    [$s,$r]=$lire('ligueId=1&saisonId=2&mode=historique&recherche=Homonyme%20historique');
    exigerFixture($s===200 && count($r['equipes'])===2 && $r['total']===2 && $r['listeExhaustive'],'Recherche homonymes distincts');
    exigerFixture(count(array_unique(array_column($r['equipes'],'id')))===2,'Identifiants homonymes conservés');
    exigerFixture(in_array('creation',array_column(array_column($r['equipes'],'abonnementEquipeLigue'),'effet'),true),'Retour historique visible sans couverture saison');
    exigerFixture($lire('ligueId=1&saisonId=2&mode=historique&recherche=%25')[1]['total']===0,'Recherche littérale sans joker');
    exigerFixture($lire('ligueId=1&saisonId=2&mode=historique&taillePage=101')[0]===400,'Pagination bornée');
    exigerFixture($lire('ligueId=2&saisonId=2&mode=historique')[0]===422,'Saison hors ligue refusée en découverte');
    [$s,$r]=$lire('ligueId=1&saisonId=2');
    exigerFixture($s===200 && array_is_list($r),'Contrat de liste saison historique inchangé');
    exigerFixture($avant===$photographier(),'Recherches et sélections sans aucune écriture');
} finally {proc_terminate($serveur);proc_close($serveur);}
