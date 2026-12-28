USE tricore_realestate;

CREATE TABLE IF NOT EXISTS payment_methods (
 id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY, company_id BIGINT UNSIGNED NOT NULL,
 method_code VARCHAR(30) NOT NULL, method_name VARCHAR(100) NOT NULL,
 status ENUM('Active','Inactive') NOT NULL DEFAULT 'Active',
 created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP, updated_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
 UNIQUE KEY uq_payment_method (company_id,method_code),
 CONSTRAINT fk_payment_methods_company FOREIGN KEY (company_id) REFERENCES companies(id)
) ENGINE=InnoDB;

INSERT IGNORE INTO payment_methods (company_id,method_code,method_name) VALUES
 (1,'CASH','Cash'),(1,'BANK','Bank Transfer'),(1,'CHECK','Check'),(1,'CARD','Credit Card'),(1,'ONLINE','Online Payment'),(1,'FINANCING','Financing');

CREATE TABLE IF NOT EXISTS payment_schedules (
 id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY, company_id BIGINT UNSIGNED NOT NULL, branch_id BIGINT UNSIGNED NULL,
 schedule_number VARCHAR(30) NOT NULL, contract_number VARCHAR(30) NULL, customer_id BIGINT UNSIGNED NOT NULL,
 property_id BIGINT UNSIGNED NOT NULL, sale_id BIGINT UNSIGNED NULL, due_date DATE NOT NULL,
 principal_amount DECIMAL(16,2) NOT NULL DEFAULT 0, interest_amount DECIMAL(16,2) NOT NULL DEFAULT 0,
 penalty_amount DECIMAL(16,2) NOT NULL DEFAULT 0, other_charges DECIMAL(16,2) NOT NULL DEFAULT 0,
 total_due DECIMAL(16,2) NOT NULL DEFAULT 0, amount_paid DECIMAL(16,2) NOT NULL DEFAULT 0,
 remaining_balance DECIMAL(16,2) NOT NULL DEFAULT 0,
 payment_status ENUM('Unpaid','Partially Paid','Paid','Overdue','Cancelled') NOT NULL DEFAULT 'Unpaid',
 created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP, updated_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
 UNIQUE KEY uq_schedule_number (company_id,schedule_number),
 CONSTRAINT fk_schedules_company FOREIGN KEY (company_id) REFERENCES companies(id),
 CONSTRAINT fk_schedules_branch FOREIGN KEY (branch_id) REFERENCES branches(id),
 CONSTRAINT fk_schedules_customer FOREIGN KEY (customer_id) REFERENCES customers(id),
 CONSTRAINT fk_schedules_property FOREIGN KEY (property_id) REFERENCES properties(id),
 CONSTRAINT fk_schedules_sale FOREIGN KEY (sale_id) REFERENCES sales(id),
 INDEX idx_schedules_due_status (due_date,payment_status)
) ENGINE=InnoDB;

CREATE TABLE IF NOT EXISTS payments (
 id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY, company_id BIGINT UNSIGNED NOT NULL, branch_id BIGINT UNSIGNED NULL,
 payment_reference VARCHAR(100) NOT NULL, customer_id BIGINT UNSIGNED NULL, contract_number VARCHAR(30) NULL,
 property_id BIGINT UNSIGNED NULL, payment_type VARCHAR(50) NOT NULL, payment_method VARCHAR(50) NOT NULL,
 reference_number VARCHAR(100) NULL, amount DECIMAL(16,2) NOT NULL, cashier_id BIGINT UNSIGNED NULL,
 payment_date DATETIME NOT NULL, status ENUM('Posted','Voided','Refunded') NOT NULL DEFAULT 'Posted',
 notes TEXT NULL, created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP, updated_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
 UNIQUE KEY uq_payment_reference (company_id,payment_reference),
 UNIQUE KEY uq_payment_external_reference (company_id,reference_number),
 CONSTRAINT fk_payments_company FOREIGN KEY (company_id) REFERENCES companies(id),
 CONSTRAINT fk_payments_branch FOREIGN KEY (branch_id) REFERENCES branches(id),
 CONSTRAINT fk_payments_customer FOREIGN KEY (customer_id) REFERENCES customers(id),
 CONSTRAINT fk_payments_property FOREIGN KEY (property_id) REFERENCES properties(id),
 CONSTRAINT fk_payments_cashier FOREIGN KEY (cashier_id) REFERENCES users(id),
 INDEX idx_payments_date_status (payment_date,status)
) ENGINE=InnoDB;

