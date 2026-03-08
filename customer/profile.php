<?php
require_once '../includes/config.php';
requireCustomer();

$db = getDB();
$customer_id = $_SESSION['customer_id'];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $name    = sanitize($_POST['name'] ?? '');
    $phone   = sanitize($_POST['phone'] ?? '');
    $address = sanitize($_POST['address'] ?? '');
    $city    = sanitize($_POST['city'] ?? '');
    $new_pass = $_POST['new_password'] ?? '';
    $confirm  = $_POST['confirm_password'] ?? '';

    if (!empty($new_pass)) {
        if ($new_pass !== $confirm) {
            $error = 'Passwords do not match!';
        } else {
            $hashed = password_hash($new_pass, PASSWORD_DEFAULT);
            $db->query("UPDATE customers SET password='$hashed' WHERE id=$customer_id");
        }
    }

    if (!isset($error)) {
        $stmt = $db->prepare("UPDATE customers SET name=?,phone=?,address=?,city=? WHERE id=?");
        $stmt->bind_param('ssssi', $name,$phone,$address,$city,$customer_id);
        $stmt->execute();
        $_SESSION['customer_name'] = $name;
        $_SESSION['flash_success'] = 'Profile updated successfully!';
        header('Location: profile.php'); exit;
    }
}

$customer = $db->query("SELECT * FROM customers WHERE id=$customer_id")->fetch_assoc();
?>
<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title>My Profile | BikeServe Pro</title>
  <link rel="stylesheet" href="<?= APP_URL ?>/assets/css/style.css">
</head>
<body>
<div class="app-layout">
  <?php include 'sidebar.php'; ?>
  <div class="main-content">
    <header class="top-header">
      <button class="header-btn" onclick="document.getElementById('sidebar').classList.toggle('open')">☰</button>
      <span class="header-title">My Profile</span>
    </header>
    <div class="page-content">
      <div class="page-header"><h1>👤 My Profile</h1></div>

      <?php if (isset($_SESSION['flash_success'])): ?>
        <div class="alert alert-success">✅ <?= $_SESSION['flash_success']; unset($_SESSION['flash_success']); ?></div>
      <?php endif; ?>
      <?php if (isset($error)): ?><div class="alert alert-danger">❌ <?= $error ?></div><?php endif; ?>

      <div class="grid-2">
        <div class="card">
          <div class="card-header"><h3 class="card-title">Account Information</h3></div>
          <form method="POST">
            <div class="form-group">
              <label class="form-label">Full Name</label>
              <input type="text" name="name" class="form-control" value="<?= htmlspecialchars($customer['name']) ?>" required>
            </div>
            <div class="form-group">
              <label class="form-label">Email Address</label>
              <input type="email" class="form-control" value="<?= htmlspecialchars($customer['email']) ?>" disabled style="opacity:0.6">
              <div style="font-size:11px; color:var(--text-muted); margin-top:4px">Email cannot be changed. Contact admin.</div>
            </div>
            <div class="form-group">
              <label class="form-label">Phone Number</label>
              <input type="text" name="phone" class="form-control" value="<?= htmlspecialchars($customer['phone']) ?>">
            </div>
            <div class="form-group">
              <label class="form-label">City</label>
              <input type="text" name="city" class="form-control" value="<?= htmlspecialchars($customer['city'] ?? '') ?>">
            </div>
            <div class="form-group">
              <label class="form-label">Address</label>
              <textarea name="address" class="form-control" rows="2"><?= htmlspecialchars($customer['address'] ?? '') ?></textarea>
            </div>
            <button type="submit" class="btn btn-primary">💾 Save Changes</button>
          </form>
        </div>

        <div class="card">
          <div class="card-header"><h3 class="card-title">Change Password</h3></div>
          <form method="POST">
            <input type="hidden" name="name" value="<?= htmlspecialchars($customer['name']) ?>">
            <input type="hidden" name="phone" value="<?= htmlspecialchars($customer['phone']) ?>">
            <input type="hidden" name="address" value="<?= htmlspecialchars($customer['address'] ?? '') ?>">
            <input type="hidden" name="city" value="<?= htmlspecialchars($customer['city'] ?? '') ?>">
            <div class="form-group">
              <label class="form-label">New Password</label>
              <input type="password" name="new_password" class="form-control" placeholder="Leave blank to keep current">
            </div>
            <div class="form-group">
              <label class="form-label">Confirm New Password</label>
              <input type="password" name="confirm_password" class="form-control">
            </div>
            <button type="submit" class="btn btn-warning">🔒 Update Password</button>
          </form>

          <div class="divider"></div>
          <div style="background:var(--surface2); border-radius:var(--radius); padding:16px">
            <div style="font-size:13px; color:var(--text-muted); margin-bottom:8px">ACCOUNT STATS</div>
            <div class="flex-between mb-2"><span class="text-muted fs-12">Member Since</span><span style="font-weight:600"><?= date('d M Y', strtotime($customer['created_at'])) ?></span></div>
            <div class="flex-between mb-2"><span class="text-muted fs-12">Account Status</span><span class="badge badge-success">Active</span></div>
          </div>
        </div>
      </div>
    </div>
  </div>
</div>
</body>
</html>
