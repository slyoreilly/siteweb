<?php

declare(strict_types=1);

require_once __DIR__ . '/publication_lecture.php';
require_once __DIR__ . '/evenements_avec_videos.php';
require_once __DIR__ . '/publication_sportive.php';

// Jointures facultatives : un match incomplet reste consultable.
const MATCHS_SPORTIFS_SELECT = 'SELECT M.*, D.nom_equipe AS nomEquipeLocale,
    V.nom_equipe AS nomEquipeVisiteuse, L.Nom_Ligue AS nomLigue,
    A.nomArena, A.nomGlace FROM TableMatch M
    LEFT JOIN TableEquipe D ON D.equipe_id = M.eq_dom
    LEFT JOIN TableEquipe V ON V.equipe_id = M.eq_vis
    LEFT JOIN Ligue L ON L.ID_Ligue = M.ligueRef
    LEFT JOIN TableArena A ON A.arenaId = M.arenaId';

const MATCH_SPORTIF_EVENEMENTS = 'SELECT E.* FROM TableEvenement0 E
    WHERE E.match_event_id = ? ORDER BY E.chrono, E.event_id';

// Même liaison événement/reference et type découpé que getEvenementsAvecVideos.
// Le périmètre nomMatch évite les associations à une autre identité de match.
const MATCH_SPORTIF_VIDEOS = 'SELECT V.* FROM Video V
    WHERE V.type = 0 AND (V.nomMatch = ? OR V.nomMatch = ?)
    AND V.reference IN (SELECT E.event_id FROM TableEvenement0 E WHERE E.match_event_id = ?)
    ORDER BY V.reference, V.videoId';

function matchsSportifsAuthentifier(): void
{
    if (($_SERVER['REQUEST_METHOD'] ?? '') !== 'GET') {
        header('Allow: GET');
        publicationRepondre(405, ['etat' => 'methode_non_autorisee']);
    }
    publicationAuthentifier();
}

function matchsSportifsParametres(array $entree): array
{
    $p = [];
    foreach (['date', 'equipeLocale', 'equipeVisiteuse', 'ligue', 'heure',
        'equipeLocaleId', 'equipeVisiteuseId', 'ligueId', 'toleranceMinutes', 'limit', 'apresMatchId'] as $cle) {
        if (!array_key_exists($cle, $entree) || $entree[$cle] === '') continue;
        if (!is_string($entree[$cle])) throw new InvalidArgumentException($cle);
        $p[$cle] = $entree[$cle];
    }
    foreach (['equipeLocaleId', 'equipeVisiteuseId', 'ligueId', 'toleranceMinutes', 'limit', 'apresMatchId'] as $cle) {
        if (!isset($p[$cle])) continue;
        $n = filter_var($p[$cle], FILTER_VALIDATE_INT, ['options' => ['min_range' => 1, 'max_range' => 2147483647]]);
        if ($n === false || ($cle === 'toleranceMinutes' && $n > 720)) throw new InvalidArgumentException($cle);
        $p[$cle] = $n;
    }
    foreach (['equipeLocale', 'equipeVisiteuse', 'ligue'] as $cle) {
        if (!isset($p[$cle])) continue;
        $p[$cle] = trim($p[$cle]);
        if ($p[$cle] === '' || strlen($p[$cle]) > 200) throw new InvalidArgumentException($cle);
    }
    if (isset($p['date'])) {
        $d = DateTimeImmutable::createFromFormat('!Y-m-d', $p['date'], new DateTimeZone('America/Toronto'));
        if (!$d || $d->format('Y-m-d') !== $p['date'] || $d->format('Y') < '1000') throw new InvalidArgumentException('date');
    }
    if (isset($p['heure']) && !preg_match('/^(?:[01][0-9]|2[0-3]):[0-5][0-9]$/D', $p['heure'])) throw new InvalidArgumentException('heure');
    if (isset($p['toleranceMinutes']) && !isset($p['heure'])) throw new InvalidArgumentException('heure');
    if (!array_intersect(array_keys($p), ['date', 'equipeLocale', 'equipeVisiteuse', 'equipeLocaleId', 'equipeVisiteuseId', 'ligue', 'ligueId'])) {
        throw new InvalidArgumentException('perimetre');
    }
    $p['limit'] = min($p['limit'] ?? 50, 200);
    if (isset($p['heure'])) $p['toleranceMinutes'] = $p['toleranceMinutes'] ?? 120;
    return $p;
}

