<?php
$pageTitle = 'Verifications';
require_once 'admin_header.php';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $action = $_POST['action'] ?? '';
    $userId = (int) ($_POST['user_id'] ?? 0);
    $note   = trim($_POST['note'] ?? '');

    if ($action === 'approve' && $userId) {
        $pdo->prepare("UPDATE verifications SET status='approved', reviewed_at=NOW() WHERE user_id=?")->execute([$userId]);
        $pdo->prepare("UPDATE users SET is_verified=1 WHERE id=?")->execute([$userId]);
        $success = 'User verified and approved.';
    }
    if ($action === 'reject' && $userId) {
        $pdo->prepare("UPDATE verifications SET status='rejected', rejection_note=?, reviewed_at=NOW() WHERE user_id=?")->execute([$note ?: 'Documents unclear. Please resubmit.', $userId]);
        $pdo->prepare("UPDATE users SET is_verified=0 WHERE id=?")->execute([$userId]);
        $success = 'Verification rejected.';
    }
}

$filter = $_GET['filter'] ?? 'pending';
$verifications = $pdo->prepare(
    "SELECT v.*, u.name, u.email, u.role FROM verifications v
     JOIN users u ON u.id = v.user_id
     WHERE v.status = ? ORDER BY v.submitted_at DESC"
);
$verifications->execute([$filter]);
$verifications = $verifications->fetchAll();

$counts = [];
foreach (['pending','approved','rejected'] as $s) {
    $counts[$s] = $pdo->prepare("SELECT COUNT(*) FROM verifications WHERE status=?");
    $counts[$s]->execute([$s]);
    $counts[$s] = $counts[$s]->fetchColumn();
}
?>

<?php if (isset($success)): ?><div class="alert alert-success"><?= $success ?></div><?php endif; ?>

<div style="display:flex;gap:10px;margin-bottom:20px;">
  <?php foreach (['pending'=>'pill-yellow','approved'=>'pill-green','rejected'=>'pill-red'] as $s => $cls): ?>
  <a href="?filter=<?= $s ?>"
     style="padding:8px 16px;border-radius:6px;font-size:13px;font-weight:600;text-decoration:none;
            background:<?= $filter===$s ? '#BBDA52' : '#1a1a1a' ?>;
            color:<?= $filter===$s ? '#222' : '#888' ?>;border:1px solid #2a2a2a;">
    <?= ucfirst($s) ?> (<?= $counts[$s] ?>)
  </a>
  <?php endforeach; ?>
</div>

<div class="card">
  <div class="card-header"><h3><?= ucfirst($filter) ?> Verifications (<?= count($verifications) ?>)</h3></div>
  <div class="card-body">
    <?php if (empty($verifications)): ?>
    <div class="empty"><i class="ri-shield-check-line"></i>No <?= $filter ?> verifications.</div>
    <?php else: ?>
    <table>
      <thead>
        <tr>
          <th>User</th>
          <th>Role</th>
          <th>Photo</th>
          <th>ID Document</th>
          <th>Submitted</th>
          <th>Actions</th>
        </tr>
      </thead>
      <tbody>
        <?php foreach ($verifications as $v): ?>
        <tr>
          <td>
            <div style="font-weight:600;color:#fff;"><?= htmlspecialchars($v['name']) ?></div>
            <div style="font-size:11px;color:#555;"><?= htmlspecialchars($v['email']) ?></div>
          </td>
          <td><span class="pill <?= $v['role']==='seller' ? 'pill-yellow' : 'pill-green' ?>"><?= ucfirst($v['role']) ?></span></td>
          <td>
            <a href="../<?= htmlspecialchars($v['photo_path']) ?>" target="_blank">
              <img src="../<?= htmlspecialchars($v['photo_path']) ?>"
                   style="width:52px;height:52px;object-fit:cover;border-radius:6px;border:1px solid #333;"
                   onerror="this.style.display='none'" alt="Photo">
            </a>
          </td>
          <td>
            <a href="../<?= htmlspecialchars($v['id_doc_path']) ?>" target="_blank"
               style="color:#7eb8f7;font-size:13px;">
              <i class="ri-file-shield-2-line"></i> View ID
            </a>
          </td>
          <td><?= date('d M Y H:i', strtotime($v['submitted_at'])) ?></td>
          <td>
            <?php if ($v['status'] === 'pending'): ?>
            <form method="POST" style="display:flex;flex-direction:column;gap:6px;">
              <input type="hidden" name="user_id" value="<?= $v['user_id'] ?>">
              <button name="action" value="approve" class="btn btn-primary btn-sm">✓ Approve</button>
              <div style="display:flex;gap:4px;">
                <input type="text" name="note" placeholder="Rejection reason…"
                       style="padding:4px 8px;background:#2a2a2a;border:1px solid #444;
                              color:#fff;border-radius:4px;font-size:11px;flex:1;">
                <button name="action" value="reject" class="btn btn-danger btn-sm">✗ Reject</button>
              </div>
            </form>
            <?php else: ?>
            <span style="color:#555;font-size:12px;"><?= ucfirst($v['status']) ?></span>
            <?php if ($v['rejection_note']): ?>
            <div style="font-size:11px;color:#888;margin-top:4px;"><?= htmlspecialchars($v['rejection_note']) ?></div>
            <?php endif; ?>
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
