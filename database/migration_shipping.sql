-- Migration — expédition
-- 1) Poids par produit (attribut produit, utilisé par le système de livraison).
-- 2) Colonnes transporteur/service sur les commandes (remplies par le système
--    de livraison ; restent NULL tant qu'aucun transporteur n'est enregistré).
-- @check: SELECT (EXISTS(SELECT 1 FROM information_schema.columns WHERE table_schema = DATABASE() AND table_name = 'products' AND column_name = 'weight_kg') AND EXISTS(SELECT 1 FROM information_schema.columns WHERE table_schema = DATABASE() AND table_name = 'orders' AND column_name = 'shipping_carrier')) AS applied
USE zeroh_mova_db;

ALTER TABLE products ADD COLUMN weight_kg DECIMAL(6,3) NOT NULL DEFAULT 0.300 AFTER cost_price;

ALTER TABLE orders ADD COLUMN shipping_carrier VARCHAR(150) NULL AFTER shipping_fee;
ALTER TABLE orders ADD COLUMN shipping_service VARCHAR(150) NULL AFTER shipping_carrier;
ALTER TABLE orders ADD COLUMN shipping_rate_id VARCHAR(40) NULL AFTER shipping_service;
ALTER TABLE orders ADD COLUMN shipping_currency VARCHAR(3) NULL DEFAULT 'EUR' AFTER shipping_rate_id;