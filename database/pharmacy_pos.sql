-- ============================================================
-- PHARMACY POS SYSTEM - DATABASE SCHEMA
-- ============================================================

CREATE DATABASE IF NOT EXISTS pharmacy_pos CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
USE pharmacy_pos;

-- ============================================================
-- USERS & ROLES
-- ============================================================
CREATE TABLE users (
    id INT AUTO_INCREMENT PRIMARY KEY,
    username VARCHAR(50) NOT NULL UNIQUE,
    password VARCHAR(255) NOT NULL,
    full_name VARCHAR(100) NOT NULL,
    email VARCHAR(100),
    phone VARCHAR(20),
    role ENUM('admin','pharmacist','cashier') NOT NULL DEFAULT 'cashier',
    status ENUM('active','inactive') NOT NULL DEFAULT 'active',
    last_login DATETIME,
    created_at DATETIME DEFAULT CURRENT_TIMESTAMP,
    updated_at DATETIME DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP
);

-- ============================================================
-- MEDICINE CATEGORIES
-- ============================================================
CREATE TABLE categories (
    id INT AUTO_INCREMENT PRIMARY KEY,
    name VARCHAR(100) NOT NULL,
    description TEXT,
    created_at DATETIME DEFAULT CURRENT_TIMESTAMP
);

-- ============================================================
-- UNITS OF MEASUREMENT
-- ============================================================
CREATE TABLE units (
    id INT AUTO_INCREMENT PRIMARY KEY,
    name VARCHAR(50) NOT NULL,
    abbreviation VARCHAR(10) NOT NULL
);

-- ============================================================
-- SUPPLIERS
-- ============================================================
CREATE TABLE suppliers (
    id INT AUTO_INCREMENT PRIMARY KEY,
    name VARCHAR(150) NOT NULL,
    contact_person VARCHAR(100),
    phone VARCHAR(20),
    email VARCHAR(100),
    address TEXT,
    tax_number VARCHAR(50),
    status ENUM('active','inactive') DEFAULT 'active',
    created_at DATETIME DEFAULT CURRENT_TIMESTAMP,
    updated_at DATETIME DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP
);

-- ============================================================
-- INSURANCE PROVIDERS
-- ============================================================
CREATE TABLE insurance_providers (
    id INT AUTO_INCREMENT PRIMARY KEY,
    name VARCHAR(150) NOT NULL,
    code VARCHAR(30) NOT NULL UNIQUE,
    contact_person VARCHAR(100),
    phone VARCHAR(20),
    email VARCHAR(100),
    address TEXT,
    coverage_percentage DECIMAL(5,2) DEFAULT 0.00,
    status ENUM('active','inactive') DEFAULT 'active',
    created_at DATETIME DEFAULT CURRENT_TIMESTAMP
);

-- ============================================================
-- CUSTOMERS
-- ============================================================
CREATE TABLE customers (
    id INT AUTO_INCREMENT PRIMARY KEY,
    name VARCHAR(150) NOT NULL,
    phone VARCHAR(20),
    email VARCHAR(100),
    address TEXT,
    date_of_birth DATE,
    gender ENUM('male','female','other'),
    insurance_provider_id INT,
    insurance_number VARCHAR(50),
    discount_percentage DECIMAL(5,2) DEFAULT 0.00,
    loyalty_points INT DEFAULT 0,
    total_purchases DECIMAL(15,2) DEFAULT 0.00,
    notes TEXT,
    status ENUM('active','inactive') DEFAULT 'active',
    created_at DATETIME DEFAULT CURRENT_TIMESTAMP,
    updated_at DATETIME DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    FOREIGN KEY (insurance_provider_id) REFERENCES insurance_providers(id) ON DELETE SET NULL
);

