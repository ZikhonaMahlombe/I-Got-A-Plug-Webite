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

// GET reviews for a seller 
if ($method === 'GET' && isset($_GET['seller_id'])) {
    $sellerId = (int) $_GET['seller_id'];
    $stmt = $pdo->prepare(
        "SELECT r.*, u.name AS buyer_name
         FROM reviews r JOIN users u ON u.id = r.buyer_id
         WHERE r.seller_id = ? ORDER BY r.created_at DESC"
    );
    $stmt->execute([$sellerId]);
    $reviews = $stmt->fetchAll();

    $avg = $pdo->prepare("SELECT AVG(rating), COUNT(*) FROM reviews WHERE seller_id=?");
    $avg->execute([$sellerId]);
    [$avgRating, $count] = $avg->fetch(PDO::FETCH_NUM);

    echo json_encode([
        'reviews'    => $reviews,
        'average'    => $avgRating ? round($avgRating, 1) : null,
        'total'      => (int) $count
    ]);
    exit;
}

//  POST submit review 
if ($method === 'POST') {
    $sellerId = (int) ($body['seller_id'] ?? 0);
    $rating   = (int) ($body['rating']    ?? 0);
    $reviewBody = trim($body['body'] ?? '');

    if (!$sellerId || $rating < 1 || $rating > 5) {
        echo json_encode(['error' => 'Valid seller and rating (1-5) are required.']); exit;
    }
    if ($sellerId === $userId) {
        echo json_encode(['error' => 'You cannot review yourself.']); exit;
    }

    // Check buyer has a completed order from this seller
    $stmt = $pdo->prepare(
        "SELECT COUNT(*) FROM orders o
         JOIN order_items oi ON oi.order_id = o.id
         WHERE o.buyer_id=? AND oi.seller_id=? AND o.status IN ('delivered','released')"
    );
    $stmt->execute([$userId, $sellerId]);
    if ($stmt->fetchColumn() == 0) {
        echo json_encode(['error' => 'You can only review sellers after a completed order.']); exit;
    }

    // Check not already reviewed
    $stmt = $pdo->prepare("SELECT id FROM reviews WHERE buyer_id=? AND seller_id=?");
    $stmt->execute([$userId, $sellerId]);
    if ($stmt->fetch()) {
        echo json_encode(['error' => 'You have already reviewed this seller.']); exit;
    }

    $pdo->prepare("INSERT INTO reviews (seller_id, buyer_id, rating, body) VALUES (?,?,?,?)")
        ->execute([$sellerId, $userId, $rating, $reviewBody ?: null]);

    // Update seller average in users table (optional cached value)
    echo json_encode(['success' => true, 'message' => 'Review submitted! Thank you.']);
    exit;
}

echo json_encode(['error' => 'Invalid request.']);
exit;
