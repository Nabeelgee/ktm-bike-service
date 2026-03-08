<?php
require_once '../includes/config.php';
requireCustomer();

$db = getDB();
$customer_id = $_SESSION['customer_id'];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $bike_id      = intval($_POST['bike_id']);
    $service_type = sanitize($_POST['service_type']);
    $booking_date = sanitize($_POST['booking_date']);
    $pref_time    = sanitize($_POST['preferred_time'] ?? '');
    $km_reading   = intval($_POST['km_reading'] ?? 0);
    $complaint    = sanitize($_POST['customer_complaint'] ?? '');

    // Verify bike belongs to customer
    $bike_check = $db->query("SELECT id FROM bikes WHERE id=$bike_id AND customer_id=$customer_id")->fetch_assoc();
    if ($bike_check) {
        $stmt = $db->prepare("INSERT INTO service_bookings (bike_id,customer_id,service_type,booking_date,preferred_time,km_reading,customer_complaint) VALUES (?,?,?,?,?,?,?)");
        $stmt->bind_param('iisssss', $bike_id,$customer_id,$service_type,$booking_date,$pref_time,$km_reading,$complaint);
        if ($stmt->execute()) {
            // Notify admin
            $db->query("INSERT INTO notifications (user_type,user_id,title,message) VALUES ('admin',1,'New Booking','Customer booked $service_type on $booking_date')");
            $_SESSION['flash_success'] = "Service booked for " . date('d M Y', strtotime($booking_date)) . "! We'll confirm shortly.";
            header('Location: dashboard.php');
            exit;
        }
    } else {
        $error = 'Invalid bike selection.';
    }
}

$my_bikes = $db->query("SELECT * FROM bikes WHERE customer_id=$customer_id ORDER BY brand");
?>
<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title>Book Service | BikeServe Pro</title>
  <link rel="stylesheet" href="<?= APP_URL ?>/assets/css/style.css">
</head>
<body>
<div class="app-layout">
  <?php include 'sidebar.php'; ?>
  <div class="main-content">
    <header class="top-header">
      <button class="header-btn" onclick="document.getElementById('sidebar').classList.toggle('open')">☰</button>
      <span class="header-title">Book Service</span>
    </header>
    <div class="page-content">
      <div class="page-header">
        <h1>📅 Book a Service</h1>
        <p style="color:var(--text-muted); margin-top:4px">Schedule your bike's next service appointment</p>
      </div>

      <?php if (isset($error)): ?><div class="alert alert-danger">❌ <?= $error ?></div><?php endif; ?>

      <?php if (!$my_bikes || $my_bikes->num_rows === 0): ?>
        <div class="card">
          <div class="empty-state">
            <div class="empty-icon">🏍️</div>
            <p>You have no registered bikes.</p>
            <p style="font-size:13px; margin-top:8px; color:var(--text-muted)">Please visit our service centre to register your bike first.</p>
          </div>
        </div>
      <?php else: ?>

      <!-- Service Type Cards -->
      <div class="grid-3 mb-3">
        <?php
        $service_types = [
          ['First Service','🔰','Free / low-cost check-up, oil change, general inspection. Recommended at 500-1000 km.','green'],
          ['Second Service','🔧','Oil change, brake & chain check, filter cleaning. At 3,000 km.','blue'],
          ['Third Service','🛡️','Full inspection, engine tuning, battery check, comprehensive report. At 6,000 km.','orange'],
          ['General Service','⚙️','Routine maintenance service for any KM milestone.','purple'],
          ['Emergency Service','🚨','Urgent breakdown or issue that needs immediate attention.','red'],
        ];
        foreach ($service_types as [$name, $icon, $desc, $color]):
        ?>
        <div class="stat-card <?= $color ?>" style="cursor:pointer; flex-direction:column; align-items:flex-start; gap:8px" onclick="selectService('<?= $name ?>')">
          <div style="font-size:28px"><?= $icon ?></div>
          <div style="font-weight:700; font-family:var(--font-heading); font-size:16px"><?= $name ?></div>
          <div style="font-size:12px; color:var(--text-muted)"><?= $desc ?></div>
        </div>
        <?php endforeach; ?>
      </div>

      <!-- Booking Form -->
      <div class="card">
        <div class="card-header">
          <h3 class="card-title">📋 Booking Details</h3>
        </div>
        <form method="POST">
          <div class="form-row">
            <div class="form-group">
              <label class="form-label">Select Bike *</label>
              <select name="bike_id" class="form-control" required>
                <option value="">Choose your bike</option>
                <?php $my_bikes->data_seek(0); while ($b = $my_bikes->fetch_assoc()): ?>
                  <option value="<?= $b['id'] ?>"><?= htmlspecialchars($b['brand'] . ' ' . $b['model'] . ' — ' . $b['registration_number']) ?></option>
                <?php endwhile; ?>
              </select>
            </div>
            <div class="form-group">
              <label class="form-label">Service Type *</label>
              <select name="service_type" class="form-control" id="serviceTypeSelect" required>
                <option value="">Select service type</option>
                <option>First Service</option>
                <option>Second Service</option>
                <option>Third Service</option>
                <option>General Service</option>
                <option>Emergency Service</option>
              </select>
            </div>
          </div>
          <div class="form-row">
            <div class="form-group">
              <label class="form-label">Preferred Date *</label>
              <input type="date" name="booking_date" class="form-control" min="<?= date('Y-m-d', strtotime('+1 day')) ?>" required>
            </div>
            <div class="form-group">
              <label class="form-label">Preferred Time</label>
              <select name="preferred_time" class="form-control">
                <option value="09:00">9:00 AM</option>
                <option value="10:00" selected>10:00 AM</option>
                <option value="11:00">11:00 AM</option>
                <option value="12:00">12:00 PM</option>
                <option value="14:00">2:00 PM</option>
                <option value="15:00">3:00 PM</option>
                <option value="16:00">4:00 PM</option>
              </select>
            </div>
          </div>
          <div class="form-group" style="max-width:300px">
            <label class="form-label">Current KM Reading</label>
            <input type="number" name="km_reading" class="form-control" placeholder="e.g. 5200">
          </div>
          <div class="form-group">
            <label class="form-label">Issue / Complaint (Optional)</label>
            <textarea name="customer_complaint" class="form-control" rows="3" placeholder="Describe any specific issues, sounds, or problems with your bike..."></textarea>
          </div>

          <div style="background:var(--surface2); border-radius:var(--radius); padding:16px; margin-bottom:20px">
            <div style="font-weight:700; margin-bottom:8px">📝 Before you book:</div>
            <ul style="list-style:none; display:flex; flex-direction:column; gap:6px; font-size:13px; color:var(--text-muted)">
              <li>✅ We'll confirm your booking via notification within 24 hours</li>
              <li>✅ Please arrive 10 minutes before your scheduled time</li>
              <li>✅ Bring vehicle documents for record verification</li>
              <li>✅ Emergency services may incur additional charges</li>
            </ul>
          </div>

          <button type="submit" class="btn btn-primary btn-lg">📅 Confirm Booking</button>
        </form>
      </div>
      <?php endif; ?>
    </div>
  </div>
</div>
<script>
function selectService(name) {
  document.getElementById('serviceTypeSelect').value = name;
}
</script>
</body>
</html>
