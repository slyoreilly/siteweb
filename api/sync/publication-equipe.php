<?php
declare(strict_types=1);
require_once __DIR__ . '/../lib/publication_lecture.php';
require_once __DIR__ . '/../lib/publication_activation.php';

// Authentification avant toute résolution ou connexion de publication.
try {
    if (!in_array($_SERVER['REQUEST_METHOD'] ?? '', ['GET', 'POST'], true)) {
        header('Allow: GET, POST');
        publicationRepondre(405, ['etat' => 'methode_non_autorisee']);
    }
    publicationAuthentifier();
    if (PHP_SAPI === 'cli-server' && in_array($_SERVER['REMOTE_ADDR'] ?? '', ['127.0.0.1', '::1'], true)
        && isset($publicationMoteurLocal) && $publicationMoteurLocal instanceof PublicationMoteurLocal) {
        $moteur = $publicationMoteurLocal;
    } else {
        if (($_SERVER['REQUEST_METHOD'] === 'POST' && !publicationEcrituresActivees())
            || PUBLICATION_DESTINATION_APPROUVEE_SHA256 === '') {
            publicationRepondre(503, ['etat' => 'ECRITURES_BLOQUEES',
                'detail' => 'Destination à attester dans le code et première écriture à autoriser séparément.']);
        }
        require_once __DIR__ . '/../lib/publication_moteur.php';
        publicationInstanceConfiguree();
        mysqli_report(MYSQLI_REPORT_ERROR | MYSQLI_REPORT_STRICT);
        // Source de connexion identique aux recherches et vérifications Legacy.
        require __DIR__ . '/../../scriptsphp/defenvvar.php';
        $moteur = PublicationMoteur::pourDestinationConfiguree($conn);
    }
    try {
        if ($_SERVER['REQUEST_METHOD'] === 'GET' && (!is_string($_GET['cleIdempotence'] ?? null)
            || !is_string($_GET['empreinte'] ?? null))) publicationRepondre(400, ['etat' => 'CONSULTATION_INVALIDE']);
        [$statut, $reponse] = $_SERVER['REQUEST_METHOD'] === 'GET'
            ? $moteur->consulter((string)($_GET['cleIdempotence'] ?? ''), (string)($_GET['empreinte'] ?? ''))
            : $moteur->executer(file_get_contents('php://input'));
        publicationRepondre($statut, $reponse);
    } catch (InvalidArgumentException | JsonException $erreur) {
        publicationRepondre(422, ['etat' => $erreur->getMessage()]);
    }
} catch (Throwable $erreur) {
    if (in_array($erreur->getMessage(), ['DESTINATION_NON_CONFIGUREE', 'DESTINATION_NON_APPROUVEE'], true)) {
        publicationRepondre(503, ['etat' => $erreur->getMessage(),
            'detail' => 'La destination Legacy configurée ne correspond pas à la destination approuvée.']);
    }
    publicationErreur($erreur);
}
