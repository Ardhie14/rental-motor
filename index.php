<?php
require_once 'config/session.php';
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Rental Motor - Home</title>
    <link rel="stylesheet" href="assets/css/style.css">
    <style>
        .hero-section {
            background: linear-gradient(rgba(213, 0, 0, 0.9), rgba(183, 28, 28, 0.9)),
                        url('assets/images/hero-bg.jpg');
            background-size: cover;
            background-position: center;
            color: white;
            text-align: center;
            padding: 100px 20px;
        }
        
        .hero-section h1 {
            font-size: 3em;
            margin-bottom: 20px;
        }
        
        .hero-section p {
            font-size: 1.2em;
            margin-bottom: 30px;
            max-width: 600px;
            margin-left: auto;
            margin-right: auto;
        }
        
        .features {
            padding: 80px 20px;
            background: white;
        }
        
        .features h2 {
            text-align: center;
            color: #d50000;
            margin-bottom: 50px;
        }
        
        .feature-grid {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(300px, 1fr));
            gap: 30px;
            max-width: 1200px;
            margin: 0 auto;
        }
        
        .feature-card {
            text-align: center;
            padding: 30px;
            border-radius: 10px;
            box-shadow: 0 5px 15px rgba(0,0,0,0.1);
            transition: transform 0.3s;
        }
        
        .feature-card:hover {
            transform: translateY(-10px);
        }
        
        .feature-icon {
            font-size: 50px;
            color: #d50000;
            margin-bottom: 20px;
        }
        
        .cta-section {
            background: #f5f5f5;
            padding: 80px 20px;
            text-align: center;
        }
        
        .cta-buttons {
            display: flex;
            justify-content: center;
            gap: 20px;
            margin-top: 30px;
        }
    </style>
</head>
<body>
    <?php include 'includes/header.php'; ?>
    
    <div class="hero-section">
        <h1>RENTAL MOTOR TERPERCAYA</h1>
        <p>Solusi transportasi terbaik dengan armada motor berkualitas dan pelayanan profesional. Sewa motor mudah, aman, dan nyaman.</p>
        <?php if (!isLoggedIn()): ?>
            <div class="cta-buttons">
                <a href="auth/login.php" class="btn btn-primary" style="padding: 15px 30px; font-size: 18px;">LOGIN</a>
                <a href="auth/register.php" class="btn btn-secondary" style="padding: 15px 30px; font-size: 18px;">DAFTAR</a>
            </div>
        <?php else: ?>
            <div class="cta-buttons">
                <a href="<?= isAdmin() ? 'admin/dashboard.php' : 'user/dashboard.php'; ?>" 
                   class="btn btn-primary" style="padding: 15px 30px; font-size: 18px;">
                   DASHBOARD
                </a>
            </div>
        <?php endif; ?>
    </div>
    
    <div class="features">
        <h2>Mengapa Memilih Kami?</h2>
        <div class="feature-grid">
            <div class="feature-card">
                <div class="feature-icon">🏍️</div>
                <h3>Armada Berkualitas</h3>
                <p>Motor terawat dengan kondisi terbaik untuk kenyamanan perjalanan Anda</p>
            </div>
            
            <div class="feature-card">
                <div class="feature-icon">💰</div>
                <h3>Harga Terjangkau</h3>
                <p>Tarif sewa kompetitif dengan berbagai pilihan paket sesuai kebutuhan</p>
            </div>
            
            <div class="feature-card">
                <div class="feature-icon">🛡️</div>
                <h3>Proses Mudah</h3>
                <p>Sistem online yang simpel, cepat, dan transparan tanpa ribet</p>
            </div>
            
            <div class="feature-card">
                <div class="feature-icon">📱</div>
                <h3>24/7 Support</h3>
                <p>Layanan pelanggan siap membantu kapan saja Anda membutuhkan</p>
            </div>
        </div>
    </div>
    
    <div class="cta-section">
        <h2 style="color: #d50000;">Siap Mulai Menyewa?</h2>
        <p style="font-size: 1.2em; margin-bottom: 30px;">Bergabunglah dengan ribuan pelanggan yang telah mempercayakan kebutuhan transportasi mereka kepada kami</p>
        <?php if (!isLoggedIn()): ?>
            <a href="auth/register.php" class="btn btn-primary" style="padding: 15px 40px; font-size: 18px;">DAFTAR SEKARANG</a>
        <?php endif; ?>
    </div>
    
    <?php include 'includes/footer.php'; ?>
</body>
</html>