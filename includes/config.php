<?php
// =============================================
// includes/config.php
// Database Configuration
// =============================================

define('DB_HOST', 'localhost');
define('DB_USER', 'root');         // ប្តូរតាម server របស់អ្នក
define('DB_PASS', '');             // ប្តូរ password
define('DB_NAME', 'restaurant_db');
define('DB_CHARSET', 'utf8mb4');

// Database Connection using mysqli
function getConnection() {
    $conn = new mysqli(DB_HOST, DB_USER, DB_PASS, DB_NAME);
    
    if ($conn->connect_error) {
        die("Connection failed: " . $conn->connect_error);
    }
    
    $conn->set_charset(DB_CHARSET);
    return $conn;
}

// Start session if not started
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

// Base URL
define('BASE_URL', 'http://localhost/restaurant_system/');
?>
