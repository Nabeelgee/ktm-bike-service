<?php
require_once '../includes/config.php';
requireCustomer();

$page_title = 'My Dashboard';
$db = getDB();
$customer_id = $_SESSION['customer_id'];

// Stats
$my_bikes     = $db->query("SELECT COUNT(*) as c FROM bikes WHERE customer_id=$customer_id")->fetch_assoc()['c'];
$my_bookings  = $db->query("SELECT COUNT(*) as c FROM service_bookings WHERE customer_id=$customer_id")->fetch_assoc()['c'];
$my_completed = $db->query("SELECT COUNT(*) as c FROM service_bookings WHERE customer_id=$customer_id AND status='Completed'")->fetch_assoc()['c'];
$my_pending   = $db->query("SELECT COUNT(*) as c FROM service_bookings WHERE customer_id=$customer_id AND status IN ('Pending','Confirmed','In Progress')")->fetch_assoc()['c'];
$total_spent  = $db->query("SELECT COALESCE(SUM(grand_total),0) as s FROM billing WHERE customer_id=$customer_id AND payment_status='Paid'")->fetch_assoc()['s'];

// Recent bookings
$recent_bookings = $db->query("
    SELECT sb.*, b.brand, b.model, b.registration_number
    FROM service_bookings sb
    JOIN bikes b ON b.id = sb.bike_id
    WHERE sb.customer_id = $customer_id
    ORDER BY sb.created_at DESC LIMIT 5
");

// Upcoming services / reminders
$reminders = $db->query("
    SELECT sr.*, b.brand, b.model, b.registration_number
    FROM service_reminders sr
    JOIN bikes b ON b.id = sr.bike_id
    WHERE sr.customer_id = $customer_id AND sr.reminder_date >= CURDATE()
    ORDER BY sr.reminder_date ASC LIMIT 3
");

// Bikes
$bikes = $db->query("SELECT * FROM bikes WHERE customer_id=$customer_id LIMIT 4");
?>
<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title>My Dashboard | BikeServe Pro</title>
  <link rel="stylesheet" href="<?= APP_URL ?>/assets/css/style.css">
</head>
<body>
<div class="app-layout">
  <?php include 'sidebar.php'; ?>
  <div class="main-content">
    <header class="top-header">
      <button class="header-btn" onclick="document.getElementById('sidebar').classList.toggle('open')">☰</button>
      <span class="header-title">My Dashboard</span>
      <div class="header-actions" style="margin-left:auto">
        <a href="book_service.php" class="btn btn-primary btn-sm">+ Book Service</a>
      </div>
    </header>

    <div class="page-content">
      <?php if (isset($_SESSION['flash_success'])): ?>
        <div class="alert alert-success">✅ <?= $_SESSION['flash_success']; unset($_SESSION['flash_success']); ?></div>
      <?php endif; ?>

      <div class="page-header">
        <div>
          <h1>Welcome back, <?= htmlspecialchars(explode(' ', $_SESSION['customer_name'])[0]) ?>! 👋</h1>
          <p style="color:var(--text-muted); margin-top:4px">Here's your bike service summary.</p>
        </div>
      </div>

      <!-- Stats -->
      <div class="stats-grid mb-3">
        <div class="stat-card blue">
          <div class="stat-icon blue">🏍️</div>
          <div><div class="stat-value"><?= $my_bikes ?></div><div class="stat-label">My Bikes</div></div>
        </div>
        <div class="stat-card orange">
          <div class="stat-icon orange">📅</div>
          <div><div class="stat-value"><?= $my_bookings ?></div><div class="stat-label">Total Bookings</div></div>
        </div>
        <div class="stat-card green">
          <div class="stat-icon green">✅</div>
          <div><div class="stat-value"><?= $my_completed ?></div><div class="stat-label">Completed</div></div>
        </div>
        <div class="stat-card red">
          <div class="stat-icon red">⏳</div>
          <div><div class="stat-value"><?= $my_pending ?></div><div class="stat-label">In Progress</div></div>
        </div>
        <div class="stat-card purple">
          <div class="stat-icon purple">💰</div>
          <div><div class="stat-value"><?= formatCurrency($total_spent) ?></div><div class="stat-label">Total Spent</div></div>
        </div>
      </div>

      <!-- Upcoming Reminders -->
      <?php if ($reminders && $reminders->num_rows > 0): ?>
      <div class="card mb-3">
        <div class="card-header"><h3 class="card-title">🔔 Upcoming Service Reminders</h3></div>
        <?php while ($r = $reminders->fetch_assoc()): ?>
        <div style="display:flex; align-items:center; gap:16px; padding:12px 0; border-bottom:1px solid var(--border-light)">
          <div style="width:44px; height:44px; background:rgba(255,107,0,0.15); border-radius:10px; display:flex; align-items:center; justify-content:center; font-size:20px; flex-shrink:0">⏰</div>
          <div style="flex:1">
            <div style="font-weight:600"><?= htmlspecialchars($r['brand'] . ' ' . $r['model']) ?> — <?= htmlspecialchars($r['registration_number']) ?></div>
            <div style="font-size:13px; color:var(--text-muted)"><?= $r['reminder_type'] ?> due on <?= date('d M Y', strtotime($r['reminder_date'])) ?>
              <?php if ($r['km_reminder']): ?> | <?= number_format($r['km_reminder']) ?> km<?php endif; ?>
            </div>
          </div>
          <a href="book_service.php" class="btn btn-sm btn-primary">Book Now</a>
        </div>
        <?php endwhile; ?>
      </div>
      <?php endif; ?>

      <div class="grid-2">
        <!-- Recent Bookings -->
        <div class="card">
          <div class="card-header">
            <h3 class="card-title">Recent Bookings</h3>
            <a href="my_services.php" class="btn btn-sm btn-outline">View All</a>
          </div>
          <?php if ($recent_bookings && $recent_bookings->num_rows > 0): ?>
            <?php while ($row = $recent_bookings->fetch_assoc()): ?>
            <div style="display:flex; align-items:center; gap:12px; padding:12px 0; border-bottom:1px solid var(--border-light)">
              <div style="flex:1">
                <div style="font-weight:600"><?= htmlspecialchars($row['service_type']) ?></div>
                <div style="font-size:12px; color:var(--text-muted)"><?= htmlspecialchars($row['brand'] . ' ' . $row['model']) ?> • <?= date('d M Y', strtotime($row['booking_date'])) ?></div>
              </div>
              <?= getStatusBadge($row['status']) ?>
            </div>
            <?php endwhile; ?>
          <?php else: ?>
            <div class="empty-state"><div class="empty-icon">📅</div><p>No bookings yet</p><a href="book_service.php" class="btn btn-primary mt-2">Book First Service</a></div>
          <?php endif; ?>
        </div>

        <!-- My Bikes Quick View -->
        <div class="card">
          <div class="card-header">
            <h3 class="card-title">My Bikes</h3>
            <a href="my_bikes.php" class="btn btn-sm btn-outline">View All</a>
          </div>
          <?php if ($bikes && $bikes->num_rows > 0): ?>
            <?php while ($b = $bikes->fetch_assoc()): ?>
            <div style="display:flex; align-items:center; gap:12px; padding:12px 0; border-bottom:1px solid var(--border-light)">
              <div style="font-size:28px">🏍️</div>
              <div style="flex:1">
                <div style="font-weight:700"><?= htmlspecialchars($b['brand'] . ' ' . $b['model']) ?></div>
                <div style="font-size:12px; color:var(--text-muted)"><?= htmlspecialchars($b['registration_number']) ?> • <?= $b['year'] ?></div>
                <div style="font-size:12px; color:var(--text-muted)"><?= number_format($b['current_km']) ?> km</div>
              </div>
              <a href="my_bikes.php?id=<?= $b['id'] ?>" class="btn btn-sm btn-outline">Details</a>
            </div>
            <?php endwhile; ?>
          <?php else: ?>
            <div class="empty-state"><div class="empty-icon">🏍️</div><p>No bikes registered</p><p style="font-size:12px; margin-top:4px">Contact the service centre to register your bike.</p></div>
          <?php endif; ?>
        </div>
      </div>

      <!-- Quick Actions -->
      <div class="card mt-3">
        <div class="card-header"><h3 class="card-title">Quick Actions</h3></div>
        <div style="display:flex; flex-wrap:wrap; gap:12px">
          <a href="book_service.php" class="btn btn-primary">📅 Book Service</a>
          <a href="my_services.php" class="btn btn-info">🛠️ View Service History</a>
          <a href="my_bills.php" class="btn btn-success">💰 My Bills</a>
          <a href="feedback.php" class="btn btn-warning">⭐ Give Feedback</a>
          <a href="profile.php" class="btn btn-outline">👤 Update Profile</a>
        </div>
      </div>
    </div>
  </div>
</div>
</body>
</html>
