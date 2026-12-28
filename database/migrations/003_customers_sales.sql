USE tricore_realestate;

CREATE TABLE IF NOT EXISTS customers (
 id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
 company_id BIGINT UNSIGNED NOT NULL,
 branch_id BIGINT UNSIGNED NULL,
 customer_code VARCHAR(30) NOT NULL,
 first_name VARCHAR(100) NULL,
 middle_name VARCHAR(100) NULL,
 last_name VARCHAR(100) NULL,
 company_name VARCHAR(150) NULL,
 contact_number VARCHAR(30) NULL,
 email VARCHAR(150) NULL,
 complete_address TEXT NULL,
 identification_type VARCHAR(50) NULL,
 identification_number VARCHAR(100) NULL,
 tax_identification_number VARCHAR(30) NULL,
 customer_type ENUM('Individual Buyer','Corporate Buyer','Tenant','Property Owner','Investor','Broker','Other') NOT NULL DEFAULT 'Individual Buyer',
 customer_status ENUM('Active','Inactive','Blacklisted') NOT NULL DEFAULT 'Active',
 notes TEXT NULL,
 created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
 updated_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
 UNIQUE KEY uq_customer_code (company_id,customer_code),
 CONSTRAINT fk_customers_company FOREIGN KEY (company_id) REFERENCES companies(id),
 CONSTRAINT fk_customers_branch FOREIGN KEY (branch_id) REFERENCES branches(id),
 INDEX idx_customers_company_status (company_id,customer_status)
) ENGINE=InnoDB;

CREATE TABLE IF NOT EXISTS customer_documents (
 id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY, company_id BIGINT UNSIGNED NOT NULL, customer_id BIGINT UNSIGNED NOT NULL,
 document_name VARCHAR(150) NOT NULL, file_path VARCHAR(255) NOT NULL, created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
 updated_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
 CONSTRAINT fk_customer_documents_company FOREIGN KEY (company_id) REFERENCES companies(id),
 CONSTRAINT fk_customer_documents_customer FOREIGN KEY (customer_id) REFERENCES customers(id) ON DELETE CASCADE
) ENGINE=InnoDB;

CREATE TABLE IF NOT EXISTS agents (
 id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY, company_id BIGINT UNSIGNED NOT NULL, branch_id BIGINT UNSIGNED NULL,
 agent_code VARCHAR(30) NOT NULL, full_name VARCHAR(150) NOT NULL, contact_number VARCHAR(30) NULL, email VARCHAR(150) NULL,
 address TEXT NULL, license_number VARCHAR(100) NULL, license_expiration DATE NULL, commission_percentage DECIMAL(7,4) NOT NULL DEFAULT 0,
 employment_status ENUM('Active','Inactive','On Leave','Terminated') NOT NULL DEFAULT 'Active',
 created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP, updated_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
 UNIQUE KEY uq_agent_code (company_id,agent_code),
 CONSTRAINT fk_agents_company FOREIGN KEY (company_id) REFERENCES companies(id),
 CONSTRAINT fk_agents_branch FOREIGN KEY (branch_id) REFERENCES branches(id)
) ENGINE=InnoDB;

CREATE TABLE IF NOT EXISTS brokers (
 id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY, company_id BIGINT UNSIGNED NOT NULL,
 broker_code VARCHAR(30) NOT NULL, full_name VARCHAR(150) NOT NULL, contact_number VARCHAR(30) NULL, email VARCHAR(150) NULL,
 license_number VARCHAR(100) NULL, license_expiration DATE NULL, commission_percentage DECIMAL(7,4) NOT NULL DEFAULT 0,
 status ENUM('Active','Inactive') NOT NULL DEFAULT 'Active', created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
 updated_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
 UNIQUE KEY uq_broker_code (company_id,broker_code),
 CONSTRAINT fk_brokers_company FOREIGN KEY (company_id) REFERENCES companies(id)
) ENGINE=InnoDB;

CREATE TABLE IF NOT EXISTS agent_assignments (
 id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY, company_id BIGINT UNSIGNED NOT NULL,
 agent_id BIGINT UNSIGNED NOT NULL, customer_id BIGINT UNSIGNED NULL, property_id BIGINT UNSIGNED NULL,
 assigned_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
 CONSTRAINT fk_agent_assignments_company FOREIGN KEY (company_id) REFERENCES companies(id),
 CONSTRAINT fk_agent_assignments_agent FOREIGN KEY (agent_id) REFERENCES agents(id),
 CONSTRAINT fk_agent_assignments_customer FOREIGN KEY (customer_id) REFERENCES customers(id),
 CONSTRAINT fk_agent_assignments_property FOREIGN KEY (property_id) REFERENCES properties(id)
) ENGINE=InnoDB;

