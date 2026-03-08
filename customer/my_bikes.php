<?php
require_once '../includes/config.php';
requireCustomer();

$db = getDB();
$customer_id = $_SESSION['customer_id'];

$view_id = intval($_GET['id'] ?? 0);

$bikes = $db->query("SELECT * FROM bikes WHERE customer_id=$customer_id ORDER BY created_at DESC");

$selected_bike = null;
$bike_services = null;
if ($view_id) {
    $selected_bike = $db->query("SELECT * FROM bikes WHERE id=$view_id AND customer_id=$customer_id")->fetch_assoc();
    if ($selected_bike) {
        $bike_services = $db->query("
            SELECT s.*, m.name as mechanic_name, bl.bill_number, bl.grand_total, bl.payment_status, bl.id as bill_id
            FROM services s
            LEFT JOIN mechanics m ON m.id = s.mechanic_id
            LEFT JOIN billing bl ON bl.service_id = s.id
            WHERE s.bike_id = $view_id
            ORDER BY s.service_date DESC
        ");
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title>My Bikes | BikeServe Pro</title>
  <link rel="stylesheet" href="<?= APP_URL ?>/assets/css/style.css">
</head>
<body>
<div class="app-layout">
  <?php include 'sidebar.php'; ?>
  <div class="main-content">
    <header class="top-header">
      <button class="header-btn" onclick="document.getElementById('sidebar').classList.toggle('open')">☰</button>
      <span class="header-title">My Bikes</span>
    </header>
    <div class="page-content">
      <div class="page-header">
        <h1>🏍️ My Bikes</h1>
      </div>

      <?php if ($bikes && $bikes->num_rows > 0): ?>
        <!-- Bike Cards Grid -->
        <div class="grid-3 mb-3">
          <?php $bikes->data_seek(0); while ($b = $bikes->fetch_assoc()): ?>
          <a href="?id=<?= $b['id'] ?>" style="text-decoration:none">
            <div class="bike-card <?= $view_id == $b['id'] ? 'active' : '' ?>" style="<?= $view_id == $b['id'] ? 'border-color:var(--primary)' : '' ?>">
              <div class="bike-card-header">
                <div class="bike-icon">🏍️</div>
                <div>
                  <div style="font-weight:800; font-family:var(--font-heading); font-size:17px"><?= htmlspecialchars($b['brand']) ?></div>
                  <div style="color:var(--text-muted); font-size:13px"><?= htmlspecialchars($b['model']) ?></div>
                </div>
              </div>
              <div style="display:flex; flex-direction:column; gap:6px">
                <div class="flex-between fs-12">
                  <span class="text-muted">Registration</span>
                  <span class="chip primary"><?= htmlspecialchars($b['registration_number']) ?></span>
                </div>
                <div class="flex-between fs-12">
                  <span class="text-muted">Year</span>
                  <span><?= $b['year'] ?></span>
                </div>
                <div class="flex-between fs-12">
                  <span class="text-muted">KM Reading</span>
                  <span><?= number_format($b['current_km']) ?> km</span>
                </div>
                <div class="flex-between fs-12">
                  <span class="text-muted">Fuel</span>
                  <span><?= $b['fuel_type'] ?></span>
                </div>
                <?php if ($b['color']): ?>
                <div class="flex-between fs-12">
                  <span class="text-muted">Color</span>
                  <span><?= htmlspecialchars($b['color']) ?></span>
                </div>
                <?php endif; ?>
              </div>
              <div class="mt-2" style="display:flex; gap:8px">
                <a href="book_service.php" class="btn btn-sm btn-primary" style="flex:1; justify-content:center" onclick="event.stopPropagation()">📅 Book</a>
              </div>
            </div>
          </a>
          <?php endwhile; ?>
        </div>

        <?php if ($selected_bike): ?>
        <!-- Bike Detail View -->
        <div class="card mb-3">
          <div class="card-header">
            <h3 class="card-title">🏍️ <?= htmlspecialchars($selected_bike['brand'] . ' ' . $selected_bike['model']) ?> Details</h3>
            <span class="chip primary"><?= htmlspecialchars($selected_bike['registration_number']) ?></span>
          </div>
          <div class="grid-3" style="gap:16px; margin-bottom:20px">
            <div><div class="text-muted fs-12">Brand</div><div style="font-weight:700"><?= htmlspecialchars($selected_bike['brand']) ?></div></div>
            <div><div class="text-muted fs-12">Model</div><div style="font-weight:700"><?= htmlspecialchars($selected_bike['model']) ?></div></div>
            <div><div class="text-muted fs-12">Year</div><div style="font-weight:700"><?= $selected_bike['year'] ?></div></div>
            <div><div class="text-muted fs-12">Color</div><div style="font-weight:700"><?= htmlspecialchars($selected_bike['color'] ?: 'N/A') ?></div></div>
            <div><div class="text-muted fs-12">Fuel Type</div><div style="font-weight:700"><?= $selected_bike['fuel_type'] ?></div></div>
            <div><div class="text-muted fs-12">Current KM</div><div style="font-weight:700; color:var(--primary)"><?= number_format($selected_bike['current_km']) ?> km</div></div>
            <div><div class="text-muted fs-12">Engine No.</div><div style="font-weight:700"><?= htmlspecialchars($selected_bike['engine_number'] ?: 'N/A') ?></div></div>
            <div><div class="text-muted fs-12">Chassis No.</div><div style="font-weight:700"><?= htmlspecialchars($selected_bike['chassis_number'] ?: 'N/A') ?></div></div>
            <div><div class="text-muted fs-12">Purchase Date</div><div style="font-weight:700"><?= $selected_bike['purchase_date'] ? date('d M Y', strtotime($selected_bike['purchase_date'])) : 'N/A' ?></div></div>
          </div>
          <?php if ($selected_bike['notes']): ?>
            <div style="background:var(--surface2); border-radius:var(--radius); padding:12px; border-left:3px solid var(--primary)">
              <div class="text-muted fs-12">Notes</div>
              <p style="font-size:14px; margin-top:4px"><?= htmlspecialchars($selected_bike['notes']) ?></p>
            </div>
          <?php endif; ?>
        </div>

        <!-- Service History for this bike -->
        <div class="card">
          <div class="card-header">
            <h3 class="card-title">🛠️ Service History for This Bike</h3>
          </div>
          <?php if ($bike_services && $bike_services->num_rows > 0): ?>
          <div class="table-wrapper">
            <table>
              <thead>
                <tr><th>Service Type</th><th>Date</th><th>KM</th><th>Mechanic</th><th>Status</th><th>Bill</th><th>Actions</th></tr>
              </thead>
              <tbody>
                <?php while ($s = $bike_services->fetch_assoc()): ?>
                <tr>
                  <td style="font-weight:600"><?= htmlspecialchars($s['service_type']) ?></td>
                  <td><?= date('d M Y', strtotime($s['service_date'])) ?></td>
                  <td><?= number_format($s['km_at_service']) ?> km</td>
                  <td><?= htmlspecialchars($s['mechanic_name'] ?: 'N/A') ?></td>
                  <td><?= getStatusBadge($s['service_status']) ?></td>
                  <td>
                    <?php if ($s['bill_number']): ?>
                      <span style="font-size:12px; color:var(--primary)"><?= $s['bill_number'] ?></span><br>
                      <span style="font-weight:700"><?= formatCurrency($s['grand_total']) ?></span>
                    <?php else: ?>-<?php endif; ?>
                  </td>
                  <td>
                    <?php if ($s['bill_id']): ?>
                      <a href="../admin/billing.php?action=print&id=<?= $s['bill_id'] ?>" target="_blank" class="btn btn-sm btn-primary">🖨️ Bill</a>
                    <?php endif; ?>
                    <?php if ($s['service_status'] === 'Completed'): ?>
                      <a href="feedback.php?service_id=<?= $s['id'] ?>" class="btn btn-sm btn-outline">⭐ Rate</a>
                    <?php endif; ?>
                  </td>
                </tr>
                <?php endwhile; ?>
              </tbody>
            </table>
          </div>
          <?php else: ?>
            <div class="empty-state"><div class="empty-icon">🛠️</div><p>No services recorded for this bike yet</p></div>
          <?php endif; ?>
        </div>
        <?php endif; ?>

      <?php else: ?>
        <div class="card">
          <div class="empty-state">
            <div class="empty-icon">🏍️</div>
            <p>No bikes registered under your account</p>
            <p style="font-size:13px; margin-top:8px; color:var(--text-muted)">Visit our service centre to register your bike.</p>
          </div>
        </div>
      <?php endif; ?>
    </div>
  </div>
</div>
</body>
</html>
