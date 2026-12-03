<?php
// Lecture réservée à la fenêtre de gestion : aucune correction des abonnements.
header('Content-Type: application/json; charset=utf-8');
$ligueId = $_POST['ligueId'] ?? '';
$saisonId = $_POST['saisonId'] ?? '';
if (!is_scalar($ligueId) || !is_scalar($saisonId)
    || !preg_match('/^[1-9][0-9]*$/D', (string)$ligueId)
    || !preg_match('/^[1-9][0-9]*$/D', (string)$saisonId)) {
    http_response_code(400);
    echo json_encode(array('erreur' => 'Ligue ou saison invalide.'));
    exit;
}
require '../scriptsphp/defenvvar.php';

// Même rattachement temporel que infoLigue2JSON, sans exclure les expirés.
// NOW() conserve l'horloge et le fuseau de la base, sans conversion côté navigateur.
$sql = "SELECT a.abonEqLig, a.equipeId, e.nom_equipe AS nom,
               a.permission, a.debutAbon, a.finAbon,
               (a.finAbon < NOW()) AS expire,
               (a.permission < 31 AND a.debutAbon <= NOW()
                AND a.finAbon >= NOW()) AS valide
        FROM TableSaison s
        JOIN abonEquipeLigue a ON a.ligueId = s.ligueRef
        LEFT JOIN TableEquipe e ON e.equipe_id = a.equipeId
        WHERE s.ligueRef = ? AND s.saisonId = ?
          AND a.finAbon >= s.premierMatch AND a.debutAbon <= s.dernierMatch
        ORDER BY e.nom_equipe, a.equipeId, a.finAbon, a.abonEqLig";
$requete = mysqli_prepare($conn, $sql);
if (!$requete) {
    http_response_code(500);
    echo json_encode(array('erreur' => 'Lecture des abonnements impossible.'));
    exit;
}
mysqli_stmt_bind_param($requete, 'ss', $ligueId, $saisonId);
if (!mysqli_stmt_execute($requete)) {
    http_response_code(500);
    echo json_encode(array('erreur' => 'Lecture des abonnements impossible.'));
    exit;
}
$resultat = mysqli_stmt_get_result($requete);
$abonnements = array();
while ($ligne = mysqli_fetch_assoc($resultat)) {
    $abonnements[] = $ligne;
}
mysqli_stmt_close($requete);
echo json_encode($abonnements);
