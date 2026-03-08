<?php
require_once '../includes/config.php';
requireAdmin();

$page_title = 'Spare Parts';
$db = getDB();
$action = $_GET['action'] ?? 'list';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $name     = sanitize($_POST['part_name'] ?? '');
    $number   = sanitize($_POST['part_number'] ?? '');
    $category = sanitize($_POST['category'] ?? '');
    $price    = floatval($_POST['unit_price'] ?? 0);
    $stock    = intval($_POST['stock_quantity'] ?? 0);
    $id       = intval($_POST['id'] ?? 0);

    if ($action === 'add') {
        $stmt = $db->prepare("INSERT INTO spare_parts (part_name,part_number,category,unit_price,stock_quantity) VALUES (?,?,?,?,?)");
        $stmt->bind_param('sssdi', $name,$number,$category,$price,$stock);
        $stmt->execute();
        $_SESSION['flash_success'] = "Part '$name' added!";
    } elseif ($action === 'edit') {
        $stmt = $db->prepare("UPDATE spare_parts SET part_name=?,part_number=?,category=?,unit_price=?,stock_quantity=? WHERE id=?");
        $stmt->bind_param('sssdii', $name,$number,$category,$price,$stock,$id);
        $stmt->execute();
        $_SESSION['flash_success'] = 'Part updated!';
    } elseif ($action === 'restock') {
        $qty = intval($_POST['qty'] ?? 0);
        $db->query("UPDATE spare_parts SET stock_quantity = stock_quantity + $qty WHERE id=$id");
        $_SESSION['flash_success'] = "$qty units added to stock!";
    }
    header('Location: spare_parts.php'); exit;
}

if ($action === 'delete' && isset($_GET['id'])) {
    $id = intval($_GET['id']);
    $db->query("DELETE FROM spare_parts WHERE id=$id");
    $_SESSION['flash_success'] = 'Part deleted!';
    header('Location: spare_parts.php'); exit;
}

$edit_part = null;
if ($action === 'edit' && isset($_GET['id'])) {
    $edit_part = $db->query("SELECT * FROM spare_parts WHERE id=".intval($_GET['id']))->fetch_assoc();
}

$parts = $db->query("SELECT * FROM spare_parts ORDER BY category, part_name");
$categories = $db->query("SELECT DISTINCT category FROM spare_parts ORDER BY category");
$low_stock = $db->query("SELECT * FROM spare_parts WHERE stock_quantity <= 5 ORDER BY stock_quantity");

include '../includes/admin_header.php';
?>

<div class="page-header">
  <div class="page-header-left">
    <h1>⚙️ Spare Parts</h1>
    <div class="breadcrumb"><a href="dashboard.php">Dashboard</a> › <span>Spare Parts</span></div>
  </div>
  <a href="?action=add" class="btn btn-primary">+ Add Part</a>
</div>

<?php if ($low_stock && $low_stock->num_rows > 0): ?>
<div class="alert alert-warning">⚠️ <?= $low_stock->num_rows ?> part(s) are running low on stock!
  <?php $low_stock->data_seek(0); while ($ls = $low_stock->fetch_assoc()): ?>
    <span class="chip" style="margin-left:4px"><?= htmlspecialchars($ls['part_name']) ?> (<?= $ls['stock_quantity'] ?>)</span>
  <?php endwhile; ?>
</div>
<?php endif; ?>

<?php if ($action === 'add' || $action === 'edit'): ?>
<div class="card mb-3">
  <div class="card-header">
    <h3 class="card-title"><?= $action === 'add' ? '+ Add Part' : '✏️ Edit Part' ?></h3>
    <a href="spare_parts.php" class="btn btn-sm btn-outline">← Back</a>
  </div>
  <form method="POST" action="?action=<?= $action ?>">
    <?php if ($edit_part): ?><input type="hidden" name="id" value="<?= $edit_part['id'] ?>"><?php endif; ?>
    <div class="form-row">
      <div class="form-group">
        <label class="form-label">Part Name *</label>
        <input type="text" name="part_name" class="form-control" value="<?= htmlspecialchars($edit_part['part_name'] ?? '') ?>" required>
      </div>
      <div class="form-group">
        <label class="form-label">Part Number</label>
        <input type="text" name="part_number" class="form-control" value="<?= htmlspecialchars($edit_part['part_number'] ?? '') ?>">
      </div>
    </div>
    <div class="form-row">
      <div class="form-group">
        <label class="form-label">Category</label>
        <select name="category" class="form-control">
          <?php foreach (['Filters','Lubricants','Brakes','Electrical','Drive Train','Tyres','Ignition','Clutch','Other'] as $cat): ?>
            <option value="<?= $cat ?>" <?= ($edit_part['category'] ?? '') === $cat ? 'selected' : '' ?>><?= $cat ?></option>
          <?php endforeach; ?>
        </select>
      </div>
      <div class="form-group">
        <label class="form-label">Unit Price (₹) *</label>
        <input type="number" name="unit_price" class="form-control" step="0.01" value="<?= $edit_part['unit_price'] ?? '' ?>" required>
      </div>
    </div>
    <div class="form-group" style="max-width:200px">
      <label class="form-label">Stock Quantity</label>
      <input type="number" name="stock_quantity" class="form-control" value="<?= $edit_part['stock_quantity'] ?? 0 ?>">
    </div>
    <div style="display:flex; gap:12px">
      <button type="submit" class="btn btn-primary">💾 <?= $action === 'add' ? 'Add Part' : 'Update' ?></button>
      <a href="spare_parts.php" class="btn btn-outline">Cancel</a>
    </div>
  </form>
