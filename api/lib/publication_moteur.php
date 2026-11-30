<?php
declare(strict_types=1);
require_once __DIR__ . '/publication_commande.php';
require_once __DIR__ . '/publication_verification.php';
require_once __DIR__ . '/publication_activation.php';
require_once __DIR__ . '/publication_abonnements.php';
require_once __DIR__ . '/publication_reconciliation.php';

final class PublicationConflit extends RuntimeException {}

class PublicationMoteur
{
    use PublicationReconciliation;
    private mysqli $bd;
    private string $instance;
    private array $permissions;
    private $interruption;

    public static function pourDestinationConfiguree(mysqli $bd): self
    {
        // Identité d'instance résolue par le protocole, sans attestation de
        // destination : elle fixe les clés du journal et de l'idempotence.
        $instance = publicationInstanceConfiguree();
        return new self($bd, $instance, ['equipe-ligue' => 30, 'joueur-equipe' => 30]);
    }

    protected function __construct(mysqli $bd, string $instance, array $permissions, ?callable $interruption = null)
    {
        foreach (['equipe-ligue', 'joueur-equipe'] as $type) {
            if (!isset($permissions[$type]) || !is_int($permissions[$type]) || $permissions[$type] < 0 || $permissions[$type] >= 31)
                throw new InvalidArgumentException('PERMISSIONS_NON_VALIDEES');
        }
        $bd->autocommit(true);
        $bd->set_charset('utf8mb4');
        $bd->query("SET SESSION sql_mode='STRICT_ALL_TABLES,NO_ZERO_DATE,NO_ZERO_IN_DATE,NO_ENGINE_SUBSTITUTION'");
        $this->bd = $bd; $this->instance = $instance; $this->permissions = $permissions; $this->interruption = $interruption;
    }

    private function sql(string $sql, array $v = []): mysqli_stmt
    {
        $q = $this->bd->prepare($sql);
        if ($v) $q->bind_param(str_repeat('s', count($v)), ...$v);
        $q->execute(); return $q;
    }
    private function lignes(string $sql, array $v = []): array { return $this->sql($sql, $v)->get_result()->fetch_all(MYSQLI_ASSOC); }
    private static function json(mixed $v): string { return json_encode($v, JSON_THROW_ON_ERROR | JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES); }
    private function pause(string $point): void { if ($this->interruption) ($this->interruption)($point); }
    private function verrouiller(bool $reconciliation = false): void
    {
        // LOCK TABLES protège aussi contre les writers historiques sans GET_LOCK.
        // Pas de transaction englobante ni de ROLLBACK prétendument MyISAM.
        $this->bd->query('LOCK TABLES Ligue READ, TableSaison READ, TableEquipe WRITE, TableJoueur WRITE,
            abonEquipeLigue WRITE, abonJoueurEquipe WRITE,
            abonJoueurEquipe AS publicationInscriptionIndirecte WRITE, abonJoueurLigue READ,
            sync_publication_operations WRITE, sync_publication_cles WRITE, sync_publication_sous_operations WRITE'
            . ($reconciliation ? ', sync_publication_reconciliations WRITE' : ''));
    }
    public function consulter(string $cle, string $empreinte): array
    {
        if (!preg_match('/(*UCP)\S/u', $cle) || strlen($cle) > 512
            || preg_match_all('/./us', $cle) + preg_match_all('/[\x{10000}-\x{10FFFF}]/u', $cle) > 128
            || !preg_match('/^[A-F0-9]{64}$/D', $empreinte))
            return [400, ['etat' => 'CONSULTATION_INVALIDE']];
        // Une erreur de stockage remonte : elle ne devient jamais une absence.
        // 404 signifie absent du journal, pas absence des effets après panne
        // système avec flush_log_at_trx_commit=2 ; réconciliation opérateur requise.
        $ops = $this->lignes('SELECT * FROM sync_publication_operations WHERE instance=? AND cleIdempotence=?', [$this->instance, $cle]);
        if (!$ops) return [404, ['etat' => 'absente']];
        $o = $ops[0];
        if ($o['empreinte'] !== $empreinte || $o['etat'] === 'conflit') return [409, ['etat' => 'conflit']];
        if ($o['recuJson'] !== null) return [200, json_decode($o['recuJson'], true, 64, JSON_THROW_ON_ERROR)];
        $etapes = $this->lignes('SELECT cleSousOperation,type,etat,empreinteParametres,legacyId,inscriptionId FROM sync_publication_sous_operations WHERE operationId=? ORDER BY ordinal', [$o['operationId']]);
        $partielle = false;
        foreach ($etapes as &$e) {
            foreach (['legacyId', 'inscriptionId'] as $c) $e[$c] = $e[$c] === null ? null : (int)$e[$c];
            if ($e['etat'] === 'appliquee') $partielle = true;
        }
        unset($e);
        return [202, ['etat' => $partielle ? 'partielle' : 'en_cours', 'cleIdempotence' => $cle,
            'empreinte' => $empreinte, 'sousOperations' => $etapes]];
    }

