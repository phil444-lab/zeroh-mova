-- ---------------------------------------------------------------------
-- Migration : envoi du reçu de commande personnalisé (ZEROH MOVA)
-- Ajoute la colonne qui garantit l'unicité de l'envoi du reçu par commande.
-- Appliquée automatiquement par : php database/migrate.php
-- @check: SELECT EXISTS(SELECT 1 FROM information_schema.columns WHERE table_schema = DATABASE() AND table_name = 'orders' AND column_name = 'receipt_sent_at') AS applied
-- ---------------------------------------------------------------------

ALTER TABLE orders
    ADD COLUMN receipt_sent_at TIMESTAMP NULL DEFAULT NULL AFTER payment_status;