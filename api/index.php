<?php
declare(strict_types=1);

require_once __DIR__ . '/../config/config.php';
require_once __DIR__ . '/../config/helpers.php';

header('Cache-Control: no-store');
header('X-Content-Type-Options: nosniff');

$method = $_SERVER['REQUEST_METHOD'] ?? 'GET';
$requestPath = trim((string)parse_url($_SERVER['REQUEST_URI'] ?? '/', PHP_URL_PATH), '/');

// Derive the application folder from the rewritten API script path.
// This keeps the router working in /KostyumLumina on XAMPP and at the domain root in production.
$scriptDir = str_replace('\\', '/', dirname($_SERVER['SCRIPT_NAME'] ?? '/api/index.php'));
$appBase = trim(dirname($scriptDir), '/.');
if ($appBase !== '' && str_starts_with($requestPath, $appBase . '/')) {
    $requestPath = substr($requestPath, strlen($appBase) + 1);
}
$requestPath = preg_replace('#^api/?#', '', $requestPath);
$parts = $requestPath === '' ? [] : explode('/', $requestPath);
$resource = $parts[0] ?? '';
$id = isset($parts[1]) && ctype_digit($parts[1]) ? (int)$parts[1] : 0;
$input = requestData();

if ($method === 'GET' && $resource === 'session') {
    if (empty($_SESSION['csrf'])) $_SESSION['csrf'] = bin2hex(random_bytes(32));
    jsonResponse(['success' => true, 'user' => currentUser(), 'csrf' => $_SESSION['csrf']]);
}

if ($resource === 'auth' && $method === 'POST') {
    csrfCheck();
    $action = $parts[1] ?? '';

    if ($action === 'login') {
        $login = trim((string)($input['login'] ?? ''));
        $password = (string)($input['password'] ?? '');
        if ($login === '' || $password === '') {
            jsonResponse(['success' => false, 'message' => 'Enter your username/email and password.'], 422);
        }
        $stmt = $pdo->prepare('SELECT id, username, name, email, password, role FROM users WHERE username = ? OR email = ? LIMIT 1');
        $stmt->execute([$login, $login]);
        $row = $stmt->fetch();
        if (!$row || !password_verify($password, $row['password'])) {
            jsonResponse(['success' => false, 'message' => 'Incorrect username/email or password.'], 401);
        }
        session_regenerate_id(true);
        unset($row['password']);
        $_SESSION['user'] = $row;
        $_SESSION['csrf'] = bin2hex(random_bytes(32));
        jsonResponse(['success' => true, 'message' => 'Welcome back!', 'user' => $row, 'csrf' => $_SESSION['csrf']]);
    }

    if ($action === 'logout') {
        $_SESSION = [];
        if (ini_get('session.use_cookies')) {
            $p = session_get_cookie_params();
            setcookie(session_name(), '', time() - 42000, $p['path'], $p['domain'], $p['secure'], $p['httponly']);
        }
        session_destroy();
        jsonResponse(['success' => true, 'message' => 'Logged out.']);
    }
    jsonResponse(['success' => false, 'message' => 'Authentication endpoint not found.'], 404);
}

$user = requireAuth();
if ($method !== 'GET') csrfCheck();

