<?php
require_once '../../config/session.php';
redirectIfNotLoggedIn();
redirectIfNotAdmin();

require_once '../../config/database.php';
$database = new Database();
$db = $database->getConnection();

// Default filter: current month
$month = $_GET['month'] ?? date('Y-m');
$year = $_GET['year'] ?? date('Y');
$type = $_GET['type'] ?? 'monthly';

// Get statistics
$stats = [];

// Monthly income
$income_query = "SELECT COALESCE(SUM(total_biaya), 0) as total 
                 FROM transaksi_sewa 
                 WHERE status = 'selesai' 
                 AND DATE_FORMAT(created_at, '%Y-%m') = :month";
$income_stmt = $db->prepare($income_query);
$income_stmt->bindParam(':month', $month);
$income_stmt->execute();
$stats['monthly_income'] = $income_stmt->fetchColumn();

// Total transactions this month
$transaksi_query = "SELECT COUNT(*) as total 
                    FROM transaksi_sewa 
                    WHERE DATE_FORMAT(created_at, '%Y-%m') = :month";
$transaksi_stmt = $db->prepare($transaksi_query);
$transaksi_stmt->bindParam(':month', $month);
$transaksi_stmt->execute();
$stats['monthly_transactions'] = $transaksi_stmt->fetchColumn();

// Total customers
$customers_query = "SELECT COUNT(*) FROM pelanggan WHERE status = 'aktif'";
$customers_stmt = $db->query($customers_query);
$stats['total_customers'] = $customers_stmt->fetchColumn();

// Total vehicles
$vehicles_query = "SELECT COUNT(*) FROM kendaraan";
$vehicles_stmt = $db->query($vehicles_query);
$stats['total_vehicles'] = $vehicles_stmt->fetchColumn();

// Get monthly data for chart
$monthly_data_query = "SELECT 
                        DATE_FORMAT(created_at, '%Y-%m') as month,
                        COUNT(*) as transaction_count,
                        COALESCE(SUM(total_biaya), 0) as total_income
                       FROM transaksi_sewa 
                       WHERE status = 'selesai'
                       GROUP BY DATE_FORMAT(created_at, '%Y-%m')
                       ORDER BY month DESC
                       LIMIT 6";
$monthly_data_stmt = $db->query($monthly_data_query);
$monthly_data = $monthly_data_stmt->fetchAll(PDO::FETCH_ASSOC);

// Get top vehicles
$top_vehicles_query = "SELECT 
                         k.merk, k.model, k.plat_nomor,
                         COUNT(t.id) as rental_count,
                         COALESCE(SUM(t.total_biaya), 0) as total_income
                       FROM kendaraan k
                       LEFT JOIN transaksi_sewa t ON k.id = t.kendaraan_id
                       GROUP BY k.id
                       ORDER BY rental_count DESC
                       LIMIT 5";
$top_vehicles_stmt = $db->query($top_vehicles_query);
$top_vehicles = $top_vehicles_stmt->fetchAll(PDO::FETCH_ASSOC);

// Get recent transactions
$recent_query = "SELECT t.*, p.nama as pelanggan, k.merk, k.model 
                 FROM transaksi_sewa t
                 JOIN pelanggan p ON t.pelanggan_id = p.id
                 JOIN kendaraan k ON t.kendaraan_id = k.id
                 WHERE t.status = 'selesai'
                 ORDER BY t.created_at DESC
                 LIMIT 10";
