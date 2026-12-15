<?php

declare(strict_types=1);

/**
 * Contrat destinataire des reprises (dépôt durable + publication Legacy).
 * Environnement local jetable : dossiers temporaires et SQLite, aucun réseau.
 *
 *   docker run --rm --pull=never --network none -v "$PWD:/app:ro" -w /app php:8.3-cli \
 *     php test/unit/reprises_destinataire_test.php
 */

require_once __DIR__ . '/reprises_destinataire_support.php';
require_once __DIR__ . '/../../api/lib/evenements_avec_videos.php';

const CLI = __DIR__ . '/reprises_destinataire_cli.php';
const FIXTURE = __DIR__ . '/../fixtures/reprises_destinataire/contrat-v1.json';
const CLIP = '3f2a9c1e-4b7d-4e21-9a55-0c6d8e1f2a3b';
const CLIP_B = '9b1c2d3e-4f50-4a61-8b72-93a4b5c6d7e8';
const REPLAY = '7d0e5b2a-1c3f-4a8e-9b6d-2e4f6a8c0b1d';
const ARTEFACT = '1a2b3c4d-5e6f-4a7b-8c9d-0e1f2a3b4c5d';

$tests = 0;
$echecs = [];

function verifier(bool $condition, string $message): void
{
    if (!$condition) {
        throw new RuntimeException($message);
    }
}

function egal($attendu, $recu, string $message): void
{
    if ($attendu !== $recu) {
        throw new RuntimeException($message . "\n  attendu: " . var_export($attendu, true)
            . "\n  reçu:    " . var_export($recu, true));
    }
}

function attendreErreur(string $cause, callable $f, ?bool $rejouable = null): RepriseErreur
{
    try {
        $f();
    } catch (RepriseErreur $e) {
        egal($cause, $e->cause, 'cause d\'erreur');
        if ($rejouable !== null) {
            egal($rejouable, $e->rejouable, 'caractère rejouable de ' . $cause);
        }
        return $e;
    }
    throw new RuntimeException('erreur attendue : ' . $cause);
}

function attendreCrash(string $point, callable $f): void
{
    try {
        $f();
    } catch (RepriseCrashSimule $e) {
        egal($point, $e->getMessage(), 'point de crash');
        return;
    }
    throw new RuntimeException('crash attendu : ' . $point);
}

function supprimer(string $chemin): void
{
    if (is_dir($chemin) && !is_link($chemin)) {
        foreach (scandir($chemin) as $e) {
            if ($e !== '.' && $e !== '..') {
                supprimer($chemin . '/' . $e);
            }
        }
        rmdir($chemin);
    } elseif (file_exists($chemin) || is_link($chemin)) {
        unlink($chemin);
    }
}

function environnement(): string
{
    $d = sys_get_temp_dir() . '/reprises-test-' . bin2hex(random_bytes(6));
    reprisesTestInitialiser($d);
    return $d;
}

function contenu(int $graine, int $taille = 300_000): string
{
    $b = '';
    for ($i = 0; strlen($b) < $taille; $i++) {
        $b .= hash('sha256', $graine . ':' . $i, true);
    }
    return substr($b, 0, $taille);
}

function flux(string $octets)
{
    $f = fopen('php://temp', 'w+b');
    fwrite($f, $octets);
    rewind($f);
    return $f;
}

function demandeDepot(string $octets, array $sur = []): array
{
    return $sur + ['cleDepot' => 'depot:' . CLIP . ':r1', 'clipId' => CLIP, 'revisionRendu' => 1,
        'artefactId' => ARTEFACT, 'sha256' => hash('sha256', $octets), 'taille' => strlen($octets)];
}

/** Dépôt + aptitude attestée (le décodage réel est vérifié par le harnais Python). */
function deposerApte(string $d, string $octets, array $sur = []): array
{
    $depot = reprisesTestDepot($d);
    $recu = $depot->deposer(demandeDepot($octets, $sur), flux($octets));
    $depot->enregistrerEtape($recu['sha256'], 'aptitude', 'reussi');
    return $recu;
}

function recuPresente(array $recu): array
{
    return array_intersect_key($recu, array_flip(['cleDepot', 'referenceDurable', 'sha256', 'taille',
        'lectureVerifiee', 'verifieUtc']));
}

