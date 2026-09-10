<?php
/**
 * Couche commune de tarifs de livraison : agrège EasyShip + Shippo.
 * Chaque agrégateur implémente la même interface (get_rates / cheapest_rate /
 * is_configured / origin_is_configured) et retourne la même structure de
 * tarif (« courier_name », « amount », « currency », « min_delivery »…).
 *
 * Le tarif retenu pour le panier / le checkout est le MOINS CHER parmi tous
 * les agrégateurs configurés.
 */

require_once __DIR__ . '/easyship.php';
require_once __DIR__ . '/shippo.php';

/**
 * Indique si au moins un agrégateur est configuré (token présent).
 */
function shipping_is_available(): bool
{
    return easyship_is_configured() || shippo_is_configured();
}

/**
 * Liste des agrégateurs configurés (nom technique => libellé).
 */
function shipping_providers(): array
{
    $list = [];
    if (easyship_is_configured()) {
        $list['easyship'] = 'EasyShip';
    }
    if (shippo_is_configured()) {
        $list['shippo'] = 'Shippo';
    }
    return $list;
}

/**
 * Interroge TOUS les agrégateurs configurés pour une destination.
 *
 * @return array['<engine>' => ['rates' => array[], 'error' => ?string], ...]
 * Aucune exception ne remonte : chaque agrégateur a son propre slot, même en
 * cas d'erreur (réseau, adresse incomplète…).
 */
function shipping_get_all_rates(array $shipTo, array $items, ?array $parcelDims = null): array
{
    $out = [];

    if (easyship_is_configured()) {
        try {
            $out['easyship'] = ['rates' => easyship_get_rates($shipTo, $items, $parcelDims), 'error' => null];
        } catch (Throwable $e) {
            $out['easyship'] = ['rates' => [], 'error' => $e->getMessage()];
        }
    }

    if (shippo_is_configured()) {
        try {
            $out['shippo'] = ['rates' => shippo_get_rates($shipTo, $items, $parcelDims), 'error' => null];
        } catch (Throwable $e) {
            $out['shippo'] = ['rates' => [], 'error' => $e->getMessage()];
        }
    }

    return $out;
}

/**
 * Tarif globalement le moins cher parmi tous les agrégateurs.
 *
 * @param array $all Retour de shipping_get_all_rates().
 * @return ?array Tarif (même structure que les rates) + clé « engine_meta » :
 *               array['engine' => 'easyship'|'shippo'] pour savoir qui a gagné.
 */
function shipping_cheapest(array $all): ?array
{
    $best = null;
    foreach ($all as $engine => $slot) {
        foreach ($slot['rates'] ?? [] as $r) {
            if ($best === null || (float) $r['amount'] < (float) $best['amount']) {
                $best = array_merge(['engine' => $engine], $r);
            }
        }
    }
    return $best;
}