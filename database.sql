-- ============================================================
--  BEMAK REAL ESTATE AGENCY MANAGEMENT SYSTEM
--  Database: bemak_db
--  Run this file in phpMyAdmin or MySQL CLI:
--  mysql -u root -p < database.sql
-- ============================================================

CREATE DATABASE IF NOT EXISTS bemak_db
    CHARACTER SET utf8mb4
    COLLATE utf8mb4_unicode_ci;

USE bemak_db;

-- ------------------------------------------------------------
-- 1. USERS TABLE (Authentication & Role-Based Access)
-- ------------------------------------------------------------
CREATE TABLE IF NOT EXISTS users (
    id          INT AUTO_INCREMENT PRIMARY KEY,
    full_name   VARCHAR(150) NOT NULL,
    username    VARCHAR(60)  NOT NULL UNIQUE,
    email       VARCHAR(150) NOT NULL UNIQUE,
    password    VARCHAR(255) NOT NULL,
    role        ENUM('admin','clerk','finance','supervisor','tenant') NOT NULL DEFAULT 'clerk',
    status      ENUM('active','inactive') NOT NULL DEFAULT 'active',
    last_login  DATETIME,
    created_at  TIMESTAMP DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB;

-- ------------------------------------------------------------
-- 2. PROPERTY OWNERS TABLE
-- ------------------------------------------------------------
CREATE TABLE IF NOT EXISTS property_owners (
    id              INT AUTO_INCREMENT PRIMARY KEY,
    owner_code      VARCHAR(15) NOT NULL UNIQUE,
    full_name       VARCHAR(150) NOT NULL,
    national_id     VARCHAR(30)  NOT NULL UNIQUE,
    phone           VARCHAR(25)  NOT NULL,
    email           VARCHAR(150),
    citizenship     VARCHAR(80)  DEFAULT 'Kenyan',
    marital_status  ENUM('Single','Married','Divorced','Widowed') DEFAULT 'Single',
    address         TEXT,
    created_by      INT,
    created_at      TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (created_by) REFERENCES users(id) ON DELETE SET NULL
) ENGINE=InnoDB;

-- ------------------------------------------------------------
-- 3. PROPERTIES TABLE
-- ------------------------------------------------------------
CREATE TABLE IF NOT EXISTS properties (
    id              INT AUTO_INCREMENT PRIMARY KEY,
    prop_code       VARCHAR(15)  NOT NULL UNIQUE,
    owner_id        INT          NOT NULL,
    property_type   ENUM('House','Land','Shop','Apartment','Farm','Other') NOT NULL DEFAULT 'House',
    location        VARCHAR(200) NOT NULL,
    size_desc       VARCHAR(100),
    monthly_rent    DECIMAL(12,2) DEFAULT 0.00,
    title_deed      VARCHAR(100),
    bedrooms        INT DEFAULT 0,
    status          ENUM('Available','Occupied','Maintenance','Reserved') NOT NULL DEFAULT 'Available',
    description     TEXT,
    created_by      INT,
    created_at      TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (owner_id)   REFERENCES property_owners(id) ON DELETE RESTRICT,
    FOREIGN KEY (created_by) REFERENCES users(id) ON DELETE SET NULL
) ENGINE=InnoDB;

-- ------------------------------------------------------------
-- 4. TENANTS TABLE
-- ------------------------------------------------------------
CREATE TABLE IF NOT EXISTS tenants (
    id              INT AUTO_INCREMENT PRIMARY KEY,
    tenant_code     VARCHAR(15)  NOT NULL UNIQUE,
    full_name       VARCHAR(150) NOT NULL,
    national_id     VARCHAR(30)  NOT NULL UNIQUE,
    phone           VARCHAR(25)  NOT NULL,
    email           VARCHAR(150),
    property_id     INT,
    move_in_date    DATE,
    lease_end_date  DATE,
    deposit_amount  DECIMAL(12,2) DEFAULT 0.00,
    status          ENUM('Active','Cleared','Suspended') NOT NULL DEFAULT 'Active',
    user_id         INT,
    created_by      INT,
    created_at      TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (property_id) REFERENCES properties(id) ON DELETE SET NULL,
    FOREIGN KEY (user_id)     REFERENCES users(id) ON DELETE SET NULL,
    FOREIGN KEY (created_by)  REFERENCES users(id) ON DELETE SET NULL
) ENGINE=InnoDB;

-- ------------------------------------------------------------
-- 5. RENT PAYMENTS TABLE
-- ------------------------------------------------------------
CREATE TABLE IF NOT EXISTS rent_payments (
    id              INT AUTO_INCREMENT PRIMARY KEY,
    receipt_no      VARCHAR(20)  NOT NULL UNIQUE,
    tenant_id       INT          NOT NULL,
    property_id     INT          NOT NULL,
    amount          DECIMAL(12,2) NOT NULL,
    payment_date    DATE         NOT NULL,
    period_month    VARCHAR(20),
    method          ENUM('Cash','Mpesa','Bank Transfer','Cheque') NOT NULL DEFAULT 'Cash',
    reference_no    VARCHAR(100),
    status          ENUM('Pending','Approved','Rejected') NOT NULL DEFAULT 'Pending',
    notes           TEXT,
    recorded_by     INT,
    approved_by     INT,
    approved_at     DATETIME,
    created_at      TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (tenant_id)   REFERENCES tenants(id)  ON DELETE RESTRICT,
    FOREIGN KEY (property_id) REFERENCES properties(id) ON DELETE RESTRICT,
    FOREIGN KEY (recorded_by) REFERENCES users(id) ON DELETE SET NULL,
    FOREIGN KEY (approved_by) REFERENCES users(id) ON DELETE SET NULL
) ENGINE=InnoDB;

-- ------------------------------------------------------------
-- 6. MAINTENANCE REQUESTS TABLE
-- ------------------------------------------------------------
CREATE TABLE IF NOT EXISTS maintenance_requests (
    id              INT AUTO_INCREMENT PRIMARY KEY,
    request_code    VARCHAR(15)  NOT NULL UNIQUE,
    property_id     INT          NOT NULL,
    reported_by     INT,
    issue_title     VARCHAR(255) NOT NULL,
    description     TEXT,
    priority        ENUM('Low','Medium','High','Urgent') NOT NULL DEFAULT 'Medium',
    status          ENUM('Pending','In Progress','Resolved','Cancelled') NOT NULL DEFAULT 'Pending',
    reported_date   DATE         NOT NULL,
    resolved_date   DATE,
    cost            DECIMAL(12,2) DEFAULT 0.00,
    resolution_notes TEXT,
    assigned_to     VARCHAR(100),
    created_at      TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (property_id) REFERENCES properties(id) ON DELETE RESTRICT,
    FOREIGN KEY (reported_by) REFERENCES users(id) ON DELETE SET NULL
) ENGINE=InnoDB;

-- ------------------------------------------------------------
-- 7. CUSTOMER INQUIRIES TABLE
-- ------------------------------------------------------------
CREATE TABLE IF NOT EXISTS inquiries (
    id              INT AUTO_INCREMENT PRIMARY KEY,
    inquiry_code    VARCHAR(15)  NOT NULL UNIQUE,
    client_name     VARCHAR(150) NOT NULL,
    phone           VARCHAR(25)  NOT NULL,
    email           VARCHAR(150),
    property_type   VARCHAR(80),
    preferred_location VARCHAR(150),
    budget          DECIMAL(12,2),
    requirements    TEXT,
    inquiry_date    DATE         NOT NULL,
    status          ENUM('Pending','Responded','Converted','Closed') NOT NULL DEFAULT 'Pending',
    response_notes  TEXT,
    responded_by    INT,
    responded_at    DATETIME,
    created_at      TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (responded_by) REFERENCES users(id) ON DELETE SET NULL
) ENGINE=InnoDB;

-- ------------------------------------------------------------
-- 8. TENANT MOVE-OUTS TABLE
-- ------------------------------------------------------------
CREATE TABLE IF NOT EXISTS move_outs (
    id                  INT AUTO_INCREMENT PRIMARY KEY,
    tenant_id           INT NOT NULL,
    property_id         INT NOT NULL,
    move_out_date       DATE NOT NULL,
    property_condition  ENUM('Good','Fair','Poor','Needs Repair') DEFAULT 'Good',
    outstanding_balance DECIMAL(12,2) DEFAULT 0.00,
    deposit_refunded    DECIMAL(12,2) DEFAULT 0.00,
    reason              TEXT,
    notes               TEXT,
    cleared_by          INT,
    created_at          TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (tenant_id)   REFERENCES tenants(id),
    FOREIGN KEY (property_id) REFERENCES properties(id),
    FOREIGN KEY (cleared_by)  REFERENCES users(id) ON DELETE SET NULL
) ENGINE=InnoDB;

-- ------------------------------------------------------------
-- 9. SYSTEM ACTIVITY LOG TABLE
-- ------------------------------------------------------------
CREATE TABLE IF NOT EXISTS activity_log (
    id          INT AUTO_INCREMENT PRIMARY KEY,
    user_id     INT,
    action      VARCHAR(255) NOT NULL,
    module      VARCHAR(80),
    details     TEXT,
    ip_address  VARCHAR(50),
    created_at  TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE SET NULL
) ENGINE=InnoDB;

-- ============================================================
--  DEFAULT DATA
--  IMPORTANT: After importing this file, visit:
--  http://localhost/bemak/setup_passwords.php
--  This will set all passwords to: admin123
--  We store a placeholder here; setup_passwords.php replaces it.
-- ============================================================
INSERT INTO users (full_name, username, email, password, role, status) VALUES
('System Administrator', 'admin',    'admin@bemak.co.ke',      'NEEDS_SETUP', 'admin',      'active'),
('Jane Clerk',           'clerk1',   'clerk@bemak.co.ke',      'NEEDS_SETUP', 'clerk',       'active'),
('Tom Finance',          'finance1', 'finance@bemak.co.ke',    'NEEDS_SETUP', 'finance',     'active'),
('Sue Supervisor',       'super1',   'supervisor@bemak.co.ke', 'NEEDS_SETUP', 'supervisor',  'active'),
('Brian Tenant',         'tenant1',  'tenant@bemak.co.ke',     'NEEDS_SETUP', 'tenant',      'active');

-- Sample property owners
INSERT INTO property_owners (owner_code, full_name, national_id, phone, email, citizenship, marital_status, address, created_by) VALUES
('O001', 'James Mwangi',   '12345678', '0712345678', 'james@mail.com',  'Kenyan', 'Married', 'Nanyuki Town', 1),
('O002', 'Alice Wanjiku',  '23456789', '0723456789', 'alice@mail.com',  'Kenyan', 'Single',  'Meru Town',    1),
('O003', 'Peter Kamau',    '34567890', '0734567890', 'peter@mail.com',  'Kenyan', 'Married', 'Nanyuki',      1);

-- Sample properties
INSERT INTO properties (prop_code, owner_id, property_type, location, size_desc, monthly_rent, bedrooms, status, created_by) VALUES
('P001', 1, 'House',     'Nanyuki Town',  '3 Bedrooms',  18000, 3, 'Occupied',    1),
('P002', 2, 'Land',      'Meru',          '0.5 Acres',       0, 0, 'Available',   1),
('P003', 1, 'House',     'Nanyuki',       '4 Bedrooms',  22000, 4, 'Occupied',    1),
('P004', 3, 'Shop',      'Nanyuki CBD',   '30 sqm',      35000, 0, 'Occupied',    1),
('P005', 2, 'House',     'Nanyuki',       '2 Bedrooms',  15000, 2, 'Maintenance', 1),
('P006', 3, 'Apartment', 'Nanyuki',       '1 Bedroom',   12000, 1, 'Available',   1);

-- Sample tenants
INSERT INTO tenants (tenant_code, full_name, national_id, phone, email, property_id, move_in_date, deposit_amount, status, user_id, created_by) VALUES
('T001', 'Brian Otieno',  '32145678', '0712111111', 'brian@mail.com',  1, '2024-01-15', 36000, 'Active', 5, 1),
('T002', 'Sandra Chebet', '28976543', '0723222222', 'sandra@mail.com', 3, '2023-09-01', 44000, 'Active', NULL, 1),
('T003', 'John Waweru',   '35678901', '0734333333', 'john@mail.com',   4, '2024-03-10', 70000, 'Active', NULL, 1);

-- Sample payments
INSERT INTO rent_payments (receipt_no, tenant_id, property_id, amount, payment_date, period_month, method, reference_no, status, recorded_by, approved_by, approved_at) VALUES
('RCT0001', 1, 1, 18000, '2025-07-01', 'July 2025',  'Cash',          'CASH001', 'Approved', 2, 1, '2025-07-01 10:00:00'),
('RCT0002', 2, 3, 22000, '2025-07-02', 'July 2025',  'Bank Transfer', 'BNK002',  'Approved', 2, 1, '2025-07-02 11:00:00'),
('RCT0003', 3, 4, 35000, '2025-07-05', 'July 2025',  'Mpesa',         'MPE003',  'Approved', 3, 1, '2025-07-05 09:30:00'),
('RCT0004', 1, 1, 18000, '2025-06-01', 'June 2025',  'Cash',          'CASH004', 'Approved', 2, 1, '2025-06-01 10:00:00'),
('RCT0005', 2, 3, 22000, '2025-06-03', 'June 2025',  'Mpesa',         'MPE005',  'Approved', 3, 1, '2025-06-03 08:00:00'),
('RCT0006', 1, 1, 18000, '2025-07-28', 'August 2025','Cash',          'CASH006', 'Pending',  2, NULL, NULL);

-- Sample maintenance
INSERT INTO maintenance_requests (request_code, property_id, reported_by, issue_title, description, priority, status, reported_date) VALUES
('M001', 5, 5, 'Plumbing Leak',    'Burst pipe under the kitchen sink', 'High',   'In Progress', '2025-07-08'),
('M002', 1, 5, 'Electrical Fault', 'Bedroom socket not working',        'Medium', 'Resolved',    '2025-07-05'),
('M003', 3, 1, 'Roof Repair',      'Roof leaking during rain',          'High',   'Pending',     '2025-07-10');

-- Sample inquiries
INSERT INTO inquiries (inquiry_code, client_name, phone, email, property_type, preferred_location, budget, requirements, inquiry_date, status) VALUES
('I001', 'Kevin Muli',   '0756789012', 'kevin@mail.com',  'House',     'Nanyuki', 15000, '2 bedroom house near town', '2025-07-09', 'Pending'),
('I002', 'Esther Kambo', '0767890123', 'esther@mail.com', 'Shop',      'CBD',     40000, 'Ground floor shop',          '2025-07-08', 'Responded');
