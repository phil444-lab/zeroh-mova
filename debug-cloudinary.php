<?php
require __DIR__ . '/includes/config.php';
require __DIR__ . '/includes/cloudinary.php';
require __DIR__ . '/includes/db.php';

echo "CLOUDINARY_CLOUD_NAME: " . CLOUDINARY_CLOUD_NAME . "\n";
echo "CLOUDINARY_API_KEY: " . CLOUDINARY_API_KEY . "\n";
echo "CLOUDINARY_API_SECRET: " . CLOUDINARY_API_SECRET . "\n";
echo "CLOUDINARY_FOLDER: " . CLOUDINARY_FOLDER . "\n";

// Test de calcul de signature manuel
$folder = CLOUDINARY_FOLDER . '/products';
$publicId = 'test-signature';
$timestamp = time();
$paramsToSign = [
    'folder'       => $folder,
    'resource_type'=> 'image',
    'timestamp'    => $timestamp,
    'public_id'    => $publicId,
];
ksort($paramsToSign);
$toSign = str_replace('%2F', '/', http_build_query($paramsToSign, '', '&'));
$signature = hash_hmac('sha1', $toSign, CLOUDINARY_API_SECRET);
echo "String to sign: $toSign\n";
echo "Signature: $signature\n";

// Test upload d'un fichier existant
$testFile = __DIR__ . '/assets/images/products/orange-in-black-1.jpeg';
if (file_exists($testFile)) {
    echo "Fichier test trouvé: $testFile\n";
    $result = cloudinary_upload($testFile, [
        'folder'      => CLOUDINARY_FOLDER . '/products',
        'public_id'   => 'test-debug-' . date('Ymd-His'),
        'overwrite'   => true,
    ]);
    if ($result) {
        echo "Upload OK: " . $result['secure_url'] . "\n";
    } else {
        echo "Upload échoué\n";
    }
} else {
    echo "Fichier test introuvable: $testFile\n";
}
