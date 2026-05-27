<?php
session_start();
error_reporting(0);
ini_set('display_errors', 0);
header('Content-Type: application/json');
require_once 'C:/xampp/htdocs/igotaplug/config/db.php';
require_once 'C:/xampp/htdocs/igotaplug/config/auth.php';

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    jsonResponse(['error' => 'Method not allowed.'], 405);
}

$name     = trim($_POST['name']     ?? '');
$email    = trim($_POST['email']    ?? '');
$password =      $_POST['password'] ?? '';
$role     =      $_POST['role']     ?? 'buyer';   // 'buyer' or 'seller'

// Validation
$errors = [];
if ($name === '')                         $errors[] = 'Name is required.';
if (!filter_var($email, FILTER_VALIDATE_EMAIL)) $errors[] = 'Valid email is required.';
if (strlen($password) < 8)               $errors[] = 'Password must be at least 8 characters.';
if (!in_array($role, ['buyer','seller'])) $role = 'buyer';

if ($errors) {
    jsonResponse(['error' => implode(' ', $errors)], 422);
}

$pdo = getDB();

// Duplicate email check
$stmt = $pdo->prepare('SELECT id FROM users WHERE email = ?');
$stmt->execute([$email]);
if ($stmt->fetch()) {
    jsonResponse(['error' => 'Email is already registered.'], 409);
}

$hash = password_hash($password, PASSWORD_BCRYPT);

$stmt = $pdo->prepare(
    'INSERT INTO users (name, email, password, role) VALUES (?, ?, ?, ?)'
);
$stmt->execute([$name, $email, $hash, $role]);

$_SESSION['user_id']   = (int) $pdo->lastInsertId();
$_SESSION['user_role'] = $role;

jsonResponse(['success' => true, 'redirect' => '/igotaplug/index.html']);
