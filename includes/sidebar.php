<?php if (isLoggedIn() && isAdmin()): ?>
<nav class="sidebar">
    <div class="sidebar-nav">
        <ul>
            <li><a href="/rental-motor/admin/dashboard.php" class="<?= basename($_SERVER['PHP_SELF']) == 'dashboard.php' ? 'active' : ''; ?>">
                <span class="nav-icon">📊</span> Dashboard
            </a></li>

            <li><a href="/rental-motor/admin/kendaraan/index.php" class="<?= strpos($_SERVER['PHP_SELF'], 'kendaraan') !== false ? 'active' : ''; ?>">
                <span class="nav-icon">🏍️</span> Data Kendaraan
            </a></li>

            <li><a href="/rental-motor/admin/pelanggan/index.php" class="<?= strpos($_SERVER['PHP_SELF'], 'pelanggan') !== false ? 'active' : ''; ?>">
                <span class="nav-icon">👥</span> Data Pelanggan
            </a></li>

            <li><a href="/rental-motor/admin/transaksi/index.php" class="<?= strpos($_SERVER['PHP_SELF'], 'transaksi') !== false ? 'active' : ''; ?>">
                <span class="nav-icon">📋</span> Transaksi
            </a></li>

            <li><a href="/rental-motor/admin/transaksi/sewa.php" class="<?= basename($_SERVER['PHP_SELF']) == 'sewa.php' ? 'active' : ''; ?>">
                <span class="nav-icon">➕</span> Sewa Baru
            </a></li>

            <li><a href="/rental-motor/admin/transaksi/pengembalian.php" class="<?= basename($_SERVER['PHP_SELF']) == 'pengembalian.php' ? 'active' : ''; ?>">
                <span class="nav-icon">↪️</span> Pengembalian
            </a></li>

            <li><a href="/rental-motor/admin/laporan/index.php" class="<?= strpos($_SERVER['PHP_SELF'], 'laporan') !== false ? 'active' : ''; ?>">
                <span class="nav-icon">📈</span> Laporan
            </a></li>

            <li><a href="/rental-motor/user/profile.php">
                <span class="nav-icon">⚙️</span> Pengaturan
            </a></li>
        </ul>
    </div>
</nav>
<?php endif; ?>
