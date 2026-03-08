<?php
require_once '../includes/config.php';
requireAdmin();

$page_title = 'Billing';
$db = getDB();
$action = $_GET['action'] ?? 'list';

// Update payment status
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['update_payment'])) {
    $id = intval($_POST['bill_id']);
    $status = sanitize($_POST['payment_status']);
    $method = sanitize($_POST['payment_method']);
    $date   = $status === 'Paid' ? date('Y-m-d') : null;
    $date_sql = $date ? "'$date'" : 'NULL';
    $db->query("UPDATE billing SET payment_status='$status', payment_method='$method', payment_date=$date_sql WHERE id=$id");
    $_SESSION['flash_success'] = 'Payment status updated!';
    header('Location: billing.php');
    exit;
}

// Filter
$search = sanitize($_GET['search'] ?? '');
$payment_filter = sanitize($_GET['payment_status'] ?? '');
$service_filter = intval($_GET['service_id'] ?? 0);
$where_parts = [];
if ($search) $where_parts[] = "(c.name LIKE '%$search%' OR bl.bill_number LIKE '%$search%')";
if ($payment_filter) $where_parts[] = "bl.payment_status = '$payment_filter'";
if ($service_filter) $where_parts[] = "bl.service_id = $service_filter";
$where = $where_parts ? 'WHERE ' . implode(' AND ', $where_parts) : '';

