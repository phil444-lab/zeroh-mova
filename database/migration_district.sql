-- Quartier de livraison (optionnel). Sert avec « postal_code » : au moins
-- l'un des deux est requis au checkout.
-- @check: SELECT EXISTS(SELECT 1 FROM information_schema.columns WHERE table_schema = DATABASE() AND table_name = 'orders' AND column_name = 'district') AS applied
ALTER TABLE orders ADD COLUMN district VARCHAR(100) NULL AFTER address;