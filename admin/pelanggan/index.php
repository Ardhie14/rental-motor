<?php
require_once '../../config/session.php';
redirectIfNotLoggedIn();
redirectIfNotAdmin();

require_once '../../config/database.php';
$database = new Database();
$db = $database->getConnection();

// Search and filter
$search = $_GET['search'] ?? '';
$status = $_GET['status'] ?? '';

$query = "SELECT p.*, u.username 
          FROM pelanggan p 
          LEFT JOIN users u ON p.user_id = u.id 
          WHERE 1=1";
$params = [];

if (!empty($search)) {
    $query .= " AND (p.nama LIKE :search OR p.no_ktp LIKE :search OR p.email LIKE :search)";
    $params[':search'] = "%$search%";
}

if (!empty($status)) {
    $query .= " AND p.status = :status";
    $params[':status'] = $status;
}

$query .= " ORDER BY p.created_at DESC";

$stmt = $db->prepare($query);
foreach ($params as $key => $value) {
    $stmt->bindValue($key, $value);
}
$stmt->execute();
$pelanggan = $stmt->fetchAll(PDO::FETCH_ASSOC);
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Data Pelanggan - Rental Motor</title>
    <link rel="stylesheet" href="../../assets/css/style.css">
    <style>
        .action-buttons {
            display: flex;
            gap: 5px;
        }
        .ktp-preview {
            width: 80px;
            height: 50px;
            object-fit: cover;
            border-radius: 5px;
            cursor: pointer;
        }
        .modal {
            display: none;
            position: fixed;
            z-index: 1000;
            padding-top: 100px;
            left: 0;
            top: 0;
            width: 100%;
            height: 100%;
            background-color: rgba(0,0,0,0.9);
        }
        .modal-content {
            margin: auto;
            display: block;
            max-width: 80%;
            max-height: 80%;
        }
        .close {
            position: absolute;
            top: 15px;
            right: 35px;
            color: white;
            font-size: 40px;
            font-weight: bold;
            cursor: pointer;
        }
    </style>
</head>
<body>
    <?php include '../../includes/header.php'; ?>
    <?php include '../../includes/sidebar.php'; ?>
    
    <div class="main-content">
        <div class="content-header">
            <h2>Data Pelanggan</h2>
            <a href="create.php" class="btn btn-primary">Tambah Pelanggan</a>
        </div>
        
        <!-- Search and Filter -->
        <div class="filter-container">
            <form method="GET" class="search-form">
                <input type="text" name="search" placeholder="Cari nama/KTP/email..." 
                       value="<?= htmlspecialchars($search); ?>">
                <select name="status">
                    <option value="">Semua Status</option>
                    <option value="aktif" <?= $status == 'aktif' ? 'selected' : ''; ?>>Aktif</option>
                    <option value="nonaktif" <?= $status == 'nonaktif' ? 'selected' : ''; ?>>Nonaktif</option>
                </select>
                <button type="submit" class="btn btn-search">Cari</button>
                <a href="index.php" class="btn btn-secondary">Reset</a>
            </form>
        </div>
        
        <!-- Data Table -->
        <div class="data-table">
            <table>
                <thead>
                    <tr>
                        <th>No</th>
                        <th>Foto KTP</th>
                        <th>Nama</th>
                        <th>KTP</th>
                        <th>Kontak</th>
                        <th>Alamat</th>
                        <th>Status</th>
                        <th>Aksi</th>
                    </tr>
                </thead>
                <tbody>
                    <?php if (count($pelanggan) > 0): ?>
                        <?php $no = 1; ?>
                        <?php foreach ($pelanggan as $p): ?>
                        <tr>
                            <td><?= $no++; ?></td>
                            <td>
                                <?php if (!empty($p['foto_ktp'])): ?>
                                    <img src="../../uploads/ktp/<?= $p['foto_ktp']; ?>" 
                                         alt="KTP" class="ktp-preview" 
                                         onclick="showImage('<?= $p['foto_ktp']; ?>')">
                                <?php else: ?>
                                    <span class="text-muted">-</span>
                                <?php endif; ?>
                            </td>
                            <td>
                                <strong><?= htmlspecialchars($p['nama']); ?></strong><br>
                                <small><?= $p['username'] ?? 'Tidak punya akun'; ?></small>
                            </td>
                            <td><?= $p['no_ktp']; ?></td>
                            <td>
                                <?= $p['no_telepon']; ?><br>
                                <?= $p['email'] ?? '-'; ?>
                            </td>
                            <td><?= substr($p['alamat'] ?? '-', 0, 50) . '...'; ?></td>
                            <td>
                                <?php if ($p['status'] == 'aktif'): ?>
                                    <span class="badge badge-success">AKTIF</span>
                                <?php else: ?>
                                    <span class="badge badge-danger">NONAKTIF</span>
                                <?php endif; ?>
                            </td>
                            <td>
                                <div class="action-buttons">
                                    <a href="edit.php?id=<?= $p['id']; ?>" 
                                       class="btn btn-sm btn-warning">Edit</a>
                                    <a href="detail.php?id=<?= $p['id']; ?>" 
                                       class="btn btn-sm btn-info">Detail</a>
                                    <a href="delete.php?id=<?= $p['id']; ?>" 
                                       class="btn btn-sm btn-danger" 
                                       onclick="return confirm('Yakin ingin menghapus?')">Hapus</a>
                                </div>
                            </td>
                        </tr>
                        <?php endforeach; ?>
                    <?php else: ?>
                        <tr>
                            <td colspan="8" class="text-center">Tidak ada data pelanggan</td>
                        </tr>
                    <?php endif; ?>
                </tbody>
            </table>
        </div>
    </div>
    
    <!-- Image Modal -->
    <div id="imageModal" class="modal">
        <span class="close" onclick="closeModal()">&times;</span>
        <img class="modal-content" id="modalImage">
    </div>
    
    <script>
    function showImage(filename) {
        var modal = document.getElementById("imageModal");
        var modalImg = document.getElementById("modalImage");
        modal.style.display = "block";
        modalImg.src = "../../uploads/ktp/" + filename;
    }
    
    function closeModal() {
        document.getElementById("imageModal").style.display = "none";
    }
    
    // Close modal when clicking outside
    window.onclick = function(event) {
        var modal = document.getElementById("imageModal");
        if (event.target == modal) {
            modal.style.display = "none";
        }
    }
    </script>
    
    <?php include '../../includes/footer.php'; ?>
</body>
</html>