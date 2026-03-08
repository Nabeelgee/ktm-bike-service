<?php
require_once '../includes/config.php';
requireAdmin();

$page_title = 'Dashboard';
$db = getDB();

// Stats
$total_customers = $db->query("SELECT COUNT(*) as c FROM customers WHERE is_active=1")->fetch_assoc()['c'];
$total_bikes = $db->query("SELECT COUNT(*) as c FROM bikes")->fetch_assoc()['c'];
$completed_services = $db->query("SELECT COUNT(*) as c FROM service_bookings WHERE status='Completed'")->fetch_assoc()['c'];
$pending_services = $db->query("SELECT COUNT(*) as c FROM service_bookings WHERE status IN ('Pending','Confirmed','In Progress')")->fetch_assoc()['c'];
$monthly_revenue_row = $db->query("SELECT COALESCE(SUM(grand_total),0) as rev FROM billing WHERE MONTH(created_at)=MONTH(NOW()) AND YEAR(created_at)=YEAR(NOW()) AND payment_status='Paid'")->fetch_assoc();
$monthly_revenue = $monthly_revenue_row['rev'];
$total_revenue = $db->query("SELECT COALESCE(SUM(grand_total),0) as rev FROM billing WHERE payment_status='Paid'")->fetch_assoc()['rev'];

