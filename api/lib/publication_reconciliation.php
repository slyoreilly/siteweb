<?php
declare(strict_types=1);

// Réservé au lanceur CLI opérateur. Aucune reprise automatique par le POST.
trait PublicationReconciliation
{
    private bool $lectureReconciliation = false;
    private ?array $registreAReconstruire = null;

    public function reconcilierDates(string $corps, array $autorisation): array
    {
        [$c, $p] = publicationDecoderCommande($corps);
        publicationValiderPlanV2($p, $this->instance);
        foreach (['operateur', 'motif', 'contexteJson', 'sousOperation'] as $champ)
            if (!is_string($autorisation[$champ] ?? null) || trim($autorisation[$champ]) === '')
                throw new InvalidArgumentException('AUTORISATION_INCOMPLETE:' . $champ);
        foreach (['equipeId', 'equipeLigueId', 'identiteId', 'abonnementId'] as $champ)
            if (!is_int($autorisation[$champ] ?? null) || $autorisation[$champ] <= 0)
                throw new InvalidArgumentException('AUTORISATION_INCOMPLETE:' . $champ);
        if (($autorisation['decision'] ?? null) !== 'reconcilier-dates-equivalentes')
            throw new InvalidArgumentException('DECISION_EXPLICITE_REQUISE');
        $this->bd->autocommit(false);
        $this->lectureReconciliation = true;
        $this->registreAReconstruire = null;
        try {
            $this->verrouiller(true);
            foreach (['sync_publication_reconciliations', 'sync_publication_operations', 'sync_publication_sous_operations', 'sync_publication_cles'] as $table)
                if (($this->lignes("SHOW TABLE STATUS LIKE '$table'")[0]['Engine'] ?? null) !== 'InnoDB')
                    throw new PublicationConflit('JOURNAL_RECONCILIATION_NON_TRANSACTIONNEL:' . $table);
            $refuser = static function (bool $condition, string $detail): void {
                if (!$condition) throw new PublicationConflit('RECONCILIATION_REFUSEE:' . $detail);
            };
            $this->verifierContraintes();
            $ops = $this->lignes('SELECT * FROM sync_publication_operations WHERE instance=? AND cleIdempotence=?', [$this->instance, $c['cleIdempotence']]);
            $refuser(count($ops) === 1, 'CLE_ABSENTE');
            $o = $ops[0];
            $refuser($o['empreinte'] === $c['empreinte'] && $o['planJson'] === $c['planJson']
                && $o['contexteJson'] === $autorisation['contexteJson'], 'COMMANDE_OU_CONTEXTE');
            $refuser($o['etat'] === 'conflit' && $o['recuJson'] === null
                && in_array($o['diagnostic'], ['CREATION_DIVERGENTE:debutAbon', 'CREATION_DIVERGENTE:finAbon'], true), 'DIAGNOSTIC');
            $contexte = json_decode($o['contexteJson'], true, 64, JSON_THROW_ON_ERROR);
            $v = $this->verification($p);
            $refuser($v['valide'] && array_intersect_key($v['donnees']['saison'][0], array_flip(['debut','fin'])) === $contexte['periode'], 'CONTEXTE_MODIFIE');
            $etapes = $this->etapes($p, $contexte);
            $lignes = $this->lignes('SELECT * FROM sync_publication_sous_operations WHERE operationId=? ORDER BY ordinal', [$o['operationId']]);
            $refuser(count($lignes) === count($etapes), 'ETAPES_INCOMPLETES');
            $cible = null;
            foreach ($etapes as $ordinal => [$cle, $type, $json, $hash]) {
                $e = $lignes[$ordinal];
                $refuser($e['cleSousOperation'] === $cle && (int)$e['ordinal'] === $ordinal && $e['type'] === $type
                    && $e['parametresJson'] === $json && $e['empreinteParametres'] === $hash, 'PLAN_ETAPES');
                if ($cle === $autorisation['sousOperation']) {
                    $refuser($type === 'joueur-equipe' && $e['etat'] === 'conflit', 'CIBLE');
                    $cible = $ordinal;
                } elseif ($cible === null) $refuser($e['etat'] === 'appliquee', 'PREFIXE_NON_APPLIQUE');
                else $refuser($e['etat'] === 'preparee' && $e['legacyId'] === null && $e['inscriptionId'] === null && $e['preuveJson'] === null, 'EFFET_POSTERIEUR');
            }
            $refuser($cible !== null, 'CIBLE_ABSENTE');
            $d = $p['Destination'];
            // Le périmètre autorisé exige des créations identifiées par leurs marqueurs.
            $refuser($d['CreerEquipe'], 'EQUIPE_NON_CREEE');
            $equipe = $this->creation('equipe', $p['CleEquipe'], [$p['NomEquipe']], 'TableEquipe', 'equipe_id',
                ['nom_equipe'=>$p['NomEquipe'], 'logo'=>'blanc', 'ligue_equipe_ref'=>$d['LigueId'], 'ficId'=>16, 'equipeActive'=>1], null);
            $refuser($equipe === $autorisation['equipeId'], 'EQUIPE');
            $verifierPreuve = function (array $e, int $id, ?int $ab = null, ?array $preuve = null) use ($refuser): void {
                $refuser($this->registreAReconstruire === null, 'REGISTRE_APPLIQUE_ABSENT');
                $refuser((int)$e['legacyId'] === $id && ($ab === null ? $e['inscriptionId'] === null : (int)$e['inscriptionId'] === $ab)
                    && $e['preuveJson'] === ($preuve === null ? null : self::json($preuve)), 'PREUVE_APPLIQUEE');
            };
            $verifierPreuve($lignes[0], $equipe);
            $association = function (string $type, ?int $joueur) use ($equipe, $d, $contexte): int {
                $colonnes = $joueur === null ? ['equipeId'=>$equipe, 'ligueId'=>$d['LigueId']] : ['joueurId'=>$joueur, 'equipeId'=>$equipe];
                $colonnes += ['permission'=>$this->permissions[$type], 'debutAbon'=>$contexte['periode']['debut'], 'finAbon'=>$contexte['periode']['fin']];
                $cle = ($joueur === null ? '' : $joueur . ':') . $equipe . ':' . $d['LigueId'] . ':' . $d['SaisonId'];
                return $this->creation($type, $cle, $colonnes, $joueur === null ? 'abonEquipeLigue' : 'abonJoueurEquipe', $joueur === null ? 'abonEqLig' : 'abonJouEq', $colonnes, null);
            };
            $ab = $association('equipe-ligue', null);
            $refuser($ab === $autorisation['equipeLigueId'], 'EQUIPE_LIGUE');
            $verifierPreuve($lignes[1], $equipe, $ab, $this->preuveAbonnement('abonEquipeLigue', 'abonEqLig', $ab));
            foreach ($p['Joueurs'] as $index => $j) {
                $ordinal = 2 + $index * 3;
                if ($ordinal > $cible) break;
                $refuser($j['CreerIdentite'], 'IDENTITE_NON_CREEE');
                $id = $this->creation('identite', $j['CleIdentite'], [$j['Nom'], $j['Prenom']], 'TableJoueur', 'joueur_id',
                    ['NomJoueur'=>trim(($j['Prenom'] === null ? '' : $j['Prenom'] . ' ') . $j['Nom']), 'nom'=>$j['Nom'], 'prenom'=>$j['Prenom'] ?? '',
                     'Equipe'=>'aucune', 'taille'=>0, 'poids'=>0, 'anneeNaissance'=>0, 'villeOrigine'=>'', 'sexe'=>'', 'ficIdJoueur'=>95, 'ficIdPortrait'=>95, 'proprio'=>0], null);
                $verifierPreuve($lignes[$ordinal], $id);
                $ab = $association('joueur-equipe', $id);
                $preuve = $this->preuveAbonnement('abonJoueurEquipe', 'abonJouEq', $ab);
                // Toute autre association intersectant la période rend la reprise ambiguë.
                foreach ($this->lignes('SELECT * FROM abonJoueurEquipe WHERE joueurId=? AND equipeId=?', [$id, $equipe]) as $r)
                    $refuser((int)$r['abonJouEq'] === $ab || (publicationDatesExploitables(['debut'=>$r['debutAbon'],'fin'=>$r['finAbon']])
                        && !publicationIntersection(['debut'=>$r['debutAbon'],'fin'=>$r['finAbon']], $contexte['periode'])), 'ABONNEMENT_MULTIPLE');
                if ($ordinal + 1 === $cible) {
                    $refuser($id === $autorisation['identiteId'] && $ab === $autorisation['abonnementId'], 'IDENTIFIANTS_CIBLES');
                    $e = $lignes[$cible];
                    $refuser(($e['legacyId'] === null || (int)$e['legacyId'] === $id)
                        && ($e['inscriptionId'] === null || (int)$e['inscriptionId'] === $ab)
                        && ($e['preuveJson'] === null || $e['preuveJson'] === self::json($preuve)), 'PREUVE_CIBLE');
                    // La différence doit être une représentation, pas une nouvelle décision métier.
                    $refuser($preuve['debutAbon'] !== $contexte['periode']['debut'] || $preuve['finAbon'] !== $contexte['periode']['fin'], 'AUCUNE_DIFFERENCE_DE_PRECISION');
                    $avant = $contexte['attributs'][$j['JoueurId']];
                    $r = $this->lignes('SELECT NumeroJoueur AS numero,position FROM TableJoueur WHERE joueur_id=?', [$id])[0];
                    $refuser($r === $avant, 'ATTRIBUTS_AVANT_CIBLE');
                    break;
                }
                $verifierPreuve($lignes[$ordinal + 1], $id, $ab, $preuve);
                $attributs = json_decode($lignes[$ordinal + 2]['preuveJson'] ?? 'null', true);
                $avant = $contexte['attributs'][$j['JoueurId']];
                $apres = ['numero'=>$j['Numero'] ?? $avant['numero'], 'position'=>$j['Position'] ?? $avant['position']];
                $refuser($attributs === ['avant'=>$avant,'apres'=>$apres]
                    && (int)$lignes[$ordinal + 2]['legacyId'] === $id && $lignes[$ordinal + 2]['inscriptionId'] === null
                    && $this->lignes('SELECT NumeroJoueur AS numero,position FROM TableJoueur WHERE joueur_id=?', [$id])[0] === $apres, 'ATTRIBUTS_APPLIQUES');
            }
            // Toutes les vérifications précèdent la première écriture. La décision et
            // les réparations du journal InnoDB sont validées ensemble sous LOCK TABLES.
            $audit = ['autorisation'=>$autorisation, 'diagnosticHistorique'=>$o['diagnostic'], 'commande'=>$c,
                'sousOperationAvant'=>$lignes[$cible], 'preuve'=>$preuve, 'registre'=>$this->registreAReconstruire];
            $this->sql('INSERT INTO sync_publication_reconciliations (operationId,decisionJson) VALUES (?,?)', [$o['operationId'], self::json($audit)]);
            if ($this->registreAReconstruire !== null)
                $this->sql('INSERT INTO sync_publication_cles (marqueur,instance,type,legacyId,empreinteParametres) VALUES (?,?,?,?,?)', $this->registreAReconstruire);
            $this->sql("UPDATE sync_publication_sous_operations SET legacyId=?,inscriptionId=?,preuveJson=? WHERE operationId=? AND cleSousOperation=?", [$id,$ab,self::json($preuve),$o['operationId'],$autorisation['sousOperation']]);
            // preparee est volontaire : l'exécution ordinaire reverra toutes les preuves.
            $this->sql("UPDATE sync_publication_sous_operations SET etat='preparee' WHERE operationId=? AND cleSousOperation=?", [$o['operationId'],$autorisation['sousOperation']]);
            $this->sql("UPDATE sync_publication_operations SET etat='preparee' WHERE operationId=?", [$o['operationId']]);
            $this->pause('reconciliation:avant-validation');
            $this->bd->commit();
            return [202, ['etat'=>'reconciliee', 'cleIdempotence'=>$c['cleIdempotence'], 'empreinte'=>$c['empreinte']]];
        } catch (PublicationConflit $e) {
            return [409, ['etat'=>'reconciliation_refusee', 'detail'=>$e->getMessage()]];
        } finally {
            $this->bd->rollback();
            $this->lectureReconciliation = false;
            $this->registreAReconstruire = null;
            $this->bd->query('UNLOCK TABLES');
            $this->bd->autocommit(true);
        }
    }
}
