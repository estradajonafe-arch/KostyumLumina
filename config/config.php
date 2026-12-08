<?php
declare(strict_types=1);

define('APP_NAME', 'KostyumLumina');

/**
 * Configuration precedence follows the Locker Lumina reference:
 * 1) ../../config.php supplied by the deployment host (returns db_host, db_name, db_user, db_pass)
 * 2) config.local.php for XAMPP development (never commit this file)
 */
function load_app_config(): array {
    $serverConfig = dirname(__DIR__, 2) . '/config.php';
    if (is_file($serverConfig)) {
        $config = require $serverConfig;
        if (is_array($config)) return $config;
    }

    $localConfig = __DIR__ . '/config.local.php';
    if (is_file($localConfig)) {
        $config = require $localConfig;
        if (is_array($config)) return $config;
    }

    http_response_code(500);
    header('Content-Type: application/json; charset=utf-8');
    echo json_encode([
        'success' => false,
        'message' => 'Database configuration is missing. Create config/config.local.php for XAMPP or provide the server config.php.'
    ]);
    exit;
}

$appConfig = load_app_config();
$host = (string)($appConfig['db_host'] ?? '');
$db   = (string)($appConfig['db_name'] ?? '');
$user = (string)($appConfig['db_user'] ?? '');
$pass = (string)($appConfig['db_pass'] ?? '');

if ($host === '' || $db === '' || $user === '') {
    http_response_code(500);
    header('Content-Type: application/json; charset=utf-8');
    echo json_encode(['success' => false, 'message' => 'Database configuration is incomplete.']);
    exit;
}

$options = [
    PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
    PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
    PDO::ATTR_EMULATE_PREPARES => false,
];

try {
    $pdo = new PDO("mysql:host={$host};dbname={$db};charset=utf8mb4", $user, $pass, $options);
} catch (PDOException $e) {
    error_log('KostyumLumina database connection failed: ' . $e->getMessage());
    http_response_code(500);
    header('Content-Type: application/json; charset=utf-8');
    echo json_encode(['success' => false, 'message' => 'Database connection failed. Check the database host, name, username and password.']);
    exit;
}

if (session_status() !== PHP_SESSION_ACTIVE) {
    session_set_cookie_params([
        'httponly' => true,
        'samesite' => 'Lax',
        'secure' => !empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off',
        'path' => '/',
    ]);
    ini_set('session.use_strict_mode', '1');
    session_start();
}
