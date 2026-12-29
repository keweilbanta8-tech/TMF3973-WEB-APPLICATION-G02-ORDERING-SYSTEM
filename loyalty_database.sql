-- UI-10: Roast & Run Loyalty Record Management
-- Uses the existing user_information table

USE roast_and_run_db;

-- 1. Customer loyalty accounts
CREATE TABLE IF NOT EXISTS loyalty_accounts (
    loyalty_id INT AUTO_INCREMENT PRIMARY KEY,
    userId INT NOT NULL UNIQUE,
    membership_status VARCHAR(50) NOT NULL DEFAULT 'Member',
    points_balance INT NOT NULL DEFAULT 0,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,

    CONSTRAINT fk_loyalty_user
        FOREIGN KEY (userId)
        REFERENCES user_information(userId)
        ON DELETE RESTRICT,

    CONSTRAINT chk_loyalty_balance
        CHECK (points_balance >= 0)
);

-- 2. Loyalty transaction history
CREATE TABLE IF NOT EXISTS loyalty_transactions (
    transaction_id INT AUTO_INCREMENT PRIMARY KEY,
    loyalty_id INT NOT NULL,
    points_change INT NOT NULL,
    reason VARCHAR(255) NOT NULL,
    adjusted_by INT NULL,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,

    CONSTRAINT fk_transaction_loyalty
        FOREIGN KEY (loyalty_id)
        REFERENCES loyalty_accounts(loyalty_id)
        ON DELETE RESTRICT,

    CONSTRAINT fk_transaction_staff
        FOREIGN KEY (adjusted_by)
        REFERENCES user_information(userId)
        ON DELETE SET NULL,

    CONSTRAINT chk_points_change
        CHECK (points_change <> 0)
);

-- 3. Available loyalty rewards
CREATE TABLE IF NOT EXISTS loyalty_rewards (
    reward_id INT AUTO_INCREMENT PRIMARY KEY,
    reward_name VARCHAR(150) NOT NULL,
    description TEXT,
    points_required INT NOT NULL,
    is_active BOOLEAN NOT NULL DEFAULT TRUE,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,

    CONSTRAINT chk_reward_points
        CHECK (points_required > 0)
);

-- 4. Initial reward catalogue
INSERT INTO loyalty_rewards
    (reward_name, description, points_required)
VALUES
    ('RM 5 Off Any Drink',
     'Discount on the next pickup order', 80),

    ('Free Basic Brew',
     'One Kopi Cloud or Long Black', 100),

    ('Free Artisan Brew',
     'One selected artisan beverage', 150),

    ('Free Drink & Pastry',
     'One signature drink and pastry', 250);

-- 5. Create loyalty accounts for existing members
INSERT INTO loyalty_accounts (userId)
SELECT userId
FROM user_information
WHERE Role = 'member'
  AND userId NOT IN (
      SELECT userId FROM loyalty_accounts
  );
