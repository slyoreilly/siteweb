<?php

declare(strict_types=1);

/**
 * Vérificateur d'identité technique du destinataire des reprises (PHP 7.4+).
 *   1. Logique de décision avec un exécuteur injecté (aucun réseau).
 *   2. Appel curl réel en TLS contre le point de contrôle Backend simulé
 *      (certificat jetable, 127.0.0.1 uniquement).
 *
 *   docker run --rm --pull=never --network none -v "$PWD:/app:ro" --tmpfs /tmp -w /app \
 *     reprises-php74-mysqli:local php test/unit/reprises_destinataire_identite_test.php
 */

require_once __DIR__ . '/../../api/lib/reprises_destinataire_identite.php';
require_once __DIR__ . '/reprises_identite_support.php';

$tests = 0;
$echecs = [];

function egal($attendu, $recu, string $message): void
{
    if ($attendu !== $recu) {
        throw new RuntimeException($message . "\n  attendu: " . var_export($attendu, true)
            . "\n  reçu:    " . var_export($recu, true));
    }
}

function test(string $nom, callable $f): void
{
    global $tests, $echecs;
    $tests++;
    try {
        $f();
        echo "ok   {$nom}\n";
    } catch (Throwable $e) {
        $echecs[] = $nom;
        echo "ECHEC {$nom}\n      " . get_class($e) . ': ' . $e->getMessage() . "\n";
    }
}

/** Issue normalisée : 'autorise' | 'refuse' | cause de RepriseErreur (+ '/rejouable'). */
function issue(callable $verificateur, array $serveur): string
{
    try {
        return $verificateur($serveur) === true ? 'autorise' : 'refuse';
    } catch (RepriseErreur $e) {
        return $e->cause . ($e->rejouable ? '/rejouable' : '');
    }
}

function bearer(string $jeton): array
{
    return ['HTTP_AUTHORIZATION' => 'Bearer ' . $jeton];
}

const URL = 'https://backend.invalid/api/reprises/identites/verification-destinataire';
const OK = '{"autorise":true,"installationId":"' . REPRISES_ID_INSTALLATION . '","producteur":"backend-reprises"}';

/** Vérificateur dont l'exécuteur rejoue des réponses et compte les appels. */
function simule(array &$appels, $reponse, array $options = []): ReprisesVerificationIdentite
{
    return new ReprisesVerificationIdentite($options + ['url' => URL,
        'executeur' => static function (string $url, string $jeton, array $o) use (&$appels, $reponse): array {
            $appels[] = [$url, $jeton];
            if ($reponse instanceof Throwable) {
                throw $reponse;
            }
            return is_callable($reponse) ? $reponse($jeton) : $reponse;
        }]);
}

// ---------------------------------------------------------------- décision

test('appel authentifié : Bearer relayé tel quel, une vérification par requête', function (): void {
    $appels = [];
    $v = simule($appels, [200, OK]);
    egal('autorise', issue($v, bearer(REPRISES_ID_SERVICE)), 'autorisé');
    egal('autorise', issue($v, ['REDIRECT_HTTP_AUTHORIZATION' => 'bearer ' . REPRISES_ID_SERVICE]),
        'en-tête après réécriture Apache, schéma insensible à la casse');
    egal([[URL, REPRISES_ID_SERVICE], [URL, REPRISES_ID_SERVICE]], $appels, 'aucun cache positif');
});

test('justificatif absent ou mal formé : refus sans appel réseau', function (): void {
    $appels = [];
    $v = simule($appels, [200, OK]);
    $cas = [[], ['HTTP_AUTHORIZATION' => ''], ['HTTP_AUTHORIZATION' => REPRISES_ID_SERVICE],
        ['HTTP_AUTHORIZATION' => 'Basic ' . base64_encode('a:b')],
        bearer(strtolower(REPRISES_ID_SERVICE)), bearer(substr(REPRISES_ID_SERVICE, 0, 67)),
        bearer(REPRISES_ID_SERVICE . ' x'), ['HTTP_AUTHORIZATION' => 'Bearer  ' . REPRISES_ID_SERVICE],
        bearer("sst_\u{e9}")];
    foreach ($cas as $i => $serveur) {
        egal('refuse', issue($v, $serveur), 'cas ' . $i);
    }
    egal([], $appels, 'aucun appel');
});

test('justificatif invalide, expiré ou révoqué (401 Backend) : refus', function (): void {
    foreach (['jeton_invalide', 'revoquee', 'inactivite_expiree'] as $cause) {
        $appels = [];
        egal('refuse', issue(simule($appels, [401, '{"cause":"' . $cause . '","rejouable":false}']),
            bearer(REPRISES_ID_SERVICE)), $cause);
    }
});

