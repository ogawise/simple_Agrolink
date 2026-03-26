<?php
require_once '../config.php';
$method = $_SERVER['REQUEST_METHOD'];
$s      = roleRequired('vendor');
$pdo    = getDB();

if ($method === 'GET') {
    $wal = $pdo->prepare("SELECT balance FROM vendor_wallet WHERE vendor_id = ?");
    $wal->execute([$s['user_id']]);
    $wallet = $wal->fetch() ?? ['balance' => 0];

    $txns = $pdo->prepare("SELECT * FROM wallet_transactions WHERE vendor_id = ? ORDER BY created_at DESC LIMIT 20");
    $txns->execute([$s['user_id']]);

    jsonOut(['balance' => (float)$wallet['balance'], 'transactions' => $txns->fetchAll()]);
}

if ($method === 'POST') {
    $body   = getBody();
    $amount = (float)($body['amount'] ?? 0);
    $phone  = trim($body['phoneNumber'] ?? '');
    $type   = $body['type'] ?? 'fund'; // 'fund' or 'withdraw'
    
    if ($amount < 500) jsonOut(['error' => 'Minimum amount is 500 FCFA'], 400);
    if (!$phone) jsonOut(['error' => 'Phone number required'], 400);

    // Ensure wallet exists
    $pdo->prepare("INSERT IGNORE INTO vendor_wallet (vendor_id, balance) VALUES (?,0)")->execute([$s['user_id']]);
    
    // Get current balance
    $bal = $pdo->prepare("SELECT balance FROM vendor_wallet WHERE vendor_id = ?");
    $bal->execute([$s['user_id']]);
    $currentBalance = (float)($bal->fetch()['balance'] ?? 0);
    
    if ($type === 'withdraw') {
        // Check sufficient balance
        if ($amount > $currentBalance) jsonOut(['error' => 'Insufficient balance'], 400);
        
        // Withdraw funds
        $pdo->prepare("UPDATE vendor_wallet SET balance = balance - ? WHERE vendor_id = ?")->execute([$amount, $s['user_id']]);
        $pdo->prepare("INSERT INTO wallet_transactions (vendor_id, amount, type, description) VALUES (?,?,'debit',?)")
            ->execute([$s['user_id'], $amount, "Mobile Money withdrawal to $phone"]);
        
        jsonOut(['message' => 'Withdrawal processed successfully', 'amount' => $amount]);
    } else {
        // Fund wallet
        $pdo->prepare("UPDATE vendor_wallet SET balance = balance + ? WHERE vendor_id = ?")->execute([$amount, $s['user_id']]);
        $pdo->prepare("INSERT INTO wallet_transactions (vendor_id, amount, type, description) VALUES (?,?,'credit',?)")
            ->execute([$s['user_id'], $amount, "Mobile Money top-up from $phone"]);
        
        jsonOut(['message' => 'Wallet funded successfully', 'amount' => $amount]);
    }
}

jsonOut(['error' => 'Method not allowed'], 405);
