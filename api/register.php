<?php
require_once '../config.php';
startSession();
if ($_SERVER['REQUEST_METHOD'] !== 'POST') jsonOut(['error' => 'Method not allowed'], 405);

$body  = getBody();
$name  = trim($body['name'] ?? '');
$email = trim($body['email'] ?? '');
$pass  = $body['password'] ?? '';
$role  = $body['role'] ?? 'customer';
$phone = trim($body['phone'] ?? '');

if (!$name || !$email || !$pass) jsonOut(['error' => 'Name, email and password are required'], 400);
if (!filter_var($email, FILTER_VALIDATE_EMAIL)) jsonOut(['error' => 'Invalid email address'], 400);
if (!in_array($role, ['vendor','customer','driver'])) jsonOut(['error' => 'Invalid role'], 400);
if (strlen($pass) < 6) jsonOut(['error' => 'Password must be at least 6 characters'], 400);

$pdo  = getDB();
$chk  = $pdo->prepare("SELECT id FROM users WHERE email = ?");
$chk->execute([$email]);
if ($chk->fetch()) jsonOut(['error' => 'Email already in use'], 409);

// customers auto-approved; vendors & drivers need admin approval
$status = ($role === 'customer') ? 'approved' : 'pending';

$ins = $pdo->prepare("INSERT INTO users (name, email, password_hash, role, status, phone) VALUES (?,?,?,?,?,?)");
$ins->execute([$name, $email, hashPwd($pass), $role, $status, $phone ?: null]);
$userId = (int)$pdo->lastInsertId();

// Create wallet for vendors
if ($role === 'vendor') {
    $pdo->prepare("INSERT INTO vendor_wallet (vendor_id, balance) VALUES (?,0)")->execute([$userId]);
}

$_SESSION['user_id'] = $userId;
$_SESSION['name']    = $name;
$_SESSION['email']   = $email;
$_SESSION['role']    = $role;
$_SESSION['status']  = $status;

jsonOut(['user' => [
    'id' => $userId, 'name' => $name,
    'email' => $email, 'role' => $role, 'status' => $status
], 'message' => 'Account created successfully']);
