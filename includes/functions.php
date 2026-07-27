<?php
require_once __DIR__ . '/db.php';

// ---------------------------------------------------------------------
// Affichage / formatage
// ---------------------------------------------------------------------

function format_prix(float $montant): string
{
    return number_format($montant, 2, ',', ' ') . ' ' . DEVISE;
}

function e(?string $valeur): string
{
    return htmlspecialchars($valeur ?? '', ENT_QUOTES, 'UTF-8');
}

function slugify(string $texte): string
{
    $texte = iconv('UTF-8', 'ASCII//TRANSLIT//IGNORE', $texte);
    $texte = strtolower($texte);
    $texte = preg_replace('/[^a-z0-9]+/', '-', $texte);
    return trim($texte, '-');
}

function redirect(string $url): never
{
    header('Location: ' . $url);
    exit;
}

// ---------------------------------------------------------------------
// CSRF
// ---------------------------------------------------------------------

function csrf_token(): string
{
    if (empty($_SESSION['csrf_token'])) {
        $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
    }
    return $_SESSION['csrf_token'];
}

function csrf_field(): string
{
    return '<input type="hidden" name="csrf_token" value="' . e(csrf_token()) . '">';
}

function csrf_verify(?string $token): bool
{
    return !empty($token) && !empty($_SESSION['csrf_token']) && hash_equals($_SESSION['csrf_token'], $token);
}

// ---------------------------------------------------------------------
// Paramètres (table settings)
// ---------------------------------------------------------------------

function get_setting(string $cle, string $defaut = ''): string
{
    static $cache = null;
    if ($cache === null) {
        $cache = [];
        foreach (db()->query('SELECT setting_key, setting_value FROM settings') as $row) {
            $cache[$row['setting_key']] = $row['setting_value'];
        }
    }
    return $cache[$cle] ?? $defaut;
}

// ---------------------------------------------------------------------
// Numéro de commande
// ---------------------------------------------------------------------

function generer_numero_commande(): string
{
    $prefixe = get_setting('order_prefix', 'ZM');
    $pdo = db();

    do {
        $numero = sprintf('%s-%s-%04d', $prefixe, date('ymd'), random_int(0, 9999));
        $stmt = $pdo->prepare('SELECT COUNT(*) FROM orders WHERE order_number = :n');
        $stmt->execute(['n' => $numero]);
        $existe = (int) $stmt->fetchColumn() > 0;
    } while ($existe);

    return $numero;
}

// ---------------------------------------------------------------------
// Auth admin
// ---------------------------------------------------------------------

function is_admin_logged_in(): bool
{
    return !empty($_SESSION['admin_id']);
}

function require_admin_login(): void
{
    if (!is_admin_logged_in()) {
        redirect(BASE_URL . '/admin/login.php');
    }
}

// ---------------------------------------------------------------------
// Auth client (optionnel — le paiement invité reste toujours possible)
// ---------------------------------------------------------------------

function is_customer_logged_in(): bool
{
    return !empty($_SESSION['customer_id']);
}

function current_customer(): ?array
{
    if (!is_customer_logged_in()) {
        return null;
    }
    static $customer = null;
    if ($customer === null) {
        $stmt = db()->prepare('SELECT id, email, name, phone FROM customers WHERE id = :id');
        $stmt->execute(['id' => $_SESSION['customer_id']]);
        $customer = $stmt->fetch() ?: null;
    }
    return $customer;
}

// ---------------------------------------------------------------------
// Statuts commande (libellés lisibles)
// ---------------------------------------------------------------------

function libelle_statut(string $statut): string
{
    return match ($statut) {
        'pending_payment' => 'En attente de paiement',
        'paid' => 'Payée',
        'processing' => 'En préparation',
        'shipped' => 'Expédiée',
        'delivered' => 'Livrée',
        'cancelled' => 'Annulée',
        default => $statut,
    };
}

function badge_couleur_statut(string $statut): string
{
    return match ($statut) {
        'pending_payment' => 'badge-amber',
        'paid' => 'badge-blue',
        'processing' => 'badge-purple',
        'shipped' => 'badge-teal',
        'delivered' => 'badge-green',
        'cancelled' => 'badge-red',
        default => 'badge-gray',
    };
}

