# Références dans les instantanés historiques locaux

## a47ee66

702 lignes de références directes ou alias. Recherche sans checkout.

```text
a47ee66:admin/abonequipeligue.php:6:$tableEvent = 'TableEvenement0';
a47ee66:admin/attribueJoueur.php:6:$tableEvent = 'TableEvenement0';
a47ee66:admin/enregistreFichier.1.php:6:$tableEvent = 'TableEvenement0';
a47ee66:admin/enregistreFichier.php:6:$tableEvent = 'TableEvenement0';
a47ee66:admin/enregistreMasseJoueurs.php:6:$tableEvent = 'TableEvenement0';
a47ee66:admin/modifierequipe.php:6:$tableEvent = 'TableEvenement0';
a47ee66:admin/modifierligue.php:6:$tableEvent = 'TableEvenement0';
a47ee66:admin/modifierligue.php:79://	mysql_query("INSERT INTO {$tableEvent} (joueur_event_ref, equipe_event_id, code, chrono, match_event_id) 
a47ee66:admin/modifiersaison.php:6:$tableEvent = 'TableEvenement0';
a47ee66:admin/scriptinscription.php:6:$tableEvent = 'TableEvenement0';
a47ee66:admin/scriptinscription.php:70://	mysql_query("INSERT INTO {$tableEvent} (joueur_event_ref, equipe_event_id, code, chrono, match_event_id) 
a47ee66:admin/scriptprofil.php:23:$tableEvent = 'TableEvenement0';
a47ee66:admin/verif.php:14:$tableEvent = 'TableEvenement0';
a47ee66:admin/verifinscription.php:6:$tableEvent = 'TableEvenement0';
a47ee66:admin/verifinscription.php:58://	mysql_query("INSERT INTO {$tableEvent} (joueur_event_ref, equipe_event_id, code, chrono, match_event_id) 
a47ee66:api/getEvenementInstant.php:49:FROM TableEvenement0 e
a47ee66:api/getEvenements.php:43://  - événements TableEvenement0 susceptibles de produire une vidéo (code != 11 par ex.)
a47ee66:api/getEvenements.php:67:FROM TableEvenement0 e
a47ee66:api/getMatchEnCours.php:117:	//		NB: Les clips remplacent les évèenements de TableEvenement0.
a47ee66:api/getMatchEnCours.php:187:	TableEvenement0.event_id,
a47ee66:api/getMatchEnCours.php:188:	TableEvenement0.souscode,
a47ee66:api/getMatchEnCours.php:189:	TableEvenement0.chrono as mChrono,
a47ee66:api/getMatchEnCours.php:190:	TableEvenement0.joueur_event_ref,
a47ee66:api/getMatchEnCours.php:206:	TableEvenement0
a47ee66:api/getMatchEnCours.php:208:	TableMatch ON (TableMatch.matchIdRef = TableEvenement0.match_event_id)
a47ee66:api/getMatchEnCours.php:210:	TableJoueur ON (TableEvenement0.joueur_event_ref = TableJoueur.joueur_id)
a47ee66:api/getMatchEnCours.php:212:	TableEquipe ON (TableEquipe.equipe_id = TableEvenement0.equipe_event_id)
a47ee66:api/getMatchEnCours.php:214:	Video ON (Video.reference = TableEvenement0.event_id)
a47ee66:api/getMatchEnCours.php:218:	   		TableEvenement0.joueur_event_ref,
a47ee66:api/getMatchEnCours.php:219:			TableEvenement0.chrono,
a47ee66:api/getMatchEnCours.php:220:			TableEvenement0.event_id as premier_passeur,
a47ee66:api/getMatchEnCours.php:228:			TableEvenement0
a47ee66:api/getMatchEnCours.php:229:		INNER JOIN TableJoueur ON (TableEvenement0.joueur_event_ref = TableJoueur.joueur_id)
a47ee66:api/getMatchEnCours.php:230:		INNER JOIN TableMatch ON (TableMatch.matchIdRef = TableEvenement0.match_event_id)
a47ee66:api/getMatchEnCours.php:239:				TableEvenement0
a47ee66:api/getMatchEnCours.php:240:               	INNER JOIN TableJoueur ON (TableEvenement0.joueur_event_ref = TableJoueur.joueur_id)
a47ee66:api/getMatchEnCours.php:241:               	INNER JOIN TableMatch ON (TableMatch.matchIdRef = TableEvenement0.match_event_id)    
a47ee66:api/getMatchEnCours.php:244:                 	FROM TableEvenement0 
a47ee66:api/getMatchEnCours.php:245:        			INNER JOIN TableMatch ON (TableMatch.matchIdRef = TableEvenement0.match_event_id)  
a47ee66:api/getMatchEnCours.php:246:        		 	WHERE TableEvenement0.code = 1
a47ee66:api/getMatchEnCours.php:251:                (Passeur2.chrono = TableEvenement0.chrono)
a47ee66:api/getMatchEnCours.php:255:			TableEvenement0.code = 1
a47ee66:api/getMatchEnCours.php:256:			AND match_id = '{$matchPourVideos}' AND ((TableEvenement0.event_id <> Passeur2.event_id) OR Passeur2.event_id IS NULL )
a47ee66:api/getMatchEnCours.php:257:    ) AS Passeur1 ON (Passeur1.chrono = TableEvenement0.chrono) 
a47ee66:api/getMatchEnCours.php:260:		AND (TableEvenement0.code = 0)
a47ee66:api/getMatchEnCours.php:262:	ORDER BY TableEvenement0.chrono , angleOk DESC";
a47ee66:api/getMatchEnCours.php:354:"SELECT TableEvenement0.*, TableJoueur.NomJoueur, TableEquipe.nom_equipe 
a47ee66:api/getMatchEnCours.php:355: FROM TableEvenement0
a47ee66:api/getMatchEnCours.php:357: 	ON (TableJoueur.joueur_id=TableEvenement0.joueur_event_ref)
a47ee66:api/getMatchEnCours.php:359: 	ON (TableEquipe.equipe_id=TableEvenement0.equipe_event_id)
a47ee66:api/getMatchEnCours.php:467:$resultPeriode = executerRequeteJson($conn, "SELECT * FROM TableEvenement0 WHERE match_event_id = '{$matchIDSql}' AND code = 11 ORDER BY souscode ASC", 'erreur_sql_periodes', 'Erreur lors du chargement des periodes.');
a47ee66:api/getMatchEnCours.php:507:$rFus = executerRequeteJson($conn, "SELECT TableEvenement0.*, Video.*, TableJoueur.*,TableEquipe.* FROM TableEvenement0
a47ee66:api/getMatchEnCours.php:509:											ON (TableEvenement0.joueur_event_ref=TableJoueur.joueur_id)
a47ee66:api/getMatchEnCours.php:511:											ON (TableEvenement0.equipe_event_id=TableEquipe.equipe_id)
a47ee66:api/getMatchEnCours.php:513:											Video ON (Video.reference = TableEvenement0.event_id)
a47ee66:api/getMatchEnCours.php:514:										WHERE match_event_id = '{$matchIDSql}' AND code = 2 ORDER BY TableEvenement0.chrono",
a47ee66:api/getVideosParLigueEtPlateau.php:24:    FROM TableEvenement0 e
a47ee66:api/lib/evenements_avec_videos.php:13: * (Video.type = 0, Video.reference = TableEvenement0.event_id).
a47ee66:api/lib/evenements_avec_videos.php:22: *                             (TableEvenement0.match_event_id = matchIdRef).
a47ee66:api/lib/evenements_avec_videos.php:214:          FROM TableEvenement0 e
a47ee66:api/lib/match_actif_surface.php:26:      FROM TableEvenement0
a47ee66:api/lib/matchs_lecture_sportive.php:17:const MATCH_SPORTIF_EVENEMENTS = 'SELECT E.* FROM TableEvenement0 E
a47ee66:api/lib/matchs_lecture_sportive.php:24:    AND V.reference IN (SELECT E.event_id FROM TableEvenement0 E WHERE E.match_event_id = ?)
a47ee66:api/lib/publication_sportive.php:79:        $this->bd->query('LOCK TABLES TableMatch WRITE, TableEvenement0 WRITE, TableJoueur READ,
a47ee66:api/lib/publication_sportive.php:172:        $table = 'TableEvenement0'; $pk = 'event_id'; $avant = null;
a47ee66:api/lib/publication_sportive.php:190:            $avant = $this->sql('SELECT * FROM TableEvenement0 WHERE event_id=? AND match_event_id=?', [$id, $m['matchIdRef']])[0] ?? null;
a47ee66:api/lib/publication_sportive.php:199:                $passes = $this->sql('SELECT event_id,equipe_event_id,souscode FROM TableEvenement0 WHERE match_event_id=? AND chrono=? AND code=1',
a47ee66:api/lib/publication_sportive.php:211:            $prochain = $this->sql("SELECT AUTO_INCREMENT FROM information_schema.TABLES WHERE TABLE_SCHEMA=DATABASE() AND TABLE_NAME='TableEvenement0'")[0]['AUTO_INCREMENT'] ?? null;
a47ee66:api/lib/publication_sportive.php:213:            $id = max((int)$prochain, 1 + max((int)$this->sql('SELECT COALESCE(MAX(event_id),0) AS n FROM TableEvenement0')[0]['n'],
a47ee66:api/lib/publication_sportive.php:214:                (int)$this->sql("SELECT COALESCE(MAX(cibleId),0) AS n FROM sync_publication_sportive WHERE tableCible='TableEvenement0'")[0]['n']));
a47ee66:api/lib/publication_sportive.php:222:                $but = $this->sql('SELECT * FROM TableEvenement0 WHERE event_id=? AND match_event_id=? AND code=0', [$butId, $m['matchIdRef']])[0] ?? null;
a47ee66:api/lib/publication_sportive.php:240:        if ($table === 'TableEvenement0') {
a47ee66:api/sync/event.php:114:        $stmtDelete = mysqli_prepare($conn, 'DELETE FROM TableEvenement0 WHERE event_id = ?');
a47ee66:api/sync/event.php:158:        $stmtParent = mysqli_prepare($conn, 'SELECT chrono FROM TableEvenement0 WHERE event_id = ? LIMIT 1');
a47ee66:api/sync/event.php:180:        $stmtExists = mysqli_prepare($conn, 'SELECT event_id FROM TableEvenement0 WHERE event_id = ? LIMIT 1');
a47ee66:api/sync/event.php:198:            'UPDATE TableEvenement0
a47ee66:api/sync/event.php:215:            'INSERT INTO TableEvenement0 (match_event_id, equipe_event_id, joueur_event_ref, code, souscode, chrono, noSequence)
a47ee66:api/upsertEvenements.php:249:         FROM TableEvenement0
a47ee66:api/upsertEvenements.php:378:            $stmtDel = mysqli_prepare($conn, 'DELETE FROM TableEvenement0 WHERE event_id = ?');
a47ee66:api/upsertEvenements.php:583:                'INSERT INTO TableEvenement0
a47ee66:api/upsertEvenements.php:670:            'INSERT INTO TableEvenement0
a47ee66:attribueJoueursDansEquipe.php:6:$tableEvent = 'TableEvenement0';
a47ee66:db/2026-11-26_match_actif_surface_index.sql:9:    ON TableEvenement0 (match_event_id, code, souscode, chrono);
a47ee66:scriptserveur/JoueurDeEquipeALigue.php:23:$tableEvent = 'TableEvenement0';
a47ee66:scriptserveur/JoueurDeEquipeALigue.php:103://	$rUpElse = mysql_query("UPDATE TableEvenement0 SET chrono = {$Event['tempChrono']} WHERE event_id = {$Event['event_id']}")
a47ee66:scriptserveur/abonneJoueurDansLigue.php:23:$tableEvent = 'TableEvenement0';
a47ee66:scriptserveur/abonneJoueurDansLigue.php:124://	$rUpElse = mysql_query("UPDATE TableEvenement0 SET chrono = {$Event['tempChrono']} WHERE event_id = {$Event['event_id']}")
a47ee66:scriptserveur/changeJoueurDeLigue.php:23:$tableEvent = 'TableEvenement0';
a47ee66:scriptserveur/changeJoueurDeLigue.php:122://	$rUpElse = mysql_query("UPDATE TableEvenement0 SET chrono = {$Event['tempChrono']} WHERE event_id = {$Event['event_id']}")
a47ee66:scriptserveur/demandeRestoreVideo.php:6:$tableEvent = 'TableEvenement0';
a47ee66:scriptserveur/elimineDoublons.php:26:	$retour1 = mysqli_query($conn,"SELECT * FROM TableEvenement0 
a47ee66:scriptserveur/elimineDoublons.php:78:			 mysqli_query($conn,"DELETE FROM TableEvenement0 
a47ee66:scriptserveur/getVideosOrphelins.php:15:$tableEvent = 'TableEvenement0';
a47ee66:scriptserveur/migreVideoVersMatchId.php:23:$tableEvent = 'TableEvenement0';
a47ee66:scriptserveur/nettoieVideos.php:23:$tableEvent = 'TableEvenement0';
a47ee66:scriptserveur/normaliseChrono.php:23:$tableEvent = 'TableEvenement0';
a47ee66:scriptserveur/normaliseChrono.php:105:$rEvent = mysql_query("SELECT * FROM TableEvenement0") 
a47ee66:scriptserveur/normaliseChrono.php:118://				$rUpIf = mysql_query("UPDATE TableEvenement0 SET tempChrono = $Event['chrono'] WHERE event_id = {$Event['event_id']}")
a47ee66:scriptserveur/normaliseChrono.php:121://	$rUpElse = mysql_query("UPDATE TableEvenement0 SET chrono = {$Event['tempChrono']} WHERE event_id = {$Event['event_id']}")
a47ee66:scriptserveur/normaliseDateFinAbon.php:21:$tableEvent = 'TableEvenement0';
a47ee66:scriptserveur/normalisePJ.php:23:$tableEvent = 'TableEvenement0';
a47ee66:scriptserveur/normalisePJ.php:123://				$rUpIf = mysql_query("UPDATE TableEvenement0 SET tempChrono = $Event['chrono'] WHERE event_id = {$Event['event_id']}")
a47ee66:scriptserveur/normalisePJ.php:126://	$rUpElse = mysql_query("UPDATE TableEvenement0 SET chrono = {$Event['tempChrono']} WHERE event_id = {$Event['event_id']}")
a47ee66:scriptserveur/normaliseReferenceVideos.php:23:$tableEvent = 'TableEvenement0';
a47ee66:scriptserveur/normaliseReferenceVideos.php:56:           SELECT * FROM TableEvenement0
a47ee66:scriptserveur/normaliseReferenceVideos.php:58:           on (TableEvenement0.match_event_id=TableMatch.matchIdRef)
a47ee66:scriptserveur/normaliseReferenceVideos.php:104:           SELECT * FROM TableEvenement0
a47ee66:scriptserveur/normaliseReferenceVideos.php:106:           on (TableEvenement0.match_event_id=TableMatch.matchIdRef)
a47ee66:scriptserveur/normaliseUniteSpeciale.php:21:$tableEvent = 'TableEvenement0';
a47ee66:scriptserveur/normaliseUniteSpeciale.php:45:$result = mysql_query("SELECT souscode, chrono FROM TableEvenement0 WHERE code=0 AND souscode!=0")
a47ee66:scriptserveur/normaliseUniteSpeciale.php:51:	$result2=mysql_query("UPDATE TableEvenement0 SET souscode={$rang['souscode']} WHERE chrono = '{$rang['chrono']}' AND code=1 ")
a47ee66:scriptserveur/retroAssocieVids.php:23:$tableEvent = 'TableEvenement0';
a47ee66:scriptserveur/retroAssocieVids.php:72:		FROM TableEvenement0
a47ee66:scriptsphp/abonjoueurligue.php:6:$tableEvent = 'TableEvenement0';
a47ee66:scriptsphp/actualiseMatchs.php:25:$tableEvent = 'TableEvenement0';
a47ee66:scriptsphp/actualiseMatchs.php:268:								FROM TableEvenement0 
a47ee66:scriptsphp/actualiseMatchs.php:325:									FROM TableEvenement0 
a47ee66:scriptsphp/actualiseMatchs.php:341:									FROM TableEvenement0 
a47ee66:scriptsphp/actualiseMatchs.php:361:	// Obtention du code de période pour tableevenement0
a47ee66:scriptsphp/actualiseMatchs.php:363:								FROM TableEvenement0 
a47ee66:scriptsphp/actualiseMatchs.php:379:								FROM TableEvenement0 
a47ee66:scriptsphp/actualiseMatchs.php:389:								FROM TableEvenement0 
a47ee66:scriptsphp/actualiseMatchs.php:396:								FROM TableEvenement0 
a47ee66:scriptsphp/actualiseMatchs.php:422:					$resFus= mysql_query("SELECT  * FROM TableEvenement0 
a47ee66:scriptsphp/ajouteVideos.php:55:    $qResolve = "SELECT event_id FROM TableEvenement0 WHERE " . implode(' AND ', $conditions)
a47ee66:scriptsphp/ajusteDelai.php:14:$tableEvent = 'TableEvenement0';
a47ee66:scriptsphp/calculeMatch.php:19:$tableEvent = 'TableEvenement0';
a47ee66:scriptsphp/calculeMatch.php:194:								FROM TableEvenement0 
a47ee66:scriptsphp/calculeMatch.php:247:									FROM TableEvenement0 
a47ee66:scriptsphp/calculeMatch.php:263:									FROM TableEvenement0 
a47ee66:scriptsphp/calculeMatch.php:288:	// Obtention du code de période pour tableevenement0
a47ee66:scriptsphp/calculeMatch.php:290:								FROM TableEvenement0 
a47ee66:scriptsphp/calculeMatch.php:306:								FROM TableEvenement0 
a47ee66:scriptsphp/calculeMatch.php:316:								FROM TableEvenement0 
a47ee66:scriptsphp/calculeMatch.php:323:								FROM TableEvenement0 
a47ee66:scriptsphp/calculeMatch.php:342:					$resFus= mysqli_query($conn,"SELECT  * FROM TableEvenement0 
a47ee66:scriptsphp/calculeMatch2.php:23:$tableEvent = 'TableEvenement0';
a47ee66:scriptsphp/calculeMatch2.php:178:								FROM TableEvenement0 
a47ee66:scriptsphp/calculeMatch2.php:231:									FROM TableEvenement0 
a47ee66:scriptsphp/calculeMatch2.php:247:									FROM TableEvenement0 
a47ee66:scriptsphp/calculeMatch2.php:272:	// Obtention du code de période pour tableevenement0
a47ee66:scriptsphp/calculeMatch2.php:274:								FROM TableEvenement0 
a47ee66:scriptsphp/calculeMatch2.php:295:								FROM TableEvenement0 
a47ee66:scriptsphp/calculeMatch2.php:305:								FROM TableEvenement0 
a47ee66:scriptsphp/calculeMatch2.php:312:								FROM TableEvenement0 
a47ee66:scriptsphp/calculeMatch2.php:331:					$resFus= mysqli_query($connCM,"SELECT  * FROM TableEvenement0 
a47ee66:scriptsphp/calculeUnMatch.old.php:12:$tableEvent = 'TableEvenement0';
a47ee66:scriptsphp/calculeUnMatch.old.php:38:// Obtention du code de période pour tableevenement0
a47ee66:scriptsphp/calculeUnMatch.old.php:40:								FROM TableEvenement0 
a47ee66:scriptsphp/calculeUnMatch.old.php:63:								FROM TableEvenement0 
a47ee66:scriptsphp/calculeUnMatch.old.php:71:								FROM TableEvenement0 
a47ee66:scriptsphp/calculeUnMatch.old.php:77:								FROM TableEvenement0 
a47ee66:scriptsphp/calculeUnMatch.old.php:90:		$resFus = mysqli_query($connC1M, "SELECT  * FROM TableEvenement0 
a47ee66:scriptsphp/calculeUnMatch.php:12:$tableEvent = 'TableEvenement0';
a47ee66:scriptsphp/calculeUnMatch.php:92:                                FROM TableEvenement0 
a47ee66:scriptsphp/calculeUnMatch.php:113:                                FROM TableEvenement0 
a47ee66:scriptsphp/calculeUnMatch.php:119:    $qComptDom = "SELECT TableEvenement0.*,EventType.GameValue 
a47ee66:scriptsphp/calculeUnMatch.php:120:FROM TableEvenement0 
a47ee66:scriptsphp/calculeUnMatch.php:122:   ON (TableEvenement0.code=EventType.Code)
a47ee66:scriptsphp/calculeUnMatch.php:128:    $compteVis = mysqli_query($conn, "SELECT TableEvenement0.*,EventType.GameValue
a47ee66:scriptsphp/calculeUnMatch.php:129:                                FROM TableEvenement0 
a47ee66:scriptsphp/calculeUnMatch.php:131:                                   ON (TableEvenement0.code=EventType.Code)
a47ee66:scriptsphp/calculeUnMatch.php:151:            $resFus = mysqli_query($conn, "SELECT  * FROM TableEvenement0 
a47ee66:scriptsphp/changeAngleOk.php:6:$tableEvent = 'TableEvenement0';
a47ee66:scriptsphp/customCalculPoints.php:74:    FROM TableEvenement0 
a47ee66:scriptsphp/customCalculPoints.php:92:		FROM TableEvenement0
a47ee66:scriptsphp/customCalculPoints.php:192:    FROM TableEvenement0 
a47ee66:scriptsphp/customCalculPoints.php:232:    FROM TableEvenement0 
a47ee66:scriptsphp/effaceCam.php:13:$tableEvent = 'TableEvenement0';
a47ee66:scriptsphp/effaceVideo.php:14:$tableEvent = 'TableEvenement0';
a47ee66:scriptsphp/evalueVid.php:6:$tableEvent = 'TableEvenement0';
a47ee66:scriptsphp/fusionne.php:6:$tableEvent = 'TableEvenement0';
a47ee66:scriptsphp/fusionne.php:162:	mysqli_query($conn,"UPDATE TableEvenement0 SET joueur_event_ref='{$joueurAId}' WHERE joueur_event_ref='{$joueurBId}'");	
a47ee66:scriptsphp/get3etoiles.php:12:$tableEvent = 'TableEvenement0';
a47ee66:scriptsphp/get3etoiles.php:87:								JOIN TableEvenement0
a47ee66:scriptsphp/get3etoiles.php:88:									ON TableMatch.matchIdRef=TableEvenement0.match_event_id
a47ee66:scriptsphp/get3etoiles.php:91:								WHERE TableEvenement0.code='10' 
a47ee66:scriptsphp/get3etoiles.php:92:									AND TableEvenement0.souscode='0'
a47ee66:scriptsphp/get3etoiles.php:103:								JOIN TableEvenement0
a47ee66:scriptsphp/get3etoiles.php:104:									ON TableMatch.matchIdRef=TableEvenement0.match_event_id
a47ee66:scriptsphp/get3etoiles.php:106:									ON TableEvenement0.joueur_event_ref=TableJoueur.joueur_id
a47ee66:scriptsphp/get3etoiles.php:107:								WHERE TableEvenement0.code='3' 
a47ee66:scriptsphp/getArbitres.php:6:$tableEvent = 'TableEvenement0';
a47ee66:scriptsphp/getBoiteContexte.php:6:$tableEvent = 'TableEvenement0';
a47ee66:scriptsphp/getJobsArbitres.php:6:$tableEvent = 'TableEvenement0';
a47ee66:scriptsphp/getRoles.php:6:$tableEvent = 'TableEvenement0';
a47ee66:scriptsphp/getSaisonActive.php:13:$tableEvent = 'TableEvenement0';
a47ee66:scriptsphp/getVideoEtContexte.php:22:$tableEvent = 'TableEvenement0';
a47ee66:scriptsphp/getVideoEtContexte.php:135:	//		NB: Les clips remplacent les évèenements de TableEvenement0.
a47ee66:scriptsphp/getVideoEtContexte.php:177:$resultEvent = mysqli_query($conn,"SELECT TableEvenement0.*,TableJoueur.* FROM TableEvenement0 
a47ee66:scriptsphp/getVideoEtContexte.php:179:											ON (TableEvenement0.joueur_event_ref=TableJoueur.joueur_id)
a47ee66:scriptsphp/getVideoEtContexte.php:236:				$sql_passeurs = mysqli_query($conn,"SELECT TableEvenement0.joueur_event_ref,TableJoueur.* FROM TableEvenement0 
a47ee66:scriptsphp/getVideoEtContexte.php:238:															ON (TableEvenement0.joueur_event_ref=TableJoueur.joueur_id)
a47ee66:scriptsphp/getVideos.php:25:from TableEvenement0 
a47ee66:scriptsphp/getVideos.php:28:(TableEvenement0.event_id=Video.reference)
a47ee66:scriptsphp/getVideos.php:32:order by tableEvenement0.chrono DESC";
a47ee66:scriptsphp/getVideosParBut.php:48:			JOIN TableEvenement0
a47ee66:scriptsphp/getVideosParBut.php:49:				ON (Video.reference=TableEvenement0.event_id)	
a47ee66:scriptsphp/getVideosParBut.php:108:			JOIN TableEvenement0
a47ee66:scriptsphp/getVideosParBut.php:109:				ON (Video.reference=TableEvenement0.event_id)	
a47ee66:scriptsphp/getVideosParBut.php:176:			JOIN TableEvenement0
a47ee66:scriptsphp/getVideosParBut.php:177:				ON (Video.reference=TableEvenement0.event_id)	
a47ee66:scriptsphp/incrementeVidNbVues.php:6:$tableEvent = 'TableEvenement0';
a47ee66:scriptsphp/infoMatch2JSON.php:13:$tableEvent = 'TableEvenement0';
a47ee66:scriptsphp/joueursDansLigueMeneurs.php:12:$tableEvent = 'TableEvenement0';
a47ee66:scriptsphp/joueursDansLigueMeneurs.php:193:$strQuery = "SELECT TableEvenement0.*, abonJoueurEquipe.*,abonEquipeLigue.ligueId, TableEquipe.nom_equipe,TableEquipe.ficId, 
a47ee66:scriptsphp/joueursDansLigueMeneurs.php:195:				FROM TableEvenement0 
a47ee66:scriptsphp/joueursDansLigueMeneurs.php:197:						 ON (TableEvenement0.joueur_event_ref=TableJoueur.joueur_id)
a47ee66:scriptsphp/joueursDansLigueMeneurs.php:199:						 ON (TableEvenement0.joueur_event_ref=abonJoueurEquipe.joueurId)
a47ee66:scriptsphp/joueursDansLigueMeneurs.php:201:						 ON (abonJoueurEquipe.equipeId=abonEquipeLigue.equipeId AND TableEvenement0.equipe_event_id=abonEquipeLigue.equipeId)
a47ee66:scriptsphp/joueursDansLigueMeneurs.php:242:$resultEvent = mysql_query("SELECT TableEvenement0.*, TableJoueur.NomJoueur,TableJoueur.joueur_id,TableJoueur.ficIdPortrait, TableJoueur.NumeroJoueur  
a47ee66:scriptsphp/joueursDansLigueMeneurs.php:243:				FROM TableEvenement0 
a47ee66:scriptsphp/joueursDansLigueMeneurs.php:245:						 ON (TableEvenement0.joueur_event_ref=TableJoueur.joueur_id)
a47ee66:scriptsphp/joueursDansLigueMeneurs.php:247:						 ON (TableEvenement0.joueur_event_ref=abonJoueurLigue.joueurId)
a47ee66:scriptsphp/listeEquipes.php:13:$tableEvent = 'TableEvenement0';
a47ee66:scriptsphp/matchsDsSaison.php:28:$tableEvent = 'TableEvenement0';
a47ee66:scriptsphp/matchsDsSaison.php:168:/*$qGros = "SELECT TableEquipe.*, Ligue.*, TableMatch.*,TableEvenement0.*
a47ee66:scriptsphp/matchsDsSaison.php:172: JOIN TableEvenement0
a47ee66:scriptsphp/matchsDsSaison.php:173: ON TableMatch.matchIdRef=TableEvenement0.match_event_id
a47ee66:scriptsphp/matchsDsSaison.php:176: WHERE TableEvenement0.code='10'
a47ee66:scriptsphp/matchsDsSaison.php:177: AND TableEvenement0.souscode='0'
a47ee66:scriptsphp/matchsDsSaison.php:187:								JOIN TableEvenement0
a47ee66:scriptsphp/matchsDsSaison.php:188:									ON TableMatch.matchIdRef=TableEvenement0.match_event_id
a47ee66:scriptsphp/matchsDsSaison.php:190:									ON TableEvenement0.joueur_event_ref=TableJoueur.joueur_id
a47ee66:scriptsphp/matchsDsSaison.php:191:								WHERE TableEvenement0.code='3' 
a47ee66:scriptsphp/matchsDsSaison.php:218:				TableEvenement0.joueur_event_ref,
a47ee66:scriptsphp/matchsDsSaison.php:219:				TableEvenement0.equipe_event_id,
a47ee66:scriptsphp/matchsDsSaison.php:220:				TableEvenement0.match_event_id,
a47ee66:scriptsphp/matchsDsSaison.php:221:				TableEvenement0.code,
a47ee66:scriptsphp/matchsDsSaison.php:222:				TableEvenement0.chrono 
a47ee66:scriptsphp/matchsDsSaison.php:228:								JOIN TableEvenement0
a47ee66:scriptsphp/matchsDsSaison.php:229:									ON TableMatch.matchIdRef=TableEvenement0.match_event_id
a47ee66:scriptsphp/matchsDsSaison.php:234:									ORDER BY TableMatch.match_id ASC, TableEvenement0.chrono ASC
a47ee66:scriptsphp/matchsDsSaison.php:325:$qGard = "SELECT TableMatch.*,TableEvenement0.* 
a47ee66:scriptsphp/matchsDsSaison.php:327:								JOIN TableEvenement0
a47ee66:scriptsphp/matchsDsSaison.php:328:									ON TableMatch.matchIdRef=TableEvenement0.match_event_id
a47ee66:scriptsphp/matchsDsSaison.php:329:								WHERE TableEvenement0.code='3' 
a47ee66:scriptsphp/matchsDsSaison.php:330:									AND TableEvenement0.souscode='5'
a47ee66:scriptsphp/matchsDsSaisonLight.php:25:$tableEvent = 'TableEvenement0';
a47ee66:scriptsphp/matchsDsSaisonLight.php:162:/*$qGros = "SELECT TableEquipe.*, Ligue.*, TableMatch.*,TableEvenement0.*
a47ee66:scriptsphp/matchsDsSaisonLight.php:166: JOIN TableEvenement0
a47ee66:scriptsphp/matchsDsSaisonLight.php:167: ON TableMatch.matchIdRef=TableEvenement0.match_event_id
a47ee66:scriptsphp/matchsDsSaisonLight.php:170: WHERE TableEvenement0.code='10'
a47ee66:scriptsphp/matchsDsSaisonLight.php:171: AND TableEvenement0.souscode='0'
a47ee66:scriptsphp/messageVersBD.php:6:$tableEvent = 'TableEvenement0';
a47ee66:scriptsphp/modifierMembre.php:6:$tableEvent = 'TableEvenement0';
a47ee66:scriptsphp/scriptprofil.php:23:$tableEvent = 'TableEvenement0';
a47ee66:scriptsphp/sendMessage.php:6:$tableEvent = 'TableEvenement0';
a47ee66:scriptsphp/sendPostulation.php:6:$tableEvent = 'TableEvenement0';
a47ee66:scriptsphp/setArbitres.php:6:$tableEvent = 'TableEvenement0';
a47ee66:scriptsphp/setGenerique.php:39:	if(strcmp($table, "RapportMatch")==0||strcmp($table, "TableEvenement0")==0)
a47ee66:scriptsphp/statsJoueur2JSON.php:13:$tableEvent = 'TableEvenement0';
a47ee66:scriptsphp/statsJoueur2JSON.php:103:	$reqMatchs="SELECT TableMatch.*, TableEvenement0.*, TableEquipe.* 
a47ee66:scriptsphp/statsJoueur2JSON.php:104:		 		FROM TableEvenement0
a47ee66:scriptsphp/statsJoueur2JSON.php:106:		 			ON (TableMatch.matchIdRef=TableEvenement0.match_event_id)
a47ee66:scriptsphp/statsJoueur2JSON.php:108:		 			ON (TableEvenement0.equipe_event_id=TableEquipe.equipe_id)
a47ee66:scriptsphp/statsMatch.php:13:$tableEvent = 'TableEvenement0';
a47ee66:scriptsphp/statsMatch.php:45:$resultEvent = mysqli_query($conn,"SELECT TableEvenement0.*, TableJoueur.NomJoueur, TableJoueur.NumeroJoueur
a47ee66:scriptsphp/statsMatch.php:46: FROM TableEvenement0 
a47ee66:scriptsphp/statsMatch.php:48: on (TableEvenement0.joueur_event_ref=TableJoueur.joueur_id) WHERE (equipe_event_id = '$equipeDomID' OR equipe_event_id = '$equipeVisID') AND joueur_event_ref >0 AND code <9 AND match_event_id = '$matchId' ORDER BY TableJoueur.NomJoueur")
a47ee66:scriptsphp/statsMatch.php:49:or die(mysqli_error($conn)."SELECT * FROM TableEvenement0 WHERE (equipe_event_id = '$equipeDomID' OR equipe_event_id = '$equipeVisID') AND code <9 AND match_event_id = '$matchId'");  
a47ee66:scriptsphp/updateEquipeMatch.php:134:$sqlRetirePasseurs = "UPDATE TableEvenement0
a47ee66:scriptsphp/updateEquipeMatch.php:150:$sqlMajButs = "UPDATE TableEvenement0
a47ee66:scriptsphp/updateEquipeMatch.php:166:$sqlMajEvt = "UPDATE TableEvenement0 SET equipe_event_id = ? WHERE match_event_id = ? AND equipe_event_id = ?";
a47ee66:stats2/Ligues2JSON.php:14:$tableEvent = 'TableEvenement0';
a47ee66:stats2/attribueJoueursDansEquipe.php:8:$tableEvent = 'TableEvenement0';
a47ee66:stats2/classement2JSON.php:14:$tableEvent = 'TableEvenement0';
a47ee66:stats2/classement2JSONPOST.php:14:$tableEvent = 'TableEvenement0';
a47ee66:stats2/classement2JSONPOST.php:160:    FROM TableEvenement0 
a47ee66:stats2/classement2JSONPOST.php:174:	    FROM TableEvenement0 
a47ee66:stats2/classement2JSONPOST.php:181:	    FROM TableEvenement0 
a47ee66:stats2/classement2JSONPOST.php:188:	    FROM TableEvenement0 
a47ee66:stats2/classement2JSONPOST.php:203:    FROM TableEvenement0 
a47ee66:stats2/classement2JSONPOST.php:209:  SELECT TableEvenement0.match_event_id,TableEvenement0.code,TableEvenement0.souscode
a47ee66:stats2/classement2JSONPOST.php:210:    FROM TableEvenement0 
a47ee66:stats2/effaceMatchAVenir.php:7:$tableEvent = 'TableEvenement0';
a47ee66:stats2/equipe2JSON.php:13:$tableEvent = 'TableEvenement0';
a47ee66:stats2/equipe2JSON.php:58:		$reqMatchs = "SELECT TableMatch.*, TableEvenement0.*, TableJoueur.* 
a47ee66:stats2/equipe2JSON.php:59:		 		FROM TableEvenement0
a47ee66:stats2/equipe2JSON.php:61:		 			ON (TableMatch.matchIdRef=TableEvenement0.match_event_id)
a47ee66:stats2/equipe2JSON.php:63:		 			ON (TableEvenement0.joueur_event_ref=TableJoueur.joueur_id)
a47ee66:stats2/gardiens2JSON.php:14:$tableEvent = 'TableEvenement0';
a47ee66:stats2/gardiens2JSON.php:93:$reqMatch= "SELECT TableMatch.*, TableEvenement0.joueur_event_ref, TableEvenement0.equipe_event_id , TableJoueur.NomJoueur, TableJoueur.NumeroJoueur, TEdom.nom_equipe AS NEdom,TEvis.nom_equipe AS NEvis, TEdom.equipe_id AS eqDomId,TEvis.equipe_id AS eqVisId
a47ee66:stats2/gardiens2JSON.php:95:				JOIN TableEvenement0 
a47ee66:stats2/gardiens2JSON.php:96:					ON (TableMatch.matchIdRef=TableEvenement0.match_event_id) 
a47ee66:stats2/gardiens2JSON.php:102:					on  (TableEvenement0.joueur_event_ref=TableJoueur.joueur_id)
a47ee66:stats2/gardiens2JSON.php:104:					and TableMatch.date<='{$dernierMatch}' and TableEvenement0.code='3' 
a47ee66:stats2/gardiens2JSON.php:105:					and TableEvenement0.souscode=5";
a47ee66:stats2/gardiens2JSON.php:115:					$rEvent_dom = mysqli_query($conn,"SELECT TableEvenement0.souscode
a47ee66:stats2/gardiens2JSON.php:116:												FROM TableEvenement0 
a47ee66:stats2/gardiens2JSON.php:145:					$rEvent_vis = mysqli_query($conn,"SELECT TableEvenement0.souscode
a47ee66:stats2/gardiens2JSON.php:146:												FROM TableEvenement0 
a47ee66:stats2/getArena.php:7:$tableEvent = 'TableEvenement0';
a47ee66:stats2/getArenaSyncCam.php:8:$tableEvent = 'TableEvenement0';
a47ee66:stats2/getMatchAVenir.php:8:$tableEvent = 'TableEvenement0';
a47ee66:stats2/getPermissions.php:15:$tableEvent = 'TableEvenement0';
a47ee66:stats2/infoLigue2JSON.php:13:$tableEvent = 'TableEvenement0';
a47ee66:stats2/infoMatch2JSON.php:14:$tableEvent = 'TableEvenement0';
a47ee66:stats2/joueursDansLigue2JSON.php:13:$tableEvent = 'TableEvenement0';
a47ee66:stats2/joueursDansLigue2JSON.php:95:	$strQuery = "SELECT TableEvenement0.*, abonJoueurEquipe.*,abonEquipeLigue.ligueId, TableEquipe.nom_equipe,TableEquipe.ficId, 
a47ee66:stats2/joueursDansLigue2JSON.php:97:				FROM TableEvenement0 
a47ee66:stats2/joueursDansLigue2JSON.php:99:						 ON (TableEvenement0.joueur_event_ref=TableJoueur.joueur_id)
a47ee66:stats2/joueursDansLigue2JSON.php:101:						 ON (TableEvenement0.joueur_event_ref=abonJoueurEquipe.joueurId)
a47ee66:stats2/joueursDansLigue2JSON.php:103:						 ON (abonJoueurEquipe.equipeId=abonEquipeLigue.equipeId AND TableEvenement0.equipe_event_id=abonEquipeLigue.equipeId)
a47ee66:stats2/joueursDansLigue2JSON.php:142:	$resultEvent = mysqli_query($conn,"SELECT TableEvenement0.*, TableJoueur.NomJoueur,TableJoueur.joueur_id,TableJoueur.ficIdPortrait, TableJoueur.NumeroJoueur  
a47ee66:stats2/joueursDansLigue2JSON.php:143:				FROM TableEvenement0 
a47ee66:stats2/joueursDansLigue2JSON.php:145:						 ON (TableEvenement0.joueur_event_ref=TableJoueur.joueur_id)
a47ee66:stats2/joueursDansLigue2JSON.php:147:						 ON (TableEvenement0.joueur_event_ref=abonJoueurLigue.joueurId)
a47ee66:stats2/joueursDansLigueMeneurs.php:13:$tableEvent = 'TableEvenement0';
a47ee66:stats2/joueursDansLigueMeneurs.php:122:SELECT TableEvenement0.*, MAX(abJoEq.nom_equipe) as nom_eq, MAX(abJoEq.ficId) as fic_id, 								
a47ee66:stats2/joueursDansLigueMeneurs.php:124:				FROM TableEvenement0 		
a47ee66:stats2/joueursDansLigueMeneurs.php:126:						 ON (TableEvenement0.match_event_id=TableMatch.matchIdRef)
a47ee66:stats2/joueursDansLigueMeneurs.php:128:						 ON (TableEvenement0.joueur_event_ref=TableJoueur.joueur_id)	
a47ee66:stats2/joueursDansLigueMeneurs.php:150:						 ON (TableEvenement0.joueur_event_ref=abJoEq.joueurId)		
a47ee66:stats2/joueursDansLigueMeneurs.php:156:						 ON (abJoEq.equipeId=abEqLi.equipeId AND TableEvenement0.equipe_event_id=abEqLi.equipeId)	
a47ee66:stats2/joueursDansLigueMeneurs.php:186:$resultEvent = mysqli_query($conn,"SELECT TableEvenement0.*, TableJoueur.NomJoueur,TableJoueur.joueur_id,TableJoueur.ficIdPortrait, TableJoueur.NumeroJoueur  
a47ee66:stats2/joueursDansLigueMeneurs.php:187:				FROM TableEvenement0 
a47ee66:stats2/joueursDansLigueMeneurs.php:189:						 ON (TableEvenement0.joueur_event_ref=TableJoueur.joueur_id)
a47ee66:stats2/joueursDansLigueMeneurs.php:191:						 ON (TableEvenement0.match_event_id=TableMatch.matchIdRef)		
a47ee66:stats2/joueursDansLigueMeneurs.php:200:					//	 ON (TableEvenement0.joueur_event_ref=abonJoueurLigue.joueurId) 
a47ee66:stats2/listeEquipes2JSON.php:14:$tableEvent = 'TableEvenement0';
a47ee66:stats2/listeLigues2JSON.php:14:$tableEvent = 'TableEvenement0';
a47ee66:stats2/listeMatchs2JSON.php:13:$tableEvent = 'TableEvenement0';
a47ee66:stats2/listeMatchs2JSON.php:265:								FROM TableEvenement0 
a47ee66:stats2/listeMatchs2JSON.php:318:									FROM TableEvenement0 
a47ee66:stats2/listeMatchs2JSON.php:331:									FROM TableEvenement0 
a47ee66:stats2/listeMatchs2JSON.php:354:	// Obtention du code de période pour tableevenement0
a47ee66:stats2/listeMatchs2JSON.php:356:								FROM TableEvenement0 
a47ee66:stats2/listeMatchs2JSON.php:372:								FROM TableEvenement0 
a47ee66:stats2/listeMatchs2JSON.php:382:								FROM TableEvenement0 
a47ee66:stats2/listeMatchs2JSON.php:389:								FROM TableEvenement0 
a47ee66:stats2/listeMatchs2JSON.php:408:					$resFus= mysql_query("SELECT  * FROM TableEvenement0 
a47ee66:stats2/listeMatchs2JSON.php:492:$resultEvent = mysql_query("SELECT TableEquipe.*, Ligue.*, TableMatch.*,TableEvenement0.* 
a47ee66:stats2/listeMatchs2JSON.php:496:								JOIN TableEvenement0
a47ee66:stats2/listeMatchs2JSON.php:497:									ON TableMatch.matchIdRef=TableEvenement0.match_event_id
a47ee66:stats2/listeMatchs2JSON.php:500:								WHERE TableEvenement0.code='10' 
a47ee66:stats2/listeMatchs2JSON.php:501:									AND TableEvenement0.souscode='0'
a47ee66:stats2/meneursDN.php:13:$tableEvent = 'TableEvenement0';
a47ee66:stats2/meneursDN.php:111:$resultEvent = mysqli_query($conn,"SELECT TableEvenement0.*, TableEquipe.nom_equipe,TableEquipe.ficId, TableEquipe.ligue_equipe_ref, TableJoueur.NomJoueur, TableJoueur.NumeroJoueur,TableJoueur.Ligue   
a47ee66:stats2/meneursDN.php:113:					JOIN TableEvenement0
a47ee66:stats2/meneursDN.php:114:						 ON (TableJoueur.joueur_id=TableEvenement0.joueur_event_ref) 
a47ee66:stats2/meneursUnitesSpeciales.php:13:$tableEvent = 'TableEvenement0';
a47ee66:stats2/meneursUnitesSpeciales.php:94:$resultEvent = mysqli_query($conn,"SELECT TableEvenement0.*, TableEquipe.nom_equipe,TableEquipe.ficId, TableEquipe.ligue_equipe_ref, TableJoueur.NomJoueur, TableJoueur.NumeroJoueur,TableJoueur.Ligue   
a47ee66:stats2/meneursUnitesSpeciales.php:96:					JOIN TableEvenement0
a47ee66:stats2/meneursUnitesSpeciales.php:97:						 ON (TableJoueur.joueur_id=TableEvenement0.joueur_event_ref) 
a47ee66:stats2/perso2JSON.php:14:$tableEvent = 'TableEvenement0';
a47ee66:stats2/perso2JSONGET.php:14:$tableEvent = 'TableEvenement0';
a47ee66:stats2/profilDeJoueurId.php:27:$tableEvent = 'TableEvenement0';
a47ee66:stats2/profilDeUserId.php:13:$tableEvent = 'TableEvenement0';
a47ee66:stats2/setBatchAVenir.php:6:$tableEvent = 'TableEvenement0';
a47ee66:stats2/setEquipeDansMatch.php:9:	mysqli_query($conn,"UPDATE TableEvenement0 SET equipe_event_id='{$eqId}' WHERE match_event_id='{$matchId}' AND 
a47ee66:stats2/setMAJBut.php:17:												FROM TableEvenement0 
a47ee66:stats2/setMAJBut.php:28:	$ajouteBut = mysqli_query($conn,"INSERT INTO TableEvenement0 (`match_event_id`, `equipe_event_id`, `joueur_event_ref`, `code`, `souscode`, `chrono`, `noSequence`) 
a47ee66:stats2/setMAJBut.php:34:		$ajouteBut = mysqli_query($conn,"INSERT INTO TableEvenement0 (`match_event_id`, `equipe_event_id`, `joueur_event_ref`, `code`, `souscode`, `chrono`, `noSequence`) 
a47ee66:stats2/setMAJBut.php:39:	$ajouteBut = mysqli_query($conn,"INSERT INTO TableEvenement0 (`match_event_id`, `equipe_event_id`, `joueur_event_ref`, `code`, `souscode`, `chrono`, `noSequence`) 
a47ee66:stats2/setMAJBut.php:65:	mysqli_query($conn,"UPDATE TableEvenement0 SET joueur_event_ref='{$butMAJ->marqueurId}' ,souscode ='{$sc}' WHERE match_event_id='{$butMAJ->matchId}'
a47ee66:stats2/setMAJBut.php:69:												FROM TableEvenement0 
a47ee66:stats2/setMAJBut.php:88:		mysqli_query($conn,"UPDATE TableEvenement0 SET joueur_event_ref='{$passeurs[$sPas]}' ,souscode ='{$sc}' WHERE event_id='{$tabPasses['event_id']}'
a47ee66:stats2/setMAJBut.php:91:			mysqli_query($conn,"UPDATE TableEvenement0 SET code=15 WHERE event_id='{$tabPasses['event_id']}'
a47ee66:stats2/setMAJBut.php:98:		$retour = mysqli_query($conn,"INSERT INTO TableEvenement0 (match_event_id,equipe_event_id,joueur_event_ref,code, souscode,chrono,noSequence) 
a47ee66:stats2/setMAJBut.php:104:		mysqli_query($conn,"UPDATE TableEvenement0 SET  code ='15' WHERE match_event_id='{$butMAJ->matchId}'
a47ee66:stats2/setMAJBut.php:107://				mysqli_query($conn,"DELETE FROM TableEvenement0 WHERE match_event_id='{$butMAJ->matchId}'
a47ee66:stats2/setMAJClip.php:55://        mysqli_query($conn,"UPDATE TableEvenement0 SET joueur_event_ref='{$butMAJ->marqueurId}' ,souscode ='{$sc}' WHERE match_event_id='{$butMAJ->matchId}'
a47ee66:stats2/setMAJFus.php:17:												FROM TableEvenement0 
a47ee66:stats2/setMAJFus.php:27:	$ajouteFus = mysqli_query($conn, "INSERT INTO TableEvenement0 (`match_event_id`, `equipe_event_id`, `joueur_event_ref`, `code`, `souscode`, `chrono`, `noSequence`) 
a47ee66:stats2/setMAJFus.php:44:	mysqli_query($conn, "UPDATE TableEvenement0 SET joueur_event_ref='{$fusMAJ->marqueurId}', souscode = '{$fusMAJ}' -> reussiManque WHERE match_event_id='{$fusMAJ->matchId}'
a47ee66:stats2/setMAJPun.php:17:												FROM TableEvenement0 
a47ee66:stats2/setMAJPun.php:28:	$ajouteBut =mysqli_query($conn,"INSERT INTO TableEvenement0 (`match_event_id`, `equipe_event_id`, `joueur_event_ref`, `code`, `souscode`, `chrono`, `noSequence`) 
a47ee66:stats2/setMAJPun.php:35:	mysqli_query($conn,"UPDATE TableEvenement0 SET joueur_event_ref='{$punMAJ->joueurId}',souscode='{$punMAJ->motifId}' WHERE match_event_id='{$punMAJ->matchId}'
a47ee66:stats2/setMAJPun.php:40:				mysqli_query($conn,"DELETE FROM TableEvenement0 WHERE match_event_id='{$punMAJ->matchId}'
a47ee66:stats2/setMatchAVenir.php:6:$tableEvent = 'TableEvenement0';
a47ee66:stats2/sommaire2JSON.php:64:	//		NB: Les clips remplacent les évèenements de TableEvenement0.
a47ee66:stats2/sommaire2JSON.php:131:	TableEvenement0.event_id,
a47ee66:stats2/sommaire2JSON.php:132:	TableEvenement0.souscode,
a47ee66:stats2/sommaire2JSON.php:133:	TableEvenement0.chrono as mChrono,
a47ee66:stats2/sommaire2JSON.php:134:	TableEvenement0.joueur_event_ref,
a47ee66:stats2/sommaire2JSON.php:135:	TableEvenement0.noSequence,
a47ee66:stats2/sommaire2JSON.php:149:	TableEvenement0
a47ee66:stats2/sommaire2JSON.php:151:	TableMatch ON (TableMatch.matchIdRef = TableEvenement0.match_event_id)
a47ee66:stats2/sommaire2JSON.php:153:	TableJoueur ON (TableEvenement0.joueur_event_ref = TableJoueur.joueur_id)
a47ee66:stats2/sommaire2JSON.php:155:	TableEquipe ON (TableEquipe.equipe_id = TableEvenement0.equipe_event_id)
a47ee66:stats2/sommaire2JSON.php:157:	Video ON (Video.reference = TableEvenement0.event_id)
a47ee66:stats2/sommaire2JSON.php:161:	   		TableEvenement0.joueur_event_ref,
a47ee66:stats2/sommaire2JSON.php:162:	TableEvenement0.noSequence,
a47ee66:stats2/sommaire2JSON.php:163:			TableEvenement0.chrono,
a47ee66:stats2/sommaire2JSON.php:164:			TableEvenement0.event_id as premier_passeur,
a47ee66:stats2/sommaire2JSON.php:171:			TableEvenement0
a47ee66:stats2/sommaire2JSON.php:172:		INNER JOIN TableJoueur ON (TableEvenement0.joueur_event_ref = TableJoueur.joueur_id)
a47ee66:stats2/sommaire2JSON.php:173:		INNER JOIN TableMatch ON (TableMatch.matchIdRef = TableEvenement0.match_event_id)
a47ee66:stats2/sommaire2JSON.php:182:				TableEvenement0
a47ee66:stats2/sommaire2JSON.php:183:               	INNER JOIN TableJoueur ON (TableEvenement0.joueur_event_ref = TableJoueur.joueur_id)
a47ee66:stats2/sommaire2JSON.php:184:               	INNER JOIN TableMatch ON (TableMatch.matchIdRef = TableEvenement0.match_event_id)    
a47ee66:stats2/sommaire2JSON.php:187:                 	FROM TableEvenement0 
a47ee66:stats2/sommaire2JSON.php:188:        			INNER JOIN TableMatch ON (TableMatch.matchIdRef = TableEvenement0.match_event_id)  
a47ee66:stats2/sommaire2JSON.php:189:        		 	WHERE TableEvenement0.code = 1
a47ee66:stats2/sommaire2JSON.php:194:                (Passeur2.chrono = TableEvenement0.chrono)
a47ee66:stats2/sommaire2JSON.php:198:			TableEvenement0.code = 1
a47ee66:stats2/sommaire2JSON.php:199:			AND match_id = '{$matchPourVideos}' AND ((TableEvenement0.event_id <> Passeur2.event_id) OR Passeur2.event_id IS NULL )
a47ee66:stats2/sommaire2JSON.php:200:    ) AS Passeur1 ON (Passeur1.chrono = TableEvenement0.chrono) 
a47ee66:stats2/sommaire2JSON.php:203:		AND (TableEvenement0.code = 0)
a47ee66:stats2/sommaire2JSON.php:205:	ORDER BY TableEvenement0.chrono , angleOk DESC";
a47ee66:stats2/sommaire2JSON.php:215: FROM TableEvenement0
a47ee66:stats2/sommaire2JSON.php:217:    ON (TableEvenement0.joueur_event_ref = TableJoueur.joueur_id)
a47ee66:stats2/sommaire2JSON.php:307:        sommaire2JsonLog('aucun but dans le JSON alors que TableEvenement0 contient ' . $nbButsBruts . ' buts pour match_event_id=' . $matchID);
a47ee66:stats2/sommaire2JSON.php:317:"SELECT TableEvenement0.*, TableJoueur.NomJoueur, TableEquipe.nom_equipe 
a47ee66:stats2/sommaire2JSON.php:318: FROM TableEvenement0
a47ee66:stats2/sommaire2JSON.php:320: 	ON (TableJoueur.joueur_id=TableEvenement0.joueur_event_ref)
a47ee66:stats2/sommaire2JSON.php:322: 	ON (TableEquipe.equipe_id=TableEvenement0.equipe_event_id)
a47ee66:stats2/sommaire2JSON.php:428:$resultPeriode = mysqli_query($conn,"SELECT * FROM TableEvenement0 WHERE match_event_id = '{$matchID}' AND code = 11 ORDER BY souscode ASC")
a47ee66:stats2/sommaire2JSON.php:469:$rFus = mysqli_query($conn,"SELECT TableEvenement0.*, Video.*, TableJoueur.*,TableEquipe.* FROM TableEvenement0 
a47ee66:stats2/sommaire2JSON.php:471:											ON (TableEvenement0.joueur_event_ref=TableJoueur.joueur_id)
a47ee66:stats2/sommaire2JSON.php:473:											ON (TableEvenement0.equipe_event_id=TableEquipe.equipe_id)
a47ee66:stats2/sommaire2JSON.php:475:											Video ON (Video.reference = TableEvenement0.event_id)
a47ee66:stats2/sommaire2JSON.php:476:										WHERE match_event_id = '{$matchID}' AND code = 2 ORDER BY TableEvenement0.chrono")
a47ee66:stats2/stats2JSON.php:13:$tableEvent = 'TableEvenement0';
a47ee66:stats2/stats2JSON.php:70:$resultEvent = mysqli_query($conn,"SELECT * FROM TableEvenement0 WHERE equipe_event_id = '$equipeID' AND code <9 AND match_event_id = '$matchId'")
a47ee66:stats2/stats2JSON.php:71:or die(mysqli_error($conn)."SELECT * FROM TableEvenement0 WHERE equipe_event_id = '$equipeID' AND code <9 AND match_event_id = '$matchId'");  
a47ee66:stats2/statsJoueur2JSON.php:13:$tableEvent = 'TableEvenement0';
a47ee66:stats2/statsJoueur2JSON.php:70:		SELECT count(*) as PJ, TableEvenement0.match_event_id, Min(TableEvenement0.equipe_event_id) as eq
a47ee66:stats2/statsJoueur2JSON.php:71:		FROM TableEvenement0 
a47ee66:stats2/statsJoueur2JSON.php:72:		where TableEvenement0.code = 3 and TableEvenement0.joueur_event_ref='$joueurId'
a47ee66:stats2/statsJoueur2JSON.php:73:		GROUP by TableEvenement0.match_event_id
a47ee66:stats2/statsJoueur2JSON.php:78:		SELECT count(*) as B, TableEvenement0.match_event_id, Min(TableEvenement0.equipe_event_id) as eq
a47ee66:stats2/statsJoueur2JSON.php:79:		FROM TableEvenement0 
a47ee66:stats2/statsJoueur2JSON.php:80:		where TableEvenement0.code = 0 and TableEvenement0.joueur_event_ref='$joueurId'
a47ee66:stats2/statsJoueur2JSON.php:81:		GROUP by TableEvenement0.match_event_id
a47ee66:stats2/statsJoueur2JSON.php:85:		SELECT count(*) as P, TableEvenement0.match_event_id, Min(TableEvenement0.equipe_event_id) as eq
a47ee66:stats2/statsJoueur2JSON.php:86:		FROM TableEvenement0 
a47ee66:stats2/statsJoueur2JSON.php:87:		where TableEvenement0.code = 1 and TableEvenement0.joueur_event_ref='$joueurId'
a47ee66:stats2/statsJoueur2JSON.php:88:		GROUP by TableEvenement0.match_event_id
a47ee66:stats2/statsJoueur2JSON.php:92:		SELECT count(*) as Pun, TableEvenement0.match_event_id, Min(TableEvenement0.equipe_event_id) as eq
a47ee66:stats2/statsJoueur2JSON.php:93:		FROM TableEvenement0 
a47ee66:stats2/statsJoueur2JSON.php:94:		where TableEvenement0.code = 4 and TableEvenement0.joueur_event_ref='$joueurId'
a47ee66:stats2/statsJoueur2JSON.php:95:		GROUP by TableEvenement0.match_event_id
a47ee66:stats2/statsJoueur2JSON.php:210:	$reqMatchs="SELECT TableMatch.*, TableEvenement0.*, TableEquipe.* 
a47ee66:stats2/statsJoueur2JSON.php:211:		 		FROM TableEvenement0
a47ee66:stats2/statsJoueur2JSON.php:213:		 			ON (TableMatch.matchIdRef=TableEvenement0.match_event_id)
a47ee66:stats2/statsJoueur2JSON.php:215:		 			ON (TableEvenement0.equipe_event_id=TableEquipe.equipe_id)
a47ee66:stats2/statsequipes.php:22:$tableEvent = 'TableEvenement0';
a47ee66:stats2/statsequipes.php:116:$resultEvent = mysql_query("SELECT * FROM TableEvenement0 WHERE equipe_event_id = '$equipeID'")
a47ee66:stats2/statsequipes.php:235:$resultEvent = mysql_query("SELECT * FROM TableEvenement0 WHERE match_event_id = '{$matchID}' GROUP BY equipe_event_id")
a47ee66:stats2/statsequipes.php:258:$resultEvent = mysql_query("SELECT * FROM TableEvenement0 WHERE match_event_id = '{$matchID}' AND equipe_event_id= '{$Ieq}' AND code = '0'")
a47ee66:stats2/statsequipes.php:264:				$sql_passeurs = mysql_query("SELECT joueur_event_ref FROM TableEvenement0 WHERE match_event_id = '{$matchID}' AND equipe_event_id= '{$Ieq}' AND chrono = '{$rangeeEv['chrono']}' AND code = '1'")
a47ee66:stats2/statsequipes.php:280:$resultEvent = mysql_query("SELECT * FROM TableEvenement0 WHERE match_event_id = '{$matchID}' AND equipe_event_id= '{$Ieq}'")
a47ee66:stats2/unitesSpeciales2JSON.php:13:$tableEvent = 'TableEvenement0';
a47ee66:stats2/unitesSpeciales2JSON.php:74://$resultEvent = mysql_query("SELECT TableEvenement0.*, TableJoueur.NomJoueur, TableJoueur.NumeroJoueur  FROM TableEvenement0 JOIN TableJoueur ON (TableEvenement0.joueur_event_ref=TableJoueur.joueur_id) WHERE equipe_event_id = '{$getEquipe}' AND match_event_id = '{$lesMatchs[$Im]}'")
a47ee66:stats2/unitesSpeciales2JSON.php:99:$rMatchs = mysqli_query($conn,"SELECT TableMatch.*, TableEvenement0.equipe_event_id ,TableEvenement0.code, TableEvenement0.souscode
a47ee66:stats2/unitesSpeciales2JSON.php:101:							JOIN TableEvenement0 
a47ee66:stats2/unitesSpeciales2JSON.php:102:								ON (TableMatch.matchIdRef=TableEvenement0.match_event_id) 
a47ee66:stats2/unitesSpeciales2JSON.php:105:							AND (TableEvenement0.code='4' OR (TableEvenement0.code=0 AND TableEvenement0.souscode>=40 AND TableEvenement0.souscode<60))")
a47ee66:stats2/user2Ligue.php:13:$tableEvent = 'TableEvenement0';
a47ee66:stats2/user2ligueetplus.php:13:$tableEvent = 'TableEvenement0';
a47ee66:statsJoueur2JSON_old.php:13:$tableEvent = 'TableEvenement0';
a47ee66:statsJoueur2JSON_old.php:145:		$rEquipe = mysql_query("SELECT equipe_event_id FROM TableEvenement0 where joueur_event_ref ='$joueurId' 
a47ee66:statsJoueur2JSON_old.php:173:			$rEvent = mysql_query("SELECT * FROM TableEvenement0 WHERE joueur_event_ref ='$joueurId' 
a47ee66:syncMatchs.php:6:$tableEvent = 'TableEvenement0';
a47ee66:syncMatchs.php:33:$retour = mysql_query("INSERT INTO {$tableEvent} (joueur_event_ref, equipe_event_id, code, chrono,souscode, match_event_id) 
a47ee66:syncMatchs.php:35://	mysql_query("INSERT INTO {$tableEvent} (joueur_event_ref, equipe_event_id, code, chrono, match_event_id) 
a47ee66:syncTransactions.php:13:$tableEvent = 'TableEvenement0';
a47ee66:syncTransactions.php:62://	mysql_query("INSERT INTO {$tableEvent} (joueur_event_ref, equipe_event_id, code, chrono, match_event_id) 
a47ee66:syncboard/scriptsSB/dechargeVideos.php:17:$tableEvent = 'TableEvenement0';
a47ee66:syncboard/scriptsSB/getCommandes.php:17:$tableEvent = 'TableEvenement0';
a47ee66:syncboard/scriptsSB/infoMatch2SB.php:12:$tableEvent = 'TableEvenement0';
a47ee66:syncboard/scriptsSB/infoMatch2SB.php:127:								FROM TableEvenement0 
a47ee66:syncboard/scriptsSB/punitions2SB.php:17:$tableEvent = 'TableEvenement0';
a47ee66:syncboard/scriptsSB/syncEquipesSB.php:13:$tableEvent = 'TableEvenement0';
a47ee66:syncboard/scriptsSB/syncJoueursSB.php:13:$tableEvent = 'TableEvenement0';
a47ee66:syncboard/scriptsSB/syncMatchsSB.php:6:$tableEvent = 'TableEvenement0';
a47ee66:syncboard/scriptsSB/syncMatchsSB.php:66:$qRef="SELECT event_id FROM {$tableEvent} WHERE 1 ORDER BY event_id DESC LIMIT 0,1";
a47ee66:syncboard/scriptsSB/syncMatchsSB.php:84:				$qDel = "DELETE FROM {$tableEvent} WHERE chrono='{$leMatch[$IJ]['but']['chrono']}' AND match_event_id='{$leMatch[$IJ]['but']['match_id']}'";
a47ee66:syncboard/scriptsSB/syncMatchsSB.php:89:				$qInsM = "INSERT INTO {$tableEvent} (match_event_id, equipe_event_id,joueur_event_ref,chrono,souscode,code) VALUES ('{$leMatch[$IJ]['but']['match_id']}','{$leMatch[$IJ]['but']['eqId']}','{$leMatch[$IJ]['but']['m']}','{$leMatch[$IJ]['but']['chrono']}','{$leMatch[$IJ]['but']['sc']}',0)";
a47ee66:syncboard/scriptsSB/syncMatchsSB.php:90:				$qInsP1 = "INSERT INTO {$tableEvent} (match_event_id, equipe_event_id,joueur_event_ref,chrono,souscode,code) VALUES ('{$leMatch[$IJ]['but']['match_id']}','{$leMatch[$IJ]['but']['eqId']}','{$leMatch[$IJ]['but']['p1']}','{$leMatch[$IJ]['but']['chrono']}','{$leMatch[$IJ]['but']['sc']}',1)";
a47ee66:syncboard/scriptsSB/syncMatchsSB.php:91:				$qInsP2 = "INSERT INTO {$tableEvent} (match_event_id, equipe_event_id,joueur_event_ref,chrono,souscode,code) VALUES ('{$leMatch[$IJ]['but']['match_id']}','{$leMatch[$IJ]['but']['eqId']}','{$leMatch[$IJ]['but']['p2']}','{$leMatch[$IJ]['but']['chrono']}','{$leMatch[$IJ]['but']['sc']}',1)";
a47ee66:syncboard/scriptsSB/syncMatchsSB.php:102:		$qSelButs = "SELECT * FROM {$tableEvent} WHERE match_event_id='{$leMatch[$IJ]['but']['match_id']}' AND code=0 AND equipe_event_id='{$leMatch[$IJ]['but']['eqId']}'";
a47ee66:syncboard/scriptsSB/syncMatchsSB.php:127:				$qDel = "DELETE FROM {$tableEvent} WHERE chrono='{$leMatch[$IJ]['punition']['chrono']}' AND match_event_id='{$leMatch[$IJ]['punition']['match_id']}'";
a47ee66:syncboard/scriptsSB/syncMatchsSB.php:131:				$qInsM = "INSERT INTO {$tableEvent} (match_event_id, equipe_event_id,joueur_event_ref,chrono,souscode,code) VALUES ('{$leMatch[$IJ]['punition']['match_id']}','{$leMatch[$IJ]['punition']['eqId']}','{$leMatch[$IJ]['punition']['joueur']}','{$leMatch[$IJ]['punition']['chrono']}','{$leMatch[$IJ]['punition']['sc']}',4)";
a47ee66:syncboard/scriptsSB/syncMatchsSB.php:165:				$qDel = "DELETE FROM {$tableEvent} WHERE chrono='{$leMatch[$IJ]['fusillade']['chrono']}' AND match_event_id='{$leMatch[$IJ]['fusillade']['match_id']}'";
a47ee66:syncboard/scriptsSB/syncMatchsSB.php:169:				$qInsM = "INSERT INTO {$tableEvent} (match_event_id, equipe_event_id,joueur_event_ref,chrono,souscode,code) VALUES ('{$leMatch[$IJ]['fusillade']['match_id']}','{$leMatch[$IJ]['fusillade']['eqId']}','{$leMatch[$IJ]['fusillade']['joueur']}','{$leMatch[$IJ]['fusillade']['chrono']}','{$leMatch[$IJ]['fusillade']['sc']}',2)";
a47ee66:syncboard/scriptsSB/syncMatchsSB.php:187:				$qDel = "DELETE FROM {$tableEvent} WHERE chrono='{$leMatch[$IJ]['periode']['chrono']}' AND match_event_id='{$leMatch[$IJ]['periode']['match_id']}'";
a47ee66:syncboard/scriptsSB/syncMatchsSB.php:191:				$qInsM = "INSERT INTO {$tableEvent} (match_event_id, equipe_event_id,joueur_event_ref,chrono,souscode,code) VALUES ('{$leMatch[$IJ]['periode']['match_id']}',0,0,'{$leMatch[$IJ]['periode']['chrono']}','{$leMatch[$IJ]['periode']['sc']}',11)";
a47ee66:syncboard/scriptsSB/syncMatchsSB.php:208:			//	$qDel = "DELETE FROM {$tableEvent} WHERE chrono=$leMatch[$IJ]['debutMatch']['chrono'] AND match_event_id='{$leMatch[$IJ]['debutMatch']['match_id']}'";
a47ee66:syncboard/scriptsSB/syncMatchsSB.php:214:				$qInsGDom = "INSERT INTO {$tableEvent} (match_event_id, equipe_event_id,joueur_event_ref,chrono,souscode,code) VALUES ('{$leMatch[$IJ]['debutMatch']['match_id']}','{$leMatch[$IJ]['debutMatch']['eqDom']}','{$leMatch[$IJ]['debutMatch']['gDom']}','{$leMatch[$IJ]['debutMatch']['chrono']}',5,3)";
a47ee66:syncboard/scriptsSB/syncMatchsSB.php:215:				$qInsGVis = "INSERT INTO {$tableEvent} (match_event_id, equipe_event_id,joueur_event_ref,chrono,souscode,code) VALUES ('{$leMatch[$IJ]['debutMatch']['match_id']}','{$leMatch[$IJ]['debutMatch']['eqVis']}','{$leMatch[$IJ]['debutMatch']['gVis']}','{$leMatch[$IJ]['debutMatch']['chrono']}',5,3)";
a47ee66:syncboard/scriptsSB/syncMatchsSB.php:216:				$qInsDM = "INSERT INTO {$tableEvent} (match_event_id, equipe_event_id,joueur_event_ref,chrono,souscode,code) VALUES ('{$leMatch[$IJ]['debutMatch']['match_id']}'," . $code1010 . " ,'{$leMatch[$IJ]['debutMatch']['ligueId']}','{$leMatch[$IJ]['debutMatch']['chrono']}',0,10)";
a47ee66:syncboard/scriptsSB/syncMatchsSB.php:225:					$qAlDom = "INSERT INTO {$tableEvent} (match_event_id, equipe_event_id,joueur_event_ref,chrono,souscode,code) VALUES ('{$leMatch[$IJ]['debutMatch']['match_id']}','{$leMatch[$IJ]['debutMatch']['eqDom']}','{$leMatch[$IJ]['debutMatch']['alDom'][$cDom]}','{$leMatch[$IJ]['debutMatch']['chrono']}',0,3)";
a47ee66:syncboard/scriptsSB/syncMatchsSB.php:230:					$qAlVis = "INSERT INTO {$tableEvent} (match_event_id, equipe_event_id,joueur_event_ref,chrono,souscode,code) VALUES ('{$leMatch[$IJ]['debutMatch']['match_id']}','{$leMatch[$IJ]['debutMatch']['eqVis']}','{$leMatch[$IJ]['debutMatch']['alVis'][$cVis]}','{$leMatch[$IJ]['debutMatch']['chrono']}',0,3)";
a47ee66:syncboard/scriptsSB/syncMatchsSB.php:235:					$qAlDef = "INSERT INTO {$tableEvent} (match_event_id, equipe_event_id,joueur_event_ref,chrono,souscode,code) VALUES ('{$leMatch[$IJ]['debutMatch']['match_id']}','{$leMatch[$IJ]['debutMatch']['alDef'][$cDef]['eq']}','{$leMatch[$IJ]['debutMatch']['alDef'][$cDef]['joueur']}','{$leMatch[$IJ]['debutMatch']['chrono']}',0,3)";
a47ee66:syncboard/scriptsSB/syncMatchsSB.php:259:				$qInsFM = "INSERT INTO {$tableEvent} (match_event_id, equipe_event_id,joueur_event_ref,chrono,souscode,code) VALUES ('{$leMatch[$IJ]['finMatch']['match_id']}',
a47ee66:syncboard/scriptsSB/syncMatchsSB.php:313:$qFin="SELECT * FROM {$tableEvent} WHERE event_id>{$vRef[0]} ORDER BY event_id DESC";
a47ee66:syncboard/scriptsSB/syncMatchsSB.php:318:	$qCheck="SELECT * FROM {$tableEvent} WHERE event_id<>{$vFin['event_id']}
a47ee66:syncboard/scriptsSB/syncMatchsSB.php:335:		$qDel2 = "DELETE FROM {$tableEvent} WHERE event_id={$vCheck['event_id']} ";
a47ee66:syncboard/scriptsSB/syncTempsCam.php:36:$qMatch = "SELECT chrono,TableMatch.matchIdRef,TableMatch.eq_dom,TableMatch.eq_vis,TableMatch.ligueRef,TableMatch.match_id,TableMatch.arenaId,TableMatch.date FROM TableEvenement0 
a47ee66:syncboard/scriptsSB/syncTempsCam.php:38:				ON (TableEvenement0.match_event_id=TableMatch.matchIdRef)
a47ee66:syncboard/scriptsSB/syncTempsCam.php:43:			WHERE TableEvenement0.chrono>$rrs2 
a47ee66:syncboard/scriptsSB/syncTempsCam.php:44:				AND TableEvenement0.code=0 
a47ee66:syncboard/scriptsSB/syncTempsCam.php:156:					$qChron = "SELECT event_id,chrono,match_event_id,TableMatch.match_id,TableMatch.ligueRef,TableMatch.eq_dom,TableMatch.eq_vis FROM TableEvenement0 
a47ee66:syncboard/scriptsSB/syncTempsCam.php:158:								ON (TableEvenement0.match_event_id=TableMatch.matchIdRef)
a47ee66:syncboard/scriptsSB/syncTempsCam.php:160:							WHERE TableEvenement0.chrono>$rrs2 
a47ee66:syncboard/scriptsSB/syncTempsCam.php:161:								AND TableEvenement0.code=0 
a47ee66:syncboard/scriptsSB/syncTempsCam.php:162:								AND match_event_id='{$matchOK[$IM]}' ORDER BY TableEvenement0.chrono ASC LIMIT 0,20";
a47ee66:syncscript/ParMatchSyncTempsCam.php:39:					FROM `TableEvenement0` 
a47ee66:syncscript/ParMatchSyncTempsCam.php:41:					 ON (TableEvenement0.match_event_id=TableMatch.matchIdRef) 
a47ee66:syncscript/ParMatchSyncTempsCam.php:43:					`code`=0 ORDER BY TableEvenement0.chrono ASC ";
a47ee66:syncscript/dechargeMatchs_2.php:38:$qRef = "SELECT event_id FROM TableEvenement0 WHERE 1 ORDER BY event_id DESC LIMIT 0,1";
a47ee66:syncscript/dechargeMatchs_2.php:97:				$qDel = "DELETE FROM TableEvenement0 WHERE chrono='{$evenement['chrono']}' AND match_event_id='{$evenement['match_id']}'";
a47ee66:syncscript/dechargeMatchs_2.php:105:				$qSelButs = "SELECT * FROM TableEvenement0 WHERE match_event_id='{$evenement['match_id']}' AND code=0  AND noSequence={$evenement['db_id']}";
a47ee66:syncscript/dechargeMatchs_2.php:111:					mysqli_query($conn,"UPDATE TableEvenement0
a47ee66:syncscript/dechargeMatchs_2.php:120:					$qSelPasses = "SELECT * FROM TableEvenement0 WHERE match_event_id='{$evenement['match_id']}' AND code=1 AND chrono='{$chronoBut}'";
a47ee66:syncscript/dechargeMatchs_2.php:121:					mysqli_query($conn,"UPDATE TableEvenement0 SET match_event_id='{$evenement['match_id']}', equipe_event_id='{$evenement['eqId']}' ,joueur_event_ref='{$evenement['m']}', code=1 , souscode='{$evenement['sc']}'  WHERE event_id={$evenement['eventId']}") or die(mysqli_error($conn)." sur erreur update passe");	
a47ee66:syncscript/dechargeMatchs_2.php:148:					$qInsM = "INSERT INTO TableEvenement0 (match_event_id, equipe_event_id,joueur_event_ref,chrono,souscode,code,noSequence) VALUES ('{$evenement['match_id']}','{$evenement['eqId']}','{$evenement['m']}','{$evenement['chrono']}','{$evenement['sc']}',0,'{$noseq}')";
a47ee66:syncscript/dechargeMatchs_2.php:149:					$qInsP1 = "INSERT INTO TableEvenement0 (match_event_id, equipe_event_id,joueur_event_ref,chrono,souscode,code,noSequence) VALUES ('{$evenement['match_id']}','{$evenement['eqId']}','{$evenement['p1']}','{$evenement['chrono']}','{$evenement['sc']}',1,'{$noseq}')";
a47ee66:syncscript/dechargeMatchs_2.php:150:					$qInsP2 = "INSERT INTO TableEvenement0 (match_event_id, equipe_event_id,joueur_event_ref,chrono,souscode,code,noSequence) VALUES ('{$evenement['match_id']}','{$evenement['eqId']}','{$evenement['p2']}','{$evenement['chrono']}','{$evenement['sc']}',1,'{$noseq}')";
a47ee66:syncscript/dechargeMatchs_2.php:184:		$qSelButs = "SELECT * FROM TableEvenement0 WHERE match_event_id='{$evenement['match_id']}' AND code=0 AND equipe_event_id='{$evenement['eqId']}'";
a47ee66:syncscript/dechargeMatchs_2.php:218:				$qDel = "DELETE FROM TableEvenement0 WHERE chrono='{$evenement['chrono']}' AND match_event_id='{$evenement['match_id']}'";
a47ee66:syncscript/dechargeMatchs_2.php:223:				$qSelPun = "SELECT event_id FROM TableEvenement0 WHERE match_event_id='{$evenement['match_id']}' AND code=4 AND noSequence={$evenement['noseq']}";
a47ee66:syncscript/dechargeMatchs_2.php:232:				$qInsM = "INSERT INTO TableEvenement0 (match_event_id, equipe_event_id,joueur_event_ref,chrono,souscode,code,noSequence) VALUES ('{$evenement['match_id']}','{$evenement['eqId']}','{$evenement['joueur']}','{$evenement['chrono']}','{$evenement['sc']}',4,'{$noseq}')";
a47ee66:syncscript/dechargeMatchs_2.php:377:				$qDel = "DELETE FROM TableEvenement0 WHERE chrono='{$evenement['chrono']}' AND match_event_id='{$evenement['match_id']}'";
a47ee66:syncscript/dechargeMatchs_2.php:382:				$qSelButs = "SELECT * FROM TableEvenement0 WHERE match_event_id='{$evenement['match_id']}' AND code=70 AND equipe_event_id='{$evenement['eqId']}' AND noSequence={$evenement['noseq']}";
a47ee66:syncscript/dechargeMatchs_2.php:390:					$qInsM = "INSERT INTO TableEvenement0 (match_event_id, equipe_event_id,joueur_event_ref,chrono,souscode,code,noSequence) VALUES ('{$evenement['match_id']}','{$evenement['eqId']}','{$evenement['joueur']}','{$evenement['chrono']}','{$evenement['sc']}',70,'{$noseq}')";
a47ee66:syncscript/dechargeMatchs_2.php:401:		$qSelButs = "SELECT SUM(souscode) AS score  FROM TableEvenement0 WHERE match_event_id='{$evenement['match_id']}' AND code=70 AND equipe_event_id='{$evenement['eqId']}'";
a47ee66:syncscript/dechargeMatchs_2.php:436:				$qDel = "DELETE FROM TableEvenement0 WHERE chrono='{$evenement['chrono']}' AND match_event_id='{$evenement['match_id']}'";
a47ee66:syncscript/dechargeMatchs_2.php:441:				$qInsM = "INSERT INTO TableEvenement0 (match_event_id, equipe_event_id,joueur_event_ref,chrono,souscode,code) VALUES ('{$evenement['match_id']}','{$evenement['eqId']}','{$evenement['joueur']}','{$evenement['chrono']}','{$evenement['sc']}',2)";
a47ee66:syncscript/dechargeMatchs_2.php:460:			mysqli_query($conn,"UPDATE TableEvenement0 SET code=15 WHERE event_id ={$evenement['eventId']}") or die(mysqli_error($conn)." sur erreur update remove");	
a47ee66:syncscript/dechargeMatchs_2.php:467:				JOIN TableEvenement0
a47ee66:syncscript/dechargeMatchs_2.php:468:				ON (TableMatch.matchIdRef=TableEvenement0.match_event_id)
a47ee66:syncscript/dechargeMatchs_2.php:554:				$qDel = "DELETE FROM TableEvenement0 WHERE chrono='{$evenement['chrono']}' AND match_event_id='{$evenement['match_id']}'";
a47ee66:syncscript/dechargeMatchs_2.php:559:				$qSelPer = "SELECT * FROM TableEvenement0 WHERE event_id='{$evenement['db_id']}' AND match_event_id='{$evenement['match_id']}'";
a47ee66:syncscript/dechargeMatchs_2.php:574:				$qInsM = "INSERT INTO TableEvenement0 (match_event_id, equipe_event_id,joueur_event_ref,chrono,souscode,code) VALUES ('{$evenement['match_id']}',0,0,'{$evenement['chrono']}','{$evenement['sc']}',11)";
a47ee66:syncscript/dechargeMatchs_2.php:611:			//	$qDel = "DELETE FROM TableEvenement0 WHERE chrono=$evenement['chrono'] AND match_event_id='{$evenement['match_id']}'";
a47ee66:syncscript/dechargeMatchs_2.php:616:				$qSelDM= "SELECT * FROM TableEvenement0 WHERE code =10 AND souscode=0 AND match_event_id='{$evenement['match_id']}'";
a47ee66:syncscript/dechargeMatchs_2.php:636:					$qSelDom = "SELECT * FROM TableEvenement0 WHERE match_event_id='{$evenement['match_id']}' AND equipe_event_id='{$evenement['eqDom']}' AND code=3 AND souscode=0 ";
a47ee66:syncscript/dechargeMatchs_2.php:641:					$qSelVis = "SELECT * FROM TableEvenement0 WHERE match_event_id='{$evenement['match_id']}' AND equipe_event_id='{$evenement['eqVis']}' AND code=3 AND souscode=0 ";
a47ee66:syncscript/dechargeMatchs_2.php:646:					$qSelGVis = "SELECT * FROM TableEvenement0 WHERE match_event_id='{$evenement['match_id']}' AND equipe_event_id='{$evenement['eqVis']}' AND code=3 AND souscode=5 ";
a47ee66:syncscript/dechargeMatchs_2.php:651:					$qSelGDom = "SELECT * FROM TableEvenement0 WHERE match_event_id='{$evenement['match_id']}' AND equipe_event_id='{$evenement['eqDom']}' AND code=3 AND souscode=5 ";
a47ee66:syncscript/dechargeMatchs_2.php:667:				$qInsGDom = "INSERT INTO TableEvenement0 (match_event_id, equipe_event_id,joueur_event_ref,chrono,souscode,code) VALUES ('{$evenement['match_id']}','{$evenement['eqDom']}','{$evenement['gDom']}','{$evenement['chrono']}',5,3)";
a47ee66:syncscript/dechargeMatchs_2.php:668:				$qInsGVis = "INSERT INTO TableEvenement0 (match_event_id, equipe_event_id,joueur_event_ref,chrono,souscode,code) VALUES ('{$evenement['match_id']}','{$evenement['eqVis']}','{$evenement['gVis']}','{$evenement['chrono']}',5,3)";
a47ee66:syncscript/dechargeMatchs_2.php:669:				$qInsDM = "INSERT INTO TableEvenement0 (match_event_id, equipe_event_id,joueur_event_ref,chrono,souscode,code) VALUES ('{$evenement['match_id']}'," . $code1010 . " ,'{$evenement['ligueId']}','{$evenement['chrono']}',0,10)";
a47ee66:syncscript/dechargeMatchs_2.php:689:					$qAlDom = "INSERT INTO TableEvenement0 (match_event_id, equipe_event_id,joueur_event_ref,chrono,souscode,code) VALUES ('{$evenement['match_id']}','{$evenement['eqDom']}','{$alDom[$cDom]}','{$evenement['chrono']}',0,3)";
a47ee66:syncscript/dechargeMatchs_2.php:696:					$qAlVis = "INSERT INTO TableEvenement0 (match_event_id, equipe_event_id,joueur_event_ref,chrono,souscode,code) VALUES ('{$evenement['match_id']}','{$evenement['eqVis']}','{$alVis[$cVis]}','{$evenement['chrono']}',0,3)";
a47ee66:syncscript/dechargeMatchs_2.php:702:					$qAlDef = "INSERT INTO TableEvenement0 (match_event_id, equipe_event_id,joueur_event_ref,chrono,souscode,code) VALUES ('{$evenement['match_id']}','{$alDef[$cDef]['eq']}','{$alDef[$cDef]['joueur']}','{$evenement['chrono']}',0,3)";
a47ee66:syncscript/dechargeMatchs_2.php:787:				$qSelFM= "SELECT * FROM TableEvenement0 WHERE code =10 AND souscode=10 AND match_event_id='{$evenement['match_id']}'";
a47ee66:syncscript/dechargeMatchs_2.php:793:				$qInsFM = "INSERT INTO TableEvenement0 (match_event_id, equipe_event_id,joueur_event_ref,chrono,souscode,code) VALUES ('{$evenement['match_id']}',
a47ee66:syncscript/dechargeMatchs_2.php:866:				$qDel = "DELETE FROM TableEvenement0 WHERE chrono='{$evenement['chrono']}' AND match_event_id='{$evenement['match_id']}'";
a47ee66:syncscript/dechargeMatchs_2.php:871:				$qSelPun = "SELECT event_id FROM TableEvenement0 WHERE match_event_id='{$evenement['match_id']}' AND code='{$evenement['code']}' AND noSequence={$noseq}";
a47ee66:syncscript/dechargeMatchs_2.php:880:				$qInsM = "INSERT INTO TableEvenement0 (match_event_id, equipe_event_id,joueur_event_ref,chrono,souscode,code,noSequence) VALUES ('{$evenement['match_id']}','{$evenement['eqId']}','{$evenement['joueur']}','{$evenement['chrono']}','{$evenement['sc']}','{$evenement['code']}','{$noseq}')";
a47ee66:syncscript/dechargeMatchs_2.php:958: $qFin="SELECT * FROM TableEvenement0 WHERE event_id>{$vRef[0]} ORDER BY event_id DESC";
a47ee66:syncscript/dechargeMatchs_2.php:963: $qCheck="SELECT * FROM TableEvenement0 WHERE event_id<>{$vFin['event_id']}
a47ee66:syncscript/dechargeMatchs_2.php:980: $qDel2 = "DELETE FROM TableEvenement0 WHERE event_id={$vCheck['event_id']} ";
a47ee66:syncscript/dechargeTransactions.php:27://	mysql_query("INSERT INTO {$tableEvent} (joueur_event_ref, equipe_event_id, code, chrono, match_event_id) 
a47ee66:syncscript/dechargeTransactions.php:83://	mysql_query("INSERT INTO {$tableEvent} (joueur_event_ref, equipe_event_id, code, chrono, match_event_id) 
a47ee66:syncscript/parRefGetTemps.php:26:$qMatch = "SELECT chrono,TableMatch.matchIdRef,TableMatch.eq_dom,TableMatch.eq_vis,TableMatch.ligueRef,TableMatch.match_id,TableMatch.arenaId,TableMatch.date FROM TableEvenement0 
a47ee66:syncscript/parRefGetTemps.php:28:				ON (TableEvenement0.match_event_id=TableMatch.matchIdRef)
a47ee66:syncscript/parRefGetTemps.php:33:			WHERE TableEvenement0.chrono>$rrs2
a47ee66:syncscript/parRefGetTemps.php:34:			AND  TableEvenement0.chrono<$fss2
a47ee66:syncscript/parRefGetTemps.php:35:				AND TableEvenement0.code=0 
a47ee66:syncscript/parRefGetTemps.php:148:					$qChron = "SELECT event_id,chrono,match_event_id,TableMatch.match_id,TableMatch.ligueRef,TableMatch.eq_dom,TableMatch.eq_vis FROM TableEvenement0 
a47ee66:syncscript/parRefGetTemps.php:150:								ON (TableEvenement0.match_event_id=TableMatch.matchIdRef)
a47ee66:syncscript/parRefGetTemps.php:152:							WHERE TableEvenement0.chrono>$rrs2 
a47ee66:syncscript/parRefGetTemps.php:153:							AND TableEvenement0.chrono<$fss2 
a47ee66:syncscript/parRefGetTemps.php:154:								AND TableEvenement0.code=0 
a47ee66:syncscript/parRefGetTemps.php:155:								AND match_event_id='{$matchOK[$IM]}' ORDER BY TableEvenement0.chrono ASC LIMIT 0,20";
a47ee66:syncscript/photoJoueurUpload.php:6:$tableEvent = 'TableEvenement0';
a47ee66:syncscript/preEnregistreVideo.php:69:						FROM TableEvenement0
a47ee66:syncscript/preEnregistreVideo.php:70:						INNER JOIN TableMatch ON (TableEvenement0.match_event_id = TableMatch.matchIdRef)
a47ee66:syncscript/preEnregistreVideo.php:71:						WHERE TableEvenement0.event_id='".$eventIdDemande."'
a47ee66:syncscript/syncInscription.php:6:$tableEvent = 'TableEvenement0';
a47ee66:syncscript/syncMAV.php:7:$tableEvent = 'TableEvenement0';
a47ee66:syncscript/syncMatchs.php:6:$tableEvent = 'TableEvenement0';
a47ee66:syncscript/syncMatchs.php:29:$retInsEvent = mysqli_query($conn,"INSERT INTO {$tableEvent} (joueur_event_ref, equipe_event_id, code, chrono,souscode, match_event_id) 
a47ee66:syncscript/syncMatchs.php:31://	mysql_query("INSERT INTO {$tableEvent} (joueur_event_ref, equipe_event_id, code, chrono, match_event_id) 
a47ee66:syncscript/syncMatchs2.php:5:$tableEvent = 'TableEvenement0';
a47ee66:syncscript/syncMatchs2.php:56:$qRef="SELECT event_id FROM {$tableEvent} WHERE 1 ORDER BY event_id DESC LIMIT 0,1";
a47ee66:syncscript/syncMatchs2.php:71:				$qDel = "DELETE FROM {$tableEvent} WHERE chrono='{$leMatch[$IJ]['but']['chrono']}' AND match_event_id='{$leMatch[$IJ]['but']['match_id']}'";
a47ee66:syncscript/syncMatchs2.php:76:				$qInsM = "INSERT INTO {$tableEvent} (match_event_id, equipe_event_id,joueur_event_ref,chrono,souscode,code) VALUES ('{$leMatch[$IJ]['but']['match_id']}','{$leMatch[$IJ]['but']['eqId']}','{$leMatch[$IJ]['but']['m']}','{$leMatch[$IJ]['but']['chrono']}','{$leMatch[$IJ]['but']['sc']}',0)";
a47ee66:syncscript/syncMatchs2.php:77:				$qInsP1 = "INSERT INTO {$tableEvent} (match_event_id, equipe_event_id,joueur_event_ref,chrono,souscode,code) VALUES ('{$leMatch[$IJ]['but']['match_id']}','{$leMatch[$IJ]['but']['eqId']}','{$leMatch[$IJ]['but']['p1']}','{$leMatch[$IJ]['but']['chrono']}','{$leMatch[$IJ]['but']['sc']}',1)";
a47ee66:syncscript/syncMatchs2.php:78:				$qInsP2 = "INSERT INTO {$tableEvent} (match_event_id, equipe_event_id,joueur_event_ref,chrono,souscode,code) VALUES ('{$leMatch[$IJ]['but']['match_id']}','{$leMatch[$IJ]['but']['eqId']}','{$leMatch[$IJ]['but']['p2']}','{$leMatch[$IJ]['but']['chrono']}','{$leMatch[$IJ]['but']['sc']}',1)";
a47ee66:syncscript/syncMatchs2.php:101:		$qSelButs = "SELECT * FROM {$tableEvent} WHERE match_event_id='{$leMatch[$IJ]['but']['match_id']}' AND code=0 AND equipe_event_id='{$leMatch[$IJ]['but']['eqId']}'";
a47ee66:syncscript/syncMatchs2.php:126:				$qDel = "DELETE FROM {$tableEvent} WHERE chrono='{$leMatch[$IJ]['punition']['chrono']}' AND match_event_id='{$leMatch[$IJ]['punition']['match_id']}'";
a47ee66:syncscript/syncMatchs2.php:130:				$qInsM = "INSERT INTO {$tableEvent} (match_event_id, equipe_event_id,joueur_event_ref,chrono,souscode,code) VALUES ('{$leMatch[$IJ]['punition']['match_id']}','{$leMatch[$IJ]['punition']['eqId']}','{$leMatch[$IJ]['punition']['joueur']}','{$leMatch[$IJ]['punition']['chrono']}','{$leMatch[$IJ]['punition']['sc']}',4)";
a47ee66:syncscript/syncMatchs2.php:146:				$qDel = "DELETE FROM {$tableEvent} WHERE chrono='{$leMatch[$IJ]['fusillade']['chrono']}' AND match_event_id='{$leMatch[$IJ]['fusillade']['match_id']}'";
a47ee66:syncscript/syncMatchs2.php:150:				$qInsM = "INSERT INTO {$tableEvent} (match_event_id, equipe_event_id,joueur_event_ref,chrono,souscode,code) VALUES ('{$leMatch[$IJ]['fusillade']['match_id']}','{$leMatch[$IJ]['fusillade']['eqId']}','{$leMatch[$IJ]['fusillade']['joueur']}','{$leMatch[$IJ]['fusillade']['chrono']}','{$leMatch[$IJ]['fusillade']['sc']}',2)";
a47ee66:syncscript/syncMatchs2.php:168:				$qDel = "DELETE FROM {$tableEvent} WHERE chrono='{$leMatch[$IJ]['periode']['chrono']}' AND match_event_id='{$leMatch[$IJ]['periode']['match_id']}'";
a47ee66:syncscript/syncMatchs2.php:172:				$qInsM = "INSERT INTO {$tableEvent} (match_event_id, equipe_event_id,joueur_event_ref,chrono,souscode,code) VALUES ('{$leMatch[$IJ]['periode']['match_id']}',0,0,'{$leMatch[$IJ]['periode']['chrono']}','{$leMatch[$IJ]['periode']['sc']}',11)";
a47ee66:syncscript/syncMatchs2.php:189:			//	$qDel = "DELETE FROM {$tableEvent} WHERE chrono=$leMatch[$IJ]['debutMatch']['chrono'] AND match_event_id='{$leMatch[$IJ]['debutMatch']['match_id']}'";
a47ee66:syncscript/syncMatchs2.php:195:				$qInsGDom = "INSERT INTO {$tableEvent} (match_event_id, equipe_event_id,joueur_event_ref,chrono,souscode,code) VALUES ('{$leMatch[$IJ]['debutMatch']['match_id']}','{$leMatch[$IJ]['debutMatch']['eqDom']}','{$leMatch[$IJ]['debutMatch']['gDom']}','{$leMatch[$IJ]['debutMatch']['chrono']}',5,3)";
a47ee66:syncscript/syncMatchs2.php:196:				$qInsGVis = "INSERT INTO {$tableEvent} (match_event_id, equipe_event_id,joueur_event_ref,chrono,souscode,code) VALUES ('{$leMatch[$IJ]['debutMatch']['match_id']}','{$leMatch[$IJ]['debutMatch']['eqVis']}','{$leMatch[$IJ]['debutMatch']['gVis']}','{$leMatch[$IJ]['debutMatch']['chrono']}',5,3)";
a47ee66:syncscript/syncMatchs2.php:197:				$qInsDM = "INSERT INTO {$tableEvent} (match_event_id, equipe_event_id,joueur_event_ref,chrono,souscode,code) VALUES ('{$leMatch[$IJ]['debutMatch']['match_id']}'," . $code1010 . " ,'{$leMatch[$IJ]['debutMatch']['ligueId']}','{$leMatch[$IJ]['debutMatch']['chrono']}',0,10)";
a47ee66:syncscript/syncMatchs2.php:206:					$qAlDom = "INSERT INTO {$tableEvent} (match_event_id, equipe_event_id,joueur_event_ref,chrono,souscode,code) VALUES ('{$leMatch[$IJ]['debutMatch']['match_id']}','{$leMatch[$IJ]['debutMatch']['eqDom']}','{$leMatch[$IJ]['debutMatch']['alDom'][$cDom]}','{$leMatch[$IJ]['debutMatch']['chrono']}',0,3)";
a47ee66:syncscript/syncMatchs2.php:211:					$qAlVis = "INSERT INTO {$tableEvent} (match_event_id, equipe_event_id,joueur_event_ref,chrono,souscode,code) VALUES ('{$leMatch[$IJ]['debutMatch']['match_id']}','{$leMatch[$IJ]['debutMatch']['eqVis']}','{$leMatch[$IJ]['debutMatch']['alVis'][$cVis]}','{$leMatch[$IJ]['debutMatch']['chrono']}',0,3)";
a47ee66:syncscript/syncMatchs2.php:216:					$qAlDef = "INSERT INTO {$tableEvent} (match_event_id, equipe_event_id,joueur_event_ref,chrono,souscode,code) VALUES ('{$leMatch[$IJ]['debutMatch']['match_id']}','{$leMatch[$IJ]['debutMatch']['alDef'][$cDef]['eq']}','{$leMatch[$IJ]['debutMatch']['alDef'][$cDef]['joueur']}','{$leMatch[$IJ]['debutMatch']['chrono']}',0,3)";
a47ee66:syncscript/syncMatchs2.php:240:				$qInsFM = "INSERT INTO {$tableEvent} (match_event_id, equipe_event_id,joueur_event_ref,chrono,souscode,code) VALUES ('{$leMatch[$IJ]['finMatch']['match_id']}',
a47ee66:syncscript/syncMatchs2.php:296:$qFin="SELECT * FROM {$tableEvent} WHERE event_id>{$vRef[0]} ORDER BY event_id DESC";
a47ee66:syncscript/syncMatchs2.php:301:	$qCheck="SELECT * FROM {$tableEvent} WHERE event_id<>{$vFin['event_id']}
a47ee66:syncscript/syncMatchs2.php:318:		$qDel2 = "DELETE FROM {$tableEvent} WHERE event_id={$vCheck['event_id']} ";
a47ee66:syncscript/syncPushTempsCam.1.php:49:    SELECT TableEvenement0.event_id, chrono,TableMatch.matchIdRef,TableMatch.eq_dom,TableMatch.eq_vis,TableMatch.ligueRef,TableMatch.match_id,
a47ee66:syncscript/syncPushTempsCam.1.php:50:		TableMatch.arenaId,TableMatch.date, '0' as 'type', TableEvenement0.equipe_event_Id as scoringEnd , TableEvenement0.code,TableEvenement0.souscode
a47ee66:syncscript/syncPushTempsCam.1.php:51:	FROM TableEvenement0 
a47ee66:syncscript/syncPushTempsCam.1.php:53:				ON (TableEvenement0.match_event_id=TableMatch.matchIdRef)
a47ee66:syncscript/syncPushTempsCam.1.php:55:			WHERE ((TableEvenement0.chrono>$rrs2 
a47ee66:syncscript/syncPushTempsCam.1.php:56:				AND (TableEvenement0.code=0 OR TableEvenement0.code=2 OR TableEvenement0.code=10 OR TableEvenement0.code=11))
a47ee66:syncscript/syncPushTempsCam.2.php:76:                        FROM TableEvenement0
a47ee66:syncscript/syncPushTempsCam.2.php:77:                        INNER JOIN TableMatch ON (TableEvenement0.match_event_id = TableMatch.matchIdRef)
a47ee66:syncscript/syncPushTempsCam.2.php:78:                        WHERE TableEvenement0.event_id='" . $eventId . "' LIMIT 0,1";
a47ee66:syncscript/syncPushTempsCam.2.php:166:    SELECT TableEvenement0.event_id, MAX(chrono) as chrono,MAX(TableMatch.matchIdRef) as matchIdRef,MAX(TableMatch.eq_dom) as eq_dom, MAX(TableMatch.eq_vis) as eq_vis,
a47ee66:syncscript/syncPushTempsCam.2.php:168:    MAX(TableMatch.arenaId) as arenaId,MAX(TableMatch.date) as date, '0' as 'type', TableEvenement0.equipe_event_id as scoringEnd , TableEvenement0.code,TableEvenement0.souscode
a47ee66:syncscript/syncPushTempsCam.2.php:170:    FROM TableEvenement0 
a47ee66:syncscript/syncPushTempsCam.2.php:173:		ON (TableEvenement0.match_event_id=TableMatch.matchIdRef)
a47ee66:syncscript/syncPushTempsCam.2.php:180:	WHERE TableEvenement0.chrono>$rrs2 
a47ee66:syncscript/syncPushTempsCam.php:55:    SELECT chrono,TableMatch.matchIdRef,TableMatch.eq_dom,TableMatch.eq_vis,TableMatch.ligueRef,TableMatch.match_id,TableMatch.arenaId,TableMatch.date FROM TableEvenement0 
a47ee66:syncscript/syncPushTempsCam.php:57:				ON (TableEvenement0.match_event_id=TableMatch.matchIdRef)
a47ee66:syncscript/syncPushTempsCam.php:59:			WHERE ((TableEvenement0.chrono>$rrs2 
a47ee66:syncscript/syncPushTempsCam.php:60:				AND (TableEvenement0.code=0 OR TableEvenement0.code=10))
a47ee66:syncscript/syncPushTempsCam.php:75: /*"SELECT chrono,TableMatch.matchIdRef,TableMatch.eq_dom,TableMatch.eq_vis,TableMatch.ligueRef,TableMatch.match_id,TableMatch.arenaId,TableMatch.date FROM TableEvenement0 
a47ee66:syncscript/syncPushTempsCam.php:77:				ON (TableEvenement0.match_event_id=TableMatch.matchIdRef)
a47ee66:syncscript/syncPushTempsCam.php:79:			WHERE ((TableEvenement0.chrono>$rrs2 
a47ee66:syncscript/syncPushTempsCam.php:80:				AND (TableEvenement0.code=0 OR TableEvenement0.code=10))
a47ee66:syncscript/syncPushTempsCam.php:206:					$qChron = "SELECT event_id,chrono,match_event_id,equipe_event_id, code, souscode, TableMatch.match_id,TableMatch.ligueRef,TableMatch.eq_dom,TableMatch.eq_vis FROM TableEvenement0 
a47ee66:syncscript/syncPushTempsCam.php:208:								ON (TableEvenement0.match_event_id=TableMatch.matchIdRef)
a47ee66:syncscript/syncPushTempsCam.php:210:							WHERE TableEvenement0.chrono>$rrs2 
a47ee66:syncscript/syncPushTempsCam.php:211:								AND (TableEvenement0.code=0 OR TableEvenement0.code=11)
a47ee66:syncscript/syncPushTempsCam.php:212:								AND match_event_id='{$matchOK[$IM]}' ORDER BY TableEvenement0.chrono ASC LIMIT 0,50";
a47ee66:syncscript/syncTempsCam.1.php:35:    SELECT TableEvenement0.event_id, chrono,TableMatch.matchIdRef,TableMatch.eq_dom,TableMatch.eq_vis,TableMatch.ligueRef,TableMatch.match_id,
a47ee66:syncscript/syncTempsCam.1.php:36:		TableMatch.arenaId,TableMatch.date, '0' as 'type', TableEvenement0.equipe_event_Id as scoringEnd , TableEvenement0.code,TableEvenement0.souscode
a47ee66:syncscript/syncTempsCam.1.php:37:	FROM TableEvenement0 
a47ee66:syncscript/syncTempsCam.1.php:39:				ON (TableEvenement0.match_event_id=TableMatch.matchIdRef)
a47ee66:syncscript/syncTempsCam.1.php:44:			WHERE TableEvenement0.chrono>$rrs2 
a47ee66:syncscript/syncTempsCam.1.php:45:				AND (TableEvenement0.code=0 OR TableEvenement0.code=2)
a47ee66:syncscript/syncTempsCam.php:31:    SELECT TableEvenement0.event_id, chrono,TableMatch.matchIdRef,TableMatch.eq_dom,TableMatch.eq_vis,TableMatch.ligueRef,TableMatch.match_id,
a47ee66:syncscript/syncTempsCam.php:32:		TableMatch.arenaId,TableMatch.date, '0' as 'type', TableEvenement0.equipe_event_Id as scoringEnd , TableEvenement0.code,TableEvenement0.souscode
a47ee66:syncscript/syncTempsCam.php:33:	FROM TableEvenement0 
a47ee66:syncscript/syncTempsCam.php:35:				ON (TableEvenement0.match_event_id=TableMatch.matchIdRef)
a47ee66:syncscript/syncTempsCam.php:40:			WHERE TableEvenement0.chrono>$rrs2 
a47ee66:syncscript/syncTempsCam.php:41:				AND TableEvenement0.code=0 
a47ee66:syncscript/syncTransacEquipe.php:6:$tableEvent = 'TableEvenement0';
a47ee66:syncscript/syncTransacEquipe.php:28://	mysql_query("INSERT INTO {$tableEvent} (joueur_event_ref, equipe_event_id, code, chrono, match_event_id) 
a47ee66:syncscript/syncTransactions.php:13:$tableEvent = 'TableEvenement0';
a47ee66:syncscript/syncTransactions.php:51://	mysql_query("INSERT INTO {$tableEvent} (joueur_event_ref, equipe_event_id, code, chrono, match_event_id) 
a47ee66:test/actualiseMatchs.php:13:$tableEvent = 'TableEvenement0';
a47ee66:test/actualiseMatchs.php:260:								FROM TableEvenement0 
a47ee66:test/actualiseMatchs.php:315:									FROM TableEvenement0 
a47ee66:test/actualiseMatchs.php:329:									FROM TableEvenement0 
a47ee66:test/actualiseMatchs.php:352:	// Obtention du code de période pour tableevenement0
a47ee66:test/actualiseMatchs.php:354:								FROM TableEvenement0 
a47ee66:test/actualiseMatchs.php:370:								FROM TableEvenement0 
a47ee66:test/actualiseMatchs.php:380:								FROM TableEvenement0 
a47ee66:test/actualiseMatchs.php:387:								FROM TableEvenement0 
a47ee66:test/actualiseMatchs.php:406:					$resFus= mysql_query("SELECT  * FROM TableEvenement0 
a47ee66:test/gameBooking.php:6:$tableEvent = 'TableEvenement0';
a47ee66:test/sendMessage.php:6:$tableEvent = 'TableEvenement0';
a47ee66:test/sql/publication_sportive_fixture.sql:3:CREATE TABLE TableEvenement0 (event_id INT AUTO_INCREMENT PRIMARY KEY, match_event_id VARCHAR(100),
a47ee66:test/sql/publication_sportive_fixture.sql:12:INSERT INTO TableEvenement0 VALUES (1,'ref',71,101,1796260000001,0,49,1),(2,'ref',71,102,1796260000001,1,49,1),(3,'ref',83,101,1796260000002,4,9,2);
a47ee66:test/sql/publication_sportive_fixture.sql:15:ALTER TABLE TableEvenement0 ADD captureOrigine VARCHAR(30) DEFAULT 'capture-benevole';
a47ee66:test/sql/publication_sportive_fixture.sql:17:ALTER TABLE TableEvenement0 AUTO_INCREMENT=1000;
a47ee66:test/sql/publication_sportive_migration.sql:16:ALTER TABLE TableEvenement0
a47ee66:test/syncTempsCam.php:36:$qMatch = "SELECT chrono,TableMatch.matchIdRef,TableMatch.eq_dom,TableMatch.eq_vis,TableMatch.ligueRef,TableMatch.match_id,TableMatch.arenaId,TableMatch.date FROM TableEvenement0 
a47ee66:test/syncTempsCam.php:38:				ON (TableEvenement0.match_event_id=TableMatch.matchIdRef)
a47ee66:test/syncTempsCam.php:43:			WHERE TableEvenement0.chrono>$rrs2 
a47ee66:test/syncTempsCam.php:44:				AND TableEvenement0.code=0 
a47ee66:test/syncTempsCam.php:156:					$qChron = "SELECT event_id,chrono,match_event_id,TableMatch.match_id,TableMatch.ligueRef,TableMatch.eq_dom,TableMatch.eq_vis FROM TableEvenement0 
a47ee66:test/syncTempsCam.php:158:								ON (TableEvenement0.match_event_id=TableMatch.matchIdRef)
a47ee66:test/syncTempsCam.php:160:							WHERE TableEvenement0.chrono>$rrs2 
a47ee66:test/syncTempsCam.php:161:								AND TableEvenement0.code=0 
a47ee66:test/syncTempsCam.php:162:								AND match_event_id='{$matchOK[$IM]}' ORDER BY TableEvenement0.chrono ASC LIMIT 0,20";
a47ee66:test/tLigues2JSON.php:12:$tableEvent = 'TableEvenement0';
a47ee66:test/tequipe2JSON.php:13:$tableEvent = 'TableEvenement0';
a47ee66:test/tequipe2JSON.php:86://$resultEvent = mysql_query("SELECT * FROM TableEvenement0 WHERE equipe_event_id = '{$getEquipe}' AND match_event_id = '{$lesMatchs[$Im]}'")
a47ee66:test/tequipe2JSON.php:88:$resultEvent = mysql_query("SELECT TableEvenement0.*, TableJoueur.NomJoueur, TableJoueur.NumeroJoueur  FROM TableEvenement0 JOIN TableJoueur ON (TableEvenement0.joueur_event_ref=TableJoueur.joueur_id) WHERE equipe_event_id = '{$getEquipe}' AND match_event_id = '{$lesMatchs[$Im]}'")
a47ee66:test/tgardiens2JSON.php:13:$tableEvent = 'TableEvenement0';
a47ee66:test/tgardiens2JSON.php:172://$resultEvent = mysql_query("SELECT TableEvenement0.*, TableJoueur.NomJoueur, TableJoueur.NumeroJoueur  FROM TableEvenement0 JOIN TableJoueur ON (TableEvenement0.joueur_event_ref=TableJoueur.joueur_id) WHERE equipe_event_id = '{$getEquipe}' AND match_event_id = '{$lesMatchs[$Im]}'")
a47ee66:test/tgardiens2JSON.php:179:$rMatchs = mysql_query("SELECT TableMatch.*, TableEvenement0.joueur_event_ref, TableEvenement0.equipe_event_id FROM {$tableMatch} JOIN TableEvenement0 ON (TableMatch.matchIdRef=TableEvenement0.match_event_id) where TableMatch.ligueRef ='{$ligueId}' and TableMatch.date>='{$premierMatch}'  and TableMatch.date<='{$dernierMatch}' and TableEvenement0.code='3' and TableEvenement0.souscode=5")
a47ee66:test/tjoueursDansLigue2JSON.php:13:$tableEvent = 'TableEvenement0';
a47ee66:test/tjoueursDansLigue2JSON.php:159:$resultEvent = mysql_query("SELECT TableEvenement0.*, TableEquipe.nom_equipe,TableEquipe.ficId, TableEquipe.ligue_equipe_ref, TableJoueur.NomJoueur, TableJoueur.NumeroJoueur,TableJoueur.Ligue   
a47ee66:test/tjoueursDansLigue2JSON.php:161:					JOIN TableEvenement0
a47ee66:test/tjoueursDansLigue2JSON.php:162:						 ON (TableJoueur.joueur_id=TableEvenement0.joueur_event_ref) 
a47ee66:test/unit/matchs_sportifs_fixture.php:25:CREATE TABLE TableEvenement0 (event_id INTEGER PRIMARY KEY, match_event_id TEXT, code INTEGER,
a47ee66:test/unit/matchs_sportifs_fixture.php:38:INSERT INTO TableEvenement0 VALUES
a47ee66:test/unit/publication_sportive_sql_test.php:25:        'avant'=>ligne('TableEvenement0', $id), 'valeurs'=>$valeurs];
a47ee66:test/unit/publication_sportive_sql_test.php:30:$chrono = ligne('TableEvenement0',1)['chrono'];
a47ee66:test/unit/publication_sportive_sql_test.php:36:$retrait = ['cle'=>'retrait','action'=>'retirer_evenement','confirmee'=>true,'eventId'=>2,'avant'=>ligne('TableEvenement0',2)];
a47ee66:test/unit/publication_sportive_sql_test.php:40:verifier(ligne('TableEvenement0',1)['joueur_event_ref']==102,'Buteur corrigé');
a47ee66:test/unit/publication_sportive_sql_test.php:41:verifier(ligne('TableEvenement0',2)['code']==15,'Retrait sans suppression');
a47ee66:test/unit/publication_sportive_sql_test.php:44:$a=ligne('TableEvenement0',$idPasse); $b=ligne('TableEvenement0',1);
a47ee66:test/unit/publication_sportive_sql_test.php:46:verifier(ligne('TableEvenement0',1)['chrono']===$chrono,'Chrono capture conservé');
a47ee66:test/unit/publication_sportive_sql_test.php:48:verifier($bd->query('SELECT COUNT(*) FROM TableEvenement0')->fetch_row()[0]==4,'Une seule assistance');
a47ee66:test/unit/publication_sportive_sql_test.php:51:verifier($bd->query('SELECT COUNT(*) FROM TableEvenement0')->fetch_row()[0]==4,'Pas de doublon au rejeu');
a47ee66:test/unit/publication_sportive_sql_test.php:66:unset($ex['decision']); $ex['avant']=ligne('TableEvenement0',1);
a47ee66:test/unit/publication_sportive_sql_test.php:89:$compte=$bd->query('SELECT COUNT(*) FROM TableEvenement0')->fetch_row()[0];
a47ee66:test/unit/publication_sportive_sql_test.php:92:verifier($bd->query('SELECT COUNT(*) FROM TableEvenement0')->fetch_row()[0]==$compte+1,'Création sans doublon après panne');
a47ee66:test/unit/publication_sportive_sql_test.php:94:$bd->query('UPDATE TableEvenement0 SET joueur_event_ref=101 WHERE event_id=1');
a47ee66:test/unit/publication_sportive_sql_test.php:113:$bd->query('UPDATE TableEvenement0 SET joueur_event_ref=101 WHERE event_id=3');
a47ee66:test/unit/publication_sportive_sql_test.php:115:$retirerBut=['cle'=>'retirer-but','confirmee'=>true,'action'=>'retirer_evenement','eventId'=>1,'avant'=>ligne('TableEvenement0',1)];
a47ee66:test/unit/publication_sportive_sql_test.php:117:$retirerPasse=['cle'=>'retirer-passe','confirmee'=>true,'action'=>'retirer_evenement','eventId'=>$idPasse,'avant'=>ligne('TableEvenement0',$idPasse)];
a47ee66:test/unit/publication_sportive_sql_test.php:121:verifier(ligne('TableEvenement0',1)['chrono']===$chrono,'Capture conservée après retrait');
a47ee66:test/unit/publication_sportive_sql_test.php:148:$bd->query("INSERT INTO TableEvenement0 (event_id,match_event_id,equipe_event_id,joueur_event_ref,chrono,code,souscode,noSequence) VALUES ($reserve,'ref',71,103,1796260002000,0,49,20)");
a47ee66:test/unit/publication_sportive_sql_test.php:150:verifier(ligne('TableEvenement0',$reserve)['publicationSportiveCle']===null,'Capture concurrente préservée');
a47ee66:test/unit/publication_sportive_sql_test.php:151:verifier(ligne('TableEvenement0',1)['captureOrigine']==='capture-benevole','Métadonnée de capture inconnue préservée');
a47ee66:zstats/match.html:2002:							table: "TableEvenement0",
a47ee66:zstats/match.html:2228:					var strTable = "table=TableEvenement0";
a47ee66:zstats/match.html:2236:					var strTable = "table=TableEvenement0";
a47ee66:zstats/resultats.html:892:                      data: jQuery.param({ table : "TableEvenement0", valeur :JSON.stringify(valeur), mode : "creer"}) ,
a47ee66:zstats/resultats.html:915:                      data: jQuery.param({ table : "TableEvenement0", valeur :JSON.stringify(valeur), mode : "creer"}) ,
a47ee66:zstats/resultats.html:939:                      data: jQuery.param({ table : "TableEvenement0", valeur :JSON.stringify(valeur), mode : "creer"}) ,
```

