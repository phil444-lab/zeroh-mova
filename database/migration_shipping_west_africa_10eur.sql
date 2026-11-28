-- ---------------------------------------------------------------------
-- Migration livraison — Afrique de l’Ouest au tarif au kg (10 €/kg)
-- ---------------------------------------------------------------------
-- Remplace la grille 15 €/kg par une grille 10 €/kg (dégressif plafonné),
-- sur le même modèle que les zones France / Europe / États-Unis & Canada.
--
-- Principe tarifaire : 10,00 € par kilo engagé, mais avec un tarif dégressif
-- plafonné — le prix de chaque tranche croît moins vite que le poids :
--
--   Poids brut        Prix
--   0,00 – 0,50 kg    5,00 €   (0,5 kg × 10 €/kg)
--   0,51 – 1,00 kg   10,00 €   (1 kg    × 10 €/kg)
--   1,01 – 2,00 kg   14,67 €   (au lieu de 20,00 €)
--   2,01 – 3,00 kg   18,67 €   (au lieu de 30,00 €)
--   3,01 – 5,00 kg   23,33 €   (au lieu de 50,00 €)
--
-- L'ancienne grille (15 €/kg) est SUPPRIMÉE avant l'insertion.
--
-- Idempotente : peut être relancée sans erreur ni doublon.
-- Application : php database/migrate.php
-- @check: SELECT CASE WHEN EXISTS(SELECT 1 FROM information_schema.tables WHERE table_schema = DATABASE() AND table_name = 'shipping_rates') THEN (SELECT COUNT(*) FROM shipping_rates r JOIN shipping_zones z ON z.id = r.zone_id WHERE z.code = 'WEST_AFRICA' AND r.min_weight_kg = 0.000 AND r.max_weight_kg = 0.500 AND r.price = 5.00) ELSE 0 END AS applied
USE zeroh_mova_db;

SET @zone_wa := (SELECT id FROM shipping_zones WHERE code = 'WEST_AFRICA');

DELETE r
FROM shipping_rates r
WHERE r.zone_id = @zone_wa
  AND r.carrier = 'Forfait ZEROH MOVA';

INSERT INTO shipping_rates (zone_id, carrier, service, min_weight_kg, max_weight_kg, price, currency, sort_order)
SELECT @zone_wa, 'Forfait ZEROH MOVA', 'Afrique de l''Ouest — 10 €/kg (tranches)', t.min_weight_kg, t.max_weight_kg, t.price, 'EUR', t.sort_order
FROM (
    SELECT 0.000 AS min_weight_kg, 0.500 AS max_weight_kg,  5.00 AS price, 1 AS sort_order
    UNION ALL SELECT 0.500, 1.000, 10.00, 2
    UNION ALL SELECT 1.000, 2.000, 14.67, 3
    UNION ALL SELECT 2.000, 3.000, 18.67, 4
    UNION ALL SELECT 3.000, 5.000, 23.33, 5
) t
WHERE @zone_wa IS NOT NULL
  AND NOT EXISTS (
    SELECT 1 FROM shipping_rates r
    WHERE r.zone_id = @zone_wa
      AND r.carrier = 'Forfait ZEROH MOVA'
      AND r.service = 'Afrique de l''Ouest — 10 €/kg (tranches)'
      AND r.max_weight_kg = t.max_weight_kg
  );