-- ============================================================
-- MEDICINES (MASTER)
-- ============================================================
CREATE TABLE medicines (
    id INT AUTO_INCREMENT PRIMARY KEY,
    barcode VARCHAR(100) UNIQUE,
    name VARCHAR(200) NOT NULL,
    generic_name VARCHAR(200),
    brand_name VARCHAR(200),
    category_id INT,
    unit_id INT,
    manufacturer VARCHAR(150),
    description TEXT,
    requires_prescription TINYINT(1) DEFAULT 0,
    reorder_level INT DEFAULT 10,
    max_discount_percentage DECIMAL(5,2) DEFAULT 0.00,
    status ENUM('active','inactive') DEFAULT 'active',
    created_at DATETIME DEFAULT CURRENT_TIMESTAMP,
    updated_at DATETIME DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    FOREIGN KEY (category_id) REFERENCES categories(id) ON DELETE SET NULL,
    FOREIGN KEY (unit_id) REFERENCES units(id) ON DELETE SET NULL
);

-- ============================================================
-- MEDICINE BATCHES (STOCK)
-- ============================================================
CREATE TABLE medicine_batches (
    id INT AUTO_INCREMENT PRIMARY KEY,
    medicine_id INT NOT NULL,
    batch_number VARCHAR(100) NOT NULL,
    quantity INT NOT NULL DEFAULT 0,
    cost_price DECIMAL(10,2) NOT NULL DEFAULT 0.00,
    selling_price DECIMAL(10,2) NOT NULL DEFAULT 0.00,
    manufacture_date DATE,
    expiry_date DATE NOT NULL,
    supplier_id INT,
    purchase_order_id INT,
    notes TEXT,
    created_at DATETIME DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (medicine_id) REFERENCES medicines(id) ON DELETE CASCADE,
    FOREIGN KEY (supplier_id) REFERENCES suppliers(id) ON DELETE SET NULL
);

-- ============================================================
-- DISCOUNTS
-- ============================================================
CREATE TABLE discounts (
    id INT AUTO_INCREMENT PRIMARY KEY,
    name VARCHAR(100) NOT NULL,
    type ENUM('percentage','fixed') NOT NULL DEFAULT 'percentage',
    value DECIMAL(10,2) NOT NULL DEFAULT 0.00,
    min_purchase DECIMAL(10,2) DEFAULT 0.00,
    start_date DATE,
    end_date DATE,
    applicable_to ENUM('all','category','medicine') DEFAULT 'all',
    reference_id INT DEFAULT NULL,
    status ENUM('active','inactive') DEFAULT 'active',
    created_at DATETIME DEFAULT CURRENT_TIMESTAMP
);

-- ============================================================
-- PRESCRIPTIONS
-- ============================================================
CREATE TABLE prescriptions (
    id INT AUTO_INCREMENT PRIMARY KEY,
    prescription_number VARCHAR(50) NOT NULL UNIQUE,
    customer_id INT,
    doctor_name VARCHAR(150),
    doctor_license VARCHAR(50),
    doctor_phone VARCHAR(20),
    hospital_clinic VARCHAR(200),
    prescription_date DATE,
    diagnosis TEXT,
    notes TEXT,
    status ENUM('pending','dispensed','partial','cancelled') DEFAULT 'pending',
    created_by INT,
    created_at DATETIME DEFAULT CURRENT_TIMESTAMP,
    updated_at DATETIME DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    FOREIGN KEY (customer_id) REFERENCES customers(id) ON DELETE SET NULL,
    FOREIGN KEY (created_by) REFERENCES users(id) ON DELETE SET NULL
);

CREATE TABLE prescription_items (
    id INT AUTO_INCREMENT PRIMARY KEY,
    prescription_id INT NOT NULL,
    medicine_name VARCHAR(200) NOT NULL,
    medicine_id INT,
    dosage VARCHAR(100),
    frequency VARCHAR(100),
    duration VARCHAR(100),
    quantity_prescribed INT,
    quantity_dispensed INT DEFAULT 0,
    instructions TEXT,
    FOREIGN KEY (prescription_id) REFERENCES prescriptions(id) ON DELETE CASCADE,
    FOREIGN KEY (medicine_id) REFERENCES medicines(id) ON DELETE SET NULL
);

