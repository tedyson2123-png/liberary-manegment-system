-- Library Management System Database
-- Created: 2026

CREATE DATABASE IF NOT EXISTS library_management;
USE library_management;

-- Users table (admins/librarians)
CREATE TABLE IF NOT EXISTS users (
    id INT AUTO_INCREMENT PRIMARY KEY,
    name VARCHAR(100) NOT NULL,
    email VARCHAR(150) NOT NULL UNIQUE,
    password VARCHAR(255) NOT NULL,
    role ENUM('admin', 'librarian') DEFAULT 'librarian',
    avatar VARCHAR(255) DEFAULT NULL,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP
);

-- Books table
CREATE TABLE IF NOT EXISTS books (
    id INT AUTO_INCREMENT PRIMARY KEY,
    isbn VARCHAR(20) UNIQUE,
    title VARCHAR(255) NOT NULL,
    author VARCHAR(150) NOT NULL,
    category VARCHAR(100) NOT NULL,
    publisher VARCHAR(150),
    published_year YEAR,
    total_copies INT NOT NULL DEFAULT 1,
    available_copies INT NOT NULL DEFAULT 1,
    description TEXT,
    cover_image VARCHAR(255) DEFAULT NULL,
    softcopy_path VARCHAR(255) DEFAULT NULL,  -- path to PDF/ebook for online reading
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP
);

-- Migration: add softcopy_path if upgrading existing database
-- ALTER TABLE books ADD COLUMN softcopy_path VARCHAR(255) DEFAULT NULL AFTER cover_image;

-- Members table
CREATE TABLE IF NOT EXISTS members (
    id INT AUTO_INCREMENT PRIMARY KEY,
    member_id VARCHAR(20) NOT NULL UNIQUE,
    name VARCHAR(100) NOT NULL,
    email VARCHAR(150) UNIQUE,
    phone VARCHAR(20),
    address TEXT,
    gender ENUM('male', 'female', 'other'),
    date_of_birth DATE,
    membership_type ENUM('student', 'faculty', 'public') DEFAULT 'student',
    membership_start DATE NOT NULL,
    membership_end DATE NOT NULL,
    status ENUM('active', 'inactive', 'suspended') DEFAULT 'active',
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP
);

-- Transactions table (book issues & returns)
CREATE TABLE IF NOT EXISTS transactions (
    id INT AUTO_INCREMENT PRIMARY KEY,
    book_id INT NOT NULL,
    member_id INT NOT NULL,
    issued_by INT NOT NULL,
    issue_date DATE NOT NULL,
    due_date DATE NOT NULL,
    return_date DATE DEFAULT NULL,
    fine_amount DECIMAL(10,2) DEFAULT 0.00,
    fine_paid TINYINT(1) DEFAULT 0,
    status ENUM('issued', 'returned', 'overdue') DEFAULT 'issued',
    notes TEXT,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    FOREIGN KEY (book_id) REFERENCES books(id) ON DELETE CASCADE,
    FOREIGN KEY (member_id) REFERENCES members(id) ON DELETE CASCADE,
    FOREIGN KEY (issued_by) REFERENCES users(id)
);

-- Book categories
CREATE TABLE IF NOT EXISTS categories (
    id INT AUTO_INCREMENT PRIMARY KEY,
    name VARCHAR(100) NOT NULL UNIQUE,
    description TEXT,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
);

-- Insert default admin user (password: password)
INSERT INTO users (name, email, password, role) VALUES
('System Admin', 'admin@library.com', '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi', 'admin');

-- Insert sample categories
INSERT INTO categories (name) VALUES
('Fiction'), ('Non-Fiction'), ('Science'), ('Technology'), ('History'),
('Biography'), ('Self-Help'), ('Children'), ('Reference'), ('Arts'),
('Academic Books');

-- Add Academic Books if upgrading existing database
INSERT IGNORE INTO categories (name) VALUES ('Academic Books');

-- Insert sample books
INSERT INTO books (isbn, title, author, category, publisher, published_year, total_copies, available_copies, description) VALUES
('978-0-06-112008-4', 'To Kill a Mockingbird', 'Harper Lee', 'Fiction', 'J. B. Lippincott & Co.', 1960, 5, 5, 'A novel about racial injustice and moral growth in the American South.'),
('978-0-7432-7356-5', '1984', 'George Orwell', 'Fiction', 'Secker & Warburg', 1949, 4, 4, 'A dystopian novel set in a totalitarian society.'),
('978-0-14-028329-7', 'The Great Gatsby', 'F. Scott Fitzgerald', 'Fiction', 'Charles Scribner''s Sons', 1925, 3, 3, 'A story of the Jazz Age and the American Dream.'),
('978-0-316-76948-0', 'The Catcher in the Rye', 'J.D. Salinger', 'Fiction', 'Little, Brown and Company', 1951, 3, 3, 'A coming-of-age story narrated by Holden Caulfield.'),
('978-0-7432-7357-2', 'Brave New World', 'Aldous Huxley', 'Fiction', 'Chatto & Windus', 1932, 2, 2, 'A dystopian novel about a futuristic World State.');

-- Insert sample members
INSERT INTO members (member_id, name, email, phone, gender, membership_type, membership_start, membership_end, status) VALUES
('MEM001', 'Alice Johnson', 'alice@example.com', '555-0101', 'female', 'student', '2026-01-01', '2026-12-31', 'active'),
('MEM002', 'Bob Smith', 'bob@example.com', '555-0102', 'male', 'faculty', '2026-01-01', '2026-12-31', 'active'),
('MEM003', 'Carol White', 'carol@example.com', '555-0103', 'female', 'public', '2026-01-01', '2026-06-30', 'active');
