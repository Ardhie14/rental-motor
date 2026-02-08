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

$query = "SELECT * FROM kendaraan WHERE 1=1";
$params = [];

if (!empty($search)) {
    $query .= " AND (merk LIKE :search OR model LIKE :search OR plat_nomor LIKE :search)";
    $params[':search'] = "%$search%";
}

if (!empty($status)) {
    $query .= " AND status = :status";
    $params[':status'] = $status;
}

$query .= " ORDER BY created_at DESC";

$stmt = $db->prepare($query);
foreach ($params as $key => $value) {
    $stmt->bindValue($key, $value);
}
$stmt->execute();
$kendaraan = $stmt->fetchAll(PDO::FETCH_ASSOC);
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Data Kendaraan - Rental Motor</title>
    <link rel="stylesheet" href="../../assets/css/style.css">
</head>
<body>
    <?php include '../../includes/header.php'; ?>
    <?php include '../../includes/sidebar.php'; ?>
    
    <div class="main-content">
        <div class="content-header">
            <h2>Data Kendaraan</h2>
            <a href="create.php" class="btn btn-primary">Tambah Kendaraan</a>
        </div>
        
        <!-- Search and Filter -->
        <div class="filter-container">
            <form method="GET" class="search-form">
                <input type="text" name="search" placeholder="Cari merk/model/plat..." 
                       value="<?= htmlspecialchars($search); ?>">
                <select name="status">
                    <option value="">Semua Status</option>
                    <option value="tersedia" <?= $status == 'tersedia' ? 'selected' : ''; ?>>Tersedia</option>
                    <option value="disewa" <?= $status == 'disewa' ? 'selected' : ''; ?>>Disewa</option>
                    <option value="maintenance" <?= $status == 'maintenance' ? 'selected' : ''; ?>>Maintenance</option>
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
                        <th>Foto</th>
                        <th>Merk/Model</th>
                        <th>Plat Nomor</th>
                        <th>Tahun/Warna</th>
                        <th>Harga/Hari</th>
                        <th>Status</th>
                        <th>Aksi</th>
                    </tr>
                </thead>
                <tbody>
                    <?php if (count($kendaraan) > 0): ?>
                        <?php $no = 1; ?>
                        <?php foreach ($kendaraan as $k): ?>
                        <tr>
                            <td><?= $no++; ?></td>
                            <td>
                                <?php if (!empty($k['foto_kendaraan'])): ?>
                                    <img src="../../uploads/kendaraan/<?= $k['foto_kendaraan']; ?>" 
                                         alt="Foto Kendaraan" width="80">
                                <?php else: ?>
                                    <img src="../../assets/images/no-image.jpg" alt="No Image" width="80">
                                <?php endif; ?>
                            </td>
                            <td>
                                <strong><?= $k['merk']; ?> <?= $k['model']; ?></strong><br>
                                <small><?= $k['deskripsi'] ?? '-'; ?></small>
                            </td>
                            <td><?= $k['plat_nomor']; ?></td>
                            <td>
                                <?= $k['tahun']; ?><br>
                                <span style="color:<?= $k['warna']; ?>">●</span> <?= $k['warna']; ?>
                            </td>
                            <td>Rp <?= number_format($k['harga_sewa_perhari'], 0, ',', '.'); ?></td>
                            <td>
                                <?php 
                                $status_color = [
                                    'tersedia' => 'success',
                                    'disewa' => 'warning',
                                    'maintenance' => 'danger'
                                ];
                                ?>
                                <span class="badge badge-<?= $status_color[$k['status']]; ?>">
                                    <?= ucfirst($k['status']); ?>
                                </span>
                            </td>
                            <td>
                                <a href="edit.php?id=<?= $k['id']; ?>" class="btn btn-sm btn-warning">Edit</a>
                                <a href="delete.php?id=<?= $k['id']; ?>" 
                                   class="btn btn-sm btn-danger" 
                                   onclick="return confirm('Yakin ingin menghapus?')">Hapus</a>
                            </td>
                        </tr>
                        <?php endforeach; ?>
                    <?php else: ?>
                        <tr>
                            <td colspan="8" class="text-center">Tidak ada data kendaraan</td>
                        </tr>
                    <?php endif; ?>
                </tbody>
            </table>
        </div>
    </div>
    
    <?php include '../../includes/footer.php'; ?>
</body>
</html>