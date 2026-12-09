<?php
declare(strict_types=1);
require_once __DIR__ . '/penalites_officielles.php';

/** Writer destinataire : valeurs natives revues par Backend, jamais un rapprocheur. */
final class PublicationSportive
{
    public function __construct(private mysqli $bd, private $pause = null) {}

    private static function json(array $v): string
    {
        return json_encode($v, JSON_THROW_ON_ERROR | JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
    }

    private static function ordonner(array $v): array
    {
        if (!array_is_list($v)) ksort($v);
        foreach ($v as &$valeur) if (is_array($valeur)) $valeur = self::ordonner($valeur);
        unset($valeur);
        return $v;
    }

    private function sql(string $sql, array $v = []): array
    {
        $q = $this->bd->prepare($sql);
        if ($v) $q->bind_param(str_repeat('s', count($v)), ...$v);
        $q->execute();
        $r = $q->get_result();
        $l = $r ? $r->fetch_all(MYSQLI_ASSOC) : [];
        $q->close();
        return $l;
    }

    private static function identique(?array $a, ?array $b): bool
    {
        if ($a === null || $b === null) return $a === $b;
        $normaliser = static function ($v) {
            ksort($v);
            return array_map(static fn($x) => $x === null ? null : (string)$x, $v);
        };
        return $normaliser($a) === $normaliser($b);
    }

    private static function exiger(bool $ok, string $motif): void
    {
        if (!$ok) throw new DomainException($motif);
    }

    private function joueur($id): void
    {
        self::exiger(is_int($id) && $id > 0 && count($this->sql('SELECT joueur_id FROM TableJoueur WHERE joueur_id=?', [$id])) === 1,
            'IDENTITE_LEGACY_A_CONFIRMER');
    }

    /** Une seule instruction métier par opération ; journal validé AVANT son effet. */
    public function publier(array $demande): array
    {
        $version = $demande['version'] ?? null;
        if (!in_array($version, ['publication-sportive-v1', 'publication-sportive-v2'], true)
            || !is_int($demande['matchLegacyId'] ?? null) || $demande['matchLegacyId'] <= 0
            || !is_string($demande['matchIdRef'] ?? null)
            || !is_array($demande['operations'] ?? null) || !array_is_list($demande['operations'])
            || count($demande['operations']) > 300) throw new InvalidArgumentException('DEMANDE_INVALIDE');
        self::exiger($version !== 'publication-sportive-v2' || PenalitesOfficielles::disponibles($this->bd),
            'MIGRATION_PUBLICATION_SPORTIVE_V2_REQUISE');
        $operations = [];
        foreach ($demande['operations'] as $o) {
            if (!is_array($o) || !is_string($o['cle'] ?? null) || !preg_match('/^[a-zA-Z0-9:_-]{1,128}$/D', $o['cle'])
                || isset($operations[$o['cle']])) throw new InvalidArgumentException('CLE_OPERATION_INVALIDE');
            $operations[$o['cle']] = $o;
        }
        $selection = array_key_exists('selection', $demande) ? $demande['selection'] : array_keys($operations);
        if (!is_array($selection) || !array_is_list($selection)
            || array_filter($selection, static fn($c) => !is_string($c))
            || array_diff($selection, array_keys($operations))) {
            throw new InvalidArgumentException('SELECTION_INVALIDE');
        }
        // Connexion dédiée autocommit : aucune illusion de rollback des tables MyISAM.
        $this->bd->autocommit(true);
        $moteurJournal = $this->sql("SELECT ENGINE FROM information_schema.TABLES WHERE TABLE_SCHEMA=DATABASE() AND TABLE_NAME='sync_publication_sportive'")[0]['ENGINE'] ?? null;
        self::exiger($moteurJournal === 'InnoDB', 'JOURNAL_INNODB_REQUIS');
        $this->bd->query("SET SESSION sql_mode='STRICT_ALL_TABLES,NO_ENGINE_SUBSTITUTION'");
        $this->bd->query('LOCK TABLES TableMatch WRITE, TableEvenement0 WRITE, TableJoueur READ,
            EventType READ, EventTypeDetail READ, sync_publication_sportive WRITE'
            . ($version === 'publication-sportive-v2'
                ? ', sync_penalites_officielles WRITE, Ligue READ' : ''));
        try {
            $match = $this->sql('SELECT * FROM TableMatch WHERE match_id=?', [$demande['matchLegacyId']])[0] ?? null;
            self::exiger($match !== null && (string)$match['matchIdRef'] === $demande['matchIdRef'], 'CIBLE_MATCH_MODIFIEE');
            $resultats = []; $visites = [];
            $executer = function (string $cle) use (&$executer, &$resultats, &$visites, $operations, $selection, $match, $version): array {
                if (isset($resultats[$cle])) return $resultats[$cle];
                $o = $operations[$cle];
                $r = ['cle' => $cle, 'etat' => 'intervention', 'motif' => null];
                if (!in_array($cle, $selection, true) || ($o['decision'] ?? 'appliquer') === 'exclure') {
                    return $resultats[$cle] = array_replace($r, ['etat' => 'ignoree', 'motif' => 'NON_SELECTIONNEE']);
                }
                if (isset($visites[$cle])) return array_replace($r, ['motif' => 'DEPENDANCE_CYCLIQUE']);
                $visites[$cle] = true;
                try {
                    self::exiger(!array_key_exists('decision', $o) || in_array($o['decision'], ['appliquer', 'exclure'], true), 'DECISION_INVALIDE');
                    self::exiger(($o['action'] ?? '') !== 'ajouter_penalite_officielle' || $version === 'publication-sportive-v2',
                        'CONVENTION_PENALITE_NON_CAPTUREE_REQUISE');
                    $terminee = $this->sql("SELECT cle FROM sync_publication_sportive WHERE matchId=? AND cle=? AND etat='appliquee'", [$match['match_id'], $cle]);
                    if ($terminee) return $resultats[$cle] = array_replace($r, $this->appliquer($match, $o, $resultats));
                    $deps = array_key_exists('dependances', $o) ? $o['dependances'] : [];
                    self::exiger(is_array($deps) && array_is_list($deps), 'DEPENDANCES_INVALIDES');
                    foreach ($deps as $dep) {
                        self::exiger(is_string($dep) && isset($operations[$dep]), 'DEPENDANCE_ABSENTE');
                        self::exiger($executer($dep)['etat'] === 'appliquee', 'DEPENDANCE_NON_APPLIQUEE:' . $dep);
                    }
                    $r = array_replace($r, $this->appliquer($match, $o, $resultats));
                } catch (DomainException $e) {
                    $r['motif'] = $e->getMessage();
                    // Un refus avant préparation peut être régénéré par Backend ;
                    // une réponse absente ou un plan réservé reste immuable.
                    $r['contenuReserve'] = (bool)$this->sql('SELECT cle FROM sync_publication_sportive WHERE matchId=? AND cle=?', [$match['match_id'], $cle]);
                    if ($r['motif'] === 'CONVENTION_PENALITE_NON_CAPTUREE_REQUISE'
                        || str_starts_with($r['motif'], 'CODE_OFFICIEL_NON_PRIS_EN_CHARGE:')
                        || str_starts_with($r['motif'], 'CORRESPONDANCE_OFFICIELLE_')
                        || in_array($r['motif'], ['SPORT_PENALITE_OFFICIELLE_NON_PRIS_EN_CHARGE', 'CATALOGUE_HQ_NON_PRIS_EN_CHARGE'], true)) {
                        $r += ['categorie' => 'limite_integration', 'responsable' => 'agent-siteweb'];
                    }
                } catch (Throwable $e) {
                    error_log('[publication-sportive] ' . $e->getMessage());
                    $r['etat'] = 'echouee'; $r['motif'] = 'ECHEC_TECHNIQUE_REPRENDRE_MEME_CLE';
                }
                unset($visites[$cle]);
                return $resultats[$cle] = $r;
            };
            foreach (array_keys($operations) as $cle) $executer($cle);
            return ['version' => $version, 'matchLegacyId' => (int)$match['match_id'],
                'operations' => array_map(static fn($cle) => $resultats[$cle], array_keys($operations))];
        } finally {
            $this->bd->query('UNLOCK TABLES');
        }
    }

    private function appliquer(array $match, array $o, array $resultats): array
    {
        $cle = $o['cle'];
        // Les choix de lot ne font pas partie du contenu immuable d'une correction.
        unset($o['decision']);
        $empreinte = hash('sha256', self::json(self::ordonner($o)));
        $journal = $this->sql('SELECT * FROM sync_publication_sportive WHERE matchId=? AND cle=?', [$match['match_id'], $cle])[0] ?? null;
        if ($journal) {
            self::exiger(hash_equals($journal['empreinte'], $empreinte), 'CLE_REUTILISEE_AVEC_AUTRE_CONTENU');
            $plan = json_decode($journal['planJson'], true, 64, JSON_THROW_ON_ERROR);
        } else {
            self::exiger(($o['confirmee'] ?? false) === true, 'PROPOSITION_A_CONFIRMER');
            $plan = $this->preparer($match, $o, $resultats);
            $conflit = $this->sql("SELECT cle FROM sync_publication_sportive WHERE tableCible=? AND cibleId=? AND etat='preparee'", [$plan['table'], $plan['id']]);
            self::exiger(!$conflit, 'AUTRE_OPERATION_A_REPRENDRE');
            $this->sql("INSERT INTO sync_publication_sportive (matchId,cle,empreinte,tableCible,cibleId,planJson,etat) VALUES (?,?,?,?,?,?,'preparee')",
                [$match['match_id'], $cle, $empreinte, $plan['table'], $plan['id'], self::json($plan)]);
        }
        $lire = fn() => $this->sql('SELECT * FROM `' . $plan['table'] . '` WHERE `' . $plan['pk'] . '`=?', [$plan['id']])[0] ?? null;
        $courant = $lire();
        if ($journal && $journal['etat'] === 'appliquee') {
            // Le journal atteste le passé ; les writers historiques restent légitimes.
            // Vérifier les faits sportifs, sans figer les métadonnées de la ligne.
            $champs = $plan['table'] === 'TableEvenement0'
                ? ['event_id', 'match_event_id', 'joueur_event_ref', 'equipe_event_id', 'code', 'souscode', 'chrono', 'noSequence']
                : ($plan['table'] === 'TableMatch'
                    ? ['match_id', 'matchIdRef', 'eq_dom', 'eq_vis'] : array_keys($plan['apres']));
            $projectionRejeu = array_flip(array_merge($champs, array_keys($plan['valeurs'])));
            self::exiger($courant !== null, 'CIBLE_APPLIQUEE_SUPPRIMEE');
            self::exiger(self::identique(array_intersect_key($courant, $projectionRejeu),
                array_intersect_key($plan['apres'], $projectionRejeu)), 'CIBLE_APPLIQUEE_MODIFIEE');
            return ['etat' => 'appliquee', 'rejouee' => true, 'cibleId' => (int)$journal['cibleId']]
                + ($journal['tableCible'] === 'sync_penalites_officielles' ? ['typeCible' => 'penalite_officielle'] : []);
        }
        // INSERT : comparer seulement les colonnes explicites, les autres sont natives/default.
        $projection = static fn($r) => $r === null ? null : array_intersect_key($r, $plan['apres']);
        if (!self::identique($projection($courant), $plan['apres'])) {
            self::exiger(self::identique($courant, $plan['avant']), 'ETAT_DISTANT_MODIFIE_INTERVENTION');
            if ($this->pause) ($this->pause)('avant-ecriture', $cle);
            $colonnes = array_keys($plan['valeurs']);
            if ($plan['avant'] === null) {
                $this->sql('INSERT INTO `' . $plan['table'] . '` (`' . implode('`,`', $colonnes) . '`) VALUES ('
                    . implode(',', array_fill(0, count($colonnes), '?')) . ')', array_values($plan['valeurs']));
            } else {
                $this->sql('UPDATE `' . $plan['table'] . '` SET ' . implode(',', array_map(static fn($c) => '`' . $c . '`=?', $colonnes))
                    . ' WHERE `' . $plan['pk'] . '`=?', array_merge(array_values($plan['valeurs']), [$plan['id']]));
            }
            if ($this->pause) ($this->pause)('apres-ecriture', $cle);
            self::exiger(self::identique($projection($lire()), $plan['apres']), 'VERIFICATION_EFFET_ECHOUEE');
        }
        $this->sql("UPDATE sync_publication_sportive SET etat='appliquee' WHERE matchId=? AND cle=?", [$match['match_id'], $cle]);
        return ['etat' => 'appliquee', 'rejouee' => false, 'cibleId' => $plan['id']]
            + ($plan['table'] === 'sync_penalites_officielles' ? ['typeCible' => 'penalite_officielle'] : []);
    }

    private function preparer(array $m, array $o, array $resultats): array
    {
        $action = $o['action'] ?? '';
        $v = $o['valeurs'] ?? [];
        self::exiger(is_array($v) && ($action === 'retirer_evenement' || !array_is_list($v)), 'VALEURS_NATIVES_REQUISES');
        if ($action !== 'modifier_match') {
            self::exiger($m['matchIdRef'] !== null && $m['matchIdRef'] !== ''
                && count($this->sql('SELECT match_id FROM TableMatch WHERE matchIdRef=?', [$m['matchIdRef']])) === 1, 'REFERENCE_MATCH_ABSENTE_OU_AMBIGUE');
        }
        $table = 'TableEvenement0'; $pk = 'event_id'; $avant = null;
        if ($action === 'ajouter_penalite_officielle') {
            return $this->preparerPenaliteOfficielle($m, $o, $v);
        } elseif ($action === 'modifier_match') {
            $table = 'TableMatch'; $pk = 'match_id'; $id = (int)$m[$pk];
            $avant = $this->sql('SELECT * FROM TableMatch WHERE match_id=?', [$id])[0];
            self::exiger(!array_diff(array_keys($v), ['score_dom', 'score_vis', 'alignementDom', 'alignementVis', 'gardienDom', 'gardienVis']), 'CHAMP_MATCH_NON_AUTORISE');
            foreach ($v as $c => $val) {
                if (str_starts_with($c, 'alignement')) {
                    self::exiger(is_string($val), 'ALIGNEMENT_JSON_REQUIS');
                    $ids = json_decode($val, true);
                    self::exiger(is_array($ids) && array_is_list($ids), 'ALIGNEMENT_JSON_REQUIS');
                    foreach ($ids as $joueur) $this->joueur($joueur);
                } elseif (str_starts_with($c, 'gardien')) {
                    $this->joueur($val);
                } else self::exiger(is_int($val) && $val >= 0, 'POINTAGE_INVALIDE');
            }
        } elseif (in_array($action, ['modifier_evenement', 'retirer_evenement'], true)) {
            $id = $o['eventId'] ?? 0;
            self::exiger(is_int($id) && $id > 0, 'EVENEMENT_REQUIS');
            $avant = $this->sql('SELECT * FROM TableEvenement0 WHERE event_id=? AND match_event_id=?', [$id, $m['matchIdRef']])[0] ?? null;
            self::exiger($avant !== null, 'EVENEMENT_ABSENT_DU_MATCH');
            self::exiger(in_array((int)$avant['code'], [0, 1, 3, 4, 15], true), 'NATURE_NON_PRISE_EN_CHARGE');
            if ($action === 'retirer_evenement') $v = ['code' => 15]; // Convention remove de dechargeMatchs_2.php.
            else self::exiger(!array_diff(array_keys($v), ['joueur_event_ref', 'equipe_event_id', 'souscode']), 'CHAMP_EVENEMENT_NON_AUTORISE');
            if ((int)$avant['code'] === 0 && ($action === 'retirer_evenement'
                || isset($v['equipe_event_id']) || isset($v['souscode']))) {
                // Le retrait du but ne doit pas laisser de points d'assistance actifs.
                // Aucun choix implicite lorsque plusieurs événements partagent le chrono.
                $passes = $this->sql('SELECT event_id,equipe_event_id,souscode FROM TableEvenement0 WHERE match_event_id=? AND chrono=? AND code=1',
                    [$m['matchIdRef'], $avant['chrono']]);
                foreach ($passes as $passe) {
                    self::exiger($action !== 'retirer_evenement'
                        && (string)$passe['equipe_event_id'] === (string)($v['equipe_event_id'] ?? $avant['equipe_event_id'])
                        && (string)$passe['souscode'] === (string)($v['souscode'] ?? $avant['souscode']),
                        'ASSISTANCE_A_TRAITER_EXPLICITEMENT:' . $passe['event_id']);
                }
            }
        } elseif (in_array($action, ['ajouter_evenement', 'ajouter_assistance'], true)) {
            self::exiger($m['matchIdRef'] !== null && $m['matchIdRef'] !== '', 'REFERENCE_MATCH_ABSENTE');
            self::exiger(count($this->sql('SELECT match_id FROM TableMatch WHERE matchIdRef=?', [$m['matchIdRef']])) === 1, 'REFERENCE_MATCH_AMBIGUE');
            $prochain = $this->sql("SELECT AUTO_INCREMENT FROM information_schema.TABLES WHERE TABLE_SCHEMA=DATABASE() AND TABLE_NAME='TableEvenement0'")[0]['AUTO_INCREMENT'] ?? null;
            self::exiger($prochain !== null && (int)$prochain > 0, 'COMPTEUR_CANONIQUE_INDISPONIBLE');
            $id = max((int)$prochain, 1 + max((int)$this->sql('SELECT COALESCE(MAX(event_id),0) AS n FROM TableEvenement0')[0]['n'],
                (int)$this->sql("SELECT COALESCE(MAX(cibleId),0) AS n FROM sync_publication_sportive WHERE tableCible='TableEvenement0'")[0]['n']));
            if ($action === 'ajouter_assistance') {
                $butId = $o['butId'] ?? null;
                if (isset($o['butOperation'])) {
                    self::exiger(is_string($o['butOperation']) && in_array($o['butOperation'], $o['dependances'] ?? [], true), 'DEPENDANCE_BUT_REQUISE');
                    $butId = $resultats[$o['butOperation']]['cibleId'] ?? null;
                }
                self::exiger(is_int($butId) && $butId > 0, 'BUT_REQUIS');
                $but = $this->sql('SELECT * FROM TableEvenement0 WHERE event_id=? AND match_event_id=? AND code=0', [$butId, $m['matchIdRef']])[0] ?? null;
                self::exiger($but !== null, 'BUT_ABSENT');
                self::exiger(array_keys($v) === ['joueur_event_ref'], 'ASSISTANCE_SANS_RANG');
                // Même chrono/équipe/souscode/séquence que le but : écriture Legacy attestée.
                $v += ['code' => 1, 'chrono' => (int)$but['chrono'], 'noSequence' => (int)$but['noSequence'],
                    'souscode' => (int)$but['souscode'], 'equipe_event_id' => (int)$but['equipe_event_id']];
            } else {
                self::exiger(($o['conventionsNativesConfirmees'] ?? false) === true, 'HORODATAGE_SEQUENCE_EQUIVALENCES_A_ARBITRER');
                $champs = ['code', 'chrono', 'noSequence', 'souscode', 'equipe_event_id', 'joueur_event_ref'];
                self::exiger(count($v) === count($champs) && !array_diff($champs, array_keys($v)), 'EVENEMENT_NATIF_INCOMPLET');
                self::exiger(in_array($v['code'], [0, 3, 4], true), 'NATURE_NON_PRISE_EN_CHARGE');
                foreach ($v as $val) self::exiger(is_int($val) && $val >= 0, 'VALEUR_NATIVE_INVALIDE');
            }
            // Preuve d'origine indispensable si une capture réutilise l'ID réservé
            // entre une panne avant INSERT et la reprise du plan.
            $v += ['event_id' => $id, 'match_event_id' => $m['matchIdRef'],
                'publicationSportiveCle' => hash('sha256', $m['match_id'] . ':' . $o['cle'])];
        } else throw new DomainException('ACTION_NON_PRISE_EN_CHARGE');
        if ($table === 'TableEvenement0') {
            if (isset($v['joueur_event_ref'])) $this->joueur($v['joueur_event_ref']);
            if (isset($v['equipe_event_id'])) self::exiger(is_int($v['equipe_event_id']) && in_array((string)$v['equipe_event_id'], [(string)$m['eq_dom'], (string)$m['eq_vis']], true), 'EQUIPE_HORS_MATCH');
            $code = $v['code'] ?? (int)$avant['code'];
            $sc = $v['souscode'] ?? (int)$avant['souscode'];
            self::exiger(is_int($sc) && $sc >= 0, 'SOUSCODE_INVALIDE');
            if ($code !== 15 && ($avant === null || array_key_exists('souscode', $v))) {
                $connus = $this->sql('SELECT Code FROM EventTypeDetail WHERE Code=? AND Subcode=? UNION ALL SELECT Code FROM EventType WHERE Code=? AND Subcode=?', [$code, $sc, $code, $sc]);
                // Présence gardien écrite nativement par dechargeMatchs_2.php (cas 12),
                // reconnue par statsMatch.php, même sans entrée dans le catalogue.
                $presenceGardienNative = $action === 'ajouter_evenement' && $code === 3 && $sc === 5;
                self::exiger((bool)$connus || $presenceGardienNative, 'CODE_SOUSCODE_NON_ATTESTE_PAR_CATALOGUE');
            }
        }
        if ($avant !== null) {
            self::exiger(is_array($o['avant'] ?? null)
                && !array_diff(array_keys($avant), array_keys($o['avant'])), 'PRECONDITION_NATIVE_INCOMPLETE');
            // Deux corrections sur des champs distincts d'une même ligne sont indépendantes.
            // Les clés de cible/capture restent toujours des préconditions.
            $proteges = $table === 'TableMatch'
                ? ['match_id', 'matchIdRef', 'eq_dom', 'eq_vis']
                : ['event_id', 'match_event_id', 'chrono', 'noSequence', 'code', 'equipe_event_id'];
            $champs = $action === 'retirer_evenement' ? array_keys($avant) : array_merge($proteges, array_keys($v));
            $projection = array_flip($champs);
            self::exiger(self::identique(array_intersect_key($o['avant'], $projection), array_intersect_key($avant, $projection)), 'REVISION_CIBLE_MODIFIEE');
        }
        return ['table' => $table, 'pk' => $pk, 'id' => $id, 'avant' => $avant,
            'valeurs' => $v, 'apres' => $avant === null ? $v : array_replace($avant, $v)];
    }

    private function preparerPenaliteOfficielle(array $m, array $o, array $v): array
    {
        $champs = ['joueur_event_ref', 'equipe_event_id', 'categorieOfficielle', 'codeOfficiel', 'periodeOfficielle', 'tempsOfficiel'];
        self::exiger(count($v) === count($champs) && !array_diff($champs, array_keys($v)), 'FAITS_OFFICIELS_INCOMPLETS');
        $this->joueur($v['joueur_event_ref']);
        self::exiger(is_int($v['equipe_event_id']) && in_array((string)$v['equipe_event_id'],
            [(string)$m['eq_dom'], (string)$m['eq_vis']], true), 'EQUIPE_HORS_MATCH');
        foreach (['categorieOfficielle', 'codeOfficiel', 'periodeOfficielle'] as $champ) {
            self::exiger(is_string($v[$champ]) && preg_match('/^[A-Z0-9_:-]{1,32}$/D', $v[$champ]) === 1,
                'FAIT_OFFICIEL_INVALIDE:' . $champ);
        }
        self::exiger(is_string($v['tempsOfficiel']) && preg_match('/^[0-9]{2}:[0-5][0-9]$/D', $v['tempsOfficiel']) === 1,
            'TEMPS_OFFICIEL_INVALIDE');
        $source = $o['source'] ?? null;
        self::exiger(is_array($source) && count($source) === 4
            && ($source['type'] ?? null) === 'feuille_acroform_confirmee'
            && is_string($source['matchBackendId'] ?? null)
            && preg_match('/^[0-9a-f]{8}-[0-9a-f]{4}-[0-9a-f]{4}-[0-9a-f]{4}-[0-9a-f]{12}$/iD', $source['matchBackendId']) === 1
            && is_string($source['empreinteOfficielle'] ?? null)
            && preg_match('/^[0-9a-f]{64}$/iD', $source['empreinteOfficielle']) === 1
            && is_string($source['ligne'] ?? null) && preg_match('/^[1-9][0-9]{0,8}$/D', $source['ligne']) === 1,
            'PROVENANCE_OFFICIELLE_INVALIDE');
        // Sport et édition sont résolus côté destinataire à partir du match.
        PenalitesOfficielles::contexte($this->bd, $m);
        $motif = PenalitesOfficielles::MOTIFS[$v['codeOfficiel']] ?? null;
        self::exiger($motif !== null && $v['categorieOfficielle'] === 'MINEURE',
            'CODE_OFFICIEL_NON_PRIS_EN_CHARGE:' . $v['codeOfficiel'] . ':' . $v['categorieOfficielle']);
        self::exiger(in_array($motif['souscode'], PenalitesOfficielles::souscodesNatifs($this->bd), true),
            'CORRESPONDANCE_OFFICIELLE_NON_ATTESTEE:' . $v['codeOfficiel']);
        // Même protocole de réservation/reprise que v1, dans un espace d'IDs distinct
        // et explicite. Aucun faux EventComId de capture ni chrono synthétique.
        $prochain = $this->sql("SELECT AUTO_INCREMENT FROM information_schema.TABLES WHERE TABLE_SCHEMA=DATABASE() AND TABLE_NAME='sync_penalites_officielles'")[0]['AUTO_INCREMENT'] ?? null;
        self::exiger($prochain !== null && (int)$prochain > 0, 'COMPTEUR_CANONIQUE_INDISPONIBLE');
        $id = max((int)$prochain, 1 + max((int)$this->sql('SELECT COALESCE(MAX(penalite_id),0) AS n FROM sync_penalites_officielles')[0]['n'],
            (int)$this->sql("SELECT COALESCE(MAX(cibleId),0) AS n FROM sync_publication_sportive WHERE tableCible='sync_penalites_officielles'")[0]['n']));
        $v += ['penalite_id' => $id, 'matchLegacyId' => $m['match_id'], 'match_event_id' => $m['matchIdRef'],
            'noSequence' => 0, 'souscode' => $motif['souscode'], 'sport' => 'HOCKEY_GLACE', 'catalogue' => PenalitesOfficielles::CATALOGUE,
            'sourceJson' => self::json($source), 'publicationSportiveCle' => hash('sha256', $m['match_id'] . ':' . $o['cle'])];
        return ['table' => 'sync_penalites_officielles', 'pk' => 'penalite_id', 'id' => $id,
            'avant' => null, 'valeurs' => $v, 'apres' => $v];
    }
}
