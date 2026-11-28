-- ---------------------------------------------------------------------
-- Migration : suppression du réglage « admin_notification_email » (ZEROH MOVA)
--
-- La boutique n'a qu'une seule adresse email : celle de l'entreprise, déjà
-- définie par MAIL_FROM dans includes/config.php (celle qui envoie les
-- messages aux clients). Le champ « Email de notification des commandes »
-- d'Admin → Paramètres a donc été retiré, et zm_notify_admin_new_order()
-- utilise désormais MAIL_FROM comme destinataire.
--
-- Cette migration supprime la ligne devenue inutile dans les bases qui
-- l'avaient déjà créée (elle est sans effet sur une base neuve).
--
-- Appliquée automatiquement par : php database/migrate.php
-- @check: SELECT NOT EXISTS(SELECT 1 FROM settings WHERE setting_key = 'admin_notification_email') AS applied
-- ---------------------------------------------------------------------

DELETE FROM settings WHERE setting_key = 'admin_notification_email';
