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
$body   = json_decode(file_get_contents('php://input'), true) ?? [];
$action  = $body['action']   ?? '';
$orderId = (int) ($body['order_id'] ?? 0);

if ($orderId <= 0) {
    echo json_encode(['error' => 'Invalid order.']);
    exit;
}

// Verify order belongs to this buyer
$stmt = $pdo->prepare('SELECT * FROM orders WHERE id = ? AND buyer_id = ?');
$stmt->execute([$orderId, $userId]);
$order = $stmt->fetch();

if (!$order) {
    echo json_encode(['error' => 'Order not found.']);
    exit;
}

//  CONFIRM DELIVERY → release funds 
if ($action === 'confirm_delivery') {
    if ($order['status'] !== 'paid_escrow' && $order['status'] !== 'shipped') {
        echo json_encode(['error' => 'Order is not in a deliverable state.']);
        exit;
    }
    $pdo->prepare(
        "UPDATE orders SET status = 'released', escrow_released_at = NOW() WHERE id = ?"
    )->execute([$orderId]);

    // In production: trigger payout to seller via PayFast split payments or manual EFT
    echo json_encode(['success' => true, 'message' => 'Delivery confirmed. Funds released to seller.']);
    exit;
}

//   RAISE DISPUTE → freeze funds 
if ($action === 'dispute') {
    $reason = trim($body['reason'] ?? '');
    if ($reason === '') {
        echo json_encode(['error' => 'Please provide a reason for the dispute.']);
        exit;
    }
    if ($order['status'] !== 'paid_escrow' && $order['status'] !== 'shipped') {
        echo json_encode(['error' => 'This order cannot be disputed at this stage.']);
        exit;
    }

    $pdo->prepare("UPDATE orders SET status = 'disputed', dispute_reason = ? WHERE id = ?")
        ->execute([$reason, $orderId]);

    $pdo->prepare(
        'INSERT INTO disputes (order_id, buyer_id, reason) VALUES (?, ?, ?)'
    )->execute([$orderId, $userId, $reason]);

    echo json_encode(['success' => true, 'message' => 'Dispute opened. Funds are frozen until resolved.']);
    exit;
}

echo json_encode(['error' => 'Invalid action.']);
exit;
