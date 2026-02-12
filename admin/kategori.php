<?php
$page_title = "Manajemen Kategori - Admin";

$extra_css = '
<style>
    .modal {
        display: none;
        position: fixed;
        z-index: 1000;
        left: 0;
        top: 0;
        width: 100%;
        height: 100%;
        background-color: rgba(0,0,0,0.5);
    }
    
    .modal-content {
        background-color: white;
        margin: 10% auto;
        padding: 2rem;
        border-radius: 10px;
        width: 90%;
        max-width: 500px;
    }

    .section {
        background: white;
        padding: 1.5rem;
        border-radius: 10px;
        box-shadow: 0 2px 8px rgba(0,0,0,0.1);
    }
</style>
';

require_once __DIR__ . '/views/default/layout_top.php';

/*
    NOTE:
    layout_top.php sudah melakukan:
    - require database.php
    - require auth.php
    - must_admin()
    - bikin $database, $db
    - bikin $pending_ktp
    - bikin $BASE_PATH
*/

$error = '';
$success = '';

// Handle add category
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['add_category'])) {
    $nama_kategori = $_POST['nama_kategori'];
    $deskripsi = $_POST['deskripsi'];
    
    $query = "INSERT INTO kategori (nama_kategori, deskripsi) VALUES (:nama, :deskripsi)";
    $stmt = $db->prepare($query);
    $stmt->bindParam(':nama', $nama_kategori);
    $stmt->bindParam(':deskripsi', $deskripsi);
    
    if ($stmt->execute()) {
        $success = "Kategori berhasil ditambahkan!";
    } else {
        $error = "Gagal menambahkan kategori!";
    }
}

// Handle delete category
if (isset($_GET['delete'])) {
    $id = $_GET['delete'];
    
    // Check if category is being used
    $check = $db->prepare("SELECT COUNT(*) as total FROM kostum WHERE id_kategori = :id");
    $check->bindParam(':id', $id);
    $check->execute();
    $result = $check->fetch();
    
    if ($result['total'] > 0) {
        $error = "Kategori tidak dapat dihapus karena masih digunakan oleh kostum!";
    } else {
        $query = "DELETE FROM kategori WHERE id_kategori = :id";
        $stmt = $db->prepare($query);
        $stmt->bindParam(':id', $id);
        
        if ($stmt->execute()) {
            $success = "Kategori berhasil dihapus!";
        } else {
            $error = "Gagal menghapus kategori!";
        }
    }
}

// Get all categories
$categories = $db->query("SELECT * FROM kategori ORDER BY nama_kategori")->fetchAll();
?>

<div class="admin-header">
    <h1>Manajemen Kategori</h1>
    <div style="display: flex; gap: 1rem; align-items: center;">
        <button onclick="document.getElementById('addModal').style.display='block'" class="btn btn-primary">
            ➕ Tambah Kategori
        </button>
        <a href="<?php echo $BASE_PATH; ?>/auth/logout.php" class="btn-logout">Logout</a>
    </div>
</div>

<?php if ($error): ?>
    <div class="alert alert-error"><?php echo $error; ?></div>
<?php endif; ?>

<?php if ($success): ?>
    <div class="alert alert-success"><?php echo $success; ?></div>
<?php endif; ?>

<div class="section">
    <div style="overflow-x: auto;">
        <table class="data-table" width="100%">
            <thead>
                <tr>
                    <th>ID</th>
                    <th>Nama Kategori</th>
                    <th>Deskripsi</th>
                    <th>Jumlah Kostum</th>
                    <th>Aksi</th>
                </tr>
            </thead>
            <tbody>
                <?php foreach ($categories as $cat): ?>
                    <?php
                    $count = $db->prepare("SELECT COUNT(*) as total FROM kostum WHERE id_kategori = :id AND status = 'active'");
                    $count->bindParam(':id', $cat['id_kategori']);
                    $count->execute();
                    $total = $count->fetch()['total'];
                    ?>
                    <tr>
                        <td><?php echo $cat['id_kategori']; ?></td>
                        <td><strong><?php echo htmlspecialchars($cat['nama_kategori']); ?></strong></td>
                        <td><?php echo htmlspecialchars($cat['deskripsi'] ?: '-'); ?></td>
                        <td><?php echo $total; ?> kostum</td>
                        <td>
                            <a href="?delete=<?php echo $cat['id_kategori']; ?>" 
                               class="btn btn-danger" style="padding: 0.3rem 0.8rem;"
                               onclick="return confirm('Yakin ingin menghapus kategori ini?')">
                                Hapus
                            </a>
                        </td>
                    </tr>
                <?php endforeach; ?>

                <?php if(empty($categories)): ?>
                    <tr>
                        <td colspan="5" style="text-align: center; padding: 1rem;">
                            Belum ada data kategori.
                        </td>
                    </tr>
                <?php endif; ?>
            </tbody>
        </table>
    </div>
</div>

<!-- MODAL TAMBAH KATEGORI -->
<div id="addModal" class="modal">
    <div class="modal-content">
        <span onclick="document.getElementById('addModal').style.display='none'" 
              style="float: right; cursor: pointer; font-size: 1.5rem;">&times;</span>

        <h2 style="margin-bottom: 1.5rem;">Tambah Kategori Baru</h2>
        
        <form method="POST" action="">
            <div class="form-group">
                <label>Nama Kategori *</label>
                <input type="text" name="nama_kategori" required autofocus>
            </div>

            <div class="form-group">
                <label>Deskripsi</label>
                <textarea name="deskripsi" rows="3"></textarea>
            </div>

            <input type="hidden" name="add_category" value="1">
            <button type="submit" class="btn btn-primary btn-block">Simpan Kategori</button>
        </form>
    </div>
</div>

<script>
    window.onclick = function(event) {
        var modal = document.getElementById('addModal');
        if (event.target == modal) {
            modal.style.display = "none";
        }
    }
</script>

<?php require_once __DIR__ . '/views/default/layout_bottom.php'; ?>
