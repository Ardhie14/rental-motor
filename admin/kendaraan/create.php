<?php
require_once '../../config/session.php';
redirectIfNotLoggedIn();
redirectIfNotAdmin();

require_once '../../config/database.php';
$database = new Database();
$db = $database->getConnection();

if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    // Handle form submission
    $merk = $_POST['merk'];
    $model = $_POST['model'];
    $plat_nomor = $_POST['plat_nomor'];
    $tahun = $_POST['tahun'];
    $warna = $_POST['warna'];
    $harga_sewa_perhari = $_POST['harga_sewa_perhari'];
    $deskripsi = $_POST['deskripsi'];
    
    // Handle file upload
    $foto_kendaraan = '';
    if (isset($_FILES['foto_kendaraan']) && $_FILES['foto_kendaraan']['error'] == 0) {
        $target_dir = "../../uploads/kendaraan/";
        if (!is_dir($target_dir)) {
            mkdir($target_dir, 0777, true);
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
    
    // Insert to database
    $query = "INSERT INTO kendaraan (merk, model, plat_nomor, tahun, warna, 
              harga_sewa_perhari, deskripsi, foto_kendaraan) 
              VALUES (:merk, :model, :plat_nomor, :tahun, :warna, 
              :harga_sewa_perhari, :deskripsi, :foto_kendaraan)";
    
    $stmt = $db->prepare($query);
    $stmt->bindParam(':merk', $merk);
    $stmt->bindParam(':model', $model);
    $stmt->bindParam(':plat_nomor', $plat_nomor);
    $stmt->bindParam(':tahun', $tahun);
    $stmt->bindParam(':warna', $warna);
    $stmt->bindParam(':harga_sewa_perhari', $harga_sewa_perhari);
    $stmt->bindParam(':deskripsi', $deskripsi);
    $stmt->bindParam(':foto_kendaraan', $foto_kendaraan);
    
    if ($stmt->execute()) {
        $_SESSION['success'] = "Data kendaraan berhasil ditambahkan!";
        header("Location: index.php");
        exit();
    } else {
        $error = "Gagal menambahkan data kendaraan!";
    }
}
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Tambah Kendaraan - Rental Motor</title>
    <link rel="stylesheet" href="../../assets/css/style.css">
</head>
<body>
    <?php include '../../includes/header.php'; ?>
    <?php include '../../includes/sidebar.php'; ?>
    
    <div class="main-content">
        <div class="content-header">
            <h2>Tambah Kendaraan Baru</h2>
            <a href="index.php" class="btn btn-secondary">Kembali</a>
        </div>
        
        <div class="form-container">
            <?php if (isset($error)): ?>
                <div class="alert alert-danger"><?= $error; ?></div>
            <?php endif; ?>
            
            <form method="POST" enctype="multipart/form-data">
                <div class="form-group">
                    <label>Merk</label>
                    <input type="text" name="merk" class="form-control" required>
                </div>
                
                <div class="form-group">
                    <label>Model</label>
                    <input type="text" name="model" class="form-control" required>
                </div>
                
                <div class="form-group">
                    <label>Plat Nomor</label>
                    <input type="text" name="plat_nomor" class="form-control" required>
                </div>
                
                <div class="form-row">
                    <div class="form-group">
                        <label>Tahun</label>
                        <input type="number" name="tahun" min="2000" max="2024" 
                               class="form-control" required>
                    </div>
                    
                    <div class="form-group">
                        <label>Warna</label>
                        <input type="text" name="warna" class="form-control" required>
                    </div>
                </div>
                
                <div class="form-group">
                    <label>Harga Sewa per Hari (Rp)</label>
                    <input type="number" name="harga_sewa_perhari" 
                           class="form-control" required>
                </div>
                
                <div class="form-group">
                    <label>Deskripsi</label>
                    <textarea name="deskripsi" class="form-control" rows="3"></textarea>
                </div>
                
                <div class="form-group">
                    <label>Foto Kendaraan</label>
                    <input type="file" name="foto_kendaraan" class="form-control" 
                           accept="image/*">
                </div>
                
                <button type="submit" class="btn btn-primary">Simpan</button>
                <button type="reset" class="btn btn-secondary">Reset</button>
            </form>
        </div>
    </div>
    
    <?php include '../../includes/footer.php'; ?>
</body>
</html>