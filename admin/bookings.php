<?php
require_once '../includes/config.php';
requireAdmin();

$page_title = 'Service Bookings';
$db = getDB();
$action = $_GET['action'] ?? 'list';

// Handle status update
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['update_status'])) {
    $id = intval($_POST['booking_id']);
    $status = sanitize($_POST['status']);
    $notes = sanitize($_POST['admin_notes'] ?? '');
    $stmt = $db->prepare("UPDATE service_bookings SET status=?, admin_notes=? WHERE id=?");
    $stmt->bind_param('ssi', $status, $notes, $id);
    $stmt->execute();
    $_SESSION['flash_success'] = 'Booking status updated!';
    header('Location: bookings.php');
    exit;
}

// Handle new booking
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['create_booking'])) {
    $bike_id       = intval($_POST['bike_id']);
    $customer_id   = intval($_POST['customer_id']);
    $service_type  = sanitize($_POST['service_type']);
    $booking_date  = sanitize($_POST['booking_date']);
    $preferred_time= sanitize($_POST['preferred_time'] ?? '');
    $km_reading    = intval($_POST['km_reading'] ?? 0);
    $complaint     = sanitize($_POST['customer_complaint'] ?? '');
    $mechanic_id   = intval($_POST['mechanic_id'] ?? 0) ?: null;

    $stmt = $db->prepare("INSERT INTO service_bookings (bike_id,customer_id,service_type,booking_date,preferred_time,km_reading,customer_complaint,mechanic_id) VALUES (?,?,?,?,?,?,?,?)");
    $stmt->bind_param('iisssiis', $bike_id,$customer_id,$service_type,$booking_date,$preferred_time,$km_reading,$complaint,$mechanic_id);
    if ($stmt->execute()) {
        $booking_id = $stmt->insert_id;
        // Add notification for customer
        $msg = "Your $service_type has been booked for " . date('d M Y', strtotime($booking_date));
        $db->query("INSERT INTO notifications (user_type,user_id,title,message) VALUES ('customer',$customer_id,'Booking Confirmed','$msg')");
        $_SESSION['flash_success'] = 'Service booking created!';
        header('Location: bookings.php');
        exit;
    }
}

// Delete
if ($action === 'delete' && isset($_GET['id'])) {
    $id = intval($_GET['id']);
    $db->query("DELETE FROM service_bookings WHERE id=$id");
    $_SESSION['flash_success'] = 'Booking cancelled!';
    header('Location: bookings.php');
    exit;
}

// Filter
$status_filter = sanitize($_GET['status'] ?? '');
$search = sanitize($_GET['search'] ?? '');
$where_parts = [];
if ($status_filter) $where_parts[] = "sb.status = '$status_filter'";
if ($search) $where_parts[] = "(c.name LIKE '%$search%' OR b.registration_number LIKE '%$search%')";
$where = $where_parts ? 'WHERE ' . implode(' AND ', $where_parts) : '';

