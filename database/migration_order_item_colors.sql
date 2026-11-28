-- ---------------------------------------------------------------------
-- Migration : couleur du motif enregistrée sur chaque ligne de commande
--
-- Quand le client personnalise la couleur du motif sur la fiche produit
-- (couleur unie ou dégradé avec angle), l'information est maintenant
-- stockée sur la ligne de commande pour figurer dans le récapitulatif,
-- la confirmation, le suivi, l'admin et l'email de reçu.
--
--   - color_mode  : 'solid' (unie) ou 'gradient' (dégradé)
--   - color_value : code hex pour l'unie ; tableau JSON de hex pour le dégradé
--   - color_angle : angle du dégradé en degrés (NULL en mode unie)
--
-- Appliquée automatiquement par : php database/migrate.php
-- @check: SELECT EXISTS(SELECT 1 FROM information_schema.columns WHERE table_schema = DATABASE() AND table_name = 'order_items' AND column_name = 'color_mode') AS applied
-- ---------------------------------------------------------------------

ALTER TABLE order_items
    ADD COLUMN color_mode ENUM('solid','gradient') NULL DEFAULT NULL AFTER subtotal,
    ADD COLUMN color_value TEXT NULL DEFAULT NULL AFTER color_mode,
    ADD COLUMN color_angle INT NULL DEFAULT NULL AFTER color_value;