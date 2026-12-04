<?php

declare(strict_types=1);

// Exécuter avec php -n : aucun pilote SQL, secret réel ou service requis.
require_once __DIR__ . '/../../api/lib/match_par_id.php';

function verifier($attendu, $obtenu): void
{
    if ($attendu !== $obtenu) {
        throw new RuntimeException('Attendu ' . json_encode($attendu) . ', obtenu ' . json_encode($obtenu));
    }
}

$ligne = ['match_id' => '24116', 'matchIdRef' => 'reference-mobile-distincte',
    'eq_dom' => '71', 'eq_vis' => '83', 'ligueRef' => '19', 'arenaId' => '6',
    'date' => '2026-12-02 19:50:00'];
$consulter = static function (int $id) use ($ligne): array {
    verifier(24116, $id);
    return $ligne;
};
verifier([200, ['etat' => 'match_trouve', 'match' => [
    'matchId' => 24116, 'matchIdRef' => 'reference-mobile-distincte',
    'equipeLocaleId' => 71, 'equipeVisiteuseId' => 83, 'ligueId' => 19,
    'surfaceId' => 6, 'datePrevueLocale' => '2026-12-02 19:50:00',
    'fuseauHoraire' => 'America/Toronto',
]]], reponseMatchParId(24116, $consulter));
verifier([404, ['etat' => 'match_inexistant', 'matchId' => 42]],
    reponseMatchParId(42, static function () { return null; }));
verifier([500, ['etat' => 'erreur_consultation']], reponseMatchParId(42, static function () {
    throw new RuntimeException('Panne SQL simulée');
}));

// Ne pas normaliser les valeurs historiques ni fabriquer un instant UTC.
foreach ([null, '0000-00-00 00:00:00', '2026-03-08 02:30:00', '2026-11-01 01:30:00'] as $date) {
    $incomplet = $ligne;
    $incomplet['arenaId'] = null;
    $incomplet['eq_dom'] = 0;
    $incomplet['date'] = $date;
    $reponse = reponseMatchParId(24116, static function () use ($incomplet) { return $incomplet; });
    verifier(null, $reponse[1]['match']['surfaceId']);
    verifier(0, $reponse[1]['match']['equipeLocaleId']);
    verifier($date, $reponse[1]['match']['datePrevueLocale']);
}

// Vraie route dans une copie jetable : le connecteur privé est remplacé.
$racine = dirname(__DIR__, 2);
$temporaire = sys_get_temp_dir() . '/match-par-id-' . bin2hex(random_bytes(8));
mkdir($temporaire . '/api/lib', 0700, true);
mkdir($temporaire . '/scriptsphp', 0700, true);
$fichiers = [
    'api/getMatchParId.php', 'api/lib/match_par_id.php', 'scriptsphp/chargeSecrets.php',
];
foreach ($fichiers as $fichier) {
    copy($racine . '/' . $fichier, $temporaire . '/' . $fichier);
}
file_put_contents($temporaire . '/scriptsphp/defenvvar.php', <<<'PHP'
<?php
// Double du pilote : vérifie les liaisons réelles de consulterMatchParId.
class mysqli {
    public function prepare($sql) {
        if ($sql !== REQUETE_MATCH_PAR_ID) throw new RuntimeException('SQL inattendu');
        return new class {
            private $id;
            private $colonnes;
            public function bind_param($types, &$id) {
                if ($types !== 'i' || !is_int($id)) throw new RuntimeException('Liaison invalide');
                $this->id = $id;
            }
            public function execute() {
                if ($this->id === 43) throw new RuntimeException('Panne SQL simulée');
            }
            public function bind_result(&...$colonnes) { $this->colonnes = &$colonnes; }
            public function fetch() {
                if ($this->id !== 24116) return null;
                $ligne = [24116, 'reference-mobile-distincte', 71, 83, 19, 6, '2026-12-02 19:50:00'];
                foreach ($ligne as $index => $valeur) $this->colonnes[$index] = $valeur;
                return true;
            }
            public function close() {}
        };
    }
}
$conn = new mysqli();
PHP
);
$cas = [
    ['POST', '', '', [], 405, 'methode_non_autorisee'],
    ['GET', '', '', [], 503, 'service_non_configure'],
    ['GET', '   ', '', [], 503, 'service_non_configure'],
    ['GET', 'fictif', '', [], 401, 'non_autorise'],
    ['GET', 'fictif', 'Bearer incorrect', [], 401, 'non_autorise'],
    ['GET', 'fictif', 'Basic fictif', [], 401, 'non_autorise'],
];
foreach ([[], ['matchId' => '0'], ['matchId' => '-1'], ['matchId' => '1.5'],
    ['matchId' => '1 OR 1=1'], ['matchId' => ['42']], ['matchId' => '2147483648']] as $parametres) {
    $cas[] = ['GET', 'fictif', 'Bearer fictif', $parametres, 400, 'match_id_invalide'];
}
// Le bon jeton atteint le connecteur simulé; jamais le connecteur du dépôt.
$cas[] = ['GET', 'fictif', 'Bearer fictif', ['matchId' => '43'], 500, 'erreur_consultation'];
$cas[] = ['GET', 'fictif', 'Bearer fictif', ['matchId' => '42'], 404, 'match_inexistant'];
$cas[] = ['GET', 'fictif', 'Bearer fictif', ['matchId' => '24116'], 200, 'match_trouve'];
try {
    foreach ($cas as [$methode, $secret, $autorisation, $parametres, $statut, $etat]) {
        foreach (['HTTP_AUTHORIZATION', 'REDIRECT_HTTP_AUTHORIZATION'] as $entete) {
            $code = 'putenv(' . var_export('LEGACY_MATCH_ACTIF_TOKEN=' . $secret, true) . ');'
                . 'define("MYSQLI_REPORT_ERROR",1); define("MYSQLI_REPORT_STRICT",2);'
                . 'function mysqli_report($mode) {}'
                . '$_SERVER=' . var_export(['REQUEST_METHOD' => $methode, $entete => $autorisation], true) . ';'
                . '$_GET=' . var_export($parametres, true) . ';'
                . 'ob_start(); require ' . var_export($temporaire . '/api/getMatchParId.php', true) . ';'
                . '$corps=ob_get_clean(); echo json_encode([http_response_code(),json_decode($corps,true)]);';
            $sortie = [];
            exec(escapeshellarg(PHP_BINARY) . ' -n -r ' . escapeshellarg($code), $sortie, $retour);
            verifier(0, $retour);
            $attendu = ['etat' => $etat];
            if ($statut === 404) $attendu['matchId'] = 42;
            if ($statut === 200) $attendu = reponseMatchParId(24116, $consulter)[1];
            verifier([$statut, $attendu], json_decode(implode("\n", $sortie), true));
        }
    }
} finally {
    foreach (array_merge($fichiers, ['scriptsphp/defenvvar.php']) as $fichier) {
        unlink($temporaire . '/' . $fichier);
    }
    rmdir($temporaire . '/api/lib');
    rmdir($temporaire . '/api');
    rmdir($temporaire . '/scriptsphp');
    rmdir($temporaire);
}
echo "Contrat et route match par ID : OK\n";
