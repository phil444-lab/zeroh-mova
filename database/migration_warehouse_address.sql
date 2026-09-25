-- Migration — adresse d'entrepôt pour le retrait
-- @check: SELECT EXISTS(SELECT 1 FROM settings WHERE setting_key = 'warehouse_address') AS applied
USE zeroh_mova_db;

INSERT INTO settings (setting_key, setting_value)
VALUES ('warehouse_address', '')
ON DUPLICATE KEY UPDATE setting_value = setting_value;
