CREATE DATABASE IF NOT EXISTS roast_and_run_db;
USE roast_and_run_db;

CREATE TABLE IF NOT EXISTS user_information (
	userId INT AUTO_INCREMENT PRIMARY KEY,
	Full_Name VARCHAR(255) NOT NULL,
	Email VARCHAR(255) NOT NULL,
	Phone_Number VARCHAR(255) NOT NULL,
	Password VARCHAR(255) NOT NULL,
	Role VARCHAR(255) NOT NULL
);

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

-- 3. Available loyalty rewards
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

INSERT INTO loyalty_rewards
    (reward_name, description, points_required, discount_value)
VALUES
    ('5% off', '5% Discount on the next pickup order', 100, 5),
    ('10% off', '10% Discount on the next pickup order', 150, 10),
    ('20% off', '20% Discount on the next pickup order', 200, 20);

CREATE TABLE IF NOT EXISTS menu_items (
 item_id INT AUTO_INCREMENT PRIMARY KEY,
 item_name VARCHAR(150) NOT NULL,
 category VARCHAR(80) NOT NULL,
 description TEXT NULL,
 price DECIMAL(10,2) NOT NULL,
 mem_price DECIMAL (10, 2) NOT NULL,
 is_available TINYINT(1) NOT NULL DEFAULT 1,
 created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
 updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
 img_url VARCHAR(255),
 CONSTRAINT chk_menu_price CHECK (price >= 0)
);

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

CREATE TABLE IF NOT EXISTS promotions (
 promotion_id INT AUTO_INCREMENT PRIMARY KEY,
 promotion_name VARCHAR(150) NOT NULL,
 promo_code VARCHAR(40) NOT NULL UNIQUE,
 description TEXT NULL,
 discount_type ENUM('percent','fixed') NOT NULL,
 discount_value DECIMAL(10,2) NOT NULL,
 start_date DATE NOT NULL,
 end_date DATE NOT NULL,
 is_active TINYINT(1) NOT NULL DEFAULT 1,
 created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
 updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
 CONSTRAINT chk_promo_value CHECK (discount_value > 0),
 CONSTRAINT chk_promo_dates CHECK (end_date >= start_date),
 CONSTRAINT chk_promo_percent CHECK (discount_type <> 'percent' OR discount_value <= 100)
);

CREATE TABLE IF NOT EXISTS orders (
    order_id INT AUTO_INCREMENT PRIMARY KEY,

    customer_id INT NOT NULL,
    customer_name VARCHAR(255) NOT NULL,

    total_amount DECIMAL(10, 2) NOT NULL,
    reward_id INT NULL,
    reward_name VARCHAR(150) NULL,
    reward_percent INT NOT NULL DEFAULT 0,
    reward_points_spent INT NOT NULL DEFAULT 0,
    discount_amount DECIMAL(10,2) NOT NULL DEFAULT 0,

    order_status ENUM(
        'Pending',
        'Preparing',
        'Ready for Pickup',
        'Completed',
        'Cancelled'
    ) NOT NULL DEFAULT 'Pending',

    payment_method ENUM('Pay at Counter')
        NOT NULL DEFAULT 'Pay at Counter',

    payment_status ENUM('Unpaid', 'Paid')
        NOT NULL DEFAULT 'Unpaid',

    cancellation_reason TEXT NULL,

    created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,

    updated_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP
        ON UPDATE CURRENT_TIMESTAMP,

    payment_received_at DATETIME NULL,
    payment_received_by INT NULL,

    CONSTRAINT chk_orders_total_amount
        CHECK (total_amount >= 0),

    CONSTRAINT chk_orders_payment_consistency
        CHECK (
            (
                payment_status = 'Unpaid'
                AND payment_received_at IS NULL
                AND payment_received_by IS NULL
            )
            OR
            (
                payment_status = 'Paid'
                AND payment_received_at IS NOT NULL
                AND payment_received_by IS NOT NULL
            )
        ),

    CONSTRAINT chk_orders_cancellation_reason
        CHECK (
            order_status <> 'Cancelled'
            OR cancellation_reason IS NOT NULL
        ),

    CONSTRAINT fk_orders_customer
        FOREIGN KEY (customer_id)
        REFERENCES user_information(userId)
        ON UPDATE CASCADE
        ON DELETE RESTRICT,

    CONSTRAINT fk_order_reward FOREIGN KEY (reward_id)
        REFERENCES loyalty_rewards(reward_id) ON DELETE SET NULL,

    CONSTRAINT fk_orders_payment_staff
        FOREIGN KEY (payment_received_by)
        REFERENCES user_information(userId),

    INDEX idx_orders_status (order_status),
    INDEX idx_orders_created_at (created_at),
    INDEX idx_orders_customer (customer_id)

) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;


