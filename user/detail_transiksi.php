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

// Get transaction data (only if belongs to user)
$user_id = $_SESSION['user_id'];
$query = "SELECT t.*, k.merk, k.model, k.plat_nomor, k.warna, k.foto_kendaraan,
          p.nama as nama_pelanggan, p.no_telepon, p.email,
          pg.tgl_actual_kembali, pg.keterlambatan_hari, pg.biaya_denda,
          pg.alasan_denda, pg.kondisi_kendaraan, pg.deposit_dikembalikan
          FROM transaksi_sewa t
          JOIN kendaraan k ON t.kendaraan_id = k.id
          JOIN pelanggan p ON t.pelanggan_id = p.id
          LEFT JOIN pengembalian pg ON t.id = pg.transaksi_id
          WHERE t.id = :id AND p.user_id = :user_id";

$stmt = $db->prepare($query);
$stmt->bindParam(':id', $id);
$stmt->bindParam(':user_id', $user_id);
$stmt->execute();
$transaksi = $stmt->fetch(PDO::FETCH_ASSOC);

if (!$transaksi) {
    $_SESSION['error'] = "Transaksi tidak ditemukan!";
    header("Location: riwayat.php");
    exit();
}

// Calculate totals
$total_transaksi = $transaksi['total_biaya'] + ($transaksi['biaya_denda'] ?? 0);
$kembalian_deposit = $transaksi['deposit'] - ($transaksi['biaya_denda'] ?? 0);
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Detail Transaksi - Rental Motor</title>
    <link rel="stylesheet" href="../assets/css/style.css">
    <style>
        .detail-header {
            background: linear-gradient(135deg, #4caf50 0%, #2e7d32 100%);
            color: white;
            padding: 30px;
            border-radius: 15px;
            margin-bottom: 30px;
        }
        .detail-grid {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(300px, 1fr));
            gap: 20px;
            margin-bottom: 30px;
        }
        .detail-card {
            background: white;
            padding: 25px;
            border-radius: 10px;
            box-shadow: 0 3px 10px rgba(0,0,0,0.1);
        }
        .detail-card h4 {
            color: #4caf50;
            margin-bottom: 20px;
            padding-bottom: 10px;
            border-bottom: 2px solid #eee;
        }
        .info-row {
            display: flex;
            justify-content: space-between;
            margin-bottom: 12px;
            padding-bottom: 12px;
            border-bottom: 1px solid #f5f5f5;
        }
        .info-label {
            color: #666;
        }
        .info-value {
            font-weight: 500;
            text-align: right;
        }
        .payment-summary {
            background: #e8f5e9;
            padding: 25px;
            border-radius: 10px;
            margin-bottom: 30px;
            border-left: 4px solid #4caf50;
        }
        .summary-item {
            display: flex;
            justify-content: space-between;
            margin-bottom: 15px;
            padding-bottom: 15px;
            border-bottom: 1px solid #c8e6c9;
        }
        .summary-total {
            font-size: 1.3em;
            font-weight: bold;
            color: #2e7d32;
        }
        .vehicle-image {
            width: 100%;
            height: 200px;
            object-fit: cover;
            border-radius: 5px;
            margin-bottom: 15px;
        }
        .status-badge-large {
            padding: 8px 15px;
            border-radius: 5px;
            font-size: 1em;
            font-weight: bold;
        }
        .action-buttons {
            text-align: center;
            margin-top: 30px;
            padding-top: 20px;
            border-top: 2px solid #eee;
        }
        .timeline {
            position: relative;
            padding: 20px 0;
        }
        .timeline-item {
            position: relative;
            padding-left: 30px;
            margin-bottom: 20px;
        }
        .timeline-item:before {
            content: '';
            position: absolute;
            left: 0;
            top: 5px;
            width: 15px;
            height: 15px;
            border-radius: 50%;
            background: #4caf50;
        }
        .timeline-item:after {
            content: '';
            position: absolute;
            left: 7px;
            top: 20px;
            width: 1px;
            height: calc(100% + 5px);
            background: #ddd;
        }
        .timeline-item:last-child:after {
            display: none;
        }
        .timeline-date {
            font-weight: bold;
            color: #4caf50;
        }
    </style>
