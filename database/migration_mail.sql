-- ---------------------------------------------------------------------
-- Migration : envoi du reçu de commande personnalisé (ZEROH MOVA)
-- Ajoute la colonne qui garantit l'unicité de l'envoi du reçu par commande.
-- Exécuter une seule fois :
--   mysql -u root zeroh_mova_db < database/migration_mail.sql
-- ---------------------------------------------------------------------

ALTER TABLE orders
    ADD COLUMN receipt_sent_at TIMESTAMP NULL DEFAULT NULL AFTER payment_status;