<?php
require_once '../includes/config.php';
requireAdmin();

$page_title = 'Mechanics';
$db = getDB();
$action = $_GET['action'] ?? 'list';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $name = sanitize($_POST['name'] ?? '');
    $phone = sanitize($_POST['phone'] ?? '');
    $spec = sanitize($_POST['specialization'] ?? '');
    $id = intval($_POST['id'] ?? 0);

    if ($action === 'add') {
        $stmt = $db->prepare("INSERT INTO mechanics (name,phone,specialization) VALUES (?,?,?)");
        $stmt->bind_param('sss', $name, $phone, $spec);
        $stmt->execute();
        $_SESSION['flash_success'] = "Mechanic '$name' added!";
    } elseif ($action === 'edit') {
        $stmt = $db->prepare("UPDATE mechanics SET name=?,phone=?,specialization=? WHERE id=?");
        $stmt->bind_param('sssi', $name, $phone, $spec, $id);
        $stmt->execute();
        $_SESSION['flash_success'] = "Mechanic updated!";
    }
    header('Location: mechanics.php'); exit;
}

if ($action === 'delete' && isset($_GET['id'])) {
    $db->query("DELETE FROM mechanics WHERE id=".intval($_GET['id']));
    $_SESSION['flash_success'] = 'Mechanic removed!';
    header('Location: mechanics.php'); exit;
}

$edit_mechanic = null;
if ($action === 'edit' && isset($_GET['id'])) {
    $edit_mechanic = $db->query("SELECT * FROM mechanics WHERE id=".intval($_GET['id']))->fetch_assoc();
}

$mechanics = $db->query("
    SELECT m.*, COUNT(s.id) as service_count, ROUND(AVG(f.rating),1) as avg_rating
    FROM mechanics m
    LEFT JOIN services s ON s.mechanic_id = m.id
    LEFT JOIN feedback f ON f.service_id = s.id
    GROUP BY m.id ORDER BY m.name
");

include '../includes/admin_header.php';
?>

<div class="page-header">
  <div class="page-header-left">
    <h1>🔧 Mechanics</h1>
    <div class="breadcrumb"><a href="dashboard.php">Dashboard</a> › <span>Mechanics</span></div>
  </div>
  <a href="?action=add" class="btn btn-primary">+ Add Mechanic</a>
</div>

<?php if ($action === 'add' || $action === 'edit'): ?>
<div class="card mb-3">
  <div class="card-header">
    <h3 class="card-title"><?= $action === 'add' ? '+ Add Mechanic' : '✏️ Edit Mechanic' ?></h3>
    <a href="mechanics.php" class="btn btn-sm btn-outline">← Back</a>
  </div>
  <form method="POST" action="?action=<?= $action ?>">
    <?php if ($edit_mechanic): ?><input type="hidden" name="id" value="<?= $edit_mechanic['id'] ?>"><?php endif; ?>
    <div class="form-row">
      <div class="form-group">
        <label class="form-label">Full Name *</label>
        <input type="text" name="name" class="form-control" value="<?= htmlspecialchars($edit_mechanic['name'] ?? '') ?>" required>
      </div>
      <div class="form-group">
        <label class="form-label">Phone</label>
        <input type="text" name="phone" class="form-control" value="<?= htmlspecialchars($edit_mechanic['phone'] ?? '') ?>">
      </div>
    </div>
    <div class="form-group">
      <label class="form-label">Specialization</label>
      <select name="specialization" class="form-control">
        <?php foreach (['Engine & Transmission','Electrical & Battery','Brakes & Suspension','General Service','Tyres & Wheels','Fuel System'] as $s): ?>
          <option value="<?= $s ?>" <?= ($edit_mechanic['specialization'] ?? '') === $s ? 'selected' : '' ?>><?= $s ?></option>
        <?php endforeach; ?>
      </select>
    </div>
    <div style="display:flex; gap:12px">
      <button type="submit" class="btn btn-primary">💾 <?= $action === 'add' ? 'Add Mechanic' : 'Update' ?></button>
      <a href="mechanics.php" class="btn btn-outline">Cancel</a>
    </div>
  </form>
</div>
<?php endif; ?>

<div class="card">
  <div class="card-header"><h3 class="card-title">All Mechanics</h3></div>
  <div class="table-wrapper">
    <table>
      <thead><tr><th>#</th><th>Name</th><th>Phone</th><th>Specialization</th><th>Services</th><th>Rating</th><th>Status</th><th>Actions</th></tr></thead>
      <tbody>
        <?php if ($mechanics && $mechanics->num_rows > 0): ?>
          <?php $i=1; while ($row = $mechanics->fetch_assoc()): ?>
          <tr>
            <td class="text-muted"><?= $i++ ?></td>
            <td>
              <div class="flex gap-2" style="align-items:center">
                <div class="avatar"><?= strtoupper(substr($row['name'],0,1)) ?></div>
                <?= htmlspecialchars($row['name']) ?>
              </div>
            </td>
            <td><?= htmlspecialchars($row['phone'] ?: '-') ?></td>
            <td><span class="chip"><?= htmlspecialchars($row['specialization']) ?></span></td>
            <td><?= $row['service_count'] ?> services</td>
            <td><?= $row['avg_rating'] ? '⭐ '.$row['avg_rating'] : 'N/A' ?></td>
            <td><?= $row['is_active'] ? '<span class="badge badge-success">Active</span>' : '<span class="badge badge-danger">Inactive</span>' ?></td>
            <td>
              <div class="flex gap-2">
                <a href="?action=edit&id=<?= $row['id'] ?>" class="btn btn-sm btn-warning btn-icon">✏️</a>
                <button onclick="confirmDelete('?action=delete&id=<?= $row['id'] ?>')" class="btn btn-sm btn-danger btn-icon">🗑️</button>
              </div>
            </td>
          </tr>
          <?php endwhile; ?>
        <?php else: ?>
          <tr><td colspan="8"><div class="empty-state"><div class="empty-icon">🔧</div><p>No mechanics added</p></div></td></tr>
        <?php endif; ?>
      </tbody>
    </table>
  </div>
</div>

<?php include '../includes/admin_footer.php'; ?>
