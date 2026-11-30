<?php
declare(strict_types=1);

// Identité d'installation Legacy unique et stable du protocole v2. Une seule
// installation cible dans ce flux : cette valeur appartient au code commun du
// protocole, pas à la configuration. Elle n'est dérivée ni du nom de la base
// MySQL, ni du DNS, ni de l'URL, ni du port, ni de l'environnement, ni d'un
// champ navigateur, et ne change jamais au redémarrage, redéploiement ou reprise.
// `fixture-locale` reste réservée aux fixtures isolées ; la valeur de production
// doit en différer (voir PublicationMoteurLocal et le garde-fou Backend).
const PUBLICATION_INSTANCE_CANONIQUE = 'legacy-principal';

// L'identité de destination est résolue par le protocole, sans exiger de
// configuration d'instance ni d'attestation de destination. Absence de variable
// d'environnement : identité canonique. Un processus peut encore fournir une
// valeur serveur explicite (réservée aux fixtures isolées) ; une valeur blanche
// ou malformée est ignorée au profit de l'identité canonique. Aucune requête
// HTTP ne peut influencer cette résolution.
function publicationInstanceConfiguree(): string
{
    $instance = getenv('LEGACY_PUBLICATION_INSTANCE');
    if (is_string($instance) && trim($instance) !== '' && strlen($instance) <= 80
        && !str_contains($instance, "\0") && $instance === trim($instance)) {
        return $instance;
    }
    return PUBLICATION_INSTANCE_CANONIQUE;
}