CREATE TABLE IF NOT EXISTS leads (
 id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY, company_id BIGINT UNSIGNED NOT NULL, branch_id BIGINT UNSIGNED NULL,
 lead_number VARCHAR(30) NOT NULL, customer_id BIGINT UNSIGNED NULL, lead_source VARCHAR(100) NULL,
 customer_interest VARCHAR(255) NULL, preferred_property_type VARCHAR(100) NULL, preferred_budget DECIMAL(16,2) NULL,
 agent_id BIGINT UNSIGNED NULL, follow_up_date DATE NULL, site_visit_schedule DATETIME NULL,
 inquiry_status ENUM('New','Contacted','Interested','Site Visit Scheduled','Negotiation','Converted','Lost') NOT NULL DEFAULT 'New',
 notes TEXT NULL, created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP, updated_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
 UNIQUE KEY uq_lead_number (company_id,lead_number),
 CONSTRAINT fk_leads_company FOREIGN KEY (company_id) REFERENCES companies(id),
 CONSTRAINT fk_leads_branch FOREIGN KEY (branch_id) REFERENCES branches(id),
 CONSTRAINT fk_leads_customer FOREIGN KEY (customer_id) REFERENCES customers(id),
 CONSTRAINT fk_leads_agent FOREIGN KEY (agent_id) REFERENCES agents(id)
) ENGINE=InnoDB;

CREATE TABLE IF NOT EXISTS lead_activities (
 id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY, company_id BIGINT UNSIGNED NOT NULL, lead_id BIGINT UNSIGNED NOT NULL,
 activity_type VARCHAR(100) NOT NULL, notes TEXT NULL, created_by BIGINT UNSIGNED NULL,
 created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
 CONSTRAINT fk_lead_activities_company FOREIGN KEY (company_id) REFERENCES companies(id),
 CONSTRAINT fk_lead_activities_lead FOREIGN KEY (lead_id) REFERENCES leads(id) ON DELETE CASCADE,
 CONSTRAINT fk_lead_activities_user FOREIGN KEY (created_by) REFERENCES users(id)
) ENGINE=InnoDB;

CREATE TABLE IF NOT EXISTS reservations (
 id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY, company_id BIGINT UNSIGNED NOT NULL, branch_id BIGINT UNSIGNED NULL,
 reservation_number VARCHAR(30) NOT NULL, customer_id BIGINT UNSIGNED NOT NULL, property_id BIGINT UNSIGNED NOT NULL,
 project_id BIGINT UNSIGNED NULL, agent_id BIGINT UNSIGNED NULL, reservation_date DATE NOT NULL,
 reservation_fee DECIMAL(16,2) NOT NULL DEFAULT 0, payment_method VARCHAR(50) NULL,
 payment_status ENUM('Unpaid','Partially Paid','Paid','Refunded') NOT NULL DEFAULT 'Unpaid',
 reservation_expiration DATETIME NULL,
 reservation_status ENUM('Pending','Reserved','Approved','Cancelled','Expired','Converted to Sale') NOT NULL DEFAULT 'Pending',
 remarks TEXT NULL, version INT UNSIGNED NOT NULL DEFAULT 1,
 created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP, updated_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
 UNIQUE KEY uq_reservation_number (company_id,reservation_number),
 CONSTRAINT fk_reservations_company FOREIGN KEY (company_id) REFERENCES companies(id),
 CONSTRAINT fk_reservations_branch FOREIGN KEY (branch_id) REFERENCES branches(id),
 CONSTRAINT fk_reservations_customer FOREIGN KEY (customer_id) REFERENCES customers(id),
 CONSTRAINT fk_reservations_property FOREIGN KEY (property_id) REFERENCES properties(id),
 CONSTRAINT fk_reservations_project FOREIGN KEY (project_id) REFERENCES projects(id),
 CONSTRAINT fk_reservations_agent FOREIGN KEY (agent_id) REFERENCES agents(id),
 UNIQUE KEY uq_reservation_active_property (property_id,reservation_status)
) ENGINE=InnoDB;

