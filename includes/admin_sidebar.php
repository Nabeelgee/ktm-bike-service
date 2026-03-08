<?php
if (!defined('INCLUDED')) { define('INCLUDED', true); }
$current_page = basename($_SERVER['PHP_SELF'], '.php');

// Get pending services count
$db = getDB();
$pending_result = $db->query("SELECT COUNT(*) as cnt FROM service_bookings WHERE status = 'Pending'");
$pending_count = $pending_result ? $pending_result->fetch_assoc()['cnt'] : 0;

$notif_result = $db->query("SELECT COUNT(*) as cnt FROM notifications WHERE user_type = 'admin' AND is_read = 0");
$notif_count = $notif_result ? $notif_result->fetch_assoc()['cnt'] : 0;
?>
<aside class="sidebar" id="sidebar">
  <div class="sidebar-logo">
    <div class="logo-icon">🏍️</div>
    <div>
      <div class="logo-text">BikeServe</div>
      <div class="logo-sub">Pro Centre</div>
    </div>
  </div>

  <nav class="sidebar-nav">
    <div class="nav-section-title">Main</div>
    <a href="dashboard.php" class="nav-item <?= $current_page === 'dashboard' ? 'active' : '' ?>">
      <span class="nav-icon">📊</span> Dashboard
    </a>

    <div class="nav-section-title">Management</div>
    <a href="customers.php" class="nav-item <?= $current_page === 'customers' ? 'active' : '' ?>">
      <span class="nav-icon">👥</span> Customers
    </a>
    <a href="bikes.php" class="nav-item <?= $current_page === 'bikes' ? 'active' : '' ?>">
      <span class="nav-icon">🏍️</span> Bikes
    </a>
    <a href="mechanics.php" class="nav-item <?= $current_page === 'mechanics' ? 'active' : '' ?>">
      <span class="nav-icon">🔧</span> Mechanics
    </a>
    <a href="spare_parts.php" class="nav-item <?= $current_page === 'spare_parts' ? 'active' : '' ?>">
      <span class="nav-icon">⚙️</span> Spare Parts
    </a>

    <div class="nav-section-title">Services</div>
    <a href="bookings.php" class="nav-item <?= $current_page === 'bookings' ? 'active' : '' ?>">
      <span class="nav-icon">📅</span> Bookings
      <?php if ($pending_count > 0): ?>
        <span class="badge-count"><?= $pending_count ?></span>
      <?php endif; ?>
    </a>
    <a href="services.php" class="nav-item <?= $current_page === 'services' ? 'active' : '' ?>">
      <span class="nav-icon">🛠️</span> Service Records
    </a>
    <a href="billing.php" class="nav-item <?= $current_page === 'billing' ? 'active' : '' ?>">
      <span class="nav-icon">💰</span> Billing
    </a>

    <div class="nav-section-title">Reports</div>
    <a href="reports.php" class="nav-item <?= $current_page === 'reports' ? 'active' : '' ?>">
      <span class="nav-icon">📈</span> Reports
    </a>
    <a href="feedback.php" class="nav-item <?= $current_page === 'feedback' ? 'active' : '' ?>">
      <span class="nav-icon">⭐</span> Feedback
    </a>

    <div class="nav-section-title">Settings</div>
    <a href="profile.php" class="nav-item <?= $current_page === 'profile' ? 'active' : '' ?>">
      <span class="nav-icon">👤</span> Profile
    </a>
    <a href="logout.php" class="nav-item" onclick="return confirm('Logout?')">
      <span class="nav-icon">🚪</span> Logout
    </a>
  </nav>

  <div class="sidebar-footer">
    <div class="user-card">
      <div class="user-avatar"><?= strtoupper(substr($_SESSION['admin_name'] ?? 'A', 0, 1)) ?></div>
      <div class="user-info">
        <div class="user-name"><?= htmlspecialchars($_SESSION['admin_name'] ?? 'Admin') ?></div>
        <div class="user-role">Administrator</div>
      </div>
    </div>
  </div>
</aside>
