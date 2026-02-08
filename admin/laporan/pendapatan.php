<?php
require_once '../../config/session.php';
redirectIfNotLoggedIn();
redirectIfNotAdmin();

require_once '../../config/database.php';
$database = new Database();
$db = $database->getConnection();

// Filter parameters
$year = $_GET['year'] ?? date('Y');
$month = $_GET['month'] ?? '';

// Build query for monthly income
if ($month) {
    $query = "SELECT 
                DATE(t.created_at) as tanggal,
                COUNT(*) as jumlah_transaksi,
                COALESCE(SUM(t.total_biaya), 0) as total_biaya,
                COALESCE(SUM(pg.biaya_denda), 0) as total_denda,
                COALESCE(SUM(t.total_biaya), 0) + COALESCE(SUM(pg.biaya_denda), 0) as total_pendapatan
              FROM transaksi_sewa t
              LEFT JOIN pengembalian pg ON t.id = pg.transaksi_id
              WHERE t.status = 'selesai'
                AND DATE_FORMAT(t.created_at, '%Y-%m') = :month
              GROUP BY DATE(t.created_at)
              ORDER BY tanggal DESC";
    
    $stmt = $db->prepare($query);
    $stmt->bindParam(':month', $month);
} else {
    $query = "SELECT 
                DATE_FORMAT(t.created_at, '%Y-%m') as bulan,
                COUNT(*) as jumlah_transaksi,
                COALESCE(SUM(t.total_biaya), 0) as total_biaya,
                COALESCE(SUM(pg.biaya_denda), 0) as total_denda,
                COALESCE(SUM(t.total_biaya), 0) + COALESCE(SUM(pg.biaya_denda), 0) as total_pendapatan
              FROM transaksi_sewa t
              LEFT JOIN pengembalian pg ON t.id = pg.transaksi_id
              WHERE t.status = 'selesai'
                AND DATE_FORMAT(t.created_at, '%Y') = :year
              GROUP BY DATE_FORMAT(t.created_at, '%Y-%m')
              ORDER BY bulan DESC";
    
    $stmt = $db->prepare($query);
    $stmt->bindParam(':year', $year);
}

$stmt->execute();
$income_data = $stmt->fetchAll(PDO::FETCH_ASSOC);

// Calculate totals
$totals = [
    'total_transaksi' => 0,
    'total_biaya' => 0,
    'total_denda' => 0,
    'total_pendapatan' => 0
];

foreach ($income_data as $data) {
    $totals['total_transaksi'] += $data['jumlah_transaksi'];
    $totals['total_biaya'] += $data['total_biaya'];
    $totals['total_denda'] += $data['total_denda'];
    $totals['total_pendapatan'] += $data['total_pendapatan'];
}

// Get years for filter
$years_query = "SELECT DISTINCT DATE_FORMAT(created_at, '%Y') as tahun 
                FROM transaksi_sewa 
                ORDER BY tahun DESC";
$years_stmt = $db->query($years_query);
$years = $years_stmt->fetchAll(PDO::FETCH_COLUMN, 0);
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Laporan Pendapatan - Rental Motor</title>
    <link rel="stylesheet" href="../../assets/css/style.css">
    <style>
        .income-summary {
            background: linear-gradient(135deg, #4caf50 0%, #2e7d32 100%);
            color: white;
            padding: 20px;
            border-radius: 10px;
            margin-bottom: 30px;
        }
        .income-stats {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(200px, 1fr));
            gap: 20px;
            text-align: center;
        }
        .income-item h2 {
            font-size: 2em;
            margin: 10px 0;
        }
        .table-income {
            font-size: 0.9em;
        }
        .table-income th {
            background: #4caf50;
            color: white;
        }
        .table-income tfoot {
            background: #f5f5f5;
            font-weight: bold;
        }
        @media print {
            .no-print { display: none; }
            .table-income { font-size: 0.8em; }
        }
    </style>
