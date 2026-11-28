<?php
header('Content-Type: application/json');

$response = [];

// Test 1 : variables d'environnement présentes ?
$response['env'] = [
    'DB_HOST' => getenv('DB_HOST') ?: 'NON DÉFINIE',
    'DB_PORT' => getenv('DB_PORT') ?: 'NON DÉFINIE',
    'DB_NAME' => getenv('DB_NAME') ?: 'NON DÉFINIE',
    'DB_USER' => getenv('DB_USER') ?: 'NON DÉFINIE',
];

// Test 2 : tentative de connexion
if (function_exists('db')) {
    try {
        $pdo = db();
        $stmt = $pdo->query('SELECT 1 as test');
        $row = $stmt->fetch();
        $response['db_connection'] = 'OK';
        $response['db_test'] = $row;
    } catch (Throwable $e) {
        $response['db_connection'] = 'ÉCHEC';
        $response['db_error'] = $e->getMessage();
    }
} else {
    $response['db_connection'] = 'fonction db() introuvable';
}

echo json_encode($response, JSON_PRETTY_PRINT);