$recent_stmt = $db->query($recent_query);
$recent_transactions = $recent_stmt->fetchAll(PDO::FETCH_ASSOC);
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Laporan - Rental Motor</title>
    <link rel="stylesheet" href="../../assets/css/style.css">
    <script src="https://cdn.jsdelivr.net/npm/chart.js"></script>
    <style>
        .report-header {
            background: linear-gradient(135deg, #4caf50 0%, #2e7d32 100%);
            color: white;
            padding: 20px;
            border-radius: 10px;
            margin-bottom: 30px;
        }
        .filter-container {
            background: white;
            padding: 20px;
            border-radius: 10px;
            margin-bottom: 20px;
            box-shadow: 0 2px 10px rgba(0,0,0,0.1);
        }
        .chart-container {
            background: white;
            padding: 20px;
            border-radius: 10px;
            margin-bottom: 20px;
            box-shadow: 0 2px 10px rgba(0,0,0,0.1);
        }
        .top-list {
            background: white;
            padding: 20px;
            border-radius: 10px;
            box-shadow: 0 2px 10px rgba(0,0,0,0.1);
        }
        .top-item {
            display: flex;
            justify-content: space-between;
            align-items: center;
            padding: 10px 0;
            border-bottom: 1px solid #eee;
        }
        .top-item:last-child {
            border-bottom: none;
        }
        .rank {
            font-size: 1.2em;
            font-weight: bold;
            color: #4caf50;
            width: 30px;
        }
        .vehicle-info {
            flex: 1;
            margin: 0 15px;
        }
        .stat-number {
            font-weight: bold;
            color: #333;
        }
    </style>
</head>
<body>
    <?php include '../../includes/header.php'; ?>
    <?php include '../../includes/sidebar.php'; ?>
    
    <div class="main-content">
        <div class="report-header">
            <h2>Laporan & Statistik</h2>
            <p>Analisis data dan performa rental motor</p>
        </div>
        
        <!-- Filter -->
        <div class="filter-container">
            <form method="GET" class="filter-form">
                <div class="form-row">
                    <div class="form-group">
                        <label>Bulan</label>
                        <input type="month" name="month" class="form-control" 
                               value="<?= $month; ?>">
                    </div>
                    <div class="form-group">
                        <label>Tahun</label>
                        <select name="year" class="form-control">
                            <?php for ($y = 2020; $y <= date('Y'); $y++): ?>
                                <option value="<?= $y; ?>" <?= $year == $y ? 'selected' : ''; ?>>
                                    <?= $y; ?>
                                </option>
                            <?php endfor; ?>
                        </select>
                    </div>
                    <div class="form-group">
                        <label>Tipe Laporan</label>
                        <select name="type" class="form-control">
                            <option value="monthly" <?= $type == 'monthly' ? 'selected' : ''; ?>>Bulanan</option>
                            <option value="yearly" <?= $type == 'yearly' ? 'selected' : ''; ?>>Tahunan</option>
                        </select>
                    </div>
                </div>
                <button type="submit" class="btn btn-primary">Filter</button>
                <a href="index.php" class="btn btn-secondary">Reset</a>
                <a href="transaksi.php?month=<?= $month; ?>" class="btn btn-info">Detail Transaksi</a>
                <a href="pendapatan.php?month=<?= $month; ?>" class="btn btn-success">Detail Pendapatan</a>
            </form>
        </div>
        
        <!-- Statistics Cards -->
        <div class="stats-container">
            <div class="stat-card">
                <p>Pendapatan Bulan Ini</p>
                <h3>Rp <?= number_format($stats['monthly_income'], 0, ',', '.'); ?></h3>
            </div>
            <div class="stat-card">
                <p>Transaksi Bulan Ini</p>
                <h3><?= $stats['monthly_transactions']; ?></h3>
            </div>
            <div class="stat-card">
                <p>Total Pelanggan</p>
                <h3><?= $stats['total_customers']; ?></h3>
            </div>
            <div class="stat-card">
                <p>Total Kendaraan</p>
                <h3><?= $stats['total_vehicles']; ?></h3>
            </div>
        </div>
        
        <!-- Charts -->
        <div class="chart-container">
            <h3>Grafik Pendapatan 6 Bulan Terakhir</h3>
            <canvas id="incomeChart" height="100"></canvas>
        </div>
        
        <div class="row">
            <div class="col-md-6">
                <div class="top-list">
                    <h3>5 Kendaraan Terpopuler</h3>
                    <?php foreach ($top_vehicles as $index => $vehicle): ?>
                        <div class="top-item">
                            <div class="rank">#<?= $index + 1; ?></div>
                            <div class="vehicle-info">
                                <strong><?= $vehicle['merk']; ?> <?= $vehicle['model']; ?></strong>
                                <p class="mb-0"><?= $vehicle['plat_nomor']; ?></p>
                            </div>
                            <div class="text-right">
                                <div class="stat-number"><?= $vehicle['rental_count']; ?>x</div>
                                <small>Rp <?= number_format($vehicle['total_income'], 0, ',', '.'); ?></small>
                            </div>
                        </div>
                    <?php endforeach; ?>
                </div>
            </div>
            
            <div class="col-md-6">
                <div class="top-list">
                    <h3>Transaksi Terbaru</h3>
                    <table class="table-sm">
                        <thead>
                            <tr>
                                <th>Kode</th>
                                <th>Pelanggan</th>
                                <th>Total</th>
                                <th>Tanggal</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php foreach ($recent_transactions as $trx): ?>
                                <tr>
                                    <td><?= substr($trx['kode_transaksi'], 0, 10); ?>...</td>
                                    <td><?= $trx['pelanggan']; ?></td>
                                    <td>Rp <?= number_format($trx['total_biaya'], 0, ',', '.'); ?></td>
                                    <td><?= date('d/m/Y', strtotime($trx['created_at'])); ?></td>
                                </tr>
                            <?php endforeach; ?>
                        </tbody>
                    </table>
                </div>
            </div>
        </div>
    </div>
    
    <script>
    // Prepare chart data
    const monthlyData = <?= json_encode(array_reverse($monthly_data)); ?>;
    
    const labels = monthlyData.map(item => {
        const date = new Date(item.month + '-01');
        return date.toLocaleDateString('id-ID', { month: 'short', year: 'numeric' });
    });
    
    const incomeData = monthlyData.map(item => item.total_income);
    const transactionData = monthlyData.map(item => item.transaction_count);
    
    // Create chart
    const ctx = document.getElementById('incomeChart').getContext('2d');
    const incomeChart = new Chart(ctx, {
        type: 'bar',
        data: {
            labels: labels,
            datasets: [
                {
                    label: 'Pendapatan',
                    data: incomeData,
                    backgroundColor: 'rgba(76, 175, 80, 0.6)',
                    borderColor: 'rgba(76, 175, 80, 1)',
                    borderWidth: 1,
                    yAxisID: 'y'
                },
                {
                    label: 'Jumlah Transaksi',
                    data: transactionData,
                    backgroundColor: 'rgba(33, 150, 243, 0.6)',
                    borderColor: 'rgba(33, 150, 243, 1)',
                    borderWidth: 1,
                    type: 'line',
                    yAxisID: 'y1'
                }
            ]
        },
        options: {
            responsive: true,
            interaction: {
                mode: 'index',
                intersect: false,
            },
            scales: {
                x: {
                    grid: {
                        display: false
                    }
                },
                y: {
                    type: 'linear',
                    display: true,
                    position: 'left',
                    title: {
                        display: true,
                        text: 'Pendapatan (Rp)'
                    },
                    ticks: {
                        callback: function(value) {
                            return 'Rp ' + value.toLocaleString('id-ID');
                        }
                    }
                },
                y1: {
                    type: 'linear',
                    display: true,
                    position: 'right',
                    title: {
                        display: true,
                        text: 'Jumlah Transaksi'
                    },
                    grid: {
                        drawOnChartArea: false,
                    },
                }
            },
            plugins: {
                tooltip: {
                    callbacks: {
                        label: function(context) {
                            let label = context.dataset.label || '';
                            if (label) {
                                label += ': ';
                            }
                            if (context.datasetIndex === 0) {
                                label += 'Rp ' + context.parsed.y.toLocaleString('id-ID');
                            } else {
                                label += context.parsed.y + ' transaksi';
                            }
                            return label;
                        }
                    }
                }
            }
        }
    });
    </script>
    
    <?php include '../../includes/footer.php'; ?>
</body>
</html>