    private function verification(array $p): array
    {
        $d = $p['Destination'];
        $ids = array_values(array_filter(array_column($p['Joueurs'], 'LegacyId'), static fn($x) => $x !== null)); sort($ids);
        [$sql, $types, $v] = publicationRequeteVerification($d['LigueId'], $d['SaisonId'], $d['EquipeId'], $ids);
        return publicationConstruireVerification($this->instance, $d['LigueId'], $d['SaisonId'], $d['EquipeId'], $ids,
            publicationLire($this->bd, $sql, $types, $v), $p['Version'] === PUBLICATION_VERSION_HISTORIQUE);
    }

    private function marqueurEquipePresent(array $p): bool
    {
        $marqueur = hash('sha256', 'equipe' . "\0" . $this->instance . "\0" . $p['CleEquipe']);
        return count($this->lignes('SELECT equipe_id FROM TableEquipe WHERE syncCreationPublication=UNHEX(?)', [$marqueur])) === 1;
    }

    private function etapes(array $p, array $contexte): array
    {
        $d = $p['Destination'];
        $liste = [];
        $ajouter = static function ($cle, $type, $parametres) use (&$liste): void {
            $json = self::json($parametres);
            $liste[] = [$cle, $type, $json, strtoupper(hash('sha256', $json))];
        };
        $ajouter('equipe', 'equipe', [$p['CleEquipe'], $d['EquipeId'], $d['CreerEquipe'], $p['NomEquipe']]);
        $parametresEquipeLigue = [$p['CleEquipe'], $d['LigueId'], $d['SaisonId'], $contexte['periode'], $this->permissions['equipe-ligue']];
        if ($p['Version'] === PUBLICATION_VERSION_HISTORIQUE)
            $parametresEquipeLigue[] = [$d['CreerAbonnementEquipeLigue'], PUBLICATION_FIN_EQUIPE_LIGUE];
        $ajouter('equipe-ligue', 'equipe-ligue', $parametresEquipeLigue);
        foreach ($p['Joueurs'] as $j) {
            $ajouter('identite:' . $j['JoueurId'], 'identite', [$j['CleIdentite'], $j['LegacyId'], $j['CreerIdentite'], $j['Nom'], $j['Prenom']]);
            $ajouter('joueur-equipe:' . $j['JoueurId'], 'joueur-equipe', [$j['CleIdentite'], $p['CleEquipe'], $d['LigueId'], $d['SaisonId'], $contexte['periode'], $this->permissions['joueur-equipe']]);
            $ajouter('attributs:' . $j['JoueurId'], 'attributs', [$j['CleIdentite'], $contexte['attributs'][$j['JoueurId']], $j['Numero'], $j['Position']]);
        }
        return $liste;
    }

    private function confirmer(string $operation, string $cle, int $id, ?int $inscription = null, ?array $preuve = null): void
    {
        $e = $this->lignes('SELECT * FROM sync_publication_sous_operations WHERE operationId=? AND cleSousOperation=?', [$operation, $cle])[0];
        if ($e['etat'] === 'conflit' || ($e['legacyId'] !== null && (int)$e['legacyId'] !== $id)
            || ($e['inscriptionId'] !== null && (int)$e['inscriptionId'] !== $inscription)) throw new PublicationConflit('PREUVE_DIVERGENTE');
        $json = $preuve === null ? $e['preuveJson'] : self::json($preuve);
        if ($preuve !== null && $e['preuveJson'] !== null && $json !== $e['preuveJson']) throw new PublicationConflit('ABONNEMENT_MODIFIE');
        $this->sql("UPDATE sync_publication_sous_operations SET etat='appliquee',legacyId=?,inscriptionId=?,preuveJson=? WHERE operationId=? AND cleSousOperation=?", [$id, $inscription, $json, $operation, $cle]);
    }

