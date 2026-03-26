<?php
require_once '../config.php';
startSession();
if ($_SERVER['REQUEST_METHOD'] !== 'POST') jsonOut(['error' => 'Method not allowed'], 405);

$body  = getBody();
$email = trim($body['email'] ?? '');
$pass  = $body['password'] ?? '';
if (!$email || !$pass) jsonOut(['error' => 'Email and password are required'], 400);

$stmt = getDB()->prepare("SELECT * FROM users WHERE email = ?");
$stmt->execute([$email]);
$user = $stmt->fetch();

if (!$user || $user['password_hash'] !== hashPwd($pass)) {
    jsonOut(['error' => 'Invalid email or password'], 401);
}

$_SESSION['user_id'] = $user['id'];
$_SESSION['name']    = $user['name'];
$_SESSION['email']   = $user['email'];
$_SESSION['role']    = $user['role'];
$_SESSION['status']  = $user['status'];

jsonOut(['user' => [
    'id' => $user['id'], 'name' => $user['name'],
    'email' => $user['email'], 'role' => $user['role'], 'status' => $user['status']
], 'message' => 'Login successful']);
