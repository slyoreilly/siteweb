<?php

declare(strict_types=1);

/**
 * Destinataire Legacy des reprises serveur — éléments communs.
 *
 * Contrat : reprises-destinataire-v1 (voir
 * base_documentaire/reprises_destinataire_legacy.md). Correspond aux ports
 * Backend IStockageDurableReprises et IPublicationReprises
 * (backend/src/SyncStats.Application/PublicationReprises.cs).
 *
 * Aucun transport HTTP n'est exposé ici : le raccord attend l'accord de
 * transport avec Backend. Ces fonctions sont pures ou limitées au système de
 * fichiers et à la connexion SQL fournie par l'appelant.
 */

const REPRISES_CONTRAT_DEPOT = 'reprises-depot-destinataire-v1';
const REPRISES_CONTRAT_PUBLICATION = 'reprises-publication-destinataire-v1';

/** Erreur typée : cause stable (traduite plus tard en code HTTP) et caractère rejouable. */
final class RepriseErreur extends RuntimeException
{
    /** @var string */
    public $cause;
    /** @var bool */
    public $rejouable;

    public function __construct(string $cause, bool $rejouable = false, string $detail = '')
    {
        $this->cause = $cause;
        $this->rejouable = $rejouable;
        parent::__construct($cause . ($detail !== '' ? ' : ' . $detail : ''));
    }
}

/** Simule un arrêt brutal à un point nommé (tests uniquement). */
final class RepriseCrashSimule extends RuntimeException
{
}

function reprisesExiger(bool $condition, string $cause, string $detail = ''): void
{
    if (!$condition) {
        throw new RepriseErreur($cause, false, $detail);
    }
}

/** Même règle que ContratObservationsReprises.Texte côté Backend. */
function reprisesTexte($texte): bool
{
    return is_string($texte) && $texte !== '' && strlen($texte) <= 800 && mb_check_encoding($texte, 'UTF-8')
        && mb_strlen($texte, 'UTF-8') <= 200 && $texte === trim($texte)
        && preg_match('/[\x00-\x1F\x7F]/', $texte) !== 1;
}

function reprisesUuid($valeur): bool
{
    return is_string($valeur)
        && preg_match('/^[0-9a-f]{8}-[0-9a-f]{4}-[0-9a-f]{4}-[0-9a-f]{4}-[0-9a-f]{12}$/', $valeur) === 1
        && $valeur !== '00000000-0000-0000-0000-000000000000';
}

function reprisesEntierPositif($valeur): bool
{
    return is_int($valeur) && $valeur >= 1;
}

function reprisesSha256Valide($valeur): bool
{
    return is_string($valeur) && preg_match('/^[0-9a-fA-F]{64}$/', $valeur) === 1;
}

/** Horodatage UTC au format Backend yyyy-MM-ddTHH:mm:ss.fffZ. */
function reprisesUtc(float $secondes): string
{
    $ms = (int)round($secondes * 1000);
    return gmdate('Y-m-d\TH:i:s', intdiv($ms, 1000)) . sprintf('.%03dZ', $ms % 1000);
}

/** JSON compact, UTF-8 non échappé, barres obliques non échappées : base des empreintes. */
function reprisesJson($valeur): string
{
    return json_encode($valeur, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES | JSON_THROW_ON_ERROR);
}

function reprisesEmpreinte(array $tableau): string
{
    return hash('sha256', reprisesJson($tableau));
}

/** Reçu scellé : le champ controle détecte un reçu tronqué ou altéré (reçu illisible). */
function reprisesSceller(array $recu): array
{
    unset($recu['controle']);
    $recu['controle'] = hash('sha256', reprisesJson($recu));
    return $recu;
}

/** Retourne le reçu s'il est lisible et intact, sinon null. */
function reprisesDesceller(string $brut): ?array
{
    try {
        $recu = json_decode($brut, true, 32, JSON_THROW_ON_ERROR);
    } catch (JsonException $e) {
        return null;
    }
    if (!is_array($recu) || !isset($recu['controle']) || !is_string($recu['controle'])) {
        return null;
    }
    $controle = $recu['controle'];
    unset($recu['controle']);
    return hash_equals(hash('sha256', reprisesJson($recu)), $controle) ? $recu + ['controle' => $controle] : null;
}

/** Hache un fichier en le relisant intégralement : preuve de lecture. */
function reprisesRelire(string $chemin): ?array
{
    clearstatcache(true, $chemin);
    if (!is_file($chemin)) {
        return null;
    }
    $h = @fopen($chemin, 'rb');
    if ($h === false) {
        return null;
    }
    $ctx = hash_init('sha256');
    $taille = 0;
    while (!feof($h)) {
        $bloc = fread($h, 1 << 20);
        if ($bloc === false) {
            fclose($h);
            return null;
        }
        $taille += strlen($bloc);
        hash_update($ctx, $bloc);
    }
    fclose($h);
    return ['sha256' => hash_final($ctx), 'taille' => $taille];
}

/**
 * fsync() n'existe qu'à partir de PHP 8.1 ; fileserver tourne en PHP 7.4.
 * Sous 7.4, seul fflush() est possible : durabilité dépendante du noyau.
 */
function reprisesFsync($h): bool
{
    return function_exists('fsync') ? fsync($h) : true;
}

/** Écriture atomique : temporaire du même répertoire, fsync, rename. */
function reprisesEcrireAtomique(string $chemin, string $contenu): void
{
    $tmp = dirname($chemin) . '/.' . basename($chemin) . '.' . bin2hex(random_bytes(6)) . '.tmp';
    $h = fopen($tmp, 'xb');
    if ($h === false) {
        throw new RepriseErreur('ecriture_impossible', true, $chemin);
    }
    try {
        if (fwrite($h, $contenu) !== strlen($contenu) || !fflush($h) || !reprisesFsync($h)) {
            throw new RepriseErreur('ecriture_impossible', true, $chemin);
        }
    } finally {
        fclose($h);
    }
    if (!rename($tmp, $chemin)) {
        @unlink($tmp);
        throw new RepriseErreur('ecriture_impossible', true, $chemin);
    }
}

function reprisesRepertoire(string $chemin): string
{
    if (!is_dir($chemin) && !@mkdir($chemin, 0750, true) && !is_dir($chemin)) {
        throw new RepriseErreur('stockage_indisponible', true, $chemin);
    }
    return $chemin;
}
