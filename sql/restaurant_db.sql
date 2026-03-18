-- =============================================
-- Restaurant Management System - Database
-- សម្រាប់ Assignment ឆ្នាំទី២ ឆមាស២
-- =============================================

CREATE DATABASE IF NOT EXISTS restaurant_db
  CHARACTER SET utf8mb4
  COLLATE utf8mb4_unicode_ci;

USE restaurant_db;

-- តារាង Categories (ប្រភេទម្ហូប)
CREATE TABLE categories (
    id INT AUTO_INCREMENT PRIMARY KEY,
    name VARCHAR(100) NOT NULL,
    description TEXT,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
);

-- តារាង Menu Items (ម្ហូប)
CREATE TABLE menu_items (
    id INT AUTO_INCREMENT PRIMARY KEY,
    category_id INT,
    name VARCHAR(150) NOT NULL,
    description TEXT,
    price DECIMAL(10,2) NOT NULL,
    image VARCHAR(255) DEFAULT 'default.jpg',
    is_available TINYINT(1) DEFAULT 1,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (category_id) REFERENCES categories(id) ON DELETE SET NULL
);

-- តារាង Tables (តុ)
CREATE TABLE restaurant_tables (
    id INT AUTO_INCREMENT PRIMARY KEY,
    table_number INT NOT NULL UNIQUE,
    capacity INT NOT NULL DEFAULT 4,
    status ENUM('available', 'occupied', 'reserved') DEFAULT 'available'
);

-- តារាង Orders (ការបញ្ជាទិញ)
CREATE TABLE orders (
    id INT AUTO_INCREMENT PRIMARY KEY,
    table_id INT,
    customer_name VARCHAR(100),
    status ENUM('pending','preparing','served','paid','cancelled') DEFAULT 'pending',
    total_amount DECIMAL(10,2) DEFAULT 0,
    notes TEXT,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    FOREIGN KEY (table_id) REFERENCES restaurant_tables(id) ON DELETE SET NULL
);

-- តារាង Order Items (ម្ហូបក្នុង Order)
CREATE TABLE order_items (
    id INT AUTO_INCREMENT PRIMARY KEY,
    order_id INT NOT NULL,
    menu_item_id INT NOT NULL,
    quantity INT NOT NULL DEFAULT 1,
    unit_price DECIMAL(10,2) NOT NULL,
    subtotal DECIMAL(10,2) GENERATED ALWAYS AS (quantity * unit_price) STORED,
    FOREIGN KEY (order_id) REFERENCES orders(id) ON DELETE CASCADE,
    FOREIGN KEY (menu_item_id) REFERENCES menu_items(id) ON DELETE CASCADE
);

-- តារាង Users (Admin)
CREATE TABLE users (
    id INT AUTO_INCREMENT PRIMARY KEY,
    username VARCHAR(50) NOT NULL UNIQUE,
    password VARCHAR(255) NOT NULL,
    full_name VARCHAR(100),
    role ENUM('admin','staff') DEFAULT 'staff',
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
);

-- =============================================
-- បញ្ចូលទិន្នន័យគំរូ (Sample Data)
-- =============================================

-- Admin account (password: admin123)
INSERT INTO users (username, password, full_name, role) VALUES
('admin', '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi', 'Administrator', 'admin'),
('staff1', '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi', 'Staff One', 'staff');

-- Categories
INSERT INTO categories (name, description) VALUES
('ម្ហូបសំខាន់', 'Main dishes'),
('ភេសជ្ជៈ', 'Beverages'),
('បង្អែម', 'Desserts'),
('អាហារព្រឹក', 'Breakfast');

-- Menu Items
INSERT INTO menu_items (category_id, name, description, price) VALUES
(1, 'បាយឆាសាច់គោ', 'Fried rice with beef', 5.50),
(1, 'បាយឆាសាច់មាន់', 'Fried rice with chicken', 4.50),
(1, 'នំបញ្ចុករស់', 'Fresh Nom Banh Chok', 3.00),
(1, 'ហ្វឺឆាសាច់ជ្រូក', 'Stir-fried noodle with pork', 4.00),
(2, 'ទឹកក្រូច', 'Fresh orange juice', 2.00),
(2, 'កាហ្វេទឹកដោះគោ', 'Coffee with milk', 1.50),
(2, 'ទឹកក្រូចថ្លុង', 'Lemon juice', 1.50),
(3, 'នំបុ័ងអំពិល', 'Tamarind cake', 2.50),
(3, 'គ្រែម', 'Ice cream', 3.00);

-- Tables
INSERT INTO restaurant_tables (table_number, capacity, status) VALUES
(1, 2, 'available'), (2, 4, 'available'), (3, 4, 'available'),
(4, 6, 'available'), (5, 6, 'available'), (6, 8, 'available'),
(7, 2, 'available'), (8, 4, 'available');
