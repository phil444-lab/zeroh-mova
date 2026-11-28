-- ---------------------------------------------------------------------
-- Migration : mode de retrait de la commande (ZEROH MOVA)
--
-- L'option « Retrait en main propre » du panier écrasait jusqu'ici l'adresse
-- de livraison par celle de l'entrepôt, sans laisser de trace exploitable :
-- le récapitulatif ne pouvait pas distinguer un retrait d'une livraison, et
-- l'adresse de l'entrepôt s'affichait au client alors qu'on ne veut plus la
-- lui montrer.
--
-- Cette colonne isole l'information :
--   - 'pickup' = retrait en main propre (aucune adresse de livraison) ;
--   - NULL     = livraison à l'adresse saisie (défaut, reste le cas courant).
--
-- Appliquée automatiquement par : php database/migrate.php
-- @check: SELECT EXISTS(SELECT 1 FROM information_schema.columns WHERE table_schema = DATABASE() AND table_name = 'orders' AND column_name = 'pickup') AS applied
-- ---------------------------------------------------------------------

ALTER TABLE orders
    ADD COLUMN pickup TINYINT(1) NOT NULL DEFAULT 0 AFTER shipping_service;
