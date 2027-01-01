-- Reset reward choices only. Orders now reference this table, so do not DROP it.
-- Historical orders retain saved discount names, percentages and amounts.
-- This removes existing reward choices; run only when intentionally resetting them.

CREATE TABLE IF NOT EXISTS loyalty_rewards (
    reward_id INT AUTO_INCREMENT PRIMARY KEY,
    reward_name VARCHAR(150) NOT NULL,
    description TEXT,
    points_required INT NOT NULL,
    is_active BOOLEAN NOT NULL DEFAULT TRUE,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    discount_value INT NOT NULL,

    CONSTRAINT chk_reward_points
        CHECK (points_required > 0),
    CONSTRAINT chk_reward_discount CHECK (discount_value BETWEEN 1 AND 100)
);

DELETE FROM loyalty_rewards;

INSERT INTO loyalty_rewards
    (reward_name, description, points_required, discount_value)
VALUES
    ('5% off', '5% Discount on the next pickup order', 100, 5),
    ('10% off', '10% Discount on the next pickup order', 150, 10),
    ('20% off', '20% Discount on the next pickup order', 200, 20);
