<?php
// ---------------------------------------------------------------------
// Livraison — emballage & grille tarifaire (ZEROH MOVA)
// ---------------------------------------------------------------------
// Modèle de données (voir database/migration_shipping_rules.sql) :
//   packaging_rules : tranches de poids NET  ->  supplément d'emballage (kg)
//   shipping_zones  : zones géographiques facturées
//   shipping_rates  : grille tarifaire (transporteur + service) par zone et
//                     par tranche de poids BRUT
//
// Ce fichier ne fait que LIRE le modèle et rendre les devis : il ne modifie
// jamais la commande. Le checkout l'utilisera pour remplir shipping_fee /
// shipping_carrier / shipping_service / shipping_rate_id / shipping_currency
// (colonnes déjà présentes sur `orders`).
require_once __DIR__ . '/db.php';

/** Poids par défaut d'un article (kg) — pièce « habit » (ex. t-shirt). */
const PRODUCT_DEFAULT_WEIGHT_KG = 0.280;

/**
 * Poids net de référence par type de pièce (kg) : collier 0,10 / bonnet 0,20 /
 * habit 0,28. Sert de repère de saisie dans l'admin et de valeur documentée.
 */
const PRODUCT_WEIGHT_BY_TYPE = [
    'collier' => 0.100,
    'bonnet'  => 0.200,
    'habit'   => 0.280,
];

// ---------------------------------------------------------------------
// Emballage
// ---------------------------------------------------------------------

/**
 * Tranches d'emballage, de la borne la plus basse à la plus haute.
 * @return array<int, array<string, mixed>>
 */
function get_packaging_rules(): array
{
    static $rules = null;
    if ($rules === null) {
        $rules = db()->query('SELECT * FROM packaging_rules ORDER BY min_weight_kg ASC')->fetchAll();
    }
    return $rules;
}

/**
 * Supplément d'emballage (kg) pour un poids net donné.
 * Règle appliquée : la première tranche dont la borne supérieure couvre le
 * poids net ; la dernière tranche peut avoir une borne ouverte. Le poids est
 * arrondi au gramme, comme la colonne DECIMAL(6,3).
 */
function packaging_extra_weight(float $netKg): float
{
    $netKg = max(0.0, round($netKg, 3));
    foreach (get_packaging_rules() as $rule) {
        $max = $rule['max_weight_kg'] === null ? null : (float) $rule['max_weight_kg'];
        if ($max === null || $netKg <= $max) {
            return round((float) $rule['extra_weight_kg'], 3);
        }
    }

    return 0.0;
}

/**
 * Poids BRUT (= poids net + supplément d'emballage) : c'est ce poids qui est
 * comparé aux tranches de la grille transporteur.
 */
function shipping_gross_weight(float $netKg): float
{
    $netKg = max(0.0, round($netKg, 3));
    return round($netKg + packaging_extra_weight($netKg), 3);
}

/** Libellé lisible d'un poids (« 0,28 kg »). */
function format_poids(float $kg): string
{
    return number_format($kg, 2, ',', ' ') . ' kg';
}

// ---------------------------------------------------------------------
// Zones géographiques
// ---------------------------------------------------------------------

/**
 * Zones de livraison, triées (zones actives seulement par défaut).
 * @return array<int, array<string, mixed>>
 */
function get_shipping_zones(bool $activeOnly = true): array
{
    $sql = 'SELECT * FROM shipping_zones' . ($activeOnly ? ' WHERE is_active = 1' : '')
        . ' ORDER BY sort_order ASC, name ASC';
    return db()->query($sql)->fetchAll();
}

/** Une zone par son code ('FR', 'EU', 'US_CA', 'WEST_AFRICA'), null si inconnue. */
function get_shipping_zone_by_code(string $code): ?array
{
    $stmt = db()->prepare('SELECT * FROM shipping_zones WHERE code = :code');
    $stmt->execute(['code' => strtoupper(trim($code))]);
    return $stmt->fetch() ?: null;
}

/**
 * Normalise un libellé (pays, code zone) pour comparaison : minuscules, sans
 * accents, espaces/tirets réduits à un espace simple.
 */
