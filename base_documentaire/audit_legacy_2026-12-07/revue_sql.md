# Revue des candidats SQL

Les 463 amorces sont des candidats lexicaux, pas 463 requêtes exécutées : sous-requêtes, messages d’erreur, commentaires et fixtures sont conservés. Le statut commentaire PHP est établi par token_get_all, sans exécuter les applications. Les requêtes dynamiques de publication sont détaillées dans le rapport.

## admin/modifierligue.php:79 — INSERT INTO

**Analyse :** Commentaire PHP : inactif dans cet état.

```sql
INSERT INTO {$tableEvent} (joueur_event_ref, equipe_event_id, code, chrono, match_event_id) 
//VALUES ( 'test	Match2', 'testMatch2', 'testMatch2', 'testMatch2','testMatch2')")
```

## admin/scriptinscription.php:70 — INSERT INTO

**Analyse :** Commentaire PHP : inactif dans cet état.

```sql
INSERT INTO {$tableEvent} (joueur_event_ref, equipe_event_id, code, chrono, match_event_id) 
//VALUES ( 'test	Match2', 'testMatch2', 'testMatch2', 'testMatch2','testMatch2')")
```

## admin/verifinscription.php:58 — INSERT INTO

**Analyse :** Commentaire PHP : inactif dans cet état.

```sql
INSERT INTO {$tableEvent} (joueur_event_ref, equipe_event_id, code, chrono, match_event_id) 
//VALUES ( 'test	Match2', 'testMatch2', 'testMatch2', 'testMatch2','testMatch2')")
```

## api/getEvenementInstant.php:46 — SELECT

**Analyse :** Lecture/contrôle de schéma/catalogue : consommation par noms, comptage ou projection ; pas de casse de largeur établie. Voir distinctions et exceptions dans le rapport.

```sql
SELECT 
    e.event_id AS eventId,
    e.chrono
FROM TableEvenement0 e
INNER JOIN TableMatch m ON e.match_event_id = m.matchIdRef
INNER JOIN AbonnementLigue al ON m.ligueRef = al.ligueid
INNER JOIN TableUser u ON al.userid = u.noCompte
WHERE 
    m.arenaId = ?
    AND u.username = ?
ORDER BY e.event_id DESC
LIMIT 1
"
```

## api/getEvenements.php:53 — SELECT

**Analyse :** Lecture/contrôle de schéma/catalogue : consommation par noms, comptage ou projection ; pas de casse de largeur établie. Voir distinctions et exceptions dans le rapport.

```sql
SELECT 
    e.event_id AS eventId,
    e.chrono,
    m.matchIdRef,
    m.match_id AS matchId,
    m.ligueRef AS ligueId,
    m.arenaId,
    m.eq_dom AS eqDom,
    m.eq_vis AS eqVis,
    m.date,
    0 AS type,
    e.code,
    e.souscode AS sousCode,
    e.equipe_event_id AS scoringEnd
FROM TableEvenement0 e
INNER JOIN TableMatch m ON e.match_event_id = m.matchIdRef
INNER JOIN AbonnementLigue al ON m.ligueRef = al.ligueid
INNER JOIN TableUser u ON al.userid = u.noCompte
WHERE 
    e.chrono >= ?
    AND m.arenaId = ?
    AND u.username = ?
)
UNION ALL
(
SELECT 
    c.clipId AS eventId,
    c.chrono,
    m.matchIdRef,
    m.match_id AS matchId,
    m.ligueRef AS ligueId,
    m.arenaId,
    m.eq_dom AS eqDom,
    m.eq_vis AS eqVis,
    m.date,
    5 AS type,
    5 AS code,
    0 AS sousCode,
    c.scoringEnd
FROM Clips c
INNER JOIN TableMatch m ON c.matchId = m.matchIdRef
INNER JOIN AbonnementLigue al ON m.ligueRef = al.ligueid
INNER JOIN TableUser u ON al.userid = u.noCompte
WHERE 
    c.chrono >= ?
    AND m.arenaId = ?
    AND u.username = ?
)
ORDER BY matchIdRef, chrono
"
```

## api/getEventTypeDetail.php:26 — SELECT

**Analyse :** Lecture/contrôle de schéma/catalogue : consommation par noms, comptage ou projection ; pas de casse de largeur établie. Voir distinctions et exceptions dans le rapport.

```sql
SELECT * FROM EventTypeDetail WHERE 1")
or die(mysqli_error($conn)." Select EventTypeDetail Sport null")
```

## api/getEventTypeDetail.php:27 — SELECT

**Analyse :** Lecture/contrôle de schéma/catalogue : consommation par noms, comptage ou projection ; pas de casse de largeur établie. Voir distinctions et exceptions dans le rapport.

```sql
Select EventTypeDetail Sport null")
```

## api/getMatchEnCours.php:186 — SELECT

**Analyse :** Lecture/contrôle de schéma/catalogue : consommation par noms, comptage ou projection ; pas de casse de largeur établie. Voir distinctions et exceptions dans le rapport.

```sql
SELECT 
	TableEvenement0.event_id,
	TableEvenement0.souscode,
	TableEvenement0.chrono as mChrono,
	TableEvenement0.joueur_event_ref,
	TableEquipe.nom_equipe,
	TableEquipe.equipe_id,
	Passeur1.joueur_event_ref AS passeur1Id,
	Passeur1.NomJoueur AS passeur1,
	Passeur1.NumeroJoueur AS noPasseur1,
	Passeur1.P2jId AS passeur2Id,
	Passeur1.P2nomJoueur AS passeur2,
	Passeur1.P2noJoueur AS noPasseur2,
	Passeur1.premier_passeur AS passeur1_eventId,
	Passeur1.P2eId AS passeur2_eventId,
	TableJoueur.NomJoueur,
	TableJoueur.NumeroJoueur,
	Video.*,
	TableMatch.match_id
	FROM
	TableEvenement0
		INNER JOIN
	TableMatch ON (TableMatch.matchIdRef = TableEvenement0.match_event_id)
		INNER JOIN
	TableJoueur ON (TableEvenement0.joueur_event_ref = TableJoueur.joueur_id)
		INNER JOIN
	TableEquipe ON (TableEquipe.equipe_id = TableEvenement0.equipe_event_id)
		LEFT JOIN
	Video ON (Video.reference = TableEvenement0.event_id)
		AND nomMatch = '{$matchPourVideos}'
	LEFT JOIN(
        SELECT 
	   		TableEvenement0.joueur_event_ref,
			TableEvenement0.chrono,
			TableEvenement0.event_id as premier_passeur,
			TableJoueur.NomJoueur,
		   	TableJoueur.NumeroJoueur,
			Passeur2.NomJoueur AS P2nomJoueur,
		  	Passeur2.NumeroJoueur AS P2noJoueur,
		   	Passeur2.joueur_event_ref AS P2jId,
			Passeur2.event_id AS P2eId
		FROM
			TableEvenement0
		INNER JOIN TableJoueur ON (TableEvenement0.joueur_event_ref = TableJoueur.joueur_id)
		INNER JOIN TableMatch ON (TableMatch.matchIdRef = TableEvenement0.match_event_id)
		LEFT JOIN (
        	SELECT 
              	event_id,
		    	joueur_event_ref,
				chrono,
				TableJoueur.NomJoueur,
				TableJoueur.NumeroJoueur
			FROM
				TableEvenement0
               	INNER JOIN TableJoueur ON (TableEvenement0.joueur_event_ref = TableJoueur.joueur_id)
               	INNER JOIN TableMatch ON (TableMatch.matchIdRef = TableEvenement0.match_event_id)    
				WHERE event_id IN (
    				SELECT if(COUNT(*) >1, MAX(event_id),NULL) as max_event_id
                 	FROM TableEvenement0 
        			INNER JOIN TableMatch ON (TableMatch.matchIdRef = TableEvenement0.match_event_id)  
        		 	WHERE TableEvenement0.code = 1
						AND match_id = '{$matchPourVideos}' 
       
```

## api/getMatchEnCours.php:217 — SELECT

**Analyse :** Lecture/contrôle de schéma/catalogue : consommation par noms, comptage ou projection ; pas de casse de largeur établie. Voir distinctions et exceptions dans le rapport.

```sql
SELECT 
	   		TableEvenement0.joueur_event_ref,
			TableEvenement0.chrono,
			TableEvenement0.event_id as premier_passeur,
			TableJoueur.NomJoueur,
		   	TableJoueur.NumeroJoueur,
			Passeur2.NomJoueur AS P2nomJoueur,
		  	Passeur2.NumeroJoueur AS P2noJoueur,
		   	Passeur2.joueur_event_ref AS P2jId,
			Passeur2.event_id AS P2eId
		FROM
			TableEvenement0
		INNER JOIN TableJoueur ON (TableEvenement0.joueur_event_ref = TableJoueur.joueur_id)
		INNER JOIN TableMatch ON (TableMatch.matchIdRef = TableEvenement0.match_event_id)
		LEFT JOIN (
        	SELECT 
              	event_id,
		    	joueur_event_ref,
				chrono,
				TableJoueur.NomJoueur,
				TableJoueur.NumeroJoueur
			FROM
				TableEvenement0
               	INNER JOIN TableJoueur ON (TableEvenement0.joueur_event_ref = TableJoueur.joueur_id)
               	INNER JOIN TableMatch ON (TableMatch.matchIdRef = TableEvenement0.match_event_id)    
				WHERE event_id IN (
    				SELECT if(COUNT(*) >1, MAX(event_id),NULL) as max_event_id
                 	FROM TableEvenement0 
        			INNER JOIN TableMatch ON (TableMatch.matchIdRef = TableEvenement0.match_event_id)  
        		 	WHERE TableEvenement0.code = 1
						AND match_id = '{$matchPourVideos}' 
                	GROUP BY chrono
    			)
    	) AS Passeur2 ON (
                (Passeur2.chrono = TableEvenement0.chrono)
            	)
		
		WHERE
			TableEvenement0.code = 1
			AND match_id = '{$matchPourVideos}' AND ((TableEvenement0.event_id <> Passeur2.event_id) OR Passeur2.event_id IS NULL )
    ) AS Passeur1 ON (Passeur1.chrono = TableEvenement0.chrono) 
	WHERE
		(match_id = '{$matchPourVideos}')
		AND (TableEvenement0.code = 0)
		AND (Video.type = 0 OR Video.type IS NULL)
	ORDER BY TableEvenement0.chrono , angleOk DESC"
```

## api/getMatchEnCours.php:232 — SELECT

**Analyse :** Lecture/contrôle de schéma/catalogue : consommation par noms, comptage ou projection ; pas de casse de largeur établie. Voir distinctions et exceptions dans le rapport.

```sql
SELECT 
              	event_id,
		    	joueur_event_ref,
				chrono,
				TableJoueur.NomJoueur,
				TableJoueur.NumeroJoueur
			FROM
				TableEvenement0
               	INNER JOIN TableJoueur ON (TableEvenement0.joueur_event_ref = TableJoueur.joueur_id)
               	INNER JOIN TableMatch ON (TableMatch.matchIdRef = TableEvenement0.match_event_id)    
				WHERE event_id IN (
    				SELECT if(COUNT(*) >1, MAX(event_id),NULL) as max_event_id
                 	FROM TableEvenement0 
        			INNER JOIN TableMatch ON (TableMatch.matchIdRef = TableEvenement0.match_event_id)  
        		 	WHERE TableEvenement0.code = 1
						AND match_id = '{$matchPourVideos}' 
                	GROUP BY chrono
    			)
    	) AS Passeur2 ON (
                (Passeur2.chrono = TableEvenement0.chrono)
            	)
		
		WHERE
			TableEvenement0.code = 1
			AND match_id = '{$matchPourVideos}' AND ((TableEvenement0.event_id <> Passeur2.event_id) OR Passeur2.event_id IS NULL )
    ) AS Passeur1 ON (Passeur1.chrono = TableEvenement0.chrono) 
	WHERE
		(match_id = '{$matchPourVideos}')
		AND (TableEvenement0.code = 0)
		AND (Video.type = 0 OR Video.type IS NULL)
	ORDER BY TableEvenement0.chrono , angleOk DESC"
```

## api/getMatchEnCours.php:243 — SELECT

**Analyse :** Lecture/contrôle de schéma/catalogue : consommation par noms, comptage ou projection ; pas de casse de largeur établie. Voir distinctions et exceptions dans le rapport.

```sql
SELECT if(COUNT(*) >1, MAX(event_id),NULL) as max_event_id
                 	FROM TableEvenement0 
        			INNER JOIN TableMatch ON (TableMatch.matchIdRef = TableEvenement0.match_event_id)  
        		 	WHERE TableEvenement0.code = 1
						AND match_id = '{$matchPourVideos}' 
                	GROUP BY chrono
    			)
    	) AS Passeur2 ON (
                (Passeur2.chrono = TableEvenement0.chrono)
            	)
		
		WHERE
			TableEvenement0.code = 1
			AND match_id = '{$matchPourVideos}' AND ((TableEvenement0.event_id <> Passeur2.event_id) OR Passeur2.event_id IS NULL )
    ) AS Passeur1 ON (Passeur1.chrono = TableEvenement0.chrono) 
	WHERE
		(match_id = '{$matchPourVideos}')
		AND (TableEvenement0.code = 0)
		AND (Video.type = 0 OR Video.type IS NULL)
	ORDER BY TableEvenement0.chrono , angleOk DESC"
```

## api/getMatchEnCours.php:354 — SELECT

**Analyse :** Lecture/contrôle de schéma/catalogue : consommation par noms, comptage ou projection ; pas de casse de largeur établie. Voir distinctions et exceptions dans le rapport.

```sql
SELECT TableEvenement0.*, TableJoueur.NomJoueur, TableEquipe.nom_equipe 
 FROM TableEvenement0
 LEFT JOIN TableJoueur
 	ON (TableJoueur.joueur_id=TableEvenement0.joueur_event_ref)
 LEFT JOIN TableEquipe
 	ON (TableEquipe.equipe_id=TableEvenement0.equipe_event_id)

	WHERE match_event_id = '{$matchIDSql}' AND code = 4 ORDER BY chrono",
	'erreur_sql_punitions',
	'Erreur lors du chargement des punitions.'
)
```

## api/getMatchEnCours.php:467 — SELECT

**Analyse :** Lecture/contrôle de schéma/catalogue : consommation par noms, comptage ou projection ; pas de casse de largeur établie. Voir distinctions et exceptions dans le rapport.

```sql
SELECT * FROM TableEvenement0 WHERE match_event_id = '{$matchIDSql}' AND code = 11 ORDER BY souscode ASC", 'erreur_sql_periodes', 'Erreur lors du chargement des periodes.')
```

## api/getMatchEnCours.php:507 — SELECT

**Analyse :** Lecture/contrôle de schéma/catalogue : consommation par noms, comptage ou projection ; pas de casse de largeur établie. Voir distinctions et exceptions dans le rapport.

```sql
SELECT TableEvenement0.*, Video.*, TableJoueur.*,TableEquipe.* FROM TableEvenement0
										JOIN TableJoueur
											ON (TableEvenement0.joueur_event_ref=TableJoueur.joueur_id)
										JOIN TableEquipe
											ON (TableEvenement0.equipe_event_id=TableEquipe.equipe_id)
										LEFT JOIN
											Video ON (Video.reference = TableEvenement0.event_id)
										WHERE match_event_id = '{$matchIDSql}' AND code = 2 ORDER BY TableEvenement0.chrono",
	'erreur_sql_fusillade',
	'Erreur lors du chargement de la fusillade.'
)
```

## api/getVideosParLigueEtPlateau.php:21 — SELECT

**Analyse :** Lecture/contrôle de schéma/catalogue : consommation par noms, comptage ou projection ; pas de casse de largeur établie. Voir distinctions et exceptions dans le rapport.

```sql
SELECT e.event_id, e.chrono, v.nomFichier, v.emplacement
FROM (
    SELECT e.event_id, e.chrono
    FROM TableEvenement0 e
    JOIN TableMatch m ON e.match_event_id = m.matchIdRef
    WHERE m.ligueRef = ? AND m.arenaId = ?
    ORDER BY e.chrono DESC
    LIMIT 100
) e
LEFT JOIN Video v ON v.reference = e.event_id AND v.type = 0
"
```

## api/getVideosParLigueEtPlateau.php:23 — SELECT

**Analyse :** Lecture/contrôle de schéma/catalogue : consommation par noms, comptage ou projection ; pas de casse de largeur établie. Voir distinctions et exceptions dans le rapport.

```sql
SELECT e.event_id, e.chrono
    FROM TableEvenement0 e
    JOIN TableMatch m ON e.match_event_id = m.matchIdRef
    WHERE m.ligueRef = ? AND m.arenaId = ?
    ORDER BY e.chrono DESC
    LIMIT 100
) e
LEFT JOIN Video v ON v.reference = e.event_id AND v.type = 0
"
```

## api/lib/evenements_avec_videos.php:213 — SELECT

**Analyse :** Lecture/contrôle de schéma/catalogue : consommation par noms, comptage ou projection ; pas de casse de largeur établie. Voir distinctions et exceptions dans le rapport.

```sql
SELECT e.event_id, m.matchIdRef, m.match_id, e.chrono, e.code, e.souscode
          FROM TableEvenement0 e
          INNER JOIN TableMatch m ON e.match_event_id = m.matchIdRef
          INNER JOIN Video v ON v.reference = e.event_id AND v.type = ?
         WHERE ' . $clauseWhere . '
         GROUP BY e.event_id, m.matchIdRef, m.match_id, e.chrono, e.code, e.souscode
        HAVING COUNT(DISTINCT v.camId) >= ?
         ORDER BY e.chrono DESC
         LIMIT ?'
```

## api/lib/match_actif_surface.php:24 — SELECT

**Analyse :** Lecture/contrôle de schéma/catalogue : consommation par noms, comptage ou projection ; pas de casse de largeur établie. Voir distinctions et exceptions dans le rapport.

```sql
SELECT MAX(souscode = 0), MAX(souscode = 10),
           MIN(CASE WHEN souscode = 0 AND chrono > 0 THEN chrono END)
      FROM TableEvenement0
     WHERE match_event_id = ? AND code = 10"
```

## api/lib/matchs_lecture_sportive.php:18 — SELECT

**Analyse :** Ligne native renvoyée entièrement : nouveau champ exposé quand cette route est déployée.

```sql
SELECT E.* FROM TableEvenement0 E
    WHERE E.match_event_id = ? ORDER BY E.chrono, E.event_id'
```

## api/lib/matchs_lecture_sportive.php:23 — SELECT

**Analyse :** Lecture/contrôle de schéma/catalogue : consommation par noms, comptage ou projection ; pas de casse de largeur établie. Voir distinctions et exceptions dans le rapport.

```sql
SELECT V.* FROM Video V
    WHERE V.type = 0 AND (V.nomMatch = ? OR V.nomMatch = ?)
    AND V.reference IN (SELECT E.event_id FROM TableEvenement0 E WHERE E.match_event_id = ?)
    ORDER BY V.reference, V.videoId'
```

## api/lib/matchs_lecture_sportive.php:25 — SELECT

**Analyse :** Lecture/contrôle de schéma/catalogue : consommation par noms, comptage ou projection ; pas de casse de largeur établie. Voir distinctions et exceptions dans le rapport.

```sql
SELECT E.event_id FROM TableEvenement0 E WHERE E.match_event_id = ?)
    ORDER BY V.reference, V.videoId'
```

## api/lib/migration_publication_sportive.php:35 — SELECT

**Analyse :** Lecture/contrôle de schéma/catalogue : consommation par noms, comptage ou projection ; pas de casse de largeur établie. Voir distinctions et exceptions dans le rapport.

```sql
SELECT COLUMN_TYPE,IS_NULLABLE,COLLATION_NAME FROM information_schema.COLUMNS
                WHERE TABLE_SCHEMA=DATABASE() AND TABLE_NAME='TableEvenement0' AND COLUMN_NAME='publicationSportiveCle'")->fetch_assoc()
```

## api/lib/migration_publication_sportive.php:42 — SELECT

**Analyse :** Lecture/contrôle de schéma/catalogue : consommation par noms, comptage ou projection ; pas de casse de largeur établie. Voir distinctions et exceptions dans le rapport.

```sql
SELECT NON_UNIQUE,COLUMN_NAME FROM information_schema.STATISTICS
                WHERE TABLE_SCHEMA=DATABASE() AND TABLE_NAME='TableEvenement0' AND INDEX_NAME='uq_publication_sportive_creation'")->fetch_all(MYSQLI_ASSOC)
```

## api/lib/penalites_officielles.php:36 — SELECT

**Analyse :** Lecture/contrôle de schéma/catalogue : consommation par noms, comptage ou projection ; pas de casse de largeur établie. Voir distinctions et exceptions dans le rapport.

```sql
SELECT TABLE_NAME,COLUMN_NAME FROM information_schema.COLUMNS
            WHERE TABLE_SCHEMA=DATABASE() AND (TABLE_NAME IN ('sync_publication_sportive','sync_penalites_officielles')
            OR (TABLE_NAME='TableEvenement0' AND COLUMN_NAME='publicationSportiveCle'))")
```

## api/lib/penalites_officielles.php:47 — SELECT

**Analyse :** Lecture/contrôle de schéma/catalogue : consommation par noms, comptage ou projection ; pas de casse de largeur établie. Voir distinctions et exceptions dans le rapport.

```sql
SELECT TABLE_NAME,INDEX_NAME,COLUMN_NAME,NON_UNIQUE FROM information_schema.STATISTICS
            WHERE TABLE_SCHEMA=DATABASE() AND TABLE_NAME IN ('TableEvenement0','sync_publication_sportive','sync_penalites_officielles')
            AND INDEX_NAME IN ('PRIMARY','uq_creation','uq_publication_sportive_creation') ORDER BY SEQ_IN_INDEX")
```

## api/lib/penalites_officielles.php:80 — SELECT

**Analyse :** Lecture/contrôle de schéma/catalogue : consommation par noms, comptage ou projection ; pas de casse de largeur établie. Voir distinctions et exceptions dans le rapport.

```sql
SELECT Subcode AS souscode FROM EventType WHERE Code=4 UNION SELECT Subcode AS souscode FROM EventTypeDetail WHERE Code=4'), 'souscode'))
```

## api/lib/penalites_officielles.php:80 — SELECT

**Analyse :** Lecture/contrôle de schéma/catalogue : consommation par noms, comptage ou projection ; pas de casse de largeur établie. Voir distinctions et exceptions dans le rapport.

```sql
SELECT Subcode AS souscode FROM EventTypeDetail WHERE Code=4'), 'souscode'))
```

## api/lib/publication_sportive.php:211 — SELECT

**Analyse :** Lecture/contrôle de schéma/catalogue : consommation par noms, comptage ou projection ; pas de casse de largeur établie. Voir distinctions et exceptions dans le rapport.

```sql
SELECT * FROM TableEvenement0 WHERE event_id=? AND match_event_id=?', [$id, $m['matchIdRef']])[0] ?? null
```

## api/lib/publication_sportive.php:220 — SELECT

**Analyse :** Lecture/contrôle de schéma/catalogue : consommation par noms, comptage ou projection ; pas de casse de largeur établie. Voir distinctions et exceptions dans le rapport.

```sql
SELECT event_id,equipe_event_id,souscode FROM TableEvenement0 WHERE match_event_id=? AND chrono=? AND code=1',
                    [$m['matchIdRef'], $avant['chrono']])
```

## api/lib/publication_sportive.php:232 — SELECT

**Analyse :** Lecture/contrôle de schéma/catalogue : consommation par noms, comptage ou projection ; pas de casse de largeur établie. Voir distinctions et exceptions dans le rapport.

```sql
SELECT AUTO_INCREMENT FROM information_schema.TABLES WHERE TABLE_SCHEMA=DATABASE() AND TABLE_NAME='TableEvenement0'")[0]['AUTO_INCREMENT'] ?? null
```

## api/lib/publication_sportive.php:234 — SELECT

**Analyse :** Lecture/contrôle de schéma/catalogue : consommation par noms, comptage ou projection ; pas de casse de largeur établie. Voir distinctions et exceptions dans le rapport.

```sql
SELECT COALESCE(MAX(event_id),0) AS n FROM TableEvenement0')[0]['n'],
                (int)$this->sql("SELECT COALESCE(MAX(cibleId),0) AS n FROM sync_publication_sportive WHERE tableCible='TableEvenement0'")[0]['n']))
```

## api/lib/publication_sportive.php:235 — SELECT

**Analyse :** Lecture/contrôle de schéma/catalogue : consommation par noms, comptage ou projection ; pas de casse de largeur établie. Voir distinctions et exceptions dans le rapport.

```sql
SELECT COALESCE(MAX(cibleId),0) AS n FROM sync_publication_sportive WHERE tableCible='TableEvenement0'")[0]['n']))
```

## api/lib/publication_sportive.php:243 — SELECT

**Analyse :** Lecture/contrôle de schéma/catalogue : consommation par noms, comptage ou projection ; pas de casse de largeur établie. Voir distinctions et exceptions dans le rapport.

```sql
SELECT * FROM TableEvenement0 WHERE event_id=? AND match_event_id=? AND code=0', [$butId, $m['matchIdRef']])[0] ?? null
```

## api/lib/publication_sportive.php:268 — SELECT

**Analyse :** Lecture/contrôle de schéma/catalogue : consommation par noms, comptage ou projection ; pas de casse de largeur établie. Voir distinctions et exceptions dans le rapport.

```sql
SELECT Code FROM EventTypeDetail WHERE Code=? AND Subcode=? UNION ALL SELECT Code FROM EventType WHERE Code=? AND Subcode=?', [$code, $sc, $code, $sc])
```

## api/sync/event.php:114 — DELETE FROM

**Analyse :** Élevé après publication si cible publiée : mutation/suppression hors journal ; compatible avec la seule colonne nullable.

```sql
DELETE FROM TableEvenement0 WHERE event_id = ?')
```

## api/sync/event.php:158 — SELECT

**Analyse :** Lecture/contrôle de schéma/catalogue : consommation par noms, comptage ou projection ; pas de casse de largeur établie. Voir distinctions et exceptions dans le rapport.

```sql
SELECT chrono FROM TableEvenement0 WHERE event_id = ? LIMIT 1')
```

## api/sync/event.php:180 — SELECT

**Analyse :** Lecture/contrôle de schéma/catalogue : consommation par noms, comptage ou projection ; pas de casse de largeur établie. Voir distinctions et exceptions dans le rapport.

```sql
SELECT event_id FROM TableEvenement0 WHERE event_id = ? LIMIT 1')
```

## api/sync/event.php:198 — UPDATE

**Analyse :** Élevé après publication si cible publiée : mutation/suppression hors journal ; compatible avec la seule colonne nullable.

```sql
UPDATE TableEvenement0
             SET match_event_id = ?, equipe_event_id = ?, joueur_event_ref = ?, code = ?, souscode = ?, chrono = ?, noSequence = ?
             WHERE event_id = ?'
        )
```

## api/sync/event.php:215 — INSERT INTO

**Analyse :** Liste de colonnes ou SET : compatible avec ajout nullable ; nouvelle ligne non marquée. Si recréation, perte de provenance et de références à examiner avec la suppression correspondante.

```sql
INSERT INTO TableEvenement0 (match_event_id, equipe_event_id, joueur_event_ref, code, souscode, chrono, noSequence)
             VALUES (?, ?, ?, ?, ?, ?, ?)'
        )
```

## api/upsertEvenements.php:248 — SELECT

**Analyse :** Lecture/contrôle de schéma/catalogue : consommation par noms, comptage ou projection ; pas de casse de largeur établie. Voir distinctions et exceptions dans le rapport.

```sql
SELECT event_id
         FROM TableEvenement0
         WHERE match_event_id = ?
           AND equipe_event_id = ?
           AND joueur_event_ref = ?
           AND chrono = ?
           AND code = ?
           AND souscode = ?
           AND noSequence = ?
         ORDER BY event_id DESC
         LIMIT 1'
    )
```

## api/upsertEvenements.php:378 — DELETE FROM

**Analyse :** Élevé après publication si cible publiée : mutation/suppression hors journal ; compatible avec la seule colonne nullable.

```sql
DELETE FROM TableEvenement0 WHERE event_id = ?')
```

## api/upsertEvenements.php:417 — SELECT

**Analyse :** Lecture/contrôle de schéma/catalogue : consommation par noms, comptage ou projection ; pas de casse de largeur établie. Voir distinctions et exceptions dans le rapport.

```sql
SELECT Code, Subcode FROM EventTypeDetail WHERE EventTypeDetailId = ? LIMIT 1')
```

## api/upsertEvenements.php:583 — INSERT INTO

**Analyse :** Liste de colonnes ou SET : compatible avec ajout nullable ; nouvelle ligne non marquée. Si recréation, perte de provenance et de références à examiner avec la suppression correspondante.

```sql
INSERT INTO TableEvenement0
                 (match_event_id, equipe_event_id, joueur_event_ref, chrono, code, souscode, noSequence)
                 VALUES (?, ?, ?, ?, ?, ?, ?)'
            )
```

## api/upsertEvenements.php:670 — INSERT INTO

**Analyse :** Liste de colonnes ou SET : compatible avec ajout nullable ; nouvelle ligne non marquée. Si recréation, perte de provenance et de références à examiner avec la suppression correspondante.

```sql
INSERT INTO TableEvenement0
            (event_id, match_event_id, equipe_event_id, joueur_event_ref, chrono, code, souscode, noSequence)
            VALUES (?, ?, ?, ?, ?, ?, ?, ?)
            ON DUPLICATE KEY UPDATE
                match_event_id = VALUES(match_event_id),
                equipe_event_id = VALUES(equipe_event_id),
                joueur_event_ref = VALUES(joueur_event_ref),
                chrono = VALUES(chrono),
                code = VALUES(code),
                souscode = VALUES(souscode),
                noSequence = VALUES(noSequence)'
        )
```

## db/2026-12-06_catalogue_penalites_legacy.sql:54 — SELECT

**Analyse :** Lecture/contrôle de schéma/catalogue : consommation par noms, comptage ou projection ; pas de casse de largeur établie. Voir distinctions et exceptions dans le rapport.

```sql
SELECT TABLE_NAME, COLUMN_NAME, COLUMN_TYPE, IS_NULLABLE, COLUMN_DEFAULT, EXTRA
FROM information_schema.COLUMNS
WHERE TABLE_SCHEMA=DATABASE() AND TABLE_NAME IN ('EventType','EventTypeDetail')
ORDER BY TABLE_NAME, ORDINAL_POSITION
```

## db/2026-12-06_catalogue_penalites_legacy.sql:60 — SELECT

**Analyse :** Lecture/contrôle de schéma/catalogue : consommation par noms, comptage ou projection ; pas de casse de largeur établie. Voir distinctions et exceptions dans le rapport.

```sql
SELECT COUNT(*) FROM information_schema.COLUMNS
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
     AND ((COLUMN_NAME IN ('CreatedAt','UpdatedAt') AND DATA_TY
```

## db/2026-12-06_catalogue_penalites_legacy.sql:64 — SELECT

**Analyse :** Lecture/contrôle de schéma/catalogue : consommation par noms, comptage ou projection ; pas de casse de largeur établie. Voir distinctions et exceptions dans le rapport.

```sql
SELECT COUNT(*) FROM information_schema.COLUMNS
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
)
```

## db/2026-12-06_catalogue_penalites_legacy.sql:68 — SELECT

**Analyse :** Lecture/contrôle de schéma/catalogue : consommation par noms, comptage ou projection ; pas de casse de largeur établie. Voir distinctions et exceptions dans le rapport.

```sql
SELECT COUNT(*) FROM information_schema.COLUMNS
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
)
```

## db/2026-12-06_catalogue_penalites_legacy.sql:71 — SELECT

**Analyse :** Lecture/contrôle de schéma/catalogue : consommation par noms, comptage ou projection ; pas de casse de largeur établie. Voir distinctions et exceptions dans le rapport.

```sql
SELECT COUNT(*) FROM information_schema.COLUMNS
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
)
```

## db/2026-12-06_catalogue_penalites_legacy.sql:77 — SELECT

**Analyse :** Lecture/contrôle de schéma/catalogue : consommation par noms, comptage ou projection ; pas de casse de largeur établie. Voir distinctions et exceptions dans le rapport.

```sql
SELECT 1 FROM information_schema.COLUMNS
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
)
```

## db/2026-12-06_catalogue_penalites_legacy.sql:80 — SELECT

**Analyse :** Lecture/contrôle de schéma/catalogue : consommation par noms, comptage ou projection ; pas de casse de largeur établie. Voir distinctions et exceptions dans le rapport.

```sql
SELECT 1 FROM information_schema.COLUMNS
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
)
```

## db/2026-12-06_catalogue_penalites_legacy.sql:86 — SELECT

**Analyse :** Lecture/contrôle de schéma/catalogue : consommation par noms, comptage ou projection ; pas de casse de largeur établie. Voir distinctions et exceptions dans le rapport.

```sql
SELECT 1 FROM information_schema.COLUMNS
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
)
```

## db/2026-12-06_catalogue_penalites_legacy.sql:92 — SELECT

**Analyse :** Lecture/contrôle de schéma/catalogue : consommation par noms, comptage ou projection ; pas de casse de largeur établie. Voir distinctions et exceptions dans le rapport.

```sql
SELECT 1 FROM information_schema.COLUMNS
   WHERE TABLE_SCHEMA=DATABASE() AND TABLE_NAME='EventTypeDetail'
     AND ((COLUMN_NAME IN ('CreatedAt','UpdatedAt') AND DATA_TYPE NOT IN ('datetime','timestamp'))
       OR (COLUMN_NAME IN ('CreatedBy','UpdatedBy') AND
           (DATA_TYPE NOT IN ('varchar','char','text') OR CHARACTER_MAXIMUM_LENGTH < 16))))
)
```

## db/2026-12-06_catalogue_penalites_legacy.sql:100 — SELECT

**Analyse :** Lecture/contrôle de schéma/catalogue : consommation par noms, comptage ou projection ; pas de casse de largeur établie. Voir distinctions et exceptions dans le rapport.

```sql
SELECT GROUP_CONCAT(CONCAT(', `',COLUMN_NAME,'`') ORDER BY ORDINAL_POSITION SEPARATOR ''),
       GROUP_CONCAT(CONCAT(', ', CASE
         WHEN COLUMN_NAME IN ('CreatedAt','UpdatedAt') THEN 'NOW()'
         WHEN COLUMN_NAME IN ('CreatedBy','UpdatedBy') THEN QUOTE('Catalogue Legacy')
         ELSE 'NULL' END) ORDER BY ORDINAL_POSITION SEPARATOR '')
INTO @catalogue_colonnes, @catalogue_valeurs
FROM information_schema.COLUMNS
WHERE TABLE_SCHEMA=DATABASE() AND TABLE_NAME='EventTypeDetail'
  AND COLUMN_NAME IN ('CreatedAt','UpdatedAt','CreatedBy','UpdatedBy','GameValue','PlayerValue')
```

## db/2026-12-06_catalogue_penalites_legacy.sql:125 — INSERT INTO

**Analyse :** Lecture/contrôle de schéma/catalogue : consommation par noms, comptage ou projection ; pas de casse de largeur établie. Voir distinctions et exceptions dans le rapport.

