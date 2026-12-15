<?php

declare(strict_types=1);

require_once __DIR__ . '/reprises_destinataire_commun.php';

/**
 * Stockage durable des rendus de reprise (adaptateur destinataire de
 * IStockageDurableReprises).
 *
 * Arborescence sous la racine durable, distincte des segments MediaMTX et de
 * lookatthis/ :
 *   tmp/                    temporaires bornés (taille déclarée, TTL de purge)
 *   objets/ab/<sha256>.mp4  objet final adressé par contenu (copie réelle)
 *   recus/depot/<h>.json    reçu scellé par clé de dépôt (h = sha256 de la clé)
 *   recus/depot/<h>.illisible-*.json  reçus illisibles préservés
 *   etapes/<sha256>.json    aptitude, filigrane, vignette (distincts du dépôt)
 *   verrous/<h>.lock        verrou exclusif par clé
 *
 * Le reçu atteste seulement : octets reçus, taille et SHA-256 conformes,
 * visibilité atomique et relecture complète de l'objet final. Il n'atteste ni
 * l'aptitude à la lecture (décodage), ni le filigrane, ni les dérivés.
 */
final class ReprisesDepot
{
    public const ETAPES = ['aptitude', 'filigrane', 'vignette'];
    public const ETATS_ETAPE = ['en_attente', 'reussi', 'echec', 'non_requis'];

    private string $racine;
    private int $tailleMax;
    private int $ttlTemporaires;
    private int $margeDisque;
    /** @var callable():float */
    private $horloge;
    /** @var callable(string):void */
    private $pointCrash;

    public function __construct(string $racine, array $options = [])
    {
        $this->racine = rtrim($racine, '/\\');
        $this->tailleMax = (int)($options['tailleMax'] ?? 512 * 1024 * 1024);
        $this->ttlTemporaires = (int)($options['ttlTemporairesSecondes'] ?? 3600);
        $this->margeDisque = (int)($options['margeDisqueOctets'] ?? 64 * 1024 * 1024);
        $this->horloge = $options['horloge'] ?? static fn(): float => microtime(true);
        $this->pointCrash = $options['pointCrash'] ?? static function (string $point): void {
        };
        foreach (['tmp', 'objets', 'recus/depot', 'etapes', 'verrous'] as $sous) {
            reprisesRepertoire($this->racine . '/' . $sous);
        }
    }

    public function cheminObjet(string $sha256): string
    {
        $sha = strtolower($sha256);
        return $this->racine . '/objets/' . substr($sha, 0, 2) . '/' . $sha . '.mp4';
    }

    /** Référence opaque durable rendue au Backend ; ne révèle aucun chemin. */
    public static function referenceDurable(string $sha256): string
    {
        return 'rdv1:sha256:' . strtolower($sha256);
    }

    public static function shaDeReference(string $reference): ?string
    {
        return preg_match('/^rdv1:sha256:([0-9a-f]{64})$/', $reference, $m) === 1 ? $m[1] : null;
    }

    /**
     * Lecture du reçu après ACK perdu. Null : aucun dépôt connu pour la clé.
     * @throws RepriseErreur recu_illisible si le reçu existe mais est altéré.
     */
    public function lireRecu(string $cleDepot): ?array
    {
        reprisesExiger(reprisesTexte($cleDepot), 'demande_invalide', 'cleDepot');
        $chemin = $this->cheminRecu($cleDepot);
        if (!is_file($chemin)) {
            return null;
        }
        $recu = reprisesDesceller((string)file_get_contents($chemin));
        if ($recu === null || ($recu['cleDepot'] ?? null) !== $cleDepot) {
            throw new RepriseErreur('recu_illisible', false, 'depot');
        }
        return $recu;
    }

