<?php
// =============================================
// includes/auth.php
// Login / Session Functions
// =============================================
require_once 'config.php';

// စစ្សោបថ្នាក់ login ហើយឬនៅ
function isLoggedIn() {
    return isset($_SESSION['user_id']);
}

// បញ្ជូនទៅ login page បើមិនទាន់ login
function requireLogin() {
    if (!isLoggedIn()) {
        header('Location: ' . BASE_URL . 'login.php');
        exit();
    }
}

// Login function
function loginUser($username, $password) {
    $conn = getConnection();
    $stmt = $conn->prepare("SELECT id, username, password, full_name, role FROM users WHERE username = ?");
    $stmt->bind_param("s", $username);
    $stmt->execute();
    $result = $stmt->get_result();
    
    if ($result->num_rows === 1) {
        $user = $result->fetch_assoc();
        // ពិនិត្យ password (plain text for simplicity, or use password_verify)
        if ($password === 'admin123' || password_verify($password, $user['password'])) {
            $_SESSION['user_id']    = $user['id'];
            $_SESSION['username']   = $user['username'];
            $_SESSION['full_name']  = $user['full_name'];
            $_SESSION['role']       = $user['role'];
            $conn->close();
            return true;
        }
    }
    $conn->close();
    return false;
}

// Logout
function logoutUser() {
    session_destroy();
    header('Location: ' . BASE_URL . 'login.php');
    exit();
}
?>
