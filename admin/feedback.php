<?php
require_once '../includes/config.php';
requireAdmin();

$page_title = 'Customer Feedback';
$db = getDB();

$feedback = $db->query("
    SELECT f.*, c.name as customer_name,
           b.brand, b.model, b.registration_number,
           s.service_type, s.service_date
    FROM feedback f
    JOIN customers c ON c.id = f.customer_id
    JOIN services s ON s.id = f.service_id
    JOIN bikes b ON b.id = s.bike_id
    ORDER BY f.created_at DESC
");

$avg_rating = $db->query("SELECT ROUND(AVG(rating),1) as avg FROM feedback")->fetch_assoc()['avg'];
$total_reviews = $db->query("SELECT COUNT(*) as c FROM feedback")->fetch_assoc()['c'];
$five_star = $db->query("SELECT COUNT(*) as c FROM feedback WHERE rating=5")->fetch_assoc()['c'];

include '../includes/admin_header.php';
?>

<div class="page-header">
  <div class="page-header-left">
    <h1>⭐ Customer Feedback</h1>
    <div class="breadcrumb"><a href="dashboard.php">Dashboard</a> › <span>Feedback</span></div>
  </div>
</div>

<div class="stats-grid mb-3" style="grid-template-columns:repeat(3,1fr)">
  <div class="stat-card orange">
    <div class="stat-icon orange">⭐</div>
    <div><div class="stat-value"><?= $avg_rating ?: 'N/A' ?></div><div class="stat-label">Average Rating</div></div>
  </div>
  <div class="stat-card blue">
    <div class="stat-icon blue">💬</div>
    <div><div class="stat-value"><?= $total_reviews ?></div><div class="stat-label">Total Reviews</div></div>
  </div>
  <div class="stat-card green">
    <div class="stat-icon green">🏆</div>
    <div><div class="stat-value"><?= $five_star ?></div><div class="stat-label">5-Star Reviews</div></div>
  </div>
</div>

<div class="card">
  <div class="card-header"><h3 class="card-title">All Reviews</h3></div>
  <?php if ($feedback && $feedback->num_rows > 0): ?>
    <?php while ($row = $feedback->fetch_assoc()): ?>
    <div style="padding:20px 0; border-bottom:1px solid var(--border-light)">
      <div class="flex-between mb-2">
        <div class="flex gap-2" style="align-items:center">
          <div class="avatar"><?= strtoupper(substr($row['customer_name'],0,1)) ?></div>
          <div>
            <div style="font-weight:700"><?= htmlspecialchars($row['customer_name']) ?></div>
            <div style="font-size:12px; color:var(--text-muted)"><?= htmlspecialchars($row['service_type']) ?> — <?= htmlspecialchars($row['brand'] . ' ' . $row['model']) ?></div>
          </div>
        </div>
        <div style="text-align:right">
          <div style="font-size:20px">
            <?php for ($i = 1; $i <= 5; $i++): ?>
              <span style="color:<?= $i <= $row['rating'] ? 'var(--warning)' : 'var(--surface3)' ?>">★</span>
            <?php endfor; ?>
          </div>
          <div style="font-size:11px; color:var(--text-muted)"><?= timeAgo($row['created_at']) ?></div>
        </div>
      </div>
      <?php if ($row['comments']): ?>
        <div style="background:var(--surface2); border-radius:var(--radius); padding:12px; font-size:14px; color:var(--text-secondary); border-left:3px solid var(--warning)">
          "<?= htmlspecialchars($row['comments']) ?>"
        </div>
      <?php endif; ?>
    </div>
    <?php endwhile; ?>
  <?php else: ?>
    <div class="empty-state"><div class="empty-icon">⭐</div><p>No feedback received yet</p></div>
  <?php endif; ?>
</div>

<?php include '../includes/admin_footer.php'; ?>
