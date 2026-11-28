-- LECTURE SEULE : à exécuter manuellement et archiver, jamais depuis la route HTTP.
SELECT DATABASE() AS baseCourante, VERSION() AS versionServeur, @@version_comment AS distribution,
 @@sql_mode AS modeSql, @@character_set_database AS encodageBase, @@collation_database AS collationBase;
SHOW GRANTS;
SHOW VARIABLES WHERE Variable_name IN ('innodb_page_size','innodb_default_row_format',
 'innodb_file_format','innodb_file_per_table','innodb_large_prefix','innodb_flush_log_at_trx_commit',
 'innodb_use_global_flush_log_at_trx_commit','innodb_flush_log_at_timeout','innodb_strict_mode','sync_binlog');
-- Percona : si innodb_use_global_flush_log_at_trx_commit=ON, un SET SESSION
-- du paramètre de durabilité serait ignoré ; aucune modification proposée ici.
SELECT 'TableEquipe' AS domaine,COUNT(*) AS lignes FROM TableEquipe
UNION ALL SELECT 'TableJoueur',COUNT(*) FROM TableJoueur
UNION ALL SELECT 'abonEquipeLigue',COUNT(*) FROM abonEquipeLigue
UNION ALL SELECT 'abonJoueurEquipe',COUNT(*) FROM abonJoueurEquipe;
SELECT TABLE_NAME, ENGINE, TABLE_COLLATION, ROW_FORMAT, AUTO_INCREMENT
FROM information_schema.TABLES WHERE TABLE_SCHEMA=DATABASE() AND TABLE_NAME IN
 ('TableEquipe','TableJoueur','abonEquipeLigue','abonJoueurEquipe',
 'Ligue','TableSaison','abonJoueurLigue',
 'sync_publication_operations','sync_publication_cles','sync_publication_sous_operations');
SELECT TABLE_NAME,COLUMN_NAME,COLUMN_TYPE,IS_NULLABLE,COLUMN_DEFAULT,EXTRA,
 CHARACTER_SET_NAME,COLLATION_NAME
FROM information_schema.COLUMNS WHERE TABLE_SCHEMA=DATABASE() AND TABLE_NAME IN
 ('TableEquipe','TableJoueur','abonEquipeLigue','abonJoueurEquipe',
 'sync_publication_operations','sync_publication_cles','sync_publication_sous_operations')
ORDER BY TABLE_NAME,ORDINAL_POSITION;
SELECT TABLE_NAME,INDEX_NAME,NON_UNIQUE,SEQ_IN_INDEX,COLUMN_NAME,SUB_PART,INDEX_TYPE
FROM information_schema.STATISTICS WHERE TABLE_SCHEMA=DATABASE() AND TABLE_NAME IN
 ('TableEquipe','TableJoueur','abonEquipeLigue','abonJoueurEquipe',
 'sync_publication_operations','sync_publication_cles','sync_publication_sous_operations')
ORDER BY TABLE_NAME,INDEX_NAME,SEQ_IN_INDEX;
SELECT TRIGGER_NAME,EVENT_OBJECT_TABLE,ACTION_TIMING,EVENT_MANIPULATION,ACTION_STATEMENT
FROM information_schema.TRIGGERS WHERE TRIGGER_SCHEMA=DATABASE()
 AND EVENT_OBJECT_TABLE IN ('TableEquipe','TableJoueur','abonEquipeLigue','abonJoueurEquipe');
-- Zéro ligne ne prouve pas l'absence de triggers hors visibilité du compte.
SHOW CREATE TABLE TableEquipe;
SHOW CREATE TABLE TableJoueur;
SHOW CREATE TABLE abonEquipeLigue;
SHOW CREATE TABLE abonJoueurEquipe;
-- Contrôles existants : toute anomalie se traite avant activation, sans correction automatique.
SELECT 'equipe-ligue' AS domaine, COUNT(*) AS anomalies FROM abonEquipeLigue
 WHERE equipeId IS NULL OR ligueId IS NULL OR permission IS NULL OR debutAbon IS NULL OR finAbon IS NULL
    OR equipeId<=0 OR ligueId<=0 OR permission<0 OR debutAbon>finAbon
    OR debutAbon<'1000-01-01' OR finAbon<'1000-01-01'
UNION ALL SELECT 'joueur-equipe',COUNT(*) FROM abonJoueurEquipe
 WHERE joueurId IS NULL OR equipeId IS NULL OR permission IS NULL OR debutAbon IS NULL OR finAbon IS NULL
    OR joueurId<=0 OR equipeId<=0 OR permission<0 OR debutAbon>finAbon
    OR debutAbon<'1000-01-01' OR finAbon<'1000-01-01';
SELECT a.abonEqLig FROM abonEquipeLigue a LEFT JOIN TableEquipe e ON e.equipe_id=a.equipeId
 WHERE e.equipe_id IS NULL;
SELECT a.abonJouEq FROM abonJoueurEquipe a
 LEFT JOIN TableEquipe e ON e.equipe_id=a.equipeId LEFT JOIN TableJoueur j ON j.joueur_id=a.joueurId
 WHERE e.equipe_id IS NULL OR j.joueur_id IS NULL;
SELECT a.abonEqLig,b.abonEqLig FROM abonEquipeLigue a JOIN abonEquipeLigue b
 ON a.abonEqLig<b.abonEqLig AND a.equipeId=b.equipeId AND a.ligueId=b.ligueId
 AND a.debutAbon<=b.finAbon AND b.debutAbon<=a.finAbon;
SELECT a.abonJouEq,b.abonJouEq FROM abonJoueurEquipe a JOIN abonJoueurEquipe b
 ON a.abonJouEq<b.abonJouEq AND a.joueurId=b.joueurId AND a.equipeId=b.equipeId
 AND a.debutAbon<=b.finAbon AND b.debutAbon<=a.finAbon;
