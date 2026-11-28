-- Migration catégories — ZEROH MOVA
-- Ajoute : catégories boutique + liaison plusieurs-à-plusieurs avec les produits
-- (un produit peut appartenir à plusieurs catégories : Hommes + Colliers, etc.)
-- Idempotente : peut être relancée sans erreur ni doublon.
-- @check: SELECT EXISTS(SELECT 1 FROM information_schema.tables WHERE table_schema = DATABASE() AND table_name = 'categories') AS applied
USE zeroh_mova_db;

CREATE TABLE IF NOT EXISTS categories (
    id INT AUTO_INCREMENT PRIMARY KEY,
    name VARCHAR(100) NOT NULL,
    slug VARCHAR(120) NOT NULL UNIQUE,
    sort_order INT NOT NULL DEFAULT 0,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB;

CREATE TABLE IF NOT EXISTS product_categories (
    product_id INT NOT NULL,
    category_id INT NOT NULL,
    PRIMARY KEY (product_id, category_id),
    FOREIGN KEY (product_id) REFERENCES products(id) ON DELETE CASCADE,
    FOREIGN KEY (category_id) REFERENCES categories(id) ON DELETE CASCADE
) ENGINE=InnoDB;

-- Catégories de départ (ignorées si déjà présentes)
INSERT INTO categories (name, slug, sort_order)
SELECT t.name, t.slug, t.sort_order
FROM (
    SELECT 'Hommes'  AS name, 'hommes'  AS slug, 1 AS sort_order
    UNION SELECT 'Femmes',   'femmes',   2
    UNION SELECT 'Colliers', 'colliers', 3
    UNION SELECT 'Bonnets',  'bonnets',  4
) t
WHERE NOT EXISTS (SELECT 1 FROM categories c WHERE c.slug = t.slug);

-- Rattachement des pièces seed à Hommes + Femmes (mixité multi-catégories)
INSERT INTO product_categories (product_id, category_id)
SELECT p.id, c.id
FROM products p
JOIN categories c ON c.slug IN ('hommes', 'femmes')
WHERE p.slug IN ('orange-in-black', 'red-in-white', 'pink-in-white', 'camo-in-white')
  AND NOT EXISTS (
    SELECT 1 FROM product_categories pc
    WHERE pc.product_id = p.id AND pc.category_id = c.id
);