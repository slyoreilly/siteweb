<?php

declare(strict_types=1);

// Consultation transitoire : aucune dépendance aux événements, au statut ou à NOW().
const REQUETE_MATCH_PAR_ID = "
    SELECT match_id, matchIdRef, eq_dom, eq_vis, ligueRef, arenaId, `date`
      FROM TableMatch
     WHERE match_id = ? LIMIT 1";

function consulterMatchParId(mysqli $conn, int $matchId): ?array
{
    $requete = $conn->prepare(REQUETE_MATCH_PAR_ID);
    try {
        $requete->bind_param('i', $matchId);
        $requete->execute();
        $requete->bind_result($id, $reference, $locale, $visiteuse, $ligue, $surface, $date);
        if (!$requete->fetch()) {
            return null;
        }
        return ['match_id' => $id, 'matchIdRef' => $reference,
            'eq_dom' => $locale, 'eq_vis' => $visiteuse,
            'ligueRef' => $ligue, 'arenaId' => $surface, 'date' => $date];
    } finally {
        $requete->close();
    }
}

function reponseMatchParId(int $matchId, callable $consulter): array
{
    try {
        $match = $consulter($matchId);
        if ($match === null) {
            return [404, ['etat' => 'match_inexistant', 'matchId' => $matchId]];
        }
        $identifiant = static function ($valeur): ?int {
            return $valeur === null ? null : (int)$valeur;
        };
        return [200, ['etat' => 'match_trouve', 'match' => [
            'matchId' => $identifiant($match['match_id']),
            'matchIdRef' => $match['matchIdRef'],
            'equipeLocaleId' => $identifiant($match['eq_dom']),
            'equipeVisiteuseId' => $identifiant($match['eq_vis']),
            'ligueId' => $identifiant($match['ligueRef']),
            'surfaceId' => $identifiant($match['arenaId']),
            // DATETIME Legacy sans décalage : ne pas fabriquer un instant UTC.
            'datePrevueLocale' => $match['date'],
            'fuseauHoraire' => 'America/Toronto',
        ]]];
    } catch (Throwable $erreur) {
        error_log('[getMatchParId] ' . $erreur->getMessage());
        return [500, ['etat' => 'erreur_consultation']];
    }
}