    /**
     * Dépôt idempotent. Même clé et même demande : reçu initial inchangé.
     * Même clé et autre demande : conflit_depot. Le flux n'est lu que si
     * l'objet n'existe pas déjà intact.
     *
     * @param array $demande cleDepot, clipId, revisionRendu, artefactId, sha256, taille
     * @param resource $flux
     */
    public function deposer(array $demande, $flux): array
    {
        $d = self::normaliser($demande);
        $empreinte = self::empreinte($d);
        $verrou = $this->verrouiller($d['cleDepot']);
        try {
            $cheminRecu = $this->cheminRecu($d['cleDepot']);
            if (is_file($cheminRecu)) {
                $existant = reprisesDesceller((string)file_get_contents($cheminRecu));
                if ($existant !== null && ($existant['cleDepot'] ?? null) === $d['cleDepot']) {
                    if ($existant['empreinteDemande'] !== $empreinte) {
                        throw new RepriseErreur('conflit_depot', false, $d['cleDepot']);
                    }
                    return $existant;
                }
                // Reçu illisible : préservé à côté, puis réparé après revérification de l'objet.
                rename($cheminRecu, substr($cheminRecu, 0, -5) . '.illisible-'
                    . gmdate('YmdHis', (int)($this->horloge)()) . '-' . bin2hex(random_bytes(4)) . '.json');
            }

            $objet = $this->cheminObjet($d['sha256']);
            $lu = reprisesRelire($objet);
            if ($lu === null || $lu['sha256'] !== $d['sha256'] || $lu['taille'] !== $d['taille']) {
                if ($lu !== null) {
                    // Objet altéré : mis en quarantaine, jamais écrasé silencieusement.
                    rename($objet, $objet . '.quarantaine-' . bin2hex(random_bytes(4)));
                }
                $this->ecrireObjet($d, $flux, $objet);
                ($this->pointCrash)('depot_apres_objet');
                $lu = reprisesRelire($objet);
            }
            if ($lu === null || $lu['sha256'] !== $d['sha256'] || $lu['taille'] !== $d['taille']) {
                throw new RepriseErreur('lecture_non_verifiee', true, $d['sha256']);
            }

            $recu = reprisesSceller([
                'contrat' => REPRISES_CONTRAT_DEPOT,
                'cleDepot' => $d['cleDepot'],
                'referenceDurable' => self::referenceDurable($d['sha256']),
                'sha256' => $d['sha256'],
                'taille' => $d['taille'],
                'lectureVerifiee' => true,
                'verifieUtc' => reprisesUtc(($this->horloge)()),
                'clipId' => $d['clipId'],
                'revisionRendu' => $d['revisionRendu'],
                'artefactId' => $d['artefactId'],
                'empreinteDemande' => $empreinte,
            ]);
            $this->initialiserEtapes($d['sha256']);
            ($this->pointCrash)('depot_avant_recu');
            reprisesEcrireAtomique($cheminRecu, reprisesJson($recu));
            return $recu;
        } finally {
            flock($verrou, LOCK_UN);
            fclose($verrou);
        }
    }

    /**
     * Vérifie qu'un reçu présenté par l'appelant correspond au reçu persisté
     * et que l'objet est encore intact (relecture complète).
     */
    public function verifierRecu(array $recuPresente): array
    {
        $cle = $recuPresente['cleDepot'] ?? null;
        reprisesExiger(is_string($cle), 'depot_non_verifie', 'cleDepot');
        $recu = $this->lireRecu($cle);
        if ($recu === null) {
            throw new RepriseErreur('depot_non_verifie', true, 'reçu inconnu');
        }
        foreach (['referenceDurable', 'sha256', 'taille'] as $champ) {
            $a = $recuPresente[$champ] ?? null;
            $b = $recu[$champ];
            if ($champ === 'sha256' && is_string($a)) {
                $a = strtolower($a);
            }
            reprisesExiger($a === $b, 'depot_non_verifie', $champ);
        }
        reprisesExiger(($recuPresente['lectureVerifiee'] ?? null) === true, 'depot_non_verifie', 'lectureVerifiee');
        $lu = reprisesRelire($this->cheminObjet($recu['sha256']));
        if ($lu === null || $lu['sha256'] !== $recu['sha256'] || $lu['taille'] !== $recu['taille']) {
            throw new RepriseErreur('objet_durable_altere', false, $recu['sha256']);
        }
        return $recu;
    }

