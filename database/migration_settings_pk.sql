-- Migration — table settings : garantir l'unicité de setting_key
-- ---------------------------------------------------------------------
-- @check: SELECT (SELECT COUNT(*) FROM information_schema.table_constraints WHERE table_schema = DATABASE() AND table_name = 'settings' AND constraint_type = 'PRIMARY KEY') > 0 AS applied
-- Symptôme : à chaque enregistrement (ex. adresse d'expédition sur la page
-- Admin → Tarifs de livraison), une NOUVELLE ligne était ajoutée au lieu de
-- mettre à jour l'existante. Cause : la table réelle a été créée sans
-- PRIMARY KEY sur setting_key — le code PHP fait déjà un upsert correct
-- (INSERT ... ON DUPLICATE KEY UPDATE), mais cette clause ne déduplique que
-- s'il existe une contrainte unique.
--
-- Ce script : 1) déduplique les lignes existantes, 2) pose la PRIMARY KEY.
-- Ré-exécutable sans risque. Après exécution, ré-enregistrez l'adresse
-- d'expédition dans l'admin si une valeur datée a été conservée.

CREATE TABLE IF NOT EXISTS settings_dedup (
    setting_key VARCHAR(100) NOT NULL PRIMARY KEY,
    setting_value TEXT NULL
) ENGINE=InnoDB;

-- Une seule ligne conservée par clé (faute d'horodatage, la valeur retenue
-- est le max lexicographique des doublons).
INSERT IGNORE INTO settings_dedup (setting_key, setting_value)
SELECT setting_key, MAX(setting_value)
FROM settings
GROUP BY setting_key;

DROP TABLE settings;
RENAME TABLE settings_dedup TO settings;