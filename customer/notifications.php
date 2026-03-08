<?php
require_once '../includes/config.php';
requireCustomer();

$db = getDB();
$customer_id = $_SESSION['customer_id'];

// Mark all as read
$db->query("UPDATE notifications SET is_read=1 WHERE user_type='customer' AND user_id=$customer_id");

$notifications = $db->query("
    SELECT * FROM notifications
    WHERE user_type='customer' AND user_id=$customer_id
    ORDER BY created_at DESC
");
?>
<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title>Notifications | BikeServe Pro</title>
  <link rel="stylesheet" href="<?= APP_URL ?>/assets/css/style.css">
</head>
<body>
<div class="app-layout">
  <?php include 'sidebar.php'; ?>
  <div class="main-content">
    <header class="top-header">
      <button class="header-btn" onclick="document.getElementById('sidebar').classList.toggle('open')">☰</button>
      <span class="header-title">Notifications</span>
    </header>
    <div class="page-content">
      <div class="page-header"><h1>🔔 Notifications</h1></div>
      <div class="card">
        <?php if ($notifications && $notifications->num_rows > 0): ?>
          <?php while ($n = $notifications->fetch_assoc()): ?>
          <div style="display:flex; gap:14px; padding:16px 0; border-bottom:1px solid var(--border-light)">
            <div style="width:40px; height:40px; background:rgba(255,107,0,0.15); border-radius:10px; display:flex; align-items:center; justify-content:center; font-size:18px; flex-shrink:0">🔔</div>
            <div style="flex:1">
              <div style="font-weight:700"><?= htmlspecialchars($n['title']) ?></div>
              <div style="font-size:14px; color:var(--text-secondary); margin-top:2px"><?= htmlspecialchars($n['message']) ?></div>
              <div style="font-size:11px; color:var(--text-muted); margin-top:6px"><?= timeAgo($n['created_at']) ?> — <?= date('d M Y H:i', strtotime($n['created_at'])) ?></div>
            </div>
          </div>
          <?php endwhile; ?>
        <?php else: ?>
          <div class="empty-state"><div class="empty-icon">🔔</div><p>No notifications yet</p></div>
        <?php endif; ?>
      </div>
    </div>
  </div>
</div>
</body>
</html>
