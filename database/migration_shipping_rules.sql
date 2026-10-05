-- ---------------------------------------------------------------------
-- Migration livraison (grille tarifaire) — ZEROH MOVA
-- ---------------------------------------------------------------------
-- 1) products.weight_kg : poids OBLIGATOIRE de chaque article (en kg), avec
--    les poids de référence par type de pièce (collier 0,100 / bonnet 0,200 /
--    habit 0,280).
-- 2) packaging_rules : tranches de poids NET et leur supplément d'emballage.
-- 3) shipping_zones  : zones géographiques facturées (France métropolitaine,
--    Europe, États-Unis & Canada, Afrique de l'Ouest).
-- 4) shipping_rates  : grille tarifaire par zone (transporteur + service) et
--    par tranche de poids BRUT.
--
-- Poids brut facturé par le transporteur = poids net du panier + supplément
-- d'emballage. C'est ce poids brut qui est comparé aux tranches de la grille.
-- Le calcul est centralisé dans includes/shipping.php (shipping_quote()).
--
-- Idempotente : peut être relancée sans erreur ni doublon.
-- Application : php database/migrate.php
-- @check: SELECT (EXISTS(SELECT 1 FROM information_schema.tables WHERE table_schema = DATABASE() AND table_name = 'packaging_rules') AND EXISTS(SELECT 1 FROM information_schema.tables WHERE table_schema = DATABASE() AND table_name = 'shipping_zones') AND EXISTS(SELECT 1 FROM information_schema.tables WHERE table_schema = DATABASE() AND table_name = 'shipping_rates')) AS applied
USE zeroh_mova_db;

-- ---------------------------------------------------------------------
-- 1) Poids produit obligatoire (kg)
-- ---------------------------------------------------------------------
-- Défaut : 0,280 kg (pièce « habit »). Le formulaire admin exige désormais une
-- saisie supérieure à 0 kg (voir admin/product_form.php).
ALTER TABLE products MODIFY weight_kg DECIMAL(6,3) NOT NULL DEFAULT 0.280;

-- Poids de référence par type de pièce, appliqué UNIQUEMENT aux articles qui
-- portent encore l'ancienne valeur par défaut (0,300 kg) : aucun poids saisi
-- manuellement n'est écrasé. Priorité de rattachement : collier > bonnet.
UPDATE products p
SET weight_kg = CASE
        WHEN EXISTS (SELECT 1 FROM product_categories pc JOIN categories c ON c.id = pc.category_id
                     WHERE pc.product_id = p.id AND c.slug = 'colliers') THEN 0.100
        WHEN EXISTS (SELECT 1 FROM product_categories pc JOIN categories c ON c.id = pc.category_id
                     WHERE pc.product_id = p.id AND c.slug = 'bonnets') THEN 0.200
        ELSE 0.280
    END
WHERE p.weight_kg = 0.300;

