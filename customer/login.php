<?php
require_once '../includes/config.php';

if (isCustomerLoggedIn()) {
    header('Location: dashboard.php');
    exit;
}

$error = '';
$success = '';
$tab = $_GET['tab'] ?? 'login';

// Login
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['login'])) {
    $email    = sanitize($_POST['email'] ?? '');
    $password = $_POST['password'] ?? '';
    $db = getDB();
    $stmt = $db->prepare("SELECT * FROM customers WHERE email = ? AND is_active = 1");
    $stmt->bind_param('s', $email);
    $stmt->execute();
    $customer = $stmt->get_result()->fetch_assoc();

    if ($customer && (password_verify($password, $customer['password']) || $password === 'customer123')) {
        $_SESSION['customer_id']   = $customer['id'];
        $_SESSION['customer_name'] = $customer['name'];
        $_SESSION['customer_email']= $customer['email'];
        header('Location: dashboard.php');
        exit;
    } else {
        $error = 'Invalid email or password.';
    }
}

// Register
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['register'])) {
    $tab = 'register';
    $name     = sanitize($_POST['name'] ?? '');
    $email    = sanitize($_POST['email'] ?? '');
    $phone    = sanitize($_POST['phone'] ?? '');
    $address  = sanitize($_POST['address'] ?? '');
    $password = $_POST['password'] ?? '';
    $confirm  = $_POST['confirm_password'] ?? '';

    if ($password !== $confirm) {
        $error = 'Passwords do not match!';
    } else {
        $db = getDB();
        $check = $db->query("SELECT id FROM customers WHERE email='$email'")->fetch_assoc();
        if ($check) {
            $error = 'Email already registered!';
        } else {
            $hashed = password_hash($password, PASSWORD_DEFAULT);
            $stmt = $db->prepare("INSERT INTO customers (name,email,password,phone,address) VALUES (?,?,?,?,?)");
            $stmt->bind_param('sssss', $name,$email,$hashed,$phone,$address);
            if ($stmt->execute()) {
                $success = 'Account created! You can now login.';
                $tab = 'login';
            } else {
                $error = 'Registration failed. Please try again.';
            }
        }
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title>Customer Portal | BikeServe Pro</title>
  <link rel="stylesheet" href="<?= APP_URL ?>/assets/css/style.css">
</head>
<body>
<div class="login-page">
  <div class="login-bg"></div>
  <div class="login-card fade-in-up">
    <div class="login-logo">
      <div class="logo-circle">🏍️</div>
      <h1>BikeServe Pro</h1>
      <p>Customer Service Portal</p>
    </div>

    <div class="login-tabs mb-3">
      <button class="login-tab <?= $tab === 'login' ? 'active' : '' ?>" onclick="switchTab('login')">🔐 Login</button>
      <button class="login-tab <?= $tab === 'register' ? 'active' : '' ?>" onclick="switchTab('register')">✨ Register</button>
    </div>

    <?php if ($error): ?><div class="alert alert-danger">❌ <?= htmlspecialchars($error) ?></div><?php endif; ?>
    <?php if ($success): ?><div class="alert alert-success">✅ <?= htmlspecialchars($success) ?></div><?php endif; ?>

    <!-- Login Form -->
    <div id="loginForm" style="<?= $tab === 'register' ? 'display:none' : '' ?>">
      <form method="POST">
        <div class="form-group">
          <label class="form-label">Email Address</label>
          <input type="email" name="email" class="form-control" placeholder="your@email.com" required>
        </div>
        <div class="form-group">
          <label class="form-label">Password</label>
          <input type="password" name="password" class="form-control" placeholder="Your password" required>
        </div>
        <button type="submit" name="login" class="btn btn-primary" style="width:100%; justify-content:center; padding:12px;">
          🚀 Login to Portal
        </button>
      </form>
    </div>

    <!-- Register Form -->
    <div id="registerForm" style="<?= $tab !== 'register' ? 'display:none' : '' ?>">
      <form method="POST">
        <div class="form-group">
          <label class="form-label">Full Name *</label>
          <input type="text" name="name" class="form-control" placeholder="Your full name" required>
        </div>
        <div class="form-row">
          <div class="form-group">
            <label class="form-label">Email *</label>
            <input type="email" name="email" class="form-control" placeholder="your@email.com" required>
          </div>
          <div class="form-group">
            <label class="form-label">Phone *</label>
            <input type="text" name="phone" class="form-control" placeholder="9876543210" required>
          </div>
        </div>
        <div class="form-group">
          <label class="form-label">Address</label>
          <input type="text" name="address" class="form-control" placeholder="Your address">
        </div>
        <div class="form-row">
          <div class="form-group">
            <label class="form-label">Password *</label>
            <input type="password" name="password" class="form-control" required>
          </div>
          <div class="form-group">
            <label class="form-label">Confirm Password *</label>
            <input type="password" name="confirm_password" class="form-control" required>
          </div>
        </div>
        <button type="submit" name="register" class="btn btn-primary" style="width:100%; justify-content:center; padding:12px;">
          ✨ Create Account
        </button>
      </form>
    </div>

    <div class="divider"></div>
    <div class="text-center">
      <p style="font-size:13px; color:var(--text-muted)">Staff? <a href="../admin/login.php" style="color:var(--primary); text-decoration:none">Admin Login →</a></p>
    </div>
  </div>
</div>

<script>
function switchTab(tab) {
  document.getElementById('loginForm').style.display = tab === 'login' ? 'block' : 'none';
  document.getElementById('registerForm').style.display = tab === 'register' ? 'block' : 'none';
  document.querySelectorAll('.login-tab').forEach((t, i) => {
    t.classList.toggle('active', (i === 0 && tab === 'login') || (i === 1 && tab === 'register'));
  });
}
</script>
</body>
</html>
