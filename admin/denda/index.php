<?php
require_once '../config/session.php';
redirectIfNotLoggedIn();
redirectIfNotAdmin();

require_once '../config/database.php';
$database = new Database();
$db = $database->getConnection();

// Filter parameters
$status = $_GET['status'] ?? '';
$jenis = $_GET['jenis'] ?? '';
$date_from = $_GET['date_from'] ?? '';
$date_to = $_GET['date_to'] ?? '';

// Build query
$query = "SELECT d.*, t.kode_transaksi, p.nama as nama_pelanggan, 
          k.merk, k.model, k.plat_nomor
          FROM denda d
          JOIN transaksi_sewa t ON d.transaksi_id = t.id
          JOIN pelanggan p ON t.pelanggan_id = p.id
          JOIN kendaraan k ON t.kendaraan_id = k.id
          WHERE 1=1";

$params = [];

if (!empty($status)) {
    $query .= " AND d.status = :status";
    $params[':status'] = $status;
}

if (!empty($jenis)) {
    $query .= " AND d.jenis = :jenis";
    $params[':jenis'] = $jenis;
}

if (!empty($date_from)) {
    $query .= " AND DATE(d.created_at) >= :date_from";
    $params[':date_from'] = $date_from;
}

if (!empty($date_to)) {
    $query .= " AND DATE(d.created_at) <= :date_to";
    $params[':date_to'] = $date_to;
}

$query .= " ORDER BY d.created_at DESC";

$stmt = $db->prepare($query);
foreach ($params as $key => $value) {
    $stmt->bindValue($key, $value);
}
$stmt->execute();
$denda_list = $stmt->fetchAll(PDO::FETCH_ASSOC);

// Calculate totals
$totals = [
    'total_denda' => 0,
    'denda_lunas' => 0,
    'denda_belum' => 0
];

