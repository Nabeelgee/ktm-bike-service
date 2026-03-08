<?php
require_once '../includes/config.php';
requireAdmin();

$page_title = 'Bikes';
$db = getDB();
$action = $_GET['action'] ?? 'list';
$customer_filter = intval($_GET['customer_id'] ?? 0);

// Handle POST
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $customer_id = intval($_POST['customer_id'] ?? 0);
    $brand       = sanitize($_POST['brand'] ?? '');
    $model       = sanitize($_POST['model'] ?? '');
    $year        = intval($_POST['year'] ?? date('Y'));
    $color       = sanitize($_POST['color'] ?? '');
    $reg_no      = sanitize($_POST['registration_number'] ?? '');
    $engine_no   = sanitize($_POST['engine_number'] ?? '');
    $chassis_no  = sanitize($_POST['chassis_number'] ?? '');
    $fuel_type   = sanitize($_POST['fuel_type'] ?? 'Petrol');
    $purchase_dt = sanitize($_POST['purchase_date'] ?? '');
    $current_km  = intval($_POST['current_km'] ?? 0);
    $notes       = sanitize($_POST['notes'] ?? '');
    $id          = intval($_POST['id'] ?? 0);

    if ($action === 'add') {
        $stmt = $db->prepare("INSERT INTO bikes (customer_id,brand,model,year,color,registration_number,engine_number,chassis_number,fuel_type,purchase_date,current_km,notes) VALUES (?,?,?,?,?,?,?,?,?,?,?,?)");
        $stmt->bind_param('isssisssssi s', $customer_id,$brand,$model,$year,$color,$reg_no,$engine_no,$chassis_no,$fuel_type,$purchase_dt,$current_km,$notes);
        $stmt->bind_param('issiisssssiss', $customer_id,$brand,$model,$year,$color,$reg_no,$engine_no,$chassis_no,$fuel_type,$purchase_dt,$current_km,$notes);
        if ($stmt->execute()) {
            $_SESSION['flash_success'] = "Bike '$brand $model' registered!";
            header('Location: bikes.php');
            exit;
        }
    } elseif ($action === 'edit') {
        $stmt = $db->prepare("UPDATE bikes SET customer_id=?,brand=?,model=?,year=?,color=?,registration_number=?,engine_number=?,chassis_number=?,fuel_type=?,purchase_date=?,current_km=?,notes=? WHERE id=?");
        $stmt->bind_param('issiisssssisi', $customer_id,$brand,$model,$year,$color,$reg_no,$engine_no,$chassis_no,$fuel_type,$purchase_dt,$current_km,$notes,$id);
        if ($stmt->execute()) {
            $_SESSION['flash_success'] = "Bike updated!";
            header('Location: bikes.php');
            exit;
        }
    }
}

// Delete
if ($action === 'delete' && isset($_GET['id'])) {
    $id = intval($_GET['id']);
    $db->query("DELETE FROM bikes WHERE id=$id");
    $_SESSION['flash_success'] = 'Bike removed!';
    header('Location: bikes.php');
    exit;
}

$edit_bike = null;
if ($action === 'edit' && isset($_GET['id'])) {
    $id = intval($_GET['id']);
    $edit_bike = $db->query("SELECT * FROM bikes WHERE id=$id")->fetch_assoc();
}

// Customers dropdown
$customers_list = $db->query("SELECT id, name, phone FROM customers WHERE is_active=1 ORDER BY name");

// Search
$search = sanitize($_GET['search'] ?? '');
$where_parts = [];
if ($search) $where_parts[] = "(b.brand LIKE '%$search%' OR b.model LIKE '%$search%' OR b.registration_number LIKE '%$search%')";
if ($customer_filter) $where_parts[] = "b.customer_id = $customer_filter";
$where = $where_parts ? 'WHERE ' . implode(' AND ', $where_parts) : '';

