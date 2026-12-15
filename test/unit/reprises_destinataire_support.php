<?php

declare(strict_types=1);

/**
 * Environnement local jetable du destinataire des reprises. Compatible PHP 7.4.
 *
 * Mode SQLite (par défaut) : deux fichiers reproduisent la frontière de production :
 *   reprises.sqlite : tables RepriseLegacy* transactionnelles (InnoDB en prod) ;
 *   legacy.sqlite   : Video/TableMatch/TableEvenement0/Clips en autocommit,
 *                     comme Video MyISAM (une insertion survit au rollback).
 *
 * Mode MySQL (REPRISES_MYSQL_HOTE défini) : base jetable reprises_jetable_<hasard>
 * sur un serveur MariaDB/Percona local jetable, migration db/2026-12-15 appliquée
 * telle quelle (InnoDB), tables Legacy en MyISAM, adaptateur RepriseSqlMysqli.
 * Paramètres : REPRISES_MYSQL_HOTE, _PORT, _UTILISATEUR, _MOT_DE_PASSE.
 */

// REPRISES_LIB : répertoire d'une copie de la bibliothèque (ex. fileserver/syncscript/reprises/lib).
require_once (defined('REPRISES_LIB') ? REPRISES_LIB : __DIR__ . '/../../api/lib')
    . '/reprises_destinataire_publication.php';

final class RepriseSqlTestFrontiere implements RepriseSql
{
    /** @var RepriseSqlPdo */
    private $reprises;
    /** @var RepriseSqlPdo */
    private $legacy;
    /** @var RepriseSqlPdo */
    private $dernier;

    public function __construct(string $dossier)
    {
        $this->reprises = new RepriseSqlPdo(new PDO('sqlite:' . $dossier . '/reprises.sqlite'));
        $this->legacy = new RepriseSqlPdo(new PDO('sqlite:' . $dossier . '/legacy.sqlite'));
        $this->dernier = $this->legacy;
    }

    public function dialecte(): string
    {
        return 'sqlite';
    }

    private function cible(string $sql): RepriseSqlPdo
    {
        return $this->dernier = strpos($sql, 'RepriseLegacy') !== false ? $this->reprises : $this->legacy;
    }

    public function lire(string $sql, array $parametres = []): array
    {
        return $this->cible($sql)->lire($sql, $parametres);
    }

    public function executer(string $sql, array $parametres = []): int
    {
        return $this->cible($sql)->executer($sql, $parametres);
    }

    public function dernierId(): int
    {
        return $this->dernier->dernierId();
    }

    public function debuter(): void
    {
        $this->reprises->debuter();
    }

    public function valider(): void
    {
        $this->reprises->valider();
    }

    public function annuler(): void
    {
        $this->reprises->annuler();
    }

    public function legacy(): RepriseSqlPdo
    {
        return $this->legacy;
    }

    public function reprisesSql(): RepriseSqlPdo
    {
        return $this->reprises;
    }
}

function reprisesTestModeMysql(): bool
{
    return (string)getenv('REPRISES_MYSQL_HOTE') !== '';
}

function reprisesTestConnexionMysql(?string $base): mysqli
{
    mysqli_report(MYSQLI_REPORT_ERROR | MYSQLI_REPORT_STRICT);
    return new mysqli((string)getenv('REPRISES_MYSQL_HOTE'), (string)getenv('REPRISES_MYSQL_UTILISATEUR'),
        (string)getenv('REPRISES_MYSQL_MOT_DE_PASSE'), (string)$base, (int)(getenv('REPRISES_MYSQL_PORT') ?: 3306));
}

function reprisesTestBase(string $dossier): ?string
{
    $f = $dossier . '/mysql.json';
    return is_file($f) ? json_decode((string)file_get_contents($f), true)['base'] : null;
}

