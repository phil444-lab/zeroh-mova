<?php
/**
 * Client EasyShip API minimal (appels REST directs via cURL, sans SDK).
 * Un seul endpoint POST /rates renvoie les tarifs de TOUS les transporteurs
 * connectés au compte (DHL, FedEx, UPS, Colissimo...).
 *
 * Doc : https://developers.easyship.com/reference/rates
 * Auth : header « Authorization: Bearer <token> » (préfixe sand_ = sandbox,
 *        prod_ = production — la base URL change selon le préfixe).
 */

class EasyShipException extends Exception {}

function easyship_is_configured(): bool
{
    return defined('EASYSHIP_API_TOKEN')
        && EASYSHIP_API_TOKEN !== ''
        && !str_starts_with(EASYSHIP_API_TOKEN, 'REMPLACE');
}

/**
 * Appel POST /rates. @throws EasyShipException en cas d'erreur réseau/HTTP.
 */
function easyship_request_rates(array $payload): array
{
    if (!easyship_is_configured()) {
        throw new EasyShipException('Token API EasyShip non configuré (EASYSHIP_API_TOKEN dans includes/config.php).');
    }

    $token = EASYSHIP_API_TOKEN;
    $base = str_starts_with($token, 'prod_')
        ? 'https://public-api.easyship.com/2024-09/rates'
        : 'https://public-api-sandbox.easyship.com/2024-09/rates';

    $json = json_encode($payload, JSON_UNESCAPED_UNICODE);
    if ($json === false) {
        throw new EasyShipException("Impossible d'encoder le payload JSON.");
    }

    $ch = curl_init();
    curl_setopt_array($ch, [
        CURLOPT_URL            => $base,
        CURLOPT_POST           => true,
        CURLOPT_POSTFIELDS     => $json,
        CURLOPT_RETURNTRANSFER => true,
        CURLOPT_TIMEOUT        => 20,
        CURLOPT_HTTPHEADER     => [
            'Content-Type: application/json',
            'Accept: application/json',
            'Authorization: Bearer ' . $token,
        ],
    ]);

    $body   = curl_exec($ch);
    $error  = curl_error($ch);
    $status = (int) curl_getinfo($ch, CURLINFO_RESPONSE_CODE);
    curl_close($ch);

    if ($body === false) {
        throw new EasyShipException('Erreur reseau EasyShip : ' . $error);
    }

    $data = json_decode((string) $body, true);
    if (!is_array($data)) {
        throw new EasyShipException('Reponse invalide EasyShip (HTTP ' . $status . ').');
    }
    if ($status >= 400) {
        $message = $data['error']['message'] ?? $data['message'] ?? ('Erreur EasyShip (HTTP ' . $status . ').');
        throw new EasyShipException($message);
    }

    return $data;
}

/**
 * Tarifs de livraison pour une destination donnee, tries du moins cher au
 * plus cher. Un seul appel couvre tous les transporteurs du compte.
 *
 * @param array $shipTo Destinataire : name, phone, address_line1, city,
 *                      state (optionnel), postal_code, country_code (ISO-2).
 * @param array $items  Articles : [['name'=>.., 'weight_kg'=>.., 'value'=>..], ...]
 * @return array[] Chaque tarif : courier_name, courier_id, min_delivery,
 *                 max_delivery, amount, currency.
 * @throws EasyShipException
 */