function demandePublication(?array $depot, array $sur = []): array
{
    return $sur + [
        'clePublication' => 'pub:' . CLIP . ':f1:r1',
        'clipId' => CLIP,
        'revisionFait' => 1,
        'revisionRendu' => 1,
        'replayId' => REPLAY,
        'matchNatif' => ['instance' => 'legacy-local', 'table' => 'TableMatch', 'id' => '10'],
        'cameraNative' => ['instance' => 'legacy-local', 'table' => 'Camera', 'id' => '2'],
        'evenementNatif' => ['instance' => 'legacy-local', 'table' => 'TableEvenement0', 'id' => '500'],
        'chronoUnixMs' => 1765800123000,
        'operation' => 'publication',
        'depot' => $depot === null ? null : recuPresente($depot),
        'clePublicationPrecedente' => null,
    ];
}

function videos(string $d): array
{
    // Types natifs homogènes entre SQLite (chaînes en PHP 7.4), MariaDB et Percona.
    return array_map(static function (array $v): array {
        foreach (['videoId', 'chrono', 'type', 'reference'] as $c) {
            $v[$c] = $v[$c] === null ? null : (int)$v[$c];
        }
        $v['camId'] = $v['camId'] === null ? null : (string)$v['camId'];
        return $v;
    }, reprisesTestLegacy($d)->lire('SELECT * FROM Video ORDER BY videoId'));
}

function avancer(string $d, float $secondes): void
{
    file_put_contents($d . '/horloge.txt', (string)(reprisesTestHorloge($d)() + $secondes));
}

function crashAu(string $d, string $point): void
{
    file_put_contents($d . '/crash.txt', $point);
}

/** Lance N processus PHP réellement concurrents et rend leurs sorties JSON. */
function concurrents(array $commandes): array
{
    $procs = [];
    foreach ($commandes as $i => $args) {
        $cmd = array_merge([PHP_BINARY, CLI], $args);
        $procs[$i] = [proc_open($cmd, [1 => ['pipe', 'w'], 2 => ['pipe', 'w']], $pipes), $pipes];
    }
    $sorties = [];
    foreach ($procs as $i => [$p, $pipes]) {
        $sorties[$i] = json_decode(trim(stream_get_contents($pipes[1])), true);
        $err = stream_get_contents($pipes[2]);
        fclose($pipes[1]);
        fclose($pipes[2]);
        proc_close($p);
        if ($sorties[$i] === null) {
            throw new RuntimeException('processus concurrent illisible : ' . $err);
        }
    }
    return $sorties;
}

function test(string $nom, callable $f): void
{
    global $tests, $echecs;
    $tests++;
    $d = environnement();
    try {
        $f($d);
        echo "ok   {$nom}\n";
    } catch (Throwable $e) {
        $echecs[] = $nom;
        echo "ECHEC {$nom}\n      " . get_class($e) . ': ' . $e->getMessage() . "\n";
    } finally {
        reprisesTestNettoyer($d);
        supprimer($d);
    }
}

// ---------------------------------------------------------------- Dépôt

test('dépôt nominal : reçu attestant hash, taille et relecture', function (string $d): void {
    $octets = contenu(1);
    $depot = reprisesTestDepot($d);
    $recu = $depot->deposer(demandeDepot($octets), flux($octets));
    egal(true, $recu['lectureVerifiee'], 'lecture attestée');
    egal(hash('sha256', $octets), $recu['sha256'], 'sha256');
    egal(strlen($octets), $recu['taille'], 'taille');
    egal('rdv1:sha256:' . hash('sha256', $octets), $recu['referenceDurable'], 'référence opaque');
    egal('2025-12-16T00:00:00.123Z', $recu['verifieUtc'], 'horodatage UTC milliseconde');
    egal($recu, $depot->lireRecu($recu['cleDepot']), 'reçu relu');
    egal($octets, file_get_contents($depot->cheminObjet($recu['sha256'])), 'objet durable');
    egal([], glob($d . '/durable/tmp/*'), 'aucun temporaire résiduel');
    $etapes = $depot->lireEtapes($recu['sha256']);
    egal(['en_attente', 'en_attente', 'en_attente'], [$etapes['aptitude']['etat'], $etapes['filigrane']['etat'],
        $etapes['vignette']['etat']], 'aptitude/filigrane/vignette distincts du dépôt');
});

