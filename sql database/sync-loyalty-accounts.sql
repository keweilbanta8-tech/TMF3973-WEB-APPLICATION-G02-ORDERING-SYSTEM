-- Existing database: create missing loyalty tables and zero-point accounts.
-- Select your project database before running. Existing balances are preserved.
CREATE TABLE IF NOT EXISTS loyalty_accounts (
    loyalty_id INT AUTO_INCREMENT PRIMARY KEY,
    userId INT NOT NULL UNIQUE,
    membership_status VARCHAR(50) NOT NULL DEFAULT 'Member',
    points_balance INT NOT NULL DEFAULT 0,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    CONSTRAINT fk_loyalty_user FOREIGN KEY (userId)
        REFERENCES user_information(userId) ON DELETE RESTRICT,
    CONSTRAINT chk_loyalty_balance CHECK (points_balance >= 0)
);

CREATE TABLE IF NOT EXISTS loyalty_transactions (
    transaction_id INT AUTO_INCREMENT PRIMARY KEY,
    loyalty_id INT NOT NULL,
    points_change INT NOT NULL,
    reason VARCHAR(255) NOT NULL,
    adjusted_by INT NULL,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    CONSTRAINT fk_transaction_loyalty FOREIGN KEY (loyalty_id)
        REFERENCES loyalty_accounts(loyalty_id) ON DELETE RESTRICT,
    CONSTRAINT fk_transaction_staff FOREIGN KEY (adjusted_by)
        REFERENCES user_information(userId) ON DELETE SET NULL,
    CONSTRAINT chk_points_change CHECK (points_change <> 0)
);

INSERT INTO loyalty_accounts (userId)
SELECT u.userId FROM user_information u
LEFT JOIN loyalty_accounts l ON l.userId = u.userId
WHERE u.Role = 'member' AND l.userId IS NULL;
