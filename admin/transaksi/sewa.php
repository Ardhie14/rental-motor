<?php
require_once '../../config/session.php';
redirectIfNotLoggedIn();
redirectIfNotAdmin();

require_once '../../config/database.php';
$database = new Database();
$db = $database->getConnection();

// Get available kendaraan
$kendaraan_query = "SELECT * FROM kendaraan WHERE status = 'tersedia' ORDER BY merk, model";
$kendaraan_stmt = $db->query($kendaraan_query);
$kendaraan_list = $kendaraan_stmt->fetchAll(PDO::FETCH_ASSOC);

// Get pelanggan
$pelanggan_query = "SELECT * FROM pelanggan WHERE status = 'aktif' ORDER BY nama";
$pelanggan_stmt = $db->query($pelanggan_query);
$pelanggan_list = $pelanggan_stmt->fetchAll(PDO::FETCH_ASSOC);

if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    $pelanggan_id = $_POST['pelanggan_id'];
    $kendaraan_id = $_POST['kendaraan_id'];
    $tgl_sewa = $_POST['tgl_sewa'];
    $tgl_rencana_kembali = $_POST['tgl_rencana_kembali'];
    $deposit = $_POST['deposit'] ?? 0;
    
    // Calculate total days
    $date1 = new DateTime($tgl_sewa);
    $date2 = new DateTime($tgl_rencana_kembali);
    $interval = $date1->diff($date2);
    $total_hari = $interval->days + 1;
    
    // Get kendaraan price
    $price_query = "SELECT harga_sewa_perhari FROM kendaraan WHERE id = :id";
    $price_stmt = $db->prepare($price_query);
    $price_stmt->bindParam(':id', $kendaraan_id);
    $price_stmt->execute();
    $harga_per_hari = $price_stmt->fetchColumn();
    
    $total_biaya = $total_hari * $harga_per_hari;
    
    // Generate transaction code
    $kode_transaksi = 'TRX-' . date('Ymd') . '-' . str_pad(rand(1, 9999), 4, '0', STR_PAD_LEFT);
    
    try {
        $db->beginTransaction();
        
        // Insert transaction
        $insert_query = "INSERT INTO transaksi_sewa 
                        (kode_transaksi, pelanggan_id, kendaraan_id, tgl_sewa, 
                         tgl_rencana_kembali, total_hari, total_biaya, deposit, 
                         status, admin_id) 
                        VALUES (:kode, :pelanggan_id, :kendaraan_id, :tgl_sewa, 
                                :tgl_rencana_kembali, :total_hari, :total_biaya, 
                                :deposit, 'pending', :admin_id)";
        
        $insert_stmt = $db->prepare($insert_query);
        $insert_stmt->bindParam(':kode', $kode_transaksi);
        $insert_stmt->bindParam(':pelanggan_id', $pelanggan_id);
        $insert_stmt->bindParam(':kendaraan_id', $kendaraan_id);
        $insert_stmt->bindParam(':tgl_sewa', $tgl_sewa);
        $insert_stmt->bindParam(':tgl_rencana_kembali', $tgl_rencana_kembali);
        $insert_stmt->bindParam(':total_hari', $total_hari);
        $insert_stmt->bindParam(':total_biaya', $total_biaya);
        $insert_stmt->bindParam(':deposit', $deposit);
        $insert_stmt->bindParam(':admin_id', $_SESSION['user_id']);
        
        if ($insert_stmt->execute()) {
            // Update kendaraan status
            $update_kendaraan = "UPDATE kendaraan SET status = 'disewa' WHERE id = :id";
            $update_stmt = $db->prepare($update_kendaraan);
            $update_stmt->bindParam(':id', $kendaraan_id);
            $update_stmt->execute();
            
            $db->commit();
            
            $_SESSION['success'] = "Transaksi berhasil dibuat! Kode: " . $kode_transaksi;
            header("Location: index.php");
            exit();
        }
        
    } catch (Exception $e) {
        $db->rollBack();
        $error = "Gagal membuat transaksi: " . $e->getMessage();
    }
}
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Transaksi Sewa Baru - Rental Motor</title>
    <link rel="stylesheet" href="../../assets/css/style.css">
    <style>
        .summary-box {
            background: #f8f9fa;
            padding: 20px;
            border-radius: 10px;
            margin-top: 20px;
            border-left: 4px solid #d50000;
        }
        .summary-item {
            display: flex;
            justify-content: space-between;
            margin-bottom: 10px;
            padding-bottom: 10px;
            border-bottom: 1px solid #ddd;
        }
        .summary-total {
            font-size: 1.2em;
            font-weight: bold;
            color: #d50000;
        }
        .kendaraan-grid {
            display: grid;
            grid-template-columns: repeat(auto-fill, minmax(300px, 1fr));
            gap: 15px;
            margin-top: 10px;
        }
        .kendaraan-card {
            border: 2px solid #ddd;
            border-radius: 10px;
            padding: 15px;
            cursor: pointer;
            transition: all 0.3s;
        }
        .kendaraan-card:hover {
            border-color: #d50000;
            background: #ffebee;
        }
        .kendaraan-card.selected {
            border-color: #d50000;
            background: #ffebee;
        }
        .kendaraan-image {
            width: 100%;
            height: 150px;
            object-fit: cover;
            border-radius: 5px;
            margin-bottom: 10px;
        }
    </style>
    <script>
    function calculateTotal() {
        const tglSewa = document.getElementById('tgl_sewa').value;
        const tglKembali = document.getElementById('tgl_rencana_kembali').value;
        const hargaPerHari = parseFloat(document.getElementById('harga_per_hari').value) || 0;
        
        if (tglSewa && tglKembali) {
            const date1 = new Date(tglSewa);
            const date2 = new Date(tglKembali);
            const timeDiff = date2.getTime() - date1.getTime();
            const totalDays = Math.ceil(timeDiff / (1000 * 3600 * 24)) + 1;
            
            if (totalDays > 0) {
                document.getElementById('total_hari').value = totalDays;
                const totalBiaya = totalDays * hargaPerHari;
                document.getElementById('total_biaya').value = totalBiaya.toLocaleString('id-ID');
                document.getElementById('display_total').innerText = 'Rp ' + totalBiaya.toLocaleString('id-ID');
            }
        }
    }
    
    function selectKendaraan(id, merk, model, harga, foto) {
        document.getElementById('kendaraan_id').value = id;
        document.getElementById('harga_per_hari').value = harga;
        
        // Update display
        document.getElementById('selected_kendaraan').innerHTML = 
            `<strong>${merk} ${model}</strong><br>
             Harga: Rp ${parseFloat(harga).toLocaleString('id-ID')}/hari`;
        
        if (foto) {
            document.getElementById('selected_image').innerHTML = 
                `<img src="../../uploads/kendaraan/${foto}" class="kendaraan-image">`;
        }
        
        // Remove selection from all cards
        document.querySelectorAll('.kendaraan-card').forEach(card => {
            card.classList.remove('selected');
        });
        
        // Add selection to clicked card
        event.currentTarget.classList.add('selected');
        
        // Recalculate total
        calculateTotal();
    }
    </script>
