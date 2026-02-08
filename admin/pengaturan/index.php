<?php
require_once '../config/session.php';
redirectIfNotLoggedIn();
redirectIfNotAdmin();

require_once '../config/database.php';
$database = new Database();
$db = $database->getConnection();

// Get all users for management
$users_query = "SELECT * FROM users ORDER BY role DESC, created_at DESC";
$users_stmt = $db->query($users_query);
$users = $users_stmt->fetchAll(PDO::FETCH_ASSOC);

// Get system settings (you can create a settings table)
$settings = [
    'nama_perusahaan' => 'Rental Motor',
    'alamat' => 'Jl. Contoh No. 123, Kota Contoh',
    'telepon' => '(021) 12345678',
    'email' => 'info@rentalmotor.com',
    'denda_per_hari' => 20000, // 20% dari harga sewa
    'max_sewa_hari' => 30
];

if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    if (isset($_POST['add_user'])) {
        // Add new user
        $username = $_POST['username'];
        $password = $_POST['password'];
        $nama_lengkap = $_POST['nama_lengkap'];
        $role = $_POST['role'];
        
        $hashed_password = password_hash($password, PASSWORD_DEFAULT);
        
        $insert_query = "INSERT INTO users (username, password, nama_lengkap, role) 
                        VALUES (:username, :password, :nama_lengkap, :role)";
        $insert_stmt = $db->prepare($insert_query);
        $insert_stmt->bindParam(':username', $username);
        $insert_stmt->bindParam(':password', $hashed_password);
        $insert_stmt->bindParam(':nama_lengkap', $nama_lengkap);
        $insert_stmt->bindParam(':role', $role);
        
        if ($insert_stmt->execute()) {
            $_SESSION['success'] = "User berhasil ditambahkan!";
            header("Location: index.php");
            exit();
        } else {
            $error = "Gagal menambahkan user!";
        }
    } elseif (isset($_POST['change_password'])) {
        // Change password
        $current_password = $_POST['current_password'];
        $new_password = $_POST['new_password'];
        $confirm_password = $_POST['confirm_password'];
        
        if ($new_password !== $confirm_password) {
            $error = "Password baru dan konfirmasi tidak cocok!";
        } else {
            // Verify current password
            $user_query = "SELECT password FROM users WHERE id = :id";
            $user_stmt = $db->prepare($user_query);
            $user_stmt->bindParam(':id', $_SESSION['user_id']);
            $user_stmt->execute();
            $user = $user_stmt->fetch(PDO::FETCH_ASSOC);
            
            if (password_verify($current_password, $user['password'])) {
                $hashed_password = password_hash($new_password, PASSWORD_DEFAULT);
                
                $update_query = "UPDATE users SET password = :password WHERE id = :id";
                $update_stmt = $db->prepare($update_query);
                $update_stmt->bindParam(':password', $hashed_password);
                $update_stmt->bindParam(':id', $_SESSION['user_id']);
                
                if ($update_stmt->execute()) {
                    $_SESSION['success'] = "Password berhasil diubah!";
                    header("Location: index.php");
                    exit();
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
    <title>Pengaturan Sistem - Rental Motor</title>
    <link rel="stylesheet" href="../assets/css/style.css">
    <style>
        .settings-tabs {
            display: flex;
            border-bottom: 2px solid #ddd;
            margin-bottom: 30px;
        }
        .tab {
            padding: 15px 30px;
            cursor: pointer;
            border: none;
            background: none;
            font-weight: 500;
            color: #666;
            border-bottom: 3px solid transparent;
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
        .settings-card {
            background: white;
            padding: 30px;
            border-radius: 10px;
            box-shadow: 0 2px 10px rgba(0,0,0,0.1);
            margin-bottom: 20px;
        }
        .user-table {
            font-size: 0.9em;
        }
        .role-badge {
            padding: 3px 8px;
            border-radius: 3px;
            font-size: 0.8em;
            font-weight: bold;
        }
        .role-admin { background: #d50000; color: white; }
        .role-user { background: #2196f3; color: white; }
        .danger-zone {
            border: 2px solid #f44336;
            background: #ffebee;
            padding: 20px;
            border-radius: 10px;
            margin-top: 30px;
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
    
    function confirmDelete(userId, username) {
        if (confirm(`Yakin ingin menghapus user "${username}"?\n\nPerhatian: Aksi ini tidak dapat dibatalkan!`)) {
            window.location.href = `delete_user.php?id=${userId}`;
        }
    }
    </script>
</head>
<body onload="showTab('users')">
    <?php include '../includes/header.php'; ?>
    <?php include '../includes/sidebar.php'; ?>
    
    <div class="main-content">
        <div class="content-header">
            <h2>Pengaturan Sistem</h2>
        </div>
        
        <!-- Tabs -->
        <div class="settings-tabs">
            <button class="tab active" onclick="showTab('users')">Manajemen User</button>
            <button class="tab" onclick="showTab('password')">Ubah Password</button>
            <button class="tab" onclick="showTab('system')">Pengaturan Sistem</button>
        </div>
        
        <!-- User Management Tab -->
        <div id="users" class="tab-content active">
            <div class="settings-card">
                <h3>Tambah User Baru</h3>
                <?php if (isset($error)): ?>
                    <div class="alert alert-danger"><?= $error; ?></div>
                <?php endif; ?>
                
                <form method="POST">
                    <div class="form-row">
                        <div class="form-group">
                            <label>Username</label>
                            <input type="text" name="username" class="form-control" required>
                        </div>
                        <div class="form-group">
                            <label>Password</label>
                            <input type="password" name="password" class="form-control" required>
                        </div>
                    </div>
                    
                    <div class="form-row">
                        <div class="form-group">
                            <label>Nama Lengkap</label>
                            <input type="text" name="nama_lengkap" class="form-control" required>
                        </div>
                        <div class="form-group">
                            <label>Role</label>
                            <select name="role" class="form-control" required>
                                <option value="user">User</option>
                                <option value="admin">Admin</option>
                            </select>
                        </div>
                    </div>
                    
                    <button type="submit" name="add_user" class="btn btn-primary">Tambah User</button>
                </form>
            </div>
            
            <div class="settings-card">
                <h3>Daftar User</h3>
                <div class="data-table">
                    <table class="user-table">
                        <thead>
                            <tr>
                                <th>ID</th>
                                <th>Username</th>
                                <th>Nama</th>
                                <th>Role</th>
                                <th>Tanggal Daftar</th>
                                <th>Aksi</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php foreach ($users as $user): ?>
                            <tr>
                                <td><?= $user['id']; ?></td>
                                <td><?= $user['username']; ?></td>
                                <td><?= $user['nama_lengkap']; ?></td>
                                <td>
                                    <span class="role-badge role-<?= $user['role']; ?>">
                                        <?= strtoupper($user['role']); ?>
                                    </span>
                                </td>
                                <td><?= date('d/m/Y', strtotime($user['created_at'])); ?></td>
                                <td>
                                    <?php if ($user['id'] != $_SESSION['user_id']): ?>
                                        <button class="btn btn-sm btn-danger" 
                                                onclick="confirmDelete(<?= $user['id']; ?>, '<?= $user['username']; ?>')">
                                            Hapus
                                        </button>
                                    <?php else: ?>
                                        <span class="text-muted">Akun aktif</span>
                                    <?php endif; ?>
                                </td>
                            </tr>
                            <?php endforeach; ?>
                        </tbody>
                    </table>
                </div>
            </div>
        </div>
        
        <!-- Change Password Tab -->
        <div id="password" class="tab-content">
            <div class="settings-card">
                <h3>Ubah Password</h3>
                <form method="POST">
                    <div class="form-group">
                        <label>Password Saat Ini</label>
                        <input type="password" name="current_password" class="form-control" required>
                    </div>
                    
                    <div class="form-row">
                        <div class="form-group">
                            <label>Password Baru</label>
                            <input type="password" name="new_password" class="form-control" required>
                        </div>
                        <div class="form-group">
                            <label>Konfirmasi Password Baru</label>
                            <input type="password" name="confirm_password" class="form-control" required>
                        </div>
                    </div>
                    
                    <button type="submit" name="change_password" class="btn btn-primary">Ubah Password</button>
                </form>
            </div>
        </div>
        
        <!-- System Settings Tab -->
        <div id="system" class="tab-content">
            <div class="settings-card">
                <h3>Pengaturan Sistem</h3>
                <form method="POST">
                    <div class="form-group">
                        <label>Nama Perusahaan</label>
                        <input type="text" name="nama_perusahaan" class="form-control" 
                               value="<?= $settings['nama_perusahaan']; ?>" required>
                    </div>
                    
                    <div class="form-group">
                        <label>Alamat</label>
                        <textarea name="alamat" class="form-control" rows="3" required><?= $settings['alamat']; ?></textarea>
                    </div>
                    
                    <div class="form-row">
                        <div class="form-group">
                            <label>Telepon</label>
                            <input type="text" name="telepon" class="form-control" 
                                   value="<?= $settings['telepon']; ?>" required>
                        </div>
                        <div class="form-group">
                            <label>Email</label>
                            <input type="email" name="email" class="form-control" 
                                   value="<?= $settings['email']; ?>" required>
                        </div>
                    </div>
                    
                    <div class="form-row">
                        <div class="form-group">
                            <label>Denda per Hari (%)</label>
                            <input type="number" name="denda_per_hari" class="form-control" 
                                   value="<?= $settings['denda_per_hari']; ?>" min="0" max="100" step="1" required>
                            <small class="text-muted">Persentase dari harga sewa per hari untuk keterlambatan</small>
                        </div>
                        <div class="form-group">
                            <label>Maksimal Sewa (hari)</label>
                            <input type="number" name="max_sewa_hari" class="form-control" 
                                   value="<?= $settings['max_sewa_hari']; ?>" min="1" required>
                        </div>
                    </div>
                    
                    <button type="submit" name="save_settings" class="btn btn-primary">Simpan Pengaturan</button>
                </form>
            </div>
            
            <div class="danger-zone">
                <h3 class="text-danger">⚠️ Zona Bahaya</h3>
                <p class="text-muted">Hati-hati dengan aksi berikut. Aksi ini tidak dapat dibatalkan!</p>
                
                <div class="mt-3">
                    <button class="btn btn-danger" onclick="if(confirm('Yakin ingin mereset seluruh data transaksi?')) resetTransactions()">
                        Reset Data Transaksi
                    </button>
                    <button class="btn btn-danger" onclick="if(confirm('Yakin ingin mengosongkan seluruh data?')) clearAllData()">
                        Kosongkan Semua Data
                    </button>
                    <button class="btn btn-danger" onclick="if(confirm('Yakin ingin mencadangkan database?')) backupDatabase()">
                        Backup Database
                    </button>
                </div>
            </div>
        </div>
    </div>
    
    <script>
    function resetTransactions() {
        // This would typically be handled via AJAX or separate PHP file
        window.location.href = 'reset_data.php?type=transactions';
    }
    
    function clearAllData() {
        window.location.href = 'reset_data.php?type=all';
    }
    
    function backupDatabase() {
        window.location.href = 'backup_database.php';
    }
    </script>
    
    <?php include '../includes/footer.php'; ?>
</body>
</html>