</head>
<body>
    <?php include '../includes/header.php'; ?>
    
    <div class="user-container">
        <!-- Header -->
        <div class="detail-header">
            <h2><i class="fas fa-receipt"></i> Detail Transaksi</h2>
            <p>Kode: <?= $transaksi['kode_transaksi']; ?></p>
        </div>
        
        <!-- Back Button -->
        <div class="mb-4">
            <a href="riwayat.php" class="btn btn-secondary">
                <i class="fas fa-arrow-left"></i> Kembali ke Riwayat
            </a>
            <button onclick="window.print()" class="btn btn-info">
                <i class="fas fa-print"></i> Cetak
            </button>
        </div>
        
        <!-- Transaction Details Grid -->
        <div class="detail-grid">
            <!-- Customer Information -->
            <div class="detail-card">
                <h4><i class="fas fa-user"></i> Informasi Anda</h4>
                <div class="info-row">
                    <span class="info-label">Nama:</span>
                    <span class="info-value"><?= $transaksi['nama_pelanggan']; ?></span>
                </div>
                <div class="info-row">
                    <span class="info-label">No. Telepon:</span>
                    <span class="info-value"><?= $transaksi['no_telepon']; ?></span>
                </div>
                <div class="info-row">
                    <span class="info-label">Email:</span>
                    <span class="info-value"><?= $transaksi['email'] ?? '-'; ?></span>
                </div>
            </div>
            
            <!-- Vehicle Information -->
            <div class="detail-card">
                <h4><i class="fas fa-motorcycle"></i> Informasi Kendaraan</h4>
                <?php if (!empty($transaksi['foto_kendaraan'])): ?>
                    <img src="../uploads/kendaraan/<?= $transaksi['foto_kendaraan']; ?>" 
                         class="vehicle-image">
                <?php endif; ?>
                <div class="info-row">
                    <span class="info-label">Kendaraan:</span>
                    <span class="info-value"><?= $transaksi['merk']; ?> <?= $transaksi['model']; ?></span>
                </div>
                <div class="info-row">
                    <span class="info-label">Plat Nomor:</span>
                    <span class="info-value"><?= $transaksi['plat_nomor']; ?></span>
                </div>
                <div class="info-row">
                    <span class="info-label">Warna:</span>
                    <span class="info-value"><?= $transaksi['warna']; ?></span>
                </div>
            </div>
            
            <!-- Transaction Information -->
            <div class="detail-card">
                <h4><i class="fas fa-calendar-alt"></i> Informasi Penyewaan</h4>
                <div class="info-row">
                    <span class="info-label">Status:</span>
                    <span class="info-value">
                        <?php 
                        $status_class = [
                            'pending' => 'badge-warning',
                            'aktif' => 'badge-success',
                            'selesai' => 'badge-info',
                            'batal' => 'badge-danger'
                        ];
                        ?>
                        <span class="badge <?= $status_class[$transaksi['status']]; ?> status-badge-large">
                            <?= strtoupper($transaksi['status']); ?>
                        </span>
                    </span>
                </div>
                <div class="info-row">
                    <span class="info-label">Tanggal Sewa:</span>
                    <span class="info-value"><?= date('d/m/Y', strtotime($transaksi['tgl_sewa'])); ?></span>
                </div>
                <div class="info-row">
                    <span class="info-label">Rencana Kembali:</span>
                    <span class="info-value"><?= date('d/m/Y', strtotime($transaksi['tgl_rencana_kembali'])); ?></span>
                </div>
                <div class="info-row">
                    <span class="info-label">Durasi:</span>
                    <span class="info-value"><?= $transaksi['total_hari']; ?> hari</span>
                </div>
                <?php if ($transaksi['tgl_actual_kembali']): ?>
                <div class="info-row">
                    <span class="info-label">Kembali Aktual:</span>
                    <span class="info-value"><?= date('d/m/Y', strtotime($transaksi['tgl_actual_kembali'])); ?></span>
                </div>
                <?php endif; ?>
            </div>
        </div>
        
        <!-- Payment Summary -->
        <div class="payment-summary">
            <h4><i class="fas fa-money-bill-wave"></i> Ringkasan Pembayaran</h4>
            
            <div class="summary-item">
                <span>Biaya Sewa (<?= $transaksi['total_hari']; ?> hari):</span>
                <span>Rp <?= number_format($transaksi['total_biaya'], 0, ',', '.'); ?></span>
            </div>
            
            <?php if ($transaksi['deposit'] > 0): ?>
            <div class="summary-item">
                <span>Deposit:</span>
                <span>Rp <?= number_format($transaksi['deposit'], 0, ',', '.'); ?></span>
            </div>
            <?php endif; ?>
            
            <?php if ($transaksi['biaya_denda'] > 0): ?>
            <div class="summary-item">
                <span>Biaya Denda:</span>
                <span class="text-danger">Rp <?= number_format($transaksi['biaya_denda'], 0, ',', '.'); ?></span>
            </div>
            <?php endif; ?>
            
            <?php if ($transaksi['keterlambatan_hari'] > 0): ?>
            <div class="summary-item">
                <span>Keterlambatan:</span>
                <span class="text-danger"><?= $transaksi['keterlambatan_hari']; ?> hari</span>
            </div>
            <?php endif; ?>
            
            <?php if ($transaksi['deposit_dikembalikan'] > 0): ?>
            <div class="summary-item">
                <span>Deposit Dikembalikan:</span>
                <span class="text-success">Rp <?= number_format($transaksi['deposit_dikembalikan'], 0, ',', '.'); ?></span>
            </div>
            <?php endif; ?>
            
            <div class="summary-item summary-total">
                <span>TOTAL:</span>
                <span>Rp <?= number_format($total_transaksi, 0, ',', '.'); ?></span>
            </div>
        </div>
        
        <!-- Timeline -->
        <div class="detail-card">
            <h4><i class="fas fa-history"></i> Timeline Transaksi</h4>
            <div class="timeline">
                <div class="timeline-item">
                    <div class="timeline-date">
                        <?= date('d/m/Y H:i', strtotime($transaksi['created_at'])); ?>
                    </div>
                    <p>Transaksi diajukan dengan kode <?= $transaksi['kode_transaksi']; ?></p>
                </div>
                
                <?php if ($transaksi['status'] != 'pending'): ?>
                <div class="timeline-item">
                    <div class="timeline-date">
                        <?= date('d/m/Y', strtotime($transaksi['tgl_sewa'])); ?> 09:00
                    </div>
                    <p>Transaksi disetujui oleh admin. Motor dapat diambil.</p>
                </div>
                <?php endif; ?>
                
                <?php if ($transaksi['status'] == 'selesai'): ?>
                <div class="timeline-item">
                    <div class="timeline-date">
                        <?= date('d/m/Y', strtotime($transaksi['tgl_actual_kembali'])); ?> 
                    </div>
                    <p>Motor dikembalikan. Proses pengembalian selesai.</p>
                </div>
                <?php endif; ?>
            </div>
        </div>
        
        <!-- Additional Information -->
        <?php if ($transaksi['catatan']): ?>
        <div class="detail-card">
            <h4><i class="fas fa-sticky-note"></i> Catatan</h4>
            <p><?= nl2br(htmlspecialchars($transaksi['catatan'])); ?></p>
        </div>
        <?php endif; ?>
        
        <?php if ($transaksi['alasan_denda']): ?>
        <div class="detail-card">
            <h4><i class="fas fa-exclamation-triangle"></i> Keterangan Denda</h4>
            <p><?= nl2br(htmlspecialchars($transaksi['alasan_denda'])); ?></p>
        </div>
        <?php endif; ?>
        
        <?php if ($transaksi['kondisi_kendaraan']): ?>
        <div class="detail-card">
            <h4><i class="fas fa-car"></i> Kondisi Kendaraan Saat Kembali</h4>
            <p><?= nl2br(htmlspecialchars($transaksi['kondisi_kendaraan'])); ?></p>
        </div>
        <?php endif; ?>
        
        <!-- Action Buttons -->
        <div class="action-buttons">
            <?php if ($transaksi['status'] == 'pending'): ?>
                <button class="btn btn-danger" onclick="cancelBooking(<?= $transaksi['id']; ?>)">
                    <i class="fas fa-times"></i> Batalkan Penyewaan
                </button>
            <?php elseif ($transaksi['status'] == 'aktif'): ?>
                <a href="#" class="btn btn-warning">
                    <i class="fas fa-clock"></i> Ajukan Perpanjangan
                </a>
            <?php endif; ?>
            
            <a href="riwayat.php" class="btn btn-secondary">
                <i class="fas fa-arrow-left"></i> Kembali
            </a>
        </div>
    </div>
    
    <script>
    function cancelBooking(transaksiId) {
        if (confirm('Yakin ingin membatalkan penyewaan ini?')) {
            fetch('cancel_booking.php', {
                method: 'POST',
                headers: {
                    'Content-Type': 'application/x-www-form-urlencoded',
                },
                body: 'transaksi_id=' + transaksiId
            })
            .then(response => response.json())
            .then(data => {
                if (data.success) {
                    alert(data.message);
                    window.location.href = 'riwayat.php';
                } else {
                    alert(data.message);
                }
            })
            .catch(error => {
                console.error('Error:', error);
                alert('Terjadi kesalahan!');
            });
        }
    }
    </script>
    
    <?php include '../includes/footer.php'; ?>
</body>
</html>