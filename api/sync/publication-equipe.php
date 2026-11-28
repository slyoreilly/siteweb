<?php
declare(strict_types=1);
require_once __DIR__ . '/../lib/publication_lecture.php';

// La seule capacité d'exécution est injectée par le lanceur de test CLI local.
// Aucun fichier de configuration déployé ni variable d'environnement ne l'active.
try {
    if (!in_array($_SERVER['REQUEST_METHOD'] ?? '', ['GET', 'POST'], true)) {
        header('Allow: GET, POST');
        publicationRepondre(405, ['etat' => 'methode_non_autorisee']);
    }
    publicationAuthentifier();
    if (PHP_SAPI === 'cli-server' && in_array($_SERVER['REMOTE_ADDR'] ?? '', ['127.0.0.1', '::1'], true)
        && isset($publicationMoteurLocal) && $publicationMoteurLocal instanceof PublicationMoteurLocal) {
        try {
            if ($_SERVER['REQUEST_METHOD'] === 'GET' && (!is_string($_GET['cleIdempotence'] ?? null)
                || !is_string($_GET['empreinte'] ?? null))) publicationRepondre(400, ['etat' => 'CONSULTATION_INVALIDE']);
            [$statut, $reponse] = $_SERVER['REQUEST_METHOD'] === 'GET'
                ? $publicationMoteurLocal->consulter((string)($_GET['cleIdempotence'] ?? ''), (string)($_GET['empreinte'] ?? ''))
                : $publicationMoteurLocal->executer(file_get_contents('php://input'));
            publicationRepondre($statut, $reponse);
        } catch (InvalidArgumentException | JsonException $erreur) {
            publicationRepondre(422, ['etat' => $erreur->getMessage()]);
        }
    }
    publicationRepondre(503, ['etat' => 'ECRITURES_BLOQUEES',
        'detail' => 'Activation deployee interdite ; migrations, permissions et pilote a autoriser.']);
} catch (Throwable $erreur) { publicationErreur($erreur); }