foreach ($denda_list as $denda) {
    $totals['total_denda'] += $denda['biaya_denda'];
    if ($denda['status'] == 'lunas') {
        $totals['denda_lunas'] += $denda['biaya_denda'];
    } else {
        $totals['denda_belum'] += $denda['biaya_denda'];
    }
}
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Kelola Denda - Rental Motor</title>
    <link rel="stylesheet" href="../assets/css/style.css">
    <style>
        .denda-summary {
            background: #fff3e0;
            padding: 20px;
            border-radius: 10px;
            margin-bottom: 20px;
            border-left: 4px solid #ff9800;
        }
        .summary-grid {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(200px, 1fr));
            gap: 20px;
            text-align: center;
        }
        .summary-item h3 {
            color: #ff9800;
            margin: 10px 0;
        }
        .denda-status {
            padding: 5px 10px;
            border-radius: 5px;
            font-size: 0.8em;
            font-weight: bold;
        }
        .status-lunas { background: #4caf50; color: white; }
        .status-belum { background: #ff9800; color: white; }
        .action-buttons {
            display: flex;
            flex-direction: column;
            gap: 5px;
        }
        .denda-detail {
            background: #f5f5f5;
            padding: 10px;
            border-radius: 5px;
            margin-top: 10px;
            font-size: 0.9em;
            color: #666;
        }
    </style>
</head>
<body>
    <?php include '../includes/header.php'; ?>
    <?php include '../includes/sidebar.php'; ?>
    
    <div class="main-content">
        <div class="content-header">
            <h2>Kelola Data Denda</h2>
        </div>
        
        <!-- Denda Summary -->
        <div class="denda-summary">
            <h3>Ringkasan Denda</h3>
            <div class="summary-grid">
                <div class="summary-item">
                    <p>Total Denda</p>
                    <h3>Rp <?= number_format($totals['total_denda'], 0, ',', '.'); ?></h3>
                </div>
                <div class="summary-item">
                    <p>Denda Lunas</p>
                    <h3>Rp <?= number_format($totals['denda_lunas'], 0, ',', '.'); ?></h3>
                </div>
                <div class="summary-item">
                    <p>Denda Belum Lunas</p>
                    <h3>Rp <?= number_format($totals['denda_belum'], 0, ',', '.'); ?></h3>
                </div>
                <div class="summary-item">
                    <p>Total Data</p>
                    <h3><?= count($denda_list); ?></h3>
                </div>
            </div>
        </div>
        
        <!-- Filter -->
        <div class="filter-container">
            <form method="GET" class="filter-form">
                <div class="form-row">
                    <div class="form-group">
                        <label>Status</label>
                        <select name="status" class="form-control">
                            <option value="">Semua Status</option>
                            <option value="lunas" <?= $status == 'lunas' ? 'selected' : ''; ?>>Lunas</option>
                            <option value="belum" <?= $status == 'belum' ? 'selected' : ''; ?>>Belum Lunas</option>
                        </select>
                    </div>
                    
                    <div class="form-group">
                        <label>Jenis</label>
                        <select name="jenis" class="form-control">
                            <option value="">Semua Jenis</option>
                            <option value="keterlambatan" <?= $jenis == 'keterlambatan' ? 'selected' : ''; ?>>Keterlambatan</option>
                            <option value="kerusakan" <?= $jenis == 'kerusakan' ? 'selected' : ''; ?>>Kerusakan</option>
                            <option value="lainnya" <?= $jenis == 'lainnya' ? 'selected' : ''; ?>>Lainnya</option>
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
                </div>
                
                <div class="filter-buttons">
                    <button type="submit" class="btn btn-primary">Filter</button>
                    <a href="index.php" class="btn btn-secondary">Reset</a>
                </div>
            </form>
        </div>
        
        <!-- Denda Table -->
        <div class="data-table">
            <table>
                <thead>
                    <tr>
                        <th>No</th>
                        <th>Kode Transaksi</th>
                        <th>Pelanggan</th>
                        <th>Kendaraan</th>
                        <th>Jenis</th>
                        <th>Biaya</th>
                        <th>Status</th>
                        <th>Tanggal</th>
                        <th>Aksi</th>
                    </tr>
                </thead>
                <tbody>
                    <?php if (count($denda_list) > 0): ?>
                        <?php $no = 1; ?>
                        <?php foreach ($denda_list as $denda): ?>
                        <tr>
                            <td><?= $no++; ?></td>
                            <td>
                                <strong><?= $denda['kode_transaksi']; ?></strong>
                                <?php if (!empty($denda['alasan'])): ?>
                                    <div class="denda-detail">
                                        <strong>Alasan:</strong> <?= substr($denda['alasan'], 0, 50); ?>...
                                    </div>
                                <?php endif; ?>
                            </td>
                            <td><?= $denda['nama_pelanggan']; ?></td>
                            <td>
                                <?= $denda['merk']; ?> <?= $denda['model']; ?><br>
                                <small><?= $denda['plat_nomor']; ?></small>
                            </td>
                            <td><?= ucfirst($denda['jenis']); ?></td>
                            <td>
                                <strong>Rp <?= number_format($denda['biaya_denda'], 0, ',', '.'); ?></strong>
                            </td>
                            <td>
                                <?php if ($denda['status'] == 'lunas'): ?>
                                    <span class="denda-status status-lunas">LUNAS</span>
                                <?php else: ?>
                                    <span class="denda-status status-belum">BELUM LUNAS</span>
                                <?php endif; ?>
                            </td>
                            <td><?= date('d/m/Y', strtotime($denda['created_at'])); ?></td>
                            <td>
                                <div class="action-buttons">
                                    <?php if ($denda['status'] == 'belum'): ?>
                                        <a href="process_denda.php?action=lunas&id=<?= $denda['id']; ?>" 
                                           class="btn btn-sm btn-success"
                                           onclick="return confirm('Tandai denda sebagai lunas?')">Lunas</a>
                                    <?php endif; ?>
                                    <a href="../transaksi/detail.php?id=<?= $denda['transaksi_id']; ?>" 
                                       class="btn btn-sm btn-info">Detail Transaksi</a>
                                </div>
                            </td>
                        </tr>
                        <?php endforeach; ?>
                    <?php else: ?>
                        <tr>
                            <td colspan="9" class="text-center">Tidak ada data denda</td>
                        </tr>
                    <?php endif; ?>
                </tbody>
            </table>
        </div>
    </div>
    
    <?php include '../includes/footer.php'; ?>
</body>
</html>