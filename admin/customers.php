<?php
require_once '../includes/config.php';
requireAdmin();

$page_title = 'Customers';
$db = getDB();
$action = $_GET['action'] ?? 'list';
$message = '';

// Handle form submissions
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $name     = sanitize($_POST['name'] ?? '');
    $email    = sanitize($_POST['email'] ?? '');
    $phone    = sanitize($_POST['phone'] ?? '');
    $address  = sanitize($_POST['address'] ?? '');
    $city     = sanitize($_POST['city'] ?? '');
    $password = $_POST['password'] ?? '';
    $id       = intval($_POST['id'] ?? 0);

    if ($action === 'add') {
        $hashed = password_hash($password, PASSWORD_DEFAULT);
        $stmt = $db->prepare("INSERT INTO customers (name,email,password,phone,address,city) VALUES (?,?,?,?,?,?)");
        $stmt->bind_param('ssssss', $name, $email, $hashed, $phone, $address, $city);
        if ($stmt->execute()) {
            $_SESSION['flash_success'] = "Customer '$name' added successfully!";
            header('Location: customers.php');
            exit;
        } else {
            $message = 'Error: ' . $db->error;
        }
    } elseif ($action === 'edit') {
        if (!empty($password)) {
            $hashed = password_hash($password, PASSWORD_DEFAULT);
            $stmt = $db->prepare("UPDATE customers SET name=?,email=?,password=?,phone=?,address=?,city=? WHERE id=?");
            $stmt->bind_param('ssssssi', $name, $email, $hashed, $phone, $address, $city, $id);
        } else {
            $stmt = $db->prepare("UPDATE customers SET name=?,email=?,phone=?,address=?,city=? WHERE id=?");
            $stmt->bind_param('sssssi', $name, $email, $phone, $address, $city, $id);
        }
        if ($stmt->execute()) {
            $_SESSION['flash_success'] = "Customer updated!";
            header('Location: customers.php');
            exit;
        }
    }
}

// Delete
if ($action === 'delete' && isset($_GET['id'])) {
    $id = intval($_GET['id']);
    $db->query("DELETE FROM customers WHERE id=$id");
    $_SESSION['flash_success'] = 'Customer deleted!';
    header('Location: customers.php');
    exit;
}

// Toggle active
if ($action === 'toggle' && isset($_GET['id'])) {
    $id = intval($_GET['id']);
    $db->query("UPDATE customers SET is_active = !is_active WHERE id=$id");
    header('Location: customers.php');
    exit;
}

// Fetch single for edit
$edit_customer = null;
if ($action === 'edit' && isset($_GET['id'])) {
    $id = intval($_GET['id']);
    $edit_customer = $db->query("SELECT * FROM customers WHERE id=$id")->fetch_assoc();
}

// Search & filter
$search = sanitize($_GET['search'] ?? '');
$where = $search ? "WHERE name LIKE '%$search%' OR email LIKE '%$search%' OR phone LIKE '%$search%'" : '';

