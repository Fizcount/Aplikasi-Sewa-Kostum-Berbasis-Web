<?php
require_once '../config/database.php';
require_once '../lib/auth.php';
must_user();

$database = new Database();
$db = $database->getConnection();
$user_id = $_SESSION['user_id'];

$error = '';
$success = '';

// Ambil status verifikasi terbaru
$query_user = "SELECT status_verifikasi, foto_ktp FROM users WHERE id_user = :id";
$stmt_user = $db->prepare($query_user);
$stmt_user->execute([':id' => $user_id]);
$user = $stmt_user->fetch();

if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_FILES['foto_ktp'])) {
    $file = $_FILES['foto_ktp'];
    
    // Validasi file
    $allowed_types = ['image/jpeg', 'image/png', 'image/jpg'];
    $max_size = 2 * 1024 * 1024; // 2MB
    
    if (!in_array($file['type'], $allowed_types)) {
        $error = "Hanya file JPG/PNG yang diperbolehkan!";
    } elseif ($file['size'] > $max_size) {
        $error = "Ukuran file maksimal 2MB!";
    } else {
        // Buat folder jika belum ada
        $target_dir = "../assets/img/ktp/";
        if (!is_dir($target_dir)) {
            mkdir($target_dir, 0777, true);
        }

        // Penamaan file unik: ktp_userid_timestamp.ext
        $ext = pathinfo($file['name'], PATHINFO_EXTENSION);
        $filename = "ktp_" . $user_id . "_" . time() . "." . $ext;
        $target_file = $target_dir . $filename;
        
        if (move_uploaded_file($file['tmp_name'], $target_file)) {
            // Hapus foto KTP lama jika ada
            if ($user['foto_ktp'] && file_exists($target_dir . $user['foto_ktp'])) {
                unlink($target_dir . $user['foto_ktp']);
            }

            // Update database: status jadi 'pending' untuk diverifikasi admin
            $update = $db->prepare("UPDATE users SET foto_ktp = :foto, status_verifikasi = 'pending' WHERE id_user = :id");
            if ($update->execute([':foto' => $filename, ':id' => $user_id])) {
                $success = "KTP berhasil diunggah! Mohon tunggu verifikasi dari admin.";
                // Refresh data user
                $user['status_verifikasi'] = 'pending';
                $user['foto_ktp'] = $filename;
            } else {
                $error = "Gagal memperbarui data di database.";
            }
        } else {
            $error = "Gagal mengunggah file ke server.";
        }
    }
}
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Upload KTP - Sewa Kostum</title>
    <link rel="stylesheet" href="../assets/css/style.css">
</head>
<body>
    <?php include '../includes/header_user.php'; ?>

    <div class="container" style="padding: 2rem 0;">
        <div style="background: white; border-radius: 10px; padding: 2rem; box-shadow: 0 4px 6px rgba(0,0,0,0.1); max-width: 500px; margin: 0 auto;">
            <h2 style="margin-bottom: 1rem;">Verifikasi Identitas (KTP)</h2>
            
            <div style="margin-bottom: 1.5rem; padding: 1rem; border-radius: 5px; background: #f3f4f6; text-align: center;">
                Status Saat Ini: 
                <span class="status-badge status-<?php echo $user['status_verifikasi']; ?>">
                    <?php echo strtoupper($user['status_verifikasi']); ?>
                </span>
            </div>

            <?php if ($success): ?>
                <div class="alert alert-success"><?php echo $success; ?></div>
            <?php endif; ?>

            <?php if ($error): ?>
                <div class="alert alert-error"><?php echo $error; ?></div>
            <?php endif; ?>

            <?php if ($user['status_verifikasi'] === 'verified'): ?>
                <div class="alert alert-success">
                    Akun Anda sudah terverifikasi. Anda bebas melakukan penyewaan kostum.
                </div>
                <a href="katalog.php" class="btn btn-primary btn-block" style="text-align:center;">Mulai Sewa Kostum</a>
            <?php else: ?>
                <p style="color: var(--gray); font-size: 0.9rem; margin-bottom: 1.5rem;">
                    Silakan unggah foto KTP asli Anda untuk syarat jaminan penyewaan. Data Anda akan kami jaga kerahasiaannya.
                </p>

                <form method="POST" enctype="multipart/form-data">
                    <div class="form-group">
                        <label>Foto KTP (JPG/PNG, Max 2MB)</label>
                        <input type="file" name="foto_ktp" accept="image/*" required>
                    </div>
                    
                    <button type="submit" class="btn btn-primary btn-block">
                        <?php echo $user['status_verifikasi'] === 'pending' ? 'Upload Ulang KTP' : 'Unggah KTP Sekarang'; ?>
                    </button>
                </form>
            <?php endif; ?>

            <?php if ($user['foto_ktp']): ?>
                <div style="margin-top: 2rem; text-align: center;">
                    <p style="font-size: 0.8rem; color: var(--gray); margin-bottom: 0.5rem;">KTP yang Anda unggah:</p>
                    <img src="../assets/img/ktp/<?php echo $user['foto_ktp']; ?>" style="width: 100%; border-radius: 5px; border: 1px solid var(--border);">
                </div>
            <?php endif; ?>
        </div>
    </div>
</body>
</html>