    private function preuveAbonnement(string $table, string $pk, int $id): array
    {
        return $this->lignes("SELECT permission,debutAbon,finAbon FROM $table WHERE $pk=?", [$id])[0];
    }

    private function verifierContraintes(): void
    {
        foreach (['TableEquipe','TableJoueur','abonEquipeLigue','abonJoueurEquipe'] as $table) {
            $colonne = $this->bd->query("SHOW COLUMNS FROM $table LIKE 'syncCreationPublication'")->fetch_assoc();
            if (!$colonne || strtolower($colonne['Type']) !== 'binary(32)' || $colonne['Null'] !== 'YES')
                throw new RuntimeException('MARQUEUR_INCOMPATIBLE:' . $table);
            $index = $this->bd->query("SHOW INDEX FROM $table")->fetch_all(MYSQLI_ASSOC);
            $uniques = [];
            foreach ($index as $i) if ((int)$i['Non_unique'] === 0)
                $uniques[$i['Key_name']][(int)$i['Seq_in_index']] = $i['Sub_part'] === null ? $i['Column_name'] : null;
            $valide = false;
            foreach ($uniques as $colonnes) if (count($colonnes) === 1 && ($colonnes[1] ?? null) === 'syncCreationPublication') $valide = true;
            if (!$valide) throw new RuntimeException('CONTRAINTE_UNIQUE_MANQUANTE:' . $table);
        }
    }

    private function creation(string $type, string $cle, array $params, string $table, string $pk, array $colonnes, ?int $explicite, array $initiales = []): int
    {
        $marqueur = hash('sha256', $type . "\0" . $this->instance . "\0" . $cle);
        $hash = strtoupper(hash('sha256', self::json($params)));
        $registre = $this->lignes('SELECT * FROM sync_publication_cles WHERE marqueur=?', [$marqueur]);
        if ($this->lectureReconciliation && $registre && ($registre[0]['instance'] !== $this->instance || $registre[0]['type'] !== $type))
            throw new PublicationConflit('REGISTRE_DIVERGENT');
        if ($registre && $registre[0]['empreinteParametres'] !== $hash) throw new PublicationConflit('CLE_TECHNIQUE_DIVERGENTE');
        $preuve = $this->lignes("SELECT * FROM $table WHERE syncCreationPublication=UNHEX(?)", [$marqueur]);
        if ($preuve) foreach ($colonnes as $champ => $valeur) {
            if (!publicationValeurCreationEgale($champ, $preuve[0][$champ], $valeur))
                throw new PublicationConflit('MARQUEUR_DIVERGENT:' . $champ);
        }
        if ($explicite !== null) {
            $rows = $this->lignes("SELECT * FROM $table WHERE $pk=?", [$explicite]);
            if (count($rows) !== 1 || ($preuve && (int)$preuve[0][$pk] !== $explicite)) throw new PublicationConflit('IDENTIFIANT_DIVERGENT');
            $id = $explicite;
        } else {
            if (!$preuve) {
                if ($this->lectureReconciliation) throw new PublicationConflit('RECONCILIATION_EFFET_ABSENT');
                if ($registre) throw new PublicationConflit('EFFET_DISPARU');
                // Les attributs initiaux peuvent évoluer à l'étape attributs :
                // ils ne font pas partie de la preuve immuable à la reprise.
                $insertion = $colonnes + $initiales;
                $champs = implode(',', array_keys($insertion)); $liaisons = implode(',', array_fill(0, count($insertion), '?'));
                $this->sql("INSERT INTO $table ($champs,syncCreationPublication) VALUES ($liaisons,UNHEX(?))", [...array_values($insertion), $marqueur]);
                $this->pause('insert:' . $type);
                $preuve = $this->lignes("SELECT * FROM $table WHERE syncCreationPublication=UNHEX(?)", [$marqueur]);
            }
            if (count($preuve) !== 1) throw new PublicationConflit('PREUVE_ABSENTE');
            foreach ($colonnes as $champ => $valeur) if (!publicationValeurCreationEgale($champ, $preuve[0][$champ], $valeur))
                throw new PublicationConflit('CREATION_DIVERGENTE:' . $champ);
            $id = (int)$preuve[0][$pk];
        }
        if ($registre && (int)$registre[0]['legacyId'] !== $id) throw new PublicationConflit('REGISTRE_DIVERGENT');
        if (!$registre) {
            if ($this->lectureReconciliation) {
                $this->registreAReconstruire = [$marqueur, $this->instance, $type, $id, $hash];
                return $id;
            }
            try { $this->sql('INSERT INTO sync_publication_cles (marqueur,instance,type,legacyId,empreinteParametres) VALUES (?,?,?,?,?)', [$marqueur, $this->instance, $type, $id, $hash]); }
            catch (mysqli_sql_exception $e) { if ($e->getCode() === 1062) throw new PublicationConflit('IDENTITE_DEJA_LIEE'); throw $e; }
        }
        return $id;
    }

