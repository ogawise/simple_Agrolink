<?php
require_once '../config.php';
startSession();
$_SESSION = [];
session_destroy();
// Respond to both fetch() and direct link clicks
if (!empty($_SERVER['HTTP_X_REQUESTED_WITH']) || str_contains($_SERVER['HTTP_ACCEPT'] ?? '', 'application/json')) {
    jsonOut(['message' => 'Logged out']);
} else {
    header('Location: ../index.php'); exit;
}
