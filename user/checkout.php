<?php
require_once '../config/database.php';
require_once '../lib/auth.php';
must_user();

$database = new Database();
$db = $database->getConnection();
$user_id = $_SESSION['user_id'];

// --- 1. PROTEKSI VERIFIKASI KTP ---
$query_user = "SELECT status_verifikasi FROM users WHERE id_user = :id";
$stmt_user = $db->prepare($query_user);
$stmt_user->execute([':id' => $user_id]);
$user_data = $stmt_user->fetch();

if (!$user_data || $user_data['status_verifikasi'] !== 'verified') {
    header('Location: keranjang.php?error=unverified');
    exit;
}

// --- 2. AMBIL DATA KERANJANG ---
$query_cart = "SELECT kr.*, k.nama_kostum, k.harga_sewa, k.stok 
               FROM keranjang kr
               JOIN kostum k ON kr.id_kostum = k.id_kostum
               WHERE kr.id_user = :uid";
$stmt_cart = $db->prepare($query_cart);
$stmt_cart->execute([':uid' => $user_id]);
$cart_items = $stmt_cart->fetchAll();

// Jika keranjang kosong, balikkan ke katalog
if (count($cart_items) === 0) {
    header('Location: katalog.php');
    exit;
}

$error = '';
$total_harga_kostum = 0;
$total_item_keranjang = 0;

foreach ($cart_items as $item) {
    $total_harga_kostum += ($item['harga_sewa'] * $item['qty']);
    $total_item_keranjang += $item['qty'];
}

// --- 3. PROSES CHECKOUT (POST) ---
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $tanggal_sewa = $_POST['tanggal_sewa'];
    $tanggal_kembali = $_POST['tanggal_kembali'];
    $today = date('Y-m-d');

    // Validasi Tanggal
    if ($tanggal_sewa < $today) {
        $error = "Tanggal sewa tidak boleh kurang dari hari ini!";
    } elseif ($tanggal_kembali <= $tanggal_sewa) {
        $error = "Tanggal pengembalian harus minimal 1 hari setelah sewa!";
    } else {
        // Hitung durasi hari
        $diff = strtotime($tanggal_kembali) - strtotime($tanggal_sewa);
        $jumlah_hari = ceil($diff / (60 * 60 * 24));
        $grand_total = $total_harga_kostum * $jumlah_hari;

        try {
            $db->beginTransaction();

            // A. VALIDASI STOK AMAN (REAL-TIME ANTI BENTROK)
            foreach ($cart_items as $item) {
                $query_check = "SELECT 
                    k.stok - IFNULL((SELECT SUM(sd.qty) FROM sewa_detail sd 
                                     JOIN sewa s ON sd.id_sewa = s.id_sewa 
                                     WHERE sd.id_kostum = k.id_kostum 
                                     AND s.status = 'pending'), 0) as sisa
                    FROM kostum k WHERE k.id_kostum = :id";
                $stmt_check = $db->prepare($query_check);
                $stmt_check->execute([':id' => $item['id_kostum']]);
                $stok_real = $stmt_check->fetch()['sisa'];

                if ($item['qty'] > $stok_real) {
                    throw new Exception("Maaf, kostum '" . $item['nama_kostum'] . "' baru saja dibooking orang lain. Sisa tersedia: " . $stok_real);
                }
            }

            // B. INSERT KE TABEL MASTER (SEWA)
            $query_sewa = "INSERT INTO sewa (id_user, tanggal_sewa, tanggal_kembali, total_item, total_harga, status) 
                           VALUES (:uid, :tgl_s, :tgl_k, :t_item, :t_harga, 'pending')";
            $stmt_sewa = $db->prepare($query_sewa);
            $stmt_sewa->execute([
                ':uid' => $user_id,
                ':tgl_s' => $tanggal_sewa,
                ':tgl_k' => $tanggal_kembali,
                ':t_item' => $total_item_keranjang,
                ':t_harga' => $grand_total
            ]);
            $id_sewa_baru = $db->lastInsertId();

            // C. INSERT KE TABEL DETAIL (SEWA_DETAIL)
            foreach ($cart_items as $item) {
                $subtotal_item = ($item['harga_sewa'] * $item['qty'] * $jumlah_hari);
                $query_det = "INSERT INTO sewa_detail (id_sewa, id_kostum, qty, harga_satuan, subtotal) 
                              VALUES (:id_s, :id_k, :qty, :harga, :sub)";
                $db->prepare($query_det)->execute([
                    ':id_s' => $id_sewa_baru,
                    ':id_k' => $item['id_kostum'],
                    ':qty' => $item['qty'],
                    ':harga' => $item['harga_sewa'],
                    ':sub' => $subtotal_item
                ]);
            }

            // D. HAPUS KERANJANG USER
            $db->prepare("DELETE FROM keranjang WHERE id_user = :uid")->execute([':uid' => $user_id]);

            $db->commit();
            
            // Redirect ke upload bukti
            $_SESSION['booking_success'] = true;
            header("Location: upload_bukti.php?id_sewa=" . $id_sewa_baru);
            exit;

        } catch (Exception $e) {
            $db->rollBack();
            $error = $e->getMessage();
        }
    }
}
?>

<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Checkout Sewa - Sewa Kostum</title>
    <link rel="stylesheet" href="../assets/css/style.css">