    private function abonnement(string $type, int $equipe, ?int $joueur, array $d, array $periode, bool $creation, string $operation, string $etape): int
    {
        $table = $joueur === null ? 'abonEquipeLigue' : 'abonJoueurEquipe';
        $pk = $joueur === null ? 'abonEqLig' : 'abonJouEq'; // Clés primaires confirmées par le propriétaire SQL.
        $colonnes = $joueur === null ? ['equipeId' => $equipe, 'ligueId' => $d['LigueId']] : ['joueurId' => $joueur, 'equipeId' => $equipe];
        $where = implode(' AND ', array_map(static fn($c) => "$c=?", array_keys($colonnes)));
        $rows = $this->lignes("SELECT * FROM $table WHERE $where", array_values($colonnes));
        $historique = $joueur === null && array_key_exists('CreerAbonnementEquipeLigue', $d);
        $decision = null;
        if ($historique) {
            $periodes = array_map(static fn($r) => ['debut'=>$r['debutAbon'], 'fin'=>$r['finAbon'], 'permission'=>$r['permission']], $rows);
            $decision = publicationDecisionEquipeLigue($periodes, $periode);
            if ($decision['effet'] === 'refus') throw new PublicationConflit($decision['diagnostic']);
        }
        $compatibles = $historique && $decision['index'] !== null ? [$rows[$decision['index']]] : [];
        foreach ($historique ? [] : $rows as $r) {
            $p = ['debut' => $r['debutAbon'], 'fin' => $r['finAbon']];
            if (!publicationDatesExploitables($p)) throw new PublicationConflit('PERIODE_AMBIGUE');
            if (publicationIntersection($p, $periode)) {
                if ($r['permission'] === null || (int)$r['permission'] < 0 || (int)$r['permission'] >= 31)
                    throw new PublicationConflit('ABONNEMENT_INCOMPATIBLE');
                $compatibles[] = $r;
            }
        }
        if (count($compatibles) > 1 || (!$compatibles && !$creation)) throw new PublicationConflit('ABONNEMENT_ABSENT_OU_MULTIPLE');
        $cle = ($joueur === null ? '' : $joueur . ':') . $equipe . ':' . $d['LigueId'] . ':' . $d['SaisonId'];
        // Nouveau défaut de création : espace de clés distinct, sans réécrire les preuves v2.
        if ($historique) $cle = 'historique-v3:' . $cle;
        $colonnes += ['permission' => $this->permissions[$type], 'debutAbon' => $periode['debut'],
            'finAbon' => $historique ? PUBLICATION_FIN_EQUIPE_LIGUE : $periode['fin']];
        // Les paramètres durables restent ceux de la demande initiale. Les valeurs
        // d'une ligne compatible (dont sa permission) ne sont pas celles d'une création.
        $parametres = $colonnes;
        $couverture = null;
        if ($compatibles) {
            $r = $compatibles[0];
            $avant = ['permission'=>$r['permission'], 'debutAbon'=>$r['debutAbon'], 'finAbon'=>$r['finAbon']];
            $preuve = $this->lignes('SELECT preuveJson FROM sync_publication_sous_operations WHERE operationId=? AND cleSousOperation=?', [$operation, $etape])[0]['preuveJson'];
            // Contrôler la preuve AVANT toute extension d'une étape déjà confirmée.
            if ($preuve !== null && self::json($avant) !== $preuve) throw new PublicationConflit('ABONNEMENT_MODIFIE');
            $couverture = $historique ? $decision['periode'] : publicationCouvertureAbonnement(['debut'=>$r['debutAbon'], 'fin'=>$r['finAbon']], $periode);
            $colonnes = array_replace($colonnes, $avant);
        }
        $id = $this->creation($type, $cle, $parametres, $table, $pk, $colonnes, $compatibles ? (int)$compatibles[0][$pk] : null);
        if ($couverture !== null && ($historique ? $decision['effet'] === 'extension' : ($couverture['debut'] !== $r['debutAbon'] || $couverture['fin'] !== $r['finAbon']))) {
            // Sous LOCK TABLES ; jamais de réduction, ni de fusion de lignes.
            $this->sql("UPDATE $table SET debutAbon=?,finAbon=? WHERE $pk=?", [$couverture['debut'], $couverture['fin'], $id]);
            $this->pause('update:' . $type);
        }
        return $id;
    }