function easyship_get_rates(array $shipTo, array $items, ?array $parcelDims = null): array
{
    if (!easyship_origin_is_configured()) {
        throw new EasyShipException("Adresse d'expédition non configurée : renseignez-la dans Admin → Tarifs de livraison puis enregistrez.");
    }

    $shipTo = array_merge([
        'name' => '', 'phone' => '', 'address_line1' => '',
        'city' => '', 'state' => '', 'postal_code' => '', 'country_code' => '',
    ], $shipTo);

    $dims = $parcelDims ?: (defined('EASYSHIP_PARCEL_DIMS') ? EASYSHIP_PARCEL_DIMS : ['length' => 30, 'width' => 22, 'height' => 4]);
    $defaultWeight = defined('EASYSHIP_DEFAULT_WEIGHT_KG') ? EASYSHIP_DEFAULT_WEIGHT_KG : 0.3;
    $apiItems = [];
    foreach ($items as $i => $it) {
        $weight = max(0.01, (float) ($it['weight_kg'] ?? $defaultWeight));
        $apiItems[] = [
            'description'            => (string) ($it['name'] ?? ('Article ' . ($i + 1))),
            'category'               => 'fashion',
            'quantity'               => 1,
            'actual_weight'          => $weight,
            'dimensions'             => [
                'length' => (float) ($dims['length'] ?? 30),
                'width'  => (float) ($dims['width'] ?? 22),
                'height' => (float) ($dims['height'] ?? 4),
            ],
            'declared_currency'      => defined('EASYSHIP_OUTPUT_CURRENCY') ? EASYSHIP_OUTPUT_CURRENCY : 'EUR',
            'declared_customs_value' => max(1.0, (float) ($it['value'] ?? 10.0)),
        ];
    }

    $from = easyship_origin_address();

    $payload = [
        'origin_address' => [
            'contact_name'   => $from['name'],
            'phone'          => $from['phone'],
            'line_1'         => $from['address_line1'],
            'city'           => $from['city'],
            'state'          => $from['state'],
            'postal_code'    => $from['postal_code'],
            'country_alpha2' => $from['country_code'],
        ],
        'destination_address' => [
            'contact_name'   => $shipTo['name'],
            'phone'          => $shipTo['phone'],
            'line_1'         => $shipTo['address_line1'],
            'city'           => $shipTo['city'],
            'state'          => $shipTo['state'],
            'postal_code'    => $shipTo['postal_code'],
            'country_alpha2' => $shipTo['country_code'],
        ],
        'incoterms' => 'DDU',
        'parcels'   => [[
            'total_actual_weight' => round(array_sum(array_map(
                static fn ($it) => (float) ($it['actual_weight'] ?? 0), $apiItems
            )), 3),
            'items' => $apiItems,
        ]],
    ];
    $data = easyship_request_rates($payload);

    $rates = [];
    foreach ($data['rates'] ?? [] as $r) {
        $amount = (float) ($r['total_charge'] ?? 0);
        if ($amount <= 0) {
            continue;
        }
        $rates[] = [
            'courier_name' => (string) ($r['courier_service']['name']
                ?: $r['courier_service']['umbrella_name']
                ?: $r['courier_name']
                ?: 'Transporteur'),
            'courier_id'   => (string) ($r['courier_service']['courier_id']
                ?: $r['courier_service']['id']
                ?: ($r['courier_id'] ?? '')),
            'min_delivery' => $r['min_delivery_time'] ?? null,
            'max_delivery' => $r['max_delivery_time'] ?? null,
            'amount'       => $amount,
            'currency'     => (string) ($r['currency'] ?? 'EUR'),
        ];
    }

    usort($rates, static fn ($a, $b) => ($a['amount'] <=> $b['amount']));

    return $rates;
}

/**
 * Retourne le tarif le moins cher de la liste (deja triee).
 */
function easyship_cheapest_rate(array $rates): ?array
{
    return $rates[0] ?? null;
}

/**
 * Adresse d'origine pour l'API : valeurs saisies dans Admin > Reglages si
 * renseignees, sinon repli sur includes/config.php.
 */
function easyship_origin_address(): array
{
    $from = function_exists('ship_from_address') ? ship_from_address() : [];

    // Fallback sur les constantes config.php
    if (empty($from)) {
        $from = [
            'name' => defined('SITE_NOM') ? SITE_NOM : '',
            'address_line1' => defined('SHIP_FROM_ADDRESS') ? SHIP_FROM_ADDRESS : '',
            'city' => defined('SHIP_FROM_CITY') ? SHIP_FROM_CITY : '',
            'postal_code' => defined('SHIP_FROM_POSTAL_CODE') ? SHIP_FROM_POSTAL_CODE : '',
            'country_code' => defined('SHIP_FROM_COUNTRY') ? SHIP_FROM_COUNTRY : '',
        ];
    }

    return [
        'name'          => (string) ($from['name'] ?? (defined('SITE_NOM') ? SITE_NOM : '')),
        'phone'         => (string) ($from['phone'] ?? ''),
        'address_line1' => (string) ($from['address_line1'] ?? ''),
        'city'          => (string) ($from['city_locality'] ?? $from['city'] ?? ''),
        'state'         => (string) ($from['state_province'] ?? $from['state'] ?? ''),
        'postal_code'   => (string) ($from['postal_code'] ?? ''),
        'country_code'  => (string) ($from['country_code'] ?? ''),
    ];
}

