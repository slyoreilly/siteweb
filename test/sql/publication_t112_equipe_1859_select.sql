-- T112 — Diagnostic LECTURE SEULE de l'équipe Legacy 1859 (Tornades - BTA)
-- sur la ligue « Tournoi PeeWee-Bantam de Villeray », saison 669.
--
-- À exécuter PAR LE PROPRIÉTAIRE SQL sur la destination connue.
-- Ne PAS exécuter en production. Aucune mutation : requêtes SELECT uniquement.
-- Objectif : identifier précisément la (ou les) ligne(s) abonEquipeLigue de
-- l'équipe 1859 qui rend(ent) la décision PERIODE_EQUIPE_INEXPLOITABLE, et
-- reproduire en SQL les prédicats exacts du moteur
-- (publicationDatesExploitables + admissibilité + intersections).

-- 0) Contexte serveur (fuseaux : les DATETIME Legacy sont sans fuseau).
SELECT DATABASE() AS baseCourante, VERSION() AS versionServeur,
       @@session.time_zone AS fuseauSession, @@system_time_zone AS fuseauSysteme;

-- 1) Résoudre la ligue et les bornes de la saison 669.
--    premierMatch = début conventionnel de l'abonnement ; dernierMatch = fin de saison.
SELECT saisonId, ligueRef AS ligueId, premierMatch AS saisonDebut, dernierMatch AS saisonFin
FROM TableSaison
WHERE saisonId = 669;

-- 2) Confirmer l'identité de l'équipe 1859 (une seule ligne attendue).
SELECT equipe_id, nom_equipe, ligue_equipe_ref, equipeActive
FROM TableEquipe
WHERE equipe_id = 1859;

-- 3) Cœur du diagnostic : TOUTES les associations de l'équipe 1859 à CETTE ligue,
--    avec permission, période, et les drapeaux reproduisant le moteur.
--    Renseigner @ligue, @sdeb, @sfin d'après la requête (1).
SET @ligue := (SELECT ligueRef   FROM TableSaison WHERE saisonId = 669);
SET @sdeb  := (SELECT premierMatch FROM TableSaison WHERE saisonId = 669);
SET @sfin  := (SELECT dernierMatch FROM TableSaison WHERE saisonId = 669);
SET @fin2050 := '2050-01-01 00:00:00';  -- PUBLICATION_FIN_EQUIPE_LIGUE

SELECT
    ael.abonEqLig,
    ael.equipeId,
    ael.ligueId,
    ael.permission,
    ael.debutAbon,
    ael.finAbon,
    -- admissible = permission non nulle ET 0 <= permission < 31
    (ael.permission IS NOT NULL AND ael.permission >= 0 AND ael.permission < 31) AS admissible,
    -- exploitable = bornes non nulles, non « zéro », et debut <= fin
    (ael.debutAbon IS NOT NULL AND ael.finAbon IS NOT NULL
        AND ael.debutAbon > 0 AND ael.finAbon > 0
        AND ael.debutAbon <= ael.finAbon) AS exploitable,
    -- intersecte la SAISON courante (ce qui ferait de la ligne un « compatible »)
    (ael.debutAbon IS NOT NULL AND ael.finAbon IS NOT NULL
        AND ael.debutAbon <= @sfin AND ael.finAbon >= @sdeb) AS intersecteSaison,
    -- intersecte la période de CRÉATION visée [saisonDebut .. 2050-01-01]
    -- (ce qui déclencherait COLLISION_PERIODES_EQUIPE sur une création)
    (ael.debutAbon IS NOT NULL AND ael.finAbon IS NOT NULL
        AND ael.debutAbon <= @fin2050 AND ael.finAbon >= @sdeb) AS intersecteCible2050,
    HEX(ael.syncCreationPublication) AS marqueurPublication
FROM abonEquipeLigue ael
WHERE ael.equipeId = 1859 AND ael.ligueId = @ligue
ORDER BY ael.debutAbon, ael.finAbon, ael.abonEqLig;

-- 4) Vue historique élargie : les associations de 1859 à TOUTES ligues,
--    pour situer la ligne fautive dans l'historique Legacy complet.
SELECT ael.abonEqLig, ael.equipeId, ael.ligueId, ael.permission,
       ael.debutAbon, ael.finAbon,
       (ael.debutAbon IS NULL OR ael.finAbon IS NULL
            OR NOT ael.debutAbon > 0 OR NOT ael.finAbon > 0
            OR ael.debutAbon > ael.finAbon) AS periodeInexploitable
FROM abonEquipeLigue ael
WHERE ael.equipeId = 1859
ORDER BY ael.ligueId, ael.debutAbon, ael.finAbon, ael.abonEqLig;

-- 5) Ciblage direct : la (ou les) ligne(s) exactement responsable(s) du refus
--    PERIODE_EQUIPE_INEXPLOITABLE sur la ligue visée.
SELECT ael.abonEqLig, ael.permission, ael.debutAbon, ael.finAbon,
       CASE
           WHEN ael.debutAbon IS NULL OR ael.finAbon IS NULL THEN 'BORNE_NULLE'
           WHEN NOT ael.debutAbon > 0 OR NOT ael.finAbon > 0   THEN 'DATE_ZERO'
           WHEN ael.debutAbon > ael.finAbon                    THEN 'PERIODE_INVERSEE'
           ELSE 'AUTRE'
       END AS causeInexploitable
FROM abonEquipeLigue ael
WHERE ael.equipeId = 1859 AND ael.ligueId = @ligue
  AND (ael.debutAbon IS NULL OR ael.finAbon IS NULL
       OR NOT ael.debutAbon > 0 OR NOT ael.finAbon > 0
       OR ael.debutAbon > ael.finAbon);

-- 6) Comparaison : équipes 2350 (COLLISION) et 2173 (création acceptée),
--    pour vérifier sur les mêmes colonnes que l'écart observé provient bien
--    de l'exploitabilité (1859) vs du chevauchement (2350) vs rien (2173).
SELECT ael.equipeId, ael.abonEqLig, ael.permission, ael.debutAbon, ael.finAbon,
       (ael.debutAbon IS NOT NULL AND ael.finAbon IS NOT NULL
            AND ael.debutAbon > 0 AND ael.finAbon > 0
            AND ael.debutAbon <= ael.finAbon) AS exploitable,
       (ael.debutAbon IS NOT NULL AND ael.finAbon IS NOT NULL
            AND ael.debutAbon <= @fin2050 AND ael.finAbon >= @sdeb) AS intersecteCible2050
FROM abonEquipeLigue ael
WHERE ael.equipeId IN (2350, 2173) AND ael.ligueId = @ligue
ORDER BY ael.equipeId, ael.debutAbon, ael.finAbon, ael.abonEqLig;
