-- Migration v4 — ZEROH MOVA
-- Ajoute la 2FA TOTP (Google Authenticator) sur les comptes admin.
-- Colonnes : totp_secret (clé base32) + totp_enabled (booléen).
-- @check: SELECT (SELECT COUNT(*) FROM information_schema.columns WHERE table_schema = DATABASE() AND table_name = 'admin_users' AND column_name = 'totp_enabled') = 1 AS applied
USE zeroh_mova_db;

ALTER TABLE admin_users
    ADD COLUMN totp_secret VARCHAR(32) NULL COMMENT 'Secret TOTP base32 pour la vérification en deux étapes',
    ADD COLUMN totp_enabled TINYINT(1) NOT NULL DEFAULT 0 COMMENT '2FA activée pour ce compte admin';
