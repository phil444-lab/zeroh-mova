<?php
// ---------------------------------------------------------------------
// Cloudinary — upload et gestion des images pour ZEROH MOVA
// Aucun SDK externe requis : appels REST directs via cURL.
// ---------------------------------------------------------------------

if (!defined('CLOUDINARY_CLOUD_NAME')) {
    throw new RuntimeException('Cloudinary non configuré : inclure config.php avant cloudinary.php');
}

/**
 * Calcule la signature Cloudinary : sha1(params triés "k=v&k=v" + api_secret).
 * Pas d'urlencode (le "/" des folders doit rester tel quel) et pas de HMAC.
 */
function cloudinary_sign(array $params): string
{
    $clean = [];
    foreach ($params as $k => $v) {
        if ($v === null || $v === '') {
            continue;
        }
        if (is_bool($v)) {
            $v = $v ? '1' : '0';
        }
        $clean[$k] = (string) $v;
    }
    ksort($clean);

    $pairs = [];
    foreach ($clean as $k => $v) {
        $pairs[] = $k . '=' . $v;
    }

    return sha1(implode('&', $pairs) . trim(CLOUDINARY_API_SECRET));
}

/**
 * Upload une image sur Cloudinary depuis un fichier local.
 *
 * @param string $filePath Chemin local du fichier
 * @param array  $options  Options (folder, public_id, overwrite, etc.)
 * @return array|null ['secure_url'=>..., 'public_id'=>..., 'width'=>..., 'height'=>...] ou null en cas d'échec
 */
function cloudinary_upload(string $filePath, array $options = []): ?array
{
    $apiKey    = trim(CLOUDINARY_API_KEY);
    $cloudName = trim(CLOUDINARY_CLOUD_NAME);
    $folder    = $options['folder'] ?? CLOUDINARY_FOLDER;
    $publicId  = $options['public_id'] ?? null;

    // Paramètres signés. resource_type, file et api_key ne sont JAMAIS signés.
    $signed = [
        'folder'    => $folder,
        'timestamp' => time(),
    ];
    if ($publicId !== null) {
        $signed['public_id'] = $publicId;
    }
    foreach (['overwrite', 'type', 'transformation'] as $k) {
        if (isset($options[$k])) {
            $signed[$k] = $options[$k];
        }
    }

    // Normaliser une seule fois : on envoie exactement ce qu'on signe.
    foreach ($signed as $k => $v) {
        if (is_bool($v)) {
            $signed[$k] = $v ? '1' : '0';
        }
    }

    $postFields = $signed + [
        'file'      => new CURLFile(realpath($filePath)),
        'api_key'   => $apiKey,
        'signature' => cloudinary_sign($signed),
    ];

    $ch = curl_init("https://api.cloudinary.com/v1_1/{$cloudName}/image/upload");
    curl_setopt_array($ch, [
        CURLOPT_POST           => true,
        CURLOPT_POSTFIELDS     => $postFields,
        CURLOPT_RETURNTRANSFER => true,
        CURLOPT_TIMEOUT        => 60,
        CURLOPT_SSL_VERIFYPEER => true,
    ]);

    $response  = curl_exec($ch);
    $httpCode  = curl_getinfo($ch, CURLINFO_HTTP_CODE);
    $curlError = curl_error($ch);
    curl_close($ch);

    if ($httpCode !== 200 || $response === false) {
        error_log('[ZEROH MOVA][Cloudinary] Erreur HTTP ' . $httpCode . ' : ' . $curlError . ' | ' . var_export($response, true));
        return null;
    }

    $data = json_decode($response, true);
    if ($data === null || !isset($data['secure_url'])) {
        error_log('[ZEROH MOVA][Cloudinary] Réponse invalide : ' . var_export($data, true));
        return null;
    }

    return [
        'secure_url' => $data['secure_url'],
        'public_id'  => $data['public_id'] ?? null,
        'width'      => $data['width'] ?? null,
        'height'     => $data['height'] ?? null,
        'format'     => $data['format'] ?? null,
        'bytes'      => $data['bytes'] ?? null,
    ];
}

/**
 * Retourne l'URL optimisée d'une image déjà uploadée sur Cloudinary.
 *
 * @param string $publicId L'identifiant public Cloudinary
 * @param array  $transformations Ex: ['width'=>800, 'height'=>800, 'crop'=>'fill']
 * @return string URL sécurisée
 */
function cloudinary_url(string $publicId, array $transformations = []): string
{
    $cloudName = CLOUDINARY_CLOUD_NAME;
    $folder    = CLOUDINARY_FOLDER;
    $fullPublicId = $folder . '/' . $publicId;

    $transform = '';
    if (!empty($transformations)) {
        $parts = [];
        foreach ($transformations as $k => $v) {
            $parts[] = $k . '_' . $v;
        }
        $transform = implode(',', $parts) . '/';
    }

    return "https://res.cloudinary.com/{$cloudName}/image/upload/{$transform}v1/{$fullPublicId}";
}

/**
 * Supprime une image de Cloudinary.
 *
 * @param string $publicId Identifiant public Cloudinary (complet, dossier inclus)
 * @return bool
 */
function cloudinary_destroy(string $publicId): bool
{
    $cloudName = trim(CLOUDINARY_CLOUD_NAME);

    $signed = [
        'public_id' => $publicId,
        'timestamp' => time(),
    ];

    $ch = curl_init("https://api.cloudinary.com/v1_1/{$cloudName}/image/destroy");
    curl_setopt_array($ch, [
        CURLOPT_POST           => true,
        CURLOPT_POSTFIELDS     => $signed + [
            'api_key'   => trim(CLOUDINARY_API_KEY),
            'signature' => cloudinary_sign($signed),
        ],
        CURLOPT_RETURNTRANSFER => true,
        CURLOPT_TIMEOUT        => 30,
    ]);

    $response = curl_exec($ch);
    curl_close($ch);

    $data = json_decode((string) $response, true);
    return isset($data['result']) && $data['result'] === 'ok';
}