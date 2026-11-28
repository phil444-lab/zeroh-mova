<?php
/**
 * Validation d'adresses via Google Maps Geocoding API
 */

function validate_address(string $address, string $city, string $postal_code, string $country): array
{
    // Pas de clé API ou pas configurée = on accepte
    if (!defined('GOOGLE_MAPS_API_KEY') || GOOGLE_MAPS_API_KEY === 'REMPLACE_MOI') {
        return ['valid' => true, 'formatted' => null];
    }

    // Si l'adresse est vide, on accepte aussi
    if (empty($address) || empty($city)) {
        return ['valid' => true, 'formatted' => null];
    }

    $fullAddress = "$address, $postal_code $city, $country";
    $url = 'https://maps.googleapis.com/maps/api/geocode/json';
    $params = [
        'address' => $fullAddress,
        'key' => GOOGLE_MAPS_API_KEY,
        'language' => 'fr'
    ];

    try {
        $ch = curl_init();
        curl_setopt_array($ch, [
            CURLOPT_URL => $url . '?' . http_build_query($params),
            CURLOPT_RETURNTRANSFER => true,
            CURLOPT_TIMEOUT => 10,
        ]);

        $response = curl_exec($ch);
        $error = curl_error($ch);
        curl_close($ch);

        if ($error) {
            error_log('[GOOGLE_MAPS] Erreur réseau: ' . $error);
            return ['valid' => true, 'formatted' => null]; // En cas d'erreur réseau, on accepte
        }

        $data = json_decode($response, true);

        if ($data['status'] === 'OK' && !empty($data['results'])) {
            $result = $data['results'][0];
            return [
                'valid' => true,
                'formatted' => $result['formatted_address'],
                'lat' => $result['geometry']['location']['lat'],
                'lng' => $result['geometry']['location']['lng'],
            ];
        } elseif ($data['status'] === 'ZERO_RESULTS') {
            return [
                'valid' => false,
                'error' => 'Adresse non trouvée. Vérifiez l\'orthographe et l\'existence du lieu.'
            ];
        } else {
            error_log('[GOOGLE_MAPS] Réponse API: ' . $data['status']);
            return ['valid' => true, 'formatted' => null]; // En cas d'erreur API, on accepte
        }
    } catch (Throwable $e) {
        error_log('[GOOGLE_MAPS] Exception: ' . $e->getMessage());
        return ['valid' => true, 'formatted' => null]; // En cas d'exception, on accepte
    }
}
