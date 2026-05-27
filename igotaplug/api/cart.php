<?php

session_start();

error_reporting(0);
ini_set('display_errors', 0);
header('Content-Type: application/json');

require_once 'C:/xampp/htdocs/igotaplug/config/db.php';
require_once 'C:/xampp/htdocs/igotaplug/config/auth.php';

if (!isLoggedIn()) {
    echo json_encode(['error' => 'not_logged_in']);
    exit;
}

$pdo    = getDB();
$userId = $_SESSION['user_id'];
$method = $_SERVER['REQUEST_METHOD'];

// GET 
if ($method === 'GET') {
    $stmt = $pdo->prepare(
        'SELECT c.id, c.quantity,
                p.id AS product_id, p.title, p.price, p.image, p.stock,
                u.name AS seller_name
         FROM   cart c
         JOIN   products p ON p.id = c.product_id
         JOIN   users    u ON u.id = p.seller_id
         WHERE  c.user_id = ?
         ORDER  BY c.added_at DESC'
    );
    $stmt->execute([$userId]);
    $items = $stmt->fetchAll();
    $total = array_reduce($items, fn($c, $i) => $c + ($i['price'] * $i['quantity']), 0);
    echo json_encode(['items' => $items, 'total' => number_format($total, 2)]);
    exit;
}

$body = json_decode(file_get_contents('php://input'), true) ?? [];

//  POST — add item
if ($method === 'POST') {
    $productId = (int) ($body['product_id'] ?? 0);
    $quantity  = max(1, (int) ($body['quantity'] ?? 1));

    if ($productId <= 0) {
        echo json_encode(['error' => 'Invalid product.']);
        exit;
    }

    $stmt = $pdo->prepare('SELECT id, stock FROM products WHERE id = ? AND is_active = 1');
    $stmt->execute([$productId]);
    $product = $stmt->fetch();

    if (!$product) {
        echo json_encode(['error' => 'Product not found.']);
        exit;
    }
    if ($product['stock'] < $quantity) {
        echo json_encode(['error' => 'Insufficient stock.']);
        exit;
    }

    $pdo->prepare(
        'INSERT INTO cart (user_id, product_id, quantity)
         VALUES (?, ?, ?)
         ON DUPLICATE KEY UPDATE quantity = VALUES(quantity)'
    )->execute([$userId, $productId, $quantity]);

    echo json_encode(['success' => true]);
    exit;
}

//  DELETE — remove item
if ($method === 'DELETE') {
    $productId = (int) ($body['product_id'] ?? 0);
    $pdo->prepare('DELETE FROM cart WHERE user_id = ? AND product_id = ?')
        ->execute([$userId, $productId]);
    echo json_encode(['success' => true]);
    exit;
}

echo json_encode(['error' => 'Method not allowed.']);
exit;
