<?php
$pageTitle = 'Contact Messages';
require_once 'admin_header.php';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $action = $_POST['action'] ?? '';
    $msgId  = (int) ($_POST['msg_id'] ?? 0);
    if ($action === 'mark_read' && $msgId) {
        $pdo->prepare("UPDATE contact_messages SET is_read=1 WHERE id=?")->execute([$msgId]);
    }
    if ($action === 'delete' && $msgId) {
        $pdo->prepare("DELETE FROM contact_messages WHERE id=?")->execute([$msgId]);
        $success = 'Message deleted.';
    }
   
    if ($action === 'mark_all_read') {
        $pdo->query("UPDATE contact_messages SET is_read=1");
        $success = 'All messages marked as read.';
    }
}

$filter = $_GET['filter'] ?? 'all';
$sql = "SELECT * FROM contact_messages";
if ($filter === 'unread') $sql .= " WHERE is_read=0";
$sql .= " ORDER BY sent_at DESC";
$messages = $pdo->query($sql)->fetchAll();

$unreadCount = $pdo->query("SELECT COUNT(*) FROM contact_messages WHERE is_read=0")->fetchColumn();
?>

<?php if (isset($success)): ?><div class="alert alert-success"><?= $success ?></div><?php endif; ?>

<div class="card">
  <div class="card-header">
    <h3>Contact Messages (<?= $unreadCount ?> unread)</h3>
    <form method="POST" style="display:inline;">
      <input type="hidden" name="action" value="mark_all_read">
      <button class="btn btn-primary btn-sm">Mark All Read</button>
    </form>
  </div>
  <div class="filter-bar">
    <a href="?filter=all"    class="btn btn-sm <?= $filter==='all'    ? 'btn-primary' : '' ?>" style="<?= $filter!=='all'    ? 'background:#333;color:#fff;' : '' ?>">All</a>
    <a href="?filter=unread" class="btn btn-sm <?= $filter==='unread' ? 'btn-primary' : '' ?>" style="<?= $filter!=='unread' ? 'background:#333;color:#fff;' : '' ?>">Unread</a>
  </div>
  <div class="card-body">
    <?php if (empty($messages)): ?>
    <div class="empty"><i class="ri-mail-line"></i>No messages found.</div>
    <?php else: ?>
    <table>
      <thead>
        <tr>
          <th>Name</th>
          <th>Email</th>
          <th>Phone</th>
          <th>Message</th>
          <th>Date</th>
          <th>Actions</th>
        </tr>
      </thead>
      <tbody>
        <?php foreach ($messages as $m): ?>
        <tr style="<?= !$m['is_read'] ? 'background:#1a2030;' : '' ?>">
          <td>
            <?php if (!$m['is_read']): ?>
            <span style="display:inline-block;width:8px;height:8px;background:#BBDA52;border-radius:50%;margin-right:6px;"></span>
            <?php endif; ?>
            <?= htmlspecialchars($m['name']) ?>
          </td>
          <td><a href="mailto:<?= htmlspecialchars($m['email']) ?>" style="color:#7eb8f7;"><?= htmlspecialchars($m['email']) ?></a></td>
          <td><?= htmlspecialchars($m['phone'] ?? '—') ?></td>
          <td style="max-width:280px;word-break:break-word;"><?= nl2br(htmlspecialchars($m['message'])) ?></td>
          <td style="white-space:nowrap;"><?= date('d M Y H:i', strtotime($m['sent_at'])) ?></td>
          <td style="display:flex;flex-direction:column;gap:4px;">
            <?php if (!$m['is_read']): ?>
            <form method="POST">
              <input type="hidden" name="action" value="mark_read">
              <input type="hidden" name="msg_id" value="<?= $m['id'] ?>">
              <button class="btn btn-primary btn-sm">Mark Read</button>
            </form>
            <?php endif; ?>
            <form method="POST" onsubmit="return confirm('Delete this message?')">
              <input type="hidden" name="action" value="delete">
              <input type="hidden" name="msg_id" value="<?= $m['id'] ?>">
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
