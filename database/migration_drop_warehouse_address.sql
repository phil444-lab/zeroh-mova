-- ---------------------------------------------------------------------
-- Migration : suppression du réglage « warehouse_address » (ZEROH MOVA)
--
-- Le retrait en main propre ne dépend plus d'aucune adresse d'entrepôt : le
-- client vient chercher sa commande, le récapitulatif n'affiche aucune adresse,
-- et le lieu de retrait lui est communiqué sur la messagerie Instagram.
-- Le champ a donc été retiré de Admin → Paramètres (voir admin/settings.php).
--
-- Cette migration supprime la ligne devenue inutile dans les bases qui
-- l'avaient déjà créée (elle est sans effet sur une base neuve).
--
-- Appliquée automatiquement par : php database/migrate.php
-- @check: SELECT NOT EXISTS(SELECT 1 FROM settings WHERE setting_key = 'warehouse_address') AS applied
-- ---------------------------------------------------------------------

DELETE FROM settings WHERE setting_key = 'warehouse_address';
