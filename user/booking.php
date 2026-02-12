<?php
require_once '../config/database.php';
require_once '../lib/auth.php';
must_user();

$database = new Database();
$db = $database->getConnection();

$user_id = $_SESSION['user_id'];
$query_user = "SELECT status_verifikasi FROM users WHERE id_user = :id_user";
$stmt_user = $db->prepare($query_user);
$stmt_user->execute([':id_user' => $user_id]);
$user_data = $stmt_user->fetch();

if (!$user_data || $user_data['status_verifikasi'] !== 'verified') {
    header('Location: katalog.php?error=unverified');
    exit;
}

$id = isset($_GET['id']) ? $_GET['id'] : die('ERROR: missing ID.');

// Get costume info
$query = "SELECT * FROM kostum WHERE id_kostum = :id AND status = 'active'";
$stmt = $db->prepare($query);
$stmt->bindParam(':id', $id);
$stmt->execute();

if ($stmt->rowCount() == 0) {
    header('Location: katalog.php');
    exit;
}

$costume = $stmt->fetch();
$error = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $tanggal_sewa = $_POST['tanggal_sewa'];
    $tanggal_kembali = $_POST['tanggal_kembali'];
    $jumlah = $_POST['jumlah'];
    
    $today = date('Y-m-d');

    // --- LOGIKA PERBAIKAN STOK AMAN (REAL-TIME) ---
    // Kita menghitung: Stok Asli - (Jumlah yang sedang di-booking orang lain tapi belum di-acc/selesai)
    $query_check_stok = "SELECT 
        k.stok - IFNULL((SELECT SUM(sd.qty) FROM sewa_detail sd 
                         JOIN sewa s ON sd.id_sewa = s.id_sewa 
                         WHERE sd.id_kostum = k.id_kostum 
                         AND s.status = 'pending'), 0) as stok_tersedia
        FROM kostum k WHERE k.id_kostum = :id";
    
    $stmt_check = $db->prepare($query_check_stok);
    $stmt_check->execute([':id' => $id]);
    $stok_realtime = $stmt_check->fetch()['stok_tersedia'];

    if ($tanggal_sewa < $today) {
        $error = "Tanggal sewa tidak boleh kurang dari hari ini!";
    } elseif ($tanggal_kembali <= $tanggal_sewa) {
        $error = "Tanggal pengembalian harus lebih besar dari tanggal sewa!";
    } elseif ($jumlah > $stok_realtime) {
        // Jika stok fisik ada tapi sudah "dipesan" orang lain yang belum bayar
        $error = "Maaf, stok tidak mencukupi karena ada pesanan lain yang sedang diproses. Sisa tersedia: " . $stok_realtime;
    } else {
        // Hitung total harga
        $hari = (strtotime($tanggal_kembali) - strtotime($tanggal_sewa)) / (60 * 60 * 24);
        $total_harga = $hari * $costume['harga_sewa'] * $jumlah;
        
        try {
            // MULAI TRANSAKSI DATABASE
            $db->beginTransaction();

            // 1. Insert ke tabel Master (sewa) - SEKARANG TIDAK MEMOTONG STOK FISIK
            $query_master = "INSERT INTO sewa (id_user, tanggal_sewa, tanggal_kembali, total_item, total_harga, status) 
                             VALUES (:id_user, :tanggal_sewa, :tanggal_kembali, :total_item, :total_harga, 'pending')";
            
            $stmt_m = $db->prepare($query_master);
            $stmt_m->execute([
                ':id_user' => $_SESSION['user_id'],
                ':tanggal_sewa' => $tanggal_sewa,
                ':tanggal_kembali' => $tanggal_kembali,
                ':total_item' => $jumlah,
                ':total_harga' => $total_harga
            ]);
            
            $id_sewa = $db->lastInsertId();

            // 2. Insert ke tabel Detail (sewa_detail)
            $query_detail = "INSERT INTO sewa_detail (id_sewa, id_kostum, qty, harga_satuan, subtotal) 
                             VALUES (:id_sewa, :id_kostum, :qty, :harga, :subtotal)";
            $stmt_d = $db->prepare($query_detail);
            $stmt_d->execute([
                ':id_sewa' => $id_sewa,
                ':id_kostum' => $id,
                ':qty' => $jumlah,
                ':harga' => $costume['harga_sewa'],
                ':subtotal' => $total_harga
            ]);

            // POIN PENTING: Query Update Stok dihilangkan dari sini!
            // Stok fisik baru akan berkurang di file admin/sewa.php saat Admin klik "Confirm".
            
            // SELESAIKAN TRANSAKSI
            $db->commit();

            $_SESSION['booking_success'] = true;
            header('Location: upload_bukti.php?id_sewa=' . $id_sewa);
            exit;

        } catch (Exception $e) {
            $db->rollBack();
            $error = "Terjadi kesalahan: " . $e->getMessage();
        }
    }
}
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Booking - <?php echo $costume['nama_kostum']; ?></title>
    <link rel="stylesheet" href="../assets/css/style.css">
