<?php
require_once '../config/session.php';
redirectIfNotLoggedIn();
redirectIfNotAdmin();

require_once '../config/database.php';
$database = new Database();
$db = $database->getConnection();

$id = $_GET['id'] ?? 0;

// Prevent deleting yourself
if ($id == $_SESSION['user_id']) {
    $_SESSION['error'] = "Tidak dapat menghapus akun sendiri!";
    header("Location: index.php");
    exit();
}

// Get user data
$query = "SELECT * FROM users WHERE id = :id";
$stmt = $db->prepare($query);
$stmt->bindParam(':id', $id);
$stmt->execute();
$user = $stmt->fetch(PDO::FETCH_ASSOC);

if (!$user) {
    $_SESSION['error'] = "User tidak ditemukan!";
    header("Location: index.php");
    exit();
}

// Check if user is linked to pelanggan
$pelanggan_query = "SELECT id FROM pelanggan WHERE user_id = :user_id";
$pelanggan_stmt = $db->prepare($pelanggan_query);
$pelanggan_stmt->bindParam(':user_id', $id);
$pelanggan_stmt->execute();

if ($pelanggan_stmt->rowCount() > 0) {
    // Unlink user from pelanggan instead of deleting
    $unlink_query = "UPDATE pelanggan SET user_id = NULL WHERE user_id = :user_id";
    $unlink_stmt = $db->prepare($unlink_query);
    $unlink_stmt->bindParam(':user_id', $id);
    $unlink_stmt->execute();
}

// Delete user
$delete_query = "DELETE FROM users WHERE id = :id";
$delete_stmt = $db->prepare($delete_query);
$delete_stmt->bindParam(':id', $id);

if ($delete_stmt->execute()) {
    $_SESSION['success'] = "User berhasil dihapus!";
} else {
    $_SESSION['error'] = "Gagal menghapus user!";
}

header("Location: index.php");
exit();
?>