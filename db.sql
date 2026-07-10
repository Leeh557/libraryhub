-- LibraryHub database import
-- Import this file in phpMyAdmin to create the database, tables, and starter data.
-- Default login accounts:
--   admin@libraryhub.com     / admin123
--   librarian@libraryhub.com / librarian123
--   member@libraryhub.com    / member123

SET SQL_MODE = 'NO_AUTO_VALUE_ON_ZERO';
SET time_zone = '+00:00';
SET NAMES utf8mb4;

CREATE DATABASE IF NOT EXISTS libraryhub
    CHARACTER SET utf8mb4
    COLLATE utf8mb4_unicode_ci;

USE libraryhub;

SET FOREIGN_KEY_CHECKS = 0;

DROP TABLE IF EXISTS audit_logs;
DROP TABLE IF EXISTS fines;
DROP TABLE IF EXISTS reservations;
DROP TABLE IF EXISTS loans;
DROP TABLE IF EXISTS books;
DROP TABLE IF EXISTS categories;
DROP TABLE IF EXISTS members;
DROP TABLE IF EXISTS librarians;
DROP TABLE IF EXISTS users;
DROP TABLE IF EXISTS roles;

SET FOREIGN_KEY_CHECKS = 1;

CREATE TABLE roles (
    role_id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    role_name VARCHAR(50) NOT NULL UNIQUE KEY,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE users (
    user_id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    role_id INT UNSIGNED NOT NULL,
    email VARCHAR(150) NOT NULL UNIQUE KEY,
    password_hash VARCHAR(255) NOT NULL,
    status ENUM('active','inactive','suspended') DEFAULT 'active',
    last_login TIMESTAMP NULL,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    FOREIGN KEY (role_id) REFERENCES roles(role_id) ON DELETE RESTRICT
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE members (
    member_id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    user_id INT UNSIGNED NOT NULL UNIQUE KEY,
    encrypted_first_name TEXT NOT NULL,
    encrypted_last_name TEXT NOT NULL,
    encrypted_phone TEXT NULL,
    encrypted_address TEXT NULL,
    membership_date DATE NOT NULL,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    FOREIGN KEY (user_id) REFERENCES users(user_id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE librarians (
    librarian_id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    user_id INT UNSIGNED NOT NULL UNIQUE KEY,
    encrypted_first_name TEXT NOT NULL,
    encrypted_last_name TEXT NOT NULL,
    encrypted_phone TEXT NULL,
    hire_date DATE NOT NULL,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    FOREIGN KEY (user_id) REFERENCES users(user_id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE categories (
    category_id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    category_name VARCHAR(100) NOT NULL UNIQUE KEY,
    description TEXT NULL,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE books (
    book_id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    category_id INT UNSIGNED NOT NULL,
    encrypted_title TEXT NOT NULL,
    encrypted_author TEXT NOT NULL,
    encrypted_publisher TEXT NULL,
    isbn VARCHAR(20) NULL UNIQUE KEY,
    publication_year YEAR NULL,
    total_copies INT UNSIGNED NOT NULL DEFAULT 1,
    available_copies INT UNSIGNED NOT NULL DEFAULT 1,
    status ENUM('available','unavailable','archived') DEFAULT 'available',
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    FOREIGN KEY (category_id) REFERENCES categories(category_id) ON DELETE RESTRICT,
    CHECK (total_copies >= 0),
    CHECK (available_copies >= 0),
    CHECK (available_copies <= total_copies)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE loans (
    loan_id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    book_id INT UNSIGNED NOT NULL,
    member_id INT UNSIGNED NOT NULL,
    user_id INT UNSIGNED NOT NULL COMMENT 'Librarian who processed the loan',
    loan_date DATE NOT NULL,
    due_date DATE NOT NULL,
    return_date DATE NULL,
    status ENUM('borrowed','returned','overdue') DEFAULT 'borrowed',
    fine_amount DECIMAL(10,2) DEFAULT 0.00,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    FOREIGN KEY (book_id) REFERENCES books(book_id) ON DELETE RESTRICT,
    FOREIGN KEY (member_id) REFERENCES members(member_id) ON DELETE RESTRICT,
    FOREIGN KEY (user_id) REFERENCES users(user_id) ON DELETE RESTRICT,
    CHECK (due_date >= loan_date)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE reservations (
    reservation_id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    book_id INT UNSIGNED NOT NULL,
    member_id INT UNSIGNED NOT NULL,
    reservation_date DATE NOT NULL,
    expiry_date DATE NOT NULL,
    status ENUM('pending','fulfilled','cancelled','expired') DEFAULT 'pending',
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    FOREIGN KEY (book_id) REFERENCES books(book_id) ON DELETE RESTRICT,
    FOREIGN KEY (member_id) REFERENCES members(member_id) ON DELETE RESTRICT,
    CHECK (expiry_date >= reservation_date)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE fines (
    fine_id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    loan_id INT UNSIGNED NOT NULL,
    amount DECIMAL(10,2) NOT NULL DEFAULT 0.00,
    paid_amount DECIMAL(10,2) NOT NULL DEFAULT 0.00,
    status ENUM('pending','paid','waived') DEFAULT 'pending',
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    FOREIGN KEY (loan_id) REFERENCES loans(loan_id) ON DELETE RESTRICT,
    CHECK (amount >= 0),
    CHECK (paid_amount >= 0),
    CHECK (paid_amount <= amount)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE audit_logs (
    log_id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    user_id INT UNSIGNED NULL,
    action VARCHAR(255) NOT NULL,
    details TEXT NULL,
    ip_address VARCHAR(45) NULL,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (user_id) REFERENCES users(user_id) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE INDEX idx_books_category ON books(category_id);
CREATE INDEX idx_books_status ON books(status);
CREATE INDEX idx_loans_member ON loans(member_id);
CREATE INDEX idx_loans_book ON loans(book_id);
CREATE INDEX idx_loans_status ON loans(status);
CREATE INDEX idx_loans_due_date ON loans(due_date);
CREATE INDEX idx_reservations_member ON reservations(member_id);
CREATE INDEX idx_reservations_book ON reservations(book_id);
CREATE INDEX idx_reservations_status ON reservations(status);
CREATE INDEX idx_audit_user ON audit_logs(user_id);
CREATE INDEX idx_audit_created ON audit_logs(created_at);

INSERT INTO roles (role_id, role_name, created_at) VALUES
(1, 'admin', NOW()),
(2, 'librarian', NOW()),
(3, 'member', NOW());

INSERT INTO users (user_id, role_id, email, password_hash, status, created_at) VALUES
(1, 1, 'admin@libraryhub.com', '$2y$12$ZN.wUfePpuRtao/PHIiDfecezxGlIw0I/5Kh0v8v9Eis0OZfw87fa', 'active', NOW()),
(2, 2, 'librarian@libraryhub.com', '$2y$12$Amjb06GF4m5FHxIeno832.r3lHaJbBmVSxJLUIJ.rKdoxS0ZXqIX.', 'active', NOW()),
(3, 3, 'member@libraryhub.com', '$2y$12$u5CwQeI2.QeEvdNHtTgoEOfwuVUOJVrlau1cwQplDP7MEgACFDFSa', 'active', NOW());

INSERT INTO librarians (librarian_id, user_id, encrypted_first_name, encrypted_last_name, encrypted_phone, hire_date, created_at) VALUES
(1, 1, 'PLACEHOLDER_ENC', 'PLACEHOLDER_ENC', 'PLACEHOLDER_ENC', '2026-07-08', NOW()),
(2, 2, 'PLACEHOLDER_ENC', 'PLACEHOLDER_ENC', 'PLACEHOLDER_ENC', '2026-07-08', NOW());

INSERT INTO members (member_id, user_id, encrypted_first_name, encrypted_last_name, encrypted_phone, encrypted_address, membership_date, created_at) VALUES
(1, 3, 'PLACEHOLDER_ENC', 'PLACEHOLDER_ENC', 'PLACEHOLDER_ENC', 'PLACEHOLDER_ENC', '2026-07-08', NOW());

INSERT INTO categories (category_id, category_name, description, created_at) VALUES
(1, 'Fiction', 'Novels, short stories, and imaginative literature', NOW()),
(2, 'Science', 'Books covering scientific topics and discoveries', NOW()),
(3, 'Technology', 'Computing, engineering, and technical subjects', NOW()),
(4, 'History', 'Historical accounts, biographies, and timelines', NOW()),
(5, 'Business', 'Management, entrepreneurship, and finance', NOW()),
(6, 'Self-Help', 'Personal development and motivational books', NOW());

INSERT INTO books (book_id, category_id, encrypted_title, encrypted_author, encrypted_publisher, isbn, publication_year, total_copies, available_copies, status, created_at) VALUES
(1, 1, 'PLACEHOLDER_ENC', 'PLACEHOLDER_ENC', 'PLACEHOLDER_ENC', '978-3-16-148410-0', 2010, 5, 3, 'available', NOW()),
(2, 1, 'PLACEHOLDER_ENC', 'PLACEHOLDER_ENC', 'PLACEHOLDER_ENC', '978-1-40-289462-6', 2015, 3, 2, 'available', NOW()),
(3, 2, 'PLACEHOLDER_ENC', 'PLACEHOLDER_ENC', 'PLACEHOLDER_ENC', '978-0-74-327356-5', 2018, 4, 4, 'available', NOW()),
(4, 3, 'PLACEHOLDER_ENC', 'PLACEHOLDER_ENC', 'PLACEHOLDER_ENC', '978-0-13-468599-1', 2020, 6, 5, 'available', NOW()),
(5, 4, 'PLACEHOLDER_ENC', 'PLACEHOLDER_ENC', 'PLACEHOLDER_ENC', '978-0-39-959050-6', 2019, 2, 1, 'available', NOW()),
(6, 5, 'PLACEHOLDER_ENC', 'PLACEHOLDER_ENC', 'PLACEHOLDER_ENC', '978-0-06-245771-4', 2021, 4, 3, 'available', NOW()),
(7, 6, 'PLACEHOLDER_ENC', 'PLACEHOLDER_ENC', 'PLACEHOLDER_ENC', '978-1-52-474766-0', 2017, 3, 3, 'available', NOW());

INSERT INTO loans (loan_id, book_id, member_id, user_id, loan_date, due_date, return_date, status, fine_amount, created_at) VALUES
(1, 1, 1, 2, '2026-06-15', '2026-06-29', NULL, 'borrowed', 0.00, NOW()),
(2, 5, 1, 2, '2026-06-10', '2026-06-24', '2026-06-22', 'returned', 0.00, NOW()),
(3, 3, 1, 2, '2026-05-01', '2026-05-15', '2026-05-20', 'returned', 5.00, NOW());

INSERT INTO fines (fine_id, loan_id, amount, paid_amount, status, created_at) VALUES
(1, 3, 5.00, 2.00, 'pending', NOW());

INSERT INTO reservations (reservation_id, book_id, member_id, reservation_date, expiry_date, status, created_at) VALUES
(1, 2, 1, '2026-06-28', '2026-07-05', 'pending', NOW());

INSERT INTO audit_logs (user_id, action, details, ip_address, created_at) VALUES
(1, 'Database imported from db.sql', '{"source":"db.sql"}', '127.0.0.1', NOW());

ALTER TABLE roles AUTO_INCREMENT = 4;
ALTER TABLE users AUTO_INCREMENT = 4;
ALTER TABLE librarians AUTO_INCREMENT = 3;
ALTER TABLE members AUTO_INCREMENT = 2;
ALTER TABLE categories AUTO_INCREMENT = 7;
ALTER TABLE books AUTO_INCREMENT = 8;
ALTER TABLE loans AUTO_INCREMENT = 4;
ALTER TABLE fines AUTO_INCREMENT = 2;
ALTER TABLE reservations AUTO_INCREMENT = 2;
ALTER TABLE audit_logs AUTO_INCREMENT = 2;
