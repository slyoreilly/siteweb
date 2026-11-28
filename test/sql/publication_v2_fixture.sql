-- Quatre tables métier conformes aux structures confirmées le 27 novembre 2026.
-- Collation locale utf8mb4 : collation déployée non communiquée. Autres tables : auxiliaires minimales.
CREATE TABLE Ligue (ID_Ligue INT PRIMARY KEY, Nom_Ligue VARCHAR(255)) ENGINE=MyISAM;
CREATE TABLE TableSaison (saisonId INT PRIMARY KEY,ligueRef INT,premierMatch DATETIME,dernierMatch DATETIME) ENGINE=MyISAM;
CREATE TABLE TableEquipe (
 equipe_id INT NOT NULL AUTO_INCREMENT PRIMARY KEY, nom_equipe TEXT NOT NULL,
 ville TEXT NULL, logo TEXT NOT NULL, ligue_equipe_ref INT NOT NULL, ficId INT NOT NULL,
 equipeActive INT NOT NULL, dernierMAJ TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
 couleur1 TEXT NULL, cleValeur TEXT NULL, KEY equipe_id (equipe_id)
) ENGINE=MyISAM;
CREATE TABLE TableJoueur (
 joueur_id INT NOT NULL AUTO_INCREMENT PRIMARY KEY, NomJoueur TEXT NOT NULL, NumeroJoueur TEXT NOT NULL,
 position VARCHAR(2) NOT NULL DEFAULT 'A', equipe_id_ref INT NULL, Equipe TEXT NOT NULL, Ligue INT NULL,
 nom TEXT NOT NULL, prenom TEXT NOT NULL, taille INT NOT NULL, poids INT NOT NULL,
 sexe VARCHAR(1) NOT NULL DEFAULT 'M', anneeNaissance INT NOT NULL, villeOrigine TEXT NOT NULL,
 ficIdJoueur INT NOT NULL, ficIdPortrait INT NOT NULL, proprio INT NOT NULL,
 dernierMAJ TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP
) ENGINE=MyISAM;
CREATE TABLE abonEquipeLigue (abonEqLig INT NOT NULL AUTO_INCREMENT PRIMARY KEY,equipeId INT NOT NULL,ligueId INT NOT NULL,permission INT NOT NULL,debutAbon DATETIME NOT NULL,finAbon DATETIME NOT NULL) ENGINE=MyISAM;
CREATE TABLE abonJoueurEquipe (abonJouEq INT NOT NULL AUTO_INCREMENT PRIMARY KEY,joueurId INT NOT NULL,equipeId INT NOT NULL,permission INT NOT NULL,debutAbon DATETIME NOT NULL,finAbon DATETIME NOT NULL) ENGINE=MyISAM;
CREATE TABLE abonJoueurLigue (abonJouLig INT AUTO_INCREMENT PRIMARY KEY,joueurId INT,ligueId INT,permission INT,debutAbon DATETIME,finAbon DATETIME) ENGINE=MyISAM;
INSERT INTO Ligue VALUES (1,'Locale'),(2,'Autre ligue');
INSERT INTO TableSaison VALUES (2,1,'2026-01-01 00:00:00','2026-12-31 23:59:59');
INSERT INTO TableEquipe (equipe_id,nom_equipe,logo,ligue_equipe_ref,ficId,equipeActive) VALUES
 (10,'Existante','',1,16,1),(20,'Autre équipe','',1,16,1),(30,'Autre ligue','',2,16,1);
INSERT INTO TableJoueur (joueur_id,NomJoueur,NumeroJoueur,position,Equipe,nom,prenom,taille,poids,anneeNaissance,villeOrigine,ficIdJoueur,ficIdPortrait,proprio) VALUES
 (7,'Joueur existant','8','C','aucune','','',0,0,0,'',95,95,0),
 (8,'Non sélectionné','9','A','aucune','','',0,0,0,'',95,95,0);
INSERT INTO abonEquipeLigue VALUES
 (10,10,1,10,'2026-01-01','2026-12-31 23:59:59'),
 (20,20,1,10,'2026-01-01','2026-12-31 23:59:59'),
 (30,30,2,10,'2026-01-01','2026-12-31 23:59:59');
INSERT INTO abonJoueurEquipe VALUES
 (70,7,20,10,'2026-01-01','2026-12-31 23:59:59'),
 (71,7,30,10,'2026-01-01','2026-12-31 23:59:59'),
 (72,8,20,10,'2026-01-01','2026-12-31 23:59:59');
INSERT INTO abonJoueurLigue VALUES (70,7,2,10,'2026-01-01','2026-12-31 23:59:59');
