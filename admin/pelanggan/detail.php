<?php
require_once '../../config/session.php';
redirectIfNotLoggedIn();
redirectIfNotAdmin();

require_once '../../config/database.php';
$database = new Database();
$db = $database->getConnection();

// Get pelanggan data
$id = $_GET['id'] ?? 0;
$query = "SELECT p.*, u.username, u.created_at as user_created 
          FROM pelanggan p 
          LEFT JOIN users u ON p.user_id = u.id 
          WHERE p.id = :id";
$stmt = $db->prepare($query);
$stmt->bindParam(':id', $id);
$stmt->execute();
$pelanggan = $stmt->fetch(PDO::FETCH_ASSOC);

if (!$pelanggan) {
    $_SESSION['error'] = "Pelanggan tidak ditemukan!";
    header("Location: index.php");
    exit();
}

// Get transaction history
$transaksi_query = "SELECT t.*, k.merk, k.model, k.plat_nomor 
                   FROM transaksi_sewa t
                   JOIN kendaraan k ON t.kendaraan_id = k.id
                   WHERE t.pelanggan_id = :id
                   ORDER BY t.created_at DESC
                   LIMIT 10";
$transaksi_stmt = $db->prepare($transaksi_query);
$transaksi_stmt->bindParam(':id', $id);
$transaksi_stmt->execute();
$transaksi_history = $transaksi_stmt->fetchAll(PDO::FETCH_ASSOC);

// Calculate statistics
$stats_query = "SELECT 
                 COUNT(*) as total_transaksi,
                 COALESCE(SUM(total_biaya), 0) as total_pengeluaran,
                 SUM(CASE WHEN status = 'selesai' THEN 1 ELSE 0 END) as transaksi_selesai,
                 SUM(CASE WHEN status = 'aktif' THEN 1 ELSE 0 END) as transaksi_aktif
               FROM transaksi_sewa 
               WHERE pelanggan_id = :id";
