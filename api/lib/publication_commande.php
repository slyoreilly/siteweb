<?php
declare(strict_types=1);
require_once __DIR__ . '/publication_abonnements.php';

// Validation de transport préparatoire seulement : aucune autorisation métier,
// connexion SQL ou écriture. Le destinataire reste bloqué indépendamment du résultat.
function publicationDecoderCommande(string $corps): array
{
    if (strlen($corps) > 1048576) throw new InvalidArgumentException('COMMANDE_TROP_VOLUMINEUSE');
    $commande = json_decode($corps, true, 64, JSON_THROW_ON_ERROR);
    $cle = is_array($commande) ? ($commande['cleIdempotence'] ?? null) : null;
    // Limite .NET String.Length : unités UTF-16, pas octets UTF-8.
    $longueur = is_string($cle) ? preg_match_all('/./us', $cle)
        + preg_match_all('/[\x{10000}-\x{10FFFF}]/u', $cle) : 0;
    if (!is_array($commande) || !is_string($commande['cleIdempotence'] ?? null)
        || !preg_match('/(*UCP)\S/u', $cle) || $longueur > 128
        || !is_string($commande['empreinte'] ?? null)
        || !preg_match('/^[A-F0-9]{64}$/D', $commande['empreinte'])
        || !is_string($commande['planJson'] ?? null)) throw new InvalidArgumentException('COMMANDE_INVALIDE');
    // Hacher les octets exacts .NET AVANT parsing ; jamais de resérialisation PHP.
    if (!hash_equals($commande['empreinte'], strtoupper(hash('sha256', $commande['planJson'])))) {
        throw new InvalidArgumentException('EMPREINTE_INVALIDE');
    }
    $plan = json_decode($commande['planJson'], true, 64, JSON_THROW_ON_ERROR);
    if (!is_array($plan) || !in_array($plan['Version'] ?? null, ['publication-equipe-v2-recuperable', PUBLICATION_VERSION_HISTORIQUE], true)) {
        throw new InvalidArgumentException('VERSION_INCOMPATIBLE');
    }
    return [$commande, $plan];
}

function publicationValiderPlanV2(array $p, string $instance): void
{
    $refuser = static function (bool $condition): void {
        if (!$condition) throw new InvalidArgumentException('PLAN_V2_INVALIDE');
    };
    $uuid = static fn($v) => is_string($v) && preg_match('/^[0-9a-f]{8}-(?:[0-9a-f]{4}-){3}[0-9a-f]{12}$/D', $v)
        && $v !== '00000000-0000-0000-0000-000000000000';
    $id = static fn($v) => is_int($v) && $v > 0 && $v <= 2147483647;
    $texte = static fn($v, $max) => is_string($v) && trim($v) !== '' && strlen($v) <= $max && !str_contains($v, "\0");
    $d = $p['Destination'] ?? [];
    if (($p['Version'] ?? null) === PUBLICATION_VERSION_HISTORIQUE) {
        $refuser(is_bool($d['CreerAbonnementEquipeLigue'] ?? null));
        $refuser(!($d['CreerEquipe'] ?? false) || $d['CreerAbonnementEquipeLigue']);
    }
    $refuser($uuid($p['EquipeId'] ?? null) && ($d['Instance'] ?? null) === $instance
        && $id($d['LigueId'] ?? null) && $id($d['SaisonId'] ?? null)
        && is_bool($d['CreerEquipe'] ?? null)
        && ($d['CreerEquipe'] ? array_key_exists('EquipeId', $d) && $d['EquipeId'] === null : $id($d['EquipeId'] ?? null)));
    $refuser($texte($p['NomEquipe'] ?? null, 255) && $texte($p['RevisionCanonique'] ?? null, 256)
        && is_string($p['RevisionLegacy'] ?? null) && preg_match('/^[A-F0-9]{64}$/D', $p['RevisionLegacy'])
        && ($p['CleEquipe'] ?? null) === 'equipe:' . $p['EquipeId'] . ':ligue:' . $d['LigueId'] . ':saison:' . $d['SaisonId']);
    $refuser(is_array($p['Joueurs'] ?? null) && array_is_list($p['Joueurs']) && count($p['Joueurs']) >= 1 && count($p['Joueurs']) <= 100);
    $vus = [[], [], []]; $precedent = '';
    foreach ($p['Joueurs'] as $j) {
        $refuser(is_array($j) && $uuid($j['JoueurId'] ?? null) && $uuid($j['PersonneId'] ?? null)
            && ($j['CleIdentite'] ?? null) === 'personne:' . $j['PersonneId']
            && is_bool($j['CreerIdentite'] ?? null)
            && ($j['CreerIdentite'] ? array_key_exists('LegacyId', $j) && $j['LegacyId'] === null : $id($j['LegacyId'] ?? null))
            && $texte($j['Nom'] ?? null, 200));
        foreach (['Prenom', 'Numero', 'Position'] as $champ) $refuser(array_key_exists($champ, $j)
            && ($j[$champ] === null || (is_string($j[$champ]) && strlen($j[$champ]) <= 100 && !str_contains($j[$champ], "\0"))));
        $refuser($j['Position'] === null || preg_match_all('/./us', $j['Position']) <= 2);
        $refuser(strlen(trim(($j['Prenom'] === null ? '' : $j['Prenom'] . ' ') . $j['Nom'])) <= 255);
        foreach (['JoueurId', 'PersonneId', 'LegacyId'] as $index => $champ) {
            if ($j[$champ] !== null) { $refuser(!in_array($j[$champ], $vus[$index], true)); $vus[$index][] = $j[$champ]; }
        }
        $refuser(strcmp($precedent, $j['JoueurId']) < 0); $precedent = $j['JoueurId'];
    }
    $refuser(is_array($p['Avertissements'] ?? null) && array_is_list($p['Avertissements']));
    foreach ($p['Avertissements'] as $a) $refuser(is_string($a));
}