function shipping_normalize_label(string $value): string
{
    $value = iconv('UTF-8', 'ASCII//TRANSLIT//IGNORE', $value);
    $value = strtolower($value === false ? '' : $value);
    $value = preg_replace('/[^a-z]+/', ' ', $value) ?? '';
    return trim(preg_replace('/\s+/', ' ', $value) ?? '');
}

/**
 * Zones françaises avec livraison gratuite d'office : Île-de-France et
 * Métropole lilloise. Le code postal suffit, indépendamment du pays saisi.
 */
function shipping_is_free_zone_postal_code(string $postalCode): bool
{
    $postalCode = preg_replace('/\D+/', '', trim($postalCode)) ?? '';
    if (strlen($postalCode) !== 5) {
        return false;
    }

    return in_array(substr($postalCode, 0, 2), ['75', '77', '78', '91', '92', '93', '94', '95', '59'], true);
}

function shipping_quote_is_free_for_postal_code(string $postalCode): bool
{
    return shipping_is_free_zone_postal_code($postalCode);
}

/**
 * Zone correspondant à un pays saisi au checkout (texte libre, ex. « France »,
 * « Etats-Unis », « Royaume-Uni »). null si le pays n'est rattaché à aucune
 * zone : dans ce cas aucun tarif ne peut être proposé.
 */
function shipping_zone_for_country(string $country): ?array
{
    $needle = shipping_normalize_label($country);
    if ($needle === '') {
        return null;
    }

    foreach (get_shipping_zones() as $zone) {
        foreach (explode(',', (string) $zone['countries']) as $candidate) {
            if ($candidate !== '' && shipping_normalize_label($candidate) === $needle) {
                return $zone;
            }
        }
    }

    return null;
}

/**
 * Libellés français affichés dans le sélecteur du panier.
 *
 * La fonction conserve cette liste en français pour le sélecteur, quelle que
 * soit la configuration de la colonne countries en base.
 * @return array<int, string>
 */
function get_supported_shipping_countries(): array
{
    $frenchCountries = [
        'FR' => ['France', 'Monaco', 'Andorre'],
        'EU' => ['Allemagne', 'Autriche', 'Belgique', 'Bulgarie', 'Chypre', 'Croatie', 'Danemark', 'Espagne', 'Estonie', 'Finlande', 'Grèce', 'Hongrie', 'Irlande', 'Islande', 'Italie', 'Lettonie', 'Liechtenstein', 'Lituanie', 'Luxembourg', 'Malte', 'Norvège', 'Pays-Bas', 'Pologne', 'Portugal', 'République tchèque', 'Roumanie', 'Royaume-Uni', 'Angleterre', 'Londres', 'Slovaquie', 'Slovénie', 'Suède', 'Suisse'],
        'US_CA' => ['États-Unis', 'Canada'],
        'WEST_AFRICA' => ['Bénin', 'Burkina Faso', 'Cap-Vert', 'Côte d’Ivoire', 'Gambie', 'Ghana', 'Guinée', 'Guinée-Bissau', 'Libéria', 'Mali', 'Mauritanie', 'Niger', 'Nigeria', 'Sénégal', 'Sierra Leone', 'Togo'],
    ];

    $countries = [];
    foreach (get_shipping_zones() as $zone) {
        $code = (string) $zone['code'];
        if (isset($frenchCountries[$code])) {
            $countries = array_merge($countries, $frenchCountries[$code]);
        }
    }
    return array_values(array_unique($countries));
}

// ---------------------------------------------------------------------
// Grille tarifaire
// ---------------------------------------------------------------------

/**
 * Tranches tarifaires, éventuellement filtrées sur une zone.
 * @return array<int, array<string, mixed>>
 */
