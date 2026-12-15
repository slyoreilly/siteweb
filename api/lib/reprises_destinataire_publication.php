<?php

declare(strict_types=1);

require_once __DIR__ . '/reprises_destinataire_commun.php';
require_once __DIR__ . '/reprises_destinataire_depot.php';
require_once __DIR__ . '/reprises_destinataire_sql.php';

/**
 * Publication Legacy des reprises (adaptateur destinataire de
 * IPublicationReprises).
 *
 * Réutilise la mécanique historique : fichier servi sous lookatthis/ (comme
 * syncscript/videoUpload.php), ligne Video (comme api/preEnregistre.php),
 * filigrane et vignette demandés après coup, consultations historiques
 * inchangées (Video.type/reference, nomMatch, emplacement, nomFichier).
 *
 *   evenementNatif TableEvenement0 -> Video.type = 0, reference = event_id
 *   evenementNatif Clips           -> Video.type = 5, reference = clipId
 *   matchNatif TableMatch          -> Video.nomMatch = match_id (interne)
 *   cameraNative                   -> Video.camId
 *
 * État par Clip (RepriseLegacyClip) et reçus immuables par clé
 * (RepriseLegacyRecu) : un reçu n'est jamais réécrit, un remplacement ou un
 * retrait produit un nouveau reçu et préserve l'ancien.
 */
final class ReprisesPublication
{
    public const OPERATIONS = ['publication', 'remplacement', 'retrait'];
    public const TABLES_EVENEMENT = ['TableEvenement0' => 0, 'Clips' => 5];
    public const DERIVES_ATTENDUS = ['filigrane', 'vignette'];

    private string $instance;
    private string $emplacement;
    private string $racinePublique;
    private bool $aptitudeRequise;
    /** @var callable():float */
    private $horloge;
    /** @var callable(string):void */
    private $pointCrash;
    /** @var null|callable(string,string):void */
    private $demandeDerives;

    /**
     * @param array $config instance, emplacement, racinePublique (lookatthis/),
     *   aptitudeRequise (bool, défaut true), horloge, pointCrash,
     *   demandeDerives(nomFichier, sha256) appelé après validation.
     */
    /** @var RepriseSql */
    private $sql;
    /** @var ReprisesDepot */
    private $depot;

    public function __construct(RepriseSql $sql, ReprisesDepot $depot, array $config)
    {
        $this->sql = $sql;
        $this->depot = $depot;
        reprisesExiger(reprisesTexte($config['instance'] ?? null), 'configuration_invalide', 'instance');
        reprisesExiger(reprisesTexte($config['emplacement'] ?? null), 'configuration_invalide', 'emplacement');
        $this->instance = $config['instance'];
        $this->emplacement = $config['emplacement'];
        $this->racinePublique = reprisesRepertoire(rtrim((string)($config['racinePublique'] ?? ''), '/\\'));
        $this->aptitudeRequise = (bool)($config['aptitudeRequise'] ?? true);
        $this->horloge = $config['horloge'] ?? static fn(): float => microtime(true);
        $this->pointCrash = $config['pointCrash'] ?? static function (string $point): void {
        };
        $this->demandeDerives = $config['demandeDerives'] ?? null;
    }

    public static function nomFichier(string $clipId, int $revisionRendu): string
    {
        return 'reprise_' . str_replace('-', '', $clipId) . '_r' . $revisionRendu . '.mp4';
    }

    /**
     * Lecture du reçu après ACK perdu. Null : clé inconnue (aucun effet).
     * @throws RepriseErreur recu_illisible
     */
    public function lireRecu(string $clePublication): ?array
    {
        reprisesExiger(reprisesTexte($clePublication), 'demande_invalide', 'clePublication');
        $lignes = $this->sql->lire('SELECT clePublication, recuJson FROM RepriseLegacyRecu WHERE cleHash = ?',
            [hash('sha256', $clePublication)]);
        if ($lignes === []) {
            return null;
        }
        $recu = reprisesDesceller((string)$lignes[0]['recuJson']);
        if ($recu === null || $recu['clePublication'] !== $clePublication) {
            throw new RepriseErreur('recu_illisible', false, 'publication');
        }
        return $recu;
    }