-- Loyalty history is created after orders so its order reference can be checked.
CREATE TABLE IF NOT EXISTS loyalty_transactions (
    transaction_id INT AUTO_INCREMENT PRIMARY KEY,
    loyalty_id INT NOT NULL,
    points_change INT NOT NULL,
    reason VARCHAR(255) NOT NULL,
    adjusted_by INT NULL,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    order_id INT NULL,
    entry_type ENUM('earn','redeem','return','adjustment') NOT NULL DEFAULT 'adjustment',
    CONSTRAINT fk_transaction_loyalty FOREIGN KEY (loyalty_id)
        REFERENCES loyalty_accounts(loyalty_id) ON DELETE RESTRICT,
    CONSTRAINT fk_transaction_staff FOREIGN KEY (adjusted_by)
        REFERENCES user_information(userId) ON DELETE SET NULL,
    CONSTRAINT fk_loyalty_transaction_order FOREIGN KEY (order_id)
        REFERENCES orders(order_id) ON DELETE RESTRICT,
    CONSTRAINT uq_loyalty_order_entry UNIQUE (order_id, entry_type),
    CONSTRAINT chk_points_change CHECK (points_change <> 0)
);

-- RECEIPTS TABLE
CREATE TABLE IF NOT EXISTS receipts (
    receipt_id INT AUTO_INCREMENT PRIMARY KEY,
    order_id INT NOT NULL,
    receipt_number VARCHAR(32) NOT NULL,
    issued_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    customer_name VARCHAR(255) NOT NULL,
    customer_email VARCHAR(255) NOT NULL,
    total_amount DECIMAL(10, 2) NOT NULL CHECK (total_amount >= 0),

    CONSTRAINT uq_receipts_order UNIQUE (order_id),
    CONSTRAINT uq_receipts_number UNIQUE (receipt_number),

    CONSTRAINT fk_receipts_order
        FOREIGN KEY (order_id)
        REFERENCES orders(order_id)
        ON UPDATE CASCADE
        ON DELETE RESTRICT
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;


-- ------------------------------------------------------------
-- 2. ORDER ITEMS TABLE
-- Stores the drinks and quantities belonging to each order.
-- Product details and prices are saved as snapshots.
-- ------------------------------------------------------------

CREATE TABLE IF NOT EXISTS order_items (
    order_item_id INT AUTO_INCREMENT PRIMARY KEY,

    order_id INT NOT NULL,

    product_name VARCHAR(255) NOT NULL,

    quantity INT NOT NULL,

    unit_price DECIMAL(10, 2) NOT NULL,

    subtotal DECIMAL(10, 2) NOT NULL,

    CONSTRAINT chk_order_items_quantity
        CHECK (quantity > 0),

    CONSTRAINT chk_order_items_unit_price
        CHECK (unit_price >= 0),

    CONSTRAINT chk_order_items_subtotal
        CHECK (subtotal >= 0),

    CONSTRAINT fk_order_items_order
        FOREIGN KEY (order_id)
        REFERENCES orders(order_id)
        ON UPDATE CASCADE
        ON DELETE CASCADE,

    INDEX idx_order_items_order (order_id)

) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;


-- ------------------------------------------------------------
-- 3. ORDER STATUS HISTORY TABLE
-- Records order status changes and the responsible staff member.
-- ------------------------------------------------------------

CREATE TABLE IF NOT EXISTS order_status_history (
    history_id INT AUTO_INCREMENT PRIMARY KEY,

    order_id INT NOT NULL,

    previous_status VARCHAR(30) NULL,

    new_status VARCHAR(30) NOT NULL,

    changed_by INT NOT NULL,

    change_reason TEXT NULL,

    changed_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,

    CONSTRAINT chk_status_history_new_status
        CHECK (
            new_status IN (
                'Pending',
                'Preparing',
                'Ready for Pickup',
                'Completed',
                'Cancelled'
            )
        ),

    CONSTRAINT chk_status_history_previous_status
        CHECK (
            previous_status IS NULL
            OR previous_status IN (
                'Pending',
                'Preparing',
                'Ready for Pickup',
                'Completed',
                'Cancelled'
            )
        ),

    CONSTRAINT fk_status_history_order
        FOREIGN KEY (order_id)
        REFERENCES orders(order_id)
        ON UPDATE CASCADE
        ON DELETE CASCADE,

    CONSTRAINT fk_status_history_staff
        FOREIGN KEY (changed_by)
        REFERENCES user_information(userId)
        ON UPDATE CASCADE
        ON DELETE RESTRICT,

    INDEX idx_status_history_order (order_id),
    INDEX idx_status_history_staff (changed_by),
    INDEX idx_status_history_date (changed_at)

) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;