```sql
INSERT INTO EventTypeDetail (`Code`,`Subcode`,`SportID`,`Description`',
    COALESCE(@catalogue_colonnes,''),') SELECT 4, c.Subcode, @catalogue_sport, c.Description',
    COALESCE(@catalogue_valeurs,''),
    ' FROM tmp_catalogue_penalites_legacy c LEFT JOIN EventTypeDetail ON EventTypeDetail.Code=4',
    ' AND EventTypeDetail.Subcode=c.Subcode AND EventTypeDetail.SportID=@catalogue_sport',
    ' WHERE EventTypeDetail.EventTypeDetailId IS NULL'),
  'SELECT ''AUCUNE INSERTION : schéma incompatible, type Code=4 absent ou sport ambigu. Consulter le diagnostic.'' AS diagnostic')
```

## db/2026-12-06_catalogue_penalites_legacy.sql:126 — SELECT

**Analyse :** Lecture/contrôle de schéma/catalogue : consommation par noms, comptage ou projection ; pas de casse de largeur établie. Voir distinctions et exceptions dans le rapport.

```sql
SELECT 4, c.Subcode, @catalogue_sport, c.Description',
    COALESCE(@catalogue_valeurs,''),
    ' FROM tmp_catalogue_penalites_legacy c LEFT JOIN EventTypeDetail ON EventTypeDetail.Code=4',
    ' AND EventTypeDetail.Subcode=c.Subcode AND EventTypeDetail.SportID=@catalogue_sport',
    ' WHERE EventTypeDetail.EventTypeDetailId IS NULL'),
  'SELECT ''AUCUNE INSERTION : schéma incompatible, type Code=4 absent ou sport ambigu. Consulter le diagnostic.'' AS diagnostic')
```

## db/2026-12-06_catalogue_penalites_legacy_verification.sql:54 — SELECT

**Analyse :** Lecture/contrôle de schéma/catalogue : consommation par noms, comptage ou projection ; pas de casse de largeur établie. Voir distinctions et exceptions dans le rapport.

```sql
SELECT s.SportID, c.Subcode, c.Description AS description_historique,
       COUNT(d.EventTypeDetailId) AS nb_lignes,
       GROUP_CONCAT(d.EventTypeDetailId ORDER BY d.EventTypeDetailId) AS identifiants_existants
FROM (SELECT DISTINCT SportID FROM EventType WHERE Code=4 AND SportID>0) s
CROSS JOIN tmp_catalogue_penalites_legacy c
LEFT JOIN EventTypeDetail d ON d.Code=4 AND d.Subcode=c.Subcode AND d.SportID=s.SportID
GROUP BY s.SportID,c.Subcode,c.Description ORDER BY s.SportID,c.Subcode
```

## db/2026-12-06_catalogue_penalites_legacy_verification.sql:57 — SELECT

**Analyse :** Lecture/contrôle de schéma/catalogue : consommation par noms, comptage ou projection ; pas de casse de largeur établie. Voir distinctions et exceptions dans le rapport.

```sql
SELECT DISTINCT SportID FROM EventType WHERE Code=4 AND SportID>0) s
CROSS JOIN tmp_catalogue_penalites_legacy c
LEFT JOIN EventTypeDetail d ON d.Code=4 AND d.Subcode=c.Subcode AND d.SportID=s.SportID
GROUP BY s.SportID,c.Subcode,c.Description ORDER BY s.SportID,c.Subcode
```

## db/2026-12-06_catalogue_penalites_legacy_verification.sql:63 — SELECT

**Analyse :** Lecture/contrôle de schéma/catalogue : consommation par noms, comptage ou projection ; pas de casse de largeur établie. Voir distinctions et exceptions dans le rapport.

```sql
SELECT s.SportID, c.Subcode, COUNT(d.EventTypeDetailId) AS nb_lignes
FROM (SELECT DISTINCT SportID FROM EventType WHERE Code=4 AND SportID>0) s
CROSS JOIN tmp_catalogue_penalites_legacy c
LEFT JOIN EventTypeDetail d ON d.Code=4 AND d.Subcode=c.Subcode AND d.SportID=s.SportID
GROUP BY s.SportID,c.Subcode HAVING COUNT(d.EventTypeDetailId) <> 1
```

## db/2026-12-06_catalogue_penalites_legacy_verification.sql:64 — SELECT

**Analyse :** Lecture/contrôle de schéma/catalogue : consommation par noms, comptage ou projection ; pas de casse de largeur établie. Voir distinctions et exceptions dans le rapport.

```sql
SELECT DISTINCT SportID FROM EventType WHERE Code=4 AND SportID>0) s
CROSS JOIN tmp_catalogue_penalites_legacy c
LEFT JOIN EventTypeDetail d ON d.Code=4 AND d.Subcode=c.Subcode AND d.SportID=s.SportID
GROUP BY s.SportID,c.Subcode HAVING COUNT(d.EventTypeDetailId) <> 1
```

## db/2026-12-06_catalogue_penalites_legacy_verification.sql:71 — SELECT

**Analyse :** Lecture/contrôle de schéma/catalogue : consommation par noms, comptage ou projection ; pas de casse de largeur établie. Voir distinctions et exceptions dans le rapport.

```sql
SELECT d.EventTypeDetailId,d.SportID,d.Subcode,d.Description AS description_existante,
       c.Description AS description_historique
FROM EventTypeDetail d JOIN tmp_catalogue_penalites_legacy c ON c.Subcode=d.Subcode
WHERE d.Code=4 AND CASE WHEN JSON_VALID(d.Description)
  THEN BINARY JSON_UNQUOTE(JSON_EXTRACT(d.Description,'$.fr'))
       <=> BINARY JSON_UNQUOTE(JSON_EXTRACT(c.Description,'$.fr')) ELSE 0 END = 0
```

## db/2026-12-06_catalogue_penalites_legacy_verification.sql:79 — SELECT

**Analyse :** Lecture/contrôle de schéma/catalogue : consommation par noms, comptage ou projection ; pas de casse de largeur établie. Voir distinctions et exceptions dans le rapport.

```sql
SELECT Code,Subcode,SportID,COUNT(*) AS nb_lignes FROM EventTypeDetail
WHERE Code=4 GROUP BY Code,Subcode,SportID HAVING COUNT(*)>1
```

## db/2026-12-06_catalogue_penalites_legacy_verification.sql:82 — SELECT

**Analyse :** Lecture/contrôle de schéma/catalogue : consommation par noms, comptage ou projection ; pas de casse de largeur établie. Voir distinctions et exceptions dans le rapport.

```sql
SELECT d.* FROM EventTypeDetail d LEFT JOIN tmp_catalogue_penalites_legacy c ON c.Subcode=d.Subcode
WHERE d.Code=4 AND c.Subcode IS NULL
```

## db/2026-12-06_catalogue_penalites_legacy_verification.sql:85 — SELECT

**Analyse :** Lecture/contrôle de schéma/catalogue : consommation par noms, comptage ou projection ; pas de casse de largeur établie. Voir distinctions et exceptions dans le rapport.

```sql
SELECT 'EventType' AS origine,Code,Subcode,SportID FROM EventType
WHERE Code=4 AND Subcode IN (1,3,4,10,27)
UNION ALL
SELECT 'EventTypeDetail',Code,Subcode,SportID FROM EventTypeDetail
WHERE Code=4 AND Subcode IN (1,3,4,10,27)
ORDER BY SportID,Subcode,origine
```

## db/2026-12-06_catalogue_penalites_legacy_verification.sql:88 — SELECT

**Analyse :** Lecture/contrôle de schéma/catalogue : consommation par noms, comptage ou projection ; pas de casse de largeur établie. Voir distinctions et exceptions dans le rapport.

```sql
SELECT 'EventTypeDetail',Code,Subcode,SportID FROM EventTypeDetail
WHERE Code=4 AND Subcode IN (1,3,4,10,27)
ORDER BY SportID,Subcode,origine
```

## intranet/scriptsintranet/getGenerique.php:26 — SELECT

**Analyse :** Lecture/contrôle de schéma/catalogue : consommation par noms, comptage ou projection ; pas de casse de largeur établie. Voir distinctions et exceptions dans le rapport.

```sql
SELECT *
						FROM $table
						 WHERE 1")or die(mysql_error())
```

## intranet/scriptsintranet/setGenerique.php:42 — INSERT INTO

**Analyse :** Liste de colonnes ou SET : compatible avec ajout nullable ; nouvelle ligne non marquée. Si recréation, perte de provenance et de références à examiner avec la suppression correspondante.

```sql
INSERT INTO $table ("
```

## intranet/scriptsintranet/setGenerique.php:66 — UPDATE

**Analyse :** Élevé après publication si cible publiée : mutation/suppression hors journal ; compatible avec la seule colonne nullable.

```sql
UPDATE $table SET "
```

## scriptserveur/abonneJoueurDansLigue.php:124 — UPDATE

**Analyse :** Commentaire PHP : inactif dans cet état.

```sql
UPDATE TableEvenement0 SET chrono = {$Event['tempChrono']} WHERE event_id = {$Event['event_id']}")
//	or die(mysql_error())
```

## scriptserveur/changeJoueurDeLigue.php:122 — UPDATE

**Analyse :** Commentaire PHP : inactif dans cet état.

```sql
UPDATE TableEvenement0 SET chrono = {$Event['tempChrono']} WHERE event_id = {$Event['event_id']}")
//	or die(mysql_error())
```

## scriptserveur/elimineDoublons.php:26 — SELECT

**Analyse :** Lecture/contrôle de schéma/catalogue : consommation par noms, comptage ou projection ; pas de casse de largeur établie. Voir distinctions et exceptions dans le rapport.

```sql
SELECT * FROM TableEvenement0 
								WHERE code = 0
								AND chrono>='{$heureLimite}' 
								order by chrono ASC
							 ")
```

## scriptserveur/elimineDoublons.php:78 — DELETE FROM

**Analyse :** Élevé après publication si cible publiée : mutation/suppression hors journal ; compatible avec la seule colonne nullable.

```sql
DELETE FROM TableEvenement0 
							WHERE event_id='{$val}'
							 ")
```

## scriptserveur/JoueurDeEquipeALigue.php:103 — UPDATE

**Analyse :** Commentaire PHP : inactif dans cet état.

```sql
UPDATE TableEvenement0 SET chrono = {$Event['tempChrono']} WHERE event_id = {$Event['event_id']}")
//	or die(mysql_error())
```

## scriptserveur/normaliseChrono.php:105 — SELECT

**Analyse :** Lecture/contrôle de schéma/catalogue : consommation par noms, comptage ou projection ; pas de casse de largeur établie. Voir distinctions et exceptions dans le rapport.

```sql
SELECT * FROM TableEvenement0") 
//WHERE (equipe_event_id = 5 or equipe_event_id =6 or equipe_event_id =10) and tempChrono>10000")
or die(mysql_error())
```

## scriptserveur/normaliseChrono.php:118 — UPDATE

**Analyse :** Commentaire PHP : inactif dans cet état.

```sql
UPDATE TableEvenement0 SET tempChrono = $Event['chrono'] WHERE event_id = {$Event['event_id']}")
//				or die(mysql_error())
```

## scriptserveur/normaliseChrono.php:121 — UPDATE

**Analyse :** Commentaire PHP : inactif dans cet état.

```sql
UPDATE TableEvenement0 SET chrono = {$Event['tempChrono']} WHERE event_id = {$Event['event_id']}")
//	or die(mysql_error())
```

## scriptserveur/normalisePJ.php:123 — UPDATE

**Analyse :** Commentaire PHP : inactif dans cet état.

```sql
UPDATE TableEvenement0 SET tempChrono = $Event['chrono'] WHERE event_id = {$Event['event_id']}")
//				or die(mysql_error())
```

## scriptserveur/normalisePJ.php:126 — UPDATE

**Analyse :** Commentaire PHP : inactif dans cet état.

```sql
UPDATE TableEvenement0 SET chrono = {$Event['tempChrono']} WHERE event_id = {$Event['event_id']}")
//	or die(mysql_error())
```

## scriptserveur/normaliseReferenceVideos.php:56 — SELECT

**Analyse :** Lecture/contrôle de schéma/catalogue : consommation par noms, comptage ou projection ; pas de casse de largeur établie. Voir distinctions et exceptions dans le rapport.

```sql
SELECT * FROM TableEvenement0
           INNER JOIN TableMatch
           on (TableEvenement0.match_event_id=TableMatch.matchIdRef)
                where (match_id='{$Video['nomMatch']}')  AND chrono<('{$Video['chrono']}'+20000) ORDER BY chrono DESC Limit 0,1
        ") or die(mysqli_error($conn)) 
```

## scriptserveur/normaliseReferenceVideos.php:104 — SELECT

**Analyse :** Commentaire PHP : inactif dans cet état.

```sql
SELECT * FROM TableEvenement0
           INNER JOIN TableMatch
           on (TableEvenement0.match_event_id=TableMatch.matchIdRef)
                where match_id='{$Video['nomMatch']}' AND chrono<('{$Video['chrono']}'+20000) ORDER BY chrono DESC Limit 0,1
        ") 
```

## scriptserveur/normaliseUniteSpeciale.php:45 — SELECT

**Analyse :** Lecture/contrôle de schéma/catalogue : consommation par noms, comptage ou projection ; pas de casse de largeur établie. Voir distinctions et exceptions dans le rapport.

```sql
SELECT souscode, chrono FROM TableEvenement0 WHERE code=0 AND souscode!=0")
or die(mysql_error())
```

## scriptserveur/normaliseUniteSpeciale.php:51 — UPDATE

**Analyse :** Élevé après publication si cible publiée : mutation/suppression hors journal ; compatible avec la seule colonne nullable.

```sql
UPDATE TableEvenement0 SET souscode={$rang['souscode']} WHERE chrono = '{$rang['chrono']}' AND code=1 ")
or die(mysql_error())
```

## scriptserveur/retroAssocieVids.php:71 — SELECT

**Analyse :** Lecture/contrôle de schéma/catalogue : consommation par noms, comptage ou projection ; pas de casse de largeur établie. Voir distinctions et exceptions dans le rapport.

```sql
SELECT chrono,event_id
		FROM TableEvenement0
		ORDER BY ABS(chrono - '{$rangVid['chrono']}')
		LIMIT 1"
```

## scriptsphp/actualiseMatchs.php:267 — SELECT

**Analyse :** Lecture/contrôle de schéma/catalogue : consommation par noms, comptage ou projection ; pas de casse de largeur établie. Voir distinctions et exceptions dans le rapport.

```sql
SELECT * 
								FROM TableEvenement0 
								WHERE equipe_event_id = '{$nomEq[$Ine]}'
								AND code=3 
								GROUP BY match_event_id")
or die(mysql_error())
```

## scriptsphp/actualiseMatchs.php:324 — SELECT

**Analyse :** Lecture/contrôle de schéma/catalogue : consommation par noms, comptage ou projection ; pas de casse de largeur établie. Voir distinctions et exceptions dans le rapport.

```sql
SELECT equipe_event_id, chrono, event_id ,joueur_event_ref
									FROM TableEvenement0 
								WHERE match_event_id = '{$aEnr[$Iae]}' AND code=10 AND souscode=0")
```

## scriptsphp/actualiseMatchs.php:340 — SELECT

**Analyse :** Commentaire PHP : inactif dans cet état.

```sql
SELECT equipe_event_id 
									FROM TableEvenement0 
								WHERE match_event_id = '{$aEnr[$Iae]}' AND code=10 AND souscode=0")
```

## scriptsphp/actualiseMatchs.php:362 — SELECT

**Analyse :** Lecture/contrôle de schéma/catalogue : consommation par noms, comptage ou projection ; pas de casse de largeur établie. Voir distinctions et exceptions dans le rapport.

```sql
SELECT MAX(souscode) 
								FROM TableEvenement0 
								WHERE match_event_id = '{$aEnr[$Iae]}' 
								AND (code=11 OR code =10)")
		or die(mysql_error())
```

## scriptsphp/actualiseMatchs.php:378 — SELECT

**Analyse :** Lecture/contrôle de schéma/catalogue : consommation par noms, comptage ou projection ; pas de casse de largeur établie. Voir distinctions et exceptions dans le rapport.

```sql
SELECT * 
								FROM TableEvenement0 
								WHERE match_event_id = '{$aEnr[$Iae]}' 
								AND code=10 
								AND souscode=10")
		or die(mysql_error())
```

## scriptsphp/actualiseMatchs.php:388 — SELECT

**Analyse :** Lecture/contrôle de schéma/catalogue : consommation par noms, comptage ou projection ; pas de casse de largeur établie. Voir distinctions et exceptions dans le rapport.

```sql
SELECT * 
								FROM TableEvenement0 
								WHERE match_event_id = '{$aEnr[$Iae]}' 
									AND code=0 
									AND equipe_event_id =  '{$eDom}'")
		or die(mysql_error())
```

## scriptsphp/actualiseMatchs.php:395 — SELECT

**Analyse :** Lecture/contrôle de schéma/catalogue : consommation par noms, comptage ou projection ; pas de casse de largeur établie. Voir distinctions et exceptions dans le rapport.

```sql
SELECT * 
								FROM TableEvenement0 
								WHERE match_event_id = '{$aEnr[$Iae]}' 
									AND code=0 
									AND equipe_event_id = '{$eVis}'")
		or die(mysql_error())
```

## scriptsphp/actualiseMatchs.php:422 — SELECT

**Analyse :** Lecture/contrôle de schéma/catalogue : consommation par noms, comptage ou projection ; pas de casse de largeur établie. Voir distinctions et exceptions dans le rapport.

```sql
SELECT  * FROM TableEvenement0 
										WHERE match_event_id = '{$aEnr[$Iae]}' AND code=2 AND souscode=1") or die(mysql_error())
```

## scriptsphp/ajouteVideos.php:55 — SELECT

**Analyse :** Lecture/contrôle de schéma/catalogue : consommation par noms, comptage ou projection ; pas de casse de largeur établie. Voir distinctions et exceptions dans le rapport.

```sql
SELECT event_id FROM TableEvenement0 WHERE " . implode(' AND ', $conditions)
        . " ORDER BY ABS(chrono-'{$chronoDemande}') ASC LIMIT 0,1"
```

## scriptsphp/calculeMatch.php:193 — SELECT

**Analyse :** Lecture/contrôle de schéma/catalogue : consommation par noms, comptage ou projection ; pas de casse de largeur établie. Voir distinctions et exceptions dans le rapport.

```sql
SELECT * 
								FROM TableEvenement0 
								WHERE equipe_event_id = '{$nomEq[$Ine]}' 
								GROUP BY match_event_id")
or die(mysqli_error($conn))
```

## scriptsphp/calculeMatch.php:246 — SELECT

**Analyse :** Lecture/contrôle de schéma/catalogue : consommation par noms, comptage ou projection ; pas de casse de largeur établie. Voir distinctions et exceptions dans le rapport.

```sql
SELECT equipe_event_id, chrono, event_id ,joueur_event_ref
									FROM TableEvenement0 
								WHERE match_event_id = '{$aEnr[$Iae]}' AND code=10 AND souscode=0")
```

## scriptsphp/calculeMatch.php:262 — SELECT

**Analyse :** Commentaire PHP : inactif dans cet état.

```sql
SELECT equipe_event_id 
									FROM TableEvenement0 
								WHERE match_event_id = '{$aEnr[$Iae]}' AND code=10 AND souscode=0")
```

## scriptsphp/calculeMatch.php:289 — SELECT

**Analyse :** Lecture/contrôle de schéma/catalogue : consommation par noms, comptage ou projection ; pas de casse de largeur établie. Voir distinctions et exceptions dans le rapport.

```sql
SELECT MAX(souscode) 
								FROM TableEvenement0 
								WHERE match_event_id = '{$aEnr[$Iae]}' 
								AND code=11")
		or die(mysqli_error($conn))
```

## scriptsphp/calculeMatch.php:305 — SELECT

**Analyse :** Lecture/contrôle de schéma/catalogue : consommation par noms, comptage ou projection ; pas de casse de largeur établie. Voir distinctions et exceptions dans le rapport.

```sql
SELECT * 
								FROM TableEvenement0 
								WHERE match_event_id = '{$aEnr[$Iae]}' 
								AND code=10 
								AND souscode=10")
		or die(mysqli_error($conn))
```

## scriptsphp/calculeMatch.php:315 — SELECT

**Analyse :** Lecture/contrôle de schéma/catalogue : consommation par noms, comptage ou projection ; pas de casse de largeur établie. Voir distinctions et exceptions dans le rapport.

```sql
SELECT * 
								FROM TableEvenement0 
								WHERE match_event_id = '{$aEnr[$Iae]}' 
									AND code=0 
									AND equipe_event_id =  '{$eDom}'")
		or die(mysqli_error($conn))
```

## scriptsphp/calculeMatch.php:322 — SELECT

**Analyse :** Lecture/contrôle de schéma/catalogue : consommation par noms, comptage ou projection ; pas de casse de largeur établie. Voir distinctions et exceptions dans le rapport.

```sql
SELECT * 
								FROM TableEvenement0 
								WHERE match_event_id = '{$aEnr[$Iae]}' 
									AND code=0 
									AND equipe_event_id = '{$eVis}'")
		or die(mysqli_error($conn))
```

## scriptsphp/calculeMatch.php:342 — SELECT

**Analyse :** Lecture/contrôle de schéma/catalogue : consommation par noms, comptage ou projection ; pas de casse de largeur établie. Voir distinctions et exceptions dans le rapport.

```sql
SELECT  * FROM TableEvenement0 
										WHERE match_event_id = '{$aEnr[$Iae]}' AND code=2 AND souscode=1") or die(mysqli_error($conn))
```

## scriptsphp/calculeMatch2.php:177 — SELECT

**Analyse :** Lecture/contrôle de schéma/catalogue : consommation par noms, comptage ou projection ; pas de casse de largeur établie. Voir distinctions et exceptions dans le rapport.

```sql
SELECT * 
								FROM TableEvenement0 
								WHERE equipe_event_id = '{$nomEq[$Ine]}' 
								GROUP BY match_event_id")
or die(mysqli_error($connCM))
```

## scriptsphp/calculeMatch2.php:230 — SELECT

**Analyse :** Lecture/contrôle de schéma/catalogue : consommation par noms, comptage ou projection ; pas de casse de largeur établie. Voir distinctions et exceptions dans le rapport.

```sql
SELECT equipe_event_id, chrono, event_id ,joueur_event_ref
									FROM TableEvenement0 
								WHERE match_event_id = '{$aEnr[$Iae]}' AND code=10 AND souscode=0")
```

## scriptsphp/calculeMatch2.php:246 — SELECT

**Analyse :** Commentaire PHP : inactif dans cet état.

```sql
SELECT equipe_event_id 
									FROM TableEvenement0 
								WHERE match_event_id = '{$aEnr[$Iae]}' AND code=10 AND souscode=0")
```

## scriptsphp/calculeMatch2.php:273 — SELECT

**Analyse :** Lecture/contrôle de schéma/catalogue : consommation par noms, comptage ou projection ; pas de casse de largeur établie. Voir distinctions et exceptions dans le rapport.

```sql
SELECT MAX(souscode) 
								FROM TableEvenement0 
								WHERE match_event_id = '{$aEnr[$Iae]}' 
								AND code=11")
		or die(mysqli_error($connCM))
```

## scriptsphp/calculeMatch2.php:294 — SELECT

**Analyse :** Lecture/contrôle de schéma/catalogue : consommation par noms, comptage ou projection ; pas de casse de largeur établie. Voir distinctions et exceptions dans le rapport.

```sql
SELECT * 
								FROM TableEvenement0 
								WHERE match_event_id = '{$aEnr[$Iae]}' 
								AND code=10 
								AND souscode=10")
		or die(mysqli_error($connCM))
```

## scriptsphp/calculeMatch2.php:304 — SELECT

**Analyse :** Lecture/contrôle de schéma/catalogue : consommation par noms, comptage ou projection ; pas de casse de largeur établie. Voir distinctions et exceptions dans le rapport.

```sql
SELECT * 
								FROM TableEvenement0 
								WHERE match_event_id = '{$aEnr[$Iae]}' 
									AND code=0 
									AND equipe_event_id =  '{$eDom}'")
		or die(mysqli_error($connCM))
```

## scriptsphp/calculeMatch2.php:311 — SELECT

**Analyse :** Lecture/contrôle de schéma/catalogue : consommation par noms, comptage ou projection ; pas de casse de largeur établie. Voir distinctions et exceptions dans le rapport.

```sql
SELECT * 
								FROM TableEvenement0 
								WHERE match_event_id = '{$aEnr[$Iae]}' 
									AND code=0 
									AND equipe_event_id = '{$eVis}'")
		or die(mysqli_error($connCM))
```

## scriptsphp/calculeMatch2.php:331 — SELECT

**Analyse :** Lecture/contrôle de schéma/catalogue : consommation par noms, comptage ou projection ; pas de casse de largeur établie. Voir distinctions et exceptions dans le rapport.

```sql
SELECT  * FROM TableEvenement0 
										WHERE match_event_id = '{$aEnr[$Iae]}' AND code=2 AND souscode=1") or die(mysqli_error($connCM))
```

## scriptsphp/calculeUnMatch.old.php:39 — SELECT

**Analyse :** Copie historique : disponibilité sur le serveur inconnue ; mêmes effets si exécutée.

```sql
SELECT MAX(souscode) as sc
								FROM TableEvenement0 
								WHERE match_event_id = '{$matchIdRef}' 
								AND code=11") or die(mysqli_error($connC1M))
```

## scriptsphp/calculeUnMatch.old.php:62 — SELECT

**Analyse :** Copie historique : disponibilité sur le serveur inconnue ; mêmes effets si exécutée.

```sql
SELECT * 
								FROM TableEvenement0 
								WHERE match_event_id = '{$matchIdRef}' 
								AND code=10 
								AND souscode=10") or die(mysqli_error($connC1M))
```

## scriptsphp/calculeUnMatch.old.php:70 — SELECT

**Analyse :** Copie historique : disponibilité sur le serveur inconnue ; mêmes effets si exécutée.

```sql
SELECT * 
								FROM TableEvenement0 
								WHERE match_event_id = '{$matchIdRef}' 
									AND code=0 
									AND equipe_event_id =  '{$eDom}'") or die(mysqli_error($connC1M))
```

## scriptsphp/calculeUnMatch.old.php:76 — SELECT

**Analyse :** Copie historique : disponibilité sur le serveur inconnue ; mêmes effets si exécutée.

```sql
SELECT * 
								FROM TableEvenement0 
								WHERE match_event_id = '{$matchIdRef}' 
									AND code=0 
									AND equipe_event_id = '{$eVis}'") or die(mysqli_error($connC1M))
```

## scriptsphp/calculeUnMatch.old.php:90 — SELECT

**Analyse :** Copie historique : disponibilité sur le serveur inconnue ; mêmes effets si exécutée.

```sql
SELECT  * FROM TableEvenement0 
										WHERE match_event_id = '{$matchIdRef}' AND code=2 AND souscode=1") or die(mysqli_error($connC1M))
```

## scriptsphp/calculeUnMatch.php:91 — SELECT

**Analyse :** Lecture/contrôle de schéma/catalogue : consommation par noms, comptage ou projection ; pas de casse de largeur établie. Voir distinctions et exceptions dans le rapport.

```sql
SELECT MAX(souscode) as sc
                                FROM TableEvenement0 
                                WHERE match_event_id = '{$matchIdRef}' 
                                AND code=11") or die(mysqli_error($conn))
```

## scriptsphp/calculeUnMatch.php:112 — SELECT

**Analyse :** Lecture/contrôle de schéma/catalogue : consommation par noms, comptage ou projection ; pas de casse de largeur établie. Voir distinctions et exceptions dans le rapport.

```sql
SELECT * 
                                FROM TableEvenement0 
                                WHERE match_event_id = '{$matchIdRef}' 
                                AND code=10 
                                AND souscode=10") or die(mysqli_error($conn))
```

## scriptsphp/calculeUnMatch.php:119 — SELECT

**Analyse :** Lecture/contrôle de schéma/catalogue : consommation par noms, comptage ou projection ; pas de casse de largeur établie. Voir distinctions et exceptions dans le rapport.

```sql
SELECT TableEvenement0.*,EventType.GameValue 
FROM TableEvenement0 
JOIN EventType 
   ON (TableEvenement0.code=EventType.Code)
   WHERE match_event_id = '{$matchIdRef}' 
    AND GameValue>0 
    AND equipe_event_id =  '{$eDom}'"
```

## scriptsphp/calculeUnMatch.php:128 — SELECT

**Analyse :** Lecture/contrôle de schéma/catalogue : consommation par noms, comptage ou projection ; pas de casse de largeur établie. Voir distinctions et exceptions dans le rapport.

```sql
SELECT TableEvenement0.*,EventType.GameValue
                                FROM TableEvenement0 
                                JOIN EventType 
                                   ON (TableEvenement0.code=EventType.Code)
                                   WHERE match_event_id = '{$matchIdRef}' 
                                    AND GameValue>0 
                                    AND equipe_event_id = '{$eVis}'") or die(mysqli_error($conn))
```

## scriptsphp/calculeUnMatch.php:151 — SELECT

**Analyse :** Lecture/contrôle de schéma/catalogue : consommation par noms, comptage ou projection ; pas de casse de largeur établie. Voir distinctions et exceptions dans le rapport.

```sql
SELECT  * FROM TableEvenement0 
                                        WHERE match_event_id = '{$matchIdRef}' AND code=2 AND souscode=1") or die(mysqli_error($conn))
```

## scriptsphp/customCalculPoints.php:70 — SELECT

**Analyse :** Lecture/contrôle de schéma/catalogue : consommation par noms, comptage ou projection ; pas de casse de largeur établie. Voir distinctions et exceptions dans le rapport.

```sql
SELECT * 
FROM TableMatch 
INNER JOIN(
  SELECT match_event_id,code,souscode
    FROM TableEvenement0 
    WHERE code=11 OR code =10
    ORDER BY match_event_id, code DESC, souscode DESC
) AS s1 
	ON (TableMatch.matchIdRef=s1.match_event_id)
							WHERE (eq_dom = '{$equipe[$IeCC]['id']}' OR eq_vis = '{$equipe[$IeCC]['id']}' )
								AND statut='F'
    GROUP BY match_event_id ") or die(mysql_error())
```

## scriptsphp/customCalculPoints.php:73 — SELECT

**Analyse :** Lecture/contrôle de schéma/catalogue : consommation par noms, comptage ou projection ; pas de casse de largeur établie. Voir distinctions et exceptions dans le rapport.

```sql
SELECT match_event_id,code,souscode
    FROM TableEvenement0 
    WHERE code=11 OR code =10
    ORDER BY match_event_id, code DESC, souscode DESC
) AS s1 
	ON (TableMatch.matchIdRef=s1.match_event_id)
							WHERE (eq_dom = '{$equipe[$IeCC]['id']}' OR eq_vis = '{$equipe[$IeCC]['id']}' )
								AND statut='F'
    GROUP BY match_event_id ") or die(mysql_error())
```

## scriptsphp/customCalculPoints.php:91 — SELECT

**Analyse :** Lecture/contrôle de schéma/catalogue : consommation par noms, comptage ou projection ; pas de casse de largeur établie. Voir distinctions et exceptions dans le rapport.

```sql
SELECT * 
		FROM TableEvenement0
		    WHERE (code=11 OR code =10 OR code =0 OR code =4)
		    AND match_event_id = '{$rangeeMatch['match_event_id']}'
							ORDER BY chrono ASC, code DESC, souscode DESC
		 ") or die(mysql_error())
```

## scriptsphp/customCalculPoints.php:188 — SELECT

**Analyse :** Lecture/contrôle de schéma/catalogue : consommation par noms, comptage ou projection ; pas de casse de largeur établie. Voir distinctions et exceptions dans le rapport.

```sql
SELECT * 
FROM TableMatch 
INNER JOIN(
  SELECT match_event_id,code,souscode
    FROM TableEvenement0 
    WHERE code=11 OR code =10
    ORDER BY match_event_id, code DESC, souscode DESC
) AS s1 
	ON (TableMatch.matchIdRef=s1.match_event_id)
							WHERE eq_dom = '{$equipe[$IeCC]['id']}' 
								AND statut='F'
    GROUP BY match_event_id ") or die(mysql_error())
```

## scriptsphp/customCalculPoints.php:191 — SELECT

**Analyse :** Lecture/contrôle de schéma/catalogue : consommation par noms, comptage ou projection ; pas de casse de largeur établie. Voir distinctions et exceptions dans le rapport.

```sql
SELECT match_event_id,code,souscode
    FROM TableEvenement0 
    WHERE code=11 OR code =10
    ORDER BY match_event_id, code DESC, souscode DESC
) AS s1 
	ON (TableMatch.matchIdRef=s1.match_event_id)
							WHERE eq_dom = '{$equipe[$IeCC]['id']}' 
								AND statut='F'
    GROUP BY match_event_id ") or die(mysql_error())
```

## scriptsphp/customCalculPoints.php:228 — SELECT

**Analyse :** Lecture/contrôle de schéma/catalogue : consommation par noms, comptage ou projection ; pas de casse de largeur établie. Voir distinctions et exceptions dans le rapport.

```sql
SELECT * 
FROM TableMatch 
INNER JOIN(
  SELECT match_event_id,code,souscode
    FROM TableEvenement0 
    WHERE code=11 OR code =10
    ORDER BY match_event_id, code DESC, souscode DESC
) AS s1 
	ON (TableMatch.matchIdRef=s1.match_event_id)
							WHERE eq_vis = '{$equipe[$IeCC]['id']}' 
								AND statut='F'
    GROUP BY match_event_id ") or die(mysql_error())
```

## scriptsphp/customCalculPoints.php:231 — SELECT

**Analyse :** Lecture/contrôle de schéma/catalogue : consommation par noms, comptage ou projection ; pas de casse de largeur établie. Voir distinctions et exceptions dans le rapport.

```sql
SELECT match_event_id,code,souscode
    FROM TableEvenement0 
    WHERE code=11 OR code =10
    ORDER BY match_event_id, code DESC, souscode DESC
) AS s1 
	ON (TableMatch.matchIdRef=s1.match_event_id)
							WHERE eq_vis = '{$equipe[$IeCC]['id']}' 
								AND statut='F'
    GROUP BY match_event_id ") or die(mysql_error())
```

## scriptsphp/fusionne.php:162 — UPDATE

**Analyse :** Élevé après publication si cible publiée : mutation/suppression hors journal ; compatible avec la seule colonne nullable.

```sql
UPDATE TableEvenement0 SET joueur_event_ref='{$joueurAId}' WHERE joueur_event_ref='{$joueurBId}'")
```

## scriptsphp/get3etoiles.php:83 — SELECT

**Analyse :** Lecture/contrôle de schéma/catalogue : consommation par noms, comptage ou projection ; pas de casse de largeur établie. Voir distinctions et exceptions dans le rapport.

```sql
SELECT TableMatch.* 
								FROM TableMatch 
								JOIN Ligue
									ON TableMatch.ligueRef=Ligue.ID_Ligue
								JOIN TableEvenement0
									ON TableMatch.matchIdRef=TableEvenement0.match_event_id
								LEFT JOIN TableEquipe
									ON TableMatch.eq_dom=TableEquipe.equipe_id
								WHERE TableEvenement0.code='10' 
									AND TableEvenement0.souscode='0'
									AND TableMatch.ligueRef='{$ligueId}'
									AND TableMatch.date>'{$premierMatch}'
									AND TableMatch.date<'{$dernierMatch}'
									"
```

