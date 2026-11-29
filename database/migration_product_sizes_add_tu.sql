-- @check: SELECT COUNT(*) FROM information_schema.columns WHERE table_schema = DATABASE() AND table_name = 'product_sizes' AND column_name = 'size' AND column_type REGEXP 'TU'
-- Ajoute la taille "TU" (Taille Unique) à l'ENUM de product_sizes, nécessaire pour les Mova Cap (id 7 et 8).
ALTER TABLE product_sizes MODIFY COLUMN size ENUM('XS','S','M','L','XL','TU') NOT NULL;
