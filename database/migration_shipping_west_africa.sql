-- ---------------------------------------------------------------------
-- Migration livraison — tarif Afrique de l’Ouest (ZEROH MOVA)
-- ---------------------------------------------------------------------
-- La zone WEST_AFRICA est créée (avec ses pays) par
-- migration_shipping_rules.sql, mais sans tarif : aucune grille transporteur
-- n'avait été fournie. Cette migration publie donc le tarif forfaitaire
-- retenu par la boutique :
--
--   Afrique de l’Ouest : 20,00 € — tarif UNIQUE (0 à 5 kg de poids brut)
--
-- Rappel du calcul (includes/shipping.php) :
--   poids brut = poids net du panier + supplément d'emballage (packaging_rules)
--   tranche appliquée = première tranche dont max_weight_kg couvre ce poids brut
-- Au-delà de 5 kg de poids brut, aucun tarif n'est défini dans cette zone (comme
-- pour les grilles Colissimo / FedEx) : le devis est à établir manuellement.
--
-- Idempotente : peut être relancée sans erreur ni doublon.
-- Application : php database/migrate.php
-- @check: SELECT EXISTS(SELECT 1 FROM shipping_rates r JOIN shipping_zones z ON z.id = r.zone_id WHERE z.code = 'WEST_AFRICA' AND r.max_weight_kg = 5.000) AS applied
USE zeroh_mova_db;

SET @zone_wa := (SELECT id FROM shipping_zones WHERE code = 'WEST_AFRICA');

INSERT INTO shipping_rates (zone_id, carrier, service, min_weight_kg, max_weight_kg, price, currency, sort_order)
SELECT @zone_wa, 'Forfait ZEROH MOVA', 'Tarif unique Afrique de l’Ouest (0 à 5 kg)', 0.000, 5.000, 20.00, 'EUR', 1
FROM DUAL
WHERE @zone_wa IS NOT NULL
  AND NOT EXISTS (
    SELECT 1 FROM shipping_rates r
    WHERE r.zone_id = @zone_wa
      AND r.carrier = 'Forfait ZEROH MOVA'
      AND r.service = 'Tarif unique Afrique de l’Ouest (0 à 5 kg)'
      AND r.max_weight_kg = 5.000
);

-- Le libellé transporteur est volontairement neutre (« Forfait ZEROH MOVA ») :
-- dès qu'un transporteur réel est choisi (Colissimo International, DHL, La Poste
-- Afrique…), remplacer carrier/service par son nom dans shipping_rates.
