<?php
declare(strict_types=1);
require_once __DIR__ . '/penalites_officielles.php';

/** Étape CLI de migration normale, jamais appelée par une route HTTP. */
final class MigrationPublicationSportive
{
    private static function verifierIndex(mysqli $bd, string $table, string $nom, array $colonnes): void
    {
        $q = $bd->prepare('SELECT COLUMN_NAME,NON_UNIQUE FROM information_schema.STATISTICS
            WHERE TABLE_SCHEMA=DATABASE() AND TABLE_NAME=? AND INDEX_NAME=? ORDER BY SEQ_IN_INDEX');
        $q->bind_param('ss', $table, $nom); $q->execute();
        $lignes = $q->get_result()->fetch_all(MYSQLI_ASSOC); $q->close();
        if (array_column($lignes, 'COLUMN_NAME') !== $colonnes || array_filter($lignes, static fn($l) => (int)$l['NON_UNIQUE'] !== 0)) {
            throw new RuntimeException('INDEX_MIGRATION_INCOMPATIBLE:' . $table . ':' . $nom);
        }
    }

    private static function script(mysqli $bd, string $sql): void
    {
        $bd->multi_query($sql);
        do { if ($r = $bd->store_result()) $r->free(); }
        while ($bd->more_results() && $bd->next_result());
    }

    public static function installer(mysqli $bd): void
    {
        if ((int)$bd->query("SELECT GET_LOCK('migration_publication_sportive',30)")->fetch_row()[0] !== 1) {
            throw new RuntimeException('MIGRATION_PUBLICATION_SPORTIVE_CONCURRENTE');
        }
        try {
            $v1 = file_get_contents(__DIR__ . '/../../db/2026-12-05_publication_sportive.sql');
            [$journal, $marqueur] = explode('-- Marqueur de création', $v1, 2);
            self::script($bd, str_replace('CREATE TABLE ', 'CREATE TABLE IF NOT EXISTS ', $journal));
            $colonne = $bd->query("SELECT COLUMN_TYPE,IS_NULLABLE,COLLATION_NAME FROM information_schema.COLUMNS
                WHERE TABLE_SCHEMA=DATABASE() AND TABLE_NAME='TableEvenement0' AND COLUMN_NAME='publicationSportiveCle'")->fetch_assoc();
            if (!$colonne) {
                self::script($bd, '-- Marqueur de création' . $marqueur);
            } elseif ($colonne['COLUMN_TYPE'] !== 'char(64)' || $colonne['IS_NULLABLE'] !== 'YES' || $colonne['COLLATION_NAME'] !== 'ascii_bin') {
                throw new RuntimeException('COLONNE_PUBLICATION_SPORTIVE_INCOMPATIBLE');
            }
            $index = $bd->query("SELECT NON_UNIQUE,COLUMN_NAME FROM information_schema.STATISTICS
                WHERE TABLE_SCHEMA=DATABASE() AND TABLE_NAME='TableEvenement0' AND INDEX_NAME='uq_publication_sportive_creation'")->fetch_all(MYSQLI_ASSOC);
            if (!$index) $bd->query('ALTER TABLE TableEvenement0 ADD UNIQUE KEY uq_publication_sportive_creation (publicationSportiveCle)');
            elseif (count($index) !== 1 || (int)$index[0]['NON_UNIQUE'] !== 0 || $index[0]['COLUMN_NAME'] !== 'publicationSportiveCle') {
                throw new RuntimeException('INDEX_PUBLICATION_SPORTIVE_INCOMPATIBLE');
            }
            self::script($bd, str_replace('CREATE TABLE ', 'CREATE TABLE IF NOT EXISTS ',
                file_get_contents(__DIR__ . '/../../db/2026-12-05_penalites_officielles.sql')));
            // Détecter un ancien schéma partiel au lieu de considérer IF NOT EXISTS comme une validation.
            $bd->query('SELECT matchId,cle,empreinte,tableCible,cibleId,planJson,etat FROM sync_publication_sportive LIMIT 0');
            $bd->query('SELECT penalite_id,matchLegacyId,match_event_id,joueur_event_ref,equipe_event_id,categorieOfficielle,
                codeOfficiel,periodeOfficielle,tempsOfficiel,noSequence,souscode,sport,catalogue,sourceJson,publicationSportiveCle
                FROM sync_penalites_officielles LIMIT 0');
            self::verifierIndex($bd, 'sync_publication_sportive', 'PRIMARY', ['matchId', 'cle']);
            self::verifierIndex($bd, 'sync_penalites_officielles', 'PRIMARY', ['penalite_id']);
            self::verifierIndex($bd, 'sync_penalites_officielles', 'uq_creation', ['publicationSportiveCle']);
            if (!PenalitesOfficielles::disponibles($bd)) throw new RuntimeException('SCHEMA_PUBLICATION_SPORTIVE_INCOMPATIBLE');
        } finally {
            $bd->query("SELECT RELEASE_LOCK('migration_publication_sportive')");
        }
    }
}
