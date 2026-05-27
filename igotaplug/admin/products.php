<?php
$pageTitle = 'Products';
require_once 'admin_header.php';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $action    = $_POST['action']     ?? '';
    $productId = (int) ($_POST['product_id'] ?? 0);
    if ($action === 'delete' && $productId) {
        $pdo->prepare("DELETE FROM products WHERE id = ?")->execute([$productId]);
        $success = 'Product deleted.';
    }
    if ($action === 'toggle' && $productId) {
        $pdo->prepare("UPDATE products SET is_active = NOT is_active WHERE id = ?")->execute([$productId]);
        $success = 'Product status updated.';
    }
}

$search   = $_GET['q']        ?? '';
$category = $_GET['category'] ?? '';
$sql = "SELECT p.*, c.name AS category, u.name AS seller
        FROM products p
        JOIN categories c ON c.id = p.category_id
        JOIN users u ON u.id = p.seller_id WHERE 1=1";
$params = [];
if ($search)   { $sql .= " AND (p.title LIKE ? OR u.name LIKE ?)"; $params[] = "%$search%"; $params[] = "%$search%"; }
if ($category) { $sql .= " AND c.name = ?"; $params[] = $category; }
$sql .= " ORDER BY p.created_at DESC";
$stmt = $pdo->prepare($sql); $stmt->execute($params);
$products = $stmt->fetchAll();
$categories = $pdo->query("SELECT DISTINCT name FROM categories ORDER BY name")->fetchAll(PDO::FETCH_COLUMN);
?>

<?php if (isset($success)): ?><div class="alert alert-success"><?= $success ?></div><?php endif; ?>

<div class="card">
  <div class="card-header"><h3>All Products (<?= count($products) ?>)</h3></div>
  <div class="filter-bar">
    <form method="GET" style="display:flex;gap:10px;width:100%;">
      <input name="q" placeholder="Search title or seller…" value="<?= htmlspecialchars($search) ?>">
      <select name="category">
        <option value="">All Categories</option>
        <?php foreach ($categories as $cat): ?>
        <option value="<?= htmlspecialchars($cat) ?>" <?= $category===$cat ? 'selected' : '' ?>>
          <?= htmlspecialchars($cat) ?>
        </option>
        <?php endforeach; ?>
      </select>
      <button class="btn btn-primary" type="submit">Filter</button>
    </form>
  </div>
  <div class="card-body">
    <?php if (empty($products)): ?>
    <div class="empty"><i class="ri-store-line"></i>No products found.</div>
    <?php else: ?>
    <table>
      <thead>
        <tr>
          <th>Image</th>
          <th>Title</th>
          <th>Category</th>
          <th>Seller</th>
          <th>Price</th>
          <th>Stock</th>
          <th>Status</th>
          <th>Actions</th>
        </tr>
      </thead>
      <tbody>
        <?php foreach ($products as $p): ?>
        <tr>
          <td><img src="../<?= htmlspecialchars($p['image'] ?? 'images/placeholder.jpg') ?>"
               style="width:48px;height:48px;object-fit:cover;border-radius:5px;" alt=""></td>
          <td><?= htmlspecialchars($p['title']) ?></td>
          <td><?= htmlspecialchars($p['category']) ?></td>
          <td><?= htmlspecialchars($p['seller']) ?></td>
          <td>R <?= number_format($p['price'], 2) ?></td>
          <td><?= $p['stock'] ?></td>
          <td><span class="pill <?= $p['is_active'] ? 'pill-green' : 'pill-gray' ?>">
            <?= $p['is_active'] ? 'Active' : 'Hidden' ?></span></td>
          <td style="display:flex;gap:6px;">
            <form method="POST" style="display:inline;">
              <input type="hidden" name="action" value="toggle">
              <input type="hidden" name="product_id" value="<?= $p['id'] ?>">
              <button class="btn btn-primary btn-sm"><?= $p['is_active'] ? 'Hide' : 'Show' ?></button>
            </form>
            <form method="POST" style="display:inline;" onsubmit="return confirm('Delete this product?')">
              <input type="hidden" name="action" value="delete">
              <input type="hidden" name="product_id" value="<?= $p['id'] ?>">
              <button class="btn btn-danger btn-sm">Delete</button>
            </form>
          </td>
        </tr>
        <?php endforeach; ?>
      </tbody>
    </table>
    <?php endif; ?>
  </div>
</div>

<?php require_once 'admin_footer.php'; ?>
