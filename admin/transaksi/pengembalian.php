<?php
require_once '../../config/session.php';
redirectIfNotLoggedIn();
redirectIfNotAdmin();

require_once '../../config/database.php';
$database = new Database();
$db = $database->getConnection();

// Get transaction ID from URL if exists
$transaksi_id = $_GET['transaksi_id'] ?? 0;

if ($transaksi_id) {
    // Get transaction details
    $query = "SELECT t.*, p.nama as nama_pelanggan, k.merk, k.model, k.plat_nomor, 
              k.harga_sewa_perhari
              FROM transaksi_sewa t
              JOIN pelanggan p ON t.pelanggan_id = p.id
              JOIN kendaraan k ON t.kendaraan_id = k.id
              WHERE t.id = :id AND t.status = 'aktif'";
    
    $stmt = $db->prepare($query);
    $stmt->bindParam(':id', $transaksi_id);
    $stmt->execute();
    $transaksi = $stmt->fetch(PDO::FETCH_ASSOC);
    
    if (!$transaksi) {
        $_SESSION['error'] = "Transaksi tidak ditemukan atau tidak aktif!";
        header("Location: index.php");
        exit();
    }
}

if ($_SERVER['REQUEST_METHOD'] == 'POST' && isset($_POST['transaksi_id'])) {
    $transaksi_id = $_POST['transaksi_id'];
    $tgl_actual_kembali = $_POST['tgl_actual_kembali'];
    $keterlambatan_hari = $_POST['keterlambatan_hari'] ?? 0;
    $biaya_denda = $_POST['biaya_denda'] ?? 0;
    $alasan_denda = $_POST['alasan_denda'] ?? '';
    $kondisi_kendaraan = $_POST['kondisi_kendaraan'] ?? '';
    $deposit_dikembalikan = $_POST['deposit_dikembalikan'] ?? 0;
    
    try {
        $db->beginTransaction();
        
        // Insert pengembalian
        $insert_query = "INSERT INTO pengembalian 
                        (transaksi_id, tgl_actual_kembali, keterlambatan_hari, 
                         biaya_denda, alasan_denda, kondisi_kendaraan, 
                         deposit_dikembalikan, admin_id) 
                        VALUES (:transaksi_id, :tgl_actual_kembali, :keterlambatan_hari, 
                                :biaya_denda, :alasan_denda, :kondisi_kendaraan, 
                                :deposit_dikembalikan, :admin_id)";
        
        $insert_stmt = $db->prepare($insert_query);
        $insert_stmt->bindParam(':transaksi_id', $transaksi_id);
        $insert_stmt->bindParam(':tgl_actual_kembali', $tgl_actual_kembali);
        $insert_stmt->bindParam(':keterlambatan_hari', $keterlambatan_hari);
        $insert_stmt->bindParam(':biaya_denda', $biaya_denda);
        $insert_stmt->bindParam(':alasan_denda', $alasan_denda);
        $insert_stmt->bindParam(':kondisi_kendaraan', $kondisi_kendaraan);
        $insert_stmt->bindParam(':deposit_dikembalikan', $deposit_dikembalikan);
        $insert_stmt->bindParam(':admin_id', $_SESSION['user_id']);
        
        if ($insert_stmt->execute()) {
            // Update transaction status
            $update_transaksi = "UPDATE transaksi_sewa SET status = 'selesai' WHERE id = :id";
            $update_stmt = $db->prepare($update_transaksi);
            $update_stmt->bindParam(':id', $transaksi_id);
            $update_stmt->execute();
            
            // Update kendaraan status
            $get_kendaraan = "SELECT kendaraan_id FROM transaksi_sewa WHERE id = :id";
            $get_stmt = $db->prepare($get_kendaraan);
            $get_stmt->bindParam(':id', $transaksi_id);
            $get_stmt->execute();
            $kendaraan_id = $get_stmt->fetchColumn();
            
            $update_kendaraan = "UPDATE kendaraan SET status = 'tersedia' WHERE id = :id";
            $update_k_stmt = $db->prepare($update_kendaraan);
            $update_k_stmt->bindParam(':id', $kendaraan_id);
            $update_k_stmt->execute();
            
            // Insert denda if exists
            if ($biaya_denda > 0) {
                $denda_query = "INSERT INTO denda (transaksi_id, jenis, biaya_denda, alasan) 
                               VALUES (:transaksi_id, 'keterlambatan', :biaya_denda, :alasan)";
                $denda_stmt = $db->prepare($denda_query);
                $denda_stmt->bindParam(':transaksi_id', $transaksi_id);
                $denda_stmt->bindParam(':biaya_denda', $biaya_denda);
                $denda_stmt->bindParam(':alasan', $alasan_denda);
                $denda_stmt->execute();
            }
            
            $db->commit();
            
            $_SESSION['success'] = "Pengembalian berhasil diproses!";
            header("Location: index.php");
            exit();
        }
        
    } catch (Exception $e) {
        $db->rollBack();
        $error = "Gagal memproses pengembalian: " . $e->getMessage();
    }
}
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Pengembalian Kendaraan - Rental Motor</title>
    <link rel="stylesheet" href="../../assets/css/style.css">
    <style>
        .transaction-info {
            background: #e3f2fd;
            padding: 20px;
            border-radius: 10px;
            margin-bottom: 30px;
            border-left: 4px solid #2196f3;
        }
        .calculation-box {
            background: #f3e5f5;
            padding: 20px;
            border-radius: 10px;
            margin-top: 20px;
            border-left: 4px solid #9c27b0;
        }
        .form-check {
            margin-bottom: 10px;
        }
        .form-check-label {
            margin-left: 5px;
        }
    </style>
    <script>
    function calculateLateFee() {
        const tglRencana = new Date(document.getElementById('tgl_rencana').value);
        const tglActual = new Date(document.getElementById('tgl_actual_kembali').value);
        const hargaPerHari = parseFloat(document.getElementById('harga_per_hari').value) || 0;
        const dendaPerHari = hargaPerHari * 0.2; // 20% dari harga sewa per hari
        
        // Calculate days difference
        const timeDiff = tglActual.getTime() - tglRencana.getTime();
        const daysLate = Math.max(0, Math.ceil(timeDiff / (1000 * 3600 * 24)));
        
        document.getElementById('keterlambatan_hari').value = daysLate;
        document.getElementById('display_keterlambatan').innerText = daysLate + ' hari';
        
        // Calculate late fee
        const lateFee = daysLate * dendaPerHari;
        document.getElementById('biaya_denda').value = lateFee;
        document.getElementById('display_denda').innerText = 'Rp ' + lateFee.toLocaleString('id-ID');
        
        // Calculate deposit to return
        const totalDeposit = parseFloat(document.getElementById('total_deposit').value) || 0;
        const depositToReturn = totalDeposit - lateFee;
        document.getElementById('deposit_dikembalikan').value = depositToReturn;
        document.getElementById('display_deposit_kembali').innerText = 'Rp ' + depositToReturn.toLocaleString('id-ID');
    }
    
    function searchTransaction() {
        const kode = document.getElementById('search_kode').value;
        if (kode) {
            window.location.href = 'pengembalian.php?kode=' + encodeURIComponent(kode);
        }
    }
    </script>
