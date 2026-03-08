<?php
$page_title = $page_title ?? 'Dashboard';
?>
<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title><?= htmlspecialchars($page_title) ?> | BikeServe Pro Admin</title>
  <link rel="stylesheet" href="<?= APP_URL ?>/assets/css/style.css">
  <link rel="preconnect" href="https://fonts.googleapis.com">
</head>
<body>
<div class="app-layout">
  <?php include __DIR__ . '/admin_sidebar.php'; ?>

  <div class="main-content">
    <!-- Top Header -->
    <header class="top-header">
      <button class="header-btn" id="sidebarToggle" onclick="document.getElementById('sidebar').classList.toggle('open')">☰</button>
      <span class="header-title"><?= htmlspecialchars($page_title) ?></span>

      <div class="header-search">
        <span>🔍</span>
        <input type="text" placeholder="Search anything...">
      </div>

      <div class="header-actions">
        <button class="header-btn" title="Notifications" onclick="location.href='notifications.php'">
          🔔
          <?php if (($notif_count ?? 0) > 0): ?>
            <span class="notif-badge"><?= $notif_count ?></span>
          <?php endif; ?>
        </button>
        <button class="header-btn" title="Profile" onclick="location.href='profile.php'">👤</button>
      </div>
    </header>

    <div class="page-content">
    <!-- Toast container -->
    <div class="toast-container" id="toastContainer"></div>

    <?php if (isset($_SESSION['flash_success'])): ?>
      <div class="alert alert-success">✅ <?= $_SESSION['flash_success']; unset($_SESSION['flash_success']); ?></div>
    <?php endif; ?>
    <?php if (isset($_SESSION['flash_error'])): ?>
      <div class="alert alert-danger">❌ <?= $_SESSION['flash_error']; unset($_SESSION['flash_error']); ?></div>
    <?php endif; ?>