</div>
<?php endif; ?>

<!-- Parts Table -->
<div class="card">
  <div class="card-header">
    <h3 class="card-title">All Spare Parts</h3>
    <span class="chip"><?= $parts ? $parts->num_rows : 0 ?> parts</span>
  </div>
  <div class="table-wrapper">
    <table>
      <thead>
        <tr><th>#</th><th>Part Name</th><th>Part No.</th><th>Category</th><th>Price</th><th>Stock</th><th>Actions</th></tr>
      </thead>
      <tbody>
        <?php if ($parts && $parts->num_rows > 0): ?>
          <?php $i=1; while ($row = $parts->fetch_assoc()): ?>
          <tr>
            <td class="text-muted"><?= $i++ ?></td>
            <td style="font-weight:600"><?= htmlspecialchars($row['part_name']) ?></td>
            <td class="text-muted"><?= htmlspecialchars($row['part_number'] ?: '-') ?></td>
            <td><span class="chip"><?= htmlspecialchars($row['category']) ?></span></td>
            <td style="color:var(--primary); font-weight:700"><?= formatCurrency($row['unit_price']) ?></td>
            <td>
              <?php if ($row['stock_quantity'] <= 5): ?>
                <span class="badge badge-danger">Low: <?= $row['stock_quantity'] ?></span>
              <?php elseif ($row['stock_quantity'] <= 15): ?>
                <span class="badge badge-warning"><?= $row['stock_quantity'] ?></span>
              <?php else: ?>
                <span class="badge badge-success"><?= $row['stock_quantity'] ?></span>
              <?php endif; ?>
            </td>
            <td>
              <div class="flex gap-2">
                <a href="?action=edit&id=<?= $row['id'] ?>" class="btn btn-sm btn-warning btn-icon">✏️</a>
                <button onclick="openRestockModal(<?= $row['id'] ?>, '<?= addslashes($row['part_name']) ?>')" class="btn btn-sm btn-success btn-icon" title="Restock">📦</button>
                <button onclick="confirmDelete('?action=delete&id=<?= $row['id'] ?>')" class="btn btn-sm btn-danger btn-icon">🗑️</button>
              </div>
            </td>
          </tr>
          <?php endwhile; ?>
        <?php else: ?>
          <tr><td colspan="7"><div class="empty-state"><div class="empty-icon">⚙️</div><p>No parts found</p></div></td></tr>
        <?php endif; ?>
      </tbody>
    </table>
  </div>
</div>

<!-- Restock Modal -->
<div class="modal-overlay" id="restockModal">
  <div class="modal" style="max-width:380px">
    <div class="modal-header">
      <h3 class="modal-title">📦 Restock Part</h3>
      <button class="modal-close" onclick="closeModal('restockModal')">✕</button>
    </div>
    <p id="restockPartName" style="margin-bottom:16px; color:var(--text-muted)"></p>
    <form method="POST" action="?action=restock">
      <input type="hidden" name="id" id="restockPartId">
      <div class="form-group">
        <label class="form-label">Quantity to Add</label>
        <input type="number" name="qty" class="form-control" value="10" min="1" required>
      </div>
      <div style="display:flex; gap:12px; justify-content:flex-end">
        <button type="button" class="btn btn-outline" onclick="closeModal('restockModal')">Cancel</button>
        <button type="submit" class="btn btn-success">📦 Add Stock</button>
      </div>
    </form>
  </div>
</div>

<script>
function openRestockModal(id, name) {
  document.getElementById('restockPartId').value = id;
  document.getElementById('restockPartName').textContent = name;
  openModal('restockModal');
}
</script>

<?php include '../includes/admin_footer.php'; ?>
