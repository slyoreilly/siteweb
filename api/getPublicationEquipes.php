<?php
declare(strict_types=1);
require_once __DIR__ . '/lib/publication_lecture.php';
require_once __DIR__ . '/lib/publication_verification.php';
try {
    $conn = publicationConnexion();
    $ligueId = publicationEntier('ligueId');
    $saisonId = publicationEntier('saisonId', true);
    [$debut, $fin] = publicationPeriode($conn, $ligueId, $saisonId);
    $mode = $_GET['mode'] ?? 'saison';
    if (!in_array($mode, ['saison', 'historique'], true)) publicationRepondre(400, ['etat'=>'mode_invalide']);
    if ($mode === 'historique') {
        if ($saisonId === null) publicationRepondre(400, ['etat'=>'saison_requise']);
        $page = publicationEntier('page', true) ?? 1;
        $taille = publicationEntier('taillePage', true) ?? 10;
        $recherche = $_GET['recherche'] ?? '';
        if ($taille > 100 || !is_string($recherche) || strlen($recherche) > 200)
            publicationRepondre(400, ['etat'=>'pagination_ou_recherche_invalide']);
        // LOCATE traite %, _ et les apostrophes comme du texte, sans SQL dynamique.
        $filtre = ' FROM TableEquipe te WHERE LOCATE(?, te.nom_equipe) > 0 AND EXISTS
            (SELECT 1 FROM abonEquipeLigue ael WHERE ael.equipeId=te.equipe_id
             AND ael.ligueId=? AND ael.permission >= 0 AND ael.permission < 31
             AND ael.debutAbon IS NOT NULL AND ael.finAbon IS NOT NULL
             AND ael.debutAbon > 0 AND ael.debutAbon <= ael.finAbon)';
        $total = (int)publicationLire($conn, 'SELECT COUNT(*) AS total' . $filtre, 'si', [$recherche, $ligueId])[0]['total'];
        $destinations = publicationLire($conn, 'SELECT te.equipe_id AS id, te.nom_equipe AS nom' . $filtre
            . ' ORDER BY te.nom_equipe, te.equipe_id LIMIT ? OFFSET ?', 'siii',
            [$recherche, $ligueId, $taille, ($page - 1) * $taille]);
        $equipes = [];
        foreach ($destinations as $destination) {
            // Inclure aussi les permissions non admissibles pour diagnostiquer les collisions.
            $abonnements = publicationLire($conn, 'SELECT permission, debutAbon AS debut, finAbon AS fin
                FROM abonEquipeLigue WHERE equipeId=? AND ligueId=? ORDER BY debutAbon, finAbon, abonEqLig',
                'ii', [(int)$destination['id'], $ligueId]);
            $decision = publicationDecisionEquipeLigue($abonnements, ['debut'=>$debut, 'fin'=>$fin]);
            $couverte = false;
            foreach ($abonnements as $a) {
                if ($a['permission'] !== null && $a['permission'] >= 0 && $a['permission'] < 31
                    && publicationDatesExploitables($a)
                    && publicationDateAbonnement($a['debut']) <= publicationDateAbonnement($debut)
                    && publicationDateAbonnement($a['fin']) >= publicationDateAbonnement($fin)) $couverte = true;
            }
            $equipes[] = ['id'=>(int)$destination['id'], 'nom'=>$destination['nom'], 'ligueId'=>$ligueId,
                'saisonId'=>$saisonId, 'participationHistorique'=>true, 'saisonCouverte'=>$couverte,
                'abonnements'=>$abonnements, 'abonnementEquipeLigue'=>$decision];
        }
        $conn->rollback();
        publicationRepondre(200, ['version'=>'equipes-historiques-v1', 'equipes'=>$equipes,
            'page'=>$page, 'taillePage'=>$taille, 'total'=>$total,
            'aSuivante'=>$page * $taille < $total, 'listeExhaustive'=>$page === 1 && $total <= $taille,
            'ecrituresAutorisees'=>false]);
    }
    $lignes = publicationLire($conn, 'SELECT te.equipe_id AS id, te.nom_equipe AS nom,
        ael.debutAbon, ael.finAbon FROM TableEquipe te
        JOIN abonEquipeLigue ael ON ael.equipeId = te.equipe_id
        WHERE ael.ligueId = ? AND ael.permission < 31
        AND ael.debutAbon <= ? AND ael.finAbon >= ?
        ORDER BY te.nom_equipe, te.equipe_id, ael.debutAbon', 'iss', [$ligueId, $fin, $debut]);
    $equipes = [];
    foreach ($lignes as $ligne) {
        $id = (int)$ligne['id'];
        if (!isset($equipes[$id])) $equipes[$id] = ['id' => $id, 'nom' => $ligne['nom'],
            'ligueId' => $ligueId, 'saisonId' => $saisonId, 'abonnements' => []];
        $equipes[$id]['abonnements'][] = ['debut' => $ligne['debutAbon'], 'fin' => $ligne['finAbon']];
    }
    publicationRepondre(200, array_values($equipes));
} catch (Throwable $erreur) { publicationErreur($erreur); }
