<?php
require_once '../config.php';
startSession();
if (empty($_SESSION['user_id'])) jsonOut(['error' => 'Unauthorized'], 401);

// Return fresh data from DB
$stmt = getDB()->prepare("SELECT id, name, email, role, status, phone, created_at FROM users WHERE id = ?");
$stmt->execute([$_SESSION['user_id']]);
$user = $stmt->fetch();
if (!$user) { session_destroy(); jsonOut(['error' => 'User not found'], 404); }

// Sync session status in case it was changed by admin
$_SESSION['status'] = $user['status'];

jsonOut($user);
