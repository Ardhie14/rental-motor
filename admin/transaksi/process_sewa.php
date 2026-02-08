<?php
require_once '../../config/session.php';
redirectIfNotLoggedIn();
redirectIfNotAdmin();

require_once '../../config/database.php';
$database = new Database();
$db = $database->getConnection();

$id = $_GET['id'] ?? 0;
$action = $_GET['action'] ?? '';

if (!$id || !in_array($action, ['approve', 'cancel'])) {
    $_SESSION['error'] = "Invalid request!";
    header("Location: index.php");
    exit();
}

// Get transaction details
$query = "SELECT * FROM transaksi_sewa WHERE id = :id";
$stmt = $db->prepare($query);
$stmt->bindParam(':id', $id);
$stmt->execute();
$transaksi = $stmt->fetch(PDO::FETCH_ASSOC);

if (!$transaksi) {
    $_SESSION['error'] = "Transaksi tidak ditemukan!";
    header("Location: index.php");
    exit();
}

try {
    $db->beginTransaction();
    
    if ($action == 'approve') {
        if ($transaksi['status'] != 'pending') {
            $_SESSION['error'] = "Hanya transaksi pending yang bisa disetujui!";
            header("Location: index.php");
            exit();
        }
        
        // Update transaction status
        $update_query = "UPDATE transaksi_sewa SET status = 'aktif' WHERE id = :id";
        $update_stmt = $db->prepare($update_query);
        $update_stmt->bindParam(':id', $id);
        $update_stmt->execute();
        
        $_SESSION['success'] = "Transaksi berhasil disetujui!";
        
    } elseif ($action == 'cancel') {
        // Update transaction status
        $update_query = "UPDATE transaksi_sewa SET status = 'batal' WHERE id = :id";
        $update_stmt = $db->prepare($update_query);
        $update_stmt->bindParam(':id', $id);
        $update_stmt->execute();
        
        // Update kendaraan status back to available
        $kendaraan_query = "UPDATE kendaraan SET status = 'tersedia' WHERE id = :id";
        $kendaraan_stmt = $db->prepare($kendaraan_query);
        $kendaraan_stmt->bindParam(':id', $transaksi['kendaraan_id']);
        $kendaraan_stmt->execute();
        
        $_SESSION['success'] = "Transaksi berhasil dibatalkan!";
    }
    
    $db->commit();
    
} catch (Exception $e) {
    $db->rollBack();
    $_SESSION['error'] = "Gagal memproses transaksi: " . $e->getMessage();
}

header("Location: index.php");
exit();
?>