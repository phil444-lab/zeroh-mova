<?php
/**
 * Client HTTP minimal pour l'API FedaPay (paiement Mobile Money).
 *
 * L'URL de l'API est choisie selon le préfixe de la clé secrète :
 *   - « sk_sandbox_* » → https://sandbox-api.fedapay.com (tests)
 *   - « sk_live_* »    → https://api.fedapay.com (production)
 *
 * Requiert la constante FEDAPAY_SECRET_KEY (includes/config.php).
 */

/**
 * URL de base de l'API FedaPay selon la clé configurée.
 */
function fedapay_api_base_url(): string
{
    $key = defined('FEDAPAY_SECRET_KEY') ? (string) FEDAPAY_SECRET_KEY : '';
    return str_starts_with($key, 'sk_live_') ? 'https://api.fedapay.com' : 'https://sandbox-api.fedapay.com';
}

/**
 * Requête générique vers l'API FedaPay.
 *
 * @param string     $method  'GET' ou 'POST'
 * @param string     $path    Chemin après le domaine, ex : '/v1/transactions/123'
 * @param array|null $payload Corps JSON (POST uniquement)
 *
 * @return array{http_code:int, body:array|null, error:?string}
 */
function fedapay_api_request(string $method, string $path, ?array $payload = null): array
{
    if (!defined('FEDAPAY_SECRET_KEY') || FEDAPAY_SECRET_KEY === '') {
        return ['http_code' => 0, 'body' => null, 'error' => 'FedaPay non configuré (FEDAPAY_SECRET_KEY)'];
    }

    $ch = curl_init(rtrim(fedapay_api_base_url(), '/') . $path);
    curl_setopt_array($ch, [
        CURLOPT_RETURNTRANSFER => true,
        CURLOPT_HTTPHEADER     => [
            'Content-Type: application/json',
            'Authorization: Bearer ' . FEDAPAY_SECRET_KEY,
        ],
        CURLOPT_TIMEOUT        => 15,
    ]);
    if ($method === 'POST') {
        curl_setopt($ch, CURLOPT_POST, true);
        curl_setopt($ch, CURLOPT_POSTFIELDS, json_encode($payload ?? new stdClass()));
    }

    $response  = curl_exec($ch);
    $curlError = curl_error($ch);
    $httpCode  = (int) curl_getinfo($ch, CURLINFO_HTTP_CODE);
    curl_close($ch);

    if ($curlError) {
        error_log('[FEDAPAY] Erreur curl (' . $method . ' ' . $path . ') : ' . $curlError);
        return ['http_code' => $httpCode, 'body' => null, 'error' => $curlError];
    }

    $body = is_string($response) && $response !== '' ? json_decode($response, true) : null;
    return ['http_code' => $httpCode, 'body' => is_array($body) ? $body : null, 'error' => null];
}

/**
 * Récupère une transaction FedaPay : source de vérité pour le statut réel
 * (la doc officielle recommande de ne JAMAIS se fier au statut renvoyé
 * dans l'URL de retour).
 *
 * @return array|null Tableau transaction (clés « status », « last_error_code », …) ou null.
 */
function fedapay_retrieve_transaction(int|string $transactionId): ?array
{
    $res = fedapay_api_request('GET', '/v1/transactions/' . rawurlencode((string) $transactionId));
    return $res['body']['v1/transaction'] ?? null;
}
