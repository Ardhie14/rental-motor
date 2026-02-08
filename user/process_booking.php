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

// Check if user has uploaded KTP
$user_id = $_SESSION['user_id'];
$check_ktp = "SELECT foto_ktp FROM pelanggan WHERE user_id = :user_id";
$check_stmt = $db->prepare($check_ktp);
$check_stmt->bindParam(':user_id', $user_id);
$check_stmt->execute();
$user_ktp = $check_stmt->fetchColumn();

if (empty($user_ktp)) {
    $_SESSION['error'] = "Anda perlu mengupload foto KTP terlebih dahulu sebelum menyewa!";
    header("Location: profile.php");
    exit();
}

if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    $kendaraan_id = $_POST['kendaraan_id'];
    $tgl_sewa = $_POST['tgl_sewa'];
    $tgl_rencana_kembali = $_POST['tgl_rencana_kembali'];
    $total_hari = $_POST['total_hari'];
    $total_biaya = $_POST['total_biaya'];
    $deposit = $_POST['deposit'] ?? 0;
    $catatan = $_POST['catatan'] ?? null;
    
    // Get pelanggan ID
    $pelanggan_query = "SELECT id FROM pelanggan WHERE user_id = :user_id";
    $pelanggan_stmt = $db->prepare($pelanggan_query);
    $pelanggan_stmt->bindParam(':user_id', $user_id);
    $pelanggan_stmt->execute();
    $pelanggan_id = $pelanggan_stmt->fetchColumn();
    
    // Check if vehicle is still available
    $vehicle_query = "SELECT status FROM kendaraan WHERE id = :id";
    $vehicle_stmt = $db->prepare($vehicle_query);
    $vehicle_stmt->bindParam(':id', $kendaraan_id);
    $vehicle_stmt->execute();
    $vehicle_status = $vehicle_stmt->fetchColumn();
    
    if ($vehicle_status != 'tersedia') {
        $_SESSION['error'] = "Maaf, kendaraan sudah tidak tersedia!";
        header("Location: kendaraan.php");
        exit();
    }
    
    // Generate transaction code
    $kode_transaksi = 'USR-' . date('Ymd') . '-' . str_pad(rand(1, 9999), 4, '0', STR_PAD_LEFT);
    
    try {
        $db->beginTransaction();
        
        // Insert transaction
        $insert_query = "INSERT INTO transaksi_sewa 
                        (kode_transaksi, pelanggan_id, kendaraan_id, tgl_sewa, 
                         tgl_rencana_kembali, total_hari, total_biaya, deposit, 
                         status, catatan) 
                        VALUES (:kode, :pelanggan_id, :kendaraan_id, :tgl_sewa, 
                                :tgl_rencana_kembali, :total_hari, :total_biaya, 
                                :deposit, 'pending', :catatan)";
        
        $insert_stmt = $db->prepare($insert_query);
        $insert_stmt->bindParam(':kode', $kode_transaksi);
        $insert_stmt->bindParam(':pelanggan_id', $pelanggan_id);
        $insert_stmt->bindParam(':kendaraan_id', $kendaraan_id);
        $insert_stmt->bindParam(':tgl_sewa', $tgl_sewa);
        $insert_stmt->bindParam(':tgl_rencana_kembali', $tgl_rencana_kembali);
        $insert_stmt->bindParam(':total_hari', $total_hari);
        $insert_stmt->bindParam(':total_biaya', $total_biaya);
        $insert_stmt->bindParam(':deposit', $deposit);
        $insert_stmt->bindParam(':catatan', $catatan);
        
        if ($insert_stmt->execute()) {
            // Update vehicle status
            $update_vehicle = "UPDATE kendaraan SET status = 'disewa' WHERE id = :id";
            $update_stmt = $db->prepare($update_vehicle);
            $update_stmt->bindParam(':id', $kendaraan_id);
            $update_stmt->execute();
            
            $db->commit();
            
            $_SESSION['success'] = "Penyewaan berhasil diajukan! Kode: " . $kode_transaksi . 
                                  "<br>Silakan tunggu persetujuan dari admin.";
            header("Location: riwayat.php");
            exit();
        }
        
    } catch (Exception $e) {
        $db->rollBack();
        $_SESSION['error'] = "Gagal mengajukan penyewaan: " . $e->getMessage();
        header("Location: kendaraan.php");
        exit();
    }
}

header("Location: kendaraan.php");
exit();
?>