-- HomeKitchen Database Setup Script
-- Run this script to create the database and all required tables

-- Create database
CREATE DATABASE IF NOT EXISTS homekitchen CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
USE homekitchen;

-- Table: admins
CREATE TABLE IF NOT EXISTS admins (
    id INT AUTO_INCREMENT PRIMARY KEY,
    username VARCHAR(50) UNIQUE NOT NULL,
    password VARCHAR(255) NOT NULL,
    full_name VARCHAR(100) NOT NULL,
    email VARCHAR(100),
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- Table: packages
CREATE TABLE IF NOT EXISTS packages (
    id INT AUTO_INCREMENT PRIMARY KEY,
    name VARCHAR(100) NOT NULL,
    duration_days INT NOT NULL,
    price DECIMAL(10,2) NOT NULL,
    meals_per_day INT NOT NULL DEFAULT 2,
    start_date DATE,
    end_date DATE,
    status ENUM('active', 'inactive') DEFAULT 'active',
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- Table: users (students)
CREATE TABLE IF NOT EXISTS users (
    id INT AUTO_INCREMENT PRIMARY KEY,
    full_name VARCHAR(100) NOT NULL,
    student_id VARCHAR(50) UNIQUE NOT NULL,
    contact_number VARCHAR(20),
    wechat_id VARCHAR(50),
    widget_id VARCHAR(50) UNIQUE NOT NULL,
    package_id INT,
    start_date DATE,
    total_paid DECIMAL(10,2) DEFAULT 0.00,
    outstanding_balance DECIMAL(10,2) DEFAULT 0.00,
    total_meals_ordered INT DEFAULT 0,
    total_revenue DECIMAL(10,2) DEFAULT 0.00,
    status ENUM('active', 'inactive') DEFAULT 'active',
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (package_id) REFERENCES packages(id) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- Table: menus
CREATE TABLE IF NOT EXISTS menus (
    id INT AUTO_INCREMENT PRIMARY KEY,
    date DATE UNIQUE NOT NULL,
    brunch_items TEXT,
    dinner_items TEXT,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- Table: orders
CREATE TABLE IF NOT EXISTS orders (
    id INT AUTO_INCREMENT PRIMARY KEY,
    user_id INT NOT NULL,
    menu_id INT NOT NULL,
    meal_type ENUM('brunch', 'dinner') NOT NULL,
    selected_item VARCHAR(200),
    base ENUM('rice', 'roti') NOT NULL,
    order_date DATE NOT NULL,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE,
    FOREIGN KEY (menu_id) REFERENCES menus(id) ON DELETE CASCADE,
    UNIQUE KEY unique_order (user_id, order_date, meal_type)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- Table: payments
CREATE TABLE IF NOT EXISTS payments (
    id INT AUTO_INCREMENT PRIMARY KEY,
    user_id INT NOT NULL,
    amount DECIMAL(10,2) NOT NULL,
    payment_method ENUM('cash', 'wechat', 'alipay', 'bank_transfer') DEFAULT 'cash',
    payment_date DATE NOT NULL,
    remarks TEXT,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- Insert default admin account
INSERT INTO admins (username, password, full_name, email)
VALUES ('admin', 'admin123', 'System Administrator', 'admin@homekitchen.local')
ON DUPLICATE KEY UPDATE username=username;

-- Insert sample packages
INSERT INTO packages (name, duration_days, price, meals_per_day, status) VALUES
('Monthly Package - 2 Meals', 30, 600.00, 2, 'active'),
('Monthly Package - 1 Meal', 30, 350.00, 1, 'active'),
('Weekly Package', 7, 150.00, 2, 'active'),
('15-Day Package', 15, 300.00, 2, 'active')
ON DUPLICATE KEY UPDATE name=name;

-- Insert sample students
INSERT INTO users (full_name, student_id, contact_number, wechat_id, widget_id, package_id, start_date, total_paid, outstanding_balance) VALUES
('Zhang Wei', 'STU2025001', '13800138001', 'zhangwei_wx', 'WID001', 1, '2025-01-01', 600.00, 0.00),
('Li Ming', 'STU2025002', '13800138002', 'liming_wx', 'WID002', 1, '2025-01-01', 400.00, 200.00),
('Wang Fang', 'STU2025003', '13800138003', 'wangfang_wx', 'WID003', 2, '2025-01-05', 350.00, 0.00),
('Liu Yang', 'STU2025004', '13800138004', 'liuyang_wx', 'WID004', 1, '2025-01-10', 300.00, 300.00),
('Chen Xia', 'STU2025005', '13800138005', 'chenxia_wx', 'WID005', 3, '2025-01-15', 150.00, 0.00)
ON DUPLICATE KEY UPDATE student_id=student_id;

-- Insert today's menu
INSERT INTO menus (date, brunch_items, dinner_items) VALUES
(CURDATE(),
'Chicken Curry with Rice/Roti, Veg Mix Rice/Roti, Egg Fried Rice, Dal Rice',
'Beef Stir Fry with Rice/Roti, Mapo Tofu Rice/Roti, Fish Curry Rice/Roti, Veg Noodles')
ON DUPLICATE KEY UPDATE brunch_items=brunch_items;

-- Insert tomorrow's menu
INSERT INTO menus (date, brunch_items, dinner_items) VALUES
(DATE_ADD(CURDATE(), INTERVAL 1 DAY),
'Pork Ribs Rice/Roti, Kung Pao Chicken Rice/Roti, Veg Spring Rolls, Dal Tadka Rice',
'Lamb Curry Rice/Roti, Sweet and Sour Pork Rice/Roti, Paneer Butter Masala Rice/Roti, Egg Noodles')
ON DUPLICATE KEY UPDATE brunch_items=brunch_items;

-- Insert sample payments
INSERT INTO payments (user_id, amount, payment_method, payment_date, remarks) VALUES
(1, 600.00, 'wechat', '2025-01-01', 'Monthly package payment'),
(2, 400.00, 'cash', '2025-01-01', 'Partial payment'),
(3, 350.00, 'alipay', '2025-01-05', 'Full payment'),
(4, 300.00, 'wechat', '2025-01-10', 'Partial payment'),
(5, 150.00, 'cash', '2025-01-15', 'Weekly package payment')
ON DUPLICATE KEY UPDATE user_id=user_id;

-- Create indexes for better performance
CREATE INDEX idx_users_widget ON users(widget_id);
CREATE INDEX idx_users_package ON users(package_id);
CREATE INDEX idx_menus_date ON menus(date);
CREATE INDEX idx_orders_user ON orders(user_id);
CREATE INDEX idx_orders_date ON orders(order_date);
CREATE INDEX idx_payments_user ON payments(user_id);
CREATE INDEX idx_payments_date ON payments(payment_date);

-- Success message
SELECT 'Database setup completed successfully!' as Status;
SELECT 'Default admin: admin / admin123' as Login;
SELECT 'Sample Widget IDs: WID001, WID002, WID003, WID004, WID005' as StudentLogin;