## scriptsphp/get3etoiles.php:99 — SELECT

**Analyse :** Lecture/contrôle de schéma/catalogue : consommation par noms, comptage ou projection ; pas de casse de largeur établie. Voir distinctions et exceptions dans le rapport.

```sql
SELECT TableJoueur.*
								FROM TableMatch 
								JOIN Ligue
									ON TableMatch.ligueRef=Ligue.ID_Ligue
								JOIN TableEvenement0
									ON TableMatch.matchIdRef=TableEvenement0.match_event_id
								JOIN TableJoueur
									ON TableEvenement0.joueur_event_ref=TableJoueur.joueur_id
								WHERE TableEvenement0.code='3' 
									AND TableMatch.ligueRef='{$ligueId}'
									AND TableMatch.date>'{$premierMatch}'
									AND TableMatch.date<'{$dernierMatch}'
								GROUP BY TableJoueur.joueur_id
									"
```

## scriptsphp/getEvaluation.php:14 — SELECT

**Analyse :** Lecture/contrôle de schéma/catalogue : consommation par noms, comptage ou projection ; pas de casse de largeur établie. Voir distinctions et exceptions dans le rapport.

```sql
SELECT *
						FROM $table
						 WHERE 1")or die(mysqli_error($conn))
```

## scriptsphp/getEvaluation.php:20 — SELECT

**Analyse :** Lecture/contrôle de schéma/catalogue : consommation par noms, comptage ou projection ; pas de casse de largeur établie. Voir distinctions et exceptions dans le rapport.

```sql
SELECT *
						FROM $table
						 WHERE $ou")or die(mysqli_error($conn))
```

## scriptsphp/getGenerique.php:14 — SELECT

**Analyse :** Modéré dès migration si TableEvenement0 demandée : sérialisation de ligne entière, champ supplémentaire exposé.

```sql
SELECT *
						FROM $table
						 WHERE 1")or die(mysqli_error($conn))
```

## scriptsphp/getGenerique.php:20 — SELECT

**Analyse :** Modéré dès migration si TableEvenement0 demandée : sérialisation de ligne entière, champ supplémentaire exposé.

```sql
SELECT * FROM $table WHERE $ou"
```

## scriptsphp/getVideoEtContexte.php:177 — SELECT

**Analyse :** Lecture/contrôle de schéma/catalogue : consommation par noms, comptage ou projection ; pas de casse de largeur établie. Voir distinctions et exceptions dans le rapport.

```sql
SELECT TableEvenement0.*,TableJoueur.* FROM TableEvenement0 
										JOIN TableJoueur
											ON (TableEvenement0.joueur_event_ref=TableJoueur.joueur_id)
											 WHERE match_event_id = '{$matchID}' AND code = 0 ORDER BY chrono")
or die(mysqli_error($conn))
```

## scriptsphp/getVideoEtContexte.php:236 — SELECT

**Analyse :** Lecture/contrôle de schéma/catalogue : consommation par noms, comptage ou projection ; pas de casse de largeur établie. Voir distinctions et exceptions dans le rapport.

```sql
SELECT TableEvenement0.joueur_event_ref,TableJoueur.* FROM TableEvenement0 
														JOIN TableJoueur
															ON (TableEvenement0.joueur_event_ref=TableJoueur.joueur_id)
														WHERE match_event_id = '{$matchID}'  AND chrono = '{$rangeeEv['chrono']}' AND code = '1'")
				or die(mysqli_error($conn))
```

## scriptsphp/getVideos.php:24 — SELECT

**Analyse :** Lecture/contrôle de schéma/catalogue : consommation par noms, comptage ou projection ; pas de casse de largeur établie. Voir distinctions et exceptions dans le rapport.

```sql
SELECT * 
from TableEvenement0 
INNER JOIN Video 
on
(TableEvenement0.event_id=Video.reference)
where 
(code=0 or code=5) AND 
joueur_event_ref={$joueurId} 
order by tableEvenement0.chrono DESC"
```

## scriptsphp/getVideosParBut.php:44 — SELECT

**Analyse :** Lecture/contrôle de schéma/catalogue : consommation par noms, comptage ou projection ; pas de casse de largeur établie. Voir distinctions et exceptions dans le rapport.

```sql
SELECT * 
			FROM Video
			JOIN TableMatch
				ON (Video.nomMatch = TableMatch.matchIdRef)
			JOIN TableEvenement0
				ON (Video.reference=TableEvenement0.event_id)	
			WHERE ligueRef={$ligueId} And type=0 ORDER BY reference DESC, camId ASC"
```

## scriptsphp/getVideosParBut.php:104 — SELECT

**Analyse :** Lecture/contrôle de schéma/catalogue : consommation par noms, comptage ou projection ; pas de casse de largeur établie. Voir distinctions et exceptions dans le rapport.

```sql
SELECT * 
			FROM Video
			JOIN TableMatch
				ON (Video.nomMatch = TableMatch.matchIdRef)
			JOIN TableEvenement0
				ON (Video.reference=TableEvenement0.event_id)	
			WHERE ligueRef={$ligueId} And type=0 ORDER BY  nbVues DESC, reference DESC, camId ASC"
```

## scriptsphp/getVideosParBut.php:172 — SELECT

**Analyse :** Lecture/contrôle de schéma/catalogue : consommation par noms, comptage ou projection ; pas de casse de largeur établie. Voir distinctions et exceptions dans le rapport.

```sql
SELECT * 
			FROM Video
			JOIN TableMatch
				ON (Video.nomMatch = TableMatch.matchIdRef)
			JOIN TableEvenement0
				ON (Video.reference=TableEvenement0.event_id)	
			WHERE ligueRef={$ligueId} And type=0 ORDER BY eval DESC, reference DESC, camId ASC"
```

## scriptsphp/joueursDansLigueMeneurs.php:193 — SELECT

**Analyse :** Lecture/contrôle de schéma/catalogue : consommation par noms, comptage ou projection ; pas de casse de largeur établie. Voir distinctions et exceptions dans le rapport.

```sql
SELECT TableEvenement0.*, abonJoueurEquipe.*,abonEquipeLigue.ligueId, TableEquipe.nom_equipe,TableEquipe.ficId, 
								 TableJoueur.NomJoueur, TableJoueur.NumeroJoueur ,TableJoueur.ficIdPortrait 
				FROM TableEvenement0 
					INNER JOIN TableJoueur 
						 ON (TableEvenement0.joueur_event_ref=TableJoueur.joueur_id)
					INNER JOIN abonJoueurEquipe 
						 ON (TableEvenement0.joueur_event_ref=abonJoueurEquipe.joueurId)
					INNER JOIN abonEquipeLigue 
						 ON (abonJoueurEquipe.equipeId=abonEquipeLigue.equipeId AND TableEvenement0.equipe_event_id=abonEquipeLigue.equipeId)
						  
					INNER JOIN TableEquipe
						 ON (abonJoueurEquipe.equipeId=TableEquipe.equipe_id) 
						 						 
					WHERE abonJoueurEquipe.debutAbon<='{$dateAbon}'
						AND abonJoueurEquipe.finAbon>'{$dateAbon}'
						AND abonEquipeLigue.debutAbon<='{$dateAbon}'
						AND abonEquipeLigue.finAbon>'{$dateAbon}'
						AND abonEquipeLigue.ligueId = 	{$getLigue}		
						AND abonEquipeLigue.permission<31		
						AND chrono>'{$pmts}'
						AND chrono<'{$dmts}'
						AND code<10
						GROUP BY event_id"
```

## scriptsphp/joueursDansLigueMeneurs.php:242 — SELECT

**Analyse :** Lecture/contrôle de schéma/catalogue : consommation par noms, comptage ou projection ; pas de casse de largeur établie. Voir distinctions et exceptions dans le rapport.

```sql
SELECT TableEvenement0.*, TableJoueur.NomJoueur,TableJoueur.joueur_id,TableJoueur.ficIdPortrait, TableJoueur.NumeroJoueur  
				FROM TableEvenement0 
					LEFT JOIN TableJoueur 
						 ON (TableEvenement0.joueur_event_ref=TableJoueur.joueur_id)
					INNER JOIN abonJoueurLigue 
						 ON (TableEvenement0.joueur_event_ref=abonJoueurLigue.joueurId)
					WHERE  
					   chrono>'{$pmts}'
						AND chrono<'{$dmts}'
						AND abonJoueurLigue.ligueId = 	{$getLigue}		
					 AND code<10
						") or die(mysql_error() . "query stats pers")
```

## scriptsphp/matchsDsSaison.php:168 — SELECT

**Analyse :** Commentaire PHP : inactif dans cet état.

```sql
SELECT TableEquipe.*, Ligue.*, TableMatch.*,TableEvenement0.*
 FROM TableMatch
 JOIN Ligue
 ON TableMatch.ligueRef=Ligue.ID_Ligue
 JOIN TableEvenement0
 ON TableMatch.matchIdRef=TableEvenement0.match_event_id
 LEFT JOIN TableEquipe
 ON TableMatch.eq_dom=TableEquipe.equipe_id
 WHERE TableEvenement0.code='10'
 AND TableEvenement0.souscode='0'
 AND TableMatch.ligueRef='{$ligueId}'
 AND TableMatch.date>'{$premierMatch}'
 AND TableMatch.date<'{$dernierMatch}'
 "
```

## scriptsphp/matchsDsSaison.php:183 — SELECT

**Analyse :** Lecture/contrôle de schéma/catalogue : consommation par noms, comptage ou projection ; pas de casse de largeur établie. Voir distinctions et exceptions dans le rapport.

```sql
SELECT TableJoueur.*
								FROM TableMatch 
								JOIN Ligue
									ON TableMatch.ligueRef=Ligue.ID_Ligue
								JOIN TableEvenement0
									ON TableMatch.matchIdRef=TableEvenement0.match_event_id
								JOIN TableJoueur
									ON TableEvenement0.joueur_event_ref=TableJoueur.joueur_id
								WHERE TableEvenement0.code='3' 
									AND TableMatch.ligueRef='{$ligueId}'
									AND TableMatch.date>'{$premierMatch}'
									AND TableMatch.date<'{$dernierMatch}'
								GROUP BY TableJoueur.joueur_id
									"
```

## scriptsphp/matchsDsSaison.php:215 — SELECT

**Analyse :** Lecture/contrôle de schéma/catalogue : consommation par noms, comptage ou projection ; pas de casse de largeur établie. Voir distinctions et exceptions dans le rapport.

```sql
SELECT TableEquipe.equipe_id,
				Ligue.ID_Ligue, 
				TableMatch.*,
				TableEvenement0.joueur_event_ref,
				TableEvenement0.equipe_event_id,
				TableEvenement0.match_event_id,
				TableEvenement0.code,
				TableEvenement0.chrono 
								FROM TableMatch 
								JOIN Ligue
									ON TableMatch.ligueRef=Ligue.ID_Ligue
								LEFT JOIN TableEquipe
									ON TableMatch.eq_dom=TableEquipe.equipe_id
								JOIN TableEvenement0
									ON TableMatch.matchIdRef=TableEvenement0.match_event_id
								WHERE  TableMatch.ligueRef='{$ligueId}'
									AND TableMatch.date>'{$premierMatch}'
									AND TableMatch.date<'{$dernierMatch}' 
									AND (code = 0 OR code = 10 OR code=11)
									ORDER BY TableMatch.match_id ASC, TableEvenement0.chrono ASC
									"
```

## scriptsphp/matchsDsSaison.php:325 — SELECT

**Analyse :** Lecture/contrôle de schéma/catalogue : consommation par noms, comptage ou projection ; pas de casse de largeur établie. Voir distinctions et exceptions dans le rapport.

```sql
SELECT TableMatch.*,TableEvenement0.* 
								FROM TableMatch 
								JOIN TableEvenement0
									ON TableMatch.matchIdRef=TableEvenement0.match_event_id
								WHERE TableEvenement0.code='3' 
									AND TableEvenement0.souscode='5'
									AND TableMatch.ligueRef='{$ligueId}'
									AND TableMatch.date>'{$premierMatch}'
									AND TableMatch.date<'{$dernierMatch}'
									"
```

## scriptsphp/matchsDsSaisonLight.php:162 — SELECT

**Analyse :** Commentaire PHP : inactif dans cet état.

```sql
SELECT TableEquipe.*, Ligue.*, TableMatch.*,TableEvenement0.*
 FROM TableMatch
 JOIN Ligue
 ON TableMatch.ligueRef=Ligue.ID_Ligue
 JOIN TableEvenement0
 ON TableMatch.matchIdRef=TableEvenement0.match_event_id
 LEFT JOIN TableEquipe
 ON TableMatch.eq_dom=TableEquipe.equipe_id
 WHERE TableEvenement0.code='10'
 AND TableEvenement0.souscode='0'
 AND TableMatch.ligueRef='{$ligueId}'
 AND TableMatch.date>'{$premierMatch}'
 AND TableMatch.date<'{$dernierMatch}'
 "
```

## scriptsphp/monreste.php:33 — SELECT

**Analyse :** Modéré dès migration si TableEvenement0 demandée : sérialisation de ligne entière, champ supplémentaire exposé.

```sql
select * from `$table`".($key?" WHERE id=$key":'')
```

## scriptsphp/monreste.php:35 — UPDATE

**Analyse :** Élevé après publication si cible publiée : mutation/suppression hors journal ; compatible avec la seule colonne nullable.

```sql
update `$table` set $set where id=$key"
```

## scriptsphp/monreste.php:37 — INSERT INTO

**Analyse :** Liste de colonnes ou SET : compatible avec ajout nullable ; nouvelle ligne non marquée. Si recréation, perte de provenance et de références à examiner avec la suppression correspondante.

```sql
insert into `$table` set $set"
```

## scriptsphp/setCalendrier.php:33 — UPDATE

**Analyse :** Élevé après publication si cible publiée : mutation/suppression hors journal ; compatible avec la seule colonne nullable.

```sql
UPDATE $table SET "
```

## scriptsphp/setCalendrier.php:51 — DELETE FROM

**Analyse :** Élevé après publication si cible publiée : mutation/suppression hors journal ; compatible avec la seule colonne nullable.

```sql
DELETE FROM $table "
```

## scriptsphp/setCalendrier.php:64 — UPDATE

**Analyse :** Élevé après publication si cible publiée : mutation/suppression hors journal ; compatible avec la seule colonne nullable.

```sql
UPDATE $table SET "
```

## scriptsphp/setCalendrier.php:79 — INSERT INTO

**Analyse :** Liste de colonnes ou SET : compatible avec ajout nullable ; nouvelle ligne non marquée. Si recréation, perte de provenance et de références à examiner avec la suppression correspondante.

```sql
INSERT INTO $table ("
```

## scriptsphp/setGenerique.php:70 — INSERT INTO

**Analyse :** Liste de colonnes ou SET : compatible avec ajout nullable ; nouvelle ligne non marquée. Si recréation, perte de provenance et de références à examiner avec la suppression correspondante.

```sql
INSERT INTO $table ("
```

## scriptsphp/setGenerique.php:92 — UPDATE

**Analyse :** Élevé après publication si cible publiée : mutation/suppression hors journal ; compatible avec la seule colonne nullable.

```sql
UPDATE $table SET "
```

## scriptsphp/setGenerique.php:110 — DELETE FROM

**Analyse :** Élevé après publication si cible publiée : mutation/suppression hors journal ; compatible avec la seule colonne nullable.

```sql
DELETE FROM $table "
```

## scriptsphp/setGenerique.php:123 — UPDATE

**Analyse :** Élevé après publication si cible publiée : mutation/suppression hors journal ; compatible avec la seule colonne nullable.

```sql
UPDATE $table SET "
```

## scriptsphp/setGenerique.php:138 — INSERT INTO

**Analyse :** Liste de colonnes ou SET : compatible avec ajout nullable ; nouvelle ligne non marquée. Si recréation, perte de provenance et de références à examiner avec la suppression correspondante.

```sql
INSERT INTO $table ("
```

## scriptsphp/statsJoueur2JSON.php:103 — SELECT

**Analyse :** Lecture/contrôle de schéma/catalogue : consommation par noms, comptage ou projection ; pas de casse de largeur établie. Voir distinctions et exceptions dans le rapport.

```sql
SELECT TableMatch.*, TableEvenement0.*, TableEquipe.* 
		 		FROM TableEvenement0
		 		JOIN TableMatch
		 			ON (TableMatch.matchIdRef=TableEvenement0.match_event_id)
		 		JOIN TableEquipe
		 			ON (TableEvenement0.equipe_event_id=TableEquipe.equipe_id)
		 		WHERE  
		 				joueur_event_ref='{$joueurId}' 
		 			AND chrono>=(UNIX_TIMESTAMP('{$listeLigue[$a]['saisons'][$ISai]['pm']}')*1000) 
		 			AND chrono<=(UNIX_TIMESTAMP('{$listeLigue[$a]['saisons'][$ISai]['dm']}')*1000) 
		 			AND TableMatch.ligueRef='{$listeLigue[$a]['ligueId']}'
		 			ORDER BY equipe_event_id"
```

## scriptsphp/statsMatch.php:45 — SELECT

**Analyse :** Lecture/contrôle de schéma/catalogue : consommation par noms, comptage ou projection ; pas de casse de largeur établie. Voir distinctions et exceptions dans le rapport.

```sql
SELECT TableEvenement0.*, TableJoueur.NomJoueur, TableJoueur.NumeroJoueur
 FROM TableEvenement0 
 Left Join TableJoueur
 on (TableEvenement0.joueur_event_ref=TableJoueur.joueur_id) WHERE (equipe_event_id = '$equipeDomID' OR equipe_event_id = '$equipeVisID') AND joueur_event_ref >0 AND code <9 AND match_event_id = '$matchId' ORDER BY TableJoueur.NomJoueur")
or die(mysqli_error($conn)."SELECT * FROM TableEvenement0 WHERE (equipe_event_id = '$equipeDomID' OR equipe_event_id = '$equipeVisID') AND code <9 AND match_event_id = '$matchId'")
```

## scriptsphp/statsMatch.php:49 — SELECT

**Analyse :** Lecture/contrôle de schéma/catalogue : consommation par noms, comptage ou projection ; pas de casse de largeur établie. Voir distinctions et exceptions dans le rapport.

```sql
SELECT * FROM TableEvenement0 WHERE (equipe_event_id = '$equipeDomID' OR equipe_event_id = '$equipeVisID') AND code <9 AND match_event_id = '$matchId'")
```

## scriptsphp/updateEquipeMatch.php:134 — UPDATE

**Analyse :** Élevé après publication si cible publiée : mutation/suppression hors journal ; compatible avec la seule colonne nullable.

```sql
UPDATE TableEvenement0
                      SET code = 15
                      WHERE match_event_id = ?
                        AND equipe_event_id = ?
                        AND code = 1"
```

## scriptsphp/updateEquipeMatch.php:150 — UPDATE

**Analyse :** Élevé après publication si cible publiée : mutation/suppression hors journal ; compatible avec la seule colonne nullable.

```sql
UPDATE TableEvenement0
               SET joueur_event_ref = ?
               WHERE match_event_id = ?
                 AND equipe_event_id = ?
                 AND code = 0"
```

## scriptsphp/updateEquipeMatch.php:166 — UPDATE

**Analyse :** Élevé après publication si cible publiée : mutation/suppression hors journal ; compatible avec la seule colonne nullable.

```sql
UPDATE TableEvenement0 SET equipe_event_id = ? WHERE match_event_id = ? AND equipe_event_id = ?"
```

## stats2/classement2JSONPOST.php:156 — SELECT

**Analyse :** Commentaire PHP : inactif dans cet état.

```sql
SELECT * 
FROM TableMatch 
INNER JOIN(
  SELECT match_event_id,code,souscode
    FROM TableEvenement0 
    WHERE code=11 OR code =10
    ORDER BY match_event_id, code DESC, souscode DESC
) AS s1 
	ON (TableMatch.matchIdRef=s1.match_event_id)
							WHERE (eq_dom = '{$equipe[$Ie]['id']}' OR  eq_vis = '{$equipe[$Ie]['id']}')
								AND statut='F' AND ligueRef='{$ligueId}'
    GROUP BY s1.match_event_id ")*/
   
   $resultMatch = mysqli_query($conn,"
    SELECT * 	
FROM TableMatch 	
LEFT JOIN(	
	  SELECT match_event_id, MAX(souscode) AS sc10
	    FROM TableEvenement0 
	    WHERE code =10
    	GROUP BY match_event_id
	) AS s1 
ON (TableMatch.matchIdRef=s1.match_event_id)	
	LEFT JOIN(
	  SELECT match_event_id,MAX(souscode) AS sc11
	    FROM TableEvenement0 
	    WHERE code =11
        GROUP BY match_event_id
	) AS s2
ON (TableMatch.matchIdRef=s2.match_event_id)	
	LEFT JOIN(
	  SELECT match_event_id, COUNT(*) AS punitions
	    FROM TableEvenement0 
	    WHERE code=4 AND equipe_event_id='{$equipe[$Ie]['id']}'
	    GROUP BY match_event_id
	) AS s3
ON (TableMatch.matchIdRef=s3.match_event_id)	
WHERE (eq_dom = '{$equipe[$Ie]['id']}' OR  eq_vis = '{$equipe[$Ie]['id']}')	
	AND statut='F' AND ligueRef='{$ligueId}'")
    
								
/*
 * "
SELECT * 
FROM TableMatch 
INNER JOIN(
  SELECT match_event_id,code,souscode
    FROM TableEvenement0 
    WHERE code=11 OR code =10
    ORDER BY match_event_id, code DESC, souscode DESC
) AS s1 
	ON (TableMatch.matchIdRef=s1.match_event_id)
LEFT JOIN(
  SELECT TableEvenement0.match_event_id,TableEvenement0.code,TableEvenement0.souscode
    FROM TableEvenement0 
    WHERE code=11 OR code =10
    ORDER BY match_event_id, code DESC, souscode DESC
) AS s2
	ON (TableMatch.match_id=s2.match_event_id)
							WHERE (eq_dom = '{$equipe[$Ie]['id']}' OR  eq_vis = '{$equipe[$Ie]['id']}')
								AND statut='F' AND ligueRef='{$ligueId}'
    GROUP BY s1.match_event_id "
 * 
 * */								
								
								
or die(mysqli_error($conn))
```

## stats2/classement2JSONPOST.php:159 — SELECT

**Analyse :** Commentaire PHP : inactif dans cet état.

```sql
SELECT match_event_id,code,souscode
    FROM TableEvenement0 
    WHERE code=11 OR code =10
    ORDER BY match_event_id, code DESC, souscode DESC
) AS s1 
	ON (TableMatch.matchIdRef=s1.match_event_id)
							WHERE (eq_dom = '{$equipe[$Ie]['id']}' OR  eq_vis = '{$equipe[$Ie]['id']}')
								AND statut='F' AND ligueRef='{$ligueId}'
    GROUP BY s1.match_event_id ")*/
   
   $resultMatch = mysqli_query($conn,"
    SELECT * 	
FROM TableMatch 	
LEFT JOIN(	
	  SELECT match_event_id, MAX(souscode) AS sc10
	    FROM TableEvenement0 
	    WHERE code =10
    	GROUP BY match_event_id
	) AS s1 
ON (TableMatch.matchIdRef=s1.match_event_id)	
	LEFT JOIN(
	  SELECT match_event_id,MAX(souscode) AS sc11
	    FROM TableEvenement0 
	    WHERE code =11
        GROUP BY match_event_id
	) AS s2
ON (TableMatch.matchIdRef=s2.match_event_id)	
	LEFT JOIN(
	  SELECT match_event_id, COUNT(*) AS punitions
	    FROM TableEvenement0 
	    WHERE code=4 AND equipe_event_id='{$equipe[$Ie]['id']}'
	    GROUP BY match_event_id
	) AS s3
ON (TableMatch.matchIdRef=s3.match_event_id)	
WHERE (eq_dom = '{$equipe[$Ie]['id']}' OR  eq_vis = '{$equipe[$Ie]['id']}')	
	AND statut='F' AND ligueRef='{$ligueId}'")
    
								
/*
 * "
SELECT * 
FROM TableMatch 
INNER JOIN(
  SELECT match_event_id,code,souscode
    FROM TableEvenement0 
    WHERE code=11 OR code =10
    ORDER BY match_event_id, code DESC, souscode DESC
) AS s1 
	ON (TableMatch.matchIdRef=s1.match_event_id)
LEFT JOIN(
  SELECT TableEvenement0.match_event_id,TableEvenement0.code,TableEvenement0.souscode
    FROM TableEvenement0 
    WHERE code=11 OR code =10
    ORDER BY match_event_id, code DESC, souscode DESC
) AS s2
	ON (TableMatch.match_id=s2.match_event_id)
							WHERE (eq_dom = '{$equipe[$Ie]['id']}' OR  eq_vis = '{$equipe[$Ie]['id']}')
								AND statut='F' AND ligueRef='{$ligueId}'
    GROUP BY s1.match_event_id "
 * 
 * */								
								
								
or die(mysqli_error($conn))
```

## stats2/classement2JSONPOST.php:170 — SELECT

**Analyse :** Lecture/contrôle de schéma/catalogue : consommation par noms, comptage ou projection ; pas de casse de largeur établie. Voir distinctions et exceptions dans le rapport.

```sql
SELECT * 	
FROM TableMatch 	
LEFT JOIN(	
	  SELECT match_event_id, MAX(souscode) AS sc10
	    FROM TableEvenement0 
	    WHERE code =10
    	GROUP BY match_event_id
	) AS s1 
ON (TableMatch.matchIdRef=s1.match_event_id)	
	LEFT JOIN(
	  SELECT match_event_id,MAX(souscode) AS sc11
	    FROM TableEvenement0 
	    WHERE code =11
        GROUP BY match_event_id
	) AS s2
ON (TableMatch.matchIdRef=s2.match_event_id)	
	LEFT JOIN(
	  SELECT match_event_id, COUNT(*) AS punitions
	    FROM TableEvenement0 
	    WHERE code=4 AND equipe_event_id='{$equipe[$Ie]['id']}'
	    GROUP BY match_event_id
	) AS s3
ON (TableMatch.matchIdRef=s3.match_event_id)	
WHERE (eq_dom = '{$equipe[$Ie]['id']}' OR  eq_vis = '{$equipe[$Ie]['id']}')	
	AND statut='F' AND ligueRef='{$ligueId}'")
    
								
/*
 * "
SELECT * 
FROM TableMatch 
INNER JOIN(
  SELECT match_event_id,code,souscode
    FROM TableEvenement0 
    WHERE code=11 OR code =10
    ORDER BY match_event_id, code DESC, souscode DESC
) AS s1 
	ON (TableMatch.matchIdRef=s1.match_event_id)
LEFT JOIN(
  SELECT TableEvenement0.match_event_id,TableEvenement0.code,TableEvenement0.souscode
    FROM TableEvenement0 
    WHERE code=11 OR code =10
    ORDER BY match_event_id, code DESC, souscode DESC
) AS s2
	ON (TableMatch.match_id=s2.match_event_id)
							WHERE (eq_dom = '{$equipe[$Ie]['id']}' OR  eq_vis = '{$equipe[$Ie]['id']}')
								AND statut='F' AND ligueRef='{$ligueId}'
    GROUP BY s1.match_event_id "
 * 
 * */								
								
								
or die(mysqli_error($conn))
```

## stats2/classement2JSONPOST.php:173 — SELECT

**Analyse :** Lecture/contrôle de schéma/catalogue : consommation par noms, comptage ou projection ; pas de casse de largeur établie. Voir distinctions et exceptions dans le rapport.

```sql
SELECT match_event_id, MAX(souscode) AS sc10
	    FROM TableEvenement0 
	    WHERE code =10
    	GROUP BY match_event_id
	) AS s1 
ON (TableMatch.matchIdRef=s1.match_event_id)	
	LEFT JOIN(
	  SELECT match_event_id,MAX(souscode) AS sc11
	    FROM TableEvenement0 
	    WHERE code =11
        GROUP BY match_event_id
	) AS s2
ON (TableMatch.matchIdRef=s2.match_event_id)	
	LEFT JOIN(
	  SELECT match_event_id, COUNT(*) AS punitions
	    FROM TableEvenement0 
	    WHERE code=4 AND equipe_event_id='{$equipe[$Ie]['id']}'
	    GROUP BY match_event_id
	) AS s3
ON (TableMatch.matchIdRef=s3.match_event_id)	
WHERE (eq_dom = '{$equipe[$Ie]['id']}' OR  eq_vis = '{$equipe[$Ie]['id']}')	
	AND statut='F' AND ligueRef='{$ligueId}'")
    
								
/*
 * "
SELECT * 
FROM TableMatch 
INNER JOIN(
  SELECT match_event_id,code,souscode
    FROM TableEvenement0 
    WHERE code=11 OR code =10
    ORDER BY match_event_id, code DESC, souscode DESC
) AS s1 
	ON (TableMatch.matchIdRef=s1.match_event_id)
LEFT JOIN(
  SELECT TableEvenement0.match_event_id,TableEvenement0.code,TableEvenement0.souscode
    FROM TableEvenement0 
    WHERE code=11 OR code =10
    ORDER BY match_event_id, code DESC, souscode DESC
) AS s2
	ON (TableMatch.match_id=s2.match_event_id)
							WHERE (eq_dom = '{$equipe[$Ie]['id']}' OR  eq_vis = '{$equipe[$Ie]['id']}')
								AND statut='F' AND ligueRef='{$ligueId}'
    GROUP BY s1.match_event_id "
 * 
 * */								
								
								
or die(mysqli_error($conn))
```

## stats2/classement2JSONPOST.php:180 — SELECT

**Analyse :** Lecture/contrôle de schéma/catalogue : consommation par noms, comptage ou projection ; pas de casse de largeur établie. Voir distinctions et exceptions dans le rapport.

```sql
SELECT match_event_id,MAX(souscode) AS sc11
	    FROM TableEvenement0 
	    WHERE code =11
        GROUP BY match_event_id
	) AS s2
ON (TableMatch.matchIdRef=s2.match_event_id)	
	LEFT JOIN(
	  SELECT match_event_id, COUNT(*) AS punitions
	    FROM TableEvenement0 
	    WHERE code=4 AND equipe_event_id='{$equipe[$Ie]['id']}'
	    GROUP BY match_event_id
	) AS s3
ON (TableMatch.matchIdRef=s3.match_event_id)	
WHERE (eq_dom = '{$equipe[$Ie]['id']}' OR  eq_vis = '{$equipe[$Ie]['id']}')	
	AND statut='F' AND ligueRef='{$ligueId}'")
    
								
/*
 * "
SELECT * 
FROM TableMatch 
INNER JOIN(
  SELECT match_event_id,code,souscode
    FROM TableEvenement0 
    WHERE code=11 OR code =10
    ORDER BY match_event_id, code DESC, souscode DESC
) AS s1 
	ON (TableMatch.matchIdRef=s1.match_event_id)
LEFT JOIN(
  SELECT TableEvenement0.match_event_id,TableEvenement0.code,TableEvenement0.souscode
    FROM TableEvenement0 
    WHERE code=11 OR code =10
    ORDER BY match_event_id, code DESC, souscode DESC
) AS s2
	ON (TableMatch.match_id=s2.match_event_id)
							WHERE (eq_dom = '{$equipe[$Ie]['id']}' OR  eq_vis = '{$equipe[$Ie]['id']}')
								AND statut='F' AND ligueRef='{$ligueId}'
    GROUP BY s1.match_event_id "
 * 
 * */								
								
								
or die(mysqli_error($conn))
```

## stats2/classement2JSONPOST.php:187 — SELECT

**Analyse :** Lecture/contrôle de schéma/catalogue : consommation par noms, comptage ou projection ; pas de casse de largeur établie. Voir distinctions et exceptions dans le rapport.

```sql
SELECT match_event_id, COUNT(*) AS punitions
	    FROM TableEvenement0 
	    WHERE code=4 AND equipe_event_id='{$equipe[$Ie]['id']}'
	    GROUP BY match_event_id
	) AS s3
ON (TableMatch.matchIdRef=s3.match_event_id)	
WHERE (eq_dom = '{$equipe[$Ie]['id']}' OR  eq_vis = '{$equipe[$Ie]['id']}')	
	AND statut='F' AND ligueRef='{$ligueId}'")
    
								
/*
 * "
SELECT * 
FROM TableMatch 
INNER JOIN(
  SELECT match_event_id,code,souscode
    FROM TableEvenement0 
    WHERE code=11 OR code =10
    ORDER BY match_event_id, code DESC, souscode DESC
) AS s1 
	ON (TableMatch.matchIdRef=s1.match_event_id)
LEFT JOIN(
  SELECT TableEvenement0.match_event_id,TableEvenement0.code,TableEvenement0.souscode
    FROM TableEvenement0 
    WHERE code=11 OR code =10
    ORDER BY match_event_id, code DESC, souscode DESC
) AS s2
	ON (TableMatch.match_id=s2.match_event_id)
							WHERE (eq_dom = '{$equipe[$Ie]['id']}' OR  eq_vis = '{$equipe[$Ie]['id']}')
								AND statut='F' AND ligueRef='{$ligueId}'
    GROUP BY s1.match_event_id "
 * 
 * */								
								
								
or die(mysqli_error($conn))
```

## stats2/classement2JSONPOST.php:199 — SELECT

**Analyse :** Commentaire PHP : inactif dans cet état.

```sql
SELECT * 
FROM TableMatch 
INNER JOIN(
  SELECT match_event_id,code,souscode
    FROM TableEvenement0 
    WHERE code=11 OR code =10
    ORDER BY match_event_id, code DESC, souscode DESC
) AS s1 
	ON (TableMatch.matchIdRef=s1.match_event_id)
LEFT JOIN(
  SELECT TableEvenement0.match_event_id,TableEvenement0.code,TableEvenement0.souscode
    FROM TableEvenement0 
    WHERE code=11 OR code =10
    ORDER BY match_event_id, code DESC, souscode DESC
) AS s2
	ON (TableMatch.match_id=s2.match_event_id)
							WHERE (eq_dom = '{$equipe[$Ie]['id']}' OR  eq_vis = '{$equipe[$Ie]['id']}')
								AND statut='F' AND ligueRef='{$ligueId}'
    GROUP BY s1.match_event_id "
 * 
 * */								
								
								
or die(mysqli_error($conn))
```

## stats2/classement2JSONPOST.php:202 — SELECT

**Analyse :** Commentaire PHP : inactif dans cet état.

```sql
SELECT match_event_id,code,souscode
    FROM TableEvenement0 
    WHERE code=11 OR code =10
    ORDER BY match_event_id, code DESC, souscode DESC
) AS s1 
	ON (TableMatch.matchIdRef=s1.match_event_id)
LEFT JOIN(
  SELECT TableEvenement0.match_event_id,TableEvenement0.code,TableEvenement0.souscode
    FROM TableEvenement0 
    WHERE code=11 OR code =10
    ORDER BY match_event_id, code DESC, souscode DESC
) AS s2
	ON (TableMatch.match_id=s2.match_event_id)
							WHERE (eq_dom = '{$equipe[$Ie]['id']}' OR  eq_vis = '{$equipe[$Ie]['id']}')
								AND statut='F' AND ligueRef='{$ligueId}'
    GROUP BY s1.match_event_id "
 * 
 * */								
								
								
or die(mysqli_error($conn))
```