    public function lireEtapes(string $sha256): array
    {
        $chemin = $this->racine . '/etapes/' . strtolower($sha256) . '.json';
        $etapes = is_file($chemin) ? json_decode((string)file_get_contents($chemin), true) : null;
        if (!is_array($etapes)) {
            $etapes = [];
        }
        foreach (self::ETAPES as $etape) {
            $etapes[$etape] ??= ['etat' => 'en_attente', 'utc' => null, 'detail' => null];
        }
        return $etapes;
    }

    /** Aptitude, filigrane et vignette évoluent sans jamais modifier le reçu de dépôt. */
    public function enregistrerEtape(string $sha256, string $etape, string $etat, ?string $detail = null): array
    {
        reprisesExiger(in_array($etape, self::ETAPES, true), 'demande_invalide', 'etape');
        reprisesExiger(in_array($etat, self::ETATS_ETAPE, true), 'demande_invalide', 'etat');
        $verrou = $this->verrouiller('etapes:' . $sha256);
        try {
            $etapes = $this->lireEtapes($sha256);
            $etapes[$etape] = ['etat' => $etat, 'utc' => reprisesUtc(($this->horloge)()), 'detail' => $detail];
            reprisesEcrireAtomique($this->racine . '/etapes/' . strtolower($sha256) . '.json', reprisesJson($etapes));
            return $etapes;
        } finally {
            flock($verrou, LOCK_UN);
            fclose($verrou);
        }
    }

    /**
     * Aptitude du fichier final à la lecture : décodage intégral par ffmpeg
     * (pas seulement la présence d'en-têtes). Absence de ffmpeg : en_attente.
     */
    public function verifierAptitude(string $sha256, string $ffmpeg = 'ffmpeg'): array
    {
        $objet = $this->cheminObjet($sha256);
        $sortie = [];
        $code = 127;
        @exec(escapeshellarg($ffmpeg) . ' -v error -nostdin -i ' . escapeshellarg($objet)
            . ' -map 0:v:0 -f null - 2>&1', $sortie, $code);
        if ($code === 127 || $code === 126) {
            return $this->lireEtapes($sha256);
        }
        return $this->enregistrerEtape($sha256, 'aptitude', $code === 0 && $sortie === [] ? 'reussi' : 'echec',
            $code === 0 && $sortie === [] ? null : substr(implode("\n", $sortie), 0, 500));
    }

    /** Supprime les temporaires plus vieux que le TTL (crash pendant un dépôt). */
    public function purgerTemporaires(): int
    {
        $limite = ($this->horloge)() - $this->ttlTemporaires;
        $n = 0;
        foreach (glob($this->racine . '/tmp/*.part') ?: [] as $tmp) {
            if (filemtime($tmp) < $limite && @unlink($tmp)) {
                $n++;
            }
        }
        return $n;
    }

    public static function normaliser(array $demande): array
    {
        reprisesExiger(reprisesTexte($demande['cleDepot'] ?? null), 'demande_invalide', 'cleDepot');
        reprisesExiger(reprisesUuid($demande['clipId'] ?? null), 'demande_invalide', 'clipId');
        reprisesExiger(reprisesUuid($demande['artefactId'] ?? null), 'demande_invalide', 'artefactId');
        reprisesExiger(reprisesEntierPositif($demande['revisionRendu'] ?? null), 'demande_invalide', 'revisionRendu');
        reprisesExiger(reprisesSha256Valide($demande['sha256'] ?? null), 'demande_invalide', 'sha256');
        reprisesExiger(reprisesEntierPositif($demande['taille'] ?? null), 'demande_invalide', 'taille');
        return [
            'cleDepot' => $demande['cleDepot'],
            'clipId' => $demande['clipId'],
            'revisionRendu' => $demande['revisionRendu'],
            'artefactId' => $demande['artefactId'],
            'sha256' => strtolower($demande['sha256']),
            'taille' => $demande['taille'],
        ];
    }

