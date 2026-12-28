USE tricore_realestate;

INSERT IGNORE INTO modules (code,name,sort_order) VALUES
 ('leasing','Leasing',100),('payments','Payments',110),('collections','Collections',120),
 ('commissions','Commissions',130),('contracts','Contracts',140),
 ('accounting','Accounting',150),('reports','Reports',160);

INSERT IGNORE INTO role_permissions (role_id,module_id,permission_id)
SELECT r.id,m.id,p.id
FROM roles r CROSS JOIN modules m CROSS JOIN permissions p
WHERE r.role_name='Administrator';

CREATE TABLE IF NOT EXISTS sales_discounts (
 id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
 company_id BIGINT UNSIGNED NOT NULL,
 sale_id BIGINT UNSIGNED NOT NULL,
 discount_type ENUM('Fixed Amount','Percentage') NOT NULL DEFAULT 'Fixed Amount',
 discount_value DECIMAL(16,4) NOT NULL,
 discount_amount DECIMAL(16,2) NOT NULL,
 reason TEXT NULL,
 approved_by BIGINT UNSIGNED NULL,
 created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
 CONSTRAINT fk_sales_discounts_company FOREIGN KEY (company_id) REFERENCES companies(id),
 CONSTRAINT fk_sales_discounts_sale FOREIGN KEY (sale_id) REFERENCES sales(id) ON DELETE CASCADE,
 CONSTRAINT fk_sales_discounts_approver FOREIGN KEY (approved_by) REFERENCES users(id)
) ENGINE=InnoDB;

CREATE TABLE IF NOT EXISTS sales_approvals (
 id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
 company_id BIGINT UNSIGNED NOT NULL,
 sale_id BIGINT UNSIGNED NOT NULL,
 approval_status ENUM('Pending','Approved','Rejected','Cancelled') NOT NULL DEFAULT 'Pending',
 requested_by BIGINT UNSIGNED NULL,
 approved_by BIGINT UNSIGNED NULL,
 remarks TEXT NULL,
 created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
 updated_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
 CONSTRAINT fk_sales_approvals_company FOREIGN KEY (company_id) REFERENCES companies(id),
 CONSTRAINT fk_sales_approvals_sale FOREIGN KEY (sale_id) REFERENCES sales(id) ON DELETE CASCADE,
 CONSTRAINT fk_sales_approvals_requester FOREIGN KEY (requested_by) REFERENCES users(id),
 CONSTRAINT fk_sales_approvals_approver FOREIGN KEY (approved_by) REFERENCES users(id)
) ENGINE=InnoDB;

CREATE TABLE IF NOT EXISTS lease_payments (
 id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
 company_id BIGINT UNSIGNED NOT NULL,
 lease_id BIGINT UNSIGNED NULL,
 billing_id BIGINT UNSIGNED NULL,
 payment_reference VARCHAR(100) NOT NULL,
 amount DECIMAL(16,2) NOT NULL,
 payment_method VARCHAR(50) NOT NULL,
 payment_date DATETIME NOT NULL,
 status ENUM('Posted','Voided','Refunded') NOT NULL DEFAULT 'Posted',
 created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
 UNIQUE KEY uq_lease_payment_reference (company_id,payment_reference),
 CONSTRAINT fk_lease_payments_company FOREIGN KEY (company_id) REFERENCES companies(id),
 CONSTRAINT fk_lease_payments_lease FOREIGN KEY (lease_id) REFERENCES lease_contracts(id),
 CONSTRAINT fk_lease_payments_billing FOREIGN KEY (billing_id) REFERENCES lease_billing(id)
) ENGINE=InnoDB;

CREATE TABLE IF NOT EXISTS tenant_documents (
 id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
 company_id BIGINT UNSIGNED NOT NULL,
 lease_id BIGINT UNSIGNED NOT NULL,
 document_name VARCHAR(150) NOT NULL,
 file_path VARCHAR(255) NOT NULL,
 created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
 updated_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
 CONSTRAINT fk_tenant_documents_company FOREIGN KEY (company_id) REFERENCES companies(id),
 CONSTRAINT fk_tenant_documents_lease FOREIGN KEY (lease_id) REFERENCES lease_contracts(id) ON DELETE CASCADE
) ENGINE=InnoDB;
