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
    -- Description anglaise (facultative) : servie quand le site est en anglais
    description_en TEXT NULL,
    price DECIMAL(10,2) NOT NULL,
    cost_price DECIMAL(10,2) NOT NULL DEFAULT 0,
    -- Poids de l'article en kg, OBLIGATOIRE sur la fiche produit
    -- (repères : collier 0,10 · bonnet 0,20 · habit 0,28)
    weight_kg DECIMAL(6,3) NOT NULL DEFAULT 0.280,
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
    size ENUM('XS','S','M','L','XL','2XL','TU') NOT NULL,
    stock INT NOT NULL DEFAULT 10,
    FOREIGN KEY (product_id) REFERENCES products(id) ON DELETE CASCADE,
    UNIQUE KEY uniq_product_size (product_id, size)
) ENGINE=InnoDB;

INSERT INTO products (name, slug, description, price, weight_kg) VALUES
('Orange In Black', 'orange-in-black', 'Pièce signature ZEROH MOVA — orange sur noir. Zéro excuse, zéro doute.', 35.00, 0.280),
('Red In White', 'red-in-white', 'Pièce ZEROH MOVA — rouge sur blanc. Une mentalité avant un style.', 30.00, 0.280),
('Pink In White', 'pink-in-white', 'Pièce ZEROH MOVA — rose sur blanc. Toujours avancer.', 30.00, 0.280),
('Camo In White', 'camo-in-white', 'Pièce édition camo ZEROH MOVA — blanc. U gotta be dumb to not believe that.', 200.00, 0.280),
('I FEEL THE ZEROH', 'i-feel-the-zeroh', 'Pièce personnalisable ZEROH MOVA — indique le(s) nom(s) porté(s) sur la pièce, un par ligne, en fonction de la quantité commandée.', 35.00, 0.280);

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
    -- 1 = retrait en main propre (aucune adresse de livraison communiquée au
    -- client), 0 = livraison à l'adresse saisie.
    pickup TINYINT(1) NOT NULL DEFAULT 0,
    shipping_rate_id VARCHAR(40) NULL,
    shipping_currency VARCHAR(3) NULL DEFAULT 'EUR',
    discount_amount DECIMAL(10,2) NOT NULL DEFAULT 0,
    total DECIMAL(10,2) NOT NULL DEFAULT 0,
    status ENUM('pending_payment','pending_confirmation','paid','processing','shipped','delivered','cancelled') NOT NULL DEFAULT 'pending_payment',
    payment_status ENUM('pending','paid','failed','refunded') NOT NULL DEFAULT 'pending',
    -- Mode de paiement choisi par le client dans le formulaire du panier
    -- (voir includes/paiement.php pour le catalogue des valeurs possibles).
    payment_method VARCHAR(40) NULL DEFAULT NULL,
    receipt_sent_at TIMESTAMP NULL DEFAULT NULL,
    stripe_session_id VARCHAR(255) NULL,
    fedapay_transaction_id BIGINT NULL,
    -- Nouveau parcours : commande validée, en attente de règlement hors site
    -- (messagerie Instagram). instagram_message = texte du message de commande
    -- composé pour la boutique (traçabilité ; l'envoi est fait par le client).
    instagram_message TEXT NULL DEFAULT NULL,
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
    -- Couleur du motif choisie par le client sur la fiche produit.
    -- color_mode  : 'solid' (unie) ou 'gradient' (dégradé)
    -- color_value : code hex (#EE156C) pour l'unie ; tableau JSON de hex pour le dégradé
    -- color_angle : angle du dégradé en degrés (NULL en mode unie)
    color_mode ENUM('solid','gradient') NULL DEFAULT NULL,
    color_value TEXT NULL DEFAULT NULL,
    color_angle INT NULL DEFAULT NULL,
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
    -- Catégorie restreinte : si renseigné, le code ne s'applique qu'aux
    -- articles de cette catégorie (NULL = tous les articles).
    category_id INT NULL,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    INDEX idx_coupons_category (category_id),
    FOREIGN KEY (category_id) REFERENCES categories(id) ON DELETE SET NULL
) ENGINE=InnoDB;

-- ---------------------------------------------------------------------
-- Emballage & grille tarifaire de livraison
--   packaging_rules : tranches de poids NET  ->  supplément d'emballage (kg)
--   shipping_zones  : zones géographiques facturées
--   shipping_rates  : grille tarifaire (transporteur + service) par zone et
--                     tranche de poids BRUT (poids net + emballage)
-- Le calcul est centralisé dans includes/shipping.php (shipping_quote()).
-- ---------------------------------------------------------------------
CREATE TABLE packaging_rules (
    id INT AUTO_INCREMENT PRIMARY KEY,
    label VARCHAR(80) NOT NULL,
    min_weight_kg DECIMAL(6,3) NOT NULL,
    max_weight_kg DECIMAL(6,3) NULL,
    extra_weight_kg DECIMAL(6,3) NOT NULL,
    sort_order INT NOT NULL DEFAULT 0,
    UNIQUE KEY uniq_packaging_min (min_weight_kg)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

INSERT INTO packaging_rules (label, min_weight_kg, max_weight_kg, extra_weight_kg, sort_order) VALUES
('Jusqu’à 0,50 kg net', 0.000, 0.500, 0.050, 1),
('0,51 à 1,50 kg net', 0.500, 1.500, 0.150, 2),
('1,51 à 3,00 kg net', 1.500, 3.000, 0.300, 3),
('Plus de 3,00 kg net', 3.000, NULL, 0.500, 4);

CREATE TABLE shipping_zones (
    id INT AUTO_INCREMENT PRIMARY KEY,
    code VARCHAR(30) NOT NULL,
    name VARCHAR(120) NOT NULL,
    -- Pays acceptés au checkout, séparés par des virgules (libellés français ;
    -- rapprochement insensible à la casse, aux accents et à la ponctuation).
    countries VARCHAR(1000) NOT NULL DEFAULT '',
    is_active TINYINT(1) NOT NULL DEFAULT 1,
    sort_order INT NOT NULL DEFAULT 0,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    UNIQUE KEY uniq_zone_code (code)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

INSERT INTO shipping_zones (code, name, countries, is_active, sort_order) VALUES
('FR', 'France métropolitaine', 'France, Monaco, Andorre', 1, 1),
('EU', 'Europe (Union européenne & Royaume-Uni)', 'Allemagne, Autriche, Belgique, Bulgarie, Chypre, Croatie, Danemark, Espagne, Estonie, Finlande, Grèce, Hongrie, Irlande, Islande, Italie, Lettonie, Liechtenstein, Lituanie, Luxembourg, Malte, Norvège, Pays-Bas, Pologne, Portugal, République tchèque, Roumanie, Royaume-Uni, Angleterre, Londres, Slovaquie, Slovénie, Suède, Suisse', 1, 2),
('US_CA', 'États-Unis & Canada', 'États-Unis, Canada', 1, 3),
('WEST_AFRICA', 'Afrique de l’Ouest', 'Bénin, Burkina Faso, Cap-Vert, Côte d’Ivoire, Gambie, Ghana, Guinée, Guinée-Bissau, Libéria, Mali, Mauritanie, Niger, Nigeria, Sénégal, Sierra Leone, Togo', 1, 4);

CREATE TABLE shipping_rates (
    id INT AUTO_INCREMENT PRIMARY KEY,
    zone_id INT NOT NULL,
    carrier VARCHAR(80) NOT NULL,
    service VARCHAR(120) NOT NULL,
    min_weight_kg DECIMAL(6,3) NOT NULL DEFAULT 0.000,
    max_weight_kg DECIMAL(6,3) NULL,
    price DECIMAL(10,2) NOT NULL,
    currency CHAR(3) NOT NULL DEFAULT 'EUR',
    is_active TINYINT(1) NOT NULL DEFAULT 1,
    sort_order INT NOT NULL DEFAULT 0,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    FOREIGN KEY (zone_id) REFERENCES shipping_zones(id) ON DELETE CASCADE,
    UNIQUE KEY uniq_rate (zone_id, carrier, service, max_weight_kg),
    INDEX idx_zone_weight (zone_id, max_weight_kg)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Grille 1 : Colissimo (La Poste) — France métropolitaine
INSERT INTO shipping_rates (zone_id, carrier, service, min_weight_kg, max_weight_kg, price, sort_order)
SELECT z.id, 'Colissimo (La Poste)', 'Colissimo Domicile — France métropolitaine', t.min_weight_kg, t.max_weight_kg, t.price, t.sort_order
FROM shipping_zones z
JOIN (
    SELECT 0.000 AS min_weight_kg, 0.250 AS max_weight_kg, 5.90 AS price, 1 AS sort_order
    UNION ALL SELECT 0.250, 0.500, 7.90, 2
    UNION ALL SELECT 0.500, 1.000, 9.90, 3
    UNION ALL SELECT 1.000, 2.000, 11.50, 4
    UNION ALL SELECT 2.000, 5.000, 17.90, 5
) t
WHERE z.code = 'FR';

-- Grille 1 (suite) : Colissimo (La Poste) — Londres & Europe (Union Européenne)
INSERT INTO shipping_rates (zone_id, carrier, service, min_weight_kg, max_weight_kg, price, sort_order)
SELECT z.id, 'Colissimo (La Poste)', 'Colissimo International — Europe & Royaume-Uni', t.min_weight_kg, t.max_weight_kg, t.price, t.sort_order
FROM shipping_zones z
JOIN (
    SELECT 0.000 AS min_weight_kg, 0.500 AS max_weight_kg, 15.50 AS price, 1 AS sort_order
    UNION ALL SELECT 0.500, 1.000, 19.90, 2
    UNION ALL SELECT 1.000, 2.000, 22.90, 3
    UNION ALL SELECT 2.000, 5.000, 29.50, 4
) t
WHERE z.code = 'EU';

-- Grille 2 : FedEx Express — États-Unis & Canada (départ entrepôt de Paris)
INSERT INTO shipping_rates (zone_id, carrier, service, min_weight_kg, max_weight_kg, price, sort_order)
SELECT z.id, 'FedEx Express', 'FedEx International Economy — États-Unis & Canada', t.min_weight_kg, t.max_weight_kg, t.price, t.sort_order
FROM shipping_zones z
JOIN (
    SELECT 0.000 AS min_weight_kg, 0.500 AS max_weight_kg, 33.50 AS price, 1 AS sort_order
    UNION ALL SELECT 0.500, 1.000, 38.00, 2
    UNION ALL SELECT 1.000, 2.000, 49.00, 3
    UNION ALL SELECT 2.000, 3.000, 59.00, 4
    UNION ALL SELECT 3.000, 5.000, 77.00, 5
) t
WHERE z.code = 'US_CA';

-- Afrique de l’Ouest : tarif par tranches (10 €/kg engagé, dégressif plafonné)
INSERT INTO shipping_rates (zone_id, carrier, service, min_weight_kg, max_weight_kg, price, sort_order)
SELECT z.id, 'Forfait ZEROH MOVA', 'Afrique de l’Ouest — tranches', t.min_weight_kg, t.max_weight_kg, t.price, t.sort_order
FROM shipping_zones z
JOIN (
    SELECT 0.000 AS min_weight_kg, 0.500 AS max_weight_kg, 5.00 AS price, 1 AS sort_order
    UNION ALL SELECT 0.500, 1.000, 10.00, 2
    UNION ALL SELECT 1.000, 1.500, 15.00, 3
    UNION ALL SELECT 1.500, 2.000, 20.00, 4
    UNION ALL SELECT 2.000, 2.500, 25.00, 5
    UNION ALL SELECT 2.500, 3.000, 30.00, 6
    UNION ALL SELECT 3.000, 3.500, 35.00, 7
    UNION ALL SELECT 3.500, 4.000, 40.00, 8
    UNION ALL SELECT 4.000, 4.500, 45.00, 9
    UNION ALL SELECT 4.500, 5.000, 50.00, 10
) t
WHERE z.code = 'WEST_AFRICA';

-- Rappel : toutes les grilles s'arrêtent à 5 kg de poids brut — au-delà, le
-- devis est à établir manuellement (includes/shipping.php renvoie null).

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

-- ---------------------------------------------------------------------
-- Sessions PHP stockées dans TiDB (requis sur Vercel serverless)
-- Utilisé par includes/session.php (gestionnaire de session personnalisé).
-- ---------------------------------------------------------------------
CREATE TABLE sessions (
    session_id VARCHAR(128) PRIMARY KEY,
    session_data TEXT NOT NULL,
    expiry INT UNSIGNED NOT NULL,
    INDEX idx_expiry (expiry)
) ENGINE=InnoDB;
