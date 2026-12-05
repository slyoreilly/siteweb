<?php
// Export des vraies requêtes et résultats SQLite vers le test MariaDB isolé.
require __DIR__ . '/../../api/lib/matchs_lecture_sportive.php';
require __DIR__ . '/matchs_sportifs_fixture.php';
$conn->query('START TRANSACTION READ ONLY');
if (in_array('--exemples', $argv, true)) {
    $p = matchsSportifsParametres(['date' => '2026-12-02', 'limit' => '1']);
    [$sql, $types, $args] = matchsSportifsRequete($p);
    $matchs = publicationLire($conn, $sql, $types, $args);
    array_pop($matchs);
    echo json_encode(['recherche' => ['etat' => 'ok', 'version' => 'recherche-matchs-legacy-v1',
        'criteres' => $p, 'fuseauHoraire' => 'America/Toronto',
        'matchs' => array_map('matchSportifResume', $matchs), 'suite' => true,
        'prochainApresMatchId' => $matchs[0]['match_id']],
        'lecture' => consulterMatchSportif($conn, 24116)], JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES | JSON_THROW_ON_ERROR);
    exit;
}
$vecteurs = [];
foreach ([['date' => '2026-12-02'], ['equipeLocale' => '100%_'], ['ligueId' => '19', 'limit' => '1'],
    ['date' => '2026-12-02', 'heure' => '00:00', 'toleranceMinutes' => '30'],
    ['date' => '2026-12-02', 'heure' => '19:30'], ['equipeLocaleId' => '999'],
    ['equipeLocale' => "' OR 1=1 --"], ['ligue' => 'Compétition', 'apresMatchId' => '24116']] as $p) {
    $vecteurs[] = matchsSportifsRequete(matchsSportifsParametres($p));
}
$vecteurs[] = [MATCHS_SPORTIFS_SELECT . ' WHERE M.match_id = ?', 'i', [24116]];
$vecteurs[] = [MATCH_SPORTIF_EVENEMENTS, 's', ['ref-distincte']];
$vecteurs[] = [MATCH_SPORTIF_VIDEOS, 'sss', ['24116', 'ref-distincte', 'ref-distincte']];
foreach ($vecteurs as &$v) $v[] = publicationLire($conn, $v[0], $v[1], $v[2]);
echo json_encode($vecteurs, JSON_UNESCAPED_UNICODE | JSON_THROW_ON_ERROR);