</head>
<body>
    <?php include '../../includes/header.php'; ?>
    <?php include '../../includes/sidebar.php'; ?>
    
    <div class="main-content">
        <div class="content-header">
            <h2>Transaksi Sewa Baru</h2>
            <a href="index.php" class="btn btn-secondary">Kembali</a>
        </div>
        
        <div class="form-container">
            <?php if (isset($error)): ?>
                <div class="alert alert-danger"><?= $error; ?></div>
            <?php endif; ?>
            
            <form method="POST" id="transaksiForm">
                <div class="form-group">
                    <label>Pilih Pelanggan <span class="text-danger">*</span></label>
                    <select name="pelanggan_id" class="form-control" required>
                        <option value="">-- Pilih Pelanggan --</option>
                        <?php foreach ($pelanggan_list as $p): ?>
                        <option value="<?= $p['id']; ?>">
                            <?= $p['nama']; ?> (<?= $p['no_telepon']; ?>)
                        </option>
                        <?php endforeach; ?>
                    </select>
                </div>
                
                <div class="form-group">
                    <label>Pilih Kendaraan <span class="text-danger">*</span></label>
                    <input type="hidden" name="kendaraan_id" id="kendaraan_id" required>
                    <input type="hidden" id="harga_per_hari">
                    
                    <div class="kendaraan-grid">
                        <?php foreach ($kendaraan_list as $k): ?>
                        <div class="kendaraan-card" 
                             onclick="selectKendaraan(<?= $k['id']; ?>, '<?= $k['merk']; ?>', '<?= $k['model']; ?>', <?= $k['harga_sewa_perhari']; ?>, '<?= $k['foto_kendaraan']; ?>')">
                            <?php if (!empty($k['foto_kendaraan'])): ?>
                                <img src="../../uploads/kendaraan/<?= $k['foto_kendaraan']; ?>" 
                                     class="kendaraan-image">
                            <?php else: ?>
                                <img src="../../assets/images/no-image.jpg" class="kendaraan-image">
                            <?php endif; ?>
                            <h4><?= $k['merk']; ?> <?= $k['model']; ?></h4>
                            <p>Plat: <?= $k['plat_nomor']; ?></p>
                            <p>Harga: Rp <?= number_format($k['harga_sewa_perhari'], 0, ',', '.'); ?>/hari</p>
                            <p>Status: <span class="badge badge-success">Tersedia</span></p>
                        </div>
                        <?php endforeach; ?>
                    </div>
                    
                    <div id="selected_kendaraan" class="mt-3 p-3 bg-light rounded">
                        Belum ada kendaraan dipilih
                    </div>
                    <div id="selected_image"></div>
                </div>
                
                <div class="form-row">
                    <div class="form-group">
                        <label>Tanggal Sewa <span class="text-danger">*</span></label>
                        <input type="date" name="tgl_sewa" id="tgl_sewa" 
                               class="form-control" required 
                               min="<?= date('Y-m-d'); ?>"
                               onchange="calculateTotal()">
                    </div>
                    
                    <div class="form-group">
                        <label>Tanggal Rencana Kembali <span class="text-danger">*</span></label>
                        <input type="date" name="tgl_rencana_kembali" id="tgl_rencana_kembali" 
                               class="form-control" required
                               onchange="calculateTotal()">
                    </div>
                </div>
                
                <div class="summary-box">
                    <h4>Ringkasan Transaksi</h4>
                    <div class="summary-item">
                        <span>Total Hari:</span>
                        <span><input type="number" id="total_hari" readonly class="form-control-sm" style="width: 80px; text-align: center;"> hari</span>
                    </div>
                    <div class="summary-item">
                        <span>Harga per Hari:</span>
                        <span id="display_harga">Rp 0</span>
                    </div>
                    <div class="summary-item">
                        <span>Total Biaya:</span>
                        <span id="display_total">Rp 0</span>
                        <input type="hidden" id="total_biaya" name="total_biaya">
                    </div>
                    <div class="summary-item">
                        <label for="deposit">Deposit (Rp):</label>
                        <input type="number" name="deposit" id="deposit" 
                               class="form-control-sm" value="0" min="0">
                    </div>
                </div>
                
                <div class="form-group mt-4">
                    <button type="submit" class="btn btn-primary btn-lg">
                        <i class="fas fa-save"></i> Buat Transaksi
                    </button>
                    <button type="reset" class="btn btn-secondary">Reset</button>
                </div>
            </form>
        </div>
    </div>
    
    <?php include '../../includes/footer.php'; ?>
</body>
</html>