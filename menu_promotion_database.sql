-- UI-09: Menu and Promotion Management; same database as UI-10
USE roast_and_run_db;
CREATE TABLE IF NOT EXISTS menu_items (
 item_id INT AUTO_INCREMENT PRIMARY KEY,
 item_name VARCHAR(150) NOT NULL,
 category VARCHAR(80) NOT NULL,
 description TEXT NULL,
 price DECIMAL(10,2) NOT NULL,
 is_available TINYINT(1) NOT NULL DEFAULT 1,
 created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
 updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
 CONSTRAINT chk_menu_price CHECK (price >= 0)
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
