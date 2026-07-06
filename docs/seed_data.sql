-- Seed data for LibraryHub
-- Includes default admin, sample categories, books, librarians, members, loans, and reservations.

USE libraryhub;

-- Default admin account
-- Password: admin123 (change in production)
INSERT INTO users (role_id, email, password_hash, status, created_at)
VALUES (1, 'admin@libraryhub.com', '$2y$12$ZN.wUfePpuRtao/PHIiDfecezxGlIw0I/5Kh0v8v9Eis0OZfw87fa', 'active', NOW());

-- Default librarian account
-- Password: librarian123
INSERT INTO users (role_id, email, password_hash, status, created_at)
VALUES (2, 'librarian@libraryhub.com', '$2y$12$Amjb06GF4m5FHxIeno832.r3lHaJbBmVSxJLUIJ.rKdoxS0ZXqIX.', 'active', NOW());

-- Default member account
-- Password: member123
INSERT INTO users (role_id, email, password_hash, status, created_at)
VALUES (3, 'member@libraryhub.com', '$2y$12$u5CwQeI2.QeEvdNHtTgoEOfwuVUOJVrlau1cwQplDP7MEgACFDFSa', 'active', NOW());

-- Categories
INSERT INTO categories (category_name, description) VALUES
('Fiction', 'Novels, short stories, and imaginative literature'),
('Science', 'Books covering scientific topics and discoveries'),
('Technology', 'Computing, engineering, and technical subjects'),
('History', 'Historical accounts, biographies, and timelines'),
('Business', 'Management, entrepreneurship, and finance'),
('Self-Help', 'Personal development and motivational books');

-- Note: Book seed records use placeholder encrypted values.
-- Real encrypted data should be inserted via the application.
-- The placeholders below are for structural demonstration only.

INSERT INTO books (category_id, encrypted_title, encrypted_author, encrypted_publisher, isbn, publication_year, total_copies, available_copies, status) VALUES
(1, 'PLACEHOLDER_ENC', 'PLACEHOLDER_ENC', 'PLACEHOLDER_ENC', '978-3-16-148410-0', 2010, 5, 3, 'available'),
(1, 'PLACEHOLDER_ENC', 'PLACEHOLDER_ENC', 'PLACEHOLDER_ENC', '978-1-40-289462-6', 2015, 3, 2, 'available'),
(2, 'PLACEHOLDER_ENC', 'PLACEHOLDER_ENC', 'PLACEHOLDER_ENC', '978-0-74-327356-5', 2018, 4, 4, 'available'),
(3, 'PLACEHOLDER_ENC', 'PLACEHOLDER_ENC', 'PLACEHOLDER_ENC', '978-0-13-468599-1', 2020, 6, 5, 'available'),
(4, 'PLACEHOLDER_ENC', 'PLACEHOLDER_ENC', 'PLACEHOLDER_ENC', '978-0-39-959050-6', 2019, 2, 1, 'available'),
(5, 'PLACEHOLDER_ENC', 'PLACEHOLDER_ENC', 'PLACEHOLDER_ENC', '978-0-06-245771-4', 2021, 4, 3, 'available'),
(6, 'PLACEHOLDER_ENC', 'PLACEHOLDER_ENC', 'PLACEHOLDER_ENC', '978-1-52-474766-0', 2017, 3, 3, 'available');

-- Sample loans
INSERT INTO loans (book_id, member_id, user_id, loan_date, due_date, return_date, status, fine_amount) VALUES
(1, 1, 2, '2026-06-15', '2026-06-29', NULL, 'borrowed', 0.00),
(5, 1, 2, '2026-06-10', '2026-06-24', '2026-06-22', 'returned', 0.00),
(3, 1, 2, '2026-05-01', '2026-05-15', '2026-05-20', 'returned', 5.00);

-- Sample fine linked to overdue returned loan
INSERT INTO fines (loan_id, amount, paid_amount, status) VALUES
(3, 5.00, 2.00, 'pending');

-- Sample reservation
INSERT INTO reservations (book_id, member_id, reservation_date, expiry_date, status) VALUES
(2, 1, '2026-06-28', '2026-07-05', 'pending');
