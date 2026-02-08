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

// Get filter parameters
$search = $_GET['search'] ?? '';
$merk = $_GET['merk'] ?? '';
$harga_min = $_GET['harga_min'] ?? '';
$harga_max = $_GET['harga_max'] ?? '';
$tahun = $_GET['tahun'] ?? '';

// Build query for available vehicles
$query = "SELECT * FROM kendaraan WHERE status = 'tersedia'";
$params = [];

if (!empty($search)) {
    $query .= " AND (merk LIKE :search OR model LIKE :search OR plat_nomor LIKE :search)";
    $params[':search'] = "%$search%";
}

if (!empty($merk)) {
    $query .= " AND merk = :merk";
    $params[':merk'] = $merk;
}

if (!empty($tahun)) {
    $query .= " AND tahun = :tahun";
    $params[':tahun'] = $tahun;
}

if (!empty($harga_min)) {
    $query .= " AND harga_sewa_perhari >= :harga_min";
    $params[':harga_min'] = $harga_min;
}

if (!empty($harga_max)) {
    $query .= " AND harga_sewa_perhari <= :harga_max";
    $params[':harga_max'] = $harga_max;
}

$query .= " ORDER BY merk, model";

$stmt = $db->prepare($query);
foreach ($params as $key => $value) {
    $stmt->bindValue($key, $value);
}
$stmt->execute();
$kendaraan_list = $stmt->fetchAll(PDO::FETCH_ASSOC);

// Get distinct values for filters
$merk_list = $db->query("SELECT DISTINCT merk FROM kendaraan WHERE merk != '' ORDER BY merk")->fetchAll(PDO::FETCH_COLUMN);
$tahun_list = $db->query("SELECT DISTINCT tahun FROM kendaraan WHERE tahun != '' ORDER BY tahun DESC")->fetchAll(PDO::FETCH_COLUMN);
$min_price = $db->query("SELECT MIN(harga_sewa_perhari) FROM kendaraan")->fetchColumn();
$max_price = $db->query("SELECT MAX(harga_sewa_perhari) FROM kendaraan")->fetchColumn();

