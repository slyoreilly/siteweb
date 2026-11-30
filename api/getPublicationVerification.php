<?php
declare(strict_types=1);
require_once __DIR__ . '/lib/publication_verification.php';
require_once __DIR__ . '/lib/publication_activation.php';
try {
    $conn = publicationConnexion();
    $version = $_GET['version'] ?? 'verification-identifiants-v1';
    if (!in_array($version, ['verification-identifiants-v1', 'verification-historique-v1'], true))
        publicationRepondre(400, ['etat'=>'version_invalide']);
    // Identité résolue par le protocole, sans configuration d'instance.
    $instance = publicationInstanceConfiguree();
    $ligue = publicationEntier('ligueId');
    $saison = publicationEntier('saisonId');
    $equipe = publicationEntier('equipeId', true);
    if (($equipe === null && ($_GET['creerEquipe'] ?? null) !== '1')
        || ($equipe !== null && isset($_GET['creerEquipe']))) {
        publicationRepondre(400, ['etat' => 'parametre_invalide', 'detail' => 'equipeId ou creerEquipe=1 requis']);
    }
    try { $ids = publicationIdentifiantsExacts($_GET['joueurIds'] ?? null); }
    catch (InvalidArgumentException $erreur) {
        publicationRepondre(400, ['etat' => 'parametre_invalide', 'detail' => $erreur->getMessage()]);
    }
    [$sql, $types, $valeurs] = publicationRequeteVerification($ligue, $saison, $equipe, $ids);
    $lignes = publicationLire($conn, $sql, $types, $valeurs);
    $resultat = publicationConstruireVerification($instance, $ligue, $saison, $equipe, $ids, $lignes, $version === 'verification-historique-v1');
    $conn->rollback();
    publicationRepondre(200, $resultat);
} catch (Throwable $erreur) { publicationErreur($erreur); }