test('capacités insuffisantes : 403 producteur_interdit, autre producteur, installation épinglée', function (): void {
    $appels = [];
    egal('capacite_insuffisante', issue(simule($appels, [403, '{"cause":"producteur_interdit","rejouable":false}']),
        bearer(REPRISES_ID_MOBILE)), '403 Backend');
    egal('capacite_insuffisante', issue(simule($appels, [200, str_replace('backend-reprises', 'synccam', OK)]),
        bearer(REPRISES_ID_SERVICE)), '200 mais autre producteur');
    egal('capacite_insuffisante', issue(simule($appels, [200, OK],
        ['installationAttendue' => '00000000-0000-4000-8000-000000000000']), bearer(REPRISES_ID_SERVICE)),
        'installation différente de celle épinglée');
    egal('autorise', issue(simule($appels, [200, OK], ['installationAttendue' => REPRISES_ID_INSTALLATION]),
        bearer(REPRISES_ID_SERVICE)), 'installation épinglée');
});

test('vérification indisponible ou non conforme : fermé, 503 rejouable', function (): void {
    $cas = [
        'exception réseau' => new RuntimeException('curl 28'),
        '503 identites_inactives' => [503, '{"cause":"identites_inactives","rejouable":false}'],
        '500' => [500, ''],
        '429' => [429, '{"cause":"quota","rejouable":true}'],
        '403 https_requis' => [403, '{"cause":"https_requis","rejouable":false}'],
        '403 sans corps' => [403, ''],
        '302' => [302, ''],
        '200 non JSON' => [200, 'autorise'],
        '200 autorise=false' => [200, str_replace('true', 'false', OK)],
        '200 autorise="true"' => [200, str_replace('true', '"true"', OK)],
        '200 installation absente' => [200, '{"autorise":true,"producteur":"backend-reprises"}'],
        '200 installation majuscule' => [200, str_replace(REPRISES_ID_INSTALLATION, strtoupper(REPRISES_ID_INSTALLATION), OK)],
        '200 trop grand' => [200, OK . str_repeat(' ', 5000)],
        '200 vide' => [200, ''],
    ];
    foreach ($cas as $nom => $reponse) {
        $appels = [];
        egal('verification_identite_indisponible/rejouable', issue(simule($appels, $reponse),
            bearer(REPRISES_ID_SERVICE)), (string)$nom);
    }
});

test('rejeu après perte d\'ACK : lecture fraîche (rotation acceptée, révocation appliquée)', function (): void {
    $etat = [REPRISES_ID_SERVICE => 200, REPRISES_ID_SERVICE_PIVOTE => 200];
    $appels = [];
    $v = simule($appels, static function (string $jeton) use (&$etat): array {
        return ($etat[$jeton] ?? 401) === 200 ? [200, OK] : [401, '{"cause":"revoquee","rejouable":false}'];
    });
    egal('autorise', issue($v, bearer(REPRISES_ID_SERVICE)), 'envoi initial');
    egal('autorise', issue($v, bearer(REPRISES_ID_SERVICE_PIVOTE)), 'rejeu avec le successeur');
    $etat[REPRISES_ID_SERVICE_PIVOTE] = 401;
    egal('refuse', issue($v, bearer(REPRISES_ID_SERVICE_PIVOTE)), 'révoqué entre deux rejeux');
});

test('configuration : HTTPS absolu obligatoire, installation au format UUID', function (): void {
    foreach (['', 'http://backend/api', 'https://', 'https://h', 'https://u:p@h/x', 'ftp://h/x', null] as $url) {
        try {
            new ReprisesVerificationIdentite(['url' => $url]);
            throw new RuntimeException('url acceptée : ' . var_export($url, true));
        } catch (InvalidArgumentException $e) {
        }
    }
    try {
        new ReprisesVerificationIdentite(['url' => URL, 'installationAttendue' => 'X']);
        throw new RuntimeException('installation acceptée');
    } catch (InvalidArgumentException $e) {
    }
    egal(true, reprisesVerificateurIdentiteBackend(['url' => URL]) instanceof ReprisesVerificationIdentite,
        'fabrique');
});

test('le Bearer n\'est jamais journalisé', function (): void {
    $journal = sys_get_temp_dir() . '/identite-journal-' . bin2hex(random_bytes(4));
    $ancien = ini_set('error_log', $journal);
    try {
        foreach ([new RuntimeException('Bearer ' . REPRISES_ID_SERVICE), [500, REPRISES_ID_SERVICE],
            [200, '{"autorise":"' . REPRISES_ID_SERVICE . '"}'], [418, '{"cause":"' . REPRISES_ID_SERVICE . '"}']] as $r) {
            $appels = [];
            issue(simule($appels, $r), bearer(REPRISES_ID_SERVICE));
        }
        $contenu = (string)@file_get_contents($journal);
        egal(true, strpos($contenu, '[reprises] verification identite') !== false, 'échecs journalisés');
        egal(false, strpos($contenu, substr(REPRISES_ID_SERVICE, 4, 16)) !== false, 'aucune partie du jeton');
    } finally {
        ini_set('error_log', (string)$ancien);
        @unlink($journal);
    }
});

