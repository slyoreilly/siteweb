<?php
declare(strict_types=1);
// Serveur HTTP jetable, connecteur de fixture uniquement, jamais defenvvar réel.
$racine = dirname(__DIR__, 2);
$temp = sys_get_temp_dir() . '/capacites-sportives-' . bin2hex(random_bytes(8));
mkdir($temp . '/api/sync', 0700, true);
mkdir($temp . '/api/lib', 0700, true);
mkdir($temp . '/scriptsphp', 0700, true);
foreach (['api/sync/capacites-sportives.php','api/sync/publication-sportive.php',
    'api/lib/publication_lecture.php','api/lib/publication_activation.php','api/lib/publication_sportive.php', 'api/lib/penalites_officielles.php'] as $fichier) {
    copy($racine . '/' . $fichier, $temp . '/' . $fichier);
}
file_put_contents($temp . '/scriptsphp/chargeSecrets.php', '<?php /* fixture */');
file_put_contents($temp . '/scriptsphp/defenvvar.php', '<?php $conn=new mysqli("127.0.0.1","root","fixture-sportive","recette_sportive");');
$allocation = stream_socket_server('tcp://127.0.0.1:0');
$adresse = stream_socket_get_name($allocation, false);
fclose($allocation);
$total = 0;
function requeteCapacite(string $chemin, int $statut, ?array $donnees=null, ?string $jeton='fixture'): array {
    global $total, $adresse;
    $contexte = stream_context_create(['http'=>['method'=>$donnees === null ? 'GET' : 'POST',
        'header'=>"Content-Type: application/json\r\n" . ($jeton === null ? '' : "Authorization: Bearer $jeton\r\n"),
        'content'=>$donnees === null ? '' : json_encode($donnees, JSON_THROW_ON_ERROR), 'ignore_errors'=>true, 'timeout'=>3]]);
    $corps = file_get_contents('http://' . $adresse . '/api/sync/' . $chemin, false, $contexte);
    if (!str_contains($http_response_header[0], (string)$statut)) throw new RuntimeException($corps . ' : ' . implode(' / ', $http_response_header));
    if (!in_array('Cache-Control: no-store', $http_response_header, true)) throw new RuntimeException('Cache HTTP');
    $total++;
    return json_decode($corps, true, 64, JSON_THROW_ON_ERROR);
}
try {
    foreach ([false,true] as $installee) {
        $base=$installee?'recette_sportive':'sportif';
        file_put_contents($temp . '/scriptsphp/defenvvar.php', '<?php $conn=new mysqli("127.0.0.1","root","fixture-sportive","'.$base.'");');
        $environnement=getenv();
        unset($environnement['LEGACY_PENALITES_OFFICIELLES_V2']);
        $environnement['LEGACY_MATCH_ACTIF_TOKEN']='fixture';
        $serveur = proc_open([PHP_BINARY,'-S',$adresse,'-t',$temp],
            [0=>['pipe','r'],1=>['file',$temp.'/serveur.log','a'],2=>['file',$temp.'/serveur.log','a']],
            $canaux, $temp, $environnement);
        try {
            for ($i=0;$i<50;$i++) {
                $socket=@stream_socket_client('tcp://'.$adresse,$errno,$erreur,.1);
                if ($socket) { fclose($socket); break; }
                usleep(100000);
            }
            requeteCapacite('capacites-sportives.php',401,null,null);
            requeteCapacite('capacites-sportives.php',405,[]);
            $capacite = requeteCapacite('capacites-sportives.php?matchLegacyId=24116',200);
            if ($capacite['penalitesOfficielles'] !== $installee) throw new RuntimeException('Disponibilité après migration normale');
            $demande = ['version'=>'publication-sportive-v2','matchLegacyId'=>24116,'matchIdRef'=>'ref-distincte',
                'operations'=>[['cle'=>'http:penalite','action'=>'ajouter_penalite_officielle','confirmee'=>true,
                    'valeurs'=>['joueur_event_ref'=>103,'equipe_event_id'=>71,'categorieOfficielle'=>'MINEURE',
                        'codeOfficiel'=>'A80','periodeOfficielle'=>'1','tempsOfficiel'=>'07:00'],
                    'source'=>['type'=>'feuille_acroform_confirmee','matchBackendId'=>'00000000-0000-0000-0000-000000000001',
                        'empreinteOfficielle'=>str_repeat('a',64),'ligne'=>'3']]]];
            if (!$installee) {
                if ($capacite['versions'] !== ['publication-sportive-v1']) throw new RuntimeException('Migration absente');
                $r = requeteCapacite('publication-sportive.php',409,$demande);
                if ($r['etat'] !== 'MIGRATION_PUBLICATION_SPORTIVE_V2_REQUISE') throw new RuntimeException('Migration requise');
            } else {
                if (!in_array('publication-sportive-v2',$capacite['versions'],true)
                    || array_column($capacite['motifsPrisEnCharge'],'codeOfficiel') !== ['A44','A52','A53','A61','A80']) throw new RuntimeException('Catalogue contextualisé annoncé');
                requeteCapacite('capacites-sportives.php',400);
                requeteCapacite('capacites-sportives.php?matchLegacyId=999999',404);
                $r = requeteCapacite('publication-sportive.php',200,$demande);
                if ($r['version'] !== 'publication-sportive-v2' || $r['operations'][0]['etat'] !== 'appliquee'
                    || $r['operations'][0]['typeCible'] !== 'penalite_officielle') throw new RuntimeException('Publication officielle HTTP');
                $r = requeteCapacite('publication-sportive.php',200,$demande);
                if (!$r['operations'][0]['rejouee']) throw new RuntimeException('Rejeu officiel HTTP');
                $demande['operations'][0]['cle'] = 'http:code-inconnu';
                $demande['operations'][0]['valeurs']['codeOfficiel'] = 'A99';
                $r = requeteCapacite('publication-sportive.php',200,$demande)['operations'][0];
                if ($r['motif'] !== 'CODE_OFFICIEL_NON_PRIS_EN_CHARGE:A99:MINEURE'
                    || $r['categorie'] !== 'limite_integration' || $r['responsable'] !== 'agent-siteweb') throw new RuntimeException('Refus technique précis');
            }
        } finally {
            proc_terminate($serveur);
            foreach ($canaux as $canal) if (is_resource($canal)) fclose($canal);
            proc_close($serveur);
        }
    }
    echo "$total vérifications HTTP capacité et pénalités officielles : OK\n";
} finally {
    if (realpath(dirname($temp)) !== realpath(sys_get_temp_dir()) || !str_starts_with(basename($temp), 'capacites-sportives-')) {
        throw new RuntimeException('Nettoyage hors du répertoire temporaire attendu');
    }
    $fichiers = new RecursiveIteratorIterator(new RecursiveDirectoryIterator($temp,FilesystemIterator::SKIP_DOTS),RecursiveIteratorIterator::CHILD_FIRST);
    foreach ($fichiers as $fichier) $fichier->isDir() ? rmdir($fichier->getPathname()) : unlink($fichier->getPathname());
    rmdir($temp);
}
