<?php
/**
 * Client Shippo API minimal (appels REST directs via cURL, sans SDK).
 * Agrégateur multi-transporteurs, intégré en parallèle d'EasyShip.
 *
 * Flux : 1) POST /shipments/  -> object_id
 *        2) GET  /shipments/{object_id}/rates/ -> liste des tarifs
 *
 * Doc : https://docs.goshippo.com/docs/api_overview/
 * Auth : header « Authorization: ShippoToken <token> » (préfixe shippo_test_
 *        = test, shippo_live_ = production).
 */

class ShippoException extends Exception {}

function shippo_is_configured(): bool
{
    return defined('SHIPPO_API_TOKEN')
        && SHIPPO_API_TOKEN !== ''
        && !str_starts_with(SHIPPO_API_TOKEN, 'REMPLACE');
}

/**
 * Requête HTTP vers l'API Shippo. @throws ShippoException.
 */
function shippo_request(string $method, string $path, ?array $json = null): array
{
    if (!shippo_is_configured()) {
        throw new ShippoException('Token API Shippo non configuré (SHIPPO_API_TOKEN dans includes/config.php).');
    }

    $url = 'https://api.goshippo.com/' . ltrim($path, '/');
    $ch = curl_init();
    $headers = [
        'Authorization: ShippoToken ' . SHIPPO_API_TOKEN,
        'Accept: application/json',
    ];

    $options = [
        CURLOPT_URL            => $url,
        CURLOPT_RETURNTRANSFER => true,
        CURLOPT_TIMEOUT        => 20,
        CURLOPT_HTTPHEADER     => $headers,
    ];

    if ($method === 'POST') {
        $options[CURLOPT_POST] = true;
        if ($json !== null) {
            $body = json_encode($json, JSON_UNESCAPED_UNICODE);
            if ($body === false) {
                throw new ShippoException("Impossible d'encoder le payload JSON.");
            }
            $options[CURLOPT_POSTFIELDS] = $body;
            $headers[] = 'Content-Type: application/json';
            $options[CURLOPT_HTTPHEADER] = $headers;
        }
    } elseif ($method === 'GET') {
        $options[CURLOPT_HTTPGET] = true;
    }

    curl_setopt_array($ch, $options);

    $body   = curl_exec($ch);
    $error  = curl_error($ch);
    $status = (int) curl_getinfo($ch, CURLINFO_RESPONSE_CODE);
    curl_close($ch);

    if ($body === false) {
        throw new ShippoException('Erreur réseau Shippo : ' . $error);
    }

    $data = json_decode((string) $body, true);
    if (!is_array($data)) {
        throw new ShippoException('Réponse invalide Shippo (HTTP ' . $status . ').');
    }
    if ($status >= 400) {
        // Shippo renvoie un tableau d'erreurs dans « errors » ou un message.
        $msg = $data['detail'] ?? '';
        if (isset($data['errors']) && is_array($data['errors'])) {
            foreach ($data['errors'] as $e) {
                $msg .= ($msg !== '' ? ' ' : '') . ($e['detail'] ?? $e['title'] ?? '');
            }
        }
        if ($msg === '') {
            $msg = $data['message'] ?? ('Erreur Shippo (HTTP ' . $status . ').');
        }
        throw new ShippoException(trim($msg));
    }

    return $data;
}
/**
 * Tarifs de livraison pour une destination, triés du moins cher au plus cher.
 *
 * @param array $shipTo Destinataire : name, phone, address_line1, city,
 *                      state (optionnel), postal_code, country_code (ISO-2).
 * @param array $items  Articles : [['name'=>.., 'weight_kg'=>.., 'value'=>..], ...]
 * @return array[] Chaque tarif : courier_name, courier_id, min_delivery,
 *                 max_delivery, amount, currency.
 * @throws ShippoException
 */