CREATE TABLE IF NOT EXISTS payment_allocations (
 id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY, company_id BIGINT UNSIGNED NOT NULL,
 payment_id BIGINT UNSIGNED NOT NULL, schedule_id BIGINT UNSIGNED NOT NULL, allocated_amount DECIMAL(16,2) NOT NULL,
 created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
 UNIQUE KEY uq_payment_schedule (payment_id,schedule_id),
 CONSTRAINT fk_alloc_payment FOREIGN KEY (payment_id) REFERENCES payments(id),
 CONSTRAINT fk_alloc_schedule FOREIGN KEY (schedule_id) REFERENCES payment_schedules(id)
) ENGINE=InnoDB;

CREATE TABLE IF NOT EXISTS receipts (
 id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY, company_id BIGINT UNSIGNED NOT NULL, branch_id BIGINT UNSIGNED NULL,
 receipt_number VARCHAR(30) NOT NULL, payment_id BIGINT UNSIGNED NOT NULL, printed_at DATETIME NULL,
 created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
 UNIQUE KEY uq_receipt_number (company_id,branch_id,receipt_number),
 CONSTRAINT fk_receipts_company FOREIGN KEY (company_id) REFERENCES companies(id),
 CONSTRAINT fk_receipts_branch FOREIGN KEY (branch_id) REFERENCES branches(id),
 CONSTRAINT fk_receipts_payment FOREIGN KEY (payment_id) REFERENCES payments(id)
) ENGINE=InnoDB;

CREATE TABLE IF NOT EXISTS refunds (
 id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY, company_id BIGINT UNSIGNED NOT NULL,
 payment_id BIGINT UNSIGNED NOT NULL, refund_amount DECIMAL(16,2) NOT NULL, reason TEXT NULL,
 approval_status ENUM('Pending','Approved','Rejected') NOT NULL DEFAULT 'Pending',
 approved_by BIGINT UNSIGNED NULL, created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
 updated_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
 CONSTRAINT fk_refunds_company FOREIGN KEY (company_id) REFERENCES companies(id),
 CONSTRAINT fk_refunds_payment FOREIGN KEY (payment_id) REFERENCES payments(id),
 CONSTRAINT fk_refunds_approver FOREIGN KEY (approved_by) REFERENCES users(id)
) ENGINE=InnoDB;

CREATE TABLE IF NOT EXISTS lease_contracts (
 id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY, company_id BIGINT UNSIGNED NOT NULL, branch_id BIGINT UNSIGNED NULL,
 lease_number VARCHAR(30) NOT NULL, tenant_customer_id BIGINT UNSIGNED NOT NULL, property_id BIGINT UNSIGNED NOT NULL,
 monthly_rent DECIMAL(16,2) NOT NULL, security_deposit DECIMAL(16,2) NOT NULL DEFAULT 0, advance_payment DECIMAL(16,2) NOT NULL DEFAULT 0,
 lease_start DATE NOT NULL, lease_end DATE NOT NULL, payment_due_day TINYINT UNSIGNED NOT NULL DEFAULT 1,
 late_penalty_percent DECIMAL(7,4) NOT NULL DEFAULT 0, lease_status ENUM('Pending','Active','Expired','Renewed','Terminated') NOT NULL DEFAULT 'Pending',
 created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP, updated_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
 UNIQUE KEY uq_lease_number (company_id,lease_number),
 CONSTRAINT fk_lease_company FOREIGN KEY (company_id) REFERENCES companies(id),
 CONSTRAINT fk_lease_branch FOREIGN KEY (branch_id) REFERENCES branches(id),
 CONSTRAINT fk_lease_customer FOREIGN KEY (tenant_customer_id) REFERENCES customers(id),
 CONSTRAINT fk_lease_property FOREIGN KEY (property_id) REFERENCES properties(id)
) ENGINE=InnoDB;

