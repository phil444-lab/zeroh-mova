<?php
require_once __DIR__ . '/includes/auth.php';
require_once __DIR__ . '/../includes/cloudinary.php';
$active_nav = 'products';

$id = isset($_GET['id']) ? (int) $_GET['id'] : 0;
$product = $id ? get_product_by_id($id) : null;
if ($id && !$product) {
    redirect(BASE_URL . '/admin/products.php');
}

$titre_page = ($product ? 'Modifier' : 'Nouveau produit') . ' — Admin';
$sizeList = ['XS', 'S', 'M', 'L', 'XL'];
$sizeStocks = [];
$customSizes = null;
$effectiveSizes = null;
if ($product) {
    foreach (get_product_sizes($product['id']) as $s) {
        $sizeStocks[$s['size']] = (int) $s['stock'];
    }
    // Détecter si le produit utilise des tailles personnalisées (hors XS/S/M/L/XL)
    $dbSizes = array_column(get_product_sizes($product['id']), 'size');
    $standardSizes = ['XS', 'S', 'M', 'L', 'XL'];
    if ($dbSizes && array_diff($dbSizes, $standardSizes)) {
        $customSizes = $dbSizes;
        $effectiveSizes = $dbSizes;
    } elseif (empty($dbSizes)) {
        $customSizes = $sizeList;
        $effectiveSizes = $sizeList;
    } else {
        $effectiveSizes = $sizeList;
    }
} else {
    $effectiveSizes = $sizeList;
}
$images = $product ? get_product_images($product['id']) : [];
$allCategories = db()->query('SELECT id, name FROM categories ORDER BY sort_order ASC, name ASC')->fetchAll();
$productCatIds = $product ? get_product_category_ids($product['id']) : [];
$error = null;

