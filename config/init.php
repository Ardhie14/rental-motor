<?php
// Error reporting
error_reporting(E_ALL);
ini_set('display_errors', 1);

// Start session if not already started
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

// Include all config files
require_once 'constants.php';
require_once 'database.php';
require_once 'session.php';

// Auto-load classes
spl_autoload_register(function ($class_name) {
    $directories = [
        '../includes/',
        '../classes/',
        '../models/',
        '../controllers/'
    ];
    
    foreach ($directories as $directory) {
        $file = $directory . $class_name . '.php';
        if (file_exists($file)) {
            require_once $file;
            return;
        }
    }
});

// Check if installation is needed
function checkInstallation() {
    $database = new Database();
    try {
        $conn = $database->getConnection();
        // Check if users table exists
        $stmt = $conn->query("SHOW TABLES LIKE 'users'");
        if ($stmt->rowCount() == 0) {
            // Redirect to install page if tables don't exist
            if (basename($_SERVER['PHP_SELF']) != 'install.php') {
                header("Location: install.php");
                exit();
            }
        }
    } catch (Exception $e) {
        // Database connection failed
        if (basename($_SERVER['PHP_SELF']) != 'install.php') {
            $_SESSION['error'] = "Database connection failed: " . $e->getMessage();
            header("Location: install.php");
            exit();
        }
    }
}

// Initialize CSRF protection
generateCSRF();
?>