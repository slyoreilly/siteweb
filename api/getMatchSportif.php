<?php
declare(strict_types=1);
require_once __DIR__ . '/lib/matchs_lecture_sportive.php';
matchsSportifsAuthentifier();
$id = publicationEntier('matchId');
try {
    $conn = publicationConnexion();
    $match = consulterMatchSportif($conn, $id);
    $conn->rollback();
    publicationRepondre($match === null ? 404 : 200,
        $match ?? ['etat' => 'match_inexistant', 'matchId' => $id]);
} catch (Throwable $e) {
    if (isset($conn)) {
        try { $conn->rollback(); } catch (Throwable $annulation) {
            error_log('[getMatchSportif] Annulation impossible : ' . $annulation->getMessage());
        }
    }
    error_log('[getMatchSportif] ' . $e->getMessage());
    publicationRepondre(500, ['etat' => 'erreur_consultation']);
}