## stats2/classement2JSONPOST.php:209 — SELECT

**Analyse :** Commentaire PHP : inactif dans cet état.

```sql
SELECT TableEvenement0.match_event_id,TableEvenement0.code,TableEvenement0.souscode
    FROM TableEvenement0 
    WHERE code=11 OR code =10
    ORDER BY match_event_id, code DESC, souscode DESC
) AS s2
	ON (TableMatch.match_id=s2.match_event_id)
							WHERE (eq_dom = '{$equipe[$Ie]['id']}' OR  eq_vis = '{$equipe[$Ie]['id']}')
								AND statut='F' AND ligueRef='{$ligueId}'
    GROUP BY s1.match_event_id "
 * 
 * */								
								
								
or die(mysqli_error($conn))
```

## stats2/equipe2JSON.php:58 — SELECT

**Analyse :** Lecture/contrôle de schéma/catalogue : consommation par noms, comptage ou projection ; pas de casse de largeur établie. Voir distinctions et exceptions dans le rapport.

```sql
SELECT TableMatch.*, TableEvenement0.*, TableJoueur.* 
		 		FROM TableEvenement0
		 		JOIN TableMatch
		 			ON (TableMatch.matchIdRef=TableEvenement0.match_event_id)
		 		JOIN TableJoueur
		 			ON (TableEvenement0.joueur_event_ref=TableJoueur.joueur_id)
		 		WHERE  
					equipe_event_id='{$equipeId}' 
		 			AND chrono>=(UNIX_TIMESTAMP('{$rangeeSaison['premierMatch']}')*1000) 
		 			AND chrono<=(UNIX_TIMESTAMP('{$rangeeSaison['dernierMatch']}')*1000) 
		 			AND TableMatch.ligueRef='{$rangeeSaison['ID_Ligue']}'
		 			AND code<9
		 			AND joueur_event_ref IS NOT NULL
		 			ORDER BY joueur_id"
```

## stats2/gardiens2JSON.php:93 — SELECT

**Analyse :** Lecture/contrôle de schéma/catalogue : consommation par noms, comptage ou projection ; pas de casse de largeur établie. Voir distinctions et exceptions dans le rapport.

```sql
SELECT TableMatch.*, TableEvenement0.joueur_event_ref, TableEvenement0.equipe_event_id , TableJoueur.NomJoueur, TableJoueur.NumeroJoueur, TEdom.nom_equipe AS NEdom,TEvis.nom_equipe AS NEvis, TEdom.equipe_id AS eqDomId,TEvis.equipe_id AS eqVisId
				FROM TableMatch
				JOIN TableEvenement0 
					ON (TableMatch.matchIdRef=TableEvenement0.match_event_id) 
				JOIN TableEquipe AS TEdom 
										ON (TableMatch.eq_dom=TEdom.equipe_id)
									JOIN TableEquipe AS TEvis
										ON (TableMatch.eq_vis=TEvis.equipe_id)
				JOIN TableJoueur 
					on  (TableEvenement0.joueur_event_ref=TableJoueur.joueur_id)
					where TableMatch.ligueRef ='{$ligueId}' and TableMatch.date>='{$premierMatch}'  
					and TableMatch.date<='{$dernierMatch}' and TableEvenement0.code='3' 
					and TableEvenement0.souscode=5"
```

## stats2/gardiens2JSON.php:115 — SELECT

**Analyse :** Lecture/contrôle de schéma/catalogue : consommation par noms, comptage ou projection ; pas de casse de largeur établie. Voir distinctions et exceptions dans le rapport.

```sql
SELECT TableEvenement0.souscode
												FROM TableEvenement0 
												WHERE match_event_id='{$lMatchs['matchIdRef']}' 
												AND equipe_event_id = '{$lMatchs['eq_dom']}'
												AND code = 0 
												AND souscode!=9")
					or die(mysqli_error($conn)."qVis")
```

## stats2/gardiens2JSON.php:145 — SELECT

**Analyse :** Lecture/contrôle de schéma/catalogue : consommation par noms, comptage ou projection ; pas de casse de largeur établie. Voir distinctions et exceptions dans le rapport.

```sql
SELECT TableEvenement0.souscode
												FROM TableEvenement0 
												WHERE match_event_id='{$lMatchs['matchIdRef']}' 
												AND equipe_event_id = '{$lMatchs['eq_vis']}'
												AND code = 0 
												AND souscode!=9")
					or die(mysqli_error($conn)."qDom")
```

## stats2/joueursDansLigue2JSON.php:95 — SELECT

**Analyse :** Lecture/contrôle de schéma/catalogue : consommation par noms, comptage ou projection ; pas de casse de largeur établie. Voir distinctions et exceptions dans le rapport.

```sql
SELECT TableEvenement0.*, abonJoueurEquipe.*,abonEquipeLigue.ligueId, TableEquipe.nom_equipe,TableEquipe.ficId, 
								 TableJoueur.NomJoueur, TableJoueur.NumeroJoueur ,TableJoueur.ficIdPortrait 
				FROM TableEvenement0 
					INNER JOIN TableJoueur 
						 ON (TableEvenement0.joueur_event_ref=TableJoueur.joueur_id)
					INNER JOIN abonJoueurEquipe 
						 ON (TableEvenement0.joueur_event_ref=abonJoueurEquipe.joueurId)
					INNER JOIN abonEquipeLigue 
						 ON (abonJoueurEquipe.equipeId=abonEquipeLigue.equipeId AND TableEvenement0.equipe_event_id=abonEquipeLigue.equipeId)
						  
					INNER JOIN TableEquipe
						 ON (abonJoueurEquipe.equipeId=TableEquipe.equipe_id) 
						 						 
					WHERE abonJoueurEquipe.debutAbon<='{$dateAbon}'
						AND abonJoueurEquipe.finAbon>'{$dateAbon}'
						AND abonEquipeLigue.debutAbon<='{$dateAbon}'
						AND abonEquipeLigue.finAbon>'{$dateAbon}'
						AND abonEquipeLigue.ligueId = 	{$getLigue}		
						AND abonEquipeLigue.permission<31		
						AND code<10
						"
```

## stats2/joueursDansLigue2JSON.php:142 — SELECT

**Analyse :** Lecture/contrôle de schéma/catalogue : consommation par noms, comptage ou projection ; pas de casse de largeur établie. Voir distinctions et exceptions dans le rapport.

```sql
SELECT TableEvenement0.*, TableJoueur.NomJoueur,TableJoueur.joueur_id,TableJoueur.ficIdPortrait, TableJoueur.NumeroJoueur  
				FROM TableEvenement0 
					LEFT JOIN TableJoueur 
						 ON (TableEvenement0.joueur_event_ref=TableJoueur.joueur_id)
					INNER JOIN abonJoueurLigue 
						 ON (TableEvenement0.joueur_event_ref=abonJoueurLigue.joueurId)
						 		 						 
					WHERE  match_event_id = '{$lesMatchs[$Im]}'
						AND abonJoueurLigue.ligueId = 	{$getLigue}		
					 AND code<10
						") or die(mysqli_error($conn) . "query stats pers")
```

## stats2/joueursDansLigueMeneurs.php:122 — SELECT

**Analyse :** Lecture/contrôle de schéma/catalogue : consommation par noms, comptage ou projection ; pas de casse de largeur établie. Voir distinctions et exceptions dans le rapport.

```sql
SELECT TableEvenement0.*, MAX(abJoEq.nom_equipe) as nom_eq, MAX(abJoEq.ficId) as fic_id, 								
								 TableJoueur.NomJoueur, TableJoueur.NumeroJoueur ,TableJoueur.ficIdPortrait 
				FROM TableEvenement0 		
					INNER JOIN TableMatch 	
						 ON (TableEvenement0.match_event_id=TableMatch.matchIdRef)
					INNER JOIN TableJoueur 			
						 ON (TableEvenement0.joueur_event_ref=TableJoueur.joueur_id)	
					LEFT JOIN ( 			
						SELECT equipeId,joueurId, TableEquipe.nom_equipe, TableEquipe.ficId FROM abonJoueurEquipe
                        LEFT JOIN TableEquipe			
							ON (abonJoueurEquipe.equipeId=TableEquipe.equipe_id)
						WHERE
							debutAbon<='{$dateAbon}'		
								AND finAbon>'{$dateAbon}') AS abJoEq	
					ON (TableJoueur.joueur_id=abJoEq.joueurId)			
						WHERE		
						  TableMatch.ligueRef = 	{$getLigue}		
						AND chrono>'{$pmts}'		
						AND chrono<'{$dmts}'		
						AND code<10		
						GROUP BY event_id		
"
```

## stats2/joueursDansLigueMeneurs.php:146 — SELECT

**Analyse :** Commentaire PHP : inactif dans cet état.

```sql
SELECT equipeId,joueurId FROM abonJoueurEquipe		
						WHERE		
						debutAbon<='{$dateAbon}'		
							AND finAbon>'{$dateAbon}') AS abJoEq	
						 ON (TableEvenement0.joueur_event_ref=abJoEq.joueurId)		
					INNER JOIN ( 			
						SELECT equipeId,ligueId, permission FROM abonEquipeLigue 		
						WHERE		
						debutAbon<='{$dateAbon}'		
							AND finAbon>'{$dateAbon}' AND permission<31) AS abEqLi	
						 ON (abJoEq.equipeId=abEqLi.equipeId AND TableEvenement0.equipe_event_id=abEqLi.equipeId)	
*/

//echo $strQuery
```

## stats2/joueursDansLigueMeneurs.php:152 — SELECT

**Analyse :** Commentaire PHP : inactif dans cet état.

```sql
SELECT equipeId,ligueId, permission FROM abonEquipeLigue 		
						WHERE		
						debutAbon<='{$dateAbon}'		
							AND finAbon>'{$dateAbon}' AND permission<31) AS abEqLi	
						 ON (abJoEq.equipeId=abEqLi.equipeId AND TableEvenement0.equipe_event_id=abEqLi.equipeId)	
*/

//echo $strQuery
```

## stats2/joueursDansLigueMeneurs.php:186 — SELECT

**Analyse :** Lecture/contrôle de schéma/catalogue : consommation par noms, comptage ou projection ; pas de casse de largeur établie. Voir distinctions et exceptions dans le rapport.

```sql
SELECT TableEvenement0.*, TableJoueur.NomJoueur,TableJoueur.joueur_id,TableJoueur.ficIdPortrait, TableJoueur.NumeroJoueur  
				FROM TableEvenement0 
					LEFT JOIN TableJoueur 
						 ON (TableEvenement0.joueur_event_ref=TableJoueur.joueur_id)
					INNER JOIN TableMatch 
						 ON (TableEvenement0.match_event_id=TableMatch.matchIdRef)		
					WHERE  
					   chrono>'{$pmts}'
						AND chrono<'{$dmts}'
						AND TableMatch.ligueRef = 	{$getLigue}		
					 AND code<10
					") or die(mysqli_error($conn) . "query stats pers")
```

## stats2/listeMatchs2JSON.php:264 — SELECT

**Analyse :** Lecture/contrôle de schéma/catalogue : consommation par noms, comptage ou projection ; pas de casse de largeur établie. Voir distinctions et exceptions dans le rapport.

```sql
SELECT * 
								FROM TableEvenement0 
								WHERE equipe_event_id = '{$nomEq[$Ine]}' 
								GROUP BY match_event_id")
or die(mysql_error())
```

## stats2/listeMatchs2JSON.php:317 — SELECT

**Analyse :** Lecture/contrôle de schéma/catalogue : consommation par noms, comptage ou projection ; pas de casse de largeur établie. Voir distinctions et exceptions dans le rapport.

```sql
SELECT equipe_event_id, chrono 
									FROM TableEvenement0 
								WHERE match_event_id = '{$aEnr[$Iae]}' AND code=10 AND souscode=0
```

## stats2/listeMatchs2JSON.php:330 — SELECT

**Analyse :** Lecture/contrôle de schéma/catalogue : consommation par noms, comptage ou projection ; pas de casse de largeur établie. Voir distinctions et exceptions dans le rapport.

```sql
SELECT equipe_event_id 
									FROM TableEvenement0 
								WHERE match_event_id = '{$aEnr[$Iae]}' AND code=10 AND souscode=0
```

## stats2/listeMatchs2JSON.php:355 — SELECT

**Analyse :** Lecture/contrôle de schéma/catalogue : consommation par noms, comptage ou projection ; pas de casse de largeur établie. Voir distinctions et exceptions dans le rapport.

```sql
SELECT MAX(souscode) 
								FROM TableEvenement0 
								WHERE match_event_id = '{$aEnr[$Iae]}' 
								AND code=11")
		or die(mysql_error())
```

## stats2/listeMatchs2JSON.php:371 — SELECT

**Analyse :** Lecture/contrôle de schéma/catalogue : consommation par noms, comptage ou projection ; pas de casse de largeur établie. Voir distinctions et exceptions dans le rapport.

```sql
SELECT * 
								FROM TableEvenement0 
								WHERE match_event_id = '{$aEnr[$Iae]}' 
								AND code=10 
								AND souscode=10")
		or die(mysql_error())
```

## stats2/listeMatchs2JSON.php:381 — SELECT

**Analyse :** Lecture/contrôle de schéma/catalogue : consommation par noms, comptage ou projection ; pas de casse de largeur établie. Voir distinctions et exceptions dans le rapport.

```sql
SELECT * 
								FROM TableEvenement0 
								WHERE match_event_id = '{$aEnr[$Iae]}' 
									AND code=0 
									AND equipe_event_id =  '{$eDom}'")
		or die(mysql_error())
```

## stats2/listeMatchs2JSON.php:388 — SELECT

**Analyse :** Lecture/contrôle de schéma/catalogue : consommation par noms, comptage ou projection ; pas de casse de largeur établie. Voir distinctions et exceptions dans le rapport.

```sql
SELECT * 
								FROM TableEvenement0 
								WHERE match_event_id = '{$aEnr[$Iae]}' 
									AND code=0 
									AND equipe_event_id = '{$eVis}'")
		or die(mysql_error())
```

## stats2/listeMatchs2JSON.php:408 — SELECT

**Analyse :** Lecture/contrôle de schéma/catalogue : consommation par noms, comptage ou projection ; pas de casse de largeur établie. Voir distinctions et exceptions dans le rapport.

```sql
SELECT  * FROM TableEvenement0 
										WHERE match_event_id = '{$aEnr[$Iae]}' AND code=2 AND souscode=1") or die(mysql_error())
```

## stats2/listeMatchs2JSON.php:492 — SELECT

**Analyse :** Lecture/contrôle de schéma/catalogue : consommation par noms, comptage ou projection ; pas de casse de largeur établie. Voir distinctions et exceptions dans le rapport.

```sql
SELECT TableEquipe.*, Ligue.*, TableMatch.*,TableEvenement0.* 
								FROM TableMatch 
								JOIN Ligue
									ON TableMatch.ligueRef=Ligue.ID_Ligue
								JOIN TableEvenement0
									ON TableMatch.matchIdRef=TableEvenement0.match_event_id
								LEFT JOIN TableEquipe
									ON TableMatch.eq_dom=TableEquipe.equipe_id
								WHERE TableEvenement0.code='10' 
									AND TableEvenement0.souscode='0'
									AND TableMatch.ligueRef='{$ligueId}'
									")

or die(mysql_error())
```

## stats2/meneursDN.php:111 — SELECT

**Analyse :** Lecture/contrôle de schéma/catalogue : consommation par noms, comptage ou projection ; pas de casse de largeur établie. Voir distinctions et exceptions dans le rapport.

```sql
SELECT TableEvenement0.*, TableEquipe.nom_equipe,TableEquipe.ficId, TableEquipe.ligue_equipe_ref, TableJoueur.NomJoueur, TableJoueur.NumeroJoueur,TableJoueur.Ligue   
				FROM TableJoueur 
					JOIN TableEvenement0
						 ON (TableJoueur.joueur_id=TableEvenement0.joueur_event_ref) 
					LEFT JOIN TableEquipe
						 ON (TableJoueur.equipe_id_ref=TableEquipe.equipe_id) 
						 
					WHERE  match_event_id = '{$lesMatchs[$Im]}'")
or die(mysqli_error($conn))
```

## stats2/meneursUnitesSpeciales.php:94 — SELECT

**Analyse :** Lecture/contrôle de schéma/catalogue : consommation par noms, comptage ou projection ; pas de casse de largeur établie. Voir distinctions et exceptions dans le rapport.

```sql
SELECT TableEvenement0.*, TableEquipe.nom_equipe,TableEquipe.ficId, TableEquipe.ligue_equipe_ref, TableJoueur.NomJoueur, TableJoueur.NumeroJoueur,TableJoueur.Ligue   
				FROM TableJoueur 
					JOIN TableEvenement0
						 ON (TableJoueur.joueur_id=TableEvenement0.joueur_event_ref) 
					LEFT JOIN TableEquipe
						 ON (TableJoueur.equipe_id_ref=TableEquipe.equipe_id) 
						 
					WHERE  match_event_id = '{$lesMatchs[$Im]}'")
or die(mysqli_error($conn))
```

## stats2/setEquipeDansMatch.php:9 — UPDATE

**Analyse :** Élevé après publication si cible publiée : mutation/suppression hors journal ; compatible avec la seule colonne nullable.

```sql
UPDATE TableEvenement0 SET equipe_event_id='{$eqId}' WHERE match_event_id='{$matchId}' AND 
														equipe_event_id='{$ancienEqId}' ")
```

## stats2/setMAJBut.php:16 — SELECT

**Analyse :** Modéré dès migration : ligne complète reprise dans une réponse de correction (voir rapport).

```sql
SELECT * 
												FROM TableEvenement0 
													WHERE match_event_id='{$butMAJ->matchId}'
														AND code='0' ORDER BY chrono")
```

## stats2/setMAJBut.php:28 — INSERT INTO

**Analyse :** Liste de colonnes ou SET : compatible avec ajout nullable ; nouvelle ligne non marquée. Si recréation, perte de provenance et de références à examiner avec la suppression correspondante.

```sql
INSERT INTO TableEvenement0 (`match_event_id`, `equipe_event_id`, `joueur_event_ref`, `code`, `souscode`, `chrono`, `noSequence`) 
	VALUES ('{$butMAJ->matchId}','{$butMAJ->equipeId}','{$butMAJ->marqueurId}',0,0,'{$butMAJ->chrono}','{$cRow}')")
```

## stats2/setMAJBut.php:34 — INSERT INTO

**Analyse :** Liste de colonnes ou SET : compatible avec ajout nullable ; nouvelle ligne non marquée. Si recréation, perte de provenance et de références à examiner avec la suppression correspondante.

```sql
INSERT INTO TableEvenement0 (`match_event_id`, `equipe_event_id`, `joueur_event_ref`, `code`, `souscode`, `chrono`, `noSequence`) 
	VALUES ('{$butMAJ->matchId}','{$butMAJ->equipeId}','{$butMAJ->passeur1Id}',1,0,'{$butMAJ->chrono}','{$cRow}')")
```

## stats2/setMAJBut.php:39 — INSERT INTO

**Analyse :** Liste de colonnes ou SET : compatible avec ajout nullable ; nouvelle ligne non marquée. Si recréation, perte de provenance et de références à examiner avec la suppression correspondante.

```sql
INSERT INTO TableEvenement0 (`match_event_id`, `equipe_event_id`, `joueur_event_ref`, `code`, `souscode`, `chrono`, `noSequence`) 
	VALUES ('{$butMAJ->matchId}','{$butMAJ->equipeId}','{$butMAJ->passeur2Id}',1,0,'{$butMAJ->chrono}','{$cRow}')")
```

## stats2/setMAJBut.php:65 — UPDATE

**Analyse :** Élevé après publication si cible publiée : mutation/suppression hors journal ; compatible avec la seule colonne nullable.

```sql
UPDATE TableEvenement0 SET joueur_event_ref='{$butMAJ->marqueurId}' ,souscode ='{$sc}' WHERE match_event_id='{$butMAJ->matchId}'
														AND code=0 AND chrono='{$tabButs['chrono']}'")
```

## stats2/setMAJBut.php:68 — SELECT

**Analyse :** Modéré dès migration : ligne complète reprise dans une réponse de correction (voir rapport).

```sql
SELECT * 
												FROM TableEvenement0 
													WHERE chrono='{$tabButs['chrono']}'
														AND match_event_id='{$butMAJ->matchId}'
														AND code='1'")
```

## stats2/setMAJBut.php:88 — UPDATE

**Analyse :** Élevé après publication si cible publiée : mutation/suppression hors journal ; compatible avec la seule colonne nullable.

```sql
UPDATE TableEvenement0 SET joueur_event_ref='{$passeurs[$sPas]}' ,souscode ='{$sc}' WHERE event_id='{$tabPasses['event_id']}'
		LIMIT 1")
```

## stats2/setMAJBut.php:91 — UPDATE

**Analyse :** Élevé après publication si cible publiée : mutation/suppression hors journal ; compatible avec la seule colonne nullable.

```sql
UPDATE TableEvenement0 SET code=15 WHERE event_id='{$tabPasses['event_id']}'
			LIMIT 1")
```

## stats2/setMAJBut.php:98 — INSERT INTO

**Analyse :** Liste de colonnes ou SET : compatible avec ajout nullable ; nouvelle ligne non marquée. Si recréation, perte de provenance et de références à examiner avec la suppression correspondante.

```sql
INSERT INTO TableEvenement0 (match_event_id,equipe_event_id,joueur_event_ref,code, souscode,chrono,noSequence) 
			VALUES ('{$butMAJ->matchId}', '{$butMAJ->equipeId}','{$passeurs[$sPas]}',1,'{$sc}','{$tabButs['chrono']}',{$butMAJ -> noSeq })") or die(mysqli_error($conn)." erreur Insert Passeurs")
```

## stats2/setMAJBut.php:104 — UPDATE

**Analyse :** Élevé après publication si cible publiée : mutation/suppression hors journal ; compatible avec la seule colonne nullable.

```sql
UPDATE TableEvenement0 SET  code ='15' WHERE match_event_id='{$butMAJ->matchId}'
		AND code=0 AND chrono='{$tabButs['chrono']}'")
```

## stats2/setMAJBut.php:107 — DELETE FROM

**Analyse :** Commentaire PHP : inactif dans cet état.

```sql
DELETE FROM TableEvenement0 WHERE match_event_id='{$butMAJ->matchId}'
//														AND (code=0 OR code=1)
//														AND chrono='{$tabButs['chrono']}'
//														")
```

## stats2/setMAJClip.php:55 — UPDATE

**Analyse :** Commentaire PHP : inactif dans cet état.

```sql
UPDATE TableEvenement0 SET joueur_event_ref='{$butMAJ->marqueurId}' ,souscode ='{$sc}' WHERE match_event_id='{$butMAJ->matchId}'
 //                                                           AND code=0 AND chrono='{$tabButs['chrono']}'")
```

## stats2/setMAJFus.php:16 — SELECT

**Analyse :** Modéré dès migration : ligne complète reprise dans une réponse de correction (voir rapport).

```sql
SELECT * 
												FROM TableEvenement0 
													WHERE match_event_id='{$fusMAJ->matchId}'
														AND code='2' ORDER BY chrono")
```

## stats2/setMAJFus.php:27 — INSERT INTO

**Analyse :** Liste de colonnes ou SET : compatible avec ajout nullable ; nouvelle ligne non marquée. Si recréation, perte de provenance et de références à examiner avec la suppression correspondante.

```sql
INSERT INTO TableEvenement0 (`match_event_id`, `equipe_event_id`, `joueur_event_ref`, `code`, `souscode`, `chrono`, `noSequence`) 
	VALUES ('{$fusMAJ->matchId}','{$fusMAJ->equipeId}','{$fusMAJ->marqueurId}',2,'{$fusMAJ -> reussiManque}','{$fusMAJ->chrono}','{$cRow}')")
```

## stats2/setMAJFus.php:44 — UPDATE

**Analyse :** Élevé après publication si cible publiée : mutation/suppression hors journal ; compatible avec la seule colonne nullable.

```sql
UPDATE TableEvenement0 SET joueur_event_ref='{$fusMAJ->marqueurId}', souscode = '{$fusMAJ}' -> reussiManque WHERE match_event_id='{$fusMAJ->matchId}'
														AND code=2 AND chrono='{$tabButs['chrono']}'")
```

## stats2/setMAJPun.php:16 — SELECT

**Analyse :** Lecture/contrôle de schéma/catalogue : consommation par noms, comptage ou projection ; pas de casse de largeur établie. Voir distinctions et exceptions dans le rapport.

```sql
SELECT * 
												FROM TableEvenement0 
													WHERE match_event_id='{$punMAJ->matchId}'
														AND code='4' ORDER BY chrono")
```

## stats2/setMAJPun.php:28 — INSERT INTO

**Analyse :** Liste de colonnes ou SET : compatible avec ajout nullable ; nouvelle ligne non marquée. Si recréation, perte de provenance et de références à examiner avec la suppression correspondante.

```sql
INSERT INTO TableEvenement0 (`match_event_id`, `equipe_event_id`, `joueur_event_ref`, `code`, `souscode`, `chrono`, `noSequence`) 
	VALUES ('{$punMAJ->matchId}','{$punMAJ->equipeId}','{$punMAJ->joueurId}',4,'{$punMAJ->motifId}','{$punMAJ->chrono}','{$cRow}')")
```

## stats2/setMAJPun.php:35 — UPDATE

**Analyse :** Élevé après publication si cible publiée : mutation/suppression hors journal ; compatible avec la seule colonne nullable.

```sql
UPDATE TableEvenement0 SET joueur_event_ref='{$punMAJ->joueurId}',souscode='{$punMAJ->motifId}' WHERE match_event_id='{$punMAJ->matchId}'
														AND code=4 AND chrono='{$punMAJ->chrono}'")
```

## stats2/setMAJPun.php:40 — DELETE FROM

**Analyse :** Élevé après publication si cible publiée : mutation/suppression hors journal ; compatible avec la seule colonne nullable.

```sql
DELETE FROM TableEvenement0 WHERE match_event_id='{$punMAJ->matchId}'
														AND code=4
														AND chrono='{$punMAJ->chrono}'
														")
```

## stats2/sommaire2JSON.php:130 — SELECT

**Analyse :** Lecture/contrôle de schéma/catalogue : consommation par noms, comptage ou projection ; pas de casse de largeur établie. Voir distinctions et exceptions dans le rapport.

```sql
SELECT 
	TableEvenement0.event_id,
	TableEvenement0.souscode,
	TableEvenement0.chrono as mChrono,
	TableEvenement0.joueur_event_ref,
	TableEvenement0.noSequence,
	TableEquipe.nom_equipe,
	TableEquipe.equipe_id,
	Passeur1.joueur_event_ref AS passeur1Id,
	Passeur1.NomJoueur AS passeur1,
	Passeur1.NumeroJoueur AS noPasseur1,
	Passeur1.P2jId AS passeur2Id,
	Passeur1.P2nomJoueur AS passeur2,
	Passeur1.P2noJoueur AS noPasseur2,
	TableJoueur.NomJoueur,
	TableJoueur.NumeroJoueur,
	Video.*,
	TableMatch.match_id
	FROM
	TableEvenement0
		INNER JOIN
	TableMatch ON (TableMatch.matchIdRef = TableEvenement0.match_event_id)
		LEFT JOIN
	TableJoueur ON (TableEvenement0.joueur_event_ref = TableJoueur.joueur_id)
		INNER JOIN
	TableEquipe ON (TableEquipe.equipe_id = TableEvenement0.equipe_event_id)
		LEFT JOIN
	Video ON (Video.reference = TableEvenement0.event_id)
		AND nomMatch = '{$matchPourVideos}'
	LEFT JOIN(
        SELECT 
	   		TableEvenement0.joueur_event_ref,
	TableEvenement0.noSequence,
			TableEvenement0.chrono,
			TableEvenement0.event_id as premier_passeur,
			TableJoueur.NomJoueur,
		   	TableJoueur.NumeroJoueur,
			Passeur2.NomJoueur AS P2nomJoueur,
		  	Passeur2.NumeroJoueur AS P2noJoueur,
		   	Passeur2.joueur_event_ref AS P2jId
		FROM
			TableEvenement0
		INNER JOIN TableJoueur ON (TableEvenement0.joueur_event_ref = TableJoueur.joueur_id)
		INNER JOIN TableMatch ON (TableMatch.matchIdRef = TableEvenement0.match_event_id)
		LEFT JOIN (
        	SELECT 
              	event_id,
		    	joueur_event_ref,
				chrono,
				TableJoueur.NomJoueur,
				TableJoueur.NumeroJoueur
			FROM
				TableEvenement0
               	INNER JOIN TableJoueur ON (TableEvenement0.joueur_event_ref = TableJoueur.joueur_id)
               	INNER JOIN TableMatch ON (TableMatch.matchIdRef = TableEvenement0.match_event_id)    
				WHERE event_id IN (
    				SELECT if(COUNT(*) >1, MAX(event_id),NULL) as max_event_id
                 	FROM TableEvenement0 
        			INNER JOIN TableMatch ON (TableMatch.matchIdRef = TableEvenement0.match_event_id)  
        		 	WHERE TableEvenement0.code = 1
						AND match_id = '{$matchPourVideos}' 
                	GROUP BY chrono
    			)
    	) AS Passeur2 ON (
```

## stats2/sommaire2JSON.php:160 — SELECT

**Analyse :** Lecture/contrôle de schéma/catalogue : consommation par noms, comptage ou projection ; pas de casse de largeur établie. Voir distinctions et exceptions dans le rapport.

```sql
SELECT 
	   		TableEvenement0.joueur_event_ref,
	TableEvenement0.noSequence,
			TableEvenement0.chrono,
			TableEvenement0.event_id as premier_passeur,
			TableJoueur.NomJoueur,
		   	TableJoueur.NumeroJoueur,
			Passeur2.NomJoueur AS P2nomJoueur,
		  	Passeur2.NumeroJoueur AS P2noJoueur,
		   	Passeur2.joueur_event_ref AS P2jId
		FROM
			TableEvenement0
		INNER JOIN TableJoueur ON (TableEvenement0.joueur_event_ref = TableJoueur.joueur_id)
		INNER JOIN TableMatch ON (TableMatch.matchIdRef = TableEvenement0.match_event_id)
		LEFT JOIN (
        	SELECT 
              	event_id,
		    	joueur_event_ref,
				chrono,
				TableJoueur.NomJoueur,
				TableJoueur.NumeroJoueur
			FROM
				TableEvenement0
               	INNER JOIN TableJoueur ON (TableEvenement0.joueur_event_ref = TableJoueur.joueur_id)
               	INNER JOIN TableMatch ON (TableMatch.matchIdRef = TableEvenement0.match_event_id)    
				WHERE event_id IN (
    				SELECT if(COUNT(*) >1, MAX(event_id),NULL) as max_event_id
                 	FROM TableEvenement0 
        			INNER JOIN TableMatch ON (TableMatch.matchIdRef = TableEvenement0.match_event_id)  
        		 	WHERE TableEvenement0.code = 1
						AND match_id = '{$matchPourVideos}' 
                	GROUP BY chrono
    			)
    	) AS Passeur2 ON (
                (Passeur2.chrono = TableEvenement0.chrono)
            	)
		
		WHERE
			TableEvenement0.code = 1
			AND match_id = '{$matchPourVideos}' AND ((TableEvenement0.event_id <> Passeur2.event_id) OR Passeur2.event_id IS NULL )
    ) AS Passeur1 ON (Passeur1.chrono = TableEvenement0.chrono) 
	WHERE
		(match_id = '{$matchPourVideos}')
		AND (TableEvenement0.code = 0)
		AND (Video.type = 0 OR Video.type IS NULL)
	ORDER BY TableEvenement0.chrono , angleOk DESC"
```

## stats2/sommaire2JSON.php:175 — SELECT

**Analyse :** Lecture/contrôle de schéma/catalogue : consommation par noms, comptage ou projection ; pas de casse de largeur établie. Voir distinctions et exceptions dans le rapport.

```sql
SELECT 
              	event_id,
		    	joueur_event_ref,
				chrono,
				TableJoueur.NomJoueur,
				TableJoueur.NumeroJoueur
			FROM
				TableEvenement0
               	INNER JOIN TableJoueur ON (TableEvenement0.joueur_event_ref = TableJoueur.joueur_id)
               	INNER JOIN TableMatch ON (TableMatch.matchIdRef = TableEvenement0.match_event_id)    
				WHERE event_id IN (
    				SELECT if(COUNT(*) >1, MAX(event_id),NULL) as max_event_id
                 	FROM TableEvenement0 
        			INNER JOIN TableMatch ON (TableMatch.matchIdRef = TableEvenement0.match_event_id)  
        		 	WHERE TableEvenement0.code = 1
						AND match_id = '{$matchPourVideos}' 
                	GROUP BY chrono
    			)
    	) AS Passeur2 ON (
                (Passeur2.chrono = TableEvenement0.chrono)
            	)
		
		WHERE
			TableEvenement0.code = 1
			AND match_id = '{$matchPourVideos}' AND ((TableEvenement0.event_id <> Passeur2.event_id) OR Passeur2.event_id IS NULL )
    ) AS Passeur1 ON (Passeur1.chrono = TableEvenement0.chrono) 
	WHERE
		(match_id = '{$matchPourVideos}')
		AND (TableEvenement0.code = 0)
		AND (Video.type = 0 OR Video.type IS NULL)
	ORDER BY TableEvenement0.chrono , angleOk DESC"
```

## stats2/sommaire2JSON.php:186 — SELECT

**Analyse :** Lecture/contrôle de schéma/catalogue : consommation par noms, comptage ou projection ; pas de casse de largeur établie. Voir distinctions et exceptions dans le rapport.

```sql
SELECT if(COUNT(*) >1, MAX(event_id),NULL) as max_event_id
                 	FROM TableEvenement0 
        			INNER JOIN TableMatch ON (TableMatch.matchIdRef = TableEvenement0.match_event_id)  
        		 	WHERE TableEvenement0.code = 1
						AND match_id = '{$matchPourVideos}' 
                	GROUP BY chrono
    			)
    	) AS Passeur2 ON (
                (Passeur2.chrono = TableEvenement0.chrono)
            	)
		
		WHERE
			TableEvenement0.code = 1
			AND match_id = '{$matchPourVideos}' AND ((TableEvenement0.event_id <> Passeur2.event_id) OR Passeur2.event_id IS NULL )
    ) AS Passeur1 ON (Passeur1.chrono = TableEvenement0.chrono) 
	WHERE
		(match_id = '{$matchPourVideos}')
		AND (TableEvenement0.code = 0)
		AND (Video.type = 0 OR Video.type IS NULL)
	ORDER BY TableEvenement0.chrono , angleOk DESC"
```

## stats2/sommaire2JSON.php:212 — SELECT

**Analyse :** Lecture/contrôle de schéma/catalogue : consommation par noms, comptage ou projection ; pas de casse de largeur établie. Voir distinctions et exceptions dans le rapport.