-- ============================================================
-- PURCHASE ORDERS
-- ============================================================
CREATE TABLE purchase_orders (
    id INT AUTO_INCREMENT PRIMARY KEY,
    po_number VARCHAR(50) NOT NULL UNIQUE,
    supplier_id INT,
    user_id INT,
    order_date DATE NOT NULL,
    expected_date DATE,
    received_date DATE,
    status ENUM('pending','partial','received','cancelled') DEFAULT 'pending',
    subtotal DECIMAL(15,2) DEFAULT 0.00,
    discount DECIMAL(15,2) DEFAULT 0.00,
    tax DECIMAL(15,2) DEFAULT 0.00,
    total DECIMAL(15,2) DEFAULT 0.00,
    notes TEXT,
    created_at DATETIME DEFAULT CURRENT_TIMESTAMP,
    updated_at DATETIME DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    FOREIGN KEY (supplier_id) REFERENCES suppliers(id) ON DELETE SET NULL,
    FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE SET NULL
);

CREATE TABLE purchase_order_items (
    id INT AUTO_INCREMENT PRIMARY KEY,
    po_id INT NOT NULL,
    medicine_id INT,
    medicine_name VARCHAR(200),
    batch_number VARCHAR(100),
    quantity_ordered INT NOT NULL DEFAULT 0,
    quantity_received INT DEFAULT 0,
    cost_price DECIMAL(10,2) NOT NULL DEFAULT 0.00,
    selling_price DECIMAL(10,2) DEFAULT 0.00,
    manufacture_date DATE,
    expiry_date DATE,
    total DECIMAL(10,2) DEFAULT 0.00,
    FOREIGN KEY (po_id) REFERENCES purchase_orders(id) ON DELETE CASCADE,
    FOREIGN KEY (medicine_id) REFERENCES medicines(id) ON DELETE SET NULL
);

-- ============================================================
-- SALES
-- ============================================================
CREATE TABLE sales (
    id INT AUTO_INCREMENT PRIMARY KEY,
    invoice_number VARCHAR(50) NOT NULL UNIQUE,
    customer_id INT,
    user_id INT,
    prescription_id INT,
    sale_date DATETIME DEFAULT CURRENT_TIMESTAMP,
    subtotal DECIMAL(15,2) NOT NULL DEFAULT 0.00,
    discount_amount DECIMAL(15,2) DEFAULT 0.00,
    discount_percentage DECIMAL(5,2) DEFAULT 0.00,
    insurance_coverage DECIMAL(15,2) DEFAULT 0.00,
    tax_percentage DECIMAL(5,2) DEFAULT 0.00,
    tax_amount DECIMAL(15,2) DEFAULT 0.00,
    total DECIMAL(15,2) NOT NULL DEFAULT 0.00,
    payment_method ENUM('cash','card','insurance','gcash','maya','other') DEFAULT 'cash',
    amount_paid DECIMAL(15,2) DEFAULT 0.00,
    change_amount DECIMAL(15,2) DEFAULT 0.00,
    notes TEXT,
    status ENUM('completed','refunded','voided') DEFAULT 'completed',
    created_at DATETIME DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (customer_id) REFERENCES customers(id) ON DELETE SET NULL,
    FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE SET NULL,
    FOREIGN KEY (prescription_id) REFERENCES prescriptions(id) ON DELETE SET NULL
);

CREATE TABLE sale_items (
    id INT AUTO_INCREMENT PRIMARY KEY,
    sale_id INT NOT NULL,
    medicine_id INT,
    medicine_name VARCHAR(200) NOT NULL,
    batch_id INT,
    batch_number VARCHAR(100),
    quantity INT NOT NULL DEFAULT 1,
    unit_price DECIMAL(10,2) NOT NULL DEFAULT 0.00,
    discount_percentage DECIMAL(5,2) DEFAULT 0.00,
    discount_amount DECIMAL(10,2) DEFAULT 0.00,
    total DECIMAL(10,2) NOT NULL DEFAULT 0.00,
    FOREIGN KEY (sale_id) REFERENCES sales(id) ON DELETE CASCADE,
    FOREIGN KEY (medicine_id) REFERENCES medicines(id) ON DELETE SET NULL,
    FOREIGN KEY (batch_id) REFERENCES medicine_batches(id) ON DELETE SET NULL
);

