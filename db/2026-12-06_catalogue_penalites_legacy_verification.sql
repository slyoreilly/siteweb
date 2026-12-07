-- Vérification autonome, sans modification des tables applicatives.
-- MySQL 5.7+ / MariaDB 10.2+. Base sélectionnée dans phpMyAdmin.
SET NAMES utf8mb4;
DROP TEMPORARY TABLE IF EXISTS tmp_catalogue_penalites_legacy;
CREATE TEMPORARY TABLE tmp_catalogue_penalites_legacy (
  Subcode INT NOT NULL PRIMARY KEY,
  Description VARCHAR(255) CHARACTER SET utf8mb4 COLLATE utf8mb4_bin NOT NULL
);
INSERT INTO tmp_catalogue_penalites_legacy (Subcode, Description) VALUES
(0, '{"fr":"Non-défini","en":"Undefined"}'),
(1, '{"fr":"Accrocher","en":"Hooking"}'),
(2, '{"fr":"Cingler","en":"Slashing"}'),
(3, '{"fr":"Conduite anti-sportive","en":"Unsportmanship misconduct"}'),
(4, '{"fr":"Donner de la bande","en":"Boarding"}'),
(5, '{"fr":"Obstruction","en":"Interference"}'),
(6, '{"fr":"Retarder le match","en":"Delay of the game"}'),
(7, '{"fr":"Retenu","en":"Holding"}'),
(8, '{"fr":"Rudesse","en":"Roughing"}'),
(9, '{"fr":"S''être battu","en":"Fighting"}'),
(10, '{"fr":"Trébucher","en":"Tripping"}'),
(11, '{"fr":"Assaut","en":"Assault"}'),
(12, '{"fr":"Bâton élevé","en":"High-sticking"}'),
(13, '{"fr":"Coup de coude","en":"Elbowing"}'),
(14, '{"fr":"Cracher","en":"Spitting"}'),
(15, '{"fr":"Darder","en":"Spearing"}'),
(16, '{"fr":"Donner du genou","en":"Kneeing"}'),
(17, '{"fr":"Double-échec","en":"Cross-checking"}'),
(18, '{"fr":"Instigateur","en":"Start a fight"}'),
(19, '{"fr":"Mise en échec","en":"Body checking"}'),
(20, '{"fr":"Pousser un joueur","en":"Pushing"}'),
(21, '{"fr":"Six pouces","en":"Six pouces"}'),
(22, '{"fr":"Tentative de blessure","en":"Hurting attempt"}'),
(23, '{"fr":"Alignement en retard","en":"Delay rosters"}'),
(24, '{"fr":"Balle extérieure","en":"Ball outside"}'),
(25, '{"fr":"Bâton brisé","en":"Broken stick"}'),
(26, '{"fr":"Bâton haut (sans contact)","en":"Non-contact high-stick"}'),
(27, '{"fr":"Changement illégal","en":"Illegal changes"}'),
(28, '{"fr":"Chute obstrusive","en":"Interference fall"}'),
(29, '{"fr":"Geler la balle","en":"Ball freezing"}'),
(30, '{"fr":"Lancer le bâton","en":"Throw stick"}'),
(31, '{"fr":"Pied sur la balle","en":"Pied sur la balle"}'),
(32, '{"fr":"Quitter banc des punitions","en":"Leave penalty box"}'),
(33, '{"fr":"Pénalité majeure","en":"Major Penalty"}'),
(34, '{"fr":"Grossière inconduite","en":"Grossière inconduite"}'),
(35, '{"fr":"Pénalité de match","en":"Pénalité de match"}'),
(36, '{"fr":"Mauvaise conduite","en":"Mauvaise conduite"}'),
(37, '{"fr":"Inconduite de partie","en":"Game misconduct"}');

-- Le type générique et ses paramètres doivent rester inchangés.
SELECT * FROM EventType WHERE Code=4;

-- 38 lignes attendues par sport détecté : 37 motifs + sentinelle historique 0.
-- nb_lignes=1 attendu sur chaque ligne ; 0 = manquant ; >1 = doublon préexistant.
SELECT s.SportID, c.Subcode, c.Description AS description_historique,
       COUNT(d.EventTypeDetailId) AS nb_lignes,
       GROUP_CONCAT(d.EventTypeDetailId ORDER BY d.EventTypeDetailId) AS identifiants_existants
FROM (SELECT DISTINCT SportID FROM EventType WHERE Code=4 AND SportID>0) s
CROSS JOIN tmp_catalogue_penalites_legacy c
LEFT JOIN EventTypeDetail d ON d.Code=4 AND d.Subcode=c.Subcode AND d.SportID=s.SportID
GROUP BY s.SportID,c.Subcode,c.Description ORDER BY s.SportID,c.Subcode;

-- Vide attendu : manquants et doublons du catalogue attendu.
SELECT s.SportID, c.Subcode, COUNT(d.EventTypeDetailId) AS nb_lignes
FROM (SELECT DISTINCT SportID FROM EventType WHERE Code=4 AND SportID>0) s
CROSS JOIN tmp_catalogue_penalites_legacy c
LEFT JOIN EventTypeDetail d ON d.Code=4 AND d.Subcode=c.Subcode AND d.SportID=s.SportID
GROUP BY s.SportID,c.Subcode HAVING COUNT(d.EventTypeDetailId) <> 1;

-- Libellés existants différents ou JSON invalide : signalés, jamais écrasés.
-- Comparaison FR exacte ; les variantes documentées peuvent être légitimes.
SELECT d.EventTypeDetailId,d.SportID,d.Subcode,d.Description AS description_existante,
       c.Description AS description_historique
FROM EventTypeDetail d JOIN tmp_catalogue_penalites_legacy c ON c.Subcode=d.Subcode
WHERE d.Code=4 AND CASE WHEN JSON_VALID(d.Description)
  THEN BINARY JSON_UNQUOTE(JSON_EXTRACT(d.Description,'$.fr'))
       <=> BINARY JSON_UNQUOTE(JSON_EXTRACT(c.Description,'$.fr')) ELSE 0 END = 0;

-- Tous les doublons existants, tous sports confondus ; aucune suppression automatique.
SELECT Code,Subcode,SportID,COUNT(*) AS nb_lignes FROM EventTypeDetail
WHERE Code=4 GROUP BY Code,Subcode,SportID HAVING COUNT(*)>1;
-- Entrées supplémentaires : conservées, sans correspondance inventée.
SELECT d.* FROM EventTypeDetail d LEFT JOIN tmp_catalogue_penalites_legacy c ON c.Subcode=d.Subcode
WHERE d.Code=4 AND c.Subcode IS NULL;
-- Contrôle lisible des cinq couples de recette dans les deux tables, sans dédupliquer les rôles.
SELECT 'EventType' AS origine,Code,Subcode,SportID FROM EventType
WHERE Code=4 AND Subcode IN (1,3,4,10,27)
UNION ALL
SELECT 'EventTypeDetail',Code,Subcode,SportID FROM EventTypeDetail
WHERE Code=4 AND Subcode IN (1,3,4,10,27)
ORDER BY SportID,Subcode,origine;
DROP TEMPORARY TABLE tmp_catalogue_penalites_legacy;
