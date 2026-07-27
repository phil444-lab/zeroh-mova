<?php
require_once __DIR__ . '/includes/auth.php';
$active_nav = 'products';

$id = isset($_GET['id']) ? (int) $_GET['id'] : 0;
$product = $id ? get_product_by_id($id) : null;
if ($id && !$product) {
    redirect(BASE_URL . '/admin/products.php');
}

$titre_page = ($product ? 'Modifier' : 'Nouveau produit') . ' — Admin';
$sizeList = ['XS', 'S', 'M', 'L', 'XL'];
$sizeStocks = [];
if ($product) {
    foreach (get_product_sizes($product['id']) as $s) {
        $sizeStocks[$s['size']] = (int) $s['stock'];
    }
}
$images = $product ? get_product_images($product['id']) : [];
$error = null;

if ($_SERVER['REQUEST_METHOD'] === 'POST' && csrf_verify($_POST['csrf_token'] ?? null)) {
    $name = trim($_POST['name'] ?? '');
    $description = trim($_POST['description'] ?? '');
    $price = (float) str_replace(',', '.', $_POST['price'] ?? '0');
    $active = isset($_POST['active']) ? 1 : 0;

    if (!$name || $price <= 0) {
        $error = "Merci de renseigner un nom et un prix valide.";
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
            $stmt = $pdo->prepare('UPDATE products SET name=:name, slug=:slug, description=:description, price=:price, active=:active WHERE id=:id');
            $stmt->execute(['name' => $name, 'slug' => $slug, 'description' => $description, 'price' => $price, 'active' => $active, 'id' => $product['id']]);
            $productId = $product['id'];
        } else {
            $stmt = $pdo->prepare('INSERT INTO products (name, slug, description, price, active) VALUES (:name, :slug, :description, :price, :active)');
            $stmt->execute(['name' => $name, 'slug' => $slug, 'description' => $description, 'price' => $price, 'active' => $active]);
            $productId = (int) $pdo->lastInsertId();
        }

        // Tailles / stock
        $sizeStmt = $pdo->prepare('INSERT INTO product_sizes (product_id, size, stock) VALUES (:pid, :size, :stock)
            ON DUPLICATE KEY UPDATE stock = :stock2');
        foreach ($sizeList as $size) {
            $stock = max(0, (int) ($_POST['stock'][$size] ?? 0));
            $sizeStmt->execute(['pid' => $productId, 'size' => $size, 'stock' => $stock, 'stock2' => $stock]);
        }

        // Suppression d'images existantes
        if (!empty($_POST['delete_images']) && is_array($_POST['delete_images'])) {
            foreach ($_POST['delete_images'] as $imgId) {
                $imgId = (int) $imgId;
                $imgStmt = $pdo->prepare('SELECT * FROM product_images WHERE id = :id AND product_id = :pid');
                $imgStmt->execute(['id' => $imgId, 'pid' => $productId]);
                if ($img = $imgStmt->fetch()) {
                    $path = __DIR__ . '/../' . $img['path'];
                    if (is_file($path)) { @unlink($path); }
                    $pdo->prepare('DELETE FROM product_images WHERE id = :id')->execute(['id' => $imgId]);
                }
            }
        }

        // Nouvelles images
        if (!empty($_FILES['images']['name'][0])) {
            $allowedMimes = ['image/jpeg' => 'jpeg', 'image/png' => 'png', 'image/webp' => 'webp'];
            $maxOrder = (int) $pdo->query('SELECT COALESCE(MAX(sort_order),-1) FROM product_images WHERE product_id = ' . (int) $productId)->fetchColumn();
            $uploadDir = __DIR__ . '/../assets/images/products/';
            foreach ($_FILES['images']['tmp_name'] as $i => $tmpName) {
                if (!is_uploaded_file($tmpName)) continue;
                $mime = mime_content_type($tmpName);
                if (!isset($allowedMimes[$mime])) continue;
                if ($_FILES['images']['size'][$i] > 3 * 1024 * 1024) continue;
                $maxOrder++;
                $filename = $slug . '-' . uniqid() . '.' . $allowedMimes[$mime];
                move_uploaded_file($tmpName, $uploadDir . $filename);
                $relPath = 'assets/images/products/' . $filename;
                $pdo->prepare('INSERT INTO product_images (product_id, path, sort_order) VALUES (:pid, :path, :sort)')
                    ->execute(['pid' => $productId, 'path' => $relPath, 'sort' => $maxOrder]);
            }
        }

        redirect(BASE_URL . '/admin/product_form.php?id=' . $productId . '&saved=1');
    }
}

require __DIR__ . '/includes/layout-header.php';
?>

<h1><?= $product ? 'Modifier ' . e($product['name']) : 'Nouveau produit' ?></h1>

<?php if (!empty($_GET['saved'])): ?>
  <div class="alert alert-success">Produit enregistré.</div>
<?php endif; ?>
<?php if ($error): ?>
  <div class="alert alert-error"><?= e($error) ?></div>
<?php endif; ?>

<form method="post" enctype="multipart/form-data" class="card" style="max-width:700px;">
  <?= csrf_field() ?>

  <label>Nom</label>
  <input type="text" name="name" required value="<?= e($product['name'] ?? $_POST['name'] ?? '') ?>">

  <label>Description</label>
  <textarea name="description" rows="4"><?= e($product['description'] ?? $_POST['description'] ?? '') ?></textarea>

  <div class="form-row">
    <div>
      <label>Prix (€)</label>
      <input type="text" name="price" required value="<?= e((string) ($product['price'] ?? '')) ?>">
    </div>
    <div>
      <label>Statut</label>
      <label style="font-weight:normal; text-transform:none; display:flex; align-items:center; gap:8px; margin-top:12px;">
        <input type="checkbox" name="active" style="width:auto; margin:0;" <?= ($product['active'] ?? 1) ? 'checked' : '' ?>>
        Visible sur la boutique
      </label>
    </div>
  </div>

  <label>Stock par taille</label>
  <div class="form-row" style="margin-bottom:18px;">
    <?php foreach ($sizeList as $size): ?>
      <div>
        <label style="font-weight:normal; text-transform:none;"><?= $size ?></label>
        <input type="number" name="stock[<?= $size ?>]" min="0" value="<?= (int) ($sizeStocks[$size] ?? 10) ?>" style="margin-bottom:0;">
      </div>
    <?php endforeach; ?>
  </div>

  <?php if (!empty($images)): ?>
    <label>Images actuelles</label>
    <div style="display:flex; gap:12px; flex-wrap:wrap; margin-bottom:20px;">
      <?php foreach ($images as $img): ?>
        <div style="text-align:center;">
          <img src="<?= BASE_URL . '/' . e($img['path']) ?>" style="width:90px; height:90px; object-fit:cover; border-radius:4px;">
          <label style="font-weight:normal; text-transform:none; font-size:0.7rem; display:flex; align-items:center; gap:4px; justify-content:center; margin-top:4px;">
            <input type="checkbox" name="delete_images[]" value="<?= (int) $img['id'] ?>" style="width:auto;"> Supprimer
          </label>
        </div>
      <?php endforeach; ?>
    </div>
  <?php endif; ?>

  <label>Ajouter des images</label>
  <input type="file" name="images[]" accept="image/jpeg,image/png,image/webp" multiple style="margin-bottom:20px;">

  <button type="submit" class="btn btn-block">Enregistrer</button>
</form>

<?php require __DIR__ . '/includes/layout-footer.php'; ?>
