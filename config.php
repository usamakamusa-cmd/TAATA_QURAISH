<?php
/**
 * Taata Quraish Shopping Center
 * Database Configuration and Session Management
 */

// Database Configuration
define('DB_HOST', 'localhost');
define('DB_USER', 'root');
define('DB_PASS', '');
define('DB_NAME', 'taata_quraish');
define('APP_NAME', 'Taata Quraish Shopping Center');

if (!isset($_SERVER['HTTP_HOST'])) {
    define('APP_URL', 'http://localhost/taata-quraish');
} else {
    $protocol = (!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off') ? 'https' : 'http';
    $basePath = rtrim(dirname($_SERVER['PHP_SELF']), '/\\');
    if ($basePath === '/' || $basePath === '.') {
        $basePath = '';
    }
    define('APP_URL', $protocol . '://' . $_SERVER['HTTP_HOST'] . $basePath);
}

// Session Configuration
define('SESSION_TIMEOUT', 3600); // 1 hour

// Error Reporting
error_reporting(E_ALL);
ini_set('display_errors', 1);

// Database Connection
try {
    $conn = new mysqli(DB_HOST, DB_USER, DB_PASS, DB_NAME);
    
    if ($conn->connect_error) {
        die("Connection failed: " . $conn->connect_error);
    }
    
    // Set charset to UTF-8
    $conn->set_charset("utf8");
    
} catch (Exception $e) {
    die("Database Error: " . $e->getMessage());
}

// Session Management
session_start();

// Check Session Timeout
if (isset($_SESSION['user_id'])) {
    if (time() - $_SESSION['login_time'] > SESSION_TIMEOUT) {
        session_destroy();
        header("Location: " . APP_URL . "/login.php?timeout=1");
        exit;
    }
    $_SESSION['login_time'] = time();
}

// Helper Functions
function sanitize($input) {
    return htmlspecialchars(trim($input), ENT_QUOTES, 'UTF-8');
}

function isLoggedIn() {
    return isset($_SESSION['user_id']);
}

function isAdmin() {
    return isset($_SESSION['role']) && $_SESSION['role'] === 'admin';
}

function isManager() {
    return isset($_SESSION['role']) && ($_SESSION['role'] === 'admin' || $_SESSION['role'] === 'manager');
}

function redirectIfNotLoggedIn() {
    if (!isLoggedIn()) {
        header("Location: " . APP_URL . "/login.php");
        exit;
    }
}

function redirectIfNotAdmin() {
    if (!isAdmin()) {
        header("Location: " . APP_URL . "/dashboard.php?error=unauthorized");
        exit;
    }
}

function formatCurrency($amount) {
    return 'UGX ' . number_format($amount, 2);
}

function formatDate($date) {
    return date('d F Y', strtotime($date));
}

function getActiveFinancialYear() {
    global $conn;
    $result = $conn->query("SELECT id FROM financial_years WHERE status = 'active' LIMIT 1");
    if ($result && $result->num_rows > 0) {
        return $result->fetch_assoc()['id'];
    }
    return null;
}

function logAction($action, $details = '') {
    // Can be extended for audit trail
    error_log("[" . date('Y-m-d H:i:s') . "] " . $_SESSION['username'] . ": " . $action . " - " . $details);
}

?>