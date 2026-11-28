-- LECTURE SEULE, uniquement après les sept étapes DDL.
-- Conserver aussi les sorties de publication_v2_verifications.sql avant/après.
SHOW CREATE TABLE sync_publication_operations;
SHOW CREATE TABLE sync_publication_cles;
SHOW CREATE TABLE sync_publication_sous_operations;
SELECT 'TableEquipe' AS domaine,COUNT(*) AS lignes,COUNT(syncCreationPublication) AS marquees FROM TableEquipe
UNION ALL SELECT 'TableJoueur',COUNT(*),COUNT(syncCreationPublication) FROM TableJoueur
UNION ALL SELECT 'abonEquipeLigue',COUNT(*),COUNT(syncCreationPublication) FROM abonEquipeLigue
UNION ALL SELECT 'abonJoueurEquipe',COUNT(*),COUNT(syncCreationPublication) FROM abonJoueurEquipe;
SELECT 'operations' AS journal,COUNT(*) AS lignes FROM sync_publication_operations
UNION ALL SELECT 'cles',COUNT(*) FROM sync_publication_cles
UNION ALL SELECT 'sous-operations',COUNT(*) FROM sync_publication_sous_operations;
-- Première installation vierge : mêmes comptes métier qu'avant, zéro marqueur,
-- journaux vides. Une reprise d'installation déjà utilisée exige une investigation.
SELECT operationId,etat,diagnostic FROM sync_publication_operations WHERE etat<>'terminee';
-- Attendu : quatre lignes avec chacune marqueurConforme=1, indexCompletUnique=1.
SELECT c.TABLE_NAME,
 (c.COLUMN_TYPE='binary(32)' AND c.IS_NULLABLE='YES') AS marqueurConforme,
 EXISTS (SELECT 1 FROM information_schema.STATISTICS s
   WHERE s.TABLE_SCHEMA=c.TABLE_SCHEMA AND s.TABLE_NAME=c.TABLE_NAME
    AND s.COLUMN_NAME=c.COLUMN_NAME AND s.NON_UNIQUE=0 AND s.SEQ_IN_INDEX=1 AND s.SUB_PART IS NULL
    AND NOT EXISTS (SELECT 1 FROM information_schema.STATISTICS autre
      WHERE autre.TABLE_SCHEMA=s.TABLE_SCHEMA AND autre.TABLE_NAME=s.TABLE_NAME
       AND autre.INDEX_NAME=s.INDEX_NAME AND autre.SEQ_IN_INDEX>1)) AS indexCompletUnique
FROM information_schema.COLUMNS c WHERE c.TABLE_SCHEMA=DATABASE()
 AND c.TABLE_NAME IN ('TableEquipe','TableJoueur','abonEquipeLigue','abonJoueurEquipe')
 AND c.COLUMN_NAME='syncCreationPublication';
-- Attendu : deux composants binaires (320,512), sans préfixe ; total 832 octets.
SELECT s.SEQ_IN_INDEX,s.COLUMN_NAME,c.COLUMN_TYPE,c.CHARACTER_OCTET_LENGTH,s.SUB_PART,s.NON_UNIQUE
FROM information_schema.STATISTICS s JOIN information_schema.COLUMNS c
 ON c.TABLE_SCHEMA=s.TABLE_SCHEMA AND c.TABLE_NAME=s.TABLE_NAME AND c.COLUMN_NAME=s.COLUMN_NAME
WHERE s.TABLE_SCHEMA=DATABASE() AND s.TABLE_NAME='sync_publication_operations' AND s.INDEX_NAME='uq_commande'
ORDER BY s.SEQ_IN_INDEX;
SELECT COLUMN_NAME,COLUMN_TYPE,IS_NULLABLE,EXTRA,GENERATION_EXPRESSION
FROM information_schema.COLUMNS WHERE TABLE_SCHEMA=DATABASE() AND TABLE_NAME='sync_publication_cles'
 AND COLUMN_NAME IN ('legacyId','identiteLegacyId');
SELECT CONSTRAINT_NAME,TABLE_NAME,COLUMN_NAME,REFERENCED_TABLE_NAME,REFERENCED_COLUMN_NAME
FROM information_schema.KEY_COLUMN_USAGE WHERE TABLE_SCHEMA=DATABASE()
 AND TABLE_NAME='sync_publication_sous_operations' AND REFERENCED_TABLE_NAME IS NOT NULL;
-- Doit être vide ; la FK empêche normalement ces orphelins.
SELECT s.operationId FROM sync_publication_sous_operations s
 LEFT JOIN sync_publication_operations o ON o.operationId=s.operationId WHERE o.operationId IS NULL;
