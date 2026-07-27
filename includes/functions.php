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

function set_setting(string $cle, string $valeur): void
{
    $stmt = db()->prepare('INSERT INTO settings (setting_key, setting_value) VALUES (:cle, :valeur)
        ON DUPLICATE KEY UPDATE setting_value = :valeur2');
    $stmt->execute(['cle' => $cle, 'valeur' => $valeur, 'valeur2' => $valeur]);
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

function libelle_statut_achat(string $statut): string
{
    return match ($statut) {
        'ordered' => 'Commandé',
        'received' => 'Reçu',
        'cancelled' => 'Annulé',
        default => $statut,
    };
}

function libelle_type_partenaire(string $type): string
{
    return match ($type) {
        'influenceur' => 'Influenceur',
        'revendeur' => 'Revendeur',
        'collab' => 'Collaboration',
        'autre' => 'Autre',
        default => $type,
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

// ---------------------------------------------------------------------
// Codes promo
// ---------------------------------------------------------------------

/**
 * Vérifie un code promo et retourne ['ok'=>bool, 'error'=>?string, 'coupon'=>?array].
 */
function validate_coupon(string $code): array
{
    $code = strtoupper(trim($code));
    if ($code === '') {
        return ['ok' => false, 'error' => 'Merci de saisir un code.'];
    }
    $stmt = db()->prepare('SELECT * FROM coupons WHERE code = :code');
    $stmt->execute(['code' => $code]);
    $coupon = $stmt->fetch();

    if (!$coupon || !$coupon['active']) {
        return ['ok' => false, 'error' => 'Code promo invalide.'];
    }
    if ($coupon['expires_at'] && strtotime($coupon['expires_at']) < strtotime('today')) {
        return ['ok' => false, 'error' => 'Ce code promo a expiré.'];
    }
    if ($coupon['usage_limit'] !== null && (int) $coupon['used_count'] >= (int) $coupon['usage_limit']) {
        return ['ok' => false, 'error' => 'Ce code promo a atteint sa limite d\'utilisation.'];
    }

    return ['ok' => true, 'coupon' => $coupon];
}

/**
 * Marque une commande comme payée et incrémente l'usage du code promo associé (une seule fois).
 */
function mark_order_paid(int $orderId): void
{
    $pdo = db();
    $stmt = $pdo->prepare('SELECT coupon_code, payment_status FROM orders WHERE id = :id');
    $stmt->execute(['id' => $orderId]);
    $order = $stmt->fetch();
    if (!$order || $order['payment_status'] === 'paid') {
        return;
    }

    $pdo->prepare('UPDATE orders SET status = "paid", payment_status = "paid" WHERE id = :id')->execute(['id' => $orderId]);

    if (!empty($order['coupon_code'])) {
        $pdo->prepare('UPDATE coupons SET used_count = used_count + 1 WHERE code = :code')->execute(['code' => $order['coupon_code']]);
    }

    $itemsStmt = $pdo->prepare('SELECT product_id, size, quantity FROM order_items WHERE order_id = :id');
    $itemsStmt->execute(['id' => $orderId]);
    $decrementStmt = $pdo->prepare('UPDATE product_sizes SET stock = GREATEST(0, stock - :qty) WHERE product_id = :pid AND size = :size');
    foreach ($itemsStmt->fetchAll() as $item) {
        if ($item['product_id'] === null) {
            continue;
        }
        $decrementStmt->execute(['qty' => $item['quantity'], 'pid' => $item['product_id'], 'size' => $item['size']]);
    }
}

function cart_discount(float $subtotal): float
{
    if (empty($_SESSION['coupon'])) {
        return 0.0;
    }
    $coupon = $_SESSION['coupon'];
    if ($coupon['type'] === 'percent') {
        $discount = $subtotal * ((float) $coupon['value'] / 100);
    } else {
        $discount = (float) $coupon['value'];
    }
    return min($discount, $subtotal);
}

// ---------------------------------------------------------------------
// Stock bas
// ---------------------------------------------------------------------

function get_low_stock_items(): array
{
    $threshold = (int) get_setting('low_stock_threshold', '3');
    $stmt = db()->prepare('SELECT ps.*, p.name AS product_name FROM product_sizes ps
        JOIN products p ON p.id = ps.product_id
        WHERE p.active = 1 AND ps.stock <= :threshold
        ORDER BY ps.stock ASC');
    $stmt->execute(['threshold' => $threshold]);
    return $stmt->fetchAll();
}

function count_low_stock_items(): int
{
    return count(get_low_stock_items());
}

// ---------------------------------------------------------------------
// KPI / Analytics
// ---------------------------------------------------------------------

function kpi_revenue_by_day(int $days = 30): array
{
    $stmt = db()->prepare("SELECT DATE(created_at) AS d, COALESCE(SUM(total),0) AS revenue
        FROM orders
        WHERE payment_status = 'paid' AND created_at >= DATE_SUB(CURDATE(), INTERVAL :days DAY)
        GROUP BY DATE(created_at)
        ORDER BY d ASC");
    $stmt->execute(['days' => $days]);
    $rows = $stmt->fetchAll();
    $map = [];
    foreach ($rows as $row) {
        $map[$row['d']] = (float) $row['revenue'];
    }

    $labels = [];
    $values = [];
    for ($i = $days - 1; $i >= 0; $i--) {
        $date = date('Y-m-d', strtotime("-$i days"));
        $labels[] = date('d/m', strtotime($date));
        $values[] = $map[$date] ?? 0.0;
    }

    return ['labels' => $labels, 'values' => $values];
}

function kpi_orders_by_status(): array
{
    $stmt = db()->query("SELECT status, COUNT(*) AS c FROM orders GROUP BY status");
    $rows = $stmt->fetchAll();
    $result = [];
    foreach ($rows as $row) {
        $result[$row['status']] = (int) $row['c'];
    }
    return $result;
}

function kpi_top_products(int $limit = 5): array
{
    $stmt = db()->prepare("SELECT oi.product_name, SUM(oi.quantity) AS qty, SUM(oi.subtotal) AS revenue
        FROM order_items oi
        JOIN orders o ON o.id = oi.order_id
        WHERE o.payment_status = 'paid'
        GROUP BY oi.product_name
        ORDER BY qty DESC
        LIMIT :limit");
    $stmt->bindValue(':limit', $limit, PDO::PARAM_INT);
    $stmt->execute();
    return $stmt->fetchAll();
}

function kpi_totals(): array
{
    $pdo = db();
    $revenue = (float) $pdo->query("SELECT COALESCE(SUM(total),0) FROM orders WHERE payment_status='paid'")->fetchColumn();
    $ordersCount = (int) $pdo->query("SELECT COUNT(*) FROM orders WHERE payment_status='paid'")->fetchColumn();
    $customersCount = (int) $pdo->query("SELECT COUNT(*) FROM customers")->fetchColumn();
    $avgBasket = $ordersCount > 0 ? $revenue / $ordersCount : 0.0;

    $cogs = (float) $pdo->query("SELECT COALESCE(SUM(oi.quantity * p.cost_price),0)
        FROM order_items oi
        JOIN orders o ON o.id = oi.order_id
        LEFT JOIN products p ON p.id = oi.product_id
        WHERE o.payment_status = 'paid'")->fetchColumn();

    $expensesTotal = (float) $pdo->query("SELECT COALESCE(SUM(amount),0) FROM expenses")->fetchColumn();
    $purchaseCosts = (float) $pdo->query("SELECT COALESCE(SUM(cost),0) FROM purchase_orders WHERE status != 'cancelled'")->fetchColumn();

    $netProfit = $revenue - $cogs - $expensesTotal - $purchaseCosts;

    return [
        'revenue' => $revenue,
        'orders_count' => $ordersCount,
        'customers_count' => $customersCount,
        'avg_basket' => $avgBasket,
        'cogs' => $cogs,
        'expenses_total' => $expensesTotal,
        'purchase_costs' => $purchaseCosts,
        'net_profit' => $netProfit,
    ];
}

// ---------------------------------------------------------------------
// Export CSV
// ---------------------------------------------------------------------

function export_csv(string $filename, array $headers, array $rows): never
{
    header('Content-Type: text/csv; charset=utf-8');
    header('Content-Disposition: attachment; filename="' . $filename . '"');
    $out = fopen('php://output', 'w');
    fputs($out, "\xEF\xBB\xBF"); // BOM pour Excel
    fputcsv($out, $headers, ';');
    foreach ($rows as $row) {
        fputcsv($out, $row, ';');
    }
    fclose($out);
    exit;
}
