
-- ============================================================
-- Brew & Go / Roast & Run
-- UI-08: Order Management Database Schema
-- Database: roast_and_run_db
-- Compatible with: MariaDB 10.4.32
-- ============================================================

USE roast_and_run_db;


-- ------------------------------------------------------------
-- 1. ORDERS TABLE
-- Stores the main information for every customer order.
-- ------------------------------------------------------------

CREATE TABLE IF NOT EXISTS orders (
    order_id INT AUTO_INCREMENT PRIMARY KEY,

    customer_id INT NOT NULL,
    customer_name VARCHAR(255) NOT NULL,

    total_amount DECIMAL(10, 2) NOT NULL,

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

    CONSTRAINT fk_orders_payment_staff
        FOREIGN KEY (payment_received_by)
        REFERENCES user_information(userId)
        ON UPDATE CASCADE
        ON DELETE SET NULL,

    INDEX idx_orders_status (order_status),
    INDEX idx_orders_created_at (created_at),
    INDEX idx_orders_customer (customer_id)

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
