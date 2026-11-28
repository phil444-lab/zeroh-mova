-- ---------------------------------------------------------------------
-- Migration : mode de paiement choisi dans le panier (ZEROH MOVA)
--
-- Le nouveau parcours de commande ne passe plus par une page de choix de
-- paiement en ligne : le client choisit SON mode de paiement (carte, Wero,
-- Mobile Money, Apple Pay...) directement dans le formulaire du panier, puis
-- valide sa commande. Le mode choisi est mémorisé ici pour être affiché dans
-- le récapitulatif, la confirmation et l'admin, et pour vernaculariser le
-- message envoyé à la boutique sur Instagram.
--
-- Appliquée automatiquement par : php database/migrate.php
-- @check: SELECT EXISTS(SELECT 1 FROM information_schema.columns WHERE table_schema = DATABASE() AND table_name = 'orders' AND column_name = 'payment_method') AS applied
-- ---------------------------------------------------------------------

ALTER TABLE orders
    ADD COLUMN payment_method VARCHAR(40) NULL DEFAULT NULL AFTER payment_status;
