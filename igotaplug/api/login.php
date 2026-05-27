<?php
session_start();
error_reporting(0);
ini_set('display_errors', 0);
header('Content-Type: application/json');

require_once 'C:/xampp/htdocs/igotaplug/config/db.php';

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    echo json_encode(['error' => 'Method not allowed.']);
    exit;
}

$email    = trim($_POST['email']    ?? '');
$password =      $_POST['password'] ?? '';

if ($email === '' || $password === '') {
    echo json_encode(['error' => 'Email and password are required.']);
    exit;
}

$pdo  = getDB();
$stmt = $pdo->prepare('SELECT id, name, email, password, role FROM users WHERE email = ?');
$stmt->execute([$email]);
$user = $stmt->fetch();

if (!$user || !password_verify($password, $user['password'])) {
    echo json_encode(['error' => 'Invalid email or password.']);
    exit;
}

$_SESSION['user_id']   = (int) $user['id'];
$_SESSION['user_role'] = $user['role'];
session_write_close();

// Redirect based on role
$redirectMap = [
    'admin'  => 'http://localhost/igotaplug/admin/dashboard.php',
    'seller' => 'http://localhost/igotaplug/seller_dashboard.php',
    'buyer'  => 'http://localhost/igotaplug/index.html',
];
$redirect = $redirectMap[$user['role']] ?? 'http://localhost/igotaplug/index.html';

echo json_encode(['success' => true, 'role' => $user['role'], 'redirect' => $redirect]);
exit;
