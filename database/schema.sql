-- Futsal Management System — Database Schema
-- Import this file into phpMyAdmin (or `mysql -u root -p < schema.sql`) before running the app.

CREATE DATABASE IF NOT EXISTS futsal_system CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
USE futsal_system;

-- ---------------------------------------------------------------
-- Users
-- ---------------------------------------------------------------
CREATE TABLE IF NOT EXISTS users (
    user_id INT AUTO_INCREMENT PRIMARY KEY,
    name VARCHAR(100) NOT NULL,
    email VARCHAR(150) NOT NULL UNIQUE,
    password VARCHAR(255) NOT NULL,
    role ENUM('admin','player') NOT NULL DEFAULT 'player',
    email_notif TINYINT(1) NOT NULL DEFAULT 1,
    sms_notif TINYINT(1) NOT NULL DEFAULT 0,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB;

-- ---------------------------------------------------------------
-- Courts
-- ---------------------------------------------------------------
CREATE TABLE IF NOT EXISTS courts (
    court_id INT AUTO_INCREMENT PRIMARY KEY,
    court_name VARCHAR(100) NOT NULL,
    location VARCHAR(150) NOT NULL,
    price_per_hour DECIMAL(10,2) NOT NULL,
    image VARCHAR(255) DEFAULT NULL,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB;

-- ---------------------------------------------------------------
-- Bookings
-- ---------------------------------------------------------------
CREATE TABLE IF NOT EXISTS bookings (
    booking_id INT AUTO_INCREMENT PRIMARY KEY,
    user_id INT NOT NULL,
    court_id INT NOT NULL,
    booking_date DATE NOT NULL,
    time_slot VARCHAR(20) NOT NULL,
    status ENUM('pending','confirmed','cancelled') NOT NULL DEFAULT 'confirmed',
    amount DECIMAL(10,2) NOT NULL DEFAULT 0,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (user_id) REFERENCES users(user_id) ON DELETE CASCADE,
    FOREIGN KEY (court_id) REFERENCES courts(court_id) ON DELETE CASCADE,
    UNIQUE KEY unique_slot (court_id, booking_date, time_slot)
) ENGINE=InnoDB;

-- ---------------------------------------------------------------
-- Payments
-- ---------------------------------------------------------------
CREATE TABLE IF NOT EXISTS payments (
    payment_id INT AUTO_INCREMENT PRIMARY KEY,
    booking_id INT NOT NULL,
    amount DECIMAL(10,2) NOT NULL,
    method ENUM('cash','online') NOT NULL DEFAULT 'cash',
    payment_date DATE NOT NULL,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (booking_id) REFERENCES bookings(booking_id) ON DELETE CASCADE
) ENGINE=InnoDB;

-- ---------------------------------------------------------------
-- Seed data
-- ---------------------------------------------------------------

-- Default admin login: admin@futsal.com / admin123
-- Default player login: ravi@futsal.com  / player123
INSERT INTO users (name, email, password, role) VALUES
('Admin User', 'admin@futsal.com', '$2b$10$VBhwD1dTVbA9HiU3xalmk.PMntjfFJxQkopIclOL3XEkC0RqFbfx2', 'admin'),
('Ravi Sharma', 'ravi@futsal.com', '$2b$10$.xFS3xxwu8ACzQ21Zrld4OKO5mWMrf8NPVdhHhe5FlYR9l0llDgNW', 'player'),
('Priya Singh', 'priya@futsal.com', '$2b$10$.xFS3xxwu8ACzQ21Zrld4OKO5mWMrf8NPVdhHhe5FlYR9l0llDgNW', 'player');

INSERT INTO courts (court_name, location, price_per_hour) VALUES
('City Futsal', 'Baneshwor, Kathmandu', 800.00),
('Green Field Arena', 'Lazimpat, Kathmandu', 900.00),
('Riverside Court', 'Kupondole, Lalitpur', 750.00);
