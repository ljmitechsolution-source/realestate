USE tricore_realestate;

CREATE TABLE IF NOT EXISTS document_templates (
 id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY, company_id BIGINT UNSIGNED NOT NULL,
 template_code VARCHAR(50) NOT NULL, template_name VARCHAR(150) NOT NULL, document_type VARCHAR(50) NOT NULL,
 template_body MEDIUMTEXT NULL, status ENUM('Active','Inactive') NOT NULL DEFAULT 'Active',
 created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP, updated_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
 UNIQUE KEY uq_document_template (company_id,template_code),
 CONSTRAINT fk_document_templates_company FOREIGN KEY (company_id) REFERENCES companies(id)
) ENGINE=InnoDB;

CREATE TABLE IF NOT EXISTS generated_documents (
 id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY, company_id BIGINT UNSIGNED NOT NULL, template_id BIGINT UNSIGNED NULL,
 document_type VARCHAR(50) NOT NULL, document_number VARCHAR(30) NOT NULL, entity_type VARCHAR(50) NULL,
 entity_id BIGINT UNSIGNED NULL, file_path VARCHAR(255) NULL, version INT UNSIGNED NOT NULL DEFAULT 1,
 created_by BIGINT UNSIGNED NULL, created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
 updated_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
 UNIQUE KEY uq_generated_document (company_id,document_type,document_number,version),
 CONSTRAINT fk_generated_documents_company FOREIGN KEY (company_id) REFERENCES companies(id),
 CONSTRAINT fk_generated_documents_template FOREIGN KEY (template_id) REFERENCES document_templates(id),
 CONSTRAINT fk_generated_documents_user FOREIGN KEY (created_by) REFERENCES users(id)
) ENGINE=InnoDB;

CREATE TABLE IF NOT EXISTS bank_accounts (
 id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY, company_id BIGINT UNSIGNED NOT NULL, branch_id BIGINT UNSIGNED NULL,
 account_name VARCHAR(150) NOT NULL, bank_name VARCHAR(150) NOT NULL, account_number VARCHAR(100) NOT NULL,
 opening_balance DECIMAL(16,2) NOT NULL DEFAULT 0, status ENUM('Active','Inactive') NOT NULL DEFAULT 'Active',
 created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP, updated_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
 UNIQUE KEY uq_bank_account (company_id,account_number),
 CONSTRAINT fk_bank_accounts_company FOREIGN KEY (company_id) REFERENCES companies(id),
 CONSTRAINT fk_bank_accounts_branch FOREIGN KEY (branch_id) REFERENCES branches(id)
) ENGINE=InnoDB;

CREATE TABLE IF NOT EXISTS bank_transactions (
 id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY, company_id BIGINT UNSIGNED NOT NULL, bank_account_id BIGINT UNSIGNED NOT NULL,
 transaction_type ENUM('Deposit','Withdrawal','Transfer','Adjustment') NOT NULL, amount DECIMAL(16,2) NOT NULL,
 reference_number VARCHAR(100) NULL, transaction_date DATE NOT NULL, description TEXT NULL,
 created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
 UNIQUE KEY uq_bank_reference (company_id,reference_number),
 CONSTRAINT fk_bank_transactions_company FOREIGN KEY (company_id) REFERENCES companies(id),
 CONSTRAINT fk_bank_transactions_account FOREIGN KEY (bank_account_id) REFERENCES bank_accounts(id)
) ENGINE=InnoDB;

CREATE TABLE IF NOT EXISTS notifications (
 id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY, company_id BIGINT UNSIGNED NOT NULL, user_id BIGINT UNSIGNED NULL,
 notification_type VARCHAR(50) NOT NULL, title VARCHAR(150) NOT NULL, message TEXT NULL,
 is_read TINYINT(1) NOT NULL DEFAULT 0, created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
 CONSTRAINT fk_notifications_company FOREIGN KEY (company_id) REFERENCES companies(id),
 CONSTRAINT fk_notifications_user FOREIGN KEY (user_id) REFERENCES users(id)
) ENGINE=InnoDB;