// Recent bookings
$recent_bookings = $db->query("
    SELECT sb.*, c.name as customer_name, b.brand, b.model, b.registration_number
    FROM service_bookings sb
    JOIN customers c ON c.id = sb.customer_id
    JOIN bikes b ON b.id = sb.bike_id
    ORDER BY sb.created_at DESC LIMIT 8
");

// Recent services by type
$service_types = $db->query("
    SELECT service_type, COUNT(*) as cnt 
    FROM service_bookings 
    GROUP BY service_type
")->fetch_all(MYSQLI_ASSOC);

// Monthly bookings for chart (last 6 months)
$monthly_data = $db->query("
    SELECT DATE_FORMAT(created_at, '%b') as month, COUNT(*) as cnt
    FROM service_bookings
    WHERE created_at >= DATE_SUB(NOW(), INTERVAL 6 MONTH)
    GROUP BY MONTH(created_at), month
    ORDER BY MONTH(created_at)
")->fetch_all(MYSQLI_ASSOC);

// Pending bills
$pending_bills = $db->query("SELECT COUNT(*) as c FROM billing WHERE payment_status='Pending'")->fetch_assoc()['c'];

// Top bikes
$top_brands = $db->query("
    SELECT brand, COUNT(*) as cnt FROM bikes GROUP BY brand ORDER BY cnt DESC LIMIT 5
")->fetch_all(MYSQLI_ASSOC);

// Recent feedback
$recent_feedback = $db->query("
    SELECT f.*, c.name as customer_name, b.brand, b.model
    FROM feedback f
    JOIN customers c ON c.id = f.customer_id
    JOIN services s ON s.id = f.service_id
    JOIN bikes b ON b.id = s.bike_id
    ORDER BY f.created_at DESC LIMIT 3
");

include '../includes/admin_header.php';
?>

<!-- Page Header -->
<div class="page-header">
  <div class="page-header-left">
    <h1>📊 Dashboard</h1>
    <p>Welcome back, <?= htmlspecialchars($_SESSION['admin_name']) ?>! Here's what's happening today.</p>
  </div>
  <div class="flex gap-2">
    <a href="bookings.php?action=new" class="btn btn-primary">+ New Booking</a>
    <a href="reports.php" class="btn btn-outline">📈 Reports</a>
  </div>
</div>

<!-- Stats Grid -->
<div class="stats-grid fade-in-up">
  <div class="stat-card orange">
    <div class="stat-icon orange">👥</div>
    <div>
      <div class="stat-value"><?= $total_customers ?></div>
      <div class="stat-label">Total Customers</div>
      <div class="stat-change up">↑ Active accounts</div>
    </div>
  </div>
  <div class="stat-card blue">
    <div class="stat-icon blue">🏍️</div>
    <div>
      <div class="stat-value"><?= $total_bikes ?></div>
      <div class="stat-label">Registered Bikes</div>
    </div>
  </div>
  <div class="stat-card green">
    <div class="stat-icon green">✅</div>
    <div>
      <div class="stat-value"><?= $completed_services ?></div>
      <div class="stat-label">Completed Services</div>
    </div>
  </div>
  <div class="stat-card red">
    <div class="stat-icon red">⏳</div>
    <div>
      <div class="stat-value"><?= $pending_services ?></div>
      <div class="stat-label">Pending Services</div>
    </div>
  </div>
  <div class="stat-card purple">
    <div class="stat-icon purple">💰</div>
    <div>
      <div class="stat-value"><?= formatCurrency($monthly_revenue) ?></div>
      <div class="stat-label">Monthly Revenue</div>
      <div class="stat-change up">↑ This month</div>
    </div>
  </div>
</div>

<!-- Main Grid -->
<div class="grid-2 mb-3">
  
  <!-- Recent Bookings -->
  <div class="card fade-in-up delay-1" style="grid-column: 1 / -1">
    <div class="card-header">
      <h3 class="card-title">Recent Service Bookings</h3>
      <a href="bookings.php" class="btn btn-sm btn-outline">View All →</a>
    </div>
    <div class="table-wrapper">
      <table>
        <thead>
          <tr>
            <th>Customer</th>
            <th>Bike</th>
            <th>Reg. No</th>
            <th>Service Type</th>
            <th>Date</th>
            <th>Status</th>
            <th>Actions</th>
          </tr>
        </thead>
        <tbody>
          <?php if ($recent_bookings && $recent_bookings->num_rows > 0): ?>
            <?php while ($row = $recent_bookings->fetch_assoc()): ?>
            <tr>
              <td>
                <div class="flex gap-2" style="align-items:center">
                  <div class="avatar"><?= strtoupper(substr($row['customer_name'], 0, 1)) ?></div>
                  <?= htmlspecialchars($row['customer_name']) ?>
                </div>
              </td>
              <td><?= htmlspecialchars($row['brand'] . ' ' . $row['model']) ?></td>
              <td><span class="chip primary"><?= htmlspecialchars($row['registration_number']) ?></span></td>
              <td><?= htmlspecialchars($row['service_type']) ?></td>
              <td><?= date('d M Y', strtotime($row['booking_date'])) ?></td>
              <td><?= getStatusBadge($row['status']) ?></td>
              <td>
                <div class="flex gap-2">
                  <a href="booking_detail.php?id=<?= $row['id'] ?>" class="btn btn-sm btn-info btn-icon" title="View">👁️</a>
                  <a href="services.php?booking_id=<?= $row['id'] ?>&action=create" class="btn btn-sm btn-primary btn-icon" title="Start Service">🛠️</a>
                </div>
              </td>
            </tr>
            <?php endwhile; ?>
          <?php else: ?>
            <tr><td colspan="7" class="text-center text-muted" style="padding:40px">No bookings yet</td></tr>
          <?php endif; ?>
        </tbody>
      </table>
    </div>
  </div>
</div>

<div class="grid-2">
  <!-- Service Type Distribution -->
  <div class="card fade-in-up delay-2">
    <div class="card-header">
      <h3 class="card-title">Services by Type</h3>
    </div>
    <?php
    $total_for_percent = max(1, array_sum(array_column($service_types, 'cnt')));
    $colors = ['#FF6B00','#00C853','#00B0FF','#FF1744','#AA00FF'];
    foreach ($service_types as $i => $st):
      $pct = round(($st['cnt'] / $total_for_percent) * 100);
      $color = $colors[$i % count($colors)];
    ?>
    <div style="margin-bottom:14px">
      <div class="flex-between mb-1">
        <span style="font-size:13px"><?= htmlspecialchars($st['service_type']) ?></span>
        <span style="font-size:13px; font-weight:700"><?= $st['cnt'] ?> <span class="text-muted">(<?= $pct ?>%)</span></span>
      </div>
      <div class="progress">
        <div class="progress-bar" style="width:<?= $pct ?>%; background:<?= $color ?>"></div>
      </div>
    </div>
    <?php endforeach; ?>
    <?php if (empty($service_types)): ?>
      <div class="empty-state"><div class="empty-icon">📊</div><p>No service data yet</p></div>
    <?php endif; ?>
  </div>

  <!-- Top Bike Brands -->
  <div class="card fade-in-up delay-2">
    <div class="card-header">
      <h3 class="card-title">Top Bike Brands</h3>
    </div>
    <?php
    $max_brand = $top_brands ? max(array_column($top_brands, 'cnt')) : 1;
    foreach ($top_brands as $i => $brand):
      $pct = round(($brand['cnt'] / max(1, $max_brand)) * 100);
    ?>
    <div style="margin-bottom:14px; display:flex; align-items:center; gap:12px">
      <div style="width:28px; height:28px; background:var(--surface3); border-radius:8px; display:flex; align-items:center; justify-content:center; font-weight:700; font-size:12px"><?= $i+1 ?></div>
      <div style="flex:1">
        <div class="flex-between mb-1">
          <span style="font-size:13px; font-weight:600"><?= htmlspecialchars($brand['brand']) ?></span>
          <span style="font-size:12px; color:var(--text-muted)"><?= $brand['cnt'] ?> bikes</span>
        </div>
        <div class="progress">
          <div class="progress-bar orange" style="width:<?= $pct ?>%"></div>
        </div>
      </div>
    </div>
    <?php endforeach; ?>
    <?php if (empty($top_brands)): ?>
      <div class="empty-state"><div class="empty-icon">🏍️</div><p>No bikes registered yet</p></div>
    <?php endif; ?>
  </div>
</div>

<!-- Quick Actions -->
<div class="card mt-3 fade-in-up delay-3">
  <div class="card-header"><h3 class="card-title">Quick Actions</h3></div>
  <div style="display:flex; flex-wrap:wrap; gap:12px">
    <a href="customers.php?action=add" class="btn btn-primary">👤 Add Customer</a>
    <a href="bikes.php?action=add" class="btn btn-info">🏍️ Register Bike</a>
    <a href="bookings.php?action=new" class="btn btn-success">📅 New Booking</a>
    <a href="services.php?action=create" class="btn btn-warning">🛠️ Record Service</a>
    <a href="billing.php?action=new" class="btn btn-outline">💰 Generate Bill</a>
    <a href="spare_parts.php" class="btn btn-outline">⚙️ Manage Parts</a>
    <a href="reports.php" class="btn btn-outline">📈 View Reports</a>
  </div>
</div>

<?php include '../includes/admin_footer.php'; ?>
