-- Ajoute la colonne qui stocke la langue du client au moment de la commande.
-- Permet d'envoyer les emails clients (reçu, confirmation commande, confirmation
-- paiement) dans la bonne langue. L'email admin reste en français (inchangé).
-- Appliquée automatiquement par : php database/migrate.php
-- @check: SELECT EXISTS(SELECT 1 FROM information_schema.columns WHERE table_schema = DATABASE() AND table_name = 'orders' AND column_name = 'lang') AS applied

ALTER TABLE orders
    ADD COLUMN lang VARCHAR(5) NOT NULL DEFAULT 'fr' AFTER receipt_sent_at;
