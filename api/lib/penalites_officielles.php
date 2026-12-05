<?php
declare(strict_types=1);

/** Catalogue livré avec l'application, sans activation ni paramétrage par ligue. */
final class PenalitesOfficielles
{
    public const CATALOGUE = 'HQ:2026-2027:legacy-v1';
    public const SOURCE_HQ = 'https://media.publicationsports.com/509/1f19753d-3609-6396-bbc5-0242ac120003';
    // Projections vers les motifs Legacy, jamais vers les IDs techniques EventType.
    // A61 et A80 ont des libellés Legacy plus larges : conserver les faits HQ exacts.
    public const MOTIFS = [
        'A44' => ['souscode' => 4, 'motifLegacy' => 'Donner de la bande', 'projection' => 'directe'],
        'A52' => ['souscode' => 1, 'motifLegacy' => 'Accrocher', 'projection' => 'directe'],
        'A53' => ['souscode' => 10, 'motifLegacy' => 'Trébucher', 'projection' => 'directe'],
        'A61' => ['souscode' => 3, 'motifLegacy' => 'Conduite anti-sportive', 'projection' => 'famille_legacy'],
        'A80' => ['souscode' => 27, 'motifLegacy' => 'Changement illégal', 'projection' => 'famille_legacy'],
    ];

    private static function lire(mysqli $bd, string $sql, array $valeurs = []): array
    {
        $q = $bd->prepare($sql);
        if ($valeurs) $q->bind_param(str_repeat('s', count($valeurs)), ...$valeurs);
        $q->execute();
        $lignes = $q->get_result()->fetch_all(MYSQLI_ASSOC);
        $q->close();
        return $lignes;
    }

    public static function disponibles(mysqli $bd): bool
    {
        // Migration normale uniquement : les requêtes métier ne créent aucun schéma.
        $tables = self::lire($bd, "SELECT TABLE_NAME FROM information_schema.TABLES
            WHERE TABLE_SCHEMA=DATABASE() AND ENGINE='InnoDB'
            AND TABLE_NAME IN ('sync_publication_sportive','sync_penalites_officielles')");
        if (count($tables) !== 2) return false;
        $colonnes = self::lire($bd, "SELECT TABLE_NAME,COLUMN_NAME FROM information_schema.COLUMNS
            WHERE TABLE_SCHEMA=DATABASE() AND (TABLE_NAME IN ('sync_publication_sportive','sync_penalites_officielles')
            OR (TABLE_NAME='TableEvenement0' AND COLUMN_NAME='publicationSportiveCle'))");
        $presentes = [];
        foreach ($colonnes as $c) $presentes[strtolower($c['TABLE_NAME'])][] = strtolower($c['COLUMN_NAME']);
        foreach ([
            'tableevenement0' => ['publicationsportivecle'],
            'sync_publication_sportive' => ['matchid','cle','empreinte','tablecible','cibleid','planjson','etat'],
            'sync_penalites_officielles' => ['penalite_id','matchlegacyid','match_event_id','joueur_event_ref','equipe_event_id',
                'categorieofficielle','codeofficiel','periodeofficielle','tempsofficiel','nosequence','souscode','sport','catalogue','sourcejson','publicationsportivecle'],
        ] as $table => $requises) if (array_diff($requises, $presentes[$table] ?? [])) return false;
        $index = self::lire($bd, "SELECT TABLE_NAME,INDEX_NAME,COLUMN_NAME,NON_UNIQUE FROM information_schema.STATISTICS
            WHERE TABLE_SCHEMA=DATABASE() AND TABLE_NAME IN ('TableEvenement0','sync_publication_sportive','sync_penalites_officielles')
            AND INDEX_NAME IN ('PRIMARY','uq_creation','uq_publication_sportive_creation') ORDER BY SEQ_IN_INDEX");
        $uniques = [];
        foreach ($index as $i) if ((int)$i['NON_UNIQUE'] === 0) {
            $uniques[strtolower($i['TABLE_NAME'] . ':' . $i['INDEX_NAME'])][] = strtolower($i['COLUMN_NAME']);
        }
        foreach ([
            'tableevenement0:uq_publication_sportive_creation' => ['publicationsportivecle'],
            'sync_publication_sportive:primary' => ['matchid','cle'],
            'sync_penalites_officielles:primary' => ['penalite_id'],
            'sync_penalites_officielles:uq_creation' => ['publicationsportivecle'],
        ] as $cle => $requises) if (($uniques[$cle] ?? []) !== $requises) return false;
        return true;
    }

    public static function contexte(mysqli $bd, array $match): void
    {
        $ligues = self::lire($bd, 'SELECT sportId FROM Ligue WHERE ID_Ligue=?', [$match['ligueRef'] ?? null]);
        if (count($ligues) !== 1 || (string)$ligues[0]['sportId'] !== '1') {
            throw new DomainException('SPORT_PENALITE_OFFICIELLE_NON_PRIS_EN_CHARGE');
        }
        // Périmètre explicite de l'édition livrée, sans extrapolation à une autre saison.
        $date = $match['date'] ?? null;
        $jour = is_string($date) ? DateTimeImmutable::createFromFormat('!Y-m-d H:i:s', $date, new DateTimeZone('America/Toronto')) : false;
        if (!$jour || $jour->format('Y-m-d H:i:s') !== $date || $date < '2026-07-01 00:00:00' || $date >= '2027-07-01 00:00:00') {
            throw new DomainException('CATALOGUE_HQ_NON_PRIS_EN_CHARGE');
        }
    }

    public static function souscodesNatifs(mysqli $bd): array
    {
        return array_map('intval', array_column(self::lire($bd,
            'SELECT Subcode AS souscode FROM EventType WHERE Code=4 UNION SELECT Subcode AS souscode FROM EventTypeDetail WHERE Code=4'), 'souscode'));
    }

    public static function motifsDisponibles(mysqli $bd, array $match): array
    {
        self::contexte($bd, $match);
        $natifs = self::souscodesNatifs($bd);
        $motifs = [];
        foreach (self::MOTIFS as $code => $motif) {
            if (in_array($motif['souscode'], $natifs, true)) $motifs[] = $motif + [
                'sport' => 'HOCKEY_GLACE', 'catalogue' => self::CATALOGUE,
                'categorieOfficielle' => 'MINEURE', 'codeOfficiel' => $code, 'sourceCatalogue' => self::SOURCE_HQ];
        }
        return $motifs;
    }
}
