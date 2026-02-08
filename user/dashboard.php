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
$query = "SELECT p.*, u.username, u.email as user_email 
          FROM pelanggan p 
          JOIN users u ON p.user_id = u.id 
          WHERE u.id = :user_id";
$stmt = $db->prepare($query);
$stmt->bindParam(':user_id', $user_id);
$stmt->execute();
$user_data = $stmt->fetch(PDO::FETCH_ASSOC);

if (!$user_data) {
    // Create pelanggan record if not exists
    $user_query = "SELECT * FROM users WHERE id = :user_id";
    $user_stmt = $db->prepare($user_query);
    $user_stmt->bindParam(':user_id', $user_id);
    $user_stmt->execute();
    $user = $user_stmt->fetch(PDO::FETCH_ASSOC);
    
    $insert_query = "INSERT INTO pelanggan (user_id, nama, email, status) 
                     VALUES (:user_id, :nama, :email, 'aktif')";
    $insert_stmt = $db->prepare($insert_query);
    $insert_stmt->bindParam(':user_id', $user_id);
    $insert_stmt->bindParam(':nama', $user['nama_lengkap']);
    $insert_stmt->bindParam(':email', $user['email']);
    $insert_stmt->execute();
    
    $user_data = [
        'id' => $db->lastInsertId(),
        'nama' => $user['nama_lengkap'],
        'email' => $user['email'],
        'no_telepon' => '',
        'alamat' => '',
        'no_ktp' => '',
        'status' => 'aktif'
    ];
}

// Get active rentals
$rental_query = "SELECT t.*, k.merk, k.model, k.foto_kendaraan, k.plat_nomor,
                 DATEDIFF(t.tgl_rencana_kembali, CURDATE()) as hari_tersisa
                 FROM transaksi_sewa t
                 JOIN kendaraan k ON t.kendaraan_id = k.id
                 WHERE t.pelanggan_id = :pelanggan_id 
                 AND t.status IN ('pending', 'aktif')
                 ORDER BY t.created_at DESC";
$rental_stmt = $db->prepare($rental_query);
$rental_stmt->bindParam(':pelanggan_id', $user_data['id']);
$rental_stmt->execute();
$active_rentals = $rental_stmt->fetchAll(PDO::FETCH_ASSOC);

// Get recent transactions
$history_query = "SELECT t.*, k.merk, k.model, k.plat_nomor,
                  pg.tgl_actual_kembali, pg.biaya_denda
                  FROM transaksi_sewa t
                  JOIN kendaraan k ON t.kendaraan_id = k.id
                  LEFT JOIN pengembalian pg ON t.id = pg.transaksi_id
                  WHERE t.pelanggan_id = :pelanggan_id 
                  ORDER BY t.created_at DESC
                  LIMIT 5";
$history_stmt = $db->prepare($history_query);
$history_stmt->bindParam(':pelanggan_id', $user_data['id']);
$history_stmt->execute();
$recent_history = $history_stmt->fetchAll(PDO::FETCH_ASSOC);

// Get statistics
$stats_query = "SELECT 
                 COUNT(*) as total_transaksi,
                 SUM(CASE WHEN status = 'selesai' THEN 1 ELSE 0 END) as selesai,
                 SUM(CASE WHEN status = 'aktif' THEN 1 ELSE 0 END) as aktif,
                 SUM(CASE WHEN status = 'pending' THEN 1 ELSE 0 END) as pending,
                 COALESCE(SUM(total_biaya), 0) as total_pengeluaran
               FROM transaksi_sewa 
               WHERE pelanggan_id = :pelanggan_id";
