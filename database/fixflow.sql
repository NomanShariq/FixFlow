-- FixFlow - Smart Property Maintenance Management Platform
-- Database: fixflow_db | MySQL 8.0+ | utf8mb4
-- Demo data is clearly marked and uses the password: DemoPass123!

CREATE DATABASE IF NOT EXISTS fixflow_db CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
USE fixflow_db;

SET FOREIGN_KEY_CHECKS = 0;
DROP TABLE IF EXISTS contact_messages;
DROP TABLE IF EXISTS activity_logs;
DROP TABLE IF EXISTS maintenance_expenses;
DROP TABLE IF EXISTS notifications;
DROP TABLE IF EXISTS messages;
DROP TABLE IF EXISTS maintenance_updates;
DROP TABLE IF EXISTS technician_assignments;
DROP TABLE IF EXISTS request_attachments;
DROP TABLE IF EXISTS maintenance_requests;
DROP TABLE IF EXISTS tenant_assignments;
DROP TABLE IF EXISTS property_units;
DROP TABLE IF EXISTS properties;
DROP TABLE IF EXISTS maintenance_categories;
DROP TABLE IF EXISTS platform_settings;
DROP TABLE IF EXISTS users;
SET FOREIGN_KEY_CHECKS = 1;

CREATE TABLE users (
  id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  full_name VARCHAR(120) NOT NULL,
  email VARCHAR(190) NOT NULL,
  phone VARCHAR(30) DEFAULT NULL,
  password_hash VARCHAR(255) NOT NULL,
  role ENUM('tenant','landlord','technician','admin') NOT NULL DEFAULT 'tenant',
  avatar VARCHAR(255) DEFAULT NULL,
  status ENUM('active','inactive') NOT NULL DEFAULT 'active',
  last_login_at DATETIME DEFAULT NULL,
  created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  updated_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  UNIQUE KEY uq_users_email (email),
  KEY idx_users_role_status (role, status)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE platform_settings (
  setting_key VARCHAR(80) PRIMARY KEY,
  setting_value TEXT NOT NULL,
  updated_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE maintenance_categories (
  id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  name VARCHAR(80) NOT NULL,
  slug VARCHAR(80) NOT NULL,
  icon VARCHAR(60) NOT NULL DEFAULT 'bi-tools',
  sort_order SMALLINT UNSIGNED NOT NULL DEFAULT 0,
  is_active TINYINT(1) NOT NULL DEFAULT 1,
  created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  updated_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  UNIQUE KEY uq_categories_slug (slug),
  UNIQUE KEY uq_categories_name (name)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE properties (
  id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  landlord_id INT UNSIGNED NOT NULL,
  name VARCHAR(160) NOT NULL,
  address VARCHAR(255) NOT NULL,
  city VARCHAR(100) NOT NULL,
  property_type ENUM('Apartment Building','Townhouse','Single Family Home','Commercial','Condo') NOT NULL DEFAULT 'Apartment Building',
  total_units SMALLINT UNSIGNED NOT NULL DEFAULT 1,
  description TEXT DEFAULT NULL,
  image VARCHAR(255) DEFAULT NULL,
  status ENUM('active','inactive','under_maintenance') NOT NULL DEFAULT 'active',
  created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  updated_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  KEY idx_properties_landlord (landlord_id),
  KEY idx_properties_city (city),
  CONSTRAINT fk_properties_landlord FOREIGN KEY (landlord_id) REFERENCES users(id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE property_units (
  id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  property_id INT UNSIGNED NOT NULL,
  unit_number VARCHAR(30) NOT NULL,
  bedrooms TINYINT UNSIGNED NOT NULL DEFAULT 1,
  bathrooms DECIMAL(3,1) NOT NULL DEFAULT 1.0,
  rent_amount DECIMAL(10,2) NOT NULL DEFAULT 0.00,
  status ENUM('vacant','occupied','maintenance') NOT NULL DEFAULT 'vacant',
  created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  updated_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  UNIQUE KEY uq_unit_per_property (property_id, unit_number),
  KEY idx_units_status (status),
  CONSTRAINT fk_units_property FOREIGN KEY (property_id) REFERENCES properties(id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE tenant_assignments (
  id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  unit_id INT UNSIGNED NOT NULL,
  tenant_id INT UNSIGNED NOT NULL,
  assigned_by INT UNSIGNED DEFAULT NULL,
  start_date DATE NOT NULL,
  end_date DATE DEFAULT NULL,
  status ENUM('active','ended') NOT NULL DEFAULT 'active',
  created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  updated_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  KEY idx_assignments_unit (unit_id, status),
  KEY idx_assignments_tenant (tenant_id, status),
  CONSTRAINT fk_assignments_unit FOREIGN KEY (unit_id) REFERENCES property_units(id) ON DELETE CASCADE,
  CONSTRAINT fk_assignments_tenant FOREIGN KEY (tenant_id) REFERENCES users(id) ON DELETE CASCADE,
  CONSTRAINT fk_assignments_by FOREIGN KEY (assigned_by) REFERENCES users(id) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE maintenance_requests (
  id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  property_id INT UNSIGNED NOT NULL,
  unit_id INT UNSIGNED DEFAULT NULL,
  tenant_id INT UNSIGNED NOT NULL,
  category_id INT UNSIGNED DEFAULT NULL,
  title VARCHAR(180) NOT NULL,
  description TEXT NOT NULL,
  additional_notes TEXT DEFAULT NULL,
  priority ENUM('low','medium','high','urgent') NOT NULL DEFAULT 'medium',
  status ENUM('submitted','under_review','approved','assigned','in_progress','completed','rejected') NOT NULL DEFAULT 'submitted',
  ai_summary TEXT DEFAULT NULL,
  ai_mode ENUM('ai','demo') DEFAULT NULL,
  rejection_reason VARCHAR(500) DEFAULT NULL,
  approved_at DATETIME DEFAULT NULL,
  completed_at DATETIME DEFAULT NULL,
  created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  updated_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  KEY idx_requests_property (property_id),
  KEY idx_requests_tenant (tenant_id),
  KEY idx_requests_status (status),
  KEY idx_requests_priority (priority),
  KEY idx_requests_created (created_at),
  CONSTRAINT fk_requests_property FOREIGN KEY (property_id) REFERENCES properties(id) ON DELETE CASCADE,
  CONSTRAINT fk_requests_unit FOREIGN KEY (unit_id) REFERENCES property_units(id) ON DELETE SET NULL,
  CONSTRAINT fk_requests_tenant FOREIGN KEY (tenant_id) REFERENCES users(id) ON DELETE CASCADE,
  CONSTRAINT fk_requests_category FOREIGN KEY (category_id) REFERENCES maintenance_categories(id) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE request_attachments (
  id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  request_id INT UNSIGNED NOT NULL,
  uploaded_by INT UNSIGNED NOT NULL,
  file_path VARCHAR(255) NOT NULL,
  original_name VARCHAR(255) NOT NULL,
  mime_type VARCHAR(100) NOT NULL,
  file_size INT UNSIGNED NOT NULL DEFAULT 0,
  kind ENUM('issue','before','after','evidence') NOT NULL DEFAULT 'issue',
  created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  KEY idx_attachments_request (request_id),
  CONSTRAINT fk_attachments_request FOREIGN KEY (request_id) REFERENCES maintenance_requests(id) ON DELETE CASCADE,
  CONSTRAINT fk_attachments_user FOREIGN KEY (uploaded_by) REFERENCES users(id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE technician_assignments (
  id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  request_id INT UNSIGNED NOT NULL,
  technician_id INT UNSIGNED NOT NULL,
  assigned_by INT UNSIGNED DEFAULT NULL,
  status ENUM('assigned','accepted','in_progress','completed') NOT NULL DEFAULT 'assigned',
  notes TEXT DEFAULT NULL,
  assigned_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  accepted_at DATETIME DEFAULT NULL,
  started_at DATETIME DEFAULT NULL,
  completed_at DATETIME DEFAULT NULL,
  created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  updated_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  UNIQUE KEY uq_assignment_request (request_id),
  KEY idx_assignment_technician (technician_id, status),
  CONSTRAINT fk_assignment_request FOREIGN KEY (request_id) REFERENCES maintenance_requests(id) ON DELETE CASCADE,
  CONSTRAINT fk_assignment_technician FOREIGN KEY (technician_id) REFERENCES users(id) ON DELETE CASCADE,
  CONSTRAINT fk_assignment_by FOREIGN KEY (assigned_by) REFERENCES users(id) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE maintenance_updates (
  id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  request_id INT UNSIGNED NOT NULL,
  user_id INT UNSIGNED DEFAULT NULL,
  type ENUM('status','note','approval','rejection','assignment','completion','system') NOT NULL DEFAULT 'note',
  message TEXT NOT NULL,
  created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  KEY idx_updates_request (request_id, created_at),
  CONSTRAINT fk_updates_request FOREIGN KEY (request_id) REFERENCES maintenance_requests(id) ON DELETE CASCADE,
  CONSTRAINT fk_updates_user FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE messages (
  id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  request_id INT UNSIGNED NOT NULL,
  sender_id INT UNSIGNED NOT NULL,
  receiver_id INT UNSIGNED NOT NULL,
  body TEXT NOT NULL,
  read_at DATETIME DEFAULT NULL,
  created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  KEY idx_messages_request (request_id, created_at),
  KEY idx_messages_receiver (receiver_id, read_at),
  CONSTRAINT fk_messages_request FOREIGN KEY (request_id) REFERENCES maintenance_requests(id) ON DELETE CASCADE,
  CONSTRAINT fk_messages_sender FOREIGN KEY (sender_id) REFERENCES users(id) ON DELETE CASCADE,
  CONSTRAINT fk_messages_receiver FOREIGN KEY (receiver_id) REFERENCES users(id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE notifications (
  id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  user_id INT UNSIGNED NOT NULL,
  type VARCHAR(50) NOT NULL DEFAULT 'system',
  title VARCHAR(180) NOT NULL,
  body TEXT NOT NULL,
  link VARCHAR(255) DEFAULT NULL,
  read_at DATETIME DEFAULT NULL,
  created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  KEY idx_notifications_user (user_id, read_at, created_at),
  CONSTRAINT fk_notifications_user FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE maintenance_expenses (
  id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  landlord_id INT UNSIGNED NOT NULL,
  property_id INT UNSIGNED NOT NULL,
  request_id INT UNSIGNED DEFAULT NULL,
  category VARCHAR(80) NOT NULL DEFAULT 'General',
  vendor VARCHAR(120) DEFAULT NULL,
  description VARCHAR(500) DEFAULT NULL,
  amount DECIMAL(10,2) NOT NULL,
  expense_date DATE NOT NULL,
  created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  updated_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  KEY idx_expenses_landlord (landlord_id, expense_date),
  KEY idx_expenses_property (property_id),
  CONSTRAINT fk_expenses_landlord FOREIGN KEY (landlord_id) REFERENCES users(id) ON DELETE CASCADE,
  CONSTRAINT fk_expenses_property FOREIGN KEY (property_id) REFERENCES properties(id) ON DELETE CASCADE,
  CONSTRAINT fk_expenses_request FOREIGN KEY (request_id) REFERENCES maintenance_requests(id) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE activity_logs (
  id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  user_id INT UNSIGNED DEFAULT NULL,
  action VARCHAR(80) NOT NULL,
  entity_type VARCHAR(60) DEFAULT NULL,
  entity_id INT UNSIGNED DEFAULT NULL,
  description VARCHAR(500) NOT NULL,
  ip_address VARCHAR(45) DEFAULT NULL,
  created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  KEY idx_activity_user (user_id),
  KEY idx_activity_created (created_at),
  CONSTRAINT fk_activity_user FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE contact_messages (
  id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  name VARCHAR(120) NOT NULL,
  email VARCHAR(190) NOT NULL,
  subject VARCHAR(180) NOT NULL,
  message TEXT NOT NULL,
  status ENUM('new','read') NOT NULL DEFAULT 'new',
  created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  KEY idx_contact_status (status)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- DEMO DATA ------------------------------------------------------------
-- Password for every demo account: DemoPass123!
SET @demo_hash = '$2y$10$rz0W9BBDU7lCijajO7MsIOq67nKZDXKRwtR7tg/dYq.tBPvMuNlJK';

INSERT INTO platform_settings (setting_key, setting_value) VALUES
('platform_name', 'FixFlow'),
('support_email', 'support@fixflow.demo'),
('currency_symbol', '$'),
('maintenance_sla_hours', '24'),
('allow_public_registration', '1');

INSERT INTO maintenance_categories (id, name, slug, icon, sort_order) VALUES
(1, 'Plumbing', 'plumbing', 'bi-droplet', 1),
(2, 'Electrical', 'electrical', 'bi-lightning-charge', 2),
(3, 'HVAC', 'hvac', 'bi-thermometer-half', 3),
(4, 'Painting', 'painting', 'bi-brush', 4),
(5, 'Cleaning', 'cleaning', 'bi-stars', 5),
(6, 'Structural', 'structural', 'bi-bricks', 6),
(7, 'Appliances', 'appliances', 'bi-plug', 7),
(8, 'Other', 'other', 'bi-three-dots', 8);

INSERT INTO users (id, full_name, email, phone, password_hash, role, created_at) VALUES
(1, 'Avery Morgan', 'admin@fixflow.demo', '(555) 100-0100', @demo_hash, 'admin', DATE_SUB(NOW(), INTERVAL 240 DAY)),
(2, 'Sarah Mitchell', 'landlord@fixflow.demo', '(555) 200-0200', @demo_hash, 'landlord', DATE_SUB(NOW(), INTERVAL 230 DAY)),
(3, 'Daniel Okafor', 'daniel@fixflow.demo', '(555) 201-0300', @demo_hash, 'landlord', DATE_SUB(NOW(), INTERVAL 200 DAY)),
(4, 'Emma Collins', 'tenant@fixflow.demo', '(555) 300-0400', @demo_hash, 'tenant', DATE_SUB(NOW(), INTERVAL 180 DAY)),
(5, 'James Carter', 'james@fixflow.demo', '(555) 301-0500', @demo_hash, 'tenant', DATE_SUB(NOW(), INTERVAL 160 DAY)),
(6, 'Priya Nair', 'priya@fixflow.demo', '(555) 302-0600', @demo_hash, 'tenant', DATE_SUB(NOW(), INTERVAL 140 DAY)),
(7, 'Lucas Meyer', 'lucas@fixflow.demo', '(555) 303-0700', @demo_hash, 'tenant', DATE_SUB(NOW(), INTERVAL 120 DAY)),
(8, 'Marcus Rivera', 'marcus@fixflow.demo', '(555) 400-0800', @demo_hash, 'technician', DATE_SUB(NOW(), INTERVAL 220 DAY)),
(9, 'Sophie Laurent', 'sophie@fixflow.demo', '(555) 401-0900', @demo_hash, 'technician', DATE_SUB(NOW(), INTERVAL 190 DAY)),
(10, 'Ethan Brooks', 'ethan@fixflow.demo', '(555) 402-1000', @demo_hash, 'technician', DATE_SUB(NOW(), INTERVAL 150 DAY));

INSERT INTO properties (id, landlord_id, name, address, city, property_type, total_units, description, image, status, created_at) VALUES
(1, 2, 'Maple Court Residences', '128 Maple Avenue', 'Portland, OR', 'Apartment Building', 4, 'A calm, beautifully landscaped four-unit residence with bright interiors and a walkable neighborhood.', 'assets/images/property-apartment.jpg', 'active', DATE_SUB(NOW(), INTERVAL 220 DAY)),
(2, 2, 'The Hartwell Townhomes', '44 Hartwell Lane', 'Austin, TX', 'Townhouse', 3, 'Three spacious townhomes with private patios, modern finishes and easy access to the city trail network.', 'assets/images/property-townhome.jpg', 'active', DATE_SUB(NOW(), INTERVAL 170 DAY)),
(3, 3, 'Oakline Residences', '905 Oakline Boulevard', 'Denver, CO', 'Apartment Building', 3, 'Contemporary urban apartments designed for comfortable, low-maintenance city living.', 'assets/images/hero-home.jpg', 'active', DATE_SUB(NOW(), INTERVAL 150 DAY)),
(4, 3, 'Cedar & Vine Lofts', '210 Cedar Street', 'Seattle, WA', 'Condo', 2, 'Two boutique loft-style homes with generous windows, warm timber details and a shared courtyard.', 'assets/images/property-interior.jpg', 'active', DATE_SUB(NOW(), INTERVAL 95 DAY));

INSERT INTO property_units (id, property_id, unit_number, bedrooms, bathrooms, rent_amount, status) VALUES
(1, 1, '1A', 2, 1.5, 1850.00, 'occupied'),
(2, 1, '1B', 1, 1.0, 1420.00, 'occupied'),
(3, 1, '2A', 2, 1.5, 1890.00, 'vacant'),
(4, 1, '2B', 2, 2.0, 2020.00, 'vacant'),
(5, 2, '12', 3, 2.5, 2650.00, 'occupied'),
(6, 2, '14', 3, 2.5, 2720.00, 'occupied'),
(7, 2, '16', 3, 2.5, 2690.00, 'vacant'),
(8, 3, '7A', 2, 2.0, 2150.00, 'occupied'),
(9, 3, '7B', 1, 1.0, 1680.00, 'vacant'),
(10, 3, '8A', 2, 2.0, 2210.00, 'vacant'),
(11, 4, 'L1', 1, 1.5, 1980.00, 'vacant'),
(12, 4, 'L2', 1, 1.5, 2040.00, 'vacant');

INSERT INTO tenant_assignments (id, unit_id, tenant_id, assigned_by, start_date, status) VALUES
(1, 1, 4, 2, DATE_SUB(CURDATE(), INTERVAL 180 DAY), 'active'),
(2, 2, 5, 2, DATE_SUB(CURDATE(), INTERVAL 160 DAY), 'active'),
(3, 6, 6, 2, DATE_SUB(CURDATE(), INTERVAL 140 DAY), 'active'),
(4, 8, 7, 3, DATE_SUB(CURDATE(), INTERVAL 120 DAY), 'active');

-- DEMO maintenance requests across every workflow status
INSERT INTO maintenance_requests (id, property_id, unit_id, tenant_id, category_id, title, description, additional_notes, priority, status, ai_summary, ai_mode, rejection_reason, approved_at, completed_at, created_at, updated_at) VALUES
(1, 1, 1, 4, 1, 'Water leaking under the kitchen sink', 'Water is leaking from the kitchen pipe and collecting under the sink. The cabinet floor is wet and the leak gets worse when the tap runs.', 'Please bring a replacement washer and check the trap.', 'urgent', 'completed', 'Kitchen sink pipe is leaking into the cabinet below, worsening while the tap runs. Tenant requests a washer and trap inspection. Urgent plumbing issue.', 'demo', NULL, DATE_SUB(NOW(), INTERVAL 164 DAY), DATE_SUB(NOW(), INTERVAL 160 DAY), DATE_SUB(NOW(), INTERVAL 165 DAY), DATE_SUB(NOW(), INTERVAL 160 DAY)),
(2, 1, 2, 5, 2, 'Living room outlet sparking', 'There are sparks coming from the electrical socket beside the TV unit whenever I plug something in. It smells faintly burnt.', 'The outlet is on the wall opposite the balcony door.', 'urgent', 'in_progress', 'Electrical socket in the living room sparks when used and smells burnt. Keep the circuit off until a technician inspects it. Urgent electrical safety issue.', 'demo', NULL, DATE_SUB(NOW(), INTERVAL 2 DAY), NULL, DATE_SUB(NOW(), INTERVAL 3 DAY), DATE_SUB(NOW(), INTERVAL 1 DAY)),
(3, 2, 6, 6, 3, 'Air conditioning not cooling', 'The air conditioning runs all afternoon but the townhouse stays warm. The air from the vents feels like room temperature.', 'Upstairs vents are the weakest.', 'high', 'assigned', 'Air conditioning runs but does not cool the townhouse; airflow is weakest upstairs. High-priority HVAC inspection needed.', 'demo', NULL, DATE_SUB(NOW(), INTERVAL 4 DAY), NULL, DATE_SUB(NOW(), INTERVAL 5 DAY), DATE_SUB(NOW(), INTERVAL 1 DAY)),
(4, 3, 8, 7, 7, 'Dishwasher door will not latch', 'The dishwasher door springs open during a cycle. The latch does not click shut and water splashes onto the floor.', NULL, 'low', 'submitted', 'Dishwasher door fails to latch and opens during a cycle, splashing water. Low-priority appliance repair requested.', 'demo', NULL, NULL, NULL, DATE_SUB(NOW(), INTERVAL 1 DAY), DATE_SUB(NOW(), INTERVAL 1 DAY)),
(5, 1, 1, 4, 1, 'Bathroom faucet dripping constantly', 'The bathroom basin tap drips day and night. It is wasting water and the sound is noticeable at night.', 'It is the cold tap.', 'medium', 'approved', 'Bathroom basin cold tap drips continuously, wasting water and disturbing sleep. Medium-priority plumbing repair approved.', 'demo', NULL, DATE_SUB(NOW(), INTERVAL 6 DAY), NULL, DATE_SUB(NOW(), INTERVAL 8 DAY), DATE_SUB(NOW(), INTERVAL 6 DAY)),
(6, 1, 2, 5, 4, 'Repaint entire apartment bright yellow', 'I would like the whole apartment repainted bright yellow at the landlord expense because I think it would look more cheerful.', NULL, 'low', 'rejected', 'Tenant requests a full apartment repaint in bright yellow. This is a cosmetic preference rather than a maintenance fault.', 'demo', 'Cosmetic color changes are not covered as routine maintenance. Please review the decorative policy in your tenancy agreement or contact us to discuss an approved alteration.', NULL, NULL, DATE_SUB(NOW(), INTERVAL 12 DAY), DATE_SUB(NOW(), INTERVAL 11 DAY)),
(7, 2, 6, 6, 6, 'Crack in patio wall', 'I noticed a thin crack running down the outside patio wall after the recent rain. It does not look urgent but I want it checked.', 'Visible from the back patio, left side.', 'medium', 'under_review', 'Hairline crack appeared on the outside patio wall after rain. Tenant requests an inspection for possible structural movement. Medium priority.', 'demo', NULL, NULL, NULL, DATE_SUB(NOW(), INTERVAL 2 DAY), DATE_SUB(NOW(), INTERVAL 1 DAY)),
(8, 3, 8, 7, 2, 'Bedroom ceiling fan making noise', 'The bedroom ceiling fan rattles on the medium and high settings. It still spins but the noise makes it hard to sleep.', NULL, 'medium', 'submitted', 'Bedroom ceiling fan rattles at medium and high speed and disturbs sleep. Medium-priority electrical inspection requested.', 'demo', NULL, NULL, NULL, DATE_SUB(NOW(), INTERVAL 1 DAY), DATE_SUB(NOW(), INTERVAL 1 DAY)),
(9, 1, 1, 4, 6, 'Bedroom window latch stuck', 'The latch on the bedroom window will not turn. The window is closed but I cannot open it for ventilation.', NULL, 'low', 'completed', 'Bedroom window latch is seized, preventing the window from opening for ventilation. Low-priority structural repair completed.', 'demo', NULL, DATE_SUB(NOW(), INTERVAL 44 DAY), DATE_SUB(NOW(), INTERVAL 42 DAY), DATE_SUB(NOW(), INTERVAL 45 DAY), DATE_SUB(NOW(), INTERVAL 42 DAY)),
(10, 2, 6, 6, 7, 'Garbage disposal jammed', 'The kitchen garbage disposal hums but does not turn. I already pressed the reset button and it still will not work.', NULL, 'medium', 'completed', 'Kitchen garbage disposal hums without turning after a reset attempt. Medium-priority appliance repair completed.', 'demo', NULL, DATE_SUB(NOW(), INTERVAL 13 DAY), DATE_SUB(NOW(), INTERVAL 12 DAY), DATE_SUB(NOW(), INTERVAL 15 DAY), DATE_SUB(NOW(), INTERVAL 12 DAY)),
(11, 3, 8, 7, 1, 'Water heater pilot light keeps going out', 'The water heater pilot light goes out every few hours. We currently have no hot water in the unit.', 'The heater is in the hallway utility closet.', 'high', 'in_progress', 'Water heater pilot light repeatedly extinguishes and the unit has no hot water. High-priority plumbing and appliance repair underway.', 'demo', NULL, DATE_SUB(NOW(), INTERVAL 5 DAY), NULL, DATE_SUB(NOW(), INTERVAL 6 DAY), DATE_SUB(NOW(), INTERVAL 4 DAY)),
(12, 1, 2, 5, 2, 'Hallway smoke detector chirping', 'The hallway smoke detector chirps every minute. I replaced the battery but the chirping continues.', NULL, 'low', 'completed', 'Hallway smoke detector continues to chirp after a battery replacement. Low-priority electrical check completed.', 'demo', NULL, DATE_SUB(NOW(), INTERVAL 73 DAY), DATE_SUB(NOW(), INTERVAL 71 DAY), DATE_SUB(NOW(), INTERVAL 75 DAY), DATE_SUB(NOW(), INTERVAL 71 DAY)),
(13, 2, 6, 6, 4, 'Living room accent wall repainting', 'The paint on the living room accent wall is peeling near the window. The landlord approved repainting this wall during the tenancy review.', NULL, 'medium', 'completed', 'Living room accent wall paint is peeling near the window. Approved repainting completed at medium priority.', 'demo', NULL, DATE_SUB(NOW(), INTERVAL 108 DAY), DATE_SUB(NOW(), INTERVAL 105 DAY), DATE_SUB(NOW(), INTERVAL 110 DAY), DATE_SUB(NOW(), INTERVAL 105 DAY)),
(14, 1, 1, 4, 3, 'Heating unit blowing cold air', 'The heating unit turns on but only blows cold air. The apartment is very cold in the evenings.', NULL, 'high', 'completed', 'Heating unit runs but only blows cold air, leaving the apartment cold in the evenings. High-priority HVAC repair completed.', 'demo', NULL, DATE_SUB(NOW(), INTERVAL 189 DAY), DATE_SUB(NOW(), INTERVAL 186 DAY), DATE_SUB(NOW(), INTERVAL 190 DAY), DATE_SUB(NOW(), INTERVAL 186 DAY)),
(15, 3, 8, 7, 7, 'Oven temperature inaccurate', 'The oven burns food even on low settings. The temperature dial seems to be off by a large amount.', NULL, 'medium', 'completed', 'Oven overheats and burns food even at low settings, suggesting a faulty temperature control. Medium-priority appliance repair completed.', 'demo', NULL, DATE_SUB(NOW(), INTERVAL 129 DAY), DATE_SUB(NOW(), INTERVAL 127 DAY), DATE_SUB(NOW(), INTERVAL 130 DAY), DATE_SUB(NOW(), INTERVAL 127 DAY));

INSERT INTO technician_assignments (request_id, technician_id, assigned_by, status, notes, assigned_at, accepted_at, started_at, completed_at) VALUES
(1, 8, 2, 'completed', 'Replaced the compression washer and tightened the trap connection.', DATE_SUB(NOW(), INTERVAL 164 DAY), DATE_SUB(NOW(), INTERVAL 163 DAY), DATE_SUB(NOW(), INTERVAL 162 DAY), DATE_SUB(NOW(), INTERVAL 160 DAY)),
(2, 9, 2, 'in_progress', 'Circuit isolated. Replacement outlet ordered.', DATE_SUB(NOW(), INTERVAL 2 DAY), DATE_SUB(NOW(), INTERVAL 2 DAY), DATE_SUB(NOW(), INTERVAL 1 DAY), NULL),
(3, 10, 2, 'assigned', NULL, DATE_SUB(NOW(), INTERVAL 1 DAY), NULL, NULL, NULL),
(9, 10, 2, 'completed', 'Latch mechanism cleaned and lubricated.', DATE_SUB(NOW(), INTERVAL 44 DAY), DATE_SUB(NOW(), INTERVAL 44 DAY), DATE_SUB(NOW(), INTERVAL 43 DAY), DATE_SUB(NOW(), INTERVAL 42 DAY)),
(10, 8, 2, 'completed', 'Cleared obstruction from the flywheel and reset disposal.', DATE_SUB(NOW(), INTERVAL 13 DAY), DATE_SUB(NOW(), INTERVAL 13 DAY), DATE_SUB(NOW(), INTERVAL 12 DAY), DATE_SUB(NOW(), INTERVAL 12 DAY)),
(11, 9, 3, 'in_progress', 'Thermocouple replaced; monitoring for stable pilot flame.', DATE_SUB(NOW(), INTERVAL 5 DAY), DATE_SUB(NOW(), INTERVAL 5 DAY), DATE_SUB(NOW(), INTERVAL 4 DAY), NULL),
(12, 8, 2, 'completed', 'Replaced detector head and tested alarm.', DATE_SUB(NOW(), INTERVAL 73 DAY), DATE_SUB(NOW(), INTERVAL 73 DAY), DATE_SUB(NOW(), INTERVAL 72 DAY), DATE_SUB(NOW(), INTERVAL 71 DAY)),
(13, 10, 2, 'completed', 'Prepared wall and applied two coats of approved finish.', DATE_SUB(NOW(), INTERVAL 108 DAY), DATE_SUB(NOW(), INTERVAL 107 DAY), DATE_SUB(NOW(), INTERVAL 107 DAY), DATE_SUB(NOW(), INTERVAL 105 DAY)),
(14, 8, 2, 'completed', 'Replaced faulty blower motor capacitor.', DATE_SUB(NOW(), INTERVAL 189 DAY), DATE_SUB(NOW(), INTERVAL 188 DAY), DATE_SUB(NOW(), INTERVAL 187 DAY), DATE_SUB(NOW(), INTERVAL 186 DAY)),
(15, 10, 3, 'completed', 'Replaced oven thermostat probe.', DATE_SUB(NOW(), INTERVAL 129 DAY), DATE_SUB(NOW(), INTERVAL 129 DAY), DATE_SUB(NOW(), INTERVAL 128 DAY), DATE_SUB(NOW(), INTERVAL 127 DAY));

INSERT INTO request_attachments (request_id, uploaded_by, file_path, original_name, mime_type, file_size, kind, created_at) VALUES
(1, 4, 'assets/images/demo-leak.jpg', 'kitchen-sink-leak-demo.jpg', 'image/jpeg', 187000, 'issue', DATE_SUB(NOW(), INTERVAL 165 DAY)),
(1, 8, 'assets/images/demo-repair.jpg', 'completed-pipe-repair-demo.jpg', 'image/jpeg', 118000, 'after', DATE_SUB(NOW(), INTERVAL 160 DAY));

INSERT INTO maintenance_updates (request_id, user_id, type, message, created_at) VALUES
(1, 4, 'status', 'Maintenance request submitted by Emma Collins.', DATE_SUB(NOW(), INTERVAL 165 DAY)),
(1, 2, 'approval', 'Request approved by Sarah Mitchell.', DATE_SUB(NOW(), INTERVAL 164 DAY)),
(1, 2, 'assignment', 'Marcus Rivera assigned to the request.', DATE_SUB(NOW(), INTERVAL 164 DAY)),
(1, 9, 'status', 'Repair started. Water supply isolated and cabinet cleared.', DATE_SUB(NOW(), INTERVAL 162 DAY)),
(1, 8, 'note', 'Replaced the compression washer and tightened the trap joint. Leak test passed.', DATE_SUB(NOW(), INTERVAL 160 DAY)),
(1, 8, 'completion', 'Work completed with after photo attached.', DATE_SUB(NOW(), INTERVAL 160 DAY)),
(2, 5, 'status', 'Maintenance request submitted by James Carter.', DATE_SUB(NOW(), INTERVAL 3 DAY)),
(2, 2, 'approval', 'Request approved and marked urgent by Sarah Mitchell.', DATE_SUB(NOW(), INTERVAL 2 DAY)),
(2, 2, 'assignment', 'Sophie Laurent assigned to the request.', DATE_SUB(NOW(), INTERVAL 2 DAY)),
(2, 9, 'status', 'Accepted job. Advised tenant to keep the outlet switched off.', DATE_SUB(NOW(), INTERVAL 2 DAY)),
(2, 9, 'status', 'Repair started. Circuit isolated and outlet faceplate removed.', DATE_SUB(NOW(), INTERVAL 1 DAY)),
(2, 9, 'note', 'Replacement outlet ordered. Returning tomorrow to fit and test it.', DATE_SUB(NOW(), INTERVAL 1 DAY)),
(3, 6, 'status', 'Maintenance request submitted by Priya Nair.', DATE_SUB(NOW(), INTERVAL 5 DAY)),
(3, 2, 'approval', 'Request approved by Sarah Mitchell.', DATE_SUB(NOW(), INTERVAL 4 DAY)),
(3, 2, 'assignment', 'Ethan Brooks assigned to the request.', DATE_SUB(NOW(), INTERVAL 1 DAY)),
(4, 7, 'status', 'Maintenance request submitted by Lucas Meyer.', DATE_SUB(NOW(), INTERVAL 1 DAY)),
(5, 4, 'status', 'Maintenance request submitted by Emma Collins.', DATE_SUB(NOW(), INTERVAL 8 DAY)),
(5, 2, 'approval', 'Request approved by Sarah Mitchell. Awaiting technician assignment.', DATE_SUB(NOW(), INTERVAL 6 DAY)),
(6, 5, 'status', 'Maintenance request submitted by James Carter.', DATE_SUB(NOW(), INTERVAL 12 DAY)),
(6, 2, 'rejection', 'Request rejected: cosmetic color changes are outside routine maintenance.', DATE_SUB(NOW(), INTERVAL 11 DAY)),
(7, 6, 'status', 'Maintenance request submitted by Priya Nair.', DATE_SUB(NOW(), INTERVAL 2 DAY)),
(7, 2, 'status', 'Request moved to under review. A property inspection will be scheduled.', DATE_SUB(NOW(), INTERVAL 1 DAY)),
(8, 7, 'status', 'Maintenance request submitted by Lucas Meyer.', DATE_SUB(NOW(), INTERVAL 1 DAY)),
(9, 4, 'status', 'Maintenance request submitted by Emma Collins.', DATE_SUB(NOW(), INTERVAL 45 DAY)),
(9, 2, 'assignment', 'Approved and assigned to Ethan Brooks.', DATE_SUB(NOW(), INTERVAL 44 DAY)),
(9, 10, 'completion', 'Window latch cleaned, lubricated and tested. Completed.', DATE_SUB(NOW(), INTERVAL 42 DAY)),
(10, 6, 'status', 'Maintenance request submitted by Priya Nair.', DATE_SUB(NOW(), INTERVAL 15 DAY)),
(10, 2, 'assignment', 'Approved and assigned to Marcus Rivera.', DATE_SUB(NOW(), INTERVAL 13 DAY)),
(10, 8, 'completion', 'Flywheel obstruction cleared. Disposal tested and completed.', DATE_SUB(NOW(), INTERVAL 12 DAY)),
(11, 7, 'status', 'Maintenance request submitted by Lucas Meyer.', DATE_SUB(NOW(), INTERVAL 6 DAY)),
(11, 3, 'assignment', 'Approved and assigned to Sophie Laurent.', DATE_SUB(NOW(), INTERVAL 5 DAY)),
(11, 9, 'status', 'Repair started. Faulty thermocouple replaced.', DATE_SUB(NOW(), INTERVAL 4 DAY)),
(11, 9, 'note', 'Monitoring pilot flame stability before closing the job.', DATE_SUB(NOW(), INTERVAL 3 DAY)),
(12, 5, 'status', 'Maintenance request submitted by James Carter.', DATE_SUB(NOW(), INTERVAL 75 DAY)),
(12, 2, 'completion', 'Detector head replaced and alarm tested. Completed.', DATE_SUB(NOW(), INTERVAL 71 DAY)),
(13, 6, 'status', 'Maintenance request submitted by Priya Nair.', DATE_SUB(NOW(), INTERVAL 110 DAY)),
(13, 2, 'completion', 'Accent wall repainted with two coats. Completed.', DATE_SUB(NOW(), INTERVAL 105 DAY)),
(14, 4, 'status', 'Maintenance request submitted by Emma Collins.', DATE_SUB(NOW(), INTERVAL 190 DAY)),
(14, 2, 'completion', 'Blower motor capacitor replaced. Heating restored.', DATE_SUB(NOW(), INTERVAL 186 DAY)),
(15, 7, 'status', 'Maintenance request submitted by Lucas Meyer.', DATE_SUB(NOW(), INTERVAL 130 DAY)),
(15, 3, 'completion', 'Oven thermostat probe replaced and temperature tested.', DATE_SUB(NOW(), INTERVAL 127 DAY));

INSERT INTO messages (request_id, sender_id, receiver_id, body, read_at, created_at) VALUES
(1, 4, 2, 'Hi Sarah, the cabinet under the sink is getting very wet. Should I turn off the water?', DATE_SUB(NOW(), INTERVAL 165 DAY), DATE_SUB(NOW(), INTERVAL 165 DAY)),
(1, 2, 4, 'Yes please, turn the valve under the sink clockwise. I have approved the request and Marcus is coming tomorrow.', DATE_SUB(NOW(), INTERVAL 164 DAY), DATE_SUB(NOW(), INTERVAL 164 DAY)),
(1, 8, 4, 'All fixed. I replaced the washer and tested the joint for ten minutes with no leak.', DATE_SUB(NOW(), INTERVAL 160 DAY), DATE_SUB(NOW(), INTERVAL 160 DAY)),
(2, 5, 2, 'The outlet sparked again this morning. I have unplugged everything from it.', DATE_SUB(NOW(), INTERVAL 2 DAY), DATE_SUB(NOW(), INTERVAL 2 DAY)),
(2, 2, 5, 'Thanks James. Sophie has been assigned and will bring a replacement outlet tomorrow. Please keep that circuit off.', NULL, DATE_SUB(NOW(), INTERVAL 1 DAY)),
(2, 9, 5, 'Hello James, I isolated the circuit today and ordered the part. I will message you before I return tomorrow.', NULL, DATE_SUB(NOW(), INTERVAL 1 DAY)),
(3, 6, 2, 'Is the technician still coming this week? The upstairs is quite warm.', NULL, DATE_SUB(NOW(), INTERVAL 1 DAY)),
(11, 7, 3, 'Any update on the water heater? We are still without hot water.', NULL, DATE_SUB(NOW(), INTERVAL 3 DAY)),
(11, 9, 7, 'The thermocouple is replaced and I am monitoring it today. I will update you as soon as it holds pressure.', NULL, DATE_SUB(NOW(), INTERVAL 2 DAY));

INSERT INTO notifications (user_id, type, title, body, link, read_at, created_at) VALUES
(2, 'new_request', 'New urgent request: Living room outlet sparking', 'James Carter reported sparks from a living room outlet at Maple Court Residences, Unit 1B.', 'request.php?id=2', DATE_SUB(NOW(), INTERVAL 2 DAY), DATE_SUB(NOW(), INTERVAL 3 DAY)),
(2, 'new_request', 'New request: Dishwasher door will not latch', 'Lucas Meyer submitted a low-priority appliance request at Oakline Residences.', 'request.php?id=4', NULL, DATE_SUB(NOW(), INTERVAL 1 DAY)),
(2, 'new_request', 'New request: Crack in patio wall', 'Priya Nair reported a crack in the patio wall at The Hartwell Townhomes.', 'request.php?id=7', DATE_SUB(NOW(), INTERVAL 1 DAY), DATE_SUB(NOW(), INTERVAL 2 DAY)),
(3, 'new_request', 'New request: Bedroom ceiling fan making noise', 'Lucas Meyer submitted a request for Oakline Residences, Unit 7A.', 'request.php?id=8', NULL, DATE_SUB(NOW(), INTERVAL 1 DAY)),
(9, 'assignment', 'New job assigned: Living room outlet sparking', 'Sarah Mitchell assigned you to request #2 at Maple Court Residences, Unit 1B.', 'request.php?id=2', DATE_SUB(NOW(), INTERVAL 2 DAY), DATE_SUB(NOW(), INTERVAL 2 DAY)),
(9, 'message', 'New message from James Carter', 'The outlet sparked again this morning. I have unplugged everything from it.', 'messages.php?request=2', NULL, DATE_SUB(NOW(), INTERVAL 2 DAY)),
(10, 'assignment', 'New job assigned: Air conditioning not cooling', 'Sarah Mitchell assigned you to request #3 at The Hartwell Townhomes, Unit 14.', 'request.php?id=3', NULL, DATE_SUB(NOW(), INTERVAL 1 DAY)),
(4, 'completed', 'Repair completed: Water leaking under the kitchen sink', 'Marcus Rivera completed the repair. You can now view the repair notes and evidence.', 'request.php?id=1', DATE_SUB(NOW(), INTERVAL 160 DAY), DATE_SUB(NOW(), INTERVAL 160 DAY)),
(4, 'request_update', 'Request approved: Bathroom faucet dripping constantly', 'Sarah Mitchell approved your plumbing request. A technician will be assigned soon.', 'request.php?id=5', NULL, DATE_SUB(NOW(), INTERVAL 6 DAY)),
(5, 'request_update', 'Request rejected', 'Your request Repaint entire apartment bright yellow was reviewed and not approved.', 'request.php?id=6', DATE_SUB(NOW(), INTERVAL 11 DAY), DATE_SUB(NOW(), INTERVAL 11 DAY)),
(5, 'repair_started', 'Repair started: Living room outlet sparking', 'Sophie Laurent started work on your electrical request.', 'request.php?id=2', NULL, DATE_SUB(NOW(), INTERVAL 1 DAY)),
(6, 'assignment', 'Technician assigned to your HVAC request', 'Ethan Brooks has been assigned to Air conditioning not cooling.', 'request.php?id=3', NULL, DATE_SUB(NOW(), INTERVAL 1 DAY)),
(7, 'repair_started', 'Repair started: Water heater pilot light keeps going out', 'Sophie Laurent started work on your water heater request.', 'request.php?id=11', NULL, DATE_SUB(NOW(), INTERVAL 4 DAY)),
(8, 'assignment', 'New job assigned: Water heater pilot light keeps going out', 'Daniel Okafor assigned you to request #11 at Oakline Residences, Unit 7A.', 'request.php?id=11', DATE_SUB(NOW(), INTERVAL 4 DAY), DATE_SUB(NOW(), INTERVAL 5 DAY)),
(1, 'system', 'Demo data loaded', 'Sample users, properties and maintenance records are ready for exploration.', 'admin/dashboard.php', NULL, DATE_SUB(NOW(), INTERVAL 1 HOUR));

INSERT INTO maintenance_expenses (landlord_id, property_id, request_id, category, vendor, description, amount, expense_date) VALUES
(2, 1, 1, 'Plumbing', 'Rivera Home Services', 'Compression washer replacement and trap repair', 285.00, DATE_SUB(CURDATE(), INTERVAL 160 DAY)),
(2, 1, 9, 'Structural', 'Brooks Property Care', 'Window latch repair and lubrication', 95.00, DATE_SUB(CURDATE(), INTERVAL 42 DAY)),
(2, 2, 10, 'Appliances', 'Rivera Home Services', 'Garbage disposal unjamming and reset', 140.00, DATE_SUB(CURDATE(), INTERVAL 12 DAY)),
(2, 1, 12, 'Electrical', 'Brooks Property Care', 'Smoke detector head replacement', 45.00, DATE_SUB(CURDATE(), INTERVAL 71 DAY)),
(2, 2, 13, 'Painting', 'Laurent Finish Co.', 'Accent wall preparation and two coats', 380.00, DATE_SUB(CURDATE(), INTERVAL 105 DAY)),
(2, 1, 14, 'HVAC', 'Rivera Home Services', 'Blower motor capacitor replacement', 220.00, DATE_SUB(CURDATE(), INTERVAL 186 DAY)),
(3, 3, 15, 'Appliances', 'Laurent Finish Co.', 'Oven thermostat probe replacement', 80.00, DATE_SUB(CURDATE(), INTERVAL 127 DAY)),
(3, 3, NULL, 'Preventive', 'Denver HVAC Co.', 'Annual heating system inspection', 160.00, DATE_SUB(CURDATE(), INTERVAL 20 DAY));

INSERT INTO activity_logs (user_id, action, entity_type, entity_id, description, ip_address, created_at) VALUES
(2, 'request.approved', 'request', 2, 'Sarah Mitchell approved request #2 and marked it urgent.', '127.0.0.1', DATE_SUB(NOW(), INTERVAL 2 DAY)),
(2, 'technician.assigned', 'request', 2, 'Sarah Mitchell assigned Sophie Laurent to request #2.', '127.0.0.1', DATE_SUB(NOW(), INTERVAL 2 DAY)),
(9, 'job.started', 'request', 2, 'Sophie Laurent started work on request #2.', '127.0.0.1', DATE_SUB(NOW(), INTERVAL 1 DAY)),
(5, 'request.created', 'request', 2, 'James Carter submitted request #2.', '127.0.0.1', DATE_SUB(NOW(), INTERVAL 3 DAY)),
(7, 'request.created', 'request', 8, 'Lucas Meyer submitted request #8.', '127.0.0.1', DATE_SUB(NOW(), INTERVAL 1 DAY));

INSERT INTO contact_messages (name, email, subject, message, status, created_at) VALUES
('Olivia Bennett', 'olivia@example.com', 'Portfolio demo question', 'I manage 18 units and would like to know how the Professional plan handles multiple properties. This is sample contact data.', 'new', DATE_SUB(NOW(), INTERVAL 2 DAY));

-- End of FixFlow database seed.