test('dépôt rejoué (ACK perdu) : reçu initial, flux non relu', function (string $d): void {
    $octets = contenu(2);
    $depot = reprisesTestDepot($d);
    $premier = $depot->deposer(demandeDepot($octets), flux($octets));
    avancer($d, 60);
    egal($premier, $depot->lireRecu($premier['cleDepot']), 'lecture du reçu après ACK perdu');
    egal($premier, reprisesTestDepot($d)->deposer(demandeDepot($octets), flux('flux ignoré')), 'reçu initial');
    egal(null, $depot->lireRecu('depot:inconnu'), 'clé inconnue : aucun effet');
});

test('dépôt : même clé, autre contenu = conflit ; contenu non conforme refusé sans trace', function (string $d): void {
    $octets = contenu(3);
    $depot = reprisesTestDepot($d);
    $depot->deposer(demandeDepot($octets), flux($octets));
    $autre = contenu(4);
    attendreErreur('conflit_depot', fn() => $depot->deposer(demandeDepot($autre), flux($autre)));
    $faux = demandeDepot($autre, ['cleDepot' => 'depot:faux', 'sha256' => str_repeat('a', 64)]);
    attendreErreur('contenu_non_conforme', fn() => $depot->deposer($faux, flux($autre)), false);
    $long = demandeDepot($autre, ['cleDepot' => 'depot:long', 'taille' => 10]);
    attendreErreur('contenu_non_conforme', fn() => $depot->deposer($long, flux($autre)));
    $court = demandeDepot($autre, ['cleDepot' => 'depot:court', 'taille' => strlen($autre) + 5]);
    attendreErreur('contenu_non_conforme', fn() => $depot->deposer($court, flux($autre)), true);
    $borne = reprisesTestDepot($d, ['tailleMax' => 1000]);
    attendreErreur('taille_excessive', fn() => $borne->deposer(demandeDepot($autre, ['cleDepot' => 'depot:gros']),
        flux($autre)));
    egal([], glob($d . '/durable/tmp/*'), 'temporaires supprimés');
    egal(null, $depot->lireRecu('depot:faux'), 'aucun reçu pour un refus');
    verifier(!is_file($depot->cheminObjet(hash('sha256', $autre))), 'aucun objet visible');
    attendreErreur('demande_invalide', fn() => $depot->deposer(demandeDepot($autre, ['revisionRendu' => 0]),
        flux($autre)));
});

test('dépôt : crash après objet visible puis avant reçu, reprise sans doublon', function (string $d): void {
    $octets = contenu(5);
    foreach (['depot_apres_objet', 'depot_avant_recu'] as $point) {
        crashAu($d, $point);
        $cle = 'depot:' . $point;
        attendreCrash($point, fn() => reprisesTestDepot($d)->deposer(demandeDepot($octets, ['cleDepot' => $cle]),
            flux($octets)));
        egal(null, reprisesTestDepot($d)->lireRecu($cle), 'aucun reçu après crash : effet incertain');
        $recu = reprisesTestDepot($d)->deposer(demandeDepot($octets, ['cleDepot' => $cle]), flux($octets));
        egal(true, $recu['lectureVerifiee'], 'reprise après ' . $point);
    }
    egal(1, count(glob($d . '/durable/objets/*/*.mp4')), 'un seul objet');
});

test('dépôt : temporaire orphelin purgé après TTL', function (string $d): void {
    $depot = reprisesTestDepot($d, ['ttlTemporairesSecondes' => 60]);
    $orphelin = $d . '/durable/tmp/orphelin.part';
    file_put_contents($orphelin, 'x');
    touch($orphelin, (int)reprisesTestHorloge($d)() - 120);
    $recent = $d . '/durable/tmp/recent.part';
    file_put_contents($recent, 'x');
    touch($recent, (int)reprisesTestHorloge($d)());
    egal(1, $depot->purgerTemporaires(), 'un temporaire purgé');
    verifier(!is_file($orphelin) && is_file($recent), 'seul l\'orphelin expiré est supprimé');
});

test('dépôt : reçu illisible signalé, préservé puis réparé après revérification', function (string $d): void {
    $octets = contenu(6);
    $depot = reprisesTestDepot($d);
    $recu = $depot->deposer(demandeDepot($octets), flux($octets));
    $chemin = $d . '/durable/recus/depot/' . hash('sha256', $recu['cleDepot']) . '.json';
    file_put_contents($chemin, substr((string)file_get_contents($chemin), 0, 40));
    attendreErreur('recu_illisible', fn() => $depot->lireRecu($recu['cleDepot']));
    $repare = $depot->deposer(demandeDepot($octets), flux('non relu : objet intact'));
    egal($recu['sha256'], $repare['sha256'], 'reçu réparé');
    egal(1, count(glob($d . '/durable/recus/depot/*.illisible-*.json')), 'reçu illisible préservé');
});

