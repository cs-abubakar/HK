-- HomeKitchen v2 Database Setup Script
-- Complete rebuild with new authentication and package system

-- Create database
CREATE DATABASE IF NOT EXISTS homekitchen CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
USE homekitchen;

-- Drop existing tables to ensure clean setup
DROP TABLE IF EXISTS notifications;
DROP TABLE IF EXISTS payments;
DROP TABLE IF EXISTS orders;
DROP TABLE IF EXISTS menus;
DROP TABLE IF EXISTS students;
DROP TABLE IF EXISTS packages;
DROP TABLE IF EXISTS admins;

-- Table: admins
CREATE TABLE admins (
    id INT AUTO_INCREMENT PRIMARY KEY,
    username VARCHAR(50) UNIQUE NOT NULL,
    password VARCHAR(255) NOT NULL,
    name VARCHAR(100) NOT NULL,
    email VARCHAR(100),
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- Table: packages (Two fixed packages)
CREATE TABLE packages (
    id INT AUTO_INCREMENT PRIMARY KEY,
    name VARCHAR(100) NOT NULL,
    meals_per_day INT NOT NULL COMMENT '1 = One meal, 2 = Two meals',
    price DECIMAL(10,2) NOT NULL,
    duration_days INT NOT NULL DEFAULT 30,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- Table: students (New authentication system - no Widget ID)
CREATE TABLE students (
    id INT AUTO_INCREMENT PRIMARY KEY,
    name VARCHAR(100) NOT NULL,
    wechat_id VARCHAR(100) UNIQUE NOT NULL COMMENT 'Unique identifier for student',
    username VARCHAR(50) UNIQUE COMMENT 'Optional username for login',
    password VARCHAR(255) NOT NULL COMMENT 'Hashed password',
    package_id INT,
    start_date DATE COMMENT 'Package start date',
    end_date DATE COMMENT 'Package expiry date',
    status ENUM('active', 'inactive', 'expired') DEFAULT 'active',
    total_paid DECIMAL(10,2) DEFAULT 0.00,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    FOREIGN KEY (package_id) REFERENCES packages(id) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- Table: menus (Day-specific menu with Pakistani dishes)
CREATE TABLE menus (
    id INT AUTO_INCREMENT PRIMARY KEY,
    date DATE NOT NULL,
    meal_type ENUM('brunch', 'dinner') NOT NULL,
    item_name VARCHAR(200) NOT NULL,
    description TEXT,
    is_available BOOLEAN DEFAULT TRUE,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    INDEX idx_date_meal (date, meal_type)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- Table: orders (Next-day ordering system)
CREATE TABLE orders (
    id INT AUTO_INCREMENT PRIMARY KEY,
    student_id INT NOT NULL,
    meal_type ENUM('brunch', 'dinner') NOT NULL,
    item_name VARCHAR(200) NOT NULL,
    order_date DATE NOT NULL COMMENT 'Date for which order is placed (next day)',
    status ENUM('pending', 'confirmed', 'completed', 'cancelled') DEFAULT 'confirmed',
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (student_id) REFERENCES students(id) ON DELETE CASCADE,
    UNIQUE KEY unique_student_meal_date (student_id, meal_type, order_date),
    INDEX idx_order_date (order_date),
    INDEX idx_student (student_id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- Table: payments
CREATE TABLE payments (
    id INT AUTO_INCREMENT PRIMARY KEY,
    student_id INT NOT NULL,
    amount DECIMAL(10,2) NOT NULL,
    payment_date DATE NOT NULL,
    payment_method ENUM('cash', 'wechat', 'alipay', 'bank_transfer') DEFAULT 'wechat',
    remarks TEXT,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (student_id) REFERENCES students(id) ON DELETE CASCADE,
    INDEX idx_student_payment (student_id),
    INDEX idx_payment_date (payment_date)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- Table: notifications (Expiry reminders)
CREATE TABLE notifications (
    id INT AUTO_INCREMENT PRIMARY KEY,
    student_id INT NOT NULL,
    message TEXT NOT NULL,
    type ENUM('expiry_warning', 'payment_reminder', 'general') DEFAULT 'general',
    is_read BOOLEAN DEFAULT FALSE,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (student_id) REFERENCES students(id) ON DELETE CASCADE,
    INDEX idx_student_unread (student_id, is_read)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- Insert default admin (password: admin123)
INSERT INTO admins (username, password, name, email)
VALUES ('admin', '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi', 'System Administrator', 'admin@homekitchen.local');

-- Insert fixed packages
INSERT INTO packages (name, meals_per_day, price, duration_days) VALUES
('One-Time Meal Package', 1, 280.00, 30),
('Two-Time Meal Package', 2, 500.00, 30);

-- Insert sample students (password for all: student123)
INSERT INTO students (name, wechat_id, username, password, package_id, start_date, end_date, status, total_paid) VALUES
('Ali Ahmed', 'wechat_ali', 'ali', '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi', 2, '2025-01-01', '2025-01-31', 'active', 500.00),
('Fatima Khan', 'wechat_fatima', 'fatima', '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi', 1, '2025-01-05', '2025-02-04', 'active', 280.00),
('Hassan Mahmood', 'wechat_hassan', 'hassan', '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi', 2, '2025-01-10', '2025-02-09', 'active', 500.00),
('Ayesha Malik', 'wechat_ayesha', 'ayesha', '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi', 1, '2025-01-15', '2025-02-14', 'active', 280.00),
('Usman Tariq', 'wechat_usman', 'usman', '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi', 2, '2024-12-25', '2025-01-24', 'active', 500.00);

-- Insert Pakistani menu items for today
INSERT INTO menus (date, meal_type, item_name, description) VALUES
-- Today's Brunch
(CURDATE(), 'brunch', 'Chicken Biryani', 'Fragrant basmati rice with spiced chicken'),
(CURDATE(), 'brunch', 'Aloo Gosht', 'Mutton curry with potatoes'),
(CURDATE(), 'brunch', 'Daal Chawal', 'Lentils with steamed rice'),
(CURDATE(), 'brunch', 'Mixed Vegetables', 'Seasonal vegetables curry'),
-- Today's Dinner
(CURDATE(), 'dinner', 'Chicken Karahi', 'Spicy chicken cooked in wok'),
(CURDATE(), 'dinner', 'Beef Nihari', 'Slow-cooked beef stew'),
(CURDATE(), 'dinner', 'Palak Paneer', 'Spinach with cottage cheese'),
(CURDATE(), 'dinner', 'Fish Fry', 'Crispy fried fish with spices');

-- Insert next day menu items
INSERT INTO menus (date, meal_type, item_name, description) VALUES
-- Tomorrow's Brunch
(DATE_ADD(CURDATE(), INTERVAL 1 DAY), 'brunch', 'Haleem', 'Wheat and meat porridge'),
(DATE_ADD(CURDATE(), INTERVAL 1 DAY), 'brunch', 'Chicken Qorma', 'Creamy chicken curry'),
(DATE_ADD(CURDATE(), INTERVAL 1 DAY), 'brunch', 'Chana Masala', 'Spiced chickpea curry'),
(DATE_ADD(CURDATE(), INTERVAL 1 DAY), 'brunch', 'Vegetable Pulao', 'Aromatic rice with vegetables'),
-- Tomorrow's Dinner
(DATE_ADD(CURDATE(), INTERVAL 1 DAY), 'dinner', 'Mutton Karahi', 'Spicy mutton in wok'),
(DATE_ADD(CURDATE(), INTERVAL 1 DAY), 'dinner', 'Chicken Jalfrezi', 'Stir-fried chicken with peppers'),
(DATE_ADD(CURDATE(), INTERVAL 1 DAY), 'dinner', 'Baingan Bharta', 'Smoked eggplant curry'),
(DATE_ADD(CURDATE(), INTERVAL 1 DAY), 'dinner', 'Seekh Kabab', 'Grilled minced meat skewers');

-- Check if tomorrow is Sunday, if so add Aloo Paratha for brunch
INSERT INTO menus (date, meal_type, item_name, description)
SELECT DATE_ADD(CURDATE(), INTERVAL 1 DAY), 'brunch', 'Aloo Paratha', 'Potato-stuffed flatbread (Sunday Special)'
WHERE DAYOFWEEK(DATE_ADD(CURDATE(), INTERVAL 1 DAY)) = 1; -- 1 = Sunday

-- Insert sample payments
INSERT INTO payments (student_id, amount, payment_date, payment_method, remarks) VALUES
(1, 500.00, '2025-01-01', 'wechat', 'Two-Time Meal Package payment'),
(2, 280.00, '2025-01-05', 'alipay', 'One-Time Meal Package payment'),
(3, 500.00, '2025-01-10', 'wechat', 'Two-Time Meal Package payment'),
(4, 280.00, '2025-01-15', 'cash', 'One-Time Meal Package payment'),
(5, 500.00, '2024-12-25', 'bank_transfer', 'Two-Time Meal Package payment');

-- Create sample notifications for expiring packages
INSERT INTO notifications (student_id, message, type, is_read)
SELECT id,
       CONCAT('Your package will expire on ', end_date, '. Please renew soon.'),
       'expiry_warning',
       FALSE
FROM students
WHERE end_date <= DATE_ADD(CURDATE(), INTERVAL 7 DAY)
  AND end_date >= CURDATE()
  AND status = 'active';

-- Success message
SELECT 'HomeKitchen v2 Database Setup Complete!' as Status;
SELECT 'Admin Login: admin / admin123' as AdminCredentials;
SELECT 'Student Login: ali / student123 (or fatima, hassan, ayesha, usman)' as StudentCredentials;
SELECT COUNT(*) as TotalStudents FROM students;
SELECT COUNT(*) as TotalMenuItems FROM menus;
SELECT COUNT(*) as TotalPackages FROM packages;
