<?php
require_once '../../config/session.php';
redirectIfNotLoggedIn();
redirectIfNotAdmin();

require_once '../../config/database.php';
$database = new Database();
$db = $database->getConnection();

// Filter parameters
$month = $_GET['month'] ?? date('Y-m');
$status = $_GET['status'] ?? '';
$pelanggan_id = $_GET['pelanggan_id'] ?? '';

// Build query
$query = "SELECT t.*, p.nama as nama_pelanggan, k.merk, k.model, k.plat_nomor,
          u.nama_lengkap as admin_name,
          pg.tgl_actual_kembali, pg.biaya_denda
          FROM transaksi_sewa t
          JOIN pelanggan p ON t.pelanggan_id = p.id
          JOIN kendaraan k ON t.kendaraan_id = k.id
          LEFT JOIN users u ON t.admin_id = u.id
          LEFT JOIN pengembalian pg ON t.id = pg.transaksi_id
          WHERE DATE_FORMAT(t.created_at, '%Y-%m') = :month";

$params = [':month' => $month];

if (!empty($status)) {
    $query .= " AND t.status = :status";
    $params[':status'] = $status;
}

if (!empty($pelanggan_id)) {
    $query .= " AND t.pelanggan_id = :pelanggan_id";
    $params[':pelanggan_id'] = $pelanggan_id;
}

$query .= " ORDER BY t.created_at DESC";

$stmt = $db->prepare($query);
foreach ($params as $key => $value) {
    $stmt->bindValue($key, $value);
}
$stmt->execute();
$transaksi = $stmt->fetchAll(PDO::FETCH_ASSOC);

// Get pelanggan list for filter
$pelanggan_query = "SELECT id, nama FROM pelanggan WHERE status = 'aktif' ORDER BY nama";
$pelanggan_stmt = $db->query($pelanggan_query);
$pelanggan_list = $pelanggan_stmt->fetchAll(PDO::FETCH_ASSOC);

// Calculate totals
$totals = [
    'total_transaksi' => count($transaksi),
    'total_biaya' => 0,
    'total_denda' => 0,
    'total_pendapatan' => 0
];

foreach ($transaksi as $t) {
    $totals['total_biaya'] += $t['total_biaya'];
    $totals['total_denda'] += $t['biaya_denda'] ?? 0;
}
$totals['total_pendapatan'] = $totals['total_biaya'] + $totals['total_denda'];
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Laporan Transaksi - Rental Motor</title>
    <link rel="stylesheet" href="../../assets/css/style.css">
    <style>
        .report-title {
            text-align: center;
            margin-bottom: 30px;
        }
        .summary-box {
            background: #e8f5e9;
            padding: 20px;
            border-radius: 10px;
            margin-bottom: 20px;
        }
        .summary-grid {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(200px, 1fr));
            gap: 20px;
            text-align: center;
        }
        .summary-item h3 {
            color: #4caf50;
            margin: 10px 0;
        }
        .print-btn {
            position: fixed;
            bottom: 30px;
            right: 30px;
            z-index: 100;
        }
        @media print {
            .no-print, .sidebar, .main-header, .print-btn {
                display: none !important;
            }
            .main-content {
                margin-left: 0 !important;
                padding: 0 !important;
            }
            body {
                font-size: 12px;
            }
            table {
                font-size: 10px;
            }
        }
    </style>