```sql
SELECT
    COUNT(*) AS nb_buts,
    SUM(CASE WHEN TableJoueur.joueur_id IS NULL THEN 1 ELSE 0 END) AS nb_sans_joueur
 FROM TableEvenement0
 LEFT JOIN TableJoueur
    ON (TableEvenement0.joueur_event_ref = TableJoueur.joueur_id)
 WHERE match_event_id = '{$matchID}'
    AND code = 0") or die(mysqli_error($conn))
```

## stats2/sommaire2JSON.php:317 — SELECT

**Analyse :** Lecture/contrôle de schéma/catalogue : consommation par noms, comptage ou projection ; pas de casse de largeur établie. Voir distinctions et exceptions dans le rapport.

```sql
SELECT TableEvenement0.*, TableJoueur.NomJoueur, TableEquipe.nom_equipe 
 FROM TableEvenement0
 LEFT JOIN TableJoueur
 	ON (TableJoueur.joueur_id=TableEvenement0.joueur_event_ref)
 LEFT JOIN TableEquipe
 	ON (TableEquipe.equipe_id=TableEvenement0.equipe_event_id)

 	WHERE match_event_id = '{$matchID}' AND code = 4 ORDER BY chrono")
or die(mysqli_error($conn))
```

## stats2/sommaire2JSON.php:428 — SELECT

**Analyse :** Lecture/contrôle de schéma/catalogue : consommation par noms, comptage ou projection ; pas de casse de largeur établie. Voir distinctions et exceptions dans le rapport.

```sql
SELECT * FROM TableEvenement0 WHERE match_event_id = '{$matchID}' AND code = 11 ORDER BY souscode ASC")
or die(mysqli_error($conn))
```

## stats2/sommaire2JSON.php:469 — SELECT

**Analyse :** Lecture/contrôle de schéma/catalogue : consommation par noms, comptage ou projection ; pas de casse de largeur établie. Voir distinctions et exceptions dans le rapport.

```sql
SELECT TableEvenement0.*, Video.*, TableJoueur.*,TableEquipe.* FROM TableEvenement0 
										JOIN TableJoueur
											ON (TableEvenement0.joueur_event_ref=TableJoueur.joueur_id)
										JOIN TableEquipe
											ON (TableEvenement0.equipe_event_id=TableEquipe.equipe_id)
										LEFT JOIN
											Video ON (Video.reference = TableEvenement0.event_id)
										WHERE match_event_id = '{$matchID}' AND code = 2 ORDER BY TableEvenement0.chrono")
or die(mysqli_error($conn))
```

## stats2/stats2JSON.php:70 — SELECT

**Analyse :** Lecture/contrôle de schéma/catalogue : consommation par noms, comptage ou projection ; pas de casse de largeur établie. Voir distinctions et exceptions dans le rapport.

```sql
SELECT * FROM TableEvenement0 WHERE equipe_event_id = '$equipeID' AND code <9 AND match_event_id = '$matchId'")
or die(mysqli_error($conn)."SELECT * FROM TableEvenement0 WHERE equipe_event_id = '$equipeID' AND code <9 AND match_event_id = '$matchId'")
```

## stats2/stats2JSON.php:71 — SELECT

**Analyse :** Lecture/contrôle de schéma/catalogue : consommation par noms, comptage ou projection ; pas de casse de largeur établie. Voir distinctions et exceptions dans le rapport.

```sql
SELECT * FROM TableEvenement0 WHERE equipe_event_id = '$equipeID' AND code <9 AND match_event_id = '$matchId'")
```

## stats2/statsequipes.php:116 — SELECT

**Analyse :** Lecture/contrôle de schéma/catalogue : consommation par noms, comptage ou projection ; pas de casse de largeur établie. Voir distinctions et exceptions dans le rapport.

```sql
SELECT * FROM TableEvenement0 WHERE equipe_event_id = '$equipeID'")
or die(mysql_error())
```

## stats2/statsequipes.php:235 — SELECT

**Analyse :** Lecture/contrôle de schéma/catalogue : consommation par noms, comptage ou projection ; pas de casse de largeur établie. Voir distinctions et exceptions dans le rapport.

```sql
SELECT * FROM TableEvenement0 WHERE match_event_id = '{$matchID}' GROUP BY equipe_event_id")
or die(mysql_error())
```

## stats2/statsequipes.php:258 — SELECT

**Analyse :** Lecture/contrôle de schéma/catalogue : consommation par noms, comptage ou projection ; pas de casse de largeur établie. Voir distinctions et exceptions dans le rapport.

```sql
SELECT * FROM TableEvenement0 WHERE match_event_id = '{$matchID}' AND equipe_event_id= '{$Ieq}' AND code = '0'")
or die(mysql_error())
```

## stats2/statsequipes.php:264 — SELECT

**Analyse :** Lecture/contrôle de schéma/catalogue : consommation par noms, comptage ou projection ; pas de casse de largeur établie. Voir distinctions et exceptions dans le rapport.

```sql
SELECT joueur_event_ref FROM TableEvenement0 WHERE match_event_id = '{$matchID}' AND equipe_event_id= '{$Ieq}' AND chrono = '{$rangeeEv['chrono']}' AND code = '1'")
				or die(mysql_error())
```

## stats2/statsequipes.php:280 — SELECT

**Analyse :** Lecture/contrôle de schéma/catalogue : consommation par noms, comptage ou projection ; pas de casse de largeur établie. Voir distinctions et exceptions dans le rapport.

```sql
SELECT * FROM TableEvenement0 WHERE match_event_id = '{$matchID}' AND equipe_event_id= '{$Ieq}'")
or die(mysql_error())
```

## stats2/statsJoueur2JSON.php:57 — SELECT

**Analyse :** Lecture/contrôle de schéma/catalogue : consommation par noms, comptage ou projection ; pas de casse de largeur établie. Voir distinctions et exceptions dans le rapport.

```sql
SELECT Ligue.ID_Ligue, Ligue.Nom_Ligue, saisonId, premierMatch, dernierMatch, nom, SUM(e.PJ) as PJ, TableEquipe.nom_equipe, TableEquipe.equipe_id, IFNULL(SUM(b.B),0) as Buts,  IFNULL(SUM(Pun.Pun),0) as Pun,  IFNULL(SUM(P.P),0) as Passes FROM TableSaison as s1
JOIN Ligue 
 on Ligue.ID_Ligue=s1.ligueRef
 JOIN abonJoueurLigue 
 on abonJoueurLigue.ligueId=s1.ligueRef
 LEFT JOIN abonEquipeLigue
 on abonEquipeLigue.ligueId=Ligue.ID_Ligue
 JOIN TableEquipe 
 ON abonEquipeLigue.equipeId=TableEquipe.equipe_id
 JOIN TableMatch as t1
on (t1.date BETWEEN s1.premierMatch AND s1.dernierMatch AND t1.ligueRef=s1.ligueRef  AND  (t1.eq_dom=TableEquipe.equipe_id OR t1.eq_vis=TableEquipe.equipe_id ))

Join (
		SELECT count(*) as PJ, TableEvenement0.match_event_id, Min(TableEvenement0.equipe_event_id) as eq
		FROM TableEvenement0 
		where TableEvenement0.code = 3 and TableEvenement0.joueur_event_ref='$joueurId'
		GROUP by TableEvenement0.match_event_id
	) as e
on (TableEquipe.equipe_id=e.eq AND t1.matchIdRef=e.match_event_id )

LEfT Join (
		SELECT count(*) as B, TableEvenement0.match_event_id, Min(TableEvenement0.equipe_event_id) as eq
		FROM TableEvenement0 
		where TableEvenement0.code = 0 and TableEvenement0.joueur_event_ref='$joueurId'
		GROUP by TableEvenement0.match_event_id
	) as b
on (TableEquipe.equipe_id=b.eq AND t1.matchIdRef=b.match_event_id )
LEfT Join (
		SELECT count(*) as P, TableEvenement0.match_event_id, Min(TableEvenement0.equipe_event_id) as eq
		FROM TableEvenement0 
		where TableEvenement0.code = 1 and TableEvenement0.joueur_event_ref='$joueurId'
		GROUP by TableEvenement0.match_event_id
	) as P
on (TableEquipe.equipe_id=P.eq AND t1.matchIdRef=P.match_event_id )
LEfT  Join (
		SELECT count(*) as Pun, TableEvenement0.match_event_id, Min(TableEvenement0.equipe_event_id) as eq
		FROM TableEvenement0 
		where TableEvenement0.code = 4 and TableEvenement0.joueur_event_ref='$joueurId'
		GROUP by TableEvenement0.match_event_id
	) as Pun
on (TableEquipe.equipe_id=Pun.eq AND t1.matchIdRef=Pun.match_event_id )


where abonJoueurLigue.joueurId='$joueurId'
group by  saisonId, abonEquipeLigue.equipeId ORder By Ligue.ID_Ligue, saisonId, abonEquipeLigue.equipeId"
)or die(mysq
```

## stats2/statsJoueur2JSON.php:70 — SELECT

**Analyse :** Lecture/contrôle de schéma/catalogue : consommation par noms, comptage ou projection ; pas de casse de largeur établie. Voir distinctions et exceptions dans le rapport.

```sql
SELECT count(*) as PJ, TableEvenement0.match_event_id, Min(TableEvenement0.equipe_event_id) as eq
		FROM TableEvenement0 
		where TableEvenement0.code = 3 and TableEvenement0.joueur_event_ref='$joueurId'
		GROUP by TableEvenement0.match_event_id
	) as e
on (TableEquipe.equipe_id=e.eq AND t1.matchIdRef=e.match_event_id )

LEfT Join (
		SELECT count(*) as B, TableEvenement0.match_event_id, Min(TableEvenement0.equipe_event_id) as eq
		FROM TableEvenement0 
		where TableEvenement0.code = 0 and TableEvenement0.joueur_event_ref='$joueurId'
		GROUP by TableEvenement0.match_event_id
	) as b
on (TableEquipe.equipe_id=b.eq AND t1.matchIdRef=b.match_event_id )
LEfT Join (
		SELECT count(*) as P, TableEvenement0.match_event_id, Min(TableEvenement0.equipe_event_id) as eq
		FROM TableEvenement0 
		where TableEvenement0.code = 1 and TableEvenement0.joueur_event_ref='$joueurId'
		GROUP by TableEvenement0.match_event_id
	) as P
on (TableEquipe.equipe_id=P.eq AND t1.matchIdRef=P.match_event_id )
LEfT  Join (
		SELECT count(*) as Pun, TableEvenement0.match_event_id, Min(TableEvenement0.equipe_event_id) as eq
		FROM TableEvenement0 
		where TableEvenement0.code = 4 and TableEvenement0.joueur_event_ref='$joueurId'
		GROUP by TableEvenement0.match_event_id
	) as Pun
on (TableEquipe.equipe_id=Pun.eq AND t1.matchIdRef=Pun.match_event_id )


where abonJoueurLigue.joueurId='$joueurId'
group by  saisonId, abonEquipeLigue.equipeId ORder By Ligue.ID_Ligue, saisonId, abonEquipeLigue.equipeId"
)or die(mysqli_error($conn))
```

## stats2/statsJoueur2JSON.php:78 — SELECT

**Analyse :** Lecture/contrôle de schéma/catalogue : consommation par noms, comptage ou projection ; pas de casse de largeur établie. Voir distinctions et exceptions dans le rapport.

```sql
SELECT count(*) as B, TableEvenement0.match_event_id, Min(TableEvenement0.equipe_event_id) as eq
		FROM TableEvenement0 
		where TableEvenement0.code = 0 and TableEvenement0.joueur_event_ref='$joueurId'
		GROUP by TableEvenement0.match_event_id
	) as b
on (TableEquipe.equipe_id=b.eq AND t1.matchIdRef=b.match_event_id )
LEfT Join (
		SELECT count(*) as P, TableEvenement0.match_event_id, Min(TableEvenement0.equipe_event_id) as eq
		FROM TableEvenement0 
		where TableEvenement0.code = 1 and TableEvenement0.joueur_event_ref='$joueurId'
		GROUP by TableEvenement0.match_event_id
	) as P
on (TableEquipe.equipe_id=P.eq AND t1.matchIdRef=P.match_event_id )
LEfT  Join (
		SELECT count(*) as Pun, TableEvenement0.match_event_id, Min(TableEvenement0.equipe_event_id) as eq
		FROM TableEvenement0 
		where TableEvenement0.code = 4 and TableEvenement0.joueur_event_ref='$joueurId'
		GROUP by TableEvenement0.match_event_id
	) as Pun
on (TableEquipe.equipe_id=Pun.eq AND t1.matchIdRef=Pun.match_event_id )


where abonJoueurLigue.joueurId='$joueurId'
group by  saisonId, abonEquipeLigue.equipeId ORder By Ligue.ID_Ligue, saisonId, abonEquipeLigue.equipeId"
)or die(mysqli_error($conn))
```

## stats2/statsJoueur2JSON.php:85 — SELECT

**Analyse :** Lecture/contrôle de schéma/catalogue : consommation par noms, comptage ou projection ; pas de casse de largeur établie. Voir distinctions et exceptions dans le rapport.

```sql
SELECT count(*) as P, TableEvenement0.match_event_id, Min(TableEvenement0.equipe_event_id) as eq
		FROM TableEvenement0 
		where TableEvenement0.code = 1 and TableEvenement0.joueur_event_ref='$joueurId'
		GROUP by TableEvenement0.match_event_id
	) as P
on (TableEquipe.equipe_id=P.eq AND t1.matchIdRef=P.match_event_id )
LEfT  Join (
		SELECT count(*) as Pun, TableEvenement0.match_event_id, Min(TableEvenement0.equipe_event_id) as eq
		FROM TableEvenement0 
		where TableEvenement0.code = 4 and TableEvenement0.joueur_event_ref='$joueurId'
		GROUP by TableEvenement0.match_event_id
	) as Pun
on (TableEquipe.equipe_id=Pun.eq AND t1.matchIdRef=Pun.match_event_id )


where abonJoueurLigue.joueurId='$joueurId'
group by  saisonId, abonEquipeLigue.equipeId ORder By Ligue.ID_Ligue, saisonId, abonEquipeLigue.equipeId"
)or die(mysqli_error($conn))
```

## stats2/statsJoueur2JSON.php:92 — SELECT

**Analyse :** Lecture/contrôle de schéma/catalogue : consommation par noms, comptage ou projection ; pas de casse de largeur établie. Voir distinctions et exceptions dans le rapport.

```sql
SELECT count(*) as Pun, TableEvenement0.match_event_id, Min(TableEvenement0.equipe_event_id) as eq
		FROM TableEvenement0 
		where TableEvenement0.code = 4 and TableEvenement0.joueur_event_ref='$joueurId'
		GROUP by TableEvenement0.match_event_id
	) as Pun
on (TableEquipe.equipe_id=Pun.eq AND t1.matchIdRef=Pun.match_event_id )


where abonJoueurLigue.joueurId='$joueurId'
group by  saisonId, abonEquipeLigue.equipeId ORder By Ligue.ID_Ligue, saisonId, abonEquipeLigue.equipeId"
)or die(mysqli_error($conn))
```

## stats2/statsJoueur2JSON.php:210 — SELECT

**Analyse :** Commentaire PHP : inactif dans cet état.

```sql
SELECT TableMatch.*, TableEvenement0.*, TableEquipe.* 
		 		FROM TableEvenement0
		 		JOIN TableMatch
		 			ON (TableMatch.matchIdRef=TableEvenement0.match_event_id)
		 		JOIN TableEquipe
		 			ON (TableEvenement0.equipe_event_id=TableEquipe.equipe_id)
		 		WHERE  
		 				joueur_event_ref='{$joueurId}' 
		 			AND chrono>=(UNIX_TIMESTAMP('{$listeLigue[$a]['saisons'][$ISai]['pm']}')*1000) 
		 			AND chrono<=(UNIX_TIMESTAMP('{$listeLigue[$a]['saisons'][$ISai]['dm']}')*1000) 
		 			AND TableMatch.ligueRef='{$listeLigue[$a]['ligueId']}'
		 			ORDER BY equipe_event_id"
```

## stats2/unitesSpeciales2JSON.php:74 — SELECT

**Analyse :** Commentaire PHP : inactif dans cet état.

```sql
SELECT TableEvenement0.*, TableJoueur.NomJoueur, TableJoueur.NumeroJoueur  FROM TableEvenement0 JOIN TableJoueur ON (TableEvenement0.joueur_event_ref=TableJoueur.joueur_id) WHERE equipe_event_id = '{$getEquipe}' AND match_event_id = '{$lesMatchs[$Im]}'")
//or die(mysql_error())
```

## stats2/unitesSpeciales2JSON.php:99 — SELECT

**Analyse :** Lecture/contrôle de schéma/catalogue : consommation par noms, comptage ou projection ; pas de casse de largeur établie. Voir distinctions et exceptions dans le rapport.

```sql
SELECT TableMatch.*, TableEvenement0.equipe_event_id ,TableEvenement0.code, TableEvenement0.souscode
						FROM {$tableMatch} 
							JOIN TableEvenement0 
								ON (TableMatch.matchIdRef=TableEvenement0.match_event_id) 
						WHERE (TableMatch.eq_dom ='{$statsUniSpec[$Id]['equipeId']}' OR TableMatch.eq_vis ='{$statsUniSpec[$Id]['equipeId']}')
							AND TableMatch.date>='{$premierMatch}' AND TableMatch.date<='{$dernierMatch}' 
							AND (TableEvenement0.code='4' OR (TableEvenement0.code=0 AND TableEvenement0.souscode>=40 AND TableEvenement0.souscode<60))")
or die(mysqli_error($conn)." Select TableMatch no2")
```

## statsJoueur2JSON_old.php:145 — SELECT

**Analyse :** Lecture/contrôle de schéma/catalogue : consommation par noms, comptage ou projection ; pas de casse de largeur établie. Voir distinctions et exceptions dans le rapport.

```sql
SELECT equipe_event_id FROM TableEvenement0 where joueur_event_ref ='$joueurId' 
		AND chrono>=(UNIX_TIMESTAMP('{$pm}')*1000) AND chrono<=(UNIX_TIMESTAMP('{$dm}')*1000)
				 GROUP BY equipe_event_id")
		or die(mysql_error())
```

## statsJoueur2JSON_old.php:173 — SELECT

**Analyse :** Lecture/contrôle de schéma/catalogue : consommation par noms, comptage ou projection ; pas de casse de largeur établie. Voir distinctions et exceptions dans le rapport.

```sql
SELECT * FROM TableEvenement0 WHERE joueur_event_ref ='$joueurId' 
			AND chrono>=(UNIX_TIMESTAMP('$pm')*1000) AND chrono<=(UNIX_TIMESTAMP('$dm')*1000)		
			AND equipe_event_id = {$monEq}")
		
			or die(mysql_error())
```

## syncboard/scriptsSB/infoMatch2SB.php:126 — SELECT

**Analyse :** Lecture/contrôle de schéma/catalogue : consommation par noms, comptage ou projection ; pas de casse de largeur établie. Voir distinctions et exceptions dans le rapport.

```sql
SELECT *
								FROM TableEvenement0 
									WHERE match_event_id='{$equipeVis['matchIdRef']}'
									ORDER BY code, souscode ASC") or die(mysql_error())
```

## syncboard/scriptsSB/syncMatchsSB.php:66 — SELECT

**Analyse :** Lecture/contrôle de schéma/catalogue : consommation par noms, comptage ou projection ; pas de casse de largeur établie. Voir distinctions et exceptions dans le rapport.

```sql
SELECT event_id FROM {$tableEvent} WHERE 1 ORDER BY event_id DESC LIMIT 0,1"
```

## syncboard/scriptsSB/syncMatchsSB.php:84 — DELETE FROM

**Analyse :** Élevé après publication si cible publiée : mutation/suppression hors journal ; compatible avec la seule colonne nullable.

```sql
DELETE FROM {$tableEvent} WHERE chrono='{$leMatch[$IJ]['but']['chrono']}' AND match_event_id='{$leMatch[$IJ]['but']['match_id']}'"
```

## syncboard/scriptsSB/syncMatchsSB.php:89 — INSERT INTO

**Analyse :** Liste de colonnes ou SET : compatible avec ajout nullable ; nouvelle ligne non marquée. Si recréation, perte de provenance et de références à examiner avec la suppression correspondante.

```sql
INSERT INTO {$tableEvent} (match_event_id, equipe_event_id,joueur_event_ref,chrono,souscode,code) VALUES ('{$leMatch[$IJ]['but']['match_id']}','{$leMatch[$IJ]['but']['eqId']}','{$leMatch[$IJ]['but']['m']}','{$leMatch[$IJ]['but']['chrono']}','{$leMatch[$IJ]['but']['sc']}',0)"
```

## syncboard/scriptsSB/syncMatchsSB.php:90 — INSERT INTO

**Analyse :** Liste de colonnes ou SET : compatible avec ajout nullable ; nouvelle ligne non marquée. Si recréation, perte de provenance et de références à examiner avec la suppression correspondante.

```sql
INSERT INTO {$tableEvent} (match_event_id, equipe_event_id,joueur_event_ref,chrono,souscode,code) VALUES ('{$leMatch[$IJ]['but']['match_id']}','{$leMatch[$IJ]['but']['eqId']}','{$leMatch[$IJ]['but']['p1']}','{$leMatch[$IJ]['but']['chrono']}','{$leMatch[$IJ]['but']['sc']}',1)"
```

## syncboard/scriptsSB/syncMatchsSB.php:91 — INSERT INTO

**Analyse :** Liste de colonnes ou SET : compatible avec ajout nullable ; nouvelle ligne non marquée. Si recréation, perte de provenance et de références à examiner avec la suppression correspondante.

```sql
INSERT INTO {$tableEvent} (match_event_id, equipe_event_id,joueur_event_ref,chrono,souscode,code) VALUES ('{$leMatch[$IJ]['but']['match_id']}','{$leMatch[$IJ]['but']['eqId']}','{$leMatch[$IJ]['but']['p2']}','{$leMatch[$IJ]['but']['chrono']}','{$leMatch[$IJ]['but']['sc']}',1)"
```

## syncboard/scriptsSB/syncMatchsSB.php:102 — SELECT

**Analyse :** Lecture/contrôle de schéma/catalogue : consommation par noms, comptage ou projection ; pas de casse de largeur établie. Voir distinctions et exceptions dans le rapport.

```sql
SELECT * FROM {$tableEvent} WHERE match_event_id='{$leMatch[$IJ]['but']['match_id']}' AND code=0 AND equipe_event_id='{$leMatch[$IJ]['but']['eqId']}'"
```

## syncboard/scriptsSB/syncMatchsSB.php:127 — DELETE FROM

**Analyse :** Élevé après publication si cible publiée : mutation/suppression hors journal ; compatible avec la seule colonne nullable.

```sql
DELETE FROM {$tableEvent} WHERE chrono='{$leMatch[$IJ]['punition']['chrono']}' AND match_event_id='{$leMatch[$IJ]['punition']['match_id']}'"
```

## syncboard/scriptsSB/syncMatchsSB.php:131 — INSERT INTO

**Analyse :** Liste de colonnes ou SET : compatible avec ajout nullable ; nouvelle ligne non marquée. Si recréation, perte de provenance et de références à examiner avec la suppression correspondante.

```sql
INSERT INTO {$tableEvent} (match_event_id, equipe_event_id,joueur_event_ref,chrono,souscode,code) VALUES ('{$leMatch[$IJ]['punition']['match_id']}','{$leMatch[$IJ]['punition']['eqId']}','{$leMatch[$IJ]['punition']['joueur']}','{$leMatch[$IJ]['punition']['chrono']}','{$leMatch[$IJ]['punition']['sc']}',4)"
```

## syncboard/scriptsSB/syncMatchsSB.php:165 — DELETE FROM

**Analyse :** Élevé après publication si cible publiée : mutation/suppression hors journal ; compatible avec la seule colonne nullable.

```sql
DELETE FROM {$tableEvent} WHERE chrono='{$leMatch[$IJ]['fusillade']['chrono']}' AND match_event_id='{$leMatch[$IJ]['fusillade']['match_id']}'"
```

## syncboard/scriptsSB/syncMatchsSB.php:169 — INSERT INTO

**Analyse :** Liste de colonnes ou SET : compatible avec ajout nullable ; nouvelle ligne non marquée. Si recréation, perte de provenance et de références à examiner avec la suppression correspondante.

```sql
INSERT INTO {$tableEvent} (match_event_id, equipe_event_id,joueur_event_ref,chrono,souscode,code) VALUES ('{$leMatch[$IJ]['fusillade']['match_id']}','{$leMatch[$IJ]['fusillade']['eqId']}','{$leMatch[$IJ]['fusillade']['joueur']}','{$leMatch[$IJ]['fusillade']['chrono']}','{$leMatch[$IJ]['fusillade']['sc']}',2)"
```

## syncboard/scriptsSB/syncMatchsSB.php:187 — DELETE FROM

**Analyse :** Élevé après publication si cible publiée : mutation/suppression hors journal ; compatible avec la seule colonne nullable.

```sql
DELETE FROM {$tableEvent} WHERE chrono='{$leMatch[$IJ]['periode']['chrono']}' AND match_event_id='{$leMatch[$IJ]['periode']['match_id']}'"
```

## syncboard/scriptsSB/syncMatchsSB.php:191 — INSERT INTO

**Analyse :** Liste de colonnes ou SET : compatible avec ajout nullable ; nouvelle ligne non marquée. Si recréation, perte de provenance et de références à examiner avec la suppression correspondante.

```sql
INSERT INTO {$tableEvent} (match_event_id, equipe_event_id,joueur_event_ref,chrono,souscode,code) VALUES ('{$leMatch[$IJ]['periode']['match_id']}',0,0,'{$leMatch[$IJ]['periode']['chrono']}','{$leMatch[$IJ]['periode']['sc']}',11)"
```

## syncboard/scriptsSB/syncMatchsSB.php:208 — DELETE FROM

**Analyse :** Commentaire PHP : inactif dans cet état.

```sql
DELETE FROM {$tableEvent} WHERE chrono=$leMatch[$IJ]['debutMatch']['chrono'] AND match_event_id='{$leMatch[$IJ]['debutMatch']['match_id']}'"
```

## syncboard/scriptsSB/syncMatchsSB.php:214 — INSERT INTO

**Analyse :** Liste de colonnes ou SET : compatible avec ajout nullable ; nouvelle ligne non marquée. Si recréation, perte de provenance et de références à examiner avec la suppression correspondante.

```sql
INSERT INTO {$tableEvent} (match_event_id, equipe_event_id,joueur_event_ref,chrono,souscode,code) VALUES ('{$leMatch[$IJ]['debutMatch']['match_id']}','{$leMatch[$IJ]['debutMatch']['eqDom']}','{$leMatch[$IJ]['debutMatch']['gDom']}','{$leMatch[$IJ]['debutMatch']['chrono']}',5,3)"
```

## syncboard/scriptsSB/syncMatchsSB.php:215 — INSERT INTO

**Analyse :** Liste de colonnes ou SET : compatible avec ajout nullable ; nouvelle ligne non marquée. Si recréation, perte de provenance et de références à examiner avec la suppression correspondante.

```sql
INSERT INTO {$tableEvent} (match_event_id, equipe_event_id,joueur_event_ref,chrono,souscode,code) VALUES ('{$leMatch[$IJ]['debutMatch']['match_id']}','{$leMatch[$IJ]['debutMatch']['eqVis']}','{$leMatch[$IJ]['debutMatch']['gVis']}','{$leMatch[$IJ]['debutMatch']['chrono']}',5,3)"
```

## syncboard/scriptsSB/syncMatchsSB.php:216 — INSERT INTO

**Analyse :** Liste de colonnes ou SET : compatible avec ajout nullable ; nouvelle ligne non marquée. Si recréation, perte de provenance et de références à examiner avec la suppression correspondante.

```sql
INSERT INTO {$tableEvent} (match_event_id, equipe_event_id,joueur_event_ref,chrono,souscode,code) VALUES ('{$leMatch[$IJ]['debutMatch']['match_id']}'," . $code1010 . " ,'{$leMatch[$IJ]['debutMatch']['ligueId']}','{$leMatch[$IJ]['debutMatch']['chrono']}',0,10)"
```

## syncboard/scriptsSB/syncMatchsSB.php:225 — INSERT INTO

**Analyse :** Liste de colonnes ou SET : compatible avec ajout nullable ; nouvelle ligne non marquée. Si recréation, perte de provenance et de références à examiner avec la suppression correspondante.

```sql
INSERT INTO {$tableEvent} (match_event_id, equipe_event_id,joueur_event_ref,chrono,souscode,code) VALUES ('{$leMatch[$IJ]['debutMatch']['match_id']}','{$leMatch[$IJ]['debutMatch']['eqDom']}','{$leMatch[$IJ]['debutMatch']['alDom'][$cDom]}','{$leMatch[$IJ]['debutMatch']['chrono']}',0,3)"
```

## syncboard/scriptsSB/syncMatchsSB.php:230 — INSERT INTO

**Analyse :** Liste de colonnes ou SET : compatible avec ajout nullable ; nouvelle ligne non marquée. Si recréation, perte de provenance et de références à examiner avec la suppression correspondante.

```sql
INSERT INTO {$tableEvent} (match_event_id, equipe_event_id,joueur_event_ref,chrono,souscode,code) VALUES ('{$leMatch[$IJ]['debutMatch']['match_id']}','{$leMatch[$IJ]['debutMatch']['eqVis']}','{$leMatch[$IJ]['debutMatch']['alVis'][$cVis]}','{$leMatch[$IJ]['debutMatch']['chrono']}',0,3)"
```

## syncboard/scriptsSB/syncMatchsSB.php:235 — INSERT INTO

**Analyse :** Liste de colonnes ou SET : compatible avec ajout nullable ; nouvelle ligne non marquée. Si recréation, perte de provenance et de références à examiner avec la suppression correspondante.

```sql
INSERT INTO {$tableEvent} (match_event_id, equipe_event_id,joueur_event_ref,chrono,souscode,code) VALUES ('{$leMatch[$IJ]['debutMatch']['match_id']}','{$leMatch[$IJ]['debutMatch']['alDef'][$cDef]['eq']}','{$leMatch[$IJ]['debutMatch']['alDef'][$cDef]['joueur']}','{$leMatch[$IJ]['debutMatch']['chrono']}',0,3)"
```

## syncboard/scriptsSB/syncMatchsSB.php:259 — INSERT INTO

**Analyse :** Liste de colonnes ou SET : compatible avec ajout nullable ; nouvelle ligne non marquée. Si recréation, perte de provenance et de références à examiner avec la suppression correspondante.

```sql
INSERT INTO {$tableEvent} (match_event_id, equipe_event_id,joueur_event_ref,chrono,souscode,code) VALUES ('{$leMatch[$IJ]['finMatch']['match_id']}',
				0,0,'{$leMatch[$IJ]['finMatch']['chrono']}',10,10)"
```

## syncboard/scriptsSB/syncMatchsSB.php:313 — SELECT

**Analyse :** Lecture/contrôle de schéma/catalogue : consommation par noms, comptage ou projection ; pas de casse de largeur établie. Voir distinctions et exceptions dans le rapport.

```sql
SELECT * FROM {$tableEvent} WHERE event_id>{$vRef[0]} ORDER BY event_id DESC"
```

## syncboard/scriptsSB/syncMatchsSB.php:318 — SELECT

**Analyse :** Lecture/contrôle de schéma/catalogue : consommation par noms, comptage ou projection ; pas de casse de largeur établie. Voir distinctions et exceptions dans le rapport.

```sql
SELECT * FROM {$tableEvent} WHERE event_id<>{$vFin['event_id']}
											AND match_event_id='{$vFin['match_event_id']}'
											AND equipe_event_id='{$vFin['equipe_event_id']}'
											AND joueur_event_ref='{$vFin['joueur_event_ref']}'
											AND code={$vFin['code']}
											AND souscode={$vFin['souscode']}
											AND chrono='{$vFin['chrono']}'
											"
```

## syncboard/scriptsSB/syncMatchsSB.php:335 — DELETE FROM

**Analyse :** Élevé après publication si cible publiée : mutation/suppression hors journal ; compatible avec la seule colonne nullable.

```sql
DELETE FROM {$tableEvent} WHERE event_id={$vCheck['event_id']} "
```

## syncboard/scriptsSB/syncTempsCam.php:36 — SELECT

**Analyse :** Lecture/contrôle de schéma/catalogue : consommation par noms, comptage ou projection ; pas de casse de largeur établie. Voir distinctions et exceptions dans le rapport.

```sql
SELECT chrono,TableMatch.matchIdRef,TableMatch.eq_dom,TableMatch.eq_vis,TableMatch.ligueRef,TableMatch.match_id,TableMatch.arenaId,TableMatch.date FROM TableEvenement0 
			INNER JOIN TableMatch
				ON (TableEvenement0.match_event_id=TableMatch.matchIdRef)
			INNER JOIN AbonnementLigue
				ON (TableMatch.ligueRef=AbonnementLigue.ligueid)
			INNER JOIN TableUser
				ON (AbonnementLigue.userid=TableUser.noCompte)
			WHERE TableEvenement0.chrono>$rrs2 
				AND TableEvenement0.code=0 
				AND TableUser.username='{$username}'
					GROUP BY match_event_id
					"
```

## syncboard/scriptsSB/syncTempsCam.php:156 — SELECT

**Analyse :** Lecture/contrôle de schéma/catalogue : consommation par noms, comptage ou projection ; pas de casse de largeur établie. Voir distinctions et exceptions dans le rapport.

```sql
SELECT event_id,chrono,match_event_id,TableMatch.match_id,TableMatch.ligueRef,TableMatch.eq_dom,TableMatch.eq_vis FROM TableEvenement0 
							INNER JOIN TableMatch
								ON (TableEvenement0.match_event_id=TableMatch.matchIdRef)
			
							WHERE TableEvenement0.chrono>$rrs2 
								AND TableEvenement0.code=0 
								AND match_event_id='{$matchOK[$IM]}' ORDER BY TableEvenement0.chrono ASC LIMIT 0,20"
```

## syncMatchs.php:33 — INSERT INTO

**Analyse :** Liste de colonnes ou SET : compatible avec ajout nullable ; nouvelle ligne non marquée. Si recréation, perte de provenance et de références à examiner avec la suppression correspondante.

```sql
INSERT INTO {$tableEvent} (joueur_event_ref, equipe_event_id, code, chrono,souscode, match_event_id) 
VALUES ('{$intJoueur}', '{$intEquipe}', '{$intEvent}', '{$leMatch['chrono']}','{$leMatch['souscode']}','{$leMatch['match_id']}')")
```

## syncMatchs.php:35 — INSERT INTO

**Analyse :** Commentaire PHP : inactif dans cet état.

```sql
INSERT INTO {$tableEvent} (joueur_event_ref, equipe_event_id, code, chrono, match_event_id) 
//VALUES ( 'test	Match2', 'testMatch2', 'testMatch2', 'testMatch2','testMatch2')")
```

## syncscript/dechargeMatchs.php.old:30 — SELECT

**Analyse :** Copie historique : disponibilité sur le serveur inconnue ; mêmes effets si exécutée.

```sql
SELECT event_id FROM TableEvenement0 WHERE 1 ORDER BY event_id DESC LIMIT 0,1"
```

## syncscript/dechargeMatchs.php.old:66 — DELETE FROM

**Analyse :** Copie historique : disponibilité sur le serveur inconnue ; mêmes effets si exécutée.

