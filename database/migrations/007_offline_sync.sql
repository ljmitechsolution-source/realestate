USE tricore_realestate;

CREATE TABLE IF NOT EXISTS offline_sync_queue (
  id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  company_id BIGINT UNSIGNED NOT NULL,
  branch_id BIGINT UNSIGNED NULL,
  user_id BIGINT UNSIGNED NOT NULL,
  transaction_uuid CHAR(36) NOT NULL,
  transaction_type VARCHAR(50) NOT NULL,
  payload JSON NOT NULL,
  sync_status ENUM('Received','Reconciled','Failed') NOT NULL DEFAULT 'Received',
  reconciliation_message TEXT NULL,
  created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  reconciled_at DATETIME NULL,
  updated_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  UNIQUE KEY uq_offline_transaction (company_id,transaction_uuid),
  INDEX idx_sync_status_created (sync_status,created_at),
  CONSTRAINT fk_sync_company FOREIGN KEY (company_id) REFERENCES companies(id),
  CONSTRAINT fk_sync_branch FOREIGN KEY (branch_id) REFERENCES branches(id),
  CONSTRAINT fk_sync_user FOREIGN KEY (user_id) REFERENCES users(id)
) ENGINE=InnoDB;
