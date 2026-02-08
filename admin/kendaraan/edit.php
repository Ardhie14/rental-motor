<?php
require_once '../../config/session.php';
redirectIfNotLoggedIn();
redirectIfNotAdmin();

require_once '../../config/database.php';
$database = new Database();
$db = $database->getConnection();

// Get kendaraan data
$id = $_GET['id'] ?? 0;
$query = "SELECT * FROM kendaraan WHERE id = :id";
$stmt = $db->prepare($query);
$stmt->bindParam(':id', $id);
$stmt->execute();
$kendaraan = $stmt->fetch(PDO::FETCH_ASSOC);

if (!$kendaraan) {
    $_SESSION['error'] = "Kendaraan tidak ditemukan!";
    header("Location: index.php");
    exit();
}

if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    $merk = $_POST['merk'];
    $model = $_POST['model'];
    $plat_nomor = $_POST['plat_nomor'];
    $tahun = $_POST['tahun'];
    $warna = $_POST['warna'];
    $harga_sewa_perhari = $_POST['harga_sewa_perhari'];
    $deskripsi = $_POST['deskripsi'] ?? null;
    $status = $_POST['status'];
    
    // Check if plat_nomor already exists (except current one)
    $check_query = "SELECT id FROM kendaraan WHERE plat_nomor = :plat_nomor AND id != :id";
    $check_stmt = $db->prepare($check_query);
    $check_stmt->bindParam(':plat_nomor', $plat_nomor);
    $check_stmt->bindParam(':id', $id);
    $check_stmt->execute();
    
    if ($check_stmt->rowCount() > 0) {
        $error = "Plat nomor sudah digunakan oleh kendaraan lain!";
    } else {
        // Handle file upload
        $foto_kendaraan = $kendaraan['foto_kendaraan'];
        if (isset($_FILES['foto_kendaraan']) && $_FILES['foto_kendaraan']['error'] == 0) {
            $target_dir = "../../uploads/kendaraan/";
            if (!is_dir($target_dir)) {
                mkdir($target_dir, 0777, true);
            }
            
            // Delete old file if exists
            if (!empty($foto_kendaraan) && file_exists($target_dir . $foto_kendaraan)) {
                unlink($target_dir . $foto_kendaraan);
            }
            
            $file_ext = strtolower(pathinfo($_FILES["foto_kendaraan"]["name"], PATHINFO_EXTENSION));
            $allowed_ext = ['jpg', 'jpeg', 'png', 'gif'];
            
            if (in_array($file_ext, $allowed_ext)) {
                $new_filename = uniqid() . '.' . $file_ext;
                $target_file = $target_dir . $new_filename;
                
                if (move_uploaded_file($_FILES["foto_kendaraan"]["tmp_name"], $target_file)) {
                    $foto_kendaraan = $new_filename;
                }
            }
        }
        
        // Update database
        $update_query = "UPDATE kendaraan SET 
                        merk = :merk, 
                        model = :model, 
                        plat_nomor = :plat_nomor, 
                        tahun = :tahun, 
                        warna = :warna, 
                        harga_sewa_perhari = :harga_sewa_perhari,
                        deskripsi = :deskripsi,
                        status = :status,
                        foto_kendaraan = :foto_kendaraan
                        WHERE id = :id";
        
        $update_stmt = $db->prepare($update_query);
        $update_stmt->bindParam(':merk', $merk);
        $update_stmt->bindParam(':model', $model);
        $update_stmt->bindParam(':plat_nomor', $plat_nomor);
        $update_stmt->bindParam(':tahun', $tahun);
        $update_stmt->bindParam(':warna', $warna);
        $update_stmt->bindParam(':harga_sewa_perhari', $harga_sewa_perhari);
        $update_stmt->bindParam(':deskripsi', $deskripsi);
        $update_stmt->bindParam(':status', $status);
        $update_stmt->bindParam(':foto_kendaraan', $foto_kendaraan);
        $update_stmt->bindParam(':id', $id);
        
        if ($update_stmt->execute()) {
            $_SESSION['success'] = "Data kendaraan berhasil diperbarui!";
            header("Location: index.php");
            exit();
        } else {
            $error = "Gagal memperbarui data kendaraan!";
        }
    }
}
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Edit Kendaraan - Rental Motor</title>
    <link rel="stylesheet" href="../../assets/css/style.css">
