-- Existing databases only. Run once after enable-order-loyalty.sql.
-- Keep all existing users, orders, balances and history.
ALTER TABLE loyalty_transactions
    ADD COLUMN entry_type ENUM('earn','redeem','return','adjustment') NOT NULL DEFAULT 'adjustment';
UPDATE loyalty_transactions SET entry_type = 'earn'
WHERE order_id IS NOT NULL AND points_change > 0;
ALTER TABLE loyalty_transactions
    ADD CONSTRAINT uq_loyalty_order_entry UNIQUE (order_id, entry_type);
ALTER TABLE loyalty_transactions DROP INDEX uq_loyalty_transaction_order;

ALTER TABLE orders
    ADD COLUMN reward_id INT NULL,
    ADD COLUMN reward_name VARCHAR(150) NULL,
    ADD COLUMN reward_percent INT NOT NULL DEFAULT 0,
    ADD COLUMN reward_points_spent INT NOT NULL DEFAULT 0,
    ADD COLUMN discount_amount DECIMAL(10,2) NOT NULL DEFAULT 0,
    ADD CONSTRAINT fk_order_reward FOREIGN KEY (reward_id)
        REFERENCES loyalty_rewards(reward_id) ON DELETE SET NULL;

ALTER TABLE loyalty_rewards ADD CONSTRAINT chk_reward_discount
    CHECK (discount_value BETWEEN 1 AND 100);