/** Connexion utilisée par la publication (une seule connexion mysqli, comme en production). */
function reprisesTestSql(string $dossier): RepriseSql
{
    $base = reprisesTestBase($dossier);
    return $base !== null ? new RepriseSqlMysqli(reprisesTestConnexionMysql($base))
        : new RepriseSqlTestFrontiere($dossier);
}

/** Accès direct aux tables Legacy (assertions). */
function reprisesTestLegacy(string $dossier): RepriseSql
{
    $sql = reprisesTestSql($dossier);
    return $sql instanceof RepriseSqlTestFrontiere ? $sql->legacy() : $sql;
}

/** Accès direct aux tables RepriseLegacy* (assertions). */
function reprisesTestReprisesSql(string $dossier): RepriseSql
{
    $sql = reprisesTestSql($dossier);
    return $sql instanceof RepriseSqlTestFrontiere ? $sql->reprisesSql() : $sql;
}

/** Traduction SQLite de db/2026-12-15_reprises_destinataire.sql (types et moteurs retirés). */
function reprisesTestSchemaSqlite(): string
{
    $sql = (string)file_get_contents(__DIR__ . '/../../db/2026-12-15_reprises_destinataire.sql');
    $sql = preg_replace('/^--.*$/m', '', $sql);
    $sql = preg_replace('/,\s*KEY [^\n]*/', '', $sql);
    $sql = preg_replace('/CHARACTER SET \w+ COLLATE \w+/', '', $sql);
    $sql = preg_replace('/\)\s*ENGINE=[^;]*;/', ');', $sql);
    return str_replace('MEDIUMTEXT', 'TEXT', $sql);
}

const REPRISES_TEST_DONNEES_LEGACY = <<<'SQL'
INSERT INTO TableMatch VALUES (10, '1765800000010', 7), (11, '1765800000011', 7);
INSERT INTO TableEvenement0 VALUES (500, '1765800000010', 1, 1765800123000), (600, '1765800000011', 1, 1765800999000);
INSERT INTO Clips VALUES (77, '1765800000010', 1765800200000, NULL, 5);
SQL;

/**
 * Hypothèse documentée : aucun DDL réel de Video n'est versionné ; colonnes de
 * l'inventaire Legacy (outils/inventaire_video), moteur MyISAM comme en production.
 */
const REPRISES_TEST_LEGACY_MYSQL = <<<'SQL'
CREATE TABLE TableMatch (match_id INT PRIMARY KEY, matchIdRef VARCHAR(100), ligueRef INT) ENGINE=MyISAM;
CREATE TABLE TableEvenement0 (event_id INT PRIMARY KEY, match_event_id VARCHAR(100), code INT, chrono BIGINT) ENGINE=MyISAM;
CREATE TABLE Clips (clipId INT PRIMARY KEY, matchId VARCHAR(100), chrono BIGINT, scoringEnd BIGINT, type INT) ENGINE=MyISAM;
CREATE TABLE Video (videoId INT AUTO_INCREMENT PRIMARY KEY, nomFichier VARCHAR(100), nomMatch VARCHAR(100),
  camId VARCHAR(20), proprioId INT, chrono BIGINT, eval FLOAT, nbEval INT, nbVues INT DEFAULT 0, etat VARCHAR(20),
  angleOk INT, tagPrincipal VARCHAR(100), type INT, reference INT, emplacement VARCHAR(100),
  emplacementArchive VARCHAR(100), nomThumbnail VARCHAR(100)) ENGINE=MyISAM DEFAULT CHARSET=utf8;
SQL;