</head>
<body>
    <?php include '../../includes/header.php'; ?>
    <?php include '../../includes/sidebar.php'; ?>
    
    <div class="main-content">
        <div class="content-header">
            <h2>Laporan Pendapatan</h2>
            <a href="index.php" class="btn btn-secondary">Kembali</a>
        </div>
        
        <!-- Filter -->
        <div class="filter-container no-print">
            <form method="GET" class="filter-form">
                <div class="form-row">
                    <div class="form-group">
                        <label>Tahun</label>
                        <select name="year" class="form-control" onchange="this.form.submit()">
                            <?php foreach ($years as $y): ?>
                                <option value="<?= $y; ?>" <?= $year == $y ? 'selected' : ''; ?>>
                                    <?= $y; ?>
                                </option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                    <div class="form-group">
                        <label>Bulan (Opsional)</label>
                        <select name="month" class="form-control">
                            <option value="">Semua Bulan</option>
                            <?php for ($m = 1; $m <= 12; $m++): ?>
                                <?php $month_value = $year . '-' . str_pad($m, 2, '0', STR_PAD_LEFT); ?>
                                <option value="<?= $month_value; ?>" <?= $month == $month_value ? 'selected' : ''; ?>>
                                    <?= date('F', mktime(0, 0, 0, $m, 1)); ?>
                                </option>
                            <?php endfor; ?>
                        </select>
                    </div>
                </div>
                <button type="submit" class="btn btn-primary">Filter</button>
                <button type="button" class="btn btn-success" onclick="window.print()">
                    <i class="fas fa-print"></i> Cetak
                </button>
                <button type="button" class="btn btn-info" onclick="exportToExcel()">
                    <i class="fas fa-file-excel"></i> Excel
                </button>
            </form>
        </div>
        
        <!-- Income Summary -->
        <div class="income-summary">
            <h3>Ringkasan Pendapatan</h3>
            <p><?= $month ? date('F Y', strtotime($month . '-01')) : 'Tahun ' . $year; ?></p>
            
            <div class="income-stats">
                <div class="income-item">
                    <p>Total Transaksi</p>
                    <h2><?= $totals['total_transaksi']; ?></h2>
                </div>
                <div class="income-item">
                    <p>Total Biaya Sewa</p>
                    <h2>Rp <?= number_format($totals['total_biaya'], 0, ',', '.'); ?></h2>
                </div>
                <div class="income-item">
                    <p>Total Denda</p>
                    <h2>Rp <?= number_format($totals['total_denda'], 0, ',', '.'); ?></h2>
                </div>
                <div class="income-item">
                    <p>Total Pendapatan</p>
                    <h2>Rp <?= number_format($totals['total_pendapatan'], 0, ',', '.'); ?></h2>
                </div>
            </div>
        </div>
        
        <!-- Income Table -->
        <div class="data-table">
            <table class="table-income">
                <thead>
                    <tr>
                        <?php if ($month): ?>
                            <th>Tanggal</th>
                        <?php else: ?>
                            <th>Bulan</th>
                        <?php endif; ?>
                        <th>Jumlah Transaksi</th>
                        <th>Total Biaya Sewa</th>
                        <th>Total Denda</th>
                        <th>Total Pendapatan</th>
                    </tr>
                </thead>
                <tbody>
                    <?php if (count($income_data) > 0): ?>
                        <?php foreach ($income_data as $data): ?>
                        <tr>
                            <?php if ($month): ?>
                                <td><?= date('d/m/Y', strtotime($data['tanggal'])); ?></td>
                            <?php else: ?>
                                <td><?= date('F Y', strtotime($data['bulan'] . '-01')); ?></td>
                            <?php endif; ?>
                            <td><?= $data['jumlah_transaksi']; ?></td>
                            <td>Rp <?= number_format($data['total_biaya'], 0, ',', '.'); ?></td>
                            <td>Rp <?= number_format($data['total_denda'], 0, ',', '.'); ?></td>
                            <td><strong>Rp <?= number_format($data['total_pendapatan'], 0, ',', '.'); ?></strong></td>
                        </tr>
                        <?php endforeach; ?>
                    <?php else: ?>
                        <tr>
                            <td colspan="5" class="text-center">Tidak ada data pendapatan</td>
                        </tr>
                    <?php endif; ?>
                </tbody>
                <?php if (count($income_data) > 0): ?>
                <tfoot>
                    <tr>
                        <th>TOTAL</th>
                        <th><?= $totals['total_transaksi']; ?></th>
                        <th>Rp <?= number_format($totals['total_biaya'], 0, ',', '.'); ?></th>
                        <th>Rp <?= number_format($totals['total_denda'], 0, ',', '.'); ?></th>
                        <th>Rp <?= number_format($totals['total_pendapatan'], 0, ',', '.'); ?></th>
                    </tr>
                </tfoot>
                <?php endif; ?>
            </table>
        </div>
    </div>
    
    <script>
    function exportToExcel() {
        // Simple table export
        let table = document.querySelector('.table-income');
        let html = table.outerHTML;
        
        // Create blob and download
        let blob = new Blob([html], { type: 'application/vnd.ms-excel' });
        let url = URL.createObjectURL(blob);
        let a = document.createElement('a');
        a.href = url;
        a.download = 'pendapatan_<?= $month ?: $year; ?>.xls';
        document.body.appendChild(a);
        a.click();
        document.body.removeChild(a);
    }
    </script>
    
    <?php include '../../includes/footer.php'; ?>
</body>
</html>