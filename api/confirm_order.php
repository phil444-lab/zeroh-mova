<?php
/**
 * ZEROH MOVA — Validation définitive de la commande.
 *
 * Appelé depuis le récapitulatif (commande-recap.php) quand le client clique
 * « Valider ma commande ». Effets :
 *   1. Vérifie et verrouille le stock de chaque article (SELECT ... FOR UPDATE) ;
 *   2. Décrémente le stock dès la validation (la commande est réservée) ;
 *   3. la commande passe de 'pending_payment' à 'pending_confirmation' ;
 *   4. le message de commande est composé et enregistré (orders.instagram_message) ;
 *   5. le panier et le coupon sont vidés, la commande devient suivie ;
 *   6. une notification part vers l'admin (email) ;
 *   7. redirection vers commande-validee.php.
 *
 * Idempotent : un double clic ne crée pas de doublon (la garde WHERE exige
 * le statut 'pending_payment'). Si le stock est insuffisant, la transaction
 * est annulée et une erreur est affichée.
 */
require_once __DIR__ . '/../includes/functions.php';
require_once __DIR__ . '/../includes/paiement.php';

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    redirect(BASE_URL . '/panier.php');
}

if (!csrf_verify($_POST['csrf_token'] ?? null)) {
    $_SESSION['recap_error'] = t('commande.recap.err_session');
    redirect(BASE_URL . '/panier.php');
}

$orderNumber = trim($_POST['order'] ?? '');
if ($orderNumber === '') {
    redirect(BASE_URL . '/panier.php');
}

$pdo = db();
$pdo->beginTransaction();
try {
    // Verrouiller la commande pour éviter les validations concurrentes.
    $stmt = $pdo->prepare('SELECT * FROM orders WHERE order_number = :n FOR UPDATE');
    $stmt->execute(['n' => $orderNumber]);
    $order = $stmt->fetch();

    if (!$order) {
        throw new Exception('Commande introuvable.');
    }

    // Autorisation : la commande doit être celle de la session courante, ou
    // appartenir au client connecté.
    $customer = current_customer();
    $ownsOrder = ($_SESSION['recap_order'] ?? null) === $orderNumber
        || ($customer && (int) $order['customer_id'] === (int) $customer['id']);

    if (!$ownsOrder) {
        throw new Exception('Impossible de valider cette commande.');
    }

    // Seules les commandes en attente de validation peuvent être confirmées.
    if ($order['status'] !== 'pending_payment') {
        $pdo->commit();
        redirect(BASE_URL . '/commande-validee.php?order=' . urlencode($orderNumber));
    }

    // Récupérer les articles de la commande.
    $itemsStmt = $pdo->prepare('SELECT product_id, product_name, size, quantity FROM order_items WHERE order_id = :id ORDER BY id');
    $itemsStmt->execute(['id' => $order['id']]);
    $items = $itemsStmt->fetchAll();

    // --- Verrouiller et vérifier le stock pour chaque article ---
    foreach ($items as $item) {
        if ($item['product_id'] === null) {
            continue;
        }
        $lockStmt = $pdo->prepare(
            'SELECT stock FROM product_sizes WHERE product_id = :pid AND size = :size FOR UPDATE'
        );
        $lockStmt->execute(['pid' => $item['product_id'], 'size' => $item['size']]);
        $stockRow = $lockStmt->fetch();
        if (!$stockRow || (int) $stockRow['stock'] < (int) $item['quantity']) {
            throw new Exception(
                'Stock insuffisant pour « ' . e($item['product_name']) . ' » (taille ' . e($item['size']) . ').'
            );
        }
    }

    // --- Décrémenter le stock (réservation dès la validation) ---
    $decrementStmt = $pdo->prepare(
        'UPDATE product_sizes SET stock = stock - :qty WHERE product_id = :pid AND size = :size'
    );
    foreach ($items as $item) {
        if ($item['product_id'] === null) {
            continue;
        }
        $decrementStmt->execute([
            'qty' => $item['quantity'],
            'pid' => $item['product_id'],
            'size' => $item['size'],
        ]);
    }

    // --- Vérifier et verrouiller le coupon (incrémenter l'usage dès la validation) ---
    // mark_order_paid() n'est pas appelé car les paiements en ligne sont désactivés,
    // donc on incrémente used_count ici pour respecter la limite d'utilisation.
    if (!empty($_SESSION['coupon']['code'])) {
        $couponStmt = $pdo->prepare('SELECT * FROM coupons WHERE code = :code FOR UPDATE');
        $couponStmt->execute(['code' => $_SESSION['coupon']['code']]);
        $couponRow = $couponStmt->fetch();

        if (!$couponRow || !$couponRow['active']) {
            throw new Exception('Code promo invalide.');
        }
        if ($couponRow['usage_limit'] !== null && (int) $couponRow['used_count'] >= (int) $couponRow['usage_limit']) {
            throw new Exception('Ce code promo a atteint sa limite d\'utilisation.');
        }

        $pdo->prepare('UPDATE coupons SET used_count = used_count + 1 WHERE code = :code')
            ->execute(['code' => $_SESSION['coupon']['code']]);
    }

    // Récupérer les colonnes complètes pour le message Instagram.
    $itemsFullStmt = $pdo->prepare(
        'SELECT product_name, size, quantity, unit_price, subtotal, color_mode, color_value, color_angle, personnalisation_noms FROM order_items WHERE order_id = :id ORDER BY id'
    );
    $itemsFullStmt->execute(['id' => $order['id']]);
    $itemsFull = $itemsFullStmt->fetchAll();

    // Le message est construit AVANT le changement de statut.
    $message = zm_build_instagram_message($order, $itemsFull);

    // Passage à « en attente de paiement ». La garde WHERE rend l'opération
    // idempotente.
    $update = $pdo->prepare(
        "UPDATE orders
            SET status = 'pending_confirmation', instagram_message = :msg
          WHERE id = :id AND status = 'pending_payment'"
    );
    $update->execute(['msg' => $message, 'id' => $order['id']]);

    if ($update->rowCount() === 0) {
        throw new Exception('Commande déjà validée.');
    }

    $pdo->commit();
} catch (Throwable $e) {
    $pdo->rollBack();
    error_log('[ZEROH MOVA][CONFIRMATION] Echec : ' . $e->getMessage());
    $_SESSION['recap_error'] = t('commande.recap.err_echec');
    redirect(BASE_URL . '/commande-recap.php?order=' . urlencode($orderNumber));
}

// La commande est validée : on vide le panier une seule fois et on ouvre
// la page de suivi dans l'espace client.
cart_clear();
unset($_SESSION['coupon'], $_SESSION['payment_method'], $_SESSION['pending_order'], $_SESSION['recap_order']);

// Autorise commande-validee.php à afficher la confirmation.
$_SESSION['last_confirmed_order'] = $orderNumber;

// Notification à l'admin (jamais bloquante).
zm_notify_admin_new_order((int) $order['id']);
// Confirmation au client (jamais bloquante non plus).
zm_notify_customer_new_order((int) $order['id']);

redirect(BASE_URL . '/commande-validee.php?order=' . urlencode($orderNumber));