test('dépôt concurrent même clé : un objet, reçus identiques', function (string $d): void {
    $octets = contenu(7, 2_000_000);
    file_put_contents($d . '/clip.mp4', $octets);
    file_put_contents($d . '/demande.json', reprisesJson(demandeDepot($octets) + ['fichier' => $d . '/clip.mp4']));
    $sorties = concurrents(array_fill(0, 6, ['depot', $d, $d . '/demande.json']));
    $recus = array_unique(array_map(fn($s) => reprisesJson($s), $sorties));
    egal(1, count($recus), 'reçus identiques : ' . implode(' | ', $recus));
    egal(true, $sorties[0]['ok'], 'dépôt réussi');
    egal(1, count(glob($d . '/durable/objets/*/*.mp4')), 'un seul objet');
});

test('indépendance des segments : copie réelle, lecture après suppression de la source', function (string $d): void {
    $segments = $d . '/mediamtx/segments';
    mkdir($segments, 0777, true);
    $octets = contenu(8);
    file_put_contents($segments . '/clip.mp4', $octets);
    $depot = reprisesTestDepot($d);
    $h = fopen($segments . '/clip.mp4', 'rb');
    $recu = $depot->deposer(demandeDepot($octets), $h);
    fclose($h);
    $objet = $depot->cheminObjet($recu['sha256']);
    verifier(fileinode($objet) !== fileinode($segments . '/clip.mp4'), 'objet distinct (aucun lien)');
    egal(1, stat($objet)['nlink'], 'aucun lien physique');
    supprimer($d . '/mediamtx');
    egal(['sha256' => $recu['sha256'], 'taille' => $recu['taille']], reprisesRelire($objet), 'objet relu intact');
    egal($recu, $depot->verifierRecu(recuPresente($recu)), 'reçu toujours vérifiable');
});

// ---------------------------------------------------------------- Publication

test('publication nominale : Video historique, fichier lookatthis, reçu vérifié', function (string $d): void {
    $octets = contenu(10);
    $depot = deposerApte($d, $octets);
    $pub = reprisesTestPublication($d);
    $recu = $pub->publier(demandePublication($depot));
    egal('publie', $recu['etat'], 'état');
    egal(['instance' => 'legacy-local', 'table' => 'Video', 'id' => '1'], $recu['mediaNatif'], 'média natif');
    $nom = 'reprise_3f2a9c1e4b7d4e219a550c6d8e1f2a3b_r1.mp4';
    egal($nom, $recu['fichier']['nomFichier'], 'nom déterministe');
    egal($octets, file_get_contents($d . '/lookatthis/' . $nom), 'fichier public');
    $v = videos($d);
    egal(1, count($v), 'une ligne Video');
    egal([$nom, '10', '2', 1765800123000, 0, 500, 'syncstats.ca'], [$v[0]['nomFichier'], $v[0]['nomMatch'],
        (string)$v[0]['camId'], $v[0]['chrono'], $v[0]['type'], $v[0]['reference'], $v[0]['emplacement']],
        'références TableEvenement0/match_id/caméra/emplacement');
    egal("{$nom} " . hash('sha256', $octets) . "\n", file_get_contents($d . '/derives.log'), 'dérivés demandés');
    egal(['filigrane', 'vignette'], $recu['derivesAttendus'], 'dérivés attendus');
    egal('reussi', $recu['etapes']['aptitude']['etat'], 'aptitude au moment de la publication');
    egal('en_attente', $recu['etapes']['filigrane']['etat'], 'filigrane distinct');

    // Consultation historique inchangée (getEvenementsAvecVideos / lecture sportive).
    $legacy = reprisesTestLegacy($d);
    $lignes = $legacy->lire('SELECT V.nomFichier, V.emplacement FROM Video V WHERE V.type = 0 AND'
        . ' (V.nomMatch = ? OR V.nomMatch = ?) AND V.reference IN (SELECT E.event_id FROM TableEvenement0 E'
        . ' WHERE E.match_event_id = ?)', ['10', '1765800000010', '1765800000010']);
    egal($recu['fichier']['url'], evAvVideosConstruireUrl($lignes[0]['emplacement'], $lignes[0]['nomFichier']),
        'URL historique identique au reçu');
});

