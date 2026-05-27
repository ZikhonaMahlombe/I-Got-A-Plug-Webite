<?php
$pageTitle = 'Dashboard';
require_once 'admin_header.php';


$totalUsers    = $pdo->query("SELECT COUNT(*) FROM users")->fetchColumn();
$totalSellers  = $pdo->query("SELECT COUNT(*) FROM users WHERE role='seller'")->fetchColumn();
$totalBuyers   = $pdo->query("SELECT COUNT(*) FROM users WHERE role='buyer'")->fetchColumn();
$totalProducts = $pdo->query("SELECT COUNT(*) FROM products WHERE is_active=1")->fetchColumn();
$totalOrders   = $pdo->query("SELECT COUNT(*) FROM orders")->fetchColumn();
$totalRevenue  = $pdo->query("SELECT COALESCE(SUM(total),0) FROM orders WHERE status IN ('paid_escrow','shipped','delivered','released')")->fetchColumn();
$openDisputes  = $pdo->query("SELECT COUNT(*) FROM disputes WHERE status='open'")->fetchColumn();
$unreadMsgs    = $pdo->query("SELECT COUNT(*) FROM contact_messages WHERE is_read=0")->fetchColumn();


$recentOrders = $pdo->query(
    "SELECT o.id, o.total, o.status, o.created_at, u.name AS buyer
     FROM orders o JOIN users u ON u.id = o.buyer_id
     ORDER BY o.created_at DESC LIMIT 8"
)->fetchAll();


$recentUsers = $pdo->query(
    "SELECT id, name, email, role, created_at FROM users ORDER BY created_at DESC LIMIT 6"
)->fetchAll();
?>


<div class="stat-grid">
  <div class="stat-card">
    <div class="stat-icon" style="color:#BBDA52;"><i class="ri-team-line"></i></div>
    <div class="stat-label">Total Users</div>
    <div class="stat-value"><?= $totalUsers ?></div>
    <div class="stat-sub"><?= $totalSellers ?> sellers · <?= $totalBuyers ?> buyers</div>
  </div>
  <div class="stat-card">
    <div class="stat-icon" style="color:#7eb8f7;"><i class="ri-store-line"></i></div>
    <div class="stat-label">Active Products</div>
    <div class="stat-value"><?= $totalProducts ?></div>
  </div>
  <div class="stat-card">
    <div class="stat-icon" style="color:#f0b429;"><i class="ri-shopping-bag-line"></i></div>
    <div class="stat-label">Total Orders</div>
    <div class="stat-value"><?= $totalOrders ?></div>
  </div>
  <div class="stat-card">
    <div class="stat-icon" style="color:#6fcf6f;"><i class="ri-money-rand-circle-line"></i></div>
    <div class="stat-label">Revenue (Escrow)</div>
    <div class="stat-value">R <?= number_format($totalRevenue, 0) ?></div>
  </div>
  <div class="stat-card">
    <div class="stat-icon" style="color:#e6a8a8;"><i class="ri-alarm-warning-line"></i></div>
    <div class="stat-label">Open Disputes</div>
    <div class="stat-value"><?= $openDisputes ?></div>
  </div>
  <div class="stat-card">
    <div class="stat-icon" style="color:#888;"><i class="ri-mail-line"></i></div>
    <div class="stat-label">Unread Messages</div>
    <div class="stat-value"><?= $unreadMsgs ?></div>
  </div>
</div>


<div class="card">
  <div class="card-header">
    <h3>Recent Orders</h3>
    <a href="orders.php" class="btn btn-primary btn-sm">View All</a>
  </div>
  <div class="card-body">
    <table>
      <thead><tr><th>#</th><th>Buyer</th><th>Total</th><th>Status</th><th>Date</th></tr></thead>
      <tbody>
        <?php foreach ($recentOrders as $o): ?>
        <tr>
          <td>#<?= $o['id'] ?></td>
          <td><?= htmlspecialchars($o['buyer']) ?></td>
          <td>R <?= number_format($o['total'], 2) ?></td>
          <td><?php
            $pills = ['pending'=>'pill-gray','paid_escrow'=>'pill-blue','shipped'=>'pill-yellow',
                      'delivered'=>'pill-green','released'=>'pill-green','disputed'=>'pill-red',
                      'refunded'=>'pill-red','cancelled'=>'pill-gray'];
            $cls = $pills[$o['status']] ?? 'pill-gray';
            echo "<span class='pill $cls'>".ucfirst(str_replace('_',' ',$o['status']))."</span>";
          ?></td>
          <td><?= date('d M Y', strtotime($o['created_at'])) ?></td>
        </tr>
        <?php endforeach; ?>
      </tbody>
    </table>
  </div>
</div>


<div class="card">
  <div class="card-header">
    <h3>Recent Users</h3>
    <a href="users.php" class="btn btn-primary btn-sm">View All</a>
  </div>
  <div class="card-body">
    <table>
      <thead><tr><th>Name</th><th>Email</th><th>Role</th><th>Joined</th></tr></thead>
      <tbody>
        <?php foreach ($recentUsers as $u): ?>
        <tr>
          <td><?= htmlspecialchars($u['name']) ?></td>
          <td><?= htmlspecialchars($u['email']) ?></td>
          <td><span class="pill <?= $u['role']==='seller' ? 'pill-yellow' : ($u['role']==='admin' ? 'pill-red' : 'pill-green') ?>">
            <?= ucfirst($u['role']) ?></span></td>
          <td><?= date('d M Y', strtotime($u['created_at'])) ?></td>
        </tr>
        <?php endforeach; ?>
      </tbody>
    </table>
  </div>
</div>

<?php require_once 'admin_footer.php'; ?>