$stats_stmt = $db->prepare($stats_query);
$stats_stmt->bindParam(':pelanggan_id', $user_data['id']);
$stats_stmt->execute();
$stats = $stats_stmt->fetch(PDO::FETCH_ASSOC);
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Dashboard - Rental Motor</title>
    <link rel="stylesheet" href="../assets/css/style.css">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <style>
        .welcome-card {
            background: linear-gradient(135deg, #d50000 0%, #b71c1c 100%);
            color: white;
            padding: 30px;
            border-radius: 15px;
            margin-bottom: 30px;
            box-shadow: 0 5px 15px rgba(213, 0, 0, 0.2);
        }
        .quick-actions {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(250px, 1fr));
            gap: 20px;
            margin-bottom: 30px;
        }
        .action-card {
            background: white;
            padding: 25px;
            border-radius: 10px;
            text-align: center;
            text-decoration: none;
            color: #333;
            box-shadow: 0 3px 10px rgba(0,0,0,0.1);
            transition: all 0.3s ease;
            border: 2px solid transparent;
        }
        .action-card:hover {
            transform: translateY(-5px);
            box-shadow: 0 8px 20px rgba(0,0,0,0.15);
            border-color: #d50000;
            color: #d50000;
        }
        .action-icon {
            font-size: 48px;
            margin-bottom: 15px;
            color: #d50000;
        }
        .stats-grid {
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
        }
        .stat-icon {
            font-size: 36px;
            color: #d50000;
            margin-bottom: 10px;
        }
        .stat-card h3 {
            color: #d50000;
            font-size: 2em;
            margin: 10px 0;
        }
        .rental-list {
            background: white;
            padding: 25px;
            border-radius: 10px;
            box-shadow: 0 3px 10px rgba(0,0,0,0.1);
        }
        .rental-item {
            display: flex;
            align-items: center;
            padding: 15px;
            border-bottom: 1px solid #eee;
            transition: background 0.3s;
        }
        .rental-item:hover {
            background: #f9f9f9;
        }
        .rental-item:last-child {
            border-bottom: none;
        }
        .rental-image {
            width: 100px;
            height: 70px;
            object-fit: cover;
            border-radius: 5px;
            margin-right: 20px;
        }
        .rental-info {
            flex: 1;
        }
        .rental-info h4 {
            margin: 0 0 5px 0;
            color: #333;
        }
        .rental-info p {
            margin: 0;
            color: #666;
            font-size: 0.9em;
        }
        .rental-status {
            padding: 5px 15px;
            border-radius: 20px;
            font-size: 0.8em;
            font-weight: bold;
        }
        .status-pending { background: #ff9800; color: white; }
        .status-aktif { background: #4caf50; color: white; }
        .status-selesai { background: #2196f3; color: white; }
        .days-left {
            color: #d50000;
            font-weight: bold;
        }
        .empty-state {
            text-align: center;
            padding: 40px;
            color: #666;
        }
        .empty-state i {
            font-size: 60px;
            color: #ddd;
            margin-bottom: 20px;
        }
    </style>
</head>
<body>
    <?php include '../includes/header.php'; ?>
    
    <div class="user-container">
        <div class="welcome-card">
            <h2>Selamat Datang, <?= htmlspecialchars($user_data['nama']); ?>! 👋</h2>
            <p>Kelola sewa motor Anda dengan mudah melalui dashboard ini</p>
            <div class="mt-3">
                <span class="badge bg-light text-dark">
                    <i class="fas fa-user"></i> Member sejak: <?= date('d M Y', strtotime($_SESSION['created_at'] ?? 'now')); ?>
                </span>
            </div>
        </div>
        
        <!-- Quick Actions -->
        <div class="quick-actions">
            <a href="kendaraan.php" class="action-card">
                <div class="action-icon">
                    <i class="fas fa-motorcycle"></i>
                </div>
                <h3>Sewa Motor</h3>
                <p>Cari dan sewa motor yang tersedia</p>
            </a>
            
            <a href="riwayat.php" class="action-card">
                <div class="action-icon">
                    <i class="fas fa-history"></i>
                </div>
                <h3>Riwayat Sewa</h3>
                <p>Lihat semua transaksi Anda</p>
            </a>
            
            <a href="profile.php" class="action-card">
                <div class="action-icon">
                    <i class="fas fa-user-cog"></i>
                </div>
                <h3>Profil Saya</h3>
                <p>Kelola data pribadi Anda</p>
            </a>
        </div>
        
        <!-- Statistics -->
        <div class="stats-grid">
            <div class="stat-card">
                <div class="stat-icon">
                    <i class="fas fa-receipt"></i>
                </div>
                <p>Total Transaksi</p>
                <h3><?= $stats['total_transaksi'] ?? 0; ?></h3>
            </div>
            
            <div class="stat-card">
                <div class="stat-icon">
                    <i class="fas fa-check-circle"></i>
                </div>
                <p>Selesai</p>
                <h3><?= $stats['selesai'] ?? 0; ?></h3>
            </div>
            
            <div class="stat-card">
                <div class="stat-icon">
                    <i class="fas fa-clock"></i>
                </div>
                <p>Sedang Berjalan</p>
                <h3><?= $stats['aktif'] ?? 0; ?></h3>
            </div>
            
            <div class="stat-card">
                <div class="stat-icon">
                    <i class="fas fa-money-bill-wave"></i>
                </div>
                <p>Total Pengeluaran</p>
                <h3>Rp <?= number_format($stats['total_pengeluaran'] ?? 0, 0, ',', '.'); ?></h3>
            </div>
        </div>
        
        <!-- Active Rentals -->
        <div class="rental-list">
            <h3><i class="fas fa-biking"></i> Sewa Aktif</h3>
            
            <?php if (count($active_rentals) > 0): ?>
                <?php foreach ($active_rentals as $rental): ?>
                <div class="rental-item">
                    <?php if (!empty($rental['foto_kendaraan'])): ?>
                        <img src="../uploads/kendaraan/<?= $rental['foto_kendaraan']; ?>" 
                             alt="<?= $rental['merk']; ?>" class="rental-image">
                    <?php else: ?>
                        <img src="../assets/images/no-image.jpg" alt="No Image" class="rental-image">
                    <?php endif; ?>
                    
                    <div class="rental-info">
                        <h4><?= $rental['merk']; ?> <?= $rental['model']; ?></h4>
                        <p>
                            <i class="fas fa-calendar"></i> 
                            <?= date('d M Y', strtotime($rental['tgl_sewa'])); ?> - 
                            <?= date('d M Y', strtotime($rental['tgl_rencana_kembali'])); ?>
                        </p>
                        <p>
                            <i class="fas fa-tag"></i> Kode: <?= $rental['kode_transaksi']; ?> | 
                            <i class="fas fa-money-bill"></i> Rp <?= number_format($rental['total_biaya'], 0, ',', '.'); ?>
                        </p>
                    </div>
                    
                    <div class="text-right">
                        <div class="rental-status status-<?= $rental['status']; ?>">
                            <?= strtoupper($rental['status']); ?>
                        </div>
                        <?php if ($rental['status'] == 'aktif' && $rental['hari_tersisa'] >= 0): ?>
                            <p class="days-left mt-2">
                                <i class="fas fa-clock"></i> 
                                <?= $rental['hari_tersisa']; ?> hari lagi
                            </p>
                        <?php endif; ?>
                    </div>
                </div>
                <?php endforeach; ?>
            <?php else: ?>
                <div class="empty-state">
                    <i class="fas fa-biking"></i>
                    <h4>Belum ada sewa aktif</h4>
                    <p>Yuk, sewa motor pertama Anda!</p>
                    <a href="kendaraan.php" class="btn btn-primary mt-3">
                        <i class="fas fa-motorcycle"></i> Sewa Sekarang
                    </a>
                </div>
            <?php endif; ?>
        </div>
        
        <!-- Recent History -->
        <?php if (count($recent_history) > 0): ?>
        <div class="rental-list mt-4">
            <h3><i class="fas fa-history"></i> Riwayat Terbaru</h3>
            <table class="table">
                <thead>
                    <tr>
                        <th>Kode</th>
                        <th>Kendaraan</th>
                        <th>Tanggal</th>
                        <th>Total</th>
                        <th>Status</th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ($recent_history as $history): ?>
                    <tr>
                        <td><?= $history['kode_transaksi']; ?></td>
                        <td>
                            <?= $history['merk']; ?> <?= $history['model']; ?><br>
                            <small><?= $history['plat_nomor']; ?></small>
                        </td>
                        <td>
                            <?= date('d/m/Y', strtotime($history['tgl_sewa'])); ?><br>
                            <small><?= $history['total_hari']; ?> hari</small>
                        </td>
                        <td>
                            <strong>Rp <?= number_format($history['total_biaya'], 0, ',', '.'); ?></strong>
                            <?php if ($history['biaya_denda'] > 0): ?>
                                <br><small class="text-danger">+Denda: Rp <?= number_format($history['biaya_denda'], 0, ',', '.'); ?></small>
                            <?php endif; ?>
                        </td>
                        <td>
                            <span class="rental-status status-<?= $history['status']; ?>">
                                <?= strtoupper($history['status']); ?>
                            </span>
                        </td>
                    </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
            <div class="text-center mt-3">
                <a href="riwayat.php" class="btn btn-outline-primary">
                    <i class="fas fa-list"></i> Lihat Semua Riwayat
                </a>
            </div>
        </div>
        <?php endif; ?>
    </div>
    
    <?php include '../includes/footer.php'; ?>
</body>
</html>