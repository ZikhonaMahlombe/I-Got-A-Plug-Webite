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

// GET offers for seller or buyer 
if ($method === 'GET') {
    $type = $_GET['type'] ?? 'buyer';
    if ($type === 'seller') {
        $stmt = $pdo->prepare(
            "SELECT o.*, p.title AS product_title, p.price AS original_price, p.image,
                    u.name AS buyer_name
             FROM offers o
             JOIN products p ON p.id = o.product_id
             JOIN users u ON u.id = o.buyer_id
             WHERE o.seller_id = ? ORDER BY o.created_at DESC"
        );
    } else {
        $stmt = $pdo->prepare(
            "SELECT o.*, p.title AS product_title, p.price AS original_price, p.image,
                    u.name AS seller_name
             FROM offers o
             JOIN products p ON p.id = o.product_id
             JOIN users u ON u.id = o.seller_id
             WHERE o.buyer_id = ? ORDER BY o.created_at DESC"
        );
    }
    $stmt->execute([$userId]);
    echo json_encode($stmt->fetchAll());
    exit;
}

//  POST make an offer 
if ($method === 'POST' && ($body['action'] ?? '') === 'make_offer') {
    $productId    = (int) ($body['product_id']    ?? 0);
    $offeredPrice = (float) ($body['offered_price'] ?? 0);
    $message      = trim($body['message'] ?? '');

    if (!$productId || $offeredPrice <= 0) {
        echo json_encode(['error' => 'Invalid product or price.']); exit;
    }

    $product = $pdo->prepare("SELECT id, seller_id, price FROM products WHERE id=? AND is_active=1");
    $product->execute([$productId]);
    $product = $product->fetch();
    if (!$product) { echo json_encode(['error' => 'Product not found.']); exit; }
    if ($product['seller_id'] == $userId) { echo json_encode(['error' => 'You cannot offer on your own product.']); exit; }
    if ($offeredPrice >= $product['price']) { echo json_encode(['error' => 'Offer must be less than the listed price.']); exit; }

    // Cancel any previous pending offer
    $pdo->prepare("UPDATE offers SET status='expired' WHERE product_id=? AND buyer_id=? AND status='pending'")
        ->execute([$productId, $userId]);

    $pdo->prepare(
        "INSERT INTO offers (product_id, buyer_id, seller_id, offered_price, message) VALUES (?,?,?,?,?)"
    )->execute([$productId, $userId, $product['seller_id'], $offeredPrice, $message ?: null]);

    echo json_encode(['success' => true, 'offer_id' => (int) $pdo->lastInsertId()]);
    exit;
}

//  POST seller responds to offer 
if ($method === 'POST' && in_array($body['action'] ?? '', ['accept','decline','counter'])) {
    $offerId = (int) ($body['offer_id'] ?? 0);
    $action  = $body['action'];

    $offer = $pdo->prepare("SELECT * FROM offers WHERE id=? AND seller_id=? AND status='pending'");
    $offer->execute([$offerId, $userId]);
    $offer = $offer->fetch();
    if (!$offer) { echo json_encode(['error' => 'Offer not found.']); exit; }

    if ($action === 'accept') {
        $pdo->prepare("UPDATE offers SET status='accepted' WHERE id=?")->execute([$offerId]);
        // Add to cart at offered price — we temporarily update product price
        // Instead we store in cart with a note; for simplicity add directly
        $pdo->prepare(
            "INSERT INTO cart (user_id, product_id, quantity) VALUES (?,?,1)
             ON DUPLICATE KEY UPDATE quantity=1"
        )->execute([$offer['buyer_id'], $offer['product_id']]);
        echo json_encode(['success' => true, 'message' => 'Offer accepted! Item added to buyer cart.']);
        exit;
    }

    if ($action === 'decline') {
        $pdo->prepare("UPDATE offers SET status='declined' WHERE id=?")->execute([$offerId]);
        echo json_encode(['success' => true, 'message' => 'Offer declined.']);
        exit;
    }

    if ($action === 'counter') {
        $counterPrice = (float) ($body['counter_price'] ?? 0);
        if ($counterPrice <= 0) { echo json_encode(['error' => 'Invalid counter price.']); exit; }
        $pdo->prepare("UPDATE offers SET status='countered', counter_price=? WHERE id=?")
            ->execute([$counterPrice, $offerId]);
        echo json_encode(['success' => true, 'message' => "Counter offer of R$counterPrice sent."]);
        exit;
    }
}

// POST buyer accepts counter offer 
if ($method === 'POST' && ($body['action'] ?? '') === 'accept_counter') {
    $offerId = (int) ($body['offer_id'] ?? 0);
    $offer = $pdo->prepare("SELECT * FROM offers WHERE id=? AND buyer_id=? AND status='countered'");
    $offer->execute([$offerId, $userId]);
    $offer = $offer->fetch();
    if (!$offer) { echo json_encode(['error' => 'Offer not found.']); exit; }

    $pdo->prepare("UPDATE offers SET status='accepted' WHERE id=?")->execute([$offerId]);
    $pdo->prepare("INSERT INTO cart (user_id, product_id, quantity) VALUES (?,?,1) ON DUPLICATE KEY UPDATE quantity=1")
        ->execute([$userId, $offer['product_id']]);
    echo json_encode(['success' => true, 'message' => 'Counter offer accepted! Item added to cart.']);
    exit;
}

echo json_encode(['error' => 'Invalid request.']);
exit;
