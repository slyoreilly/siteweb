<?php
declare(strict_types=1);

const PUBLICATION_VERSION_HISTORIQUE = 'publication-equipe-v3-historique';
const PUBLICATION_FIN_EQUIPE_LIGUE = '2050-01-01 00:00:00';

function publicationDateEquipeLigue(string $date): string
{
    $date = publicationDateAbonnement($date);
    return str_contains($date, '.') ? rtrim(rtrim($date, '0'), '.') : $date;
}

function publicationIntersectionEquipeLigue(array $a, array $b): bool
{
    return max(publicationDateEquipeLigue($a['debut']), publicationDateEquipeLigue($b['debut']))
        <= min(publicationDateEquipeLigue($a['fin']), publicationDateEquipeLigue($b['fin']));
}

// Décision pure commune à la lecture et au writer sous LOCK TABLES.
// Toutes les lignes de la paire équipe/ligue sont nécessaires, permissions comprises.
function publicationDecisionEquipeLigue(array $lignes, array $saison): array
{
    $refus = static fn($motif) => ['effet' => 'refus', 'diagnostic' => $motif];
    if (!publicationDatesExploitables($saison)) return $refus('SAISON_INEXPLOITABLE');
    $compatibles = []; $historique = false;
    foreach ($lignes as $index => $ligne) {
        // Une période inexploitable mais prouvée vide (inversée, bornes valides) ne
        // peut toucher aucune fenêtre : on la conserve comme historique admissible
        // mais elle n'est ni candidate à la couverture ni source de collision.
        if (!publicationDatesExploitables($ligne) && !publicationPeriodeVideCertaine($ligne))
            return $refus('PERIODE_EQUIPE_INEXPLOITABLE');
        $admissible = $ligne['permission'] !== null && $ligne['permission'] >= 0 && $ligne['permission'] < 31;
        $historique = $historique || $admissible;
        if (publicationIntersectionEquipeLigue($ligne, $saison)) {
            if (!$admissible) return $refus('ABONNEMENT_INCOMPATIBLE');
            $compatibles[] = $index;
        }
    }
    if (count($compatibles) > 1) return $refus('ABONNEMENTS_EQUIPE_MULTIPLES');
    if ($compatibles) {
        $index = $compatibles[0];
        $periode = ['debut'=>min(publicationDateEquipeLigue($lignes[$index]['debut']), publicationDateEquipeLigue($saison['debut'])),
            'fin'=>max(publicationDateEquipeLigue($lignes[$index]['fin']), publicationDateEquipeLigue($saison['fin']))];
        $effet = $periode === ['debut'=>publicationDateEquipeLigue($lignes[$index]['debut']), 'fin'=>publicationDateEquipeLigue($lignes[$index]['fin'])]
            ? 'reutilisation' : 'extension';
    } else {
        if ($lignes && !$historique) return $refus('EQUIPE_SANS_HISTORIQUE_ADMISSIBLE');
        $index = null;
        $periode = ['debut' => publicationDateAbonnement($saison['debut']), 'fin' => PUBLICATION_FIN_EQUIPE_LIGUE];
        if ($periode['fin'] < publicationDateAbonnement($saison['fin'])) return $refus('SAISON_HORS_CONVENTION_2050');
        $effet = 'creation';
    }
    // Réutilisation pure : la période écrite est identique à une ligne existante,
    // aucune donnée n'est modifiée. L'unicité de la couverture de la saison est déjà
    // garantie plus haut (une seule compatible) ; on n'impose donc que l'absence d'une
    // autre ligne touchant la SAISON, sans rejeter les chevauchements historiques
    // préexistants qui ne concernent pas la fenêtre demandée. Extension et création
    // écrivent une période élargie ou nouvelle : la collision reste vérifiée sur toute
    // cette période (fenêtre conventionnelle jusqu'en 2050 pour une création).
    $fenetre = $effet === 'reutilisation' ? $saison : $periode;
    foreach ($lignes as $autre => $ligne) {
        if ($autre !== $index && publicationIntersectionEquipeLigue($ligne, $fenetre)) return $refus('COLLISION_PERIODES_EQUIPE');
    }
    return ['effet' => $effet, 'diagnostic' => null, 'index' => $index, 'periode' => $periode];
}

// DATETIME Legacy sans fuseau : une date seule désigne minuit, pas la fin du jour.
// Ne jamais normaliser les octets du plan ou de ses empreintes.
function publicationDateAbonnement(string $date): string
{
    if (strlen($date) === 10) return $date . ' 00:00:00';
    return preg_replace('/\.0+$/D', '', $date);
}

function publicationCouvertureAbonnement(array $existante, array $demandee): array
{
    if (!publicationDatesExploitables($existante) || !publicationDatesExploitables($demandee))
        throw new PublicationConflit('PERIODE_AMBIGUE');
    foreach (['debut', 'fin'] as $borne) {
        $existante[$borne] = publicationDateAbonnement($existante[$borne]);
        $demandee[$borne] = publicationDateAbonnement($demandee[$borne]);
    }
    // Ne pas accorder de droits dans le vide entre deux périodes distinctes.
    if (max($existante['debut'], $demandee['debut']) > min($existante['fin'], $demandee['fin']))
        throw new PublicationConflit('PERIODES_DISJOINTES');
    // Invariant T112 : un joueur présent conserve tout son historique et ses droits.
    return ['debut' => min($existante['debut'], $demandee['debut']),
        'fin' => max($existante['fin'], $demandee['fin'])];
}

function publicationValeurCreationEgale(string $champ, mixed $observee, mixed $attendue): bool
{
    if (in_array($champ, ['debutAbon', 'finAbon'], true) && is_string($observee) && is_string($attendue))
        return publicationDateAbonnement($observee) === publicationDateAbonnement($attendue);
    return $observee === $attendue || (string)$observee === (string)$attendue;
}
