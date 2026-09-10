-- Migration — EasyShip / expédition (tarifs de livraison temps réel)
-- 1) Poids par produit pour le calcul des tarifs transporteurs.
-- 2) Colonnes transporteur/service sur les commandes (remplies au checkout).
USE zeroh_mova_db;

ALTER TABLE products ADD COLUMN weight_kg DECIMAL(6,3) NOT NULL DEFAULT 0.300 AFTER cost_price;

ALTER TABLE orders ADD COLUMN shipping_carrier VARCHAR(150) NULL AFTER shipping_fee;
ALTER TABLE orders ADD COLUMN shipping_service VARCHAR(150) NULL AFTER shipping_carrier;
ALTER TABLE orders ADD COLUMN shipping_rate_id VARCHAR(40) NULL AFTER shipping_service;
ALTER TABLE orders ADD COLUMN shipping_currency VARCHAR(3) NULL DEFAULT 'EUR' AFTER shipping_rate_id;

ALTER TABLE orders ADD COLUMN shipping_carrier VARCHAR(150) NULL AFTER shipping_fee;
ALTER TABLE orders ADD COLUMN shipping_service VARCHAR(150) NULL AFTER shipping_carrier;
ALTER TABLE orders ADD COLUMN shipping_rate_id VARCHAR(40) NULL AFTER shipping_service;
ALTER TABLE orders ADD COLUMN shipping_currency VARCHAR(3) NULL DEFAULT 'EUR' AFTER shipping_rate_id;