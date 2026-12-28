USE tricore_realestate;

INSERT IGNORE INTO companies
 (id, company_code, company_name, legal_name, address, contact_number, email, logo_path, status)
VALUES
 (1, 'TRICORE', 'TRICORE CEBU IT SYSTEMS', 'TRICORE CEBU IT SYSTEMS',
  'Cebu, Philippines', '', '', '/Real Estate POS/public/assets/img/logo.svg', 'Active');

INSERT IGNORE INTO branches
 (id, company_id, branch_code, branch_name, address, status)
VALUES
 (1, 1, 'MAIN', 'Main Branch', 'Cebu, Philippines', 'Active');

INSERT IGNORE INTO users
 (id, company_id, full_name, username, email, password_hash, status)
VALUES
 (1, 1, 'System Administrator', 'admin', 'admin@tricore.local',
  '$2b$12$ltP846.2/m.h/SWjRkb/Zeidt5TkkYOP/Pq3S.hST3qck3x25sQO.', 'Active');

INSERT IGNORE INTO user_company_access (user_id, company_id, is_active) VALUES (1, 1, 1);
INSERT IGNORE INTO user_branch_access (user_id, branch_id, is_active) VALUES (1, 1, 1);

INSERT IGNORE INTO roles (id, company_id, role_name, description, status) VALUES
 (1, 1, 'Administrator', 'Full system access', 'Active');
INSERT IGNORE INTO user_roles (user_id, role_id) VALUES (1, 1);

INSERT IGNORE INTO modules (code, name, sort_order) VALUES
 ('dashboard','Dashboard',10), ('properties','Properties',20),
 ('projects','Projects',30), ('inventory','Inventory',40),
 ('customers','Customers',50), ('leads','Leads',60),
 ('agents','Agents',70), ('reservations','Reservations',80),
 ('sales','Sales',90), ('leasing','Leasing',100),
 ('payments','Payments',110), ('collections','Collections',120),
 ('commissions','Commissions',130), ('contracts','Contracts',140),
 ('accounting','Accounting',150), ('reports','Reports',160),
 ('users','Users',170), ('roles','Roles',180),
 ('settings','Settings',190), ('branches','Branches',200);

INSERT IGNORE INTO permissions (code, name) VALUES
 ('view','View'), ('add','Add'), ('edit','Edit'), ('delete','Delete'),
 ('approve','Approve'), ('print','Print'), ('export','Export'),
 ('cancel','Cancel'), ('restore','Restore');

INSERT IGNORE INTO role_permissions (role_id, module_id, permission_id)
SELECT 1, m.id, p.id FROM modules m CROSS JOIN permissions p;

INSERT IGNORE INTO document_sequences
 (company_id, branch_id, document_type, prefix, next_number, padding_length)
VALUES
 (1, 1, 'reservation', 'RES-', 1, 6),
 (1, 1, 'sale', 'SALE-', 1, 6),
 (1, 1, 'receipt', 'RCPT-', 1, 6),
 (1, 1, 'lease', 'LEASE-', 1, 6);
