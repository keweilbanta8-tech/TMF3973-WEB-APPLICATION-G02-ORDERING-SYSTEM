-- Existing databases only: run once after sync-loyalty-accounts.sql.
-- New installations using the updated database.sql already have these fields.
-- Existing points and transactions are preserved; no historical orders are credited.
ALTER TABLE loyalty_transactions
    ADD COLUMN order_id INT NULL,
    ADD CONSTRAINT uq_loyalty_transaction_order UNIQUE (order_id),
    ADD CONSTRAINT fk_loyalty_transaction_order FOREIGN KEY (order_id)
        REFERENCES orders(order_id) ON DELETE RESTRICT;
