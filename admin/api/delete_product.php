<?php
require_once __DIR__ . '/../includes/auth.php';
header('Content-Type: application/json');

if ($_SERVER['REQUEST_METHOD'] !== 'POST' || !csrf_verify($_POST['csrf_token'] ?? null)) {
    echo json_encode(['ok' => false, 'error' => 'Requête invalide']);
    exit;
}

$productId = (int) ($_POST['product_id'] ?? 0);
if (!$productId) {
    echo json_encode(['ok' => false, 'error' => 'ID produit requis']);
    exit;
}

$pdo = db();

try {
    $pdo->beginTransaction();

    // Vérifier que le produit existe
    $stmt = $pdo->prepare('SELECT id, name, slug FROM products WHERE id = :id');
    $stmt->execute(['id' => $productId]);
    $product = $stmt->fetch();

    if (!$product) {
        echo json_encode(['ok' => false, 'error' => 'Produit introuvable']);
        exit;
    }

    // Supprimer les images physiques associées
    $imagesStmt = $pdo->prepare('SELECT id, path FROM product_images WHERE product_id = :pid');
    $imagesStmt->execute(['pid' => $productId]);
    $images = $imagesStmt->fetchAll();
    foreach ($images as $img) {
        $path = __DIR__ . '/../../' . $img['path'];
        if (is_file($path)) {
            @unlink($path);
        }
    }

    // Supprimer le produit (les tables liées product_sizes, product_images,
    // product_categories sont supprimées en cascade via les foreign keys).
    // Les order_items conservent leur historique (product_id mis à NULL via ON DELETE SET NULL).
    $pdo->prepare('DELETE FROM products WHERE id = :id')->execute(['id' => $productId]);

    $pdo->commit();

    // Invalider le cache des produits pour que la boutique affiche immédiatement la suppression
    $cacheDir = __DIR__ . '/../../cache';
    foreach (glob($cacheDir . '/zm_products_*.php') as $file) {
        @unlink($file);
    }

    error_log('[ZEROH MOVA][ADMIN] Produit supprimé : ' . $product['name'] . ' (' . $product['slug'] . ')');

    echo json_encode(['ok' => true, 'message' => 'Produit supprimé avec succès']);
} catch (Throwable $e) {
    $pdo->rollBack();
    error_log('[ZEROH MOVA][ADMIN] Erreur suppression produit : ' . $e->getMessage());
    echo json_encode(['ok' => false, 'error' => 'Erreur lors de la suppression du produit']);
}