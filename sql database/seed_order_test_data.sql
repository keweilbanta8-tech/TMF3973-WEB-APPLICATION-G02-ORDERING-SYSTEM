```sql
-- ============================================================
-- Brew & Go / Roast & Run
-- UI-08: Order Management
-- File: seed_order_test_data.sql
-- Purpose: Insert sample orders for development and testing
-- Database: roast_and_run_db
-- ============================================================
-- Important before executing: This script assumes order IDs 1–5 are available. If existing orders already use these IDs, the WHERE NOT 
-- EXISTS checks will skip inserting those orders, but the script may still insert test order items or history for existing orders.
-- If those IDs are already occupied, don't execute the seed script until the existing records have been checked.

USE roast_and_run_db;

START TRANSACTION;

-- ------------------------------------------------------------
-- 1. INSERT TEST ORDERS
-- ------------------------------------------------------------

INSERT INTO orders (
    order_id,
    customer_id,
    customer_name,
    total_amount,
    order_status,
    payment_method,
    payment_status,
    created_at
)
SELECT 1, 2, 'bob', 12.00, 'Pending',
       'Pay at Counter', 'Unpaid', '2026-12-27 10:00:00'
WHERE NOT EXISTS (
    SELECT 1 FROM orders WHERE order_id = 1
);

INSERT INTO orders (
    order_id, customer_id, customer_name,
    total_amount, order_status, payment_method,
    payment_status, created_at
)
SELECT 2, 2, 'bob', 15.00, 'Preparing',
       'Pay at Counter', 'Unpaid', '2026-12-28 11:00:00'
WHERE NOT EXISTS (
    SELECT 1 FROM orders WHERE order_id = 2
);

INSERT INTO orders (
    order_id, customer_id, customer_name,
    total_amount, order_status, payment_method,
    payment_status, created_at
)
SELECT 3, 2, 'bob', 10.00, 'Ready for Pickup',
       'Pay at Counter', 'Unpaid', '2026-12-29 12:00:00'
WHERE NOT EXISTS (
    SELECT 1 FROM orders WHERE order_id = 3
);

INSERT INTO orders (
    order_id, customer_id, customer_name,
    total_amount, order_status, payment_method,
    payment_status, payment_received_at,
    payment_received_by, created_at
)
SELECT 4, 2, 'bob', 18.00, 'Completed',
       'Pay at Counter', 'Paid',
       '2026-12-30 13:00:00', 1,
       '2026-12-30 13:00:00'
WHERE NOT EXISTS (
    SELECT 1 FROM orders WHERE order_id = 4
);

INSERT INTO orders (
    order_id, customer_id, customer_name,
    total_amount, order_status, payment_method,
    payment_status, created_at
)
SELECT 5, 2, 'bob', 14.00, 'Cancelled',
       'Pay at Counter', 'Unpaid', '2026-12-31 14:00:00'
WHERE NOT EXISTS (
    SELECT 1 FROM orders WHERE order_id = 5
);

-- ------------------------------------------------------------
-- 2. INSERT TEST ORDER ITEMS
-- ------------------------------------------------------------

INSERT INTO order_items (
    order_id, product_name, quantity, unit_price, subtotal
)
SELECT 1, 'Test Latte', 1, 12.00, 12.00
WHERE NOT EXISTS (
    SELECT 1 FROM order_items
    WHERE order_id = 1 AND product_name = 'Test Latte'
);

INSERT INTO order_items (
    order_id, product_name, quantity, unit_price, subtotal
)
SELECT 2, 'Test Cappuccino', 1, 15.00, 15.00
WHERE NOT EXISTS (
    SELECT 1 FROM order_items
    WHERE order_id = 2 AND product_name = 'Test Cappuccino'
);

INSERT INTO order_items (
    order_id, product_name, quantity, unit_price, subtotal
)
SELECT 3, 'Test Americano', 1, 10.00, 10.00
WHERE NOT EXISTS (
    SELECT 1 FROM order_items
    WHERE order_id = 3 AND product_name = 'Test Americano'
);

INSERT INTO order_items (
    order_id, product_name, quantity, unit_price, subtotal
)
SELECT 4, 'Test Mocha', 1, 18.00, 18.00
WHERE NOT EXISTS (
    SELECT 1 FROM order_items
    WHERE order_id = 4 AND product_name = 'Test Mocha'
);

INSERT INTO order_items (
    order_id, product_name, quantity, unit_price, subtotal
)
SELECT 5, 'Test Chocolate', 1, 14.00, 14.00
WHERE NOT EXISTS (
    SELECT 1 FROM order_items
    WHERE order_id = 5 AND product_name = 'Test Chocolate'
);

-- ------------------------------------------------------------
-- 3. INSERT INITIAL ORDER STATUS HISTORY
-- ------------------------------------------------------------

INSERT INTO order_status_history (
    order_id, previous_status, new_status,
    changed_by, change_reason
)
SELECT 1, NULL, 'Pending', 1, 'Initial test order creation'
WHERE NOT EXISTS (
    SELECT 1 FROM order_status_history
    WHERE order_id = 1 AND new_status = 'Pending'
);

INSERT INTO order_status_history (
    order_id, previous_status, new_status,
    changed_by, change_reason
)
SELECT 2, NULL, 'Preparing', 1, 'Initial test order creation'
WHERE NOT EXISTS (
    SELECT 1 FROM order_status_history
    WHERE order_id = 2 AND new_status = 'Preparing'
);

INSERT INTO order_status_history (
    order_id, previous_status, new_status,
    changed_by, change_reason
)
SELECT 3, NULL, 'Ready for Pickup', 1, 'Initial test order creation'
WHERE NOT EXISTS (
    SELECT 1 FROM order_status_history
    WHERE order_id = 3 AND new_status = 'Ready for Pickup'
);

INSERT INTO order_status_history (
    order_id, previous_status, new_status,
    changed_by, change_reason
)
SELECT 4, NULL, 'Completed', 1, 'Initial test order creation'
WHERE NOT EXISTS (
    SELECT 1 FROM order_status_history
    WHERE order_id = 4 AND new_status = 'Completed'
);

INSERT INTO order_status_history (
    order_id, previous_status, new_status,
    changed_by, change_reason
)
SELECT 5, NULL, 'Cancelled', 1, 'Initial test order creation'
WHERE NOT EXISTS (
    SELECT 1 FROM order_status_history
    WHERE order_id = 5 AND new_status = 'Cancelled'
);

COMMIT;

-- ------------------------------------------------------------
-- 4. VERIFY TEST ORDERS
-- ------------------------------------------------------------

SELECT
    order_id,
    customer_name,
    order_status,
    payment_status,
    total_amount,
    created_at
FROM orders
WHERE order_id BETWEEN 1 AND 5
ORDER BY order_id;
```