<?php
session_start();

// Set default timezone to Indonesia
date_default_timezone_set('Asia/Jakarta');

// Security headers
header('X-Frame-Options: DENY');
header('X-XSS-Protection: 1; mode=block');
header('X-Content-Type-Options: nosniff');

// Function to check if user is logged in
function isLoggedIn() {
    return isset($_SESSION['user_id']) && !empty($_SESSION['user_id']);
}

// Function to check if user is admin
function isAdmin() {
    return isset($_SESSION['role']) && $_SESSION['role'] == 'admin';
}

// Function to check if user is regular user
function isUser() {
    return isset($_SESSION['role']) && $_SESSION['role'] == 'user';
}

// Function to redirect if not logged in
function redirectIfNotLoggedIn() {
    if (!isLoggedIn()) {
        $_SESSION['error'] = "Silakan login terlebih dahulu!";
        header("Location: ../auth/login.php");
        exit();
    }
}

// Function to redirect if not admin
function redirectIfNotAdmin() {
    if (!isAdmin()) {
        $_SESSION['error'] = "Akses ditolak! Halaman ini hanya untuk admin.";
        header("Location: ../user/dashboard.php");
        exit();
    }
}

// Function to redirect if not user
function redirectIfNotUser() {
    if (!isUser()) {
        $_SESSION['error'] = "Akses ditolak! Halaman ini hanya untuk user.";
        header("Location: ../admin/dashboard.php");
        exit();
    }
}

// Function to set flash message
function setFlash($type, $message) {
    $_SESSION['flash'] = [
        'type' => $type,
        'message' => $message
    ];
}

// Function to get and clear flash message
function getFlash() {
    if (isset($_SESSION['flash'])) {
        $flash = $_SESSION['flash'];
        unset($_SESSION['flash']);
        return $flash;
    }
    return null;
}

// Function to sanitize input
function sanitize($data) {
    $data = trim($data);
    $data = stripslashes($data);
    $data = htmlspecialchars($data);
    return $data;
}

// Function to validate email
function validateEmail($email) {
    return filter_var($email, FILTER_VALIDATE_EMAIL);
}

// Function to validate phone number (Indonesian format)
function validatePhone($phone) {
    return preg_match('/^[0-9]{10,13}$/', $phone);
}

// Function to validate KTP (16 digits)
function validateKTP($ktp) {
    return preg_match('/^[0-9]{16}$/', $ktp);
}

// Function to check CSRF token
function checkCSRF() {
    if (!isset($_POST['csrf_token']) || $_POST['csrf_token'] !== $_SESSION['csrf_token']) {
        die("Invalid CSRF token!");
    }
}

// Generate CSRF token
function generateCSRF() {
    if (empty($_SESSION['csrf_token'])) {
        $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
    }
    return $_SESSION['csrf_token'];
}

// Function to log activity
function logActivity($action, $description = '') {
    require_once 'database.php';
    $database = new Database();
    $db = $database->getConnection();
    
    $query = "INSERT INTO log_aktivitas (user_id, aksi, deskripsi, ip_address, user_agent) 
              VALUES (:user_id, :aksi, :deskripsi, :ip_address, :user_agent)";
    
    $stmt = $db->prepare($query);
    $stmt->bindParam(':user_id', $_SESSION['user_id'] ?? null);
    $stmt->bindParam(':aksi', $action);
    $stmt->bindParam(':deskripsi', $description);
    $stmt->bindParam(':ip_address', $_SERVER['REMOTE_ADDR']);
    $stmt->bindParam(':user_agent', $_SERVER['HTTP_USER_AGENT']);
    
    try {
        $stmt->execute();
    } catch (Exception $e) {
        // Silent fail for logging errors
    }
}

// Function to get user info
function getUserInfo() {
    if (isLoggedIn()) {
        return [
            'id' => $_SESSION['user_id'],
            'username' => $_SESSION['username'],
            'role' => $_SESSION['role'],
            'nama' => $_SESSION['nama'] ?? ''
        ];
    }
    return null;
}
?>