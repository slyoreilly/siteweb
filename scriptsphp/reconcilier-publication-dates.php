<?php
declare(strict_types=1);
if (PHP_SAPI !== 'cli') { http_response_code(404); exit; }
if ($argc !== 3) {
    fwrite(STDERR, "Usage : php scriptsphp/reconcilier-publication-dates.php commande-originale.json autorisation.json\n");
    exit(2);
}
require_once __DIR__ . '/../api/lib/publication_moteur.php';
try {
    $corps = file_get_contents($argv[1]);
    $autorisation = json_decode(file_get_contents($argv[2]), true, 64, JSON_THROW_ON_ERROR);
    mysqli_report(MYSQLI_REPORT_ERROR | MYSQLI_REPORT_STRICT);
    require __DIR__ . '/defenvvar.php';
    [$statut, $resultat] = PublicationMoteur::pourDestinationConfiguree($conn)->reconcilierDates($corps, $autorisation);
    echo json_encode($resultat, JSON_THROW_ON_ERROR | JSON_UNESCAPED_UNICODE) . PHP_EOL;
    exit($statut === 202 ? 0 : 1);
} catch (Throwable $e) {
    fwrite(STDERR, $e->getMessage() . PHP_EOL);
    exit(1);
}
