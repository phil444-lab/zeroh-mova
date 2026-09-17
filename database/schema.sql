-- Schéma de base de données — ZEROH MOVA
-- Import : phpMyAdmin (XAMPP) ou `mysql --default-character-set=utf8mb4 -u root < schema.sql`

CREATE DATABASE IF NOT EXISTS zeroh_mova_db CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
USE zeroh_mova_db;

-- ---------------------------------------------------------------------
-- Compte admin (le vendeur)
-- ---------------------------------------------------------------------
CREATE TABLE admin_users (
    id INT AUTO_INCREMENT PRIMARY KEY,
    username VARCHAR(50) NOT NULL UNIQUE,
    password_hash VARCHAR(255) NOT NULL,
    name VARCHAR(100) NOT NULL,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB;

-- Identifiant par défaut : "admin" / mot de passe "ZerohMova2026!"
-- À changer immédiatement après la première connexion (Admin > Mon compte).
INSERT INTO admin_users (username, password_hash, name) VALUES
('admin', '$2y$10$36Qyw32X2QqJvyniAzMEI.vYkr2zUiRLat.cSh9IMVqydWYNVZ3uO', 'ZEROH MOVA');

-- ---------------------------------------------------------------------
-- Comptes clients (optionnels — le paiement invité reste possible)
-- ---------------------------------------------------------------------
CREATE TABLE customers (
    id INT AUTO_INCREMENT PRIMARY KEY,
    email VARCHAR(150) NOT NULL UNIQUE,
    password_hash VARCHAR(255) NOT NULL,
    name VARCHAR(150) NOT NULL,
    phone VARCHAR(30) NULL,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB;

-- Adresses sauvegardées des clients
CREATE TABLE customer_addresses (
    id INT AUTO_INCREMENT PRIMARY KEY,
    customer_id INT NOT NULL,
    label VARCHAR(50) NOT NULL,
    full_name VARCHAR(150) NOT NULL,
    phone VARCHAR(30) NOT NULL,
    address VARCHAR(255) NOT NULL,
    district VARCHAR(100) NULL,
    city VARCHAR(100) NOT NULL,
    postal_code VARCHAR(20) NOT NULL,
    country VARCHAR(100) NOT NULL DEFAULT 'France',
    is_default TINYINT(1) DEFAULT 0,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (customer_id) REFERENCES customers(id) ON DELETE CASCADE,
    INDEX idx_customer (customer_id)
) ENGINE=InnoDB;

-- ---------------------------------------------------------------------
-- Catalogue
-- ---------------------------------------------------------------------
CREATE TABLE products (
    id INT AUTO_INCREMENT PRIMARY KEY,
    name VARCHAR(150) NOT NULL,
    slug VARCHAR(180) NOT NULL UNIQUE,
    description TEXT NULL,
    price DECIMAL(10,2) NOT NULL,
    cost_price DECIMAL(10,2) NOT NULL DEFAULT 0,
    weight_kg DECIMAL(6,3) NOT NULL DEFAULT 0.300,
    active TINYINT(1) NOT NULL DEFAULT 1,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB;

CREATE TABLE product_images (
    id INT AUTO_INCREMENT PRIMARY KEY,
    product_id INT NOT NULL,
    path VARCHAR(255) NOT NULL,
    sort_order INT NOT NULL DEFAULT 0,
    FOREIGN KEY (product_id) REFERENCES products(id) ON DELETE CASCADE
) ENGINE=InnoDB;

CREATE TABLE product_sizes (
    id INT AUTO_INCREMENT PRIMARY KEY,
    product_id INT NOT NULL,
    size ENUM('XS','S','M','L','XL') NOT NULL,
    stock INT NOT NULL DEFAULT 10,
    FOREIGN KEY (product_id) REFERENCES products(id) ON DELETE CASCADE,
    UNIQUE KEY uniq_product_size (product_id, size)
) ENGINE=InnoDB;

INSERT INTO products (name, slug, description, price) VALUES
('Orange In Black', 'orange-in-black', 'Pièce signature ZEROH MOVA — orange sur noir. Zéro excuse, zéro doute.', 35.00),
('Red In White', 'red-in-white', 'Pièce ZEROH MOVA — rouge sur blanc. Une mentalité avant un style.', 30.00),
('Pink In White', 'pink-in-white', 'Pièce ZEROH MOVA — rose sur blanc. Toujours avancer.', 30.00),
('Camo In White', 'camo-in-white', 'Pièce édition camo ZEROH MOVA — blanc. U gotta be dumb to not believe that.', 200.00);

INSERT INTO product_images (product_id, path, sort_order) VALUES
(1, 'assets/images/products/orange-in-black-1.jpeg', 0),
(1, 'assets/images/products/orange-in-black-2.jpeg', 1),
(2, 'assets/images/products/red-in-white-1.jpeg', 0),
(2, 'assets/images/products/red-in-white-2.jpeg', 1),
(3, 'assets/images/products/pink-in-white-1.jpeg', 0),
(3, 'assets/images/products/pink-in-white-2.jpeg', 1),
(4, 'assets/images/products/camo-in-white-1.jpeg', 0),
(4, 'assets/images/products/camo-in-white-2.jpeg', 1);

INSERT INTO product_sizes (product_id, size, stock)
SELECT p.id, s.size, 10
FROM products p
CROSS JOIN (
    SELECT 'XS' AS size UNION SELECT 'S' UNION SELECT 'M' UNION SELECT 'L' UNION SELECT 'XL'
) s;

-- ---------------------------------------------------------------------
-- Catégories boutique (plusieurs-à-plusieurs : un produit peut être
-- rattaché à plusieurs catégories — Hommes + Colliers, etc.)
-- ---------------------------------------------------------------------
CREATE TABLE categories (
    id INT AUTO_INCREMENT PRIMARY KEY,
    name VARCHAR(100) NOT NULL,
    slug VARCHAR(120) NOT NULL UNIQUE,
    sort_order INT NOT NULL DEFAULT 0,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB;

CREATE TABLE product_categories (
    product_id INT NOT NULL,
    category_id INT NOT NULL,
    PRIMARY KEY (product_id, category_id),
    FOREIGN KEY (product_id) REFERENCES products(id) ON DELETE CASCADE,
    FOREIGN KEY (category_id) REFERENCES categories(id) ON DELETE CASCADE
) ENGINE=InnoDB;

INSERT INTO categories (name, slug, sort_order) VALUES
('Hommes', 'hommes', 1),
('Femmes', 'femmes', 2),
('Colliers', 'colliers', 3),
('Bonnets', 'bonnets', 4);

-- Pièces seed : mixité Hommes + Femmes (démonstration du multi-catégories)
INSERT INTO product_categories (product_id, category_id)
SELECT p.id, c.id
FROM products p
JOIN categories c ON c.slug IN ('hommes', 'femmes')
WHERE p.slug IN ('orange-in-black', 'red-in-white', 'pink-in-white', 'camo-in-white');

-- ---------------------------------------------------------------------
-- Commandes (invité ou compte client)
-- ---------------------------------------------------------------------
CREATE TABLE orders (
    id INT AUTO_INCREMENT PRIMARY KEY,
    order_number VARCHAR(30) NOT NULL UNIQUE,
    customer_id INT NULL,
    email VARCHAR(150) NOT NULL,
    full_name VARCHAR(150) NOT NULL,
    phone VARCHAR(30) NOT NULL,
    address VARCHAR(255) NOT NULL,
    district VARCHAR(100) NULL,
    city VARCHAR(100) NOT NULL,
    postal_code VARCHAR(20) NOT NULL,
    country VARCHAR(100) NOT NULL DEFAULT 'France',
    coupon_code VARCHAR(50) NULL,
    subtotal DECIMAL(10,2) NOT NULL DEFAULT 0,
    shipping_fee DECIMAL(10,2) NOT NULL DEFAULT 0,
    shipping_carrier VARCHAR(150) NULL,
    shipping_service VARCHAR(150) NULL,
    shipping_rate_id VARCHAR(40) NULL,
    shipping_currency VARCHAR(3) NULL DEFAULT 'EUR',
    discount_amount DECIMAL(10,2) NOT NULL DEFAULT 0,
    total DECIMAL(10,2) NOT NULL DEFAULT 0,
    status ENUM('pending_payment','paid','processing','shipped','delivered','cancelled') NOT NULL DEFAULT 'pending_payment',
    payment_status ENUM('pending','paid','failed','refunded') NOT NULL DEFAULT 'pending',
    receipt_sent_at TIMESTAMP NULL DEFAULT NULL,
    stripe_session_id VARCHAR(255) NULL,
    fedapay_transaction_id BIGINT NULL,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    FOREIGN KEY (customer_id) REFERENCES customers(id) ON DELETE SET NULL,
    INDEX idx_order_number (order_number),
    INDEX idx_status (status),
    INDEX idx_created_at (created_at)
) ENGINE=InnoDB;

CREATE TABLE order_items (
    id INT AUTO_INCREMENT PRIMARY KEY,
    order_id INT NOT NULL,
    product_id INT NULL,
    product_name VARCHAR(150) NOT NULL,
    size VARCHAR(5) NOT NULL,
    unit_price DECIMAL(10,2) NOT NULL,
    quantity INT NOT NULL,
    subtotal DECIMAL(10,2) NOT NULL,
    FOREIGN KEY (order_id) REFERENCES orders(id) ON DELETE CASCADE,
    FOREIGN KEY (product_id) REFERENCES products(id) ON DELETE SET NULL
) ENGINE=InnoDB;

-- ---------------------------------------------------------------------
-- Fournisseurs & achats
-- ---------------------------------------------------------------------
CREATE TABLE suppliers (
    id INT AUTO_INCREMENT PRIMARY KEY,
    name VARCHAR(150) NOT NULL,
    contact_name VARCHAR(150) NULL,
    email VARCHAR(150) NULL,
    phone VARCHAR(30) NULL,
    address VARCHAR(255) NULL,
    notes TEXT NULL,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB;

CREATE TABLE purchase_orders (
    id INT AUTO_INCREMENT PRIMARY KEY,
    supplier_id INT NOT NULL,
    order_date DATE NOT NULL,
    description VARCHAR(255) NOT NULL,
    cost DECIMAL(10,2) NOT NULL,
    status ENUM('ordered','received','cancelled') NOT NULL DEFAULT 'ordered',
    notes TEXT NULL,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (supplier_id) REFERENCES suppliers(id) ON DELETE CASCADE
) ENGINE=InnoDB;

-- ---------------------------------------------------------------------
-- Partenaires (influenceurs, revendeurs, collabs)
-- ---------------------------------------------------------------------
CREATE TABLE partners (
    id INT AUTO_INCREMENT PRIMARY KEY,
    name VARCHAR(150) NOT NULL,
    type ENUM('influenceur','revendeur','collab','autre') NOT NULL DEFAULT 'autre',
    contact_name VARCHAR(150) NULL,
    email VARCHAR(150) NULL,
    phone VARCHAR(30) NULL,
    commission_rate DECIMAL(5,2) NULL,
    status ENUM('actif','inactif') NOT NULL DEFAULT 'actif',
    notes TEXT NULL,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB;

-- ---------------------------------------------------------------------
-- Dépenses
-- ---------------------------------------------------------------------
CREATE TABLE expenses (
    id INT AUTO_INCREMENT PRIMARY KEY,
    category VARCHAR(100) NOT NULL,
    description VARCHAR(255) NOT NULL,
    amount DECIMAL(10,2) NOT NULL,
    expense_date DATE NOT NULL,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB;

-- ---------------------------------------------------------------------
-- Codes promo
-- ---------------------------------------------------------------------
CREATE TABLE coupons (
    id INT AUTO_INCREMENT PRIMARY KEY,
    code VARCHAR(50) NOT NULL UNIQUE,
    type ENUM('percent','fixed') NOT NULL DEFAULT 'percent',
    value DECIMAL(10,2) NOT NULL,
    active TINYINT(1) NOT NULL DEFAULT 1,
    usage_limit INT NULL,
    used_count INT NOT NULL DEFAULT 0,
    expires_at DATE NULL,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB;

-- ---------------------------------------------------------------------
-- Paramètres (clé/valeur)
-- ---------------------------------------------------------------------
CREATE TABLE settings (
    setting_key VARCHAR(100) PRIMARY KEY,
    setting_value TEXT NULL
) ENGINE=InnoDB;

INSERT INTO settings (setting_key, setting_value) VALUES
('shop_name', 'ZEROH MOVA'),
('order_prefix', 'ZM'),
('shipping_fee', '4.90'),
('free_shipping_threshold', '150'),
('low_stock_threshold', '3');
