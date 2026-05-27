<?php


require_once 'C:/xampp/htdocs/igotaplug/config/db.php';
require_once 'C:/xampp/htdocs/igotaplug/config/auth.php';

requireLogin();

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    jsonResponse(['error' => 'Method not allowed.'], 405);
}

$body         = json_decode(file_get_contents('php://input'), true) ?? [];
$shippingName = trim($body['shipping_name'] ?? '');
$shippingAddr = trim($body['shipping_address'] ?? '');

if ($shippingName === '' || $shippingAddr === '') {
    jsonResponse(['error' => 'Shipping name and address are required.'], 422);
}

$pdo    = getDB();
$userId = $_SESSION['user_id'];

// Fetch cart
$stmt = $pdo->prepare(
    'SELECT c.quantity, p.id AS product_id, p.seller_id, p.price, p.stock
     FROM   cart c
     JOIN   products p ON p.id = c.product_id
     WHERE  c.user_id = ? AND p.is_active = 1'
);
$stmt->execute([$userId]);
$cartItems = $stmt->fetchAll();

if (empty($cartItems)) {
    jsonResponse(['error' => 'Your cart is empty.'], 400);
}

// Validate stock
foreach ($cartItems as $item) {
    if ($item['stock'] < $item['quantity']) {
        jsonResponse(['error' => "Insufficient stock for product #{$item['product_id']}."], 409);
    }
}

$total = array_reduce($cartItems, fn($c, $i) => $c + ($i['price'] * $i['quantity']), 0);

//  Transaction 
$pdo->beginTransaction();
try {
    // Create order
    $stmt = $pdo->prepare(
        'INSERT INTO orders (buyer_id, total, shipping_name, shipping_addr)
         VALUES (?, ?, ?, ?)'
    );
    $stmt->execute([$userId, $total, $shippingName, $shippingAddr]);
    $orderId = (int) $pdo->lastInsertId();

    // Insert order items & decrement stock
    $insertItem = $pdo->prepare(
        'INSERT INTO order_items (order_id, product_id, seller_id, quantity, unit_price)
         VALUES (?, ?, ?, ?, ?)'
    );
    $decrStock = $pdo->prepare(
        'UPDATE products SET stock = stock - ? WHERE id = ?'
    );

    foreach ($cartItems as $item) {
        $insertItem->execute([
            $orderId,
            $item['product_id'],
            $item['seller_id'],
            $item['quantity'],
            $item['price'],
        ]);
        $decrStock->execute([$item['quantity'], $item['product_id']]);
    }

    // Clear cart
    $pdo->prepare('DELETE FROM cart WHERE user_id = ?')->execute([$userId]);

    $pdo->commit();
} catch (Throwable $e) {
    $pdo->rollBack();
    jsonResponse(['error' => 'Order could not be placed. Please try again.'], 500);
}

jsonResponse(['success' => true, 'order_id' => $orderId, 'total' => number_format($total, 2)]);
