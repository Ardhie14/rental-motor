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

// Get user data
$user_id = $_SESSION['user_id'];
$query = "SELECT p.*, u.username, u.email as user_email, u.created_at as user_created 
          FROM pelanggan p 
          JOIN users u ON p.user_id = u.id 
          WHERE u.id = :user_id";
$stmt = $db->prepare($query);
$stmt->bindParam(':user_id', $user_id);
$stmt->execute();
$user_data = $stmt->fetch(PDO::FETCH_ASSOC);

if (!$user_data) {
    // Create pelanggan record if not exists
    $user_query = "SELECT * FROM users WHERE id = :user_id";
    $user_stmt = $db->prepare($user_query);
    $user_stmt->bindParam(':user_id', $user_id);
    $user_stmt->execute();
    $user = $user_stmt->fetch(PDO::FETCH_ASSOC);
    
    $insert_query = "INSERT INTO pelanggan (user_id, nama, email, status) 
                     VALUES (:user_id, :nama, :email, 'aktif')";
    $insert_stmt = $db->prepare($insert_query);
    $insert_stmt->bindParam(':user_id', $user_id);
    $insert_stmt->bindParam(':nama', $user['nama_lengkap']);
    $insert_stmt->bindParam(':email', $user['email']);
    $insert_stmt->execute();
    
    $user_data = $insert_stmt->fetch(PDO::FETCH_ASSOC);
}

$success = '';
$error = '';

// Handle form submissions
if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    if (isset($_POST['update_profile'])) {
        $nama = $_POST['nama'];
        $no_telepon = $_POST['no_telepon'];
        $email = $_POST['email'];
        $alamat = $_POST['alamat'];
        $no_ktp = $_POST['no_ktp'];
        
        // Handle file upload
        $foto_ktp = $user_data['foto_ktp'];
        if (isset($_FILES['foto_ktp']) && $_FILES['foto_ktp']['error'] == 0) {
            $target_dir = "../uploads/ktp/";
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
        $update_query = "UPDATE pelanggan SET 
                        nama = :nama, 
                        no_telepon = :no_telepon, 
                        email = :email, 
                        alamat = :alamat, 
                        no_ktp = :no_ktp,
                        foto_ktp = :foto_ktp
                        WHERE user_id = :user_id";
        
        $update_stmt = $db->prepare($update_query);
        $update_stmt->bindParam(':nama', $nama);
        $update_stmt->bindParam(':no_telepon', $no_telepon);
        $update_stmt->bindParam(':email', $email);
        $update_stmt->bindParam(':alamat', $alamat);
        $update_stmt->bindParam(':no_ktp', $no_ktp);
        $update_stmt->bindParam(':foto_ktp', $foto_ktp);
        $update_stmt->bindParam(':user_id', $user_id);
        
        if ($update_stmt->execute()) {
            // Update users table email if changed
            if ($email != $user_data['user_email']) {
                $update_user_query = "UPDATE users SET email = :email WHERE id = :id";
                $update_user_stmt = $db->prepare($update_user_query);
                $update_user_stmt->bindParam(':email', $email);
                $update_user_stmt->bindParam(':id', $user_id);
                $update_user_stmt->execute();
            }
            
            $success = "Profil berhasil diperbarui!";
            // Refresh user data
            $stmt->execute();
            $user_data = $stmt->fetch(PDO::FETCH_ASSOC);
        } else {
            $error = "Gagal memperbarui profil!";
        }
        
    } elseif (isset($_POST['change_password'])) {
        $current_password = $_POST['current_password'];
        $new_password = $_POST['new_password'];
        $confirm_password = $_POST['confirm_password'];
        
        if ($new_password !== $confirm_password) {
            $error = "Password baru dan konfirmasi tidak cocok!";
        } else {
            // Verify current password
            $password_query = "SELECT password FROM users WHERE id = :id";
            $password_stmt = $db->prepare($password_query);
            $password_stmt->bindParam(':id', $user_id);
            $password_stmt->execute();
            $user = $password_stmt->fetch(PDO::FETCH_ASSOC);
            
            if (password_verify($current_password, $user['password'])) {
                $hashed_password = password_hash($new_password, PASSWORD_DEFAULT);
                
                $update_password_query = "UPDATE users SET password = :password WHERE id = :id";
                $update_password_stmt = $db->prepare($update_password_query);
                $update_password_stmt->bindParam(':password', $hashed_password);
                $update_password_stmt->bindParam(':id', $user_id);
                
                if ($update_password_stmt->execute()) {
                    $success = "Password berhasil diubah!";
                } else {
                    $error = "Gagal mengubah password!";
                }
            } else {
                $error = "Password saat ini salah!";
            }
        }
    }
}
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Profil Saya - Rental Motor</title>
    <link rel="stylesheet" href="../assets/css/style.css">
    <style>
        .profile-container {
            max-width: 1000px;
            margin: 0 auto;
            padding: 20px;
        }
        .profile-header {
            background: linear-gradient(135deg, #d50000 0%, #b71c1c 100%);
            color: white;
            padding: 30px;
            border-radius: 15px;
            margin-bottom: 30px;
            text-align: center;
        }
        .profile-avatar {
            width: 120px;
            height: 120px;
            background: white;
            border-radius: 50%;
            margin: 0 auto 20px;
            display: flex;
            align-items: center;
            justify-content: center;
            font-size: 48px;
            color: #d50000;
            border: 5px solid white;
            box-shadow: 0 5px 15px rgba(0,0,0,0.2);
        }
        .profile-tabs {
            display: flex;
            border-bottom: 2px solid #ddd;
            margin-bottom: 30px;
            overflow-x: auto;
        }
        .tab {
            padding: 15px 30px;
            cursor: pointer;
            border: none;
            background: none;
            font-weight: 500;
            color: #666;
            border-bottom: 3px solid transparent;
            white-space: nowrap;
        }
        .tab.active {
            color: #d50000;
            border-bottom: 3px solid #d50000;
        }
        .tab-content {
            display: none;
        }
        .tab-content.active {
            display: block;
        }
        .profile-card {
            background: white;
            padding: 30px;
            border-radius: 10px;
            box-shadow: 0 3px 10px rgba(0,0,0,0.1);
            margin-bottom: 20px;
        }
        .info-grid {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(300px, 1fr));
            gap: 20px;
            margin-bottom: 20px;
        }
        .info-item {
            padding: 15px;
            background: #f8f9fa;
            border-radius: 5px;
            border-left: 4px solid #d50000;
        }
        .info-item label {
            display: block;
            color: #666;
            font-size: 0.9em;
            margin-bottom: 5px;
        }
        .info-item p {
            font-weight: 500;
            margin: 0;
            font-size: 1.1em;
        }
        .ktp-preview {
            max-width: 300px;
            height: auto;
            border: 1px solid #ddd;
            border-radius: 5px;
            margin-top: 10px;
        }
        .form-row {
            display: grid;
            grid-template-columns: 1fr 1fr;
            gap: 20px;
        }
        @media (max-width: 768px) {
            .form-row {
                grid-template-columns: 1fr;
            }
        }
    </style>
    <script>
    function showTab(tabName) {
        // Hide all tab contents
        document.querySelectorAll('.tab-content').forEach(tab => {
            tab.classList.remove('active');
        });
        
        // Remove active class from all tabs
        document.querySelectorAll('.tab').forEach(tab => {
            tab.classList.remove('active');
        });
        
        // Show selected tab
        document.getElementById(tabName).classList.add('active');
        event.currentTarget.classList.add('active');
    }
    
    function previewKTP(input) {
        if (input.files && input.files[0]) {
            var reader = new FileReader();
            reader.onload = function(e) {
                document.getElementById('ktpPreview').innerHTML = 
                    '<img src="' + e.target.result + '" class="ktp-preview">';
            }
            reader.readAsDataURL(input.files[0]);
        }
    }
    </script>