    /** État courant d'un Clip côté Legacy, avec les étapes vivantes (dérivés, aptitude). */
    public function lireEtatClip(string $clipId): ?array
    {
        $l = $this->sql->lire('SELECT * FROM RepriseLegacyClip WHERE clipId = ?', [$clipId]);
        if ($l === [] || $l[0]['etat'] === 'vide') {
            return null;
        }
        $etat = $l[0];
        $etat['etapes'] = $etat['sha256'] !== null ? $this->depot->lireEtapes((string)$etat['sha256']) : null;
        return $etat;
    }

    public function publier(array $demande): array
    {
        // Interblocage InnoDB ou verrou SQLite occupé : la transaction entière est rejouée.
        for ($essai = 1; ; $essai++) {
            try {
                return $this->publierUneFois($demande);
            } catch (RepriseErreur $e) {
                if ($e->cause !== 'concurrence_transitoire' || $essai >= 8) {
                    throw $e;
                }
                usleep(random_int(5_000, 50_000) * $essai);
            }
        }
    }

    private function publierUneFois(array $demande): array
    {
        $d = $this->normaliser($demande);
        $empreinte = reprisesEmpreinte([REPRISES_CONTRAT_PUBLICATION, $d]);
        $cleHash = hash('sha256', $d['clePublication']);
        $maintenant = reprisesUtc(($this->horloge)());
        $apresValidation = null;

        $this->sql->debuter();
        try {
            $clip = $this->verrouillerClip($d['clipId'], $maintenant);

            $existant = $this->sql->lire('SELECT clipId, empreinte, recuJson FROM RepriseLegacyRecu WHERE cleHash = ?',
                [$cleHash]);
            if ($existant !== []) {
                $this->sql->annuler();
                if ($existant[0]['empreinte'] !== $empreinte) {
                    throw new RepriseErreur('conflit_publication', false, $d['clePublication']);
                }
                $recu = reprisesDesceller((string)$existant[0]['recuJson']);
                return $recu ?? $this->reparerRecu($d['clePublication']);
            }

            $refus = $this->motifRefus($d, $clip);
            if ($refus !== null) {
                $recu = $this->recu($d, 'refuse', $refus, null, null, $maintenant);
                $this->enregistrerRecu($d, $empreinte, $recu, $maintenant);
                $this->sql->valider();
                return $recu;
            }

            if ($d['operation'] === 'retrait') {
                $recu = $this->retirer($d, $clip, $maintenant);
                $ancien = $clip['etat'] === 'publie' ? (string)$clip['nomFichier'] : null;
                $apresValidation = fn() => $ancien !== null ? $this->supprimerPublic($ancien) : null;
            } else {
                $recu = $this->rendreVisible($d, $clip, $maintenant);
                $ancien = $clip['etat'] === 'publie' && $clip['nomFichier'] !== $recu['fichier']['nomFichier']
                    ? (string)$clip['nomFichier'] : null;
                $apresValidation = function () use ($recu, $ancien): void {
                    if ($ancien !== null) {
                        $this->supprimerPublic($ancien);
                    }
                    if ($this->demandeDerives !== null) {
                        try {
                            ($this->demandeDerives)($recu['fichier']['nomFichier'], $recu['fichier']['sha256']);
                        } catch (Throwable $e) {
                            // Publication valide ; dérivés restés en_attente, à redemander.
                            error_log('[reprises] demande de dérivés échouée : ' . $e->getMessage());
                        }
                    }
                };
            }
            $this->enregistrerRecu($d, $empreinte, $recu, $maintenant);
            ($this->pointCrash)('publication_avant_commit');
            $this->sql->valider();
        } catch (Throwable $e) {
            $this->sql->annuler();
            throw $e;
        }
        $apresValidation();
        return $recu;
    }