test('publication Clips : Video.type 5, reference clipId', function (string $d): void {
    $depot = deposerApte($d, contenu(11));
    $recu = reprisesTestPublication($d)->publier(demandePublication($depot, ['evenementNatif' =>
        ['instance' => 'legacy-local', 'table' => 'Clips', 'id' => '77']]));
    $v = videos($d);
    egal([5, 77], [$v[0]['type'], $v[0]['reference']], 'type/reference Clips');
    egal('publie', $recu['etat'], 'état');
});

test('publication : ACK perdu, lecture du reçu et rejeu sans doublon ; conflit de clé', function (string $d): void {
    $depot = deposerApte($d, contenu(12));
    $pub = reprisesTestPublication($d);
    egal(null, $pub->lireRecu('pub:' . CLIP . ':f1:r1'), 'aucun reçu avant publication');
    $recu = $pub->publier(demandePublication($depot));
    avancer($d, 30);
    egal($recu, reprisesTestPublication($d)->lireRecu($recu['clePublication']), 'reçu relu après ACK perdu');
    egal($recu, reprisesTestPublication($d)->publier(demandePublication($depot)), 'rejeu : reçu initial');
    egal(1, count(videos($d)), 'aucun doublon Video');
    attendreErreur('conflit_publication', fn() => $pub->publier(demandePublication($depot, ['chronoUnixMs' => 1])));
});

test('publication : refus des révisions inférieures et opérations implicites', function (string $d): void {
    $d1 = deposerApte($d, contenu(13));
    $d2 = deposerApte($d, contenu(14), ['cleDepot' => 'depot:r2', 'revisionRendu' => 2]);
    $pub = reprisesTestPublication($d);
    $p2 = $pub->publier(demandePublication($d2, ['clePublication' => 'pub:f2', 'revisionFait' => 2,
        'revisionRendu' => 2]));
    egal('publie', $p2['etat'], 'révision 2 publiée');
    $refus = $pub->publier(demandePublication($d1, ['clePublication' => 'pub:f1-tardif', 'operation' => 'remplacement',
        'clePublicationPrecedente' => 'pub:f2']));
    egal(['refuse', 'revision_inferieure'], [$refus['etat'], $refus['motif']], 'révision inférieure refusée');
    egal($refus, $pub->lireRecu('pub:f1-tardif'), 'refus stable et récupérable');
    $implicite = $pub->publier(demandePublication($d2, ['clePublication' => 'pub:f3', 'revisionFait' => 3,
        'revisionRendu' => 2]));
    egal('remplacement_requis', $implicite['motif'], 'publication sur un Clip publié refusée');
    $mauvaise = $pub->publier(demandePublication($d2, ['clePublication' => 'pub:f3b', 'revisionFait' => 3,
        'revisionRendu' => 2, 'operation' => 'remplacement', 'clePublicationPrecedente' => 'pub:autre']));
    egal('precedente_incorrecte', $mauvaise['motif'], 'précédente explicite exigée');
    egal(1, count(videos($d)), 'Video inchangée');
    egal('pub:f2', $pub->lireEtatClip(CLIP)['clePublication'], 'état courant inchangé');
    attendreErreur('instance_incorrecte', fn() => $pub->publier(demandePublication($d2, ['clePublication' => 'x',
        'matchNatif' => ['instance' => 'autre', 'table' => 'TableMatch', 'id' => '10']])));
});

test('correction après publication : remplacement explicite, même videoId, ancien reçu préservé', function (string $d): void {
    $d1 = deposerApte($d, contenu(15));
    $d2 = deposerApte($d, contenu(16), ['cleDepot' => 'depot:r2', 'revisionRendu' => 2]);
    $pub = reprisesTestPublication($d);
    $p1 = $pub->publier(demandePublication($d1));
    $p2 = $pub->publier(demandePublication($d2, ['clePublication' => 'pub:f2', 'revisionFait' => 2,
        'revisionRendu' => 2, 'operation' => 'remplacement', 'clePublicationPrecedente' => $p1['clePublication']]));
    egal('publie', $p2['etat'], 'remplacement publié');
    egal($p1['mediaNatif'], $p2['mediaNatif'], 'même videoId');
    $v = videos($d);
    egal(1, count($v), 'aucun doublon');
    egal($p2['fichier']['nomFichier'], $v[0]['nomFichier'], 'Video pointe le nouveau rendu');
    verifier(!is_file($d . '/lookatthis/' . $p1['fichier']['nomFichier']), 'ancien fichier public retiré');
    egal($p1, $pub->lireRecu($p1['clePublication']), 'ancien reçu préservé');
    verifier(is_file(reprisesTestDepot($d)->cheminObjet($p1['fichier']['sha256'])), 'ancien objet durable conservé');
});

