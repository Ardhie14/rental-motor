<?php
require_once '../config/session.php';
require_once '../config/path.php';
?>
<nav class="navbar navbar-expand-lg navbar-dark bg-danger">
    <div class="container-fluid">
        <a class="navbar-brand" href="<?= ADMIN_URL ?>dashboard.php">
            <i class="fas fa-motorcycle"></i> Rental Motor
        </a>

        <button class="navbar-toggler" type="button" data-bs-toggle="collapse" data-bs-target="#navbarNav">
            <span class="navbar-toggler-icon"></span>
        </button>

        <div class="collapse navbar-collapse" id="navbarNav">
            <ul class="navbar-nav me-auto">
                <?php if (isAdmin()): ?>
                <li class="nav-item">
                    <a class="nav-link" href="<?= ADMIN_URL ?>dashboard.php">
                        <i class="fas fa-tachometer-alt"></i> Dashboard
                    </a>
                </li>

                <li class="nav-item dropdown">
                    <a class="nav-link dropdown-toggle" href="#" role="button" data-bs-toggle="dropdown">
                        <i class="fas fa-database"></i> Master Data
                    </a>
                    <ul class="dropdown-menu">
                        <li><a class="dropdown-item" href="<?= ADMIN_URL ?>kendaraan/index.php">
                            <i class="fas fa-motorcycle"></i> Kendaraan
                        </a></li>
                        <li><a class="dropdown-item" href="<?= ADMIN_URL ?>pelanggan/index.php">
                            <i class="fas fa-users"></i> Pelanggan
                        </a></li>
                    </ul>
                </li>

                <li class="nav-item dropdown">
                    <a class="nav-link dropdown-toggle" href="#" role="button" data-bs-toggle="dropdown">
                        <i class="fas fa-exchange-alt"></i> Transaksi
                    </a>
                    <ul class="dropdown-menu">
                        <li><a class="dropdown-item" href="<?= ADMIN_URL ?>transaksi/index.php">
                            <i class="fas fa-list"></i> Daftar Transaksi
                        </a></li>
                        <li><a class="dropdown-item" href="<?= ADMIN_URL ?>transaksi/sewa.php">
                            <i class="fas fa-plus-circle"></i> Sewa Baru
                        </a></li>
                        <li><a class="dropdown-item" href="<?= ADMIN_URL ?>transaksi/pengembalian.php">
                            <i class="fas fa-undo"></i> Pengembalian
                        </a></li>
                        <li><a class="dropdown-item" href="<?= ADMIN_URL ?>denda/index.php">
                            <i class="fas fa-money-bill-wave"></i> Kelola Denda
                        </a></li>
                    </ul>
                </li>

                <li class="nav-item dropdown">
                    <a class="nav-link dropdown-toggle" href="#" role="button" data-bs-toggle="dropdown">
                        <i class="fas fa-chart-bar"></i> Laporan
                    </a>
                    <ul class="dropdown-menu">
                        <li><a class="dropdown-item" href="<?= ADMIN_URL ?>laporan/index.php">
                            <i class="fas fa-chart-line"></i> Dashboard
                        </a></li>
                        <li><a class="dropdown-item" href="<?= ADMIN_URL ?>laporan/transaksi.php">
                            <i class="fas fa-receipt"></i> Laporan Transaksi
                        </a></li>
                        <li><a class="dropdown-item" href="<?= ADMIN_URL ?>laporan/pendapatan.php">
                            <i class="fas fa-money-bill"></i> Laporan Pendapatan
                        </a></li>
                    </ul>
                </li>

                <li class="nav-item">
                    <a class="nav-link" href="<?= ADMIN_URL ?>pengaturan/index.php">
                        <i class="fas fa-cog"></i> Pengaturan
                    </a>
                </li>

                <?php else: ?>
                <li class="nav-item">
                    <a class="nav-link" href="<?= USER_URL ?>dashboard.php">
                        <i class="fas fa-tachometer-alt"></i> Dashboard
                    </a>
                </li>
                <li class="nav-item">
                    <a class="nav-link" href="<?= USER_URL ?>kendaraan.php">
                        <i class="fas fa-motorcycle"></i> Sewa Motor
                    </a>
                </li>
                <li class="nav-item">
                    <a class="nav-link" href="<?= USER_URL ?>riwayat.php">
                        <i class="fas fa-history"></i> Riwayat
                    </a>
                </li>
                <?php endif; ?>
            </ul>

            <ul class="navbar-nav">
                <li class="nav-item dropdown">
                    <a class="nav-link dropdown-toggle" href="#" role="button" data-bs-toggle="dropdown">
                        <i class="fas fa-user"></i> <?= htmlspecialchars($_SESSION['nama']); ?>
                        <span class="badge bg-light text-dark ms-1">
                            <?= isAdmin() ? 'Admin' : 'User'; ?>
                        </span>
                    </a>
                    <ul class="dropdown-menu dropdown-menu-end">
                        <li><a class="dropdown-item" href="<?= USER_URL ?>profile.php">
                            <i class="fas fa-user-cog"></i> Profile
                        </a></li>
                        <li><hr class="dropdown-divider"></li>
                        <li><a class="dropdown-item text-danger" href="<?= AUTH_URL ?>logout.php">
                            <i class="fas fa-sign-out-alt"></i> Logout
                        </a></li>
                    </ul>
                </li>
            </ul>

        </div>
    </div>
</nav>
