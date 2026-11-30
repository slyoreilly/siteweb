<?php
// Injection CLI explicite pour la route HTTP réelle. Ce fichier n'est jamais
// chargé par la route ni par la configuration déployée.
require_once '/projet/api/lib/publication_moteur.php';
mysqli_report(MYSQLI_REPORT_ERROR | MYSQLI_REPORT_STRICT);
$configuration = json_decode(file_get_contents('/tmp/publication-fixture.json'), true, 32, JSON_THROW_ON_ERROR);
$connexionFixture = new mysqli('127.0.0.1', 'root', 'fixture-publication', $configuration['base']);
$publicationMoteurLocal = new PublicationMoteurLocal($connexionFixture, 'fixture-locale',
    ['equipe-ligue'=>30,'joueur-equipe'=>30], static function ($point) use ($configuration): void {
        if (($configuration['interruption'] ?? null) === $point) exit(86);
    });
putenv('LEGACY_MATCH_ACTIF_TOKEN=fixture-secrete-locale');

// Connexion exclusivement jetable pour les routes de lecture.
$conn = $connexionFixture;
