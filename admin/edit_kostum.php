<?php
$page_title = "Edit Kostum - Admin";

$extra_css = '
<style>
    .card-box {
        background: white;
        padding: 2rem;
        border-radius: 10px;
        box-shadow: 0 2px 8px rgba(0,0,0,0.1);
        max-width: 800px;
    }

    .preview-img {
        max-width: 200px;
        height: auto;
        border-radius: 5px;
        border: 1px solid #e5e7eb;
        margin-top: 10px;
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

$id = isset($_GET['id']) ? $_GET['id'] : die('ERROR: missing ID.');

// Get costume data
$query = "SELECT * FROM kostum WHERE id_kostum = :id";
$stmt = $db->prepare($query);
$stmt->bindParam(':id', $id);
$stmt->execute();

if ($stmt->rowCount() == 0) {
    header('Location: kostum.php');
    exit;
}

$costume = $stmt->fetch();

// Get categories
$categories = $db->query("SELECT * FROM kategori ORDER BY nama_kategori")->fetchAll();

$error = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $nama_kostum = $_POST['nama_kostum'];
    $id_kategori = $_POST['id_kategori'];
    $ukuran = $_POST['ukuran'];
    $harga_sewa = $_POST['harga_sewa'];
    $stok = $_POST['stok'];
    $deskripsi = $_POST['deskripsi'];

    // Handle file upload (if new file uploaded)
    $foto = $costume['foto']; // Keep old photo by default

    if (isset($_FILES['foto']) && $_FILES['foto']['error'] == 0) {
        $allowed_types = ['image/jpeg', 'image/png', 'image/jpg'];
        $max_size = 2 * 1024 * 1024; // 2MB

        if (!in_array($_FILES['foto']['type'], $allowed_types)) {
            $error = "Hanya file JPG/PNG yang diperbolehkan!";
        } elseif ($_FILES['foto']['size'] > $max_size) {
            $error = "Ukuran file maksimal 2MB!";
        } else {
            // Delete old photo if exists
            if ($foto && file_exists("../assets/img/uploads/" . $foto)) {
                unlink("../assets/img/uploads/" . $foto);
            }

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
        $query = "UPDATE kostum 
                  SET nama_kostum = :nama_kostum,
                      id_kategori = :id_kategori,
                      ukuran = :ukuran,
                      harga_sewa = :harga_sewa,
                      stok = :stok,
                      foto = :foto,
                      deskripsi = :deskripsi
                  WHERE id_kostum = :id";

        $stmt = $db->prepare($query);
        $stmt->bindParam(':id', $id);
        $stmt->bindParam(':nama_kostum', $nama_kostum);
        $stmt->bindParam(':id_kategori', $id_kategori);
        $stmt->bindParam(':ukuran', $ukuran);
        $stmt->bindParam(':harga_sewa', $harga_sewa);
        $stmt->bindParam(':stok', $stok);
        $stmt->bindParam(':foto', $foto);
        $stmt->bindParam(':deskripsi', $deskripsi);

        if ($stmt->execute()) {
            header('Location: kostum.php?success=update');
            exit;
        } else {
            $error = "Terjadi kesalahan saat update data!";
        }
    }
}
?>

<div class="admin-header">
    <h1>Edit Kostum</h1>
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
            <input type="text" name="nama_kostum" value="<?php echo htmlspecialchars($costume['nama_kostum']); ?>" required>
        </div>

        <div class="form-group">
            <label>Kategori *</label>
            <select name="id_kategori" required>
                <option value="">Pilih Kategori</option>
                <?php foreach ($categories as $cat): ?>
                    <option value="<?php echo $cat['id_kategori']; ?>" 
                        <?php echo $cat['id_kategori'] == $costume['id_kategori'] ? 'selected' : ''; ?>>
                        <?php echo htmlspecialchars($cat['nama_kategori']); ?>
                    </option>
                <?php endforeach; ?>
            </select>
        </div>

        <div class="form-group">
            <label>Ukuran *</label>
            <select name="ukuran" required>
                <option value="">Pilih Ukuran</option>
                <option value="S" <?php echo $costume['ukuran'] == 'S' ? 'selected' : ''; ?>>S</option>
                <option value="M" <?php echo $costume['ukuran'] == 'M' ? 'selected' : ''; ?>>M</option>
                <option value="L" <?php echo $costume['ukuran'] == 'L' ? 'selected' : ''; ?>>L</option>
                <option value="XL" <?php echo $costume['ukuran'] == 'XL' ? 'selected' : ''; ?>>XL</option>
            </select>
        </div>

        <div class="form-group">
            <label>Harga Sewa (per hari) *</label>
            <input type="number" name="harga_sewa" value="<?php echo $costume['harga_sewa']; ?>" required min="0" step="1000">
        </div>

        <div class="form-group">
            <label>Stok *</label>
            <input type="number" name="stok" value="<?php echo $costume['stok']; ?>" required min="0">
        </div>

        <div class="form-group">
            <label>Foto Saat Ini</label><br>
            <img src="../assets/img/uploads/<?php echo $costume['foto']; ?>" 
                 alt="<?php echo htmlspecialchars($costume['nama_kostum']); ?>"
                 class="preview-img">
        </div>

        <div class="form-group">
            <label>Ganti Foto (opsional)</label>
            <input type="file" name="foto" accept="image/*">
            <small style="color: #6b7280;">Kosongkan jika tidak ingin mengganti foto</small>
        </div>

        <div class="form-group">
            <label>Deskripsi</label>
            <textarea name="deskripsi" rows="5"><?php echo htmlspecialchars($costume['deskripsi']); ?></textarea>
        </div>

        <button type="submit" class="btn btn-primary btn-block">Update Kostum</button>
    </form>
</div>

<?php require_once __DIR__ . '/views/default/layout_bottom.php'; ?>