$bikes = $db->query("
    SELECT b.*, c.name as customer_name, c.phone as customer_phone,
           COUNT(DISTINCT sb.id) as service_count,
           MAX(sb.booking_date) as last_service
    FROM bikes b
    JOIN customers c ON c.id = b.customer_id
    LEFT JOIN service_bookings sb ON sb.bike_id = b.id AND sb.status='Completed'
    $where
    GROUP BY b.id
    ORDER BY b.created_at DESC
");

include '../includes/admin_header.php';
?>

<div class="page-header">
  <div class="page-header-left">
    <h1>🏍️ Bikes</h1>
    <div class="breadcrumb"><a href="dashboard.php">Dashboard</a> › <span>Bikes</span></div>
  </div>
  <a href="?action=add" class="btn btn-primary">+ Register Bike</a>
</div>

<!-- Search -->
<div class="card mb-3">
  <form method="GET" style="display:flex; gap:12px; align-items:flex-end; flex-wrap:wrap">
    <div style="flex:1; min-width:200px">
      <label class="form-label">Search Bikes</label>
      <input type="text" name="search" class="form-control" placeholder="Brand, model or registration..." value="<?= htmlspecialchars($search) ?>">
    </div>
    <div style="min-width:200px">
      <label class="form-label">Filter by Customer</label>
      <select name="customer_id" class="form-control">
        <option value="">All Customers</option>
        <?php if ($customers_list) { $customers_list->data_seek(0); while ($c = $customers_list->fetch_assoc()): ?>
          <option value="<?= $c['id'] ?>" <?= $customer_filter == $c['id'] ? 'selected' : '' ?>><?= htmlspecialchars($c['name']) ?></option>
        <?php endwhile; } ?>
      </select>
    </div>
    <button type="submit" class="btn btn-primary">🔍 Filter</button>
    <a href="bikes.php" class="btn btn-outline">✕ Clear</a>
  </form>
</div>

<?php if ($action === 'add' || $action === 'edit'): ?>
<div class="card mb-3">
  <div class="card-header">
    <h3 class="card-title"><?= $action === 'add' ? '+ Register New Bike' : '✏️ Edit Bike' ?></h3>
    <a href="bikes.php" class="btn btn-sm btn-outline">← Back</a>
  </div>
  <form method="POST" action="?action=<?= $action ?>">
    <?php if ($edit_bike): ?><input type="hidden" name="id" value="<?= $edit_bike['id'] ?>"><?php endif; ?>
    <div class="form-row">
      <div class="form-group">
        <label class="form-label">Customer *</label>
        <select name="customer_id" class="form-control" required>
          <option value="">Select Customer</option>
          <?php if ($customers_list) { $customers_list->data_seek(0); while ($c = $customers_list->fetch_assoc()): ?>
            <option value="<?= $c['id'] ?>" <?= ($edit_bike['customer_id'] ?? '') == $c['id'] ? 'selected' : '' ?>>
              <?= htmlspecialchars($c['name']) ?> (<?= $c['phone'] ?>)
            </option>
          <?php endwhile; } ?>
        </select>
      </div>
      <div class="form-group">
        <label class="form-label">Registration Number *</label>
        <input type="text" name="registration_number" class="form-control" value="<?= htmlspecialchars($edit_bike['registration_number'] ?? '') ?>" placeholder="MH-01-AB-1234" required>
      </div>
    </div>
    <div class="form-row form-row-3">
      <div class="form-group">
        <label class="form-label">Brand *</label>
        <select name="brand" class="form-control" required>
          <option value="">Select Brand</option>
          <?php foreach (['Hero','Honda','Bajaj','TVS','Royal Enfield','Yamaha','Suzuki','KTM','Kawasaki','Mahindra','Triumph','Harley Davidson','Other'] as $b): ?>
            <option value="<?= $b ?>" <?= ($edit_bike['brand'] ?? '') === $b ? 'selected' : '' ?>><?= $b ?></option>
          <?php endforeach; ?>
        </select>
      </div>
      <div class="form-group">
        <label class="form-label">Model *</label>
        <input type="text" name="model" class="form-control" value="<?= htmlspecialchars($edit_bike['model'] ?? '') ?>" placeholder="Splendor Plus" required>
      </div>
      <div class="form-group">
        <label class="form-label">Year *</label>
        <select name="year" class="form-control" required>
          <?php for ($y = date('Y'); $y >= 2000; $y--): ?>
            <option value="<?= $y ?>" <?= ($edit_bike['year'] ?? date('Y')) == $y ? 'selected' : '' ?>><?= $y ?></option>
          <?php endfor; ?>
        </select>
      </div>
    </div>
    <div class="form-row">
      <div class="form-group">
        <label class="form-label">Color</label>
        <input type="text" name="color" class="form-control" value="<?= htmlspecialchars($edit_bike['color'] ?? '') ?>" placeholder="Black, Red...">
      </div>
      <div class="form-group">
        <label class="form-label">Fuel Type</label>
        <select name="fuel_type" class="form-control">
          <option value="Petrol" <?= ($edit_bike['fuel_type'] ?? '') === 'Petrol' ? 'selected' : '' ?>>Petrol</option>
          <option value="Electric" <?= ($edit_bike['fuel_type'] ?? '') === 'Electric' ? 'selected' : '' ?>>Electric</option>
          <option value="Hybrid" <?= ($edit_bike['fuel_type'] ?? '') === 'Hybrid' ? 'selected' : '' ?>>Hybrid</option>
        </select>
      </div>
    </div>
    <div class="form-row">
      <div class="form-group">
        <label class="form-label">Engine Number</label>
        <input type="text" name="engine_number" class="form-control" value="<?= htmlspecialchars($edit_bike['engine_number'] ?? '') ?>">
      </div>
      <div class="form-group">
        <label class="form-label">Chassis Number</label>
        <input type="text" name="chassis_number" class="form-control" value="<?= htmlspecialchars($edit_bike['chassis_number'] ?? '') ?>">
      </div>
    </div>
    <div class="form-row">
      <div class="form-group">
        <label class="form-label">Purchase Date</label>
        <input type="date" name="purchase_date" class="form-control" value="<?= htmlspecialchars($edit_bike['purchase_date'] ?? '') ?>">
      </div>
      <div class="form-group">
        <label class="form-label">Current KM Reading</label>
        <input type="number" name="current_km" class="form-control" value="<?= $edit_bike['current_km'] ?? 0 ?>">
      </div>
    </div>
    <div class="form-group">
      <label class="form-label">Notes</label>
      <textarea name="notes" class="form-control" rows="2" placeholder="Any special notes about this bike..."><?= htmlspecialchars($edit_bike['notes'] ?? '') ?></textarea>
    </div>
    <div style="display:flex; gap:12px">
      <button type="submit" class="btn btn-primary">💾 <?= $action === 'add' ? 'Register Bike' : 'Update Bike' ?></button>
      <a href="bikes.php" class="btn btn-outline">Cancel</a>
    </div>
  </form>
</div>
<?php endif; ?>

<!-- Bikes Table -->
<div class="card">
  <div class="card-header">
    <h3 class="card-title">All Registered Bikes</h3>
    <span class="chip"><?= $bikes ? $bikes->num_rows : 0 ?> total</span>
  </div>
  <div class="table-wrapper">
    <table>
      <thead>
        <tr>
          <th>#</th><th>Bike</th><th>Owner</th><th>Reg. No</th>
          <th>Fuel</th><th>KM</th><th>Services</th><th>Last Service</th><th>Actions</th>
        </tr>
      </thead>
      <tbody>
        <?php if ($bikes && $bikes->num_rows > 0): ?>
          <?php $i=1; while ($row = $bikes->fetch_assoc()): ?>
          <tr>
            <td class="text-muted"><?= $i++ ?></td>
            <td>
              <div class="flex gap-2" style="align-items:center">
                <div class="bike-icon" style="width:40px;height:40px;font-size:20px;border-radius:10px;background:var(--surface2);display:flex;align-items:center;justify-content:center">🏍️</div>
                <div>
                  <div style="font-weight:700"><?= htmlspecialchars($row['brand'] . ' ' . $row['model']) ?></div>
                  <div style="font-size:12px; color:var(--text-muted)"><?= $row['year'] ?> • <?= htmlspecialchars($row['color'] ?: 'N/A') ?></div>
                </div>
              </div>
            </td>
            <td>
              <div style="font-weight:600"><?= htmlspecialchars($row['customer_name']) ?></div>
              <div style="font-size:12px; color:var(--text-muted)"><?= htmlspecialchars($row['customer_phone']) ?></div>
            </td>
            <td><span class="chip primary"><?= htmlspecialchars($row['registration_number']) ?></span></td>
            <td><?= $row['fuel_type'] ?></td>
            <td><?= number_format($row['current_km']) ?> km</td>
            <td><span class="badge badge-info"><?= $row['service_count'] ?> services</span></td>
            <td class="text-muted"><?= $row['last_service'] ? date('d M Y', strtotime($row['last_service'])) : 'Never' ?></td>
            <td>
              <div class="flex gap-2">
                <a href="bike_detail.php?id=<?= $row['id'] ?>" class="btn btn-sm btn-info btn-icon">👁️</a>
                <a href="?action=edit&id=<?= $row['id'] ?>" class="btn btn-sm btn-warning btn-icon">✏️</a>
                <a href="bookings.php?action=new&bike_id=<?= $row['id'] ?>" class="btn btn-sm btn-primary btn-icon" title="Book Service">📅</a>
                <button onclick="confirmDelete('?action=delete&id=<?= $row['id'] ?>')" class="btn btn-sm btn-danger btn-icon">🗑️</button>
              </div>
            </td>
          </tr>
          <?php endwhile; ?>
        <?php else: ?>
          <tr><td colspan="9">
            <div class="empty-state">
              <div class="empty-icon">🏍️</div>
              <p>No bikes registered yet</p>
              <a href="?action=add" class="btn btn-primary mt-2">+ Register First Bike</a>
            </div>
          </td></tr>
        <?php endif; ?>
      </tbody>
    </table>
  </div>
</div>

<?php include '../includes/admin_footer.php'; ?>
