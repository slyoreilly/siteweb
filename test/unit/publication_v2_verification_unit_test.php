<?php
declare(strict_types=1);
// Tests unitaires : publicationDatesExploitables et publicationConstruireVerification.
// Sans base de données. Couvre les 10 scénarios du mandat correctif (29 novembre 2026).
require_once __DIR__ . '/../../api/lib/publication_verification.php';

$total = 0;
function ok(bool $condition, string $libelle): void {
    global $total;
    if (!$condition) throw new RuntimeException("ÉCHEC : $libelle");
    ++$total;
}

// ─── publicationDatesExploitables ────────────────────────────────────────────

// Formats acceptés
ok(publicationDatesExploitables(['debut' => '2026-10-16', 'fin' => '2027-01-01']), 'date seule valide');
ok(publicationDatesExploitables(['debut' => '2026-10-16 08:00:00', 'fin' => '2027-10-07 08:00:00']), 'datetime valide');
// Secondes fractionnelles — format retourné par JSON_OBJECT sur DATETIME(6) en production
ok(publicationDatesExploitables(['debut' => '2022-11-13 18:40:46.000000', 'fin' => '2050-01-01 00:00:00.000000']), 'secondes fractionnelles 6 décimales');
ok(publicationDatesExploitables(['debut' => '2026-10-16 08:00:00.0', 'fin' => '2027-10-07 08:00:00.123']), 'secondes fractionnelles longueur variable');
// Formats refusés
ok(!publicationDatesExploitables(['debut' => '0000-00-00 00:00:00', 'fin' => '2027-01-01']), '0000-00-00 refusé');
ok(!publicationDatesExploitables(['debut' => '2026-13-01', 'fin' => '2027-01-01']), 'mois 13 refusé');
ok(!publicationDatesExploitables(['debut' => '2026-10-16', 'fin' => '2026-10-15']), 'debut > fin refusé');
ok(!publicationDatesExploitables(['debut' => null, 'fin' => '2027-01-01']), 'null refusé');
ok(!publicationDatesExploitables([]), 'tableau vide refusé');

// ─── publicationPeriodeVideCertaine — intervalle prouvé vide (bornes valides) ─
// Seule une période inversée dont les DEUX bornes sont de vraies dates et dont le
// début NORMALISÉ est strictement postérieur à la fin est « vide certaine ».
ok(publicationPeriodeVideCertaine(['debut' => '2023-11-30', 'fin' => '2023-11-29']), 'inversée bornes valides → vide certaine');
ok(publicationPeriodeVideCertaine(['debut' => '2023-11-30 00:00:00.000000', 'fin' => '2023-11-29 23:59:59.000000']), 'inversée DATETIME(6) → vide certaine');
// Non vide : même instant après normalisation (DATETIME vs date seule à minuit) →
// pourrait toucher une fenêtre, donc refusé (jamais écarté).
ok(!publicationPeriodeVideCertaine(['debut' => '2026-01-01 00:00:00', 'fin' => '2026-01-01']), 'même instant normalisé → non vide (refusé)');
ok(!publicationPeriodeVideCertaine(['debut' => '0000-00-00', 'fin' => '2026-06-01']), 'date zéro → non éligible');
ok(!publicationPeriodeVideCertaine(['debut' => null, 'fin' => '2020-01-01']), 'borne absente → non éligible');
ok(!publicationPeriodeVideCertaine(['debut' => '2026-10-16', 'fin' => '2027-01-01']), 'période normale avant → non vide');

// ─── publicationIntersection — robustesse aux secondes fractionnelles ─────────

// Chevauchement normal
ok(publicationIntersection(
    ['debut' => '2026-10-16 08:00:00', 'fin' => '2027-10-07 08:00:00'],
    ['debut' => '2022-11-13 18:40:46', 'fin' => '2050-01-01 00:00:00']
), 'chevauchement standard');
// Avec secondes fractionnelles des deux côtés
ok(publicationIntersection(
    ['debut' => '2026-10-16 08:00:00.000000', 'fin' => '2027-10-07 08:00:00.000000'],
    ['debut' => '2022-11-13 18:40:46.000000', 'fin' => '2050-01-01 00:00:00.000000']
), 'chevauchement secondes fractionnelles');
// Avec mélange : saison DATETIME, affiliation DATETIME(6)
ok(publicationIntersection(
    ['debut' => '2026-10-16 08:00:00', 'fin' => '2027-10-07 08:00:00'],
    ['debut' => '2022-11-13 18:40:46.000000', 'fin' => '2050-01-01 00:00:00.000000']
), 'chevauchement mixte datetime/datetime(6)');
// Pas de chevauchement
ok(!publicationIntersection(
    ['debut' => '2026-01-01', 'fin' => '2026-06-30'],
    ['debut' => '2026-07-01', 'fin' => '2026-12-31']
), 'aucun chevauchement');

