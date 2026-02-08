<?php
require_once '../../config/session.php';
redirectIfNotLoggedIn();
redirectIfNotAdmin();

require_once '../../config/database.php';
$database = new Database();
$db = $database->getConnection();

if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    $nama = $_POST['nama'];
    $no_ktp = $_POST['no_ktp'];
    $no_telepon = $_POST['no_telepon'];
    $email = $_POST['email'] ?? null;
    $alamat = $_POST['alamat'] ?? null;
    $status = $_POST['status'] ?? 'aktif';
    
    // Check if KTP already exists
    $check_query = "SELECT id FROM pelanggan WHERE no_ktp = :no_ktp";
    $check_stmt = $db->prepare($check_query);
    $check_stmt->bindParam(':no_ktp', $no_ktp);
    $check_stmt->execute();
    
    if ($check_stmt->rowCount() > 0) {
        $error = "No. KTP sudah terdaftar!";
    } else {
        // Handle file upload
        $foto_ktp = '';
        if (isset($_FILES['foto_ktp']) && $_FILES['foto_ktp']['error'] == 0) {
            $target_dir = "../../uploads/ktp/";
            if (!is_dir($target_dir)) {
                mkdir($target_dir, 0777, true);
            }
            
            $file_ext = strtolower(pathinfo($_FILES["foto_ktp"]["name"], PATHINFO_EXTENSION));
            $allowed_ext = ['jpg', 'jpeg', 'png', 'gif'];
            
            if (in_array($file_ext, $allowed_ext)) {
                $new_filename = uniqid() . '.' . $file_ext;
                $target_file = $target_dir . $new_filename;
                
                if (move_uploaded_file($_FILES["foto_ktp"]["tmp_name"], $target_file)) {
                    $foto_ktp = $new_filename;
                }
            }
        }
        
        // Insert to database
        $query = "INSERT INTO pelanggan (nama, no_ktp, no_telepon, email, alamat, status, foto_ktp) 
                  VALUES (:nama, :no_ktp, :no_telepon, :email, :alamat, :status, :foto_ktp)";
        
        $stmt = $db->prepare($query);
        $stmt->bindParam(':nama', $nama);
        $stmt->bindParam(':no_ktp', $no_ktp);
        $stmt->bindParam(':no_telepon', $no_telepon);
        $stmt->bindParam(':email', $email);
        $stmt->bindParam(':alamat', $alamat);
        $stmt->bindParam(':status', $status);
        $stmt->bindParam(':foto_ktp', $foto_ktp);
        
        if ($stmt->execute()) {
            $_SESSION['success'] = "Data pelanggan berhasil ditambahkan!";
            header("Location: index.php");
            exit();
        } else {
            $error = "Gagal menambahkan data pelanggan!";
        }
    }
}
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Tambah Pelanggan - Rental Motor</title>
    <link rel="stylesheet" href="../../assets/css/style.css">
</head>
<body>
    <?php include '../../includes/header.php'; ?>
    <?php include '../../includes/sidebar.php'; ?>
    
    <div class="main-content">
        <div class="content-header">
            <h2>Tambah Pelanggan Baru</h2>
            <a href="index.php" class="btn btn-secondary">Kembali</a>
        </div>
        
        <div class="form-container">
            <?php if (isset($error)): ?>
                <div class="alert alert-danger"><?= $error; ?></div>
            <?php endif; ?>
            
            <form method="POST" enctype="multipart/form-data">
                <div class="form-group">
                    <label>Nama Lengkap <span class="text-danger">*</span></label>
                    <input type="text" name="nama" class="form-control" required>
                </div>
                
                <div class="form-row">
                    <div class="form-group">
                        <label>No. KTP <span class="text-danger">*</span></label>
                        <input type="text" name="no_ktp" class="form-control" required 
                               pattern="[0-9]{16}" title="16 digit angka KTP">
                    </div>
                    
                    <div class="form-group">
                        <label>No. Telepon <span class="text-danger">*</span></label>
                        <input type="tel" name="no_telepon" class="form-control" required>
                    </div>
                </div>
                
                <div class="form-group">
                    <label>Email</label>
                    <input type="email" name="email" class="form-control">
                </div>
                
                <div class="form-group">
                    <label>Alamat</label>
                    <textarea name="alamat" class="form-control" rows="3"></textarea>
                </div>
                
                <div class="form-row">
                    <div class="form-group">
                        <label>Status</label>
                        <select name="status" class="form-control">
                            <option value="aktif">Aktif</option>
                            <option value="nonaktif">Nonaktif</option>
                        </select>
                    </div>
                    
                    <div class="form-group">
                        <label>Foto KTP</label>
                        <input type="file" name="foto_ktp" class="form-control" 
                               accept="image/*">
                    </div>
                </div>
                
                <div class="form-group">
                    <button type="submit" class="btn btn-primary">Simpan</button>
                    <button type="reset" class="btn btn-secondary">Reset</button>
                </div>
            </form>
        </div>
    </div>
    
    <?php include '../../includes/footer.php'; ?>
</body>
</html>