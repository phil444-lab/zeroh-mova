-- Migration v3 — ZEROH MOVA
-- Lie un code promo à une catégorie (optionnel) : le code ne s'applique alors
-- qu'aux articles de cette catégorie.
-- @check: SELECT (SELECT COUNT(*) FROM information_schema.columns WHERE table_schema = DATABASE() AND table_name = 'coupons' AND column_name = 'category_id') = 1 AS applied
USE zeroh_mova_db;

-- Étape 1 : ajouter la colonne (séparément pour compatibilité TiDB)
ALTER TABLE coupons
    ADD COLUMN category_id INT NULL AFTER expires_at;

-- Étape 2 : ajouter l'index et la contrainte FK (la colonne existe désormais)
ALTER TABLE coupons
    ADD INDEX idx_coupons_category (category_id),
    ADD CONSTRAINT fk_coupons_category FOREIGN KEY (category_id) REFERENCES categories(id) ON DELETE SET NULL;