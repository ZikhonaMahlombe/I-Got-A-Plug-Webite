<?php
$pageTitle = 'Users';
require_once 'admin_header.php';


if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $action = $_POST['action'] ?? '';
    $userId = (int) ($_POST['user_id'] ?? 0);

    if ($action === 'delete' && $userId) {
        $pdo->prepare("DELETE FROM users WHERE id = ? AND role != 'admin'")->execute([$userId]);
        $success = 'User deleted.';
    }
    if ($action === 'change_role' && $userId) {
        $role = $_POST['role'] ?? '';
        if (in_array($role, ['buyer','seller','admin'])) {
            $pdo->prepare("UPDATE users SET role = ? WHERE id = ?")->execute([$role, $userId]);
            $success = 'Role updated.';
        }
    }
}

$search = $_GET['q'] ?? '';
$role   = $_GET['role'] ?? '';
$sql    = "SELECT * FROM users WHERE 1=1";
$params = [];
if ($search) { $sql .= " AND (name LIKE ? OR email LIKE ?)"; $params[] = "%$search%"; $params[] = "%$search%"; }
if ($role)   { $sql .= " AND role = ?"; $params[] = $role; }
$sql .= " ORDER BY created_at DESC";
$stmt = $pdo->prepare($sql); $stmt->execute($params);
$users = $stmt->fetchAll();
?>

<?php if (isset($success)): ?>
<div class="alert alert-success"><?= $success ?></div>
<?php endif; ?>

<div class="card">
  <div class="card-header">
    <h3>All Users (<?= count($users) ?>)</h3>
  </div>
  <div class="filter-bar">
    <form method="GET" style="display:flex;gap:10px;width:100%;">
      <input name="q" placeholder="Search name or email…" value="<?= htmlspecialchars($search) ?>">
      <select name="role">
        <option value="">All Roles</option>
        <option value="buyer"  <?= $role==='buyer'  ? 'selected' : '' ?>>Buyers</option>
        <option value="seller" <?= $role==='seller' ? 'selected' : '' ?>>Sellers</option>
        <option value="admin"  <?= $role==='admin'  ? 'selected' : '' ?>>Admins</option>
      </select>
      <button class="btn btn-primary" type="submit">Filter</button>
    </form>
  </div>
  <div class="card-body">
    <?php if (empty($users)): ?>
    <div class="empty"><i class="ri-team-line"></i>No users found.</div>
    <?php else: ?>
    <table>
      <thead>
        <tr>
          <th>ID</th>
          <th>Name</th>
          <th>Email</th>
          <th>Role</th>
          <th>Joined</th>
          <th>Actions</th>
        </tr>
      </thead>
      <tbody>
        <?php foreach ($users as $u): ?>
        <tr>
          <td>#<?= $u['id'] ?></td>
          <td><?= htmlspecialchars($u['name']) ?></td>
          <td><?= htmlspecialchars($u['email']) ?></td>
          <td>
            <form method="POST" style="display:inline;">
              <input type="hidden" name="action" value="change_role">
              <input type="hidden" name="user_id" value="<?= $u['id'] ?>">
              <select name="role" onchange="this.form.submit()" style="padding:3px 8px;background:#2a2a2a;border:1px solid #444;color:#fff;border-radius:4px;font-size:12px;">
                <option value="buyer"  <?= $u['role']==='buyer'  ? 'selected' : '' ?>>Buyer</option>
                <option value="seller" <?= $u['role']==='seller' ? 'selected' : '' ?>>Seller</option>
                <option value="admin"  <?= $u['role']==='admin'  ? 'selected' : '' ?>>Admin</option>
              </select>
            </form>
          </td>
          <td><?= date('d M Y', strtotime($u['created_at'])) ?></td>
          <td>
            <?php if ($u['role'] !== 'admin'): ?>
            <form method="POST" style="display:inline;"
                  onsubmit="return confirm('Delete this user?')">
              <input type="hidden" name="action" value="delete">
              <input type="hidden" name="user_id" value="<?= $u['id'] ?>">
              <button class="btn btn-danger btn-sm">Delete</button>
            </form>
            <?php endif; ?>
          </td>
        </tr>
        <?php endforeach; ?>
      </tbody>
    </table>
    <?php endif; ?>
  </div>
</div>

<?php require_once 'admin_footer.php'; ?>