$bookings = $db->query("
    SELECT sb.*, c.name as customer_name, c.phone as customer_phone,
           b.brand, b.model, b.registration_number,
           m.name as mechanic_name
    FROM service_bookings sb
    JOIN customers c ON c.id = sb.customer_id
    JOIN bikes b ON b.id = sb.bike_id
    LEFT JOIN mechanics m ON m.id = sb.mechanic_id
    $where
    ORDER BY sb.created_at DESC
");

// For form dropdowns
$customers_list = $db->query("SELECT id,name,phone FROM customers WHERE is_active=1 ORDER BY name");
$bikes_list     = $db->query("SELECT b.id, b.brand, b.model, b.registration_number, b.customer_id FROM bikes b ORDER BY b.brand");
$mechanics_list = $db->query("SELECT id,name,specialization FROM mechanics WHERE is_active=1");

// Pre-fill bike_id from URL
$prefill_bike_id = intval($_GET['bike_id'] ?? 0);
$prefill_customer_id = 0;
if ($prefill_bike_id) {
    $pr = $db->query("SELECT customer_id FROM bikes WHERE id=$prefill_bike_id")->fetch_assoc();
    $prefill_customer_id = $pr['customer_id'] ?? 0;
}

include '../includes/admin_header.php';
?>

<div class="page-header">
  <div class="page-header-left">
    <h1>📅 Service Bookings</h1>
    <div class="breadcrumb"><a href="dashboard.php">Dashboard</a> › <span>Bookings</span></div>
  </div>
  <button onclick="openModal('newBookingModal')" class="btn btn-primary">+ New Booking</button>
</div>

<!-- Filters -->
<div class="card mb-3">
  <form method="GET" style="display:flex; gap:12px; align-items:flex-end; flex-wrap:wrap">
    <div style="flex:1; min-width:180px">
      <label class="form-label">Search</label>
      <input type="text" name="search" class="form-control" placeholder="Customer name or reg. no..." value="<?= htmlspecialchars($search) ?>">
    </div>
    <div>
      <label class="form-label">Status</label>
      <select name="status" class="form-control">
        <option value="">All Status</option>
        <?php foreach (['Pending','Confirmed','In Progress','Completed','Cancelled'] as $s): ?>
          <option value="<?= $s ?>" <?= $status_filter === $s ? 'selected' : '' ?>><?= $s ?></option>
        <?php endforeach; ?>
      </select>
    </div>
    <button type="submit" class="btn btn-primary">🔍 Filter</button>
    <a href="bookings.php" class="btn btn-outline">✕ Clear</a>
  </form>
</div>

<!-- Bookings Table -->
<div class="card">
  <div class="card-header">
    <h3 class="card-title">All Bookings</h3>
    <span class="chip"><?= $bookings ? $bookings->num_rows : 0 ?> total</span>
  </div>
  <div class="table-wrapper">
    <table>
      <thead>
        <tr>
          <th>#ID</th><th>Customer</th><th>Bike</th><th>Service Type</th>
          <th>Date</th><th>KM</th><th>Mechanic</th><th>Status</th><th>Actions</th>
        </tr>
      </thead>
      <tbody>
        <?php if ($bookings && $bookings->num_rows > 0): ?>
          <?php while ($row = $bookings->fetch_assoc()): ?>
          <tr>
            <td class="text-muted">#<?= $row['id'] ?></td>
            <td>
              <div style="font-weight:600"><?= htmlspecialchars($row['customer_name']) ?></div>
              <div style="font-size:12px; color:var(--text-muted)"><?= htmlspecialchars($row['customer_phone']) ?></div>
            </td>
            <td>
              <div style="font-weight:600"><?= htmlspecialchars($row['brand'] . ' ' . $row['model']) ?></div>
              <span class="chip primary" style="font-size:11px"><?= htmlspecialchars($row['registration_number']) ?></span>
            </td>
            <td><?= htmlspecialchars($row['service_type']) ?></td>
            <td>
              <?= date('d M Y', strtotime($row['booking_date'])) ?>
              <?php if ($row['preferred_time']): ?><br><span class="text-muted" style="font-size:12px">⏰ <?= $row['preferred_time'] ?></span><?php endif; ?>
            </td>
            <td><?= $row['km_reading'] ? number_format($row['km_reading']) . ' km' : '-' ?></td>
            <td><?= htmlspecialchars($row['mechanic_name'] ?: 'Not assigned') ?></td>
            <td><?= getStatusBadge($row['status']) ?></td>
            <td>
              <div class="flex gap-2">
                <button onclick="openUpdateModal(<?= $row['id'] ?>, '<?= $row['status'] ?>', '<?= addslashes($row['admin_notes'] ?? '') ?>')" class="btn btn-sm btn-primary btn-icon" title="Update Status">✏️</button>
                <?php if ($row['status'] === 'Confirmed' || $row['status'] === 'In Progress'): ?>
                  <a href="services.php?action=create&booking_id=<?= $row['id'] ?>" class="btn btn-sm btn-success btn-icon" title="Start Service">🛠️</a>
                <?php endif; ?>
                <button onclick="confirmDelete('?action=delete&id=<?= $row['id'] ?>')" class="btn btn-sm btn-danger btn-icon">🗑️</button>
              </div>
            </td>
          </tr>
          <?php endwhile; ?>
        <?php else: ?>
          <tr><td colspan="9">
            <div class="empty-state"><div class="empty-icon">📅</div><p>No bookings found</p></div>
          </td></tr>
        <?php endif; ?>
      </tbody>
    </table>
  </div>
</div>

<!-- New Booking Modal -->
<div class="modal-overlay" id="newBookingModal">
  <div class="modal" style="max-width:680px">
    <div class="modal-header">
      <h3 class="modal-title">📅 New Service Booking</h3>
      <button class="modal-close" onclick="closeModal('newBookingModal')">✕</button>
    </div>
    <form method="POST">
      <input type="hidden" name="create_booking" value="1">
      <div class="form-row">
        <div class="form-group">
          <label class="form-label">Customer *</label>
          <select name="customer_id" class="form-control" id="customerSelect" onchange="filterBikes(this.value)" required>
            <option value="">Select Customer</option>
            <?php if ($customers_list) while ($c = $customers_list->fetch_assoc()): ?>
              <option value="<?= $c['id'] ?>" <?= $prefill_customer_id == $c['id'] ? 'selected' : '' ?>><?= htmlspecialchars($c['name']) ?></option>
            <?php endwhile; ?>
          </select>
        </div>
        <div class="form-group">
          <label class="form-label">Bike *</label>
          <select name="bike_id" class="form-control" id="bikeSelect" required>
            <option value="">Select Bike</option>
            <?php if ($bikes_list) while ($b = $bikes_list->fetch_assoc()): ?>
              <option value="<?= $b['id'] ?>" data-customer="<?= $b['customer_id'] ?>" <?= $prefill_bike_id == $b['id'] ? 'selected' : '' ?>>
                <?= htmlspecialchars($b['brand'] . ' ' . $b['model'] . ' (' . $b['registration_number'] . ')') ?>
              </option>
            <?php endwhile; ?>
          </select>
        </div>
      </div>
      <div class="form-row">
        <div class="form-group">
          <label class="form-label">Service Type *</label>
          <select name="service_type" class="form-control" required>
            <option>First Service</option>
            <option>Second Service</option>
            <option>Third Service</option>
            <option>General Service</option>
            <option>Emergency Service</option>
          </select>
        </div>
        <div class="form-group">
          <label class="form-label">Mechanic</label>
          <select name="mechanic_id" class="form-control">
            <option value="">Auto Assign</option>
            <?php if ($mechanics_list) while ($m = $mechanics_list->fetch_assoc()): ?>
              <option value="<?= $m['id'] ?>"><?= htmlspecialchars($m['name']) ?> - <?= htmlspecialchars($m['specialization']) ?></option>
            <?php endwhile; ?>
          </select>
        </div>
      </div>
      <div class="form-row">
        <div class="form-group">
          <label class="form-label">Booking Date *</label>
          <input type="date" name="booking_date" class="form-control" min="<?= date('Y-m-d') ?>" value="<?= date('Y-m-d') ?>" required>
        </div>
        <div class="form-group">
          <label class="form-label">Preferred Time</label>
          <input type="time" name="preferred_time" class="form-control" value="10:00">
        </div>
      </div>
      <div class="form-group">
        <label class="form-label">KM Reading</label>
        <input type="number" name="km_reading" class="form-control" placeholder="Current odometer reading">
      </div>
      <div class="form-group">
        <label class="form-label">Customer Complaint / Notes</label>
        <textarea name="customer_complaint" class="form-control" rows="2" placeholder="Describe the issue..."></textarea>
      </div>
      <div style="display:flex; gap:12px; justify-content:flex-end">
        <button type="button" class="btn btn-outline" onclick="closeModal('newBookingModal')">Cancel</button>
        <button type="submit" class="btn btn-primary">📅 Create Booking</button>
      </div>
    </form>
  </div>
</div>

<!-- Update Status Modal -->
<div class="modal-overlay" id="updateStatusModal">
  <div class="modal" style="max-width:480px">
    <div class="modal-header">
      <h3 class="modal-title">Update Booking Status</h3>
      <button class="modal-close" onclick="closeModal('updateStatusModal')">✕</button>
    </div>
    <form method="POST">
      <input type="hidden" name="update_status" value="1">
      <input type="hidden" name="booking_id" id="updateBookingId">
      <div class="form-group">
        <label class="form-label">Status</label>
        <select name="status" id="updateStatus" class="form-control">
          <option>Pending</option>
          <option>Confirmed</option>
          <option>In Progress</option>
          <option>Completed</option>
          <option>Cancelled</option>
        </select>
      </div>
      <div class="form-group">
        <label class="form-label">Admin Notes</label>
        <textarea name="admin_notes" id="updateNotes" class="form-control" rows="3"></textarea>
      </div>
      <div style="display:flex; gap:12px; justify-content:flex-end">
        <button type="button" class="btn btn-outline" onclick="closeModal('updateStatusModal')">Cancel</button>
        <button type="submit" class="btn btn-primary">💾 Update</button>
      </div>
    </form>
  </div>
</div>

<script>
function openUpdateModal(id, status, notes) {
  document.getElementById('updateBookingId').value = id;
  document.getElementById('updateStatus').value = status;
  document.getElementById('updateNotes').value = notes;
  openModal('updateStatusModal');
}

function filterBikes(customerId) {
  const select = document.getElementById('bikeSelect');
  Array.from(select.options).forEach(opt => {
    opt.hidden = customerId && opt.dataset.customer && opt.dataset.customer !== customerId;
  });
}

// Auto-open modal if action=new
<?php if ($action === 'new'): ?>
document.addEventListener('DOMContentLoaded', () => openModal('newBookingModal'));
<?php if ($prefill_bike_id): ?>
filterBikes('<?= $prefill_customer_id ?>');
<?php endif; ?>
<?php endif; ?>
</script>

<?php include '../includes/admin_footer.php'; ?>