// ---------------------------------------------------------------- TLS réel (curl)

if (!function_exists('curl_init') || trim((string)shell_exec('command -v openssl')) === '') {
    echo "ignoré TLS réel : curl ou openssl absent\n";
} else {
    $dossierTls = sys_get_temp_dir() . '/identite-tls-' . bin2hex(random_bytes(6));
    $b = reprisesIdentiteBackendSimule($dossierTls);
    $reel = static function (array $sur = []) use ($b): ReprisesVerificationIdentite {
        return new ReprisesVerificationIdentite($sur + ['url' => $b['url'], 'caFichier' => $b['ca'],
            'delaiConnexionMs' => 1000, 'delaiTotalMs' => 1500]);
    };

    test('TLS réel : nominal, refus 401, capacité 403, aucun cache', function () use ($b, $reel): void {
        ($b['mode'])('normal');
        $v = $reel();
        egal('autorise', issue($v, bearer(REPRISES_ID_SERVICE)), 'backend-reprises');
        egal('refuse', issue($v, bearer(REPRISES_ID_INCONNU)), 'jeton inconnu');
        egal('refuse', issue($v, bearer(REPRISES_ID_REVOQUE)), 'révoqué');
        egal('refuse', issue($v, bearer(REPRISES_ID_EXPIRE)), 'expiré');
        egal('capacite_insuffisante', issue($v, bearer(REPRISES_ID_MOBILE)), 'principal mobile');
        $avant = count(($b['journal'])());
        ($b['jeton'])(REPRISES_ID_SERVICE, ['producteur' => 'backend-reprises',
            'installationId' => REPRISES_ID_INSTALLATION, 'etat' => 'revoquee']);
        egal('refuse', issue($v, bearer(REPRISES_ID_SERVICE)), 'révocation visible immédiatement');
        ($b['jeton'])(REPRISES_ID_SERVICE, reprisesIdentiteJetons()[REPRISES_ID_SERVICE]);
        egal('autorise', issue($v, bearer(REPRISES_ID_SERVICE)), 'rétabli');
        egal($avant + 2, count(($b['journal'])()), 'une requête Backend par vérification');
        $ligne = ($b['journal'])()[0];
        egal('POST /api/reprises/identites/verification-destinataire ' . substr(hash('sha256', REPRISES_ID_SERVICE), 0, 12),
            $ligne, 'POST, route et Bearer relayé exact');
    });

    test('TLS réel : panne, délai, 5xx, redirection, réponse géante ou non JSON → 503 rejouable',
        function () use ($b, $reel): void {
            foreach (['panne', 'erreur', 'inactives', 'redirection', 'geant', 'nonjson', 'lent'] as $mode) {
                ($b['mode'])($mode);
                $debut = microtime(true);
                egal('verification_identite_indisponible/rejouable', issue($reel(), bearer(REPRISES_ID_SERVICE)), $mode);
                egal(true, microtime(true) - $debut < 2.5, $mode . ' : borné par delaiTotalMs');
            }
            ($b['mode'])('normal');
            sleep(2); // laisse le serveur terminer la requête lente
        });

    test('TLS réel : certificat non approuvé, nom d\'hôte différent, port fermé → 503 rejouable',
        function () use ($b, $reel): void {
            ($b['mode'])('normal');
            egal('verification_identite_indisponible/rejouable', issue($reel(['caFichier' => null]),
                bearer(REPRISES_ID_SERVICE)), 'auto-signé hors magasin');
            egal('verification_identite_indisponible/rejouable', issue($reel(['url' => $b['urlIp']]),
                bearer(REPRISES_ID_SERVICE)), 'certificat localhost appelé par 127.0.0.1');
            egal('verification_identite_indisponible/rejouable', issue($reel(['url' => 'https://localhost:1/x']),
                bearer(REPRISES_ID_SERVICE)), 'port fermé');
            egal('autorise', issue($reel(), bearer(REPRISES_ID_SERVICE)), 'témoin');
        });

    test('TLS réel : proxy d\'environnement ignoré', function () use ($b, $reel): void {
        putenv('https_proxy=http://127.0.0.1:1');
        putenv('HTTPS_PROXY=http://127.0.0.1:1');
        try {
            egal('autorise', issue($reel(), bearer(REPRISES_ID_SERVICE)), 'aucun proxy implicite');
        } finally {
            putenv('https_proxy');
            putenv('HTTPS_PROXY');
        }
    });

    ($b['arreter'])();
    exec('rm -rf ' . escapeshellarg($dossierTls));
}

echo "\n{$tests} tests, " . count($echecs) . " échec(s)\n";
exit($echecs === [] ? 0 : 1);
