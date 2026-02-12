<?php
// 1. Ambil nama file saat ini untuk logika menu aktif
$current_page = basename($_SERVER['PHP_SELF']);

// 2. Inisialisasi variabel default
$status_v = 'belum';
$is_logged_in = isset($_SESSION['user_id']);

// 3. Hanya jalankan query jika user sudah login
if ($is_logged_in) {
    require_once '../config/database.php';
    try {
        $db_header = (new Database())->getConnection();
        $stmt_head = $db_header->prepare("SELECT status_verifikasi FROM users WHERE id_user = :id");
        $stmt_head->execute([':id' => $_SESSION['user_id']]);
        $user_head = $stmt_head->fetch();
        
        $status_v = $user_head['status_verifikasi'] ?? 'belum';
    } catch (Exception $e) {
        // Silently fail
    }
}
?>
<header class="main-header">
    <div class="container">
        <nav class="navbar">
            <div class="logo">🎭 SewaKostum</div>
            
            <ul class="nav-links">
                <li>
                    <a href="katalog.php" class="nav-item <?php echo ($current_page == 'katalog.php') ? 'active' : ''; ?>">
                        Katalog
                    </a>
                </li>
                <?php if ($is_logged_in): ?>
                    <li>
                        <a href="riwayat.php" class="nav-item <?php echo ($current_page == 'riwayat.php') ? 'active' : ''; ?>">
                            Riwayat
                        </a>
                    </li>
                <?php endif; ?>
            </ul>

            <div class="user-menu">
                <?php if ($is_logged_in): ?>
                    <div class="user-info">
                        <span class="user-name">
                            Halo, <?php echo htmlspecialchars($_SESSION['nama']); ?>
                            <?php if ($status_v === 'verified'): ?>
                                <span class="verified-badge" title="Akun Terverifikasi">✔</span>
                            <?php endif; ?>
                        </span>
                        <small class="user-status">
                            Status: <span class="status-text <?php echo $status_v; ?>"><?php echo strtoupper($status_v); ?></span>
                        </small>
                    </div>

                    <?php if ($status_v !== 'verified'): ?>
                        <a href="upload_ktp.php" class="btn-verif <?php echo ($current_page == 'upload_ktp.php') ? 'btn-active' : ''; ?>">
                            <?php echo $status_v === 'pending' ? 'Cek KTP' : 'Verifikasi KTP'; ?>
                        </a>
                    <?php endif; ?>

                    <a href="../auth/logout.php" class="btn-logout">Logout</a>

                <?php else: ?>
                    <a href="../auth/login.php" class="login-link">Login</a>
                    <a href="../auth/register.php" class="btn-register">Daftar</a>
                <?php endif; ?>
            </div>
        </nav>
    </div>
</header>

<style>
    /* Reset & Base Header */
    .main-header {
        background-color: #1f2937; /* Warna gelap solid agar teks putih menonjol */
        padding: 0.8rem 0;
        border-bottom: 3px solid #6366f1; /* Garis bawah indigo untuk estetika */
        box-shadow: 0 4px 10px rgba(0, 0, 0, 0.3);
        position: sticky;
        top: 0;
        z-index: 1000;
    }

    .navbar {
        display: flex;
        justify-content: space-between;
        align-items: center;
    }

    .logo {
        color: #ffffff;
        font-weight: 800;
        font-size: 1.5rem;
        text-shadow: 0 2px 4px rgba(0,0,0,0.3);
    }

    /* Navigation Links - Perbaikan Kontras */
    .nav-links {
        display: flex;
        list-style: none;
        gap: 1rem;
        margin: 0;
        padding: 0;
    }

    .nav-item {
        text-decoration: none;
        font-weight: 700;
        font-size: 1rem;
        padding: 0.6rem 1.2rem;
        transition: all 0.3s ease;
        border-radius: 8px;
         color: #d1d5db !important; /* Abu-abu terang (lebih kontras dari sebelumnya) */
    }

    /* Efek Saat Halaman Aktif (Menyala Putih Terang) */
    .nav-item.active {
        color: #ffffff !important; 
        background-color: #4f46e5; /* Background biru indigo agar sangat terlihat */
        box-shadow: 0 0 15px rgba(99, 102, 241, 0.4);
    }

    .nav-item:hover {
        color: #ffffff;
        background-color: #374151;
    }

    /* User Info & Menu */
    .user-menu {
        display: flex;
        align-items: center;
        gap: 1rem;
    }

    .user-info {
        text-align: right;
        line-height: 1.2;
    }

    .user-name {
        display: block;
        color: #ffffff;
        font-weight: 700;
        font-size: 0.95rem;
    }

    .user-status {
        font-size: 0.75rem;
        color: #9ca3af;
    }

    /* Status Colors */
    .status-text.verified { color: #4ade80; font-weight: bold; }
    .status-text.pending { color: #fbbf24; font-weight: bold; }
    .status-text.belum, .status-text.ditolak { color: #f87171; font-weight: bold; }

    /* Buttons */
    .btn-verif {
        background-color: #fbbf24;
        color: #000;
        padding: 0.5rem 1rem;
        border-radius: 6px;
        font-weight: 800;
        font-size: 0.75rem;
        text-decoration: none;
        border: 2px solid transparent;
        transition: 0.3s;
    }

    .btn-verif:hover {
        background-color: #f59e0b;
        transform: translateY(-2px);
    }

    .btn-logout {
        color: #ffffff;
        text-decoration: none;
        font-weight: 600;
        font-size: 0.75rem;
        background-color: #ef4444;
        padding: 0.5rem 1rem;
        border-radius: 6px;
        transition: 0.3s;
    }

    .btn-logout:hover {
        background-color: #dc2626;
    }
</style>