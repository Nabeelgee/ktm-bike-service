<?php
// Customer sidebar
$current_page = basename($_SERVER['PHP_SELF'], '.php');
$db = getDB();
$customer_id = $_SESSION['customer_id'];
$unread_notifs = $db->query("SELECT COUNT(*) as c FROM notifications WHERE user_type='customer' AND user_id=$customer_id AND is_read=0")->fetch_assoc()['c'];
?>
<aside class="sidebar" id="sidebar">
  <div class="sidebar-logo">
    <div class="logo-icon">🏍️</div>
    <div>
      <div class="logo-text">BikeServe</div>
      <div class="logo-sub">My Portal</div>
    </div>
  </div>

  <nav class="sidebar-nav">
    <a href="dashboard.php" class="nav-item <?= $current_page === 'dashboard' ? 'active' : '' ?>">
      <span class="nav-icon">🏠</span> My Dashboard
    </a>
    <a href="my_bikes.php" class="nav-item <?= $current_page === 'my_bikes' ? 'active' : '' ?>">
      <span class="nav-icon">🏍️</span> My Bikes
    </a>
    <a href="book_service.php" class="nav-item <?= $current_page === 'book_service' ? 'active' : '' ?>">
      <span class="nav-icon">📅</span> Book Service
    </a>
    <a href="my_services.php" class="nav-item <?= $current_page === 'my_services' ? 'active' : '' ?>">
      <span class="nav-icon">🛠️</span> Service History
    </a>
    <a href="my_bills.php" class="nav-item <?= $current_page === 'my_bills' ? 'active' : '' ?>">
      <span class="nav-icon">💰</span> My Bills
    </a>
    <a href="notifications.php" class="nav-item <?= $current_page === 'notifications' ? 'active' : '' ?>">
      <span class="nav-icon">🔔</span> Notifications
      <?php if ($unread_notifs > 0): ?><span class="badge-count"><?= $unread_notifs ?></span><?php endif; ?>
    </a>
    <a href="feedback.php" class="nav-item <?= $current_page === 'feedback' ? 'active' : '' ?>">
      <span class="nav-icon">⭐</span> Give Feedback
    </a>
    <a href="profile.php" class="nav-item <?= $current_page === 'profile' ? 'active' : '' ?>">
      <span class="nav-icon">👤</span> My Profile
    </a>
    <a href="logout.php" class="nav-item" onclick="return confirm('Logout?')">
      <span class="nav-icon">🚪</span> Logout
    </a>
  </nav>

  <div class="sidebar-footer">
    <div class="user-card">
      <div class="user-avatar"><?= strtoupper(substr($_SESSION['customer_name'] ?? 'C', 0, 1)) ?></div>
      <div class="user-info">
        <div class="user-name"><?= htmlspecialchars($_SESSION['customer_name'] ?? '') ?></div>
        <div class="user-role">Customer</div>
      </div>
    </div>
  </div>
</aside>
