<?php
require_once '../includes/config.php';
requireCustomer();

$db = getDB();
$customer_id = $_SESSION['customer_id'];

$bills = $db->query("
    SELECT bl.*, b.brand, b.model, b.registration_number, s.service_type, s.service_date
    FROM billing bl
    JOIN bikes b ON b.id = bl.bike_id
    JOIN services s ON s.id = bl.service_id
    WHERE bl.customer_id = $customer_id
    ORDER BY bl.created_at DESC
");

$total_spent  = $db->query("SELECT COALESCE(SUM(grand_total),0) as t FROM billing WHERE customer_id=$customer_id AND payment_status='Paid'")->fetch_assoc()['t'];
$total_pending= $db->query("SELECT COALESCE(SUM(grand_total),0) as t FROM billing WHERE customer_id=$customer_id AND payment_status='Pending'")->fetch_assoc()['t'];
?>
<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title>My Bills | BikeServe Pro</title>
  <link rel="stylesheet" href="<?= APP_URL ?>/assets/css/style.css">
</head>
<body>
<div class="app-layout">
  <?php include 'sidebar.php'; ?>
  <div class="main-content">
    <header class="top-header">
      <button class="header-btn" onclick="document.getElementById('sidebar').classList.toggle('open')">☰</button>
      <span class="header-title">My Bills</span>
    </header>
    <div class="page-content">
      <div class="page-header">
        <h1>💰 My Bills</h1>
      </div>

      <div class="stats-grid mb-3" style="grid-template-columns: repeat(3,1fr)">
        <div class="stat-card green">
          <div class="stat-icon green">💵</div>
          <div><div class="stat-value"><?= formatCurrency($total_spent) ?></div><div class="stat-label">Total Paid</div></div>
        </div>
        <div class="stat-card red">
          <div class="stat-icon red">⏳</div>
          <div><div class="stat-value"><?= formatCurrency($total_pending) ?></div><div class="stat-label">Pending Payment</div></div>
        </div>
        <div class="stat-card blue">
          <div class="stat-icon blue">📄</div>
          <div><div class="stat-value"><?= $bills ? $bills->num_rows : 0 ?></div><div class="stat-label">Total Bills</div></div>
        </div>
      </div>

      <div class="card">
        <div class="card-header"><h3 class="card-title">All Bills</h3></div>
        <?php if ($bills && $bills->num_rows > 0): ?>
        <div class="table-wrapper">
          <table>
            <thead>
              <tr><th>Bill No.</th><th>Bike</th><th>Service</th><th>Date</th><th>Labour</th><th>Parts</th><th>Total</th><th>Status</th><th>Actions</th></tr>
            </thead>
            <tbody>
              <?php while ($row = $bills->fetch_assoc()): ?>
              <tr>
                <td><span class="chip primary"><?= htmlspecialchars($row['bill_number']) ?></span></td>
                <td>
                  <div style="font-weight:600"><?= htmlspecialchars($row['brand'] . ' ' . $row['model']) ?></div>
                  <div style="font-size:12px; color:var(--text-muted)"><?= htmlspecialchars($row['registration_number']) ?></div>
                </td>
                <td><?= htmlspecialchars($row['service_type']) ?></td>
                <td><?= date('d M Y', strtotime($row['service_date'])) ?></td>
                <td><?= formatCurrency($row['labour_charges']) ?></td>
                <td><?= formatCurrency($row['parts_total']) ?></td>
                <td style="font-weight:800; color:var(--primary); font-size:16px"><?= formatCurrency($row['grand_total']) ?></td>
                <td>
                  <?= getStatusBadge($row['payment_status']) ?>
                  <div style="font-size:11px; color:var(--text-muted); margin-top:2px"><?= $row['payment_method'] ?></div>
                </td>
                <td>
                  <a href="../admin/billing.php?action=print&id=<?= $row['id'] ?>" target="_blank" class="btn btn-sm btn-primary">🖨️ Download</a>
                </td>
              </tr>
              <?php endwhile; ?>
            </tbody>
          </table>
        </div>
        <?php else: ?>
          <div class="empty-state"><div class="empty-icon">💰</div><p>No bills yet</p></div>
        <?php endif; ?>
      </div>
    </div>
  </div>
</div>
</body>
</html>
