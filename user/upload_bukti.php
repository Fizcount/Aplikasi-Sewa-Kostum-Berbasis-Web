<?php
require_once '../config/database.php';
require_once '../lib/auth.php';
must_user();

$database = new Database();
$db = $database->getConnection();

// Mengambil id_sewa bisa dari SESSION (setelah booking) atau dari GET (dari riwayat)
$id_sewa = $_GET['id_sewa'] ?? $_SESSION['id_sewa'] ?? null;

if (!$id_sewa) {
    header('Location: riwayat.php');
    exit;
}

// Cek data sewa milik user yang login
$query_check = "SELECT s.*, p.id_pembayaran 
                FROM sewa s 
                LEFT JOIN pembayaran p ON s.id_sewa = p.id_sewa 
                WHERE s.id_sewa = :id AND s.id_user = :user_id";
$stmt_check = $db->prepare($query_check);
$stmt_check->execute([':id' => $id_sewa, ':user_id' => $_SESSION['user_id']]);
$sewa = $stmt_check->fetch();

if (!$sewa) {
    header('Location: riwayat.php');
    exit;
}

$error = '';
$success = '';

// Jika sudah ada ID pembayaran, berarti sudah pernah upload
if ($sewa['id_pembayaran']) {
    $success = "Anda sudah mengunggah bukti pembayaran untuk pesanan ini. Silakan tunggu verifikasi admin.";
}

if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_FILES['bukti_bayar']) && !$sewa['id_pembayaran']) {
    $file = $_FILES['bukti_bayar'];
    $allowed_types = ['image/jpeg', 'image/png', 'image/jpg'];
    $max_size = 2 * 1024 * 1024; // 2MB
    
    if ($file['error'] !== 0) {
        $error = "Terjadi kesalahan saat mengunggah file.";
    } elseif (!in_array($file['type'], $allowed_types)) {
        $error = "Hanya file JPG/PNG yang diperbolehkan!";
    } elseif ($file['size'] > $max_size) {
        $error = "Ukuran file maksimal 2MB!";
    } else {
        $ext = pathinfo($file['name'], PATHINFO_EXTENSION);
        $filename = 'bayar_' . $id_sewa . '_' . time() . '.' . $ext;
        $target_dir = "../assets/img/uploads/";
        $target_file = $target_dir . $filename;
        
        if (move_uploaded_file($file['tmp_name'], $target_file)) {
            $query = "INSERT INTO pembayaran (id_sewa, bukti_bayar, status_bayar, tanggal_bayar) 
                      VALUES (:id_sewa, :bukti_bayar, 'pending', NOW())";
            
            $stmt = $db->prepare($query);
            $stmt->bindParam(':id_sewa', $id_sewa);
            $stmt->bindParam(':bukti_bayar', $filename);
            
            if ($stmt->execute()) {
                unset($_SESSION['booking_success']);
                unset($_SESSION['id_sewa']);
                $success = "Bukti pembayaran berhasil diupload! Admin akan segera memverifikasi pesanan Anda.";
            } else {
                $error = "Terjadi kesalahan database!";
                if (file_exists($target_file)) unlink($target_file);
            }
        } else {
            $error = "Gagal memindahkan file ke folder server!";
        }
    }
}
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Pembayaran Pesanan #<?php echo $id_sewa; ?></title>
    <link rel="stylesheet" href="../assets/css/style.css">
    <style>
        .payment-methods {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(200px, 1fr));
            gap: 1rem;
            margin-bottom: 2rem;
        }
        .method-card {
            border: 1px solid #e5e7eb;
            padding: 1rem;
            border-radius: 8px;
            background: #f9fafb;
        }
        .method-card strong {
            display: block;
            color: #6366f1;
            margin-bottom: 0.2rem;
        }
        .method-card p {
            font-size: 0.85rem;
            margin: 0;
            color: #4b5563;
        }
        .upload-section {
            background: #f3f4f6;
            padding: 1.5rem;
            border-radius: 10px;
            border: 2px dashed #d1d5db;
        }
    </style>
</head>
<body>
    <?php include '../includes/header_user.php'; ?>

    <div class="container" style="padding: 2rem 0;">
        <div style="background: white; border-radius: 10px; padding: 2rem; box-shadow: 0 10px 15px -3px rgba(0,0,0,0.1); max-width: 700px; margin: 0 auto;">
            <h2 style="margin-bottom: 0.5rem; text-align: center;">Konfirmasi Pembayaran</h2>
            <p style="text-align: center; color: #666; margin-bottom: 2rem;">ID Pesanan: #<?php echo $id_sewa; ?></p>

            <div style="background: #eef2ff; padding: 1rem; border-radius: 8px; margin-bottom: 2rem; text-align: center;">
                <p style="margin: 0; color: #4338ca;">Total Tagihan:</p>
                <h1 style="margin: 0.5rem 0; color: #6366f1;">Rp <?php echo number_format($sewa['total_harga'], 0, ',', '.'); ?></h1>
            </div>

            <h3 style="margin-bottom: 1rem;">Opsi Metode Pembayaran:</h3>
            <div class="payment-methods">
                <div class="method-card">
                    <strong>Bank Mandiri</strong>
                    <p>123-456-7890</p>
                    <p>A/N Sewa Kostum Official</p>
                </div>
                <div class="method-card">
                    <strong>Bank BCA</strong>
                    <p>098-765-4321</p>
                    <p>A/N Sewa Kostum Official</p>
                </div>
                <div class="method-card">
                    <strong>E-Wallet (OVO/DANA)</strong>
                    <p>0812-3456-7890</p>
                    <p>A/N Sewa Kostum Official</p>
                </div>
            </div>

            <?php if ($success): ?>
                <div class="alert alert-success" style="margin-bottom: 1.5rem;"><?php echo $success; ?></div>
                <a href="riwayat.php" class="btn btn-primary" style="display: block; text-align: center;">Kembali ke Riwayat</a>
            <?php else: ?>
                <?php if ($error): ?>
                    <div class="alert alert-error" style="margin-bottom: 1.5rem;"><?php echo $error; ?></div>
                <?php endif; ?>

                <form method="POST" enctype="multipart/form-data">
                    <div class="upload-section">
                        <label style="display: block; margin-bottom: 1rem; font-weight: bold;">Upload Bukti Transfer:</label>
                        <input type="file" name="bukti_bayar" accept="image/*" required style="margin-bottom: 0.5rem;">
                        <p style="font-size: 0.8rem; color: #6b7280; margin: 0;">Maksimal ukuran file 2MB (JPG, JPEG, atau PNG).</p>
                    </div>

                    <button type="submit" class="btn btn-primary btn-block" style="margin-top: 2rem; padding: 1rem;">Kirim Bukti Pembayaran</button>
                    <a href="riwayat.php" style="display: block; text-align: center; margin-top: 1rem; color: #9ca3af; text-decoration: none; font-size: 0.9rem;">Bayar Nanti</a>
                </form>
            <?php endif; ?>
        </div>
    </div>
</body>
</html>