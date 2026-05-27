<?php



require_once 'C:/xampp/htdocs/igotaplug/config/db.php';
require_once 'C:/xampp/htdocs/igotaplug/config/auth.php';

$pdo    = getDB();
$method = $_SERVER['REQUEST_METHOD'];

//  GET — public product listing 
if ($method === 'GET') {
    $categorySlug = $_GET['category'] ?? null;
    $sellerId     = isset($_GET['seller_id']) ? (int) $_GET['seller_id'] : null;
    $search       = $_GET['q'] ?? null;

    $sql    = 'SELECT p.id, p.title, p.price, p.`condition`, p.image, p.stock,
                      c.name AS category, u.name AS seller
               FROM   products p
               JOIN   categories c ON c.id = p.category_id
               JOIN   users      u ON u.id = p.seller_id
               WHERE  p.is_active = 1';
    $params = [];

    if ($categorySlug) {
        $sql     .= ' AND c.slug = ?';
        $params[] = $categorySlug;
    }
    if ($sellerId) {
        $sql     .= ' AND p.seller_id = ?';
        $params[] = $sellerId;
    }
    if ($search) {
        $sql     .= ' AND (p.title LIKE ? OR p.description LIKE ?)';
        $like     = "%{$search}%";
        $params[] = $like;
        $params[] = $like;
    }

    $sql .= ' ORDER BY p.created_at DESC LIMIT 100';

    $stmt = $pdo->prepare($sql);
    $stmt->execute($params);
    jsonResponse($stmt->fetchAll());
}

// All write operations require a seller session
requireRole('seller');

$sellerId = $_SESSION['user_id'];
$body     = json_decode(file_get_contents('php://input'), true) ?? [];

//  POST — create product 
if ($method === 'POST') {
    $title      = trim($_POST['title']       ?? $body['title']       ?? '');
    $categoryId = (int) ($_POST['category_id'] ?? $body['category_id'] ?? 0);
    $price      = (float) ($_POST['price']   ?? $body['price']       ?? 0);
    $condition  = trim($_POST['condition']   ?? $body['condition']   ?? '');
    $desc       = trim($_POST['description'] ?? $body['description'] ?? '');
    $stock      = max(1, (int) ($_POST['stock'] ?? $body['stock']   ?? 1));

    if ($title === '' || $categoryId <= 0 || $price <= 0) {
        jsonResponse(['error' => 'Title, category and price are required.'], 422);
    }

    // Handle image upload
    $imagePath = null;
    if (!empty($_FILES['image']['tmp_name'])) {
        $uploadDir = __DIR__ . '/../uploads/products/';
        if (!is_dir($uploadDir)) mkdir($uploadDir, 0755, true);
        $ext       = strtolower(pathinfo($_FILES['image']['name'], PATHINFO_EXTENSION));
        $allowed   = ['jpg','jpeg','png','webp'];
        if (!in_array($ext, $allowed)) {
            jsonResponse(['error' => 'Only JPG, PNG, and WebP images are allowed.'], 422);
        }
        $filename  = uniqid('prod_', true) . '.' . $ext;
        move_uploaded_file($_FILES['image']['tmp_name'], $uploadDir . $filename);
        $imagePath = 'uploads/products/' . $filename;
    }

    $stmt = $pdo->prepare(
        'INSERT INTO products (seller_id, category_id, title, description, price, `condition`, image, stock)
         VALUES (?, ?, ?, ?, ?, ?, ?, ?)'
    );
    $stmt->execute([$sellerId, $categoryId, $title, $desc, $price, $condition, $imagePath, $stock]);

    jsonResponse(['success' => true, 'product_id' => (int) $pdo->lastInsertId()]);
}

//  PUT — update product 
if ($method === 'PUT') {
    $productId = (int) ($body['id'] ?? 0);
    if ($productId <= 0) jsonResponse(['error' => 'Product ID required.'], 422);

    // Confirm ownership
    $stmt = $pdo->prepare('SELECT id FROM products WHERE id = ? AND seller_id = ?');
    $stmt->execute([$productId, $sellerId]);
    if (!$stmt->fetch()) jsonResponse(['error' => 'Product not found or access denied.'], 403);

    $fields = [];
    $params = [];
    $allowed = ['title','description','price','condition','stock','is_active','category_id'];
    foreach ($allowed as $field) {
        if (array_key_exists($field, $body)) {
            $fields[] = "`{$field}` = ?";
            $params[] = $body[$field];
        }
    }
    if (empty($fields)) jsonResponse(['error' => 'Nothing to update.'], 422);

    $params[] = $productId;
    $params[] = $sellerId;
    $pdo->prepare('UPDATE products SET ' . implode(', ', $fields) . ' WHERE id = ? AND seller_id = ?')
        ->execute($params);

    jsonResponse(['success' => true]);
}

//  DELETE — remove product 
if ($method === 'DELETE') {
    $productId = (int) ($body['id'] ?? 0);
    if ($productId <= 0) jsonResponse(['error' => 'Product ID required.'], 422);

    $stmt = $pdo->prepare('DELETE FROM products WHERE id = ? AND seller_id = ?');
    $stmt->execute([$productId, $sellerId]);

    if ($stmt->rowCount() === 0) {
        jsonResponse(['error' => 'Product not found or access denied.'], 403);
    }
    jsonResponse(['success' => true]);
}

jsonResponse(['error' => 'Method not allowed.'], 405);
