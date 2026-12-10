-- ---------------------------------------------------------------------
-- Migration : coordonnées de paiement envoyées au client (ZEROH MOVA)
--
-- Le client reçoit dans l'email de validation de commande les coordonnées
-- du mode de paiement qu'il a choisi. Elles sont éditables dans
-- Admin → Paramètres → Coordonnées de paiement (table settings).
--
-- Ces valeurs ne sont pas écrites dans le code : la migration les insère
-- une seule fois pour que l'admin puisse les modifier ensuite.
--
-- Appliquée automatiquement par : php database/migrate.php
-- @check: SELECT (SELECT COUNT(*) FROM settings WHERE setting_key IN ('pay_mobile_money_number', 'pay_mobile_money_name', 'pay_wero_number', 'pay_wero_name', 'pay_virement_iban', 'pay_virement_bic', 'pay_virement_name', 'pay_paypal_email')) = 8 AS applied
-- ---------------------------------------------------------------------

INSERT IGNORE INTO settings (setting_key, setting_value) VALUES
    ('pay_mobile_money_number', '+229 01 96 47 50 14'),
    ('pay_mobile_money_name',   'Rivaldo LOUPEDA'),
    ('pay_wero_number',         '0669194425'),
    ('pay_wero_name',           'Marek Peters'),
    ('pay_virement_iban',       'FR76 1451 8292 6709 6392 0604 107'),
    ('pay_virement_bic',        'FTNOFRP1XXX'),
    ('pay_virement_name',       'Cyrus Peters'),
    ('pay_paypal_email',        'gillesmoyengoua21@gmail.com');