// Get user data for booking
$user_id = $_SESSION['user_id'];
$user_query = "SELECT p.* FROM pelanggan p JOIN users u ON p.user_id = u.id WHERE u.id = :user_id";
$user_stmt = $db->prepare($user_query);
$user_stmt->bindParam(':user_id', $user_id);
$user_stmt->execute();
$user_data = $user_stmt->fetch(PDO::FETCH_ASSOC);
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Sewa Motor - Rental Motor</title>
    <link rel="stylesheet" href="../assets/css/style.css">
    <style>
        .hero-section {
            background: linear-gradient(rgba(213, 0, 0, 0.9), rgba(183, 28, 28, 0.9)),
                        url('../assets/images/hero-rental.jpg');
            background-size: cover;
            background-position: center;
            color: white;
            padding: 60px 20px;
            text-align: center;
            border-radius: 15px;
            margin-bottom: 30px;
        }
        .filter-sidebar {
            background: white;
            padding: 25px;
            border-radius: 10px;
            box-shadow: 0 3px 10px rgba(0,0,0,0.1);
            margin-bottom: 30px;
        }
        .filter-group {
            margin-bottom: 20px;
        }
        .filter-group label {
            display: block;
            margin-bottom: 8px;
            font-weight: bold;
            color: #333;
        }
        .price-slider {
            width: 100%;
            margin: 15px 0;
        }
        .price-display {
            display: flex;
            justify-content: space-between;
            font-size: 0.9em;
            color: #666;
        }
        .vehicles-grid {
            display: grid;
            grid-template-columns: repeat(auto-fill, minmax(300px, 1fr));
            gap: 25px;
        }
        .vehicle-card {
            background: white;
            border-radius: 10px;
            overflow: hidden;
            box-shadow: 0 3px 10px rgba(0,0,0,0.1);
            transition: all 0.3s ease;
            border: 2px solid transparent;
        }
        .vehicle-card:hover {
            transform: translateY(-5px);
            box-shadow: 0 8px 20px rgba(0,0,0,0.15);
            border-color: #d50000;
        }
        .vehicle-image {
            width: 100%;
            height: 200px;
            object-fit: cover;
        }
        .vehicle-info {
            padding: 20px;
        }
        .vehicle-title {
            margin: 0 0 10px 0;
            color: #333;
        }
        .vehicle-specs {
            display: flex;
            flex-wrap: wrap;
            gap: 10px;
            margin-bottom: 15px;
        }
        .spec-item {
            display: flex;
            align-items: center;
            color: #666;
            font-size: 0.9em;
        }
        .spec-item i {
            margin-right: 5px;
            color: #d50000;
        }
        .vehicle-price {
            display: flex;
            justify-content: space-between;
            align-items: center;
            margin-top: 15px;
            padding-top: 15px;
            border-top: 1px solid #eee;
        }
        .price {
            font-size: 1.3em;
            font-weight: bold;
            color: #d50000;
        }
        .status-badge {
            background: #4caf50;
            color: white;
            padding: 5px 10px;
            border-radius: 20px;
            font-size: 0.8em;
            font-weight: bold;
        }
        .modal-overlay {
            display: none;
            position: fixed;
            top: 0;
            left: 0;
            width: 100%;
            height: 100%;
            background: rgba(0,0,0,0.7);
            z-index: 1000;
            align-items: center;
            justify-content: center;
        }
        .booking-modal {
            background: white;
            border-radius: 15px;
            width: 90%;
            max-width: 600px;
            max-height: 90vh;
            overflow-y: auto;
            animation: slideIn 0.3s ease;
        }
        @keyframes slideIn {
            from { transform: translateY(-50px); opacity: 0; }
            to { transform: translateY(0); opacity: 1; }
        }
        .modal-header {
            background: #d50000;
            color: white;
            padding: 20px;
            border-radius: 15px 15px 0 0;
            display: flex;
            justify-content: space-between;
            align-items: center;
        }
        .close-modal {
            background: none;
            border: none;
            color: white;
            font-size: 24px;
            cursor: pointer;
        }
        .modal-body {
            padding: 30px;
        }
        .vehicle-summary {
            display: flex;
            align-items: center;
            margin-bottom: 20px;
            padding-bottom: 20px;
            border-bottom: 1px solid #eee;
        }
        .summary-image {
            width: 120px;
            height: 80px;
            object-fit: cover;
            border-radius: 5px;
            margin-right: 20px;
        }
        .date-picker {
            display: grid;
            grid-template-columns: 1fr 1fr;
            gap: 20px;
        }
        .calculation-result {
            background: #f8f9fa;
            padding: 20px;
            border-radius: 10px;
            margin: 20px 0;
            border-left: 4px solid #d50000;
        }
        .calc-item {
            display: flex;
            justify-content: space-between;
            margin-bottom: 10px;
            padding-bottom: 10px;
            border-bottom: 1px solid #ddd;
        }
        .calc-total {
            font-size: 1.2em;
            font-weight: bold;
            color: #d50000;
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
    </style>
</head>
<body>
    <?php include '../includes/header.php'; ?>
    
    <div class="user-container">
        <!-- Hero Section -->
        <div class="hero-section">
            <h1>Sewa Motor Terbaik</h1>
            <p>Temukan motor impian Anda dengan harga terbaik</p>
            <div class="mt-4">
                <span class="badge bg-light text-dark me-2">
                    <i class="fas fa-check"></i> Terawat
                </span>
                <span class="badge bg-light text-dark me-2">
                    <i class="fas fa-shield-alt"></i> Asuransi
                </span>
                <span class="badge bg-light text-dark">
                    <i class="fas fa-headset"></i> 24/7 Support
                </span>
            </div>
        </div>
        
        <div class="row">
            <!-- Filter Sidebar -->
            <div class="col-md-3">
                <div class="filter-sidebar">
                    <h4><i class="fas fa-filter"></i> Filter Pencarian</h4>
                    
                    <form method="GET" id="filterForm">
                        <div class="filter-group">
                            <label><i class="fas fa-search"></i> Cari</label>
                            <input type="text" name="search" class="form-control" 
                                   placeholder="Merk, model, plat..." value="<?= htmlspecialchars($search); ?>">
                        </div>
                        
                        <div class="filter-group">
                            <label><i class="fas fa-tag"></i> Merk</label>
                            <select name="merk" class="form-control" onchange="document.getElementById('filterForm').submit()">
                                <option value="">Semua Merk</option>
                                <?php foreach ($merk_list as $m): ?>
                                    <option value="<?= $m; ?>" <?= $merk == $m ? 'selected' : ''; ?>>
                                        <?= $m; ?>
                                    </option>
                                <?php endforeach; ?>
                            </select>
                        </div>
                        
                        <div class="filter-group">
                            <label><i class="fas fa-calendar"></i> Tahun</label>
                            <select name="tahun" class="form-control" onchange="document.getElementById('filterForm').submit()">
                                <option value="">Semua Tahun</option>
                                <?php foreach ($tahun_list as $t): ?>
                                    <option value="<?= $t; ?>" <?= $tahun == $t ? 'selected' : ''; ?>>
                                        <?= $t; ?>
                                    </option>
                                <?php endforeach; ?>
                            </select>
                        </div>
                        
                        <div class="filter-group">
                            <label><i class="fas fa-money-bill-wave"></i> Harga per Hari</label>
                            <div class="price-display">
                                <span id="minPriceDisplay">Rp <?= number_format($harga_min ?: $min_price, 0, ',', '.'); ?></span>
                                <span id="maxPriceDisplay">Rp <?= number_format($harga_max ?: $max_price, 0, ',', '.'); ?></span>
                            </div>
                            <input type="range" class="price-slider" min="<?= $min_price; ?>" 
                                   max="<?= $max_price; ?>" step="5000" id="priceRange"
                                   onchange="updatePriceDisplay(this.value)">
                            <input type="hidden" name="harga_min" id="hargaMin" value="<?= $harga_min; ?>">
                            <input type="hidden" name="harga_max" id="hargaMax" value="<?= $harga_max; ?>">
                        </div>
                        
                        <div class="filter-buttons">
                            <button type="submit" class="btn btn-primary btn-block">
                                <i class="fas fa-filter"></i> Terapkan Filter
                            </button>
                            <a href="kendaraan.php" class="btn btn-secondary btn-block mt-2">
                                <i class="fas fa-redo"></i> Reset
                            </a>
                        </div>
                    </form>
                </div>
                
                <!-- User Info -->
                <?php if ($user_data): ?>
                <div class="filter-sidebar mt-3">
                    <h4><i class="fas fa-user-check"></i> Status Anda</h4>
                    <div class="info-item">
                        <label>Status Membership</label>
                        <p>
                            <span class="badge badge-success">AKTIF</span>
                        </p>
                    </div>
                    <div class="info-item">
                        <label>KTP Terverifikasi</label>
                        <p>
                            <?php if (!empty($user_data['foto_ktp'])): ?>
                                <span class="badge badge-success"><i class="fas fa-check"></i> Sudah</span>
                            <?php else: ?>
                                <span class="badge badge-warning"><i class="fas fa-exclamation"></i> Belum</span>
                                <small class="d-block text-muted mt-1">Upload KTP di halaman profil</small>
                            <?php endif; ?>
                        </p>
                    </div>
                </div>
                <?php endif; ?>
            </div>
            
            <!-- Vehicles Grid -->
            <div class="col-md-9">
                <div class="d-flex justify-content-between align-items-center mb-4">
                    <h3>
                        <i class="fas fa-motorcycle"></i> 
                        <?= count($kendaraan_list); ?> Motor Tersedia
                    </h3>
                    <div class="text-muted">
                        <?php if ($search || $merk || $harga_min || $harga_max || $tahun): ?>
                            Hasil filter aktif
                        <?php endif; ?>
                    </div>
                </div>
                
                <?php if (count($kendaraan_list) > 0): ?>
                    <div class="vehicles-grid">
                        <?php foreach ($kendaraan_list as $kendaraan): ?>
                        <div class="vehicle-card">
                            <?php if (!empty($kendaraan['foto_kendaraan'])): ?>
                                <img src="../uploads/kendaraan/<?= $kendaraan['foto_kendaraan']; ?>" 
                                     alt="<?= $kendaraan['merk']; ?>" class="vehicle-image">
                            <?php else: ?>
                                <img src="../assets/images/no-image.jpg" alt="No Image" class="vehicle-image">
                            <?php endif; ?>
                            
                            <div class="vehicle-info">
                                <h4 class="vehicle-title">
                                    <?= $kendaraan['merk']; ?> <?= $kendaraan['model']; ?>
                                </h4>
                                
                                <div class="vehicle-specs">
                                    <span class="spec-item">
                                        <i class="fas fa-calendar"></i> <?= $kendaraan['tahun']; ?>
                                    </span>
                                    <span class="spec-item">
                                        <i class="fas fa-palette"></i> <?= $kendaraan['warna']; ?>
                                    </span>
                                    <span class="spec-item">
                                        <i class="fas fa-tag"></i> <?= $kendaraan['plat_nomor']; ?>
                                    </span>
                                </div>
                                
                                <?php if (!empty($kendaraan['deskripsi'])): ?>
                                    <p class="vehicle-description">
                                        <?= substr($kendaraan['deskripsi'], 0, 100); ?>...
                                    </p>
                                <?php endif; ?>
                                
                                <div class="vehicle-price">
                                    <div class="price">
                                        Rp <?= number_format($kendaraan['harga_sewa_perhari'], 0, ',', '.'); ?>/hari
                                    </div>
                                    <span class="status-badge">
                                        <i class="fas fa-check"></i> Tersedia
                                    </span>
                                </div>
                                
                                <button class="btn btn-primary btn-block mt-3" 
                                        onclick="showBookingModal(<?= htmlspecialchars(json_encode($kendaraan)); ?>)">
                                    <i class="fas fa-calendar-plus"></i> Sewa Sekarang
                                </button>
                            </div>
                        </div>
                        <?php endforeach; ?>
                    </div>
                <?php else: ?>
                    <div class="empty-state">
                        <i class="fas fa-search"></i>
                        <h4>Motor tidak ditemukan</h4>
                        <p>Coba gunakan filter yang berbeda atau cari dengan kata kunci lain</p>
                        <a href="kendaraan.php" class="btn btn-primary mt-3">
                            <i class="fas fa-redo"></i> Reset Pencarian
                        </a>
                    </div>
                <?php endif; ?>
            </div>
        </div>
    </div>
    
    <!-- Booking Modal -->
    <div id="bookingModal" class="modal-overlay">
        <div class="booking-modal">
            <div class="modal-header">
                <h3 class="mb-0"><i class="fas fa-calendar-plus"></i> Form Penyewaan</h3>
                <button class="close-modal" onclick="closeBookingModal()">&times;</button>
            </div>
            
            <div class="modal-body">
                <div id="modalContent">
                    <!-- Content will be loaded here -->
                </div>
            </div>
        </div>
    </div>
    
    <script>
    // Price slider functionality
    function updatePriceDisplay(value) {
        const minPrice = <?= $min_price; ?>;
        const maxPrice = <?= $max_price; ?>;
        const range = document.getElementById('priceRange');
        
        document.getElementById('minPriceDisplay').textContent = 
            'Rp ' + parseInt(minPrice).toLocaleString('id-ID');
        document.getElementById('maxPriceDisplay').textContent = 
            'Rp ' + parseInt(value).toLocaleString('id-ID');
        
        document.getElementById('hargaMin').value = minPrice;
        document.getElementById('hargaMax').value = value;
    }
    
    // Initialize price display
    document.addEventListener('DOMContentLoaded', function() {
        const hargaMax = <?= $harga_max ?: $max_price; ?>;
        document.getElementById('priceRange').value = hargaMax;
        document.getElementById('maxPriceDisplay').textContent = 
            'Rp ' + parseInt(hargaMax).toLocaleString('id-ID');
    });
    
    // Booking modal functionality
    function showBookingModal(kendaraan) {
        const modal = document.getElementById('bookingModal');
        const content = document.getElementById('modalContent');
        
        // Check if user has uploaded KTP
        const hasKTP = <?= !empty($user_data['foto_ktp']) ? 'true' : 'false'; ?>;
        
        if (!hasKTP) {
            content.innerHTML = `
                <div class="alert alert-warning">
                    <h4><i class="fas fa-exclamation-triangle"></i> Perhatian!</h4>
                    <p>Anda belum mengupload foto KTP. Untuk menyewa motor, Anda perlu melengkapi data KTP terlebih dahulu.</p>
                    <div class="mt-3">
                        <a href="profile.php#edit" class="btn btn-primary">
                            <i class="fas fa-id-card"></i> Lengkapi Profil
                        </a>
                        <button onclick="closeBookingModal()" class="btn btn-secondary">
                            <i class="fas fa-times"></i> Tutup
                        </button>
                    </div>
                </div>
            `;
        } else {
            const tomorrow = new Date();
            tomorrow.setDate(tomorrow.getDate() + 1);
            const maxDate = new Date();
            maxDate.setDate(maxDate.getDate() + 30);
            
            content.innerHTML = `
                <div class="vehicle-summary">
                    <img src="${kendaraan.foto_kendaraan ? '../uploads/kendaraan/' + kendaraan.foto_kendaraan : '../assets/images/no-image.jpg'}" 
                         class="summary-image">
                    <div>
                        <h4>${kendaraan.merk} ${kendaraan.model}</h4>
                        <p class="mb-1">Plat: ${kendaraan.plat_nomor}</p>
                        <p class="mb-1">Harga: Rp ${parseInt(kendaraan.harga_sewa_perhari).toLocaleString('id-ID')}/hari</p>
                    </div>
                </div>
                
                <form id="bookingForm" action="process_booking.php" method="POST">
                    <input type="hidden" name="kendaraan_id" value="${kendaraan.id}">
                    <input type="hidden" name="harga_per_hari" value="${kendaraan.harga_sewa_perhari}">
                    
                    <div class="date-picker">
                        <div class="form-group">
                            <label>Tanggal Sewa *</label>
                            <input type="date" name="tgl_sewa" id="tglSewa" 
                                   class="form-control" required
                                   min="${new Date().toISOString().split('T')[0]}"
                                   max="${maxDate.toISOString().split('T')[0]}"
                                   onchange="calculateTotal()">
                        </div>
                        
                        <div class="form-group">
                            <label>Tanggal Kembali *</label>
                            <input type="date" name="tgl_rencana_kembali" id="tglKembali"
                                   class="form-control" required
                                   min="${tomorrow.toISOString().split('T')[0]}"
                                   max="${maxDate.toISOString().split('T')[0]}"
                                   onchange="calculateTotal()">
                        </div>
                    </div>
                    
                    <div class="calculation-result">
                        <h5>Ringkasan Biaya</h5>
                        <div class="calc-item">
                            <span>Harga per Hari:</span>
                            <span>Rp ${parseInt(kendaraan.harga_sewa_perhari).toLocaleString('id-ID')}</span>
                        </div>
                        <div class="calc-item">
                            <span>Durasi Sewa:</span>
                            <span id="durasiDisplay">0 hari</span>
                            <input type="hidden" name="total_hari" id="totalHari">
                        </div>
                        <div class="calc-item">
                            <span>Deposit:</span>
                            <span>Rp ${parseInt(kendaraan.harga_sewa_perhari * 2).toLocaleString('id-ID')}</span>
                            <input type="hidden" name="deposit" value="${kendaraan.harga_sewa_perhari * 2}">
                        </div>
                        <div class="calc-item calc-total">
                            <span>Total Biaya:</span>
                            <span id="totalBiayaDisplay">Rp 0</span>
                            <input type="hidden" name="total_biaya" id="totalBiaya">
                        </div>
                    </div>
                    
                    <div class="form-group">
                        <label>Catatan (Opsional)</label>
                        <textarea name="catatan" class="form-control" rows="3" 
                                  placeholder="Tulis permintaan khusus jika ada..."></textarea>
                    </div>
                    
                    <div class="alert alert-info">
                        <i class="fas fa-info-circle"></i> 
                        <strong>Syarat & Ketentuan:</strong>
                        <ul class="mb-0 mt-2">
                            <li>Deposit akan dikembalikan setelah pengembalian motor</li>
                            <li>Denda keterlambatan 20% dari harga sewa per hari</li>
                            <li>Pastikan SIM dan KTP dibawa saat pengambilan motor</li>
                        </ul>
                    </div>
                    
                    <div class="text-right">
                        <button type="button" class="btn btn-secondary" onclick="closeBookingModal()">
                            <i class="fas fa-times"></i> Batal
                        </button>
                        <button type="submit" class="btn btn-primary">
                            <i class="fas fa-paper-plane"></i> Ajukan Sewa
                        </button>
                    </div>
                </form>
            `;
            
            // Initialize date pickers
            const today = new Date();
            const nextDay = new Date(today);
            nextDay.setDate(today.getDate() + 1);
            
            document.getElementById('tglSewa').value = today.toISOString().split('T')[0];
            document.getElementById('tglKembali').value = nextDay.toISOString().split('T')[0];
            calculateTotal();
        }
        
        modal.style.display = 'flex';
    }
    
    function closeBookingModal() {
        document.getElementById('bookingModal').style.display = 'none';
    }
    
    // Close modal when clicking outside
    document.getElementById('bookingModal').addEventListener('click', function(e) {
        if (e.target === this) {
            closeBookingModal();
        }
    });
    
    // Calculate booking total
    function calculateTotal() {
        const tglSewa = document.getElementById('tglSewa');
        const tglKembali = document.getElementById('tglKembali');
        const hargaPerHari = <?= $kendaraan_list[0]['harga_sewa_perhari'] ?? 0; ?>;
        
        if (tglSewa && tglKembali && tglSewa.value && tglKembali.value) {
            const date1 = new Date(tglSewa.value);
            const date2 = new Date(tglKembali.value);
            const timeDiff = date2.getTime() - date1.getTime();
            const totalDays = Math.max(1, Math.ceil(timeDiff / (1000 * 3600 * 24)));
            
            if (totalDays > 0 && !isNaN(totalDays)) {
                document.getElementById('durasiDisplay').textContent = totalDays + ' hari';
                document.getElementById('totalHari').value = totalDays;
                
                const totalBiaya = totalDays * hargaPerHari;
                document.getElementById('totalBiayaDisplay').textContent = 
                    'Rp ' + totalBiaya.toLocaleString('id-ID');
                document.getElementById('totalBiaya').value = totalBiaya;
            }
        }
    }
    
    // Prevent form submission if dates are invalid
    document.addEventListener('submit', function(e) {
        if (e.target.id === 'bookingForm') {
            const tglSewa = document.getElementById('tglSewa').value;
            const tglKembali = document.getElementById('tglKembali').value;
            
            if (!tglSewa || !tglKembali) {
                e.preventDefault();
                alert('Harap isi tanggal sewa dan tanggal kembali!');
                return;
            }
            
            if (new Date(tglKembali) <= new Date(tglSewa)) {
                e.preventDefault();
                alert('Tanggal kembali harus setelah tanggal sewa!');
                return;
            }
            
            // Show confirmation
            if (!confirm('Ajukan penyewaan motor ini?')) {
                e.preventDefault();
            }
        }
    });
    </script>
    
    <?php include '../includes/footer.php'; ?>
</body>
</html>