CREATE TABLE IF NOT EXISTS reservation_payments (
 id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY, company_id BIGINT UNSIGNED NOT NULL, reservation_id BIGINT UNSIGNED NOT NULL,
 amount DECIMAL(16,2) NOT NULL, payment_method VARCHAR(50) NOT NULL, reference_number VARCHAR(100) NULL,
 payment_date DATETIME NOT NULL, created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
 UNIQUE KEY uq_reservation_payment_reference (company_id,reference_number),
 CONSTRAINT fk_reservation_payments_company FOREIGN KEY (company_id) REFERENCES companies(id),
 CONSTRAINT fk_reservation_payments_reservation FOREIGN KEY (reservation_id) REFERENCES reservations(id)
) ENGINE=InnoDB;

CREATE TABLE IF NOT EXISTS payment_terms (
 id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY, company_id BIGINT UNSIGNED NOT NULL,
 term_code VARCHAR(30) NOT NULL, term_name VARCHAR(100) NOT NULL, down_payment_percent DECIMAL(7,4) NOT NULL DEFAULT 0,
 installment_months INT UNSIGNED NOT NULL DEFAULT 0, status ENUM('Active','Inactive') NOT NULL DEFAULT 'Active',
 created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP, updated_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
 UNIQUE KEY uq_payment_term (company_id,term_code),
 CONSTRAINT fk_payment_terms_company FOREIGN KEY (company_id) REFERENCES companies(id)
) ENGINE=InnoDB;

CREATE TABLE IF NOT EXISTS sales (
 id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY, company_id BIGINT UNSIGNED NOT NULL, branch_id BIGINT UNSIGNED NULL,
 sale_number VARCHAR(30) NOT NULL, customer_id BIGINT UNSIGNED NOT NULL, property_id BIGINT UNSIGNED NOT NULL,
 reservation_id BIGINT UNSIGNED NULL, agent_id BIGINT UNSIGNED NULL, payment_term_id BIGINT UNSIGNED NULL,
 sale_date DATE NOT NULL, selling_price DECIMAL(16,2) NOT NULL, discount_amount DECIMAL(16,2) NOT NULL DEFAULT 0,
 reservation_deduction DECIMAL(16,2) NOT NULL DEFAULT 0, down_payment DECIMAL(16,2) NOT NULL DEFAULT 0,
 remaining_balance DECIMAL(16,2) NOT NULL DEFAULT 0, sale_status ENUM('Draft','Pending','Approved','Cancelled','Completed') NOT NULL DEFAULT 'Pending',
 created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP, updated_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
 UNIQUE KEY uq_sale_number (company_id,sale_number),
 CONSTRAINT fk_sales_company FOREIGN KEY (company_id) REFERENCES companies(id),
 CONSTRAINT fk_sales_branch FOREIGN KEY (branch_id) REFERENCES branches(id),
 CONSTRAINT fk_sales_customer FOREIGN KEY (customer_id) REFERENCES customers(id),
 CONSTRAINT fk_sales_property FOREIGN KEY (property_id) REFERENCES properties(id),
 CONSTRAINT fk_sales_reservation FOREIGN KEY (reservation_id) REFERENCES reservations(id),
 CONSTRAINT fk_sales_agent FOREIGN KEY (agent_id) REFERENCES agents(id),
 CONSTRAINT fk_sales_payment_term FOREIGN KEY (payment_term_id) REFERENCES payment_terms(id)
) ENGINE=InnoDB;

CREATE TABLE IF NOT EXISTS sale_items (
 id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY, company_id BIGINT UNSIGNED NOT NULL, sale_id BIGINT UNSIGNED NOT NULL,
 description VARCHAR(255) NOT NULL, quantity DECIMAL(12,2) NOT NULL DEFAULT 1, unit_price DECIMAL(16,2) NOT NULL,
 amount DECIMAL(16,2) NOT NULL,
 CONSTRAINT fk_sale_items_company FOREIGN KEY (company_id) REFERENCES companies(id),
 CONSTRAINT fk_sale_items_sale FOREIGN KEY (sale_id) REFERENCES sales(id) ON DELETE CASCADE
) ENGINE=InnoDB;

CREATE TABLE IF NOT EXISTS sales_contracts (
 id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY, company_id BIGINT UNSIGNED NOT NULL, sale_id BIGINT UNSIGNED NOT NULL,
 contract_number VARCHAR(30) NOT NULL, contract_type VARCHAR(100) NOT NULL,
 contract_status ENUM('Draft','Issued','Signed','Cancelled') NOT NULL DEFAULT 'Draft',
 created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP, updated_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
 UNIQUE KEY uq_sales_contract_number (company_id,contract_number),
 CONSTRAINT fk_sales_contracts_company FOREIGN KEY (company_id) REFERENCES companies(id),
 CONSTRAINT fk_sales_contracts_sale FOREIGN KEY (sale_id) REFERENCES sales(id)
) ENGINE=InnoDB;
