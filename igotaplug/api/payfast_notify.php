<?php

// PayFast calls this server-to-server after payment completes
session_start();
require_once 'C:/xampp/htdocs/igotaplug/config/db.php';

// Log for debugging
file_put_contents(
    'C:/xampp/htdocs/igotaplug/payfast_log.txt',
    date('Y-m-d H:i:s') . ' ' . json_encode($_POST) . PHP_EOL,
    FILE_APPEND
);

$paymentStatus  = $_POST['payment_status']  ?? '';
$mPaymentId     = $_POST['m_payment_id']    ?? '';
$payfastPayId   = $_POST['pf_payment_id']   ?? '';

// Extract order ID
$orderId = (int) str_replace('order_', '', $mPaymentId);

if ($paymentStatus === 'COMPLETE' && $orderId > 0) {
    $pdo = getDB();
    // Mark as paid — funds held in escrow
    $pdo->prepare(
        "UPDATE orders SET status = 'paid_escrow', payfast_payment_id = ? WHERE id = ? AND status = 'pending'"
    )->execute([$payfastPayId, $orderId]);
}

http_response_code(200);
echo 'OK';