if ($_SERVER['REQUEST_METHOD'] === 'POST' && csrf_verify($_POST['csrf_token'] ?? null)) {
    $name = trim($_POST['name'] ?? '');
    $description = trim($_POST['description'] ?? '');
    $price = (float) str_replace(',', '.', $_POST['price'] ?? '0');
    $costPrice = (float) str_replace(',', '.', $_POST['cost_price'] ?? '0');
    // Poids OBLIGATOIRE (kg) : plus de repli silencieux sur une valeur par
    // défaut — la fiche produit est refusée si le poids n'est pas renseigné.
    $weightInput = trim(is_string($_POST['weight_kg'] ?? null) ? $_POST['weight_kg'] : '');
    $weightKg = $weightInput === '' ? 0.0 : round((float) str_replace(',', '.', $weightInput), 3);
    $active = isset($_POST['active']) ? 1 : 0;

    if (!$name || $price <= 0) {
        $error = "Merci de renseigner un nom et un prix valide.";
    } elseif ($weightKg <= 0 || $weightKg > 999.999) {
        $error = "Merci de renseigner un poids valide en kg (supérieur à 0) — repères : collier 0,10 · bonnet 0,20 · habit 0,28.";
    } else {
        $pdo = db();
        $baseSlug = slugify($name);
        $slug = $baseSlug;
        $suffix = 1;
        while (true) {
            $check = $pdo->prepare('SELECT id FROM products WHERE slug = :slug AND id != :id');
            $check->execute(['slug' => $slug, 'id' => $product['id'] ?? 0]);
            if (!$check->fetch()) break;
            $suffix++;
            $slug = $baseSlug . '-' . $suffix;
        }

        if ($product) {
            $stmt = $pdo->prepare('UPDATE products SET name=:name, slug=:slug, description=:description, price=:price, cost_price=:cost_price, weight_kg=:weight_kg, active=:active WHERE id=:id');
            $stmt->execute(['name' => $name, 'slug' => $slug, 'description' => $description, 'price' => $price, 'cost_price' => $costPrice, 'weight_kg' => $weightKg, 'active' => $active, 'id' => $product['id']]);
            $productId = $product['id'];
        } else {
            $stmt = $pdo->prepare('INSERT INTO products (name, slug, description, price, cost_price, weight_kg, active) VALUES (:name, :slug, :description, :price, :cost_price, :weight_kg, :active)');
            $stmt->execute(['name' => $name, 'slug' => $slug, 'description' => $description, 'price' => $price, 'cost_price' => $costPrice, 'weight_kg' => $weightKg, 'active' => $active]);
            $productId = (int) $pdo->lastInsertId();
        }

        // Tailles / stock — utilise les tailles personnalisées si définies
        $effectiveSizesPost = !empty($_POST['custom_sizes'])
            ? array_filter(array_map('trim', explode(',', $_POST['custom_sizes'])))
            : ($effectiveSizes ?? $sizeList);
        // Supprime les anciennes tailles puis réinsère (pour supporter le changement de liste de tailles)
        $pdo->prepare('DELETE FROM product_sizes WHERE product_id = :pid')->execute(['pid' => $productId]);
        $sizeStmt = $pdo->prepare('INSERT INTO product_sizes (product_id, size, stock) VALUES (:pid, :size, :stock)');
        foreach ($effectiveSizesPost as $size) {
            $stock = max(0, (int) ($_POST['stock'][$size] ?? 0));
            $sizeStmt->execute(['pid' => $productId, 'size' => $size, 'stock' => $stock]);
        }
        // Mettre à jour $effectiveSizes pour l'affichage après soumission (en cas d'erreur de validation)
        $effectiveSizes = $effectiveSizesPost;

        // Catégories (plusieurs-à-plusieurs : remplacement atomique)
        set_product_categories($productId, $_POST['categories'] ?? []);

        // Suppression d'images existantes
        if (!empty($_POST['delete_images']) && is_array($_POST['delete_images'])) {
            foreach ($_POST['delete_images'] as $imgId) {
                $imgId = (int) $imgId;
                $imgStmt = $pdo->prepare('SELECT * FROM product_images WHERE id = :id AND product_id = :pid');
                $imgStmt->execute(['id' => $imgId, 'pid' => $productId]);
                if ($img = $imgStmt->fetch()) {
                    // Si l'image est sur Cloudinary, la supprimer du stockage en ligne
                    if (str_starts_with($img['path'], 'https://res.cloudinary.com/')) {
                        $urlPath = parse_url($img['path'], PHP_URL_PATH);
                        // Ex: /zo80qty4/image/upload/v1795880269/zeroh-mova/products/file.jpg
                        $parts = explode('/', trim($urlPath, '/'));
                        $uploadIdx = array_search('upload', $parts);
                        if ($uploadIdx !== false) {
                            $afterUpload = array_slice($parts, $uploadIdx + 1);
                            // Retirer la version optionnelle (v1795880269)
                            if (!empty($afterUpload) && preg_match('/^v\d+$/', $afterUpload[0])) {
                                array_shift($afterUpload);
                            }
                            $publicId = preg_replace('/\.[a-zA-Z0-9]+$/', '', implode('/', $afterUpload));
                            cloudinary_destroy($publicId);
                        }
                    } else {
                        // Chemin local : suppression du fichier sur le disque
                        $localPath = __DIR__ . '/../' . $img['path'];
                        if (is_file($localPath)) { @unlink($localPath); }
                    }
                    $pdo->prepare('DELETE FROM product_images WHERE id = :id')->execute(['id' => $imgId]);
                }
            }
        }

        // Nouvelles images — upload sur Cloudinary
        if (!empty($_FILES['images']['name'][0])) {
            $allowedMimes = ['image/jpeg' => 'jpeg', 'image/png' => 'png', 'image/webp' => 'webp', 'image/svg+xml' => 'svg'];
            $maxOrder = (int) $pdo->query('SELECT COALESCE(MAX(sort_order),-1) FROM product_images WHERE product_id = ' . (int) $productId)->fetchColumn();
            foreach ($_FILES['images']['tmp_name'] as $i => $tmpName) {
                if (!is_uploaded_file($tmpName)) continue;
                $mime = mime_content_type($tmpName);
                if (!isset($allowedMimes[$mime])) continue;
                if ($_FILES['images']['size'][$i] > 10 * 1024 * 1024) continue;
                $maxOrder++;
                $publicId = $slug . '-' . uniqid();
                $upload = cloudinary_upload($tmpName, [
                    'folder'     => CLOUDINARY_FOLDER . '/products',
                    'public_id'  => $publicId,
                ]);
                if ($upload === null) {
                    error_log('[ZEROH MOVA][Cloudinary] Échec upload image produit #' . (int) $productId);
                    continue;
                }
                $pdo->prepare('INSERT INTO product_images (product_id, path, sort_order) VALUES (:pid, :path, :sort)')
                    ->execute(['pid' => $productId, 'path' => $upload['secure_url'], 'sort' => $maxOrder]);
            }
        }

        // Invalider le cache des produits pour que la boutique affiche immédiatement les changements
        $cacheDir = __DIR__ . '/../cache';
        foreach (glob($cacheDir . '/zm_products_*.php') as $file) {
            @unlink($file);
        }

        redirect(BASE_URL . '/admin/product_form.php?id=' . $productId . '&saved=1');
    }
}

// Champ Poids (obligatoire) : on réaffiche la saisie refusée au lieu de la
// perdre ; un produit existant conserve son poids tant que l'enregistrement
// échoue, un nouveau produit part du repère « habit » (0,28 kg).
$weightValue = (string) ($product['weight_kg'] ?? PRODUCT_DEFAULT_WEIGHT_KG);
if ($error !== null && isset($_POST['weight_kg']) && is_string($_POST['weight_kg'])) {
    $weightValue = $_POST['weight_kg'];
}

require __DIR__ . '/includes/layout-header.php';
?>

<h1 class="h3 mb-4"><?= $product ? 'Modifier ' . e($product['name']) : 'Nouveau produit' ?></h1>

