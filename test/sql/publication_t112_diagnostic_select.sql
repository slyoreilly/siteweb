-- Lecture uniquement. À exécuter par le propriétaire sur la destination connue.
-- Si l'UUID communiqué n'est pas la cleIdempotence Legacy, fournir la clé exacte.
SELECT DATABASE() AS baseCourante, VERSION() AS versionServeur,
       @@session.time_zone AS fuseauSession, @@system_time_zone AS fuseauSysteme;

SELECT TABLE_NAME, COLUMN_NAME, COLUMN_TYPE
FROM information_schema.COLUMNS
WHERE TABLE_SCHEMA=DATABASE()
  AND ((TABLE_NAME='TableSaison' AND COLUMN_NAME IN ('premierMatch','dernierMatch'))
    OR (TABLE_NAME IN ('abonJoueurEquipe','abonEquipeLigue')
        AND COLUMN_NAME IN ('debutAbon','finAbon')))
ORDER BY TABLE_NAME, ORDINAL_POSITION;

SELECT operationId, instance, cleIdempotence, etat, diagnostic, empreinte,
       UPPER(SHA2(planJson,256)) AS empreinteRecalculee,
       CONVERT(contexteJson USING utf8mb4) AS contexteDurable,
       CONVERT(planJson USING utf8mb4) AS planDurable, creeLe, modifieLe
FROM sync_publication_operations
WHERE instance='legacy-principal'
  AND cleIdempotence='76875624-106b-4535-b0ee-8c0c4bce42c2';

SELECT s.operationId, s.ordinal, s.cleSousOperation, s.type, s.etat,
       s.legacyId, s.inscriptionId, s.empreinteParametres,
       CONVERT(s.parametresJson USING utf8mb4) AS parametresDurables,
       CONVERT(s.preuveJson USING utf8mb4) AS preuveDurable
FROM sync_publication_sous_operations s
JOIN sync_publication_operations o ON o.operationId=s.operationId
WHERE o.instance='legacy-principal'
  AND o.cleIdempotence='76875624-106b-4535-b0ee-8c0c4bce42c2'
ORDER BY s.ordinal;

SELECT saisonId, ligueRef, premierMatch, dernierMatch
FROM TableSaison WHERE saisonId=667 AND ligueRef=105;

-- Comparer le contexte historique, et non seulement la saison actuelle.
SELECT o.operationId,
       JSON_UNQUOTE(JSON_EXTRACT(CONVERT(o.contexteJson USING utf8mb4), '$.periode.debut')) AS debutAttendu,
       a.debutAbon AS debutObserve,
       JSON_UNQUOTE(JSON_EXTRACT(CONVERT(o.contexteJson USING utf8mb4), '$.periode.fin')) AS finAttendue,
       a.finAbon AS finObservee, a.abonJouEq
FROM sync_publication_operations o
JOIN abonJoueurEquipe a ON a.syncCreationPublication=UNHEX(SHA2(CONCAT(
    'joueur-equipe',CHAR(0),'legacy-principal',CHAR(0),'16085:1969:105:667'),256))
WHERE o.instance='legacy-principal'
  AND o.cleIdempotence='76875624-106b-4535-b0ee-8c0c4bce42c2';

SELECT abonJouEq, joueurId, equipeId, permission, debutAbon, finAbon,
       HEX(syncCreationPublication) AS marqueur,
       UPPER(SHA2(CONCAT('joueur-equipe',CHAR(0),'legacy-principal',CHAR(0),
                        '16085:1969:105:667'),256)) AS marqueurAttendu
FROM abonJoueurEquipe WHERE joueurId=16085 ORDER BY equipeId, debutAbon;

SELECT abonEqLig, equipeId, ligueId, permission, debutAbon, finAbon,
       HEX(syncCreationPublication) AS marqueur
FROM abonEquipeLigue
WHERE equipeId=1969 OR equipeId IN
    (SELECT equipeId FROM abonJoueurEquipe WHERE joueurId=16085)
ORDER BY equipeId, ligueId, debutAbon;

SELECT abonJouLig, joueurId, ligueId, permission, debutAbon, finAbon
FROM abonJoueurLigue WHERE joueurId=16085 ORDER BY ligueId, debutAbon;

SELECT joueur_id, NomJoueur, nom, prenom, HEX(syncCreationPublication) AS marqueur
FROM TableJoueur WHERE joueur_id=16085;

SELECT marqueur, instance, type, legacyId, empreinteParametres
FROM sync_publication_cles
WHERE instance='legacy-principal'
  AND ((type='identite' AND legacyId=16085)
    OR marqueur=SHA2(CONCAT('joueur-equipe',CHAR(0),'legacy-principal',CHAR(0),
                            '16085:1969:105:667'),256));

-- Si le format n'explique pas l'écart, contrôler les triggers visibles au compte.
SELECT TRIGGER_NAME, EVENT_MANIPULATION, ACTION_TIMING, ACTION_STATEMENT
FROM information_schema.TRIGGERS
WHERE TRIGGER_SCHEMA=DATABASE() AND EVENT_OBJECT_TABLE='abonJoueurEquipe';
