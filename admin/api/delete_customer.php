<?php
require_once __DIR__ . '/../includes/auth.php';
header('Content-Type: application/json');

if ($_SERVER['REQUEST_METHOD'] !== 'POST' || !csrf_verify($_POST['csrf_token'] ?? null)) {
    echo json_encode(['ok' => false, 'error' => 'Invalid request']);
    exit;
}

$customerId = (int) ($_POST['customer_id'] ?? 0);
if (!$customerId) {
    echo json_encode(['ok' => false, 'error' => 'Customer ID required']);
    exit;
}

$pdo = db();

try {
    $pdo->beginTransaction();

    // Vérifier que le client existe
    $stmt = $pdo->prepare('SELECT id, name, email FROM customers WHERE id = :id');
    $stmt->execute(['id' => $customerId]);
    $customer = $stmt->fetch();

    if (!$customer) {
        echo json_encode(['ok' => false, 'error' => 'Client introuvable']);
        exit;
    }

    // Supprimer les adresses sauvegardées (si la table existe)
    try {
        $pdo->prepare('DELETE FROM customer_addresses WHERE customer_id = :id')->execute(['id' => $customerId]);
    } catch (Throwable $e) {
        // Table customer_addresses n'existe pas encore, ignorer
    }

    // Supprimer les commandes en cours (non payées)
    $pdo->prepare('DELETE FROM orders WHERE customer_id = :id AND payment_status != "paid"')->execute(['id' => $customerId]);

    // Dissocier les commandes payées (garder l'historique, mais sans client)
    $pdo->prepare('UPDATE orders SET customer_id = NULL WHERE customer_id = :id AND payment_status = "paid"')->execute(['id' => $customerId]);

    // Supprimer le compte client
    $pdo->prepare('DELETE FROM customers WHERE id = :id')->execute(['id' => $customerId]);

    $pdo->commit();

    error_log('[ZEROH MOVA][ADMIN] Compte client supprimé : ' . $customer['name'] . ' (' . $customer['email'] . ')');

    echo json_encode(['ok' => true, 'message' => 'Client supprimé avec succès']);
} catch (Throwable $e) {
    $pdo->rollBack();
    error_log('[ZEROH MOVA][ADMIN] Erreur suppression client : ' . $e->getMessage());
    echo json_encode(['ok' => false, 'error' => 'Erreur lors de la suppression']);
}
