<?php
$page_title = "Tambah Kostum - Admin";

$extra_css = '
<style>
    .card-box {
        background: white;
        padding: 2rem;
        border-radius: 10px;
        box-shadow: 0 2px 8px rgba(0,0,0,0.1);
        max-width: 800px;
    }
</style>
';

require_once __DIR__ . '/views/default/layout_top.php';

/*
    layout_top.php sudah handle:
    - database.php
    - auth.php
    - must_admin()
    - $database, $db
    - $pending_ktp
    - $BASE_PATH
*/


// Get categories
$categories = $db->query("SELECT * FROM kategori ORDER BY nama_kategori")->fetchAll();

$error = '';
$success = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $nama_kostum = $_POST['nama_kostum'];
    $id_kategori = $_POST['id_kategori'];
    $ukuran = $_POST['ukuran'];
    $harga_sewa = $_POST['harga_sewa'];
    $stok = $_POST['stok'];
    $deskripsi = $_POST['deskripsi'];

    // Handle file upload
    $foto = '';
    if (isset($_FILES['foto']) && $_FILES['foto']['error'] == 0) {
        $allowed_types = ['image/jpeg', 'image/png', 'image/jpg'];
        $max_size = 2 * 1024 * 1024; // 2MB

        if (!in_array($_FILES['foto']['type'], $allowed_types)) {
            $error = "Hanya file JPG/PNG yang diperbolehkan!";
        } elseif ($_FILES['foto']['size'] > $max_size) {
            $error = "Ukuran file maksimal 2MB!";
        } else {
            $filename = 'kostum_' . time() . '_' . basename($_FILES['foto']['name']);
            $target_dir = "../assets/img/uploads/";
            $target_file = $target_dir . $filename;

            if (!move_uploaded_file($_FILES['foto']['tmp_name'], $target_file)) {
                $error = "Gagal mengupload file!";
            } else {
                $foto = $filename;
            }
        }
    }

    if (!$error) {
        $query = "INSERT INTO kostum (nama_kostum, id_kategori, ukuran, harga_sewa, stok, foto, deskripsi) 
                  VALUES (:nama_kostum, :id_kategori, :ukuran, :harga_sewa, :stok, :foto, :deskripsi)";

        $stmt = $db->prepare($query);
        $stmt->bindParam(':nama_kostum', $nama_kostum);
        $stmt->bindParam(':id_kategori', $id_kategori);
        $stmt->bindParam(':ukuran', $ukuran);
        $stmt->bindParam(':harga_sewa', $harga_sewa);
        $stmt->bindParam(':stok', $stok);
        $stmt->bindParam(':foto', $foto);
        $stmt->bindParam(':deskripsi', $deskripsi);

        if ($stmt->execute()) {
            header('Location: kostum.php?success=add');
            exit;
        } else {
            $error = "Terjadi kesalahan saat menyimpan data!";
        }
    }
}
?>

<div class="admin-header">
    <h1>Tambah Kostum Baru</h1>
    <div style="display: flex; gap: 1rem; align-items: center;">
        <a href="kostum.php" class="btn btn-secondary">← Kembali</a>
        <a href="<?php echo $BASE_PATH; ?>/auth/logout.php" class="btn-logout">Logout</a>
    </div>
</div>

<div class="card-box">
    <?php if ($error): ?>
        <div class="alert alert-error"><?php echo $error; ?></div>
    <?php endif; ?>

    <form method="POST" enctype="multipart/form-data">
        <div class="form-group">
            <label>Nama Kostum *</label>
            <input type="text" name="nama_kostum" required autofocus>
        </div>

        <div class="form-group">
            <label>Kategori *</label>
            <select name="id_kategori" required>
                <option value="">Pilih Kategori</option>
                <?php foreach ($categories as $cat): ?>
                    <option value="<?php echo $cat['id_kategori']; ?>">
                        <?php echo htmlspecialchars($cat['nama_kategori']); ?>
                    </option>
                <?php endforeach; ?>
            </select>
        </div>

        <div class="form-group">
            <label>Ukuran *</label>
            <select name="ukuran" required>
                <option value="">Pilih Ukuran</option>
                <option value="S">S</option>
                <option value="M">M</option>
                <option value="L">L</option>
                <option value="XL">XL</option>
            </select>
        </div>

        <div class="form-group">
            <label>Harga Sewa (per hari) *</label>
            <input type="number" name="harga_sewa" required min="0" step="1000">
            <small style="color: #6b7280;">Format: angka tanpa titik atau koma</small>
        </div>

        <div class="form-group">
            <label>Stok *</label>
            <input type="number" name="stok" required min="0">
        </div>

        <div class="form-group">
            <label>Foto Kostum</label>
            <input type="file" name="foto" accept="image/*">
            <small style="color: #6b7280;">Format: JPG/PNG, maksimal 2MB</small>
        </div>

        <div class="form-group">
            <label>Deskripsi</label>
            <textarea name="deskripsi" rows="5"></textarea>
        </div>

        <button type="submit" class="btn btn-primary btn-block">Simpan Kostum</button>
    </form>
</div>

<?php require_once __DIR__ . '/views/default/layout_bottom.php'; ?>
