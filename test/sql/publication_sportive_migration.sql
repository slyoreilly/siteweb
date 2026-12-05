-- Proposition additive, à installer séparément après revue. Aucune donnée sportive réécrite.
CREATE TABLE sync_publication_sportive (
  matchId INT NOT NULL,
  cle VARCHAR(128) CHARACTER SET ascii COLLATE ascii_bin NOT NULL,
  empreinte CHAR(64) CHARACTER SET ascii COLLATE ascii_bin NOT NULL,
  tableCible VARCHAR(32) NOT NULL,
  cibleId BIGINT NOT NULL,
  planJson MEDIUMTEXT NOT NULL,
  etat ENUM('preparee','appliquee') NOT NULL,
  creeLe TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (matchId, cle),
  KEY ix_cible (tableCible, cibleId, etat)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;
-- Marqueur de création : NULL pour les événements historiques et autres writers.
-- Évite d'attribuer à une publication une capture ayant repris son ID réservé.
ALTER TABLE TableEvenement0
  ADD COLUMN publicationSportiveCle CHAR(64) CHARACTER SET ascii COLLATE ascii_bin NULL,
  ADD UNIQUE KEY uq_publication_sportive_creation (publicationSportiveCle);
