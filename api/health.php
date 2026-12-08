require_once __DIR__ . '/../config/config.php';

<?php
declare(strict_types=1);

require_once __DIR__ . '/../config/config.php';

header('Content-Type: application/json; charset=utf-8');
header('Cache-Control: no-store');

try {
    $pdo->query('SELECT 1');

    echo json_encode([
        'success' => true,
        'api' => 'ok',
        'database' => 'connected',
        'php' => PHP_VERSION,
        'time' => date(DATE_ATOM),
    ]);

} catch (Throwable $e) {
    error_log('KostyumLumina health check failed: ' . $e->getMessage());

    http_response_code(503);

    echo json_encode([
        'success' => false,
        'api' => 'ok',
        'database' => 'error'
    ]);
}
