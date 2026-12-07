-- Catalogue historique Legacy : 37 motifs et la sentinelle 0 « Non-défini ».
-- Base sélectionnée dans phpMyAdmin. Importer le fichier ENTIER dans une session.
-- MySQL 5.7+ / MariaDB 10.2+. Ne pas poursuivre après une erreur SQL.
-- Aucun UPDATE/DELETE applicatif, aucun ALTER, aucune routine permanente.
-- EventType reste intact : ne pas dupliquer le type générique pour chaque motif.
-- Lire base_documentaire/catalogue_penalites_legacy_2026-12-06.txt.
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

-- Contrôle du schéma réel : le DDL complet n'est pas versionné localement.
SELECT TABLE_NAME, COLUMN_NAME, COLUMN_TYPE, IS_NULLABLE, COLUMN_DEFAULT, EXTRA
FROM information_schema.COLUMNS
WHERE TABLE_SCHEMA=DATABASE() AND TABLE_NAME IN ('EventType','EventTypeDetail')
ORDER BY TABLE_NAME, ORDINAL_POSITION;

SET @catalogue_schema_ok = (
  (SELECT COUNT(*) FROM information_schema.COLUMNS
   WHERE TABLE_SCHEMA=DATABASE() AND TABLE_NAME='EventType'
     AND COLUMN_NAME IN ('Code','SportID')
     AND DATA_TYPE IN ('tinyint','smallint','mediumint','int','bigint')) = 2
  AND (SELECT COUNT(*) FROM information_schema.COLUMNS
   WHERE TABLE_SCHEMA=DATABASE() AND TABLE_NAME='EventTypeDetail'
     AND COLUMN_NAME IN ('Code','Subcode','SportID')
     AND DATA_TYPE IN ('tinyint','smallint','mediumint','int','bigint')) = 3
  AND (SELECT COUNT(*) FROM information_schema.COLUMNS
   WHERE TABLE_SCHEMA=DATABASE() AND TABLE_NAME='EventTypeDetail'
     AND COLUMN_NAME='EventTypeDetailId' AND EXTRA LIKE '%auto_increment%') = 1
  AND (SELECT COUNT(*) FROM information_schema.COLUMNS
   WHERE TABLE_SCHEMA=DATABASE() AND TABLE_NAME='EventTypeDetail'
     AND COLUMN_NAME='Description'
     AND (DATA_TYPE='json' OR (DATA_TYPE IN ('varchar','text','mediumtext','longtext')
          AND CHARACTER_MAXIMUM_LENGTH >= 255))) = 1
  -- Aucun poids sportif n'est déduit d'un motif : NULL seulement.
  AND NOT EXISTS (SELECT 1 FROM information_schema.COLUMNS
   WHERE TABLE_SCHEMA=DATABASE() AND TABLE_NAME='EventTypeDetail'
     AND COLUMN_NAME IN ('GameValue','PlayerValue') AND IS_NULLABLE='NO')
  AND NOT EXISTS (SELECT 1 FROM information_schema.COLUMNS
   WHERE TABLE_SCHEMA=DATABASE() AND TABLE_NAME='EventTypeDetail'
     AND COLUMN_NAME IN ('Code','Subcode','SportID','Description','CreatedBy',
         'UpdatedBy','CreatedAt','UpdatedAt','GameValue','PlayerValue')
     AND GENERATION_EXPRESSION <> '')
  -- Refuser toute colonne obligatoire inconnue sans valeur par défaut.
  AND NOT EXISTS (SELECT 1 FROM information_schema.COLUMNS
   WHERE TABLE_SCHEMA=DATABASE() AND TABLE_NAME='EventTypeDetail'
     AND IS_NULLABLE='NO' AND COLUMN_DEFAULT IS NULL
     AND EXTRA NOT LIKE '%auto_increment%' AND EXTRA NOT LIKE '%GENERATED%'
     AND COLUMN_NAME NOT IN ('Code','Subcode','SportID','Description',
         'CreatedBy','UpdatedBy','CreatedAt','UpdatedAt'))
  AND NOT EXISTS (SELECT 1 FROM information_schema.COLUMNS
   WHERE TABLE_SCHEMA=DATABASE() AND TABLE_NAME='EventTypeDetail'
     AND ((COLUMN_NAME IN ('CreatedAt','UpdatedAt') AND DATA_TYPE NOT IN ('datetime','timestamp'))
       OR (COLUMN_NAME IN ('CreatedBy','UpdatedBy') AND
           (DATA_TYPE NOT IN ('varchar','char','text') OR CHARACTER_MAXIMUM_LENGTH < 16))))
);

