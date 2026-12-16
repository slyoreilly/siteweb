<?php

declare(strict_types=1);

/**
 * Support des tests d'identité technique : jetons fictifs et démarrage du point de
 * contrôle Backend simulé en TLS (reprises_identite_backend_simule.php). PHP 7.4+,
 * openssl CLI requis (présent dans php:7.4-cli). Aucun réseau externe.
 */

const REPRISES_ID_SERVICE = 'sst_' . 'A1B2C3D4E5F60718293A4B5C6D7E8F90A1B2C3D4E5F60718293A4B5C6D7E8F90';
const REPRISES_ID_SERVICE_PIVOTE = 'sst_' . '0F1E2D3C4B5A69788796A5B4C3D2E1F00F1E2D3C4B5A69788796A5B4C3D2E1F0';
const REPRISES_ID_REVOQUE = 'sst_' . '1111111111111111111111111111111111111111111111111111111111111111';
const REPRISES_ID_EXPIRE = 'sst_' . '2222222222222222222222222222222222222222222222222222222222222222';
const REPRISES_ID_MOBILE = 'sst_' . '3333333333333333333333333333333333333333333333333333333333333333';
const REPRISES_ID_INCONNU = 'sst_' . '4444444444444444444444444444444444444444444444444444444444444444';
const REPRISES_ID_INSTALLATION = '5c3e8a1f-2b4d-4c6e-8f0a-1b2c3d4e5f60';

function reprisesIdentiteJetons(): array
{
    return [
        REPRISES_ID_SERVICE => ['producteur' => 'backend-reprises', 'installationId' => REPRISES_ID_INSTALLATION],
        REPRISES_ID_SERVICE_PIVOTE => ['producteur' => 'backend-reprises', 'installationId' => REPRISES_ID_INSTALLATION],
        REPRISES_ID_REVOQUE => ['producteur' => 'backend-reprises', 'installationId' => REPRISES_ID_INSTALLATION,
            'etat' => 'revoquee'],
        REPRISES_ID_EXPIRE => ['producteur' => 'backend-reprises', 'installationId' => REPRISES_ID_INSTALLATION,
            'etat' => 'expiree'],
        REPRISES_ID_MOBILE => ['producteur' => 'syncstatsref', 'installationId' => '6d4f9b20-3c5e-4d7f-9a1b-2c3d4e5f6071'],
    ];
}

/**
 * Démarre le Backend simulé. Retourne url, ca, mode(callable), jetons(callable),
 * journal(callable): string[], arreter(callable).
 */
function reprisesIdentiteBackendSimule(string $dossier): array
{
    @mkdir($dossier, 0700, true);
    $sortie = [];
    exec('openssl req -x509 -newkey rsa:2048 -nodes -days 1 -subj /CN=localhost'
        . ' -addext subjectAltName=DNS:localhost'
        . ' -keyout ' . escapeshellarg($dossier . '/cle.pem') . ' -out ' . escapeshellarg($dossier . '/cert.pem')
        . ' 2>&1', $sortie, $code);
    if ($code !== 0) {
        throw new RuntimeException('openssl : ' . implode("\n", $sortie));
    }
    $etat = ['mode' => 'normal', 'jetons' => reprisesIdentiteJetons()];
    $ecrire = static function () use (&$etat, $dossier): void {
        file_put_contents($dossier . '/etat.json.tmp', json_encode($etat));
        rename($dossier . '/etat.json.tmp', $dossier . '/etat.json');
    };
    $ecrire();
    $port = 19000 + random_int(0, 900);
    $processus = proc_open([PHP_BINARY, __DIR__ . '/reprises_identite_backend_simule.php', (string)$port, $dossier],
        [1 => ['file', $dossier . '/serveur.log', 'a'], 2 => ['file', $dossier . '/serveur.log', 'a']], $tubes);
    for ($i = 0; $i < 100 && !is_file($dossier . '/pret'); $i++) {
        usleep(50000);
    }
    if (!is_file($dossier . '/pret')) {
        throw new RuntimeException('Backend simulé non démarré : ' . @file_get_contents($dossier . '/serveur.log'));
    }
    return [
        'url' => 'https://localhost:' . $port . '/api/reprises/identites/verification-destinataire',
        'urlIp' => 'https://127.0.0.1:' . $port . '/api/reprises/identites/verification-destinataire',
        'ca' => $dossier . '/cert.pem',
        'mode' => static function (string $mode) use (&$etat, $ecrire): void {
            $etat['mode'] = $mode;
            $ecrire();
        },
        'jeton' => static function (string $jeton, ?array $principal) use (&$etat, $ecrire): void {
            if ($principal === null) {
                unset($etat['jetons'][$jeton]);
            } else {
                $etat['jetons'][$jeton] = $principal;
            }
            $ecrire();
        },
        'journal' => static function () use ($dossier): array {
            return is_file($dossier . '/journal.txt')
                ? file($dossier . '/journal.txt', FILE_IGNORE_NEW_LINES | FILE_SKIP_EMPTY_LINES) : [];
        },
        'arreter' => static function () use ($processus): void {
            proc_terminate($processus);
            proc_close($processus);
        },
    ];
}
