-- ============================================
-- BIKE SERVICE CENTRE MANAGEMENT SYSTEM
-- Database Schema
-- ============================================

CREATE DATABASE IF NOT EXISTS bike_service_db;
USE bike_service_db;

-- ============================================
-- ADMIN TABLE
-- ============================================
CREATE TABLE IF NOT EXISTS admin (
    id INT AUTO_INCREMENT PRIMARY KEY,
    name VARCHAR(100) NOT NULL,
    email VARCHAR(150) UNIQUE NOT NULL,
    password VARCHAR(255) NOT NULL,
    phone VARCHAR(15),
    profile_image VARCHAR(255) DEFAULT 'default.png',
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
);

-- Default admin: admin@bikeservice.com / Admin@123
INSERT INTO admin (name, email, password, phone) VALUES 
('Super Admin', 'admin@bikeservice.com', '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi', '9876543210');

-- ============================================
-- CUSTOMERS TABLE
-- ============================================
CREATE TABLE IF NOT EXISTS customers (
    id INT AUTO_INCREMENT PRIMARY KEY,
    name VARCHAR(100) NOT NULL,
    email VARCHAR(150) UNIQUE NOT NULL,
    password VARCHAR(255) NOT NULL,
    phone VARCHAR(15) NOT NULL,
    address TEXT,
    city VARCHAR(100),
    profile_image VARCHAR(255) DEFAULT 'default.png',
    is_active TINYINT(1) DEFAULT 1,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP
);

-- ============================================
-- BIKES TABLE
-- ============================================
CREATE TABLE IF NOT EXISTS bikes (
    id INT AUTO_INCREMENT PRIMARY KEY,
    customer_id INT NOT NULL,
    brand VARCHAR(100) NOT NULL,
    model VARCHAR(100) NOT NULL,
    year YEAR NOT NULL,
    color VARCHAR(50),
    registration_number VARCHAR(50) UNIQUE NOT NULL,
    engine_number VARCHAR(100),
    chassis_number VARCHAR(100),
    fuel_type ENUM('Petrol', 'Electric', 'Hybrid') DEFAULT 'Petrol',
    purchase_date DATE,
    current_km INT DEFAULT 0,
    bike_image VARCHAR(255) DEFAULT 'default_bike.png',
    notes TEXT,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    FOREIGN KEY (customer_id) REFERENCES customers(id) ON DELETE CASCADE
);

-- ============================================
-- MECHANICS TABLE
-- ============================================
CREATE TABLE IF NOT EXISTS mechanics (
    id INT AUTO_INCREMENT PRIMARY KEY,
    name VARCHAR(100) NOT NULL,
    phone VARCHAR(15),
    specialization VARCHAR(150),
    is_active TINYINT(1) DEFAULT 1,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
);

INSERT INTO mechanics (name, phone, specialization) VALUES
('Rajesh Kumar', '9811122233', 'Engine & Transmission'),
('Suresh Patel', '9822233344', 'Electrical & Battery'),
('Anil Singh', '9833344455', 'Brakes & Suspension'),
('Mohan Das', '9844455566', 'General Service');

-- ============================================
-- SERVICE BOOKINGS TABLE
-- ============================================
CREATE TABLE IF NOT EXISTS service_bookings (
    id INT AUTO_INCREMENT PRIMARY KEY,
    bike_id INT NOT NULL,
    customer_id INT NOT NULL,
    service_type ENUM('First Service', 'Second Service', 'Third Service', 'General Service', 'Emergency Service') NOT NULL,
    booking_date DATE NOT NULL,
    preferred_time TIME,
    status ENUM('Pending', 'Confirmed', 'In Progress', 'Completed', 'Cancelled') DEFAULT 'Pending',
    mechanic_id INT,
    km_reading INT,
    customer_complaint TEXT,
    admin_notes TEXT,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    FOREIGN KEY (bike_id) REFERENCES bikes(id) ON DELETE CASCADE,
    FOREIGN KEY (customer_id) REFERENCES customers(id) ON DELETE CASCADE,
    FOREIGN KEY (mechanic_id) REFERENCES mechanics(id) ON SET NULL
);

-- ============================================
-- SERVICES TABLE (Detailed Service Records)
-- ============================================
CREATE TABLE IF NOT EXISTS services (
    id INT AUTO_INCREMENT PRIMARY KEY,
    booking_id INT NOT NULL,
    bike_id INT NOT NULL,
    customer_id INT NOT NULL,
    service_type ENUM('First Service', 'Second Service', 'Third Service', 'General Service', 'Emergency Service') NOT NULL,
    service_date DATE NOT NULL,
    mechanic_id INT,
    km_at_service INT,
    next_service_km INT,
    next_service_date DATE,
    -- First Service specific
    oil_change TINYINT(1) DEFAULT 0,
    oil_type VARCHAR(100),
    oil_quantity DECIMAL(5,2),
    -- Second Service specific
    brake_adjustment TINYINT(1) DEFAULT 0,
    chain_cleaning TINYINT(1) DEFAULT 0,
    filter_cleaning TINYINT(1) DEFAULT 0,
    -- Third Service specific
    engine_tuning TINYINT(1) DEFAULT 0,
    battery_check TINYINT(1) DEFAULT 0,
    full_inspection TINYINT(1) DEFAULT 0,
    -- Common
    tyre_pressure_check TINYINT(1) DEFAULT 0,
    light_check TINYINT(1) DEFAULT 0,
    clutch_adjustment TINYINT(1) DEFAULT 0,
    air_filter_check TINYINT(1) DEFAULT 0,
    coolant_check TINYINT(1) DEFAULT 0,
    mechanic_remarks TEXT,
    service_status ENUM('Pending', 'In Progress', 'Completed') DEFAULT 'Pending',
    is_free_service TINYINT(1) DEFAULT 0,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    FOREIGN KEY (booking_id) REFERENCES service_bookings(id),
    FOREIGN KEY (bike_id) REFERENCES bikes(id),
    FOREIGN KEY (customer_id) REFERENCES customers(id),
    FOREIGN KEY (mechanic_id) REFERENCES mechanics(id)
);