function statut_ordre(string $statut): int
{
    return match ($statut) {
        'pending_payment' => 0,
        'paid' => 1,
        'processing' => 2,
        'shipped' => 3,
        'delivered' => 4,
        'cancelled' => -1,
        default => 0,
    };
}

// ---------------------------------------------------------------------
// Produits
// ---------------------------------------------------------------------

function get_products(): array
{
    return db()->query('SELECT * FROM products WHERE active = 1 ORDER BY id ASC')->fetchAll();
}

function get_product_by_slug(string $slug): ?array
{
    $stmt = db()->prepare('SELECT * FROM products WHERE slug = :slug AND active = 1');
    $stmt->execute(['slug' => $slug]);
    return $stmt->fetch() ?: null;
}

function get_product_by_id(int $id): ?array
{
    $stmt = db()->prepare('SELECT * FROM products WHERE id = :id');
    $stmt->execute(['id' => $id]);
    return $stmt->fetch() ?: null;
}

function get_product_images(int $productId): array
{
    $stmt = db()->prepare('SELECT * FROM product_images WHERE product_id = :id ORDER BY sort_order ASC');
    $stmt->execute(['id' => $productId]);
    return $stmt->fetchAll();
}

function get_product_sizes(int $productId): array
{
    $stmt = db()->prepare("SELECT * FROM product_sizes WHERE product_id = :id ORDER BY FIELD(size,'XS','S','M','L','XL')");
    $stmt->execute(['id' => $productId]);
    return $stmt->fetchAll();
}

// ---------------------------------------------------------------------
// Panier (session)
// ---------------------------------------------------------------------

function &cart_items(): array
{
    if (!isset($_SESSION['cart']) || !is_array($_SESSION['cart'])) {
        $_SESSION['cart'] = [];
    }
    return $_SESSION['cart'];
}

function cart_add(int $productId, string $size, int $qty = 1): void
{
    $cart = &cart_items();
    $key = $productId . '_' . $size;
    if (isset($cart[$key])) {
        $cart[$key]['qty'] += $qty;
    } else {
        $cart[$key] = ['product_id' => $productId, 'size' => $size, 'qty' => $qty];
    }
}

function cart_update(string $key, int $qty): void
{
    $cart = &cart_items();
    if ($qty <= 0) {
        unset($cart[$key]);
    } elseif (isset($cart[$key])) {
        $cart[$key]['qty'] = $qty;
    }
}

function cart_remove(string $key): void
{
    $cart = &cart_items();
    unset($cart[$key]);
}

function cart_clear(): void
{
    $_SESSION['cart'] = [];
}

function cart_count(): int
{
    $count = 0;
    foreach (cart_items() as $item) {
        $count += $item['qty'];
    }
    return $count;
}

/**
 * Retourne les lignes du panier enrichies des infos produit (nom, prix, image, stock dispo).
 */
function cart_lines(): array
{
    $lines = [];
    foreach (cart_items() as $key => $item) {
        $product = get_product_by_id($item['product_id']);
        if (!$product) {
            continue;
        }
        $images = get_product_images($product['id']);
        $lines[] = [
            'key' => $key,
            'product_id' => $product['id'],
            'name' => $product['name'],
            'size' => $item['size'],
            'qty' => $item['qty'],
            'price' => (float) $product['price'],
            'subtotal' => (float) $product['price'] * $item['qty'],
            'image' => $images[0]['path'] ?? null,
        ];
    }
    return $lines;
}

function cart_subtotal(): float
{
    $total = 0.0;
    foreach (cart_lines() as $line) {
        $total += $line['subtotal'];
    }
    return $total;
}

function shipping_fee_for(float $subtotal): float
{
    $threshold = (float) get_setting('free_shipping_threshold', '150');
    if ($subtotal >= $threshold) {
        return 0.0;
    }
    return (float) get_setting('shipping_fee', '4.90');
}