CREATE TABLE IF NOT EXISTS lease_charges (
 id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY, company_id BIGINT UNSIGNED NOT NULL, lease_id BIGINT UNSIGNED NOT NULL,
 charge_type VARCHAR(50) NOT NULL, amount DECIMAL(16,2) NOT NULL, charge_date DATE NOT NULL,
 CONSTRAINT fk_lease_charges_company FOREIGN KEY (company_id) REFERENCES companies(id),
 CONSTRAINT fk_lease_charges_lease FOREIGN KEY (lease_id) REFERENCES lease_contracts(id) ON DELETE CASCADE
) ENGINE=InnoDB;

CREATE TABLE IF NOT EXISTS lease_billing (
 id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY, company_id BIGINT UNSIGNED NOT NULL, lease_id BIGINT UNSIGNED NOT NULL,
 billing_period DATE NOT NULL, amount_due DECIMAL(16,2) NOT NULL, amount_paid DECIMAL(16,2) NOT NULL DEFAULT 0,
 due_date DATE NOT NULL, status ENUM('Unpaid','Partially Paid','Paid','Overdue','Cancelled') NOT NULL DEFAULT 'Unpaid',
 created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP, updated_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
 UNIQUE KEY uq_lease_billing (lease_id,billing_period),
 CONSTRAINT fk_lease_billing_company FOREIGN KEY (company_id) REFERENCES companies(id),
 CONSTRAINT fk_lease_billing_lease FOREIGN KEY (lease_id) REFERENCES lease_contracts(id)
) ENGINE=InnoDB;

CREATE TABLE IF NOT EXISTS commissions (
 id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY, company_id BIGINT UNSIGNED NOT NULL,
 agent_id BIGINT UNSIGNED NULL, broker_id BIGINT UNSIGNED NULL, property_id BIGINT UNSIGNED NULL, sale_id BIGINT UNSIGNED NULL,
 commission_rate DECIMAL(7,4) NOT NULL DEFAULT 0, commission_base DECIMAL(16,2) NOT NULL DEFAULT 0,
 commission_amount DECIMAL(16,2) NOT NULL DEFAULT 0, amount_released DECIMAL(16,2) NOT NULL DEFAULT 0,
 remaining_commission DECIMAL(16,2) NOT NULL DEFAULT 0,
 commission_status ENUM('Pending','Approved','Partially Paid','Paid','Cancelled') NOT NULL DEFAULT 'Pending',
 created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP, updated_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
 CONSTRAINT fk_commissions_company FOREIGN KEY (company_id) REFERENCES companies(id),
 CONSTRAINT fk_commissions_agent FOREIGN KEY (agent_id) REFERENCES agents(id),
 CONSTRAINT fk_commissions_broker FOREIGN KEY (broker_id) REFERENCES brokers(id),
 CONSTRAINT fk_commissions_property FOREIGN KEY (property_id) REFERENCES properties(id),
 CONSTRAINT fk_commissions_sale FOREIGN KEY (sale_id) REFERENCES sales(id)
) ENGINE=InnoDB;

CREATE TABLE IF NOT EXISTS commission_payouts (
 id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY, company_id BIGINT UNSIGNED NOT NULL, commission_id BIGINT UNSIGNED NOT NULL,
 payout_amount DECIMAL(16,2) NOT NULL, payout_date DATE NOT NULL,
 approval_status ENUM('Pending','Approved','Rejected') NOT NULL DEFAULT 'Pending',
 approved_by BIGINT UNSIGNED NULL, created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
 CONSTRAINT fk_payouts_company FOREIGN KEY (company_id) REFERENCES companies(id),
 CONSTRAINT fk_payouts_commission FOREIGN KEY (commission_id) REFERENCES commissions(id),
 CONSTRAINT fk_payouts_approver FOREIGN KEY (approved_by) REFERENCES users(id)
) ENGINE=InnoDB;

