<?php
declare(strict_types=1);
require_once __DIR__ . '/lib/publication_lecture.php';

// Même connexion et même authentification que la recherche, sans filtre d'inscription.
// Seule une lecture complète vide démontre l'absence de l'identité exacte.
try {
    $conn = publicationConnexion();
    $id = publicationEntier('joueurId');
    $lignes = publicationLire($conn,
        'SELECT joueur_id AS id, NomJoueur AS nom, NumeroJoueur AS numeroChandail, position FROM TableJoueur WHERE joueur_id = ?',
        'i', [$id]);
    $joueurs = array_map('publicationJoueur', $lignes);
    $conn->rollback();
    publicationRepondre(200, $joueurs);
} catch (Throwable $erreur) { publicationErreur($erreur); }
