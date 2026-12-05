CREATE TABLE TableMatch (match_id INT PRIMARY KEY, matchIdRef VARCHAR(100), eq_dom INT, eq_vis INT,
 score_dom INT, score_vis INT, statut VARCHAR(16), alignementDom TEXT, alignementVis TEXT, gardienDom INT, gardienVis INT) ENGINE=MyISAM;
CREATE TABLE TableEvenement0 (event_id INT AUTO_INCREMENT PRIMARY KEY, match_event_id VARCHAR(100),
 equipe_event_id INT, joueur_event_ref INT, chrono BIGINT, code INT, souscode INT, noSequence INT) ENGINE=MyISAM;
CREATE TABLE TableJoueur (joueur_id INT PRIMARY KEY) ENGINE=MyISAM;
CREATE TABLE EventType (Code INT, Subcode INT) ENGINE=MyISAM;
CREATE TABLE EventTypeDetail (Code INT, Subcode INT) ENGINE=MyISAM;
CREATE TABLE Video (videoId INT PRIMARY KEY, reference INT, type INT, nomMatch VARCHAR(100), nomFichier VARCHAR(100)) ENGINE=MyISAM;
INSERT INTO TableMatch VALUES (1,'ref',71,83,1,0,'F','[]','[]',NULL,NULL);
INSERT INTO TableJoueur VALUES (101),(102),(103);
INSERT INTO EventType VALUES (0,49),(1,49),(3,0),(3,5),(4,9);
INSERT INTO TableEvenement0 VALUES (1,'ref',71,101,1796260000001,0,49,1),(2,'ref',71,102,1796260000001,1,49,1),(3,'ref',83,101,1796260000002,4,9,2);
INSERT INTO Video VALUES (10,1,0,'ref','a.mp4'),(11,1,0,'1',NULL),(12,2,0,'ref','b.mp4'),(13,1,5,'ref','clip.mp4'),(14,1,10000,'ref','raw.mp4');
-- Colonne inconnue du writer : doit rester intacte et figurer dans la précondition.
ALTER TABLE TableEvenement0 ADD captureOrigine VARCHAR(30) DEFAULT 'capture-benevole';
-- Simule des IDs historiques supprimés : MAX(event_id)+1 ne doit pas les réutiliser.
ALTER TABLE TableEvenement0 AUTO_INCREMENT=1000;
