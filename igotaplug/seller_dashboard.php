<?php
// Seller's product management dashboard
require_once __DIR__ . '/config/auth.php';
requireRole('seller', 'Sign_Up.html');

$user = currentUser();
$pdo  = getDB();

$stmt = $pdo->prepare(
    'SELECT p.id, p.title, p.price, p.stock, p.is_active, c.name AS category
     FROM   products p
     JOIN   categories c ON c.id = p.category_id
     WHERE  p.seller_id = ?
     ORDER  BY p.created_at DESC'
);
$stmt->execute([$user['id']]);
$products = $stmt->fetchAll();

$catStmt = $pdo->query('SELECT id, name FROM categories ORDER BY name');
$categories = $catStmt->fetchAll();
?>
<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title>Seller Dashboard — I Got A Plug</title>
  <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/remixicon@4.5.0/fonts/remixicon.css">
  <link rel="stylesheet" href="style.css">
  <style>
    .dashboard-wrap { 
    max-width: 1100px; 
    margin: 80px auto; 
    padding: 0 16px; 
  }
    .dash-heading    { 
      color: var(--primary-color); 
      margin-bottom: 24px; 
    }
    .add-product-form { 
      background:#1a1a1a; 
      padding:24px; 
      border-radius:8px; 
      margin-bottom:40px; 
    }
    .add-product-form h3 { 
      color:var(--primary-color); 
      margin-bottom:16px; 
    }
    .form-row   { 
      display:grid; 
      grid-template-columns:1fr 1fr; 
      gap:12px; 
    }
    .form-row.full { 
      grid-template-columns:1fr; 
    }
    label       { 
      display:block; 
      color:#ccc; 
      font-size:13px; 
      margin-bottom:4px; 
    }
    input, select, textarea { 
      width:100%; 
      padding:10px; 
      border-radius:4px; 
      border:1px solid #444;
      background:#2a2a2a; 
      color:#fff; 
      font-family:inherit; 
    }
    .btn-primary { 
      margin-top:16px; 
      padding:10px 24px; 
      background:var(--primary-color);
      border:none; 
      border-radius:4px; 
      font-weight:600; 
      cursor:pointer; 
    }
    .products-table { 
      width:100%; 
      border-collapse:collapse; 
    }
    .products-table th, .products-table td { 
      padding:12px; 
      text-align:left;
      border-bottom:1px solid #333; 
      color:#ccc; 
      font-size:14px; 
    }
    .products-table th { 
      color:var(--primary-color); 
    }
    .badge-active   { 
      color:#4caf50; 
    }
    .badge-inactive { 
      color:#f44336; 
    }
    .btn-delete { 
      background:#c0392b; 
      color:#fff; 
      border:none; 
      border-radius:4px;
      padding:6px 12px; 
      cursor:pointer; 
      font-size:12px; 
    }
    .feedback { 
      padding:12px; 
      border-radius:4px; 
      margin-bottom:16px; 
      display:none; 
    }
    .feedback.success { 
      background:#1e4d2b; 
      color:#a8e6b8; 
      display:block; 
    }
    .feedback.error   { 
      background:#4d1e1e; 
      color:#e6a8a8; 
      display:block; 
    }
  </style>
