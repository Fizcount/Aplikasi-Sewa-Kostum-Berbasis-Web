<?php
$page_title = "Backup & Restore Database";

// --- BAGIAN 1: LOAD ENV MANUAL ---
// Kita buat fungsi simple untuk membaca .env karena library dotenv mungkin belum terinstall
$envPath = __DIR__ . '/../.env';

if (file_exists($envPath)) {
    $lines = file($envPath, FILE_IGNORE_NEW_LINES | FILE_SKIP_EMPTY_LINES);
    foreach ($lines as $line) {
        // Lewati komentar
        if (strpos(trim($line), '#') === 0) continue;
        
        // Pisahkan key dan value
        if (strpos($line, '=') !== false) {
            list($name, $value) = explode('=', $line, 2);
            $name = trim($name);
            $value = trim($value);
            
            // Definisikan sebagai konstanta jika belum ada
            if (!defined($name)) {
                define($name, $value);
            }
        }
    }
} else {
    // Fallback jika .env tidak ketemu (Jaga-jaga)
    if (!defined('DB_HOST')) define('DB_HOST', 'localhost');
    if (!defined('DB_USER')) define('DB_USER', 'root');
    if (!defined('DB_PASS')) define('DB_PASS', '');
    if (!defined('DB_NAME')) define('DB_NAME', 'sewa_kostum');
}

// --- BAGIAN 2: LOAD DEPENDENCIES ---
require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../lib/functions.php'; // Pastikan file ini ada (lihat functions.php di bawah)

$extra_css = '
<style>
    .backup-container { display: grid; gap: 2rem; }
    @media (min-width: 768px) { .backup-container { grid-template-columns: 1fr 2fr; } }
    .box { background: white; padding: 1.5rem; border-radius: 10px; box-shadow: 0 2px 8px rgba(0,0,0,0.1); }
    .box h3 { margin-top: 0; margin-bottom: 1rem; color: #1f2937; border-bottom: 2px solid #6366f1; padding-bottom: 0.5rem; display: inline-block; }
    .btn-backup { width: 100%; padding: 12px; background: #2563eb; color: white; border: none; cursor: pointer; border-radius: 6px; font-weight: bold; display: flex; align-items: center; justify-content: center; gap: 8px; }
    .btn-backup:hover { background: #1d4ed8; }
    .msg-success { background: #dcfce7; color: #166534; padding: 12px; border-radius: 6px; margin-top: 15px; border: 1px solid #bbf7d0; }
    .msg-error { background: #fee2e2; color: #991b1b; padding: 12px; border-radius: 6px; margin-top: 15px; border: 1px solid #fecaca; }
    .file-list { list-style: none; padding: 0; margin: 0; }
    .file-item { display: flex; justify-content: space-between; align-items: center; padding: 12px; border-bottom: 1px solid #f3f4f6; }
    .file-item:last-child { border-bottom: none; }
    .file-item:hover { background-color: #f9fafb; } 
    .file-info { display: flex; flex-direction: column; }
    .file-name { font-weight: 500; color: #374151; }
    .file-date { font-size: 0.8rem; color: #6b7280; }
    .badge-sql { background: #e0e7ff; color: #4338ca; padding: 4px 8px; border-radius: 4px; font-size: 0.75rem; font-weight: bold; }
</style>
';

require_once __DIR__ . '/views/default/layout_top.php';

// --- BAGIAN 3: LOGIC BACKUP ---
$message = "";
$msg_type = "";

if (isset($_POST['backup'])) {
    
    // Sekarang kita bisa pakai Konstanta dari .env
    // Pastikan mysqldump path di lib/functions.php sudah benar (lihat note di bawah)
    $filename = backupDatabase(DB_HOST, DB_USER, DB_PASS, DB_NAME);

    if ($filename) {
        $message = "Backup Berhasil! <br><small>File: $filename</small>";
        $msg_type = "success";
    } else {
        $message = "Backup Gagal. <br><small>Cek konfigurasi path mysqldump di lib/functions.php</small>";
        $msg_type = "error";
    }
}

// Ambil Daftar File Backup
$backupDir = __DIR__ . '/../backup/';
$files = [];

if (is_dir($backupDir)) {
    $scanned_files = scandir($backupDir, SCANDIR_SORT_DESCENDING);
    $files = array_diff($scanned_files, array('.', '..', '.htaccess', 'index.php'));
}
?>

<div class="admin-header">
    <h1>📦 Backup & Restore Data</h1>
</div>

<div class="backup-container">
    
    <div class="box">
        <h3>Buat Backup Baru</h3>
        <p style="color: #6b7280; font-size: 0.9rem; margin-bottom: 1.5rem;">
            Klik tombol di bawah untuk menyimpan salinan database <strong><?= DB_NAME ?></strong> saat ini.
        </p>

        <form method="POST">
            <button type="submit" name="backup" class="btn-backup">
                <span>⚡</span> Backup Sekarang
            </button>
        </form>

        <?php if($message): ?>
            <div class="<?php echo ($msg_type == 'success') ? 'msg-success' : 'msg-error'; ?>">
                <?php echo $message; ?>
            </div>
        <?php endif; ?>
    </div>

    <div class="box">
        <h3>📂 Riwayat File Backup</h3>
        <?php if(count($files) > 0): ?>
            <ul class="file-list">
                <?php foreach($files as $file): ?>
                    <li class="file-item">
                        <div class="file-info">
                            <span class="file-name"><?php echo $file; ?></span>
                            <span class="file-date">
                                <?php 
                                    $filepath = $backupDir . $file;
                                    echo file_exists($filepath) ? date("d F Y H:i", filemtime($filepath)) : '-'; 
                                ?>
                            </span>
                        </div>
                        <span class="badge-sql">SQL</span>
                    </li>
                <?php endforeach; ?>
            </ul>
        <?php else: ?>
            <p style="text-align: center; color: #9ca3af; padding: 20px;">Belum ada file backup.</p>
        <?php endif; ?>
    </div>

</div>

<?php require_once __DIR__ . '/views/default/layout_bottom.php'; ?>