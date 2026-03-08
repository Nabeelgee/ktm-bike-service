<?php
require_once '../includes/config.php';
requireCustomer();

$db = getDB();
$customer_id = $_SESSION['customer_id'];

$services = $db->query("
    SELECT s.*, b.brand, b.model, b.registration_number, m.name as mechanic_name,
           bl.bill_number, bl.grand_total, bl.payment_status, bl.id as bill_id
    FROM services s
    JOIN bikes b ON b.id = s.bike_id
    LEFT JOIN mechanics m ON m.id = s.mechanic_id
    LEFT JOIN billing bl ON bl.service_id = s.id
    WHERE s.customer_id = $customer_id
    ORDER BY s.service_date DESC
");
?>
<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title>Service History | BikeServe Pro</title>
  <link rel="stylesheet" href="<?= APP_URL ?>/assets/css/style.css">
</head>
<body>
<div class="app-layout">
  <?php include 'sidebar.php'; ?>
  <div class="main-content">
    <header class="top-header">
      <button class="header-btn" onclick="document.getElementById('sidebar').classList.toggle('open')">☰</button>
      <span class="header-title">Service History</span>
    </header>
    <div class="page-content">
      <div class="page-header">
        <h1>🛠️ My Service History</h1>
      </div>

      <?php if ($services && $services->num_rows > 0): ?>
        <?php while ($row = $services->fetch_assoc()): ?>
        <div class="card mb-3" style="border-left: 4px solid <?= $row['service_status'] === 'Completed' ? 'var(--success)' : 'var(--warning)' ?>">
          <div style="display:flex; align-items:flex-start; justify-content:space-between; flex-wrap:wrap; gap:16px">
            <div style="flex:1">
              <div style="display:flex; align-items:center; gap:12px; margin-bottom:12px">
                <div style="font-size:32px">🏍️</div>
                <div>
                  <h3 style="font-family:var(--font-heading); font-size:18px"><?= htmlspecialchars($row['service_type']) ?></h3>
                  <div style="color:var(--text-muted); font-size:13px">
                    <?= htmlspecialchars($row['brand'] . ' ' . $row['model']) ?> • <?= htmlspecialchars($row['registration_number']) ?>
                  </div>
                </div>
              </div>

              <div class="grid-3" style="gap:12px; margin-bottom:16px">
                <div><div class="text-muted fs-12">Service Date</div><div style="font-weight:600"><?= date('d M Y', strtotime($row['service_date'])) ?></div></div>
                <div><div class="text-muted fs-12">KM at Service</div><div style="font-weight:600"><?= number_format($row['km_at_service']) ?> km</div></div>
                <div><div class="text-muted fs-12">Mechanic</div><div style="font-weight:600"><?= htmlspecialchars($row['mechanic_name'] ?: 'N/A') ?></div></div>
                <?php if ($row['next_service_date']): ?>
                <div><div class="text-muted fs-12">Next Service</div><div style="font-weight:600; color:var(--warning)"><?= date('d M Y', strtotime($row['next_service_date'])) ?></div></div>
                <?php endif; ?>
                <?php if ($row['next_service_km']): ?>
                <div><div class="text-muted fs-12">Next Service KM</div><div style="font-weight:600; color:var(--warning)"><?= number_format($row['next_service_km']) ?> km</div></div>
                <?php endif; ?>
              </div>

              <!-- Service Checklist -->
              <div style="margin-bottom:16px">
                <div class="text-muted fs-12" style="margin-bottom:8px">SERVICES PERFORMED</div>
                <div style="display:flex; flex-wrap:wrap; gap:8px">
                  <?php
                  $checks = [
                    'oil_change' => '🛢️ Oil Change',
                    'brake_adjustment' => '🔴 Brake Adjustment',
                    'chain_cleaning' => '⛓️ Chain Cleaning',
                    'filter_cleaning' => '🌬️ Filter Cleaning',
                    'engine_tuning' => '⚙️ Engine Tuning',
                    'battery_check' => '🔋 Battery Check',
                    'full_inspection' => '🔍 Full Inspection',
                    'tyre_pressure_check' => '🔵 Tyre Check',
                    'light_check' => '💡 Light Check',
                    'clutch_adjustment' => '🔧 Clutch Adj.',
                    'coolant_check' => '💧 Coolant',
                  ];
                  foreach ($checks as $key => $label) {
                    if ($row[$key]) {
                      echo "<span class='chip success'>$label</span>";
                    }
                  }
                  ?>
                  <?php if ($row['is_free_service']): ?><span class="chip primary">🎁 FREE SERVICE</span><?php endif; ?>
                </div>
              </div>

              <?php if ($row['mechanic_remarks']): ?>
              <div style="background:var(--surface2); border-radius:var(--radius); padding:12px; border-left:3px solid var(--primary)">
                <div class="text-muted fs-12" style="margin-bottom:4px">MECHANIC REMARKS</div>
                <p style="font-size:14px"><?= htmlspecialchars($row['mechanic_remarks']) ?></p>
              </div>
              <?php endif; ?>
            </div>

            <div style="display:flex; flex-direction:column; align-items:flex-end; gap:8px; min-width:160px">
              <?= getStatusBadge($row['service_status']) ?>
              <?php if ($row['bill_number']): ?>
                <div style="text-align:right">
                  <div class="text-muted fs-12">Bill Amount</div>
                  <div style="font-size:20px; font-weight:800; color:var(--primary)"><?= formatCurrency($row['grand_total']) ?></div>
                  <?= getStatusBadge($row['payment_status']) ?>
                </div>
                <a href="../admin/billing.php?action=print&id=<?= $row['bill_id'] ?>" target="_blank" class="btn btn-sm btn-primary">🖨️ Download Bill</a>
              <?php endif; ?>
              <?php if ($row['service_status'] === 'Completed'): ?>
                <a href="feedback.php?service_id=<?= $row['id'] ?>" class="btn btn-sm btn-outline">⭐ Rate Service</a>
              <?php endif; ?>
            </div>
          </div>
        </div>
        <?php endwhile; ?>
      <?php else: ?>
        <div class="card">
          <div class="empty-state">
            <div class="empty-icon">🛠️</div>
            <p>No service history yet</p>
            <a href="book_service.php" class="btn btn-primary mt-2">📅 Book Your First Service</a>
          </div>
        </div>
      <?php endif; ?>
    </div>
  </div>
</div>
</body>
</html>
