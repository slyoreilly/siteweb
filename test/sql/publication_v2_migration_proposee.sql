-- APPLICATION MANUELLE UNIQUEMENT ; aucune exécution sur base déployée dans ce mandat.
-- Structures métier confirmées : quatre tables MyISAM, PK INT signées AUTO_INCREMENT.
-- Préalables et reprise partielle : publication_v2_deploiement.md et publication_v2_verifications.sql.
-- Cible confirmée : Percona 5.7.44-48, pages 16384, Barracuda,
-- innodb_file_per_table=ON, innodb_large_prefix=ON. DYNAMIC explicite :
-- uq_commande = 320+512 = 832 octets, sous la limite de 3072 octets.
-- STORED/CASE et index de colonne générée disponibles en MySQL 5.7.
-- Session de migration : encodage utf8mb4, innodb_strict_mode=ON,
-- NO_ENGINE_SUBSTITUTION ; contrôler les avertissements après chaque instruction.
-- Les sept instructions suivantes sont l'intégralité du DDL proposé.
-- Exécuter instruction par instruction, sans option client --force. Un second passage
-- intégral échoue volontairement (colonne/table existante) : aucun IF NOT EXISTS
-- qui masquerait une définition incompatible. Reprendre seulement les étapes absentes
-- après comparaison SHOW CREATE/INDEX. Aucun DROP ni conversion des tables métier.
ALTER TABLE TableEquipe ADD COLUMN syncCreationPublication BINARY(32) NULL,
  ADD UNIQUE KEY uq_equipe_creation_publication (syncCreationPublication);
ALTER TABLE TableJoueur ADD COLUMN syncCreationPublication BINARY(32) NULL,
  ADD UNIQUE KEY uq_joueur_creation_publication (syncCreationPublication);
ALTER TABLE abonEquipeLigue ADD COLUMN syncCreationPublication BINARY(32) NULL,
  ADD UNIQUE KEY uq_equipe_ligue_creation_publication (syncCreationPublication);
ALTER TABLE abonJoueurEquipe ADD COLUMN syncCreationPublication BINARY(32) NULL,
  ADD UNIQUE KEY uq_joueur_equipe_creation_publication (syncCreationPublication);

CREATE TABLE sync_publication_operations (
  operationId BIGINT UNSIGNED NOT NULL AUTO_INCREMENT PRIMARY KEY,
  instance VARBINARY(320) NOT NULL,
  cleIdempotence VARBINARY(512) NOT NULL,
  empreinte CHAR(64) CHARACTER SET ascii COLLATE ascii_bin NOT NULL,
  planJson MEDIUMBLOB NOT NULL,
  contexteJson MEDIUMBLOB NOT NULL,
  etat ENUM('preparee','terminee','conflit') NOT NULL,
  recuJson MEDIUMBLOB NULL,
  diagnostic TEXT NULL,
  creeLe TIMESTAMP(6) NOT NULL DEFAULT CURRENT_TIMESTAMP(6),
  modifieLe TIMESTAMP(6) NOT NULL DEFAULT CURRENT_TIMESTAMP(6) ON UPDATE CURRENT_TIMESTAMP(6),
  UNIQUE KEY uq_commande(instance,cleIdempotence)
) ENGINE=InnoDB ROW_FORMAT=DYNAMIC DEFAULT CHARACTER SET utf8mb4 COLLATE utf8mb4_bin;

-- marqueur = hex SHA256(type NUL instance NUL cleOpaque). Aucune identité brute.
-- L'unicité inverse interdit deux clés techniques pour une même identité.
CREATE TABLE sync_publication_cles (
  marqueur CHAR(64) CHARACTER SET ascii COLLATE ascii_bin NOT NULL PRIMARY KEY,
  instance VARBINARY(320) NOT NULL,
  type ENUM('equipe','identite','equipe-ligue','joueur-equipe') NOT NULL,
  legacyId INT NOT NULL,
  identiteLegacyId INT GENERATED ALWAYS AS
    (CASE WHEN type='identite' THEN legacyId ELSE NULL END) STORED,
  empreinteParametres CHAR(64) CHARACTER SET ascii COLLATE ascii_bin NOT NULL,
  creeLe TIMESTAMP(6) NOT NULL DEFAULT CURRENT_TIMESTAMP(6),
  UNIQUE KEY uq_identite(instance,identiteLegacyId)
) ENGINE=InnoDB ROW_FORMAT=DYNAMIC DEFAULT CHARACTER SET utf8mb4 COLLATE utf8mb4_bin;

CREATE TABLE sync_publication_sous_operations (
  operationId BIGINT UNSIGNED NOT NULL,
  cleSousOperation VARBINARY(100) NOT NULL,
  ordinal SMALLINT UNSIGNED NOT NULL,
  type ENUM('equipe','equipe-ligue','identite','joueur-equipe','attributs') NOT NULL,
  parametresJson MEDIUMBLOB NOT NULL,
  empreinteParametres CHAR(64) CHARACTER SET ascii COLLATE ascii_bin NOT NULL,
  etat ENUM('preparee','appliquee','conflit') NOT NULL,
  legacyId INT NULL,
  inscriptionId INT NULL,
  preuveJson MEDIUMBLOB NULL,
  creeLe TIMESTAMP(6) NOT NULL DEFAULT CURRENT_TIMESTAMP(6),
  modifieLe TIMESTAMP(6) NOT NULL DEFAULT CURRENT_TIMESTAMP(6) ON UPDATE CURRENT_TIMESTAMP(6),
  PRIMARY KEY(operationId,cleSousOperation),
  UNIQUE KEY uq_ordre(operationId,ordinal),
  CONSTRAINT fk_publication_operation FOREIGN KEY(operationId) REFERENCES sync_publication_operations(operationId)
) ENGINE=InnoDB ROW_FORMAT=DYNAMIC DEFAULT CHARACTER SET utf8mb4 COLLATE utf8mb4_bin;
-- Aucune expiration, aucun cron, aucun lien obligatoire à sync_inbox : le POST
-- direct n'utilise pas l'inbox de transport et son ACK ne constitue pas un reçu.
