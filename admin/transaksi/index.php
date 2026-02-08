<?php
require_once '../../config/session.php';
redirectIfNotLoggedIn();
redirectIfNotAdmin();

require_once '../../config/database.php';
$database = new Database();
$db = $database->getConnection();

// Filter parameters
$status = $_GET['status'] ?? '';
$date_from = $_GET['date_from'] ?? '';
$date_to = $_GET['date_to'] ?? '';

// Build query
$query = "SELECT t.*, p.nama as nama_pelanggan, k.merk, k.model, k.plat_nomor, 
          u.nama_lengkap as admin_name 
          FROM transaksi_sewa t
          JOIN pelanggan p ON t.pelanggan_id = p.id
          JOIN kendaraan k ON t.kendaraan_id = k.id
          LEFT JOIN users u ON t.admin_id = u.id 
          WHERE 1=1";

$params = [];

if (!empty($status)) {
    $query .= " AND t.status = :status";
    $params[':status'] = $status;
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
$transaksi = $stmt->fetchAll(PDO::FETCH_ASSOC);
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Data Transaksi - Rental Motor</title>
    <link rel="stylesheet" href="../../assets/css/style.css">
    <style>
        .filter-row {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(200px, 1fr));
            gap: 10px;
            margin-bottom: 20px;
        }
        .status-badge {
            padding: 5px 10px;
            border-radius: 5px;
            font-size: 0.8em;
            font-weight: bold;
        }
        .status-pending { background: #ff9800; color: white; }
        .status-aktif { background: #4caf50; color: white; }
        .status-selesai { background: #2196f3; color: white; }
        .status-batal { background: #f44336; color: white; }
        .action-buttons {
            display: flex;
            flex-direction: column;
            gap: 5px;
        }
    </style>
</head>
<body>
    <?php include '../../includes/header.php'; ?>
    <?php include '../../includes/sidebar.php'; ?>
    
    <div class="main-content">
        <div class="content-header">
            <h2>Data Transaksi Penyewaan</h2>
            <div>
                <a href="sewa.php" class="btn btn-primary">Transaksi Baru</a>
                <a href="pengembalian.php" class="btn btn-success">Pengembalian</a>
            </div>
        </div>
        
        <!-- Filter Section -->
        <div class="filter-container">
            <form method="GET" class="filter-form">
                <div class="filter-row">
                    <div>
                        <label>Status</label>
                        <select name="status" class="form-control">
                            <option value="">Semua Status</option>
                            <option value="pending" <?= $status == 'pending' ? 'selected' : ''; ?>>Pending</option>
                            <option value="aktif" <?= $status == 'aktif' ? 'selected' : ''; ?>>Aktif</option>
                            <option value="selesai" <?= $status == 'selesai' ? 'selected' : ''; ?>>Selesai</option>
                            <option value="batal" <?= $status == 'batal' ? 'selected' : ''; ?>>Batal</option>
                        </select>
                    </div>
                    
                    <div>
                        <label>Dari Tanggal</label>
                        <input type="date" name="date_from" class="form-control" 
                               value="<?= $date_from; ?>">
                    </div>
                    
                    <div>
                        <label>Sampai Tanggal</label>
                        <input type="date" name="date_to" class="form-control" 
                               value="<?= $date_to; ?>">
                    </div>
                </div>
                
                <div class="filter-buttons">
                    <button type="submit" class="btn btn-search">Filter</button>
                    <a href="index.php" class="btn btn-secondary">Reset</a>
                </div>
            </form>
        </div>
        
        <!-- Statistics -->
        <div class="stats-container">
            <?php
            $status_counts = [
                'pending' => 0,
                'aktif' => 0,
                'selesai' => 0,
                'batal' => 0
            ];
            
            foreach ($transaksi as $t) {
                if (isset($status_counts[$t['status']])) {
                    $status_counts[$t['status']]++;
                }
            }
            ?>
            <div class="stat-card">
                <p>Total Transaksi</p>
                <h3><?= count($transaksi); ?></h3>
            </div>
            <div class="stat-card">
                <p>Pending</p>
                <h3><?= $status_counts['pending']; ?></h3>
            </div>
            <div class="stat-card">
                <p>Aktif</p>
                <h3><?= $status_counts['aktif']; ?></h3>
            </div>
            <div class="stat-card">
                <p>Selesai</p>
                <h3><?= $status_counts['selesai']; ?></h3>
            </div>
        </div>
        
        <!-- Data Table -->
        <div class="data-table">
            <table>
                <thead>
                    <tr>
                        <th>Kode</th>
                        <th>Pelanggan</th>
                        <th>Kendaraan</th>
                        <th>Tanggal</th>
                        <th>Durasi</th>
                        <th>Total</th>
                        <th>Status</th>
                        <th>Aksi</th>
                    </tr>
                </thead>
                <tbody>
                    <?php if (count($transaksi) > 0): ?>
                        <?php foreach ($transaksi as $t): ?>
                        <tr>
                            <td>
                                <strong><?= $t['kode_transaksi']; ?></strong><br>
                                <small><?= date('d/m/Y H:i', strtotime($t['created_at'])); ?></small>
                            </td>
                            <td><?= $t['nama_pelanggan']; ?></td>
                            <td>
                                <?= $t['merk'] . ' ' . $t['model']; ?><br>
                                <small><?= $t['plat_nomor']; ?></small>
                            </td>
                            <td>
                                Sewa: <?= date('d/m/Y', strtotime($t['tgl_sewa'])); ?><br>
                                Kembali: <?= date('d/m/Y', strtotime($t['tgl_rencana_kembali'])); ?>
                            </td>
                            <td><?= $t['total_hari']; ?> hari</td>
                            <td>
                                <strong>Rp <?= number_format($t['total_biaya'], 0, ',', '.'); ?></strong><br>
                                <?php if ($t['deposit'] > 0): ?>
                                    <small>Deposit: Rp <?= number_format($t['deposit'], 0, ',', '.'); ?></small>
                                <?php endif; ?>
                            </td>
                            <td>
                                <span class="status-badge status-<?= $t['status']; ?>">
                                    <?= strtoupper($t['status']); ?>
                                </span>
                            </td>
                            <td>
                                <div class="action-buttons">
                                    <a href="detail.php?id=<?= $t['id']; ?>" 
                                       class="btn btn-sm btn-info">Detail</a>
                                    
                                    <?php if ($t['status'] == 'pending'): ?>
                                        <a href="process_sewa.php?action=approve&id=<?= $t['id']; ?>" 
                                           class="btn btn-sm btn-success"
                                           onclick="return confirm('Setujui transaksi ini?')">Setujui</a>
                                        <a href="process_sewa.php?action=cancel&id=<?= $t['id']; ?>" 
                                           class="btn btn-sm btn-danger"
                                           onclick="return confirm('Batalkan transaksi ini?')">Batalkan</a>
                                    <?php elseif ($t['status'] == 'aktif'): ?>
                                        <a href="pengembalian.php?transaksi_id=<?= $t['id']; ?>" 
                                           class="btn btn-sm btn-warning">Pengembalian</a>
                                    <?php endif; ?>
                                </div>
                            </td>
                        </tr>
                        <?php endforeach; ?>
                    <?php else: ?>
                        <tr>
                            <td colspan="8" class="text-center">Tidak ada data transaksi</td>
                        </tr>
                    <?php endif; ?>
                </tbody>
            </table>
        </div>
    </div>
    
    <?php include '../../includes/footer.php'; ?>
</body>
</html>