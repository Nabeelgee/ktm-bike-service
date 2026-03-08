<?php
// ============================================
// DATABASE CONFIGURATION
// ============================================
define('DB_HOST', 'localhost');
define('DB_USER', 'root');
define('DB_PASS', '');
define('DB_NAME', 'bike_service_db');

// App Configuration
define('APP_NAME', 'BikeServe Pro');
define('APP_URL', 'http://localhost/bike-service');
define('APP_VERSION', '2.0');
define('CURRENCY', '₹');
define('GST_RATE', 18);

// Session Configuration
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

// Database Connection
function getDB() {
    static $conn = null;
    if ($conn === null) {
        $conn = new mysqli(DB_HOST, DB_USER, DB_PASS, DB_NAME);
        if ($conn->connect_error) {
            die(json_encode(['error' => 'Database connection failed: ' . $conn->connect_error]));
        }
        $conn->set_charset('utf8mb4');
    }
    return $conn;
}

// Helper Functions
function sanitize($data) {
    $db = getDB();
    return $db->real_escape_string(htmlspecialchars(strip_tags(trim($data))));
}

function isAdminLoggedIn() {
    return isset($_SESSION['admin_id']) && !empty($_SESSION['admin_id']);
}

function isCustomerLoggedIn() {
    return isset($_SESSION['customer_id']) && !empty($_SESSION['customer_id']);
}

function requireAdmin() {
    if (!isAdminLoggedIn()) {
        header('Location: ' . APP_URL . '/admin/login.php');
        exit;
    }
}

function requireCustomer() {
    if (!isCustomerLoggedIn()) {
        header('Location: ' . APP_URL . '/customer/login.php');
        exit;
    }
}

function generateBillNumber() {
    return 'BSC-' . date('Y') . '-' . str_pad(rand(1, 99999), 5, '0', STR_PAD_LEFT);
}

function formatCurrency($amount) {
    return CURRENCY . number_format($amount, 2);
}

function timeAgo($datetime) {
    $now = new DateTime();
    $ago = new DateTime($datetime);
    $diff = $now->diff($ago);
    if ($diff->d == 0) return 'Today';
    if ($diff->d == 1) return 'Yesterday';
    if ($diff->d < 7) return $diff->d . ' days ago';
    if ($diff->m < 1) return ceil($diff->d/7) . ' weeks ago';
    if ($diff->y < 1) return $diff->m . ' months ago';
    return $diff->y . ' years ago';
}

function getStatusBadge($status) {
    $badges = [
        'Pending'    => 'badge-warning',
        'Confirmed'  => 'badge-info',
        'In Progress'=> 'badge-primary',
        'Completed'  => 'badge-success',
        'Cancelled'  => 'badge-danger',
        'Paid'       => 'badge-success',
        'Partial'    => 'badge-warning',
    ];
    $class = $badges[$status] ?? 'badge-secondary';
    return "<span class='badge $class'>$status</span>";
}
?>
