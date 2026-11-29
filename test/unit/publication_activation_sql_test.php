<?php
// Inclus par publication_v2_sql_test.php, exclusivement sur sa base jetable.
// Copie éphémère : attestation du serveur SQL de fixture, sans modifier le dépôt.
$racineActivation = '/tmp/activation-' . $base;
foreach (['api/lib', 'api/sync', 'scriptsphp'] as $dossier) mkdir($racineActivation . '/' . $dossier, 0700, true);
foreach (glob('/projet/api/lib/publication_*.php') as $fichier) {
    $code = file_get_contents($fichier);
    if (basename($fichier) === 'publication_activation.php') {
        $identite = $bd->query('SELECT @@hostname AS serveur, @@port AS port, DATABASE() AS base')->fetch_assoc();
        $identite['transport'] = $bd->host_info;
        $empreinteDestination = publicationEmpreinteDestination($identite, 'fixture-locale');
        $code = str_replace("const PUBLICATION_DESTINATION_APPROUVEE_SHA256 = '';",
            "const PUBLICATION_DESTINATION_APPROUVEE_SHA256 = '$empreinteDestination';", $code);
    }
    file_put_contents($racineActivation . '/api/lib/' . basename($fichier), $code);
}
copy('/projet/api/sync/publication-equipe.php', $racineActivation . '/api/sync/publication-equipe.php');
copy('/projet/api/getPublicationDestination.php', $racineActivation . '/api/getPublicationDestination.php');
file_put_contents($racineActivation . '/scriptsphp/chargeSecrets.php', '<?php // Aucun secret de dépôt.');
$cheminConfigurationActivation = $racineActivation . '/configuration.json';
$configActivation = ['base' => $base, 'instance' => 'fixture-locale', 'active' => '1'];
file_put_contents($cheminConfigurationActivation, jsonFixture($configActivation));
$initialisationActivation = '<?php $c = json_decode(file_get_contents(__DIR__ . "/configuration.json"), true);'
    . 'putenv("LEGACY_MATCH_ACTIF_TOKEN=fixture-secrete-locale");'
    . 'putenv("LEGACY_PUBLICATION_INSTANCE=" . $c["instance"]);'
    . 'putenv("LEGACY_PUBLICATION_ECRITURES_AUTORISEES=" . $c["active"]);';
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
    $commandeActivation = commandeFixture(planFixture(8800), 'activation-configuree');
    $decouverte = $httpActivation('GET', '', null, 'fixture-secrete-locale', '/api/getPublicationDestination.php');
    exigerFixture($decouverte === [200, ['version' => 'destination-publication-v1', 'instance' => 'fixture-locale']],
        'Activation : découverte automatique de la destination ' . jsonFixture($decouverte));
    $enveloppeActivation = json_decode($commandeActivation, true);
    exigerFixture($httpActivation('POST', '', $commandeActivation, 'faux')[0] === 401, 'Activation : authentification conservée');
    [$statutActivation, $recuActivation] = $httpActivation('POST', '', $commandeActivation);
    exigerFixture($statutActivation === 200, 'Activation : factory configurée et INSERT SQL réels ' . jsonFixture([$statutActivation, $recuActivation]));
    exigerFixture($httpActivation('POST', '', $commandeActivation) === [200, $recuActivation], 'Activation : même clé, même reçu');
    $suiteActivation = '?cleIdempotence=activation-configuree&empreinte=' . $enveloppeActivation['empreinte'];
    $configActivation['active'] = '0';
    file_put_contents($cheminConfigurationActivation, jsonFixture($configActivation));
    exigerFixture($httpActivation('POST', '', $commandeActivation)[0] === 503, 'Activation : suspension POST');
    exigerFixture($httpActivation('GET', $suiteActivation) === [200, $recuActivation], 'Activation : reçu disponible pendant suspension');
    $configActivation['active'] = '1';
    $configActivation['instance'] = 'autre-instance';
    file_put_contents($cheminConfigurationActivation, jsonFixture($configActivation));
    exigerFixture($httpActivation('POST', '', $commandeActivation)[1]['etat'] === 'DESTINATION_NON_APPROUVEE', 'Activation : changement instance refusé');
    $configActivation['instance'] = 'fixture-locale';
    $configActivation['base'] = 'information_schema';
    file_put_contents($cheminConfigurationActivation, jsonFixture($configActivation));
    exigerFixture($httpActivation('POST', '', $commandeActivation)[1]['etat'] === 'DESTINATION_NON_APPROUVEE', 'Activation : changement base refusé avant écriture');
    $configActivation['base'] = $base;
    // Instance absente : plus de DESTINATION_NON_CONFIGUREE. La résolution retombe
    // sur l'identité canonique du protocole ; l'attestation de fixture (fixture-locale)
    // ne concorde alors plus, d'où DESTINATION_NON_APPROUVEE, sans erreur de config.
    $configActivation['instance'] = '';
    file_put_contents($cheminConfigurationActivation, jsonFixture($configActivation));
    exigerFixture($httpActivation('POST', '', $commandeActivation)[1]['etat'] === 'DESTINATION_NON_APPROUVEE', 'Activation : absence d\'instance -> identité canonique, plus de NON_CONFIGUREE');
} finally {
    proc_terminate($serveurActivation); proc_close($serveurActivation);
}
