<?php

declare(strict_types=1);

require_once __DIR__ . '/reprises_destinataire_commun.php';

/**
 * Accès SQL minimal du destinataire des reprises. Deux adaptateurs :
 * PDO (MariaDB/MySQL ou SQLite pour les tests jetables) et mysqli (connexion
 * Legacy existante de scriptsphp/defenvvar.php).
 */
interface RepriseSql
{
    /** 'mysql' ou 'sqlite' */
    public function dialecte(): string;

    public function lire(string $sql, array $parametres = []): array;

    /** @return int lignes touchées */
    public function executer(string $sql, array $parametres = []): int;

    public function dernierId(): int;

    public function debuter(): void;

    public function valider(): void;

    public function annuler(): void;
}

final class RepriseSqlPdo implements RepriseSql
{
    private string $dialecte;

    /** @var PDO */
    private $pdo;

    public function __construct(PDO $pdo)
    {
        $this->pdo = $pdo;
        $pdo->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
        $this->dialecte = $pdo->getAttribute(PDO::ATTR_DRIVER_NAME) === 'sqlite' ? 'sqlite' : 'mysql';
        if ($this->dialecte === 'sqlite') {
            $pdo->exec('PRAGMA busy_timeout = 30000');
        }
    }

    public function dialecte(): string
    {
        return $this->dialecte;
    }

    public function lire(string $sql, array $parametres = []): array
    {
        try {
            $st = $this->pdo->prepare($sql);
            $st->execute($parametres);
            return $st->fetchAll(PDO::FETCH_ASSOC);
        } catch (PDOException $e) {
            throw reprisesSqlTransitoire($e, (int)($e->errorInfo[1] ?? 0));
        }
    }

    public function executer(string $sql, array $parametres = []): int
    {
        try {
            $st = $this->pdo->prepare($sql);
            $st->execute($parametres);
            return $st->rowCount();
        } catch (PDOException $e) {
            throw reprisesSqlTransitoire($e, (int)($e->errorInfo[1] ?? 0));
        }
    }

    public function dernierId(): int
    {
        return (int)$this->pdo->lastInsertId();
    }

    public function debuter(): void
    {
        try {
            if ($this->dialecte === 'sqlite') {
                // Verrou d'écriture pris immédiatement : sérialise les publications concurrentes.
                $this->pdo->exec('BEGIN IMMEDIATE');
            } else {
                $this->pdo->beginTransaction();
            }
        } catch (PDOException $e) {
            throw reprisesSqlTransitoire($e, (int)($e->errorInfo[1] ?? 0));
        }
    }

    public function valider(): void
    {
        $this->dialecte === 'sqlite' ? $this->pdo->exec('COMMIT') : $this->pdo->commit();
    }

    public function annuler(): void
    {
        if ($this->dialecte === 'sqlite') {
            try {
                $this->pdo->exec('ROLLBACK');
            } catch (PDOException $e) {
            }
        } elseif ($this->pdo->inTransaction()) {
            $this->pdo->rollBack();
        }
    }
}

/**
 * 1213 interblocage et 1205 attente de verrou (InnoDB), 5/6 SQLITE_BUSY/LOCKED :
 * transaction annulée par le moteur, à rejouer entièrement. Le reste remonte tel quel.
 */
function reprisesSqlTransitoire(Throwable $e, int $code): Throwable
{
    return in_array($code, [1213, 1205, 5, 6], true)
        ? new RepriseErreur('concurrence_transitoire', true, $e->getMessage()) : $e;
}

/** Adaptateur mysqli pour la connexion Legacy. Requêtes préparées uniquement. */
final class RepriseSqlMysqli implements RepriseSql
{
    /** @var mysqli */
    private $conn;

    public function __construct(mysqli $conn)
    {
        $this->conn = $conn;
        mysqli_report(MYSQLI_REPORT_ERROR | MYSQLI_REPORT_STRICT);
        $conn->set_charset('utf8mb4');
    }

    public function dialecte(): string
    {
        return 'mysql';
    }

    public function lire(string $sql, array $parametres = []): array
    {
        $st = $this->preparer($sql, $parametres);
        $res = $st->get_result();
        $lignes = $res === false ? [] : $res->fetch_all(MYSQLI_ASSOC);
        $st->close();
        return $lignes;
    }

    public function executer(string $sql, array $parametres = []): int
    {
        $st = $this->preparer($sql, $parametres);
        $n = $st->affected_rows;
        $st->close();
        return max(0, (int)$n);
    }

    public function dernierId(): int
    {
        return (int)$this->conn->insert_id;
    }

    public function debuter(): void
    {
        $this->conn->begin_transaction();
    }

    public function valider(): void
    {
        $this->conn->commit();
    }

    public function annuler(): void
    {
        try {
            $this->conn->rollback();
        } catch (mysqli_sql_exception $e) {
        }
    }

    private function preparer(string $sql, array $parametres): mysqli_stmt
    {
        try {
            return $this->preparerBrut($sql, $parametres);
        } catch (mysqli_sql_exception $e) {
            throw reprisesSqlTransitoire($e, $e->getCode());
        }
    }

    private function preparerBrut(string $sql, array $parametres): mysqli_stmt
    {
        $st = $this->conn->prepare($sql);
        if ($parametres !== []) {
            $types = '';
            foreach ($parametres as $p) {
                $types .= is_int($p) ? 'i' : 's';
            }
            $valeurs = array_values($parametres);
            $st->bind_param($types, ...$valeurs);
        }
        $st->execute();
        return $st;
    }
}
