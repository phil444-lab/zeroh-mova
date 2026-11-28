-- ---------------------------------------------------------------------
-- Migration : commande validée en attente de règlement (ZEROH MOVA)
--
-- Dans le nouveau parcours, la commande est d'abord créée « en attente de
-- paiement » (commande fantôme du récapitulatif : si le client revient au
-- panier sans valider, panier.php la supprime comme avant). Dès que le client
-- valide le résumé, la commande devient une VRAIE commande « reçue, à régler »
-- (status 'pending_confirmation') : elle ne doit PLUS être annulée
-- automatiquement par expire_stale_orders() (qui ne vise que 'pending_payment'),
-- car le règlement se fait hors site, via la messagerie Instagram.
--
-- instagram_message : texte exact du message envoyé à la boutique sur
-- Instagram (traçabilité ; l'envoi réel est fait par le client lui-même,
-- cf. commande-validee.php).
--
-- Appliquée automatiquement par : php database/migrate.php
-- @check: SELECT EXISTS(SELECT 1 FROM information_schema.columns WHERE table_schema = DATABASE() AND table_name = 'orders' AND column_name = 'instagram_message') AS applied
-- ---------------------------------------------------------------------

ALTER TABLE orders
    MODIFY COLUMN status ENUM('pending_payment','pending_confirmation','paid','processing','shipped','delivered','cancelled') NOT NULL DEFAULT 'pending_payment';

ALTER TABLE orders
    ADD COLUMN instagram_message TEXT NULL DEFAULT NULL AFTER fedapay_transaction_id;
