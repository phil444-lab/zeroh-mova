-- Description anglaise du produit (facultatif). Elle est servie sur le site
-- quand le client consulte la boutique en anglais ; si elle est vide, la
-- description française reste affichée (repli automatique).
-- @check: SELECT EXISTS(SELECT 1 FROM information_schema.columns WHERE table_schema = DATABASE() AND table_name = 'products' AND column_name = 'description_en') AS applied
ALTER TABLE products ADD COLUMN description_en TEXT NULL AFTER description;