    /** Ordre (revisionFait, revisionRendu) strictement croissant et opérations explicites. */
    private function motifRefus(array $d, array $clip): ?string
    {
        if ($clip['etat'] !== 'vide') {
            if ($d['revisionFait'] < (int)$clip['revisionFait']) {
                return 'revision_inferieure';
            }
            if ($d['revisionFait'] === (int)$clip['revisionFait']) {
                // Un retrait n'est levé que par une révision de fait supérieure.
                if ($clip['etat'] === 'retire') {
                    return 'clip_retire';
                }
                if ($d['operation'] !== 'retrait' && $d['revisionRendu'] <= (int)$clip['revisionRendu']) {
                    return 'revision_inferieure';
                }
            }
        }
        $precedente = $d['clePublicationPrecedente'];
        switch ($d['operation']) {
            case 'publication':
                if ($clip['etat'] === 'publie') {
                    return 'remplacement_requis';
                }
                return $precedente !== null && $precedente !== $clip['clePublication']
                    ? 'precedente_incorrecte' : null;
            case 'remplacement':
                if ($clip['etat'] !== 'publie') {
                    return 'aucune_publication_a_remplacer';
                }
                return $precedente !== $clip['clePublication'] ? 'precedente_incorrecte' : null;
            default: // retrait, y compris avant toute publication (barrière contre la résurrection)
                if ($clip['etat'] === 'publie' && $precedente !== $clip['clePublication']) {
                    return 'precedente_incorrecte';
                }
                return null;
        }
    }

    private function rendreVisible(array $d, array $clip, string $maintenant): array
    {
        $depot = $this->depot->verifierRecu($d['depot']);
        reprisesExiger($depot['clipId'] === $d['clipId'] && $depot['revisionRendu'] === $d['revisionRendu'],
            'depot_incoherent', 'clipId/revisionRendu');
        $etapes = $this->depot->lireEtapes($depot['sha256']);
        if ($etapes['aptitude']['etat'] === 'echec') {
            throw new RepriseErreur('fichier_inapte_lecture', false, (string)$etapes['aptitude']['detail']);
        }
        if ($this->aptitudeRequise && $etapes['aptitude']['etat'] !== 'reussi') {
            throw new RepriseErreur('aptitude_non_verifiee', true);
        }
        $this->verifierReferences($d);

        // Visibilité atomique : copie réelle (indépendante des segments) puis rename.
        $nom = self::nomFichier($d['clipId'], $d['revisionRendu']);
        $public = $this->racinePublique . '/' . $nom;
        $lu = reprisesRelire($public);
        if ($lu === null || $lu['sha256'] !== $depot['sha256']) {
            $tmp = $this->racinePublique . '/.' . $nom . '.' . bin2hex(random_bytes(6)) . '.tmp';
            if (!copy($this->depot->cheminObjet($depot['sha256']), $tmp)) {
                @unlink($tmp);
                throw new RepriseErreur('stockage_indisponible', true, 'copie publique');
            }
            chmod($tmp, 0644);
            if (!rename($tmp, $public)) {
                @unlink($tmp);
                throw new RepriseErreur('stockage_indisponible', true, 'rename public');
            }
            $lu = reprisesRelire($public);
        }
        if ($lu === null || $lu['sha256'] !== $depot['sha256'] || $lu['taille'] !== $depot['taille']) {
            throw new RepriseErreur('lecture_non_verifiee', true, 'fichier public');
        }
        ($this->pointCrash)('publication_apres_visibilite');

        $type = self::TABLES_EVENEMENT[$d['evenementNatif']['table']];
        $reference = (int)$d['evenementNatif']['id'];
        $valeurs = [$nom, $d['matchNatif']['id'], (int)$d['cameraNative']['id'], $d['chronoUnixMs'], $type,
            $reference, $this->emplacement];

        $videoId = null;
        if ($clip['etat'] === 'publie' && $clip['videoId'] !== null
            && $this->sql->lire('SELECT videoId FROM Video WHERE videoId = ?', [(int)$clip['videoId']]) !== []) {
            // Remplacement : même videoId, aucun doublon dans les consultations historiques.
            $videoId = (int)$clip['videoId'];
            $this->sql->executer('UPDATE Video SET nomFichier = ?, nomMatch = ?, camId = ?, chrono = ?, type = ?,'
                . ' reference = ?, emplacement = ? WHERE videoId = ?', [...$valeurs, $videoId]);
        } else {
            // Video est MyISAM en production : une insertion survit à un rollback.
            // Le nom déterministe permet de la retrouver après crash sans doublon.
            $ligne = $this->sql->lire('SELECT videoId FROM Video WHERE nomFichier = ? AND type = ? AND reference = ?'
                . ' ORDER BY videoId LIMIT 1', [$nom, $type, $reference]);
            if ($ligne !== []) {
                $videoId = (int)$ligne[0]['videoId'];
                $this->sql->executer('UPDATE Video SET nomFichier = ?, nomMatch = ?, camId = ?, chrono = ?, type = ?,'
                    . ' reference = ?, emplacement = ? WHERE videoId = ?', [...$valeurs, $videoId]);
            } else {
                $this->sql->executer('INSERT INTO Video (nomFichier, nomMatch, camId, chrono, type, reference,'
                    . ' emplacement) VALUES (?, ?, ?, ?, ?, ?, ?)', $valeurs);
                $videoId = $this->sql->dernierId();
            }
        }
        ($this->pointCrash)('publication_apres_video');

        $this->sql->executer('UPDATE RepriseLegacyClip SET etat = ?, revisionFait = ?, revisionRendu = ?,'
            . ' clePublication = ?, videoId = ?, nomFichier = ?, sha256 = ?, majUtc = ? WHERE clipId = ?',
            ['publie', $d['revisionFait'], $d['revisionRendu'], $d['clePublication'], $videoId, $nom,
                $depot['sha256'], $maintenant, $d['clipId']]);

        $fichier = [
            'emplacement' => $this->emplacement,
            'nomFichier' => $nom,
            'url' => 'https://' . trim($this->emplacement, '/') . '/lookatthis/' . $nom,
            'sha256' => $depot['sha256'],
            'taille' => $depot['taille'],
            'referenceDurable' => $depot['referenceDurable'],
        ];
        return $this->recu($d, 'publie', null, $videoId, $fichier, $maintenant,
            ['etapes' => $etapes, 'derivesAttendus' => self::DERIVES_ATTENDUS]);
    }

