-- ---------------------------------------------------------------------
-- Migration livraison — libellés français des pays (ZEROH MOVA)
-- Supprime les anciens alias anglais de shipping_zones.countries. Le
-- rapprochement reste insensible à la casse, aux accents et à la ponctuation.
--
-- DÉPENDANCE : shipping_zones est créée par migration_shipping_rules.sql.
-- Le nom de ce fichier est choisi pour être trié APRÈS celui-ci
-- (le moteur applique l'ordre natsort sur database/migration_*.sql) :
-- « ..._shipping_zones_... » sort après « ..._shipping_rules_... ».
-- Ne pas renommer ce fichier en ..._shipping_countries_... : le tri le
-- replacerait avant migration_shipping_rules.sql et le @check échouerait.
--
-- Idempotente : php database/migrate.php
-- @check: SELECT CASE WHEN EXISTS(SELECT 1 FROM information_schema.tables WHERE table_schema = DATABASE() AND table_name = 'shipping_zones') THEN (SELECT COUNT(*) FROM shipping_zones WHERE (code = 'EU' AND (countries LIKE '%Germany%' OR countries LIKE '%United Kingdom%')) OR (code = 'US_CA' AND (countries LIKE '%United States%' OR countries LIKE '%USA%'))) ELSE 0 END = 0 AS applied
USE zeroh_mova_db;

UPDATE shipping_zones
SET countries = 'Allemagne, Autriche, Belgique, Bulgarie, Chypre, Croatie, Danemark, Espagne, Estonie, Finlande, Grèce, Hongrie, Irlande, Islande, Italie, Lettonie, Liechtenstein, Lituanie, Luxembourg, Malte, Norvège, Pays-Bas, Pologne, Portugal, République tchèque, Roumanie, Royaume-Uni, Angleterre, Londres, Slovaquie, Slovénie, Suède, Suisse'
WHERE code = 'EU';

UPDATE shipping_zones
SET countries = 'États-Unis, Canada'
WHERE code = 'US_CA';
