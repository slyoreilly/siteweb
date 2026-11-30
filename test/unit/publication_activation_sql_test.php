<?php
// Inclus par publication_v2_sql_test.php, exclusivement sur sa base jetable.
// Copie éphémère de la destination de publication, sans modifier le dépôt.
// Depuis le retrait des verrous de déploiement, la publication ne dépend plus
// d'une attestation de destination (PUBLICATION_DESTINATION_APPROUVEE_SHA256)
// ni d'un indicateur d'écritures autorisées (LEGACY_PUBLICATION_ECRITURES_AUTORISEES) :
// seules l'authentification, la validation et l'idempotence sont vérifiées ici.
$racineActivation = '/tmp/activation-' . $base;
foreach (['api/lib', 'api/sync', 'scriptsphp'] as $dossier) mkdir($racineActivation . '/' . $dossier, 0700, true);
foreach (glob('/projet/api/lib/publication_*.php') as $fichier) {
    copy($fichier, $racineActivation . '/api/lib/' . basename($fichier));
}
copy('/projet/api/sync/publication-equipe.php', $racineActivation . '/api/sync/publication-equipe.php');
copy('/projet/api/getPublicationDestination.php', $racineActivation . '/api/getPublicationDestination.php');
file_put_contents($racineActivation . '/scriptsphp/chargeSecrets.php', '<?php // Aucun secret de dépôt.');
$cheminConfigurationActivation = $racineActivation . '/configuration.json';
$configActivation = ['base' => $base, 'instance' => 'fixture-locale'];
file_put_contents($cheminConfigurationActivation, jsonFixture($configActivation));
$initialisationActivation = '<?php $c = json_decode(file_get_contents(__DIR__ . "/configuration.json"), true);'
    . 'putenv("LEGACY_MATCH_ACTIF_TOKEN=fixture-secrete-locale");'
    . 'putenv("LEGACY_PUBLICATION_INSTANCE=" . $c["instance"]);';
file_put_contents($racineActivation . '/initialiser.php', $initialisationActivation);
// Remplace seulement le fournisseur de connexion dans la copie isolée.
file_put_contents($racineActivation . '/scriptsphp/defenvvar.php', '<?php '
    . '$c = json_decode(file_get_contents(dirname(__DIR__) . "/configuration.json"), true);'
    . '$conn = new mysqli("127.0.0.1", "root", "fixture-publication", $c["base"]);');
$serveurActivation = proc_open([PHP_BINARY, '-d', 'auto_prepend_file=' . $racineActivation . '/initialiser.php',
    '-S', '127.0.0.1:18766', '-t', $racineActivation],
    [1 => ['file', '/tmp/publication-activation-http.log', 'a'], 2 => ['file', '/tmp/publication-activation-http.log', 'a']], $canauxActivation);
try {
    $httpActivation = static function (string $methode, string $suite = '', ?string $corps = null, string $jeton = 'fixture-secrete-locale', string $chemin = '/api/sync/publication-equipe.php'): array {
        $contexte = stream_context_create(['http' => ['method' => $methode, 'ignore_errors' => true, 'timeout' => 5,
            'header' => "Authorization: Bearer $jeton\r\nContent-Type: application/json\r\n",
            'content' => $corps ?? '']]);
        $texte = file_get_contents('http://127.0.0.1:18766' . $chemin . $suite, false, $contexte);
        preg_match('/HTTP\/\S+ (\d+)/', $http_response_header[0], $m);
        return [(int)$m[1], json_decode($texte, true)];
    };
    for ($essai = 0; $essai < 100; ++$essai) {
        $socket = @fsockopen('127.0.0.1', 18766);
        if ($socket) { fclose($socket); break; }
        usleep(20000);
    }
    $commandeActivation = commandeFixture(planFixture(8800), 'activation-sans-attestation');
    $enveloppeActivation = json_decode($commandeActivation, true);
    // Découverte de la destination : sans attestation préalable ni 503.
    $decouverte = $httpActivation('GET', '', null, 'fixture-secrete-locale', '/api/getPublicationDestination.php');
    exigerFixture($decouverte === [200, ['version' => 'destination-publication-v1', 'instance' => 'fixture-locale']],
        'Activation : découverte automatique de la destination ' . jsonFixture($decouverte));
    // Authentification conservée.
    exigerFixture($httpActivation('POST', '', $commandeActivation, 'faux')[0] === 401, 'Activation : authentification conservée');
    // Consultation d'une clé inconnue : 404 absente, sans attestation préalable.
    exigerFixture($httpActivation('GET', '?cleIdempotence=activation-inconnue&empreinte=' . str_repeat('A', 64)) === [404, ['etat' => 'absente']],
        'Activation : clé inconnue -> 404 absente');
    // POST accepté directement, INSERT SQL réels, sans verrou de déploiement.
    [$statutActivation, $recuActivation] = $httpActivation('POST', '', $commandeActivation);
    exigerFixture($statutActivation === 200, 'Activation : INSERT SQL réels sans attestation ni activation ' . jsonFixture([$statutActivation, $recuActivation]));
    // Idempotence : même clé, même reçu.
    exigerFixture($httpActivation('POST', '', $commandeActivation) === [200, $recuActivation], 'Activation : même clé, même reçu');
    // Reprise par la clé d'origine : le reçu reste consultable.
    $suiteActivation = '?cleIdempotence=activation-sans-attestation&empreinte=' . $enveloppeActivation['empreinte'];
    exigerFixture($httpActivation('GET', $suiteActivation) === [200, $recuActivation], 'Activation : reprise par la clé d\'origine');
} finally {
    proc_terminate($serveurActivation); proc_close($serveurActivation);
}
