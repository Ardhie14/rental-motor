<?php
require_once '../../config/session.php';
redirectIfNotLoggedIn();
redirectIfNotAdmin();

require_once '../../config/database.php';
$database = new Database();
$db = $database->getConnection();

$id = $_GET['id'] ?? 0;

// Check if kendaraan has active transactions
$check_query = "SELECT COUNT(*) FROM transaksi_sewa 
                WHERE kendaraan_id = :id AND status IN ('pending', 'aktif')";
$check_stmt = $db->prepare($check_query);
$check_stmt->bindParam(':id', $id);
$check_stmt->execute();
$active_transactions = $check_stmt->fetchColumn();

if ($active_transactions > 0) {
    $_SESSION['error'] = "Tidak dapat menghapus kendaraan karena memiliki transaksi aktif!";
    header("Location: index.php");
    exit();
}

// Get file path if exists
$query = "SELECT foto_kendaraan FROM kendaraan WHERE id = :id";
$stmt = $db->prepare($query);
$stmt->bindParam(':id', $id);
$stmt->execute();
$kendaraan = $stmt->fetch(PDO::FETCH_ASSOC);

if ($kendaraan && !empty($kendaraan['foto_kendaraan'])) {
    $file_path = "../../uploads/kendaraan/" . $kendaraan['foto_kendaraan'];
    if (file_exists($file_path)) {
        unlink($file_path);
    }
}

// Delete from database
$delete_query = "DELETE FROM kendaraan WHERE id = :id";
$delete_stmt = $db->prepare($delete_query);
$delete_stmt->bindParam(':id', $id);

if ($delete_stmt->execute()) {
    $_SESSION['success'] = "Data kendaraan berhasil dihapus!";
} else {
    $_SESSION['error'] = "Gagal menghapus data kendaraan!";
}

header("Location: index.php");
exit();
?>