-- ============================================================
-- SETTINGS
-- ============================================================
CREATE TABLE settings (
    id INT AUTO_INCREMENT PRIMARY KEY,
    setting_key VARCHAR(100) NOT NULL UNIQUE,
    setting_value TEXT,
    setting_group VARCHAR(50) DEFAULT 'general',
    updated_at DATETIME DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP
);

-- ============================================================
-- ACTIVITY LOGS
-- ============================================================
CREATE TABLE activity_logs (
    id INT AUTO_INCREMENT PRIMARY KEY,
    user_id INT,
    action VARCHAR(200) NOT NULL,
    module VARCHAR(50),
    reference_id INT,
    description TEXT,
    ip_address VARCHAR(45),
    created_at DATETIME DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE SET NULL
);

-- ============================================================
-- INDEXES
-- ============================================================
CREATE INDEX idx_medicines_barcode ON medicines(barcode);
CREATE INDEX idx_medicines_name ON medicines(name);
CREATE INDEX idx_batches_expiry ON medicine_batches(expiry_date);
CREATE INDEX idx_batches_medicine ON medicine_batches(medicine_id);
CREATE INDEX idx_sales_date ON sales(sale_date);
CREATE INDEX idx_sales_invoice ON sales(invoice_number);

-- ============================================================
-- DEFAULT DATA
-- ============================================================

-- Default admin user (password: admin123)
INSERT INTO users (username, password, full_name, email, role) VALUES
('admin', '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi', 'System Administrator', 'admin@pharmacy.com', 'admin'),
('pharmacist1', '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi', 'Juan Dela Cruz', 'pharmacist@pharmacy.com', 'pharmacist'),
('cashier1', '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi', 'Maria Santos', 'cashier@pharmacy.com', 'cashier');

-- Categories
INSERT INTO categories (name, description) VALUES
('Analgesics', 'Pain relievers and fever reducers'),
('Antibiotics', 'Medicines to treat bacterial infections'),
('Antihistamines', 'Allergy medications'),
('Antihypertensives', 'Blood pressure medications'),
('Antidiabetics', 'Diabetes medications'),
('Vitamins & Supplements', 'Vitamins, minerals, and health supplements'),
('Gastrointestinals', 'Digestive and stomach medicines'),
('Respiratory', 'Cough, cold, and breathing medications'),
('Dermatologicals', 'Skin care medicines'),
('Opthalmologicals', 'Eye care medicines'),
('Cardiovascular', 'Heart and blood vessel medicines'),
('Antifungals', 'Fungal infection medicines'),
('Antivirals', 'Viral infection medicines'),
('Vaccines', 'Immunization products'),
('Medical Supplies', 'Bandages, syringes, and other supplies');

-- Units
INSERT INTO units (name, abbreviation) VALUES
('Tablet', 'tab'),
('Capsule', 'cap'),
('Milliliter', 'mL'),
('Liter', 'L'),
('Gram', 'g'),
('Milligram', 'mg'),
('Piece', 'pc'),
('Box', 'box'),
('Bottle', 'btl'),
('Sachet', 'sachet'),
('Ampoule', 'amp'),
('Vial', 'vial'),
('Suppository', 'supp'),
('Patch', 'patch'),
('Drop', 'drop');

-- Insurance Providers
INSERT INTO insurance_providers (name, code, coverage_percentage) VALUES
('PhilHealth', 'PHILHEALTH', 80.00),
('Maxicare', 'MAXICARE', 75.00),
('Medicard', 'MEDICARD', 70.00),
('Intellicare', 'INTELLICARE', 70.00),
('Caritas Health Shield', 'CARITAS', 65.00),
('HMO Coverage', 'HMO', 60.00);

-- Suppliers
INSERT INTO suppliers (name, contact_person, phone, email) VALUES
('MedSupply Philippines', 'Pedro Reyes', '09171234567', 'pedro@medsupply.ph'),
('PharmaCorp Inc.', 'Ana Gonzales', '09281234567', 'ana@pharmacorp.ph'),
('Generic Pharma Dist.', 'Roberto Tan', '09391234567', 'roberto@genericpharma.ph'),
('Unilab Distribution', 'Carla Mejia', '09451234567', 'carla@unilab.ph');

