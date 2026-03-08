<?php
require_once '../includes/config.php';
requireAdmin();
$page_title = 'Customer Detail';
$db = getDB();
$id = intval($_GET['id'] ?? 0);
if (!$id) { header('Location: customers.php'); exit; }

$customer = $db->query("SELECT * FROM customers WHERE id=$id")->fetch_assoc();
if (!$customer) { header('Location: customers.php'); exit; }

$bikes = $db->query("SELECT * FROM bikes WHERE customer_id=$id");
$bookings = $db->query("
    SELECT sb.*, b.brand, b.model, b.registration_number
    FROM service_bookings sb JOIN bikes b ON b.id=sb.bike_id
    WHERE sb.customer_id=$id ORDER BY sb.created_at DESC LIMIT 10
");
$billing = $db->query("SELECT COALESCE(SUM(grand_total),0) as total, COALESCE(SUM(IF(payment_status='Paid',grand_total,0)),0) as paid FROM billing WHERE customer_id=$id")->fetch_assoc();
$feedback = $db->query("SELECT ROUND(AVG(rating),1) as avg, COUNT(*) as cnt FROM feedback WHERE customer_id=$id")->fetch_assoc();

include '../includes/admin_header.php';
?>
<div class="page-header">
  <div class="page-header-left">
    <h1>Customer: <?= htmlspecialchars($customer['name']) ?></h1>
    <div class="breadcrumb"><a href="dashboard.php">Dashboard</a> › <a href="customers.php">Customers</a> › <span><?= htmlspecialchars($customer['name']) ?></span></div>
  </div>
  <div class="flex gap-2">
    <a href="customers.php?action=edit&id=<?= $id ?>" class="btn btn-warning">✏️ Edit</a>
    <a href="bookings.php?action=new&customer_id=<?= $id ?>" class="btn btn-primary">+ New Booking</a>
  </div>
</div>

<div class="grid-2 mb-3">
  <div class="card">
    <div class="card-header"><h3 class="card-title">Customer Info</h3></div>
    <div style="display:flex; align-items:center; gap:16px; margin-bottom:20px">
      <div style="width:64px; height:64px; border-radius:16px; background:linear-gradient(135deg,var(--primary),var(--accent)); display:flex; align-items:center; justify-content:center; font-size:28px; font-weight:800">
        <?= strtoupper(substr($customer['name'],0,1)) ?>
      </div>
      <div>
        <div style="font-size:20px; font-weight:800"><?= htmlspecialchars($customer['name']) ?></div>
        <div style="color:var(--text-muted)"><?= htmlspecialchars($customer['email']) ?></div>
        <div><?= $customer['is_active'] ? '<span class="badge badge-success">Active</span>' : '<span class="badge badge-danger">Inactive</span>' ?></div>
      </div>
    </div>
    <div class="flex-between mb-2"><span class="text-muted fs-12">Phone</span><span><?= htmlspecialchars($customer['phone']) ?></span></div>
    <div class="flex-between mb-2"><span class="text-muted fs-12">City</span><span><?= htmlspecialchars($customer['city'] ?: 'N/A') ?></span></div>
    <div class="flex-between mb-2"><span class="text-muted fs-12">Joined</span><span><?= date('d M Y', strtotime($customer['created_at'])) ?></span></div>
    <?php if ($customer['address']): ?>
    <div class="mt-2"><div class="text-muted fs-12">Address</div><div style="font-size:14px; margin-top:4px"><?= htmlspecialchars($customer['address']) ?></div></div>
    <?php endif; ?>
  </div>

  <div class="card">
    <div class="card-header"><h3 class="card-title">Customer Stats</h3></div>
    <div class="flex-between mb-3"><span>Total Bikes</span><span class="chip primary">🏍️ <?= $bikes ? $bikes->num_rows : 0 ?></span></div>
    <div class="flex-between mb-3"><span>Total Billed</span><span style="font-weight:700; color:var(--primary)"><?= formatCurrency($billing['total']) ?></span></div>
    <div class="flex-between mb-3"><span>Amount Paid</span><span style="font-weight:700; color:var(--success)"><?= formatCurrency($billing['paid']) ?></span></div>
    <div class="flex-between mb-3"><span>Avg. Rating Given</span><span><?= $feedback['avg'] ? '⭐ '.$feedback['avg'].'/5 ('.$feedback['cnt'].' reviews)' : 'No reviews' ?></span></div>
  </div>
</div>

<!-- Bikes -->
<div class="card mb-3">
  <div class="card-header"><h3 class="card-title">Registered Bikes</h3></div>
  <div class="table-wrapper">
    <table>
      <thead><tr><th>Bike</th><th>Reg. No</th><th>Year</th><th>Fuel</th><th>KM</th><th>Actions</th></tr></thead>
      <tbody>
        <?php if ($bikes && $bikes->num_rows > 0): ?>
          <?php $bikes->data_seek(0); while ($b = $bikes->fetch_assoc()): ?>
          <tr>
            <td><strong><?= htmlspecialchars($b['brand'].' '.$b['model']) ?></strong></td>
            <td><span class="chip primary"><?= htmlspecialchars($b['registration_number']) ?></span></td>
            <td><?= $b['year'] ?></td>
            <td><?= $b['fuel_type'] ?></td>
            <td><?= number_format($b['current_km']) ?> km</td>
            <td>
              <a href="bookings.php?action=new&bike_id=<?= $b['id'] ?>" class="btn btn-sm btn-primary">📅 Book</a>
              <a href="bikes.php?action=edit&id=<?= $b['id'] ?>" class="btn btn-sm btn-warning">✏️</a>
            </td>
          </tr>
          <?php endwhile; ?>
        <?php else: ?>
          <tr><td colspan="6" class="text-center text-muted">No bikes registered</td></tr>
        <?php endif; ?>
      </tbody>
    </table>
  </div>
</div>

<!-- Recent Bookings -->
<div class="card">
  <div class="card-header"><h3 class="card-title">Recent Bookings</h3></div>
  <div class="table-wrapper">
    <table>
      <thead><tr><th>Bike</th><th>Service</th><th>Date</th><th>Status</th></tr></thead>
      <tbody>
        <?php if ($bookings && $bookings->num_rows > 0): ?>
          <?php while ($b = $bookings->fetch_assoc()): ?>
          <tr>
            <td><?= htmlspecialchars($b['brand'].' '.$b['model']) ?> <span class="chip primary" style="font-size:11px"><?= htmlspecialchars($b['registration_number']) ?></span></td>
            <td><?= htmlspecialchars($b['service_type']) ?></td>
            <td><?= date('d M Y', strtotime($b['booking_date'])) ?></td>
            <td><?= getStatusBadge($b['status']) ?></td>
          </tr>
          <?php endwhile; ?>
        <?php else: ?>
          <tr><td colspan="4" class="text-center text-muted">No bookings</td></tr>
        <?php endif; ?>
      </tbody>
    </table>
  </div>
</div>

<?php include '../includes/admin_footer.php'; ?>
