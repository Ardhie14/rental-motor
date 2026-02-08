<?php
require_once '../config/session.php';
redirectIfNotLoggedIn();
redirectIfNotAdmin();

// Database configuration
$host = 'localhost';
$user = 'root';
$pass = '';
$dbname = 'rental_motor';

// Create backup folder if not exists
$backup_dir = '../../backups/';
if (!is_dir($backup_dir)) {
    mkdir($backup_dir, 0777, true);
}

// Generate backup filename
$date = date('Y-m-d_H-i-s');
$filename = "backup_rental_motor_{$date}.sql";
$filepath = $backup_dir . $filename;

try {
    // Create backup using mysqldump command
    $command = "mysqldump --user={$user} --password={$pass} --host={$host} {$dbname} > {$filepath}";
    system($command, $output);
    
    if ($output === 0 && file_exists($filepath) && filesize($filepath) > 0) {
        $_SESSION['success'] = "Backup database berhasil! File: " . $filename;
    } else {
        $_SESSION['error'] = "Gagal membuat backup database!";
    }
    
} catch (Exception $e) {
    $_SESSION['error'] = "Error: " . $e->getMessage();
}

header("Location: pengaturan/index.php");
exit();
?>