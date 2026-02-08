-- ============================================
-- DATABASE: rental_motor
-- VERSION: 1.0.0 (SIMPLIFIED)
-- CREATED: 2024
-- ============================================

-- 1. BUAT DATABASE
CREATE DATABASE IF NOT EXISTS rental_motor;
USE rental_motor;

-- 2. BUAT TABEL USERS (UNTUK LOGIN)
CREATE TABLE users (
    id INT PRIMARY KEY AUTO_INCREMENT,
    username VARCHAR(50) UNIQUE NOT NULL,
    password VARCHAR(255) NOT NULL,
    role ENUM('admin','user') DEFAULT 'user',
    nama_lengkap VARCHAR(100),
    email VARCHAR(100),
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- 3. BUAT TABEL PELANGGAN
CREATE TABLE pelanggan (
    id INT PRIMARY KEY AUTO_INCREMENT,
    user_id INT NULL,
    nama VARCHAR(100) NOT NULL,
    alamat TEXT,
    no_ktp VARCHAR(20) UNIQUE,
    no_telepon VARCHAR(15),
    email VARCHAR(100),
    foto_ktp VARCHAR(255),
    status ENUM('aktif','nonaktif') DEFAULT 'aktif',
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- 4. BUAT TABEL KENDARAAN (MOTOR)
CREATE TABLE kendaraan (
    id INT PRIMARY KEY AUTO_INCREMENT,
    merk VARCHAR(50) NOT NULL,
    model VARCHAR(50) NOT NULL,
    plat_nomor VARCHAR(15) UNIQUE NOT NULL,
    tahun YEAR,
    warna VARCHAR(30),
    harga_sewa_perhari DECIMAL(10,2) NOT NULL,
    status ENUM('tersedia','disewa','maintenance') DEFAULT 'tersedia',
    foto_kendaraan VARCHAR(255),
    deskripsi TEXT,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- 5. BUAT TABEL TRANSAKSI SEWA
CREATE TABLE transaksi_sewa (
    id INT PRIMARY KEY AUTO_INCREMENT,
    kode_transaksi VARCHAR(20) UNIQUE NOT NULL,
    pelanggan_id INT NOT NULL,
    kendaraan_id INT NOT NULL,
    tgl_sewa DATE NOT NULL,
    tgl_rencana_kembali DATE NOT NULL,
    total_hari INT NOT NULL,
    total_biaya DECIMAL(10,2) NOT NULL,
    deposit DECIMAL(10,2) DEFAULT 0,
    catatan TEXT,
    status ENUM('pending','aktif','selesai','batal') DEFAULT 'pending',
    admin_id INT NULL,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- 6. BUAT TABEL PENGEMBALIAN
CREATE TABLE pengembalian (
    id INT PRIMARY KEY AUTO_INCREMENT,
    transaksi_id INT NOT NULL,
    tgl_actual_kembali DATE NOT NULL,
    keterlambatan_hari INT DEFAULT 0,
    biaya_denda DECIMAL(10,2) DEFAULT 0,
    alasan_denda TEXT,
    kondisi_kendaraan TEXT,
    deposit_dikembalikan DECIMAL(10,2) DEFAULT 0,
    admin_id INT NULL,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- 7. BUAT TABEL DENDA
CREATE TABLE denda (
    id INT PRIMARY KEY AUTO_INCREMENT,
    transaksi_id INT NOT NULL,
    jenis ENUM('keterlambatan','kerusakan','lainnya') DEFAULT 'keterlambatan',
    biaya_denda DECIMAL(10,2) NOT NULL,
    alasan TEXT,
    status ENUM('lunas','belum') DEFAULT 'belum',
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- 8. BUAT TABEL PENGATURAN SISTEM
CREATE TABLE sistem_pengaturan (
    id INT PRIMARY KEY AUTO_INCREMENT,
    setting_key VARCHAR(50) UNIQUE NOT NULL,
    setting_value TEXT,
    keterangan VARCHAR(255),
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- ============================================
-- INSERT DATA DEFAULT
-- ============================================

-- Insert user admin (password: admin123)
INSERT INTO users (username, password, role, nama_lengkap, email) 
VALUES ('admin', 'admin123', 'admin', 'Administrator', 'admin@rentalmotor.com');

-- Insert user biasa (password: user123)
INSERT INTO users (username, password, role, nama_lengkap, email) 
VALUES ('user', 'user123', 'user', 'Pelanggan Demo', 'user@example.com');

-- Insert contoh pelanggan
INSERT INTO pelanggan (user_id, nama, no_ktp, no_telepon, email, alamat, status) 
VALUES 
(2, 'Pelanggan Demo', '1234567890123456', '081234567890', 'user@example.com', 'Jl. Contoh No. 123', 'aktif'),
(NULL, 'Budi Santoso', '2345678901234567', '081298765432', 'budi@example.com', 'Jl. Merdeka No. 45', 'aktif'),
(NULL, 'Siti Aminah', '3456789012345678', '081312345678', 'siti@example.com', 'Jl. Sudirman No. 78', 'aktif');

-- Insert contoh kendaraan
INSERT INTO kendaraan (merk, model, plat_nomor, tahun, warna, harga_sewa_perhari, status, deskripsi) 
VALUES 
('Honda', 'Beat', 'B 1234 ABC', 2023, 'Merah', 50000, 'tersedia', 'Motor matic irit bensin, kondisi baru'),
('Yamaha', 'NMAX', 'B 5678 XYZ', 2023, 'Hitam', 80000, 'tersedia', 'Motor matic premium, full LED lighting'),
('Suzuki', 'GSX 150', 'B 9012 DEF', 2022, 'Biru', 70000, 'tersedia', 'Motor sport 150cc, performa tinggi'),
('Honda', 'Vario', 'B 3456 GHI', 2022, 'Putih', 60000, 'disewa', 'Motor matic, bagasi luas, irit'),
('Yamaha', 'R15', 'B 7890 JKL', 2023, 'Hitam', 90000, 'tersedia', 'Motor sport 150cc, fitur modern'),
('Honda', 'Scoopy', 'B 2468 MNO', 2022, 'Kuning', 55000, 'maintenance', 'Motor retro style, elegan');

-- Insert contoh transaksi
INSERT INTO transaksi_sewa (kode_transaksi, pelanggan_id, kendaraan_id, tgl_sewa, tgl_rencana_kembali, total_hari, total_biaya, deposit, status, admin_id, catatan) 
VALUES 
('TRX-20240101-0001', 2, 4, '2024-01-01', '2024-01-05', 5, 300000, 100000, 'selesai', 1, 'Customer request helm 2 buah'),
('TRX-20240110-0002', 1, 2, '2024-01-10', '2024-01-12', 3, 240000, 150000, 'aktif', 1, 'Delivery ke alamat'),
('TRX-20240115-0003', 3, 1, '2024-01-15', '2024-01-17', 3, 150000, 100000, 'pending', NULL, 'Menunggu konfirmasi');

-- Insert contoh pengembalian
INSERT INTO pengembalian (transaksi_id, tgl_actual_kembali, keterlambatan_hari, biaya_denda, alasan_denda, kondisi_kendaraan, deposit_dikembalikan, admin_id) 
VALUES 
(1, '2024-01-05', 0, 0, NULL, 'Kendaraan dalam kondisi baik, tidak ada kerusakan', 100000, 1);

-- Insert contoh denda
INSERT INTO denda (transaksi_id, jenis, biaya_denda, alasan, status) 
VALUES 
(1, 'keterlambatan', 0, 'Tepat waktu', 'lunas');

-- Insert pengaturan sistem
INSERT INTO sistem_pengaturan (setting_key, setting_value, keterangan) 
VALUES 
('nama_perusahaan', 'Rental Motor', 'Nama perusahaan'),
('alamat', 'Jl. Contoh No. 123, Kota Contoh', 'Alamat perusahaan'),
('telepon', '(021) 12345678', 'Nomor telepon'),
('email', 'info@rentalmotor.com', 'Email perusahaan'),
('denda_per_hari_persen', '20', 'Persentase denda per hari keterlambatan'),
('max_hari_sewa', '30', 'Maksimal hari sewa'),
('deposit_percentage', '200', 'Persentase deposit dari harga sewa per hari');

-- ============================================
-- CREATE INDEXES UNTUK PERFORMANCE
-- ============================================

CREATE INDEX idx_users_username ON users(username);
CREATE INDEX idx_users_role ON users(role);

CREATE INDEX idx_pelanggan_nama ON pelanggan(nama);
CREATE INDEX idx_pelanggan_status ON pelanggan(status);
CREATE INDEX idx_pelanggan_user_id ON pelanggan(user_id);

CREATE INDEX idx_kendaraan_merk ON kendaraan(merk);
CREATE INDEX idx_kendaraan_status ON kendaraan(status);
CREATE INDEX idx_kendaraan_plat ON kendaraan(plat_nomor);

CREATE INDEX idx_transaksi_kode ON transaksi_sewa(kode_transaksi);
CREATE INDEX idx_transaksi_status ON transaksi_sewa(status);
CREATE INDEX idx_transaksi_tgl_sewa ON transaksi_sewa(tgl_sewa);
CREATE INDEX idx_transaksi_pelanggan ON transaksi_sewa(pelanggan_id);
CREATE INDEX idx_transaksi_kendaraan ON transaksi_sewa(kendaraan_id);

CREATE INDEX idx_pengembalian_transaksi ON pengembalian(transaksi_id);
CREATE INDEX idx_pengembalian_tgl ON pengembalian(tgl_actual_kembali);

CREATE INDEX idx_denda_transaksi ON denda(transaksi_id);
CREATE INDEX idx_denda_status ON denda(status);

-- ============================================
-- CREATE FOREIGN KEYS (OPTIONAL)
-- ============================================

ALTER TABLE pelanggan 
ADD CONSTRAINT fk_pelanggan_user 
FOREIGN KEY (user_id) REFERENCES users(id) 
ON DELETE SET NULL;

ALTER TABLE transaksi_sewa 
ADD CONSTRAINT fk_transaksi_pelanggan 
FOREIGN KEY (pelanggan_id) REFERENCES pelanggan(id);

ALTER TABLE transaksi_sewa 
ADD CONSTRAINT fk_transaksi_kendaraan 
FOREIGN KEY (kendaraan_id) REFERENCES kendaraan(id);

ALTER TABLE transaksi_sewa 
ADD CONSTRAINT fk_transaksi_admin 
FOREIGN KEY (admin_id) REFERENCES users(id) 
ON DELETE SET NULL;

ALTER TABLE pengembalian 
ADD CONSTRAINT fk_pengembalian_transaksi 
FOREIGN KEY (transaksi_id) REFERENCES transaksi_sewa(id);

ALTER TABLE pengembalian 
ADD CONSTRAINT fk_pengembalian_admin 
FOREIGN KEY (admin_id) REFERENCES users(id) 
ON DELETE SET NULL;

ALTER TABLE denda 
ADD CONSTRAINT fk_denda_transaksi 
FOREIGN KEY (transaksi_id) REFERENCES transaksi_sewa(id);

-- ============================================
-- CREATE VIEWS UNTUK REPORTING
-- ============================================

CREATE VIEW view_laporan_transaksi AS
SELECT 
    t.id,
    t.kode_transaksi,
    t.tgl_sewa,
    t.tgl_rencana_kembali,
    t.total_hari,
    t.total_biaya,
    t.deposit,
    t.status as status_transaksi,
    t.created_at as tgl_transaksi,
    p.nama as nama_pelanggan,
    p.no_telepon,
    k.merk,
    k.model,
    k.plat_nomor,
    k.harga_sewa_perhari,
    pg.tgl_actual_kembali,
    pg.keterlambatan_hari,
    pg.biaya_denda,
    pg.deposit_dikembalikan,
    (t.total_biaya + COALESCE(pg.biaya_denda, 0)) as total_pendapatan
FROM transaksi_sewa t
LEFT JOIN pelanggan p ON t.pelanggan_id = p.id
LEFT JOIN kendaraan k ON t.kendaraan_id = k.id
LEFT JOIN pengembalian pg ON t.id = pg.transaksi_id;

CREATE VIEW view_dashboard_stats AS
SELECT 
    (SELECT COUNT(*) FROM kendaraan) as total_kendaraan,
    (SELECT COUNT(*) FROM kendaraan WHERE status = 'tersedia') as kendaraan_tersedia,
    (SELECT COUNT(*) FROM pelanggan WHERE status = 'aktif') as total_pelanggan,
    (SELECT COUNT(*) FROM transaksi_sewa WHERE status = 'aktif') as transaksi_aktif,
    (SELECT COUNT(*) FROM transaksi_sewa WHERE status = 'pending') as transaksi_pending,
    (SELECT COALESCE(SUM(total_biaya), 0) FROM transaksi_sewa 
     WHERE MONTH(created_at) = MONTH(CURDATE()) 
     AND YEAR(created_at) = YEAR(CURDATE())
     AND status = 'selesai') as pendapatan_bulan_ini,
    (SELECT COUNT(*) FROM transaksi_sewa 
     WHERE DATE(created_at) = CURDATE()) as transaksi_hari_ini;

CREATE VIEW view_kendaraan_populer AS
SELECT 
    k.id,
    k.merk,
    k.model,
    k.plat_nomor,
    COUNT(t.id) as jumlah_sewa,
    COALESCE(SUM(t.total_biaya), 0) as total_pendapatan
FROM kendaraan k
LEFT JOIN transaksi_sewa t ON k.id = t.kendaraan_id AND t.status = 'selesai'
GROUP BY k.id
ORDER BY jumlah_sewa DESC;

-- ============================================
-- TEST QUERIES (OPTIONAL)
-- ============================================

-- Test query 1: Cek semua user
SELECT 'TEST 1: Users' as test, COUNT(*) as jumlah FROM users;

-- Test query 2: Cek semua kendaraan
SELECT 'TEST 2: Kendaraan' as test, COUNT(*) as jumlah FROM kendaraan;

-- Test query 3: Cek transaksi
SELECT 'TEST 3: Transaksi' as test, COUNT(*) as jumlah FROM transaksi_sewa;

-- Test query 4: Cek view
SELECT 'TEST 4: View Dashboard' as test, total_kendaraan, total_pelanggan FROM view_dashboard_stats;

-- ============================================
-- MESSAGE SUCCESS
-- ============================================
SELECT 'DATABASE BERHASIL DIBUAT!' as message;
SELECT 'Silakan login dengan:' as instruction;
SELECT 'Admin: username=admin, password=admin123' as admin_login;
SELECT 'User: username=user, password=user123' as user_login;