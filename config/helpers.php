<?php
declare(strict_types=1);

function jsonResponse(array $data, int $status = 200): never {
    http_response_code($status);
    header('Content-Type: application/json; charset=utf-8');
    echo json_encode($data, JSON_UNESCAPED_UNICODE | JSON_INVALID_UTF8_SUBSTITUTE);
    exit;
}

function requestData(): array {
    $raw = file_get_contents('php://input');
    $json = json_decode($raw ?: '', true);
    return is_array($json) ? $json : $_POST;
}

function currentUser(): ?array {
    return $_SESSION['user'] ?? null;
}

function requireAuth(): array {
    $user = currentUser();
    if (!$user) jsonResponse(['success' => false, 'message' => 'Please log in first.'], 401);
    return $user;
}

function requireStaff(): array {
    $user = requireAuth();
    if (($user['role'] ?? '') !== 'staff') jsonResponse(['success' => false, 'message' => 'Staff access only.'], 403);
    return $user;
}

function validDate(string $date): bool {
    $d = DateTimeImmutable::createFromFormat('!Y-m-d', $date);
    return $d !== false && $d->format('Y-m-d') === $date;
}

function csrfCheck(): void {
    $token = $_SERVER['HTTP_X_CSRF_TOKEN'] ?? '';
    if (!$token || !hash_equals($_SESSION['csrf'] ?? '', $token)) {
        jsonResponse(['success' => false, 'message' => 'Invalid session token. Refresh the page and try again.'], 419);
    }
}

function auditAmount(mixed $value): float {
    if (!is_numeric($value) || !is_finite((float)$value) || (float)$value < 0) {
        jsonResponse(['success' => false, 'message' => 'Enter a valid non-negative amount.'], 422);
    }
    return round((float)$value, 2);
}

set_exception_handler(static function (Throwable $e): void {
    error_log('KostyumLumina API exception: ' . $e->getMessage() . ' in ' . $e->getFile() . ':' . $e->getLine());
    jsonResponse(['success' => false, 'message' => 'An unexpected server error occurred. Check the PHP error log.'], 500);
});