    private static function empreinte(array $d): string
    {
        return reprisesEmpreinte([REPRISES_CONTRAT_DEPOT, $d['cleDepot'], $d['clipId'], $d['revisionRendu'],
            $d['artefactId'], $d['sha256'], $d['taille']]);
    }

    private function cheminRecu(string $cle): string
    {
        return $this->racine . '/recus/depot/' . hash('sha256', $cle) . '.json';
    }

    /** @return resource */
    private function verrouiller(string $cle)
    {
        $h = fopen($this->racine . '/verrous/' . hash('sha256', $cle) . '.lock', 'cb');
        if ($h === false || !flock($h, LOCK_EX)) {
            throw new RepriseErreur('stockage_indisponible', true, 'verrou');
        }
        return $h;
    }

    /** Copie bornée vers un temporaire, contrôle taille/SHA-256, fsync, rename atomique. */
    private function ecrireObjet(array $d, $flux, string $objet): void
    {
        reprisesExiger($d['taille'] <= $this->tailleMax, 'taille_excessive', (string)$d['taille']);
        reprisesExiger(is_resource($flux), 'demande_invalide', 'contenu');
        $libre = @disk_free_space($this->racine . '/tmp');
        if ($libre !== false && $libre < $d['taille'] + $this->margeDisque) {
            throw new RepriseErreur('espace_insuffisant', true);
        }
        $this->purgerTemporaires();
        $tmp = $this->racine . '/tmp/' . hash('sha256', $d['cleDepot']) . '.' . bin2hex(random_bytes(6)) . '.part';
        $h = fopen($tmp, 'xb');
        if ($h === false) {
            throw new RepriseErreur('stockage_indisponible', true, 'tmp');
        }
        $ctx = hash_init('sha256');
        $recus = 0;
        try {
            while (!feof($flux)) {
                $bloc = fread($flux, 1 << 20);
                if ($bloc === false) {
                    throw new RepriseErreur('contenu_interrompu', true);
                }
                $recus += strlen($bloc);
                if ($recus > $d['taille']) {
                    throw new RepriseErreur('contenu_non_conforme', false, 'taille supérieure à la déclaration');
                }
                hash_update($ctx, $bloc);
                if (fwrite($h, $bloc) !== strlen($bloc)) {
                    throw new RepriseErreur('stockage_indisponible', true, 'écriture');
                }
            }
            if ($recus !== $d['taille']) {
                throw new RepriseErreur('contenu_non_conforme', $recus < $d['taille'], 'taille ' . $recus);
            }
            if (!hash_equals($d['sha256'], hash_final($ctx))) {
                throw new RepriseErreur('contenu_non_conforme', false, 'sha256');
            }
            if (!fflush($h) || !reprisesFsync($h)) {
                throw new RepriseErreur('stockage_indisponible', true, 'fsync');
            }
            fclose($h);
            $h = null;
            reprisesRepertoire(dirname($objet));
            chmod($tmp, 0640);
            if (!rename($tmp, $objet)) {
                throw new RepriseErreur('stockage_indisponible', true, 'rename');
            }
        } catch (Throwable $e) {
            if (is_resource($h)) {
                fclose($h);
            }
            @unlink($tmp);
            throw $e;
        }
    }

    private function initialiserEtapes(string $sha256): void
    {
        $chemin = $this->racine . '/etapes/' . strtolower($sha256) . '.json';
        if (!is_file($chemin)) {
            reprisesEcrireAtomique($chemin, reprisesJson($this->lireEtapes($sha256)));
        }
    }
}