</head>
<body>
    <?php include '../../includes/header.php'; ?>
    <?php include '../../includes/sidebar.php'; ?>
    
    <div class="main-content">
        <div class="content-header">
            <h2>Laporan Transaksi</h2>
            <a href="index.php" class="btn btn-secondary">Kembali</a>
        </div>
        
        <!-- Filter -->
        <div class="filter-container no-print">
            <form method="GET" class="filter-form">
                <div class="form-row">
                    <div class="form-group">
                        <label>Bulan</label>
                        <input type="month" name="month" class="form-control" value="<?= $month; ?>">
                    </div>
                    <div class="form-group">
                        <label>Status</label>
                        <select name="status" class="form-control">
                            <option value="">Semua Status</option>
                            <option value="pending" <?= $status == 'pending' ? 'selected' : ''; ?>>Pending</option>
                            <option value="aktif" <?= $status == 'aktif' ? 'selected' : ''; ?>>Aktif</option>
                            <option value="selesai" <?= $status == 'selesai' ? 'selected' : ''; ?>>Selesai</option>
                            <option value="batal" <?= $status == 'batal' ? 'selected' : ''; ?>>Batal</option>
                        </select>
                    </div>
                    <div class="form-group">
                        <label>Pelanggan</label>
                        <select name="pelanggan_id" class="form-control">
                            <option value="">Semua Pelanggan</option>
                            <?php foreach ($pelanggan_list as $p): ?>
                                <option value="<?= $p['id']; ?>" <?= $pelanggan_id == $p['id'] ? 'selected' : ''; ?>>
                                    <?= $p['nama']; ?>
                                </option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                </div>
                <button type="submit" class="btn btn-primary">Filter</button>
                <button type="button" class="btn btn-success" onclick="window.print()">
                    <i class="fas fa-print"></i> Cetak Laporan
                </button>
            </form>
        </div>
        
        <!-- Report Title -->
        <div class="report-title">
            <h3>LAPORAN TRANSAKSI RENTAL MOTOR</h3>
            <p>Periode: <?= date('F Y', strtotime($month . '-01')); ?></p>
            <p>Tanggal Cetak: <?= date('d/m/Y H:i:s'); ?></p>
        </div>
        
        <!-- Summary -->
        <div class="summary-box">
            <div class="summary-grid">
                <div class="summary-item">
                    <p>Total Transaksi</p>
                    <h3><?= $totals['total_transaksi']; ?></h3>
                </div>
                <div class="summary-item">
                    <p>Total Biaya Sewa</p>
                    <h3>Rp <?= number_format($totals['total_biaya'], 0, ',', '.'); ?></h3>
                </div>
                <div class="summary-item">
                    <p>Total Denda</p>
                    <h3>Rp <?= number_format($totals['total_denda'], 0, ',', '.'); ?></h3>
                </div>
                <div class="summary-item">
                    <p>Total Pendapatan</p>
                    <h3>Rp <?= number_format($totals['total_pendapatan'], 0, ',', '.'); ?></h3>
                </div>
            </div>
        </div>
        
        <!-- Data Table -->
        <div class="data-table">
            <table>
                <thead>
                    <tr>
                        <th>No</th>
                        <th>Kode</th>
                        <th>Pelanggan</th>
                        <th>Kendaraan</th>
                        <th>Tanggal</th>
                        <th>Durasi</th>
                        <th>Biaya Sewa</th>
                        <th>Denda</th>
                        <th>Total</th>
                        <th>Status</th>
                    </tr>
                </thead>
                <tbody>
                    <?php if (count($transaksi) > 0): ?>
                        <?php $no = 1; ?>
                        <?php foreach ($transaksi as $t): ?>
                        <?php 
                            $total_transaksi = $t['total_biaya'] + ($t['biaya_denda'] ?? 0);
                            $tgl_kembali = $t['tgl_actual_kembali'] ? date('d/m/Y', strtotime($t['tgl_actual_kembali'])) : '-';
                        ?>
                        <tr>
                            <td><?= $no++; ?></td>
                            <td><?= $t['kode_transaksi']; ?></td>
                            <td><?= $t['nama_pelanggan']; ?></td>
                            <td><?= $t['merk']; ?> <?= $t['model']; ?><br>
                                <small><?= $t['plat_nomor']; ?></small></td>
                            <td>
                                Sewa: <?= date('d/m/Y', strtotime($t['tgl_sewa'])); ?><br>
                                Kembali: <?= $tgl_kembali; ?>
                            </td>
                            <td><?= $t['total_hari']; ?> hari</td>
                            <td>Rp <?= number_format($t['total_biaya'], 0, ',', '.'); ?></td>
                            <td>Rp <?= number_format($t['biaya_denda'] ?? 0, 0, ',', '.'); ?></td>
                            <td><strong>Rp <?= number_format($total_transaksi, 0, ',', '.'); ?></strong></td>
                            <td>
                                <?php 
                                $status_class = [
                                    'pending' => 'badge-warning',
                                    'aktif' => 'badge-success',
                                    'selesai' => 'badge-info',
                                    'batal' => 'badge-danger'
                                ];
                                ?>
                                <span class="badge <?= $status_class[$t['status']]; ?>">
                                    <?= strtoupper($t['status']); ?>
                                </span>
                            </td>
                        </tr>
                        <?php endforeach; ?>
                        
                        <!-- Total Row -->
                        <tr style="background: #f5f5f5; font-weight: bold;">
                            <td colspan="6" class="text-right">TOTAL:</td>
                            <td>Rp <?= number_format($totals['total_biaya'], 0, ',', '.'); ?></td>
                            <td>Rp <?= number_format($totals['total_denda'], 0, ',', '.'); ?></td>
                            <td>Rp <?= number_format($totals['total_pendapatan'], 0, ',', '.'); ?></td>
                            <td></td>
                        </tr>
                    <?php else: ?>
                        <tr>
                            <td colspan="10" class="text-center">Tidak ada data transaksi</td>
                        </tr>
                    <?php endif; ?>
                </tbody>
            </table>
        </div>
    </div>
    
    <!-- Print Button -->
    <div class="print-btn no-print">
        <button class="btn btn-success btn-lg" onclick="window.print()">
            <i class="fas fa-print"></i> CETAK LAPORAN
        </button>
    </div>
    
    <?php include '../../includes/footer.php'; ?>
</body>
</html>