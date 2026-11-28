<?php
/**
 * Migration des images produits du stockage local vers Cloudinary.
 *
 * Usage : php migrate-images-to-cloudinary.php
 *
 * Ce script lit toutes les lignes de product_images dont le chemin est encore
 * local (ne commence pas par http), upload chaque fichier sur Cloudinary,
 * puis met à jour la base de données avec l'URL sécurisée.
 *
 * Sous Docker :
 *   docker-compose exec php php migrate-images-to-cloudinary.php
 *   (les variables d'environnement DB_HOST/DB_NAME/DB_USER/DB_PASS du
 *   conteneur sont automatiquement utilisées pour se connecter à la base
 *   du conteneur).
 */

require_once __DIR__ . '/includes/config.php';
require_once __DIR__ . '/includes/cloudinary.php';
require_once __DIR__ . '/includes/db.php';

if (!extension_loaded('curl')) {
    fwrite(STDERR, "L'extension PHP 'curl' est requise pour uploader sur Cloudinary.\n");
    fwrite(STDERR, "Sous Docker, vérifie que le Dockerfile installe ext-curl.\n");
    exit(1);
}

$pdo = db();

// Récupérer toutes les images produits dont le chemin est encore local
$stmt = $pdo->query("SELECT id, product_id, path, sort_order FROM product_images WHERE path NOT LIKE 'http%'");
$images = $stmt->fetchAll();

echo "=== Migration des images vers Cloudinary ===\n";
echo "Trouvé " . count($images) . " image(s) à migrer.\n\n";

$success = 0;
$failed = 0;

foreach ($images as $img) {
    $localPath = realpath(__DIR__ . '/' . $img['path']);

    if (!$localPath || !file_exists($localPath)) {
        echo "❌ Fichier introuvable : {$img['path']}\n";
        $failed++;
        continue;
    }

    // Générer un public_id propre à partir du chemin local
    $pathInfo = pathinfo($img['path']);
    $publicId = str_replace('/', '-', $pathInfo['dirname'] ?? '') . '-' . $pathInfo['filename'];

    $result = cloudinary_upload($localPath, [
        'folder'      => CLOUDINARY_FOLDER . '/products',
        'public_id'   => $publicId,
        'overwrite'   => true,
    ]);

    if ($result === null) {
        echo "❌ Échec upload : {$img['path']}\n";
        $failed++;
        continue;
    }

    // Mettre à jour la BDD avec l'URL Cloudinary
    $updateStmt = $pdo->prepare("UPDATE product_images SET path = :url WHERE id = :id");
    $updateStmt->execute(['url' => $result['secure_url'], 'id' => $img['id']]);

    echo "✅ {$img['path']} → {$result['secure_url']}\n";
    $success++;
}

echo "\n=== Terminé : {$success} succès, {$failed} échecs ===\n";