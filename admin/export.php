<?php
require_once __DIR__ . '/includes/auth.php';
require_once __DIR__ . '/../includes/paiement.php';

$type = $_GET['type'] ?? '';
$pdo = db();

switch ($type) {
    case 'orders':
        $rows = $pdo->query('SELECT * FROM orders ORDER BY created_at DESC')->fetchAll();
        $out = [];
        foreach ($rows as $o) {
            $out[] = [
                $o['order_number'], $o['full_name'], $o['email'], $o['phone'],
                $o['address'], $o['postal_code'], $o['city'], $o['country'],
                libelle_statut($o['status']), $o['payment_status'],
                zm_payment_method_label($o['payment_method'] ?? null),
                $o['coupon_code'], $o['subtotal'], $o['discount_amount'], $o['shipping_fee'], $o['total'],
                $o['created_at'],
            ];
        }
        export_csv('commandes_' . date('Y-m-d') . '.csv',
            ['Numéro', 'Client', 'Email', 'Téléphone', 'Adresse', 'Code postal', 'Ville', 'Pays', 'Statut', 'Paiement', 'Mode de paiement choisi', 'Code promo', 'Sous-total', 'Remise', 'Livraison', 'Total', 'Date'],
            $out
        );
        break;

    case 'customers':
        $rows = $pdo->query("SELECT c.*,
            (SELECT COUNT(*) FROM orders o WHERE o.customer_id = c.id AND o.payment_status='paid') AS orders_count,
            (SELECT COALESCE(SUM(o.total),0) FROM orders o WHERE o.customer_id = c.id AND o.payment_status='paid') AS total_spent
            FROM customers c ORDER BY c.created_at DESC")->fetchAll();
        $out = [];
        foreach ($rows as $c) {
            $out[] = [$c['name'], $c['email'], $c['phone'], $c['orders_count'], $c['total_spent'], $c['created_at']];
        }
        export_csv('clients_' . date('Y-m-d') . '.csv',
            ['Nom', 'Email', 'Téléphone', 'Commandes payées', 'Total dépensé', 'Inscrit le'],
            $out
        );
        break;

    case 'products':
        $rows = $pdo->query('SELECT * FROM products ORDER BY name ASC')->fetchAll();
        $out = [];
        foreach ($rows as $p) {
            $sizes = get_product_sizes($p['id']);
            $stockStr = implode(' / ', array_map(fn($s) => $s['size'] . ':' . $s['stock'], $sizes));
            $out[] = [$p['name'], $p['price'], $p['cost_price'], $p['weight_kg'], $p['active'] ? 'Actif' : 'Masqué', $stockStr];
        }
        export_csv('produits_' . date('Y-m-d') . '.csv',
            ['Nom', 'Prix', 'Coût', 'Poids (kg)', 'Statut', 'Stock par taille'],
            $out
        );
        break;

    default:
        redirect(BASE_URL . '/admin/index.php');
}
