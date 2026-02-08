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

// Get transaction ID
$id = $_GET['id'] ?? 0;

// Get transaction data (only if belongs to user and completed)
$user_id = $_SESSION['user_id'];
$query = "SELECT t.*, k.merk, k.model, k.plat_nomor,
          p.nama as nama_pelanggan, p.no_telepon,
          pg.tgl_actual_kembali, pg.biaya_denda, pg.deposit_dikembalikan
          FROM transaksi_sewa t
          JOIN kendaraan k ON t.kendaraan_id = k.id
          JOIN pelanggan p ON t.pelanggan_id = p.id
          LEFT JOIN pengembalian pg ON t.id = pg.transaksi_id
          WHERE t.id = :id AND p.user_id = :user_id AND t.status = 'selesai'";

$stmt = $db->prepare($query);
$stmt->bindParam(':id', $id);
$stmt->bindParam(':user_id', $user_id);
$stmt->execute();
$transaksi = $stmt->fetch(PDO::FETCH_ASSOC);

if (!$transaksi) {
    die("Transaksi tidak ditemukan atau belum selesai!");
}

$total_transaksi = $transaksi['total_biaya'] + ($transaksi['biaya_denda'] ?? 0);
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Struk Transaksi - Rental Motor</title>
    <style>
        @media print {
            @page {
                size: 80mm auto;
                margin: 0;
            }
            body {
                font-family: 'Courier New', monospace;
                font-size: 12px;
                margin: 0;
                padding: 10px;
            }
            .no-print {
                display: none !important;
            }
        }
        body {
            font-family: 'Courier New', monospace;
            font-size: 12px;
            max-width: 300px;
            margin: 0 auto;
            padding: 15px;
        }
        .header {
            text-align: center;
            border-bottom: 2px dashed #000;
            padding-bottom: 10px;
            margin-bottom: 15px;
        }
        .header h2 {
            margin: 0;
            font-size: 16px;
        }
        .header p {
            margin: 5px 0;
        }
        .section {
            margin-bottom: 15px;
        }
        .section h3 {
            margin: 0 0 8px 0;
            font-size: 14px;
            border-bottom: 1px solid #000;
            padding-bottom: 5px;
        }
        .info-row {
            display: flex;
            justify-content: space-between;
            margin-bottom: 5px;
        }
        .total-row {
            font-weight: bold;
            border-top: 2px dashed #000;
            padding-top: 10px;
            margin-top: 10px;
        }
        .footer {
            text-align: center;
            margin-top: 20px;
            border-top: 2px dashed #000;
            padding-top: 10px;
            font-size: 10px;
        }
        .barcode {
            text-align: center;
            margin: 15px 0;
            font-family: 'Libre Barcode 128', cursive;
            font-size: 24px;
        }
    </style>
</head>
<body>
    <div class="header">
        <h2>RENTAL MOTOR</h2>
        <p>Jl. Contoh No. 123</p>
        <p>Telp: (021) 12345678</p>
    </div>
    
    <div class="section">
        <h3>STRUK TRANSAKSI</h3>
        <div class="info-row">
            <span>Kode:</span>
            <span><?= $transaksi['kode_transaksi']; ?></span>
        </div>
        <div class="info-row">
            <span>Tanggal:</span>
            <span><?= date('d/m/Y H:i', strtotime($transaksi['created_at'])); ?></span>
        </div>
    </div>
    
    <div class="section">
        <h3>PELANGGAN</h3>
        <div class="info-row">
            <span>Nama:</span>
            <span><?= $transaksi['nama_pelanggan']; ?></span>
        </div>
        <div class="info-row">
            <span>Telp:</span>
            <span><?= $transaksi['no_telepon']; ?></span>
        </div>
    </div>
    
    <div class="section">
        <h3>KENDARAAN</h3>
        <div class="info-row">
            <span>Motor:</span>
            <span><?= $transaksi['merk']; ?> <?= $transaksi['model']; ?></span>
        </div>
        <div class="info-row">
            <span>Plat:</span>
            <span><?= $transaksi['plat_nomor']; ?></span>
        </div>
    </div>
    
    <div class="section">
        <h3>DETAIL SEWA</h3>
        <div class="info-row">
            <span>Sewa:</span>
            <span><?= date('d/m/Y', strtotime($transaksi['tgl_sewa'])); ?></span>
        </div>
        <div class="info-row">
            <span>Kembali:</span>
            <span><?= date('d/m/Y', strtotime($transaksi['tgl_actual_kembali'] ?: $transaksi['tgl_rencana_kembali'])); ?></span>
        </div>
        <div class="info-row">
            <span>Durasi:</span>
            <span><?= $transaksi['total_hari']; ?> hari</span>
        </div>
    </div>
    
    <div class="section">
        <h3>RINCIAN BIAYA</h3>
        <div class="info-row">
            <span>Biaya Sewa:</span>
            <span>Rp <?= number_format($transaksi['total_biaya'], 0, ',', '.'); ?></span>
        </div>
        
        <?php if ($transaksi['deposit'] > 0): ?>
        <div class="info-row">
            <span>Deposit:</span>
            <span>Rp <?= number_format($transaksi['deposit'], 0, ',', '.'); ?></span>
        </div>
        <?php endif; ?>
        
        <?php if ($transaksi['biaya_denda'] > 0): ?>
        <div class="info-row">
            <span>Denda:</span>
            <span>Rp <?= number_format($transaksi['biaya_denda'], 0, ',', '.'); ?></span>
        </div>
        <?php endif; ?>
        
        <?php if ($transaksi['deposit_dikembalikan'] > 0): ?>
        <div class="info-row">
            <span>Deposit Kembali:</span>
            <span>Rp <?= number_format($transaksi['deposit_dikembalikan'], 0, ',', '.'); ?></span>
        </div>
        <?php endif; ?>
        
        <div class="info-row total-row">
            <span>TOTAL:</span>
            <span>Rp <?= number_format($total_transaksi, 0, ',', '.'); ?></span>
        </div>
    </div>
    
    <div class="barcode">
        *<?= $transaksi['kode_transaksi']; ?>*
    </div>
    
    <div class="footer">
        <p>Terima kasih atas kepercayaan Anda</p>
        <p>**Struk ini sah sebagai bukti transaksi**</p>
    </div>
    
    <div class="no-print text-center mt-4">
        <button onclick="window.print()" class="btn btn-primary">
            <i class="fas fa-print"></i> Cetak
        </button>
        <button onclick="window.close()" class="btn btn-secondary">
            <i class="fas fa-times"></i> Tutup
        </button>
    </div>
    
    <script>
    window.onload = function() {
        window.print();
    }
    
    window.onafterprint = function() {
        // Optionally close window after printing
        // window.close();
    }
    </script>
</body>
</html>