function matchsSportifsRequete(array $p): array
{
    $clauses = []; $types = ''; $valeurs = [];
    $ajouter = static function (string $sql, string $type, array $args) use (&$clauses, &$types, &$valeurs): void {
        $clauses[] = $sql; $types .= $type; $valeurs = array_merge($valeurs, $args);
    };
    if (isset($p['date'])) {
        // Comparaison sur DATETIME natif, aucune conversion UTC ni DATE(colonne).
        $ajouter('M.`date` >= ? AND M.`date` <= ?', 'ss', [$p['date'] . ' 00:00:00', $p['date'] . ' 23:59:59']);
    }
    foreach (['equipeLocaleId' => 'M.eq_dom', 'equipeVisiteuseId' => 'M.eq_vis', 'ligueId' => 'M.ligueRef', 'apresMatchId' => 'M.match_id'] as $cle => $colonne) {
        if (isset($p[$cle])) $ajouter($colonne . ($cle === 'apresMatchId' ? ' > ?' : ' = ?'), 'i', [$p[$cle]]);
    }
    foreach (['equipeLocale' => 'D.nom_equipe', 'equipeVisiteuse' => 'V.nom_equipe', 'ligue' => 'L.Nom_Ligue'] as $cle => $colonne) {
        if (isset($p[$cle])) {
            $texte = str_replace(['!', '%', '_'], ['!!', '!%', '!_'], $p[$cle]);
            $ajouter($colonne . " LIKE ? ESCAPE '!'", 's', ['%' . $texte . '%']);
        }
    }
    if (isset($p['heure']) && $p['toleranceMinutes'] < 720) {
        $h = new DateTimeImmutable('2000-01-02 ' . $p['heure'], new DateTimeZone('UTC'));
        $debut = $h->modify('-' . $p['toleranceMinutes'] . ' minutes')->format('H:i:s');
        $fin = $h->modify('+' . $p['toleranceMinutes'] . ' minutes')->format('H:i:s');
        $ajouter($debut > $fin ? '(TIME(M.`date`) >= ? OR TIME(M.`date`) <= ?)' : '(TIME(M.`date`) >= ? AND TIME(M.`date`) <= ?)', 'ss', [$debut, $fin]);
    }
    $types .= 'i';
    $valeurs[] = $p['limit'] + 1;
    return [MATCHS_SPORTIFS_SELECT . ' WHERE ' . implode(' AND ', $clauses) . ' ORDER BY M.match_id LIMIT ?', $types, $valeurs];
}

function matchSportifResume(array $m): array
{
    // Pas de conversion des identifiants/valeurs lus par mysqli.
    return array_intersect_key($m, array_flip(['match_id', 'matchId', 'matchIdRef', 'eq_dom', 'eq_vis',
        'nomEquipeLocale', 'nomEquipeVisiteuse', 'date', 'dateFin', 'ligueRef', 'nomLigue',
        'arenaId', 'nomArena', 'nomGlace', 'score_dom', 'score_vis', 'statut']));
}

function matchSportifIdsJoueurs(array $match, array $evenements): array
{
    $ids = [];
    foreach (['alignementDom', 'alignementVis'] as $cle) {
        $alignement = json_decode($match[$cle] ?? '', true);
        if (is_array($alignement)) $ids = array_merge($ids, array_values($alignement));
    }
    $ids[] = $match['gardienDom'] ?? null;
    $ids[] = $match['gardienVis'] ?? null;
    foreach ($evenements as $e) $ids[] = $e['joueur_event_ref'] ?? null;
    // Validation pour la résolution seulement; les références originales restent intactes.
    return array_values(array_unique(array_filter($ids, static function ($id): bool {
        return (is_string($id) || is_int($id)) && ctype_digit((string)$id) && (float)$id > 0 && (float)$id <= 2147483647;
    })));
}