test('retrait après publication : Video retirée, aucune résurrection', function (string $d): void {
    $d1 = deposerApte($d, contenu(17));
    $pub = reprisesTestPublication($d);
    $p1 = $pub->publier(demandePublication($d1));
    $r = $pub->publier(demandePublication(null, ['clePublication' => 'pub:retrait', 'revisionFait' => 2,
        'operation' => 'retrait', 'clePublicationPrecedente' => $p1['clePublication']]));
    egal(['retire', null], [$r['etat'], $r['mediaNatif']], 'retrait');
    egal(1, $r['videoRetire'], 'videoId retiré documenté');
    egal([], videos($d), 'Video supprimée des consultations historiques');
    verifier(!is_file($d . '/lookatthis/' . $p1['fichier']['nomFichier']), 'fichier public retiré');
    verifier(is_file(reprisesTestDepot($d)->cheminObjet($d1['sha256'])), 'objet durable conservé');
    $tardif = $pub->publier(demandePublication($d1, ['clePublication' => 'pub:rejeu-tardif']));
    egal('revision_inferieure', $tardif['motif'], 'publication tardive refusée');
    $memeRev = $pub->publier(demandePublication($d1, ['clePublication' => 'pub:meme', 'revisionFait' => 2,
        'revisionRendu' => 3]));
    egal('clip_retire', $memeRev['motif'], 'retrait levé seulement par révision supérieure');
    $d3 = deposerApte($d, contenu(18), ['cleDepot' => 'depot:r3', 'revisionRendu' => 3]);
    $p3 = $pub->publier(demandePublication($d3, ['clePublication' => 'pub:f3', 'revisionFait' => 3,
        'revisionRendu' => 3]));
    egal('publie', $p3['etat'], 'correction ultérieure explicite publiée');
    egal(1, count(videos($d)), 'une seule Video');
});

test('retrait avant publication : barrière contre une publication tardive', function (string $d): void {
    $d1 = deposerApte($d, contenu(19));
    $pub = reprisesTestPublication($d);
    $r = $pub->publier(demandePublication(null, ['clePublication' => 'pub:retrait', 'revisionFait' => 2,
        'operation' => 'retrait']));
    egal(['retire', null], [$r['etat'], $r['videoRetire']], 'retrait sans publication');
    egal('revision_inferieure', $pub->publier(demandePublication($d1))['motif'], 'révision 1 refusée');
    egal([], videos($d), 'rien publié');
    verifier(!is_file($d . '/lookatthis/reprise_3f2a9c1e4b7d4e219a550c6d8e1f2a3b_r1.mp4'), 'rien de visible');
});

test('crash après visibilité, après insertion Video et avant commit : reprise sans doublon', function (string $d): void {
    $d1 = deposerApte($d, contenu(20));
    foreach (['publication_apres_visibilite', 'publication_apres_video', 'publication_avant_commit'] as $point) {
        crashAu($d, $point);
        attendreCrash($point, fn() => reprisesTestPublication($d)->publier(demandePublication($d1)));
        egal(null, reprisesTestPublication($d)->lireRecu('pub:' . CLIP . ':f1:r1'), 'aucun reçu : effet incertain');
    }
    egal(1, count(videos($d)), 'Video MyISAM survivante unique');
    $recu = reprisesTestPublication($d)->publier(demandePublication($d1));
    egal(['publie', '1'], [$recu['etat'], $recu['mediaNatif']['id']], 'reprise : même videoId');
    egal(1, count(videos($d)), 'aucun doublon');
    egal(0, count(glob($d . '/lookatthis/.*.tmp')), 'aucun temporaire public');
});