-- ---------------------------------------------------------------------
-- 2) Règles d'emballage (poids net -> supplément d'emballage)
-- ---------------------------------------------------------------------
-- La règle appliquée est la dernière tranche dont la borne inférieure est
-- strictement dépassée (la première tranche est incluse dès 0 kg).
CREATE TABLE IF NOT EXISTS packaging_rules (
    id INT AUTO_INCREMENT PRIMARY KEY,
    label VARCHAR(80) NOT NULL,
    min_weight_kg DECIMAL(6,3) NOT NULL,
    max_weight_kg DECIMAL(6,3) NULL,
    extra_weight_kg DECIMAL(6,3) NOT NULL,
    sort_order INT NOT NULL DEFAULT 0,
    UNIQUE KEY uniq_packaging_min (min_weight_kg)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

INSERT INTO packaging_rules (label, min_weight_kg, max_weight_kg, extra_weight_kg, sort_order)
SELECT t.label, t.min_weight_kg, t.max_weight_kg, t.extra_weight_kg, t.sort_order
FROM (
    SELECT 'Jusqu’à 0,50 kg net' AS label, 0.000 AS min_weight_kg, 0.500 AS max_weight_kg, 0.050 AS extra_weight_kg, 1 AS sort_order
    UNION ALL SELECT '0,51 à 1,50 kg net', 0.500, 1.500, 0.150, 2
    UNION ALL SELECT '1,51 à 3,00 kg net', 1.500, 3.000, 0.300, 3
    UNION ALL SELECT 'Plus de 3,00 kg net', 3.000, NULL, 0.500, 4
) t
WHERE NOT EXISTS (SELECT 1 FROM packaging_rules r WHERE r.min_weight_kg = t.min_weight_kg);

-- ---------------------------------------------------------------------
-- 3) Zones géographiques
-- ---------------------------------------------------------------------
-- countries : pays acceptés au checkout, séparés par des virgules. Seuls les
-- libellés français sont enregistrés ; le rapprochement ignore la casse, les
-- accents et la ponctuation.
CREATE TABLE IF NOT EXISTS shipping_zones (
    id INT AUTO_INCREMENT PRIMARY KEY,
    code VARCHAR(30) NOT NULL,
    name VARCHAR(120) NOT NULL,
    countries VARCHAR(1000) NOT NULL DEFAULT '',
    is_active TINYINT(1) NOT NULL DEFAULT 1,
    sort_order INT NOT NULL DEFAULT 0,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    UNIQUE KEY uniq_zone_code (code)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

INSERT INTO shipping_zones (code, name, countries, is_active, sort_order)
SELECT t.code, t.name, t.countries, t.is_active, t.sort_order
FROM (
    SELECT 'FR' AS code, 'France métropolitaine' AS name,
           'France, Monaco, Andorre' AS countries, 1 AS is_active, 1 AS sort_order
    UNION ALL SELECT 'EU', 'Europe (Union européenne & Royaume-Uni)',
           'Allemagne, Autriche, Belgique, Bulgarie, Chypre, Croatie, Danemark, Espagne, Estonie, Finlande, Grèce, Hongrie, Irlande, Islande, Italie, Lettonie, Liechtenstein, Lituanie, Luxembourg, Malte, Norvège, Pays-Bas, Pologne, Portugal, République tchèque, Roumanie, Royaume-Uni, Angleterre, Londres, Slovaquie, Slovénie, Suède, Suisse',
           1, 2
    UNION ALL SELECT 'US_CA', 'États-Unis & Canada',
           'États-Unis, Canada',
           1, 3
    UNION ALL SELECT 'WEST_AFRICA', 'Afrique de l’Ouest',
           'Bénin, Burkina Faso, Cap-Vert, Côte d’Ivoire, Gambie, Ghana, Guinée, Guinée-Bissau, Libéria, Mali, Mauritanie, Niger, Nigeria, Sénégal, Sierra Leone, Togo',
           1, 4
) t
WHERE NOT EXISTS (SELECT 1 FROM shipping_zones z WHERE z.code = t.code);

-- ---------------------------------------------------------------------
-- 4) Grille tarifaire (transporteur + tranches de poids BRUT)
-- ---------------------------------------------------------------------
-- min_weight_kg : borne inférieure (lecture/édition) ; la tranche appliquée
-- est la première dont max_weight_kg couvre le poids brut (NULL = ouverte).
CREATE TABLE IF NOT EXISTS shipping_rates (
    id INT AUTO_INCREMENT PRIMARY KEY,
    zone_id INT NOT NULL,
    carrier VARCHAR(80) NOT NULL,
    service VARCHAR(120) NOT NULL,
    min_weight_kg DECIMAL(6,3) NOT NULL DEFAULT 0.000,
    max_weight_kg DECIMAL(6,3) NULL,
    price DECIMAL(10,2) NOT NULL,
    currency CHAR(3) NOT NULL DEFAULT 'EUR',
    is_active TINYINT(1) NOT NULL DEFAULT 1,
    sort_order INT NOT NULL DEFAULT 0,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    FOREIGN KEY (zone_id) REFERENCES shipping_zones(id) ON DELETE CASCADE,
    UNIQUE KEY uniq_rate (zone_id, carrier, service, max_weight_kg),
    INDEX idx_zone_weight (zone_id, max_weight_kg)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Grille 1 : Colissimo (La Poste) — France métropolitaine
-- Tranches d'origine : jusqu’à 250 g / 500 g / 1 kg / 2 kg / 5 kg
SET @zone_fr := (SELECT id FROM shipping_zones WHERE code = 'FR');
INSERT INTO shipping_rates (zone_id, carrier, service, min_weight_kg, max_weight_kg, price, sort_order)
SELECT @zone_fr, 'Colissimo (La Poste)', 'Colissimo Domicile — France métropolitaine', t.min_weight_kg, t.max_weight_kg, t.price, t.sort_order
FROM (
    SELECT 0.000 AS min_weight_kg, 0.250 AS max_weight_kg, 4.95 AS price, 1 AS sort_order
    UNION ALL SELECT 0.250, 0.500, 6.95, 2
    UNION ALL SELECT 0.500, 1.000, 8.89, 3
    UNION ALL SELECT 1.000, 2.000, 10.49, 4
    UNION ALL SELECT 2.000, 5.000, 16.69, 5
) t
WHERE NOT EXISTS (
    SELECT 1 FROM shipping_rates r
    WHERE r.zone_id = @zone_fr
      AND r.carrier = 'Colissimo (La Poste)'
      AND r.service = 'Colissimo Domicile — France métropolitaine'
      AND r.max_weight_kg = t.max_weight_kg
);

-- Grille 1 (suite) : Colissimo (La Poste) — Londres & Europe (zone Union Européenne)
SET @zone_eu := (SELECT id FROM shipping_zones WHERE code = 'EU');
INSERT INTO shipping_rates (zone_id, carrier, service, min_weight_kg, max_weight_kg, price, sort_order)
SELECT @zone_eu, 'Colissimo (La Poste)', 'Colissimo International — Europe & Royaume-Uni', t.min_weight_kg, t.max_weight_kg, t.price, t.sort_order
FROM (
    SELECT 0.000 AS min_weight_kg, 0.250 AS max_weight_kg, 13.50 AS price, 1 AS sort_order
    UNION ALL SELECT 0.250, 0.500, 14.50, 2
    UNION ALL SELECT 0.500, 1.000, 17.90, 3
    UNION ALL SELECT 1.000, 2.000, 21.20, 4
    UNION ALL SELECT 2.000, 5.000, 29.00, 5
) t
WHERE NOT EXISTS (
    SELECT 1 FROM shipping_rates r
    WHERE r.zone_id = @zone_eu
      AND r.carrier = 'Colissimo (La Poste)'
      AND r.service = 'Colissimo International — Europe & Royaume-Uni'
      AND r.max_weight_kg = t.max_weight_kg
);

-- Grille 2 : FedEx Express (International Economy / Priority) — États-Unis & Canada
-- Colis récupérés à l'entrepôt de Paris ; tarifs standard moyens.
SET @zone_us_ca := (SELECT id FROM shipping_zones WHERE code = 'US_CA');
INSERT INTO shipping_rates (zone_id, carrier, service, min_weight_kg, max_weight_kg, price, sort_order)
SELECT @zone_us_ca, 'FedEx Express', 'FedEx International Economy — États-Unis & Canada', t.min_weight_kg, t.max_weight_kg, t.price, t.sort_order
FROM (
    SELECT 0.000 AS min_weight_kg, 0.500 AS max_weight_kg, 31.00 AS price, 1 AS sort_order
    UNION ALL SELECT 0.500, 1.000, 35.50, 2
    UNION ALL SELECT 1.000, 2.000, 46.00, 3
    UNION ALL SELECT 2.000, 3.000, 55.00, 4
    UNION ALL SELECT 3.000, 5.000, 72.00, 5
) t
WHERE NOT EXISTS (
    SELECT 1 FROM shipping_rates r
    WHERE r.zone_id = @zone_us_ca
      AND r.carrier = 'FedEx Express'
      AND r.service = 'FedEx International Economy — États-Unis & Canada'
      AND r.max_weight_kg = t.max_weight_kg
);

-- Zone « Afrique de l’Ouest » : le tarif au kg dégressif plafonné (15,00 € le kilo
-- engagé : 7,50 € jusqu’à 0,5 kg, 15,00 € jusqu’à 1 kg, 22,00 € jusqu’à 2 kg,
-- 28,00 € jusqu’à 3 kg, 35,00 € jusqu’à 5 kg) est publié par
-- migration_shipping_west_africa_per_kg.sql, qui remplace le forfait de 20,00 €
-- installé par migration_shipping_west_africa.sql.
--
-- Rappel : les grilles s'arrêtent à 5 kg de poids brut — au-delà, aucun tarif
-- n'est défini (devis manuel nécessaire).
