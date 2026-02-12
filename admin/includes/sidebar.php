<?php
// Ambil nama file saat ini untuk logika menu aktif
$current_page = basename($_SERVER['PHP_SELF']);

// Hitung antrean verifikasi agar muncul di semua halaman admin
$pending_ktp = $db->query("SELECT COUNT(*) as total FROM users WHERE status_verifikasi = 'pending'")->fetch()['total'];
?>
<div class="sidebar">
    <h2>🏠 Sewa Kostum</h2>
    <ul class="sidebar-menu">
        <li class="<?php echo ($current_page == 'dashboard.php') ? 'active' : ''; ?>">
            <a href="dashboard.php">📊 Dashboard</a>
        </li>
        <li class="<?php echo ($current_page == 'kostum.php') ? 'active' : ''; ?>">
            <a href="kostum.php">🎭 Kostum</a>
        </li>
        <li class="<?php echo ($current_page == 'kategori.php') ? 'active' : ''; ?>">
            <a href="kategori.php">🏷️ Kategori</a>
        </li>
        <li class="<?php echo ($current_page == 'sewa.php') ? 'active' : ''; ?>">
            <a href="sewa.php">📝 Penyewaan</a>
        </li>
        <li class="<?php echo ($current_page == 'verifikasi_user.php') ? 'active' : ''; ?>">
            <a href="verifikasi_user.php">🆔 Verifikasi User 
                <?php if($pending_ktp > 0): ?>
                    <span class="badge-pending"><?php echo $pending_ktp; ?></span>
                <?php endif; ?>
            </a>
        </li>
        <li class="<?php echo ($current_page == 'laporan.php') ? 'active' : ''; ?>">
            <a href="laporan.php">📈 Laporan</a>
        </li>
        <li><a href="../auth/logout.php" style="color: #ef4444;">🚪 Logout</a></li>
    </ul>
</div>