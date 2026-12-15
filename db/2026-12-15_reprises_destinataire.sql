-- Destinataire Legacy des reprises serveur (contrat reprises-destinataire-v1).
-- Migration additive : aucune table historique modifiée, aucune donnée réécrite.
-- NON APPLIQUÉE : préparée pour une exécution autorisée séparément.
-- Video reste la table historique (MyISAM) consultée par les lectures existantes.

-- État courant par Clip Backend : verrou de sérialisation et révision maximale.
CREATE TABLE IF NOT EXISTS RepriseLegacyClip (
  clipId CHAR(36) CHARACTER SET ascii COLLATE ascii_bin NOT NULL,
  etat VARCHAR(16) CHARACTER SET ascii COLLATE ascii_bin NOT NULL, -- vide | publie | retire
  revisionFait INT NOT NULL,
  revisionRendu INT NOT NULL,
  clePublication VARCHAR(200) NULL,
  videoId INT NULL,
  nomFichier VARCHAR(100) NULL,
  sha256 CHAR(64) CHARACTER SET ascii COLLATE ascii_bin NULL,
  majUtc CHAR(24) CHARACTER SET ascii COLLATE ascii_bin NOT NULL,
  PRIMARY KEY (clipId)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_bin;

-- Reçus immuables, un par clé de publication (refus inclus). Jamais réécrits,
-- sauf reconstruction explicite d'un reçu illisible (original conservé).
CREATE TABLE IF NOT EXISTS RepriseLegacyRecu (
  cleHash CHAR(64) CHARACTER SET ascii COLLATE ascii_bin NOT NULL,
  clePublication VARCHAR(200) NOT NULL,
  clipId CHAR(36) CHARACTER SET ascii COLLATE ascii_bin NOT NULL,
  revisionFait INT NOT NULL,
  revisionRendu INT NOT NULL,
  operation VARCHAR(16) CHARACTER SET ascii COLLATE ascii_bin NOT NULL,
  etat VARCHAR(16) CHARACTER SET ascii COLLATE ascii_bin NOT NULL, -- publie | retire | refuse
  empreinte CHAR(64) CHARACTER SET ascii COLLATE ascii_bin NOT NULL,
  videoId INT NULL,
  recuJson MEDIUMTEXT NOT NULL,
  recuIllisibleJson MEDIUMTEXT NULL,
  creeUtc CHAR(24) CHARACTER SET ascii COLLATE ascii_bin NOT NULL,
  PRIMARY KEY (cleHash),
  KEY ix_reprise_recu_clip (clipId, revisionFait, revisionRendu)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_bin;
