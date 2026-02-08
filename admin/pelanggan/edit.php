<?php
require_once '../../config/session.php';
redirectIfNotLoggedIn();
redirectIfNotAdmin();

require_once '../../config/database.php';
$database = new Database();
$db = $database->getConnection();

// Get pelanggan data
$id = $_GET['id'] ?? 0;
$query = "SELECT * FROM pelanggan WHERE id = :id";
$stmt = $db->prepare($query);
$stmt->bindParam(':id', $id);
$stmt->execute();
$pelanggan = $stmt->fetch(PDO::FETCH_ASSOC);

if (!$pelanggan) {
    $_SESSION['error'] = "Pelanggan tidak ditemukan!";
    header("Location: index.php");
    exit();
}

if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    $nama = $_POST['nama'];
    $no_telepon = $_POST['no_telepon'];
    $email = $_POST['email'] ?? null;
    $alamat = $_POST['alamat'] ?? null;
    $status = $_POST['status'];
    
    // Handle file upload
    $foto_ktp = $pelanggan['foto_ktp'];
    if (isset($_FILES['foto_ktp']) && $_FILES['foto_ktp']['error'] == 0) {
        $target_dir = "../../uploads/ktp/";
        if (!is_dir($target_dir)) {
            mkdir($target_dir, 0777, true);
        }
        
        // Delete old file if exists
        if (!empty($foto_ktp) && file_exists($target_dir . $foto_ktp)) {
            unlink($target_dir . $foto_ktp);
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
    
    // Update database
    $query = "UPDATE pelanggan SET 
              nama = :nama, 
              no_telepon = :no_telepon, 
              email = :email, 
              alamat = :alamat, 
              status = :status, 
              foto_ktp = :foto_ktp 
              WHERE id = :id";
    
    $stmt = $db->prepare($query);
    $stmt->bindParam(':nama', $nama);
    $stmt->bindParam(':no_telepon', $no_telepon);
    $stmt->bindParam(':email', $email);
    $stmt->bindParam(':alamat', $alamat);
    $stmt->bindParam(':status', $status);
    $stmt->bindParam(':foto_ktp', $foto_ktp);
    $stmt->bindParam(':id', $id);
    
    if ($stmt->execute()) {
        $_SESSION['success'] = "Data pelanggan berhasil diperbarui!";
        header("Location: index.php");
        exit();
    } else {
        $error = "Gagal memperbarui data pelanggan!";
    }
}
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Edit Pelanggan - Rental Motor</title>
    <link rel="stylesheet" href="../../assets/css/style.css">
</head>
<body>
    <?php include '../../includes/header.php'; ?>
    <?php include '../../includes/sidebar.php'; ?>
    
    <div class="main-content">
        <div class="content-header">
            <h2>Edit Pelanggan</h2>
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
                    <label>Nama Lengkap <span class="text-danger">*</span></label>
                    <input type="text" name="nama" class="form-control" 
                           value="<?= htmlspecialchars($pelanggan['nama']); ?>" required>
                </div>
                
                <div class="form-row">
                    <div class="form-group">
                        <label>No. KTP</label>
                        <input type="text" class="form-control" 
                               value="<?= $pelanggan['no_ktp']; ?>" readonly>
                        <small class="text-muted">No. KTP tidak dapat diubah</small>
                    </div>
                    
                    <div class="form-group">
                        <label>No. Telepon <span class="text-danger">*</span></label>
                        <input type="tel" name="no_telepon" class="form-control" 
                               value="<?= $pelanggan['no_telepon']; ?>" required>
                    </div>
                </div>
                
                <div class="form-group">
                    <label>Email</label>
                    <input type="email" name="email" class="form-control" 
                           value="<?= $pelanggan['email']; ?>">
                </div>
                
                <div class="form-group">
                    <label>Alamat</label>
                    <textarea name="alamat" class="form-control" rows="3"><?= $pelanggan['alamat']; ?></textarea>
                </div>
                
                <div class="form-row">
                    <div class="form-group">
                        <label>Status</label>
                        <select name="status" class="form-control">
                            <option value="aktif" <?= $pelanggan['status'] == 'aktif' ? 'selected' : ''; ?>>Aktif</option>
                            <option value="nonaktif" <?= $pelanggan['status'] == 'nonaktif' ? 'selected' : ''; ?>>Nonaktif</option>
                        </select>
                    </div>
                    
                    <div class="form-group">
                        <label>Foto KTP</label>
                        <?php if (!empty($pelanggan['foto_ktp'])): ?>
                            <div class="mb-2">
                                <img src="../../uploads/ktp/<?= $pelanggan['foto_ktp']; ?>" 
                                     alt="KTP" width="150" class="mb-2">
                                <br>
                                <small class="text-muted">Foto KTP saat ini</small>
                            </div>
                        <?php endif; ?>
                        <input type="file" name="foto_ktp" class="form-control" 
                               accept="image/*">
                        <small class="text-muted">Biarkan kosong jika tidak ingin mengubah foto</small>
                    </div>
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