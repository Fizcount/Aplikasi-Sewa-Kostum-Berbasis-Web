<?php
require_once '../config/database.php';
require_once '../lib/auth.php';
must_user();

$database = new Database();
$db = $database->getConnection();
$user_id = $_SESSION['user_id'];

// 1. Ambil ID Kostum dari URL
$id_kostum = isset($_GET['id']) ? $_GET['id'] : null;

if (!$id_kostum) {
    header("Location: katalog.php");
    exit;
}

// 2. Cek apakah kostum tersebut ada dan stoknya masih tersedia
$query_kostum = "SELECT id_kostum, nama_kostum, stok FROM kostum WHERE id_kostum = :id AND status = 'active'";
$stmt_k = $db->prepare($query_kostum);
$stmt_k->execute([':id' => $id_kostum]);
$kostum = $stmt_k->fetch();

if (!$kostum || $kostum['stok'] <= 0) {
    header("Location: katalog.php?error=habis");
    exit;
}

// 3. Cek apakah kostum ini SUDAH ADA di keranjang user
$query_check = "SELECT id_keranjang, qty FROM keranjang WHERE id_user = :uid AND id_kostum = :idk";
$stmt_check = $db->prepare($query_check);
$stmt_check->execute([':uid' => $user_id, ':idk' => $id_kostum]);
$cart_item = $stmt_check->fetch();

if ($cart_item) {
    // A. Jika sudah ada, tambahkan qty (+1)
    $new_qty = $cart_item['qty'] + 1;
    
    // Validasi agar tidak melebihi stok fisik
    if ($new_qty <= $kostum['stok']) {
        $update_query = "UPDATE keranjang SET qty = :qty WHERE id_keranjang = :id_k";
        $db->prepare($update_query)->execute([':qty' => $new_qty, ':id_k' => $cart_item['id_keranjang']]);
    }
} else {
    // B. Jika belum ada, masukkan data baru (INSERT)
    $insert_query = "INSERT INTO keranjang (id_user, id_kostum, qty) VALUES (:uid, :idk, 1)";
    $db->prepare($insert_query)->execute([':uid' => $user_id, ':idk' => $id_kostum]);
}

// 4. Redirect ke halaman keranjang agar user bisa melihat hasilnya
header("Location: keranjang.php");
exit;