```sql
DELETE FROM TableEvenement0 WHERE chrono='{$leMatch[$IJ]['but']['chrono']}' AND match_event_id='{$leMatch[$IJ]['but']['match_id']}'"
```

## syncscript/dechargeMatchs.php.old:71 — SELECT

**Analyse :** Copie historique : disponibilité sur le serveur inconnue ; mêmes effets si exécutée.

```sql
SELECT * FROM TableEvenement0 WHERE match_event_id='{$leMatch[$IJ]['but']['match_id']}' AND code=0 AND noSequence={$leMatch[$IJ]['but']['noseq']}"
```

## syncscript/dechargeMatchs.php.old:78 — INSERT INTO

**Analyse :** Copie historique : disponibilité sur le serveur inconnue ; mêmes effets si exécutée.

```sql
INSERT INTO TableEvenement0 (match_event_id, equipe_event_id,joueur_event_ref,chrono,souscode,code,noSequence) VALUES ('{$leMatch[$IJ]['but']['match_id']}','{$leMatch[$IJ]['but']['eqId']}','{$leMatch[$IJ]['but']['m']}','{$leMatch[$IJ]['but']['chrono']}','{$leMatch[$IJ]['but']['sc']}',0,'{$noseq}')"
```

## syncscript/dechargeMatchs.php.old:79 — INSERT INTO

**Analyse :** Copie historique : disponibilité sur le serveur inconnue ; mêmes effets si exécutée.

```sql
INSERT INTO TableEvenement0 (match_event_id, equipe_event_id,joueur_event_ref,chrono,souscode,code,noSequence) VALUES ('{$leMatch[$IJ]['but']['match_id']}','{$leMatch[$IJ]['but']['eqId']}','{$leMatch[$IJ]['but']['p1']}','{$leMatch[$IJ]['but']['chrono']}','{$leMatch[$IJ]['but']['sc']}',1,'{$noseq}')"
```

## syncscript/dechargeMatchs.php.old:80 — INSERT INTO

**Analyse :** Copie historique : disponibilité sur le serveur inconnue ; mêmes effets si exécutée.

```sql
INSERT INTO TableEvenement0 (match_event_id, equipe_event_id,joueur_event_ref,chrono,souscode,code,noSequence) VALUES ('{$leMatch[$IJ]['but']['match_id']}','{$leMatch[$IJ]['but']['eqId']}','{$leMatch[$IJ]['but']['p2']}','{$leMatch[$IJ]['but']['chrono']}','{$leMatch[$IJ]['but']['sc']}',1,'{$noseq}')"
```

## syncscript/dechargeMatchs.php.old:101 — SELECT

**Analyse :** Copie historique : disponibilité sur le serveur inconnue ; mêmes effets si exécutée.

```sql
SELECT * FROM TableEvenement0 WHERE match_event_id='{$leMatch[$IJ]['but']['match_id']}' AND code=0 AND equipe_event_id='{$leMatch[$IJ]['but']['eqId']}'"
```

## syncscript/dechargeMatchs.php.old:129 — DELETE FROM

**Analyse :** Copie historique : disponibilité sur le serveur inconnue ; mêmes effets si exécutée.

```sql
DELETE FROM TableEvenement0 WHERE chrono='{$leMatch[$IJ]['punition']['chrono']}' AND match_event_id='{$leMatch[$IJ]['punition']['match_id']}'"
```

## syncscript/dechargeMatchs.php.old:134 — SELECT

**Analyse :** Copie historique : disponibilité sur le serveur inconnue ; mêmes effets si exécutée.

```sql
SELECT * FROM TableEvenement0 WHERE match_event_id='{$leMatch[$IJ]['punition']['match_id']}' AND code=4 AND noSequence={$leMatch[$IJ]['punition']['noseq']}"
```

## syncscript/dechargeMatchs.php.old:141 — INSERT INTO

**Analyse :** Copie historique : disponibilité sur le serveur inconnue ; mêmes effets si exécutée.

```sql
INSERT INTO TableEvenement0 (match_event_id, equipe_event_id,joueur_event_ref,chrono,souscode,code,noSequence) VALUES ('{$leMatch[$IJ]['punition']['match_id']}','{$leMatch[$IJ]['punition']['eqId']}','{$leMatch[$IJ]['punition']['joueur']}','{$leMatch[$IJ]['punition']['chrono']}','{$leMatch[$IJ]['punition']['sc']}',4,'{$noseq}')"
```

## syncscript/dechargeMatchs.php.old:197 — DELETE FROM

**Analyse :** Copie historique : disponibilité sur le serveur inconnue ; mêmes effets si exécutée.

```sql
DELETE FROM TableEvenement0 WHERE chrono='{$leMatch[$IJ]['fusillade']['chrono']}' AND match_event_id='{$leMatch[$IJ]['fusillade']['match_id']}'"
```

## syncscript/dechargeMatchs.php.old:202 — INSERT INTO

**Analyse :** Copie historique : disponibilité sur le serveur inconnue ; mêmes effets si exécutée.

```sql
INSERT INTO TableEvenement0 (match_event_id, equipe_event_id,joueur_event_ref,chrono,souscode,code) VALUES ('{$leMatch[$IJ]['fusillade']['match_id']}','{$leMatch[$IJ]['fusillade']['eqId']}','{$leMatch[$IJ]['fusillade']['joueur']}','{$leMatch[$IJ]['fusillade']['chrono']}','{$leMatch[$IJ]['fusillade']['sc']}',2)"
```

## syncscript/dechargeMatchs.php.old:224 — DELETE FROM

**Analyse :** Copie historique : disponibilité sur le serveur inconnue ; mêmes effets si exécutée.

```sql
DELETE FROM TableEvenement0 WHERE chrono='{$leMatch[$IJ]['periode']['chrono']}' AND match_event_id='{$leMatch[$IJ]['periode']['match_id']}'"
```

## syncscript/dechargeMatchs.php.old:229 — SELECT

**Analyse :** Copie historique : disponibilité sur le serveur inconnue ; mêmes effets si exécutée.

```sql
SELECT * FROM TableEvenement0 WHERE chrono='{$leMatch[$IJ]['periode']['chrono']}' AND match_event_id='{$leMatch[$IJ]['periode']['match_id']}'"
```

## syncscript/dechargeMatchs.php.old:237 — INSERT INTO

**Analyse :** Copie historique : disponibilité sur le serveur inconnue ; mêmes effets si exécutée.

```sql
INSERT INTO TableEvenement0 (match_event_id, equipe_event_id,joueur_event_ref,chrono,souscode,code) VALUES ('{$leMatch[$IJ]['periode']['match_id']}',0,0,'{$leMatch[$IJ]['periode']['chrono']}','{$leMatch[$IJ]['periode']['sc']}',11)"
```

## syncscript/dechargeMatchs.php.old:255 — DELETE FROM

**Analyse :** Commentaire PHP : inactif dans cet état.

```sql
DELETE FROM TableEvenement0 WHERE chrono=$leMatch[$IJ]['debutMatch']['chrono'] AND match_event_id='{$leMatch[$IJ]['debutMatch']['match_id']}'"
```

## syncscript/dechargeMatchs.php.old:260 — SELECT

**Analyse :** Copie historique : disponibilité sur le serveur inconnue ; mêmes effets si exécutée.

```sql
SELECT * FROM TableEvenement0 WHERE code =10 AND souscode=0 AND match_event_id='{$leMatch[$IJ]['periode']['match_id']}'"
```

## syncscript/dechargeMatchs.php.old:269 — INSERT INTO

**Analyse :** Copie historique : disponibilité sur le serveur inconnue ; mêmes effets si exécutée.

```sql
INSERT INTO TableEvenement0 (match_event_id, equipe_event_id,joueur_event_ref,chrono,souscode,code) VALUES ('{$leMatch[$IJ]['debutMatch']['match_id']}','{$leMatch[$IJ]['debutMatch']['eqDom']}','{$leMatch[$IJ]['debutMatch']['gDom']}','{$leMatch[$IJ]['debutMatch']['chrono']}',5,3)"
```

## syncscript/dechargeMatchs.php.old:270 — INSERT INTO

**Analyse :** Copie historique : disponibilité sur le serveur inconnue ; mêmes effets si exécutée.

```sql
INSERT INTO TableEvenement0 (match_event_id, equipe_event_id,joueur_event_ref,chrono,souscode,code) VALUES ('{$leMatch[$IJ]['debutMatch']['match_id']}','{$leMatch[$IJ]['debutMatch']['eqVis']}','{$leMatch[$IJ]['debutMatch']['gVis']}','{$leMatch[$IJ]['debutMatch']['chrono']}',5,3)"
```

## syncscript/dechargeMatchs.php.old:271 — INSERT INTO

**Analyse :** Copie historique : disponibilité sur le serveur inconnue ; mêmes effets si exécutée.

```sql
INSERT INTO TableEvenement0 (match_event_id, equipe_event_id,joueur_event_ref,chrono,souscode,code) VALUES ('{$leMatch[$IJ]['debutMatch']['match_id']}'," . $code1010 . " ,'{$leMatch[$IJ]['debutMatch']['ligueId']}','{$leMatch[$IJ]['debutMatch']['chrono']}',0,10)"
```

## syncscript/dechargeMatchs.php.old:280 — INSERT INTO

**Analyse :** Copie historique : disponibilité sur le serveur inconnue ; mêmes effets si exécutée.

```sql
INSERT INTO TableEvenement0 (match_event_id, equipe_event_id,joueur_event_ref,chrono,souscode,code) VALUES ('{$leMatch[$IJ]['debutMatch']['match_id']}','{$leMatch[$IJ]['debutMatch']['eqDom']}','{$leMatch[$IJ]['debutMatch']['alDom'][$cDom]}','{$leMatch[$IJ]['debutMatch']['chrono']}',0,3)"
```

## syncscript/dechargeMatchs.php.old:285 — INSERT INTO

**Analyse :** Copie historique : disponibilité sur le serveur inconnue ; mêmes effets si exécutée.

```sql
INSERT INTO TableEvenement0 (match_event_id, equipe_event_id,joueur_event_ref,chrono,souscode,code) VALUES ('{$leMatch[$IJ]['debutMatch']['match_id']}','{$leMatch[$IJ]['debutMatch']['eqVis']}','{$leMatch[$IJ]['debutMatch']['alVis'][$cVis]}','{$leMatch[$IJ]['debutMatch']['chrono']}',0,3)"
```

## syncscript/dechargeMatchs.php.old:290 — INSERT INTO

**Analyse :** Copie historique : disponibilité sur le serveur inconnue ; mêmes effets si exécutée.

```sql
INSERT INTO TableEvenement0 (match_event_id, equipe_event_id,joueur_event_ref,chrono,souscode,code) VALUES ('{$leMatch[$IJ]['debutMatch']['match_id']}','{$leMatch[$IJ]['debutMatch']['alDef'][$cDef]['eq']}','{$leMatch[$IJ]['debutMatch']['alDef'][$cDef]['joueur']}','{$leMatch[$IJ]['debutMatch']['chrono']}',0,3)"
```

## syncscript/dechargeMatchs.php.old:316 — SELECT

**Analyse :** Copie historique : disponibilité sur le serveur inconnue ; mêmes effets si exécutée.

```sql
SELECT * FROM TableEvenement0 WHERE code =10 AND souscode=10 AND match_event_id='{$leMatch[$IJ]['periode']['match_id']}'"
```

## syncscript/dechargeMatchs.php.old:322 — INSERT INTO

**Analyse :** Copie historique : disponibilité sur le serveur inconnue ; mêmes effets si exécutée.

```sql
INSERT INTO TableEvenement0 (match_event_id, equipe_event_id,joueur_event_ref,chrono,souscode,code) VALUES ('{$leMatch[$IJ]['finMatch']['match_id']}',
				0,0,'{$leMatch[$IJ]['finMatch']['chrono']}',10,10)"
```

## syncscript/dechargeMatchs.php.old:375 — SELECT

**Analyse :** Commentaire PHP : inactif dans cet état.

```sql
SELECT * FROM TableEvenement0 WHERE event_id>{$vRef[0]} ORDER BY event_id DESC"
```

## syncscript/dechargeMatchs.php.old:380 — SELECT

**Analyse :** Commentaire PHP : inactif dans cet état.

```sql
SELECT * FROM TableEvenement0 WHERE event_id<>{$vFin['event_id']}
 AND match_event_id='{$vFin['match_event_id']}'
 AND equipe_event_id='{$vFin['equipe_event_id']}'
 AND joueur_event_ref='{$vFin['joueur_event_ref']}'
 AND code={$vFin['code']}
 AND souscode={$vFin['souscode']}
 AND chrono='{$vFin['chrono']}'
 "
```

## syncscript/dechargeMatchs.php.old:397 — DELETE FROM

**Analyse :** Commentaire PHP : inactif dans cet état.

```sql
DELETE FROM TableEvenement0 WHERE event_id={$vCheck['event_id']} "
```

## syncscript/dechargeMatchs_2.php:38 — SELECT

**Analyse :** Lecture/contrôle de schéma/catalogue : consommation par noms, comptage ou projection ; pas de casse de largeur établie. Voir distinctions et exceptions dans le rapport.

```sql
SELECT event_id FROM TableEvenement0 WHERE 1 ORDER BY event_id DESC LIMIT 0,1"
```

## syncscript/dechargeMatchs_2.php:97 — DELETE FROM

**Analyse :** Élevé après publication si cible publiée : mutation/suppression hors journal ; compatible avec la seule colonne nullable.

```sql
DELETE FROM TableEvenement0 WHERE chrono='{$evenement['chrono']}' AND match_event_id='{$evenement['match_id']}'"
```

## syncscript/dechargeMatchs_2.php:105 — SELECT

**Analyse :** Lecture/contrôle de schéma/catalogue : consommation par noms, comptage ou projection ; pas de casse de largeur établie. Voir distinctions et exceptions dans le rapport.

```sql
SELECT * FROM TableEvenement0 WHERE match_event_id='{$evenement['match_id']}' AND code=0  AND noSequence={$evenement['db_id']}"
```

## syncscript/dechargeMatchs_2.php:111 — UPDATE

**Analyse :** Élevé après publication si cible publiée : mutation/suppression hors journal ; compatible avec la seule colonne nullable.

```sql
UPDATE TableEvenement0
					 SET match_event_id='{$evenement['match_id']}', equipe_event_id='{$evenement['eqId']}' , joueur_event_ref='{$evenement['m']}', code=0 , souscode='{$evenement['sc']}'  
					 WHERE event_id={$evenement['eventId']}") or die(mysqli_error($conn)." sur erreur update but")
```

## syncscript/dechargeMatchs_2.php:120 — SELECT

**Analyse :** Lecture/contrôle de schéma/catalogue : consommation par noms, comptage ou projection ; pas de casse de largeur établie. Voir distinctions et exceptions dans le rapport.

```sql
SELECT * FROM TableEvenement0 WHERE match_event_id='{$evenement['match_id']}' AND code=1 AND chrono='{$chronoBut}'"
```

## syncscript/dechargeMatchs_2.php:121 — UPDATE

**Analyse :** Élevé après publication si cible publiée : mutation/suppression hors journal ; compatible avec la seule colonne nullable.

```sql
UPDATE TableEvenement0 SET match_event_id='{$evenement['match_id']}', equipe_event_id='{$evenement['eqId']}' ,joueur_event_ref='{$evenement['m']}', code=1 , souscode='{$evenement['sc']}'  WHERE event_id={$evenement['eventId']}") or die(mysqli_error($conn)." sur erreur update passe")
```

## syncscript/dechargeMatchs_2.php:148 — INSERT INTO

**Analyse :** Liste de colonnes ou SET : compatible avec ajout nullable ; nouvelle ligne non marquée. Si recréation, perte de provenance et de références à examiner avec la suppression correspondante.

```sql
INSERT INTO TableEvenement0 (match_event_id, equipe_event_id,joueur_event_ref,chrono,souscode,code,noSequence) VALUES ('{$evenement['match_id']}','{$evenement['eqId']}','{$evenement['m']}','{$evenement['chrono']}','{$evenement['sc']}',0,'{$noseq}')"
```

## syncscript/dechargeMatchs_2.php:149 — INSERT INTO

**Analyse :** Liste de colonnes ou SET : compatible avec ajout nullable ; nouvelle ligne non marquée. Si recréation, perte de provenance et de références à examiner avec la suppression correspondante.

```sql
INSERT INTO TableEvenement0 (match_event_id, equipe_event_id,joueur_event_ref,chrono,souscode,code,noSequence) VALUES ('{$evenement['match_id']}','{$evenement['eqId']}','{$evenement['p1']}','{$evenement['chrono']}','{$evenement['sc']}',1,'{$noseq}')"
```

## syncscript/dechargeMatchs_2.php:150 — INSERT INTO

**Analyse :** Liste de colonnes ou SET : compatible avec ajout nullable ; nouvelle ligne non marquée. Si recréation, perte de provenance et de références à examiner avec la suppression correspondante.

```sql
INSERT INTO TableEvenement0 (match_event_id, equipe_event_id,joueur_event_ref,chrono,souscode,code,noSequence) VALUES ('{$evenement['match_id']}','{$evenement['eqId']}','{$evenement['p2']}','{$evenement['chrono']}','{$evenement['sc']}',1,'{$noseq}')"
```

## syncscript/dechargeMatchs_2.php:184 — SELECT

**Analyse :** Lecture/contrôle de schéma/catalogue : consommation par noms, comptage ou projection ; pas de casse de largeur établie. Voir distinctions et exceptions dans le rapport.

```sql
SELECT * FROM TableEvenement0 WHERE match_event_id='{$evenement['match_id']}' AND code=0 AND equipe_event_id='{$evenement['eqId']}'"
```

## syncscript/dechargeMatchs_2.php:218 — DELETE FROM

**Analyse :** Élevé après publication si cible publiée : mutation/suppression hors journal ; compatible avec la seule colonne nullable.

```sql
DELETE FROM TableEvenement0 WHERE chrono='{$evenement['chrono']}' AND match_event_id='{$evenement['match_id']}'"
```

## syncscript/dechargeMatchs_2.php:223 — SELECT

**Analyse :** Lecture/contrôle de schéma/catalogue : consommation par noms, comptage ou projection ; pas de casse de largeur établie. Voir distinctions et exceptions dans le rapport.

```sql
SELECT event_id FROM TableEvenement0 WHERE match_event_id='{$evenement['match_id']}' AND code=4 AND noSequence={$evenement['noseq']}"
```

## syncscript/dechargeMatchs_2.php:232 — INSERT INTO

**Analyse :** Liste de colonnes ou SET : compatible avec ajout nullable ; nouvelle ligne non marquée. Si recréation, perte de provenance et de références à examiner avec la suppression correspondante.

```sql
INSERT INTO TableEvenement0 (match_event_id, equipe_event_id,joueur_event_ref,chrono,souscode,code,noSequence) VALUES ('{$evenement['match_id']}','{$evenement['eqId']}','{$evenement['joueur']}','{$evenement['chrono']}','{$evenement['sc']}',4,'{$noseq}')"
```

## syncscript/dechargeMatchs_2.php:377 — DELETE FROM

**Analyse :** Élevé après publication si cible publiée : mutation/suppression hors journal ; compatible avec la seule colonne nullable.

```sql
DELETE FROM TableEvenement0 WHERE chrono='{$evenement['chrono']}' AND match_event_id='{$evenement['match_id']}'"
```

## syncscript/dechargeMatchs_2.php:382 — SELECT

**Analyse :** Lecture/contrôle de schéma/catalogue : consommation par noms, comptage ou projection ; pas de casse de largeur établie. Voir distinctions et exceptions dans le rapport.

```sql
SELECT * FROM TableEvenement0 WHERE match_event_id='{$evenement['match_id']}' AND code=70 AND equipe_event_id='{$evenement['eqId']}' AND noSequence={$evenement['noseq']}"
```

## syncscript/dechargeMatchs_2.php:390 — INSERT INTO

**Analyse :** Liste de colonnes ou SET : compatible avec ajout nullable ; nouvelle ligne non marquée. Si recréation, perte de provenance et de références à examiner avec la suppression correspondante.

```sql
INSERT INTO TableEvenement0 (match_event_id, equipe_event_id,joueur_event_ref,chrono,souscode,code,noSequence) VALUES ('{$evenement['match_id']}','{$evenement['eqId']}','{$evenement['joueur']}','{$evenement['chrono']}','{$evenement['sc']}',70,'{$noseq}')"
```

## syncscript/dechargeMatchs_2.php:401 — SELECT

**Analyse :** Lecture/contrôle de schéma/catalogue : consommation par noms, comptage ou projection ; pas de casse de largeur établie. Voir distinctions et exceptions dans le rapport.

```sql
SELECT SUM(souscode) AS score  FROM TableEvenement0 WHERE match_event_id='{$evenement['match_id']}' AND code=70 AND equipe_event_id='{$evenement['eqId']}'"
```

## syncscript/dechargeMatchs_2.php:436 — DELETE FROM

**Analyse :** Élevé après publication si cible publiée : mutation/suppression hors journal ; compatible avec la seule colonne nullable.

```sql
DELETE FROM TableEvenement0 WHERE chrono='{$evenement['chrono']}' AND match_event_id='{$evenement['match_id']}'"
```

## syncscript/dechargeMatchs_2.php:441 — INSERT INTO

**Analyse :** Liste de colonnes ou SET : compatible avec ajout nullable ; nouvelle ligne non marquée. Si recréation, perte de provenance et de références à examiner avec la suppression correspondante.

```sql
INSERT INTO TableEvenement0 (match_event_id, equipe_event_id,joueur_event_ref,chrono,souscode,code) VALUES ('{$evenement['match_id']}','{$evenement['eqId']}','{$evenement['joueur']}','{$evenement['chrono']}','{$evenement['sc']}',2)"
```

## syncscript/dechargeMatchs_2.php:460 — UPDATE

**Analyse :** Élevé après publication si cible publiée : mutation/suppression hors journal ; compatible avec la seule colonne nullable.

```sql
UPDATE TableEvenement0 SET code=15 WHERE event_id ={$evenement['eventId']}") or die(mysqli_error($conn)." sur erreur update remove")
```

## syncscript/dechargeMatchs_2.php:465 — SELECT

**Analyse :** Lecture/contrôle de schéma/catalogue : consommation par noms, comptage ou projection ; pas de casse de largeur établie. Voir distinctions et exceptions dans le rapport.

```sql
SELECT match_id 
				FROM  TableMatch 
				JOIN TableEvenement0
				ON (TableMatch.matchIdRef=TableEvenement0.match_event_id)
				WHERE event_id ={$evenement['eventId']}") or die(mysqli_error($conn)." sur erreur update remove2")
```

## syncscript/dechargeMatchs_2.php:554 — DELETE FROM

**Analyse :** Élevé après publication si cible publiée : mutation/suppression hors journal ; compatible avec la seule colonne nullable.

```sql
DELETE FROM TableEvenement0 WHERE chrono='{$evenement['chrono']}' AND match_event_id='{$evenement['match_id']}'"
```

## syncscript/dechargeMatchs_2.php:559 — SELECT

**Analyse :** Lecture/contrôle de schéma/catalogue : consommation par noms, comptage ou projection ; pas de casse de largeur établie. Voir distinctions et exceptions dans le rapport.

```sql
SELECT * FROM TableEvenement0 WHERE event_id='{$evenement['db_id']}' AND match_event_id='{$evenement['match_id']}'"
```

## syncscript/dechargeMatchs_2.php:574 — INSERT INTO

**Analyse :** Liste de colonnes ou SET : compatible avec ajout nullable ; nouvelle ligne non marquée. Si recréation, perte de provenance et de références à examiner avec la suppression correspondante.

```sql
INSERT INTO TableEvenement0 (match_event_id, equipe_event_id,joueur_event_ref,chrono,souscode,code) VALUES ('{$evenement['match_id']}',0,0,'{$evenement['chrono']}','{$evenement['sc']}',11)"
```

## syncscript/dechargeMatchs_2.php:611 — DELETE FROM

**Analyse :** Commentaire PHP : inactif dans cet état.

```sql
DELETE FROM TableEvenement0 WHERE chrono=$evenement['chrono'] AND match_event_id='{$evenement['match_id']}'"
```

## syncscript/dechargeMatchs_2.php:616 — SELECT

**Analyse :** Lecture/contrôle de schéma/catalogue : consommation par noms, comptage ou projection ; pas de casse de largeur établie. Voir distinctions et exceptions dans le rapport.

```sql
SELECT * FROM TableEvenement0 WHERE code =10 AND souscode=0 AND match_event_id='{$evenement['match_id']}'"
```

## syncscript/dechargeMatchs_2.php:636 — SELECT

**Analyse :** Lecture/contrôle de schéma/catalogue : consommation par noms, comptage ou projection ; pas de casse de largeur établie. Voir distinctions et exceptions dans le rapport.

```sql
SELECT * FROM TableEvenement0 WHERE match_event_id='{$evenement['match_id']}' AND equipe_event_id='{$evenement['eqDom']}' AND code=3 AND souscode=0 "
```

## syncscript/dechargeMatchs_2.php:641 — SELECT

**Analyse :** Lecture/contrôle de schéma/catalogue : consommation par noms, comptage ou projection ; pas de casse de largeur établie. Voir distinctions et exceptions dans le rapport.

```sql
SELECT * FROM TableEvenement0 WHERE match_event_id='{$evenement['match_id']}' AND equipe_event_id='{$evenement['eqVis']}' AND code=3 AND souscode=0 "
```

## syncscript/dechargeMatchs_2.php:646 — SELECT

**Analyse :** Lecture/contrôle de schéma/catalogue : consommation par noms, comptage ou projection ; pas de casse de largeur établie. Voir distinctions et exceptions dans le rapport.

```sql
SELECT * FROM TableEvenement0 WHERE match_event_id='{$evenement['match_id']}' AND equipe_event_id='{$evenement['eqVis']}' AND code=3 AND souscode=5 "
```

## syncscript/dechargeMatchs_2.php:651 — SELECT

**Analyse :** Lecture/contrôle de schéma/catalogue : consommation par noms, comptage ou projection ; pas de casse de largeur établie. Voir distinctions et exceptions dans le rapport.

```sql
SELECT * FROM TableEvenement0 WHERE match_event_id='{$evenement['match_id']}' AND equipe_event_id='{$evenement['eqDom']}' AND code=3 AND souscode=5 "
```

## syncscript/dechargeMatchs_2.php:667 — INSERT INTO

**Analyse :** Liste de colonnes ou SET : compatible avec ajout nullable ; nouvelle ligne non marquée. Si recréation, perte de provenance et de références à examiner avec la suppression correspondante.

```sql
INSERT INTO TableEvenement0 (match_event_id, equipe_event_id,joueur_event_ref,chrono,souscode,code) VALUES ('{$evenement['match_id']}','{$evenement['eqDom']}','{$evenement['gDom']}','{$evenement['chrono']}',5,3)"
```

## syncscript/dechargeMatchs_2.php:668 — INSERT INTO

**Analyse :** Liste de colonnes ou SET : compatible avec ajout nullable ; nouvelle ligne non marquée. Si recréation, perte de provenance et de références à examiner avec la suppression correspondante.

```sql
INSERT INTO TableEvenement0 (match_event_id, equipe_event_id,joueur_event_ref,chrono,souscode,code) VALUES ('{$evenement['match_id']}','{$evenement['eqVis']}','{$evenement['gVis']}','{$evenement['chrono']}',5,3)"
```

## syncscript/dechargeMatchs_2.php:669 — INSERT INTO

**Analyse :** Liste de colonnes ou SET : compatible avec ajout nullable ; nouvelle ligne non marquée. Si recréation, perte de provenance et de références à examiner avec la suppression correspondante.

```sql
INSERT INTO TableEvenement0 (match_event_id, equipe_event_id,joueur_event_ref,chrono,souscode,code) VALUES ('{$evenement['match_id']}'," . $code1010 . " ,'{$evenement['ligueId']}','{$evenement['chrono']}',0,10)"
```

## syncscript/dechargeMatchs_2.php:689 — INSERT INTO

**Analyse :** Liste de colonnes ou SET : compatible avec ajout nullable ; nouvelle ligne non marquée. Si recréation, perte de provenance et de références à examiner avec la suppression correspondante.

```sql
INSERT INTO TableEvenement0 (match_event_id, equipe_event_id,joueur_event_ref,chrono,souscode,code) VALUES ('{$evenement['match_id']}','{$evenement['eqDom']}','{$alDom[$cDom]}','{$evenement['chrono']}',0,3)"
```

## syncscript/dechargeMatchs_2.php:696 — INSERT INTO

**Analyse :** Liste de colonnes ou SET : compatible avec ajout nullable ; nouvelle ligne non marquée. Si recréation, perte de provenance et de références à examiner avec la suppression correspondante.

```sql
INSERT INTO TableEvenement0 (match_event_id, equipe_event_id,joueur_event_ref,chrono,souscode,code) VALUES ('{$evenement['match_id']}','{$evenement['eqVis']}','{$alVis[$cVis]}','{$evenement['chrono']}',0,3)"
```

## syncscript/dechargeMatchs_2.php:702 — INSERT INTO

**Analyse :** Liste de colonnes ou SET : compatible avec ajout nullable ; nouvelle ligne non marquée. Si recréation, perte de provenance et de références à examiner avec la suppression correspondante.

```sql
INSERT INTO TableEvenement0 (match_event_id, equipe_event_id,joueur_event_ref,chrono,souscode,code) VALUES ('{$evenement['match_id']}','{$alDef[$cDef]['eq']}','{$alDef[$cDef]['joueur']}','{$evenement['chrono']}',0,3)"
```

## syncscript/dechargeMatchs_2.php:787 — SELECT

**Analyse :** Lecture/contrôle de schéma/catalogue : consommation par noms, comptage ou projection ; pas de casse de largeur établie. Voir distinctions et exceptions dans le rapport.

```sql
SELECT * FROM TableEvenement0 WHERE code =10 AND souscode=10 AND match_event_id='{$evenement['match_id']}'"
```

## syncscript/dechargeMatchs_2.php:793 — INSERT INTO

**Analyse :** Liste de colonnes ou SET : compatible avec ajout nullable ; nouvelle ligne non marquée. Si recréation, perte de provenance et de références à examiner avec la suppression correspondante.

```sql
INSERT INTO TableEvenement0 (match_event_id, equipe_event_id,joueur_event_ref,chrono,souscode,code) VALUES ('{$evenement['match_id']}',
				0,0,'{$evenement['chrono']}',10,10)"
```

## syncscript/dechargeMatchs_2.php:866 — DELETE FROM

**Analyse :** Élevé après publication si cible publiée : mutation/suppression hors journal ; compatible avec la seule colonne nullable.

```sql
DELETE FROM TableEvenement0 WHERE chrono='{$evenement['chrono']}' AND match_event_id='{$evenement['match_id']}'"
```

## syncscript/dechargeMatchs_2.php:871 — SELECT

**Analyse :** Lecture/contrôle de schéma/catalogue : consommation par noms, comptage ou projection ; pas de casse de largeur établie. Voir distinctions et exceptions dans le rapport.

```sql
SELECT event_id FROM TableEvenement0 WHERE match_event_id='{$evenement['match_id']}' AND code='{$evenement['code']}' AND noSequence={$noseq}"
```

## syncscript/dechargeMatchs_2.php:880 — INSERT INTO

**Analyse :** Liste de colonnes ou SET : compatible avec ajout nullable ; nouvelle ligne non marquée. Si recréation, perte de provenance et de références à examiner avec la suppression correspondante.

```sql
INSERT INTO TableEvenement0 (match_event_id, equipe_event_id,joueur_event_ref,chrono,souscode,code,noSequence) VALUES ('{$evenement['match_id']}','{$evenement['eqId']}','{$evenement['joueur']}','{$evenement['chrono']}','{$evenement['sc']}','{$evenement['code']}','{$noseq}')"
```

## syncscript/dechargeMatchs_2.php:958 — SELECT

**Analyse :** Commentaire PHP : inactif dans cet état.

```sql
SELECT * FROM TableEvenement0 WHERE event_id>{$vRef[0]} ORDER BY event_id DESC"
```

## syncscript/dechargeMatchs_2.php:963 — SELECT

**Analyse :** Commentaire PHP : inactif dans cet état.

```sql
SELECT * FROM TableEvenement0 WHERE event_id<>{$vFin['event_id']}
 AND match_event_id='{$vFin['match_event_id']}'
 AND equipe_event_id='{$vFin['equipe_event_id']}'
 AND joueur_event_ref='{$vFin['joueur_event_ref']}'
 AND code={$vFin['code']}
 AND souscode={$vFin['souscode']}
 AND chrono='{$vFin['chrono']}'
 "
```

## syncscript/dechargeMatchs_2.php:980 — DELETE FROM

**Analyse :** Commentaire PHP : inactif dans cet état.

```sql
DELETE FROM TableEvenement0 WHERE event_id={$vCheck['event_id']} "
```

## syncscript/dechargeMatchs_2.php~:32 — SELECT

**Analyse :** Copie historique : disponibilité sur le serveur inconnue ; mêmes effets si exécutée.

```sql
SELECT event_id FROM TableEvenement0 WHERE 1 ORDER BY event_id DESC LIMIT 0,1"
```

## syncscript/dechargeMatchs_2.php~:100 — DELETE FROM

**Analyse :** Copie historique : disponibilité sur le serveur inconnue ; mêmes effets si exécutée.

```sql
DELETE FROM TableEvenement0 WHERE chrono='{$evenement['chrono']}' AND match_event_id='{$evenement['match_id']}'"
```

## syncscript/dechargeMatchs_2.php~:105 — SELECT

**Analyse :** Copie historique : disponibilité sur le serveur inconnue ; mêmes effets si exécutée.

```sql
SELECT * FROM TableEvenement0 WHERE match_event_id='{$evenement['match_id']}' AND code=0 AND noSequence={$evenement['noseq']}"
```

## syncscript/dechargeMatchs_2.php~:112 — INSERT INTO

**Analyse :** Copie historique : disponibilité sur le serveur inconnue ; mêmes effets si exécutée.

```sql
INSERT INTO TableEvenement0 (match_event_id, equipe_event_id,joueur_event_ref,chrono,souscode,code,noSequence) VALUES ('{$evenement['match_id']}','{$evenement['eqId']}','{$evenement['m']}','{$evenement['chrono']}','{$evenement['sc']}',0,'{$noseq}')"
```

## syncscript/dechargeMatchs_2.php~:113 — INSERT INTO

**Analyse :** Copie historique : disponibilité sur le serveur inconnue ; mêmes effets si exécutée.

```sql
INSERT INTO TableEvenement0 (match_event_id, equipe_event_id,joueur_event_ref,chrono,souscode,code,noSequence) VALUES ('{$evenement['match_id']}','{$evenement['eqId']}','{$evenement['p1']}','{$evenement['chrono']}','{$evenement['sc']}',1,'{$noseq}')"
```

## syncscript/dechargeMatchs_2.php~:114 — INSERT INTO

**Analyse :** Copie historique : disponibilité sur le serveur inconnue ; mêmes effets si exécutée.

```sql
INSERT INTO TableEvenement0 (match_event_id, equipe_event_id,joueur_event_ref,chrono,souscode,code,noSequence) VALUES ('{$evenement['match_id']}','{$evenement['eqId']}','{$evenement['p2']}','{$evenement['chrono']}','{$evenement['sc']}',1,'{$noseq}')"
```

