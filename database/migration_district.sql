-- Quartier de livraison (optionnel). Sert avec « postal_code » : au moins
-- l'un des deux est requis au checkout.
ALTER TABLE orders ADD COLUMN district VARCHAR(100) NULL AFTER address;