</head>
<body onload="showTab('profile')">
    <?php include '../includes/header.php'; ?>
    
    <div class="profile-container">
        <!-- Profile Header -->
        <div class="profile-header">
            <div class="profile-avatar">
                <i class="fas fa-user"></i>
            </div>
            <h2><?= htmlspecialchars($user_data['nama']); ?></h2>
            <p class="mb-0">Member sejak <?= date('d F Y', strtotime($user_data['user_created'])); ?></p>
        </div>
        
        <!-- Tabs -->
        <div class="profile-tabs">
            <button class="tab active" onclick="showTab('profile')">
                <i class="fas fa-user"></i> Profil Saya
            </button>
            <button class="tab" onclick="showTab('edit')">
                <i class="fas fa-edit"></i> Edit Profil
            </button>
            <button class="tab" onclick="showTab('password')">
                <i class="fas fa-key"></i> Ubah Password
            </button>
        </div>
        
        <!-- Notifications -->
        <?php if ($success): ?>
            <div class="alert alert-success">
                <i class="fas fa-check-circle"></i> <?= $success; ?>
            </div>
        <?php endif; ?>
        
        <?php if ($error): ?>
            <div class="alert alert-danger">
                <i class="fas fa-exclamation-circle"></i> <?= $error; ?>
            </div>
        <?php endif; ?>
        
        <!-- View Profile Tab -->
        <div id="profile" class="tab-content active">
            <div class="profile-card">
                <h3><i class="fas fa-info-circle"></i> Informasi Pribadi</h3>
                <div class="info-grid">
                    <div class="info-item">
                        <label>Nama Lengkap</label>
                        <p><?= htmlspecialchars($user_data['nama']); ?></p>
                    </div>
                    <div class="info-item">
                        <label>Username</label>
                        <p><?= $user_data['username']; ?></p>
                    </div>
                    <div class="info-item">
                        <label>Email</label>
                        <p><?= $user_data['email'] ?: '-'; ?></p>
                    </div>
                    <div class="info-item">
                        <label>No. Telepon</label>
                        <p><?= $user_data['no_telepon'] ?: '-'; ?></p>
                    </div>
                    <div class="info-item">
                        <label>No. KTP</label>
                        <p><?= $user_data['no_ktp'] ?: '-'; ?></p>
                    </div>
                    <div class="info-item">
                        <label>Status</label>
                        <p>
                            <?php if ($user_data['status'] == 'aktif'): ?>
                                <span class="badge badge-success">AKTIF</span>
                            <?php else: ?>
                                <span class="badge badge-danger">NONAKTIF</span>
                            <?php endif; ?>
                        </p>
                    </div>
                </div>
                
                <div class="info-item">
                    <label>Alamat</label>
                    <p><?= nl2br(htmlspecialchars($user_data['alamat'] ?: '-')); ?></p>
                </div>
                
                <?php if (!empty($user_data['foto_ktp'])): ?>
                <div class="info-item">
                    <label>Foto KTP</label>
                    <div>
                        <img src="../uploads/ktp/<?= $user_data['foto_ktp']; ?>" 
                             alt="Foto KTP" class="ktp-preview">
                    </div>
                </div>
                <?php endif; ?>
            </div>
        </div>
        
        <!-- Edit Profile Tab -->
        <div id="edit" class="tab-content">
            <div class="profile-card">
                <h3><i class="fas fa-edit"></i> Edit Profil</h3>
                <form method="POST" enctype="multipart/form-data">
                    <div class="form-row">
                        <div class="form-group">
                            <label>Nama Lengkap *</label>
                            <input type="text" name="nama" class="form-control" 
                                   value="<?= htmlspecialchars($user_data['nama']); ?>" required>
                        </div>
                        <div class="form-group">
                            <label>Username</label>
                            <input type="text" class="form-control" 
                                   value="<?= $user_data['username']; ?>" readonly>
                            <small class="text-muted">Username tidak dapat diubah</small>
                        </div>
                    </div>
                    
                    <div class="form-row">
                        <div class="form-group">
                            <label>Email *</label>
                            <input type="email" name="email" class="form-control" 
                                   value="<?= $user_data['email']; ?>" required>
                        </div>
                        <div class="form-group">
                            <label>No. Telepon *</label>
                            <input type="tel" name="no_telepon" class="form-control" 
                                   value="<?= $user_data['no_telepon']; ?>" required>
                        </div>
                    </div>
                    
                    <div class="form-group">
                        <label>No. KTP</label>
                        <input type="text" name="no_ktp" class="form-control" 
                               value="<?= $user_data['no_ktp']; ?>"
                               pattern="[0-9]{16}" title="16 digit angka KTP">
                    </div>
                    
                    <div class="form-group">
                        <label>Alamat</label>
                        <textarea name="alamat" class="form-control" rows="3"><?= htmlspecialchars($user_data['alamat']); ?></textarea>
                    </div>
                    
                    <div class="form-group">
                        <label>Foto KTP</label>
                        <?php if (!empty($user_data['foto_ktp'])): ?>
                            <div class="mb-3">
                                <img src="../uploads/ktp/<?= $user_data['foto_ktp']; ?>" 
                                     alt="Foto KTP" class="ktp-preview">
                                <br>
                                <small class="text-muted">Foto KTP saat ini</small>
                            </div>
                        <?php endif; ?>
                        <input type="file" name="foto_ktp" class="form-control" 
                               accept="image/*" onchange="previewKTP(this)">
                        <small class="text-muted">Upload foto KTP yang jelas (jpg, png, max 2MB)</small>
                        <div id="ktpPreview" class="mt-2"></div>
                    </div>
                    
                    <button type="submit" name="update_profile" class="btn btn-primary">
                        <i class="fas fa-save"></i> Simpan Perubahan
                    </button>
                </form>
            </div>
        </div>
        
        <!-- Change Password Tab -->
        <div id="password" class="tab-content">
            <div class="profile-card">
                <h3><i class="fas fa-key"></i> Ubah Password</h3>
                <form method="POST">
                    <div class="form-group">
                        <label>Password Saat Ini *</label>
                        <input type="password" name="current_password" class="form-control" required>
                    </div>
                    
                    <div class="form-row">
                        <div class="form-group">
                            <label>Password Baru *</label>
                            <input type="password" name="new_password" class="form-control" required>
                        </div>
                        <div class="form-group">
                            <label>Konfirmasi Password Baru *</label>
                            <input type="password" name="confirm_password" class="form-control" required>
                        </div>
                    </div>
                    
                    <div class="alert alert-info">
                        <i class="fas fa-info-circle"></i> Pastikan password Anda:
                        <ul class="mb-0 mt-2">
                            <li>Minimal 8 karakter</li>
                            <li>Mengandung huruf besar dan kecil</li>
                            <li>Mengandung angka</li>
                        </ul>
                    </div>
                    
                    <button type="submit" name="change_password" class="btn btn-primary">
                        <i class="fas fa-key"></i> Ubah Password
                    </button>
                </form>
            </div>
        </div>
    </div>
    
    <?php include '../includes/footer.php'; ?>
</body>
</html>