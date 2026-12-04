<?php

declare(strict_types=1);

require_once __DIR__ . '/lib/match_par_id.php';

header('Content-Type: application/json; charset=utf-8');
header('Cache-Control: no-store');

function envoyerReponseMatchParId(int $code, array $corps): void
{
    http_response_code($code);
    echo json_encode($corps, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
}

if (($_SERVER['REQUEST_METHOD'] ?? '') !== 'GET') {
    header('Allow: GET');
    envoyerReponseMatchParId(405, ['etat' => 'methode_non_autorisee']);
    return;
}

// Même accès interservices que getMatchActifParSurface.php.
require_once __DIR__ . '/../scriptsphp/chargeSecrets.php';
$jetonAttendu = getenv('LEGACY_MATCH_ACTIF_TOKEN');
if ($jetonAttendu === false || trim($jetonAttendu) === '') {
    envoyerReponseMatchParId(503, ['etat' => 'service_non_configure']);
    return;
}
$autorisation = $_SERVER['HTTP_AUTHORIZATION'] ?? $_SERVER['REDIRECT_HTTP_AUTHORIZATION'] ?? '';
if (!preg_match('/^Bearer ([^\s]+)$/iD', $autorisation, $jeton)
    || !hash_equals($jetonAttendu, $jeton[1])) {
    header('WWW-Authenticate: Bearer');
    envoyerReponseMatchParId(401, ['etat' => 'non_autorise']);
    return;
}

$matchId = filter_var($_GET['matchId'] ?? null, FILTER_VALIDATE_INT, [
    'options' => ['min_range' => 1, 'max_range' => 2147483647],
]);
if ($matchId === false) {
    envoyerReponseMatchParId(400, ['etat' => 'match_id_invalide']);
    return;
}

[$code, $corps] = reponseMatchParId($matchId, static function (int $matchId): ?array {
    mysqli_report(MYSQLI_REPORT_ERROR | MYSQLI_REPORT_STRICT);
    require __DIR__ . '/../scriptsphp/defenvvar.php';
    return consulterMatchParId($conn, $matchId);
});
envoyerReponseMatchParId($code, $corps);