    private function retirer(array $d, array $clip, string $maintenant): array
    {
        if ($clip['etat'] === 'publie' && $clip['videoId'] !== null) {
            $this->sql->executer('DELETE FROM Video WHERE videoId = ?', [(int)$clip['videoId']]);
        }
        ($this->pointCrash)('retrait_apres_video');
        $this->sql->executer('UPDATE RepriseLegacyClip SET etat = ?, revisionFait = ?, revisionRendu = ?,'
            . ' clePublication = ?, videoId = NULL, nomFichier = NULL, majUtc = ? WHERE clipId = ?',
            ['retire', $d['revisionFait'], max($d['revisionRendu'], (int)$clip['revisionRendu']), $d['clePublication'],
                $maintenant, $d['clipId']]);
        // L'objet durable reste conservé : sa purge relève de la conservation historique.
        return $this->recu($d, 'retire', null, null, null, $maintenant,
            ['videoRetire' => $clip['etat'] === 'publie' ? (int)$clip['videoId'] : null]);
    }

    private function verifierReferences(array $d): void
    {
        $match = $this->sql->lire('SELECT match_id, matchIdRef FROM TableMatch WHERE match_id = ?',
            [(int)$d['matchNatif']['id']]);
        if ($match === []) {
            throw new RepriseErreur('reference_native_introuvable', true, 'TableMatch');
        }
        $ref = (string)$match[0]['matchIdRef'];
        $id = (int)$d['evenementNatif']['id'];
        $lien = $d['evenementNatif']['table'] === 'TableEvenement0'
            ? $this->sql->lire('SELECT match_event_id AS m FROM TableEvenement0 WHERE event_id = ?', [$id])
            : $this->sql->lire('SELECT matchId AS m FROM Clips WHERE clipId = ?', [$id]);
        if ($lien === []) {
            throw new RepriseErreur('reference_native_introuvable', true, $d['evenementNatif']['table']);
        }
        if ((string)$lien[0]['m'] !== $ref) {
            throw new RepriseErreur('reference_native_incoherente', false, 'événement hors du match');
        }
    }

