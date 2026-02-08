<?php
require_once '../config/database.php';
require_once '../config/session.php';

if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    $database = new Database();
    $db = $database->getConnection();
    
    // Ambil data dari form
    $nama_lengkap = $_POST['nama_lengkap'];
    $username = $_POST['username'];
    $password = $_POST['password'];
    $confirm_password = $_POST['confirm_password'];
    $email = $_POST['email'];
    $no_telepon = $_POST['no_telepon'];
    
    // Validasi
    if ($password !== $confirm_password) {
        $_SESSION['error'] = "Password dan konfirmasi password tidak cocok!";
        header("Location: register.php");
        exit();
    }
    
    // Cek username sudah ada
    $check_query = "SELECT id FROM users WHERE username = :username";
    $check_stmt = $db->prepare($check_query);
    $check_stmt->bindParam(':username', $username);
    $check_stmt->execute();
    
    if ($check_stmt->rowCount() > 0) {
        $_SESSION['error'] = "Username sudah digunakan!";
        header("Location: register.php");
        exit();
    }
    
    // Hash password
    $hashed_password = password_hash($password, PASSWORD_DEFAULT);
    
    // Mulai transaction
    $db->beginTransaction();
    
    try {
        // Insert ke table users
        $user_query = "INSERT INTO users (username, password, role, nama_lengkap) 
                      VALUES (:username, :password, 'user', :nama_lengkap)";
        $user_stmt = $db->prepare($user_query);
        $user_stmt->bindParam(':username', $username);
        $user_stmt->bindParam(':password', $hashed_password);
        $user_stmt->bindParam(':nama_lengkap', $nama_lengkap);
        $user_stmt->execute();
        
        $user_id = $db->lastInsertId();
        
        // Insert ke table pelanggan
        $pelanggan_query = "INSERT INTO pelanggan (user_id, nama, no_telepon, email, status) 
                           VALUES (:user_id, :nama, :no_telepon, :email, 'aktif')";
        $pelanggan_stmt = $db->prepare($pelanggan_query);
        $pelanggan_stmt->bindParam(':user_id', $user_id);
        $pelanggan_stmt->bindParam(':nama', $nama_lengkap);
        $pelanggan_stmt->bindParam(':no_telepon', $no_telepon);
        $pelanggan_stmt->bindParam(':email', $email);
        $pelanggan_stmt->execute();
        
        $db->commit();
        
        $_SESSION['success'] = "Registrasi berhasil! Silakan login.";
        header("Location: login.php");
        
    } catch (Exception $e) {
        $db->rollBack();
        $_SESSION['error'] = "Terjadi kesalahan: " . $e->getMessage();
        header("Location: register.php");
    }
    exit();
}
?>