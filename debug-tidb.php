<?php
header('Content-Type: application/json; charset=utf-8');

$report = [];
$report['env'] = [
    'DB_HOST'   => getenv('DB_HOST') ?: 'NON DÉFINIE',
    'DB_PORT'   => getenv('DB_PORT') ?: 'NON DÉFINIE',
    'DB_NAME'   => getenv('DB_NAME') ?: 'NON DÉFINIE',
    'DB_USER'   => getenv('DB_USER') ?: 'NON DÉFINIE',
    'DB_PASS'   => getenv('DB_PASS') ? 'DÉFINIE (masquée)' : 'NON DÉFINIE',
    'DB_SSL'    => getenv('DB_SSL') ?: 'NON DÉFINIE',
];
$report['cert'] = [
    'path' => __DIR__ . '/certs/tidb-ca.pem',
    'exists' => file_exists(__DIR__ . '/certs/tidb-ca.pem'),
];

require_once __DIR__ . '/includes/db.php';

try {
    $pdo = db();
    $stmt = $pdo->query('SELECT 1 AS ok');
    $report['db'] = 'OK : ' . json_encode($stmt->fetch());
} catch (Throwable $e) {
    $report['db'] = 'ÉCHEC : ' . $e->getMessage();
}

echo json_encode($report, JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES);
