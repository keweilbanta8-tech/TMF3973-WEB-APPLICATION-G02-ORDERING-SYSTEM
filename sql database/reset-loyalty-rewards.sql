-- Deletes existing rewards, then recreates the table and inserts three rewards.
-- Run in the intended project database only.
DROP TABLE IF EXISTS loyalty_rewards;

CREATE TABLE IF NOT EXISTS loyalty_rewards (
    reward_id INT AUTO_INCREMENT PRIMARY KEY,
    reward_name VARCHAR(150) NOT NULL,
    description TEXT,
    points_required INT NOT NULL,
    is_active BOOLEAN NOT NULL DEFAULT TRUE,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    discount_value INT NOT NULL,

    CONSTRAINT chk_reward_points
        CHECK (points_required > 0)
);

INSERT INTO loyalty_rewards
    (reward_name, description, points_required, discount_value)
VALUES
    ('5% off', '5% Discount on the next pickup order', 100, 5),
    ('10% off', '10% Discount on the next pickup order', 150, 10),
    ('20% off', '20% Discount on the next pickup order', 200, 20);
