<?php
declare(strict_types=1);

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
