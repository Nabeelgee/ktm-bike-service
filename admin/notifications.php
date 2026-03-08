<?php
require_once '../includes/config.php';
requireAdmin();
$page_title = 'Notifications';
$db = getDB();

// Mark all admin notifications as read
$db->query("UPDATE notifications SET is_read=1 WHERE user_type='admin'");

$notifications = $db->query("SELECT * FROM notifications WHERE user_type='admin' ORDER BY created_at DESC");

include '../includes/admin_header.php';
?>
<div class="page-header">
  <div class="page-header-left">
    <h1>🔔 Notifications</h1>
    <div class="breadcrumb"><a href="dashboard.php">Dashboard</a> › <span>Notifications</span></div>
  </div>
</div>
<div class="card">
  <?php if ($notifications && $notifications->num_rows > 0): ?>
    <?php while ($n = $notifications->fetch_assoc()): ?>
    <div style="display:flex; gap:14px; padding:16px 0; border-bottom:1px solid var(--border-light)">
      <div style="width:40px; height:40px; background:rgba(255,107,0,0.15); border-radius:10px; display:flex; align-items:center; justify-content:center; font-size:18px; flex-shrink:0">🔔</div>
      <div>
        <div style="font-weight:700"><?= htmlspecialchars($n['title']) ?></div>
        <div style="font-size:14px; color:var(--text-secondary); margin-top:2px"><?= htmlspecialchars($n['message']) ?></div>
        <div style="font-size:11px; color:var(--text-muted); margin-top:6px"><?= timeAgo($n['created_at']) ?> — <?= date('d M Y H:i', strtotime($n['created_at'])) ?></div>
      </div>
    </div>
    <?php endwhile; ?>
  <?php else: ?>
    <div class="empty-state"><div class="empty-icon">🔔</div><p>No notifications</p></div>
  <?php endif; ?>
</div>
<?php include '../includes/admin_footer.php'; ?>
