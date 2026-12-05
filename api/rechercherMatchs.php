<?php
declare(strict_types=1);
require_once __DIR__ . '/lib/matchs_lecture_sportive.php';
matchsSportifsAuthentifier();
try {
    $p = matchsSportifsParametres($_GET);
} catch (InvalidArgumentException $e) {
    publicationRepondre(400, ['etat' => 'parametre_invalide', 'parametre' => $e->getMessage()]);
}
try {
    $conn = publicationConnexion();
    [$sql, $types, $valeurs] = matchsSportifsRequete($p);
    $matchs = publicationLire($conn, $sql, $types, $valeurs);
    $suite = count($matchs) > $p['limit'];
    if ($suite) array_pop($matchs);
    $conn->rollback();
    publicationRepondre(200, ['etat' => 'ok', 'version' => 'recherche-matchs-legacy-v1',
        'criteres' => $p, 'fuseauHoraire' => 'America/Toronto',
        'matchs' => array_map('matchSportifResume', $matchs), 'suite' => $suite,
        'prochainApresMatchId' => $suite ? $matchs[count($matchs) - 1]['match_id'] : null]);
} catch (Throwable $e) {
    if (isset($conn)) {
        try { $conn->rollback(); } catch (Throwable $annulation) {
            error_log('[rechercherMatchs] Annulation impossible : ' . $annulation->getMessage());
        }
    }
    error_log('[rechercherMatchs] ' . $e->getMessage());
    publicationRepondre(500, ['etat' => 'erreur_consultation']);
}
