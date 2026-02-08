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

// Get user data
$user_id = $_SESSION['user_id'];
$query = "SELECT id FROM pelanggan WHERE user_id = :user_id";
$stmt = $db->prepare($query);
$stmt->bindParam(':user_id', $user_id);
$stmt->execute();
$pelanggan_id = $stmt->fetchColumn();

// Filter parameters
$status = $_GET['status'] ?? '';
$date_from = $_GET['date_from'] ?? '';
$date_to = $_GET['date_to'] ?? '';
$search = $_GET['search'] ?? '';

// Build query
$query = "SELECT t.*, k.merk, k.model, k.plat_nomor, k.foto_kendaraan,
          pg.tgl_actual_kembali, pg.biaya_denda, pg.deposit_dikembalikan
          FROM transaksi_sewa t
          JOIN kendaraan k ON t.kendaraan_id = k.id
          LEFT JOIN pengembalian pg ON t.id = pg.transaksi_id
          WHERE t.pelanggan_id = :pelanggan_id";

$params = [':pelanggan_id' => $pelanggan_id];

if (!empty($status)) {
    $query .= " AND t.status = :status";
    $params[':status'] = $status;
}

if (!empty($search)) {
    $query .= " AND (t.kode_transaksi LIKE :search OR k.merk LIKE :search OR k.model LIKE :search)";
    $params[':search'] = "%$search%";
}

if (!empty($date_from)) {
    $query .= " AND DATE(t.tgl_sewa) >= :date_from";
    $params[':date_from'] = $date_from;
}

if (!empty($date_to)) {
    $query .= " AND DATE(t.tgl_sewa) <= :date_to";
    $params[':date_to'] = $date_to;
}

$query .= " ORDER BY t.created_at DESC";

$stmt = $db->prepare($query);
foreach ($params as $key => $value) {
    $stmt->bindValue($key, $value);
}
$stmt->execute();
$transaksi_list = $stmt->fetchAll(PDO::FETCH_ASSOC);

// Calculate statistics
$stats = [
    'total' => count($transaksi_list),
    'pending' => 0,
    'aktif' => 0,
    'selesai' => 0,
    'batal' => 0,
    'total_pengeluaran' => 0
];