test('crash pendant un retrait après suppression Video : reprise idempotente', function (string $d): void {
    $d1 = deposerApte($d, contenu(21));
    $p1 = reprisesTestPublication($d)->publier(demandePublication($d1));
    $retrait = demandePublication(null, ['clePublication' => 'pub:retrait', 'revisionFait' => 2,
        'operation' => 'retrait', 'clePublicationPrecedente' => $p1['clePublication']]);
    crashAu($d, 'retrait_apres_video');
    attendreCrash('retrait_apres_video', fn() => reprisesTestPublication($d)->publier($retrait));
    egal('publie', reprisesTestPublication($d)->lireEtatClip(CLIP)['etat'], 'état non validé');
    egal('retire', reprisesTestPublication($d)->publier($retrait)['etat'], 'retrait repris');
    egal([], videos($d), 'Video absente');
});

test('reçu de publication illisible : signalé, original préservé, reconstruit sans effet', function (string $d): void {
    $d1 = deposerApte($d, contenu(22));
    $pub = reprisesTestPublication($d);
    $recu = $pub->publier(demandePublication($d1));
    $sql = reprisesTestReprisesSql($d);
    $sql->executer('UPDATE RepriseLegacyRecu SET recuJson = ? WHERE clePublication = ?', ['{"tronq', $recu['clePublication']]);
    attendreErreur('recu_illisible', fn() => $pub->lireRecu($recu['clePublication']));
    $reconstruit = $pub->publier(demandePublication($d1));
    egal([true, 'publie', $recu['mediaNatif']], [$reconstruit['reconstruit'], $reconstruit['etat'],
        $reconstruit['mediaNatif']], 'reconstruction depuis les colonnes d\'autorité');
    egal('{"tronq', $sql->lire('SELECT recuIllisibleJson FROM RepriseLegacyRecu')[0]['recuIllisibleJson'], 'original');
    egal($reconstruit, $pub->lireRecu($recu['clePublication']), 'reçu de nouveau lisible');
    egal(1, count(videos($d)), 'aucun effet rejoué');
});

test('dérivé en attente : publication valide, filigrane suivi séparément', function (string $d): void {
    $d1 = deposerApte($d, contenu(23));
    $pub = reprisesTestPublication($d, ['demandeDerives' => static function (): void {
        throw new RuntimeException('file de filigrane indisponible');
    }]);
    $recu = $pub->publier(demandePublication($d1));
    egal('publie', $recu['etat'], 'publication non bloquée');
    egal('en_attente', $pub->lireEtatClip(CLIP)['etapes']['filigrane']['etat'], 'filigrane en attente');
    reprisesTestDepot($d)->enregistrerEtape($d1['sha256'], 'filigrane', 'reussi');
    reprisesTestDepot($d)->enregistrerEtape($d1['sha256'], 'vignette', 'echec', 'ffmpeg absent');
    $etapes = $pub->lireEtatClip(CLIP)['etapes'];
    egal(['reussi', 'echec'], [$etapes['filigrane']['etat'], $etapes['vignette']['etat']], 'étapes vivantes');
    egal($recu, $pub->lireRecu($recu['clePublication']), 'reçu de publication inchangé');
});

test('aptitude, dépôt et références vérifiés avant tout effet', function (string $d): void {
    $octets = contenu(24);
    $depot = reprisesTestDepot($d);
    $recuDepot = $depot->deposer(demandeDepot($octets), flux($octets));
    $pub = reprisesTestPublication($d);
    attendreErreur('aptitude_non_verifiee', fn() => $pub->publier(demandePublication($recuDepot)), true);
    $depot->enregistrerEtape($recuDepot['sha256'], 'aptitude', 'echec', 'moov absent');
    attendreErreur('fichier_inapte_lecture', fn() => $pub->publier(demandePublication($recuDepot)), false);
    $depot->enregistrerEtape($recuDepot['sha256'], 'aptitude', 'reussi');
    $faux = demandePublication($recuDepot);
    $faux['depot']['sha256'] = str_repeat('b', 64);
    attendreErreur('depot_non_verifie', fn() => $pub->publier($faux));
    attendreErreur('reference_native_incoherente', fn() => $pub->publier(demandePublication($recuDepot,
        ['evenementNatif' => ['instance' => 'legacy-local', 'table' => 'TableEvenement0', 'id' => '600']])));
    attendreErreur('reference_native_introuvable', fn() => $pub->publier(demandePublication($recuDepot,
        ['evenementNatif' => ['instance' => 'legacy-local', 'table' => 'Clips', 'id' => '999']])), true);
    file_put_contents($depot->cheminObjet($recuDepot['sha256']), 'altéré');
    attendreErreur('objet_durable_altere', fn() => $pub->publier(demandePublication($recuDepot)));
    egal(null, $pub->lireRecu('pub:' . CLIP . ':f1:r1'), 'aucun reçu pour une erreur transitoire');
    egal([], videos($d), 'aucune Video');
    egal([], glob($d . '/lookatthis/*'), 'aucun fichier public');
});

