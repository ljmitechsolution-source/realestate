USE tricore_realestate;

CREATE TABLE IF NOT EXISTS projects (
  id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  company_id BIGINT UNSIGNED NOT NULL,
  branch_id BIGINT UNSIGNED NULL,
  project_code VARCHAR(30) NOT NULL,
  project_name VARCHAR(150) NOT NULL,
  developer VARCHAR(150) NULL,
  location VARCHAR(255) NULL,
  description TEXT NULL,
  project_status ENUM('Planning','Active','Completed','Inactive') NOT NULL DEFAULT 'Planning',
  start_date DATE NULL,
  target_completion_date DATE NULL,
  project_manager VARCHAR(150) NULL,
  created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  updated_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  UNIQUE KEY uq_project_code (company_id, project_code),
  CONSTRAINT fk_projects_company FOREIGN KEY (company_id) REFERENCES companies(id),
  CONSTRAINT fk_projects_branch FOREIGN KEY (branch_id) REFERENCES branches(id),
  INDEX idx_projects_company_status (company_id, project_status)
) ENGINE=InnoDB;

CREATE TABLE IF NOT EXISTS project_phases (
  id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  company_id BIGINT UNSIGNED NOT NULL,
  project_id BIGINT UNSIGNED NOT NULL,
  phase_code VARCHAR(30) NOT NULL,
  phase_name VARCHAR(150) NOT NULL,
  created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  updated_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  UNIQUE KEY uq_project_phase (project_id, phase_code),
  CONSTRAINT fk_project_phases_company FOREIGN KEY (company_id) REFERENCES companies(id),
  CONSTRAINT fk_project_phases_project FOREIGN KEY (project_id) REFERENCES projects(id) ON DELETE CASCADE
) ENGINE=InnoDB;

CREATE TABLE IF NOT EXISTS property_types (
  id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  company_id BIGINT UNSIGNED NULL,
  type_name VARCHAR(100) NOT NULL,
  status ENUM('Active','Inactive') NOT NULL DEFAULT 'Active',
  created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  updated_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  UNIQUE KEY uq_property_type (company_id, type_name),
  CONSTRAINT fk_property_types_company FOREIGN KEY (company_id) REFERENCES companies(id)
) ENGINE=InnoDB;

CREATE TABLE IF NOT EXISTS properties (
  id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  company_id BIGINT UNSIGNED NOT NULL,
  branch_id BIGINT UNSIGNED NULL,
  project_id BIGINT UNSIGNED NULL,
  property_type_id BIGINT UNSIGNED NULL,
  property_code VARCHAR(30) NOT NULL,
  property_name VARCHAR(150) NOT NULL,
  location VARCHAR(255) NULL,
  complete_address TEXT NULL,
  province VARCHAR(100) NULL,
  city VARCHAR(100) NULL,
  barangay VARCHAR(100) NULL,
  block_number VARCHAR(30) NULL,
  lot_number VARCHAR(30) NULL,
  floor_number VARCHAR(30) NULL,
  unit_number VARCHAR(30) NULL,
  lot_area DECIMAL(12,2) NULL,
  floor_area DECIMAL(12,2) NULL,
  bedrooms INT UNSIGNED NULL,
  bathrooms INT UNSIGNED NULL,
  parking_spaces INT UNSIGNED NULL,
  selling_price DECIMAL(16,2) NOT NULL DEFAULT 0,
  rental_price DECIMAL(16,2) NOT NULL DEFAULT 0,
  reservation_fee DECIMAL(16,2) NOT NULL DEFAULT 0,
  description TEXT NULL,
  features TEXT NULL,
  assigned_agent_id BIGINT UNSIGNED NULL,
  owner_customer_id BIGINT UNSIGNED NULL,
  status ENUM('Available','Reserved','For Sale','For Rent','Sold','Rented','Under Maintenance','Inactive') NOT NULL DEFAULT 'Available',
  version INT UNSIGNED NOT NULL DEFAULT 1,
  created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  updated_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  UNIQUE KEY uq_property_code (company_id, property_code),
  CONSTRAINT fk_properties_company FOREIGN KEY (company_id) REFERENCES companies(id),
  CONSTRAINT fk_properties_branch FOREIGN KEY (branch_id) REFERENCES branches(id),
  CONSTRAINT fk_properties_project FOREIGN KEY (project_id) REFERENCES projects(id),
  CONSTRAINT fk_properties_type FOREIGN KEY (property_type_id) REFERENCES property_types(id),
  INDEX idx_properties_company_status (company_id, status),
  INDEX idx_properties_project_status (project_id, status)
) ENGINE=InnoDB;

CREATE TABLE IF NOT EXISTS property_images (
  id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  company_id BIGINT UNSIGNED NOT NULL,
  property_id BIGINT UNSIGNED NOT NULL,
  file_path VARCHAR(255) NOT NULL,
  file_name VARCHAR(255) NOT NULL,
  is_primary TINYINT(1) NOT NULL DEFAULT 0,
  sort_order INT UNSIGNED NOT NULL DEFAULT 0,
  created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  updated_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  CONSTRAINT fk_property_images_company FOREIGN KEY (company_id) REFERENCES companies(id),
  CONSTRAINT fk_property_images_property FOREIGN KEY (property_id) REFERENCES properties(id) ON DELETE CASCADE
) ENGINE=InnoDB;

CREATE TABLE IF NOT EXISTS property_documents (
  id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  company_id BIGINT UNSIGNED NOT NULL,
  property_id BIGINT UNSIGNED NOT NULL,
  document_name VARCHAR(150) NOT NULL,
  file_path VARCHAR(255) NOT NULL,
  file_type VARCHAR(100) NULL,
  created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  updated_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  CONSTRAINT fk_property_documents_company FOREIGN KEY (company_id) REFERENCES companies(id),
  CONSTRAINT fk_property_documents_property FOREIGN KEY (property_id) REFERENCES properties(id) ON DELETE CASCADE
) ENGINE=InnoDB;

CREATE TABLE IF NOT EXISTS property_status_history (
  id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  company_id BIGINT UNSIGNED NOT NULL,
  property_id BIGINT UNSIGNED NOT NULL,
  previous_status VARCHAR(30) NULL,
  new_status VARCHAR(30) NOT NULL,
  reason TEXT NULL,
  changed_by BIGINT UNSIGNED NULL,
  created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  CONSTRAINT fk_property_history_company FOREIGN KEY (company_id) REFERENCES companies(id),
  CONSTRAINT fk_property_history_property FOREIGN KEY (property_id) REFERENCES properties(id) ON DELETE CASCADE,
  CONSTRAINT fk_property_history_user FOREIGN KEY (changed_by) REFERENCES users(id),
  INDEX idx_property_history_property_created (property_id, created_at)
) ENGINE=InnoDB;

INSERT IGNORE INTO property_types (company_id, type_name) VALUES
 (1,'Residential House'),(1,'Residential Lot'),(1,'Condominium'),
 (1,'Apartment'),(1,'Commercial Space'),(1,'Commercial Lot'),
 (1,'Office Space'),(1,'Warehouse'),(1,'Agricultural Land'),
 (1,'Industrial Property'),(1,'Parking Space'),(1,'Other Property');
