<?php
require_once 'config/db.php';

$hash = password_hash('Admin@1234', PASSWORD_BCRYPT);
$pdo  = getDB();

$stmt = $pdo->prepare("INSERT INTO users (name, email, password, role) 
    VALUES ('Site Admin', 'admin@igotaplug.com', ?, 'admin')
    ON DUPLICATE KEY UPDATE password = ?, role = 'admin'");
$stmt->execute([$hash, $hash]);

echo 'Admin account created! <a href="admin/admin_login.html">Go to login</a>';