</head>
<body>
    <?php include '../includes/header_user.php'; ?>

    <div class="container" style="padding: 2rem 0;">
        <a href="detail_kostum.php?id=<?php echo $id; ?>" class="btn btn-secondary" style="display: inline-block; margin-bottom: 1rem;">
            ← Kembali
        </a>

        <div style="background: white; border-radius: 10px; padding: 2rem; box-shadow: 0 4px 6px rgba(0,0,0,0.1); max-width: 600px; margin: 0 auto;">
            <h2 style="margin-bottom: 1.5rem;">Form Booking Kostum</h2>
            
            <?php if ($error): ?>
                <div class="alert alert-error"><?php echo $error; ?></div>
            <?php endif; ?>
            
            <form method="POST" action="">
                <div class="form-group">
                    <label>Kostum</label>
                    <input type="text" value="<?php echo htmlspecialchars($costume['nama_kostum']); ?>" disabled>
                </div>
                
                <div class="form-group">
                    <label>Tanggal Sewa</label>
                    <input type="date" name="tanggal_sewa" required min="<?php echo date('Y-m-d'); ?>">
                </div>
                
                <div class="form-group">
                    <label>Tanggal Pengembalian</label>
                    <input type="date" name="tanggal_kembali" required min="<?php echo date('Y-m-d', strtotime('+1 day')); ?>">
                </div>
                
                <div class="form-group">
                    <label>Jumlah Kostum</label>
                    <input type="number" name="jumlah" required min="1" value="1">
                    <small style="color: #666;">Stok fisik: <?php echo $costume['stok']; ?></small>
                </div>
                
                <div class="form-group">
                    <label>Harga Sewa</label>
                    <input type="text" value="Rp <?php echo number_format($costume['harga_sewa'], 0, ',', '.'); ?>/hari" disabled>
                </div>
                
                <div class="form-group" style="background: #f3f4f6; padding: 1rem; border-radius: 5px;">
                    <label>Estimasi Total Biaya</label>
                    <p id="total-harga" style="font-size: 1.5rem; font-weight: bold; color: #6366f1; margin: 0;">
                        Rp 0
                    </p>
                </div>
                
                <button type="submit" class="btn btn-primary btn-block" style="margin-top: 1rem;">Lanjutkan ke Pembayaran</button>
            </form>
        </div>
    </div>

    <script>
        document.addEventListener('DOMContentLoaded', function() {
            const sewaDate = document.querySelector('input[name="tanggal_sewa"]');
            const kembaliDate = document.querySelector('input[name="tanggal_kembali"]');
            const jumlahInput = document.querySelector('input[name="jumlah"]');
            const totalHargaEl = document.getElementById('total-harga');
            const hargaSewa = <?php echo $costume['harga_sewa']; ?>;

            function calculateTotal() {
                if (sewaDate.value && kembaliDate.value && jumlahInput.value) {
                    const sewa = new Date(sewaDate.value);
                    const kembali = new Date(kembaliDate.value);
                    
                    if (kembali > sewa) {
                        const selisihMilis = kembali - sewa;
                        const hari = Math.ceil(selisihMilis / (1000 * 60 * 60 * 24));
                        const jumlah = parseInt(jumlahInput.value) || 0;
                        const total = hari * hargaSewa * jumlah;
                        
                        totalHargaEl.textContent = 'Rp ' + total.toLocaleString('id-ID');
                    } else {
                        totalHargaEl.textContent = 'Tanggal tidak valid';
                    }
                }
            }

            sewaDate.addEventListener('change', calculateTotal);
            kembaliDate.addEventListener('change', calculateTotal);
            jumlahInput.addEventListener('input', calculateTotal);
        });
    </script>
</body>
</html>