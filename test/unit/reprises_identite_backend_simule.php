<?php

declare(strict_types=1);

/**
 * Simulation locale (TLS) du point de contrôle Backend
 *   POST /api/reprises/identites/verification-destinataire
 * reproduisant IdentitesReprisesController.VerifierDestinataire et
 * PostgresIdentitesReprises.VerifierAsync (lecture du 16 décembre 2026) :
 *   jeton inconnu/mal formé 401 jeton_invalide · révoqué 401 revoquee ·
 *   inactif 401 inactivite_expiree · autre producteur 403 producteur_interdit ·
 *   sinon 200 {"autorise":true,"installationId","producteur":"backend-reprises"}.
 * Tests uniquement. Usage : php reprises_identite_backend_simule.php <port> <dossier>
 *   <dossier>/cert.pem, cle.pem : certificat du serveur ; etat.json : jetons et mode
 *   (normal | panne | erreur | lent | redirection | geant | nonjson | inactives) ;
 *   journal.txt : une ligne par requête (empreinte du jeton, jamais le jeton).
 */

[$port, $dossier] = [(int)$argv[1], $argv[2]];
$contexte = stream_context_create(['ssl' => [
    'local_cert' => $dossier . '/cert.pem',
    'local_pk' => $dossier . '/cle.pem',
    'allow_self_signed' => true,
    'verify_peer' => false,
]]);
$serveur = stream_socket_server('tls://127.0.0.1:' . $port, $errno, $errstr,
    STREAM_SERVER_BIND | STREAM_SERVER_LISTEN, $contexte);
if ($serveur === false) {
    fwrite(STDERR, "serveur TLS impossible : {$errstr}\n");
    exit(1);
}
file_put_contents($dossier . '/pret', '1');

function repondre($client, int $statut, string $corps, array $entetes = []): void
{
    $lignes = ['HTTP/1.1 ' . $statut . ' X', 'Content-Type: application/json', 'Content-Length: ' . strlen($corps),
        'Connection: close'];
    foreach ($entetes as $nom => $valeur) {
        $lignes[] = $nom . ': ' . $valeur;
    }
    @fwrite($client, implode("\r\n", $lignes) . "\r\n\r\n" . $corps);
}

while (true) {
    $client = @stream_socket_accept($serveur, -1);
    if ($client === false) {
        continue; // poignée de main refusée par le client (certificat, nom d'hôte)
    }
    stream_set_timeout($client, 5);
    $tete = '';
    while (strpos($tete, "\r\n\r\n") === false && !feof($client) && strlen($tete) < 65536) {
        $ligne = fgets($client);
        if ($ligne === false) {
            break;
        }
        $tete .= $ligne;
    }
    $lignes = explode("\r\n", trim($tete));
    $premiere = explode(' ', (string)array_shift($lignes));
    $entetes = [];
    foreach ($lignes as $l) {
        $p = strpos($l, ':');
        if ($p !== false) {
            $entetes[strtolower(trim(substr($l, 0, $p)))] = trim(substr($l, $p + 1));
        }
    }
    if (($n = (int)($entetes['content-length'] ?? 0)) > 0) {
        fread($client, $n);
    }
    $etat = json_decode((string)file_get_contents($dossier . '/etat.json'), true);
    $auth = $entetes['authorization'] ?? '';
    $jeton = stripos($auth, 'Bearer ') === 0 ? substr($auth, 7) : '';
    file_put_contents($dossier . '/journal.txt', ($premiere[0] ?? '') . ' ' . ($premiere[1] ?? '') . ' '
        . ($jeton === '' ? 'absent' : substr(hash('sha256', $jeton), 0, 12)) . "\n", FILE_APPEND);

    $mode = $etat['mode'] ?? 'normal';
    if (($premiere[0] ?? '') !== 'POST' || ($premiere[1] ?? '') !== '/api/reprises/identites/verification-destinataire') {
        repondre($client, 404, '');
    } elseif ($mode === 'panne') {
        fclose($client); // connexion coupée sans réponse
        continue;
    } elseif ($mode === 'erreur') {
        repondre($client, 500, '{"type":"erreur"}');
    } elseif ($mode === 'inactives') {
        repondre($client, 503, '{"cause":"identites_inactives","rejouable":false}');
    } elseif ($mode === 'redirection') {
        repondre($client, 307, '', ['Location' => 'https://localhost:' . $port . '/ailleurs']);
    } elseif ($mode === 'geant') {
        repondre($client, 200, '{"autorise":true,"x":"' . str_repeat('a', 10000) . '"}');
    } elseif ($mode === 'nonjson') {
        repondre($client, 200, 'autorise');
    } else {
        if ($mode === 'lent') {
            sleep(3);
        }
        $p = $etat['jetons'][$jeton] ?? null;
        if (preg_match('/^sst_[0-9A-F]{64}$/', $jeton) !== 1 || $p === null) {
            repondre($client, 401, '{"cause":"jeton_invalide","rejouable":false}');
        } elseif (($p['etat'] ?? '') === 'revoquee') {
            repondre($client, 401, '{"cause":"revoquee","rejouable":false}');
        } elseif (($p['etat'] ?? '') === 'expiree') {
            repondre($client, 401, '{"cause":"inactivite_expiree","rejouable":false}');
        } elseif ($p['producteur'] !== 'backend-reprises') {
            repondre($client, 403, '{"cause":"producteur_interdit","rejouable":false}');
        } else {
            repondre($client, 200, json_encode(['autorise' => true, 'installationId' => $p['installationId'],
                'producteur' => $p['producteur']]));
        }
    }
    fclose($client);
}
