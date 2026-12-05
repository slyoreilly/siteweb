<?php
declare(strict_types=1);
require_once __DIR__ . '/../lib/publication_lecture.php';
require_once __DIR__ . '/../lib/publication_sportive.php';

try {
    if (($_SERVER['REQUEST_METHOD'] ?? '') !== 'POST') {
        header('Allow: POST');
        publicationRepondre(405, ['etat' => 'methode_non_autorisee']);
    }
    publicationAuthentifier();
    $corps = file_get_contents('php://input', false, null, 0, 1048577);
    if (strlen($corps) > 1048576) publicationRepondre(413, ['etat' => 'demande_trop_volumineuse']);
    $demande = json_decode($corps, true, 64, JSON_THROW_ON_ERROR);
    if (!is_array($demande)) throw new InvalidArgumentException('DEMANDE_INVALIDE');
    mysqli_report(MYSQLI_REPORT_ERROR | MYSQLI_REPORT_STRICT);
    require __DIR__ . '/../../scriptsphp/defenvvar.php';
    $conn->set_charset('utf8mb4');
    publicationRepondre(200, (new PublicationSportive($conn))->publier($demande));
} catch (InvalidArgumentException | JsonException $e) {
    publicationRepondre(422, ['etat' => 'demande_invalide']);
} catch (DomainException $e) {
    publicationRepondre(409, ['etat' => $e->getMessage()]);
} catch (Throwable $e) {
    error_log('[publication-sportive] ' . $e->getMessage());
    publicationRepondre(503, ['etat' => 'publication_indisponible']);
}
