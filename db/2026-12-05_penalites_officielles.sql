-- Migration applicative normale v2, additive ; aucun paramètre d’activation.
-- Faits sans capture : ni instant Unix, ni association audiovisuelle possible
-- par les requêtes historiques sur TableEvenement0. Les IDs sont explicitement
-- des penalite_id de cette table, jamais des EventComId.
CREATE TABLE sync_penalites_officielles (
  penalite_id BIGINT NOT NULL AUTO_INCREMENT,
  matchLegacyId INT NOT NULL,
  match_event_id VARCHAR(100) NOT NULL,
  joueur_event_ref INT NOT NULL,
  equipe_event_id INT NOT NULL,
  categorieOfficielle VARCHAR(32) CHARACTER SET ascii COLLATE ascii_bin NOT NULL,
  codeOfficiel VARCHAR(32) CHARACTER SET ascii COLLATE ascii_bin NOT NULL,
  periodeOfficielle VARCHAR(32) CHARACTER SET ascii COLLATE ascii_bin NOT NULL,
  tempsOfficiel CHAR(5) CHARACTER SET ascii COLLATE ascii_bin NOT NULL,
  noSequence INT NOT NULL DEFAULT 0,
  souscode INT UNSIGNED NOT NULL,
  sport VARCHAR(64) NOT NULL,
  catalogue VARCHAR(128) NOT NULL,
  sourceJson TEXT NOT NULL,
  publicationSportiveCle CHAR(64) CHARACTER SET ascii COLLATE ascii_bin NOT NULL,
  PRIMARY KEY (penalite_id),
  UNIQUE KEY uq_creation (publicationSportiveCle),
  KEY ix_match (matchLegacyId)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;
