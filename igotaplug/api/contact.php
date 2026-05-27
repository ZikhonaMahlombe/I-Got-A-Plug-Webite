<?php


require_once 'C:/xampp/htdocs/igotaplug/config/db.php';
require_once 'C:/xampp/htdocs/igotaplug/config/auth.php';

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    jsonResponse(['error' => 'Method not allowed.'], 405);
}

$name    = trim($_POST['name']    ?? '');
$email   = trim($_POST['email']   ?? '');
$phone   = trim($_POST['phone']   ?? '');
$message = trim($_POST['message'] ?? '');

$errors = [];
if ($name === '')                               $errors[] = 'Name is required.';
if (!filter_var($email, FILTER_VALIDATE_EMAIL)) $errors[] = 'Valid email is required.';
if ($message === '')                            $errors[] = 'Message is required.';

if ($errors) {
    jsonResponse(['error' => implode(' ', $errors)], 422);
}

$pdo  = getDB();
$stmt = $pdo->prepare(
    'INSERT INTO contact_messages (name, email, phone, message) VALUES (?, ?, ?, ?)'
);
$stmt->execute([$name, $email, $phone ?: null, $message]);

// Optional: send an email notification here using mail() or PHPMailer

jsonResponse(['success' => true, 'message' => 'Thank you! We will be in touch shortly.']);
