<?php
require_once '../includes/config.php';
requireCustomer();

$db = getDB();
$customer_id = $_SESSION['customer_id'];
$service_id  = intval($_GET['service_id'] ?? 0);

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $sid     = intval($_POST['service_id']);
    $rating  = intval($_POST['rating']);
    $comment = sanitize($_POST['comments'] ?? '');

    // Check already reviewed
    $exists = $db->query("SELECT id FROM feedback WHERE service_id=$sid AND customer_id=$customer_id")->fetch_assoc();
    if ($exists) {
        $error = 'You have already submitted feedback for this service.';
    } else {
        $stmt = $db->prepare("INSERT INTO feedback (service_id,customer_id,rating,comments) VALUES (?,?,?,?)");
        $stmt->bind_param('iiis', $sid,$customer_id,$rating,$comment);
        $stmt->execute();
        $_SESSION['flash_success'] = 'Thank you for your feedback! ⭐';
        header('Location: dashboard.php');
        exit;
    }
}

// Get completed services for this customer (no feedback yet)
$services_to_rate = $db->query("
    SELECT s.id, s.service_type, s.service_date, b.brand, b.model
    FROM services s
    JOIN bikes b ON b.id = s.bike_id
    WHERE s.customer_id = $customer_id AND s.service_status = 'Completed'
      AND s.id NOT IN (SELECT service_id FROM feedback WHERE customer_id=$customer_id)
    ORDER BY s.service_date DESC
");

// Past feedback
$past_feedback = $db->query("
    SELECT f.*, s.service_type, s.service_date, b.brand, b.model
    FROM feedback f
    JOIN services s ON s.id = f.service_id
    JOIN bikes b ON b.id = s.bike_id
    WHERE f.customer_id = $customer_id
    ORDER BY f.created_at DESC
");
?>
<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title>Feedback | BikeServe Pro</title>
  <link rel="stylesheet" href="<?= APP_URL ?>/assets/css/style.css">
  <style>
    .star-rating { display: flex; flex-direction: row-reverse; gap: 4px; }
    .star-rating input { display: none; }
    .star-rating label { font-size: 32px; cursor: pointer; color: var(--surface3); transition: color 0.2s; }
    .star-rating input:checked ~ label,
    .star-rating label:hover,
    .star-rating label:hover ~ label { color: var(--warning); }
  </style>
</head>
<body>
<div class="app-layout">
  <?php include 'sidebar.php'; ?>
  <div class="main-content">
    <header class="top-header">
      <button class="header-btn" onclick="document.getElementById('sidebar').classList.toggle('open')">☰</button>
      <span class="header-title">Feedback</span>
    </header>
    <div class="page-content">
      <div class="page-header">
        <h1>⭐ Service Feedback</h1>
        <p style="color:var(--text-muted)">Your feedback helps us improve our service quality.</p>
      </div>

      <?php if (isset($error)): ?><div class="alert alert-danger">❌ <?= $error ?></div><?php endif; ?>

      <?php if ($services_to_rate && $services_to_rate->num_rows > 0): ?>
      <div class="card mb-3">
        <div class="card-header"><h3 class="card-title">Rate a Recent Service</h3></div>
        <form method="POST">
          <div class="form-group">
            <label class="form-label">Select Service</label>
            <select name="service_id" class="form-control" required>
              <option value="">-- Choose a service to rate --</option>
              <?php while ($s = $services_to_rate->fetch_assoc()): ?>
                <option value="<?= $s['id'] ?>" <?= $service_id == $s['id'] ? 'selected' : '' ?>>
                  <?= htmlspecialchars($s['service_type'] . ' — ' . $s['brand'] . ' ' . $s['model'] . ' — ' . date('d M Y', strtotime($s['service_date']))) ?>
                </option>
              <?php endwhile; ?>
            </select>
          </div>

          <div class="form-group">
            <label class="form-label">Your Rating *</label>
            <div class="star-rating">
              <input type="radio" name="rating" id="star5" value="5"><label for="star5">★</label>
              <input type="radio" name="rating" id="star4" value="4"><label for="star4">★</label>
              <input type="radio" name="rating" id="star3" value="3"><label for="star3">★</label>
              <input type="radio" name="rating" id="star2" value="2"><label for="star2">★</label>
              <input type="radio" name="rating" id="star1" value="1"><label for="star1">★</label>
            </div>
            <div id="ratingLabel" style="font-size:13px; color:var(--text-muted); margin-top:8px">Click a star to rate</div>
          </div>

          <div class="form-group">
            <label class="form-label">Comments (Optional)</label>
            <textarea name="comments" class="form-control" rows="3" placeholder="Share your experience — quality of work, staff behavior, turnaround time..."></textarea>
          </div>

          <button type="submit" class="btn btn-primary">⭐ Submit Feedback</button>
        </form>
      </div>
      <?php else: ?>
        <div class="card mb-3">
          <div class="empty-state"><div class="empty-icon">⭐</div><p>No pending services to rate</p></div>
        </div>
      <?php endif; ?>

      <!-- Past Feedback -->
      <?php if ($past_feedback && $past_feedback->num_rows > 0): ?>
      <div class="card">
        <div class="card-header"><h3 class="card-title">Your Past Reviews</h3></div>
        <?php while ($f = $past_feedback->fetch_assoc()): ?>
        <div style="padding:16px 0; border-bottom:1px solid var(--border-light)">
          <div class="flex-between mb-1">
            <div>
              <span style="font-weight:600"><?= htmlspecialchars($f['service_type']) ?></span>
              <span class="text-muted" style="font-size:12px; margin-left:8px">— <?= htmlspecialchars($f['brand'] . ' ' . $f['model']) ?></span>
            </div>
            <div>
              <?php for ($i = 1; $i <= 5; $i++): ?>
                <span style="color:<?= $i <= $f['rating'] ? 'var(--warning)' : 'var(--surface3)' ?>">★</span>
              <?php endfor; ?>
            </div>
          </div>
          <div style="font-size:12px; color:var(--text-muted)"><?= date('d M Y', strtotime($f['service_date'])) ?> • Reviewed <?= timeAgo($f['created_at']) ?></div>
          <?php if ($f['comments']): ?>
            <p style="font-size:14px; margin-top:8px; color:var(--text-secondary)"><?= htmlspecialchars($f['comments']) ?></p>
          <?php endif; ?>
        </div>
        <?php endwhile; ?>
      </div>
      <?php endif; ?>
    </div>
  </div>
</div>
<script>
const labels = ['','Terrible','Poor','Average','Good','Excellent'];
document.querySelectorAll('.star-rating input').forEach(input => {
  input.addEventListener('change', () => {
    document.getElementById('ratingLabel').textContent = labels[input.value] + ' (' + input.value + '/5)';
  });
});
</script>
</body>
</html>
