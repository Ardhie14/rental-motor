<?php
require_once '../../config/session.php';
redirectIfNotLoggedIn();
redirectIfNotAdmin();

require_once '../../config/database.php';
$database = new Database();
$db = $database->getConnection();

// Get transaction data
$id = $_GET['id'] ?? 0;
$query = "SELECT t.*, 
          p.nama as nama_pelanggan, p.no_telepon, p.email,
          k.merk, k.model, k.plat_nomor, k.warna, k.foto_kendaraan,
          u.nama_lengkap as admin_name,
          pg.tgl_actual_kembali, pg.keterlambatan_hari, 
          pg.biaya_denda, pg.alasan_denda, pg.kondisi_kendaraan,
          pg.deposit_dikembalikan
          FROM transaksi_sewa t
          JOIN pelanggan p ON t.pelanggan_id = p.id
          JOIN kendaraan k ON t.kendaraan_id = k.id
          LEFT JOIN users u ON t.admin_id = u.id
          LEFT JOIN pengembalian pg ON t.id = pg.transaksi_id
          WHERE t.id = :id";
$stmt = $db->prepare($query);
$stmt->bindParam(':id', $id);
$stmt->execute();
$transaksi = $stmt->fetch(PDO::FETCH_ASSOC);

if (!$transaksi) {
    $_SESSION['error'] = "Transaksi tidak ditemukan!";
    header("Location: index.php");
    exit();
}

