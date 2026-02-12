<?php
// sidebar.php
?>

<div class="sidebar">
    <h2>🏠 Sewa Kostum</h2>

    <ul class="sidebar-menu">
        <li class="<?php echo ($current_page == 'dashboard.php') ? 'active' : ''; ?>">
            <a href="<?php echo $BASE_PATH; ?>/admin/dashboard.php"><span>📊 Dashboard</span></a>
        </li>

        <li class="<?php echo ($current_page == 'kostum.php') ? 'active' : ''; ?>">
            <a href="<?php echo $BASE_PATH; ?>/admin/kostum.php"><span>🎭 Kostum</span></a>
        </li>

        <li class="<?php echo ($current_page == 'kategori.php') ? 'active' : ''; ?>">
            <a href="<?php echo $BASE_PATH; ?>/admin/kategori.php"><span>🏷️ Kategori</span></a>
        </li>

        <li class="<?php echo ($current_page == 'sewa.php') ? 'active' : ''; ?>">
            <a href="<?php echo $BASE_PATH; ?>/admin/sewa.php"><span>📝 Penyewaan</span></a>
        </li>

        <li class="<?php echo ($current_page == 'verifikasi_user.php') ? 'active' : ''; ?>">
            <a href="<?php echo $BASE_PATH; ?>/admin/verifikasi_user.php">
                <span>🆔 Verifikasi User</span>
                <?php if($pending_ktp > 0): ?>
                    <span class="badge-pending"><?php echo $pending_ktp; ?></span>
                <?php endif; ?>
            </a>
        </li>

        <li class="<?php echo ($current_page == 'users.php') ? 'active' : ''; ?>">
            <a href="<?php echo $BASE_PATH; ?>/admin/users.php"><span>👤 Manajemen User</span></a>
        </li>

        <li class="<?php echo ($current_page == 'laporan.php') ? 'active' : ''; ?>">
            <a href="<?php echo $BASE_PATH; ?>/admin/laporan.php"><span>📈 Laporan</span></a>
        </li>
        <li class="<?php echo ($current_page == 'backup.php') ? 'active' : ''; ?>">
    <a href="<?php echo $BASE_PATH; ?>/admin/backup.php"><span>📦 Backup Data</span></a>
</li>


        <li>
            <a href="<?php echo $BASE_PATH; ?>/auth/logout.php" style="color: #ef4444;">
                <span>🚪 Logout</span>
            </a>
        </li>
    </ul>
</div>
