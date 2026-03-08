<?php
require_once '../includes/config.php';
requireAdmin();

$page_title = 'Admin Profile';
$db = getDB();
$admin_id = $_SESSION['admin_id'];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $name  = sanitize($_POST['name'] ?? '');
    $phone = sanitize($_POST['phone'] ?? '');
    $new_pass = $_POST['new_password'] ?? '';
    $confirm  = $_POST['confirm_password'] ?? '';

    if (!empty($new_pass)) {
        if ($new_pass !== $confirm) {
            $error = 'Passwords do not match!';
        } else {
            $hashed = password_hash($new_pass, PASSWORD_DEFAULT);
            $db->query("UPDATE admin SET password='$hashed' WHERE id=$admin_id");
        }
    }
    if (!isset($error)) {
        $stmt = $db->prepare("UPDATE admin SET name=?,phone=? WHERE id=?");
        $stmt->bind_param('ssi', $name,$phone,$admin_id);
        $stmt->execute();
        $_SESSION['admin_name'] = $name;
        $_SESSION['flash_success'] = 'Profile updated!';
        header('Location: profile.php'); exit;
    }
}

$admin = $db->query("SELECT * FROM admin WHERE id=$admin_id")->fetch_assoc();
include '../includes/admin_header.php';
?>

<div class="page-header">
  <div class="page-header-left">
    <h1>👤 Admin Profile</h1>
    <div class="breadcrumb"><a href="dashboard.php">Dashboard</a> › <span>Profile</span></div>
  </div>
</div>

<div class="grid-2">
  <div class="card">
    <div class="card-header"><h3 class="card-title">Profile Information</h3></div>
    <?php if (isset($error)): ?><div class="alert alert-danger">❌ <?= $error ?></div><?php endif; ?>
    <form method="POST">
      <div class="form-group">
        <label class="form-label">Full Name</label>
        <input type="text" name="name" class="form-control" value="<?= htmlspecialchars($admin['name']) ?>" required>
      </div>
      <div class="form-group">
        <label class="form-label">Email (read-only)</label>
        <input type="email" class="form-control" value="<?= htmlspecialchars($admin['email']) ?>" disabled style="opacity:0.6">
      </div>
      <div class="form-group">
        <label class="form-label">Phone</label>
        <input type="text" name="phone" class="form-control" value="<?= htmlspecialchars($admin['phone'] ?? '') ?>">
      </div>
      <div class="form-group">
        <label class="form-label">New Password (optional)</label>
        <input type="password" name="new_password" class="form-control">
      </div>
      <div class="form-group">
        <label class="form-label">Confirm New Password</label>
        <input type="password" name="confirm_password" class="form-control">
      </div>
      <button type="submit" class="btn btn-primary">💾 Update Profile</button>
    </form>
  </div>

  <div class="card">
    <div class="card-header"><h3 class="card-title">Admin Info</h3></div>
    <div style="text-align:center; padding:24px 0">
      <div style="width:80px; height:80px; border-radius:20px; background:linear-gradient(135deg,var(--primary),var(--accent)); display:flex; align-items:center; justify-content:center; font-size:36px; font-weight:800; margin:0 auto 16px">
        <?= strtoupper(substr($admin['name'],0,1)) ?>
      </div>
      <div style="font-family:var(--font-heading); font-size:22px; font-weight:700"><?= htmlspecialchars($admin['name']) ?></div>
      <div style="color:var(--text-muted); margin-top:4px"><?= htmlspecialchars($admin['email']) ?></div>
      <span class="badge badge-success" style="margin-top:12px; display:inline-block">Administrator</span>
    </div>
    <div class="divider"></div>
    <div class="flex-between mb-2"><span class="text-muted fs-12">Account Created</span><span><?= date('d M Y', strtotime($admin['created_at'])) ?></span></div>
    <div class="flex-between"><span class="text-muted fs-12">App Version</span><span><?= APP_VERSION ?></span></div>
  </div>
</div>

<?php include '../includes/admin_footer.php'; ?>
