<?php
session_start();
error_reporting(0);
ini_set('display_errors', 0);
header('Content-Type: application/json');

require_once 'C:/xampp/htdocs/igotaplug/config/db.php';
require_once 'C:/xampp/htdocs/igotaplug/config/auth.php';

if (!isLoggedIn()) { echo json_encode(['error' => 'not_logged_in']); exit; }

$pdo    = getDB();
$userId = $_SESSION['user_id'];
$method = $_SERVER['REQUEST_METHOD'];
$body   = json_decode(file_get_contents('php://input'), true) ?? [];

//  GET conversations list
if ($method === 'GET' && isset($_GET['list'])) {
    $stmt = $pdo->prepare(
        "SELECT c.id, c.product_id, p.title AS product_title, p.image AS product_image,
                buyer.name AS buyer_name, seller.name AS seller_name,
                buyer.id AS buyer_id, seller.id AS seller_id,
                (SELECT body FROM messages WHERE conversation_id=c.id ORDER BY sent_at DESC LIMIT 1) AS last_message,
                (SELECT sent_at FROM messages WHERE conversation_id=c.id ORDER BY sent_at DESC LIMIT 1) AS last_at,
                (SELECT COUNT(*) FROM messages WHERE conversation_id=c.id AND is_read=0 AND sender_id != ?) AS unread
         FROM conversations c
         JOIN products p ON p.id = c.product_id
         JOIN users buyer  ON buyer.id  = c.buyer_id
         JOIN users seller ON seller.id = c.seller_id
         WHERE c.buyer_id = ? OR c.seller_id = ?
         ORDER BY last_at DESC"
    );
    $stmt->execute([$userId, $userId, $userId]);
    echo json_encode($stmt->fetchAll());
    exit;
}

//  GET messages in a conversation
if ($method === 'GET' && isset($_GET['conversation_id'])) {
    $convId = (int) $_GET['conversation_id'];

    // Verify user is part of conversation
    $conv = $pdo->prepare("SELECT * FROM conversations WHERE id=? AND (buyer_id=? OR seller_id=?)");
    $conv->execute([$convId, $userId, $userId]);
    if (!$conv->fetch()) { echo json_encode(['error' => 'Access denied.']); exit; }

    // Mark as read
    $pdo->prepare("UPDATE messages SET is_read=1 WHERE conversation_id=? AND sender_id != ?")
        ->execute([$convId, $userId]);

    $stmt = $pdo->prepare(
        "SELECT m.*, u.name AS sender_name FROM messages m
         JOIN users u ON u.id = m.sender_id
         WHERE m.conversation_id = ? ORDER BY m.sent_at ASC"
    );
    $stmt->execute([$convId]);
    echo json_encode($stmt->fetchAll());
    exit;
}

//  POST start or get conversation for a product  
if ($method === 'POST' && isset($body['start_conversation'])) {
    $productId = (int) ($body['product_id'] ?? 0);
    if (!$productId) { echo json_encode(['error' => 'Invalid product.']); exit; }

    $product = $pdo->prepare("SELECT seller_id FROM products WHERE id=?");
    $product->execute([$productId]);
    $product = $product->fetch();
    if (!$product) { echo json_encode(['error' => 'Product not found.']); exit; }

    $sellerId = $product['seller_id'];
    if ($sellerId == $userId) { echo json_encode(['error' => 'You cannot message yourself.']); exit; }

    // Get or create conversation
    $stmt = $pdo->prepare(
        "INSERT INTO conversations (product_id, buyer_id, seller_id) VALUES (?, ?, ?)
         ON DUPLICATE KEY UPDATE id=LAST_INSERT_ID(id)"
    );
    $stmt->execute([$productId, $userId, $sellerId]);
    $convId = (int) $pdo->lastInsertId();
    if (!$convId) {
        $stmt = $pdo->prepare("SELECT id FROM conversations WHERE product_id=? AND buyer_id=? AND seller_id=?");
        $stmt->execute([$productId, $userId, $sellerId]);
        $convId = (int) $stmt->fetchColumn();
    }
    echo json_encode(['success' => true, 'conversation_id' => $convId]);
    exit;
}

//  POST send message 
if ($method === 'POST' && isset($body['conversation_id'])) {
    $convId = (int) ($body['conversation_id'] ?? 0);
    $msgBody = trim($body['body'] ?? '');

    if (!$msgBody) { echo json_encode(['error' => 'Message cannot be empty.']); exit; }

    $conv = $pdo->prepare("SELECT * FROM conversations WHERE id=? AND (buyer_id=? OR seller_id=?)");
    $conv->execute([$convId, $userId, $userId]);
    if (!$conv->fetch()) { echo json_encode(['error' => 'Access denied.']); exit; }

    $pdo->prepare("INSERT INTO messages (conversation_id, sender_id, body) VALUES (?,?,?)")
        ->execute([$convId, $userId, $msgBody]);

    echo json_encode(['success' => true, 'message_id' => (int) $pdo->lastInsertId()]);
    exit;
}

echo json_encode(['error' => 'Invalid request.']);
exit;
