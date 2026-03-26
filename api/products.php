<?php
require_once '../config.php';
$method = $_SERVER['REQUEST_METHOD'];

if ($method === 'GET') {
    // Public: list products (with optional vendorId filter)
    $pdo = getDB();
    $vendorId = $_GET['vendorId'] ?? null;
    if ($vendorId) {
        $stmt = $pdo->prepare("SELECT p.*, u.name as vendor_name FROM products p JOIN users u ON u.id = p.vendor_id WHERE p.vendor_id = ? ORDER BY p.created_at DESC");
        $stmt->execute([$vendorId]);
    } else {
        $stmt = $pdo->query("SELECT p.*, u.name as vendor_name FROM products p JOIN users u ON u.id = p.vendor_id ORDER BY p.created_at DESC");
    }
    jsonOut($stmt->fetchAll());
}

if ($method === 'POST') {
    $s    = roleRequired('vendor');
    $body = getBody();
    $name = trim($body['productName'] ?? '');
    $price = (float)($body['price'] ?? 0);
    $qty   = (int)($body['quantity'] ?? 0);
    $img   = $body['image'] ?? null;
    
    // Validate image size if provided
    if ($img && !empty($img)) {
        // Base64 encoded image size check (base64 is ~33% larger than original)
        $imgSize = strlen($img);
        if ($imgSize > 15 * 1024 * 1024) { // 15MB limit for base64
            jsonOut(['error' => 'Image too large. Maximum size is 10MB'], 400);
        }
    }
    
    if (!$name || $price <= 0) jsonOut(['error' => 'Product name and valid price are required'], 400);
    $stmt = getDB()->prepare("INSERT INTO products (vendor_id, product_name, price, quantity, image) VALUES (?,?,?,?,?)");
    $stmt->execute([$s['user_id'], $name, $price, $qty, $img ?: null]);
    jsonOut(['message' => 'Product created', 'id' => getDB()->lastInsertId()], 201);
}

if ($method === 'PUT') {
    $s    = roleRequired('vendor');
    $id   = (int)($_GET['id'] ?? 0);
    $body = getBody();
    if (!$id) jsonOut(['error' => 'Product ID required'], 400);
    // Verify ownership
    $chk = getDB()->prepare("SELECT id FROM products WHERE id = ? AND vendor_id = ?");
    $chk->execute([$id, $s['user_id']]);
    if (!$chk->fetch()) jsonOut(['error' => 'Product not found'], 404);

    $name  = trim($body['productName'] ?? '');
    $price = (float)($body['price'] ?? 0);
    $qty   = (int)($body['quantity'] ?? 0);
    $img   = $body['image'] ?? null;
    
    // Validate image size if provided
    if ($img && !empty($img)) {
        // Base64 encoded image size check (base64 is ~33% larger than original)
        $imgSize = strlen($img);
        if ($imgSize > 15 * 1024 * 1024) { // 15MB limit for base64
            jsonOut(['error' => 'Image too large. Maximum size is 10MB'], 400);
        }
    }
    
    $stmt  = getDB()->prepare("UPDATE products SET product_name=?, price=?, quantity=?, image=? WHERE id=? AND vendor_id=?");
    $stmt->execute([$name, $price, $qty, $img ?: null, $id, $s['user_id']]);
    jsonOut(['message' => 'Product updated']);
}

if ($method === 'DELETE') {
    $s  = roleRequired('vendor');
    $id = (int)($_GET['id'] ?? 0);
    if (!$id) jsonOut(['error' => 'Product ID required'], 400);
    $stmt = getDB()->prepare("DELETE FROM products WHERE id = ? AND vendor_id = ?");
    $stmt->execute([$id, $s['user_id']]);
    jsonOut(['message' => 'Product deleted']);
}

jsonOut(['error' => 'Method not allowed'], 405);
