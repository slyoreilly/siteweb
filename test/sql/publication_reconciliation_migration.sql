-- Application manuelle uniquement, après inspection SHOW TABLE STATUS/CREATE.
-- Aucun changement aux journaux existants ni aux tables métier.
CREATE TABLE sync_publication_reconciliations (
  reconciliationId BIGINT UNSIGNED NOT NULL AUTO_INCREMENT PRIMARY KEY,
  operationId BIGINT UNSIGNED NOT NULL,
  decisionJson MEDIUMBLOB NOT NULL,
  creeLe TIMESTAMP(6) NOT NULL DEFAULT CURRENT_TIMESTAMP(6),
  KEY ix_reconciliation_operation (operationId),
  CONSTRAINT fk_reconciliation_operation FOREIGN KEY (operationId)
    REFERENCES sync_publication_operations(operationId)
) ENGINE=InnoDB ROW_FORMAT=DYNAMIC DEFAULT CHARACTER SET utf8mb4 COLLATE utf8mb4_bin;