CREATE TABLE IF NOT EXISTS chart_of_accounts (
 id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY, company_id BIGINT UNSIGNED NOT NULL,
 account_code VARCHAR(30) NOT NULL, account_name VARCHAR(150) NOT NULL,
 account_type ENUM('Asset','Liability','Equity','Income','Expense') NOT NULL,
 normal_balance ENUM('Debit','Credit') NOT NULL, status ENUM('Active','Inactive') NOT NULL DEFAULT 'Active',
 created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP, updated_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
 UNIQUE KEY uq_account_code (company_id,account_code),
 CONSTRAINT fk_accounts_company FOREIGN KEY (company_id) REFERENCES companies(id)
) ENGINE=InnoDB;

CREATE TABLE IF NOT EXISTS journal_entries (
 id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY, company_id BIGINT UNSIGNED NOT NULL, branch_id BIGINT UNSIGNED NULL,
 entry_number VARCHAR(30) NOT NULL, entry_date DATE NOT NULL, description TEXT NULL,
 status ENUM('Draft','Posted','Void') NOT NULL DEFAULT 'Draft',
 created_by BIGINT UNSIGNED NULL, created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
 updated_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
 UNIQUE KEY uq_journal_entry (company_id,entry_number),
 CONSTRAINT fk_journals_company FOREIGN KEY (company_id) REFERENCES companies(id),
 CONSTRAINT fk_journals_branch FOREIGN KEY (branch_id) REFERENCES branches(id),
 CONSTRAINT fk_journals_creator FOREIGN KEY (created_by) REFERENCES users(id)
) ENGINE=InnoDB;

CREATE TABLE IF NOT EXISTS journal_entry_details (
 id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY, journal_entry_id BIGINT UNSIGNED NOT NULL, account_id BIGINT UNSIGNED NOT NULL,
 debit_amount DECIMAL(16,2) NOT NULL DEFAULT 0, credit_amount DECIMAL(16,2) NOT NULL DEFAULT 0,
 memo VARCHAR(255) NULL,
 CONSTRAINT fk_journal_details_entry FOREIGN KEY (journal_entry_id) REFERENCES journal_entries(id) ON DELETE CASCADE,
 CONSTRAINT fk_journal_details_account FOREIGN KEY (account_id) REFERENCES chart_of_accounts(id)
) ENGINE=InnoDB;

CREATE TABLE IF NOT EXISTS expense_categories (
 id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY, company_id BIGINT UNSIGNED NOT NULL,
 category_name VARCHAR(150) NOT NULL, status ENUM('Active','Inactive') NOT NULL DEFAULT 'Active',
 created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP, updated_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
 UNIQUE KEY uq_expense_category (company_id,category_name),
 CONSTRAINT fk_expense_categories_company FOREIGN KEY (company_id) REFERENCES companies(id)
) ENGINE=InnoDB;

CREATE TABLE IF NOT EXISTS expenses (
 id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY, company_id BIGINT UNSIGNED NOT NULL, branch_id BIGINT UNSIGNED NULL,
 expense_number VARCHAR(30) NOT NULL, category_id BIGINT UNSIGNED NULL, expense_date DATE NOT NULL,
 description TEXT NULL, amount DECIMAL(16,2) NOT NULL, status ENUM('Pending','Approved','Paid','Cancelled') NOT NULL DEFAULT 'Pending',
 created_by BIGINT UNSIGNED NULL, created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP, updated_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
 UNIQUE KEY uq_expense_number (company_id,expense_number),
 CONSTRAINT fk_expenses_company FOREIGN KEY (company_id) REFERENCES companies(id),
 CONSTRAINT fk_expenses_branch FOREIGN KEY (branch_id) REFERENCES branches(id),
 CONSTRAINT fk_expenses_category FOREIGN KEY (category_id) REFERENCES expense_categories(id),
 CONSTRAINT fk_expenses_creator FOREIGN KEY (created_by) REFERENCES users(id)
) ENGINE=InnoDB;
