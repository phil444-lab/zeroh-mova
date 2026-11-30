-- ---------------------------------------------------------------------
-- Migration : ajout de la taille 2XL pour le produit "I FEEL THE ZEROH"
--
-- La taille 2XL est disponible exclusivement sur l'article "I FEEL THE
-- ZEROH" (product_id = 10). Les autres produits conservent XS, S, M, L, XL.
--
-- Appliquée automatiquement par : php database/migrate.php
-- @check: SELECT EXISTS(SELECT 1 FROM information_schema.columns WHERE table_schema = DATABASE() AND table_name = 'product_sizes' AND column_name = 'size' AND FIND_IN_SET('2XL', REPLACE(REPLACE(COLUMN_TYPE, 'enum(', ''), ')', '')) > 0 AND EXISTS(SELECT 1 FROM product_sizes WHERE product_id = 10 AND size = '2XL')) AS applied
-- ---------------------------------------------------------------------

ALTER TABLE product_sizes
    MODIFY COLUMN size ENUM('XS','S','M','L','XL','2XL') NOT NULL;

INSERT IGNORE INTO product_sizes (product_id, size, stock) VALUES (10, '2XL', 10);