-- ---------------------------------------------------------------------
-- Migration : suivi des transactions FedaPay (ZEROH MOVA)
-- Ajoute la colonne qui stocke l'identifiant de transaction FedaPay
-- renvoyé lors de la création de la transaction Mobile Money.
-- Exécuter une seule fois :
--   mysql -u root -p zeroh_mova_db < database/migration_fedapay.sql
-- ---------------------------------------------------------------------

ALTER TABLE orders
    ADD COLUMN fedapay_transaction_id BIGINT NULL DEFAULT NULL AFTER payment_status;