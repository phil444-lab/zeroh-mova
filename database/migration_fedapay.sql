-- ---------------------------------------------------------------------
-- Migration : suivi des transactions FedaPay (ZEROH MOVA)
-- Ajoute la colonne qui stocke l'identifiant de transaction FedaPay
-- renvoyé lors de la création de la transaction Mobile Money.
-- Appliquée automatiquement par : php database/migrate.php
-- @check: SELECT EXISTS(SELECT 1 FROM information_schema.columns WHERE table_schema = DATABASE() AND table_name = 'orders' AND column_name = 'fedapay_transaction_id') AS applied
-- ---------------------------------------------------------------------

ALTER TABLE orders
    ADD COLUMN fedapay_transaction_id BIGINT NULL DEFAULT NULL AFTER payment_status;