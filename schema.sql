
-- ============================================
-- ChuyZ FindIt
-- Smart Lost and Found Management System
-- Database Schema
-- ============================================

CREATE DATABASE IF NOT EXISTS ChuyZ_FindIt
CHARACTER SET utf8mb4
COLLATE utf8mb4_general_ci;

USE ChuyZ_FindIt;

-- ============================================
-- 1. USERS TABLE
-- ============================================

CREATE TABLE IF NOT EXISTS users (
    user_id INT(11) NOT NULL AUTO_INCREMENT,
    student_number VARCHAR(50) DEFAULT NULL,
    full_name VARCHAR(100) NOT NULL,
    email VARCHAR(100) NOT NULL UNIQUE,
    password VARCHAR(255) NOT NULL,
    role ENUM('admin', 'student') DEFAULT 'student',
    account_status ENUM('active', 'inactive') DEFAULT 'active',
    created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,

    PRIMARY KEY (user_id)
) ENGINE=InnoDB
DEFAULT CHARSET=utf8mb4
COLLATE=utf8mb4_general_ci;


-- ============================================
-- 2. CATEGORIES TABLE
-- ============================================

CREATE TABLE IF NOT EXISTS categories (
    category_id INT(11) NOT NULL AUTO_INCREMENT,
    category_name VARCHAR(100) NOT NULL UNIQUE,
    description TEXT DEFAULT NULL,
    created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,

    PRIMARY KEY (category_id)
) ENGINE=InnoDB
DEFAULT CHARSET=utf8mb4
COLLATE=utf8mb4_general_ci;


-- ============================================
-- 3. ITEMS TABLE
-- ============================================

CREATE TABLE IF NOT EXISTS items (
    item_id INT(11) NOT NULL AUTO_INCREMENT,
    user_id INT(11) NOT NULL,
    category_id INT(11) NOT NULL,
    item_name VARCHAR(150) NOT NULL,
    report_type ENUM('lost', 'found') NOT NULL,
    description TEXT NOT NULL,
    location VARCHAR(150) NOT NULL,
    date_reported DATE NOT NULL,
    image VARCHAR(255) DEFAULT NULL,

    status ENUM(
        'pending',
        'approved',
        'rejected',
        'claim_pending',
        'claimed',
        'returned',
        'closed'
    ) DEFAULT 'pending',

    admin_remarks TEXT DEFAULT NULL,

    created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,

    updated_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP
        ON UPDATE CURRENT_TIMESTAMP,

    PRIMARY KEY (item_id),

    INDEX idx_items_user (user_id),
    INDEX idx_items_category (category_id),
    INDEX idx_items_status (status),
    INDEX idx_items_report_type (report_type),

    CONSTRAINT fk_items_user
        FOREIGN KEY (user_id)
        REFERENCES users(user_id)
        ON UPDATE CASCADE
        ON DELETE RESTRICT,

    CONSTRAINT fk_items_category
        FOREIGN KEY (category_id)
        REFERENCES categories(category_id)
        ON UPDATE CASCADE
        ON DELETE RESTRICT

) ENGINE=InnoDB
DEFAULT CHARSET=utf8mb4
COLLATE=utf8mb4_general_ci;


-- ============================================
-- 4. CLAIMS TABLE
-- ============================================

CREATE TABLE IF NOT EXISTS claims (
    claim_id INT(11) NOT NULL AUTO_INCREMENT,
    item_id INT(11) NOT NULL,
    user_id INT(11) NOT NULL,
    proof_description TEXT NOT NULL,

    claim_status ENUM(
        'pending',
        'approved',
        'rejected',
        'completed'
    ) DEFAULT 'pending',

    reviewed_by INT(11) DEFAULT NULL,
    admin_remarks TEXT DEFAULT NULL,

    claim_date TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    reviewed_at TIMESTAMP DEFAULT NULL,

    PRIMARY KEY (claim_id),

    INDEX idx_claims_item (item_id),
    INDEX idx_claims_user (user_id),
    INDEX idx_claims_reviewer (reviewed_by),
    INDEX idx_claims_status (claim_status),

    CONSTRAINT fk_claims_item
        FOREIGN KEY (item_id)
        REFERENCES items(item_id)
        ON UPDATE CASCADE
        ON DELETE RESTRICT,

    CONSTRAINT fk_claims_user
        FOREIGN KEY (user_id)
        REFERENCES users(user_id)
        ON UPDATE CASCADE
        ON DELETE RESTRICT,

    CONSTRAINT fk_claims_reviewer
        FOREIGN KEY (reviewed_by)
        REFERENCES users(user_id)
        ON UPDATE CASCADE
        ON DELETE SET NULL

) ENGINE=InnoDB
DEFAULT CHARSET=utf8mb4
COLLATE=utf8mb4_general_ci;


-- ============================================
-- 5. NOTIFICATIONS TABLE
-- ============================================

CREATE TABLE IF NOT EXISTS notifications (
    notification_id INT(11) NOT NULL AUTO_INCREMENT,
    user_id INT(11) NOT NULL,
    message TEXT NOT NULL,
    is_read TINYINT(1) DEFAULT 0,

    created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,

    PRIMARY KEY (notification_id),

    INDEX idx_notifications_user (user_id),

    CONSTRAINT fk_notifications_user
        FOREIGN KEY (user_id)
        REFERENCES users(user_id)
        ON UPDATE CASCADE
        ON DELETE CASCADE

) ENGINE=InnoDB
DEFAULT CHARSET=utf8mb4
COLLATE=utf8mb4_general_ci;


-- ============================================
-- 6. DEFAULT CATEGORIES
-- ============================================

INSERT IGNORE INTO categories (category_name, description)
VALUES
('Electronics', 'Phones, laptops and electronic devices'),
('Bags', 'Backpacks and handbags'),
('School Supplies', 'Books, notebooks and pens'),
('Clothing', 'Uniforms and other clothing'),
('Accessories', 'Watches, wallets and keys'),
('Others', 'Other miscellaneous items');


-- admin --

INSERT INTO users
(
    student_number,
    full_name,
    email,
    password,
    role,
    account_status
)
VALUES
(
    NULL,
    'ChuyZ Administrator',
    'admin@school.com',
    '$2y$12$eU5kK4En62k42T1e5yyGWuHyCgto8Pz09NJIN9q02Hnu7pNKwPWum',
    'admin',
    'active'
);

-- ============================================
-- END OF DATABASE SCHEMA
-- ============================================