$bills = $db->query("
    SELECT bl.*, c.name as customer_name, c.phone as customer_phone,
           b.brand, b.model, b.registration_number,
           s.service_type, s.service_date
    FROM billing bl
    JOIN customers c ON c.id = bl.customer_id
    JOIN bikes b ON b.id = bl.bike_id
    JOIN services s ON s.id = bl.service_id
    $where
    ORDER BY bl.created_at DESC
");

// Revenue stats
$total_revenue = $db->query("SELECT COALESCE(SUM(grand_total),0) as t FROM billing WHERE payment_status='Paid'")->fetch_assoc()['t'];
$pending_revenue = $db->query("SELECT COALESCE(SUM(grand_total),0) as t FROM billing WHERE payment_status='Pending'")->fetch_assoc()['t'];
$monthly_rev = $db->query("SELECT COALESCE(SUM(grand_total),0) as t FROM billing WHERE payment_status='Paid' AND MONTH(created_at)=MONTH(NOW())")->fetch_assoc()['t'];

// Print bill
if ($action === 'print' && isset($_GET['id'])) {
    $bill_id = intval($_GET['id']);
    $bill = $db->query("
        SELECT bl.*, c.name as customer_name, c.phone, c.email, c.address, c.city,
               b.brand, b.model, b.registration_number, b.engine_number, b.chassis_number,
               s.service_type, s.service_date, s.km_at_service, s.next_service_date, s.next_service_km,
               s.mechanic_remarks, m.name as mechanic_name
        FROM billing bl
        JOIN customers c ON c.id = bl.customer_id
        JOIN bikes b ON b.id = bl.bike_id
        JOIN services s ON s.id = bl.service_id
        LEFT JOIN mechanics m ON m.id = s.mechanic_id
        WHERE bl.id = $bill_id
    ")->fetch_assoc();

    if (!$bill) { echo 'Bill not found'; exit; }

    $parts = $db->query("
        SELECT sp2.part_name, sp2.part_number, sp.quantity, sp.unit_price, sp.total_price
        FROM service_parts sp
        JOIN spare_parts sp2 ON sp2.id = sp.part_id
        WHERE sp.service_id = {$bill['service_id']}
    ");
?>
<!DOCTYPE html>
<html>
<head>
  <meta charset="UTF-8">
  <title>Bill <?= $bill['bill_number'] ?></title>
  <link rel="stylesheet" href="<?= APP_URL ?>/assets/css/style.css">
  <style>
    @media print { body { background: #fff; } .no-print { display: none; } }
    body { background: #f0f0f0; display: flex; align-items: flex-start; justify-content: center; padding: 30px; }
    .bill-wrapper { background: #fff; width: 740px; padding: 50px; font-family: 'Exo 2', sans-serif; color: #222; border-radius: 12px; box-shadow: 0 4px 20px rgba(0,0,0,0.15); }
    .bill-header { display: flex; justify-content: space-between; align-items: flex-start; border-bottom: 3px solid #FF6B00; padding-bottom: 24px; margin-bottom: 24px; }
    .bill-logo { font-size: 28px; font-weight: 800; color: #FF6B00; font-family: Rajdhani; }
    .bill-logo span { color: #222; }
    .bill-number { font-size: 12px; color: #666; }
    .bill-info-grid { display: grid; grid-template-columns: 1fr 1fr; gap: 24px; margin-bottom: 28px; }
    .info-block h4 { font-size: 11px; text-transform: uppercase; letter-spacing: 1px; color: #999; margin-bottom: 8px; }
    .info-block p { font-size: 14px; line-height: 1.7; }
    table { width: 100%; border-collapse: collapse; margin-bottom: 20px; }
    th { background: #FF6B00; color: #fff; padding: 10px 14px; text-align: left; font-size: 12px; text-transform: uppercase; }
    td { padding: 10px 14px; border-bottom: 1px solid #eee; font-size: 14px; }
    .totals { margin-left: auto; width: 320px; }
    .total-row { display: flex; justify-content: space-between; padding: 7px 0; font-size: 14px; }
    .total-row.grand { font-size: 18px; font-weight: 800; color: #FF6B00; border-top: 2px solid #FF6B00; padding-top: 12px; margin-top: 6px; }
    .footer { margin-top: 40px; text-align: center; font-size: 12px; color: #999; border-top: 1px solid #eee; padding-top: 20px; }
    .watermark { color: <?= $bill['payment_status'] === 'Paid' ? '#00C853' : '#FF1744' ?>; font-size: 50px; font-weight: 900; opacity: 0.08; position: absolute; transform: rotate(-30deg); pointer-events: none; top: 40%; left: 30%; font-family: Rajdhani; }
  </style>
</head>
<body>
<div style="position:relative">
  <div class="watermark"><?= strtoupper($bill['payment_status']) ?></div>
  <div class="bill-wrapper">
    <!-- Header -->
    <div class="bill-header">
      <div>
        <div class="bill-logo">🏍️ BikeServe <span>Pro</span></div>
        <p style="font-size:13px; color:#666; margin-top:4px">Premium Bike Service Centre</p>
        <p style="font-size:12px; color:#999">GST Reg: 27AABCU9603R1ZX</p>
      </div>
      <div style="text-align:right">
        <div class="bill-number">INVOICE</div>
        <div style="font-size:24px; font-weight:800; color:#FF6B00"><?= $bill['bill_number'] ?></div>
        <div style="font-size:12px; color:#666">Date: <?= date('d M Y', strtotime($bill['created_at'])) ?></div>
        <div style="margin-top:8px">
          <span style="background:<?= $bill['payment_status']==='Paid' ? '#00C853' : '#FF1744' ?>; color:#fff; padding:4px 12px; border-radius:20px; font-size:12px; font-weight:700">
            <?= $bill['payment_status'] ?>
          </span>
        </div>
      </div>
    </div>

    <!-- Info Grid -->
    <div class="bill-info-grid">
      <div class="info-block">
        <h4>Bill To</h4>
        <p><strong><?= htmlspecialchars($bill['customer_name']) ?></strong><br>
        <?= htmlspecialchars($bill['phone']) ?><br>
        <?= htmlspecialchars($bill['email']) ?><br>
        <?= htmlspecialchars($bill['address'] . ', ' . $bill['city']) ?></p>
      </div>
      <div class="info-block">
        <h4>Vehicle Details</h4>
        <p><strong><?= htmlspecialchars($bill['brand'] . ' ' . $bill['model']) ?></strong><br>
        Reg: <?= htmlspecialchars($bill['registration_number']) ?><br>
        Engine: <?= htmlspecialchars($bill['engine_number'] ?: 'N/A') ?><br>
        KM Reading: <?= number_format($bill['km_at_service']) ?> km</p>
      </div>
      <div class="info-block">
        <h4>Service Info</h4>
        <p><strong><?= htmlspecialchars($bill['service_type']) ?></strong><br>
        Service Date: <?= date('d M Y', strtotime($bill['service_date'])) ?><br>
        Mechanic: <?= htmlspecialchars($bill['mechanic_name'] ?: 'N/A') ?></p>
      </div>
      <div class="info-block">
        <h4>Next Service</h4>
        <p>
          <?php if ($bill['next_service_date']): ?>
            Date: <strong><?= date('d M Y', strtotime($bill['next_service_date'])) ?></strong><br>
          <?php endif; ?>
          <?php if ($bill['next_service_km']): ?>
            KM: <strong><?= number_format($bill['next_service_km']) ?> km</strong>
          <?php endif; ?>
          <?php if (!$bill['next_service_date'] && !$bill['next_service_km']): ?>As advised by mechanic<?php endif; ?>
        </p>
      </div>
    </div>

    <!-- Charges -->
    <h4 style="font-size:12px; text-transform:uppercase; letter-spacing:1px; color:#999; margin-bottom:12px">Service Charges</h4>
    <table>
      <thead><tr><th>Description</th><th style="text-align:right">Amount</th></tr></thead>
      <tbody>
        <tr><td>Labour Charges</td><td style="text-align:right"><?= formatCurrency($bill['labour_charges']) ?></td></tr>
        <?php if ($bill['washing_charges'] > 0): ?>
          <tr><td>Washing & Cleaning</td><td style="text-align:right"><?= formatCurrency($bill['washing_charges']) ?></td></tr>
        <?php endif; ?>
      </tbody>
    </table>

    <!-- Parts -->
    <?php if ($parts && $parts->num_rows > 0): ?>
    <h4 style="font-size:12px; text-transform:uppercase; letter-spacing:1px; color:#999; margin-bottom:12px">Spare Parts</h4>
    <table>
      <thead><tr><th>Part Name</th><th>Part No.</th><th style="text-align:center">Qty</th><th style="text-align:right">Unit Price</th><th style="text-align:right">Total</th></tr></thead>
      <tbody>
        <?php while ($p = $parts->fetch_assoc()): ?>
          <tr>
            <td><?= htmlspecialchars($p['part_name']) ?></td>
            <td style="color:#999"><?= htmlspecialchars($p['part_number'] ?: '-') ?></td>
            <td style="text-align:center"><?= $p['quantity'] ?></td>
            <td style="text-align:right"><?= formatCurrency($p['unit_price']) ?></td>
            <td style="text-align:right; font-weight:600"><?= formatCurrency($p['total_price']) ?></td>
          </tr>
        <?php endwhile; ?>
      </tbody>
    </table>
    <?php endif; ?>

    <!-- Totals -->
    <div class="totals">
      <div class="total-row"><span>Labour + Washing</span><span><?= formatCurrency($bill['labour_charges'] + $bill['washing_charges']) ?></span></div>
      <div class="total-row"><span>Parts Total</span><span><?= formatCurrency($bill['parts_total']) ?></span></div>
      <?php if ($bill['discount'] > 0): ?>
        <div class="total-row" style="color:#FF1744"><span>Discount</span><span>-<?= formatCurrency($bill['discount']) ?></span></div>
      <?php endif; ?>
      <div class="total-row"><span>Subtotal</span><span><?= formatCurrency($bill['subtotal']) ?></span></div>
      <div class="total-row"><span>GST (18%)</span><span><?= formatCurrency($bill['tax_amount']) ?></span></div>
      <div class="total-row grand"><span>TOTAL</span><span><?= formatCurrency($bill['grand_total']) ?></span></div>
    </div>

    <?php if ($bill['mechanic_remarks']): ?>
      <div style="margin-top:24px; padding:14px; background:#f8f8f8; border-radius:8px; border-left:4px solid #FF6B00">
        <strong style="font-size:12px">Mechanic Remarks:</strong><br>
        <p style="font-size:13px; margin-top:4px"><?= htmlspecialchars($bill['mechanic_remarks']) ?></p>
      </div>
    <?php endif; ?>

    <div class="footer">
      <p>Thank you for choosing BikeServe Pro! We value your trust. 🏍️</p>
      <p style="margin-top:6px">For queries: +91-98765-43210 | info@bikeservepro.com</p>
    </div>
  </div>

  <div class="no-print" style="text-align:center; margin-top:24px; display:flex; gap:12px; justify-content:center">
    <button onclick="window.print()" style="padding:12px 28px; background:#FF6B00; color:#fff; border:none; border-radius:8px; font-size:15px; cursor:pointer; font-weight:700">🖨️ Print Bill</button>
    <a href="billing.php" style="padding:12px 28px; background:#333; color:#fff; border-radius:8px; font-size:15px; text-decoration:none; font-weight:700">← Back</a>
  </div>
</div>
</body>
</html>
<?php
    exit;
}

include '../includes/admin_header.php';
?>

<div class="page-header">
  <div class="page-header-left">
    <h1>💰 Billing</h1>
    <div class="breadcrumb"><a href="dashboard.php">Dashboard</a> › <span>Billing</span></div>
  </div>
</div>

<!-- Revenue Stats -->
<div class="stats-grid mb-3" style="grid-template-columns:repeat(3,1fr)">
  <div class="stat-card green">
    <div class="stat-icon green">💵</div>
    <div><div class="stat-value"><?= formatCurrency($total_revenue) ?></div><div class="stat-label">Total Collected</div></div>
  </div>
  <div class="stat-card orange">
    <div class="stat-icon orange">📅</div>
    <div><div class="stat-value"><?= formatCurrency($monthly_rev) ?></div><div class="stat-label">This Month</div></div>
  </div>
  <div class="stat-card red">
    <div class="stat-icon red">⏳</div>
    <div><div class="stat-value"><?= formatCurrency($pending_revenue) ?></div><div class="stat-label">Pending Payment</div></div>
  </div>
</div>

<!-- Filter -->
<div class="card mb-3">
  <form method="GET" style="display:flex; gap:12px; align-items:flex-end; flex-wrap:wrap">
    <div style="flex:1; min-width:180px">
      <label class="form-label">Search</label>
      <input type="text" name="search" class="form-control" placeholder="Customer name or bill no..." value="<?= htmlspecialchars($search) ?>">
    </div>
    <div>
      <label class="form-label">Payment Status</label>
      <select name="payment_status" class="form-control">
        <option value="">All</option>
        <option value="Paid" <?= $payment_filter === 'Paid' ? 'selected' : '' ?>>Paid</option>
        <option value="Pending" <?= $payment_filter === 'Pending' ? 'selected' : '' ?>>Pending</option>
        <option value="Partial" <?= $payment_filter === 'Partial' ? 'selected' : '' ?>>Partial</option>
      </select>
    </div>
    <button type="submit" class="btn btn-primary">🔍 Filter</button>
    <a href="billing.php" class="btn btn-outline">✕ Clear</a>
  </form>
</div>

<!-- Bills Table -->
<div class="card">
  <div class="card-header">
    <h3 class="card-title">All Bills</h3>
    <span class="chip"><?= $bills ? $bills->num_rows : 0 ?> bills</span>
  </div>
  <div class="table-wrapper">
    <table>
      <thead>
        <tr><th>Bill No</th><th>Customer</th><th>Bike</th><th>Service</th><th>Labour</th><th>Parts</th><th>Total</th><th>Payment</th><th>Actions</th></tr>
      </thead>
      <tbody>
        <?php if ($bills && $bills->num_rows > 0): ?>
          <?php while ($row = $bills->fetch_assoc()): ?>
          <tr>
            <td><span class="chip primary"><?= htmlspecialchars($row['bill_number']) ?></span></td>
            <td>
              <div style="font-weight:600"><?= htmlspecialchars($row['customer_name']) ?></div>
              <div style="font-size:12px; color:var(--text-muted)"><?= htmlspecialchars($row['customer_phone']) ?></div>
            </td>
            <td>
              <?= htmlspecialchars($row['brand'] . ' ' . $row['model']) ?><br>
              <span style="font-size:11px; color:var(--text-muted)"><?= htmlspecialchars($row['registration_number']) ?></span>
            </td>
            <td><?= htmlspecialchars($row['service_type']) ?><br><span style="font-size:12px; color:var(--text-muted)"><?= date('d M Y', strtotime($row['service_date'])) ?></span></td>
            <td><?= formatCurrency($row['labour_charges']) ?></td>
            <td><?= formatCurrency($row['parts_total']) ?></td>
            <td style="font-weight:700; color:var(--primary)"><?= formatCurrency($row['grand_total']) ?></td>
            <td>
              <?= getStatusBadge($row['payment_status']) ?>
              <div style="font-size:11px; color:var(--text-muted); margin-top:4px"><?= $row['payment_method'] ?></div>
            </td>
            <td>
              <div class="flex gap-2">
                <a href="?action=print&id=<?= $row['id'] ?>" target="_blank" class="btn btn-sm btn-primary btn-icon" title="Print Bill">🖨️</a>
                <button onclick="openPaymentModal(<?= $row['id'] ?>, '<?= $row['payment_status'] ?>', '<?= $row['payment_method'] ?>')" class="btn btn-sm btn-success btn-icon" title="Update Payment">💳</button>
              </div>
            </td>
          </tr>
          <?php endwhile; ?>
        <?php else: ?>
          <tr><td colspan="9">
            <div class="empty-state"><div class="empty-icon">💰</div><p>No bills generated yet</p></div>
          </td></tr>
        <?php endif; ?>
      </tbody>
    </table>
  </div>
</div>

<!-- Payment Update Modal -->
<div class="modal-overlay" id="paymentModal">
  <div class="modal" style="max-width:400px">
    <div class="modal-header">
      <h3 class="modal-title">💳 Update Payment</h3>
      <button class="modal-close" onclick="closeModal('paymentModal')">✕</button>
    </div>
    <form method="POST">
      <input type="hidden" name="update_payment" value="1">
      <input type="hidden" name="bill_id" id="payBillId">
      <div class="form-group">
        <label class="form-label">Payment Status</label>
        <select name="payment_status" id="payStatus" class="form-control">
          <option>Pending</option><option>Paid</option><option>Partial</option>
        </select>
      </div>
      <div class="form-group">
        <label class="form-label">Payment Method</label>
        <select name="payment_method" id="payMethod" class="form-control">
          <option>Cash</option><option>Card</option><option>UPI</option><option>Online</option>
        </select>
      </div>
      <div style="display:flex; gap:12px; justify-content:flex-end">
        <button type="button" class="btn btn-outline" onclick="closeModal('paymentModal')">Cancel</button>
        <button type="submit" class="btn btn-success">💾 Update</button>
      </div>
    </form>
  </div>
</div>

<script>
function openPaymentModal(id, status, method) {
  document.getElementById('payBillId').value = id;
  document.getElementById('payStatus').value = status;
  document.getElementById('payMethod').value = method;
  openModal('paymentModal');
}
</script>

<?php include '../includes/admin_footer.php'; ?>