if ($resource === 'dashboard' && $method === 'GET') {
    if ($user['role'] === 'staff') {
        $stats = [
            'costumes' => (int)$pdo->query('SELECT COUNT(*) FROM costumes')->fetchColumn(),
            'available' => (int)$pdo->query("SELECT COUNT(*) FROM costumes WHERE availability_status='available'")->fetchColumn(),
            'active_rentals' => (int)$pdo->query("SELECT COUNT(*) FROM rentals WHERE status IN ('reserved','rented')")->fetchColumn(),
            'customers' => (int)$pdo->query("SELECT COUNT(*) FROM users WHERE role='customer'")->fetchColumn(),
            'returns' => (int)$pdo->query('SELECT COUNT(*) FROM `returns`')->fetchColumn(),
        ];
        $recent = $pdo->query("SELECT r.id, u.name customer, c.costume_name, r.rental_date, r.due_date, r.total_amount, r.status
            FROM rentals r JOIN users u ON u.id=r.customer_id JOIN costumes c ON c.id=r.costume_id
            ORDER BY r.id DESC LIMIT 8")->fetchAll();
    } else {
        $stmt = $pdo->prepare("SELECT COUNT(*) FROM rentals WHERE customer_id=? AND status IN ('reserved','rented')");
        $stmt->execute([$user['id']]);
        $stats = ['my_active_rentals' => (int)$stmt->fetchColumn()];
        $stmt = $pdo->prepare("SELECT r.id, c.costume_name, r.rental_date, r.due_date, r.total_amount, r.status
            FROM rentals r JOIN costumes c ON c.id=r.costume_id WHERE r.customer_id=? ORDER BY r.id DESC LIMIT 8");
        $stmt->execute([$user['id']]);
        $recent = $stmt->fetchAll();
    }
    jsonResponse(['success' => true, 'stats' => $stats, 'recent' => $recent]);
}

if ($resource === 'costumes') {
    if ($method === 'GET') {
        $sql = 'SELECT * FROM costumes';
        $params = [];
        if ($user['role'] === 'customer') {
            $sql .= " WHERE availability_status='available'";
        } elseif (!empty($_GET['status'])) {
            $sql .= ' WHERE availability_status=?';
            $params[] = $_GET['status'];
        }
        $sql .= ' ORDER BY costume_name';
        $stmt = $pdo->prepare($sql);
        $stmt->execute($params);
        jsonResponse(['success' => true, 'data' => $stmt->fetchAll()]);
    }

    requireStaff();
    if ($method === 'POST') {
        $name = trim((string)($input['costume_name'] ?? ''));
        $size = $input['size'] ?? 'M';
        $rate = auditAmount($input['daily_rate'] ?? null);
        $deposit = auditAmount($input['deposit'] ?? null);
        $status = $input['availability_status'] ?? 'available';
        if ($name === '' || mb_strlen($name) > 100 || !in_array($size, ['XS','S','M','L','XL'], true) || $rate <= 0 ||
            !in_array($status, ['available','maintenance'], true)) {
            jsonResponse(['success' => false, 'message' => 'Check costume name, size, rate and status. New costumes must be available or in maintenance.'], 422);
        }
        $stmt = $pdo->prepare('INSERT INTO costumes (costume_name,size,daily_rate,deposit,description,availability_status) VALUES (?,?,?,?,?,?)');
        $stmt->execute([$name,$size,$rate,$deposit,trim((string)($input['description'] ?? '')),$status]);
        jsonResponse(['success' => true, 'message' => 'Costume added.', 'id' => (int)$pdo->lastInsertId()], 201);
    }

    if ($method === 'PUT' && $id) {
        $name = trim((string)($input['costume_name'] ?? ''));
        $size = $input['size'] ?? 'M';
        $rate = auditAmount($input['daily_rate'] ?? null);
        $deposit = auditAmount($input['deposit'] ?? null);
        $status = $input['availability_status'] ?? 'available';
        if ($name === '' || mb_strlen($name) > 100 || !in_array($size, ['XS','S','M','L','XL'], true) || $rate <= 0 ||
            !in_array($status, ['available','reserved','rented','maintenance'], true)) {
            jsonResponse(['success' => false, 'message' => 'Invalid costume details.'], 422);
        }
        $pdo->beginTransaction();
        try {
            $lock = $pdo->prepare('SELECT availability_status FROM costumes WHERE id=? FOR UPDATE');
            $lock->execute([$id]);
            $existing = $lock->fetch();
            if (!$existing) {
                $pdo->rollBack();
                jsonResponse(['success' => false, 'message' => 'Costume not found.'], 404);
            }
            $active = $pdo->prepare("SELECT COUNT(*) FROM rentals WHERE costume_id=? AND status IN ('reserved','rented')");
            $active->execute([$id]);
            $hasActiveRental = (int)$active->fetchColumn() > 0;
            if ($hasActiveRental && $status !== $existing['availability_status']) {
                $pdo->rollBack();
                jsonResponse(['success' => false, 'message' => 'This costume has an active rental. Change its status through Rental Management or process its return first.'], 409);
            }
            if (!$hasActiveRental && !in_array($status, ['available','maintenance'], true)) {
                $pdo->rollBack();
                jsonResponse(['success' => false, 'message' => 'A costume without an active rental can only be available or in maintenance.'], 422);
            }
            $effectiveStatus = $hasActiveRental ? $existing['availability_status'] : $status;
            $stmt = $pdo->prepare('UPDATE costumes SET costume_name=?,size=?,daily_rate=?,deposit=?,description=?,availability_status=? WHERE id=?');
            $stmt->execute([$name,$size,$rate,$deposit,trim((string)($input['description'] ?? '')),$effectiveStatus,$id]);
            $pdo->commit();
            jsonResponse(['success' => true, 'message' => 'Costume updated.']);
        } catch (Throwable $e) {
            if ($pdo->inTransaction()) $pdo->rollBack();
            throw $e;
        }
    }

    if ($method === 'DELETE' && $id) {
        $pdo->beginTransaction();
        try {
            $lock = $pdo->prepare('SELECT id FROM costumes WHERE id=? FOR UPDATE');
            $lock->execute([$id]);
            if (!$lock->fetch()) {
                $pdo->rollBack();
                jsonResponse(['success' => false, 'message' => 'Costume not found.'], 404);
            }
            $active = $pdo->prepare("SELECT COUNT(*) FROM rentals WHERE costume_id=? AND status IN ('reserved','rented')");
            $active->execute([$id]);
            if ((int)$active->fetchColumn() > 0) {
                $pdo->rollBack();
                jsonResponse(['success' => false, 'message' => 'Cannot delete a costume with an active rental.'], 409);
            }
            $stmt = $pdo->prepare('DELETE FROM costumes WHERE id=?');
            $stmt->execute([$id]);
            $pdo->commit();
            jsonResponse(['success' => true, 'message' => 'Costume deleted.']);
        } catch (PDOException $e) {
            if ($pdo->inTransaction()) $pdo->rollBack();
            jsonResponse(['success' => false, 'message' => 'This costume is linked to rental history and cannot be deleted.'], 409);
        }
    }
}

if ($resource === 'rentals') {
    if ($method === 'GET') {
        $sql = "SELECT r.*, c.costume_name, c.size, u.name AS customer_name
            FROM rentals r JOIN costumes c ON c.id=r.costume_id JOIN users u ON u.id=r.customer_id";
        $params = [];
        if ($user['role'] === 'customer') {
            $sql .= ' WHERE r.customer_id=?';
            $params[] = $user['id'];
        }
        $sql .= ' ORDER BY r.id DESC';
        $stmt = $pdo->prepare($sql);
        $stmt->execute($params);
        jsonResponse(['success' => true, 'data' => $stmt->fetchAll()]);
    }

    if ($method === 'POST') {
        $customerId = $user['role'] === 'staff' ? (int)($input['customer_id'] ?? 0) : (int)$user['id'];
        $costumeId = (int)($input['costume_id'] ?? 0);
        $start = (string)($input['rental_date'] ?? '');
        $due = (string)($input['due_date'] ?? '');
        if (!$customerId || !$costumeId || !validDate($start) || !validDate($due) || $due <= $start) {
            jsonResponse(['success' => false, 'message' => 'Provide a customer, costume and valid rental dates. Due date must be after rental date.'], 422);
        }
        $pdo->beginTransaction();
        try {
            $c = $pdo->prepare('SELECT * FROM costumes WHERE id=? FOR UPDATE');
            $c->execute([$costumeId]);
            $costume = $c->fetch();
            if (!$costume || $costume['availability_status'] !== 'available') {
                $pdo->rollBack();
                jsonResponse(['success' => false, 'message' => 'That costume is not currently available.'], 409);
            }
            $u = $pdo->prepare("SELECT id FROM users WHERE id=? AND role='customer'");
            $u->execute([$customerId]);
            if (!$u->fetch()) {
                $pdo->rollBack();
                jsonResponse(['success' => false, 'message' => 'Customer account not found.'], 404);
            }
            $days = (new DateTimeImmutable($start))->diff(new DateTimeImmutable($due))->days;
            $total = round($days * (float)$costume['daily_rate'], 2);
            $ins = $pdo->prepare("INSERT INTO rentals (customer_id,costume_id,rental_date,due_date,total_amount,status) VALUES (?,?,?,?,?,'reserved')");
            $ins->execute([$customerId,$costumeId,$start,$due,$total]);
            $pdo->prepare("UPDATE costumes SET availability_status='reserved' WHERE id=?")->execute([$costumeId]);
            $rentalId = (int)$pdo->lastInsertId();
            $pdo->commit();
            jsonResponse(['success' => true, 'message' => 'Reservation created.', 'id' => $rentalId, 'total_amount' => $total], 201);
        } catch (Throwable $e) {
            if ($pdo->inTransaction()) $pdo->rollBack();
            error_log('KostyumLumina reservation failed: ' . $e->getMessage());
            jsonResponse(['success' => false, 'message' => 'Could not create reservation. Please check the selected costume and customer.'], 409);
        }
    }

    requireStaff();
    if ($method === 'PUT' && $id) {
        $status = $input['status'] ?? '';
        if (!in_array($status, ['reserved','rented','cancelled'], true)) {
            jsonResponse(['success' => false, 'message' => 'Invalid rental status.'], 422);
        }
        $pdo->beginTransaction();
        try {
            $stmt = $pdo->prepare('SELECT * FROM rentals WHERE id=? FOR UPDATE');
            $stmt->execute([$id]);
            $rental = $stmt->fetch();
            if (!$rental || !in_array($rental['status'], ['reserved','rented'], true)) {
                $pdo->rollBack();
                jsonResponse(['success' => false, 'message' => 'Rental cannot be changed.'], 409);
            }
            $costumeLock = $pdo->prepare('SELECT id FROM costumes WHERE id=? FOR UPDATE');
            $costumeLock->execute([$rental['costume_id']]);
            if (!$costumeLock->fetch()) {
                $pdo->rollBack();
                jsonResponse(['success' => false, 'message' => 'Related costume was not found.'], 409);
            }
            $pdo->prepare('UPDATE rentals SET status=? WHERE id=?')->execute([$status,$id]);
            $availability = $status === 'cancelled' ? 'available' : ($status === 'rented' ? 'rented' : 'reserved');
            $pdo->prepare('UPDATE costumes SET availability_status=? WHERE id=?')->execute([$availability,$rental['costume_id']]);
            $pdo->commit();
            jsonResponse(['success' => true, 'message' => 'Rental status updated.']);
        } catch (Throwable $e) {
            if ($pdo->inTransaction()) $pdo->rollBack();
            throw $e;
        }
    }
}

if ($resource === 'returns') {
    // Return records contain other customers' names and rental details; staff only.
    requireStaff();
    if ($method === 'GET') {
        $stmt = $pdo->query("SELECT rt.*, r.customer_id, r.due_date, c.costume_name, u.name customer_name
            FROM `returns` rt JOIN rentals r ON r.id=rt.rental_id
            JOIN costumes c ON c.id=r.costume_id JOIN users u ON u.id=r.customer_id
            ORDER BY rt.id DESC");
        jsonResponse(['success' => true, 'data' => $stmt->fetchAll()]);
    }

    if ($method === 'POST') {
        $rentalId = (int)($input['rental_id'] ?? 0);
        $date = (string)($input['return_date'] ?? '');
        $condition = $input['item_condition'] ?? 'good';
        $damage = auditAmount($input['damage_charge'] ?? 0);
        if (!$rentalId || !validDate($date) || !in_array($condition, ['good','damaged','lost'], true)) {
            jsonResponse(['success' => false, 'message' => 'Invalid return details.'], 422);
        }
        $pdo->beginTransaction();
        try {
            $stmt = $pdo->prepare("SELECT r.*, c.deposit, c.id costume_id FROM rentals r
                JOIN costumes c ON c.id=r.costume_id WHERE r.id=? FOR UPDATE");
            $stmt->execute([$rentalId]);
            $r = $stmt->fetch();
            if (!$r || !in_array($r['status'], ['rented','reserved'], true)) {
                $pdo->rollBack();
                jsonResponse(['success' => false, 'message' => 'Rental not found or already returned.'], 409);
            }
            if ($date < $r['rental_date']) {
                $pdo->rollBack();
                jsonResponse(['success' => false, 'message' => 'Return date cannot be before the rental date.'], 422);
            }
            $lateDays = max(0, (int)(new DateTimeImmutable($r['due_date']))->diff(new DateTimeImmutable($date))->format('%r%a'));
            $lateFee = round($lateDays * 50, 2);
            if ($condition === 'lost') $damage = max($damage, (float)$r['deposit']);
            $refund = max(0, round((float)$r['deposit'] - $lateFee - $damage, 2));

            $ins = $pdo->prepare('INSERT INTO `returns` (rental_id,return_date,item_condition,late_fee,damage_charge,refund_amount) VALUES (?,?,?,?,?,?)');
            $ins->execute([$rentalId,$date,$condition,$lateFee,$damage,$refund]);
            $pdo->prepare("UPDATE rentals SET status='returned' WHERE id=?")->execute([$rentalId]);
            $pdo->prepare('UPDATE costumes SET availability_status=? WHERE id=?')
                ->execute([$condition === 'good' ? 'available' : 'maintenance', $r['costume_id']]);
            $pdo->commit();
            jsonResponse(['success' => true, 'message' => 'Return processed.', 'late_fee' => $lateFee, 'damage_charge' => $damage, 'refund_amount' => $refund], 201);
        } catch (Throwable $e) {
            if ($pdo->inTransaction()) $pdo->rollBack();
            error_log('KostyumLumina return failed: ' . $e->getMessage());
            jsonResponse(['success' => false, 'message' => 'Could not process return. The rental may already have a return record.'], 409);
        }
    }
}

if ($resource === 'users') {
    requireStaff();
    if ($method === 'GET') {
        $stmt = $pdo->query("SELECT id,username,name,email,role FROM users ORDER BY id DESC");
        jsonResponse(['success' => true, 'data' => $stmt->fetchAll()]);
    }
    if ($method === 'POST') {
        $username = trim((string)($input['username'] ?? ''));
        $name = trim((string)($input['name'] ?? ''));
        $email = trim((string)($input['email'] ?? ''));
        $password = (string)($input['password'] ?? '');
        if ($username === '' || mb_strlen($username) > 30 || $name === '' || mb_strlen($name) > 100 ||
            !filter_var($email, FILTER_VALIDATE_EMAIL) || strlen($password) < 8) {
            jsonResponse(['success' => false, 'message' => 'Enter a username (max 30 characters), name, valid email and password (at least 8 characters).'], 422);
        }
        try {
            $stmt = $pdo->prepare("INSERT INTO users (username,name,email,password,role) VALUES (?,?,?,?, 'customer')");
            $stmt->execute([$username,$name,$email,password_hash($password, PASSWORD_DEFAULT)]);
            jsonResponse(['success' => true, 'message' => 'Customer account created.'], 201);
        } catch (PDOException $e) {
            jsonResponse(['success' => false, 'message' => 'Username or email already exists.'], 409);
        }
    }
}

jsonResponse(['success' => false, 'message' => 'API endpoint not found.'], 404);