## syncscript/dechargeMatchs_2.php~:135 — SELECT

**Analyse :** Copie historique : disponibilité sur le serveur inconnue ; mêmes effets si exécutée.

```sql
SELECT * FROM TableEvenement0 WHERE match_event_id='{$evenement['match_id']}' AND code=0 AND equipe_event_id='{$evenement['eqId']}'"
```

## syncscript/dechargeMatchs_2.php~:164 — DELETE FROM

**Analyse :** Copie historique : disponibilité sur le serveur inconnue ; mêmes effets si exécutée.

```sql
DELETE FROM TableEvenement0 WHERE chrono='{$evenement['chrono']}' AND match_event_id='{$evenement['match_id']}'"
```

## syncscript/dechargeMatchs_2.php~:169 — SELECT

**Analyse :** Copie historique : disponibilité sur le serveur inconnue ; mêmes effets si exécutée.

```sql
SELECT * FROM TableEvenement0 WHERE match_event_id='{$evenement['match_id']}' AND code=4 AND noSequence={$evenement['noseq']}"
```

## syncscript/dechargeMatchs_2.php~:176 — INSERT INTO

**Analyse :** Copie historique : disponibilité sur le serveur inconnue ; mêmes effets si exécutée.

```sql
INSERT INTO TableEvenement0 (match_event_id, equipe_event_id,joueur_event_ref,chrono,souscode,code,noSequence) VALUES ('{$evenement['match_id']}','{$evenement['eqId']}','{$evenement['joueur']}','{$evenement['chrono']}','{$evenement['sc']}',4,'{$noseq}')"
```

## syncscript/dechargeMatchs_2.php~:258 — DELETE FROM

**Analyse :** Copie historique : disponibilité sur le serveur inconnue ; mêmes effets si exécutée.

```sql
DELETE FROM TableEvenement0 WHERE chrono='{$evenement['chrono']}' AND match_event_id='{$evenement['match_id']}'"
```

## syncscript/dechargeMatchs_2.php~:263 — INSERT INTO

**Analyse :** Copie historique : disponibilité sur le serveur inconnue ; mêmes effets si exécutée.

```sql
INSERT INTO TableEvenement0 (match_event_id, equipe_event_id,joueur_event_ref,chrono,souscode,code) VALUES ('{$evenement['match_id']}','{$evenement['eqId']}','{$evenement['joueur']}','{$evenement['chrono']}','{$evenement['sc']}',2)"
```

## syncscript/dechargeMatchs_2.php~:336 — DELETE FROM

**Analyse :** Copie historique : disponibilité sur le serveur inconnue ; mêmes effets si exécutée.

```sql
DELETE FROM TableEvenement0 WHERE chrono='{$evenement['chrono']}' AND match_event_id='{$evenement['match_id']}'"
```

## syncscript/dechargeMatchs_2.php~:341 — SELECT

**Analyse :** Copie historique : disponibilité sur le serveur inconnue ; mêmes effets si exécutée.

```sql
SELECT * FROM TableEvenement0 WHERE chrono='{$evenement['chrono']}' AND match_event_id='{$evenement['match_id']}'"
```

## syncscript/dechargeMatchs_2.php~:349 — INSERT INTO

**Analyse :** Copie historique : disponibilité sur le serveur inconnue ; mêmes effets si exécutée.

```sql
INSERT INTO TableEvenement0 (match_event_id, equipe_event_id,joueur_event_ref,chrono,souscode,code) VALUES ('{$evenement['match_id']}',0,0,'{$evenement['chrono']}','{$evenement['sc']}',11)"
```

## syncscript/dechargeMatchs_2.php~:373 — DELETE FROM

**Analyse :** Commentaire PHP : inactif dans cet état.

```sql
DELETE FROM TableEvenement0 WHERE chrono=$evenement['chrono'] AND match_event_id='{$evenement['match_id']}'"
```

## syncscript/dechargeMatchs_2.php~:378 — SELECT

**Analyse :** Copie historique : disponibilité sur le serveur inconnue ; mêmes effets si exécutée.

```sql
SELECT * FROM TableEvenement0 WHERE code =10 AND souscode=0 AND match_event_id='{$evenement['match_id']}'"
```

## syncscript/dechargeMatchs_2.php~:387 — INSERT INTO

**Analyse :** Copie historique : disponibilité sur le serveur inconnue ; mêmes effets si exécutée.

```sql
INSERT INTO TableEvenement0 (match_event_id, equipe_event_id,joueur_event_ref,chrono,souscode,code) VALUES ('{$evenement['match_id']}','{$evenement['eqDom']}','{$evenement['gDom']}','{$evenement['chrono']}',5,3)"
```

## syncscript/dechargeMatchs_2.php~:388 — INSERT INTO

**Analyse :** Copie historique : disponibilité sur le serveur inconnue ; mêmes effets si exécutée.

```sql
INSERT INTO TableEvenement0 (match_event_id, equipe_event_id,joueur_event_ref,chrono,souscode,code) VALUES ('{$evenement['match_id']}','{$evenement['eqVis']}','{$evenement['gVis']}','{$evenement['chrono']}',5,3)"
```

## syncscript/dechargeMatchs_2.php~:389 — INSERT INTO

**Analyse :** Copie historique : disponibilité sur le serveur inconnue ; mêmes effets si exécutée.

```sql
INSERT INTO TableEvenement0 (match_event_id, equipe_event_id,joueur_event_ref,chrono,souscode,code) VALUES ('{$evenement['match_id']}'," . $code1010 . " ,'{$evenement['ligueId']}','{$evenement['chrono']}',0,10)"
```

## syncscript/dechargeMatchs_2.php~:398 — INSERT INTO

**Analyse :** Copie historique : disponibilité sur le serveur inconnue ; mêmes effets si exécutée.

```sql
INSERT INTO TableEvenement0 (match_event_id, equipe_event_id,joueur_event_ref,chrono,souscode,code) VALUES ('{$evenement['match_id']}','{$evenement['eqDom']}','{$evenement['alDom'][$cDom]}','{$evenement['chrono']}',0,3)"
```

## syncscript/dechargeMatchs_2.php~:403 — INSERT INTO

**Analyse :** Copie historique : disponibilité sur le serveur inconnue ; mêmes effets si exécutée.

```sql
INSERT INTO TableEvenement0 (match_event_id, equipe_event_id,joueur_event_ref,chrono,souscode,code) VALUES ('{$evenement['match_id']}','{$evenement['eqVis']}','{$evenement['alVis'][$cVis]}','{$evenement['chrono']}',0,3)"
```

## syncscript/dechargeMatchs_2.php~:408 — INSERT INTO

**Analyse :** Copie historique : disponibilité sur le serveur inconnue ; mêmes effets si exécutée.

```sql
INSERT INTO TableEvenement0 (match_event_id, equipe_event_id,joueur_event_ref,chrono,souscode,code) VALUES ('{$evenement['match_id']}','{$evenement['alDef'][$cDef]['eq']}','{$evenement['alDef'][$cDef]['joueur']}','{$evenement['chrono']}',0,3)"
```

## syncscript/dechargeMatchs_2.php~:488 — SELECT

**Analyse :** Copie historique : disponibilité sur le serveur inconnue ; mêmes effets si exécutée.

```sql
SELECT * FROM TableEvenement0 WHERE code =10 AND souscode=10 AND match_event_id='{$evenement['match_id']}'"
```

## syncscript/dechargeMatchs_2.php~:494 — INSERT INTO

**Analyse :** Copie historique : disponibilité sur le serveur inconnue ; mêmes effets si exécutée.

```sql
INSERT INTO TableEvenement0 (match_event_id, equipe_event_id,joueur_event_ref,chrono,souscode,code) VALUES ('{$evenement['match_id']}',
				0,0,'{$evenement['chrono']}',10,10)"
```

## syncscript/dechargeMatchs_2.php~:570 — SELECT

**Analyse :** Commentaire PHP : inactif dans cet état.

```sql
SELECT * FROM TableEvenement0 WHERE event_id>{$vRef[0]} ORDER BY event_id DESC"
```

## syncscript/dechargeMatchs_2.php~:575 — SELECT

**Analyse :** Commentaire PHP : inactif dans cet état.

```sql
SELECT * FROM TableEvenement0 WHERE event_id<>{$vFin['event_id']}
 AND match_event_id='{$vFin['match_event_id']}'
 AND equipe_event_id='{$vFin['equipe_event_id']}'
 AND joueur_event_ref='{$vFin['joueur_event_ref']}'
 AND code={$vFin['code']}
 AND souscode={$vFin['souscode']}
 AND chrono='{$vFin['chrono']}'
 "
```

## syncscript/dechargeMatchs_2.php~:592 — DELETE FROM

**Analyse :** Commentaire PHP : inactif dans cet état.

```sql
DELETE FROM TableEvenement0 WHERE event_id={$vCheck['event_id']} "
```

## syncscript/dechargeTransactions.php:27 — INSERT INTO

**Analyse :** Commentaire PHP : inactif dans cet état.

```sql
INSERT INTO {$tableEvent} (joueur_event_ref, equipe_event_id, code, chrono, match_event_id) 
//VALUES ( 'test	Match2', 'testMatch2', 'testMatch2', 'testMatch2','testMatch2')")
```

## syncscript/dechargeTransactions.php:83 — INSERT INTO

**Analyse :** Commentaire PHP : inactif dans cet état.

```sql
INSERT INTO {$tableEvent} (joueur_event_ref, equipe_event_id, code, chrono, match_event_id) 
//VALUES ( 'test	Match2', 'testMatch2', 'testMatch2', 'testMatch2','testMatch2')")
```

## syncscript/ParMatchSyncTempsCam.php:38 — SELECT

**Analyse :** Lecture/contrôle de schéma/catalogue : consommation par noms, comptage ou projection ; pas de casse de largeur établie. Voir distinctions et exceptions dans le rapport.

```sql
SELECT `event_id`,`chrono`,`match_event_id`,`TableMatch`.`match_id`,`TableMatch`.`ligueRef`,`TableMatch`.`eq_dom`,`TableMatch`.`eq_vis` 
					FROM `TableEvenement0` 
					INNER JOIN TableMatch
					 ON (TableEvenement0.match_event_id=TableMatch.matchIdRef) 
					WHERE match_id = '{matchId}' AND 
					`code`=0 ORDER BY TableEvenement0.chrono ASC "
```

## syncscript/parRefGetTemps.php:26 — SELECT

**Analyse :** Lecture/contrôle de schéma/catalogue : consommation par noms, comptage ou projection ; pas de casse de largeur établie. Voir distinctions et exceptions dans le rapport.

```sql
SELECT chrono,TableMatch.matchIdRef,TableMatch.eq_dom,TableMatch.eq_vis,TableMatch.ligueRef,TableMatch.match_id,TableMatch.arenaId,TableMatch.date FROM TableEvenement0 
			INNER JOIN TableMatch
				ON (TableEvenement0.match_event_id=TableMatch.matchIdRef)
			INNER JOIN AbonnementLigue
				ON (TableMatch.ligueRef=AbonnementLigue.ligueid)
			INNER JOIN TableUser
				ON (AbonnementLigue.userid=TableUser.noCompte)
			WHERE TableEvenement0.chrono>$rrs2
			AND  TableEvenement0.chrono<$fss2
				AND TableEvenement0.code=0 
				AND TableUser.username='{$username}'
					GROUP BY match_event_id
					"
```

## syncscript/parRefGetTemps.php:148 — SELECT

**Analyse :** Lecture/contrôle de schéma/catalogue : consommation par noms, comptage ou projection ; pas de casse de largeur établie. Voir distinctions et exceptions dans le rapport.

```sql
SELECT event_id,chrono,match_event_id,TableMatch.match_id,TableMatch.ligueRef,TableMatch.eq_dom,TableMatch.eq_vis FROM TableEvenement0 
							INNER JOIN TableMatch
								ON (TableEvenement0.match_event_id=TableMatch.matchIdRef)
			
							WHERE TableEvenement0.chrono>$rrs2 
							AND TableEvenement0.chrono<$fss2 
								AND TableEvenement0.code=0 
								AND match_event_id='{$matchOK[$IM]}' ORDER BY TableEvenement0.chrono ASC LIMIT 0,20"
```

## syncscript/preEnregistreVideo.php:68 — SELECT

**Analyse :** Lecture/contrôle de schéma/catalogue : consommation par noms, comptage ou projection ; pas de casse de largeur établie. Voir distinctions et exceptions dans le rapport.

```sql
SELECT TableMatch.match_id
						FROM TableEvenement0
						INNER JOIN TableMatch ON (TableEvenement0.match_event_id = TableMatch.matchIdRef)
						WHERE TableEvenement0.event_id='".$eventIdDemande."'
						LIMIT 0,1"
```

## syncscript/syncMatchs.php:29 — INSERT INTO

**Analyse :** Liste de colonnes ou SET : compatible avec ajout nullable ; nouvelle ligne non marquée. Si recréation, perte de provenance et de références à examiner avec la suppression correspondante.

```sql
INSERT INTO {$tableEvent} (joueur_event_ref, equipe_event_id, code, chrono,souscode, match_event_id) 
VALUES ('{$intJoueur}', '{$intEquipe}', '{$intEvent}', '{$leMatch['chrono']}','{$leMatch['souscode']}','{$leMatch['match_id']}')")or die(mysqli_error($conn)." INSERT INTO".$leMatch['db_id'])
```

## syncscript/syncMatchs.php:31 — INSERT INTO

**Analyse :** Commentaire PHP : inactif dans cet état.

```sql
INSERT INTO {$tableEvent} (joueur_event_ref, equipe_event_id, code, chrono, match_event_id) 
//VALUES ( 'test	Match2', 'testMatch2', 'testMatch2', 'testMatch2','testMatch2')")
```

## syncscript/syncMatchs2.php:56 — SELECT

**Analyse :** Lecture/contrôle de schéma/catalogue : consommation par noms, comptage ou projection ; pas de casse de largeur établie. Voir distinctions et exceptions dans le rapport.

```sql
SELECT event_id FROM {$tableEvent} WHERE 1 ORDER BY event_id DESC LIMIT 0,1"
```

## syncscript/syncMatchs2.php:71 — DELETE FROM

**Analyse :** Élevé après publication si cible publiée : mutation/suppression hors journal ; compatible avec la seule colonne nullable.

```sql
DELETE FROM {$tableEvent} WHERE chrono='{$leMatch[$IJ]['but']['chrono']}' AND match_event_id='{$leMatch[$IJ]['but']['match_id']}'"
```

## syncscript/syncMatchs2.php:76 — INSERT INTO

**Analyse :** Liste de colonnes ou SET : compatible avec ajout nullable ; nouvelle ligne non marquée. Si recréation, perte de provenance et de références à examiner avec la suppression correspondante.

```sql
INSERT INTO {$tableEvent} (match_event_id, equipe_event_id,joueur_event_ref,chrono,souscode,code) VALUES ('{$leMatch[$IJ]['but']['match_id']}','{$leMatch[$IJ]['but']['eqId']}','{$leMatch[$IJ]['but']['m']}','{$leMatch[$IJ]['but']['chrono']}','{$leMatch[$IJ]['but']['sc']}',0)"
```

## syncscript/syncMatchs2.php:77 — INSERT INTO

**Analyse :** Liste de colonnes ou SET : compatible avec ajout nullable ; nouvelle ligne non marquée. Si recréation, perte de provenance et de références à examiner avec la suppression correspondante.

```sql
INSERT INTO {$tableEvent} (match_event_id, equipe_event_id,joueur_event_ref,chrono,souscode,code) VALUES ('{$leMatch[$IJ]['but']['match_id']}','{$leMatch[$IJ]['but']['eqId']}','{$leMatch[$IJ]['but']['p1']}','{$leMatch[$IJ]['but']['chrono']}','{$leMatch[$IJ]['but']['sc']}',1)"
```

## syncscript/syncMatchs2.php:78 — INSERT INTO

**Analyse :** Liste de colonnes ou SET : compatible avec ajout nullable ; nouvelle ligne non marquée. Si recréation, perte de provenance et de références à examiner avec la suppression correspondante.

```sql
INSERT INTO {$tableEvent} (match_event_id, equipe_event_id,joueur_event_ref,chrono,souscode,code) VALUES ('{$leMatch[$IJ]['but']['match_id']}','{$leMatch[$IJ]['but']['eqId']}','{$leMatch[$IJ]['but']['p2']}','{$leMatch[$IJ]['but']['chrono']}','{$leMatch[$IJ]['but']['sc']}',1)"
```

## syncscript/syncMatchs2.php:101 — SELECT

**Analyse :** Lecture/contrôle de schéma/catalogue : consommation par noms, comptage ou projection ; pas de casse de largeur établie. Voir distinctions et exceptions dans le rapport.

```sql
SELECT * FROM {$tableEvent} WHERE match_event_id='{$leMatch[$IJ]['but']['match_id']}' AND code=0 AND equipe_event_id='{$leMatch[$IJ]['but']['eqId']}'"
```

## syncscript/syncMatchs2.php:126 — DELETE FROM

**Analyse :** Élevé après publication si cible publiée : mutation/suppression hors journal ; compatible avec la seule colonne nullable.

```sql
DELETE FROM {$tableEvent} WHERE chrono='{$leMatch[$IJ]['punition']['chrono']}' AND match_event_id='{$leMatch[$IJ]['punition']['match_id']}'"
```

## syncscript/syncMatchs2.php:130 — INSERT INTO

**Analyse :** Liste de colonnes ou SET : compatible avec ajout nullable ; nouvelle ligne non marquée. Si recréation, perte de provenance et de références à examiner avec la suppression correspondante.

```sql
INSERT INTO {$tableEvent} (match_event_id, equipe_event_id,joueur_event_ref,chrono,souscode,code) VALUES ('{$leMatch[$IJ]['punition']['match_id']}','{$leMatch[$IJ]['punition']['eqId']}','{$leMatch[$IJ]['punition']['joueur']}','{$leMatch[$IJ]['punition']['chrono']}','{$leMatch[$IJ]['punition']['sc']}',4)"
```

## syncscript/syncMatchs2.php:146 — DELETE FROM

**Analyse :** Élevé après publication si cible publiée : mutation/suppression hors journal ; compatible avec la seule colonne nullable.

```sql
DELETE FROM {$tableEvent} WHERE chrono='{$leMatch[$IJ]['fusillade']['chrono']}' AND match_event_id='{$leMatch[$IJ]['fusillade']['match_id']}'"
```

## syncscript/syncMatchs2.php:150 — INSERT INTO

**Analyse :** Liste de colonnes ou SET : compatible avec ajout nullable ; nouvelle ligne non marquée. Si recréation, perte de provenance et de références à examiner avec la suppression correspondante.

```sql
INSERT INTO {$tableEvent} (match_event_id, equipe_event_id,joueur_event_ref,chrono,souscode,code) VALUES ('{$leMatch[$IJ]['fusillade']['match_id']}','{$leMatch[$IJ]['fusillade']['eqId']}','{$leMatch[$IJ]['fusillade']['joueur']}','{$leMatch[$IJ]['fusillade']['chrono']}','{$leMatch[$IJ]['fusillade']['sc']}',2)"
```

## syncscript/syncMatchs2.php:168 — DELETE FROM

**Analyse :** Élevé après publication si cible publiée : mutation/suppression hors journal ; compatible avec la seule colonne nullable.

```sql
DELETE FROM {$tableEvent} WHERE chrono='{$leMatch[$IJ]['periode']['chrono']}' AND match_event_id='{$leMatch[$IJ]['periode']['match_id']}'"
```

## syncscript/syncMatchs2.php:172 — INSERT INTO

**Analyse :** Liste de colonnes ou SET : compatible avec ajout nullable ; nouvelle ligne non marquée. Si recréation, perte de provenance et de références à examiner avec la suppression correspondante.

```sql
INSERT INTO {$tableEvent} (match_event_id, equipe_event_id,joueur_event_ref,chrono,souscode,code) VALUES ('{$leMatch[$IJ]['periode']['match_id']}',0,0,'{$leMatch[$IJ]['periode']['chrono']}','{$leMatch[$IJ]['periode']['sc']}',11)"
```

## syncscript/syncMatchs2.php:189 — DELETE FROM

**Analyse :** Commentaire PHP : inactif dans cet état.

```sql
DELETE FROM {$tableEvent} WHERE chrono=$leMatch[$IJ]['debutMatch']['chrono'] AND match_event_id='{$leMatch[$IJ]['debutMatch']['match_id']}'"
```

## syncscript/syncMatchs2.php:195 — INSERT INTO

**Analyse :** Liste de colonnes ou SET : compatible avec ajout nullable ; nouvelle ligne non marquée. Si recréation, perte de provenance et de références à examiner avec la suppression correspondante.

```sql
INSERT INTO {$tableEvent} (match_event_id, equipe_event_id,joueur_event_ref,chrono,souscode,code) VALUES ('{$leMatch[$IJ]['debutMatch']['match_id']}','{$leMatch[$IJ]['debutMatch']['eqDom']}','{$leMatch[$IJ]['debutMatch']['gDom']}','{$leMatch[$IJ]['debutMatch']['chrono']}',5,3)"
```

## syncscript/syncMatchs2.php:196 — INSERT INTO

**Analyse :** Liste de colonnes ou SET : compatible avec ajout nullable ; nouvelle ligne non marquée. Si recréation, perte de provenance et de références à examiner avec la suppression correspondante.

```sql
INSERT INTO {$tableEvent} (match_event_id, equipe_event_id,joueur_event_ref,chrono,souscode,code) VALUES ('{$leMatch[$IJ]['debutMatch']['match_id']}','{$leMatch[$IJ]['debutMatch']['eqVis']}','{$leMatch[$IJ]['debutMatch']['gVis']}','{$leMatch[$IJ]['debutMatch']['chrono']}',5,3)"
```

## syncscript/syncMatchs2.php:197 — INSERT INTO

**Analyse :** Liste de colonnes ou SET : compatible avec ajout nullable ; nouvelle ligne non marquée. Si recréation, perte de provenance et de références à examiner avec la suppression correspondante.

```sql
INSERT INTO {$tableEvent} (match_event_id, equipe_event_id,joueur_event_ref,chrono,souscode,code) VALUES ('{$leMatch[$IJ]['debutMatch']['match_id']}'," . $code1010 . " ,'{$leMatch[$IJ]['debutMatch']['ligueId']}','{$leMatch[$IJ]['debutMatch']['chrono']}',0,10)"
```

## syncscript/syncMatchs2.php:206 — INSERT INTO

**Analyse :** Liste de colonnes ou SET : compatible avec ajout nullable ; nouvelle ligne non marquée. Si recréation, perte de provenance et de références à examiner avec la suppression correspondante.

```sql
INSERT INTO {$tableEvent} (match_event_id, equipe_event_id,joueur_event_ref,chrono,souscode,code) VALUES ('{$leMatch[$IJ]['debutMatch']['match_id']}','{$leMatch[$IJ]['debutMatch']['eqDom']}','{$leMatch[$IJ]['debutMatch']['alDom'][$cDom]}','{$leMatch[$IJ]['debutMatch']['chrono']}',0,3)"
```

## syncscript/syncMatchs2.php:211 — INSERT INTO

**Analyse :** Liste de colonnes ou SET : compatible avec ajout nullable ; nouvelle ligne non marquée. Si recréation, perte de provenance et de références à examiner avec la suppression correspondante.

```sql
INSERT INTO {$tableEvent} (match_event_id, equipe_event_id,joueur_event_ref,chrono,souscode,code) VALUES ('{$leMatch[$IJ]['debutMatch']['match_id']}','{$leMatch[$IJ]['debutMatch']['eqVis']}','{$leMatch[$IJ]['debutMatch']['alVis'][$cVis]}','{$leMatch[$IJ]['debutMatch']['chrono']}',0,3)"
```

## syncscript/syncMatchs2.php:216 — INSERT INTO

**Analyse :** Liste de colonnes ou SET : compatible avec ajout nullable ; nouvelle ligne non marquée. Si recréation, perte de provenance et de références à examiner avec la suppression correspondante.

```sql
INSERT INTO {$tableEvent} (match_event_id, equipe_event_id,joueur_event_ref,chrono,souscode,code) VALUES ('{$leMatch[$IJ]['debutMatch']['match_id']}','{$leMatch[$IJ]['debutMatch']['alDef'][$cDef]['eq']}','{$leMatch[$IJ]['debutMatch']['alDef'][$cDef]['joueur']}','{$leMatch[$IJ]['debutMatch']['chrono']}',0,3)"
```

## syncscript/syncMatchs2.php:240 — INSERT INTO

**Analyse :** Liste de colonnes ou SET : compatible avec ajout nullable ; nouvelle ligne non marquée. Si recréation, perte de provenance et de références à examiner avec la suppression correspondante.

```sql
INSERT INTO {$tableEvent} (match_event_id, equipe_event_id,joueur_event_ref,chrono,souscode,code) VALUES ('{$leMatch[$IJ]['finMatch']['match_id']}',
				0,0,'{$leMatch[$IJ]['finMatch']['chrono']}',10,10)"
```

## syncscript/syncMatchs2.php:296 — SELECT

**Analyse :** Lecture/contrôle de schéma/catalogue : consommation par noms, comptage ou projection ; pas de casse de largeur établie. Voir distinctions et exceptions dans le rapport.

```sql
SELECT * FROM {$tableEvent} WHERE event_id>{$vRef[0]} ORDER BY event_id DESC"
```

## syncscript/syncMatchs2.php:301 — SELECT

**Analyse :** Lecture/contrôle de schéma/catalogue : consommation par noms, comptage ou projection ; pas de casse de largeur établie. Voir distinctions et exceptions dans le rapport.

```sql
SELECT * FROM {$tableEvent} WHERE event_id<>{$vFin['event_id']}
											AND match_event_id='{$vFin['match_event_id']}'
											AND equipe_event_id='{$vFin['equipe_event_id']}'
											AND joueur_event_ref='{$vFin['joueur_event_ref']}'
											AND code={$vFin['code']}
											AND souscode={$vFin['souscode']}
											AND chrono='{$vFin['chrono']}'
											"
```

## syncscript/syncMatchs2.php:318 — DELETE FROM

**Analyse :** Élevé après publication si cible publiée : mutation/suppression hors journal ; compatible avec la seule colonne nullable.

```sql
DELETE FROM {$tableEvent} WHERE event_id={$vCheck['event_id']} "
```

## syncscript/syncPushTempsCam.1.php:48 — SELECT

**Analyse :** Lecture/contrôle de schéma/catalogue : consommation par noms, comptage ou projection ; pas de casse de largeur établie. Voir distinctions et exceptions dans le rapport.

```sql
SELECT * FROM (
    SELECT TableEvenement0.event_id, chrono,TableMatch.matchIdRef,TableMatch.eq_dom,TableMatch.eq_vis,TableMatch.ligueRef,TableMatch.match_id,
		TableMatch.arenaId,TableMatch.date, '0' as 'type', TableEvenement0.equipe_event_Id as scoringEnd , TableEvenement0.code,TableEvenement0.souscode
	FROM TableEvenement0 
			INNER JOIN TableMatch
				ON (TableEvenement0.match_event_id=TableMatch.matchIdRef)

			WHERE ((TableEvenement0.chrono>$rrs2 
				AND (TableEvenement0.code=0 OR TableEvenement0.code=2 OR TableEvenement0.code=10 OR TableEvenement0.code=11))
				)
				AND TableMatch.arenaId='{$arena}'
UNION ALL
	SELECT Clips.clipId, chrono,TableMatch.matchIdRef,TableMatch.eq_dom,TableMatch.eq_vis,TableMatch.ligueRef,TableMatch.match_id,
		TableMatch.arenaId,TableMatch.date, '5' as 'type', Clips.scoringEnd, '5' as 'code', '0' as 'souscode' 
	FROM Clips 
			INNER JOIN TableMatch
				ON (Clips.matchId=TableMatch.matchIdRef)
			WHERE Clips.chrono>$rrs2 
				AND TableMatch.arenaId='{$arena}') t 


ORDER BY  matchIdRef, chrono"
```

## syncscript/syncPushTempsCam.1.php:49 — SELECT

**Analyse :** Lecture/contrôle de schéma/catalogue : consommation par noms, comptage ou projection ; pas de casse de largeur établie. Voir distinctions et exceptions dans le rapport.

```sql
SELECT TableEvenement0.event_id, chrono,TableMatch.matchIdRef,TableMatch.eq_dom,TableMatch.eq_vis,TableMatch.ligueRef,TableMatch.match_id,
		TableMatch.arenaId,TableMatch.date, '0' as 'type', TableEvenement0.equipe_event_Id as scoringEnd , TableEvenement0.code,TableEvenement0.souscode
	FROM TableEvenement0 
			INNER JOIN TableMatch
				ON (TableEvenement0.match_event_id=TableMatch.matchIdRef)

			WHERE ((TableEvenement0.chrono>$rrs2 
				AND (TableEvenement0.code=0 OR TableEvenement0.code=2 OR TableEvenement0.code=10 OR TableEvenement0.code=11))
				)
				AND TableMatch.arenaId='{$arena}'
UNION ALL
	SELECT Clips.clipId, chrono,TableMatch.matchIdRef,TableMatch.eq_dom,TableMatch.eq_vis,TableMatch.ligueRef,TableMatch.match_id,
		TableMatch.arenaId,TableMatch.date, '5' as 'type', Clips.scoringEnd, '5' as 'code', '0' as 'souscode' 
	FROM Clips 
			INNER JOIN TableMatch
				ON (Clips.matchId=TableMatch.matchIdRef)
			WHERE Clips.chrono>$rrs2 
				AND TableMatch.arenaId='{$arena}') t 


ORDER BY  matchIdRef, chrono"
```

## syncscript/syncPushTempsCam.2.php:75 — SELECT

**Analyse :** Lecture/contrôle de schéma/catalogue : consommation par noms, comptage ou projection ; pas de casse de largeur établie. Voir distinctions et exceptions dans le rapport.

```sql
SELECT TableMatch.arenaId
                        FROM TableEvenement0
                        INNER JOIN TableMatch ON (TableEvenement0.match_event_id = TableMatch.matchIdRef)
                        WHERE TableEvenement0.event_id='" . $eventId . "' LIMIT 0,1"
```

## syncscript/syncPushTempsCam.2.php:162 — SELECT

**Analyse :** Lecture/contrôle de schéma/catalogue : consommation par noms, comptage ou projection ; pas de casse de largeur établie. Voir distinctions et exceptions dans le rapport.

```sql
SELECT e.event_id, e.chrono,e.matchIdRef,e.eq_dom,e.eq_vis,e.ligueRef,e.match_id,
e.arenaId,e.date, '0' as 'type', e.scoringEnd, e.code as 'code', '0' as 'souscode' , 
L1.LeagueId, L1.CamActionTemplateId, L1.defaultDuration, L1.ActivationFlags, L1.ActivationArgs,EventType.Code as 'CATcode' FROM(

    SELECT TableEvenement0.event_id, MAX(chrono) as chrono,MAX(TableMatch.matchIdRef) as matchIdRef,MAX(TableMatch.eq_dom) as eq_dom, MAX(TableMatch.eq_vis) as eq_vis,
    MAX(TableMatch.ligueRef) as ligueRef,MAX(TableMatch.match_id) as match_id,
    MAX(TableMatch.arenaId) as arenaId,MAX(TableMatch.date) as date, '0' as 'type', TableEvenement0.equipe_event_id as scoringEnd , TableEvenement0.code,TableEvenement0.souscode
    
    FROM TableEvenement0 
	    
    INNER JOIN TableMatch 
		ON (TableEvenement0.match_event_id=TableMatch.matchIdRef)
	INNER JOIN AbonnementLigue
		ON (TableMatch.ligueRef=AbonnementLigue.ligueid)
	INNER JOIN TableUser
		ON (AbonnementLigue.userid=TableUser.noCompte)
	

	WHERE TableEvenement0.chrono>$rrs2 
			" . $addArenaDependance ."
			AND TableUser.username='{$username}'
GROUP BY event_id
) e INNER JOIN EventType
 on (EventType.Code=e.code)    
 INNER JOIN  CamActionTemplate L1 on ( L1.EventTypeId = (
		SELECT EventTypeId FROM CamActionTemplate 
        WHERE LeagueId = e.ligueRef OR LeagueId=0 
        ORDER BY LeagueId DESC LIMIT 1 
	 
)   AND (
    L1.LeagueId = (
		SELECT LeagueId FROM CamActionTemplate 
        WHERE (LeagueId = e.ligueRef OR LeagueId=0) and EventTypeId=EventType.EventTypeId
        ORDER BY LeagueId DESC LIMIT 1 
))

)

UNION


(
SELECT Clips.clipId, chrono,TableMatch.matchIdRef,TableMatch.eq_dom,TableMatch.eq_vis,TableMatch.ligueRef,TableMatch.match_id,
TableMatch.arenaId,TableMatch.date, '5' as 'type', Clips.scoringEnd, '5' as 'code', '0' as 'souscode' , 
L2.LeagueId,  L2.CamActionTemplateId, L2.defaultDuration, L2.ActivationFlags,L2.ActivationArgs, '5' as 'CATcode'
FROM Clips 
	INNER JOIN TableMatch
		ON (Clips.matchId=TableMatch.matchIdRef) 
	INNER JOIN AbonnementLigue
		ON (TableMatch.ligueRef=AbonnementLigue.ligueid) 
	INNER JOIN TableUser
		ON (AbonnementLigue.userid=TableUser.noCompte) 
    INNER JOIN EventType 

```

## syncscript/syncPushTempsCam.2.php:166 — SELECT

**Analyse :** Lecture/contrôle de schéma/catalogue : consommation par noms, comptage ou projection ; pas de casse de largeur établie. Voir distinctions et exceptions dans le rapport.

```sql
SELECT TableEvenement0.event_id, MAX(chrono) as chrono,MAX(TableMatch.matchIdRef) as matchIdRef,MAX(TableMatch.eq_dom) as eq_dom, MAX(TableMatch.eq_vis) as eq_vis,
    MAX(TableMatch.ligueRef) as ligueRef,MAX(TableMatch.match_id) as match_id,
    MAX(TableMatch.arenaId) as arenaId,MAX(TableMatch.date) as date, '0' as 'type', TableEvenement0.equipe_event_id as scoringEnd , TableEvenement0.code,TableEvenement0.souscode
    
    FROM TableEvenement0 
	    
    INNER JOIN TableMatch 
		ON (TableEvenement0.match_event_id=TableMatch.matchIdRef)
	INNER JOIN AbonnementLigue
		ON (TableMatch.ligueRef=AbonnementLigue.ligueid)
	INNER JOIN TableUser
		ON (AbonnementLigue.userid=TableUser.noCompte)
	

	WHERE TableEvenement0.chrono>$rrs2 
			" . $addArenaDependance ."
			AND TableUser.username='{$username}'
GROUP BY event_id
) e INNER JOIN EventType
 on (EventType.Code=e.code)    
 INNER JOIN  CamActionTemplate L1 on ( L1.EventTypeId = (
		SELECT EventTypeId FROM CamActionTemplate 
        WHERE LeagueId = e.ligueRef OR LeagueId=0 
        ORDER BY LeagueId DESC LIMIT 1 
	 
)   AND (
    L1.LeagueId = (
		SELECT LeagueId FROM CamActionTemplate 
        WHERE (LeagueId = e.ligueRef OR LeagueId=0) and EventTypeId=EventType.EventTypeId
        ORDER BY LeagueId DESC LIMIT 1 
))

)

UNION


(
SELECT Clips.clipId, chrono,TableMatch.matchIdRef,TableMatch.eq_dom,TableMatch.eq_vis,TableMatch.ligueRef,TableMatch.match_id,
TableMatch.arenaId,TableMatch.date, '5' as 'type', Clips.scoringEnd, '5' as 'code', '0' as 'souscode' , 
L2.LeagueId,  L2.CamActionTemplateId, L2.defaultDuration, L2.ActivationFlags,L2.ActivationArgs, '5' as 'CATcode'
FROM Clips 
	INNER JOIN TableMatch
		ON (Clips.matchId=TableMatch.matchIdRef) 
	INNER JOIN AbonnementLigue
		ON (TableMatch.ligueRef=AbonnementLigue.ligueid) 
	INNER JOIN TableUser
		ON (AbonnementLigue.userid=TableUser.noCompte) 
    INNER JOIN EventType 
        on (EventType.Code='5')
        INNER JOIN  CamActionTemplate L2 on ( L2.EventTypeId = (
            SELECT CamActionTemplate.EventTypeId FROM CamActionTemplate 
            WHERE CamActionTemplate.LeagueId = TableMatch.ligueRef OR CamActionTemplate.LeagueId=0 
            ORDER BY CamActionTe
```

