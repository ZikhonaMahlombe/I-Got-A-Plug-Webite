<?php
$pageTitle = 'Reviews & Ratings';
require_once 'admin_header.php';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $action   = $_POST['action']    ?? '';
    $reviewId = (int) ($_POST['review_id'] ?? 0);
    if ($action === 'delete' && $reviewId) {
        $pdo->prepare("DELETE FROM reviews WHERE id=?")->execute([$reviewId]);
        $success = 'Review deleted.';
    }
}

$reviews = $pdo->query(
    "SELECT r.*, 
            s.name AS seller_name,
            b.name AS buyer_name
     FROM reviews r
     JOIN users s ON s.id = r.seller_id
     JOIN users b ON b.id = r.buyer_id
     ORDER BY r.created_at DESC"
)->fetchAll();
?>

<?php if (isset($success)): ?><div class="alert alert-success"><?= $success ?></div><?php endif; ?>

<div class="card">
  <div class="card-header"><h3>All Reviews (<?= count($reviews) ?>)</h3></div>
  <div class="card-body">
    <?php if (empty($reviews)): ?>
    <div class="empty"><i class="ri-star-line"></i>No reviews yet.</div>
    <?php else: ?>
    <table>
      <thead>
        <tr>
          <th>Buyer</th>
          <th>Seller</th>
          <th>Rating</th>
          <th>Review</th>
          <th>Date</th>
          <th>Action</th>
        </tr>
      </thead>
      <tbody>
        <?php foreach ($reviews as $r): ?>
        <tr>
          <td><?= htmlspecialchars($r['buyer_name']) ?></td>
          <td><?= htmlspecialchars($r['seller_name']) ?></td>
          <td>
            <?php for ($i=1; $i<=5; $i++): ?>
            <span style="color:<?= $i<=$r['rating'] ? '#f0b429' : '#333' ?>;">★</span>
            <?php endfor; ?>
            <span style="color:#888;font-size:12px;"> <?= $r['rating'] ?>/5</span>
          </td>
          <td style="max-width:260px;word-break:break-word;"><?= htmlspecialchars($r['body'] ?? '—') ?></td>
          <td><?= date('d M Y', strtotime($r['created_at'])) ?></td>
          <td>
            <form method="POST" onsubmit="return confirm('Delete this review?')">
              <input type="hidden" name="action" value="delete">
              <input type="hidden" name="review_id" value="<?= $r['id'] ?>">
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
