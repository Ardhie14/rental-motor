<?php
require_once '../config/session.php';
redirectIfNotLoggedIn();
if (isAdmin()) {
    header("Location: ../admin/dashboard.php");
    exit();
}

require_once '../config/database.php';
$database = new Database();
$db = $database->getConnection();

if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    $transaksi_id = $_POST['transaksi_id'];
    
    // Get transaction and verify ownership
    $user_id = $_SESSION['user_id'];
    $query = "SELECT t.* FROM transaksi_sewa t
              JOIN pelanggan p ON t.pelanggan_id = p.id
              WHERE t.id = :id AND p.user_id = :user_id AND t.status = 'pending'";
    
    $stmt = $db->prepare($query);
    $stmt->bindParam(':id', $transaksi_id);
    $stmt->bindParam(':user_id', $user_id);
    $stmt->execute();
    $transaksi = $stmt->fetch(PDO::FETCH_ASSOC);
    
    if (!$transaksi) {
        echo json_encode([
            'success' => false,
            'message' => 'Transaksi tidak ditemukan atau tidak dapat dibatalkan!'
        ]);
        exit();
    }
    
    try {
        $db->beginTransaction();
        
        // Update transaction status
        $update_query = "UPDATE transaksi_sewa SET status = 'batal' WHERE id = :id";
        $update_stmt = $db->prepare($update_query);
        $update_stmt->bindParam(':id', $transaksi_id);
        $update_stmt->execute();
        
        // Update vehicle status back to available
        $vehicle_query = "UPDATE kendaraan SET status = 'tersedia' WHERE id = :id";
        $vehicle_stmt = $db->prepare($vehicle_query);
        $vehicle_stmt->bindParam(':id', $transaksi['kendaraan_id']);
        $vehicle_stmt->execute();
        
        $db->commit();
        
        echo json_encode([
            'success' => true,
            'message' => 'Penyewaan berhasil dibatalkan!'
        ]);
        
    } catch (Exception $e) {
        $db->rollBack();
        echo json_encode([
            'success' => false,
            'message' => 'Gagal membatalkan penyewaan: ' . $e->getMessage()
        ]);
    }
    exit();
}

echo json_encode([
    'success' => false,
    'message' => 'Invalid request!'
]);
?>