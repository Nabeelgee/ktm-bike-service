<?php
require_once '../includes/config.php';
requireAdmin();
$page_title = 'Bike Detail';
$db = getDB();
$id = intval($_GET['id'] ?? 0);
if (!$id) { header('Location: bikes.php'); exit; }

$bike = $db->query("
    SELECT b.*, c.name as customer_name, c.phone as customer_phone, c.email as customer_email
    FROM bikes b JOIN customers c ON c.id=b.customer_id
    WHERE b.id=$id
")->fetch_assoc();
if (!$bike) { header('Location: bikes.php'); exit; }

$services = $db->query("
    SELECT s.*, m.name as mechanic_name, bl.bill_number, bl.grand_total, bl.payment_status
    FROM services s
    LEFT JOIN mechanics m ON m.id=s.mechanic_id
    LEFT JOIN billing bl ON bl.service_id=s.id
    WHERE s.bike_id=$id ORDER BY s.service_date DESC
");

$reminders = $db->query("SELECT * FROM service_reminders WHERE bike_id=$id ORDER BY reminder_date ASC");
$service_count = $db->query("SELECT COUNT(*) as c FROM service_bookings WHERE bike_id=$id AND status='Completed'")->fetch_assoc()['c'];

include '../includes/admin_header.php';
?>
<div class="page-header">
  <div class="page-header-left">
    <h1>🏍️ <?= htmlspecialchars($bike['brand'] . ' ' . $bike['model']) ?></h1>
    <div class="breadcrumb"><a href="dashboard.php">Dashboard</a> › <a href="bikes.php">Bikes</a> › <span><?= htmlspecialchars($bike['registration_number']) ?></span></div>
  </div>
  <div class="flex gap-2">
    <a href="bikes.php?action=edit&id=<?= $id ?>" class="btn btn-warning">✏️ Edit Bike</a>
    <a href="bookings.php?action=new&bike_id=<?= $id ?>" class="btn btn-primary">📅 Book Service</a>
  </div>
</div>

<div class="grid-2 mb-3">
  <div class="card">
    <div class="card-header"><h3 class="card-title">Bike Information</h3></div>
    <div style="font-size:64px; text-align:center; padding:16px 0">🏍️</div>
    <div class="grid-2" style="gap:12px">
      <div><div class="text-muted fs-12">Brand</div><div style="font-weight:700"><?= htmlspecialchars($bike['brand']) ?></div></div>
      <div><div class="text-muted fs-12">Model</div><div style="font-weight:700"><?= htmlspecialchars($bike['model']) ?></div></div>
      <div><div class="text-muted fs-12">Year</div><div style="font-weight:700"><?= $bike['year'] ?></div></div>
      <div><div class="text-muted fs-12">Color</div><div style="font-weight:700"><?= htmlspecialchars($bike['color'] ?: 'N/A') ?></div></div>
      <div><div class="text-muted fs-12">Fuel Type</div><div style="font-weight:700"><?= $bike['fuel_type'] ?></div></div>
      <div><div class="text-muted fs-12">Current KM</div><div style="font-weight:700; color:var(--primary)"><?= number_format($bike['current_km']) ?> km</div></div>
      <div><div class="text-muted fs-12">Reg. No.</div><div><span class="chip primary"><?= htmlspecialchars($bike['registration_number']) ?></span></div></div>
      <div><div class="text-muted fs-12">Services Done</div><div style="font-weight:700"><?= $service_count ?></div></div>
    </div>
    <?php if ($bike['engine_number'] || $bike['chassis_number']): ?>
    <div class="divider"></div>
    <div class="grid-2" style="gap:12px">
      <div><div class="text-muted fs-12">Engine No.</div><div style="font-size:13px"><?= htmlspecialchars($bike['engine_number'] ?: 'N/A') ?></div></div>
      <div><div class="text-muted fs-12">Chassis No.</div><div style="font-size:13px"><?= htmlspecialchars($bike['chassis_number'] ?: 'N/A') ?></div></div>
    </div>
    <?php endif; ?>
  </div>

  <div class="card">
    <div class="card-header"><h3 class="card-title">Owner Details</h3></div>
    <div style="display:flex; align-items:center; gap:16px; margin-bottom:20px">
      <div class="avatar" style="width:56px; height:56px; font-size:22px"><?= strtoupper(substr($bike['customer_name'],0,1)) ?></div>
      <div>
        <div style="font-size:18px; font-weight:800"><?= htmlspecialchars($bike['customer_name']) ?></div>
        <div style="color:var(--text-muted); font-size:13px"><?= htmlspecialchars($bike['customer_email']) ?></div>
      </div>
    </div>
    <div class="flex-between mb-2"><span class="text-muted fs-12">Phone</span><span><?= htmlspecialchars($bike['customer_phone']) ?></span></div>
    <div class="mt-3">
      <a href="customer_detail.php?id=<?= $bike['customer_id'] ?>" class="btn btn-outline" style="width:100%; justify-content:center">👤 View Customer Profile</a>
    </div>

    <?php if ($reminders && $reminders->num_rows > 0): ?>
    <div class="divider"></div>
    <div style="font-weight:700; margin-bottom:12px">⏰ Service Reminders</div>
    <?php while ($r = $reminders->fetch_assoc()): ?>
      <div class="flex-between mb-2">
        <span class="text-muted fs-12"><?= $r['reminder_type'] ?></span>
        <span style="font-weight:600; color:var(--warning)"><?= date('d M Y', strtotime($r['reminder_date'])) ?></span>
      </div>
    <?php endwhile; ?>
    <?php endif; ?>
  </div>
</div>

<!-- Service History -->
<div class="card">
  <div class="card-header">
    <h3 class="card-title">Service History</h3>
    <a href="bookings.php?action=new&bike_id=<?= $id ?>" class="btn btn-sm btn-primary">+ Book Service</a>
  </div>
  <div class="table-wrapper">
    <table>
      <thead><tr><th>Service Type</th><th>Date</th><th>KM</th><th>Mechanic</th><th>Status</th><th>Bill</th></tr></thead>
      <tbody>
        <?php if ($services && $services->num_rows > 0): ?>
          <?php while ($s = $services->fetch_assoc()): ?>
          <tr>
            <td style="font-weight:600"><?= htmlspecialchars($s['service_type']) ?> <?= $s['is_free_service'] ? '<span class="badge badge-success">FREE</span>' : '' ?></td>
            <td><?= date('d M Y', strtotime($s['service_date'])) ?></td>
            <td><?= number_format($s['km_at_service']) ?> km</td>
            <td><?= htmlspecialchars($s['mechanic_name'] ?: 'N/A') ?></td>
            <td><?= getStatusBadge($s['service_status']) ?></td>
            <td><?= $s['bill_number'] ? formatCurrency($s['grand_total']) . ' — ' . getStatusBadge($s['payment_status']) : '-' ?></td>
          </tr>
          <?php endwhile; ?>
        <?php else: ?>
          <tr><td colspan="6" class="text-center text-muted" style="padding:30px">No services recorded yet</td></tr>
        <?php endif; ?>
      </tbody>
    </table>
  </div>
</div>

<?php include '../includes/admin_footer.php'; ?>
