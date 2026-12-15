<?php

declare(strict_types=1);

/**
 * CLI de l'environnement jetable : utilisée par les processus concurrents du
 * test PHP et par le harnais Python (segments réels, ffmpeg sur l'hôte).
 *
 *   php reprises_destinataire_cli.php init <dossier>
 *   php reprises_destinataire_cli.php depot <dossier> <demande.json>   (champ fichier = contenu)
 *   php reprises_destinataire_cli.php etape <dossier> <sha256> <etape> <etat>
 *   php reprises_destinataire_cli.php publier <dossier> <demande.json>
 *   php reprises_destinataire_cli.php recu-depot <dossier> <cle>
 *   php reprises_destinataire_cli.php recu-publication <dossier> <cle>
 *
 * Sortie : une ligne JSON {ok, recu} ou {ok:false, cause, rejouable}.
 * Aucun réseau, aucune base hors du dossier fourni.
 */

require_once __DIR__ . '/reprises_destinataire_support.php';

[$_, $commande, $dossier] = $argv + [null, null, null];
$arg = static fn(int $i): string => (string)($argv[$i] ?? '');
$json = static fn(string $f): array => json_decode((string)file_get_contents($f), true, 32, JSON_THROW_ON_ERROR);

try {
    switch ($commande) {
        case 'init':
            reprisesTestInitialiser($dossier);
            $resultat = null;
            break;
        case 'depot':
            $demande = $json($arg(3));
            $flux = fopen($demande['fichier'], 'rb');
            try {
                $resultat = reprisesTestDepot($dossier)->deposer($demande, $flux);
            } finally {
                fclose($flux);
            }
            break;
        case 'etape':
            $resultat = reprisesTestDepot($dossier)->enregistrerEtape($arg(3), $arg(4), $arg(5));
            break;
        case 'publier':
            $resultat = reprisesTestPublication($dossier)->publier($json($arg(3)));
            break;
        case 'recu-depot':
            $resultat = reprisesTestDepot($dossier)->lireRecu($arg(3));
            break;
        case 'recu-publication':
            $resultat = reprisesTestPublication($dossier)->lireRecu($arg(3));
            break;
        default:
            throw new RepriseErreur('commande_inconnue');
    }
    echo reprisesJson(['ok' => true, 'recu' => $resultat]), "\n";
} catch (RepriseErreur $e) {
    echo reprisesJson(['ok' => false, 'cause' => $e->cause, 'rejouable' => $e->rejouable]), "\n";
    exit(2);
} catch (RepriseCrashSimule $e) {
    echo reprisesJson(['ok' => false, 'crash' => $e->getMessage()]), "\n";
    exit(3);
}
