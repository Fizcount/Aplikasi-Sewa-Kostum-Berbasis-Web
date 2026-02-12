<?php
require_once '../config/database.php';
require_once '../lib/auth.php';
must_user();

$database = new Database();
$db = $database->getConnection();

// --- TAMBAHAN: Cek Status Verifikasi User ---
$user_id = $_SESSION['user_id'];
$query_user = "SELECT status_verifikasi FROM users WHERE id_user = :id";
$stmt_user = $db->prepare($query_user);
$stmt_user->execute([':id' => $user_id]);
$user_data = $stmt_user->fetch();
// --------------------------------------------

// Filter
$category = isset($_GET['kategori']) ? $_GET['kategori'] : '';
$size = isset($_GET['ukuran']) ? $_GET['ukuran'] : '';
$min_price = isset($_GET['min_harga']) ? $_GET['min_harga'] : '';
$max_price = isset($_GET['max_harga']) ? $_GET['max_harga'] : '';

$query = "SELECT k.*, kat.nama_kategori 
          FROM kostum k
          LEFT JOIN kategori kat ON k.id_kategori = kat.id_kategori
          WHERE k.status = 'active'";

$params = [];

if ($category) {
    $query .= " AND k.id_kategori = :category";
    $params[':category'] = $category;
}

if ($size) {
    $query .= " AND k.ukuran = :size";
    $params[':size'] = $size;
}

if ($min_price) {
    $query .= " AND k.harga_sewa >= :min_price";
    $params[':min_price'] = $min_price;
}

if ($max_price) {
    $query .= " AND k.harga_sewa <= :max_price";
    $params[':max_price'] = $max_price;
}

$query .= " ORDER BY k.created_at DESC";

$stmt = $db->prepare($query);
foreach ($params as $key => $value) {
    $stmt->bindValue($key, $value);
}
$stmt->execute();
$costumes = $stmt->fetchAll();

// Get categories for filter
$categories = $db->query("SELECT * FROM kategori ORDER BY nama_kategori")->fetchAll();
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Katalog Kostum - Sewa Kostum</title>
    <link rel="stylesheet" href="../assets/css/style.css">
    <style>
        /* Tambahan style agar tampilan tombol keranjang menarik */
        .btn-cart {
            display: block;
            width: 100%;
            padding: 10px;
            background-color: #6366f1;
            color: white;
            text-align: center;
            text-decoration: none;
            border-radius: 5px;
            margin-top: 10px;
            font-weight: bold;
            transition: 0.3s;
        }
        .btn-cart:hover {
            background-color: #4f46e5;
        }
        .btn-disabled {
            background-color: #ccc;
            cursor: not-allowed;
        }
    </style>
