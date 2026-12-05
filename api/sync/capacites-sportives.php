<?php
declare(strict_types=1);
require_once __DIR__ . '/../lib/publication_lecture.php';
require_once __DIR__ . '/../lib/publication_sportive.php';

try {
    $conn = publicationConnexion();
    $capacites = ['versions' => ['publication-sportive-v1'], 'penalitesOfficielles' => false];
    if (PenalitesOfficielles::disponibles($conn)) {
        $id = publicationEntier('matchLegacyId');
        $match = publicationLire($conn, 'SELECT * FROM TableMatch WHERE match_id=?', 'i', [$id]);
        if (!$match) publicationRepondre(404, ['etat' => 'match_absent']);
        $motifs = [];
        $motifContexte = null;
        try { $motifs = PenalitesOfficielles::motifsDisponibles($conn, $match[0]); }
        catch (DomainException $e) { $motifContexte = $e->getMessage(); }
        $capacites['versions'][] = 'publication-sportive-v2';
        $capacites['penalitesOfficielles'] = count($motifs) > 0;
        $capacites['matchLegacyId'] = $id;
        $capacites['motifsPrisEnCharge'] = $motifs;
        $capacites['lecture'] = 'penalitesOfficielles';
        $capacites['typeIdentifiant'] = 'penalite_officielle';
        $capacites['motif'] = $motifContexte;
    } else {
        $capacites['motif'] = 'MIGRATION_PUBLICATION_SPORTIVE_V2_REQUISE';
    }
    $conn->rollback();
    publicationRepondre(200, $capacites);
} catch (Throwable $e) {
    error_log('[capacites-sportives] ' . $e->getMessage());
    publicationRepondre(503, ['etat' => 'capacites_indisponibles']);
}
