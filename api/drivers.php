<?php
require_once '../config.php';
authRequired();

$stmt = getDB()->query("SELECT id, name, email, phone FROM users WHERE role = 'driver' AND status = 'approved'");
jsonOut($stmt->fetchAll());