    private function verrouillerClip(string $clipId, string $maintenant): array
    {
        $ignore = $this->sql->dialecte() === 'sqlite' ? 'INSERT OR IGNORE' : 'INSERT IGNORE';
        $this->sql->executer($ignore . ' INTO RepriseLegacyClip (clipId, etat, revisionFait, revisionRendu, majUtc)'
            . " VALUES (?, 'vide', 0, 0, ?)", [$clipId, $maintenant]);
        $suffixe = $this->sql->dialecte() === 'sqlite' ? '' : ' FOR UPDATE';
        return $this->sql->lire('SELECT * FROM RepriseLegacyClip WHERE clipId = ?' . $suffixe, [$clipId])[0];
    }

    private function recu(array $d, string $etat, ?string $motif, ?int $videoId, ?array $fichier, string $utc,
        array $extra = []): array
    {
        return reprisesSceller([
            'contrat' => REPRISES_CONTRAT_PUBLICATION,
            'clePublication' => $d['clePublication'],
            'clipId' => $d['clipId'],
            'revisionFait' => $d['revisionFait'],
            'revisionRendu' => $d['revisionRendu'],
            'operation' => $d['operation'],
            'etat' => $etat,
            'motif' => $motif,
            'mediaNatif' => $videoId === null ? null
                : ['instance' => $this->instance, 'table' => 'Video', 'id' => (string)$videoId],
            'fichier' => $fichier,
            'verifieUtc' => $utc,
        ] + $extra);
    }

    private function enregistrerRecu(array $d, string $empreinte, array $recu, string $utc): void
    {
        $this->sql->executer('INSERT INTO RepriseLegacyRecu (cleHash, clePublication, clipId, revisionFait,'
            . ' revisionRendu, operation, etat, empreinte, videoId, recuJson, creeUtc)'
            . ' VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)',
            [hash('sha256', $d['clePublication']), $d['clePublication'], $d['clipId'], $d['revisionFait'],
                $d['revisionRendu'], $d['operation'], $recu['etat'], $empreinte,
                $recu['mediaNatif'] === null ? null : (int)$recu['mediaNatif']['id'], reprisesJson($recu), $utc]);
    }

    /**
     * Reçu illisible : l'original est préservé dans recuIllisibleJson ; le
     * reçu est reconstruit uniquement depuis les colonnes faisant autorité,
     * avec un marqueur explicite. Aucun effet n'est rejoué.
     */
    private function reparerRecu(string $cle): array
    {
        $this->sql->debuter();
        try {
            $l = $this->sql->lire('SELECT * FROM RepriseLegacyRecu WHERE cleHash = ?' . ($this->sql->dialecte() === 'sqlite'
                ? '' : ' FOR UPDATE'), [hash('sha256', $cle)])[0];
            $recu = reprisesDesceller((string)$l['recuJson']);
            if ($recu === null) {
                $recu = reprisesSceller([
                    'contrat' => REPRISES_CONTRAT_PUBLICATION,
                    'clePublication' => $l['clePublication'],
                    'clipId' => $l['clipId'],
                    'revisionFait' => (int)$l['revisionFait'],
                    'revisionRendu' => (int)$l['revisionRendu'],
                    'operation' => $l['operation'],
                    'etat' => $l['etat'],
                    'motif' => null,
                    'mediaNatif' => $l['videoId'] === null ? null
                        : ['instance' => $this->instance, 'table' => 'Video', 'id' => (string)$l['videoId']],
                    'fichier' => null,
                    'verifieUtc' => $l['creeUtc'],
                    'reconstruit' => true,
                ]);
                $this->sql->executer('UPDATE RepriseLegacyRecu SET recuIllisibleJson = COALESCE(recuIllisibleJson, ?),'
                    . ' recuJson = ? WHERE cleHash = ?', [(string)$l['recuJson'], reprisesJson($recu), $l['cleHash']]);
            }
            $this->sql->valider();
            return $recu;
        } catch (Throwable $e) {
            $this->sql->annuler();
            throw $e;
        }
    }

