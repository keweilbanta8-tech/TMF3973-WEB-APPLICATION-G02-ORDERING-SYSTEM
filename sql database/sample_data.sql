-- Optional demo data. Run database.sql first; do not import into your working database just to enable loyalty.
-- Uses generated user/order IDs and can be run again without duplicating these demo records.
USE roast_and_run_db;
SET NAMES utf8mb4;
START TRANSACTION;

INSERT INTO user_information (Full_Name, Email, Phone_Number, Password, Role)
SELECT 'admin', 'admin@gmail.com', '60-10-1234567', '$2y$10$dHXT1AqhqCV2bsLyRjfaEeR0vB7yP93QKBPxWri6fLFMqHxA.Qava', 'admin' WHERE NOT EXISTS (SELECT 1 FROM user_information WHERE Email='admin@gmail.com');

INSERT INTO user_information (Full_Name, Email, Phone_Number, Password, Role)
SELECT 'bob', 'bob@gmail.com', '60-10-1234567', '$2y$10$l30zm.HSFQjDbct.rOM2jOcOWI/VaMF0ChvN1YrYW2ePrJpgZT.A.', 'member' WHERE NOT EXISTS (SELECT 1 FROM user_information WHERE Email='bob@gmail.com');

SET @demo_staff = (SELECT userId FROM user_information WHERE Email='admin@gmail.com' AND Role='admin' ORDER BY userId LIMIT 1);
SET @demo_customer = (SELECT userId FROM user_information WHERE Email='bob@gmail.com' AND Role='member' ORDER BY userId LIMIT 1);

-- Menu seeds are already included in database.sql.

INSERT INTO loyalty_rewards (reward_name, description, points_required, discount_value)
SELECT '5% off', '5% Discount on the next pickup order', 100, 5
WHERE NOT EXISTS (SELECT 1 FROM loyalty_rewards WHERE reward_name='5% off');

INSERT INTO loyalty_rewards (reward_name, description, points_required, discount_value)
SELECT '10% off', '10% Discount on the next pickup order', 150, 10
WHERE NOT EXISTS (SELECT 1 FROM loyalty_rewards WHERE reward_name='10% off');

INSERT INTO loyalty_rewards (reward_name, description, points_required, discount_value)
SELECT '20% off', '20% Discount on the next pickup order', 200, 20
WHERE NOT EXISTS (SELECT 1 FROM loyalty_rewards WHERE reward_name='20% off');

INSERT INTO loyalty_accounts (userId)
SELECT u.userId FROM user_information u LEFT JOIN loyalty_accounts l ON l.userId=u.userId
WHERE u.Role='member' AND l.userId IS NULL;

SET @demo_order_1 = (SELECT order_id FROM receipts WHERE receipt_number='DEMO-RCP-1');
INSERT INTO orders (customer_id, customer_name, total_amount, order_status, payment_method, payment_status, cancellation_reason, payment_received_at, payment_received_by, created_at)
SELECT @demo_customer, 'bob', 12.00, 'Pending', 'Pay at Counter', 'Unpaid', NULL, NULL, NULL, '2026-12-27 10:00:00'
WHERE @demo_order_1 IS NULL;
SET @demo_order_1 = IFNULL(@demo_order_1, LAST_INSERT_ID());
INSERT INTO receipts (order_id, receipt_number, issued_at, customer_name, customer_email, total_amount)
SELECT @demo_order_1, 'DEMO-RCP-1', '2026-12-27 10:00:00', 'bob', 'bob@gmail.com', 12.00
WHERE NOT EXISTS (SELECT 1 FROM receipts WHERE receipt_number='DEMO-RCP-1');
INSERT INTO order_items (order_id, product_name, quantity, unit_price, subtotal)
SELECT @demo_order_1, 'Test Latte', 1, 12.00, 12.00
WHERE NOT EXISTS (SELECT 1 FROM order_items WHERE order_id=@demo_order_1 AND product_name='Test Latte');
INSERT INTO order_status_history (order_id, previous_status, new_status, changed_by, change_reason)
SELECT @demo_order_1, NULL, 'Pending', @demo_staff, 'Initial demo order creation'
WHERE NOT EXISTS (SELECT 1 FROM order_status_history WHERE order_id=@demo_order_1 AND change_reason='Initial demo order creation');

SET @demo_order_2 = (SELECT order_id FROM receipts WHERE receipt_number='DEMO-RCP-2');
INSERT INTO orders (customer_id, customer_name, total_amount, order_status, payment_method, payment_status, cancellation_reason, payment_received_at, payment_received_by, created_at)
SELECT @demo_customer, 'bob', 15.00, 'Preparing', 'Pay at Counter', 'Unpaid', NULL, NULL, NULL, '2026-12-28 11:00:00'
WHERE @demo_order_2 IS NULL;
SET @demo_order_2 = IFNULL(@demo_order_2, LAST_INSERT_ID());
INSERT INTO receipts (order_id, receipt_number, issued_at, customer_name, customer_email, total_amount)
SELECT @demo_order_2, 'DEMO-RCP-2', '2026-12-28 11:00:00', 'bob', 'bob@gmail.com', 15.00
WHERE NOT EXISTS (SELECT 1 FROM receipts WHERE receipt_number='DEMO-RCP-2');
INSERT INTO order_items (order_id, product_name, quantity, unit_price, subtotal)
SELECT @demo_order_2, 'Test Cappuccino', 1, 15.00, 15.00
WHERE NOT EXISTS (SELECT 1 FROM order_items WHERE order_id=@demo_order_2 AND product_name='Test Cappuccino');
INSERT INTO order_status_history (order_id, previous_status, new_status, changed_by, change_reason)
SELECT @demo_order_2, NULL, 'Preparing', @demo_staff, 'Initial demo order creation'
WHERE NOT EXISTS (SELECT 1 FROM order_status_history WHERE order_id=@demo_order_2 AND change_reason='Initial demo order creation');

