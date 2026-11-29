<?php
declare(strict_types=1);

// À renseigner par un changement de code revu lors du déploiement autorisé.
// Ce condensat n'est ni une connexion ni un secret. Aucune valeur HTTP ou
// variable d'environnement ne peut remplacer cette attestation de destination.
const PUBLICATION_DESTINATION_APPROUVEE_SHA256 = '';

// Identité d'installation Legacy unique et stable du protocole v2. Une seule
// installation cible dans ce flux : cette valeur appartient au code commun du
// protocole, pas à la configuration. Elle n'est dérivée ni du nom de la base
// MySQL, ni du DNS, ni de l'URL, ni du port, ni de l'environnement, ni d'un
// champ navigateur, et ne change jamais au redémarrage, redéploiement ou reprise.
// `fixture-locale` reste réservée aux fixtures isolées ; la valeur de production
// doit en différer (voir PublicationMoteurLocal et le garde-fou Backend).
const PUBLICATION_INSTANCE_CANONIQUE = 'legacy-principal';

// L'identité de destination est désormais résolue par le protocole, sans exiger
// de configuration d'instance. Absence de variable d'environnement : identité
// canonique, jamais HTTP 503. Un processus peut encore fournir une valeur
// serveur explicite (réservée aux fixtures isolées) ; une valeur blanche ou
// malformée est ignorée au profit de l'identité canonique. Aucune requête HTTP
// ne peut influencer cette résolution.
function publicationInstanceConfiguree(): string
{
    $instance = getenv('LEGACY_PUBLICATION_INSTANCE');
    if (is_string($instance) && trim($instance) !== '' && strlen($instance) <= 80
        && !str_contains($instance, "\0") && $instance === trim($instance)) {
        return $instance;
    }
    return PUBLICATION_INSTANCE_CANONIQUE;
}

// Identité effective de la connexion, pas une base choisie par son nom.
function publicationEmpreinteDestination(array $identite, string $instance): string
{
    return strtoupper(hash('sha256', json_encode([
        'serveur' => (string)$identite['serveur'], 'port' => (string)$identite['port'],
        'transport' => (string)$identite['transport'],
        'base' => (string)$identite['base'], 'instance' => $instance,
    ], JSON_THROW_ON_ERROR | JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES)));
}

function publicationVerifierDestination(array $identite, string $instance, string $attendue): void
{
    if (!preg_match('/^[A-F0-9]{64}$/D', $attendue)
        || empty($identite['serveur']) || empty($identite['port']) || empty($identite['base']) || empty($identite['transport'])
        || !hash_equals($attendue, publicationEmpreinteDestination($identite, $instance))) {
        throw new RuntimeException('DESTINATION_NON_APPROUVEE');
    }
}

function publicationEcrituresActivees(): bool
{
    // L'installation du code reste distincte de l'autorisation du premier POST.
    return getenv('LEGACY_PUBLICATION_ECRITURES_AUTORISEES') === '1';
}

function publicationVerifierConnexion(mysqli $bd): string
{
    $instance = publicationInstanceConfiguree();
    $identite = publicationLire($bd, 'SELECT @@hostname AS serveur, @@port AS port, DATABASE() AS base')[0];
    $identite['transport'] = $bd->host_info;
    publicationVerifierDestination($identite, $instance, PUBLICATION_DESTINATION_APPROUVEE_SHA256);
    return $instance;
}