<?php if (!empty($_GET['saved'])): $toasts[] = ['message' => 'Produit enregistré.', 'variant' => 'success']; endif; ?>
<?php if ($error): $toasts[] = ['message' => e($error), 'variant' => 'danger', 'delay' => 6000]; endif; ?>

<form method="post" enctype="multipart/form-data" class="panel" style="max-width:720px;">
  <?= csrf_field() ?>

  <label class="form-label">Nom</label>
  <input type="text" name="name" class="form-control mb-3" required value="<?= e($product['name'] ?? $_POST['name'] ?? '') ?>">

  <label class="form-label">Description</label>
  <textarea name="description" class="form-control mb-3" rows="4"><?= e($product['description'] ?? $_POST['description'] ?? '') ?></textarea>

  <label class="form-label">Catégories <span class="text-secondary">(plusieurs choix possibles)</span></label>
  <?php if ($allCategories): ?>
    <div class="d-flex flex-wrap gap-3 mb-4">
      <?php foreach ($allCategories as $cat): ?>
        <div class="form-check">
          <input class="form-check-input" type="checkbox" name="categories[]" value="<?= (int) $cat['id'] ?>"
                 id="cat<?= (int) $cat['id'] ?>" <?= in_array((int) $cat['id'], $productCatIds, true) ? 'checked' : '' ?>>
          <label class="form-check-label" for="cat<?= (int) $cat['id'] ?>"><?= e($cat['name']) ?></label>
        </div>
      <?php endforeach; ?>
    </div>
  <?php else: ?>
    <p class="text-secondary small mb-4">Aucune catégorie — <a href="<?= BASE_URL ?>/admin/categories.php" style="color:var(--zm-orange);">en créer une</a>.</p>
  <?php endif; ?>

  <div class="row g-3 mb-3">
    <div class="col-md-3">
      <label class="form-label">Prix de vente (€)</label>
      <input type="text" name="price" class="form-control" required value="<?= e((string) ($product['price'] ?? '')) ?>">
    </div>
    <div class="col-md-3">
      <label class="form-label">Coût de revient (€)</label>
      <input type="text" name="cost_price" class="form-control" value="<?= e((string) ($product['cost_price'] ?? '0')) ?>">
    </div>
    <div class="col-md-3">
      <label class="form-label">Poids (kg) <span class="text-danger">*</span></label>
      <input type="number" name="weight_kg" class="form-control" step="0.001" min="0.001" required
             value="<?= e($weightValue) ?>">
      <div class="form-text">Obligatoire — collier 0,10 · bonnet 0,20 · habit 0,28. Utilisé pour l'emballage et les frais de livraison.</div>
    </div>
    <div class="col-md-3">
      <label class="form-label">Statut</label>
      <div class="form-check form-switch mt-2">
        <input class="form-check-input" type="checkbox" name="active" id="activeSwitch" <?= ($product['active'] ?? 1) ? 'checked' : '' ?>>
        <label class="form-check-label" for="activeSwitch">Visible sur la boutique</label>
      </div>
    </div>
  </div>

  <label class="form-label">Tailles personnalisées <span class="text-secondary">(laisse vide pour XS/S/M/L/XL — pour les bonnets Mova Cap ex: TU ou Unique)</span></label>
  <input type="text" name="custom_sizes" class="form-control mb-3" value="<?= e(implode(',', $customSizes ?? [])) ?>" placeholder="TU, Unique...">

  <label class="form-label">Stock par taille</label>
  <div class="row g-2 mb-4">
    <?php foreach ($effectiveSizes ?? $sizeList as $size): ?>
      <div class="col">
        <label class="form-label text-center d-block"><?= $size ?></label>
        <input type="number" name="stock[<?= $size ?>]" class="form-control text-center" min="0" value="<?= (int) ($sizeStocks[$size] ?? 10) ?>">
      </div>
    <?php endforeach; ?>
  </div>

  <?php if (!empty($images)): ?>
    <label class="form-label">Images actuelles</label>
    <div class="d-flex gap-3 flex-wrap mb-4">
      <?php foreach ($images as $img): ?>
        <div class="text-center">
          <img src="<?= e(image_url($img['path'])) ?>" style="width:90px; height:90px; object-fit:cover; border-radius:6px;">
          <div class="form-check mt-1 d-flex align-items-center justify-content-center gap-1">
            <input class="form-check-input mt-0" type="checkbox" name="delete_images[]" value="<?= (int) $img['id'] ?>" id="delimg<?= (int) $img['id'] ?>">
            <label class="form-check-label small" for="delimg<?= (int) $img['id'] ?>">Supprimer</label>
          </div>
        </div>
      <?php endforeach; ?>
    </div>
  <?php endif; ?>

  <label class="form-label">Ajouter des images</label>
  <input type="file" name="images[]" class="form-control mb-4" accept="image/jpeg,image/png,image/webp,image/svg+xml" multiple>

  <button type="submit" class="btn btn-brand">Enregistrer</button>
</form>

<?php require __DIR__ . '/includes/layout-footer.php'; ?>
