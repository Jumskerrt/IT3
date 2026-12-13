USE ChuyZ_FindIt;

CREATE TABLE IF NOT EXISTS items (
    item_id INT AUTO_INCREMENT PRIMARY KEY,
    user_id INT NOT NULL,
    category_id INT NOT NULL,
    item_name VARCHAR(150) NOT NULL,
    report_type ENUM('lost', 'found') NOT NULL,
    description TEXT NOT NULL,
    location VARCHAR(255) NOT NULL,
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
    ) NOT NULL DEFAULT 'pending',
    admin_remarks TEXT DEFAULT NULL,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
        ON UPDATE CURRENT_TIMESTAMP,

    INDEX idx_items_user (user_id),
    INDEX idx_items_category (category_id),
    INDEX idx_items_status (status),
    INDEX idx_items_report_type (report_type),

    CONSTRAINT fk_items_user
        FOREIGN KEY (user_id)
        REFERENCES users(user_id)
        ON DELETE CASCADE,

    CONSTRAINT fk_items_category
        FOREIGN KEY (category_id)
        REFERENCES categories(category_id)
        ON DELETE RESTRICT
);