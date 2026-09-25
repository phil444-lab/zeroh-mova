-- ---------------------------------------------------------------------
-- Migration livraison — libellés français des pays (ZEROH MOVA)
-- Supprime les anciens alias anglais de shipping_zones.countries. Le
-- rapprochement reste insensible à la casse, aux accents et à la ponctuation.
-- Idempotente : php database/migrate.php
-- @check: SELECT (SELECT COUNT(*) FROM shipping_zones WHERE code = 'EU' AND countries LIKE '%Germany%' OR code = 'EU' AND countries LIKE '%United Kingdom%' OR code = 'US_CA' AND countries LIKE '%United States%' OR code = 'US_CA' AND countries LIKE '%USA%') = 0 AS applied
USE zeroh_mova_db;

UPDATE shipping_zones
SET countries = 'Allemagne, Autriche, Belgique, Bulgarie, Chypre, Croatie, Danemark, Espagne, Estonie, Finlande, Grèce, Hongrie, Irlande, Islande, Italie, Lettonie, Liechtenstein, Lituanie, Luxembourg, Malte, Norvège, Pays-Bas, Pologne, Portugal, République tchèque, Roumanie, Royaume-Uni, Angleterre, Londres, Slovaquie, Slovénie, Suède, Suisse'
WHERE code = 'EU';

UPDATE shipping_zones
SET countries = 'États-Unis, Canada'
WHERE code = 'US_CA';