$stats_stmt = $db->prepare($stats_query);
$stats_stmt->bindParam(':id', $id);
$stats_stmt->execute();
$stats = $stats_stmt->fetch(PDO::FETCH_ASSOC);
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Detail Pelanggan - Rental Motor</title>
    <link rel="stylesheet" href="../../assets/css/style.css">
    <style>
        .customer-profile {
            background: white;
            padding: 30px;
            border-radius: 10px;
            box-shadow: 0 2px 10px rgba(0,0,0,0.1);
            margin-bottom: 30px;
        }
        .profile-header {
            display: flex;
            justify-content: space-between;
            align-items: flex-start;
            margin-bottom: 30px;
            padding-bottom: 20px;
            border-bottom: 2px solid #eee;
        }
        .profile-info {
            flex: 1;
        }
        .profile-ktp {
            width: 300px;
            text-align: center;
        }
        .ktp-image {
            max-width: 100%;
            height: auto;
            border: 1px solid #ddd;
            border-radius: 5px;
            margin-bottom: 10px;
        }
        .info-grid {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(250px, 1fr));
            gap: 20px;
            margin-bottom: 30px;
        }
        .info-item {
            background: #f8f9fa;
            padding: 15px;
            border-radius: 5px;
            border-left: 4px solid #d50000;
        }
        .info-item label {
            display: block;
            color: #666;
            font-size: 0.9em;
            margin-bottom: 5px;
        }
        .info-item p {
            font-weight: 500;
            margin: 0;
        }
        .customer-stats {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(150px, 1fr));
            gap: 15px;
            margin-bottom: 30px;
        }
        .stat-card {
            background: white;
            padding: 20px;
            border-radius: 10px;
            text-align: center;
            box-shadow: 0 2px 5px rgba(0,0,0,0.1);
            border: 1px solid #eee;
        }
        .stat-card h3 {
            color: #d50000;
            margin: 10px 0;
            font-size: 1.8em;
        }
        .transaction-table {
            margin-top: 20px;
        }
        .status-badge {
            padding: 3px 8px;
            border-radius: 3px;
            font-size: 0.8em;
            font-weight: bold;
        }
        .status-pending { background: #ff9800; color: white; }
        .status-aktif { background: #4caf50; color: white; }
        .status-selesai { background: #2196f3; color: white; }
        .status-batal { background: #f44336; color: white; }
    </style>
</head>
<body>
    <?php include '../../includes/header.php'; ?>
    <?php include '../../includes/sidebar.php'; ?>
    
    <div class="main-content">
        <div class="content-header">
            <h2>Detail Pelanggan</h2>
            <div>
                <a href="edit.php?id=<?= $id; ?>" class="btn btn-warning">Edit</a>
                <a href="index.php" class="btn btn-secondary">Kembali</a>
            </div>
        </div>
        
        <!-- Customer Profile -->
        <div class="customer-profile">
            <div class="profile-header">
                <div class="profile-info">
                    <h3><?= htmlspecialchars($pelanggan['nama']); ?></h3>
                    <p class="text-muted">
                        ID: <?= $pelanggan['id']; ?> | 
                        Status: 
                        <?php if ($pelanggan['status'] == 'aktif'): ?>
                            <span class="badge badge-success">AKTIF</span>
                        <?php else: ?>
                            <span class="badge badge-danger">NONAKTIF</span>
                        <?php endif; ?>
                    </p>
                </div>
                
                <?php if (!empty($pelanggan['foto_ktp'])): ?>
                <div class="profile-ktp">
                    <img src="../../uploads/ktp/<?= $pelanggan['foto_ktp']; ?>" 
                         alt="Foto KTP" class="ktp-image">
                    <p class="text-muted">Foto KTP</p>
                </div>
                <?php endif; ?>
            </div>
            
            <!-- Customer Information -->
            <div class="info-grid">
                <div class="info-item">
                    <label>No. KTP</label>
                    <p><?= $pelanggan['no_ktp']; ?></p>
                </div>
                <div class="info-item">
                    <label>No. Telepon</label>
                    <p><?= $pelanggan['no_telepon']; ?></p>
                </div>
                <div class="info-item">
                    <label>Email</label>
                    <p><?= $pelanggan['email'] ?? '-'; ?></p>
                </div>
                <div class="info-item">
                    <label>Username</label>
                    <p><?= $pelanggan['username'] ?? 'Tidak punya akun'; ?></p>
                </div>
                <div class="info-item">
                    <label>Tanggal Bergabung</label>
                    <p><?= date('d/m/Y H:i', strtotime($pelanggan['created_at'])); ?></p>
                </div>
            </div>
            
            <div class="info-item">
                <label>Alamat</label>
                <p><?= nl2br(htmlspecialchars($pelanggan['alamat'] ?? '-')); ?></p>
            </div>
        </div>
        
        <!-- Customer Statistics -->
        <h3>Statistik Sewa</h3>
        <div class="customer-stats">
            <div class="stat-card">
                <p>Total Transaksi</p>
                <h3><?= $stats['total_transaksi']; ?></h3>
            </div>
            <div class="stat-card">
                <p>Total Pengeluaran</p>
                <h3>Rp <?= number_format($stats['total_pengeluaran'], 0, ',', '.'); ?></h3>
            </div>
            <div class="stat-card">
                <p>Selesai</p>
                <h3><?= $stats['transaksi_selesai']; ?></h3>
            </div>
            <div class="stat-card">
                <p>Aktif</p>
                <h3><?= $stats['transaksi_aktif']; ?></h3>
            </div>
        </div>
        
        <!-- Transaction History -->
        <h3>Riwayat Transaksi Terakhir</h3>
        <div class="data-table transaction-table">
            <table>
                <thead>
                    <tr>
                        <th>Kode</th>
                        <th>Kendaraan</th>
                        <th>Tanggal Sewa</th>
                        <th>Durasi</th>
                        <th>Total Biaya</th>
                        <th>Status</th>
                        <th>Aksi</th>
                    </tr>
                </thead>
                <tbody>
                    <?php if (count($transaksi_history) > 0): ?>
                        <?php foreach ($transaksi_history as $trx): ?>
                        <tr>
                            <td><?= $trx['kode_transaksi']; ?></td>
                            <td>
                                <?= $trx['merk']; ?> <?= $trx['model']; ?><br>
                                <small><?= $trx['plat_nomor']; ?></small>
                            </td>
                            <td><?= date('d/m/Y', strtotime($trx['tgl_sewa'])); ?></td>
                            <td><?= $trx['total_hari']; ?> hari</td>
                            <td>Rp <?= number_format($trx['total_biaya'], 0, ',', '.'); ?></td>
                            <td>
                                <span class="status-badge status-<?= $trx['status']; ?>">
                                    <?= strtoupper($trx['status']); ?>
                                </span>
                            </td>
                            <td>
                                <a href="../transaksi/detail.php?id=<?= $trx['id']; ?>" 
                                   class="btn btn-sm btn-info">Detail</a>
                            </td>
                        </tr>
                        <?php endforeach; ?>
                    <?php else: ?>
                        <tr>
                            <td colspan="7" class="text-center">Belum ada transaksi</td>
                        </tr>
                    <?php endif; ?>
                </tbody>
            </table>
        </div>
        
        <!-- Action Buttons -->
        <div class="mt-4">
            <a href="../transaksi/sewa.php?pelanggan_id=<?= $id; ?>" 
               class="btn btn-primary">Buat Transaksi Baru</a>
            <a href="index.php" class="btn btn-secondary">Kembali ke Daftar</a>
        </div>
    </div>
    
    <?php include '../../includes/footer.php'; ?>
</body>
</html>