function reprisesTestInitialiser(string $dossier): void
{
    reprisesRepertoire($dossier);
    if (reprisesTestModeMysql()) {
        $base = 'reprises_jetable_' . bin2hex(random_bytes(6));
        $c = reprisesTestConnexionMysql(null);
        $c->query('CREATE DATABASE ' . $base . ' CHARACTER SET utf8mb4');
        $c->select_db($base);
        $script = (string)file_get_contents(__DIR__ . '/../../db/2026-12-15_reprises_destinataire.sql') . "\n"
            . REPRISES_TEST_LEGACY_MYSQL . "\n" . REPRISES_TEST_DONNEES_LEGACY;
        $c->multi_query($script);
        do {
            if ($r = $c->store_result()) {
                $r->free();
            }
        } while ($c->more_results() && $c->next_result());
        $c->close();
        file_put_contents($dossier . '/mysql.json', json_encode(['base' => $base]));
        return;
    }
    $reprises = new PDO('sqlite:' . $dossier . '/reprises.sqlite');
    $reprises->exec('PRAGMA journal_mode = WAL');
    $reprises->exec(reprisesTestSchemaSqlite());
    $legacy = new PDO('sqlite:' . $dossier . '/legacy.sqlite');
    $legacy->exec('PRAGMA journal_mode = WAL');
    $legacy->exec(<<<'SQL'
CREATE TABLE TableMatch (match_id INTEGER PRIMARY KEY, matchIdRef TEXT, ligueRef INTEGER);
CREATE TABLE TableEvenement0 (event_id INTEGER PRIMARY KEY, match_event_id TEXT, code INTEGER, chrono INTEGER);
CREATE TABLE Clips (clipId INTEGER PRIMARY KEY, matchId TEXT, chrono INTEGER, scoringEnd INTEGER, type INTEGER);
CREATE TABLE Video (videoId INTEGER PRIMARY KEY AUTOINCREMENT, nomFichier TEXT, nomMatch TEXT, camId TEXT,
  proprioId INT, chrono INTEGER, eval REAL, nbEval INT, nbVues INTEGER DEFAULT 0, etat TEXT, angleOk INT,
  tagPrincipal TEXT, type INTEGER, reference INTEGER, emplacement TEXT, emplacementArchive TEXT, nomThumbnail TEXT);
SQL
    . "\n" . REPRISES_TEST_DONNEES_LEGACY);
}

/** Supprime la base jetable éventuelle (le dossier est supprimé par l'appelant). */
function reprisesTestNettoyer(string $dossier): void
{
    $base = reprisesTestBase($dossier);
    if ($base !== null && preg_match('/^reprises_jetable_[0-9a-f]{12}$/', $base) === 1) {
        $c = reprisesTestConnexionMysql(null);
        $c->query('DROP DATABASE IF EXISTS ' . $base);
        $c->close();
    }
}

/** Horloge déterministe partagée : fichier horloge.txt (secondes), sinon instant figé. */
function reprisesTestHorloge(string $dossier): callable
{
    return static function () use ($dossier): float {
        $f = $dossier . '/horloge.txt';
        return is_file($f) ? (float)file_get_contents($f) : 1765843200.123;
    };
}

function reprisesTestCrash(string $dossier): callable
{
    return static function (string $point) use ($dossier): void {
        $f = $dossier . '/crash.txt';
        if (is_file($f) && trim((string)file_get_contents($f)) === $point) {
            unlink($f);
            throw new RepriseCrashSimule($point);
        }
    };
}

function reprisesTestDepot(string $dossier, array $options = []): ReprisesDepot
{
    return new ReprisesDepot($dossier . '/durable', $options + [
        'horloge' => reprisesTestHorloge($dossier),
        'pointCrash' => reprisesTestCrash($dossier),
        'margeDisqueOctets' => 0,
    ]);
}

function reprisesTestPublication(string $dossier, array $config = []): ReprisesPublication
{
    return new ReprisesPublication(reprisesTestSql($dossier), reprisesTestDepot($dossier), $config + [
        'instance' => 'legacy-local',
        'emplacement' => 'syncstats.ca',
        'racinePublique' => $dossier . '/lookatthis',
        'horloge' => reprisesTestHorloge($dossier),
        'pointCrash' => reprisesTestCrash($dossier),
        'demandeDerives' => static function (string $nom, string $sha) use ($dossier): void {
            file_put_contents($dossier . '/derives.log', $nom . ' ' . $sha . "\n", FILE_APPEND | LOCK_EX);
        },
    ]);
}
