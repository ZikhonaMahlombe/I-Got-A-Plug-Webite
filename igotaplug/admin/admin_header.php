<?php
// admin/admin_header.php — shared header/sidebar for all admin pages
session_start();
require_once 'C:/xampp/htdocs/igotaplug/config/db.php';
require_once 'C:/xampp/htdocs/igotaplug/config/auth.php';

if (!isLoggedIn() || $_SESSION['user_role'] !== 'admin') {
    header('Location: admin_login.html');
    exit;
}

$currentPage = basename($_SERVER['PHP_SELF']);
function isActive($page) {
    global $currentPage;
    return $currentPage === $page ? 'active' : '';
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title><?= $pageTitle ?? 'Admin' ?> — I Got A Plug</title>
  <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/remixicon@4.5.0/fonts/remixicon.css">
  <style>
    *, *::before, *::after { 
      box-sizing: border-box; 
      margin: 0; 
      padding: 0; 
    }
    :root { 
      --primary: #BBDA52; 
      --bg: #0f0f0f; 
      --surface: #1a1a1a;
      --surface2: #222; 
      --border: #2a2a2a; 
      --text: #ccc; 
      --white: #fff;
      --sidebar-w: 240px; 
      --danger: #e74c3c; 
      --success: #2ecc71; 
    }
    body { 
      font-family: 'Segoe UI', sans-serif; 
      background: var(--bg);
      color: var(--text); 
      display: flex; 
      min-height: 100vh; 
    }

    /* ── Sidebar ── */
    .sidebar { 
      width: var(--sidebar-w); 
      background: var(--surface); 
      border-right: 1px solid var(--border);
      display: flex; 
      flex-direction: column; 
      position: fixed; 
      top: 0; 
      left: 0;
      height: 100vh; 
      z-index: 100; 
      overflow-y: auto; 
    }
    .sidebar-logo { 
      padding: 24px 20px; 
      border-bottom: 1px solid var(--border); 
    }
    .sidebar-logo h2 { 
      color: var(--primary); 
      font-size: 16px; 
    }
    .sidebar-logo p  { 
      color: #555; 
      font-size: 11px; 
      margin-top: 2px; 
    }
    .sidebar-nav { 
      padding: 16px 0; 
      flex: 1; 
    }
    .nav-section { 
      padding: 8px 20px 4px; 
      color: #444; 
      font-size: 10px;
      text-transform: uppercase; 
      letter-spacing: 0.08em; 
      font-weight: 700; 
    }
    .nav-item { 
      display: flex; 
      align-items: center; 
      gap: 10px; 
      padding: 10px 20px;
      color: #888; 
      text-decoration: none; 
      font-size: 14px; 
      transition: 0.15s; 
    }
    .nav-item:hover { 
      background: var(--surface2); 
      color: var(--white); 
    }
    .nav-item.active { 
      background: var(--surface2); 
      color: var(--primary); 
      border-left: 3px solid var(--primary); 
    }
    .nav-item i { 
      font-size: 17px; 
      width: 20px; 
    }
    .badge { 
      background: var(--danger); 
      color: #fff; 
      border-radius: 10px; 
      padding: 1px 7px;
      font-size: 10px; 
      font-weight: 700; 
      margin-left: auto; 
    }
    .sidebar-footer { 
      padding: 16px 20px; 
      border-top: 1px solid var(--border); 
    }
    .sidebar-footer a { 
      display: flex; 
      align-items: center; 
      gap: 8px; 
      color: #666;
      font-size: 13px; 
      text-decoration: none; 
    }
    .sidebar-footer a:hover { 
      color: var(--danger); 
    }

    /* ── Main content ── */
    .main { 
      margin-left: var(--sidebar-w); 
      flex: 1; 
      display: flex; 
      flex-direction: column; 
      min-height: 100vh; 
    }
    .topbar { 
      background: var(--surface); 
      border-bottom: 1px solid var(--border);
      padding: 16px 28px; 
      display: flex; 
      align-items: center; 
      justify-content: space-between; 
    }
    .topbar h1 { 
      font-size: 20px; 
      color: var(--white); 
      font-weight: 600; 
    }
    .topbar-user { 
      color: #666; 
      font-size: 13px; 
    }
    .content { 
      padding: 28px; 
      flex: 1; 
    }

    /* ── Cards ── */
    .stat-grid { 
      display: grid; 
      grid-template-columns: repeat(auto-fill, minmax(200px, 1fr)); 
      gap: 16px; 
      margin-bottom: 28px; 
    }
    .stat-card { 
      background: var(--surface); 
      border-radius: 10px; 
      padding: 20px;
      border: 1px solid var(--border); 
    }
    .stat-card .stat-label { 
      color: #666; 
      font-size: 12px; 
      text-transform: uppercase;
      letter-spacing: 0.05em; 
      margin-bottom: 8px; 
    }
    .stat-card .stat-value { 
      color: var(--white); 
      font-size: 28px; 
      font-weight: 700; 
    }
    .stat-card .stat-sub   { 
      color: #555; 
      font-size: 12px; 
      margin-top: 4px; 
    }
    .stat-card .stat-icon  { 
      font-size: 24px; 
      float: right; 
      margin-top: -4px; 
    }

    /* ── Tables ── */
    .card { 
      background: var(--surface); 
      border-radius: 10px; 
      border: 1px solid var(--border);
      overflow: hidden; 
      margin-bottom: 24px; 
    }
    .card-header { 
      padding: 16px 20px; 
      border-bottom: 1px solid var(--border);
      display: flex; align-items: center; 
      justify-content: space-between; 
    }
    .card-header h3 { 
      color: var(--white); 
      font-size: 15px; 
    }
    .card-body { 
      padding: 0; 
    }
    table { 
      width: 100%; 
      border-collapse: collapse; 
      font-size: 13px; 
    }
    th { 
      padding: 11px 16px; 
      text-align: left; 
      color: #555; 
      font-size: 11px;
      text-transform: uppercase; 
      letter-spacing: 0.05em; 
      border-bottom: 1px solid var(--border); 
    }
    td { 
      padding: 12px 16px; 
      border-bottom: 1px solid var(--border); 
      color: var(--text); 
      vertical-align: middle; 
    }
    tr:last-child td { 
      border-bottom: none; 
    }
    tr:hover td { 
      background: var(--surface2); 
    }

    /* ── Badges ── */
    .pill { 
      display: inline-block; 
      padding: 3px 10px; 
      border-radius: 20px; 
      font-size: 11px; 
      font-weight: 600; 
    }
    .pill-green  { 
      background: #1e4d2b; 
      color: #6fcf6f; 
    }
    .pill-yellow { 
      background: #4d3d1e; 
      color: #f0b429; 
    }
    .pill-red    { 
      background: #4d1e1e; 
      color: #e6a8a8; 
    }
    .pill-blue   { 
      background: #1e2e4d; 
      color: #7eb8f7; 
    }
    .pill-gray   { 
      background: #2a2a2a; 
      color: #888; 
    }

    /* ── Buttons ── */
    .btn { 
      padding: 7px 14px; 
      border: none; 
      border-radius: 5px; 
      font-size: 12px;
      font-weight: 600; 
      cursor: pointer; 
      font-family: inherit; 
      transition: 0.15s; 
    }
    .btn-primary  { 
      background: var(--primary); 
      color: #222; 
    }
    .btn-danger   { 
      background: var(--danger);  
      color: var(--white); 
    }
    .btn-sm       { 
      padding: 4px 10px; 
      font-size: 11px; 
    }
    .btn:hover    { 
      opacity: 0.85; 
    }

    /* ── Search/Filter bar ── */
    .filter-bar { 
      display: flex; 
      gap: 10px; 
      padding: 12px 16px; 
      border-bottom: 1px solid var(--border); 
    }
    .filter-bar input, .filter-bar select {
      padding: 7px 12px; 
      background: var(--surface2); 
      border: 1px solid var(--border);
      border-radius: 5px; 
      color: var(--white); 
      font-size: 13px; 
      font-family: inherit; 
    }
    .filter-bar input { 
      flex: 1; 
    }

    /* ── Feedback ── */
    .alert { 
      padding: 12px 16px; 
      border-radius: 6px; 
      margin-bottom: 16px; 
      font-size: 13px; 
    }
    .alert-success { 
      background: #1e4d2b; 
      color: #6fcf6f; 
    }
    .alert-error   { 
      background: #4d1e1e; 
      color: #e6a8a8; 
    }

    /* ── Empty state ── */
    .empty { 
      text-align: center; 
      padding: 40px; 
      color: #555; 
    }
    .empty i { 
      font-size: 2.5rem; 
      display: block; 
      margin-bottom: 8px; 
    }
  </style>
</head>
<body>
  <!-- Sidebar -->
  <aside class="sidebar">
    <div class="sidebar-logo">
      <h2>I GOT A PLUG</h2>
      <p>Admin Dashboard</p>
    </div>
    <nav class="sidebar-nav">
      <div class="nav-section">Overview</div>
      <a href="dashboard.php" class="nav-item <?= isActive('dashboard.php') ?>">
        <i class="ri-dashboard-line"></i> Dashboard
      </a>

      <div class="nav-section">Management</div>
      <a href="users.php" class="nav-item <?= isActive('users.php') ?>">
        <i class="ri-team-line"></i> Users
      </a>
      <a href="products.php" class="nav-item <?= isActive('products.php') ?>">
        <i class="ri-store-line"></i> Products
      </a>
      <a href="orders.php" class="nav-item <?= isActive('orders.php') ?>">
        <i class="ri-shopping-bag-line"></i> Orders & Escrow
      </a>
      <a href="disputes.php" class="nav-item <?= isActive('disputes.php') ?>">
        <i class="ri-alarm-warning-line"></i> Disputes
        <?php
          $pdo = getDB();
          $count = $pdo->query("SELECT COUNT(*) FROM disputes WHERE status='open'")->fetchColumn();
          if ($count > 0) echo "<span class='badge'>$count</span>";
        ?>
      </a>

      <div class="nav-section">Communication</div>
      <a href="messages.php" class="nav-item <?= isActive('messages.php') ?>">
        <i class="ri-mail-line"></i> Contact Messages
        <?php
          $unread = $pdo->query("SELECT COUNT(*) FROM contact_messages WHERE is_read=0")->fetchColumn();
          if ($unread > 0) echo "<span class='badge'>$unread</span>";
        ?>
      </a>
      <a href="reviews.php" class="nav-item <?= isActive('reviews.php') ?>">
        <i class="ri-star-line"></i> Reviews
      </a>
      <a href="verifications.php" class="nav-item <?= isActive('verifications.php') ?>">
        <i class="ri-shield-check-line"></i> Verifications
        <?php
          $pending_v = $pdo->query("SELECT COUNT(*) FROM verifications WHERE status='pending'")->fetchColumn();
          if ($pending_v > 0) echo "<span class='badge'>$pending_v</span>";
        ?>
      </a>
    </nav>
    <div class="sidebar-footer">
      <a href="../api/logout.php"><i class="ri-logout-box-line"></i> Logout</a>
    </div>
  </aside>

  <!-- Main -->
  <div class="main">
    <div class="topbar">
      <h1><?= $pageTitle ?? 'Dashboard' ?></h1>
      <div class="topbar-user">Logged in as <strong style="color:#fff;"><?= htmlspecialchars($_SESSION['user_role']) ?></strong></div>
    </div>
    <div class="content">
