<?php
require_once 'config/db.php';

$newPassword = 'Admin1234';
$hash = password_hash($newPassword, PASSWORD_BCRYPT);

$pdo = getDB();
$pdo->prepare("UPDATE users SET `password` = ? WHERE email = 'admin@igotaplug.com'")
    ->execute([$hash]);

// Verify it works
$stmt = $pdo->prepare("SELECT `password` FROM users WHERE email = 'admin@igotaplug.com'");
$stmt->execute();
$user = $stmt->fetch();

if (password_verify($newPassword, $user['password'])) {
    echo 'SUCCESS! Password set to: ' . $newPassword;
} else {
    echo 'FAILED - hash mismatch';
}