USE ChuyZ_FindIt;

CREATE TABLE IF NOT EXISTS claims (
    claim_id INT AUTO_INCREMENT PRIMARY KEY,
    item_id INT NOT NULL,
    user_id INT NOT NULL,
    proof_description TEXT NOT NULL,
    claim_status ENUM(
        'pending',
        'approved',
        'rejected',
        'completed'
    ) NOT NULL DEFAULT 'pending',
    reviewed_by INT DEFAULT NULL,
    admin_remarks TEXT DEFAULT NULL,
    claim_date TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    reviewed_at TIMESTAMP NULL DEFAULT NULL,

    INDEX idx_claims_item (item_id),
    INDEX idx_claims_user (user_id),
    INDEX idx_claims_reviewer (reviewed_by),
    INDEX idx_claims_status (claim_status),

    CONSTRAINT fk_claims_item
        FOREIGN KEY (item_id)
        REFERENCES items(item_id)
        ON DELETE CASCADE,

    CONSTRAINT fk_claims_user
        FOREIGN KEY (user_id)
        REFERENCES users(user_id)
        ON DELETE CASCADE,

    CONSTRAINT fk_claims_reviewer
        FOREIGN KEY (reviewed_by)
        REFERENCES users(user_id)
        ON DELETE SET NULL
);