/**
 * Indique si l'adresse d'expédition (enregistrée en base via l'admin) est
 * complète : sans elle, l'API EasyShip ne peut pas calculer de tarifs.
 */
function easyship_origin_is_configured(): bool
{
    $o = easyship_origin_address();

    return $o['address_line1'] !== ''
        && $o['city'] !== ''
        && $o['postal_code'] !== ''
        && $o['country_code'] !== '';
}

/**
 * Convertit un nom de pays (ex. France, Sénégal, USA) ou un code ISO-2
 * (ex. FR, SN) en code ISO-2 pour l'API EasyShip. Accents, casse et
 * tirets/apostrophes sont ignorés (« Côte d'Ivoire », « cote-divoire »
 * et « CI » donnent tous CI). Repli historique : FR.
 */
function pays_vers_iso2(string $country): string
{
    static $map = [
        'france' => 'FR', 'belgique' => 'BE', 'belgium' => 'BE',
        'suisse' => 'CH', 'switzerland' => 'CH', 'allemagne' => 'DE',
        'germany' => 'DE', 'deutschland' => 'DE', 'espagne' => 'ES',
        'spain' => 'ES', 'espana' => 'ES', 'italie' => 'IT', 'italy' => 'IT',
        'italia' => 'IT', 'pays bas' => 'NL', 'netherlands' => 'NL',
        'hollande' => 'NL', 'luxembourg' => 'LU',
        'portugal' => 'PT', 'royaume uni' => 'GB', 'united kingdom' => 'GB',
        'angleterre' => 'GB', 'irlande' => 'IE', 'ireland' => 'IE',
        'autriche' => 'AT', 'austria' => 'AT', 'danemark' => 'DK',
        'denmark' => 'DK', 'suede' => 'SE', 'sweden' => 'SE',
        'finlande' => 'FI', 'finland' => 'FI', 'norvege' => 'NO',
        'norway' => 'NO', 'pologne' => 'PL', 'poland' => 'PL',
        'tchequie' => 'CZ', 'czechia' => 'CZ', 'grece' => 'GR',
        'greece' => 'GR', 'roumanie' => 'RO', 'romania' => 'RO',
        'maroc' => 'MA', 'morocco' => 'MA', 'algerie' => 'DZ',
        'algeria' => 'DZ', 'tunisie' => 'TN', 'tunisia' => 'TN',
        'senegal' => 'SN', 'cote d ivoire' => 'CI', 'ivory coast' => 'CI',
        'cote divoire' => 'CI', 'mali' => 'ML', 'burkina faso' => 'BF',
        'niger' => 'NE', 'tchad' => 'TD', 'chad' => 'TD',
        'cameroun' => 'CM', 'cameroon' => 'CM', 'gabon' => 'GA',
        'congo' => 'CG', 'madagascar' => 'MG', 'maurice' => 'MU',
        'mauritius' => 'MU', 'seychelles' => 'SC', 'comores' => 'KM',
        'cap vert' => 'CV', 'cape verde' => 'CV', 'rwanda' => 'RW',
        'kenya' => 'KE', 'guinee' => 'GN', 'guinea' => 'GN',
        'usa' => 'US', 'united states' => 'US', 'etats unis' => 'US',
        'united states of america' => 'US', 'etats unis d amerique' => 'US',
        'canada' => 'CA', 'mexique' => 'MX', 'mexico' => 'MX',
        'bresil' => 'BR', 'brazil' => 'BR', 'argentine' => 'AR',
        'argentina' => 'AR',
        'australie' => 'AU', 'australia' => 'AU', 'japon' => 'JP', 'japan' => 'JP',
        // Afrique — les pays manquants causaient un repli silencieux vers la
        // France (tarif domestique erroné au panier, ex. « Bénin » → 6,44 €).
        'benin' => 'BJ', 'togo' => 'TG', 'nigeria' => 'NG', 'ghana' => 'GH',
        'guinee bissau' => 'GW', 'guinea bissau' => 'GW', 'liberia' => 'LR',
        'sierra leone' => 'SL', 'mauritanie' => 'MR', 'mauritania' => 'MR',
        'republique democratique du congo' => 'CD', 'rd congo' => 'CD',
        'republique du congo' => 'CG', 'sao tome et principe' => 'ST',
        'burkina' => 'BF', 'egypte' => 'EG', 'egypt' => 'EG',
        'ethiopie' => 'ET', 'ethiopia' => 'ET', 'afrique du sud' => 'ZA',
        'south africa' => 'ZA',
    ];
    // Nom ou code ISO-2 non reconnu → '' (jamais 'FR') : les appelants
    // (panier, paiement) affichent une erreur claire au lieu de calculer un
    // tarif domestique France erroné pour un pays étranger.
    static $isoLookup = null;
    if ($isoLookup === null) {
        $isoLookup = [];
        foreach (['AD','AE','AF','AG','AI','AL','AM','AO','AR','AS','AT','AU','AW','AX','AZ','BA','BB','BD','BE','BF','BG','BH','BI','BJ','BL','BM','BN','BO','BR','BS','BT','BW','BY','BZ','CA','CC','CD','CF','CG','CH','CI','CK','CL','CM','CN','CO','CR','CU','CV','CW','CX','CY','CZ','DE','DJ','DK','DM','DO','DZ','EC','EE','EG','EH','ER','ES','ET','FI','FJ','FK','FM','FO','FR','GA','GB','GD','GE','GF','GG','GH','GI','GL','GM','GN','GP','GQ','GR','GS','GT','GU','GW','GY','HK','HN','HR','HT','HU','ID','IE','IL','IM','IN','IO','IQ','IR','IS','IT','JE','JM','JO','JP','KE','KG','KH','KI','KM','KN','KP','KR','KW','KY','KZ','LA','LB','LC','LI','LK','LR','LS','LT','LU','LV','LY','MA','MC','MD','ME','MF','MG','MH','MK','ML','MM','MN','MO','MP','MQ','MR','MS','MT','MU','MV','MW','MX','MY','MZ','NA','NC','NE','NF','NG','NI','NL','NO','NP','NR','NU','NZ','OM','PA','PE','PF','PG','PH','PK','PL','PM','PN','PR','PS','PT','PW','PY','QA','RE','RO','RS','RU','RW','SA','SB','SC','SD','SE','SG','SH','SI','SJ','SK','SL','SM','SN','SO','SR','SS','ST','SV','SY','SZ','TC','TD','TF','TG','TH','TJ','TK','TL','TM','TN','TO','TR','TT','TV','TW','TZ','UA','UG','UM','US','UY','UZ','VA','VC','VE','VG','VI','VN','VU','WF','WS','YE','YT','ZA','ZM','ZW'] as $c) {
            $isoLookup[$c] = true;
        }
    }
    $raw = trim($country);
    if ($raw === '') { return ''; }
    if (preg_match('/^[a-zA-Z]{2}$/', $raw)) {
        $code = mb_strtoupper($raw);
        return isset($isoLookup[$code]) ? $code : '';
    }
    $key = mb_strtolower($raw);
    // Dé-accentuation manuelle (portable, sans dépendre d'iconv/translit) :
    // « Bénin » → « benin », « Côte d'Ivoire » → « cote d ivoire »…
    static $accentPairs = [
        ['à', 'a'], ['á', 'a'], ['â', 'a'], ['ä', 'a'], ['ã', 'a'], ['å', 'a'],
        ['ç', 'c'],
        ['è', 'e'], ['é', 'e'], ['ê', 'e'], ['ë', 'e'],
        ['ì', 'i'], ['í', 'i'], ['î', 'i'], ['ï', 'i'],
        ['ñ', 'n'],
        ['ò', 'o'], ['ó', 'o'], ['ô', 'o'], ['ö', 'o'], ['õ', 'o'],
        ['ù', 'u'], ['ú', 'u'], ['û', 'u'], ['ü', 'u'],
        ['ý', 'y'], ['ÿ', 'y'],
        ['œ', 'oe'], ['æ', 'ae'],
    ];
    foreach ($accentPairs as $pair) {
        $key = str_replace($pair[0], $pair[1], $key);
    }
    $key = str_replace(["'", '’', '-', '_'], ' ', $key);
    $key = trim((string) preg_replace('/\s+/', ' ', $key));
    if (isset($map[$key])) { return $map[$key]; }
    return '';
}