SET @demo_order_3 = (SELECT order_id FROM receipts WHERE receipt_number='DEMO-RCP-3');
INSERT INTO orders (customer_id, customer_name, total_amount, order_status, payment_method, payment_status, cancellation_reason, payment_received_at, payment_received_by, created_at)
SELECT @demo_customer, 'bob', 10.00, 'Ready for Pickup', 'Pay at Counter', 'Unpaid', NULL, NULL, NULL, '2026-12-29 12:00:00'
WHERE @demo_order_3 IS NULL;
SET @demo_order_3 = IFNULL(@demo_order_3, LAST_INSERT_ID());
INSERT INTO receipts (order_id, receipt_number, issued_at, customer_name, customer_email, total_amount)
SELECT @demo_order_3, 'DEMO-RCP-3', '2026-12-29 12:00:00', 'bob', 'bob@gmail.com', 10.00
WHERE NOT EXISTS (SELECT 1 FROM receipts WHERE receipt_number='DEMO-RCP-3');
INSERT INTO order_items (order_id, product_name, quantity, unit_price, subtotal)
SELECT @demo_order_3, 'Test Americano', 1, 10.00, 10.00
WHERE NOT EXISTS (SELECT 1 FROM order_items WHERE order_id=@demo_order_3 AND product_name='Test Americano');
INSERT INTO order_status_history (order_id, previous_status, new_status, changed_by, change_reason)
SELECT @demo_order_3, NULL, 'Ready for Pickup', @demo_staff, 'Initial demo order creation'
WHERE NOT EXISTS (SELECT 1 FROM order_status_history WHERE order_id=@demo_order_3 AND change_reason='Initial demo order creation');

SET @demo_order_4 = (SELECT order_id FROM receipts WHERE receipt_number='DEMO-RCP-4');
INSERT INTO orders (customer_id, customer_name, total_amount, order_status, payment_method, payment_status, cancellation_reason, payment_received_at, payment_received_by, created_at)
SELECT @demo_customer, 'bob', 18.00, 'Completed', 'Pay at Counter', 'Paid', NULL, '2026-12-30 13:00:00', @demo_staff, '2026-12-30 13:00:00'
WHERE @demo_order_4 IS NULL;
SET @demo_order_4 = IFNULL(@demo_order_4, LAST_INSERT_ID());
INSERT INTO receipts (order_id, receipt_number, issued_at, customer_name, customer_email, total_amount)
SELECT @demo_order_4, 'DEMO-RCP-4', '2026-12-30 13:00:00', 'bob', 'bob@gmail.com', 18.00
WHERE NOT EXISTS (SELECT 1 FROM receipts WHERE receipt_number='DEMO-RCP-4');
INSERT INTO order_items (order_id, product_name, quantity, unit_price, subtotal)
SELECT @demo_order_4, 'Test Mocha', 1, 18.00, 18.00
WHERE NOT EXISTS (SELECT 1 FROM order_items WHERE order_id=@demo_order_4 AND product_name='Test Mocha');
INSERT INTO order_status_history (order_id, previous_status, new_status, changed_by, change_reason)
SELECT @demo_order_4, NULL, 'Completed', @demo_staff, 'Initial demo order creation'
WHERE NOT EXISTS (SELECT 1 FROM order_status_history WHERE order_id=@demo_order_4 AND change_reason='Initial demo order creation');

SET @demo_order_5 = (SELECT order_id FROM receipts WHERE receipt_number='DEMO-RCP-5');
INSERT INTO orders (customer_id, customer_name, total_amount, order_status, payment_method, payment_status, cancellation_reason, payment_received_at, payment_received_by, created_at)
SELECT @demo_customer, 'bob', 14.00, 'Cancelled', 'Pay at Counter', 'Unpaid', 'Demo customer cancellation', NULL, NULL, '2026-12-31 14:00:00'
WHERE @demo_order_5 IS NULL;
SET @demo_order_5 = IFNULL(@demo_order_5, LAST_INSERT_ID());
INSERT INTO receipts (order_id, receipt_number, issued_at, customer_name, customer_email, total_amount)
SELECT @demo_order_5, 'DEMO-RCP-5', '2026-12-31 14:00:00', 'bob', 'bob@gmail.com', 14.00
WHERE NOT EXISTS (SELECT 1 FROM receipts WHERE receipt_number='DEMO-RCP-5');
INSERT INTO order_items (order_id, product_name, quantity, unit_price, subtotal)
SELECT @demo_order_5, 'Test Chocolate', 1, 14.00, 14.00
WHERE NOT EXISTS (SELECT 1 FROM order_items WHERE order_id=@demo_order_5 AND product_name='Test Chocolate');
INSERT INTO order_status_history (order_id, previous_status, new_status, changed_by, change_reason)
SELECT @demo_order_5, NULL, 'Cancelled', @demo_staff, 'Initial demo order creation'
WHERE NOT EXISTS (SELECT 1 FROM order_status_history WHERE order_id=@demo_order_5 AND change_reason='Initial demo order creation');

COMMIT;
