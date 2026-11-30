-- Migration v3 — ZEROH MOVA
-- Lie un code promo à une catégorie (optionnel) : le code ne s'applique alors
-- qu'aux articles de cette catégorie.
-- @check: SELECT (SELECT COUNT(*) FROM information_schema.columns WHERE table_schema = DATABASE() AND table_name = 'coupons' AND column_name = 'category_id') = 1 AS applied
USE zeroh_mova_db;

ALTER TABLE coupons
    ADD COLUMN category_id INT NULL AFTER expires_at,
    ADD INDEX idx_coupons_category (category_id),
    ADD CONSTRAINT fk_coupons_category FOREIGN KEY (category_id) REFERENCES categories(id) ON DELETE SET NULL;