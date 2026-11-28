<?php
// Vérification manuelle du nouveau parcours de commande (à la demande) :
//   php database/verif_commande.php
// Affiche le schéma de `orders` après les migrations du parcours
// « sélecteur de paiement + récapitulatif + messagerie Instagram ».
require_once __DIR__ . '/../includes/db.php';
require_once __DIR__ . '/../includes/paiement.php';

echo "Colonnes de `orders` :\n";
foreach (db()->query('SHOW COLUMNS FROM orders') as $col) {
    echo '  - ' . $col['Field'] . ' (' . $col['Type'] . ")\n";
}

echo "\nValeurs du statut :\n";
$stmt = db()->query("SELECT COLUMN_TYPE FROM information_schema.columns
    WHERE table_schema = DATABASE() AND table_name = 'orders' AND column_name = 'status'");
echo '  ' . $stmt->fetchColumn() . "\n";

echo "\nModes de paiement du catalogue (includes/paiement.php) :\n";
foreach (zm_payment_method_labels() as $slug => $label) {
    echo '  - ' . $slug . ' => ' . $label . "\n";
}

echo "\nCommandes par statut :\n";
foreach (db()->query('SELECT status, COUNT(*) AS c FROM orders GROUP BY status') as $row) {
    echo '  - ' . $row['status'] . ' : ' . $row['c'] . "\n";
}

// Diagnostic du mode de paiement : les 10 dernières commandes montrent si
// orders.payment_method est bien renseigné (NULL = select non pris en compte).
echo "\n10 dernières commandes (mode de paiement) :\n";
foreach (db()->query('SELECT order_number, status, payment_method, created_at FROM orders ORDER BY id DESC LIMIT 10') as $row) {
    printf(
        "  - %-16s %-22s payment_method=%-14s %s\n",
        $row['order_number'],
        $row['status'],
        $row['payment_method'] === null ? 'NULL' : "'" . $row['payment_method'] . "'",
        $row['created_at']
    );
}
$nulls = (int) db()->query(
    "SELECT COUNT(*) FROM orders WHERE payment_method IS NULL OR payment_method = ''"
)->fetchColumn();
echo "\nCommandes sans mode de paiement : $nulls\n";

// Transporteurs réellement présents en base : sert de référence pour la
// détection du retrait (et vérifie qu'aucune commande ancienne n'a un
// libellé qui ne correspond plus au nouveau vocabulaire).
echo "\nTransporteurs rencontrés sur les commandes existantes :\n";
foreach (db()->query(
    "SELECT shipping_carrier AS c, COUNT(*) AS n FROM orders
      WHERE shipping_carrier IS NOT NULL AND shipping_carrier <> ''
      GROUP BY shipping_carrier ORDER BY n DESC"
) as $row) {
    echo '  - ' . $row['c'] . ' (' . $row['n'] . ")\n";
}