function get_shipping_rates(?string $zoneCode = null, bool $activeOnly = true): array
{
    $sql = 'SELECT r.*, z.code AS zone_code, z.name AS zone_name
        FROM shipping_rates r
        JOIN shipping_zones z ON z.id = r.zone_id';
    $params = [];
    $where = [];

    if ($zoneCode !== null) {
        $where[] = 'z.code = :zone';
        $params['zone'] = strtoupper(trim($zoneCode));
    }
    if ($activeOnly) {
        $where[] = 'r.is_active = 1';
    }
    if ($where) {
        $sql .= ' WHERE ' . implode(' AND ', $where);
    }
    $sql .= ' ORDER BY z.sort_order ASC, r.max_weight_kg ASC, r.price ASC, r.id ASC';

    $stmt = db()->prepare($sql);
    $stmt->execute($params);
    return $stmt->fetchAll();
}

/**
 * Tranche la moins chère couvrant un poids BRUT dans une zone donnée.
 * Retourne null si la zone n'a aucun tarif (ou aucun tarif pour ce poids).
 */
function shipping_rate_for(string $zoneCode, float $grossKg): ?array
{
    $stmt = db()->prepare('SELECT r.*, z.code AS zone_code, z.name AS zone_name
        FROM shipping_rates r
        JOIN shipping_zones z ON z.id = r.zone_id
        WHERE z.code = :zone
          AND z.is_active = 1
          AND r.is_active = 1
          AND r.min_weight_kg <= :gross_min
          AND (r.max_weight_kg IS NULL OR r.max_weight_kg >= :gross_max)
        ORDER BY r.max_weight_kg IS NULL ASC, r.max_weight_kg ASC, r.price ASC, r.sort_order ASC, r.id ASC
        LIMIT 1');
    $gross = max(0.0, round($grossKg, 3));
    $stmt->execute([
        'zone' => strtoupper(trim($zoneCode)),
        'gross_min' => $gross,
        'gross_max' => $gross,
    ]);
    return $stmt->fetch() ?: null;
}

/**
 * Devis complet de livraison pour un poids NET et un code zone.
 *
 * Retourne null si la zone est inconnue/inactive ou si aucun tarif ne couvre
 * le poids brut (zone sans grille, colis de plus de 5 kg...). Sinon :
 *   zone_code / zone_name, poids net, supplément d'emballage, poids brut,
 *   transporteur, service, tarif, devise et id de la tranche (shipping_rate_id).
 */
function shipping_quote(float $netKg, string $zoneCode): ?array
{
    $zone = get_shipping_zone_by_code($zoneCode);
    if (!$zone || !(int) $zone['is_active']) {
        return null;
    }

    $net = max(0.0, round($netKg, 3));
    $extra = packaging_extra_weight($net);
    $gross = round($net + $extra, 3);
    $rate = shipping_rate_for($zone['code'], $gross);

    if (!$rate) {
        return null;
    }

    return [
        'zone_code' => $zone['code'],
        'zone_name' => $zone['name'],
        'net_weight_kg' => $net,
        'packaging_weight_kg' => $extra,
        'gross_weight_kg' => $gross,
        'carrier' => $rate['carrier'],
        'service' => $rate['service'],
        'rate_id' => (int) $rate['id'],
        'price' => (float) $rate['price'],
        'currency' => $rate['currency'],
    ];
}

// ---------------------------------------------------------------------
// Panier
// ---------------------------------------------------------------------

/**
 * Poids NET total du panier (kg) : somme des poids unitaires × quantités.
 * Les articles sans poids exploitable retombent sur PRODUCT_DEFAULT_WEIGHT_KG.
 */
function cart_net_weight_kg(): float
{
    $weight = 0.0;
    foreach (cart_lines() as $line) {
        $unit = (float) ($line['weight_kg'] ?? 0);
        if ($unit <= 0) {
            $unit = PRODUCT_DEFAULT_WEIGHT_KG;
        }
        $weight += $unit * (int) $line['qty'];
    }
    return round($weight, 3);
}

/**
 * Devis de livraison du panier pour un pays de livraison (texte libre du
 * checkout). Retourne null si le pays n'est rattaché à aucune zone ou si
 * aucun tarif ne couvre le poids brut du panier.
 */
function cart_shipping_quote(string $country): ?array
{
    $zone = shipping_zone_for_country($country);
    if (!$zone) {
        return null;
    }
    return shipping_quote(cart_net_weight_kg(), $zone['code']);
}