function matchSportifFormer(array $match, array $evenements, array $joueurs, array $videos): array
{
    $groupes = ['buts' => [], 'assistances' => [], 'presences' => [], 'penalites' => [], 'periodes' => [], 'gardiens' => []];
    $codes = [0 => 'buts', 1 => 'assistances', 3 => 'presences', 4 => 'penalites', 11 => 'periodes'];
    foreach ($evenements as $e) {
        if (isset($codes[$e['code']])) $groupes[$codes[$e['code']]][] = $e;
        if ((string)$e['code'] === '3' && (string)$e['souscode'] === '5') $groupes['gardiens'][] = $e;
    }
    foreach ($videos as &$v) $v['url'] = evAvVideosConstruireUrl($v['emplacement'] ?? null, $v['nomFichier'] ?? null);
    unset($v);
    return ['etat' => 'ok', 'version' => 'lecture-sportive-legacy-v1',
        'fuseauHoraire' => 'America/Toronto', 'resume' => matchSportifResume($match),
        'matchNatif' => $match, 'evenements' => $evenements, 'joueurs' => $joueurs,
        'videosEvenements' => $videos] + $groupes;
}

function consulterMatchSportif(mysqli $conn, int $id): ?array
{
    $matchs = publicationLire($conn, MATCHS_SPORTIFS_SELECT . ' WHERE M.match_id = ?', 'i', [$id]);
    if (!$matchs) return null;
    $match = $matchs[0];
    // Ne jamais essayer match_id à la place d'une référence externe manquante.
    $ref = $match['matchIdRef'];
    $evenements = $ref === null || $ref === '' ? [] : publicationLire($conn, MATCH_SPORTIF_EVENEMENTS, 's', [$ref]);
    $videos = $ref === null || $ref === '' ? [] : publicationLire($conn, MATCH_SPORTIF_VIDEOS, 'sss', [(string)$id, $ref, $ref]);
    $joueurs = [];
    foreach (array_chunk(matchSportifIdsJoueurs($match, $evenements), 500) as $ids) {
        $joueurs = array_merge($joueurs, publicationLire($conn,
            'SELECT joueur_id, NomJoueur, NumeroJoueur, position FROM TableJoueur WHERE joueur_id IN (' . implode(',', array_fill(0, count($ids), '?')) . ') ORDER BY joueur_id',
            str_repeat('s', count($ids)), $ids));
    }
    $lecture = matchSportifFormer($match, $evenements, $joueurs, $videos);
    if (PenalitesOfficielles::disponibles($conn)) {
        $faits = publicationLire($conn, 'SELECT * FROM sync_penalites_officielles WHERE matchLegacyId=? AND match_event_id=? ORDER BY penalite_id',
            'is', [$id, $ref]);
        foreach ($faits as &$fait) {
            $fait['natureHorodatage'] = 'sans_capture';
            $fait['typeIdentifiant'] = 'penalite_officielle';
            $fait['source'] = json_decode($fait['sourceJson'], true, 64, JSON_THROW_ON_ERROR);
        }
        unset($fait);
        // Groupe distinct : aucun consommateur ne doit interpréter un faux chrono.
        $lecture['penalitesOfficielles'] = $faits;
        $ids = matchSportifIdsJoueurs([], $faits);
        foreach (array_chunk($ids, 500) as $lot) {
            $lecture['joueurs'] = array_merge($lecture['joueurs'], publicationLire($conn,
                'SELECT joueur_id, NomJoueur, NumeroJoueur, position FROM TableJoueur WHERE joueur_id IN (' . implode(',', array_fill(0, count($lot), '?')) . ') ORDER BY joueur_id',
                str_repeat('s', count($lot)), $lot));
        }
        $lecture['joueurs'] = array_values(array_column($lecture['joueurs'], null, 'joueur_id'));
    }
    return $lecture;
}