-- Colonnes facultatives documentées par les modèles actuels ; aucun champ inventé.
SELECT GROUP_CONCAT(CONCAT(', `',COLUMN_NAME,'`') ORDER BY ORDINAL_POSITION SEPARATOR ''),
       GROUP_CONCAT(CONCAT(', ', CASE
         WHEN COLUMN_NAME IN ('CreatedAt','UpdatedAt') THEN 'NOW()'
         WHEN COLUMN_NAME IN ('CreatedBy','UpdatedBy') THEN QUOTE('Catalogue Legacy')
         ELSE 'NULL' END) ORDER BY ORDINAL_POSITION SEPARATOR '')
INTO @catalogue_colonnes, @catalogue_valeurs
FROM information_schema.COLUMNS
WHERE TABLE_SCHEMA=DATABASE() AND TABLE_NAME='EventTypeDetail'
  AND COLUMN_NAME IN ('CreatedAt','UpdatedAt','CreatedBy','UpdatedBy','GameValue','PlayerValue');

-- Verrou exclusif sur la table alimentée : protège aussi deux imports simultanés,
-- même si aucun index unique métier n'est présent (et avec MyISAM).
-- LOCK TABLES peut valider une transaction en cours : utiliser une session dédiée.
LOCK TABLES EventType READ, EventTypeDetail WRITE;
SET @catalogue_nb_sports = 0;
SET @catalogue_sport = NULL;
SET @catalogue_requete = IF(@catalogue_schema_ok,
  'SELECT COUNT(DISTINCT SportID), MIN(SportID) INTO @catalogue_nb_sports, @catalogue_sport FROM EventType WHERE Code=4',
  'SELECT 0, NULL INTO @catalogue_nb_sports, @catalogue_sport');
PREPARE catalogue_instruction FROM @catalogue_requete;
EXECUTE catalogue_instruction;
DEALLOCATE PREPARE catalogue_instruction;

-- Un seul sport existant doit définir Code=4. Aucun SportID n'est présumé.
SET @catalogue_requete = IF(@catalogue_schema_ok AND @catalogue_nb_sports=1 AND @catalogue_sport>0,
  CONCAT('INSERT INTO EventTypeDetail (`Code`,`Subcode`,`SportID`,`Description`',
    COALESCE(@catalogue_colonnes,''),') SELECT 4, c.Subcode, @catalogue_sport, c.Description',
    COALESCE(@catalogue_valeurs,''),
    ' FROM tmp_catalogue_penalites_legacy c LEFT JOIN EventTypeDetail ON EventTypeDetail.Code=4',
    ' AND EventTypeDetail.Subcode=c.Subcode AND EventTypeDetail.SportID=@catalogue_sport',
    ' WHERE EventTypeDetail.EventTypeDetailId IS NULL'),
  'SELECT ''AUCUNE INSERTION : schéma incompatible, type Code=4 absent ou sport ambigu. Consulter le diagnostic.'' AS diagnostic');
PREPARE catalogue_instruction FROM @catalogue_requete;
EXECUTE catalogue_instruction;
SET @catalogue_lignes_ajoutees = ROW_COUNT();
DEALLOCATE PREPARE catalogue_instruction;
UNLOCK TABLES;

SELECT @catalogue_schema_ok AS schema_compatible,
       @catalogue_nb_sports AS nombre_sports_du_type_penalite,
       @catalogue_sport AS sport_detecte,
       GREATEST(@catalogue_lignes_ajoutees,0) AS lignes_ajoutees;
-- Résultat normal : schema_compatible=1, nombre_sports=1, sport_detecte>0.
-- Deuxième passage : lignes_ajoutees=0. Exécuter ensuite le fichier de vérification.
DROP TEMPORARY TABLE tmp_catalogue_penalites_legacy;