$customers = $db->query("
    SELECT c.*, 
           COUNT(DISTINCT b.id) as bike_count,
           COUNT(DISTINCT sb.id) as service_count
    FROM customers c
    LEFT JOIN bikes b ON b.customer_id = c.id
    LEFT JOIN service_bookings sb ON sb.customer_id = c.id
    $where
    GROUP BY c.id
    ORDER BY c.created_at DESC
");

include '../includes/admin_header.php';
?>

<div class="page-header">
  <div class="page-header-left">
    <h1>👥 Customers</h1>
    <div class="breadcrumb"><a href="dashboard.php">Dashboard</a> › <span>Customers</span></div>
  </div>
  <a href="?action=add" class="btn btn-primary">+ Add Customer</a>
</div>

<!-- Search Bar -->
<div class="card mb-3">
  <form method="GET" style="display:flex; gap:12px; align-items:flex-end">
    <div style="flex:1">
      <label class="form-label">Search Customers</label>
      <input type="text" name="search" class="form-control" placeholder="Name, email or phone..." value="<?= htmlspecialchars($search) ?>">
    </div>
    <button type="submit" class="btn btn-primary">🔍 Search</button>
    <?php if ($search): ?><a href="customers.php" class="btn btn-outline">✕ Clear</a><?php endif; ?>
  </form>
</div>

<?php if ($action === 'add' || $action === 'edit'): ?>
<!-- Add/Edit Form -->
<div class="card mb-3">
  <div class="card-header">
    <h3 class="card-title"><?= $action === 'add' ? '+ Add New Customer' : '✏️ Edit Customer' ?></h3>
    <a href="customers.php" class="btn btn-sm btn-outline">← Back</a>
  </div>
  <?php if ($message): ?><div class="alert alert-danger"><?= $message ?></div><?php endif; ?>
  <form method="POST" action="?action=<?= $action ?>">
    <?php if ($edit_customer): ?><input type="hidden" name="id" value="<?= $edit_customer['id'] ?>"><?php endif; ?>
    <div class="form-row">
      <div class="form-group">
        <label class="form-label">Full Name *</label>
        <input type="text" name="name" class="form-control" value="<?= htmlspecialchars($edit_customer['name'] ?? '') ?>" required>
      </div>
      <div class="form-group">
        <label class="form-label">Email *</label>
        <input type="email" name="email" class="form-control" value="<?= htmlspecialchars($edit_customer['email'] ?? '') ?>" required>
      </div>
    </div>
    <div class="form-row">
      <div class="form-group">
        <label class="form-label">Phone *</label>
        <input type="text" name="phone" class="form-control" value="<?= htmlspecialchars($edit_customer['phone'] ?? '') ?>" required>
      </div>
      <div class="form-group">
        <label class="form-label">City</label>
        <input type="text" name="city" class="form-control" value="<?= htmlspecialchars($edit_customer['city'] ?? '') ?>">
      </div>
    </div>
    <div class="form-group">
      <label class="form-label">Address</label>
      <textarea name="address" class="form-control" rows="2"><?= htmlspecialchars($edit_customer['address'] ?? '') ?></textarea>
    </div>
    <div class="form-group">
      <label class="form-label">Password <?= $action === 'edit' ? '(leave blank to keep existing)' : '*' ?></label>
      <input type="password" name="password" class="form-control" <?= $action === 'add' ? 'required' : '' ?>>
    </div>
    <div style="display:flex; gap:12px">
      <button type="submit" class="btn btn-primary">💾 <?= $action === 'add' ? 'Add Customer' : 'Update Customer' ?></button>
      <a href="customers.php" class="btn btn-outline">Cancel</a>
    </div>
  </form>
</div>
<?php endif; ?>

<!-- Customers Table -->
<div class="card">
  <div class="card-header">
    <h3 class="card-title">All Customers</h3>
    <span class="chip"><?= $customers ? $customers->num_rows : 0 ?> total</span>
  </div>
  <div class="table-wrapper">
    <table>
      <thead>
        <tr>
          <th>#</th>
          <th>Customer</th>
          <th>Phone</th>
          <th>City</th>
          <th>Bikes</th>
          <th>Services</th>
          <th>Status</th>
          <th>Joined</th>
          <th>Actions</th>
        </tr>
      </thead>
      <tbody>
        <?php if ($customers && $customers->num_rows > 0): ?>
          <?php $i = 1; while ($row = $customers->fetch_assoc()): ?>
          <tr>
            <td class="text-muted"><?= $i++ ?></td>
            <td>
              <div class="flex gap-2" style="align-items:center">
                <div class="avatar"><?= strtoupper(substr($row['name'], 0, 1)) ?></div>
                <div>
                  <div style="font-weight:600"><?= htmlspecialchars($row['name']) ?></div>
                  <div style="font-size:12px; color:var(--text-muted)"><?= htmlspecialchars($row['email']) ?></div>
                </div>
              </div>
            </td>
            <td><?= htmlspecialchars($row['phone']) ?></td>
            <td><?= htmlspecialchars($row['city'] ?: '-') ?></td>
            <td><span class="chip primary">🏍️ <?= $row['bike_count'] ?></span></td>
            <td><span class="chip success">🛠️ <?= $row['service_count'] ?></span></td>
            <td>
              <?php if ($row['is_active']): ?>
                <span class="badge badge-success">Active</span>
              <?php else: ?>
                <span class="badge badge-danger">Inactive</span>
              <?php endif; ?>
            </td>
            <td class="text-muted"><?= date('d M Y', strtotime($row['created_at'])) ?></td>
            <td>
              <div class="flex gap-2">
                <a href="customer_detail.php?id=<?= $row['id'] ?>" class="btn btn-sm btn-info btn-icon" title="View">👁️</a>
                <a href="?action=edit&id=<?= $row['id'] ?>" class="btn btn-sm btn-warning btn-icon" title="Edit">✏️</a>
                <a href="bikes.php?customer_id=<?= $row['id'] ?>" class="btn btn-sm btn-outline btn-icon" title="Bikes">🏍️</a>
                <button onclick="confirmDelete('?action=delete&id=<?= $row['id'] ?>')" class="btn btn-sm btn-danger btn-icon" title="Delete">🗑️</button>
              </div>
            </td>
          </tr>
          <?php endwhile; ?>
        <?php else: ?>
          <tr><td colspan="9">
            <div class="empty-state">
              <div class="empty-icon">👥</div>
              <p><?= $search ? 'No customers match your search.' : 'No customers registered yet.' ?></p>
              <a href="?action=add" class="btn btn-primary mt-2">+ Add First Customer</a>
            </div>
          </td></tr>
        <?php endif; ?>
      </tbody>
    </table>
  </div>
</div>

<?php include '../includes/admin_footer.php'; ?>
