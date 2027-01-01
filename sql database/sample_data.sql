USE roast_and_run_db;

INSERT INTO `user_information` (`userId`, `Full_Name`, `Email`, `Phone_Number`, `Password`, `Role`) VALUES (NULL, 'admin', 'admin@gmail.com', '60-10-1234567', '$2y$10$dHXT1AqhqCV2bsLyRjfaEeR0vB7yP93QKBPxWri6fLFMqHxA.Qava', 'admin'), (NULL, 'bob', 'bob@gmail.com', '60-10-1234567', '$2y$10$l30zm.HSFQjDbct.rOM2jOcOWI/VaMF0ChvN1YrYW2ePrJpgZT.A.', 'member');

INSERT INTO menu_items (
    item_name,
    category,
    description,
    price,
    mem_price,
    is_available,
    created_at,
    updated_at,
    img_url
) VALUES
    (
        'Kopi Cloud',
        'Basic Brew',
        'Silky espresso, fresh milk and a velvety cream cap.',
        12.00,
        10.00,
        1,
        CURRENT_TIMESTAMP,
        CURRENT_TIMESTAMP,
        'https://images.unsplash.com/photo-1517701604599-bb29b565090c?auto=format&fit=crop&w=800&q=85'
    ),
    (
        'Gula Apong Latte',
        'Artisan Brew',
        'Our signature latte sweetened with Sarawak palm sugar.',
        14.00,
        11.50,
        1,
        CURRENT_TIMESTAMP,
        CURRENT_TIMESTAMP,
        'https://images.unsplash.com/photo-1570968915860-54d5c301fa9f?auto=format&fit=crop&w=800&q=85'
    ),
    (
        'Cocoa Oat Bliss',
        'Non-Coffee',
        'Dutch cocoa, oat milk and a pinch of sea salt.',
        13.00,
        11.00,
        1,
        CURRENT_TIMESTAMP,
        CURRENT_TIMESTAMP,
        'https://images.unsplash.com/photo-1542990253-0d0f5be5f0ed?auto=format&fit=crop&w=800&q=85'
    ),
    (
        'Long Black',
        'Basic Brew',
        'Double espresso poured over filtered water.',
        9.00,
        7.50,
        1,
        CURRENT_TIMESTAMP,
        CURRENT_TIMESTAMP,
        'https://images.unsplash.com/photo-1521302080334-4bebac2763a6?auto=format&fit=crop&w=800&q=85'
    ),
    (
        'Pandan Matcha',
        'Non-Coffee',
        'Earthy matcha with fragrant pandan and fresh milk.',
        15.00,
        12.50,
        1,
        CURRENT_TIMESTAMP,
        CURRENT_TIMESTAMP,
        'https://images.unsplash.com/photo-1536256263959-770b48d82b0a?auto=format&fit=crop&w=800&q=85'
    ),
    (
        'Orange Cold Brew',
        'Artisan Brew',
        'Slow-steeped coffee brightened with fresh citrus.',
        14.00,
        12.00,
        1,
        CURRENT_TIMESTAMP,
        CURRENT_TIMESTAMP,
        'https://images.unsplash.com/photo-1517959105821-eaf2591984ca?auto=format&fit=crop&w=800&q=85'
    ),
    (
        'Hot Caramel Latte',
        'Hot Beverages',
        'Comforting espresso with caramel and steamed milk.',
        13.00,
        11.00,
        1,
        CURRENT_TIMESTAMP,
        CURRENT_TIMESTAMP,
        'https://images.unsplash.com/photo-1561882468-9110e03e0f78?auto=format&fit=crop&w=800&q=85'
    ),
    (
        'Yuzu Espresso Fizz',
        'Artisan Brew',
        'Sparkling yuzu soda finished with bold espresso.',
        15.00,
        13.00,
        0,
        CURRENT_TIMESTAMP,
        CURRENT_TIMESTAMP,
        'https://images.unsplash.com/photo-1627998691167-4dab0dfcae42?auto=format&fit=crop&w=800&q=85'
    );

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