// ─── publicationConstruireVerification — scénarios du mandat ─────────────────

$instance = 'fixture-locale';

// Utilitaire : construit des lignes SQL simulées comme JSON_OBJECT les retourne.
function lignes(array $groupes): array {
    $rows = [];
    foreach ($groupes as [$type, $objet]) {
        $rows[] = ['type' => $type, 'donnees' => json_encode($objet, JSON_THROW_ON_ERROR | JSON_UNESCAPED_UNICODE)];
    }
    return $rows;
}

// Scénario 1 — NOMINAL : saison valide, affiliation valide, joueur présent → valide
$lignesNominales = lignes([
    ['ligue',   ['ID_Ligue' => 105, 'Nom_Ligue' => 'Ligue test']],
    ['saison',  ['id' => 667, 'ligueId' => 105, 'debut' => '2026-10-16 08:00:00', 'fin' => '2027-10-07 08:00:00']],
    ['equipe',  ['id' => 1969, 'nom' => 'Tornades M19B']],
    ['joueur',  ['id' => 7876, 'nom' => 'Joueur test', 'numero' => '12', 'position' => 'A']],
    ['equipeLigue', ['equipeId' => 1969, 'ligueId' => 105, 'permission' => 10, 'debut' => '2022-11-13 18:40:46', 'fin' => '2050-01-01 00:00:00']],
    ['joueurEquipe', ['id' => 1, 'joueurId' => 7876, 'equipeId' => 1969, 'permission' => 10, 'debut' => '2026-01-01', 'fin' => '2027-12-31']],
]);
$r = publicationConstruireVerification($instance, 105, 667, 1969, [7876], $lignesNominales);
ok($r['valide'] && $r['anomalies'] === [], 'scénario 1 — nominal valide');

// Scénario 2 — SECONDES FRACTIONNELLES : format DATETIME(6) de la production → doit être valide après correction
$lignesFractionnelles = lignes([
    ['ligue',   ['ID_Ligue' => 105, 'Nom_Ligue' => 'Ligue test']],
    ['saison',  ['id' => 667, 'ligueId' => 105, 'debut' => '2026-10-16 08:00:00.000000', 'fin' => '2027-10-07 08:00:00.000000']],
    ['equipe',  ['id' => 1969, 'nom' => 'Tornades M19B']],
    ['joueur',  ['id' => 7876, 'nom' => 'Joueur test', 'numero' => '12', 'position' => 'A']],
    ['equipeLigue', ['equipeId' => 1969, 'ligueId' => 105, 'permission' => 10, 'debut' => '2022-11-13 18:40:46.000000', 'fin' => '2050-01-01 00:00:00.000000']],
    ['joueurEquipe', ['id' => 1, 'joueurId' => 7876, 'equipeId' => 1969, 'permission' => 10, 'debut' => '2026-01-01', 'fin' => '2027-12-31']],
]);
$r = publicationConstruireVerification($instance, 105, 667, 1969, [7876], $lignesFractionnelles);
ok($r['valide'] && $r['anomalies'] === [], 'scénario 2 — secondes fractionnelles (DATETIME(6)) valide');

// Scénario 3 — SAISON ABSENTE : saison 667 absente de TableSaison → SAISON_INEXPLOITABLE
$lignesSaisonAbsente = lignes([
    ['ligue',  ['ID_Ligue' => 105, 'Nom_Ligue' => 'Ligue test']],
    ['equipe', ['id' => 1969, 'nom' => 'Tornades M19B']],
    ['joueur', ['id' => 7876, 'nom' => 'Joueur test', 'numero' => '12', 'position' => 'A']],
    ['equipeLigue', ['equipeId' => 1969, 'ligueId' => 105, 'permission' => 10, 'debut' => '2022-11-13 18:40:46', 'fin' => '2050-01-01 00:00:00']],
]);
$r = publicationConstruireVerification($instance, 105, 667, 1969, [7876], $lignesSaisonAbsente);
ok(in_array('SAISON_INEXPLOITABLE', $r['anomalies'], true), 'scénario 3 — saison absente → SAISON_INEXPLOITABLE');
// Cascade : EQUIPE_HORS_CONTEXTE_OU_PERIODES_MULTIPLES découlant de SAISON_INEXPLOITABLE
ok(in_array('EQUIPE_HORS_CONTEXTE_OU_PERIODES_MULTIPLES', $r['anomalies'], true), 'scénario 3 — cascade → EQUIPE_HORS_CONTEXTE_OU_PERIODES_MULTIPLES');

