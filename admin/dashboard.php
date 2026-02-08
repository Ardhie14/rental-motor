<?php
require_once '../config/session.php';
redirectIfNotLoggedIn();
redirectIfNotAdmin();

require_once '../config/database.php';
$database = new Database();
$db = $database->getConnection();

// Get statistics
$stats = [];
$queries = [
    'total_kendaraan' => "SELECT COUNT(*) FROM kendaraan",
    'kendaraan_tersedia' => "SELECT COUNT(*) FROM kendaraan WHERE status = 'tersedia'",
    'total_pelanggan' => "SELECT COUNT(*) FROM pelanggan WHERE status = 'aktif'",
    'transaksi_aktif' => "SELECT COUNT(*) FROM transaksi_sewa WHERE status = 'aktif'",
    'pendapatan_bulanan' => "SELECT COALESCE(SUM(total_biaya), 0) FROM transaksi_sewa 
                             WHERE MONTH(created_at) = MONTH(CURRENT_DATE()) 
                             AND YEAR(created_at) = YEAR(CURRENT_DATE())"
];

foreach ($queries as $key => $query) {
    $stmt = $db->query($query);
    $stats[$key] = $stmt->fetchColumn();
}

// Get recent transactions
$transaksi_query = "SELECT t.*, p.nama as nama_pelanggan, k.merk, k.model 
                    FROM transaksi_sewa t
                    JOIN pelanggan p ON t.pelanggan_id = p.id
                    JOIN kendaraan k ON t.kendaraan_id = k.id
                    ORDER BY t.created_at DESC LIMIT 5";
$transaksi_stmt = $db->query($transaksi_query);
$recent_transaksi = $transaksi_stmt->fetchAll(PDO::FETCH_ASSOC);
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Dashboard Admin - Rental Motor</title>
    <link rel="stylesheet" href="../assets/css/style.css">
    <style>
        .dashboard-header {
            background: linear-gradient(135deg, #d50000 0%, #b71c1c 100%);
            color: white;
            padding: 20px;
            border-radius: 10px;
            margin-bottom: 30px;
        }
        .stats-container {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(200px, 1fr));
            gap: 20px;
            margin-bottom: 30px;
        }
        .stat-card {
            background: white;
            padding: 20px;
            border-radius: 10px;
            box-shadow: 0 2px 10px rgba(0,0,0,0.1);
            text-align: center;
        }
        .stat-card h3 {
            color: #d50000;
            font-size: 2em;
            margin: 10px 0;
        }
        .stat-card p {
            color: #666;
        }
        .recent-table {
            background: white;
            padding: 20px;
            border-radius: 10px;
            box-shadow: 0 2px 10px rgba(0,0,0,0.1);
        }
        .badge {
            padding: 5px 10px;
            border-radius: 5px;
            font-size: 0.8em;
        }
        .badge-success { background: #4caf50; color: white; }
        .badge-warning { background: #ff9800; color: white; }
        .badge-danger { background: #f44336; color: white; }
    </style>
</head>
<body>
    <?php include '../includes/header.php'; ?>
    <?php include '../includes/sidebar.php'; ?>
    
    <div class="main-content">
        <div class="dashboard-header">
            <h2>Dashboard Admin</h2>
            <p>Selamat datang, <?= htmlspecialchars($_SESSION['nama']); ?>!</p>
        </div>
        
        <div class="stats-container">
            <div class="stat-card">
                <p>Total Kendaraan</p>
                <h3><?= $stats['total_kendaraan']; ?></h3>
            </div>
            <div class="stat-card">
                <p>Kendaraan Tersedia</p>
                <h3><?= $stats['kendaraan_tersedia']; ?></h3>
            </div>
            <div class="stat-card">
                <p>Total Pelanggan</p>
                <h3><?= $stats['total_pelanggan']; ?></h3>
            </div>
            <div class="stat-card">
                <p>Transaksi Aktif</p>
                <h3><?= $stats['transaksi_aktif']; ?></h3>
            </div>
            <div class="stat-card">
                <p>Pendapatan Bulan Ini</p>
                <h3>Rp <?= number_format($stats['pendapatan_bulanan'], 0, ',', '.'); ?></h3>
            </div>
        </div>
        
        <div class="recent-table">
            <h3>Transaksi Terbaru</h3>
            <table>
                <thead>
                    <tr>
                        <th>Kode</th>
                        <th>Pelanggan</th>
                        <th>Kendaraan</th>
                        <th>Tanggal Sewa</th>
                        <th>Total</th>
                        <th>Status</th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ($recent_transaksi as $transaksi): ?>
                    <tr>
                        <td><?= $transaksi['kode_transaksi']; ?></td>
                        <td><?= $transaksi['nama_pelanggan']; ?></td>
                        <td><?= $transaksi['merk'] . ' ' . $transaksi['model']; ?></td>
                        <td><?= date('d/m/Y', strtotime($transaksi['tgl_sewa'])); ?></td>
                        <td>Rp <?= number_format($transaksi['total_biaya'], 0, ',', '.'); ?></td>
                        <td>
                            <?php 
                            $status_badge = [
                                'pending' => 'badge-warning',
                                'aktif' => 'badge-success',
                                'selesai' => 'badge-info',
                                'batal' => 'badge-danger'
                            ];
                            ?>
                            <span class="badge <?= $status_badge[$transaksi['status']] ?? 'badge-secondary'; ?>">
                                <?= strtoupper($transaksi['status']); ?>
                            </span>
                        </td>
                    </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        </div>
    </div>
    
    <?php include '../includes/footer.php'; ?>
</body>
</html>