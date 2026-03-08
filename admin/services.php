<?php
require_once '../includes/config.php';
requireAdmin();

$page_title = 'Service Records';
$db = getDB();
$action = $_GET['action'] ?? 'list';

// Create/Update Service Record
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['save_service'])) {
    $booking_id     = intval($_POST['booking_id']);
    $bike_id        = intval($_POST['bike_id']);
    $customer_id    = intval($_POST['customer_id']);
    $service_type   = sanitize($_POST['service_type']);
    $service_date   = sanitize($_POST['service_date']);
    $mechanic_id    = intval($_POST['mechanic_id'] ?? 0) ?: null;
    $km_at_service  = intval($_POST['km_at_service'] ?? 0);
    $next_service_km= intval($_POST['next_service_km'] ?? 0);
    $next_service_dt= sanitize($_POST['next_service_date'] ?? '');
    $remarks        = sanitize($_POST['mechanic_remarks'] ?? '');
    $is_free        = isset($_POST['is_free_service']) ? 1 : 0;
    $status         = sanitize($_POST['service_status'] ?? 'Completed');

    // Checkboxes
    $checks = ['oil_change','brake_adjustment','chain_cleaning','filter_cleaning','engine_tuning',
               'battery_check','full_inspection','tyre_pressure_check','light_check',
               'clutch_adjustment','air_filter_check','coolant_check'];
    $check_vals = [];
    foreach ($checks as $c) $check_vals[$c] = isset($_POST[$c]) ? 1 : 0;

    $oil_type = sanitize($_POST['oil_type'] ?? '');
    $oil_qty  = floatval($_POST['oil_quantity'] ?? 0);

    // Insert service
    $sql = "INSERT INTO services (booking_id,bike_id,customer_id,service_type,service_date,mechanic_id,
            km_at_service,next_service_km,next_service_date,oil_change,oil_type,oil_quantity,
            brake_adjustment,chain_cleaning,filter_cleaning,engine_tuning,battery_check,full_inspection,
            tyre_pressure_check,light_check,clutch_adjustment,air_filter_check,coolant_check,
            mechanic_remarks,service_status,is_free_service)
            VALUES (?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?)";
    $stmt = $db->prepare($sql);
    $stmt->bind_param('iiiissiissdiiiiiiiiiiiissi',
        $booking_id,$bike_id,$customer_id,$service_type,$service_date,$mechanic_id,
        $km_at_service,$next_service_km,$next_service_dt,
        $check_vals['oil_change'],$oil_type,$oil_qty,
        $check_vals['brake_adjustment'],$check_vals['chain_cleaning'],$check_vals['filter_cleaning'],
        $check_vals['engine_tuning'],$check_vals['battery_check'],$check_vals['full_inspection'],
        $check_vals['tyre_pressure_check'],$check_vals['light_check'],$check_vals['clutch_adjustment'],
        $check_vals['air_filter_check'],$check_vals['coolant_check'],
        $remarks,$status,$is_free
    );

    if ($stmt->execute()) {
        $service_id = $stmt->insert_id;

        // Update booking status
        $db->query("UPDATE service_bookings SET status='".($status==='Completed'?'Completed':'In Progress')."' WHERE id=$booking_id");

        // Update bike KM
        if ($km_at_service > 0) {
            $db->query("UPDATE bikes SET current_km=$km_at_service WHERE id=$bike_id");
        }

        // Save spare parts used
        if (!empty($_POST['part_id'])) {
            foreach ($_POST['part_id'] as $idx => $part_id) {
                $part_id = intval($part_id);
                $qty     = intval($_POST['part_qty'][$idx] ?? 1);
                $price   = floatval($_POST['part_price'][$idx] ?? 0);
                $total   = $qty * $price;
                $sp = $db->prepare("INSERT INTO service_parts (service_id,part_id,quantity,unit_price,total_price) VALUES (?,?,?,?,?)");
                $sp->bind_param('iiidd', $service_id,$part_id,$qty,$price,$total);
                $sp->execute();
                // Deduct stock
                $db->query("UPDATE spare_parts SET stock_quantity = stock_quantity - $qty WHERE id=$part_id");
            }
        }

        // Create bill if completed
        if ($status === 'Completed') {
            $labour  = floatval($_POST['labour_charges'] ?? 0);
            $washing = floatval($_POST['washing_charges'] ?? 0);
            $discount= floatval($_POST['discount'] ?? 0);

            $parts_total_row = $db->query("SELECT COALESCE(SUM(total_price),0) as pt FROM service_parts WHERE service_id=$service_id")->fetch_assoc();
            $parts_total = $parts_total_row['pt'];

            $subtotal = $labour + $parts_total + $washing - $discount;
            if ($is_free) { $subtotal = 0; $labour = 0; $parts_total = 0; }
            $tax_amount = round($subtotal * GST_RATE / 100, 2);
            $grand_total = $subtotal + $tax_amount;
            $bill_number = generateBillNumber();
            $payment_method = sanitize($_POST['payment_method'] ?? 'Cash');
            $payment_status = $grand_total == 0 ? 'Paid' : 'Pending';

            $b = $db->prepare("INSERT INTO billing (service_id,booking_id,customer_id,bike_id,bill_number,labour_charges,parts_total,washing_charges,discount,tax_amount,subtotal,grand_total,payment_status,payment_method) VALUES (?,?,?,?,?,?,?,?,?,?,?,?,?,?)");
            $b->bind_param('iiiisddddddds s', $service_id,$booking_id,$customer_id,$bike_id,$bill_number,$labour,$parts_total,$washing,$discount,$tax_amount,$subtotal,$grand_total,$payment_status,$payment_method);
            $b->bind_param('iiiisddddddss', $service_id,$booking_id,$customer_id,$bike_id,$bill_number,$labour,$parts_total,$washing,$discount,$tax_amount,$subtotal,$grand_total,$payment_status,$payment_method);

            // Simpler direct query
            $db->query("INSERT INTO billing (service_id,booking_id,customer_id,bike_id,bill_number,labour_charges,parts_total,washing_charges,discount,tax_amount,subtotal,grand_total,payment_status,payment_method)
                VALUES ($service_id,$booking_id,$customer_id,$bike_id,'$bill_number',$labour,$parts_total,$washing,$discount,$tax_amount,$subtotal,$grand_total,'$payment_status','$payment_method')");

            // Reminder for next service
            if ($next_service_dt) {
                $db->query("INSERT INTO service_reminders (bike_id,customer_id,reminder_type,reminder_date,km_reminder) VALUES ($bike_id,$customer_id,'Next Service','$next_service_dt',$next_service_km)");
            }
        }

        $_SESSION['flash_success'] = 'Service record saved! Bill generated.';
        header('Location: billing.php');
        exit;
    }
}

