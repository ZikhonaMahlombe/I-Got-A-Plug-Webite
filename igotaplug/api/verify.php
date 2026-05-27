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

//  GET verification status 
if ($method === 'GET') {
    $stmt = $pdo->prepare("SELECT * FROM verifications WHERE user_id=?");
    $stmt->execute([$userId]);
    $v = $stmt->fetch();
    echo json_encode($v ?: ['status' => 'not_submitted']);
    exit;
}

//  POST submit verification 
if ($method === 'POST') {
    if (empty($_FILES['photo']['tmp_name']) || empty($_FILES['id_doc']['tmp_name'])) {
        echo json_encode(['error' => 'Both a profile photo and ID document are required.']);
        exit;
    }

    $uploadDir = 'C:/xampp/htdocs/igotaplug/uploads/verifications/';
    if (!is_dir($uploadDir)) mkdir($uploadDir, 0755, true);

    $allowedImg = ['jpg','jpeg','png','webp'];
    $allowedDoc = ['jpg','jpeg','png','webp','pdf'];

    // Profile photo
    $photoExt = strtolower(pathinfo($_FILES['photo']['name'], PATHINFO_EXTENSION));
    if (!in_array($photoExt, $allowedImg)) {
        echo json_encode(['error' => 'Profile photo must be JPG, PNG or WebP.']); exit;
    }
    $photoName = "photo_{$userId}_" . uniqid() . ".$photoExt";
    move_uploaded_file($_FILES['photo']['tmp_name'], $uploadDir . $photoName);

    // ID document
    $docExt = strtolower(pathinfo($_FILES['id_doc']['name'], PATHINFO_EXTENSION));
    if (!in_array($docExt, $allowedDoc)) {
        echo json_encode(['error' => 'ID document must be JPG, PNG, WebP or PDF.']); exit;
    }
    $docName = "id_{$userId}_" . uniqid() . ".$docExt";
    move_uploaded_file($_FILES['id_doc']['tmp_name'], $uploadDir . $docName);

    $photoPath = "uploads/verifications/$photoName";
    $docPath   = "uploads/verifications/$docName";

    $pdo->prepare(
        "INSERT INTO verifications (user_id, photo_path, id_doc_path, status)
         VALUES (?, ?, ?, 'pending')
         ON DUPLICATE KEY UPDATE photo_path=?, id_doc_path=?, status='pending',
         rejection_note=NULL, submitted_at=NOW()"
    )->execute([$userId, $photoPath, $docPath, $photoPath, $docPath]);

    echo json_encode(['success' => true, 'message' => 'Verification submitted! We will review within 24 hours.']);
    exit;
}

echo json_encode(['error' => 'Invalid request.']);
exit;