</head>
<body>
    <?php include '../../includes/header.php'; ?>
    <?php include '../../includes/sidebar.php'; ?>
    
    <div class="main-content">
        <div class="content-header">
            <h2>Pengembalian Kendaraan</h2>
            <a href="index.php" class="btn btn-secondary">Kembali</a>
        </div>
        
        <?php if (isset($error)): ?>
            <div class="alert alert-danger"><?= $error; ?></div>
        <?php endif; ?>
        
        <?php if (!isset($transaksi)): ?>
        <!-- Search Form -->
        <div class="form-container">
            <h3>Cari Transaksi Aktif</h3>
            <div class="form-group">
                <label>Masukkan Kode Transaksi atau Plat Nomor:</label>
                <div class="input-group">
                    <input type="text" id="search_kode" class="form-control" 
                           placeholder="Contoh: TRX-20231215-0001">
                    <button type="button" class="btn btn-primary" onclick="searchTransaction()">
                        <i class="fas fa-search"></i> Cari
                    </button>
                </div>
            </div>
            
            <h4 class="mt-4">Atau pilih dari daftar transaksi aktif:</h4>
            <?php
            $active_query = "SELECT t.*, p.nama, k.merk, k.model, k.plat_nomor 
                            FROM transaksi_sewa t
                            JOIN pelanggan p ON t.pelanggan_id = p.id
                            JOIN kendaraan k ON t.kendaraan_id = k.id
                            WHERE t.status = 'aktif' 
                            ORDER BY t.tgl_rencana_kembali ASC";
            $active_stmt = $db->query($active_query);
            $active_transaksi = $active_stmt->fetchAll(PDO::FETCH_ASSOC);
            ?>
            
            <div class="data-table mt-3">
                <table>
                    <thead>
                        <tr>
                            <th>Kode</th>
                            <th>Pelanggan</th>
                            <th>Kendaraan</th>
                            <th>Tgl Sewa</th>
                            <th>Tgl Kembali</th>
                            <th>Aksi</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php if (count($active_transaksi) > 0): ?>
                            <?php foreach ($active_transaksi as $at): ?>
                            <tr>
                                <td><?= $at['kode_transaksi']; ?></td>
                                <td><?= $at['nama']; ?></td>
                                <td><?= $at['merk']; ?> <?= $at['model']; ?> (<?= $at['plat_nomor']; ?>)</td>
                                <td><?= date('d/m/Y', strtotime($at['tgl_sewa'])); ?></td>
                                <td><?= date('d/m/Y', strtotime($at['tgl_rencana_kembali'])); ?></td>
                                <td>
                                    <a href="pengembalian.php?transaksi_id=<?= $at['id']; ?>" 
                                       class="btn btn-sm btn-warning">Proses Pengembalian</a>
                                </td>
                            </tr>
                            <?php endforeach; ?>
                        <?php else: ?>
                            <tr>
                                <td colspan="6" class="text-center">Tidak ada transaksi aktif</td>
                            </tr>
                        <?php endif; ?>
                    </tbody>
                </table>
            </div>
        </div>
        <?php else: ?>
        <!-- Return Form -->
        <div class="form-container">
            <div class="transaction-info">
                <h4>Informasi Transaksi</h4>
                <div class="row">
                    <div class="col-md-6">
                        <p><strong>Kode:</strong> <?= $transaksi['kode_transaksi']; ?></p>
                        <p><strong>Pelanggan:</strong> <?= $transaksi['nama_pelanggan']; ?></p>
                        <p><strong>Kendaraan:</strong> <?= $transaksi['merk']; ?> <?= $transaksi['model']; ?></p>
                    </div>
                    <div class="col-md-6">
                        <p><strong>Plat:</strong> <?= $transaksi['plat_nomor']; ?></p>
                        <p><strong>Tgl Sewa:</strong> <?= date('d/m/Y', strtotime($transaksi['tgl_sewa'])); ?></p>
                        <p><strong>Rencana Kembali:</strong> <?= date('d/m/Y', strtotime($transaksi['tgl_rencana_kembali'])); ?></p>
                    </div>
                </div>
            </div>
            
            <form method="POST">
                <input type="hidden" name="transaksi_id" value="<?= $transaksi['id']; ?>">
                <input type="hidden" id="harga_per_hari" value="<?= $transaksi['harga_sewa_perhari']; ?>">
                <input type="hidden" id="tgl_rencana" value="<?= $transaksi['tgl_rencana_kembali']; ?>">
                <input type="hidden" id="total_deposit" value="<?= $transaksi['deposit']; ?>">
                
                <div class="form-group">
                    <label>Tanggal Pengembalian Aktual <span class="text-danger">*</span></label>
                    <input type="date" name="tgl_actual_kembali" id="tgl_actual_kembali" 
                           class="form-control" required 
                           max="<?= date('Y-m-d'); ?>"
                           onchange="calculateLateFee()">
                </div>
                
                <div class="calculation-box">
                    <h4>Perhitungan Pengembalian</h4>
                    
                    <div class="form-group">
                        <label>Keterlambatan:</label>
                        <input type="hidden" name="keterlambatan_hari" id="keterlambatan_hari" value="0">
                        <p id="display_keterlambatan">0 hari</p>
                    </div>
                    
                    <div class="form-group">
                        <label>Biaya Denda Keterlambatan:</label>
                        <input type="hidden" name="biaya_denda" id="biaya_denda" value="0">
                        <p id="display_denda">Rp 0</p>
                        <small class="text-muted">20% dari harga sewa per hari untuk setiap hari keterlambatan</small>
                    </div>
                    
                    <div class="form-group">
                        <label>Kondisi Kendaraan:</label>
                        <textarea name="kondisi_kendaraan" class="form-control" rows="3" 
                                  placeholder="Catatan kondisi kendaraan saat dikembalikan..."></textarea>
                    </div>
                    
                    <div class="form-group">
                        <label>Alasan Denda (jika ada):</label>
                        <textarea name="alasan_denda" class="form-control" rows="2" 
                                  placeholder="Keterangan denda..."></textarea>
                    </div>
                    
                    <div class="form-group">
                        <label>Deposit Awal:</label>
                        <p>Rp <?= number_format($transaksi['deposit'], 0, ',', '.'); ?></p>
                    </div>
                    
                    <div class="form-group">
                        <label>Deposit yang Dikembalikan:</label>
                        <input type="hidden" name="deposit_dikembalikan" id="deposit_dikembalikan" 
                               value="<?= $transaksi['deposit']; ?>">
                        <p id="display_deposit_kembali">Rp <?= number_format($transaksi['deposit'], 0, ',', '.'); ?></p>
                    </div>
                </div>
                
                <div class="form-group mt-4">
                    <button type="submit" class="btn btn-success btn-lg">
                        <i class="fas fa-check-circle"></i> Proses Pengembalian
                    </button>
                    <a href="pengembalian.php" class="btn btn-secondary">Batal</a>
                </div>
            </form>
        </div>
        <?php endif; ?>
    </div>
    
    <?php include '../../includes/footer.php'; ?>
</body>
</html>