<?php
require_once '../config/database.php';
require_once '../lib/auth.php';
must_user();

$database = new Database();
$db = $database->getConnection();
$user_id = $_SESSION['user_id'];

$error = '';
$success = '';

// --- 1. HANDLE HAPUS ITEM DARI KERANJANG ---
if (isset($_GET['delete'])) {
    $id_k = $_GET['delete'];
    $query = "DELETE FROM keranjang WHERE id_keranjang = :id AND id_user = :uid";
    $stmt = $db->prepare($query);
    if ($stmt->execute([':id' => $id_k, ':uid' => $user_id])) {
        header("Location: keranjang.php?msg=deleted");
        exit;
    }
}

// --- 2. HANDLE UPDATE QTY (JUMLAH) ---
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['update_cart'])) {
    $id_k = $_POST['id_keranjang'];
    $qty_baru = $_POST['qty'];

    // Cek stok fisik kostum
    $query_stok = "SELECT k.stok, k.nama_kostum FROM kostum k 
                   JOIN keranjang kr ON k.id_kostum = kr.id_kostum 
                   WHERE kr.id_keranjang = :id";
    $stmt_stok = $db->prepare($query_stok);
    $stmt_stok->execute([':id' => $id_k]);
    $kostum = $stmt_stok->fetch();

    if ($qty_baru > $kostum['stok']) {
        $error = "Jumlah untuk " . $kostum['nama_kostum'] . " melebihi stok tersedia!";
    } else {
        $query = "UPDATE keranjang SET qty = :qty WHERE id_keranjang = :id AND id_user = :uid";
        $db->prepare($query)->execute([':qty' => $qty_baru, ':id' => $id_k, ':uid' => $user_id]);
        $success = "Keranjang berhasil diperbarui.";
    }
}

// --- 3. AMBIL DATA KERANJANG ---
$query_cart = "SELECT kr.*, k.nama_kostum, k.harga_sewa, k.foto, k.stok 
               FROM keranjang kr
               JOIN kostum k ON kr.id_kostum = k.id_kostum
               WHERE kr.id_user = :uid";
$stmt_cart = $db->prepare($query_cart);
$stmt_cart->execute([':uid' => $user_id]);
$cart_items = $stmt_cart->fetchAll();

$total_bayar = 0;
?>

<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Keranjang Sewa - Sewa Kostum</title>
    <link rel="stylesheet" href="../assets/css/style.css">
    <style>
        .cart-container { padding: 2rem 0; color: white; }
        .cart-table { background: white; border-radius: 10px; padding: 1.5rem; color: #333; box-shadow: 0 4px 6px rgba(0,0,0,0.1); }
        .table { width: 100%; border-collapse: collapse; margin-bottom: 1rem; }
        .table th, .table td { padding: 1rem; border-bottom: 1px solid #eee; text-align: left; }
        .img-cart { width: 80px; height: 80px; object-fit: cover; border-radius: 5px; }
        .qty-input { width: 60px; padding: 5px; border-radius: 4px; border: 1px solid #ddd; }
        .summary-box { background: #f8fafc; padding: 1.5rem; border-radius: 8px; margin-top: 2rem; border: 1px solid #e2e8f0; }
        .btn-update { background: #6366f1; color: white; border: none; padding: 5px 10px; border-radius: 4px; cursor: pointer; }
    </style>
</head>
<body>
    <?php include '../includes/header_user.php'; ?>

    <div class="container cart-container">
        <h1>🛒 Keranjang Saya</h1>
        <p style="margin-bottom: 2rem;">Pastikan kostum pilihan Anda sudah benar sebelum lanjut ke checkout.</p>

        <?php if ($error): ?>
            <div class="alert alert-error" style="margin-bottom: 1rem;"><?php echo $error; ?></div>
        <?php endif; ?>

        <?php if (count($cart_items) > 0): ?>
            <div class="cart-table">
                <table class="table">
                    <thead>
                        <tr>
                            <th>Foto</th>
                            <th>Nama Kostum</th>
                            <th>Harga/Hari</th>
                            <th>Jumlah</th>
                            <th>Subtotal</th>
                            <th>Aksi</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach ($cart_items as $item): 
                            $subtotal = $item['harga_sewa'] * $item['qty'];
                            $total_bayar += $subtotal;
                        ?>
                            <tr>
                                <td><img src="../assets/img/uploads/<?php echo $item['foto'] ?: 'default.jpg'; ?>" class="img-cart"></td>
                                <td><strong><?php echo htmlspecialchars($item['nama_kostum']); ?></strong></td>
                                <td>Rp <?php echo number_format($item['harga_sewa'], 0, ',', '.'); ?></td>
                                <td>
                                    <form method="POST" style="display: flex; gap: 5px;">
                                        <input type="hidden" name="id_keranjang" value="<?php echo $item['id_keranjang']; ?>">
                                        <input type="number" name="qty" class="qty-input" value="<?php echo $item['qty']; ?>" min="1" max="<?php echo $item['stok']; ?>">
                                        <button type="submit" name="update_cart" class="btn-update">Update</button>
                                    </form>
                                    <small style="color: #666;">Tersedia: <?php echo $item['stok']; ?></small>
                                </td>
                                <td><strong>Rp <?php echo number_format($subtotal, 0, ',', '.'); ?></strong></td>
                                <td>
                                    <a href="?delete=<?php echo $item['id_keranjang']; ?>" class="btn btn-danger" style="padding: 5px 10px;" onclick="return confirm('Hapus kostum ini dari keranjang?')">Hapus</a>
                                </td>
                            </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>

                <div class="summary-box">
                    <div style="display: flex; justify-content: space-between; align-items: center; margin-bottom: 1rem;">
                        <span style="font-size: 1.2rem;">Estimasi Biaya Kostum:</span>
                        <h2 style="color: #6366f1;">Rp <?php echo number_format($total_bayar, 0, ',', '.'); ?></h2>
                    </div>
                    <p style="font-size: 0.9rem; color: #64748b; margin-bottom: 1.5rem;">* Total akhir akan dihitung berdasarkan durasi sewa pada halaman checkout.</p>
                    
                    <div style="display: flex; gap: 10px;">
                        <a href="katalog.php" class="btn btn-secondary">Tambah Kostum Lain</a>
                        <a href="checkout.php" class="btn btn-primary" style="flex: 1; text-align: center; padding: 1rem;">Lanjutkan ke Checkout</a>
                    </div>
                </div>
            </div>
        <?php else: ?>
            <div style="background: white; border-radius: 10px; padding: 3rem; text-align: center; color: #333;">
                <h2 style="margin-bottom: 1rem;">Keranjang Anda Kosong</h2>
                <p>Anda belum menambahkan kostum apa pun ke keranjang.</p>
                <a href="katalog.php" class="btn btn-primary" style="margin-top: 1.5rem;">Lihat Katalog</a>
            </div>
        <?php endif; ?>
    </div>
</body>
</html>