-- Sample Medicines
INSERT INTO medicines (barcode, name, generic_name, brand_name, category_id, unit_id, manufacturer, requires_prescription, reorder_level) VALUES
('4800000000001', 'Biogesic 500mg', 'Paracetamol', 'Biogesic', 1, 1, 'Unilab', 0, 50),
('4800000000002', 'Neozep Forte', 'Phenylephrine HCl + Chlorphenamine', 'Neozep', 8, 1, 'Unilab', 0, 30),
('4800000000003', 'Amoxicillin 500mg Capsule', 'Amoxicillin', 'Amoxil', 2, 2, 'GSK', 1, 20),
('4800000000004', 'Losartan 50mg', 'Losartan Potassium', 'Cozaar', 4, 1, 'MSD', 1, 20),
('4800000000005', 'Metformin 500mg', 'Metformin HCl', 'Glucophage', 5, 1, 'Merck', 1, 20),
('4800000000006', 'Ascorbic Acid 500mg', 'Vitamin C', 'Cecon', 6, 2, 'Unilab', 0, 50),
('4800000000007', 'Omeprazole 20mg', 'Omeprazole', 'Losec', 7, 2, 'AstraZeneca', 1, 20),
('4800000000008', 'Cetirizine 10mg', 'Cetirizine HCl', 'Zyrtec', 3, 1, 'UCB', 0, 30),
('4800000000009', 'Amlodipine 5mg', 'Amlodipine Besylate', 'Norvasc', 11, 1, 'Pfizer', 1, 20),
('4800000000010', 'Mefenamic Acid 500mg', 'Mefenamic Acid', 'Ponstan', 1, 2, 'Pfizer', 0, 30);

-- Sample Batches
INSERT INTO medicine_batches (medicine_id, batch_number, quantity, cost_price, selling_price, manufacture_date, expiry_date, supplier_id) VALUES
(1, 'BIO2024001', 200, 4.00, 7.25, '2024-01-01', '2026-12-31', 4),
(2, 'NEO2024001', 150, 8.00, 12.50, '2024-01-01', '2026-06-30', 4),
(3, 'AMO2024001', 100, 12.00, 18.00, '2024-02-01', '2026-08-31', 2),
(4, 'LOS2024001', 80, 15.00, 22.00, '2024-01-15', '2026-07-31', 1),
(5, 'MET2024001', 90, 8.00, 13.00, '2024-03-01', '2026-09-30', 2),
(6, 'ASC2024001', 300, 3.00, 5.00, '2024-01-01', '2026-12-31', 4),
(7, 'OME2024001', 60, 18.00, 28.00, '2024-02-15', '2026-05-31', 3),
(8, 'CET2024001', 120, 12.00, 18.00, '2024-01-20', '2026-11-30', 1),
(9, 'AML2024001', 70, 20.00, 30.00, '2024-03-10', '2026-09-30', 2),
(10, 'MEF2024001', 100, 10.00, 15.00, '2024-02-01', '2026-07-31', 3);

-- Settings
INSERT INTO settings (setting_key, setting_value, setting_group) VALUES
('pharmacy_name', 'PharmaCare Plus', 'general'),
('pharmacy_address', '123 Main Street, Quezon City, Metro Manila', 'general'),
('pharmacy_phone', '(02) 8123-4567', 'general'),
('pharmacy_email', 'info@pharmacareplus.ph', 'general'),
('pharmacy_license', 'LIC-2024-001', 'general'),
('pharmacist_name', 'RPh. Juan Dela Cruz', 'general'),
('pharmacist_license', 'PRC-RPH-12345', 'general'),
('currency_symbol', 'GHS', 'general'),
('tax_percentage', '0', 'billing'),
('receipt_footer', 'Thank you for choosing PharmaCare Plus! Your health is our priority.', 'general'),
('low_stock_alert_days', '30', 'inventory'),
('expiry_alert_days', '90', 'inventory'),
('loyalty_points_per_peso', '1', 'loyalty'),
('loyalty_points_redemption', '100', 'loyalty');