    public function executer(string $corps): array
    {
        [$c, $p] = publicationDecoderCommande($corps); publicationValiderPlanV2($p, $this->instance);
        $this->verrouiller(); $operation = null; $courante = null;
        try {
            $this->verifierContraintes();
            $ops = $this->lignes('SELECT * FROM sync_publication_operations WHERE instance=? AND cleIdempotence=?', [$this->instance, $c['cleIdempotence']]);
            if ($ops) {
                $o = $ops[0];
                if ($o['empreinte'] !== $c['empreinte'] || $o['planJson'] !== $c['planJson']) return [409, ['etat' => 'CLE_REUTILISEE']];
                if ($o['etat'] === 'conflit' || $o['recuJson'] !== null) return $this->consulter($c['cleIdempotence'], $c['empreinte']);
                $contexte = json_decode($o['contexteJson'], true, 64, JSON_THROW_ON_ERROR); $operation = (string)$o['operationId'];
            } else {
                $v = $this->verification($p);
                if ($p['Version'] === PUBLICATION_VERSION_HISTORIQUE && $v['abonnementEquipeLigue']['effet'] === 'refus')
                    throw new PublicationConflit($v['abonnementEquipeLigue']['diagnostic']);
                if (!$v['valide'] || $v['revision'] !== $p['RevisionLegacy']) throw new PublicationConflit('REVISION_OU_DESTINATION_INVALIDE');
                if ($p['Version'] === PUBLICATION_VERSION_HISTORIQUE && $v['abonnementEquipeLigue']['effet'] === 'creation'
                    && !$p['Destination']['CreerAbonnementEquipeLigue']) throw new PublicationConflit('CREATION_ABONNEMENT_NON_AUTORISEE');
                $contexte = ['periode' => array_intersect_key($v['donnees']['saison'][0], array_flip(['debut','fin'])),
                    'marqueurEquipeInitial' => $this->marqueurEquipePresent($p), 'attributs' => []];
                foreach ($p['Joueurs'] as $j) {
                    $avant = $j['CreerIdentite'] ? ['numero' => '0', 'position' => 'A'] : ['numero' => null, 'position' => null];
                    foreach ($v['donnees']['joueur'] as $r) if ($r['id'] === $j['LegacyId']) $avant = ['numero' => $r['numero'] === null ? null : (string)$r['numero'], 'position' => $r['position']];
                    // Une identité créée par une commande précédente doit également avoir
                    // son état actuel capturé AVANT toute écriture de cette commande.
                    if ($j['CreerIdentite']) {
                        $m = hash('sha256', 'identite' . "\0" . $this->instance . "\0" . $j['CleIdentite']);
                        $rows = $this->lignes('SELECT NumeroJoueur,position FROM TableJoueur WHERE syncCreationPublication=UNHEX(?)', [$m]);
                        if ($rows) $avant = ['numero' => $rows[0]['NumeroJoueur'], 'position' => $rows[0]['position']];
                    }
                    $contexte['attributs'][$j['JoueurId']] = $avant;
                }
                $this->sql('INSERT INTO sync_publication_operations (instance,cleIdempotence,empreinte,planJson,contexteJson,etat) VALUES (?,?,?,?,?,?)', [$this->instance,$c['cleIdempotence'],$c['empreinte'],$c['planJson'],self::json($contexte),'preparee']);
                $operation = (string)$this->bd->insert_id;
            }
            $etapes = $this->etapes($p, $contexte);
            foreach ($etapes as $ordinal => [$cle,$type,$json,$hash]) {
                $existantes = $this->lignes('SELECT * FROM sync_publication_sous_operations WHERE operationId=? AND cleSousOperation=?', [$operation,$cle]);
                if ($existantes) {
                    if ($existantes[0]['parametresJson'] !== $json || $existantes[0]['empreinteParametres'] !== $hash) throw new PublicationConflit('PARAMETRES_DIVERGENTS');
                } else $this->sql('INSERT INTO sync_publication_sous_operations (operationId,cleSousOperation,ordinal,type,parametresJson,empreinteParametres,etat) VALUES (?,?,?,?,?,?,?)', [$operation,$cle,$ordinal,$type,$json,$hash,'preparee']);
            }
            $this->pause('intentions');
            // Relecture des périodes à chaque reprise, sans exiger la révision globale initiale.
            $d = $p['Destination'];
            if ($p['Version'] !== PUBLICATION_VERSION_HISTORIQUE) unset($d['CreerAbonnementEquipeLigue']);
            $v = $this->verification($p);
            if ($p['Version'] === PUBLICATION_VERSION_HISTORIQUE && $v['abonnementEquipeLigue']['effet'] === 'refus')
                throw new PublicationConflit($v['abonnementEquipeLigue']['diagnostic']);
            if (!$v['valide'] || array_intersect_key($v['donnees']['saison'][0], array_flip(['debut','fin'])) !== $contexte['periode']) throw new PublicationConflit('CONTEXTE_MODIFIE');
            $appliquees = $this->lignes("SELECT COUNT(*) AS total FROM sync_publication_sous_operations WHERE operationId=? AND etat='appliquee'", [$operation])[0]['total'];
            $creationNonConfirmee = !$contexte['marqueurEquipeInitial'] && $this->marqueurEquipePresent($p);
            if ((int)$appliquees === 0 && !$creationNonConfirmee && $v['revision'] !== $p['RevisionLegacy']) throw new PublicationConflit('REVISION_MODIFIEE_AVANT_EFFET');
            $courante = 'equipe';
            // Politique locale candidate : voir la procédure pour les décisions avant activation.
            $equipe = $this->creation('equipe', $p['CleEquipe'], [$p['NomEquipe']], 'TableEquipe', 'equipe_id', ['nom_equipe' => $p['NomEquipe'], 'logo' => 'blanc', 'ligue_equipe_ref' => $d['LigueId'],
                    'ficId' => 16, 'equipeActive' => 1], $d['EquipeId']);
            $this->confirmer($operation, $courante, $equipe);
            $courante = 'equipe-ligue';
            $ab = $this->abonnement('equipe-ligue', $equipe, null, $d, $contexte['periode'], $p['Version'] === PUBLICATION_VERSION_HISTORIQUE ? $d['CreerAbonnementEquipeLigue'] : $d['CreerEquipe'], $operation, $courante);
            $this->confirmer($operation, $courante, $equipe, $ab, $this->preuveAbonnement('abonEquipeLigue','abonEqLig',$ab));
            $joueurs = []; $ids = [];
            foreach ($p['Joueurs'] as $j) {
                $courante = 'identite:' . $j['JoueurId'];
                $nom = trim(($j['Prenom'] === null ? '' : $j['Prenom'] . ' ') . $j['Nom']);
                $id = $this->creation('identite', $j['CleIdentite'], [$j['Nom'],$j['Prenom']], 'TableJoueur', 'joueur_id', ['NomJoueur' => $nom, 'nom' => $j['Nom'], 'prenom' => $j['Prenom'] ?? '',
                        'Equipe' => 'aucune', 'taille' => 0, 'poids' => 0, 'anneeNaissance' => 0,
                        'villeOrigine' => '', 'sexe' => '', 'ficIdJoueur' => 95, 'ficIdPortrait' => 95, 'proprio' => 0],
                    $j['LegacyId'], ['NumeroJoueur' => '0', 'position' => 'A']);
                if (in_array($id, $ids, true)) throw new PublicationConflit('IDENTITES_CONFONDUES'); $ids[] = $id;
                $this->confirmer($operation, $courante, $id);
                $courante = 'joueur-equipe:' . $j['JoueurId'];
                $ab = $this->abonnement('joueur-equipe', $equipe, $id, $d, $contexte['periode'], true, $operation, $courante);
                $this->confirmer($operation, $courante, $id, $ab, $this->preuveAbonnement('abonJoueurEquipe','abonJouEq',$ab));
                $courante = 'attributs:' . $j['JoueurId'];
                $this->pause('avant-attributs');
                $avant = $contexte['attributs'][$j['JoueurId']];
                $apres = ['numero' => $j['Numero'] ?? $avant['numero'], 'position' => $j['Position'] ?? $avant['position']];
                $r = $this->lignes('SELECT NumeroJoueur AS numero,position FROM TableJoueur WHERE joueur_id=?', [$id])[0];
                $e = $this->lignes('SELECT etat FROM sync_publication_sous_operations WHERE operationId=? AND cleSousOperation=?', [$operation,$courante])[0];
                // Les champs nuls ne sont jamais modifiés ni comparés à un ancien snapshot.
                foreach (['numero'=>'Numero','position'=>'Position'] as $champ=>$champPlan) if ($j[$champPlan] === null) { $avant[$champ] = $r[$champ]; $apres[$champ] = $r[$champ]; }
                if ($r !== $apres) {
                    if ($e['etat'] === 'appliquee' || $r !== $avant) throw new PublicationConflit('ATTRIBUTS_CONCURRENTS');
                    $q = $this->sql('UPDATE TableJoueur SET NumeroJoueur=?,position=? WHERE joueur_id=? AND NumeroJoueur <=> ? AND position <=> ?', [$apres['numero'],$apres['position'],$id,$avant['numero'],$avant['position']]);
                    if ($q->affected_rows !== 1) throw new PublicationConflit('ATTRIBUTS_CONCURRENTS');
                    $this->pause('update:attributs');
                }
                $this->sql('UPDATE sync_publication_sous_operations SET preuveJson=COALESCE(preuveJson,?) WHERE operationId=? AND cleSousOperation=?', [self::json(['avant'=>$avant,'apres'=>$apres]),$operation,$courante]);
                $this->confirmer($operation,$courante,$id);
                $joueurs[] = ['JoueurId'=>$j['JoueurId'],'LegacyId'=>$id,'InscriptionId'=>$ab];
            }
            $recu = ['CleIdempotence'=>$c['cleIdempotence'],'Empreinte'=>$c['empreinte'],'Instance'=>$this->instance,
                'LigueId'=>$d['LigueId'],'SaisonId'=>$d['SaisonId'],'EquipeId'=>$equipe,'Termine'=>true,'Joueurs'=>$joueurs];
            $this->pause('avant-recu');
            $this->sql("UPDATE sync_publication_operations SET etat='terminee',recuJson=? WHERE operationId=?", [self::json($recu),$operation]);
            $this->pause('apres-recu');
            return [200,$recu];
        } catch (PublicationConflit $e) {
            if ($operation !== null) {
                $this->sql("UPDATE sync_publication_operations SET etat='conflit',diagnostic=? WHERE operationId=?", [$e->getMessage(),$operation]);
                if ($courante !== null) $this->sql("UPDATE sync_publication_sous_operations SET etat='conflit' WHERE operationId=? AND cleSousOperation=? AND etat='preparee'", [$operation,$courante]);
            }
            return [409,['etat'=>'conflit','detail'=>$e->getMessage()]];
        } finally { $this->bd->query('UNLOCK TABLES'); }
    }
}

// Compatibilité des lanceurs isolés existants. Aucune configuration déployée
// n'appelle ce constructeur et ses contraintes de fixture restent inchangées.
final class PublicationMoteurLocal extends PublicationMoteur
{
    public function __construct(mysqli $bd, string $instance, array $permissions, ?callable $interruption = null)
    {
        $base = publicationLire($bd, 'SELECT DATABASE() AS nom')[0]['nom'];
        if (!preg_match('/^publication_test_[a-f0-9]{12}$/D', $base ?? '')
            || $instance !== 'fixture-locale') throw new RuntimeException('BASE_LOCALE_REQUISE');
        parent::__construct($bd, $instance, $permissions, $interruption);
    }
}