</head>
<body>
    <?php include '../includes/header_user.php'; ?>

    <div class="container" style="padding: 2rem 0;">
        <h1 style="color: white; margin-bottom: 2rem;">Konfirmasi Checkout</h1>

        <div style="display: grid; grid-template-columns: 1fr 350px; gap: 2rem; align-items: start;">
            
            <div style="background: white; border-radius: 10px; padding: 2rem; box-shadow: 0 4px 6px rgba(0,0,0,0.1);">
                <h3 style="margin-bottom: 1.5rem; border-bottom: 2px solid #eee; padding-bottom: 0.5rem;">Informasi Penyewaan</h3>
                
                <?php if ($error): ?>
                    <div class="alert alert-error" style="margin-bottom: 1.5rem;"><?php echo $error; ?></div>
                <?php endif; ?>

                <form method="POST" id="checkoutForm">
                    <div style="display: grid; grid-template-columns: 1fr 1fr; gap: 1rem; margin-bottom: 2rem;">
                        <div class="form-group">
                            <label>Tanggal Mulai Sewa</label>
                            <input type="date" name="tanggal_sewa" id="tgl_sewa" required min="<?php echo date('Y-m-d'); ?>">
                        </div>
                        <div class="form-group">
                            <label>Tanggal Pengembalian</label>
                            <input type="date" name="tanggal_kembali" id="tgl_kembali" required>
                        </div>
                    </div>

                    <h3 style="margin-bottom: 1rem; font-size: 1.1rem;">Rincian Kostum di Keranjang:</h3>
                    <div style="border: 1px solid #eee; border-radius: 8px; overflow: hidden; margin-bottom: 1rem;">
                        <?php foreach ($cart_items as $item): ?>
                        <div style="display: flex; justify-content: space-between; padding: 1rem; border-bottom: 1px solid #eee;">
                            <div>
                                <strong><?php echo htmlspecialchars($item['nama_kostum']); ?></strong><br>
                                <small style="color: #666;"><?php echo $item['qty']; ?> Unit x Rp <?php echo number_format($item['harga_sewa'], 0, ',', '.'); ?></small>
                            </div>
                            <div style="text-align: right;">
                                <strong>Rp <?php echo number_format($item['harga_sewa'] * $item['qty'], 0, ',', '.'); ?></strong>
                            </div>
                        </div>
                        <?php endforeach; ?>
                    </div>
                </form>
            </div>

            <div style="background: white; border-radius: 10px; padding: 1.5rem; box-shadow: 0 4px 6px rgba(0,0,0,0.1); position: sticky; top: 2rem;">
                <h3 style="margin-bottom: 1.5rem; font-size: 1.2rem;">Ringkasan Biaya</h3>
                
                <div style="display: flex; justify-content: space-between; margin-bottom: 1rem;">
                    <span>Total Item:</span>
                    <strong><?php echo $total_item_keranjang; ?> Unit</strong>
                </div>
                <div style="display: flex; justify-content: space-between; margin-bottom: 1rem;">
                    <span>Biaya Kostum/Hari:</span>
                    <strong>Rp <?php echo number_format($total_harga_kostum, 0, ',', '.'); ?></strong>
                </div>
                <div style="display: flex; justify-content: space-between; margin-bottom: 1rem;">
                    <span>Durasi Sewa:</span>
                    <strong id="display_durasi">0 Hari</strong>
                </div>
                <hr style="margin: 1rem 0; border: 0; border-top: 2px dashed #eee;">
                <div style="display: flex; justify-content: space-between; margin-bottom: 2rem;">
                    <span style="font-size: 1.1rem; font-weight: bold;">Grand Total:</span>
                    <h2 style="color: #6366f1; margin: 0;" id="display_total">Rp 0</h2>
                </div>

                <button type="submit" form="checkoutForm" class="btn btn-primary btn-block" style="padding: 1rem; font-weight: bold;">
                    Konfirmasi & Bayar Sekarang
                </button>
                <a href="keranjang.php" style="display: block; text-align: center; margin-top: 1rem; color: #666; text-decoration: none; font-size: 0.9rem;">Kembali ke Keranjang</a>
            </div>

        </div>
    </div>

    <script>
        const tglSewa = document.getElementById('tgl_sewa');
        const tglKembali = document.getElementById('tgl_kembali');
        const displayDurasi = document.getElementById('display_durasi');
        const displayTotal = document.getElementById('display_total');
        
        const totalHargaPerHari = <?php echo $total_harga_kostum; ?>;

        function hitungTotal() {
            if (tglSewa.value && tglKembali.value) {
                const start = new Date(tglSewa.value);
                const end = new Date(tglKembali.value);
                
                if (end > start) {
                    const diffTime = Math.abs(end - start);
                    const diffDays = Math.ceil(diffTime / (1000 * 60 * 60 * 24));
                    
                    const totalAkhir = diffDays * totalHargaPerHari;
                    
                    displayDurasi.innerText = diffDays + " Hari";
                    displayTotal.innerText = "Rp " + totalAkhir.toLocaleString('id-ID');
                } else {
                    displayDurasi.innerText = "0 Hari";
                    displayTotal.innerText = "Rp 0";
                }
            }
        }

        tglSewa.addEventListener('change', hitungTotal);
        tglKembali.addEventListener('change', hitungTotal);
    </script>
</body>
</html>