<?php
require_once __DIR__ . '/config/database.php';
require_once __DIR__ . '/lib/auth.php';


// Redirect jika sudah login
if (is_logged_in()) {
    if (is_admin()) {
        header('Location: admin/dashboard.php');
    } else {
        header('Location: user/katalog.php');
    }
    exit;
}
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Sewa Kostum - Rental Kostum Terbaik & Terpercaya</title>
    <link rel="stylesheet" href="assets/css/style.css">
    <style>
        /* Tambahan style cepat untuk Landing Page */
        .hero {
            background: linear-gradient(rgba(0,0,0,0.6), rgba(0,0,0,0.6)), url('assets/img/hero-bg.jpg'); /* Pastikan ada gambar bg */
            background-size: cover;
            background-position: center;
            height: 80vh;
            display: flex;
            align-items: center;
            color: white;
            text-align: center;
        }
        .feature-box {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(250px, 1fr));
            gap: 2rem;
            margin-top: 3rem;
        }
        .feature-card {
            background: #f9fafb;
            padding: 2rem;
            border-radius: 10px;
            text-align: center;
        }
    </style>
</head>
<body>
    <header>
        <div class="container">
            <nav class="navbar">
                <div class="logo">🎭 SewaKostum</div>
                <ul class="nav-links">
                    <li><a href="#about">Tentang</a></li>
                    <li><a href="#features">Keunggulan</a></li>
                </ul>
                <div class="user-menu">
                    <a href="auth/login.php" class="btn btn-secondary">Login</a>
                    <a href="auth/register.php" class="btn btn-primary">Daftar</a>
                </div>
            </nav>
        </div>
    </header>

    <section class="hero">
        <div class="container">
            <h1 style="font-size: 3rem; margin-bottom: 1rem;">Sewa Kostum Berkualitas & Mudah</h1>
            <p style="font-size: 1.2rem; margin-bottom: 2rem;">Temukan koleksi kostum terbaik untuk acara pesta, teater, dan cosplay.</p>
            <div style="display: flex; gap: 1rem; justify-content: center;">
                <a href="auth/register.php" class="btn btn-primary btn-lg">Mulai Sekarang</a>
            </div>
        </div>
    </section>

    <section id="features" style="padding: 4rem 0;">
        <div class="container">
            <h2 style="text-align: center;">Mengapa Memilih Kami?</h2>
            <div class="feature-box">
                <div class="feature-card">
                    <div style="font-size: 2.5rem;">🛡️</div>
                    <h3>Keamanan Terjamin</h3>
                    <p>Proses verifikasi identitas resmi (KTP) untuk keamanan transaksi kedua belah pihak.</p>
                </div>
                <div class="feature-card">
                    <div style="font-size: 2.5rem;">🎭</div>
                    <h3>Koleksi Lengkap</h3>
                    <p>Mulai dari kostum profesi, superhero, hingga pakaian adat tersedia di sini.</p>
                </div>
                <div class="feature-card">
                    <div style="font-size: 2.5rem;">💰</div>
                    <h3>Harga Terjangkau</h3>
                    <p>Sewa harian dengan harga bersaing dan proses pembayaran yang mudah.</p>
                </div>
            </div>
        </div>
    </section>

    <section id="about" style="padding: 4rem 0; background: #f3f4f6;">
        <div class="container">
            <h2 style="text-align: center; margin-bottom: 2rem;">Tentang SewaKostum</h2>
            <p style="text-align: center; max-width: 800px; margin: 0 auto; line-height: 1.8; color: #4b5563;">
                SewaKostum adalah platform penyewaan kostum terpercaya sejak 2026. Kami percaya bahwa setiap acara spesial membutuhkan sentuhan kostum yang tepat. Dengan sistem manajemen stok otomatis dan verifikasi identitas, kami memastikan pengalaman sewa Anda lancar dan aman.
            </p>
        </div>
    </section>

    <footer style="background: #1f2937; color: white; padding: 3rem 0;">
        <div class="container" style="text-align: center;">
            <div class="logo" style="margin-bottom: 1rem; font-size: 1.5rem;">🎭 SewaKostum</div>
            <p style="color: #9ca3af; margin-bottom: 2rem;">Solusi rental kostum no. 1 di Indonesia.</p>
            <hr style="border: 0; border-top: 1px solid #374151; margin-bottom: 2rem;">
            <p>&copy; 2026 SewaKostum. Dibuat dengan penuh dedikasi.</p>
        </div>
    </footer>
</body>
</html>