// Scénario 4 — SAISON DATES INVALIDES : 0000-00-00 00:00:00 → SAISON_INEXPLOITABLE
$lignesSaisonNulle = lignes([
    ['ligue',  ['ID_Ligue' => 105, 'Nom_Ligue' => 'Ligue test']],
    ['saison', ['id' => 667, 'ligueId' => 105, 'debut' => '0000-00-00 00:00:00', 'fin' => '2027-10-07 08:00:00']],
    ['equipe', ['id' => 1969, 'nom' => 'Tornades M19B']],
    ['equipeLigue', ['equipeId' => 1969, 'ligueId' => 105, 'permission' => 10, 'debut' => '2022-11-13 18:40:46', 'fin' => '2050-01-01 00:00:00']],
]);
$r = publicationConstruireVerification($instance, 105, 667, 1969, [], $lignesSaisonNulle);
ok(in_array('SAISON_INEXPLOITABLE', $r['anomalies'], true), 'scénario 4 — date nulle → SAISON_INEXPLOITABLE');

// Scénario 5 — AFFILIATIONS CHEVAUCHANTES : deux lignes abonEquipeLigue valides → EQUIPE_HORS_CONTEXTE_OU_PERIODES_MULTIPLES
$lignesChevauchantes = lignes([
    ['ligue',   ['ID_Ligue' => 105, 'Nom_Ligue' => 'Ligue test']],
    ['saison',  ['id' => 667, 'ligueId' => 105, 'debut' => '2026-10-16 08:00:00', 'fin' => '2027-10-07 08:00:00']],
    ['equipe',  ['id' => 1969, 'nom' => 'Tornades M19B']],
    ['equipeLigue', ['equipeId' => 1969, 'ligueId' => 105, 'permission' => 10, 'debut' => '2022-11-13 18:40:46', 'fin' => '2050-01-01 00:00:00']],
    ['equipeLigue', ['equipeId' => 1969, 'ligueId' => 105, 'permission' => 10, 'debut' => '2026-01-01 00:00:00', 'fin' => '2028-01-01 00:00:00']],
]);
$r = publicationConstruireVerification($instance, 105, 667, 1969, [], $lignesChevauchantes);
ok(in_array('EQUIPE_HORS_CONTEXTE_OU_PERIODES_MULTIPLES', $r['anomalies'], true), 'scénario 5 — affiliations chevauchantes refusées');

// Scénario 6 — AFFILIATION HORS SAISON : équipe présente mais période hors saison → EQUIPE_HORS_CONTEXTE_OU_PERIODES_MULTIPLES
$lignesHorsSaison = lignes([
    ['ligue',   ['ID_Ligue' => 105, 'Nom_Ligue' => 'Ligue test']],
    ['saison',  ['id' => 667, 'ligueId' => 105, 'debut' => '2026-10-16 08:00:00', 'fin' => '2027-10-07 08:00:00']],
    ['equipe',  ['id' => 1969, 'nom' => 'Tornades M19B']],
    ['equipeLigue', ['equipeId' => 1969, 'ligueId' => 105, 'permission' => 10, 'debut' => '2020-01-01', 'fin' => '2021-12-31']],
]);
$r = publicationConstruireVerification($instance, 105, 667, 1969, [], $lignesHorsSaison);
ok(in_array('EQUIPE_HORS_CONTEXTE_OU_PERIODES_MULTIPLES', $r['anomalies'], true), 'scénario 6 — affiliation hors saison');

// Scénario 7 — PERIODE_EQUIPE_INEXPLOITABLE : dates d'affiliation invalides indépendamment de la saison
$lignesPeriodeInvalide = lignes([
    ['ligue',   ['ID_Ligue' => 105, 'Nom_Ligue' => 'Ligue test']],
    ['saison',  ['id' => 667, 'ligueId' => 105, 'debut' => '2026-10-16 08:00:00', 'fin' => '2027-10-07 08:00:00']],
    ['equipe',  ['id' => 1969, 'nom' => 'Tornades M19B']],
    ['equipeLigue', ['equipeId' => 1969, 'ligueId' => 105, 'permission' => 10, 'debut' => '0000-00-00', 'fin' => '2050-01-01']],
]);
$r = publicationConstruireVerification($instance, 105, 667, 1969, [], $lignesPeriodeInvalide);
ok(in_array('PERIODE_EQUIPE_INEXPLOITABLE', $r['anomalies'], true), 'scénario 7 — dates affiliation invalides → PERIODE_EQUIPE_INEXPLOITABLE');

