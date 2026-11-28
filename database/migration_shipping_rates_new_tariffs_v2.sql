-- ---------------------------------------------------------------------
-- Migration livraison — Nouvelles grilles tarifaires (ZEROH MOVA)
-- ---------------------------------------------------------------------
-- Remplace les grilles existantes pour les 4 zones par les tarifs proposés.
-- Idempotente.
-- Application : php database/migrate.php
-- @check: SELECT CASE WHEN EXISTS(SELECT 1 FROM information_schema.tables WHERE table_schema = DATABASE() AND table_name = 'shipping_rates') THEN (SELECT COUNT(*) FROM shipping_rates r JOIN shipping_zones z ON z.id = r.zone_id WHERE z.code = 'FR' AND r.max_weight_kg = 0.250 AND r.price = 5.90) ELSE 0 END AS applied
USE zeroh_mova_db;

-- Nettoyage des anciennes grilles (carriers historiques + forfait).
DELETE r FROM shipping_rates r
JOIN shipping_zones z ON z.id = r.zone_id
WHERE z.code IN ('FR','EU','US_CA','WEST_AFRICA');

-- France métropolitaine
INSERT INTO shipping_rates (zone_id, carrier, service, min_weight_kg, max_weight_kg, price, currency, sort_order)
SELECT z.id, 'Colissimo (La Poste)', 'Colissimo Domicile — France métropolitaine', t.min_weight_kg, t.max_weight_kg, t.price, 'EUR', t.sort_order
FROM shipping_zones z JOIN (
  SELECT 0.000 min_weight_kg,0.250 max_weight_kg,5.90 price,1 sort_order UNION ALL
  SELECT 0.250,0.500,7.90,2 UNION ALL SELECT 0.500,1.000,9.90,3 UNION ALL
  SELECT 1.000,2.000,11.50,4 UNION ALL SELECT 2.000,5.000,17.90,5
) t ON 1=1 WHERE z.code='FR';

-- Europe & Royaume-Uni
INSERT INTO shipping_rates (zone_id, carrier, service, min_weight_kg, max_weight_kg, price, currency, sort_order)
SELECT z.id, 'Colissimo (La Poste)', 'Colissimo International — Europe & Royaume-Uni', t.min_weight_kg, t.max_weight_kg, t.price, 'EUR', t.sort_order
FROM shipping_zones z JOIN (
  SELECT 0.000 min_weight_kg,0.500 max_weight_kg,15.50 price,1 sort_order UNION ALL
  SELECT 0.500,1.000,19.90,2 UNION ALL SELECT 1.000,2.000,22.90,3 UNION ALL
  SELECT 2.000,5.000,29.50,4
) t ON 1=1 WHERE z.code='EU';

-- États-Unis & Canada
INSERT INTO shipping_rates (zone_id, carrier, service, min_weight_kg, max_weight_kg, price, currency, sort_order)
SELECT z.id, 'FedEx Express', 'FedEx International Economy — États-Unis & Canada', t.min_weight_kg, t.max_weight_kg, t.price, 'EUR', t.sort_order
FROM shipping_zones z JOIN (
  SELECT 0.000 min_weight_kg,0.500 max_weight_kg,33.50 price,1 sort_order UNION ALL
  SELECT 0.500,1.000,38.00,2 UNION ALL SELECT 1.000,2.000,49.00,3 UNION ALL
  SELECT 2.000,3.000,59.00,4 UNION ALL SELECT 3.000,5.000,77.00,5
) t ON 1=1 WHERE z.code='US_CA';

-- Afrique de l’Ouest
INSERT INTO shipping_rates (zone_id, carrier, service, min_weight_kg, max_weight_kg, price, currency, sort_order)
SELECT z.id, 'Forfait ZEROH MOVA', 'Afrique de l’Ouest — tranches', t.min_weight_kg, t.max_weight_kg, t.price, 'EUR', t.sort_order
FROM shipping_zones z JOIN (
  SELECT 0.000 min_weight_kg,0.500 max_weight_kg,5.00 price,1 sort_order UNION ALL
  SELECT 0.500,1.000,10.00,2 UNION ALL SELECT 1.000,1.500,15.00,3 UNION ALL
  SELECT 1.500,2.000,20.00,4 UNION ALL SELECT 2.000,2.500,25.00,5 UNION ALL
  SELECT 2.500,3.000,30.00,6 UNION ALL SELECT 3.000,3.500,35.00,7 UNION ALL
  SELECT 3.500,4.000,40.00,8 UNION ALL SELECT 4.000,4.500,45.00,9 UNION ALL
  SELECT 4.500,5.000,50.00,10
) t ON 1=1 WHERE z.code='WEST_AFRICA';