<?php
declare(strict_types=1);
// Vraies routes copiées avec connecteur fictif : ne charge jamais defenvvar privé.
$racine = dirname(__DIR__, 2);
$temp = sys_get_temp_dir() . '/sport-legacy-' . bin2hex(random_bytes(8));
mkdir($temp . '/api/lib', 0700, true);
mkdir($temp . '/scriptsphp', 0700, true);
foreach (['api/rechercherMatchs.php', 'api/getMatchSportif.php', 'api/lib/matchs_lecture_sportive.php',
    'api/lib/publication_lecture.php', 'api/lib/publication_activation.php', 'api/lib/publication_sportive.php', 'api/lib/penalites_officielles.php',
    'api/lib/evenements_avec_videos.php', 'scriptsphp/chargeSecrets.php'] as $fichier) {
    copy($racine . '/' . $fichier, $temp . '/' . $fichier);
}
copy(__DIR__ . '/matchs_sportifs_fixture.php', $temp . '/scriptsphp/defenvvar.php');
// mysqli_report est appelé avant le connecteur, comme avec l'extension réelle.
$amorce = 'function mysqli_report($mode) {} define("MYSQLI_REPORT_ERROR",1); define("MYSQLI_REPORT_STRICT",2);';
$fixture = file_get_contents($temp . '/scriptsphp/defenvvar.php');
$fixture = str_replace(["define('MYSQLI_REPORT_ERROR', 1);", "define('MYSQLI_REPORT_STRICT', 2);", 'function mysqli_report($mode) {}'], '', $fixture);
file_put_contents($temp . '/scriptsphp/defenvvar.php', $fixture);
$total = 0;
function appelerSport(string $route, array $get, int $statut, string $etat, string $methode = 'GET', string $secret = 'fixture', ?string $bearer = 'Bearer fixture', bool $repli = false): array {
    global $temp, $amorce, $total;
    $code = $amorce . 'register_shutdown_function(function(){ echo "|HTTP=" . (http_response_code() ?: 200); });'
        . 'putenv(' . var_export('LEGACY_MATCH_ACTIF_TOKEN=' . $secret, true) . ');'
        . '$_SERVER=' . var_export(['REQUEST_METHOD' => $methode] + ($bearer === null ? [] : [$repli ? 'REDIRECT_HTTP_AUTHORIZATION' : 'HTTP_AUTHORIZATION' => $bearer]), true) . ';'
        . '$_GET=' . var_export($get, true) . '; require ' . var_export($temp . '/api/' . $route . '.php', true) . ';';
    $processus = proc_open([PHP_BINARY, '-r', $code], [1 => ['pipe', 'w'], 2 => ['pipe', 'w']], $canaux);
    $sortie = stream_get_contents($canaux[1]); $erreurs = stream_get_contents($canaux[2]);
    fclose($canaux[1]); fclose($canaux[2]);
    $retour = proc_close($processus);
    [$json, $http] = array_pad(explode('|HTTP=', $sortie), 2, '');
    $corps = json_decode($json, true);
    if ($retour !== 0 || (int)$http !== $statut || ($corps['etat'] ?? null) !== $etat) {
        throw new RuntimeException($route . ' : ' . $sortie . ' ' . $erreurs);
    }
    $total++;
    return $corps;
}
try {
    foreach (['rechercherMatchs', 'getMatchSportif'] as $route) {
        appelerSport($route, [], 405, 'methode_non_autorisee', 'POST');
        appelerSport($route, [], 503, 'service_non_configure', 'GET', '');
        appelerSport($route, [], 401, 'non_autorise', 'GET', 'fixture', null);
        appelerSport($route, [], 401, 'non_autorise', 'GET', 'fixture', 'Bearer incorrect');
        appelerSport($route, [], 400, 'parametre_invalide');
    }
    appelerSport('getMatchSportif', ['matchId' => ['24116']], 400, 'parametre_invalide');
    appelerSport('getMatchSportif', ['matchId' => '42'], 404, 'match_inexistant');
    $sport = appelerSport('getMatchSportif', ['matchId' => '24116'], 200, 'ok', 'GET', 'fixture', 'bearer fixture', true);
    if (count($sport['evenements']) !== 6) throw new RuntimeException('Lecture incomplète');
    $page = appelerSport('rechercherMatchs', ['date' => '2026-12-02', 'limit' => '1'], 200, 'ok');
    if (!$page['suite'] || count($page['matchs']) !== 1 || $page['prochainApresMatchId'] !== 24116) throw new RuntimeException('Pagination');
    $suite = appelerSport('rechercherMatchs', ['date' => '2026-12-02', 'limit' => '1', 'apresMatchId' => '24116'], 200, 'ok');
    if ($suite['suite'] || $suite['matchs'][0]['match_id'] !== 24117) throw new RuntimeException('Page suivante');
    appelerSport('rechercherMatchs', ['date' => '2026-02-30'], 400, 'parametre_invalide');
    appelerSport('rechercherMatchs', ['date' => '2000-01-01'], 200, 'ok');
    // Panne SQL explicite, aucune fuite de détail technique.
    file_put_contents($temp . '/scriptsphp/defenvvar.php', '<?php throw new RuntimeException("SQL_FICTIF_SECRET");');
    foreach (['rechercherMatchs' => ['date' => '2026-12-02'], 'getMatchSportif' => ['matchId' => '24116']] as $route => $get) {
        $erreur = appelerSport($route, $get, 500, 'erreur_consultation');
        if ($erreur !== ['etat' => 'erreur_consultation']) throw new RuntimeException('Détail SQL exposé');
    }
    echo "$total vérifications des routes sportives : OK\n";
} finally {
    $fichiers = new RecursiveIteratorIterator(new RecursiveDirectoryIterator($temp, FilesystemIterator::SKIP_DOTS), RecursiveIteratorIterator::CHILD_FIRST);
    foreach ($fichiers as $f) { $f->isDir() ? rmdir($f->getPathname()) : unlink($f->getPathname()); }
    rmdir($temp);
}