// List
$search = sanitize($_GET['search'] ?? '');
$status_filter = sanitize($_GET['status'] ?? '');
$where_parts = [];
if ($search) $where_parts[] = "(c.name LIKE '%$search%' OR b.registration_number LIKE '%$search%')";
if ($status_filter) $where_parts[] = "s.service_status = '$status_filter'";
$where = $where_parts ? 'WHERE ' . implode(' AND ', $where_parts) : '';

$services = $db->query("
    SELECT s.*, c.name as customer_name, b.brand, b.model, b.registration_number, m.name as mechanic_name
    FROM services s
    JOIN customers c ON c.id = s.customer_id
    JOIN bikes b ON b.id = s.bike_id
    LEFT JOIN mechanics m ON m.id = s.mechanic_id
    $where
    ORDER BY s.created_at DESC
");

// For create form
$booking_id = intval($_GET['booking_id'] ?? 0);
$booking_data = null;
if ($action === 'create' && $booking_id) {
    $booking_data = $db->query("
        SELECT sb.*, c.name as customer_name, c.id as cid,
               b.brand, b.model, b.registration_number, b.id as bid, b.current_km
        FROM service_bookings sb
        JOIN customers c ON c.id = sb.customer_id
        JOIN bikes b ON b.id = sb.bike_id
        WHERE sb.id = $booking_id
    ")->fetch_assoc();
}

$mechanics_list = $db->query("SELECT id,name,specialization FROM mechanics WHERE is_active=1");
$parts_list     = $db->query("SELECT * FROM spare_parts ORDER BY category, part_name");

include '../includes/admin_header.php';
?>

<div class="page-header">
  <div class="page-header-left">
    <h1>🛠️ Service Records</h1>
    <div class="breadcrumb"><a href="dashboard.php">Dashboard</a> › <span>Services</span></div>
  </div>
  <?php if ($action !== 'create'): ?>
    <a href="bookings.php" class="btn btn-primary">+ Book New Service</a>
  <?php endif; ?>
</div>

<?php if ($action === 'create' && $booking_data): ?>
<!-- CREATE SERVICE FORM -->
<div class="card mb-3">
  <div class="card-header">
    <h3 class="card-title">🛠️ Record Service — <?= htmlspecialchars($booking_data['service_type']) ?></h3>
    <a href="bookings.php" class="btn btn-sm btn-outline">← Back to Bookings</a>
  </div>

  <!-- Booking Info -->
  <div style="background:var(--surface2); border-radius:var(--radius); padding:16px; margin-bottom:24px">
    <div class="grid-3" style="gap:16px">
      <div><div class="text-muted fs-12">Customer</div><div style="font-weight:700"><?= htmlspecialchars($booking_data['customer_name']) ?></div></div>
      <div><div class="text-muted fs-12">Bike</div><div style="font-weight:700"><?= htmlspecialchars($booking_data['brand'] . ' ' . $booking_data['model']) ?></div></div>
      <div><div class="text-muted fs-12">Registration</div><div><span class="chip primary"><?= htmlspecialchars($booking_data['registration_number']) ?></span></div></div>
      <div><div class="text-muted fs-12">Service Type</div><div style="font-weight:700"><?= htmlspecialchars($booking_data['service_type']) ?></div></div>
      <div><div class="text-muted fs-12">Booked For</div><div><?= date('d M Y', strtotime($booking_data['booking_date'])) ?></div></div>
      <div><div class="text-muted fs-12">Current KM</div><div><?= number_format($booking_data['current_km']) ?> km</div></div>
    </div>
    <?php if ($booking_data['customer_complaint']): ?>
      <div class="mt-2"><span class="text-muted fs-12">Customer Complaint: </span><?= htmlspecialchars($booking_data['customer_complaint']) ?></div>
    <?php endif; ?>
  </div>

  <form method="POST">
    <input type="hidden" name="save_service" value="1">
    <input type="hidden" name="booking_id" value="<?= $booking_id ?>">
    <input type="hidden" name="bike_id" value="<?= $booking_data['bid'] ?>">
    <input type="hidden" name="customer_id" value="<?= $booking_data['cid'] ?>">
    <input type="hidden" name="service_type" value="<?= htmlspecialchars($booking_data['service_type']) ?>">

    <div class="tab-bar">
      <button type="button" class="tab-btn active" data-tab="tab-basic">📋 Basic Info</button>
      <button type="button" class="tab-btn" data-tab="tab-checklist">✅ Checklist</button>
      <button type="button" class="tab-btn" data-tab="tab-parts">⚙️ Spare Parts</button>
      <button type="button" class="tab-btn" data-tab="tab-billing">💰 Billing</button>
    </div>

    <!-- Tab 1: Basic -->
    <div class="tab-pane active" id="tab-basic">
      <div class="form-row">
        <div class="form-group">
          <label class="form-label">Service Date *</label>
          <input type="date" name="service_date" class="form-control" value="<?= date('Y-m-d') ?>" required>
        </div>
        <div class="form-group">
          <label class="form-label">Mechanic *</label>
          <select name="mechanic_id" class="form-control" required>
            <option value="">Select Mechanic</option>
            <?php if ($mechanics_list) while ($m = $mechanics_list->fetch_assoc()): ?>
              <option value="<?= $m['id'] ?>" <?= $booking_data['mechanic_id'] == $m['id'] ? 'selected' : '' ?>>
                <?= htmlspecialchars($m['name']) ?> — <?= htmlspecialchars($m['specialization']) ?>
              </option>
            <?php endwhile; ?>
          </select>
        </div>
      </div>
      <div class="form-row">
        <div class="form-group">
          <label class="form-label">KM at Service</label>
          <input type="number" name="km_at_service" class="form-control" value="<?= $booking_data['km_reading'] ?? $booking_data['current_km'] ?>">
        </div>
        <div class="form-group">
          <label class="form-label">Next Service KM</label>
          <input type="number" name="next_service_km" class="form-control" placeholder="e.g., 3000 km after">
        </div>
      </div>
      <div class="form-row">
        <div class="form-group">
          <label class="form-label">Next Service Date</label>
          <input type="date" name="next_service_date" class="form-control">
        </div>
        <div class="form-group">
          <label class="form-label">Service Status</label>
          <select name="service_status" class="form-control">
            <option value="Completed">Completed</option>
            <option value="In Progress">In Progress</option>
            <option value="Pending">Pending</option>
          </select>
        </div>
      </div>
      <div class="form-group">
        <label class="form-check">
          <input type="checkbox" name="is_free_service" class="form-check-input">
          <span class="form-check-label">This is a FREE service (waive all charges)</span>
        </label>
      </div>
      <div class="form-group">
        <label class="form-label">Mechanic Remarks</label>
        <textarea name="mechanic_remarks" class="form-control" rows="3" placeholder="Observations, recommendations..."></textarea>
      </div>
    </div>

    <!-- Tab 2: Checklist -->
    <div class="tab-pane" id="tab-checklist">
      <div class="grid-2" style="gap:24px">
        <div>
          <h4 style="font-family:var(--font-heading); margin-bottom:16px; color:var(--primary)">🛢️ Lubrication & Fluids</h4>
          <label class="form-check mb-2"><input type="checkbox" name="oil_change" class="form-check-input" id="oilChangeChk"><span class="form-check-label">Engine Oil Change</span></label>
          <div id="oilDetails" style="display:none; margin-left:24px; margin-bottom:12px">
            <div class="form-row">
              <div class="form-group"><label class="form-label">Oil Type</label><input type="text" name="oil_type" class="form-control" placeholder="20W-40, 10W-30..."></div>
              <div class="form-group"><label class="form-label">Quantity (L)</label><input type="number" name="oil_quantity" class="form-control" step="0.5" value="1"></div>
            </div>
          </div>
          <label class="form-check mb-2"><input type="checkbox" name="coolant_check" class="form-check-input"><span class="form-check-label">Coolant Check / Top-up</span></label>

          <h4 style="font-family:var(--font-heading); margin-top:20px; margin-bottom:16px; color:var(--primary)">🔧 Brakes & Drive</h4>
          <label class="form-check mb-2"><input type="checkbox" name="brake_adjustment" class="form-check-input"><span class="form-check-label">Brake Adjustment</span></label>
          <label class="form-check mb-2"><input type="checkbox" name="chain_cleaning" class="form-check-input"><span class="form-check-label">Chain Cleaning & Lubrication</span></label>
          <label class="form-check mb-2"><input type="checkbox" name="clutch_adjustment" class="form-check-input"><span class="form-check-label">Clutch Adjustment</span></label>
        </div>

        <div>
          <h4 style="font-family:var(--font-heading); margin-bottom:16px; color:var(--primary)">🌬️ Filters & Ignition</h4>
          <label class="form-check mb-2"><input type="checkbox" name="filter_cleaning" class="form-check-input"><span class="form-check-label">Air Filter Cleaning</span></label>
          <label class="form-check mb-2"><input type="checkbox" name="air_filter_check" class="form-check-input"><span class="form-check-label">Air Filter Check/Replace</span></label>

          <h4 style="font-family:var(--font-heading); margin-top:20px; margin-bottom:16px; color:var(--primary)">⚡ Electrical & Engine</h4>
          <label class="form-check mb-2"><input type="checkbox" name="battery_check" class="form-check-input"><span class="form-check-label">Battery Check</span></label>
          <label class="form-check mb-2"><input type="checkbox" name="light_check" class="form-check-input"><span class="form-check-label">Lights & Indicators Check</span></label>
          <label class="form-check mb-2"><input type="checkbox" name="engine_tuning" class="form-check-input"><span class="form-check-label">Engine Tuning</span></label>

          <h4 style="font-family:var(--font-heading); margin-top:20px; margin-bottom:16px; color:var(--primary)">🔍 Inspection</h4>
          <label class="form-check mb-2"><input type="checkbox" name="tyre_pressure_check" class="form-check-input"><span class="form-check-label">Tyre Pressure Check</span></label>
          <label class="form-check mb-2"><input type="checkbox" name="full_inspection" class="form-check-input"><span class="form-check-label">Full Vehicle Inspection</span></label>
        </div>
      </div>
    </div>

    <!-- Tab 3: Parts -->
    <div class="tab-pane" id="tab-parts">
      <div class="flex-between mb-3">
        <h4 style="font-family:var(--font-heading)">Spare Parts Used</h4>
        <button type="button" class="btn btn-sm btn-primary" onclick="addPartRow()">+ Add Part</button>
      </div>
      <div class="table-wrapper">
        <table id="partsTable">
          <thead><tr><th>Part</th><th>Quantity</th><th>Unit Price</th><th>Total</th><th></th></tr></thead>
          <tbody id="partsBody">
            <tr id="noPartsRow"><td colspan="5" class="text-center text-muted" style="padding:20px">No parts added yet. Click "+ Add Part" to begin.</td></tr>
          </tbody>
          <tfoot>
            <tr>
              <td colspan="3" style="text-align:right; font-weight:700; padding:12px 16px">Parts Total:</td>
              <td style="font-weight:700; padding:12px 16px; color:var(--primary)" id="partsGrandTotal">₹0.00</td>
              <td></td>
            </tr>
          </tfoot>
        </table>
      </div>

      <!-- Parts data for JS -->
      <div id="partsData" style="display:none">
        <?php if ($parts_list) { $parts_list->data_seek(0); while ($p = $parts_list->fetch_assoc()): ?>
          <span data-id="<?= $p['id'] ?>" data-name="<?= htmlspecialchars(addslashes($p['part_name'])) ?>" data-price="<?= $p['unit_price'] ?>" data-stock="<?= $p['stock_quantity'] ?>"></span>
        <?php endwhile; } ?>
      </div>
    </div>

    <!-- Tab 4: Billing -->
    <div class="tab-pane" id="tab-billing">
      <div class="form-row">
        <div class="form-group">
          <label class="form-label">Labour Charges (₹)</label>
          <input type="number" name="labour_charges" id="labourCharges" class="form-control" value="300" step="0.01" onchange="updateBillSummary()">
        </div>
        <div class="form-group">
          <label class="form-label">Washing Charges (₹)</label>
          <input type="number" name="washing_charges" id="washingCharges" class="form-control" value="50" step="0.01" onchange="updateBillSummary()">
        </div>
      </div>
      <div class="form-row">
        <div class="form-group">
          <label class="form-label">Discount (₹)</label>
          <input type="number" name="discount" id="discountAmt" class="form-control" value="0" step="0.01" onchange="updateBillSummary()">
        </div>
        <div class="form-group">
          <label class="form-label">Payment Method</label>
          <select name="payment_method" class="form-control">
            <option>Cash</option><option>Card</option><option>UPI</option><option>Online</option>
          </select>
        </div>
      </div>

      <div style="background:var(--surface2); border-radius:var(--radius); padding:20px; margin-top:8px">
        <h4 style="font-family:var(--font-heading); margin-bottom:16px">Bill Summary</h4>
        <div class="flex-between mb-2"><span>Labour Charges</span><span id="bs-labour">₹300.00</span></div>
        <div class="flex-between mb-2"><span>Parts Total</span><span id="bs-parts">₹0.00</span></div>
        <div class="flex-between mb-2"><span>Washing Charges</span><span id="bs-washing">₹50.00</span></div>
        <div class="flex-between mb-2 text-danger"><span>Discount</span><span id="bs-discount">-₹0.00</span></div>
        <div class="divider"></div>
        <div class="flex-between mb-2"><span>Subtotal</span><span id="bs-subtotal">₹350.00</span></div>
        <div class="flex-between mb-2"><span>GST (18%)</span><span id="bs-tax">₹63.00</span></div>
        <div class="divider"></div>
        <div class="flex-between" style="font-size:18px; font-weight:700">
          <span style="color:var(--primary)">Grand Total</span>
          <span style="color:var(--primary)" id="bs-grand">₹413.00</span>
        </div>
      </div>
    </div>

    <div class="mt-3" style="display:flex; gap:12px">
      <button type="submit" class="btn btn-primary btn-lg">💾 Save Service Record & Generate Bill</button>
      <a href="bookings.php" class="btn btn-outline btn-lg">Cancel</a>
    </div>
  </form>
</div>

<script>
// Parts management
const partsData = [];
document.querySelectorAll('#partsData span').forEach(s => {
  partsData.push({ id: s.dataset.id, name: s.dataset.name, price: parseFloat(s.dataset.price), stock: parseInt(s.dataset.stock) });
});

let partsRowCount = 0;
function addPartRow() {
  document.getElementById('noPartsRow').style.display = 'none';
  const idx = partsRowCount++;
  const options = partsData.map(p => `<option value="${p.id}" data-price="${p.price}">${p.name} (₹${p.price})</option>`).join('');
  const row = document.createElement('tr');
  row.id = `partRow${idx}`;
  row.innerHTML = `
    <td><select name="part_id[]" class="form-control" style="min-width:220px" onchange="updatePartPrice(${idx}, this)">${options}</select></td>
    <td><input type="number" name="part_qty[]" class="form-control" style="width:80px" value="1" min="1" onchange="updatePartTotal(${idx})"></td>
    <td><input type="number" name="part_price[]" id="partPrice${idx}" class="form-control" style="width:120px" value="${partsData[0]?.price || 0}" step="0.01" onchange="updatePartTotal(${idx})"></td>
    <td id="partTotal${idx}" style="padding:12px 16px; font-weight:600">₹${(partsData[0]?.price || 0).toFixed(2)}</td>
    <td><button type="button" class="btn btn-sm btn-danger btn-icon" onclick="removePartRow(${idx})">🗑️</button></td>
  `;
  document.getElementById('partsBody').appendChild(row);
  updatePartsTotal();
  updateBillSummary();
}

function updatePartPrice(idx, select) {
  const price = parseFloat(select.options[select.selectedIndex].dataset.price) || 0;
  document.getElementById(`partPrice${idx}`).value = price;
  updatePartTotal(idx);
}

function updatePartTotal(idx) {
  const row = document.getElementById(`partRow${idx}`);
  if (!row) return;
  const qty = parseFloat(row.querySelector('[name="part_qty[]"]').value) || 0;
  const price = parseFloat(row.querySelector('[name="part_price[]"]').value) || 0;
  document.getElementById(`partTotal${idx}`).textContent = '₹' + (qty * price).toFixed(2);
  updatePartsTotal();
  updateBillSummary();
}

function removePartRow(idx) {
  document.getElementById(`partRow${idx}`)?.remove();
  updatePartsTotal();
  updateBillSummary();
}

function updatePartsTotal() {
  let total = 0;
  document.querySelectorAll('[id^="partTotal"]').forEach(el => {
    total += parseFloat(el.textContent.replace('₹','')) || 0;
  });
  document.getElementById('partsGrandTotal').textContent = '₹' + total.toFixed(2);
  document.getElementById('bs-parts').textContent = '₹' + total.toFixed(2);
  return total;
}

function updateBillSummary() {
  const labour   = parseFloat(document.getElementById('labourCharges').value) || 0;
  const washing  = parseFloat(document.getElementById('washingCharges').value) || 0;
  const discount = parseFloat(document.getElementById('discountAmt').value) || 0;
  const parts    = updatePartsTotal();
  const subtotal = labour + parts + washing - discount;
  const tax      = subtotal * 0.18;
  const grand    = subtotal + tax;
  document.getElementById('bs-labour').textContent = '₹' + labour.toFixed(2);
  document.getElementById('bs-washing').textContent = '₹' + washing.toFixed(2);
  document.getElementById('bs-discount').textContent = '-₹' + discount.toFixed(2);
  document.getElementById('bs-subtotal').textContent = '₹' + subtotal.toFixed(2);
  document.getElementById('bs-tax').textContent = '₹' + tax.toFixed(2);
  document.getElementById('bs-grand').textContent = '₹' + grand.toFixed(2);
}

// Oil change toggle
document.getElementById('oilChangeChk').addEventListener('change', function() {
  document.getElementById('oilDetails').style.display = this.checked ? 'block' : 'none';
});

updateBillSummary();
</script>

<?php else: ?>
<!-- SERVICES LIST -->
<div class="card mb-3">
  <form method="GET" style="display:flex; gap:12px; align-items:flex-end; flex-wrap:wrap">
    <div style="flex:1; min-width:200px">
      <label class="form-label">Search</label>
      <input type="text" name="search" class="form-control" placeholder="Customer or reg. no..." value="<?= htmlspecialchars($search) ?>">
    </div>
    <div>
      <label class="form-label">Status</label>
      <select name="status" class="form-control">
        <option value="">All</option>
        <option value="Pending" <?= $status_filter === 'Pending' ? 'selected' : '' ?>>Pending</option>
        <option value="In Progress" <?= $status_filter === 'In Progress' ? 'selected' : '' ?>>In Progress</option>
        <option value="Completed" <?= $status_filter === 'Completed' ? 'selected' : '' ?>>Completed</option>
      </select>
    </div>
    <button type="submit" class="btn btn-primary">🔍 Filter</button>
    <a href="services.php" class="btn btn-outline">✕ Clear</a>
  </form>
</div>

<div class="card">
  <div class="card-header">
    <h3 class="card-title">All Service Records</h3>
    <span class="chip"><?= $services ? $services->num_rows : 0 ?> records</span>
  </div>
  <div class="table-wrapper">
    <table>
      <thead>
        <tr><th>#</th><th>Customer</th><th>Bike</th><th>Service Type</th><th>Date</th><th>KM</th><th>Mechanic</th><th>Status</th><th>Actions</th></tr>
      </thead>
      <tbody>
        <?php if ($services && $services->num_rows > 0): ?>
          <?php $i=1; while ($row = $services->fetch_assoc()): ?>
          <tr>
            <td class="text-muted"><?= $i++ ?></td>
            <td><?= htmlspecialchars($row['customer_name']) ?></td>
            <td>
              <div><?= htmlspecialchars($row['brand'] . ' ' . $row['model']) ?></div>
              <span class="chip primary" style="font-size:11px"><?= htmlspecialchars($row['registration_number']) ?></span>
            </td>
            <td><?= htmlspecialchars($row['service_type']) ?><?= $row['is_free_service'] ? ' <span class="badge badge-success">FREE</span>' : '' ?></td>
            <td><?= date('d M Y', strtotime($row['service_date'])) ?></td>
            <td><?= number_format($row['km_at_service']) ?> km</td>
            <td><?= htmlspecialchars($row['mechanic_name'] ?: '-') ?></td>
            <td><?= getStatusBadge($row['service_status']) ?></td>
            <td>
              <div class="flex gap-2">
                <a href="service_detail.php?id=<?= $row['id'] ?>" class="btn btn-sm btn-info btn-icon">👁️</a>
                <a href="billing.php?service_id=<?= $row['id'] ?>" class="btn btn-sm btn-success btn-icon" title="View Bill">💰</a>
              </div>
            </td>
          </tr>
          <?php endwhile; ?>
        <?php else: ?>
          <tr><td colspan="9">
            <div class="empty-state"><div class="empty-icon">🛠️</div><p>No service records found</p></div>
          </td></tr>
        <?php endif; ?>
      </tbody>
    </table>
  </div>
</div>
<?php endif; ?>

<?php include '../includes/admin_footer.php'; ?>
