-- Digital Library Database Setup Script
-- Generated on May 15, 2025

-- Create database if it doesn't exist
CREATE DATABASE IF NOT EXISTS digital_library_db CHARACTER SET utf8mb4 COLLATE utf8mb4_general_ci;

-- Select database for use
USE digital_library_db;

-- Users table
CREATE TABLE IF NOT EXISTS users (
    user_id INT AUTO_INCREMENT PRIMARY KEY,
    username VARCHAR(50) NOT NULL UNIQUE,
    password VARCHAR(255) NOT NULL,
    email VARCHAR(100) NOT NULL UNIQUE,
    full_name VARCHAR(100) NOT NULL,
    registration_date DATETIME DEFAULT CURRENT_TIMESTAMP,
    last_login DATETIME,
    status ENUM('active', 'inactive', 'suspended') DEFAULT 'active'
);

-- Ebooks table
CREATE TABLE IF NOT EXISTS ebooks (
    book_id INT AUTO_INCREMENT PRIMARY KEY,
    title VARCHAR(255) NOT NULL,
    author VARCHAR(100) NOT NULL,
    description TEXT,
    category_id INT,
    file_path VARCHAR(255),
    cover_image VARCHAR(255),
    publication_year INT,
    publisher VARCHAR(100),
    isbn VARCHAR(20),
    page_count INT,
    added_date DATETIME DEFAULT CURRENT_TIMESTAMP,
    status ENUM('available', 'unavailable') DEFAULT 'available',
    total_copies INT DEFAULT 1,
    available_copies INT DEFAULT 1
);

-- Categories table
CREATE TABLE IF NOT EXISTS categories (
    category_id INT AUTO_INCREMENT PRIMARY KEY,
    name VARCHAR(50) NOT NULL,
    description TEXT
);

-- Borrow records table
CREATE TABLE IF NOT EXISTS borrow_records (
    borrow_id INT AUTO_INCREMENT PRIMARY KEY,
    user_id INT NOT NULL,
    book_id INT NOT NULL,
    borrow_date DATETIME DEFAULT CURRENT_TIMESTAMP,
    due_date DATETIME NOT NULL,
    return_date DATETIME,
    status ENUM('borrowed', 'returned', 'overdue') DEFAULT 'borrowed',
    FOREIGN KEY (user_id) REFERENCES users(user_id),
    FOREIGN KEY (book_id) REFERENCES ebooks(book_id)
);

-- Admins table
CREATE TABLE IF NOT EXISTS admins (
    admin_id INT AUTO_INCREMENT PRIMARY KEY,
    username VARCHAR(50) NOT NULL UNIQUE,
    password VARCHAR(255) NOT NULL,
    email VARCHAR(100) NOT NULL UNIQUE,
    full_name VARCHAR(100) NOT NULL,
    role ENUM('super_admin', 'librarian') DEFAULT 'librarian',
    last_login DATETIME
);

-- Contact messages table
CREATE TABLE IF NOT EXISTS contact_messages (
    id INT AUTO_INCREMENT PRIMARY KEY,
    name VARCHAR(100) NOT NULL,
    email VARCHAR(100) NOT NULL,
    subject VARCHAR(200) NOT NULL,
    message TEXT NOT NULL,
    ip_address VARCHAR(45) NOT NULL,
    submission_date DATETIME DEFAULT CURRENT_TIMESTAMP,
    status ENUM('new', 'read', 'responded') DEFAULT 'new'
);

-- Insert default admin (password: admin123)
INSERT INTO admins (username, password, email, full_name, role) 
VALUES ('admin', '$2y$10$0aOmd0DhMeQFANXVmUKzSOIVQzomcqpHAEhJLKNVmaLLEK9ID1f2a', 'admin@digitallibrary.com', 'System Administrator', 'super_admin');

-- Insert default categories
INSERT INTO categories (name, description) VALUES 
('Fiction', 'Novels, short stories, and other fictional works'),
('Non-Fiction', 'Factual and informative literature'),
('Science', 'Books about scientific topics and research'),
('Technology', 'Books related to technology and computing'),
('History', 'Historical accounts and analyses');

-- To run this script in MySQL command line:
-- mysql -u root -p < db_setup.sql

-- To run this script in phpMyAdmin:
-- 1. Login to phpMyAdmin
-- 2. Select "Import" tab
-- 3. Browse for this file
-- 4. Click "Go"
