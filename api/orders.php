<?php
require_once '../config.php';
$method = $_SERVER['REQUEST_METHOD'];
$pdo    = getDB();

if ($method === 'GET') {
    $s    = authRequired();
    $role = $s['role'];
    $uid  = $s['user_id'];
    if ($role === 'customer') {
        $stmt = $pdo->prepare("SELECT o.*, u.name as driver_name_rel FROM orders o LEFT JOIN users u ON u.id = o.driver_id WHERE o.customer_id = ? ORDER BY o.created_at DESC");
        $stmt->execute([$uid]);
    } elseif ($role === 'vendor') {
        $stmt = $pdo->prepare("SELECT o.* FROM orders o WHERE o.vendor_id = ? ORDER BY o.created_at DESC");
        $stmt->execute([$uid]);
    } elseif ($role === 'driver') {
        $stmt = $pdo->prepare("SELECT o.* FROM orders o WHERE o.driver_id = ? ORDER BY o.created_at DESC");
        $stmt->execute([$uid]);
    } else { // admin
        $stmt = $pdo->query("SELECT o.* FROM orders o ORDER BY o.created_at DESC");
    }
    jsonOut($stmt->fetchAll());
}

if ($method === 'POST') {
    // Place order (customer)
    $s    = roleRequired('customer');
    $body = getBody();
    $productId = (int)($body['productId'] ?? 0);
    $qty       = (int)($body['quantity'] ?? 1);
    $address   = trim($body['deliveryAddress'] ?? '');
    if (!$productId || $qty < 1) jsonOut(['error' => 'Product and quantity required'], 400);
    if (!$address) jsonOut(['error' => 'Delivery address required'], 400);

    // Get product & vendor
    $prod = $pdo->prepare("SELECT p.*, u.name as vendor_name FROM products p JOIN users u ON u.id = p.vendor_id WHERE p.id = ?");
    $prod->execute([$productId]);
    $product = $prod->fetch();
    if (!$product) jsonOut(['error' => 'Product not found'], 404);
    if ($product['quantity'] < $qty) jsonOut(['error' => 'Insufficient stock'], 400);

    $total = $product['price'] * $qty;
    $ins   = $pdo->prepare("INSERT INTO orders (customer_id, vendor_id, product_id, quantity, total_amount, status, delivery_address, customer_name, product_name, vendor_name) VALUES (?,?,?,?,?,'pending',?,?,?,?)");
    $ins->execute([
        $s['user_id'], $product['vendor_id'], $productId, $qty, $total,
        $address, $s['name'], $product['product_name'], $product['vendor_name']
    ]);
    $orderId = (int)$pdo->lastInsertId();

    // Decrease stock
    $pdo->prepare("UPDATE products SET quantity = quantity - ? WHERE id = ?")->execute([$qty, $productId]);

    jsonOut(['message' => 'Order placed successfully', 'orderId' => $orderId], 201);
}

if ($method === 'PUT') {
    // Update order status (driver) or assign driver (vendor)
    $s      = authRequired();
    $id     = (int)($_GET['id'] ?? 0);
    $action = $_GET['action'] ?? 'status';
    $body   = getBody();

    if ($action === 'assign') {
        // Vendor assigns driver
        if ($s['role'] !== 'vendor') jsonOut(['error' => 'Forbidden'], 403);
        $driverId = (int)($body['driverId'] ?? 0);
        if (!$driverId) jsonOut(['error' => 'Driver ID required'], 400);

        // Get driver name
        $drv = $pdo->prepare("SELECT name FROM users WHERE id = ? AND role = 'driver' AND status = 'approved'");
        $drv->execute([$driverId]);
        $driver = $drv->fetch();
        if (!$driver) jsonOut(['error' => 'Driver not found'], 404);

        // Get order & check vendor ownership
        $ord = $pdo->prepare("SELECT * FROM orders WHERE id = ? AND vendor_id = ?");
        $ord->execute([$id, $s['user_id']]);
        $order = $ord->fetch();
        if (!$order) jsonOut(['error' => 'Order not found'], 404);

        // Check vendor wallet balance (needs > 0 to cover 2% commission)
        $wal = $pdo->prepare("SELECT balance FROM vendor_wallet WHERE vendor_id = ?");
        $wal->execute([$s['user_id']]);
        $wallet = $wal->fetch();
        if (!$wallet || $wallet['balance'] <= 0) {
            jsonOut(['error' => 'Insufficient wallet balance. Please fund your wallet first.'], 400);
        }

        // Deduct 2% commission
        $commission = round($order['total_amount'] * 0.02, 2);
        $vendorAmt  = $order['total_amount'] - $commission;
        $pdo->prepare("UPDATE vendor_wallet SET balance = balance - ? WHERE vendor_id = ?")->execute([$commission, $s['user_id']]);
        $pdo->prepare("INSERT INTO wallet_transactions (vendor_id, amount, type, description) VALUES (?,?,'debit',?)")
            ->execute([$s['user_id'], $commission, "2% commission on Order #$id"]);
        $pdo->prepare("INSERT INTO transactions (order_id, amount, commission, vendor_amount) VALUES (?,?,?,?)")
            ->execute([$id, $order['total_amount'], $commission, $vendorAmt]);

        // Assign driver
        $pdo->prepare("UPDATE orders SET driver_id=?, driver_name=?, status='driver_assigned' WHERE id=?")
            ->execute([$driverId, $driver['name'], $id]);

        jsonOut(['message' => 'Driver assigned successfully']);
    } else {
        // Driver updates status
        if ($s['role'] !== 'driver') jsonOut(['error' => 'Forbidden'], 403);
        $newStatus = $body['status'] ?? '';
        $allowed   = ['on_transit', 'delivered'];
        if (!in_array($newStatus, $allowed)) jsonOut(['error' => 'Invalid status'], 400);

        $pdo->prepare("UPDATE orders SET status=? WHERE id=? AND driver_id=?")
            ->execute([$newStatus, $id, $s['user_id']]);
        jsonOut(['message' => 'Status updated']);
    }
}

jsonOut(['error' => 'Method not allowed'], 405);
