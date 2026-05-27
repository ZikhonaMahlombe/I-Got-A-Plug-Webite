<?php
$pageTitle = 'Disputes';
require_once 'admin_header.php';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $action     = $_POST['action']     ?? '';
    $disputeId  = (int) ($_POST['dispute_id'] ?? 0);
    $orderId    = (int) ($_POST['order_id']   ?? 0);

    if ($action === 'resolve_buyer' && $disputeId) {
        $pdo->prepare("UPDATE disputes SET status='resolved_buyer', resolved_at=NOW() WHERE id=?")->execute([$disputeId]);
        $pdo->prepare("UPDATE orders SET status='refunded' WHERE id=?")->execute([$orderId]);
        $success = 'Dispute resolved in favour of buyer. Order marked as refunded.';
    }
    if ($action === 'resolve_seller' && $disputeId) {
        $pdo->prepare("UPDATE disputes SET status='resolved_seller', resolved_at=NOW() WHERE id=?")->execute([$disputeId]);
        $pdo->prepare("UPDATE orders SET status='released' WHERE id=?")->execute([$orderId]);
        $success = 'Dispute resolved in favour of seller. Funds released.';
    }
}

$disputes = $pdo->query(
    "SELECT d.*, o.total, o.shipping_name, o.status AS order_status,
            u.name AS buyer_name, u.email AS buyer_email
     FROM disputes d
     JOIN orders o ON o.id = d.order_id
     JOIN users  u ON u.id = d.buyer_id
     ORDER BY d.created_at DESC"
)->fetchAll();
?>

<?php if (isset($success)): ?><div class="alert alert-success"><?= $success ?></div><?php endif; ?>

<div class="card">
  <div class="card-header"><h3>Disputes (<?= count($disputes) ?>)</h3></div>
  <div class="card-body">
    <?php if (empty($disputes)): ?>
    <div class="empty"><i class="ri-alarm-warning-line"></i>No disputes found.</div>
    <?php else: ?>
    <table>
      <thead>
        <tr>
          <th>ID</th>
          <th>Order</th>
          <th>Buyer</th>
          <th>Reason</th>
          <th>Amount</th>
          <th>Status</th>
          <th>Date</th>
          <th>Actions</th>
        </tr></thead>
      <tbody>
        <?php foreach ($disputes as $d): ?>
        <tr>
          <td>#<?= $d['id'] ?></td>
          <td>Order #<?= $d['order_id'] ?></td>
          <td>
            <div><?= htmlspecialchars($d['buyer_name']) ?></div>
            <div style="font-size:11px;color:#555;"><?= htmlspecialchars($d['buyer_email']) ?></div>
          </td>
          <td style="max-width:220px;word-break:break-word;"><?= htmlspecialchars($d['reason']) ?></td>
          <td>R <?= number_format($d['total'], 2) ?></td>
          <td><?php
            $pills = ['open'=>'pill-red','resolved_buyer'=>'pill-green','resolved_seller'=>'pill-yellow'];
            echo "<span class='pill ".($pills[$d['status']] ?? 'pill-gray')."'>".ucfirst(str_replace('_',' ',$d['status']))."</span>";
          ?></td>
          <td><?= date('d M Y', strtotime($d['created_at'])) ?></td>
          <td>
            <?php if ($d['status'] === 'open'): ?>
            <form method="POST" style="display:flex;flex-direction:column;gap:4px;">
              <input type="hidden" name="dispute_id" value="<?= $d['id'] ?>">
              <input type="hidden" name="order_id"   value="<?= $d['order_id'] ?>">
              <button name="action" value="resolve_buyer"  class="btn btn-primary btn-sm">Refund Buyer</button>
              <button name="action" value="resolve_seller" class="btn btn-sm" style="background:#555;color:#fff;">Release to Seller</button>
            </form>
            <?php else: ?>
            <span style="color:#555;font-size:12px;">Resolved</span>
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
