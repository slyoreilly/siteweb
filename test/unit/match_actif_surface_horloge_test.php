<?php

declare(strict_types=1);

namespace TestHorlogeMatchActif;

use RuntimeException;

// Doubles locaux : exercer la vraie consultation PHP sans connexion MySQL.
// Le namespace isole les doubles, même si l'extension mysqli est chargée.
$source = file_get_contents(__DIR__ . '/../../api/lib/match_actif_surface.php');
$source = str_replace('<?php', 'namespace TestHorlogeMatchActif; use \\Generator; use \\Throwable; use \\RuntimeException;', $source);
$source = str_replace('declare(strict_types=1);', '', $source);
eval($source);

class mysqli
{
    public array $requetes = [];
    public array $fermetures = [];
    public array $bornes = [];

    public function __construct(public ?string $horloge, public bool $surfaceExiste = true) {}

    public function prepare(string $sql): RequeteSimulee
    {
        $this->requetes[] = $sql;
        return new RequeteSimulee($this, $sql);
    }
}

class RequeteSimulee
{
    private array $resultats = [];
    private array $parametres = [];
    private array $lignes = [];

    public function __construct(private mysqli $connexion, private string $sql) {}

    public function bind_param(string $types, &...$valeurs): void { $this->parametres = &$valeurs; }
    public function bind_result(&...$valeurs): void { $this->resultats = &$valeurs; }

    public function execute(): void
    {
        if ($this->sql === REQUETE_SURFACE_MATCH_ACTIF) {
            $this->lignes = $this->connexion->surfaceExiste ? [[$this->connexion->horloge]] : [];
        } elseif ($this->sql === REQUETE_EVENEMENTS_MATCH_ACTIF) {
            // Les 20 premiers sont terminés; le 21e est ouvert par statut.
            $this->lignes = [[null, $this->parametres[0] === '1' ? null : 1, null]];
        } else {
            $this->connexion->bornes[] = $this->parametres[1];
            $premierLot = count($this->parametres) === 2;
            foreach ($premierLot ? range(21, 2) : [1] as $id) {
                $this->lignes[] = [$id, (string)$id, 1, '2026-12-02 19:50:00'];
            }
        }
    }

    public function fetch(): bool
    {
        $ligne = array_shift($this->lignes);
        if ($ligne === null) return false;
        foreach ($ligne as $index => $valeur) $this->resultats[$index] = $valeur;
        return true;
    }

    public function store_result(): void {}
    public function free_result(): void {}
    public function close(): void { $this->connexion->fermetures[] = $this->sql; }
}

$connexion = new mysqli(null);
$obtenu = reponseMatchActifSurface(1, static fn(int $id): array => consulterMatchActifSurface($connexion, $id));
if ($obtenu !== [500, ['etat' => 'erreur_consultation']]
    || $connexion->requetes !== [REQUETE_SURFACE_MATCH_ACTIF]
    || $connexion->fermetures !== [REQUETE_SURFACE_MATCH_ACTIF]) {
    throw new RuntimeException('Une conversion NULL doit échouer explicitement avant toute sélection');
}

$connexion = new mysqli(null, false);
$obtenu = reponseMatchActifSurface(99, static fn(int $id): array => consulterMatchActifSurface($connexion, $id));
if ($obtenu !== [404, ['etat' => 'surface_inexistante', 'arenaId' => 99]]) {
    throw new RuntimeException('La surface inexistante doit conserver sa réponse 404');
}

$connexion = new mysqli('2026-12-02 20:17:18');
$obtenu = reponseMatchActifSurface(1, static fn(int $id): array => consulterMatchActifSurface($connexion, $id));
if ($obtenu !== [200, ['etat' => 'match_actif', 'arenaId' => 1, 'match' => ['matchId' => 1, 'debutMs' => null]]]
    || count(array_filter($connexion->requetes, static fn(string $sql): bool => $sql === REQUETE_SURFACE_MATCH_ACTIF)) !== 1
    || $connexion->bornes !== ['2026-12-02 20:17:18', '2026-12-02 20:17:18']) {
    throw new RuntimeException('La borne unique doit être conservée sur plusieurs lots');
}

echo "OK : conversion NULL, surface absente et borne unique sur deux lots\n";