</head>
<body>
    <?php include '../../includes/header.php'; ?>
    <?php include '../../includes/sidebar.php'; ?>
    
    <div class="main-content">
        <div class="content-header">
            <h2>Edit Data Kendaraan</h2>
            <a href="index.php" class="btn btn-secondary">Kembali</a>
        </div>
        
        <div class="form-container">
            <?php if (isset($error)): ?>
                <div class="alert alert-danger"><?= $error; ?></div>
            <?php endif; ?>
            
            <?php if (isset($_SESSION['success'])): ?>
                <div class="alert alert-success">
                    <?= $_SESSION['success']; unset($_SESSION['success']); ?>
                </div>
            <?php endif; ?>
            
            <form method="POST" enctype="multipart/form-data">
                <div class="form-group">
                    <label>Merk <span class="text-danger">*</span></label>
                    <input type="text" name="merk" class="form-control" 
                           value="<?= htmlspecialchars($kendaraan['merk']); ?>" required>
                </div>
                
                <div class="form-group">
                    <label>Model <span class="text-danger">*</span></label>
                    <input type="text" name="model" class="form-control" 
                           value="<?= htmlspecialchars($kendaraan['model']); ?>" required>
                </div>
                
                <div class="form-group">
                    <label>Plat Nomor <span class="text-danger">*</span></label>
                    <input type="text" name="plat_nomor" class="form-control" 
                           value="<?= $kendaraan['plat_nomor']; ?>" required>
                </div>
                
                <div class="form-row">
                    <div class="form-group">
                        <label>Tahun <span class="text-danger">*</span></label>
                        <input type="number" name="tahun" min="2000" max="2024" 
                               class="form-control" value="<?= $kendaraan['tahun']; ?>" required>
                    </div>
                    
                    <div class="form-group">
                        <label>Warna <span class="text-danger">*</span></label>
                        <input type="text" name="warna" class="form-control" 
                               value="<?= $kendaraan['warna']; ?>" required>
                    </div>
                </div>
                
                <div class="form-group">
                    <label>Harga Sewa per Hari (Rp) <span class="text-danger">*</span></label>
                    <input type="number" name="harga_sewa_perhari" class="form-control" 
                           value="<?= $kendaraan['harga_sewa_perhari']; ?>" required>
                </div>
                
                <div class="form-group">
                    <label>Status</label>
                    <select name="status" class="form-control" required>
                        <option value="tersedia" <?= $kendaraan['status'] == 'tersedia' ? 'selected' : ''; ?>>Tersedia</option>
                        <option value="disewa" <?= $kendaraan['status'] == 'disewa' ? 'selected' : ''; ?>>Disewa</option>
                        <option value="maintenance" <?= $kendaraan['status'] == 'maintenance' ? 'selected' : ''; ?>>Maintenance</option>
                    </select>
                </div>
                
                <div class="form-group">
                    <label>Deskripsi</label>
                    <textarea name="deskripsi" class="form-control" rows="3"><?= $kendaraan['deskripsi']; ?></textarea>
                </div>
                
                <div class="form-group">
                    <label>Foto Kendaraan</label>
                    <?php if (!empty($kendaraan['foto_kendaraan'])): ?>
                        <div class="mb-3">
                            <img src="../../uploads/kendaraan/<?= $kendaraan['foto_kendaraan']; ?>" 
                                 alt="Foto Kendaraan" width="200" class="mb-2">
                            <br>
                            <small class="text-muted">Foto saat ini</small>
                        </div>
                    <?php endif; ?>
                    <input type="file" name="foto_kendaraan" class="form-control" 
                           accept="image/*">
                    <small class="text-muted">Biarkan kosong jika tidak ingin mengubah foto</small>
                </div>
                
                <div class="form-group">
                    <button type="submit" class="btn btn-primary">Update</button>
                    <a href="index.php" class="btn btn-secondary">Batal</a>
                </div>
            </form>
        </div>
    </div>
    
    <?php include '../../includes/footer.php'; ?>
</body>
</html>