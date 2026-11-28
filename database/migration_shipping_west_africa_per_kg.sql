-- ---------------------------------------------------------------------
-- Migration livraison — Afrique de l’Ouest au tarif au kg (15 €/kg)
-- ---------------------------------------------------------------------
-- Remplace le tarif forfaitaire unique de 20,00 € (0 à 5 kg de poids brut)
-- par une GRILLE DE TRANCHES DE POIDS, sur le même modèle que les zones
-- France / Europe / États-Unis & Canada (Colissimo, FedEx).
--
-- Principe tarifaire retenu : 15,00 € par kilo engaged, mais avec un
-- tarif dégressif plafonné — le prix de chaque tranche croît moins vite
-- que le poids, ce qui reste cohérent pour le client (un colis lourd ne
-- coûte pas « 5 × 15 € ») :
--
--   Poids brut        Prix
--   0,00 – 0,50 kg    7,50 €   (0,5 kg × 15 €/kg)
--   0,51 – 1,00 kg   15,00 €   (1 kg    × 15 €/kg)
--   1,01 – 2,00 kg   22,00 €   (au lieu de 30,00 €)
--   2,01 – 3,00 kg   28,00 €   (au lieu de 45,00 €)
--   3,01 – 5,00 kg   35,00 €   (au lieu de 75,00 €)
--
-- Rappel du calcul (includes/shipping.php) :
--   poids brut = poids net du panier + supplément d'emballage (packaging_rules)
--   tranche appliquée = première tranche dont max_weight_kg couvre ce poids brut
-- Au-delà de 5 kg de poids brut, aucun tarif n'est défini dans cette zone (comme
-- pour les grilles Colissimo / FedEx) : le devis est à établir manuellement.
--
-- L'ancienne grille (forfait 20,00 €) est SUPPRIMÉE avant l'insertion, pour que
-- ses tranches ne restent pas en concurrence : shipping_rate_for() retient le
-- tarif le moins cher, et un reliquat à 20,00 € fausserait le devis.
--
-- Seules les lignes de l'ancienne grille « Forfait ZEROH MOVA » sont supprimées :
-- un tarif ajouté depuis l'admin (autre transporteur) est conservé.
--
-- Idempotente : peut être relancée sans erreur ni doublon.
-- Application : php database/migrate.php
-- @check: SELECT CASE WHEN EXISTS(SELECT 1 FROM information_schema.tables WHERE table_schema = DATABASE() AND table_name = 'shipping_rates') THEN (SELECT COUNT(*) FROM shipping_rates r JOIN shipping_zones z ON z.id = r.zone_id WHERE z.code = 'WEST_AFRICA' AND r.min_weight_kg = 0.000 AND r.max_weight_kg = 0.500) ELSE 0 END AS applied
USE zeroh_mova_db;

SET @zone_wa := (SELECT id FROM shipping_zones WHERE code = 'WEST_AFRICA');

-- 1) Suppression de l'ancienne grille forfaitaire (0 à 5 kg — 20,00 €).
--    Porte sur le couple carrier/service historique : les tranches ajoutées
--    depuis l'admin (autre transporteur) ne sont pas touchées.
DELETE r
FROM shipping_rates r
WHERE r.zone_id = @zone_wa
  AND r.carrier = 'Forfait ZEROH MOVA';

-- 2) Nouvelle grille : 15 €/kg dégressif plafonné, jusqu'à 5 kg de poids brut.
INSERT INTO shipping_rates (zone_id, carrier, service, min_weight_kg, max_weight_kg, price, currency, sort_order)
SELECT @zone_wa, 'Forfait ZEROH MOVA', 'Afrique de l''Ouest — 15 €/kg (tranches)', t.min_weight_kg, t.max_weight_kg, t.price, 'EUR', t.sort_order
FROM (
    SELECT 0.000 AS min_weight_kg, 0.500 AS max_weight_kg,  7.50 AS price, 1 AS sort_order
    UNION ALL SELECT 0.500, 1.000, 15.00, 2
    UNION ALL SELECT 1.000, 2.000, 22.00, 3
    UNION ALL SELECT 2.000, 3.000, 28.00, 4
    UNION ALL SELECT 3.000, 5.000, 35.00, 5
) t
WHERE @zone_wa IS NOT NULL
  AND NOT EXISTS (
    SELECT 1 FROM shipping_rates r
    WHERE r.zone_id = @zone_wa
      AND r.carrier = 'Forfait ZEROH MOVA'
      AND r.service = 'Afrique de l''Ouest — 15 €/kg (tranches)'
      AND r.max_weight_kg = t.max_weight_kg
  );

-- Le libellé transporteur reste volontairement neutre (« Forfait ZEROH MOVA ») :
-- dès qu'un transporteur réel est choisi (Colissimo International, DHL, La Poste
-- Afrique…), remplacer carrier/service par son nom dans shipping_rates.
