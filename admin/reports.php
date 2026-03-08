<?php
require_once '../includes/config.php';
requireAdmin();

$page_title = 'Reports & Analytics';
$db = getDB();

// Date range
$from_date = sanitize($_GET['from'] ?? date('Y-m-01'));
$to_date   = sanitize($_GET['to'] ?? date('Y-m-d'));

// Revenue by month (last 12)
$monthly = $db->query("
    SELECT DATE_FORMAT(created_at,'%b %Y') as month, DATE_FORMAT(created_at,'%Y-%m') as sort_key,
           COUNT(*) as bills, SUM(grand_total) as revenue, SUM(IF(payment_status='Paid',grand_total,0)) as collected
    FROM billing
    WHERE created_at >= DATE_SUB(NOW(), INTERVAL 12 MONTH)
    GROUP BY sort_key, month
    ORDER BY sort_key
")->fetch_all(MYSQLI_ASSOC);

// Service type stats
$service_stats = $db->query("
    SELECT service_type, COUNT(*) as cnt, 
           COUNT(IF(status='Completed',1,NULL)) as completed
    FROM service_bookings
    WHERE booking_date BETWEEN '$from_date' AND '$to_date'
    GROUP BY service_type
")->fetch_all(MYSQLI_ASSOC);

// Top mechanics
$top_mechanics = $db->query("
    SELECT m.name, COUNT(s.id) as service_count, 
           ROUND(AVG(f.rating),1) as avg_rating
    FROM mechanics m
    LEFT JOIN services s ON s.mechanic_id = m.id
    LEFT JOIN feedback f ON f.service_id = s.id
    GROUP BY m.id, m.name
    ORDER BY service_count DESC
")->fetch_all(MYSQLI_ASSOC);

// Top customers
$top_customers = $db->query("
    SELECT c.name, c.phone, COUNT(sb.id) as visits, 
           COALESCE(SUM(bl.grand_total),0) as spent
    FROM customers c
    LEFT JOIN service_bookings sb ON sb.customer_id = c.id AND sb.status='Completed'
    LEFT JOIN billing bl ON bl.customer_id = c.id AND bl.payment_status='Paid'
    GROUP BY c.id
    ORDER BY spent DESC
    LIMIT 5
")->fetch_all(MYSQLI_ASSOC);

// Period summary
$period_summary = $db->query("
    SELECT COUNT(*) as total_bookings,
           COUNT(IF(status='Completed',1,NULL)) as completed,
           COUNT(IF(status='Pending',1,NULL)) as pending,
           COUNT(IF(status='Cancelled',1,NULL)) as cancelled
    FROM service_bookings
    WHERE booking_date BETWEEN '$from_date' AND '$to_date'
")->fetch_assoc();

$period_revenue = $db->query("
    SELECT COALESCE(SUM(grand_total),0) as total,
           COALESCE(SUM(IF(payment_status='Paid',grand_total,0)),0) as collected,
           COALESCE(SUM(IF(payment_status='Pending',grand_total,0)),0) as pending
    FROM billing
    WHERE DATE(created_at) BETWEEN '$from_date' AND '$to_date'
")->fetch_assoc();

include '../includes/admin_header.php';
?>

<div class="page-header">
  <div class="page-header-left">
    <h1>📈 Reports & Analytics</h1>
    <div class="breadcrumb"><a href="dashboard.php">Dashboard</a> › <span>Reports</span></div>
  </div>
</div>

<!-- Date Filter -->
<div class="card mb-3">
  <form method="GET" style="display:flex; gap:12px; align-items:flex-end; flex-wrap:wrap">
    <div>
      <label class="form-label">From Date</label>
      <input type="date" name="from" class="form-control" value="<?= $from_date ?>">
    </div>
    <div>
      <label class="form-label">To Date</label>
      <input type="date" name="to" class="form-control" value="<?= $to_date ?>">
    </div>
    <button type="submit" class="btn btn-primary">📊 Generate Report</button>
    <a href="reports.php" class="btn btn-outline">Reset</a>
  </form>
</div>

<!-- Period Summary -->
<div class="stats-grid mb-3" style="grid-template-columns:repeat(auto-fit,minmax(160px,1fr))">
  <div class="stat-card blue">
    <div class="stat-icon blue">📅</div>
    <div><div class="stat-value"><?= $period_summary['total_bookings'] ?? 0 ?></div><div class="stat-label">Total Bookings</div></div>
  </div>
  <div class="stat-card green">
    <div class="stat-icon green">✅</div>
    <div><div class="stat-value"><?= $period_summary['completed'] ?? 0 ?></div><div class="stat-label">Completed</div></div>
  </div>
  <div class="stat-card red">
    <div class="stat-icon red">⏳</div>
    <div><div class="stat-value"><?= $period_summary['pending'] ?? 0 ?></div><div class="stat-label">Pending</div></div>
  </div>
  <div class="stat-card orange">
    <div class="stat-icon orange">💰</div>
    <div><div class="stat-value"><?= formatCurrency($period_revenue['collected'] ?? 0) ?></div><div class="stat-label">Revenue Collected</div></div>
  </div>
  <div class="stat-card purple">
    <div class="stat-icon purple">💸</div>
    <div><div class="stat-value"><?= formatCurrency($period_revenue['total'] ?? 0) ?></div><div class="stat-label">Total Billed</div></div>
  </div>
</div>

<!-- Monthly Revenue Table -->
<div class="grid-2 mb-3">
  <div class="card">
    <div class="card-header"><h3 class="card-title">Monthly Revenue (Last 12 Months)</h3></div>
    <div class="table-wrapper">
      <table>
        <thead><tr><th>Month</th><th>Bills</th><th>Billed</th><th>Collected</th></tr></thead>
        <tbody>
          <?php foreach ($monthly as $m): ?>
          <tr>
            <td style="font-weight:600"><?= $m['month'] ?></td>
            <td><?= $m['bills'] ?></td>
            <td><?= formatCurrency($m['revenue']) ?></td>
            <td style="color:var(--success); font-weight:700"><?= formatCurrency($m['collected']) ?></td>
          </tr>
          <?php endforeach; ?>
          <?php if (empty($monthly)): ?><tr><td colspan="4" class="text-center text-muted">No data</td></tr><?php endif; ?>
        </tbody>
      </table>
    </div>
  </div>

  <!-- Service Type Breakdown -->
  <div class="card">
    <div class="card-header"><h3 class="card-title">Services by Type (Selected Period)</h3></div>
    <?php if (empty($service_stats)): ?>
      <div class="empty-state"><div class="empty-icon">📊</div><p>No data for selected period</p></div>
    <?php else: ?>
      <?php foreach ($service_stats as $s): 
        $total = max(1, $s['cnt']);
        $pct = round(($s['completed'] / $total) * 100);
      ?>
      <div style="margin-bottom:16px">
        <div class="flex-between mb-1">
          <span style="font-size:13px; font-weight:600"><?= htmlspecialchars($s['service_type']) ?></span>
          <span style="font-size:12px"><?= $s['completed'] ?>/<?= $s['cnt'] ?> completed</span>
        </div>
        <div class="progress">
          <div class="progress-bar green" style="width:<?= $pct ?>%"></div>
        </div>
        <div style="font-size:11px; color:var(--text-muted); margin-top:4px"><?= $pct ?>% completion rate</div>
      </div>
      <?php endforeach; ?>
    <?php endif; ?>
  </div>
</div>

<div class="grid-2">
  <!-- Top Mechanics -->
  <div class="card">
    <div class="card-header"><h3 class="card-title">Mechanic Performance</h3></div>
    <div class="table-wrapper">
      <table>
        <thead><tr><th>Mechanic</th><th>Services</th><th>Avg. Rating</th></tr></thead>
        <tbody>
          <?php foreach ($top_mechanics as $m): ?>
          <tr>
            <td>
              <div class="flex gap-2" style="align-items:center">
                <div class="avatar"><?= strtoupper(substr($m['name'], 0, 1)) ?></div>
                <?= htmlspecialchars($m['name']) ?>
              </div>
            </td>
            <td><span class="badge badge-info"><?= $m['service_count'] ?></span></td>
            <td>
              <?php if ($m['avg_rating']): ?>
                <span style="color:var(--warning)">⭐ <?= $m['avg_rating'] ?>/5</span>
              <?php else: ?>
                <span class="text-muted">N/A</span>
              <?php endif; ?>
            </td>
          </tr>
          <?php endforeach; ?>
        </tbody>
      </table>
    </div>
  </div>

  <!-- Top Customers -->
  <div class="card">
    <div class="card-header"><h3 class="card-title">Top Customers by Spend</h3></div>
    <div class="table-wrapper">
      <table>
        <thead><tr><th>Customer</th><th>Visits</th><th>Total Spent</th></tr></thead>
        <tbody>
          <?php foreach ($top_customers as $c): ?>
          <tr>
            <td>
              <div style="font-weight:600"><?= htmlspecialchars($c['name']) ?></div>
              <div style="font-size:12px; color:var(--text-muted)"><?= $c['phone'] ?></div>
            </td>
            <td><?= $c['visits'] ?></td>
            <td style="font-weight:700; color:var(--primary)"><?= formatCurrency($c['spent']) ?></td>
          </tr>
          <?php endforeach; ?>
          <?php if (empty($top_customers)): ?><tr><td colspan="3" class="text-center text-muted">No data</td></tr><?php endif; ?>
        </tbody>
      </table>
    </div>
  </div>
</div>

<?php include '../includes/admin_footer.php'; ?>
