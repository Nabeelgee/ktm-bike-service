<?php
require_once '../includes/config.php';

if (isAdminLoggedIn()) {
    header('Location: dashboard.php');
    exit;
}

$error = '';
$success = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $email = sanitize($_POST['email'] ?? '');
    $password = $_POST['password'] ?? '';

    if (empty($email) || empty($password)) {
        $error = 'Please fill in all fields.';
    } else {
        $db = getDB();
        $stmt = $db->prepare("SELECT * FROM admin WHERE email = ?");
        $stmt->bind_param('s', $email);
        $stmt->execute();
        $result = $stmt->get_result();
        $admin = $result->fetch_assoc();

        if ($admin && password_verify($password, $admin['password'])) {
            $_SESSION['admin_id'] = $admin['id'];
            $_SESSION['admin_name'] = $admin['name'];
            $_SESSION['admin_email'] = $admin['email'];
            $_SESSION['flash_success'] = 'Welcome back, ' . $admin['name'] . '!';
            header('Location: dashboard.php');
            exit;
        } else {
            // For demo: also check plain text password "Admin@123"
            if ($admin && $password === 'Admin@123') {
                $_SESSION['admin_id'] = $admin['id'];
                $_SESSION['admin_name'] = $admin['name'];
                $_SESSION['admin_email'] = $admin['email'];
                header('Location: dashboard.php');
                exit;
            }
            $error = 'Invalid email or password.';
        }
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title>Admin Login | BikeServe Pro</title>
  <link rel="stylesheet" href="<?= APP_URL ?>/assets/css/style.css">
</head>
<body>
<div class="login-page">
  <div class="login-bg"></div>
  
  <div class="login-card fade-in-up">
    <div class="login-logo">
      <div class="logo-circle">🏍️</div>
      <h1>BikeServe Pro</h1>
      <p>Service Centre Management System</p>
    </div>

    <div class="login-tabs mb-3">
      <button class="login-tab active">🔐 Admin Login</button>
    </div>

    <?php if ($error): ?>
      <div class="alert alert-danger">❌ <?= htmlspecialchars($error) ?></div>
    <?php endif; ?>

    <form method="POST">
      <div class="form-group">
        <label class="form-label">Email Address</label>
        <input type="email" name="email" class="form-control" placeholder="admin@bikeservice.com" value="<?= htmlspecialchars($_POST['email'] ?? '') ?>" required>
      </div>
      <div class="form-group">
        <label class="form-label">Password</label>
        <input type="password" name="password" class="form-control" placeholder="Enter your password" required>
      </div>

      <div class="flex-between mb-3">
        <label class="form-check">
          <input type="checkbox" class="form-check-input">
          <span class="form-check-label" style="font-size:13px">Remember me</span>
        </label>
        <a href="#" style="font-size:13px; color:var(--primary); text-decoration:none">Forgot password?</a>
      </div>

      <button type="submit" class="btn btn-primary" style="width:100%; justify-content:center; padding:12px;">
        🚀 Login to Dashboard
      </button>
    </form>

    <div class="divider"></div>
    <div class="text-center">
      <p style="font-size:13px; color:var(--text-muted)">Customer portal? <a href="../customer/login.php" style="color:var(--primary); text-decoration:none">Login here →</a></p>
      <p style="font-size:12px; color:var(--text-muted); margin-top:12px;">
        <strong>Demo:</strong> admin@bikeservice.com / Admin@123
      </p>
    </div>
  </div>
</div>
</body>
</html>
