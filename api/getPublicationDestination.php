<?php
declare(strict_types=1);
require_once __DIR__ . '/lib/publication_lecture.php';

// Découverte interservices de l'instance déjà configurée. Aucun paramètre
// ne permet de choisir un serveur, une base ou une instance de remplacement.
try {
    $conn = publicationConnexion();
    $instance = publicationInstanceConfiguree();
    $conn->rollback();
    publicationRepondre(200, ['version' => 'destination-publication-v1', 'instance' => $instance]);
} catch (Throwable $erreur) { publicationErreur($erreur); }