test('publication concurrente : clé unique, une seule Video, reçus identiques', function (string $d): void {
    $d1 = deposerApte($d, contenu(25));
    $d2 = deposerApte($d, contenu(26), ['cleDepot' => 'depot:r2', 'revisionRendu' => 2]);
    file_put_contents($d . '/meme.json', reprisesJson(demandePublication($d1)));
    file_put_contents($d . '/autre.json', reprisesJson(demandePublication($d2, ['clePublication' => 'pub:concurrente',
        'revisionRendu' => 2])));
    $cmds = [];
    for ($i = 0; $i < 8; $i++) {
        $cmds[] = ['publier', $d, $d . ($i % 2 === 0 ? '/meme.json' : '/autre.json')];
    }
    $sorties = concurrents($cmds);
    $meme = array_values(array_unique(array_map(fn($s) => reprisesJson($s), array_filter($sorties,
        fn($k) => $k % 2 === 0, ARRAY_FILTER_USE_KEY))));
    egal(1, count($meme), 'reçus identiques pour la même clé');
    $autre = array_values(array_unique(array_map(fn($s) => reprisesJson($s), array_filter($sorties,
        fn($k) => $k % 2 === 1, ARRAY_FILTER_USE_KEY))));
    egal(1, count($autre), 'reçus identiques pour l\'autre clé');
    $etats = [$sorties[0]['recu']['etat'] . '/' . ($sorties[0]['recu']['motif'] ?? ''),
        $sorties[1]['recu']['etat'] . '/' . ($sorties[1]['recu']['motif'] ?? '')];
    sort($etats);
    // « meme » d'abord : l'autre publication exige un remplacement ; « autre » (rendu 2) d'abord :
    // le rendu 1 est une révision inférieure. Jamais deux publications initiales.
    verifier(in_array($etats, [['publie/', 'refuse/remplacement_requis'], ['publie/', 'refuse/revision_inferieure']],
        true),
        'une seule publication initiale : ' . implode(', ', $etats));
    egal(1, count(videos($d)), 'une seule Video');
});

// ---------------------------------------------------------------- Contrat exécutable

test('fixture contrat-v1 : reçus octet pour octet', function (string $d): void {
    $octets = contenu(42, 4096);
    $depot = reprisesTestDepot($d);
    $scenario = [];
    $demandeD = demandeDepot($octets);
    $recuD = $depot->deposer($demandeD, flux($octets));
    $depot->enregistrerEtape($recuD['sha256'], 'aptitude', 'reussi');
    $scenario[] = ['port' => 'IStockageDurableReprises.DeposerAsync', 'demande' => $demandeD, 'recu' => $recuD];
    $pub = reprisesTestPublication($d);
    $etapes = [
        demandePublication($recuD),
        demandePublication($recuD, ['clePublication' => 'pub:tardive', 'revisionFait' => 1, 'revisionRendu' => 1,
            'operation' => 'remplacement', 'clePublicationPrecedente' => 'pub:' . CLIP . ':f1:r1']),
        demandePublication(null, ['clePublication' => 'pub:' . CLIP . ':f2:retrait', 'revisionFait' => 2,
            'operation' => 'retrait', 'clePublicationPrecedente' => 'pub:' . CLIP . ':f1:r1']),
    ];
    foreach ($etapes as $demande) {
        $scenario[] = ['port' => 'IPublicationReprises.PublierAsync', 'demande' => $demande,
            'recu' => $pub->publier($demande)];
    }
    $obtenu = json_encode(['contrat' => 'reprises-destinataire-v1', 'contenu' => ['graine' => 42, 'taille' => 4096],
        'scenario' => $scenario], JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES) . "\n";
    if (getenv('REPRISES_ECRIRE_FIXTURE') === '1') {
        file_put_contents(FIXTURE, $obtenu);
    }
    egal((string)@file_get_contents(FIXTURE), $obtenu, 'fixture contrat-v1 (REPRISES_ECRIRE_FIXTURE=1 pour régénérer)');
});

echo "\n{$tests} tests, " . count($echecs) . " échec(s)\n";
exit($echecs === [] ? 0 : 1);