</head>
<body>
  <!-- Nav -->
  <nav>
    <div class="nav-header">
      <div class="nav-logo"><a href="#"><img src="Logo/NameLogo.png" alt="Logo"></a></div>
      <div class="nav-menubtn" id="menu-btn"><i class="ri-menu-4-line"></i></div>
    </div>
    <ul class="nav-links" id="nav-links">
      <li><a href="index.html">Home</a></li>
      <li><a href="Categories.html">Categories</a></li>
      <li><a href="Sellers.html">Sellers</a></li>
      <li><a href="Contact_Us.html">Contact Us</a></li>
      <li><a href="api/logout.php">Logout (<?= htmlspecialchars($user['name']) ?>)</a></li>
    </ul>
  </nav>

  <div class="dashboard-wrap">
    <h2 class="dash-heading">Seller Dashboard</h2>

    <div id="feedback" class="feedback"></div>

    <!-- Adding or Editing Product Form -->
    <div class="add-product-form">
      <h3>Add a New Listing</h3>
      <form id="product-form" enctype="multipart/form-data">
        <input type="hidden" id="product-id" name="id" value="">

        <div class="form-row">
          <div>
            <label>Title *</label>
            <input type="text" name="title" id="p-title" required>
          </div>
          <div>
            <label>Category *</label>
            <select name="category_id" id="p-category" required>
              <option value="">— select —</option>
              <?php foreach ($categories as $cat): ?>
              <option value="<?= $cat['id'] ?>"><?= htmlspecialchars($cat['name']) ?></option>
              <?php endforeach; ?>
            </select>
          </div>
        </div>

        <div class="form-row">
          <div>
            <label>Price (R) *</label>
            <input type="number" name="price" id="p-price" min="1" step="0.01" required>
          </div>
          <div>
            <label>Stock *</label>
            <input type="number" name="stock" id="p-stock" min="1" value="1" required>
          </div>
        </div>

        <div class="form-row">
          <div>
            <label>Condition</label>
            <input type="text" name="condition" id="p-condition" placeholder="e.g. Like new · Size M">
          </div>
          <div>
            <label>Product Image</label>
            <input type="file" name="image" id="p-image" accept="image/*">
          </div>
        </div>

        <div class="form-row full">
          <div>
            <label>Description</label>
            <textarea name="description" id="p-desc" rows="3"></textarea>
          </div>
        </div>

        <button type="submit" class="btn-primary" id="submit-btn">Add Listing</button>
        <button type="button" class="btn-primary" id="cancel-edit-btn"
                style="display:none;background:#555;margin-left:8px;">Cancel Edit</button>
      </form>
    </div>

    <!-- Product table -->
    <h3 style="color:var(--primary-color);margin-bottom:16px;">Your Listings</h3>
    <table class="products-table">
      <thead>
        <tr><th>Title</th><th>Category</th><th>Price</th><th>Stock</th><th>Status</th><th>Actions</th></tr>
      </thead>
      <tbody id="product-tbody">
        <?php foreach ($products as $p): ?>
        <tr id="row-<?= $p['id'] ?>">
          <td><?= htmlspecialchars($p['title']) ?></td>
          <td><?= htmlspecialchars($p['category']) ?></td>
          <td>R <?= number_format($p['price'], 2) ?></td>
          <td><?= $p['stock'] ?></td>
          <td class="<?= $p['is_active'] ? 'badge-active' : 'badge-inactive' ?>">
            <?= $p['is_active'] ? 'Active' : 'Hidden' ?>
          </td>
          <td>
            <button onclick="deleteProduct(<?= $p['id'] ?>)" class="btn-delete">Delete</button>
          </td>
        </tr>
        <?php endforeach; ?>
        <?php if (empty($products)): ?>
        <tr><td colspan="6" style="text-align:center;color:#888;">No listings yet.</td></tr>
        <?php endif; ?>
      </tbody>
    </table>
  </div>

  <script src="main.js"></script>
  <script>
    const form       = document.getElementById('product-form');
    const feedback   = document.getElementById('feedback');
    const submitBtn  = document.getElementById('submit-btn');
    const cancelBtn  = document.getElementById('cancel-edit-btn');

    function showFeedback(msg, type = 'success') {
      feedback.textContent = msg;
      feedback.className   = `feedback ${type}`;
      setTimeout(() => feedback.className = 'feedback', 4000);
    }

    form.addEventListener('submit', async (e) => {
      e.preventDefault();
      submitBtn.disabled = true;
      const data = new FormData(form);

      try {
        const res  = await fetch('api/products.php', { method: 'POST', body: data });
        const json = await res.json();
        if (json.success) {
          showFeedback('Listing added! Refresh to see it in the table.');
          form.reset();
        } else {
          showFeedback(json.error || 'Something went wrong.', 'error');
        }
      } catch {
        showFeedback('Network error.', 'error');
      } finally {
        submitBtn.disabled = false;
      }
    });

    async function deleteProduct(id) {
      if (!confirm('Delete this listing?')) return;
      const res  = await fetch('api/products.php', {
        method: 'DELETE',
        headers: { 'Content-Type': 'application/json' },
        body: JSON.stringify({ id })
      });
      const json = await res.json();
      if (json.success) {
        document.getElementById(`row-${id}`)?.remove();
        showFeedback('Listing deleted.');
      } else {
        showFeedback(json.error || 'Could not delete.', 'error');
      }
    }
  </script>
</body>
</html>