## ddfaf94

659 lignes de références directes ou alias. Recherche sans checkout.

```text
ddfaf94:admin/abonequipeligue.php:6:$tableEvent = 'TableEvenement0';
ddfaf94:admin/attribueJoueur.php:6:$tableEvent = 'TableEvenement0';
ddfaf94:admin/enregistreFichier.1.php:6:$tableEvent = 'TableEvenement0';
ddfaf94:admin/enregistreFichier.php:6:$tableEvent = 'TableEvenement0';
ddfaf94:admin/enregistreMasseJoueurs.php:6:$tableEvent = 'TableEvenement0';
ddfaf94:admin/modifierequipe.php:6:$tableEvent = 'TableEvenement0';
ddfaf94:admin/modifierligue.php:6:$tableEvent = 'TableEvenement0';
ddfaf94:admin/modifierligue.php:79://	mysql_query("INSERT INTO {$tableEvent} (joueur_event_ref, equipe_event_id, code, chrono, match_event_id) 
ddfaf94:admin/modifiersaison.php:6:$tableEvent = 'TableEvenement0';
ddfaf94:admin/scriptinscription.php:6:$tableEvent = 'TableEvenement0';
ddfaf94:admin/scriptinscription.php:70://	mysql_query("INSERT INTO {$tableEvent} (joueur_event_ref, equipe_event_id, code, chrono, match_event_id) 
ddfaf94:admin/scriptprofil.php:23:$tableEvent = 'TableEvenement0';
ddfaf94:admin/verif.php:14:$tableEvent = 'TableEvenement0';
ddfaf94:admin/verifinscription.php:6:$tableEvent = 'TableEvenement0';
ddfaf94:admin/verifinscription.php:58://	mysql_query("INSERT INTO {$tableEvent} (joueur_event_ref, equipe_event_id, code, chrono, match_event_id) 
ddfaf94:api/getEvenementInstant.php:49:FROM TableEvenement0 e
ddfaf94:api/getEvenements.php:43://  - événements TableEvenement0 susceptibles de produire une vidéo (code != 11 par ex.)
ddfaf94:api/getEvenements.php:67:FROM TableEvenement0 e
ddfaf94:api/getMatchEnCours.php:117:	//		NB: Les clips remplacent les évèenements de TableEvenement0.
ddfaf94:api/getMatchEnCours.php:187:	TableEvenement0.event_id,
ddfaf94:api/getMatchEnCours.php:188:	TableEvenement0.souscode,
ddfaf94:api/getMatchEnCours.php:189:	TableEvenement0.chrono as mChrono,
ddfaf94:api/getMatchEnCours.php:190:	TableEvenement0.joueur_event_ref,
ddfaf94:api/getMatchEnCours.php:206:	TableEvenement0
ddfaf94:api/getMatchEnCours.php:208:	TableMatch ON (TableMatch.matchIdRef = TableEvenement0.match_event_id)
ddfaf94:api/getMatchEnCours.php:210:	TableJoueur ON (TableEvenement0.joueur_event_ref = TableJoueur.joueur_id)
ddfaf94:api/getMatchEnCours.php:212:	TableEquipe ON (TableEquipe.equipe_id = TableEvenement0.equipe_event_id)
ddfaf94:api/getMatchEnCours.php:214:	Video ON (Video.reference = TableEvenement0.event_id)
ddfaf94:api/getMatchEnCours.php:218:	   		TableEvenement0.joueur_event_ref,
ddfaf94:api/getMatchEnCours.php:219:			TableEvenement0.chrono,
ddfaf94:api/getMatchEnCours.php:220:			TableEvenement0.event_id as premier_passeur,
ddfaf94:api/getMatchEnCours.php:228:			TableEvenement0
ddfaf94:api/getMatchEnCours.php:229:		INNER JOIN TableJoueur ON (TableEvenement0.joueur_event_ref = TableJoueur.joueur_id)
ddfaf94:api/getMatchEnCours.php:230:		INNER JOIN TableMatch ON (TableMatch.matchIdRef = TableEvenement0.match_event_id)
ddfaf94:api/getMatchEnCours.php:239:				TableEvenement0
ddfaf94:api/getMatchEnCours.php:240:               	INNER JOIN TableJoueur ON (TableEvenement0.joueur_event_ref = TableJoueur.joueur_id)
ddfaf94:api/getMatchEnCours.php:241:               	INNER JOIN TableMatch ON (TableMatch.matchIdRef = TableEvenement0.match_event_id)    
ddfaf94:api/getMatchEnCours.php:244:                 	FROM TableEvenement0 
ddfaf94:api/getMatchEnCours.php:245:        			INNER JOIN TableMatch ON (TableMatch.matchIdRef = TableEvenement0.match_event_id)  
ddfaf94:api/getMatchEnCours.php:246:        		 	WHERE TableEvenement0.code = 1
ddfaf94:api/getMatchEnCours.php:251:                (Passeur2.chrono = TableEvenement0.chrono)
ddfaf94:api/getMatchEnCours.php:255:			TableEvenement0.code = 1
ddfaf94:api/getMatchEnCours.php:256:			AND match_id = '{$matchPourVideos}' AND ((TableEvenement0.event_id <> Passeur2.event_id) OR Passeur2.event_id IS NULL )
ddfaf94:api/getMatchEnCours.php:257:    ) AS Passeur1 ON (Passeur1.chrono = TableEvenement0.chrono) 
ddfaf94:api/getMatchEnCours.php:260:		AND (TableEvenement0.code = 0)
ddfaf94:api/getMatchEnCours.php:262:	ORDER BY TableEvenement0.chrono , angleOk DESC";
ddfaf94:api/getMatchEnCours.php:354:"SELECT TableEvenement0.*, TableJoueur.NomJoueur, TableEquipe.nom_equipe 
ddfaf94:api/getMatchEnCours.php:355: FROM TableEvenement0
ddfaf94:api/getMatchEnCours.php:357: 	ON (TableJoueur.joueur_id=TableEvenement0.joueur_event_ref)
ddfaf94:api/getMatchEnCours.php:359: 	ON (TableEquipe.equipe_id=TableEvenement0.equipe_event_id)
ddfaf94:api/getMatchEnCours.php:467:$resultPeriode = executerRequeteJson($conn, "SELECT * FROM TableEvenement0 WHERE match_event_id = '{$matchIDSql}' AND code = 11 ORDER BY souscode ASC", 'erreur_sql_periodes', 'Erreur lors du chargement des periodes.');
ddfaf94:api/getMatchEnCours.php:507:$rFus = executerRequeteJson($conn, "SELECT TableEvenement0.*, Video.*, TableJoueur.*,TableEquipe.* FROM TableEvenement0
ddfaf94:api/getMatchEnCours.php:509:											ON (TableEvenement0.joueur_event_ref=TableJoueur.joueur_id)
ddfaf94:api/getMatchEnCours.php:511:											ON (TableEvenement0.equipe_event_id=TableEquipe.equipe_id)
ddfaf94:api/getMatchEnCours.php:513:											Video ON (Video.reference = TableEvenement0.event_id)
ddfaf94:api/getMatchEnCours.php:514:										WHERE match_event_id = '{$matchIDSql}' AND code = 2 ORDER BY TableEvenement0.chrono"),
ddfaf94:api/getVideosParLigueEtPlateau.php:24:    FROM TableEvenement0 e
ddfaf94:api/sync/event.php:114:        $stmtDelete = mysqli_prepare($conn, 'DELETE FROM TableEvenement0 WHERE event_id = ?');
ddfaf94:api/sync/event.php:158:        $stmtParent = mysqli_prepare($conn, 'SELECT chrono FROM TableEvenement0 WHERE event_id = ? LIMIT 1');
ddfaf94:api/sync/event.php:180:        $stmtExists = mysqli_prepare($conn, 'SELECT event_id FROM TableEvenement0 WHERE event_id = ? LIMIT 1');
ddfaf94:api/sync/event.php:198:            'UPDATE TableEvenement0
ddfaf94:api/sync/event.php:215:            'INSERT INTO TableEvenement0 (match_event_id, equipe_event_id, joueur_event_ref, code, souscode, chrono, noSequence)
ddfaf94:api/upsertEvenements.php:249:         FROM TableEvenement0
ddfaf94:api/upsertEvenements.php:378:            $stmtDel = mysqli_prepare($conn, 'DELETE FROM TableEvenement0 WHERE event_id = ?');
ddfaf94:api/upsertEvenements.php:583:                'INSERT INTO TableEvenement0
ddfaf94:api/upsertEvenements.php:670:            'INSERT INTO TableEvenement0
ddfaf94:attribueJoueursDansEquipe.php:6:$tableEvent = 'TableEvenement0';
ddfaf94:scriptserveur/JoueurDeEquipeALigue.php:23:$tableEvent = 'TableEvenement0';
ddfaf94:scriptserveur/JoueurDeEquipeALigue.php:103://	$rUpElse = mysql_query("UPDATE TableEvenement0 SET chrono = {$Event['tempChrono']} WHERE event_id = {$Event['event_id']}")
ddfaf94:scriptserveur/abonneJoueurDansLigue.php:23:$tableEvent = 'TableEvenement0';
ddfaf94:scriptserveur/abonneJoueurDansLigue.php:124://	$rUpElse = mysql_query("UPDATE TableEvenement0 SET chrono = {$Event['tempChrono']} WHERE event_id = {$Event['event_id']}")
ddfaf94:scriptserveur/changeJoueurDeLigue.php:23:$tableEvent = 'TableEvenement0';
ddfaf94:scriptserveur/changeJoueurDeLigue.php:122://	$rUpElse = mysql_query("UPDATE TableEvenement0 SET chrono = {$Event['tempChrono']} WHERE event_id = {$Event['event_id']}")
ddfaf94:scriptserveur/demandeRestoreVideo.php:6:$tableEvent = 'TableEvenement0';
ddfaf94:scriptserveur/elimineDoublons.php:26:	$retour1 = mysqli_query($conn,"SELECT * FROM TableEvenement0 
ddfaf94:scriptserveur/elimineDoublons.php:78:			 mysqli_query($conn,"DELETE FROM TableEvenement0 
ddfaf94:scriptserveur/getVideosOrphelins.php:15:$tableEvent = 'TableEvenement0';
ddfaf94:scriptserveur/migreVideoVersMatchId.php:23:$tableEvent = 'TableEvenement0';
ddfaf94:scriptserveur/nettoieVideos.php:23:$tableEvent = 'TableEvenement0';
ddfaf94:scriptserveur/normaliseChrono.php:23:$tableEvent = 'TableEvenement0';
ddfaf94:scriptserveur/normaliseChrono.php:105:$rEvent = mysql_query("SELECT * FROM TableEvenement0") 
ddfaf94:scriptserveur/normaliseChrono.php:118://				$rUpIf = mysql_query("UPDATE TableEvenement0 SET tempChrono = $Event['chrono'] WHERE event_id = {$Event['event_id']}")
ddfaf94:scriptserveur/normaliseChrono.php:121://	$rUpElse = mysql_query("UPDATE TableEvenement0 SET chrono = {$Event['tempChrono']} WHERE event_id = {$Event['event_id']}")
ddfaf94:scriptserveur/normaliseDateFinAbon.php:21:$tableEvent = 'TableEvenement0';
ddfaf94:scriptserveur/normalisePJ.php:23:$tableEvent = 'TableEvenement0';
ddfaf94:scriptserveur/normalisePJ.php:123://				$rUpIf = mysql_query("UPDATE TableEvenement0 SET tempChrono = $Event['chrono'] WHERE event_id = {$Event['event_id']}")
ddfaf94:scriptserveur/normalisePJ.php:126://	$rUpElse = mysql_query("UPDATE TableEvenement0 SET chrono = {$Event['tempChrono']} WHERE event_id = {$Event['event_id']}")
ddfaf94:scriptserveur/normaliseReferenceVideos.php:23:$tableEvent = 'TableEvenement0';
ddfaf94:scriptserveur/normaliseReferenceVideos.php:56:           SELECT * FROM TableEvenement0
ddfaf94:scriptserveur/normaliseReferenceVideos.php:58:           on (TableEvenement0.match_event_id=TableMatch.matchIdRef)
ddfaf94:scriptserveur/normaliseReferenceVideos.php:104:           SELECT * FROM TableEvenement0
ddfaf94:scriptserveur/normaliseReferenceVideos.php:106:           on (TableEvenement0.match_event_id=TableMatch.matchIdRef)
ddfaf94:scriptserveur/normaliseUniteSpeciale.php:21:$tableEvent = 'TableEvenement0';
ddfaf94:scriptserveur/normaliseUniteSpeciale.php:45:$result = mysql_query("SELECT souscode, chrono FROM TableEvenement0 WHERE code=0 AND souscode!=0")
ddfaf94:scriptserveur/normaliseUniteSpeciale.php:51:	$result2=mysql_query("UPDATE TableEvenement0 SET souscode={$rang['souscode']} WHERE chrono = '{$rang['chrono']}' AND code=1 ")
ddfaf94:scriptserveur/retroAssocieVids.php:23:$tableEvent = 'TableEvenement0';
ddfaf94:scriptserveur/retroAssocieVids.php:72:		FROM TableEvenement0
ddfaf94:scriptsphp/abonjoueurligue.php:6:$tableEvent = 'TableEvenement0';
ddfaf94:scriptsphp/actualiseMatchs.php:25:$tableEvent = 'TableEvenement0';
ddfaf94:scriptsphp/actualiseMatchs.php:268:								FROM TableEvenement0 
ddfaf94:scriptsphp/actualiseMatchs.php:325:									FROM TableEvenement0 
ddfaf94:scriptsphp/actualiseMatchs.php:341:									FROM TableEvenement0 
ddfaf94:scriptsphp/actualiseMatchs.php:361:	// Obtention du code de période pour tableevenement0
ddfaf94:scriptsphp/actualiseMatchs.php:363:								FROM TableEvenement0 
ddfaf94:scriptsphp/actualiseMatchs.php:379:								FROM TableEvenement0 
ddfaf94:scriptsphp/actualiseMatchs.php:389:								FROM TableEvenement0 
ddfaf94:scriptsphp/actualiseMatchs.php:396:								FROM TableEvenement0 
ddfaf94:scriptsphp/actualiseMatchs.php:422:					$resFus= mysql_query("SELECT  * FROM TableEvenement0 
ddfaf94:scriptsphp/ajouteVideos.php:55:    $qResolve = "SELECT event_id FROM TableEvenement0 WHERE " . implode(' AND ', $conditions)
ddfaf94:scriptsphp/ajusteDelai.php:14:$tableEvent = 'TableEvenement0';
ddfaf94:scriptsphp/calculeMatch.php:19:$tableEvent = 'TableEvenement0';
ddfaf94:scriptsphp/calculeMatch.php:194:								FROM TableEvenement0 
ddfaf94:scriptsphp/calculeMatch.php:247:									FROM TableEvenement0 
ddfaf94:scriptsphp/calculeMatch.php:263:									FROM TableEvenement0 
ddfaf94:scriptsphp/calculeMatch.php:288:	// Obtention du code de période pour tableevenement0
ddfaf94:scriptsphp/calculeMatch.php:290:								FROM TableEvenement0 
ddfaf94:scriptsphp/calculeMatch.php:306:								FROM TableEvenement0 
ddfaf94:scriptsphp/calculeMatch.php:316:								FROM TableEvenement0 
ddfaf94:scriptsphp/calculeMatch.php:323:								FROM TableEvenement0 
ddfaf94:scriptsphp/calculeMatch.php:342:					$resFus= mysqli_query($conn,"SELECT  * FROM TableEvenement0 
ddfaf94:scriptsphp/calculeMatch2.php:23:$tableEvent = 'TableEvenement0';
ddfaf94:scriptsphp/calculeMatch2.php:178:								FROM TableEvenement0 
ddfaf94:scriptsphp/calculeMatch2.php:231:									FROM TableEvenement0 
ddfaf94:scriptsphp/calculeMatch2.php:247:									FROM TableEvenement0 
ddfaf94:scriptsphp/calculeMatch2.php:272:	// Obtention du code de période pour tableevenement0
ddfaf94:scriptsphp/calculeMatch2.php:274:								FROM TableEvenement0 
ddfaf94:scriptsphp/calculeMatch2.php:295:								FROM TableEvenement0 
ddfaf94:scriptsphp/calculeMatch2.php:305:								FROM TableEvenement0 
ddfaf94:scriptsphp/calculeMatch2.php:312:								FROM TableEvenement0 
ddfaf94:scriptsphp/calculeMatch2.php:331:					$resFus= mysqli_query($connCM,"SELECT  * FROM TableEvenement0 
ddfaf94:scriptsphp/calculeUnMatch.old.php:12:$tableEvent = 'TableEvenement0';
ddfaf94:scriptsphp/calculeUnMatch.old.php:38:// Obtention du code de période pour tableevenement0
ddfaf94:scriptsphp/calculeUnMatch.old.php:40:								FROM TableEvenement0 
ddfaf94:scriptsphp/calculeUnMatch.old.php:63:								FROM TableEvenement0 
ddfaf94:scriptsphp/calculeUnMatch.old.php:71:								FROM TableEvenement0 
ddfaf94:scriptsphp/calculeUnMatch.old.php:77:								FROM TableEvenement0 
ddfaf94:scriptsphp/calculeUnMatch.old.php:90:		$resFus = mysqli_query($connC1M, "SELECT  * FROM TableEvenement0 
ddfaf94:scriptsphp/calculeUnMatch.php:12:$tableEvent = 'TableEvenement0';
ddfaf94:scriptsphp/calculeUnMatch.php:92:                                FROM TableEvenement0 
ddfaf94:scriptsphp/calculeUnMatch.php:113:                                FROM TableEvenement0 
ddfaf94:scriptsphp/calculeUnMatch.php:119:    $qComptDom = "SELECT TableEvenement0.*,EventType.GameValue 
ddfaf94:scriptsphp/calculeUnMatch.php:120:FROM TableEvenement0 
ddfaf94:scriptsphp/calculeUnMatch.php:122:   ON (TableEvenement0.code=EventType.Code)
ddfaf94:scriptsphp/calculeUnMatch.php:128:    $compteVis = mysqli_query($conn, "SELECT TableEvenement0.*,EventType.GameValue
ddfaf94:scriptsphp/calculeUnMatch.php:129:                                FROM TableEvenement0 
ddfaf94:scriptsphp/calculeUnMatch.php:131:                                   ON (TableEvenement0.code=EventType.Code)
ddfaf94:scriptsphp/calculeUnMatch.php:151:            $resFus = mysqli_query($conn, "SELECT  * FROM TableEvenement0 
ddfaf94:scriptsphp/changeAngleOk.php:6:$tableEvent = 'TableEvenement0';
ddfaf94:scriptsphp/customCalculPoints.php:74:    FROM TableEvenement0 
ddfaf94:scriptsphp/customCalculPoints.php:92:		FROM TableEvenement0
ddfaf94:scriptsphp/customCalculPoints.php:192:    FROM TableEvenement0 
ddfaf94:scriptsphp/customCalculPoints.php:232:    FROM TableEvenement0 
ddfaf94:scriptsphp/effaceCam.php:13:$tableEvent = 'TableEvenement0';
ddfaf94:scriptsphp/effaceVideo.php:14:$tableEvent = 'TableEvenement0';
ddfaf94:scriptsphp/evalueVid.php:6:$tableEvent = 'TableEvenement0';
ddfaf94:scriptsphp/fusionne.php:6:$tableEvent = 'TableEvenement0';
ddfaf94:scriptsphp/fusionne.php:162:	mysqli_query($conn,"UPDATE TableEvenement0 SET joueur_event_ref='{$joueurAId}' WHERE joueur_event_ref='{$joueurBId}'");	
ddfaf94:scriptsphp/get3etoiles.php:12:$tableEvent = 'TableEvenement0';
ddfaf94:scriptsphp/get3etoiles.php:87:								JOIN TableEvenement0
ddfaf94:scriptsphp/get3etoiles.php:88:									ON TableMatch.matchIdRef=TableEvenement0.match_event_id
ddfaf94:scriptsphp/get3etoiles.php:91:								WHERE TableEvenement0.code='10' 
ddfaf94:scriptsphp/get3etoiles.php:92:									AND TableEvenement0.souscode='0'
ddfaf94:scriptsphp/get3etoiles.php:103:								JOIN TableEvenement0
ddfaf94:scriptsphp/get3etoiles.php:104:									ON TableMatch.matchIdRef=TableEvenement0.match_event_id
ddfaf94:scriptsphp/get3etoiles.php:106:									ON TableEvenement0.joueur_event_ref=TableJoueur.joueur_id
ddfaf94:scriptsphp/get3etoiles.php:107:								WHERE TableEvenement0.code='3' 
ddfaf94:scriptsphp/getArbitres.php:6:$tableEvent = 'TableEvenement0';
ddfaf94:scriptsphp/getBoiteContexte.php:6:$tableEvent = 'TableEvenement0';
ddfaf94:scriptsphp/getJobsArbitres.php:6:$tableEvent = 'TableEvenement0';
ddfaf94:scriptsphp/getRoles.php:6:$tableEvent = 'TableEvenement0';
ddfaf94:scriptsphp/getSaisonActive.php:13:$tableEvent = 'TableEvenement0';
ddfaf94:scriptsphp/getVideoEtContexte.php:22:$tableEvent = 'TableEvenement0';
ddfaf94:scriptsphp/getVideoEtContexte.php:135:	//		NB: Les clips remplacent les évèenements de TableEvenement0.
ddfaf94:scriptsphp/getVideoEtContexte.php:177:$resultEvent = mysqli_query($conn,"SELECT TableEvenement0.*,TableJoueur.* FROM TableEvenement0 
ddfaf94:scriptsphp/getVideoEtContexte.php:179:											ON (TableEvenement0.joueur_event_ref=TableJoueur.joueur_id)
ddfaf94:scriptsphp/getVideoEtContexte.php:236:				$sql_passeurs = mysqli_query($conn,"SELECT TableEvenement0.joueur_event_ref,TableJoueur.* FROM TableEvenement0 
ddfaf94:scriptsphp/getVideoEtContexte.php:238:															ON (TableEvenement0.joueur_event_ref=TableJoueur.joueur_id)
ddfaf94:scriptsphp/getVideos.php:25:from TableEvenement0 
ddfaf94:scriptsphp/getVideos.php:28:(TableEvenement0.event_id=Video.reference)
ddfaf94:scriptsphp/getVideos.php:32:order by tableEvenement0.chrono DESC";
ddfaf94:scriptsphp/getVideosParBut.php:48:			JOIN TableEvenement0
ddfaf94:scriptsphp/getVideosParBut.php:49:				ON (Video.reference=TableEvenement0.event_id)	
ddfaf94:scriptsphp/getVideosParBut.php:108:			JOIN TableEvenement0
ddfaf94:scriptsphp/getVideosParBut.php:109:				ON (Video.reference=TableEvenement0.event_id)	
ddfaf94:scriptsphp/getVideosParBut.php:176:			JOIN TableEvenement0
ddfaf94:scriptsphp/getVideosParBut.php:177:				ON (Video.reference=TableEvenement0.event_id)	
ddfaf94:scriptsphp/incrementeVidNbVues.php:6:$tableEvent = 'TableEvenement0';
ddfaf94:scriptsphp/infoMatch2JSON.php:13:$tableEvent = 'TableEvenement0';
ddfaf94:scriptsphp/joueursDansLigueMeneurs.php:12:$tableEvent = 'TableEvenement0';
ddfaf94:scriptsphp/joueursDansLigueMeneurs.php:193:$strQuery = "SELECT TableEvenement0.*, abonJoueurEquipe.*,abonEquipeLigue.ligueId, TableEquipe.nom_equipe,TableEquipe.ficId, 
ddfaf94:scriptsphp/joueursDansLigueMeneurs.php:195:				FROM TableEvenement0 
ddfaf94:scriptsphp/joueursDansLigueMeneurs.php:197:						 ON (TableEvenement0.joueur_event_ref=TableJoueur.joueur_id)
ddfaf94:scriptsphp/joueursDansLigueMeneurs.php:199:						 ON (TableEvenement0.joueur_event_ref=abonJoueurEquipe.joueurId)
ddfaf94:scriptsphp/joueursDansLigueMeneurs.php:201:						 ON (abonJoueurEquipe.equipeId=abonEquipeLigue.equipeId AND TableEvenement0.equipe_event_id=abonEquipeLigue.equipeId)
ddfaf94:scriptsphp/joueursDansLigueMeneurs.php:242:$resultEvent = mysql_query("SELECT TableEvenement0.*, TableJoueur.NomJoueur,TableJoueur.joueur_id,TableJoueur.ficIdPortrait, TableJoueur.NumeroJoueur  
ddfaf94:scriptsphp/joueursDansLigueMeneurs.php:243:				FROM TableEvenement0 
ddfaf94:scriptsphp/joueursDansLigueMeneurs.php:245:						 ON (TableEvenement0.joueur_event_ref=TableJoueur.joueur_id)
ddfaf94:scriptsphp/joueursDansLigueMeneurs.php:247:						 ON (TableEvenement0.joueur_event_ref=abonJoueurLigue.joueurId)
ddfaf94:scriptsphp/listeEquipes.php:13:$tableEvent = 'TableEvenement0';
ddfaf94:scriptsphp/matchsDsSaison.php:28:$tableEvent = 'TableEvenement0';
ddfaf94:scriptsphp/matchsDsSaison.php:168:/*$qGros = "SELECT TableEquipe.*, Ligue.*, TableMatch.*,TableEvenement0.*
ddfaf94:scriptsphp/matchsDsSaison.php:172: JOIN TableEvenement0
ddfaf94:scriptsphp/matchsDsSaison.php:173: ON TableMatch.matchIdRef=TableEvenement0.match_event_id
ddfaf94:scriptsphp/matchsDsSaison.php:176: WHERE TableEvenement0.code='10'
ddfaf94:scriptsphp/matchsDsSaison.php:177: AND TableEvenement0.souscode='0'
ddfaf94:scriptsphp/matchsDsSaison.php:187:								JOIN TableEvenement0
ddfaf94:scriptsphp/matchsDsSaison.php:188:									ON TableMatch.matchIdRef=TableEvenement0.match_event_id
ddfaf94:scriptsphp/matchsDsSaison.php:190:									ON TableEvenement0.joueur_event_ref=TableJoueur.joueur_id
ddfaf94:scriptsphp/matchsDsSaison.php:191:								WHERE TableEvenement0.code='3' 
ddfaf94:scriptsphp/matchsDsSaison.php:218:				TableEvenement0.joueur_event_ref,
ddfaf94:scriptsphp/matchsDsSaison.php:219:				TableEvenement0.equipe_event_id,
ddfaf94:scriptsphp/matchsDsSaison.php:220:				TableEvenement0.match_event_id,
ddfaf94:scriptsphp/matchsDsSaison.php:221:				TableEvenement0.code,
ddfaf94:scriptsphp/matchsDsSaison.php:222:				TableEvenement0.chrono 
ddfaf94:scriptsphp/matchsDsSaison.php:228:								JOIN TableEvenement0
ddfaf94:scriptsphp/matchsDsSaison.php:229:									ON TableMatch.matchIdRef=TableEvenement0.match_event_id
ddfaf94:scriptsphp/matchsDsSaison.php:234:									ORDER BY TableMatch.match_id ASC, TableEvenement0.chrono ASC
ddfaf94:scriptsphp/matchsDsSaison.php:325:$qGard = "SELECT TableMatch.*,TableEvenement0.* 
ddfaf94:scriptsphp/matchsDsSaison.php:327:								JOIN TableEvenement0
ddfaf94:scriptsphp/matchsDsSaison.php:328:									ON TableMatch.matchIdRef=TableEvenement0.match_event_id
ddfaf94:scriptsphp/matchsDsSaison.php:329:								WHERE TableEvenement0.code='3' 
ddfaf94:scriptsphp/matchsDsSaison.php:330:									AND TableEvenement0.souscode='5'
ddfaf94:scriptsphp/matchsDsSaisonLight.php:25:$tableEvent = 'TableEvenement0';
ddfaf94:scriptsphp/matchsDsSaisonLight.php:162:/*$qGros = "SELECT TableEquipe.*, Ligue.*, TableMatch.*,TableEvenement0.*
ddfaf94:scriptsphp/matchsDsSaisonLight.php:166: JOIN TableEvenement0
ddfaf94:scriptsphp/matchsDsSaisonLight.php:167: ON TableMatch.matchIdRef=TableEvenement0.match_event_id
ddfaf94:scriptsphp/matchsDsSaisonLight.php:170: WHERE TableEvenement0.code='10'
ddfaf94:scriptsphp/matchsDsSaisonLight.php:171: AND TableEvenement0.souscode='0'
ddfaf94:scriptsphp/messageVersBD.php:6:$tableEvent = 'TableEvenement0';
ddfaf94:scriptsphp/modifierMembre.php:6:$tableEvent = 'TableEvenement0';
ddfaf94:scriptsphp/scriptprofil.php:23:$tableEvent = 'TableEvenement0';
ddfaf94:scriptsphp/sendMessage.php:6:$tableEvent = 'TableEvenement0';
ddfaf94:scriptsphp/sendPostulation.php:6:$tableEvent = 'TableEvenement0';
ddfaf94:scriptsphp/setArbitres.php:6:$tableEvent = 'TableEvenement0';
ddfaf94:scriptsphp/setGenerique.php:39:	if(strcmp($table, "RapportMatch")==0||strcmp($table, "TableEvenement0")==0)
ddfaf94:scriptsphp/statsJoueur2JSON.php:13:$tableEvent = 'TableEvenement0';
ddfaf94:scriptsphp/statsJoueur2JSON.php:103:	$reqMatchs="SELECT TableMatch.*, TableEvenement0.*, TableEquipe.* 
ddfaf94:scriptsphp/statsJoueur2JSON.php:104:		 		FROM TableEvenement0
ddfaf94:scriptsphp/statsJoueur2JSON.php:106:		 			ON (TableMatch.matchIdRef=TableEvenement0.match_event_id)
ddfaf94:scriptsphp/statsJoueur2JSON.php:108:		 			ON (TableEvenement0.equipe_event_id=TableEquipe.equipe_id)
ddfaf94:scriptsphp/statsMatch.php:13:$tableEvent = 'TableEvenement0';
ddfaf94:scriptsphp/statsMatch.php:45:$resultEvent = mysqli_query($conn,"SELECT TableEvenement0.*, TableJoueur.NomJoueur, TableJoueur.NumeroJoueur
ddfaf94:scriptsphp/statsMatch.php:46: FROM TableEvenement0 
ddfaf94:scriptsphp/statsMatch.php:48: on (TableEvenement0.joueur_event_ref=TableJoueur.joueur_id) WHERE (equipe_event_id = '$equipeDomID' OR equipe_event_id = '$equipeVisID') AND joueur_event_ref >0 AND code <9 AND match_event_id = '$matchId' ORDER BY TableJoueur.NomJoueur")
ddfaf94:scriptsphp/statsMatch.php:49:or die(mysqli_error($conn)."SELECT * FROM TableEvenement0 WHERE (equipe_event_id = '$equipeDomID' OR equipe_event_id = '$equipeVisID') AND code <9 AND match_event_id = '$matchId'");  
ddfaf94:scriptsphp/updateEquipeMatch.php:134:$sqlRetirePasseurs = "UPDATE TableEvenement0
ddfaf94:scriptsphp/updateEquipeMatch.php:150:$sqlMajButs = "UPDATE TableEvenement0
ddfaf94:scriptsphp/updateEquipeMatch.php:166:$sqlMajEvt = "UPDATE TableEvenement0 SET equipe_event_id = ? WHERE match_event_id = ? AND equipe_event_id = ?";
ddfaf94:stats2/Ligues2JSON.php:14:$tableEvent = 'TableEvenement0';
ddfaf94:stats2/attribueJoueursDansEquipe.php:8:$tableEvent = 'TableEvenement0';
ddfaf94:stats2/classement2JSON.php:14:$tableEvent = 'TableEvenement0';
ddfaf94:stats2/classement2JSONPOST.php:14:$tableEvent = 'TableEvenement0';
ddfaf94:stats2/classement2JSONPOST.php:160:    FROM TableEvenement0 
ddfaf94:stats2/classement2JSONPOST.php:174:	    FROM TableEvenement0 
ddfaf94:stats2/classement2JSONPOST.php:181:	    FROM TableEvenement0 
ddfaf94:stats2/classement2JSONPOST.php:188:	    FROM TableEvenement0 
ddfaf94:stats2/classement2JSONPOST.php:203:    FROM TableEvenement0 
ddfaf94:stats2/classement2JSONPOST.php:209:  SELECT TableEvenement0.match_event_id,TableEvenement0.code,TableEvenement0.souscode
ddfaf94:stats2/classement2JSONPOST.php:210:    FROM TableEvenement0 
ddfaf94:stats2/effaceMatchAVenir.php:7:$tableEvent = 'TableEvenement0';
ddfaf94:stats2/equipe2JSON.php:13:$tableEvent = 'TableEvenement0';
ddfaf94:stats2/equipe2JSON.php:58:		$reqMatchs = "SELECT TableMatch.*, TableEvenement0.*, TableJoueur.* 
ddfaf94:stats2/equipe2JSON.php:59:		 		FROM TableEvenement0
ddfaf94:stats2/equipe2JSON.php:61:		 			ON (TableMatch.matchIdRef=TableEvenement0.match_event_id)
ddfaf94:stats2/equipe2JSON.php:63:		 			ON (TableEvenement0.joueur_event_ref=TableJoueur.joueur_id)
ddfaf94:stats2/gardiens2JSON.php:14:$tableEvent = 'TableEvenement0';
ddfaf94:stats2/gardiens2JSON.php:93:$reqMatch= "SELECT TableMatch.*, TableEvenement0.joueur_event_ref, TableEvenement0.equipe_event_id , TableJoueur.NomJoueur, TableJoueur.NumeroJoueur, TEdom.nom_equipe AS NEdom,TEvis.nom_equipe AS NEvis, TEdom.equipe_id AS eqDomId,TEvis.equipe_id AS eqVisId
ddfaf94:stats2/gardiens2JSON.php:95:				JOIN TableEvenement0 
ddfaf94:stats2/gardiens2JSON.php:96:					ON (TableMatch.matchIdRef=TableEvenement0.match_event_id) 
ddfaf94:stats2/gardiens2JSON.php:102:					on  (TableEvenement0.joueur_event_ref=TableJoueur.joueur_id)
ddfaf94:stats2/gardiens2JSON.php:104:					and TableMatch.date<='{$dernierMatch}' and TableEvenement0.code='3' 
ddfaf94:stats2/gardiens2JSON.php:105:					and TableEvenement0.souscode=5";
ddfaf94:stats2/gardiens2JSON.php:115:					$rEvent_dom = mysqli_query($conn,"SELECT TableEvenement0.souscode
ddfaf94:stats2/gardiens2JSON.php:116:												FROM TableEvenement0 
ddfaf94:stats2/gardiens2JSON.php:145:					$rEvent_vis = mysqli_query($conn,"SELECT TableEvenement0.souscode
ddfaf94:stats2/gardiens2JSON.php:146:												FROM TableEvenement0 
ddfaf94:stats2/getArena.php:7:$tableEvent = 'TableEvenement0';
ddfaf94:stats2/getArenaSyncCam.php:8:$tableEvent = 'TableEvenement0';
ddfaf94:stats2/getMatchAVenir.php:8:$tableEvent = 'TableEvenement0';
ddfaf94:stats2/getPermissions.php:15:$tableEvent = 'TableEvenement0';
ddfaf94:stats2/infoLigue2JSON.php:13:$tableEvent = 'TableEvenement0';
ddfaf94:stats2/infoMatch2JSON.php:14:$tableEvent = 'TableEvenement0';
ddfaf94:stats2/joueursDansLigue2JSON.php:13:$tableEvent = 'TableEvenement0';
ddfaf94:stats2/joueursDansLigue2JSON.php:95:	$strQuery = "SELECT TableEvenement0.*, abonJoueurEquipe.*,abonEquipeLigue.ligueId, TableEquipe.nom_equipe,TableEquipe.ficId, 
ddfaf94:stats2/joueursDansLigue2JSON.php:97:				FROM TableEvenement0 
ddfaf94:stats2/joueursDansLigue2JSON.php:99:						 ON (TableEvenement0.joueur_event_ref=TableJoueur.joueur_id)
ddfaf94:stats2/joueursDansLigue2JSON.php:101:						 ON (TableEvenement0.joueur_event_ref=abonJoueurEquipe.joueurId)
ddfaf94:stats2/joueursDansLigue2JSON.php:103:						 ON (abonJoueurEquipe.equipeId=abonEquipeLigue.equipeId AND TableEvenement0.equipe_event_id=abonEquipeLigue.equipeId)
ddfaf94:stats2/joueursDansLigue2JSON.php:142:	$resultEvent = mysqli_query($conn,"SELECT TableEvenement0.*, TableJoueur.NomJoueur,TableJoueur.joueur_id,TableJoueur.ficIdPortrait, TableJoueur.NumeroJoueur  
ddfaf94:stats2/joueursDansLigue2JSON.php:143:				FROM TableEvenement0 
ddfaf94:stats2/joueursDansLigue2JSON.php:145:						 ON (TableEvenement0.joueur_event_ref=TableJoueur.joueur_id)
ddfaf94:stats2/joueursDansLigue2JSON.php:147:						 ON (TableEvenement0.joueur_event_ref=abonJoueurLigue.joueurId)
ddfaf94:stats2/joueursDansLigueMeneurs.php:13:$tableEvent = 'TableEvenement0';
ddfaf94:stats2/joueursDansLigueMeneurs.php:122:SELECT TableEvenement0.*, MAX(abJoEq.nom_equipe) as nom_eq, MAX(abJoEq.ficId) as fic_id, 								
ddfaf94:stats2/joueursDansLigueMeneurs.php:124:				FROM TableEvenement0 		
ddfaf94:stats2/joueursDansLigueMeneurs.php:126:						 ON (TableEvenement0.match_event_id=TableMatch.matchIdRef)
ddfaf94:stats2/joueursDansLigueMeneurs.php:128:						 ON (TableEvenement0.joueur_event_ref=TableJoueur.joueur_id)	
ddfaf94:stats2/joueursDansLigueMeneurs.php:150:						 ON (TableEvenement0.joueur_event_ref=abJoEq.joueurId)		
ddfaf94:stats2/joueursDansLigueMeneurs.php:156:						 ON (abJoEq.equipeId=abEqLi.equipeId AND TableEvenement0.equipe_event_id=abEqLi.equipeId)	
ddfaf94:stats2/joueursDansLigueMeneurs.php:186:$resultEvent = mysqli_query($conn,"SELECT TableEvenement0.*, TableJoueur.NomJoueur,TableJoueur.joueur_id,TableJoueur.ficIdPortrait, TableJoueur.NumeroJoueur  
ddfaf94:stats2/joueursDansLigueMeneurs.php:187:				FROM TableEvenement0 
ddfaf94:stats2/joueursDansLigueMeneurs.php:189:						 ON (TableEvenement0.joueur_event_ref=TableJoueur.joueur_id)
ddfaf94:stats2/joueursDansLigueMeneurs.php:191:						 ON (TableEvenement0.match_event_id=TableMatch.matchIdRef)		
ddfaf94:stats2/joueursDansLigueMeneurs.php:200:					//	 ON (TableEvenement0.joueur_event_ref=abonJoueurLigue.joueurId) 
ddfaf94:stats2/listeEquipes2JSON.php:14:$tableEvent = 'TableEvenement0';
ddfaf94:stats2/listeLigues2JSON.php:14:$tableEvent = 'TableEvenement0';
ddfaf94:stats2/listeMatchs2JSON.php:13:$tableEvent = 'TableEvenement0';
ddfaf94:stats2/listeMatchs2JSON.php:265:								FROM TableEvenement0 
ddfaf94:stats2/listeMatchs2JSON.php:318:									FROM TableEvenement0 
ddfaf94:stats2/listeMatchs2JSON.php:331:									FROM TableEvenement0 
ddfaf94:stats2/listeMatchs2JSON.php:354:	// Obtention du code de période pour tableevenement0
ddfaf94:stats2/listeMatchs2JSON.php:356:								FROM TableEvenement0 
ddfaf94:stats2/listeMatchs2JSON.php:372:								FROM TableEvenement0 
ddfaf94:stats2/listeMatchs2JSON.php:382:								FROM TableEvenement0 
ddfaf94:stats2/listeMatchs2JSON.php:389:								FROM TableEvenement0 
ddfaf94:stats2/listeMatchs2JSON.php:408:					$resFus= mysql_query("SELECT  * FROM TableEvenement0 
ddfaf94:stats2/listeMatchs2JSON.php:492:$resultEvent = mysql_query("SELECT TableEquipe.*, Ligue.*, TableMatch.*,TableEvenement0.* 
ddfaf94:stats2/listeMatchs2JSON.php:496:								JOIN TableEvenement0
ddfaf94:stats2/listeMatchs2JSON.php:497:									ON TableMatch.matchIdRef=TableEvenement0.match_event_id
ddfaf94:stats2/listeMatchs2JSON.php:500:								WHERE TableEvenement0.code='10' 
ddfaf94:stats2/listeMatchs2JSON.php:501:									AND TableEvenement0.souscode='0'
ddfaf94:stats2/meneursDN.php:13:$tableEvent = 'TableEvenement0';
ddfaf94:stats2/meneursDN.php:111:$resultEvent = mysqli_query($conn,"SELECT TableEvenement0.*, TableEquipe.nom_equipe,TableEquipe.ficId, TableEquipe.ligue_equipe_ref, TableJoueur.NomJoueur, TableJoueur.NumeroJoueur,TableJoueur.Ligue   
ddfaf94:stats2/meneursDN.php:113:					JOIN TableEvenement0
ddfaf94:stats2/meneursDN.php:114:						 ON (TableJoueur.joueur_id=TableEvenement0.joueur_event_ref) 
ddfaf94:stats2/meneursUnitesSpeciales.php:13:$tableEvent = 'TableEvenement0';
ddfaf94:stats2/meneursUnitesSpeciales.php:94:$resultEvent = mysqli_query($conn,"SELECT TableEvenement0.*, TableEquipe.nom_equipe,TableEquipe.ficId, TableEquipe.ligue_equipe_ref, TableJoueur.NomJoueur, TableJoueur.NumeroJoueur,TableJoueur.Ligue   
ddfaf94:stats2/meneursUnitesSpeciales.php:96:					JOIN TableEvenement0
ddfaf94:stats2/meneursUnitesSpeciales.php:97:						 ON (TableJoueur.joueur_id=TableEvenement0.joueur_event_ref) 
ddfaf94:stats2/perso2JSON.php:14:$tableEvent = 'TableEvenement0';
ddfaf94:stats2/perso2JSONGET.php:14:$tableEvent = 'TableEvenement0';
ddfaf94:stats2/profilDeJoueurId.php:27:$tableEvent = 'TableEvenement0';
ddfaf94:stats2/profilDeUserId.php:13:$tableEvent = 'TableEvenement0';
ddfaf94:stats2/setBatchAVenir.php:6:$tableEvent = 'TableEvenement0';
ddfaf94:stats2/setEquipeDansMatch.php:9:	mysqli_query($conn,"UPDATE TableEvenement0 SET equipe_event_id='{$eqId}' WHERE match_event_id='{$matchId}' AND 
ddfaf94:stats2/setMAJBut.php:17:												FROM TableEvenement0 
ddfaf94:stats2/setMAJBut.php:28:	$ajouteBut = mysqli_query($conn,"INSERT INTO TableEvenement0 (`match_event_id`, `equipe_event_id`, `joueur_event_ref`, `code`, `souscode`, `chrono`, `noSequence`) 
ddfaf94:stats2/setMAJBut.php:34:		$ajouteBut = mysqli_query($conn,"INSERT INTO TableEvenement0 (`match_event_id`, `equipe_event_id`, `joueur_event_ref`, `code`, `souscode`, `chrono`, `noSequence`) 
ddfaf94:stats2/setMAJBut.php:39:	$ajouteBut = mysqli_query($conn,"INSERT INTO TableEvenement0 (`match_event_id`, `equipe_event_id`, `joueur_event_ref`, `code`, `souscode`, `chrono`, `noSequence`) 
ddfaf94:stats2/setMAJBut.php:65:	mysqli_query($conn,"UPDATE TableEvenement0 SET joueur_event_ref='{$butMAJ->marqueurId}' ,souscode ='{$sc}' WHERE match_event_id='{$butMAJ->matchId}'
ddfaf94:stats2/setMAJBut.php:69:												FROM TableEvenement0 
ddfaf94:stats2/setMAJBut.php:88:		mysqli_query($conn,"UPDATE TableEvenement0 SET joueur_event_ref='{$passeurs[$sPas]}' ,souscode ='{$sc}' WHERE event_id='{$tabPasses['event_id']}'
ddfaf94:stats2/setMAJBut.php:91:			mysqli_query($conn,"UPDATE TableEvenement0 SET code=15 WHERE event_id='{$tabPasses['event_id']}'
ddfaf94:stats2/setMAJBut.php:98:		$retour = mysqli_query($conn,"INSERT INTO TableEvenement0 (match_event_id,equipe_event_id,joueur_event_ref,code, souscode,chrono,noSequence) 
ddfaf94:stats2/setMAJBut.php:104:		mysqli_query($conn,"UPDATE TableEvenement0 SET  code ='15' WHERE match_event_id='{$butMAJ->matchId}'
ddfaf94:stats2/setMAJBut.php:107://				mysqli_query($conn,"DELETE FROM TableEvenement0 WHERE match_event_id='{$butMAJ->matchId}'
ddfaf94:stats2/setMAJClip.php:55://        mysqli_query($conn,"UPDATE TableEvenement0 SET joueur_event_ref='{$butMAJ->marqueurId}' ,souscode ='{$sc}' WHERE match_event_id='{$butMAJ->matchId}'
ddfaf94:stats2/setMAJFus.php:17:												FROM TableEvenement0 
ddfaf94:stats2/setMAJFus.php:27:	$ajouteFus = mysqli_query($conn, "INSERT INTO TableEvenement0 (`match_event_id`, `equipe_event_id`, `joueur_event_ref`, `code`, `souscode`, `chrono`, `noSequence`) 
ddfaf94:stats2/setMAJFus.php:44:	mysqli_query($conn, "UPDATE TableEvenement0 SET joueur_event_ref='{$fusMAJ->marqueurId}', souscode = '{$fusMAJ}' -> reussiManque WHERE match_event_id='{$fusMAJ->matchId}'
ddfaf94:stats2/setMAJPun.php:17:												FROM TableEvenement0 
ddfaf94:stats2/setMAJPun.php:28:	$ajouteBut =mysqli_query($conn,"INSERT INTO TableEvenement0 (`match_event_id`, `equipe_event_id`, `joueur_event_ref`, `code`, `souscode`, `chrono`, `noSequence`) 
ddfaf94:stats2/setMAJPun.php:35:	mysqli_query($conn,"UPDATE TableEvenement0 SET joueur_event_ref='{$punMAJ->joueurId}',souscode='{$punMAJ->motifId}' WHERE match_event_id='{$punMAJ->matchId}'
ddfaf94:stats2/setMAJPun.php:40:				mysqli_query($conn,"DELETE FROM TableEvenement0 WHERE match_event_id='{$punMAJ->matchId}'
ddfaf94:stats2/setMatchAVenir.php:6:$tableEvent = 'TableEvenement0';
ddfaf94:stats2/sommaire2JSON.php:64:	//		NB: Les clips remplacent les évèenements de TableEvenement0.
ddfaf94:stats2/sommaire2JSON.php:131:	TableEvenement0.event_id,
ddfaf94:stats2/sommaire2JSON.php:132:	TableEvenement0.souscode,
ddfaf94:stats2/sommaire2JSON.php:133:	TableEvenement0.chrono as mChrono,
ddfaf94:stats2/sommaire2JSON.php:134:	TableEvenement0.joueur_event_ref,
ddfaf94:stats2/sommaire2JSON.php:135:	TableEvenement0.noSequence,
ddfaf94:stats2/sommaire2JSON.php:149:	TableEvenement0
ddfaf94:stats2/sommaire2JSON.php:151:	TableMatch ON (TableMatch.matchIdRef = TableEvenement0.match_event_id)
ddfaf94:stats2/sommaire2JSON.php:153:	TableJoueur ON (TableEvenement0.joueur_event_ref = TableJoueur.joueur_id)
ddfaf94:stats2/sommaire2JSON.php:155:	TableEquipe ON (TableEquipe.equipe_id = TableEvenement0.equipe_event_id)
ddfaf94:stats2/sommaire2JSON.php:157:	Video ON (Video.reference = TableEvenement0.event_id)
ddfaf94:stats2/sommaire2JSON.php:161:	   		TableEvenement0.joueur_event_ref,
ddfaf94:stats2/sommaire2JSON.php:162:	TableEvenement0.noSequence,
ddfaf94:stats2/sommaire2JSON.php:163:			TableEvenement0.chrono,
ddfaf94:stats2/sommaire2JSON.php:164:			TableEvenement0.event_id as premier_passeur,
ddfaf94:stats2/sommaire2JSON.php:171:			TableEvenement0
ddfaf94:stats2/sommaire2JSON.php:172:		INNER JOIN TableJoueur ON (TableEvenement0.joueur_event_ref = TableJoueur.joueur_id)
ddfaf94:stats2/sommaire2JSON.php:173:		INNER JOIN TableMatch ON (TableMatch.matchIdRef = TableEvenement0.match_event_id)
ddfaf94:stats2/sommaire2JSON.php:182:				TableEvenement0
ddfaf94:stats2/sommaire2JSON.php:183:               	INNER JOIN TableJoueur ON (TableEvenement0.joueur_event_ref = TableJoueur.joueur_id)
ddfaf94:stats2/sommaire2JSON.php:184:               	INNER JOIN TableMatch ON (TableMatch.matchIdRef = TableEvenement0.match_event_id)    
ddfaf94:stats2/sommaire2JSON.php:187:                 	FROM TableEvenement0 
ddfaf94:stats2/sommaire2JSON.php:188:        			INNER JOIN TableMatch ON (TableMatch.matchIdRef = TableEvenement0.match_event_id)  
ddfaf94:stats2/sommaire2JSON.php:189:        		 	WHERE TableEvenement0.code = 1
ddfaf94:stats2/sommaire2JSON.php:194:                (Passeur2.chrono = TableEvenement0.chrono)
ddfaf94:stats2/sommaire2JSON.php:198:			TableEvenement0.code = 1
ddfaf94:stats2/sommaire2JSON.php:199:			AND match_id = '{$matchPourVideos}' AND ((TableEvenement0.event_id <> Passeur2.event_id) OR Passeur2.event_id IS NULL )
ddfaf94:stats2/sommaire2JSON.php:200:    ) AS Passeur1 ON (Passeur1.chrono = TableEvenement0.chrono) 
ddfaf94:stats2/sommaire2JSON.php:203:		AND (TableEvenement0.code = 0)
ddfaf94:stats2/sommaire2JSON.php:205:	ORDER BY TableEvenement0.chrono , angleOk DESC";
ddfaf94:stats2/sommaire2JSON.php:215: FROM TableEvenement0
ddfaf94:stats2/sommaire2JSON.php:217:    ON (TableEvenement0.joueur_event_ref = TableJoueur.joueur_id)
ddfaf94:stats2/sommaire2JSON.php:307:        sommaire2JsonLog('aucun but dans le JSON alors que TableEvenement0 contient ' . $nbButsBruts . ' buts pour match_event_id=' . $matchID);
ddfaf94:stats2/sommaire2JSON.php:317:"SELECT TableEvenement0.*, TableJoueur.NomJoueur, TableEquipe.nom_equipe 
ddfaf94:stats2/sommaire2JSON.php:318: FROM TableEvenement0
ddfaf94:stats2/sommaire2JSON.php:320: 	ON (TableJoueur.joueur_id=TableEvenement0.joueur_event_ref)
ddfaf94:stats2/sommaire2JSON.php:322: 	ON (TableEquipe.equipe_id=TableEvenement0.equipe_event_id)
ddfaf94:stats2/sommaire2JSON.php:428:$resultPeriode = mysqli_query($conn,"SELECT * FROM TableEvenement0 WHERE match_event_id = '{$matchID}' AND code = 11 ORDER BY souscode ASC")
ddfaf94:stats2/sommaire2JSON.php:469:$rFus = mysqli_query($conn,"SELECT TableEvenement0.*, Video.*, TableJoueur.*,TableEquipe.* FROM TableEvenement0 
ddfaf94:stats2/sommaire2JSON.php:471:											ON (TableEvenement0.joueur_event_ref=TableJoueur.joueur_id)
ddfaf94:stats2/sommaire2JSON.php:473:											ON (TableEvenement0.equipe_event_id=TableEquipe.equipe_id)
ddfaf94:stats2/sommaire2JSON.php:475:											Video ON (Video.reference = TableEvenement0.event_id)
ddfaf94:stats2/sommaire2JSON.php:476:										WHERE match_event_id = '{$matchID}' AND code = 2 ORDER BY TableEvenement0.chrono")
ddfaf94:stats2/stats2JSON.php:13:$tableEvent = 'TableEvenement0';
ddfaf94:stats2/stats2JSON.php:70:$resultEvent = mysqli_query($conn,"SELECT * FROM TableEvenement0 WHERE equipe_event_id = '$equipeID' AND code <9 AND match_event_id = '$matchId'")
ddfaf94:stats2/stats2JSON.php:71:or die(mysqli_error($conn)."SELECT * FROM TableEvenement0 WHERE equipe_event_id = '$equipeID' AND code <9 AND match_event_id = '$matchId'");  
ddfaf94:stats2/statsJoueur2JSON.php:13:$tableEvent = 'TableEvenement0';
ddfaf94:stats2/statsJoueur2JSON.php:70:		SELECT count(*) as PJ, TableEvenement0.match_event_id, Min(TableEvenement0.equipe_event_id) as eq
ddfaf94:stats2/statsJoueur2JSON.php:71:		FROM TableEvenement0 
ddfaf94:stats2/statsJoueur2JSON.php:72:		where TableEvenement0.code = 3 and TableEvenement0.joueur_event_ref='$joueurId'
ddfaf94:stats2/statsJoueur2JSON.php:73:		GROUP by TableEvenement0.match_event_id
ddfaf94:stats2/statsJoueur2JSON.php:78:		SELECT count(*) as B, TableEvenement0.match_event_id, Min(TableEvenement0.equipe_event_id) as eq
ddfaf94:stats2/statsJoueur2JSON.php:79:		FROM TableEvenement0 
ddfaf94:stats2/statsJoueur2JSON.php:80:		where TableEvenement0.code = 0 and TableEvenement0.joueur_event_ref='$joueurId'
ddfaf94:stats2/statsJoueur2JSON.php:81:		GROUP by TableEvenement0.match_event_id
ddfaf94:stats2/statsJoueur2JSON.php:85:		SELECT count(*) as P, TableEvenement0.match_event_id, Min(TableEvenement0.equipe_event_id) as eq
ddfaf94:stats2/statsJoueur2JSON.php:86:		FROM TableEvenement0 
ddfaf94:stats2/statsJoueur2JSON.php:87:		where TableEvenement0.code = 1 and TableEvenement0.joueur_event_ref='$joueurId'
ddfaf94:stats2/statsJoueur2JSON.php:88:		GROUP by TableEvenement0.match_event_id
ddfaf94:stats2/statsJoueur2JSON.php:92:		SELECT count(*) as Pun, TableEvenement0.match_event_id, Min(TableEvenement0.equipe_event_id) as eq
ddfaf94:stats2/statsJoueur2JSON.php:93:		FROM TableEvenement0 
ddfaf94:stats2/statsJoueur2JSON.php:94:		where TableEvenement0.code = 4 and TableEvenement0.joueur_event_ref='$joueurId'
ddfaf94:stats2/statsJoueur2JSON.php:95:		GROUP by TableEvenement0.match_event_id
ddfaf94:stats2/statsJoueur2JSON.php:210:	$reqMatchs="SELECT TableMatch.*, TableEvenement0.*, TableEquipe.* 
ddfaf94:stats2/statsJoueur2JSON.php:211:		 		FROM TableEvenement0
ddfaf94:stats2/statsJoueur2JSON.php:213:		 			ON (TableMatch.matchIdRef=TableEvenement0.match_event_id)
ddfaf94:stats2/statsJoueur2JSON.php:215:		 			ON (TableEvenement0.equipe_event_id=TableEquipe.equipe_id)
ddfaf94:stats2/statsequipes.php:22:$tableEvent = 'TableEvenement0';
ddfaf94:stats2/statsequipes.php:116:$resultEvent = mysql_query("SELECT * FROM TableEvenement0 WHERE equipe_event_id = '$equipeID'")
ddfaf94:stats2/statsequipes.php:235:$resultEvent = mysql_query("SELECT * FROM TableEvenement0 WHERE match_event_id = '{$matchID}' GROUP BY equipe_event_id")
ddfaf94:stats2/statsequipes.php:258:$resultEvent = mysql_query("SELECT * FROM TableEvenement0 WHERE match_event_id = '{$matchID}' AND equipe_event_id= '{$Ieq}' AND code = '0'")
ddfaf94:stats2/statsequipes.php:264:				$sql_passeurs = mysql_query("SELECT joueur_event_ref FROM TableEvenement0 WHERE match_event_id = '{$matchID}' AND equipe_event_id= '{$Ieq}' AND chrono = '{$rangeeEv['chrono']}' AND code = '1'")
ddfaf94:stats2/statsequipes.php:280:$resultEvent = mysql_query("SELECT * FROM TableEvenement0 WHERE match_event_id = '{$matchID}' AND equipe_event_id= '{$Ieq}'")
ddfaf94:stats2/unitesSpeciales2JSON.php:13:$tableEvent = 'TableEvenement0';
ddfaf94:stats2/unitesSpeciales2JSON.php:74://$resultEvent = mysql_query("SELECT TableEvenement0.*, TableJoueur.NomJoueur, TableJoueur.NumeroJoueur  FROM TableEvenement0 JOIN TableJoueur ON (TableEvenement0.joueur_event_ref=TableJoueur.joueur_id) WHERE equipe_event_id = '{$getEquipe}' AND match_event_id = '{$lesMatchs[$Im]}'")
ddfaf94:stats2/unitesSpeciales2JSON.php:99:$rMatchs = mysqli_query($conn,"SELECT TableMatch.*, TableEvenement0.equipe_event_id ,TableEvenement0.code, TableEvenement0.souscode
ddfaf94:stats2/unitesSpeciales2JSON.php:101:							JOIN TableEvenement0 
ddfaf94:stats2/unitesSpeciales2JSON.php:102:								ON (TableMatch.matchIdRef=TableEvenement0.match_event_id) 
ddfaf94:stats2/unitesSpeciales2JSON.php:105:							AND (TableEvenement0.code='4' OR (TableEvenement0.code=0 AND TableEvenement0.souscode>=40 AND TableEvenement0.souscode<60))")
ddfaf94:stats2/user2Ligue.php:13:$tableEvent = 'TableEvenement0';
ddfaf94:stats2/user2ligueetplus.php:13:$tableEvent = 'TableEvenement0';
ddfaf94:statsJoueur2JSON_old.php:13:$tableEvent = 'TableEvenement0';
ddfaf94:statsJoueur2JSON_old.php:145:		$rEquipe = mysql_query("SELECT equipe_event_id FROM TableEvenement0 where joueur_event_ref ='$joueurId' 
ddfaf94:statsJoueur2JSON_old.php:173:			$rEvent = mysql_query("SELECT * FROM TableEvenement0 WHERE joueur_event_ref ='$joueurId' 
ddfaf94:syncMatchs.php:6:$tableEvent = 'TableEvenement0';
ddfaf94:syncMatchs.php:33:$retour = mysql_query("INSERT INTO {$tableEvent} (joueur_event_ref, equipe_event_id, code, chrono,souscode, match_event_id) 
ddfaf94:syncMatchs.php:35://	mysql_query("INSERT INTO {$tableEvent} (joueur_event_ref, equipe_event_id, code, chrono, match_event_id) 
ddfaf94:syncTransactions.php:13:$tableEvent = 'TableEvenement0';
ddfaf94:syncTransactions.php:62://	mysql_query("INSERT INTO {$tableEvent} (joueur_event_ref, equipe_event_id, code, chrono, match_event_id) 
ddfaf94:syncboard/scriptsSB/dechargeVideos.php:17:$tableEvent = 'TableEvenement0';
ddfaf94:syncboard/scriptsSB/getCommandes.php:17:$tableEvent = 'TableEvenement0';
ddfaf94:syncboard/scriptsSB/infoMatch2SB.php:12:$tableEvent = 'TableEvenement0';
ddfaf94:syncboard/scriptsSB/infoMatch2SB.php:127:								FROM TableEvenement0 
ddfaf94:syncboard/scriptsSB/punitions2SB.php:17:$tableEvent = 'TableEvenement0';
ddfaf94:syncboard/scriptsSB/syncEquipesSB.php:13:$tableEvent = 'TableEvenement0';
ddfaf94:syncboard/scriptsSB/syncJoueursSB.php:13:$tableEvent = 'TableEvenement0';
ddfaf94:syncboard/scriptsSB/syncMatchsSB.php:6:$tableEvent = 'TableEvenement0';
ddfaf94:syncboard/scriptsSB/syncMatchsSB.php:66:$qRef="SELECT event_id FROM {$tableEvent} WHERE 1 ORDER BY event_id DESC LIMIT 0,1";
ddfaf94:syncboard/scriptsSB/syncMatchsSB.php:84:				$qDel = "DELETE FROM {$tableEvent} WHERE chrono='{$leMatch[$IJ]['but']['chrono']}' AND match_event_id='{$leMatch[$IJ]['but']['match_id']}'";
ddfaf94:syncboard/scriptsSB/syncMatchsSB.php:89:				$qInsM = "INSERT INTO {$tableEvent} (match_event_id, equipe_event_id,joueur_event_ref,chrono,souscode,code) VALUES ('{$leMatch[$IJ]['but']['match_id']}','{$leMatch[$IJ]['but']['eqId']}','{$leMatch[$IJ]['but']['m']}','{$leMatch[$IJ]['but']['chrono']}','{$leMatch[$IJ]['but']['sc']}',0)";
ddfaf94:syncboard/scriptsSB/syncMatchsSB.php:90:				$qInsP1 = "INSERT INTO {$tableEvent} (match_event_id, equipe_event_id,joueur_event_ref,chrono,souscode,code) VALUES ('{$leMatch[$IJ]['but']['match_id']}','{$leMatch[$IJ]['but']['eqId']}','{$leMatch[$IJ]['but']['p1']}','{$leMatch[$IJ]['but']['chrono']}','{$leMatch[$IJ]['but']['sc']}',1)";
ddfaf94:syncboard/scriptsSB/syncMatchsSB.php:91:				$qInsP2 = "INSERT INTO {$tableEvent} (match_event_id, equipe_event_id,joueur_event_ref,chrono,souscode,code) VALUES ('{$leMatch[$IJ]['but']['match_id']}','{$leMatch[$IJ]['but']['eqId']}','{$leMatch[$IJ]['but']['p2']}','{$leMatch[$IJ]['but']['chrono']}','{$leMatch[$IJ]['but']['sc']}',1)";
ddfaf94:syncboard/scriptsSB/syncMatchsSB.php:102:		$qSelButs = "SELECT * FROM {$tableEvent} WHERE match_event_id='{$leMatch[$IJ]['but']['match_id']}' AND code=0 AND equipe_event_id='{$leMatch[$IJ]['but']['eqId']}'";
ddfaf94:syncboard/scriptsSB/syncMatchsSB.php:127:				$qDel = "DELETE FROM {$tableEvent} WHERE chrono='{$leMatch[$IJ]['punition']['chrono']}' AND match_event_id='{$leMatch[$IJ]['punition']['match_id']}'";
ddfaf94:syncboard/scriptsSB/syncMatchsSB.php:131:				$qInsM = "INSERT INTO {$tableEvent} (match_event_id, equipe_event_id,joueur_event_ref,chrono,souscode,code) VALUES ('{$leMatch[$IJ]['punition']['match_id']}','{$leMatch[$IJ]['punition']['eqId']}','{$leMatch[$IJ]['punition']['joueur']}','{$leMatch[$IJ]['punition']['chrono']}','{$leMatch[$IJ]['punition']['sc']}',4)";
ddfaf94:syncboard/scriptsSB/syncMatchsSB.php:165:				$qDel = "DELETE FROM {$tableEvent} WHERE chrono='{$leMatch[$IJ]['fusillade']['chrono']}' AND match_event_id='{$leMatch[$IJ]['fusillade']['match_id']}'";
ddfaf94:syncboard/scriptsSB/syncMatchsSB.php:169:				$qInsM = "INSERT INTO {$tableEvent} (match_event_id, equipe_event_id,joueur_event_ref,chrono,souscode,code) VALUES ('{$leMatch[$IJ]['fusillade']['match_id']}','{$leMatch[$IJ]['fusillade']['eqId']}','{$leMatch[$IJ]['fusillade']['joueur']}','{$leMatch[$IJ]['fusillade']['chrono']}','{$leMatch[$IJ]['fusillade']['sc']}',2)";
ddfaf94:syncboard/scriptsSB/syncMatchsSB.php:187:				$qDel = "DELETE FROM {$tableEvent} WHERE chrono='{$leMatch[$IJ]['periode']['chrono']}' AND match_event_id='{$leMatch[$IJ]['periode']['match_id']}'";
ddfaf94:syncboard/scriptsSB/syncMatchsSB.php:191:				$qInsM = "INSERT INTO {$tableEvent} (match_event_id, equipe_event_id,joueur_event_ref,chrono,souscode,code) VALUES ('{$leMatch[$IJ]['periode']['match_id']}',0,0,'{$leMatch[$IJ]['periode']['chrono']}','{$leMatch[$IJ]['periode']['sc']}',11)";
ddfaf94:syncboard/scriptsSB/syncMatchsSB.php:208:			//	$qDel = "DELETE FROM {$tableEvent} WHERE chrono=$leMatch[$IJ]['debutMatch']['chrono'] AND match_event_id='{$leMatch[$IJ]['debutMatch']['match_id']}'";
ddfaf94:syncboard/scriptsSB/syncMatchsSB.php:214:				$qInsGDom = "INSERT INTO {$tableEvent} (match_event_id, equipe_event_id,joueur_event_ref,chrono,souscode,code) VALUES ('{$leMatch[$IJ]['debutMatch']['match_id']}','{$leMatch[$IJ]['debutMatch']['eqDom']}','{$leMatch[$IJ]['debutMatch']['gDom']}','{$leMatch[$IJ]['debutMatch']['chrono']}',5,3)";
ddfaf94:syncboard/scriptsSB/syncMatchsSB.php:215:				$qInsGVis = "INSERT INTO {$tableEvent} (match_event_id, equipe_event_id,joueur_event_ref,chrono,souscode,code) VALUES ('{$leMatch[$IJ]['debutMatch']['match_id']}','{$leMatch[$IJ]['debutMatch']['eqVis']}','{$leMatch[$IJ]['debutMatch']['gVis']}','{$leMatch[$IJ]['debutMatch']['chrono']}',5,3)";
ddfaf94:syncboard/scriptsSB/syncMatchsSB.php:216:				$qInsDM = "INSERT INTO {$tableEvent} (match_event_id, equipe_event_id,joueur_event_ref,chrono,souscode,code) VALUES ('{$leMatch[$IJ]['debutMatch']['match_id']}'," . $code1010 . " ,'{$leMatch[$IJ]['debutMatch']['ligueId']}','{$leMatch[$IJ]['debutMatch']['chrono']}',0,10)";
ddfaf94:syncboard/scriptsSB/syncMatchsSB.php:225:					$qAlDom = "INSERT INTO {$tableEvent} (match_event_id, equipe_event_id,joueur_event_ref,chrono,souscode,code) VALUES ('{$leMatch[$IJ]['debutMatch']['match_id']}','{$leMatch[$IJ]['debutMatch']['eqDom']}','{$leMatch[$IJ]['debutMatch']['alDom'][$cDom]}','{$leMatch[$IJ]['debutMatch']['chrono']}',0,3)";
ddfaf94:syncboard/scriptsSB/syncMatchsSB.php:230:					$qAlVis = "INSERT INTO {$tableEvent} (match_event_id, equipe_event_id,joueur_event_ref,chrono,souscode,code) VALUES ('{$leMatch[$IJ]['debutMatch']['match_id']}','{$leMatch[$IJ]['debutMatch']['eqVis']}','{$leMatch[$IJ]['debutMatch']['alVis'][$cVis]}','{$leMatch[$IJ]['debutMatch']['chrono']}',0,3)";
ddfaf94:syncboard/scriptsSB/syncMatchsSB.php:235:					$qAlDef = "INSERT INTO {$tableEvent} (match_event_id, equipe_event_id,joueur_event_ref,chrono,souscode,code) VALUES ('{$leMatch[$IJ]['debutMatch']['match_id']}','{$leMatch[$IJ]['debutMatch']['alDef'][$cDef]['eq']}','{$leMatch[$IJ]['debutMatch']['alDef'][$cDef]['joueur']}','{$leMatch[$IJ]['debutMatch']['chrono']}',0,3)";
ddfaf94:syncboard/scriptsSB/syncMatchsSB.php:259:				$qInsFM = "INSERT INTO {$tableEvent} (match_event_id, equipe_event_id,joueur_event_ref,chrono,souscode,code) VALUES ('{$leMatch[$IJ]['finMatch']['match_id']}',
ddfaf94:syncboard/scriptsSB/syncMatchsSB.php:313:$qFin="SELECT * FROM {$tableEvent} WHERE event_id>{$vRef[0]} ORDER BY event_id DESC";
ddfaf94:syncboard/scriptsSB/syncMatchsSB.php:318:	$qCheck="SELECT * FROM {$tableEvent} WHERE event_id<>{$vFin['event_id']}
ddfaf94:syncboard/scriptsSB/syncMatchsSB.php:335:		$qDel2 = "DELETE FROM {$tableEvent} WHERE event_id={$vCheck['event_id']} ";
ddfaf94:syncboard/scriptsSB/syncTempsCam.php:36:$qMatch = "SELECT chrono,TableMatch.matchIdRef,TableMatch.eq_dom,TableMatch.eq_vis,TableMatch.ligueRef,TableMatch.match_id,TableMatch.arenaId,TableMatch.date FROM TableEvenement0 
ddfaf94:syncboard/scriptsSB/syncTempsCam.php:38:				ON (TableEvenement0.match_event_id=TableMatch.matchIdRef)
ddfaf94:syncboard/scriptsSB/syncTempsCam.php:43:			WHERE TableEvenement0.chrono>$rrs2 
ddfaf94:syncboard/scriptsSB/syncTempsCam.php:44:				AND TableEvenement0.code=0 
ddfaf94:syncboard/scriptsSB/syncTempsCam.php:156:					$qChron = "SELECT event_id,chrono,match_event_id,TableMatch.match_id,TableMatch.ligueRef,TableMatch.eq_dom,TableMatch.eq_vis FROM TableEvenement0 
ddfaf94:syncboard/scriptsSB/syncTempsCam.php:158:								ON (TableEvenement0.match_event_id=TableMatch.matchIdRef)
ddfaf94:syncboard/scriptsSB/syncTempsCam.php:160:							WHERE TableEvenement0.chrono>$rrs2 
ddfaf94:syncboard/scriptsSB/syncTempsCam.php:161:								AND TableEvenement0.code=0 
ddfaf94:syncboard/scriptsSB/syncTempsCam.php:162:								AND match_event_id='{$matchOK[$IM]}' ORDER BY TableEvenement0.chrono ASC LIMIT 0,20";
ddfaf94:syncscript/ParMatchSyncTempsCam.php:39:					FROM `TableEvenement0` 
ddfaf94:syncscript/ParMatchSyncTempsCam.php:41:					 ON (TableEvenement0.match_event_id=TableMatch.matchIdRef) 
ddfaf94:syncscript/ParMatchSyncTempsCam.php:43:					`code`=0 ORDER BY TableEvenement0.chrono ASC ";
ddfaf94:syncscript/dechargeMatchs_2.php:38:$qRef = "SELECT event_id FROM TableEvenement0 WHERE 1 ORDER BY event_id DESC LIMIT 0,1";
ddfaf94:syncscript/dechargeMatchs_2.php:97:				$qDel = "DELETE FROM TableEvenement0 WHERE chrono='{$evenement['chrono']}' AND match_event_id='{$evenement['match_id']}'";
ddfaf94:syncscript/dechargeMatchs_2.php:105:				$qSelButs = "SELECT * FROM TableEvenement0 WHERE match_event_id='{$evenement['match_id']}' AND code=0  AND noSequence={$evenement['db_id']}";
ddfaf94:syncscript/dechargeMatchs_2.php:111:					mysqli_query($conn,"UPDATE TableEvenement0
ddfaf94:syncscript/dechargeMatchs_2.php:120:					$qSelPasses = "SELECT * FROM TableEvenement0 WHERE match_event_id='{$evenement['match_id']}' AND code=1 AND chrono='{$chronoBut}'";
ddfaf94:syncscript/dechargeMatchs_2.php:121:					mysqli_query($conn,"UPDATE TableEvenement0 SET match_event_id='{$evenement['match_id']}', equipe_event_id='{$evenement['eqId']}' ,joueur_event_ref='{$evenement['m']}', code=1 , souscode='{$evenement['sc']}'  WHERE event_id={$evenement['eventId']}") or die(mysqli_error($conn)." sur erreur update passe");	
ddfaf94:syncscript/dechargeMatchs_2.php:148:					$qInsM = "INSERT INTO TableEvenement0 (match_event_id, equipe_event_id,joueur_event_ref,chrono,souscode,code,noSequence) VALUES ('{$evenement['match_id']}','{$evenement['eqId']}','{$evenement['m']}','{$evenement['chrono']}','{$evenement['sc']}',0,'{$noseq}')";
ddfaf94:syncscript/dechargeMatchs_2.php:149:					$qInsP1 = "INSERT INTO TableEvenement0 (match_event_id, equipe_event_id,joueur_event_ref,chrono,souscode,code,noSequence) VALUES ('{$evenement['match_id']}','{$evenement['eqId']}','{$evenement['p1']}','{$evenement['chrono']}','{$evenement['sc']}',1,'{$noseq}')";
ddfaf94:syncscript/dechargeMatchs_2.php:150:					$qInsP2 = "INSERT INTO TableEvenement0 (match_event_id, equipe_event_id,joueur_event_ref,chrono,souscode,code,noSequence) VALUES ('{$evenement['match_id']}','{$evenement['eqId']}','{$evenement['p2']}','{$evenement['chrono']}','{$evenement['sc']}',1,'{$noseq}')";
ddfaf94:syncscript/dechargeMatchs_2.php:184:		$qSelButs = "SELECT * FROM TableEvenement0 WHERE match_event_id='{$evenement['match_id']}' AND code=0 AND equipe_event_id='{$evenement['eqId']}'";
ddfaf94:syncscript/dechargeMatchs_2.php:218:				$qDel = "DELETE FROM TableEvenement0 WHERE chrono='{$evenement['chrono']}' AND match_event_id='{$evenement['match_id']}'";
ddfaf94:syncscript/dechargeMatchs_2.php:223:				$qSelPun = "SELECT event_id FROM TableEvenement0 WHERE match_event_id='{$evenement['match_id']}' AND code=4 AND noSequence={$evenement['noseq']}";
ddfaf94:syncscript/dechargeMatchs_2.php:232:				$qInsM = "INSERT INTO TableEvenement0 (match_event_id, equipe_event_id,joueur_event_ref,chrono,souscode,code,noSequence) VALUES ('{$evenement['match_id']}','{$evenement['eqId']}','{$evenement['joueur']}','{$evenement['chrono']}','{$evenement['sc']}',4,'{$noseq}')";
ddfaf94:syncscript/dechargeMatchs_2.php:377:				$qDel = "DELETE FROM TableEvenement0 WHERE chrono='{$evenement['chrono']}' AND match_event_id='{$evenement['match_id']}'";
ddfaf94:syncscript/dechargeMatchs_2.php:382:				$qSelButs = "SELECT * FROM TableEvenement0 WHERE match_event_id='{$evenement['match_id']}' AND code=70 AND equipe_event_id='{$evenement['eqId']}' AND noSequence={$evenement['noseq']}";
ddfaf94:syncscript/dechargeMatchs_2.php:390:					$qInsM = "INSERT INTO TableEvenement0 (match_event_id, equipe_event_id,joueur_event_ref,chrono,souscode,code,noSequence) VALUES ('{$evenement['match_id']}','{$evenement['eqId']}','{$evenement['joueur']}','{$evenement['chrono']}','{$evenement['sc']}',70,'{$noseq}')";
ddfaf94:syncscript/dechargeMatchs_2.php:401:		$qSelButs = "SELECT SUM(souscode) AS score  FROM TableEvenement0 WHERE match_event_id='{$evenement['match_id']}' AND code=70 AND equipe_event_id='{$evenement['eqId']}'";
ddfaf94:syncscript/dechargeMatchs_2.php:436:				$qDel = "DELETE FROM TableEvenement0 WHERE chrono='{$evenement['chrono']}' AND match_event_id='{$evenement['match_id']}'";
ddfaf94:syncscript/dechargeMatchs_2.php:441:				$qInsM = "INSERT INTO TableEvenement0 (match_event_id, equipe_event_id,joueur_event_ref,chrono,souscode,code) VALUES ('{$evenement['match_id']}','{$evenement['eqId']}','{$evenement['joueur']}','{$evenement['chrono']}','{$evenement['sc']}',2)";
ddfaf94:syncscript/dechargeMatchs_2.php:460:			mysqli_query($conn,"UPDATE TableEvenement0 SET code=15 WHERE event_id ={$evenement['eventId']}") or die(mysqli_error($conn)." sur erreur update remove");	
ddfaf94:syncscript/dechargeMatchs_2.php:467:				JOIN TableEvenement0
ddfaf94:syncscript/dechargeMatchs_2.php:468:				ON (TableMatch.matchIdRef=TableEvenement0.match_event_id)
ddfaf94:syncscript/dechargeMatchs_2.php:554:				$qDel = "DELETE FROM TableEvenement0 WHERE chrono='{$evenement['chrono']}' AND match_event_id='{$evenement['match_id']}'";
ddfaf94:syncscript/dechargeMatchs_2.php:559:				$qSelPer = "SELECT * FROM TableEvenement0 WHERE event_id='{$evenement['db_id']}' AND match_event_id='{$evenement['match_id']}'";
ddfaf94:syncscript/dechargeMatchs_2.php:574:				$qInsM = "INSERT INTO TableEvenement0 (match_event_id, equipe_event_id,joueur_event_ref,chrono,souscode,code) VALUES ('{$evenement['match_id']}',0,0,'{$evenement['chrono']}','{$evenement['sc']}',11)";
ddfaf94:syncscript/dechargeMatchs_2.php:611:			//	$qDel = "DELETE FROM TableEvenement0 WHERE chrono=$evenement['chrono'] AND match_event_id='{$evenement['match_id']}'";
ddfaf94:syncscript/dechargeMatchs_2.php:616:				$qSelDM= "SELECT * FROM TableEvenement0 WHERE code =10 AND souscode=0 AND match_event_id='{$evenement['match_id']}'";
ddfaf94:syncscript/dechargeMatchs_2.php:636:					$qSelDom = "SELECT * FROM TableEvenement0 WHERE match_event_id='{$evenement['match_id']}' AND equipe_event_id='{$evenement['eqDom']}' AND code=3 AND souscode=0 ";
ddfaf94:syncscript/dechargeMatchs_2.php:641:					$qSelVis = "SELECT * FROM TableEvenement0 WHERE match_event_id='{$evenement['match_id']}' AND equipe_event_id='{$evenement['eqVis']}' AND code=3 AND souscode=0 ";
ddfaf94:syncscript/dechargeMatchs_2.php:646:					$qSelGVis = "SELECT * FROM TableEvenement0 WHERE match_event_id='{$evenement['match_id']}' AND equipe_event_id='{$evenement['eqVis']}' AND code=3 AND souscode=5 ";
ddfaf94:syncscript/dechargeMatchs_2.php:651:					$qSelGDom = "SELECT * FROM TableEvenement0 WHERE match_event_id='{$evenement['match_id']}' AND equipe_event_id='{$evenement['eqDom']}' AND code=3 AND souscode=5 ";
ddfaf94:syncscript/dechargeMatchs_2.php:667:				$qInsGDom = "INSERT INTO TableEvenement0 (match_event_id, equipe_event_id,joueur_event_ref,chrono,souscode,code) VALUES ('{$evenement['match_id']}','{$evenement['eqDom']}','{$evenement['gDom']}','{$evenement['chrono']}',5,3)";
ddfaf94:syncscript/dechargeMatchs_2.php:668:				$qInsGVis = "INSERT INTO TableEvenement0 (match_event_id, equipe_event_id,joueur_event_ref,chrono,souscode,code) VALUES ('{$evenement['match_id']}','{$evenement['eqVis']}','{$evenement['gVis']}','{$evenement['chrono']}',5,3)";
ddfaf94:syncscript/dechargeMatchs_2.php:669:				$qInsDM = "INSERT INTO TableEvenement0 (match_event_id, equipe_event_id,joueur_event_ref,chrono,souscode,code) VALUES ('{$evenement['match_id']}'," . $code1010 . " ,'{$evenement['ligueId']}','{$evenement['chrono']}',0,10)";
ddfaf94:syncscript/dechargeMatchs_2.php:689:					$qAlDom = "INSERT INTO TableEvenement0 (match_event_id, equipe_event_id,joueur_event_ref,chrono,souscode,code) VALUES ('{$evenement['match_id']}','{$evenement['eqDom']}','{$alDom[$cDom]}','{$evenement['chrono']}',0,3)";
ddfaf94:syncscript/dechargeMatchs_2.php:696:					$qAlVis = "INSERT INTO TableEvenement0 (match_event_id, equipe_event_id,joueur_event_ref,chrono,souscode,code) VALUES ('{$evenement['match_id']}','{$evenement['eqVis']}','{$alVis[$cVis]}','{$evenement['chrono']}',0,3)";
ddfaf94:syncscript/dechargeMatchs_2.php:702:					$qAlDef = "INSERT INTO TableEvenement0 (match_event_id, equipe_event_id,joueur_event_ref,chrono,souscode,code) VALUES ('{$evenement['match_id']}','{$alDef[$cDef]['eq']}','{$alDef[$cDef]['joueur']}','{$evenement['chrono']}',0,3)";
ddfaf94:syncscript/dechargeMatchs_2.php:787:				$qSelFM= "SELECT * FROM TableEvenement0 WHERE code =10 AND souscode=10 AND match_event_id='{$evenement['match_id']}'";
ddfaf94:syncscript/dechargeMatchs_2.php:793:				$qInsFM = "INSERT INTO TableEvenement0 (match_event_id, equipe_event_id,joueur_event_ref,chrono,souscode,code) VALUES ('{$evenement['match_id']}',
ddfaf94:syncscript/dechargeMatchs_2.php:866:				$qDel = "DELETE FROM TableEvenement0 WHERE chrono='{$evenement['chrono']}' AND match_event_id='{$evenement['match_id']}'";
ddfaf94:syncscript/dechargeMatchs_2.php:871:				$qSelPun = "SELECT event_id FROM TableEvenement0 WHERE match_event_id='{$evenement['match_id']}' AND code='{$evenement['code']}' AND noSequence={$noseq}";
ddfaf94:syncscript/dechargeMatchs_2.php:880:				$qInsM = "INSERT INTO TableEvenement0 (match_event_id, equipe_event_id,joueur_event_ref,chrono,souscode,code,noSequence) VALUES ('{$evenement['match_id']}','{$evenement['eqId']}','{$evenement['joueur']}','{$evenement['chrono']}','{$evenement['sc']}','{$evenement['code']}','{$noseq}')";
ddfaf94:syncscript/dechargeMatchs_2.php:958: $qFin="SELECT * FROM TableEvenement0 WHERE event_id>{$vRef[0]} ORDER BY event_id DESC";
ddfaf94:syncscript/dechargeMatchs_2.php:963: $qCheck="SELECT * FROM TableEvenement0 WHERE event_id<>{$vFin['event_id']}
ddfaf94:syncscript/dechargeMatchs_2.php:980: $qDel2 = "DELETE FROM TableEvenement0 WHERE event_id={$vCheck['event_id']} ";
ddfaf94:syncscript/dechargeTransactions.php:27://	mysql_query("INSERT INTO {$tableEvent} (joueur_event_ref, equipe_event_id, code, chrono, match_event_id) 
ddfaf94:syncscript/dechargeTransactions.php:83://	mysql_query("INSERT INTO {$tableEvent} (joueur_event_ref, equipe_event_id, code, chrono, match_event_id) 
ddfaf94:syncscript/parRefGetTemps.php:26:$qMatch = "SELECT chrono,TableMatch.matchIdRef,TableMatch.eq_dom,TableMatch.eq_vis,TableMatch.ligueRef,TableMatch.match_id,TableMatch.arenaId,TableMatch.date FROM TableEvenement0 
ddfaf94:syncscript/parRefGetTemps.php:28:				ON (TableEvenement0.match_event_id=TableMatch.matchIdRef)
ddfaf94:syncscript/parRefGetTemps.php:33:			WHERE TableEvenement0.chrono>$rrs2
ddfaf94:syncscript/parRefGetTemps.php:34:			AND  TableEvenement0.chrono<$fss2
ddfaf94:syncscript/parRefGetTemps.php:35:				AND TableEvenement0.code=0 
ddfaf94:syncscript/parRefGetTemps.php:148:					$qChron = "SELECT event_id,chrono,match_event_id,TableMatch.match_id,TableMatch.ligueRef,TableMatch.eq_dom,TableMatch.eq_vis FROM TableEvenement0 
ddfaf94:syncscript/parRefGetTemps.php:150:								ON (TableEvenement0.match_event_id=TableMatch.matchIdRef)
ddfaf94:syncscript/parRefGetTemps.php:152:							WHERE TableEvenement0.chrono>$rrs2 
ddfaf94:syncscript/parRefGetTemps.php:153:							AND TableEvenement0.chrono<$fss2 
ddfaf94:syncscript/parRefGetTemps.php:154:								AND TableEvenement0.code=0 
ddfaf94:syncscript/parRefGetTemps.php:155:								AND match_event_id='{$matchOK[$IM]}' ORDER BY TableEvenement0.chrono ASC LIMIT 0,20";
ddfaf94:syncscript/photoJoueurUpload.php:6:$tableEvent = 'TableEvenement0';
ddfaf94:syncscript/preEnregistreVideo.php:69:						FROM TableEvenement0
ddfaf94:syncscript/preEnregistreVideo.php:70:						INNER JOIN TableMatch ON (TableEvenement0.match_event_id = TableMatch.matchIdRef)
ddfaf94:syncscript/preEnregistreVideo.php:71:						WHERE TableEvenement0.event_id='".$eventIdDemande."'
ddfaf94:syncscript/syncInscription.php:6:$tableEvent = 'TableEvenement0';
ddfaf94:syncscript/syncMAV.php:7:$tableEvent = 'TableEvenement0';
ddfaf94:syncscript/syncMatchs.php:6:$tableEvent = 'TableEvenement0';
ddfaf94:syncscript/syncMatchs.php:29:$retInsEvent = mysqli_query($conn,"INSERT INTO {$tableEvent} (joueur_event_ref, equipe_event_id, code, chrono,souscode, match_event_id) 
ddfaf94:syncscript/syncMatchs.php:31://	mysql_query("INSERT INTO {$tableEvent} (joueur_event_ref, equipe_event_id, code, chrono, match_event_id) 
ddfaf94:syncscript/syncMatchs2.php:5:$tableEvent = 'TableEvenement0';
ddfaf94:syncscript/syncMatchs2.php:56:$qRef="SELECT event_id FROM {$tableEvent} WHERE 1 ORDER BY event_id DESC LIMIT 0,1";
ddfaf94:syncscript/syncMatchs2.php:71:				$qDel = "DELETE FROM {$tableEvent} WHERE chrono='{$leMatch[$IJ]['but']['chrono']}' AND match_event_id='{$leMatch[$IJ]['but']['match_id']}'";
ddfaf94:syncscript/syncMatchs2.php:76:				$qInsM = "INSERT INTO {$tableEvent} (match_event_id, equipe_event_id,joueur_event_ref,chrono,souscode,code) VALUES ('{$leMatch[$IJ]['but']['match_id']}','{$leMatch[$IJ]['but']['eqId']}','{$leMatch[$IJ]['but']['m']}','{$leMatch[$IJ]['but']['chrono']}','{$leMatch[$IJ]['but']['sc']}',0)";
ddfaf94:syncscript/syncMatchs2.php:77:				$qInsP1 = "INSERT INTO {$tableEvent} (match_event_id, equipe_event_id,joueur_event_ref,chrono,souscode,code) VALUES ('{$leMatch[$IJ]['but']['match_id']}','{$leMatch[$IJ]['but']['eqId']}','{$leMatch[$IJ]['but']['p1']}','{$leMatch[$IJ]['but']['chrono']}','{$leMatch[$IJ]['but']['sc']}',1)";
ddfaf94:syncscript/syncMatchs2.php:78:				$qInsP2 = "INSERT INTO {$tableEvent} (match_event_id, equipe_event_id,joueur_event_ref,chrono,souscode,code) VALUES ('{$leMatch[$IJ]['but']['match_id']}','{$leMatch[$IJ]['but']['eqId']}','{$leMatch[$IJ]['but']['p2']}','{$leMatch[$IJ]['but']['chrono']}','{$leMatch[$IJ]['but']['sc']}',1)";
ddfaf94:syncscript/syncMatchs2.php:101:		$qSelButs = "SELECT * FROM {$tableEvent} WHERE match_event_id='{$leMatch[$IJ]['but']['match_id']}' AND code=0 AND equipe_event_id='{$leMatch[$IJ]['but']['eqId']}'";
ddfaf94:syncscript/syncMatchs2.php:126:				$qDel = "DELETE FROM {$tableEvent} WHERE chrono='{$leMatch[$IJ]['punition']['chrono']}' AND match_event_id='{$leMatch[$IJ]['punition']['match_id']}'";
ddfaf94:syncscript/syncMatchs2.php:130:				$qInsM = "INSERT INTO {$tableEvent} (match_event_id, equipe_event_id,joueur_event_ref,chrono,souscode,code) VALUES ('{$leMatch[$IJ]['punition']['match_id']}','{$leMatch[$IJ]['punition']['eqId']}','{$leMatch[$IJ]['punition']['joueur']}','{$leMatch[$IJ]['punition']['chrono']}','{$leMatch[$IJ]['punition']['sc']}',4)";
ddfaf94:syncscript/syncMatchs2.php:146:				$qDel = "DELETE FROM {$tableEvent} WHERE chrono='{$leMatch[$IJ]['fusillade']['chrono']}' AND match_event_id='{$leMatch[$IJ]['fusillade']['match_id']}'";
ddfaf94:syncscript/syncMatchs2.php:150:				$qInsM = "INSERT INTO {$tableEvent} (match_event_id, equipe_event_id,joueur_event_ref,chrono,souscode,code) VALUES ('{$leMatch[$IJ]['fusillade']['match_id']}','{$leMatch[$IJ]['fusillade']['eqId']}','{$leMatch[$IJ]['fusillade']['joueur']}','{$leMatch[$IJ]['fusillade']['chrono']}','{$leMatch[$IJ]['fusillade']['sc']}',2)";
ddfaf94:syncscript/syncMatchs2.php:168:				$qDel = "DELETE FROM {$tableEvent} WHERE chrono='{$leMatch[$IJ]['periode']['chrono']}' AND match_event_id='{$leMatch[$IJ]['periode']['match_id']}'";
ddfaf94:syncscript/syncMatchs2.php:172:				$qInsM = "INSERT INTO {$tableEvent} (match_event_id, equipe_event_id,joueur_event_ref,chrono,souscode,code) VALUES ('{$leMatch[$IJ]['periode']['match_id']}',0,0,'{$leMatch[$IJ]['periode']['chrono']}','{$leMatch[$IJ]['periode']['sc']}',11)";
ddfaf94:syncscript/syncMatchs2.php:189:			//	$qDel = "DELETE FROM {$tableEvent} WHERE chrono=$leMatch[$IJ]['debutMatch']['chrono'] AND match_event_id='{$leMatch[$IJ]['debutMatch']['match_id']}'";
ddfaf94:syncscript/syncMatchs2.php:195:				$qInsGDom = "INSERT INTO {$tableEvent} (match_event_id, equipe_event_id,joueur_event_ref,chrono,souscode,code) VALUES ('{$leMatch[$IJ]['debutMatch']['match_id']}','{$leMatch[$IJ]['debutMatch']['eqDom']}','{$leMatch[$IJ]['debutMatch']['gDom']}','{$leMatch[$IJ]['debutMatch']['chrono']}',5,3)";
ddfaf94:syncscript/syncMatchs2.php:196:				$qInsGVis = "INSERT INTO {$tableEvent} (match_event_id, equipe_event_id,joueur_event_ref,chrono,souscode,code) VALUES ('{$leMatch[$IJ]['debutMatch']['match_id']}','{$leMatch[$IJ]['debutMatch']['eqVis']}','{$leMatch[$IJ]['debutMatch']['gVis']}','{$leMatch[$IJ]['debutMatch']['chrono']}',5,3)";
ddfaf94:syncscript/syncMatchs2.php:197:				$qInsDM = "INSERT INTO {$tableEvent} (match_event_id, equipe_event_id,joueur_event_ref,chrono,souscode,code) VALUES ('{$leMatch[$IJ]['debutMatch']['match_id']}'," . $code1010 . " ,'{$leMatch[$IJ]['debutMatch']['ligueId']}','{$leMatch[$IJ]['debutMatch']['chrono']}',0,10)";
ddfaf94:syncscript/syncMatchs2.php:206:					$qAlDom = "INSERT INTO {$tableEvent} (match_event_id, equipe_event_id,joueur_event_ref,chrono,souscode,code) VALUES ('{$leMatch[$IJ]['debutMatch']['match_id']}','{$leMatch[$IJ]['debutMatch']['eqDom']}','{$leMatch[$IJ]['debutMatch']['alDom'][$cDom]}','{$leMatch[$IJ]['debutMatch']['chrono']}',0,3)";
ddfaf94:syncscript/syncMatchs2.php:211:					$qAlVis = "INSERT INTO {$tableEvent} (match_event_id, equipe_event_id,joueur_event_ref,chrono,souscode,code) VALUES ('{$leMatch[$IJ]['debutMatch']['match_id']}','{$leMatch[$IJ]['debutMatch']['eqVis']}','{$leMatch[$IJ]['debutMatch']['alVis'][$cVis]}','{$leMatch[$IJ]['debutMatch']['chrono']}',0,3)";
ddfaf94:syncscript/syncMatchs2.php:216:					$qAlDef = "INSERT INTO {$tableEvent} (match_event_id, equipe_event_id,joueur_event_ref,chrono,souscode,code) VALUES ('{$leMatch[$IJ]['debutMatch']['match_id']}','{$leMatch[$IJ]['debutMatch']['alDef'][$cDef]['eq']}','{$leMatch[$IJ]['debutMatch']['alDef'][$cDef]['joueur']}','{$leMatch[$IJ]['debutMatch']['chrono']}',0,3)";
ddfaf94:syncscript/syncMatchs2.php:240:				$qInsFM = "INSERT INTO {$tableEvent} (match_event_id, equipe_event_id,joueur_event_ref,chrono,souscode,code) VALUES ('{$leMatch[$IJ]['finMatch']['match_id']}',
ddfaf94:syncscript/syncMatchs2.php:296:$qFin="SELECT * FROM {$tableEvent} WHERE event_id>{$vRef[0]} ORDER BY event_id DESC";
ddfaf94:syncscript/syncMatchs2.php:301:	$qCheck="SELECT * FROM {$tableEvent} WHERE event_id<>{$vFin['event_id']}
ddfaf94:syncscript/syncMatchs2.php:318:		$qDel2 = "DELETE FROM {$tableEvent} WHERE event_id={$vCheck['event_id']} ";
ddfaf94:syncscript/syncPushTempsCam.1.php:36:    SELECT TableEvenement0.event_id, chrono,TableMatch.matchIdRef,TableMatch.eq_dom,TableMatch.eq_vis,TableMatch.ligueRef,TableMatch.match_id,
ddfaf94:syncscript/syncPushTempsCam.1.php:37:		TableMatch.arenaId,TableMatch.date, '0' as 'type', TableEvenement0.equipe_event_Id as scoringEnd , TableEvenement0.code,TableEvenement0.souscode
ddfaf94:syncscript/syncPushTempsCam.1.php:38:	FROM TableEvenement0 
ddfaf94:syncscript/syncPushTempsCam.1.php:40:				ON (TableEvenement0.match_event_id=TableMatch.matchIdRef)
ddfaf94:syncscript/syncPushTempsCam.1.php:42:			WHERE ((TableEvenement0.chrono>$rrs2 
ddfaf94:syncscript/syncPushTempsCam.1.php:43:				AND (TableEvenement0.code=0 OR TableEvenement0.code=2 OR TableEvenement0.code=10 OR TableEvenement0.code=11))
ddfaf94:syncscript/syncPushTempsCam.2.php:66:                        FROM TableEvenement0
ddfaf94:syncscript/syncPushTempsCam.2.php:67:                        INNER JOIN TableMatch ON (TableEvenement0.match_event_id = TableMatch.matchIdRef)
ddfaf94:syncscript/syncPushTempsCam.2.php:68:                        WHERE TableEvenement0.event_id='" . $eventId . "' LIMIT 0,1";
ddfaf94:syncscript/syncPushTempsCam.2.php:148:    SELECT TableEvenement0.event_id, MAX(chrono) as chrono,MAX(TableMatch.matchIdRef) as matchIdRef,MAX(TableMatch.eq_dom) as eq_dom, MAX(TableMatch.eq_vis) as eq_vis,
ddfaf94:syncscript/syncPushTempsCam.2.php:150:    MAX(TableMatch.arenaId) as arenaId,MAX(TableMatch.date) as date, '0' as 'type', TableEvenement0.equipe_event_id as scoringEnd , TableEvenement0.code,TableEvenement0.souscode
ddfaf94:syncscript/syncPushTempsCam.2.php:152:    FROM TableEvenement0 
ddfaf94:syncscript/syncPushTempsCam.2.php:155:		ON (TableEvenement0.match_event_id=TableMatch.matchIdRef)
ddfaf94:syncscript/syncPushTempsCam.2.php:162:	WHERE TableEvenement0.chrono>$rrs2 
ddfaf94:syncscript/syncPushTempsCam.php:42:    SELECT chrono,TableMatch.matchIdRef,TableMatch.eq_dom,TableMatch.eq_vis,TableMatch.ligueRef,TableMatch.match_id,TableMatch.arenaId,TableMatch.date FROM TableEvenement0 
ddfaf94:syncscript/syncPushTempsCam.php:44:				ON (TableEvenement0.match_event_id=TableMatch.matchIdRef)
ddfaf94:syncscript/syncPushTempsCam.php:46:			WHERE ((TableEvenement0.chrono>$rrs2 
ddfaf94:syncscript/syncPushTempsCam.php:47:				AND (TableEvenement0.code=0 OR TableEvenement0.code=10))
ddfaf94:syncscript/syncPushTempsCam.php:62: /*"SELECT chrono,TableMatch.matchIdRef,TableMatch.eq_dom,TableMatch.eq_vis,TableMatch.ligueRef,TableMatch.match_id,TableMatch.arenaId,TableMatch.date FROM TableEvenement0 
ddfaf94:syncscript/syncPushTempsCam.php:64:				ON (TableEvenement0.match_event_id=TableMatch.matchIdRef)
ddfaf94:syncscript/syncPushTempsCam.php:66:			WHERE ((TableEvenement0.chrono>$rrs2 
ddfaf94:syncscript/syncPushTempsCam.php:67:				AND (TableEvenement0.code=0 OR TableEvenement0.code=10))
ddfaf94:syncscript/syncPushTempsCam.php:193:					$qChron = "SELECT event_id,chrono,match_event_id,equipe_event_id, code, souscode, TableMatch.match_id,TableMatch.ligueRef,TableMatch.eq_dom,TableMatch.eq_vis FROM TableEvenement0 
ddfaf94:syncscript/syncPushTempsCam.php:195:								ON (TableEvenement0.match_event_id=TableMatch.matchIdRef)
ddfaf94:syncscript/syncPushTempsCam.php:197:							WHERE TableEvenement0.chrono>$rrs2 
ddfaf94:syncscript/syncPushTempsCam.php:198:								AND (TableEvenement0.code=0 OR TableEvenement0.code=11)
ddfaf94:syncscript/syncPushTempsCam.php:199:								AND match_event_id='{$matchOK[$IM]}' ORDER BY TableEvenement0.chrono ASC LIMIT 0,50";
ddfaf94:syncscript/syncTempsCam.1.php:35:    SELECT TableEvenement0.event_id, chrono,TableMatch.matchIdRef,TableMatch.eq_dom,TableMatch.eq_vis,TableMatch.ligueRef,TableMatch.match_id,
ddfaf94:syncscript/syncTempsCam.1.php:36:		TableMatch.arenaId,TableMatch.date, '0' as 'type', TableEvenement0.equipe_event_Id as scoringEnd , TableEvenement0.code,TableEvenement0.souscode
ddfaf94:syncscript/syncTempsCam.1.php:37:	FROM TableEvenement0 
ddfaf94:syncscript/syncTempsCam.1.php:39:				ON (TableEvenement0.match_event_id=TableMatch.matchIdRef)
ddfaf94:syncscript/syncTempsCam.1.php:44:			WHERE TableEvenement0.chrono>$rrs2 
ddfaf94:syncscript/syncTempsCam.1.php:45:				AND (TableEvenement0.code=0 OR TableEvenement0.code=2)
ddfaf94:syncscript/syncTempsCam.php:31:    SELECT TableEvenement0.event_id, chrono,TableMatch.matchIdRef,TableMatch.eq_dom,TableMatch.eq_vis,TableMatch.ligueRef,TableMatch.match_id,
ddfaf94:syncscript/syncTempsCam.php:32:		TableMatch.arenaId,TableMatch.date, '0' as 'type', TableEvenement0.equipe_event_Id as scoringEnd , TableEvenement0.code,TableEvenement0.souscode
ddfaf94:syncscript/syncTempsCam.php:33:	FROM TableEvenement0 
ddfaf94:syncscript/syncTempsCam.php:35:				ON (TableEvenement0.match_event_id=TableMatch.matchIdRef)
ddfaf94:syncscript/syncTempsCam.php:40:			WHERE TableEvenement0.chrono>$rrs2 
ddfaf94:syncscript/syncTempsCam.php:41:				AND TableEvenement0.code=0 
ddfaf94:syncscript/syncTransacEquipe.php:6:$tableEvent = 'TableEvenement0';
ddfaf94:syncscript/syncTransacEquipe.php:28://	mysql_query("INSERT INTO {$tableEvent} (joueur_event_ref, equipe_event_id, code, chrono, match_event_id) 
ddfaf94:syncscript/syncTransactions.php:13:$tableEvent = 'TableEvenement0';
ddfaf94:syncscript/syncTransactions.php:51://	mysql_query("INSERT INTO {$tableEvent} (joueur_event_ref, equipe_event_id, code, chrono, match_event_id) 
ddfaf94:test/actualiseMatchs.php:13:$tableEvent = 'TableEvenement0';
ddfaf94:test/actualiseMatchs.php:260:								FROM TableEvenement0 
ddfaf94:test/actualiseMatchs.php:315:									FROM TableEvenement0 
ddfaf94:test/actualiseMatchs.php:329:									FROM TableEvenement0 
ddfaf94:test/actualiseMatchs.php:352:	// Obtention du code de période pour tableevenement0
ddfaf94:test/actualiseMatchs.php:354:								FROM TableEvenement0 
ddfaf94:test/actualiseMatchs.php:370:								FROM TableEvenement0 
ddfaf94:test/actualiseMatchs.php:380:								FROM TableEvenement0 
ddfaf94:test/actualiseMatchs.php:387:								FROM TableEvenement0 
ddfaf94:test/actualiseMatchs.php:406:					$resFus= mysql_query("SELECT  * FROM TableEvenement0 
ddfaf94:test/gameBooking.php:6:$tableEvent = 'TableEvenement0';
ddfaf94:test/sendMessage.php:6:$tableEvent = 'TableEvenement0';
ddfaf94:test/syncTempsCam.php:36:$qMatch = "SELECT chrono,TableMatch.matchIdRef,TableMatch.eq_dom,TableMatch.eq_vis,TableMatch.ligueRef,TableMatch.match_id,TableMatch.arenaId,TableMatch.date FROM TableEvenement0 
ddfaf94:test/syncTempsCam.php:38:				ON (TableEvenement0.match_event_id=TableMatch.matchIdRef)
ddfaf94:test/syncTempsCam.php:43:			WHERE TableEvenement0.chrono>$rrs2 
ddfaf94:test/syncTempsCam.php:44:				AND TableEvenement0.code=0 
ddfaf94:test/syncTempsCam.php:156:					$qChron = "SELECT event_id,chrono,match_event_id,TableMatch.match_id,TableMatch.ligueRef,TableMatch.eq_dom,TableMatch.eq_vis FROM TableEvenement0 
ddfaf94:test/syncTempsCam.php:158:								ON (TableEvenement0.match_event_id=TableMatch.matchIdRef)
ddfaf94:test/syncTempsCam.php:160:							WHERE TableEvenement0.chrono>$rrs2 
ddfaf94:test/syncTempsCam.php:161:								AND TableEvenement0.code=0 
ddfaf94:test/syncTempsCam.php:162:								AND match_event_id='{$matchOK[$IM]}' ORDER BY TableEvenement0.chrono ASC LIMIT 0,20";
ddfaf94:test/tLigues2JSON.php:12:$tableEvent = 'TableEvenement0';
ddfaf94:test/tequipe2JSON.php:13:$tableEvent = 'TableEvenement0';
ddfaf94:test/tequipe2JSON.php:86://$resultEvent = mysql_query("SELECT * FROM TableEvenement0 WHERE equipe_event_id = '{$getEquipe}' AND match_event_id = '{$lesMatchs[$Im]}'")
ddfaf94:test/tequipe2JSON.php:88:$resultEvent = mysql_query("SELECT TableEvenement0.*, TableJoueur.NomJoueur, TableJoueur.NumeroJoueur  FROM TableEvenement0 JOIN TableJoueur ON (TableEvenement0.joueur_event_ref=TableJoueur.joueur_id) WHERE equipe_event_id = '{$getEquipe}' AND match_event_id = '{$lesMatchs[$Im]}'")
ddfaf94:test/tgardiens2JSON.php:13:$tableEvent = 'TableEvenement0';
ddfaf94:test/tgardiens2JSON.php:172://$resultEvent = mysql_query("SELECT TableEvenement0.*, TableJoueur.NomJoueur, TableJoueur.NumeroJoueur  FROM TableEvenement0 JOIN TableJoueur ON (TableEvenement0.joueur_event_ref=TableJoueur.joueur_id) WHERE equipe_event_id = '{$getEquipe}' AND match_event_id = '{$lesMatchs[$Im]}'")
ddfaf94:test/tgardiens2JSON.php:179:$rMatchs = mysql_query("SELECT TableMatch.*, TableEvenement0.joueur_event_ref, TableEvenement0.equipe_event_id FROM {$tableMatch} JOIN TableEvenement0 ON (TableMatch.matchIdRef=TableEvenement0.match_event_id) where TableMatch.ligueRef ='{$ligueId}' and TableMatch.date>='{$premierMatch}'  and TableMatch.date<='{$dernierMatch}' and TableEvenement0.code='3' and TableEvenement0.souscode=5")
ddfaf94:test/tjoueursDansLigue2JSON.php:13:$tableEvent = 'TableEvenement0';
ddfaf94:test/tjoueursDansLigue2JSON.php:159:$resultEvent = mysql_query("SELECT TableEvenement0.*, TableEquipe.nom_equipe,TableEquipe.ficId, TableEquipe.ligue_equipe_ref, TableJoueur.NomJoueur, TableJoueur.NumeroJoueur,TableJoueur.Ligue   
ddfaf94:test/tjoueursDansLigue2JSON.php:161:					JOIN TableEvenement0
ddfaf94:test/tjoueursDansLigue2JSON.php:162:						 ON (TableJoueur.joueur_id=TableEvenement0.joueur_event_ref) 
ddfaf94:zstats/match.html:2002:							table: "TableEvenement0",
ddfaf94:zstats/match.html:2228:					var strTable = "table=TableEvenement0";
ddfaf94:zstats/match.html:2236:					var strTable = "table=TableEvenement0";
ddfaf94:zstats/resultats.html:892:                      data: jQuery.param({ table : "TableEvenement0", valeur :JSON.stringify(valeur), mode : "creer"}) ,
ddfaf94:zstats/resultats.html:915:                      data: jQuery.param({ table : "TableEvenement0", valeur :JSON.stringify(valeur), mode : "creer"}) ,
ddfaf94:zstats/resultats.html:939:                      data: jQuery.param({ table : "TableEvenement0", valeur :JSON.stringify(valeur), mode : "creer"}) ,
```
