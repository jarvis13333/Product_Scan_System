-- =====================================================
-- Product Scan System - Database Schema
-- Database: product_scan_system
-- =====================================================

CREATE DATABASE IF NOT EXISTS product_scan_system
    CHARACTER SET utf8mb4
    COLLATE utf8mb4_unicode_ci;

USE product_scan_system;

-- -----------------------------------------------------
-- Table: products
-- Stores product information keyed by barcode
-- -----------------------------------------------------
CREATE TABLE IF NOT EXISTS products (
    id          INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    barcode     VARCHAR(50)  NOT NULL UNIQUE,
    product_name VARCHAR(150) NOT NULL,
    category    VARCHAR(100) NOT NULL,
    brand       VARCHAR(100) NOT NULL,
    price       DECIMAL(10, 2) NOT NULL DEFAULT 0.00,
    stock       INT NOT NULL DEFAULT 0,
    description TEXT,
    image       VARCHAR(255) DEFAULT 'placeholder.png',
    created_at  TIMESTAMP DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- -----------------------------------------------------
-- Table: scan_history
-- Records every successful product scan
-- -----------------------------------------------------
CREATE TABLE IF NOT EXISTS scan_history (
    id          INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    barcode     VARCHAR(50) NOT NULL,
    scanned_at  TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    INDEX idx_barcode (barcode),
    INDEX idx_scanned_at (scanned_at)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- -----------------------------------------------------
-- Sample product data for demonstration / testing
-- -----------------------------------------------------
INSERT INTO products (barcode, product_name, category, brand, price, stock, description, image) VALUES
('8901030865482', 'Nescafe Classic Coffee 200g', 'Beverages', 'Nescafe', 299.00, 45, 'Premium instant coffee with rich aroma and bold taste. Perfect for starting your day.', 'nescafe.png'),
('8901262020154', 'Maggi 2-Minute Noodles Masala', 'Food', 'Maggi', 14.00, 120, 'Delicious masala flavoured instant noodles ready in just 2 minutes.', 'maggi.png'),
('8901030699119', 'Lux Soft Touch Soap 100g', 'Personal Care', 'Lux', 45.00, 80, 'Moisturizing beauty soap enriched with jasmine and olive oil extracts.', 'lux.png'),
('8906007280123', 'Amul Butter 500g', 'Dairy', 'Amul', 285.00, 60, 'Pure dairy butter made from fresh cream. Ideal for cooking and spreading.', 'amul.png'),
('8901491101837', 'Lays Classic Salted Chips 52g', 'Snacks', 'Lays', 20.00, 200, 'Crispy potato chips with classic salted flavour. A perfect snack anytime.', 'lays.png'),
('8901030722138', 'Dove Intense Repair Shampoo 340ml', 'Personal Care', 'Dove', 275.00, 35, 'Nourishing shampoo that repairs damaged hair and restores natural shine.', 'dove.png'),
('8901262010018', 'KitKat 4 Finger Chocolate', 'Confectionery', 'Nestle', 30.00, 150, 'Crispy wafer fingers covered in smooth milk chocolate. Break, share and enjoy.', 'kitkat.png'),
('8901030654800', 'Surf Excel Matic Front Load 2kg', 'Household', 'Surf Excel', 420.00, 25, 'Advanced detergent powder specially formulated for front-load washing machines.', 'surfexcel.png'),
('8906006280065', 'Britannia Good Day Butter Cookies', 'Bakery', 'Britannia', 35.00, 90, 'Crispy butter cookies with a rich, melt-in-mouth flavour.', 'britannia.png'),
('8901030743218', 'Pepsi Soft Drink 750ml', 'Beverages', 'Pepsi', 40.00, 100, 'Refreshing cola soft drink. Best served chilled.', 'pepsi.png'),
('342425252525', 'Demo Product (Scanned)', 'Demo', 'Sample Brand', 99.00, 50, 'Product added from a successful live scan test. Replace with real catalog data as needed.', 'placeholder.png');