    private function supprimerPublic(string $nom): void
    {
        $chemin = $this->racinePublique . '/' . basename($nom);
        if (is_file($chemin) && !@unlink($chemin)) {
            error_log('[reprises] fichier public non supprimé : ' . $nom);
        }
    }

    private function normaliser(array $x): array
    {
        reprisesExiger(reprisesTexte($x['clePublication'] ?? null), 'demande_invalide', 'clePublication');
        reprisesExiger(reprisesUuid($x['clipId'] ?? null), 'demande_invalide', 'clipId');
        reprisesExiger(reprisesUuid($x['replayId'] ?? null), 'demande_invalide', 'replayId');
        reprisesExiger(reprisesEntierPositif($x['revisionFait'] ?? null), 'demande_invalide', 'revisionFait');
        reprisesExiger(reprisesEntierPositif($x['revisionRendu'] ?? null), 'demande_invalide', 'revisionRendu');
        reprisesExiger(in_array($x['operation'] ?? null, self::OPERATIONS, true), 'demande_invalide', 'operation');
        $precedente = $x['clePublicationPrecedente'] ?? null;
        reprisesExiger($precedente === null || reprisesTexte($precedente), 'demande_invalide', 'clePublicationPrecedente');
        reprisesExiger($precedente !== $x['clePublication'], 'demande_invalide', 'clePublicationPrecedente');
        $retrait = $x['operation'] === 'retrait';

        $d = [
            'clePublication' => $x['clePublication'],
            'clipId' => $x['clipId'],
            'revisionFait' => $x['revisionFait'],
            'revisionRendu' => $x['revisionRendu'],
            'replayId' => $x['replayId'],
            'operation' => $x['operation'],
            'clePublicationPrecedente' => $precedente,
            'matchNatif' => $this->reference($x['matchNatif'] ?? null, ['TableMatch'], !$retrait, 'matchNatif'),
            'cameraNative' => $this->reference($x['cameraNative'] ?? null, null, !$retrait, 'cameraNative'),
            'evenementNatif' => $this->reference($x['evenementNatif'] ?? null, array_keys(self::TABLES_EVENEMENT),
                !$retrait, 'evenementNatif'),
            'chronoUnixMs' => null,
            'depot' => null,
        ];
        if (!$retrait) {
            $chrono = $x['chronoUnixMs'] ?? null;
            reprisesExiger($chrono === null || (is_int($chrono) && $chrono > 0), 'demande_invalide', 'chronoUnixMs');
            $d['chronoUnixMs'] = $chrono;
            reprisesExiger(is_array($x['depot'] ?? null), 'demande_invalide', 'depot');
            $depot = $x['depot'];
            $d['depot'] = [
                'cleDepot' => $depot['cleDepot'] ?? null,
                'referenceDurable' => $depot['referenceDurable'] ?? null,
                'sha256' => is_string($depot['sha256'] ?? null) ? strtolower($depot['sha256']) : null,
                'taille' => $depot['taille'] ?? null,
                'lectureVerifiee' => $depot['lectureVerifiee'] ?? null,
            ];
        } else {
            reprisesExiger(($x['depot'] ?? null) === null, 'demande_invalide', 'depot');
        }
        return $d;
    }

    private function reference($r, ?array $tables, bool $requise, string $champ): ?array
    {
        if ($r === null && !$requise) {
            return null;
        }
        reprisesExiger(is_array($r), 'demande_invalide', $champ);
        reprisesExiger(($r['instance'] ?? null) === $this->instance, 'instance_incorrecte', $champ);
        reprisesExiger(reprisesTexte($r['table'] ?? null)
            && ($tables === null || in_array($r['table'], $tables, true)), 'demande_invalide', $champ . '.table');
        reprisesExiger(is_string($r['id'] ?? null) && preg_match('/^[1-9][0-9]{0,18}$/', $r['id']) === 1,
            'demande_invalide', $champ . '.id');
        return ['instance' => $r['instance'], 'table' => $r['table'], 'id' => $r['id']];
    }
}