// Get denda details
$denda_query = "SELECT * FROM denda WHERE transaksi_id = :id ORDER BY created_at DESC";
$denda_stmt = $db->prepare($denda_query);
$denda_stmt->bindParam(':id', $id);
$denda_stmt->execute();
$denda_list = $denda_stmt->fetchAll(PDO::FETCH_ASSOC);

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
    <link rel="stylesheet" href="../../assets/css/style.css">
    <style>
        .transaction-header {
            background: linear-gradient(135deg, #2196f3 0%, #0d47a1 100%);
            color: white;
            padding: 20px;
            border-radius: 10px;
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
            padding: 20px;
            border-radius: 10px;
            box-shadow: 0 2px 10px rgba(0,0,0,0.1);
        }
        .detail-card h4 {
            color: #d50000;
            margin-bottom: 20px;
            padding-bottom: 10px;
            border-bottom: 2px solid #eee;
        }
        .info-row {
            display: flex;
            justify-content: space-between;
            margin-bottom: 10px;
            padding-bottom: 10px;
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
            padding: 20px;
            border-radius: 10px;
            margin-bottom: 30px;
        }
        .summary-item {
            display: flex;
            justify-content: space-between;
            margin-bottom: 15px;
            padding-bottom: 15px;
            border-bottom: 1px solid #c8e6c9;
        }
        .summary-total {
            font-size: 1.2em;
            font-weight: bold;
            color: #4caf50;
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
        .denda-list {
            margin-top: 20px;
        }
        .denda-item {
            background: #fff3e0;
            padding: 15px;
            border-radius: 5px;
            margin-bottom: 10px;
            border-left: 4px solid #ff9800;
        }
        .print-receipt {
            text-align: center;
            margin-top: 30px;
            padding-top: 20px;
            border-top: 2px solid #eee;
        }
    </style>
</head>
<body>
    <?php include '../../includes/header.php'; ?>
    <?php include '../../includes/sidebar.php'; ?>
    
    <div class="main-content">
        <div class="transaction-header">
            <h2>Detail Transaksi</h2>
            <p>Kode: <?= $transaksi['kode_transaksi']; ?></p>
        </div>
        
        <!-- Action Buttons -->
        <div class="mb-4">
            <a href="index.php" class="btn btn-secondary">Kembali</a>
            <?php if ($transaksi['status'] == 'pending'): ?>
                <a href="process_sewa.php?action=approve&id=<?= $id; ?>" 
                   class="btn btn-success"
                   onclick="return confirm('Setujui transaksi ini?')">Setujui Transaksi</a>
                <a href="process_sewa.php?action=cancel&id=<?= $id; ?>" 
                   class="btn btn-danger"
                   onclick="return confirm('Batalkan transaksi ini?')">Batalkan</a>
            <?php elseif ($transaksi['status'] == 'aktif'): ?>
                <a href="pengembalian.php?transaksi_id=<?= $id; ?>" 
                   class="btn btn-warning">Proses Pengembalian</a>
            <?php endif; ?>
            <button onclick="window.print()" class="btn btn-info">
                <i class="fas fa-print"></i> Cetak
            </button>
        </div>
        
        <!-- Transaction Details Grid -->
        <div class="detail-grid">
            <!-- Customer Information -->
            <div class="detail-card">
                <h4>Informasi Pelanggan</h4>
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
                <div class="info-row">
                    <span class="info-label">ID Pelanggan:</span>
                    <span class="info-value">P<?= str_pad($transaksi['pelanggan_id'], 4, '0', STR_PAD_LEFT); ?></span>
                </div>
            </div>
            
            <!-- Vehicle Information -->
            <div class="detail-card">
                <h4>Informasi Kendaraan</h4>
                <?php if (!empty($transaksi['foto_kendaraan'])): ?>
                    <img src="../../uploads/kendaraan/<?= $transaksi['foto_kendaraan']; ?>" 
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
                <div class="info-row">
                    <span class="info-label">ID Kendaraan:</span>
                    <span class="info-value">M<?= str_pad($transaksi['kendaraan_id'], 4, '0', STR_PAD_LEFT); ?></span>
                </div>
            </div>
            
            <!-- Transaction Information -->
            <div class="detail-card">
                <h4>Informasi Transaksi</h4>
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
                <div class="info-row">
                    <span class="info-label">Tanggal Dibuat:</span>
                    <span class="info-value"><?= date('d/m/Y H:i', strtotime($transaksi['created_at'])); ?></span>
                </div>
                <?php if ($transaksi['admin_name']): ?>
                <div class="info-row">
                    <span class="info-label">Admin:</span>
                    <span class="info-value"><?= $transaksi['admin_name']; ?></span>
                </div>
                <?php endif; ?>
            </div>
        </div>
        
        <!-- Payment Summary -->
        <div class="payment-summary">
            <h4>Ringkasan Pembayaran</h4>
            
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
            
            <?php if ($transaksi['tgl_actual_kembali']): ?>
            <div class="summary-item">
                <span>Tanggal Kembali Aktual:</span>
                <span><?= date('d/m/Y', strtotime($transaksi['tgl_actual_kembali'])); ?></span>
            </div>
            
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
            <?php endif; ?>
            
            <div class="summary-item summary-total">
                <span>TOTAL:</span>
                <span>Rp <?= number_format($total_transaksi, 0, ',', '.'); ?></span>
            </div>
        </div>
        
        <!-- Denda Details -->
        <?php if (count($denda_list) > 0): ?>
        <div class="detail-card">
            <h4>Detail Denda</h4>
            <div class="denda-list">
                <?php foreach ($denda_list as $denda): ?>
                <div class="denda-item">
                    <div class="info-row">
                        <span class="info-label">Jenis:</span>
                        <span class="info-value"><?= ucfirst($denda['jenis']); ?></span>
                    </div>
                    <div class="info-row">
                        <span class="info-label">Biaya:</span>
                        <span class="info-value">Rp <?= number_format($denda['biaya_denda'], 0, ',', '.'); ?></span>
                    </div>
                    <div class="info-row">
                        <span class="info-label">Status:</span>
                        <span class="info-value">
                            <?php if ($denda['status'] == 'lunas'): ?>
                                <span class="badge badge-success">LUNAS</span>
                            <?php else: ?>
                                <span class="badge badge-warning">BELUM LUNAS</span>
                            <?php endif; ?>
                        </span>
                    </div>
                    <?php if (!empty($denda['alasan'])): ?>
                    <div class="info-row">
                        <span class="info-label">Alasan:</span>
                        <span class="info-value"><?= $denda['alasan']; ?></span>
                    </div>
                    <?php endif; ?>
                    <div class="info-row">
                        <span class="info-label">Tanggal:</span>
                        <span class="info-value"><?= date('d/m/Y H:i', strtotime($denda['created_at'])); ?></span>
                    </div>
                </div>
                <?php endforeach; ?>
            </div>
        </div>
        <?php endif; ?>
        
        <!-- Return Details -->
        <?php if ($transaksi['tgl_actual_kembali']): ?>
        <div class="detail-card">
            <h4>Detail Pengembalian</h4>
            <div class="info-row">
                <span class="info-label">Tanggal Pengembalian:</span>
                <span class="info-value"><?= date('d/m/Y', strtotime($transaksi['tgl_actual_kembali'])); ?></span>
            </div>
            <?php if (!empty($transaksi['kondisi_kendaraan'])): ?>
            <div class="info-row">
                <span class="info-label">Kondisi Kendaraan:</span>
                <span class="info-value"><?= nl2br(htmlspecialchars($transaksi['kondisi_kendaraan'])); ?></span>
            </div>
            <?php endif; ?>
            <?php if (!empty($transaksi['alasan_denda'])): ?>
            <div class="info-row">
                <span class="info-label">Catatan Denda:</span>
                <span class="info-value"><?= nl2br(htmlspecialchars($transaksi['alasan_denda'])); ?></span>
            </div>
            <?php endif; ?>
        </div>
        <?php endif; ?>
        
        <!-- Print Receipt Button -->
        <div class="print-receipt">
            <button onclick="printReceipt()" class="btn btn-primary btn-lg">
                <i class="fas fa-receipt"></i> Cetak Struk
            </button>
        </div>
    </div>
    
    <!-- Receipt Template (Hidden) -->
    <div id="receiptTemplate" style="display: none;">
        <div style="max-width: 400px; padding: 20px; font-family: monospace;">
            <h3 style="text-align: center;">RENTAL MOTOR</h3>
            <p style="text-align: center;">Jl. Contoh No. 123<br>Telp: (021) 12345678</p>
            <hr>
            <p><strong>STRUK TRANSAKSI</strong></p>
            <p>Kode: <?= $transaksi['kode_transaksi']; ?></p>
            <p>Tanggal: <?= date('d/m/Y H:i', strtotime($transaksi['created_at'])); ?></p>
            <hr>
            <p><strong>PELANGGAN</strong></p>
            <p><?= $transaksi['nama_pelanggan']; ?></p>
            <p><?= $transaksi['no_telepon']; ?></p>
            <hr>
            <p><strong>KENDARAAN</strong></p>
            <p><?= $transaksi['merk']; ?> <?= $transaksi['model']; ?></p>
            <p>Plat: <?= $transaksi['plat_nomor']; ?></p>
            <hr>
            <p><strong>DETAIL SEWA</strong></p>
            <p>Sewa: <?= date('d/m/Y', strtotime($transaksi['tgl_sewa'])); ?></p>
            <p>Kembali: <?= date('d/m/Y', strtotime($transaksi['tgl_rencana_kembali'])); ?></p>
            <p>Durasi: <?= $transaksi['total_hari']; ?> hari</p>
            <hr>
            <p><strong>RINCIAN BIAYA</strong></p>
            <p style="display: flex; justify-content: space-between;">
                <span>Biaya Sewa:</span>
                <span>Rp <?= number_format($transaksi['total_biaya'], 0, ',', '.'); ?></span>
            </p>
            <?php if ($transaksi['deposit'] > 0): ?>
            <p style="display: flex; justify-content: space-between;">
                <span>Deposit:</span>
                <span>Rp <?= number_format($transaksi['deposit'], 0, ',', '.'); ?></span>
            </p>
            <?php endif; ?>
            <?php if ($transaksi['biaya_denda'] > 0): ?>
            <p style="display: flex; justify-content: space-between;">
                <span>Denda:</span>
                <span>Rp <?= number_format($transaksi['biaya_denda'], 0, ',', '.'); ?></span>
            </p>
            <?php endif; ?>
            <hr>
            <p style="display: flex; justify-content: space-between; font-weight: bold;">
                <span>TOTAL:</span>
                <span>Rp <?= number_format($total_transaksi, 0, ',', '.'); ?></span>
            </p>
            <hr>
            <p style="text-align: center;">Terima kasih atas kepercayaan Anda</p>
            <p style="text-align: center;">*Struk ini sah sebagai bukti transaksi*</p>
        </div>
    </div>
    
    <script>
    function printReceipt() {
        var receiptContent = document.getElementById('receiptTemplate').innerHTML;
        var printWindow = window.open('', '_blank');
        printWindow.document.write('<html><head><title>Struk Transaksi</title>');
        printWindow.document.write('<style>');
        printWindow.document.write('body { font-family: monospace; margin: 0; padding: 10px; }');
        printWindow.document.write('@media print { @page { size: 80mm auto; margin: 0; } }');
        printWindow.document.write('</style>');
        printWindow.document.write('</head><body>');
        printWindow.document.write(receiptContent);
        printWindow.document.write('</body></html>');
        printWindow.document.close();
        printWindow.focus();
        printWindow.print();
        printWindow.close();
    }
    </script>
    
    <?php include '../../includes/footer.php'; ?>
</body>
</html>