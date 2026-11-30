-- ---------------------------------------------------------------------
-- Migration : ajout de la taille 'TU' (taille unique) pour les Mova Cap
--
-- Les bonnets MOVA CAP n'ont pas de tailles XS..XL. Ils utilisent une
-- taille unique 'TU' pour gérer le stock.
--
-- Appliquée automatiquement par : php database/migrate.php
-- @check: SELECT EXISTS(SELECT 1 FROM information_schema.columns WHERE table_schema = DATABASE() AND table_name = 'product_sizes' AND column_name = 'size' AND FIND_IN_SET('TU', REPLACE(REPLACE(COLUMN_TYPE, 'enum(', ''), ')', '')) > 0 AND EXISTS(SELECT 1 FROM product_sizes WHERE product_id IN (7,8) AND size = 'TU')) AS applied
-- ---------------------------------------------------------------------

ALTER TABLE product_sizes
    MODIFY COLUMN size ENUM('XS','S','M','L','XL','2XL','TU') NOT NULL;

INSERT IGNORE INTO product_sizes (product_id, size, stock) VALUES (7, 'TU', 10);
INSERT IGNORE INTO product_sizes (product_id, size, stock) VALUES (8, 'TU', 10);