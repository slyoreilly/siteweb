<?php
declare(strict_types=1);
if (PHP_SAPI !== 'cli') { http_response_code(404); exit; }
require_once __DIR__ . '/../api/lib/migration_publication_sportive.php';
try {
    mysqli_report(MYSQLI_REPORT_ERROR | MYSQLI_REPORT_STRICT);
    // Connexion d'installation déjà utilisée par l'application, aucun nouveau paramètre.
    require __DIR__ . '/../scriptsphp/defenvvar.php';
    $conn->set_charset('utf8mb4');
    MigrationPublicationSportive::installer($conn);
    echo "Migrations publication sportive v1/v2 installées et vérifiées.\n";
} catch (Throwable $e) {
    fwrite(STDERR, 'Échec de migration publication sportive : ' . $e->getMessage() . PHP_EOL);
    exit(1);
}