## syncscript/syncPushTempsCam.php:54 — SELECT

**Analyse :** Lecture/contrôle de schéma/catalogue : consommation par noms, comptage ou projection ; pas de casse de largeur établie. Voir distinctions et exceptions dans le rapport.

```sql
SELECT * FROM (
    SELECT chrono,TableMatch.matchIdRef,TableMatch.eq_dom,TableMatch.eq_vis,TableMatch.ligueRef,TableMatch.match_id,TableMatch.arenaId,TableMatch.date FROM TableEvenement0 
			INNER JOIN TableMatch
				ON (TableEvenement0.match_event_id=TableMatch.matchIdRef)

			WHERE ((TableEvenement0.chrono>$rrs2 
				AND (TableEvenement0.code=0 OR TableEvenement0.code=10))
				)
				AND TableMatch.arenaId='{$arena}'
UNION ALL
SELECT chrono,TableMatch.matchIdRef,TableMatch.eq_dom,TableMatch.eq_vis,TableMatch.ligueRef,TableMatch.match_id,TableMatch.arenaId,TableMatch.date FROM Clips 
			INNER JOIN TableMatch
				ON (Clips.matchId=TableMatch.matchIdRef)
			WHERE Clips.chrono>$rrs2 
				AND TableMatch.arenaId='{$arena}') t 

GROUP BY matchIdRef
ORDER BY chrono"
```

## syncscript/syncPushTempsCam.php:55 — SELECT

**Analyse :** Lecture/contrôle de schéma/catalogue : consommation par noms, comptage ou projection ; pas de casse de largeur établie. Voir distinctions et exceptions dans le rapport.

```sql
SELECT chrono,TableMatch.matchIdRef,TableMatch.eq_dom,TableMatch.eq_vis,TableMatch.ligueRef,TableMatch.match_id,TableMatch.arenaId,TableMatch.date FROM TableEvenement0 
			INNER JOIN TableMatch
				ON (TableEvenement0.match_event_id=TableMatch.matchIdRef)

			WHERE ((TableEvenement0.chrono>$rrs2 
				AND (TableEvenement0.code=0 OR TableEvenement0.code=10))
				)
				AND TableMatch.arenaId='{$arena}'
UNION ALL
SELECT chrono,TableMatch.matchIdRef,TableMatch.eq_dom,TableMatch.eq_vis,TableMatch.ligueRef,TableMatch.match_id,TableMatch.arenaId,TableMatch.date FROM Clips 
			INNER JOIN TableMatch
				ON (Clips.matchId=TableMatch.matchIdRef)
			WHERE Clips.chrono>$rrs2 
				AND TableMatch.arenaId='{$arena}') t 

GROUP BY matchIdRef
ORDER BY chrono"
```

## syncscript/syncPushTempsCam.php:75 — SELECT

**Analyse :** Commentaire PHP : inactif dans cet état.

```sql
SELECT chrono,TableMatch.matchIdRef,TableMatch.eq_dom,TableMatch.eq_vis,TableMatch.ligueRef,TableMatch.match_id,TableMatch.arenaId,TableMatch.date FROM TableEvenement0 
			INNER JOIN TableMatch
				ON (TableEvenement0.match_event_id=TableMatch.matchIdRef)
			
			WHERE ((TableEvenement0.chrono>$rrs2 
				AND (TableEvenement0.code=0 OR TableEvenement0.code=10))
				)
				AND TableMatch.arenaId='{$arena}'
					GROUP BY matchIdRef
					"
```

## syncscript/syncPushTempsCam.php:206 — SELECT

**Analyse :** Lecture/contrôle de schéma/catalogue : consommation par noms, comptage ou projection ; pas de casse de largeur établie. Voir distinctions et exceptions dans le rapport.

```sql
SELECT event_id,chrono,match_event_id,equipe_event_id, code, souscode, TableMatch.match_id,TableMatch.ligueRef,TableMatch.eq_dom,TableMatch.eq_vis FROM TableEvenement0 
							INNER JOIN TableMatch
								ON (TableEvenement0.match_event_id=TableMatch.matchIdRef)
			
							WHERE TableEvenement0.chrono>$rrs2 
								AND (TableEvenement0.code=0 OR TableEvenement0.code=11)
								AND match_event_id='{$matchOK[$IM]}' ORDER BY TableEvenement0.chrono ASC LIMIT 0,50"
```

## syncscript/syncPushTempsCam.php.orig:50 — SELECT

**Analyse :** Copie historique : disponibilité sur le serveur inconnue ; mêmes effets si exécutée.

```sql
SELECT * FROM (
    SELECT chrono,TableMatch.matchIdRef,TableMatch.eq_dom,TableMatch.eq_vis,TableMatch.ligueRef,TableMatch.match_id,TableMatch.arenaId,TableMatch.date FROM TableEvenement0 
			INNER JOIN TableMatch
				ON (TableEvenement0.match_event_id=TableMatch.matchIdRef)

			WHERE ((TableEvenement0.chrono>$rrs2 
				AND (TableEvenement0.code=0 OR TableEvenement0.code=10))
				)
				AND TableMatch.arenaId='{$arena}'
UNION ALL
SELECT chrono,TableMatch.matchIdRef,TableMatch.eq_dom,TableMatch.eq_vis,TableMatch.ligueRef,TableMatch.match_id,TableMatch.arenaId,TableMatch.date FROM Clips 
			INNER JOIN TableMatch
				ON (Clips.matchId=TableMatch.matchIdRef)
			WHERE Clips.chrono>$rrs2 
				AND TableMatch.arenaId='{$arena}') t 

GROUP BY matchIdRef
ORDER BY chrono"
```

## syncscript/syncPushTempsCam.php.orig:51 — SELECT

**Analyse :** Copie historique : disponibilité sur le serveur inconnue ; mêmes effets si exécutée.

```sql
SELECT chrono,TableMatch.matchIdRef,TableMatch.eq_dom,TableMatch.eq_vis,TableMatch.ligueRef,TableMatch.match_id,TableMatch.arenaId,TableMatch.date FROM TableEvenement0 
			INNER JOIN TableMatch
				ON (TableEvenement0.match_event_id=TableMatch.matchIdRef)

			WHERE ((TableEvenement0.chrono>$rrs2 
				AND (TableEvenement0.code=0 OR TableEvenement0.code=10))
				)
				AND TableMatch.arenaId='{$arena}'
UNION ALL
SELECT chrono,TableMatch.matchIdRef,TableMatch.eq_dom,TableMatch.eq_vis,TableMatch.ligueRef,TableMatch.match_id,TableMatch.arenaId,TableMatch.date FROM Clips 
			INNER JOIN TableMatch
				ON (Clips.matchId=TableMatch.matchIdRef)
			WHERE Clips.chrono>$rrs2 
				AND TableMatch.arenaId='{$arena}') t 

GROUP BY matchIdRef
ORDER BY chrono"
```

## syncscript/syncPushTempsCam.php.orig:71 — SELECT

**Analyse :** Commentaire PHP : inactif dans cet état.

```sql
SELECT chrono,TableMatch.matchIdRef,TableMatch.eq_dom,TableMatch.eq_vis,TableMatch.ligueRef,TableMatch.match_id,TableMatch.arenaId,TableMatch.date FROM TableEvenement0 
			INNER JOIN TableMatch
				ON (TableEvenement0.match_event_id=TableMatch.matchIdRef)
			
			WHERE ((TableEvenement0.chrono>$rrs2 
				AND (TableEvenement0.code=0 OR TableEvenement0.code=10))
				)
				AND TableMatch.arenaId='{$arena}'
					GROUP BY matchIdRef
					"
```

## syncscript/syncPushTempsCam.php.orig:184 — SELECT

**Analyse :** Copie historique : disponibilité sur le serveur inconnue ; mêmes effets si exécutée.

```sql
SELECT event_id,chrono,match_event_id,TableMatch.match_id,TableMatch.ligueRef,TableMatch.eq_dom,TableMatch.eq_vis FROM TableEvenement0 
							INNER JOIN TableMatch
								ON (TableEvenement0.match_event_id=TableMatch.matchIdRef)
			
							WHERE TableEvenement0.chrono>$rrs2 
								AND TableEvenement0.code=0 
								AND match_event_id='{$matchOK[$IM]}' ORDER BY TableEvenement0.chrono ASC LIMIT 0,50"
```

## syncscript/syncTempsCam.1.php:34 — SELECT

**Analyse :** Lecture/contrôle de schéma/catalogue : consommation par noms, comptage ou projection ; pas de casse de largeur établie. Voir distinctions et exceptions dans le rapport.

```sql
SELECT * FROM (
    SELECT TableEvenement0.event_id, chrono,TableMatch.matchIdRef,TableMatch.eq_dom,TableMatch.eq_vis,TableMatch.ligueRef,TableMatch.match_id,
		TableMatch.arenaId,TableMatch.date, '0' as 'type', TableEvenement0.equipe_event_Id as scoringEnd , TableEvenement0.code,TableEvenement0.souscode
	FROM TableEvenement0 
	INNER JOIN TableMatch
				ON (TableEvenement0.match_event_id=TableMatch.matchIdRef)
			INNER JOIN AbonnementLigue
				ON (TableMatch.ligueRef=AbonnementLigue.ligueid)
			INNER JOIN TableUser
				ON (AbonnementLigue.userid=TableUser.noCompte)
			WHERE TableEvenement0.chrono>$rrs2 
				AND (TableEvenement0.code=0 OR TableEvenement0.code=2)
				AND TableUser.username='{$username}'
UNION ALL
	SELECT Clips.clipId, chrono,TableMatch.matchIdRef,TableMatch.eq_dom,TableMatch.eq_vis,TableMatch.ligueRef,TableMatch.match_id,
		TableMatch.arenaId,TableMatch.date, '5' as 'type', Clips.scoringEnd, '5' as 'code', '0' as 'souscode' 
	FROM Clips 
	INNER JOIN TableMatch
				ON (Clips.matchId=TableMatch.matchIdRef)
			INNER JOIN AbonnementLigue
				ON (TableMatch.ligueRef=AbonnementLigue.ligueid)
			INNER JOIN TableUser
				ON (AbonnementLigue.userid=TableUser.noCompte)
			WHERE Clips.chrono>$rrs2 
				AND TableUser.username='{$username}' ) t


ORDER BY  matchIdRef, chrono"
```

## syncscript/syncTempsCam.1.php:35 — SELECT

**Analyse :** Lecture/contrôle de schéma/catalogue : consommation par noms, comptage ou projection ; pas de casse de largeur établie. Voir distinctions et exceptions dans le rapport.

```sql
SELECT TableEvenement0.event_id, chrono,TableMatch.matchIdRef,TableMatch.eq_dom,TableMatch.eq_vis,TableMatch.ligueRef,TableMatch.match_id,
		TableMatch.arenaId,TableMatch.date, '0' as 'type', TableEvenement0.equipe_event_Id as scoringEnd , TableEvenement0.code,TableEvenement0.souscode
	FROM TableEvenement0 
	INNER JOIN TableMatch
				ON (TableEvenement0.match_event_id=TableMatch.matchIdRef)
			INNER JOIN AbonnementLigue
				ON (TableMatch.ligueRef=AbonnementLigue.ligueid)
			INNER JOIN TableUser
				ON (AbonnementLigue.userid=TableUser.noCompte)
			WHERE TableEvenement0.chrono>$rrs2 
				AND (TableEvenement0.code=0 OR TableEvenement0.code=2)
				AND TableUser.username='{$username}'
UNION ALL
	SELECT Clips.clipId, chrono,TableMatch.matchIdRef,TableMatch.eq_dom,TableMatch.eq_vis,TableMatch.ligueRef,TableMatch.match_id,
		TableMatch.arenaId,TableMatch.date, '5' as 'type', Clips.scoringEnd, '5' as 'code', '0' as 'souscode' 
	FROM Clips 
	INNER JOIN TableMatch
				ON (Clips.matchId=TableMatch.matchIdRef)
			INNER JOIN AbonnementLigue
				ON (TableMatch.ligueRef=AbonnementLigue.ligueid)
			INNER JOIN TableUser
				ON (AbonnementLigue.userid=TableUser.noCompte)
			WHERE Clips.chrono>$rrs2 
				AND TableUser.username='{$username}' ) t


ORDER BY  matchIdRef, chrono"
```

## syncscript/syncTempsCam.php:30 — SELECT

**Analyse :** Lecture/contrôle de schéma/catalogue : consommation par noms, comptage ou projection ; pas de casse de largeur établie. Voir distinctions et exceptions dans le rapport.

```sql
SELECT * FROM (
    SELECT TableEvenement0.event_id, chrono,TableMatch.matchIdRef,TableMatch.eq_dom,TableMatch.eq_vis,TableMatch.ligueRef,TableMatch.match_id,
		TableMatch.arenaId,TableMatch.date, '0' as 'type', TableEvenement0.equipe_event_Id as scoringEnd , TableEvenement0.code,TableEvenement0.souscode
	FROM TableEvenement0 
	INNER JOIN TableMatch
				ON (TableEvenement0.match_event_id=TableMatch.matchIdRef)
			INNER JOIN AbonnementLigue
				ON (TableMatch.ligueRef=AbonnementLigue.ligueid)
			INNER JOIN TableUser
				ON (AbonnementLigue.userid=TableUser.noCompte)
			WHERE TableEvenement0.chrono>$rrs2 
				AND TableEvenement0.code=0 
				AND TableUser.username='{$username}'
UNION ALL
	SELECT Clips.clipId, chrono,TableMatch.matchIdRef,TableMatch.eq_dom,TableMatch.eq_vis,TableMatch.ligueRef,TableMatch.match_id,
		TableMatch.arenaId,TableMatch.date, '5' as 'type', Clips.scoringEnd, '5' as 'code', '0' as 'souscode' 
	FROM Clips 
	INNER JOIN TableMatch
				ON (Clips.matchId=TableMatch.matchIdRef)
			INNER JOIN AbonnementLigue
				ON (TableMatch.ligueRef=AbonnementLigue.ligueid)
			INNER JOIN TableUser
				ON (AbonnementLigue.userid=TableUser.noCompte)
			WHERE Clips.chrono>$rrs2 
				AND TableUser.username='{$username}' ) t


ORDER BY  matchIdRef, chrono"
```

## syncscript/syncTempsCam.php:31 — SELECT

**Analyse :** Lecture/contrôle de schéma/catalogue : consommation par noms, comptage ou projection ; pas de casse de largeur établie. Voir distinctions et exceptions dans le rapport.

```sql
SELECT TableEvenement0.event_id, chrono,TableMatch.matchIdRef,TableMatch.eq_dom,TableMatch.eq_vis,TableMatch.ligueRef,TableMatch.match_id,
		TableMatch.arenaId,TableMatch.date, '0' as 'type', TableEvenement0.equipe_event_Id as scoringEnd , TableEvenement0.code,TableEvenement0.souscode
	FROM TableEvenement0 
	INNER JOIN TableMatch
				ON (TableEvenement0.match_event_id=TableMatch.matchIdRef)
			INNER JOIN AbonnementLigue
				ON (TableMatch.ligueRef=AbonnementLigue.ligueid)
			INNER JOIN TableUser
				ON (AbonnementLigue.userid=TableUser.noCompte)
			WHERE TableEvenement0.chrono>$rrs2 
				AND TableEvenement0.code=0 
				AND TableUser.username='{$username}'
UNION ALL
	SELECT Clips.clipId, chrono,TableMatch.matchIdRef,TableMatch.eq_dom,TableMatch.eq_vis,TableMatch.ligueRef,TableMatch.match_id,
		TableMatch.arenaId,TableMatch.date, '5' as 'type', Clips.scoringEnd, '5' as 'code', '0' as 'souscode' 
	FROM Clips 
	INNER JOIN TableMatch
				ON (Clips.matchId=TableMatch.matchIdRef)
			INNER JOIN AbonnementLigue
				ON (TableMatch.ligueRef=AbonnementLigue.ligueid)
			INNER JOIN TableUser
				ON (AbonnementLigue.userid=TableUser.noCompte)
			WHERE Clips.chrono>$rrs2 
				AND TableUser.username='{$username}' ) t


ORDER BY  matchIdRef, chrono"
```

## syncscript/syncTransacEquipe.php:28 — INSERT INTO

**Analyse :** Commentaire PHP : inactif dans cet état.

```sql
INSERT INTO {$tableEvent} (joueur_event_ref, equipe_event_id, code, chrono, match_event_id) 
//VALUES ( 'test	Match2', 'testMatch2', 'testMatch2', 'testMatch2','testMatch2')")
```

## syncscript/syncTransactions.php:51 — INSERT INTO

**Analyse :** Commentaire PHP : inactif dans cet état.

```sql
INSERT INTO {$tableEvent} (joueur_event_ref, equipe_event_id, code, chrono, match_event_id) 
//VALUES ( 'test	Match2', 'testMatch2', 'testMatch2', 'testMatch2','testMatch2')")
```

## syncTransactions.php:62 — INSERT INTO

**Analyse :** Commentaire PHP : inactif dans cet état.

```sql
INSERT INTO {$tableEvent} (joueur_event_ref, equipe_event_id, code, chrono, match_event_id) 
//VALUES ( 'test	Match2', 'testMatch2', 'testMatch2', 'testMatch2','testMatch2')")
```

## test/actualiseMatchs.php:259 — SELECT

**Analyse :** Fixture/test local : ne pas assimiler à un writer déployé.

```sql
SELECT * 
								FROM TableEvenement0 
								WHERE equipe_event_id = '{$nomEq[$Ine]}' 
								GROUP BY match_event_id")
or die(mysql_error())
```

## test/actualiseMatchs.php:314 — SELECT

**Analyse :** Fixture/test local : ne pas assimiler à un writer déployé.

```sql
SELECT equipe_event_id, chrono, event_id ,joueur_event_ref
									FROM TableEvenement0 
								WHERE match_event_id = '{$aEnr[$Iae]}' AND code=10 AND souscode=0
```

## test/actualiseMatchs.php:328 — SELECT

**Analyse :** Fixture/test local : ne pas assimiler à un writer déployé.

```sql
SELECT equipe_event_id 
									FROM TableEvenement0 
								WHERE match_event_id = '{$aEnr[$Iae]}' AND code=10 AND souscode=0
```

## test/actualiseMatchs.php:353 — SELECT

**Analyse :** Fixture/test local : ne pas assimiler à un writer déployé.

```sql
SELECT MAX(souscode) 
								FROM TableEvenement0 
								WHERE match_event_id = '{$aEnr[$Iae]}' 
								AND code=11")
		or die(mysql_error())
```

## test/actualiseMatchs.php:369 — SELECT

**Analyse :** Fixture/test local : ne pas assimiler à un writer déployé.

```sql
SELECT * 
								FROM TableEvenement0 
								WHERE match_event_id = '{$aEnr[$Iae]}' 
								AND code=10 
								AND souscode=10")
		or die(mysql_error())
```

## test/actualiseMatchs.php:379 — SELECT

**Analyse :** Fixture/test local : ne pas assimiler à un writer déployé.

```sql
SELECT * 
								FROM TableEvenement0 
								WHERE match_event_id = '{$aEnr[$Iae]}' 
									AND code=0 
									AND equipe_event_id =  '{$eDom}'")
		or die(mysql_error())
```

## test/actualiseMatchs.php:386 — SELECT

**Analyse :** Fixture/test local : ne pas assimiler à un writer déployé.

```sql
SELECT * 
								FROM TableEvenement0 
								WHERE match_event_id = '{$aEnr[$Iae]}' 
									AND code=0 
									AND equipe_event_id = '{$eVis}'")
		or die(mysql_error())
```

## test/actualiseMatchs.php:406 — SELECT

**Analyse :** Fixture/test local : ne pas assimiler à un writer déployé.

```sql
SELECT  * FROM TableEvenement0 
										WHERE match_event_id = '{$aEnr[$Iae]}' AND code=2 AND souscode=1") or die(mysql_error())
```

## test/sql/publication_sportive_fixture.sql:12 — INSERT INTO

**Analyse :** Fixture/test local : ne pas assimiler à un writer déployé.

```sql
INSERT INTO TableEvenement0 VALUES (1,'ref',71,101,1796260000001,0,49,1),(2,'ref',71,102,1796260000001,1,49,1),(3,'ref',83,101,1796260000002,4,9,2)
```

## test/syncTempsCam.php:36 — SELECT

**Analyse :** Fixture/test local : ne pas assimiler à un writer déployé.

```sql
SELECT chrono,TableMatch.matchIdRef,TableMatch.eq_dom,TableMatch.eq_vis,TableMatch.ligueRef,TableMatch.match_id,TableMatch.arenaId,TableMatch.date FROM TableEvenement0 
			INNER JOIN TableMatch
				ON (TableEvenement0.match_event_id=TableMatch.matchIdRef)
			INNER JOIN AbonnementLigue
				ON (TableMatch.ligueRef=AbonnementLigue.ligueid)
			INNER JOIN TableUser
				ON (AbonnementLigue.userid=TableUser.noCompte)
			WHERE TableEvenement0.chrono>$rrs2 
				AND TableEvenement0.code=0 
				AND TableUser.username='{$username}'
					GROUP BY match_event_id
					"
```

## test/syncTempsCam.php:156 — SELECT

**Analyse :** Fixture/test local : ne pas assimiler à un writer déployé.

```sql
SELECT event_id,chrono,match_event_id,TableMatch.match_id,TableMatch.ligueRef,TableMatch.eq_dom,TableMatch.eq_vis FROM TableEvenement0 
							INNER JOIN TableMatch
								ON (TableEvenement0.match_event_id=TableMatch.matchIdRef)
			
							WHERE TableEvenement0.chrono>$rrs2 
								AND TableEvenement0.code=0 
								AND match_event_id='{$matchOK[$IM]}' ORDER BY TableEvenement0.chrono ASC LIMIT 0,20"
```

## test/tequipe2JSON.php:86 — SELECT

**Analyse :** Fixture/test local : ne pas assimiler à un writer déployé.

```sql
SELECT * FROM TableEvenement0 WHERE equipe_event_id = '{$getEquipe}' AND match_event_id = '{$lesMatchs[$Im]}'")

$resultEvent = mysql_query("SELECT TableEvenement0.*, TableJoueur.NomJoueur, TableJoueur.NumeroJoueur  FROM TableEvenement0 JOIN TableJoueur ON (TableEvenement0.joueur_event_ref=TableJoueur.joueur_id) WHERE equipe_event_id = '{$getEquipe}' AND match_event_id = '{$lesMatchs[$Im]}'")
or die(mysql_error())
```

## test/tequipe2JSON.php:88 — SELECT

**Analyse :** Fixture/test local : ne pas assimiler à un writer déployé.

```sql
SELECT TableEvenement0.*, TableJoueur.NomJoueur, TableJoueur.NumeroJoueur  FROM TableEvenement0 JOIN TableJoueur ON (TableEvenement0.joueur_event_ref=TableJoueur.joueur_id) WHERE equipe_event_id = '{$getEquipe}' AND match_event_id = '{$lesMatchs[$Im]}'")
or die(mysql_error())
```

## test/tgardiens2JSON.php:172 — SELECT

**Analyse :** Fixture/test local : ne pas assimiler à un writer déployé.

```sql
SELECT TableEvenement0.*, TableJoueur.NomJoueur, TableJoueur.NumeroJoueur  FROM TableEvenement0 JOIN TableJoueur ON (TableEvenement0.joueur_event_ref=TableJoueur.joueur_id) WHERE equipe_event_id = '{$getEquipe}' AND match_event_id = '{$lesMatchs[$Im]}'")
//or die(mysql_error())
```

## test/tgardiens2JSON.php:179 — SELECT

**Analyse :** Fixture/test local : ne pas assimiler à un writer déployé.

```sql
SELECT TableMatch.*, TableEvenement0.joueur_event_ref, TableEvenement0.equipe_event_id FROM {$tableMatch} JOIN TableEvenement0 ON (TableMatch.matchIdRef=TableEvenement0.match_event_id) where TableMatch.ligueRef ='{$ligueId}' and TableMatch.date>='{$premierMatch}'  and TableMatch.date<='{$dernierMatch}' and TableEvenement0.code='3' and TableEvenement0.souscode=5")
or die(mysql_error())
```

## test/tjoueursDansLigue2JSON.php:159 — SELECT

**Analyse :** Fixture/test local : ne pas assimiler à un writer déployé.

```sql
SELECT TableEvenement0.*, TableEquipe.nom_equipe,TableEquipe.ficId, TableEquipe.ligue_equipe_ref, TableJoueur.NomJoueur, TableJoueur.NumeroJoueur,TableJoueur.Ligue   
				FROM TableJoueur 
					JOIN TableEvenement0
						 ON (TableJoueur.joueur_id=TableEvenement0.joueur_event_ref) 
					LEFT JOIN TableEquipe
						 ON (TableJoueur.equipe_id_ref=TableEquipe.equipe_id) 
						 
					WHERE  match_event_id = '{$lesMatchs[$Im]}'")
or die(mysql_error())
```

## test/unit/matchs_sportifs_fixture.php:38 — INSERT INTO

**Analyse :** Fixture/test local : ne pas assimiler à un writer déployé.

```sql
INSERT INTO TableEvenement0 VALUES
 (1,'ref-distincte',0,49,'1796260000001',404,71,1),
 (2,'ref-distincte',1,0,'1796260000001',102,71,1),
 (3,'ref-distincte',3,5,'1796260000000',101,71,0),
 (4,'ref-distincte',4,9,'1796260000002',404,71,2),
 (5,'ref-distincte',11,101,'1796260000003',0,0,3),
 (6,'ref-distincte',99,987,'1796260000004',NULL,NULL,4),
 (7,'24116',0,0,'1796260000005',102,83,1)
```

## test/unit/penalites_officielles_sql_test.php:50 — INSERT INTO

**Analyse :** Fixture/test local : ne pas assimiler à un writer déployé.

```sql
INSERT INTO TableEvenement0 (`' . implode('`,`', $colonnes) . '`) VALUES (' . implode(',', array_fill(0, count($colonnes), '?')) . ')')
```

## test/unit/penalites_officielles_sql_test.php:58 — UPDATE

**Analyse :** Fixture/test local : ne pas assimiler à un writer déployé.

```sql
UPDATE TableEvenement0 SET publicationSportiveCle='$marqueurBut' WHERE event_id=1")
```

## test/unit/penalites_officielles_sql_test.php:69 — SELECT

**Analyse :** Fixture/test local : ne pas assimiler à un writer déployé.

```sql
SELECT * FROM TableEvenement0 WHERE event_id=' . (int)$operation['eventId'])->fetch_assoc()
```

## test/unit/penalites_officielles_sql_test.php:76 — SELECT

**Analyse :** Fixture/test local : ne pas assimiler à un writer déployé.

```sql
SELECT publicationSportiveCle FROM TableEvenement0 WHERE event_id=1')->fetch_row()[0]===$marqueurBut, 'Marqueur non NULL relu et conservé')
```

## test/unit/penalites_officielles_sql_test.php:77 — SELECT

**Analyse :** Fixture/test local : ne pas assimiler à un writer déployé.

```sql
SELECT COUNT(*) FROM TableEvenement0')->fetch_row()[0]
```

## test/unit/penalites_officielles_sql_test.php:80 — SELECT

**Analyse :** Fixture/test local : ne pas assimiler à un writer déployé.

```sql
SELECT COUNT(*) FROM TableEvenement0')->fetch_row()[0], 'Aucun doublon')
```

## test/unit/penalites_officielles_sql_test.php:81 — SELECT

**Analyse :** Fixture/test local : ne pas assimiler à un writer déployé.

```sql
SELECT COUNT(*) FROM TableEvenement0 WHERE code=3')->fetch_row()[0] == 29, '29 présences')
```

## test/unit/penalites_officielles_sql_test.php:82 — SELECT

**Analyse :** Fixture/test local : ne pas assimiler à un writer déployé.

```sql
SELECT COUNT(*) FROM TableEvenement0 WHERE code=1')->fetch_row()[0] == 5, 'Cinq assistances')
```

## test/unit/penalites_officielles_sql_test.php:85 — SELECT

**Analyse :** Fixture/test local : ne pas assimiler à un writer déployé.

```sql
SELECT * FROM TableEvenement0 WHERE event_id=' . (int)$operation['eventId'])->fetch_assoc()
```

## test/unit/penalites_officielles_sql_test.php:107 — INSERT INTO

**Analyse :** Fixture/test local : ne pas assimiler à un writer déployé.

```sql
INSERT INTO EventTypeDetail VALUES (4,$sc)")
```

## test/unit/penalites_officielles_sql_test.php:128 — SELECT

**Analyse :** Fixture/test local : ne pas assimiler à un writer déployé.

```sql
SELECT COUNT(*) FROM TableEvenement0')->fetch_row()[0], 'Aucun événement de capture ajouté par v2')
```

## test/unit/penalites_officielles_sql_test.php:139 — DELETE FROM

**Analyse :** Fixture/test local : ne pas assimiler à un writer déployé.

```sql
DELETE FROM EventTypeDetail WHERE Code=4 AND Subcode=10')
```

## test/unit/penalites_officielles_sql_test.php:150 — DELETE FROM

**Analyse :** Fixture/test local : ne pas assimiler à un writer déployé.

```sql
DELETE FROM EventTypeDetail WHERE Code=4 AND Subcode=3')
```

## test/unit/penalites_officielles_sql_test.php:152 — INSERT INTO

**Analyse :** Fixture/test local : ne pas assimiler à un writer déployé.

```sql
INSERT INTO EventTypeDetail VALUES (4,10),(4,3)')
```

## test/unit/penalites_officielles_sql_test.php:165 — INSERT INTO

**Analyse :** Fixture/test local : ne pas assimiler à un writer déployé.

```sql
INSERT INTO TableEvenement0 (event_id,match_event_id,equipe_event_id,joueur_event_ref,chrono,code,souscode,noSequence) VALUES (?,'recette49',?,?,?,0,49,?)")
```

## test/unit/penalites_officielles_sql_test.php:177 — SELECT

**Analyse :** Fixture/test local : ne pas assimiler à un writer déployé.

```sql
SELECT * FROM TableEvenement0 WHERE event_id='.(int)$operation['eventId'])->fetch_assoc()
```

## test/unit/penalites_officielles_sql_test.php:189 — SELECT

**Analyse :** Fixture/test local : ne pas assimiler à un writer déployé.

```sql
SELECT COUNT(*) FROM TableEvenement0 WHERE match_event_id='recette49' AND code=3")->fetch_row()[0]==29, 'Recette complète : 29 présences')
```

## test/unit/penalites_officielles_sql_test.php:190 — SELECT

**Analyse :** Fixture/test local : ne pas assimiler à un writer déployé.

```sql
SELECT COUNT(*) FROM TableEvenement0 WHERE match_event_id='recette49' AND code=1")->fetch_row()[0]==5, 'Recette complète : cinq assistances')
```

## test/unit/penalites_officielles_sql_test.php:197 — SELECT

**Analyse :** Fixture/test local : ne pas assimiler à un writer déployé.

```sql
SELECT * FROM TableEvenement0 WHERE event_id='.(int)$operation['eventId'])->fetch_assoc()
```

## test/unit/penalites_officielles_sql_test.php:204 — INSERT INTO

**Analyse :** Fixture/test local : ne pas assimiler à un writer déployé.

```sql
INSERT INTO TableEvenement0 (chrono) VALUES (1796260000001)')
```

## test/unit/penalites_officielles_sql_test.php:207 — SELECT

**Analyse :** Fixture/test local : ne pas assimiler à un writer déployé.

```sql
SELECT chrono FROM TableEvenement0 WHERE event_id=1')->fetch_row()[0]=='1796260000001', 'Données historiques préservées pendant migration')
```

## test/unit/publication_sportive_sql_test.php:16 — SELECT

**Analyse :** Fixture/test local : ne pas assimiler à un writer déployé.

```sql
SELECT * FROM $table WHERE $pk=$id")->fetch_assoc()
```

## test/unit/publication_sportive_sql_test.php:48 — SELECT

**Analyse :** Fixture/test local : ne pas assimiler à un writer déployé.

```sql
SELECT COUNT(*) FROM TableEvenement0')->fetch_row()[0]==4,'Une seule assistance')
```

## test/unit/publication_sportive_sql_test.php:51 — SELECT

**Analyse :** Fixture/test local : ne pas assimiler à un writer déployé.

```sql
SELECT COUNT(*) FROM TableEvenement0')->fetch_row()[0]==4,'Pas de doublon au rejeu')
```

## test/unit/publication_sportive_sql_test.php:89 — SELECT

**Analyse :** Fixture/test local : ne pas assimiler à un writer déployé.

```sql
SELECT COUNT(*) FROM TableEvenement0')->fetch_row()[0]
```

## test/unit/publication_sportive_sql_test.php:92 — SELECT

**Analyse :** Fixture/test local : ne pas assimiler à un writer déployé.

```sql
SELECT COUNT(*) FROM TableEvenement0')->fetch_row()[0]==$compte+1,'Création sans doublon après panne')
```

## test/unit/publication_sportive_sql_test.php:94 — UPDATE

**Analyse :** Fixture/test local : ne pas assimiler à un writer déployé.

```sql
UPDATE TableEvenement0 SET joueur_event_ref=101 WHERE event_id=1')
```

## test/unit/publication_sportive_sql_test.php:113 — UPDATE

**Analyse :** Fixture/test local : ne pas assimiler à un writer déployé.

```sql
UPDATE TableEvenement0 SET joueur_event_ref=101 WHERE event_id=3')
```

## test/unit/publication_sportive_sql_test.php:148 — INSERT INTO

**Analyse :** Fixture/test local : ne pas assimiler à un writer déployé.

```sql
INSERT INTO TableEvenement0 (event_id,match_event_id,equipe_event_id,joueur_event_ref,chrono,code,souscode,noSequence) VALUES ($reserve,'ref',71,103,1796260002000,0,49,20)")
```