// Scénario 8 — PERMISSION INVALIDE (≥ 31) : exclue du décompte d'abonnements
$lignesPermissionInvalide = lignes([
    ['ligue',   ['ID_Ligue' => 105, 'Nom_Ligue' => 'Ligue test']],
    ['saison',  ['id' => 667, 'ligueId' => 105, 'debut' => '2026-10-16 08:00:00', 'fin' => '2027-10-07 08:00:00']],
    ['equipe',  ['id' => 1969, 'nom' => 'Tornades M19B']],
    ['equipeLigue', ['equipeId' => 1969, 'ligueId' => 105, 'permission' => 50, 'debut' => '2022-11-13 18:40:46', 'fin' => '2050-01-01 00:00:00']],
]);
$r = publicationConstruireVerification($instance, 105, 667, 1969, [], $lignesPermissionInvalide);
ok(in_array('EQUIPE_HORS_CONTEXTE_OU_PERIODES_MULTIPLES', $r['anomalies'], true), 'scénario 8 — permission >= 31 exclue → EQUIPE_HORS_CONTEXTE_OU_PERIODES_MULTIPLES');

// Scénario 9 — AFFILIATIONS CONTRADICTOIRES : une valide, une invalide → PERIODE_EQUIPE_INEXPLOITABLE + EQUIPE_HORS_CONTEXTE_OU_PERIODES_MULTIPLES
// (l'invalide n'est pas comptée comme abonnement actif, la valide l'est — mais PERIODE_EQUIPE_INEXPLOITABLE doit être levé)
$lignesContradictoires = lignes([
    ['ligue',   ['ID_Ligue' => 105, 'Nom_Ligue' => 'Ligue test']],
    ['saison',  ['id' => 667, 'ligueId' => 105, 'debut' => '2026-10-16 08:00:00', 'fin' => '2027-10-07 08:00:00']],
    ['equipe',  ['id' => 1969, 'nom' => 'Tornades M19B']],
    ['equipeLigue', ['equipeId' => 1969, 'ligueId' => 105, 'permission' => 10, 'debut' => '2022-11-13 18:40:46', 'fin' => '2050-01-01 00:00:00']],
    ['equipeLigue', ['equipeId' => 1969, 'ligueId' => 105, 'permission' => 10, 'debut' => '0000-00-00', 'fin' => '2020-01-01']],
]);
$r = publicationConstruireVerification($instance, 105, 667, 1969, [], $lignesContradictoires);
ok(in_array('PERIODE_EQUIPE_INEXPLOITABLE', $r['anomalies'], true), 'scénario 9 — affiliation contradictoire → PERIODE_EQUIPE_INEXPLOITABLE');

// Scénario 10 — HAR EXACT (29 novembre 2026) avec DATETIME(6) : ligue=105, saison=667, equipe=1969, joueur=7876
$lignesHarExact = lignes([
    ['ligue',   ['ID_Ligue' => 105, 'Nom_Ligue' => 'Ligue test']],
    ['saison',  ['id' => 667, 'ligueId' => 105, 'debut' => '2026-10-16 08:00:00.000000', 'fin' => '2027-10-07 08:00:00.000000']],
    ['equipe',  ['id' => 1969, 'nom' => 'Tornades M19B']],
    ['joueur',  ['id' => 7876, 'nom' => 'Joueur Legacy 7876', 'numero' => '0', 'position' => 'A']],
    ['equipeLigue', ['equipeId' => 1969, 'ligueId' => 105, 'permission' => 10, 'debut' => '2022-11-13 18:40:46.000000', 'fin' => '2050-01-01 00:00:00.000000']],
    ['joueurEquipe', ['id' => 999, 'joueurId' => 7876, 'equipeId' => 1969, 'permission' => 10, 'debut' => '2022-11-13 18:40:46.000000', 'fin' => '2050-01-01 00:00:00.000000']],
]);
$r = publicationConstruireVerification($instance, 105, 667, 1969, [7876], $lignesHarExact);
ok($r['valide'] && $r['anomalies'] === [], 'scénario 10 — HAR exact DATETIME(6) → valide après correction');