function shippo_get_rates(array $shipTo, array $items, ?array $parcelDims = null): array
{
    if (!shippo_origin_is_configured()) {
        throw new ShippoException("Adresse d'expédition non configurée : renseignez-la dans Admin → Tarifs de livraison puis enregistrez.");
    }

    $shipTo = array_merge([
        'name' => '', 'phone' => '', 'address_line1' => '',
        'city' => '', 'state' => '', 'postal_code' => '', 'country_code' => '',
    ], $shipTo);

    $dims = $parcelDims ?: (defined('EASYSHIP_PARCEL_DIMS') ? EASYSHIP_PARCEL_DIMS : ['length' => 30, 'width' => 22, 'height' => 4]);
    $defaultWeight = defined('EASYSHIP_DEFAULT_WEIGHT_KG') ? EASYSHIP_DEFAULT_WEIGHT_KG : 0.3;

    // Shippo calcule sur le poids total du colis (pas article par article).
    $totalWeight = 0.0;
    foreach ($items as $it) {
        $totalWeight += max(0.01, (float) ($it['weight_kg'] ?? $defaultWeight));
    }

    $from = shippo_origin_address();

    // 1) Créer le shipment.
    $shipment = shippo_request('POST', 'shipments/', [
        'address_from' => [
            'name'    => $from['name'],
            'phone'   => $from['phone'],
            'street1' => $from['address_line1'],
            'city'    => $from['city'],
            'state'   => $from['state'],
            'zip'     => $from['postal_code'],
            'country' => $from['country_code'],
        ],
        'address_to' => [
            'name'    => $shipTo['name'],
            'phone'   => $shipTo['phone'],
            'street1' => $shipTo['address_line1'],
            'city'    => $shipTo['city'],
            'state'   => $shipTo['state'],
            'zip'     => $shipTo['postal_code'],
            'country' => $shipTo['country_code'],
        ],
        'parcels' => [[
            'length'        => (string) (float) ($dims['length'] ?? 30),
            'width'         => (string) (float) ($dims['width'] ?? 22),
            'height'        => (string) (float) ($dims['height'] ?? 4),
            'distance_unit' => 'cm',
            'weight'        => (string) round($totalWeight, 3),
            'mass_unit'     => 'kg',
        ]],
        'async' => false,
    ]);

    $objectId = (string) ($shipment['object_id'] ?? '');
    if ($objectId === '') {
        throw new ShippoException('Shippo n\'a pas retourné d\'identifiant de shipment.');
    }

    // 2) Récupérer les tarifs.
    $ratesData = shippo_request('GET', 'shipments/' . urlencode($objectId) . '/rates/');

    $rates = [];
    foreach ($ratesData['results'] ?? [] as $r) {
        $amount = (float) ($r['amount'] ?? 0);
        if ($amount <= 0) {
            continue;
        }
        // Nom lisible : transporteur + service (ex. « Colissimo - Domicile »).
        $provider = (string) ($r['provider'] ?? 'Transporteur');
        $service  = (string) ($r['servicelevel']['name'] ?? '');
        $days = isset($r['days']) && $r['days'] !== null ? (int) $r['days'] : null;
        $rates[] = [
            'courier_name' => $service !== '' ? ($provider . ' - ' . $service) : $provider,
            'courier_id'   => (string) ($r['object_id'] ?? $provider),
            'min_delivery' => $days,
            'max_delivery' => $days,
            'amount'       => $amount,
            'currency'     => (string) ($r['currency'] ?? 'EUR'),
        ];
    }

    usort($rates, static fn ($a, $b) => ($a['amount'] <=> $b['amount']));

    return $rates;
}
/**
 * Retourne le tarif le moins cher de la liste (déjà triée).
 */
function shippo_cheapest_rate(array $rates): ?array
{
    return $rates[0] ?? null;
}

/**
 * Adresse d'origine pour l'API : mêmes réglages ship_from_* qu'EasyShip.
 */
function shippo_origin_address(): array
{
    $from = function_exists('ship_from_address') ? ship_from_address() : [];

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
 * Indique si l'adresse d'expédition est complète (nécessaire pour tarifer).
 */
function shippo_origin_is_configured(): bool
{
    $o = shippo_origin_address();

    return $o['address_line1'] !== ''
        && $o['city'] !== ''
        && $o['postal_code'] !== ''
        && $o['country_code'] !== '';
}
