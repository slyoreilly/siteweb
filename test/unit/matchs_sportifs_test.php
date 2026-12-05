<?php
declare(strict_types=1);
require __DIR__ . '/../../api/lib/matchs_lecture_sportive.php';
require __DIR__ . '/matchs_sportifs_fixture.php';
function verifierSport($condition, $message): void {
    if (!$condition) throw new RuntimeException($message);
}
$conn->query('START TRANSACTION READ ONLY');
$rechercher = static function ($p) use ($conn) {
    [$sql, $types, $args] = matchsSportifsRequete(matchsSportifsParametres($p));
    return publicationLire($conn, $sql, $types, $args);
};
verifierSport(count($rechercher(['date' => '2026-12-02'])) === 2, 'Date seule sans pointage/équipes');
verifierSport(count($rechercher(['equipeLocaleId' => '999'])) === 1, 'Jointures facultatives');
verifierSport(count($rechercher(['equipeLocale' => '100%_'])) === 1, 'LIKE littéral');
verifierSport(count($rechercher(['equipeLocale' => "' OR 1=1 --"])) === 0, 'Injection liée');
verifierSport(count($rechercher(['equipeLocaleId' => '71', 'equipeVisiteuseId' => '83', 'ligueId' => '19'])) === 1, 'Équipes orientées et ligue');
verifierSport(count($rechercher(['date' => '2026-12-02', 'heure' => '00:00', 'toleranceMinutes' => '30'])) === 1, 'Heure autour de minuit');
verifierSport(count($rechercher(['date' => '2026-12-02', 'heure' => '19:30'])) === 1, 'Heure approximative');
verifierSport(count($rechercher(['date' => '2026-12-02', 'heure' => '00:00', 'toleranceMinutes' => '720'])) === 2, 'Fenêtre de 24 heures');
verifierSport(count($rechercher(['ligue' => 'Compétition', 'apresMatchId' => '24116'])) === 1, 'Curseur');
verifierSport(count($rechercher(['ligueId' => '19', 'limit' => '1'])) === 2, 'Sentinelle de pagination');
verifierSport(matchsSportifsParametres(['date' => '2026-12-02', 'limit' => '999'])['limit'] === 200, 'Plafond');
foreach ([[], ['date' => '2026-02-30'], ['date' => ['2026-12-02']], ['ligueId' => '0'], ['ligueId' => '2147483648'], ['ligue' => ' '], ['date' => '2026-12-02', 'heure' => '24:00'], ['heure' => '19:00'], ['ligueId' => '19', 'toleranceMinutes' => '10']] as $invalide) {
    try { matchsSportifsParametres($invalide); throw new RuntimeException('Paramètre accepté'); }
    catch (InvalidArgumentException $attendue) {}
}
$avant = $conn->bd->query('SELECT * FROM Video')->fetchAll();
$sport = consulterMatchSportif($conn, 24116);
verifierSport($sport['matchNatif']['matchIdRef'] === 'ref-distincte', 'Identité externe');
verifierSport($sport['matchNatif']['score_dom'] === 5 && $sport['matchNatif']['statut'] === 'final', 'Score/statut natifs');
verifierSport($sport['matchNatif']['alignementDom'] === '[101,404]', 'Alignement brut');
verifierSport(count($sport['evenements']) === 6 && count($sport['buts']) === 1, 'Événements complets, référence distincte');
verifierSport($sport['buts'][0]['joueur_event_ref'] === 404, 'Joueur orphelin préservé');
foreach (['assistances','presences','penalites','periodes','gardiens'] as $groupe) verifierSport(count($sport[$groupe]) === 1, $groupe);
verifierSport(count($sport['joueurs']) === 2 && $sport['joueurs'][1]['NumeroJoueur'] === '07', 'Résolution sportive joueurs');
verifierSport(count($sport['videosEvenements']) === 2, 'Toutes vidéos découpées, sans clip, RAW ou autre match');
verifierSport($sport['videosEvenements'][1]['url'] === null, 'Vidéo sans fichier conservée');
verifierSport($sport['videosEvenements'][0]['url'] === 'https://syncstats.ca/lookatthis/but.mp4', 'URL existante');
verifierSport($avant === $conn->bd->query('SELECT * FROM Video')->fetchAll(), 'Aucune mutation Video');
verifierSport(consulterMatchSportif($conn, 24117)['buts'][0]['event_id'] === 7, 'Pas de confusion match_id/matchIdRef');
verifierSport(consulterMatchSportif($conn, 24118)['evenements'] === [], 'Référence absente sans repli');
verifierSport(consulterMatchSportif($conn, 42) === null, 'Match absent');
foreach ([null, '0000-00-00 00:00:00', '2026-03-08 02:30:00', '2026-11-01 01:30:00'] as $date) {
    $natif = $sport['matchNatif'];
    $natif['date'] = $date;
    $natif['alignementDom'] = 'JSON invalide';
    $brut = matchSportifFormer($natif, [], [], []);
    verifierSport($brut['matchNatif']['date'] === $date && $brut['matchNatif']['alignementDom'] === 'JSON invalide', 'Conservation temporelle et JSON');
}
$conn->rollback();
echo "Tests sportifs SQL et contrat : OK\n";
