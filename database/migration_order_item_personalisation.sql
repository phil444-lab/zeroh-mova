-- ---------------------------------------------------------------------
-- Personnalisation "noms" sur les lignes de commande (article "I FEEL THE ZEROH")
-- ---------------------------------------------------------------------
-- @check: SELECT EXISTS(SELECT 1 FROM information_schema.columns WHERE table_schema = DATABASE() AND table_name = 'order_items' AND column_name = 'personnalisation_noms') AS applied
-- ---------------------------------------------------------------------
ALTER TABLE order_items
    ADD COLUMN personnalisation_noms TEXT NULL DEFAULT NULL AFTER color_angle;

-- ---------------------------------------------------------------------
-- Article "I FEEL THE ZEROH" (personnalisable : noms obligatoires)
-- ---------------------------------------------------------------------
INSERT IGNORE INTO products (name, slug, description, price, weight_kg) VALUES
    ('I FEEL THE ZEROH', 'i-feel-the-zeroh', 'Pièce personnalisable ZEROH MOVA — indique le(s) nom(s) porté(s) sur la pièce, un par ligne, en fonction de la quantité commandée.', 35.00, 0.280);

-- Images de l'article (photos de produit à ajouter manuellement dans assets/images/products/)
INSERT IGNORE INTO product_images (product_id, path, sort_order)
SELECT p.id, 'assets/images/products/i-feel-the-zeroh-1.jpeg', 0
FROM products p WHERE p.slug = 'i-feel-the-zeroh'
ON DUPLICATE KEY UPDATE path = path;

INSERT IGNORE INTO product_images (product_id, path, sort_order)
SELECT p.id, 'assets/images/products/i-feel-the-zeroh-2.jpeg', 1
FROM products p WHERE p.slug = 'i-feel-the-zeroh'
ON DUPLICATE KEY UPDATE path = path;

-- Tailles pour l'article
INSERT IGNORE INTO product_sizes (product_id, size, stock)
SELECT p.id, s.size, 10
FROM products p
CROSS JOIN (
    SELECT 'XS' AS size UNION SELECT 'S' UNION SELECT 'M' UNION SELECT 'L' UNION SELECT 'XL'
) s
WHERE p.slug = 'i-feel-the-zeroh';

-- Catégories Hommes + Femmes pour l'article
INSERT IGNORE INTO product_categories (product_id, category_id)
SELECT p.id, c.id
FROM products p
JOIN categories c ON c.slug IN ('hommes', 'femmes')
WHERE p.slug = 'i-feel-the-zeroh';
