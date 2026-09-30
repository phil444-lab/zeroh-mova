-- ---------------------------------------------------------------------
-- Migration : retrait de orders.payment_confirmed_at (ZEROH MOVA)
--
-- Colonne ajoutée par une première version du parcours de commande, pour le
-- bouton « J'ai effectué le paiement » affiché sur la page de confirmation.
-- Ce bouton a été retiré : passé cette page, le client ne peut pas revenir,
-- donc la signalation n'avait aucun sens. La gestion du règlement se fait
-- désormais côté admin (statut de la commande), qui reste la source de vérité.
--
-- La colonne n'est donc plus écrite ni lue nulle part : on la supprime pour
-- éviter de laisser une colonne morte qui ferait croire à une feature.
-- Elle contient NULL sur toutes les lignes (le bouton n'a jamais servi en
-- production), la suppression est donc sans aucune perte de données.
--
-- Appliquée automatiquement par : php database/migrate.php
-- @check: SELECT NOT EXISTS(SELECT 1 FROM information_schema.columns WHERE table_schema = DATABASE() AND table_name = 'orders' AND column_name = 'payment_confirmed_at') AS applied
-- ---------------------------------------------------------------------

ALTER TABLE orders
    DROP COLUMN payment_confirmed_at;