-- ============================================
-- SPARE PARTS TABLE
-- ============================================
CREATE TABLE IF NOT EXISTS spare_parts (
    id INT AUTO_INCREMENT PRIMARY KEY,
    part_name VARCHAR(150) NOT NULL,
    part_number VARCHAR(100),
    category VARCHAR(100),
    unit_price DECIMAL(10,2) NOT NULL,
    stock_quantity INT DEFAULT 0,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
);

INSERT INTO spare_parts (part_name, part_number, category, unit_price, stock_quantity) VALUES
('Engine Oil (1L)', 'OIL-001', 'Lubricants', 350.00, 100),
('Engine Oil (0.5L)', 'OIL-002', 'Lubricants', 180.00, 80),
('Air Filter', 'AF-001', 'Filters', 250.00, 50),
('Oil Filter', 'OF-001', 'Filters', 150.00, 60),
('Brake Shoe (Front)', 'BS-001', 'Brakes', 450.00, 30),
('Brake Shoe (Rear)', 'BS-002', 'Brakes', 350.00, 30),
('Chain Kit', 'CK-001', 'Drive Train', 1200.00, 20),
('Spark Plug', 'SP-001', 'Ignition', 180.00, 50),
('Battery', 'BAT-001', 'Electrical', 2500.00, 15),
('Brake Cable', 'BC-001', 'Brakes', 120.00, 40),
('Clutch Cable', 'CC-001', 'Clutch', 130.00, 40),
('Tyre (Front)', 'TY-001', 'Tyres', 1800.00, 10),
('Tyre (Rear)', 'TY-002', 'Tyres', 2000.00, 10),
('Coolant', 'COO-001', 'Lubricants', 220.00, 30),
('Brake Fluid', 'BF-001', 'Brakes', 180.00, 25);

-- ============================================
-- SERVICE PARTS USED TABLE
-- ============================================
CREATE TABLE IF NOT EXISTS service_parts (
    id INT AUTO_INCREMENT PRIMARY KEY,
    service_id INT NOT NULL,
    part_id INT NOT NULL,
    quantity INT NOT NULL DEFAULT 1,
    unit_price DECIMAL(10,2) NOT NULL,
    total_price DECIMAL(10,2) NOT NULL,
    FOREIGN KEY (service_id) REFERENCES services(id) ON DELETE CASCADE,
    FOREIGN KEY (part_id) REFERENCES spare_parts(id)
);

-- ============================================
-- BILLING TABLE
-- ============================================
CREATE TABLE IF NOT EXISTS billing (
    id INT AUTO_INCREMENT PRIMARY KEY,
    service_id INT NOT NULL,
    booking_id INT NOT NULL,
    customer_id INT NOT NULL,
    bike_id INT NOT NULL,
    bill_number VARCHAR(50) UNIQUE NOT NULL,
    labour_charges DECIMAL(10,2) DEFAULT 0,
    parts_total DECIMAL(10,2) DEFAULT 0,
    washing_charges DECIMAL(10,2) DEFAULT 0,
    discount DECIMAL(10,2) DEFAULT 0,
    tax_percentage DECIMAL(5,2) DEFAULT 18.00,
    tax_amount DECIMAL(10,2) DEFAULT 0,
    subtotal DECIMAL(10,2) DEFAULT 0,
    grand_total DECIMAL(10,2) DEFAULT 0,
    payment_status ENUM('Pending', 'Paid', 'Partial') DEFAULT 'Pending',
    payment_method ENUM('Cash', 'Card', 'UPI', 'Online') DEFAULT 'Cash',
    payment_date DATE,
    notes TEXT,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (service_id) REFERENCES services(id),
    FOREIGN KEY (booking_id) REFERENCES service_bookings(id),
    FOREIGN KEY (customer_id) REFERENCES customers(id),
    FOREIGN KEY (bike_id) REFERENCES bikes(id)
);

-- ============================================
-- NOTIFICATIONS TABLE
-- ============================================
CREATE TABLE IF NOT EXISTS notifications (
    id INT AUTO_INCREMENT PRIMARY KEY,
    user_type ENUM('admin', 'customer') NOT NULL,
    user_id INT NOT NULL,
    title VARCHAR(200) NOT NULL,
    message TEXT NOT NULL,
    is_read TINYINT(1) DEFAULT 0,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
);

-- ============================================
-- SERVICE REMINDERS TABLE
-- ============================================
CREATE TABLE IF NOT EXISTS service_reminders (
    id INT AUTO_INCREMENT PRIMARY KEY,
    bike_id INT NOT NULL,
    customer_id INT NOT NULL,
    reminder_type VARCHAR(100),
    reminder_date DATE NOT NULL,
    km_reminder INT,
    is_sent TINYINT(1) DEFAULT 0,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (bike_id) REFERENCES bikes(id) ON DELETE CASCADE,
    FOREIGN KEY (customer_id) REFERENCES customers(id) ON DELETE CASCADE
);

-- ============================================
-- FEEDBACK TABLE
-- ============================================
CREATE TABLE IF NOT EXISTS feedback (
    id INT AUTO_INCREMENT PRIMARY KEY,
    service_id INT NOT NULL,
    customer_id INT NOT NULL,
    rating INT CHECK (rating BETWEEN 1 AND 5),
    comments TEXT,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (service_id) REFERENCES services(id),
    FOREIGN KEY (customer_id) REFERENCES customers(id)
);
