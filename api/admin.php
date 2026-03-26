<?php
require_once '../config.php';
$method = $_SERVER['REQUEST_METHOD'];
$action = $_GET['action'] ?? '';
roleRequired('admin');
$pdo = getDB();

if ($action === 'stats') {
    $stats = [];
    $stats['totalUsers']    = (int)$pdo->query("SELECT COUNT(*) FROM users WHERE role != 'admin'")->fetchColumn();
    $stats['totalVendors']  = (int)$pdo->query("SELECT COUNT(*) FROM users WHERE role = 'vendor'")->fetchColumn();
    $stats['totalCustomers']= (int)$pdo->query("SELECT COUNT(*) FROM users WHERE role = 'customer'")->fetchColumn();
    $stats['totalDrivers']  = (int)$pdo->query("SELECT COUNT(*) FROM users WHERE role = 'driver'")->fetchColumn();
    $stats['totalOrders']   = (int)$pdo->query("SELECT COUNT(*) FROM orders")->fetchColumn();
    $stats['pendingApprovals'] = (int)$pdo->query("SELECT COUNT(*) FROM users WHERE status = 'pending'")->fetchColumn();
    $stats['totalRevenue']  = (float)$pdo->query("SELECT COALESCE(SUM(commission),0) FROM transactions")->fetchColumn();
    jsonOut($stats);
}

if ($action === 'users') {
    $role = $_GET['role'] ?? null;
    if ($role) {
        $stmt = $pdo->prepare("SELECT id, name, email, role, status, phone, created_at FROM users WHERE role = ? ORDER BY created_at DESC");
        $stmt->execute([$role]);
    } else {
        $stmt = $pdo->query("SELECT id, name, email, role, status, phone, created_at FROM users WHERE role != 'admin' ORDER BY created_at DESC");
    }
    jsonOut($stmt->fetchAll());
}

if ($action === 'verify' && $method === 'POST') {
    $body   = getBody();
    $userId = (int)($body['userId'] ?? 0);
    $status = $body['status'] ?? '';
    if (!$userId || !in_array($status, ['approved','rejected'])) {
        jsonOut(['error' => 'Invalid parameters'], 400);
    }
    $pdo->prepare("UPDATE users SET status = ? WHERE id = ?")->execute([$status, $userId]);
    jsonOut(['message' => "User $status successfully"]);
}

if ($action === 'transactions') {
    $stmt = $pdo->query("SELECT t.*, o.customer_name, o.product_name FROM transactions t JOIN orders o ON o.id = t.order_id ORDER BY t.created_at DESC LIMIT 50");
    jsonOut($stmt->fetchAll());
}

jsonOut(['error' => 'Unknown action'], 400);
