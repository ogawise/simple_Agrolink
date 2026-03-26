<?php
// ─── Database Configuration ────────────────────────────────────────────────
// Update DB_USER and DB_PASS if you changed them in XAMPP
define('DB_HOST', 'localhost');
define('DB_USER', 'root');
define('DB_PASS', '');
define('DB_NAME', 'agrolink');
define('SALT',    'agrolink_salt');

// NOTE: For image uploads (base64), increase PHP limits in php.ini:
//   post_max_size = 20M
//   memory_limit  = 128M

function getDB(): PDO {
    static $pdo = null;
    if ($pdo === null) {
        try {
            $pdo = new PDO(
                "mysql:host=".DB_HOST.";dbname=".DB_NAME.";charset=utf8mb4",
                DB_USER, DB_PASS,
                [PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
                 PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC]
            );
        } catch (PDOException $e) {
            jsonOut(['error' => 'Database connection failed: '.$e->getMessage()], 500);
        }
    }
    return $pdo;
}

function hashPwd(string $password): string {
    return hash('sha256', $password . SALT);
}

function jsonOut($data, int $code = 200): void {
    http_response_code($code);
    header('Content-Type: application/json');
    echo json_encode($data);
    exit;
}

function getBody(): array {
    $raw = file_get_contents('php://input');
    return json_decode($raw, true) ?? [];
}

function startSession(): void {
    if (session_status() === PHP_SESSION_NONE) session_start();
}

function authRequired(): array {
    startSession();
    if (empty($_SESSION['user_id'])) jsonOut(['error' => 'Unauthorized'], 401);
    return $_SESSION;
}

function roleRequired($roles): array {
    $s = authRequired();
    if (!in_array($s['role'], (array)$roles)) jsonOut(['error' => 'Forbidden'], 403);
    return $s;
}

function pageAuthCheck(string $requiredRole = ''): array {
    startSession();
    if (empty($_SESSION['user_id'])) {
        header('Location: login.php'); exit;
    }
    if ($requiredRole && $_SESSION['role'] !== $requiredRole) {
        header('Location: ' . dashboardFor($_SESSION['role'])); exit;
    }
    return $_SESSION;
}

function dashboardFor(string $role): string {
    $map = ['admin'=>'admin.php','vendor'=>'vendor.php','customer'=>'customer.php','driver'=>'driver.php'];
    return $map[$role] ?? 'index.php';
}