foreach ($transaksi_list as $trx) {
    $stats[$trx['status']]++;
    if ($trx['status'] == 'selesai') {
        $stats['total_pengeluaran'] += $trx['total_biaya'] + ($trx['biaya_denda'] ?? 0);
    }
}
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Riwayat Sewa - Rental Motor</title>
    <link rel="stylesheet" href="../assets/css/style.css">
    <style>
        .history-header {
            background: linear-gradient(135deg, #2196f3 0%, #0d47a1 100%);
            color: white;
            padding: 30px;
            border-radius: 15px;
            margin-bottom: 30px;
        }
        .stats-cards {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(200px, 1fr));
            gap: 20px;
            margin-bottom: 30px;
        }
        .stat-card {
            background: white;
            padding: 20px;
            border-radius: 10px;
            text-align: center;
            box-shadow: 0 3px 10px rgba(0,0,0,0.1);
            transition: transform 0.3s;
        }
        .stat-card:hover {
            transform: translateY(-5px);
        }
        .stat-card h3 {
            color: #2196f3;
            font-size: 2em;
            margin: 10px 0;
        }
        .filter-section {
            background: white;
            padding: 25px;
            border-radius: 10px;
            box-shadow: 0 3px 10px rgba(0,0,0,0.1);
            margin-bottom: 30px;
        }
        .filter-row {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(200px, 1fr));
            gap: 15px;
            margin-bottom: 15px;
        }
        .transaction-item {
            background: white;
            border-radius: 10px;
            overflow: hidden;
            box-shadow: 0 3px 10px rgba(0,0,0,0.1);
            margin-bottom: 20px;
            border-left: 4px solid #2196f3;
            transition: all 0.3s;
        }
        .transaction-item:hover {
            transform: translateX(5px);
            box-shadow: 0 5px 15px rgba(0,0,0,0.15);
        }
        .transaction-header {
            background: #f8f9fa;
            padding: 20px;
            display: flex;
            justify-content: space-between;
            align-items: center;
            border-bottom: 1px solid #eee;
        }
        .transaction-code {
            font-weight: bold;
            color: #2196f3;
            font-size: 1.1em;
        }
        .transaction-date {
            color: #666;
            font-size: 0.9em;
        }
        .transaction-body {
            padding: 20px;
            display: flex;
            gap: 20px;
        }
        .vehicle-image {
            width: 150px;
            height: 100px;
            object-fit: cover;
            border-radius: 5px;
        }
        .vehicle-info {
            flex: 1;
        }
        .vehicle-title {
            margin: 0 0 10px 0;
            color: #333;
        }
        .transaction-details {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(200px, 1fr));
            gap: 15px;
            margin-top: 15px;
        }
        .detail-item {
            background: #f8f9fa;
            padding: 10px;
            border-radius: 5px;
        }
        .detail-item label {
            display: block;
            color: #666;
            font-size: 0.9em;
            margin-bottom: 5px;
        }
        .detail-item p {
            margin: 0;
            font-weight: 500;
        }
        .status-badge {
            padding: 6px 12px;
            border-radius: 20px;
            font-size: 0.85em;
            font-weight: bold;
        }
        .status-pending { background: #ff9800; color: white; }
        .status-aktif { background: #4caf50; color: white; }
        .status-selesai { background: #2196f3; color: white; }
        .status-batal { background: #f44336; color: white; }
        .action-buttons {
            display: flex;
            gap: 10px;
            margin-top: 15px;
        }
        .empty-state {
            text-align: center;
            padding: 60px 20px;
            color: #666;
        }
        .empty-state i {
            font-size: 80px;
            color: #ddd;
            margin-bottom: 20px;
        }
        .payment-info {
            background: #e8f5e9;
            padding: 15px;
            border-radius: 5px;
            margin-top: 10px;
            border-left: 4px solid #4caf50;
        }
        .denda-info {
            background: #fff3e0;
            padding: 15px;
            border-radius: 5px;
            margin-top: 10px;
            border-left: 4px solid #ff9800;
        }
        @media (max-width: 768px) {
            .transaction-body {
                flex-direction: column;
            }
            .vehicle-image {
                width: 100%;
                height: 150px;
            }
        }
    </style>
</head>
<body>
    <?php include '../includes/header.php'; ?>
    
    <div class="user-container">
        <!-- Header -->
        <div class="history-header">
            <h2><i class="fas fa-history"></i> Riwayat Penyewaan</h2>
            <p>Lihat dan kelola semua transaksi penyewaan Anda</p>
        </div>
        
        <!-- Statistics -->
        <div class="stats-cards">
            <div class="stat-card">
                <p>Total Transaksi</p>
                <h3><?= $stats['total']; ?></h3>
            </div>
            <div class="stat-card">
                <p>Menunggu</p>
                <h3><?= $stats['pending']; ?></h3>
            </div>
            <div class="stat-card">
                <p>Sedang Berjalan</p>
                <h3><?= $stats['aktif']; ?></h3>
            </div>
            <div class="stat-card">
                <p>Selesai</p>
                <h3><?= $stats['selesai']; ?></h3>
            </div>
            <div class="stat-card">
                <p>Total Pengeluaran</p>
                <h3>Rp <?= number_format($stats['total_pengeluaran'], 0, ',', '.'); ?></h3>
            </div>
        </div>
        
        <!-- Filter Section -->
        <div class="filter-section">
            <h4><i class="fas fa-filter"></i> Filter Riwayat</h4>
            <form method="GET" class="filter-form">
                <div class="filter-row">
                    <div class="form-group">
                        <label>Status</label>
                        <select name="status" class="form-control">
                            <option value="">Semua Status</option>
                            <option value="pending" <?= $status == 'pending' ? 'selected' : ''; ?>>Menunggu</option>
                            <option value="aktif" <?= $status == 'aktif' ? 'selected' : ''; ?>>Sedang Berjalan</option>
                            <option value="selesai" <?= $status == 'selesai' ? 'selected' : ''; ?>>Selesai</option>
                            <option value="batal" <?= $status == 'batal' ? 'selected' : ''; ?>>Dibatalkan</option>
                        </select>
                    </div>
                    
                    <div class="form-group">
                        <label>Dari Tanggal</label>
                        <input type="date" name="date_from" class="form-control" 
                               value="<?= $date_from; ?>">
                    </div>
                    
                    <div class="form-group">
                        <label>Sampai Tanggal</label>
                        <input type="date" name="date_to" class="form-control" 
                               value="<?= $date_to; ?>">
                    </div>
                    
                    <div class="form-group">
                        <label>Cari (Kode/Merk)</label>
                        <input type="text" name="search" class="form-control" 
                               placeholder="Cari transaksi..." value="<?= htmlspecialchars($search); ?>">
                    </div>
                </div>
                
                <div class="text-right">
                    <button type="submit" class="btn btn-primary">
                        <i class="fas fa-filter"></i> Terapkan Filter
                    </button>
                    <a href="riwayat.php" class="btn btn-secondary">
                        <i class="fas fa-redo"></i> Reset
                    </a>
                </div>
            </form>
        </div>
        
        <!-- Transactions List -->
        <?php if (count($transaksi_list) > 0): ?>
            <?php foreach ($transaksi_list as $trx): ?>
            <div class="transaction-item">
                <div class="transaction-header">
                    <div>
                        <div class="transaction-code">
                            <i class="fas fa-receipt"></i> <?= $trx['kode_transaksi']; ?>
                        </div>
                        <div class="transaction-date">
                            Diajukan: <?= date('d/m/Y H:i', strtotime($trx['created_at'])); ?>
                        </div>
                    </div>
                    <div class="status-badge status-<?= $trx['status']; ?>">
                        <?= strtoupper($trx['status']); ?>
                    </div>
                </div>
                
                <div class="transaction-body">
                    <?php if (!empty($trx['foto_kendaraan'])): ?>
                        <img src="../uploads/kendaraan/<?= $trx['foto_kendaraan']; ?>" 
                             alt="<?= $trx['merk']; ?>" class="vehicle-image">
                    <?php else: ?>
                        <img src="../assets/images/no-image.jpg" alt="No Image" class="vehicle-image">
                    <?php endif; ?>
                    
                    <div class="vehicle-info">
                        <h4 class="vehicle-title">
                            <?= $trx['merk']; ?> <?= $trx['model']; ?>
                        </h4>
                        <p class="mb-2">
                            <i class="fas fa-tag"></i> Plat: <?= $trx['plat_nomor']; ?> | 
                            <i class="fas fa-calendar"></i> Tahun: <?= $trx['tahun']; ?>
                        </p>
                        
                        <div class="transaction-details">
                            <div class="detail-item">
                                <label>Tanggal Sewa</label>
                                <p><?= date('d/m/Y', strtotime($trx['tgl_sewa'])); ?></p>
                            </div>
                            
                            <div class="detail-item">
                                <label>Tanggal Kembali</label>
                                <p><?= date('d/m/Y', strtotime($trx['tgl_rencana_kembali'])); ?></p>
                            </div>
                            
                            <div class="detail-item">
                                <label>Durasi</label>
                                <p><?= $trx['total_hari']; ?> hari</p>
                            </div>
                            
                            <?php if ($trx['tgl_actual_kembali']): ?>
                            <div class="detail-item">
                                <label>Kembali Aktual</label>
                                <p><?= date('d/m/Y', strtotime($trx['tgl_actual_kembali'])); ?></p>
                            </div>
                            <?php endif; ?>
                        </div>
                        
                        <!-- Payment Information -->
                        <div class="payment-info">
                            <strong>Rincian Pembayaran:</strong>
                            <div class="d-flex justify-content-between mt-2">
                                <span>Biaya Sewa:</span>
                                <span>Rp <?= number_format($trx['total_biaya'], 0, ',', '.'); ?></span>
                            </div>
                            
                            <?php if ($trx['deposit'] > 0): ?>
                            <div class="d-flex justify-content-between">
                                <span>Deposit:</span>
                                <span>Rp <?= number_format($trx['deposit'], 0, ',', '.'); ?></span>
                            </div>
                            <?php endif; ?>
                            
                            <?php if ($trx['biaya_denda'] > 0): ?>
                            <div class="d-flex justify-content-between text-danger">
                                <span>Denda:</span>
                                <span>Rp <?= number_format($trx['biaya_denda'], 0, ',', '.'); ?></span>
                            </div>
                            <?php endif; ?>
                            
                            <?php if ($trx['deposit_dikembalikan'] > 0): ?>
                            <div class="d-flex justify-content-between text-success">
                                <span>Deposit Kembali:</span>
                                <span>Rp <?= number_format($trx['deposit_dikembalikan'], 0, ',', '.'); ?></span>
                            </div>
                            <?php endif; ?>
                            
                            <div class="d-flex justify-content-between mt-2" style="border-top: 1px solid #c8e6c9; padding-top: 8px;">
                                <strong>Total:</strong>
                                <strong>
                                    Rp <?= number_format($trx['total_biaya'] + ($trx['biaya_denda'] ?? 0), 0, ',', '.'); ?>
                                </strong>
                            </div>
                        </div>
                        
                        <!-- Denda Information -->
                        <?php if ($trx['biaya_denda'] > 0): ?>
                        <div class="denda-info">
                            <strong><i class="fas fa-exclamation-triangle"></i> Informasi Denda:</strong>
                            <p class="mb-0 mt-2">Motor dikembalikan terlambat. Silakan hubungi admin untuk pembayaran denda.</p>
                        </div>
                        <?php endif; ?>
                        
                        <!-- Action Buttons -->
                        <div class="action-buttons">
                            <?php if ($trx['status'] == 'pending'): ?>
                                <button class="btn btn-sm btn-danger" 
                                        onclick="cancelBooking(<?= $trx['id']; ?>)">
                                    <i class="fas fa-times"></i> Batalkan
                                </button>
                            <?php elseif ($trx['status'] == 'aktif'): ?>
                                <a href="#" class="btn btn-sm btn-warning">
                                    <i class="fas fa-clock"></i> Perpanjang
                                </a>
                            <?php endif; ?>
                            
                            <a href="detail_transaksi.php?id=<?= $trx['id']; ?>" 
                               class="btn btn-sm btn-info">
                                <i class="fas fa-info-circle"></i> Detail
                            </a>
                            
                            <?php if ($trx['status'] == 'selesai'): ?>
                                <button class="btn btn-sm btn-success" onclick="printReceipt(<?= $trx['id']; ?>)">
                                    <i class="fas fa-print"></i> Cetak Struk
                                </button>
                            <?php endif; ?>
                        </div>
                    </div>
                </div>
            </div>
            <?php endforeach; ?>
        <?php else: ?>
            <div class="empty-state">
                <i class="fas fa-history"></i>
                <h4>Belum ada riwayat transaksi</h4>
                <p>Mulai sewa motor pertama Anda!</p>
                <a href="kendaraan.php" class="btn btn-primary mt-3">
                    <i class="fas fa-motorcycle"></i> Sewa Motor
                </a>
            </div>
        <?php endif; ?>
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
                    location.reload();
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
    
    function printReceipt(transaksiId) {
        window.open('print_receipt.php?id=' + transaksiId, '_blank');
    }
    </script>
    
    <?php include '../includes/footer.php'; ?>
</body>
</html>