-- ============================================================
-- TechShop E-Commerce Database
-- Run this script to create all required tables
-- Compatible with MySQL 5.7+ / MariaDB 10.2+
-- ============================================================

CREATE DATABASE IF NOT EXISTS estore_db
    CHARACTER SET utf8mb4
    COLLATE utf8mb4_unicode_ci;

USE estore_db;

-- ============================================================
-- Table: users
-- Stores both clients and admin accounts
-- ============================================================
CREATE TABLE IF NOT EXISTS users (
    id          INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    username    VARCHAR(50)  NOT NULL UNIQUE,
    email       VARCHAR(100) NOT NULL UNIQUE,
    password    VARCHAR(255) NOT NULL,           -- bcrypt hash
    first_name  VARCHAR(50)  NOT NULL,
    last_name   VARCHAR(50)  NOT NULL,
    phone       VARCHAR(20)  DEFAULT NULL,
    address     TEXT         DEFAULT NULL,
    city        VARCHAR(100) DEFAULT NULL,
    role        ENUM('client','admin') NOT NULL DEFAULT 'client',
    created_at  DATETIME     NOT NULL DEFAULT CURRENT_TIMESTAMP,
    updated_at  DATETIME     NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- ============================================================
-- Table: categories
-- Product categories
-- ============================================================
CREATE TABLE IF NOT EXISTS categories (
    id          INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    name        VARCHAR(100) NOT NULL,
    slug        VARCHAR(100) NOT NULL UNIQUE,
    image       VARCHAR(255) DEFAULT NULL,
    created_at  DATETIME     NOT NULL DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- ============================================================
-- Table: settings
-- Global site configuration (sliders, banners, contact info)
-- ============================================================
CREATE TABLE IF NOT EXISTS settings (
    setting_key   VARCHAR(100) NOT NULL PRIMARY KEY,
    setting_value TEXT,
    updated_at    DATETIME DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- ============================================================
-- Table: products
-- Main product catalogue
-- ============================================================
CREATE TABLE IF NOT EXISTS products (
    id            INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    category_id   INT UNSIGNED NOT NULL,
    name          VARCHAR(200) NOT NULL,
    slug          VARCHAR(200) NOT NULL UNIQUE,
    description   TEXT         DEFAULT NULL,
    price         DECIMAL(10,2) NOT NULL,
    old_price     DECIMAL(10,2) DEFAULT NULL,    -- for showing discounts
    stock         INT UNSIGNED  NOT NULL DEFAULT 0,
    image         VARCHAR(255)  DEFAULT NULL,
    is_featured   TINYINT(1)    NOT NULL DEFAULT 0,
    is_active     TINYINT(1)    NOT NULL DEFAULT 1,
    created_at    DATETIME      NOT NULL DEFAULT CURRENT_TIMESTAMP,
    updated_at    DATETIME      NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    FOREIGN KEY (category_id) REFERENCES categories(id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- ============================================================
-- Table: orders
-- Customer orders
-- ============================================================
CREATE TABLE IF NOT EXISTS orders (
    id              INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    user_id         INT UNSIGNED NOT NULL,
    total_amount    DECIMAL(10,2) NOT NULL,
    status          ENUM('pending','processing','shipped','delivered','cancelled')
                    NOT NULL DEFAULT 'pending',
    first_name      VARCHAR(50)  NOT NULL,
    last_name       VARCHAR(50)  NOT NULL,
    email           VARCHAR(100) NOT NULL,
    phone           VARCHAR(20)  DEFAULT NULL,
    address         TEXT         NOT NULL,
    city            VARCHAR(100) NOT NULL,
    zip_code        VARCHAR(20)  DEFAULT NULL,
    payment_method  VARCHAR(50)  NOT NULL DEFAULT 'cash_on_delivery',
    notes           TEXT         DEFAULT NULL,
    created_at      DATETIME     NOT NULL DEFAULT CURRENT_TIMESTAMP,
    updated_at      DATETIME     NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- ============================================================
-- Table: order_items
-- Line items for each order
-- ============================================================
CREATE TABLE IF NOT EXISTS order_items (
    id          INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    order_id    INT UNSIGNED  NOT NULL,
    product_id  INT UNSIGNED  NOT NULL,
    quantity    INT UNSIGNED  NOT NULL,
    unit_price  DECIMAL(10,2) NOT NULL,
    FOREIGN KEY (order_id)   REFERENCES orders(id)   ON DELETE CASCADE,
    FOREIGN KEY (product_id) REFERENCES products(id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- ============================================================
-- Table: messages  (Contact Us form)
-- ============================================================
CREATE TABLE IF NOT EXISTS messages (
    id          INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    user_id     INT UNSIGNED DEFAULT NULL,
    name        VARCHAR(100) NOT NULL,
    email       VARCHAR(100) NOT NULL,
    subject     VARCHAR(200) DEFAULT NULL,
    message     TEXT         NOT NULL,
    is_read     TINYINT(1)   NOT NULL DEFAULT 0,
    created_at  DATETIME     NOT NULL DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;
-- ============================================================
-- Table: reviews
-- Customer reviews and ratings
-- ============================================================
CREATE TABLE IF NOT EXISTS reviews (
    id          INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    product_id  INT UNSIGNED NOT NULL,
    user_id     INT UNSIGNED NOT NULL,
    rating      TINYINT UNSIGNED NOT NULL,
    comment     TEXT,
    created_at  DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (product_id) REFERENCES products(id) ON DELETE CASCADE,
    FOREIGN KEY (user_id)    REFERENCES users(id)    ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- ============================================================
-- Table: wishlist
-- ============================================================
CREATE TABLE IF NOT EXISTS wishlist (
    id          INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    user_id     INT UNSIGNED NOT NULL,
    product_id  INT UNSIGNED NOT NULL,
    created_at  DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    UNIQUE KEY (user_id, product_id),
    FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE,
    FOREIGN KEY (product_id) REFERENCES products(id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;


-- ============================================================
-- Seed data: default admin account
-- Password: admin123  (bcrypt hash — change immediately!)
-- ============================================================
INSERT INTO users (username, email, password, first_name, last_name, role)
VALUES (
    'admin',
    'admin@techshop.com',
    '$2y$12$eHbJNGHxN/MFDhbNnGEJkOPktOxPOBUuB9xR.1sIqnhEVU8O3y6ky',
    'Admin',
    'TechShop',
    'admin'
) ON DUPLICATE KEY UPDATE id=id;

-- ============================================================
-- Seed data: categories
-- ============================================================
INSERT INTO categories (name, slug, image) VALUES
    ('Smartphones',  'smartphones',  'img/category-1.jpg'),
    ('Laptops',      'laptops',      'img/category-2.jpg'),
    ('Tablets',      'tablets',      'img/category-3.jpg'),
    ('Accessories',  'accessories',  'img/category-4.jpg'),
    ('Audio',        'audio',        'img/category-5.jpg'),
    ('Cameras',      'cameras',      'img/category-6.jpg')
ON DUPLICATE KEY UPDATE id=id;

-- ============================================================
-- Seed data: sample products
-- ============================================================
INSERT INTO products (category_id, name, slug, description, price, old_price, stock, image, is_featured) VALUES
    (1, 'Samsung Galaxy S24', 'samsung-galaxy-s24', 'Latest Samsung flagship with 6.2" Dynamic AMOLED display, 50MP camera, and 5000mAh battery.', 799.99, 899.99, 20, 'img/product-1.jpg', 1),
    (1, 'iPhone 15 Pro', 'iphone-15-pro', 'Apple''s latest iPhone with A17 chip, titanium design, and 48MP main camera.', 1099.99, NULL, 15, 'img/product-2.jpg', 1),
    (2, 'Dell XPS 15', 'dell-xps-15', 'Premium laptop with Intel Core i7, 16GB RAM, 512GB SSD, and OLED display.', 1299.99, 1499.99, 8, 'img/product-3.jpg', 1),
    (2, 'MacBook Air M2', 'macbook-air-m2', 'Apple''s ultra-thin laptop with M2 chip, 13.6" Liquid Retina display, and all-day battery.', 1199.99, NULL, 12, 'img/product-4.jpg', 0),
    (3, 'iPad Pro 12.9"', 'ipad-pro-12', 'Professional tablet with M2 chip, ProMotion display, and Apple Pencil support.', 999.99, 1099.99, 18, 'img/product-5.jpg', 1),
    (4, 'AirPods Pro 2nd Gen', 'airpods-pro-2', 'Active Noise Cancellation, Transparency mode, and up to 30 hours battery life.', 249.99, 299.99, 30, 'img/product-6.jpg', 0),
    (5, 'Sony WH-1000XM5', 'sony-wh-1000xm5', 'Industry-leading noise cancellation headphones with 30-hour battery life.', 349.99, NULL, 25, 'img/product-7.jpg', 0),
    (6, 'Sony A7 IV', 'sony-a7-iv', 'Full-frame mirrorless camera with 33MP sensor, 4K 60fps video, and advanced autofocus.', 2499.99, NULL, 5, 'img/product-8.jpg', 0),
    (4, 'Logitech MX Master 3', 'logitech-mx-master-3', 'Advanced wireless mouse with MagSpeed scroll, ergonomic design, and multi-device support.', 99.99, 119.99, 40, 'img/product-9.jpg', 0),
    (1, 'Google Pixel 8 Pro', 'google-pixel-8-pro', 'Google''s flagship with Tensor G3 chip, 50MP camera, and 7 years of updates.', 899.99, NULL, 10, 'img/product-10.jpg', 0)
ON DUPLICATE KEY UPDATE id=id;

-- ============================================================
-- Seed data: Homepage settings (Ads & Sliders)
-- ============================================================
INSERT INTO settings (setting_key, setting_value) VALUES
    ('slider1_img', 'img/slider-1.jpg'),
    ('slider1_h1',  'Latest Electronics<br>at Best Prices'),
    ('slider1_h2',  'Welcome to TechShop'),
    ('slider1_p',   'Discover our wide range of smartphones, laptops, tablets, and accessories.'),
    ('slider2_img', 'img/slider-2.jpg'),
    ('slider2_h1',  'Top Brands<br>Unbeatable Deals'),
    ('slider2_h2',  'New Arrivals'),
    ('slider3_img', 'img/slider-3.jpg'),
    ('slider3_h1',  'Save Big<br>On Tech Today'),
    ('slider3_h2',  'Special Offers'),
    ('offer_img',   'img/EStore.jpg')
ON DUPLICATE KEY UPDATE setting_value = VALUES(setting_value);
