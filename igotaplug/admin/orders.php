<?php
$pageTitle = 'Orders & Escrow';
require_once 'admin_header.php';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $action  = $_POST['action']   ?? '';
    $orderId = (int) ($_POST['order_id'] ?? 0);
    if ($action === 'update_status' && $orderId) {
        $status = $_POST['status'] ?? '';
        $allowed = ['pending','paid_escrow','shipped','delivered','released','disputed','refunded','cancelled'];
        if (in_array($status, $allowed)) {
            $pdo->prepare("UPDATE orders SET status = ? WHERE id = ?")->execute([$status, $orderId]);
            $success = "Order #$orderId status updated to $status.";
        }
    }
}

$status = $_GET['status'] ?? '';
$sql = "SELECT o.*, u.name AS buyer_name, u.email AS buyer_email
        FROM orders o JOIN users u ON u.id = o.buyer_id WHERE 1=1";
$params = [];
if ($status) { $sql .= " AND o.status = ?"; $params[] = $status; }
$sql .= " ORDER BY o.created_at DESC";
$stmt = $pdo->prepare($sql); $stmt->execute($params);
$orders = $stmt->fetchAll();

$statusPills = ['pending'=>'pill-gray','paid_escrow'=>'pill-blue','shipped'=>'pill-yellow',
                'delivered'=>'pill-green','released'=>'pill-green','disputed'=>'pill-red',
                'refunded'=>'pill-red','cancelled'=>'pill-gray'];
?>

<?php if (isset($success)): ?><div class="alert alert-success"><?= $success ?></div><?php endif; ?>

<div class="card">
  <div class="card-header"><h3>All Orders (<?= count($orders) ?>)</h3></div>
  <div class="filter-bar">
    <form method="GET" style="display:flex;gap:10px;">
      <select name="status">
        <option value="">All Statuses</option>
        <?php foreach (array_keys($statusPills) as $s): ?>
        <option value="<?= $s ?>" <?= $status===$s ? 'selected' : '' ?>><?= ucfirst(str_replace('_',' ',$s)) ?></option>
        <?php endforeach; ?>
      </select>
      <button class="btn btn-primary" type="submit">Filter</button>
    </form>
  </div>
  <div class="card-body">
    <?php if (empty($orders)): ?>
    <div class="empty"><i class="ri-shopping-bag-line"></i>No orders found.</div>
    <?php else: ?>
    <table>
      <thead><tr><th>#</th><th>Buyer</th><th>Total</th><th>Status</th><th>Date</th><th>Update Status</th></tr></thead>
      <tbody>
        <?php foreach ($orders as $o): ?>
        <tr>
          <td>#<?= $o['id'] ?></td>
          <td>
            <div><?= htmlspecialchars($o['buyer_name']) ?></div>
            <div style="font-size:11px;color:#555;"><?= htmlspecialchars($o['buyer_email']) ?></div>
          </td>
          <td>R <?= number_format($o['total'], 2) ?></td>
          <td><span class="pill <?= $statusPills[$o['status']] ?? 'pill-gray' ?>">
            <?= ucfirst(str_replace('_',' ',$o['status'])) ?></span></td>
          <td><?= date('d M Y', strtotime($o['created_at'])) ?></td>
          <td>
            <form method="POST" style="display:flex;gap:6px;align-items:center;">
              <input type="hidden" name="action" value="update_status">
              <input type="hidden" name="order_id" value="<?= $o['id'] ?>">
              <select name="status" style="padding:4px 8px;background:#2a2a2a;border:1px solid #444;color:#fff;border-radius:4px;font-size:12px;">
                <?php foreach (array_keys($statusPills) as $s): ?>
                <option value="<?= $s ?>" <?= $o['status']===$s ? 'selected' : '' ?>>
                  <?= ucfirst(str_replace('_',' ',$s)) ?>
                </option>
                <?php endforeach; ?>
              </select>
              <button class="btn btn-primary btn-sm">Save</button>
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
