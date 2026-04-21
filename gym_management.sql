-- Gym Membership Management System Database Schema
-- Run this in phpMyAdmin after creating database 'gym_management'

CREATE DATABASE IF NOT EXISTS gym_management;
USE gym_management;

-- Admin users table
CREATE TABLE IF NOT EXISTS admins (
    id INT AUTO_INCREMENT PRIMARY KEY,
    username VARCHAR(50) UNIQUE NOT NULL,
    password VARCHAR(255) NOT NULL,
    email VARCHAR(100),
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
);

-- Members table
CREATE TABLE IF NOT EXISTS members (
    id INT AUTO_INCREMENT PRIMARY KEY,
    full_name VARCHAR(100) NOT NULL,
    email VARCHAR(100),
    phone VARCHAR(20),
    address TEXT,
    membership_start DATE NOT NULL,
    membership_end DATE NOT NULL,
    status ENUM('active', 'expired', 'suspended') DEFAULT 'active',
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP
);

-- Payments table
CREATE TABLE IF NOT EXISTS payments (
    id INT AUTO_INCREMENT PRIMARY KEY,
    member_id INT NOT NULL,
    amount DECIMAL(10, 2) NOT NULL,
    payment_date DATE NOT NULL,
    payment_method ENUM('cash', 'card', 'upi', 'bank_transfer') DEFAULT 'cash',
    notes TEXT,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (member_id) REFERENCES members(id) ON DELETE CASCADE
);

-- Notifications table
CREATE TABLE IF NOT EXISTS notifications (
    id INT AUTO_INCREMENT PRIMARY KEY,
    member_id INT NOT NULL,
    message TEXT NOT NULL,
    type ENUM('expiring', 'expired') NOT NULL,
    is_read BOOLEAN DEFAULT FALSE,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (member_id) REFERENCES members(id) ON DELETE CASCADE
);

-- Insert default admin (username: admin, password: admin123)
-- Password hash generated with: password_hash('admin123', PASSWORD_DEFAULT)
INSERT INTO admins (username, password, email) 
VALUES ('admin', '$2y$10$e0MYzXyjpJS7Pd0RVvHwHeFtXjdnKZh.1DbDPLZZZLGNZLfCCGmHK', 'admin@gym.com');

-- Insert sample members for testing
INSERT INTO members (full_name, email, phone, membership_start, membership_end, status) VALUES
('John Doe', 'john@example.com', '9876543210', '2025-01-01', '2025-12-31', 'active'),
('Jane Smith', 'jane@example.com', '9876543211', '2024-11-01', '2025-11-30', 'active'),
('Mike Johnson', 'mike@example.com', '9876543212', '2025-01-15', '2025-02-14', 'active'),
('Sarah Williams', 'sarah@example.com', '9876543213', '2024-10-01', '2025-01-31', 'active'),
('Tom Brown', 'tom@example.com', '9876543214', '2024-08-01', '2024-11-23', 'expired');

-- Insert sample payments
INSERT INTO payments (member_id, amount, payment_date, payment_method, notes) VALUES
(1, 5000.00, '2025-01-01', 'card', 'Annual membership'),
(2, 5000.00, '2024-11-01', 'cash', 'Annual membership'),
(3, 1500.00, '2025-01-15', 'upi', 'Monthly membership'),
(4, 3000.00, '2024-10-01', 'bank_transfer', 'Quarterly membership'),
(5, 5000.00, '2024-08-01', 'cash', 'Annual membership - expired');