// ─── Mandat réutilisation Legacy — vérification historique (lecture == décision) ─

// Scénario 11 — Équipe 1859 : la vérification historique d'une équipe dont le seul
// abonnement est inversé (antérieur, permission 30) est VALIDE et décide une création
// conventionnelle, sans anomalie PERIODE_EQUIPE_INEXPLOITABLE.
$lignes1859 = lignes([
    ['ligue',   ['ID_Ligue' => 131, 'Nom_Ligue' => 'Ligue 131']],
    ['saison',  ['id' => 669, 'ligueId' => 131, 'debut' => '2026-11-29 00:00:00', 'fin' => '2027-10-07 08:00:00']],
    ['equipe',  ['id' => 1859, 'nom' => 'Tornades - BTA']],
    ['equipeLigue', ['equipeId' => 1859, 'ligueId' => 131, 'permission' => 30, 'debut' => '2023-11-30 00:00:00', 'fin' => '2023-11-29 00:00:00']],
]);
$r = publicationConstruireVerification($instance, 131, 669, 1859, [], $lignes1859, true);
ok($r['valide'] && $r['anomalies'] === [], 'scénario 11 — 1859 période inversée antérieure → valide');
ok($r['abonnementEquipeLigue']['effet'] === 'creation', 'scénario 11 — 1859 → décision création');
ok(!in_array('PERIODE_EQUIPE_INEXPLOITABLE', $r['anomalies'], true), 'scénario 11 — 1859 aucune anomalie inexploitable');

// Scénario 12 — Équipe 2350 : une ligne couvre la saison jusqu'en 2050, une autre
// antérieure chevauche l'ancienne couverture → vérification valide, réutilisation,
// aucune COLLISION_PERIODES_EQUIPE.
$lignes2350 = lignes([
    ['ligue',   ['ID_Ligue' => 131, 'Nom_Ligue' => 'Ligue 131']],
    ['saison',  ['id' => 669, 'ligueId' => 131, 'debut' => '2026-11-29 00:00:00', 'fin' => '2027-10-07 08:00:00']],
    ['equipe',  ['id' => 2350, 'nom' => 'Équipe 2350']],
    ['equipeLigue', ['equipeId' => 2350, 'ligueId' => 131, 'permission' => 10, 'debut' => '2020-01-01 00:00:00', 'fin' => '2050-01-01 00:00:00']],
    ['equipeLigue', ['equipeId' => 2350, 'ligueId' => 131, 'permission' => 10, 'debut' => '2021-01-01 00:00:00', 'fin' => '2022-01-01 00:00:00']],
]);
$r = publicationConstruireVerification($instance, 131, 669, 2350, [], $lignes2350, true);
ok($r['valide'] && $r['anomalies'] === [], 'scénario 12 — 2350 chevauchement historique antérieur → valide');
ok($r['abonnementEquipeLigue']['effet'] === 'reutilisation', 'scénario 12 — 2350 → décision réutilisation');
ok(!in_array('COLLISION_PERIODES_EQUIPE', $r['anomalies'], true), 'scénario 12 — 2350 aucune collision');

// Scénario 13 — Contre-exemple : période équipe-ligue invalide pouvant toucher la
// saison (date zéro) → anomalie PERIODE_EQUIPE_INEXPLOITABLE conservée, non valide.
$lignesInexploitable = lignes([
    ['ligue',   ['ID_Ligue' => 131, 'Nom_Ligue' => 'Ligue 131']],
    ['saison',  ['id' => 669, 'ligueId' => 131, 'debut' => '2026-11-29 00:00:00', 'fin' => '2027-10-07 08:00:00']],
    ['equipe',  ['id' => 2350, 'nom' => 'Équipe 2350']],
    ['equipeLigue', ['equipeId' => 2350, 'ligueId' => 131, 'permission' => 10, 'debut' => '0000-00-00', 'fin' => '2027-01-01']],
]);
$r = publicationConstruireVerification($instance, 131, 669, 2350, [], $lignesInexploitable, true);
ok(in_array('PERIODE_EQUIPE_INEXPLOITABLE', $r['anomalies'], true) && !$r['valide'], 'scénario 13 — date zéro touchant la saison → refus maintenu');

echo "$total vérifications unitaires publicationDatesExploitables/publicationConstruireVerification réussies.\n";