</head>
<body>
    <?php include '../includes/header_user.php'; ?>

    <div class="container">
        <div style="display: flex; justify-content: space-between; align-items: center; margin: 2rem 0;">
            <h1 style="color: white; margin: 0;">Katalog Kostum</h1>
            <a href="keranjang.php" class="btn btn-primary" style="background: #10b981;">🛒 Cek Keranjang</a>
        </div>

        <?php if (isset($_GET['error'])): ?>
            <?php if ($_GET['error'] === 'unverified'): ?>
                <div style="background: #f8d7da; color: #721c24; padding: 1rem; border-radius: 8px; margin-bottom: 2rem; border: 1px solid #f5c6cb;">
                    <strong>Akses Ditolak!</strong> Anda belum bisa menyewa kostum. Silakan 
                    <a href="upload_ktp.php" style="color: #721c24; font-weight: bold; text-decoration: underline;">Unggah KTP</a> 
                    dan tunggu verifikasi admin.
                </div>
            <?php elseif ($_GET['error'] === 'habis'): ?>
                <div style="background: #f8d7da; color: #721c24; padding: 1rem; border-radius: 8px; margin-bottom: 2rem; border: 1px solid #f5c6cb;">
                    <strong>Maaf!</strong> Stok kostum tersebut sudah habis atau sedang diproses pelanggan lain.
                </div>
            <?php endif; ?>
        <?php endif; ?>

        <?php if ($user_data['status_verifikasi'] === 'pending'): ?>
            <div style="background: #fff3cd; color: #856404; padding: 1rem; border-radius: 8px; margin-bottom: 2rem; border: 1px solid #ffeeba;">
                <strong>Info:</strong> Foto KTP Anda sedang dalam proses peninjauan oleh Admin. Anda bisa menyewa kostum setelah status berubah menjadi <strong>Verified</strong>.
            </div>
        <?php endif; ?>

        <div class="filters">
            <form method="GET" action="">
                <div class="filter-row">
                    <div class="form-group">
                        <label>Kategori</label>
                        <select name="kategori">
                            <option value="">Semua Kategori</option>
                            <?php foreach ($categories as $cat): ?>
                                <option value="<?php echo $cat['id_kategori']; ?>" 
                                    <?php echo $category == $cat['id_kategori'] ? 'selected' : ''; ?>>
                                    <?php echo $cat['nama_kategori']; ?>
                                </option>
                            <?php endforeach; ?>
                        </select>
                    </div>

                    <div class="form-group">
                        <label>Ukuran</label>
                        <select name="ukuran">
                            <option value="">Semua Ukuran</option>
                            <option value="S" <?php echo $size == 'S' ? 'selected' : ''; ?>>S</option>
                            <option value="M" <?php echo $size == 'M' ? 'selected' : ''; ?>>M</option>
                            <option value="L" <?php echo $size == 'L' ? 'selected' : ''; ?>>L</option>
                            <option value="XL" <?php echo $size == 'XL' ? 'selected' : ''; ?>>XL</option>
                        </select>
                    </div>

                    <div class="form-group">
                        <label>Harga Min</label>
                        <input type="number" name="min_harga" value="<?php echo $min_price; ?>" placeholder="Min">
                    </div>

                    <div class="form-group">
                        <label>Harga Max</label>
                        <input type="number" name="max_harga" value="<?php echo $max_price; ?>" placeholder="Max">
                    </div>
                </div>
                <button type="submit" class="btn btn-primary">Filter</button>
                <a href="katalog.php" class="btn btn-secondary" style="margin-left: 10px;">Reset</a>
            </form>
        </div>

        <div class="costumes-grid">
            <?php if (count($costumes) > 0): ?>
                <?php foreach ($costumes as $costume): ?>
                    <div class="costume-card">
                        <img src="../assets/img/uploads/<?php echo $costume['foto'] ?: 'default.jpg'; ?>" 
                             alt="<?php echo $costume['nama_kostum']; ?>" 
                             class="costume-image"
                             style="object-fit: contain; background-color: #f8f9fa;"
                             onerror="this.src='../assets/img/default.jpg'">
                        <div class="costume-info">
                            <h3><?php echo htmlspecialchars($costume['nama_kostum']); ?></h3>
                            <p class="costume-category"><?php echo htmlspecialchars($costume['nama_kategori']); ?></p>
                            <p class="costume-size">Ukuran: <?php echo $costume['ukuran']; ?></p>
                            <p class="costume-price">Rp <?php echo number_format($costume['harga_sewa'], 0, ',', '.'); ?>/hari</p>
                            <p class="costume-stock">
                                Stok: <?php echo $costume['stok']; ?> 
                                <?php echo $costume['stok'] > 0 ? '<span style="color: green;">✓ Tersedia</span>' : '<span style="color: red;">✗ Habis</span>'; ?>
                            </p>
                            
                            <div style="display: flex; flex-direction: column; gap: 5px; margin-top: 10px;">
                                <a href="detail_kostum.php?id=<?php echo $costume['id_kostum']; ?>" 
                                   class="btn btn-secondary" style="text-align: center;">
                                    Lihat Detail
                                </a>

                                <?php if ($costume['stok'] > 0 && $user_data['status_verifikasi'] === 'verified'): ?>
                                    <a href="add_to_cart.php?id=<?php echo $costume['id_kostum']; ?>" class="btn-cart">
                                        🛒 Tambah ke Keranjang
                                    </a>
                                <?php elseif ($user_data['status_verifikasi'] !== 'verified'): ?>
                                    <button class="btn-cart btn-disabled" disabled>Verifikasi KTP Dahulu</button>
                                <?php else: ?>
                                    <button class="btn-cart btn-disabled" disabled>Stok Habis</button>
                                <?php endif; ?>
                            </div>
                        </div>
                    </div>
                <?php endforeach; ?>
            <?php else: ?>
                <p style="text-align: center; color: white; grid-column: 1/-1;">
                    Tidak ada kostum yang ditemukan.
                </p>
            <?php endif; ?>
        </div>
    </div>
</body>
</html>