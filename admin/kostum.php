<?php
$page_title = "Manajemen Kostum - Admin";

$extra_css = '
<style>
    .filters {
        background: white;
        padding: 1.5rem;
        border-radius: 10px;
        box-shadow: 0 2px 8px rgba(0,0,0,0.1);
        margin-bottom: 1.5rem;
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

// Get all costumes
$query = "SELECT k.*, kat.nama_kategori 
          FROM kostum k
          LEFT JOIN kategori kat ON k.id_kategori = kat.id_kategori
          ORDER BY k.created_at DESC";
$costumes = $db->query($query)->fetchAll();

// Hitung total kostum untuk memulai penomoran dari angka terbesar
$total_data = count($costumes);

// Get categories for filter
$categories = $db->query("SELECT * FROM kategori ORDER BY nama_kategori")->fetchAll();
?>

<div class="admin-header">
    <h1>Manajemen Kostum</h1>
    <div style="display: flex; gap: 1rem; align-items: center;">
        <a href="tambah_kostum.php" class="btn btn-primary">➕ Tambah Kostum</a>
        <a href="<?php echo $BASE_PATH; ?>/auth/logout.php" class="btn-logout">Logout</a>
    </div>
</div>

<?php if (isset($_GET['success'])): ?>
    <div class="alert alert-success">
        <?php echo $_GET['success'] === 'add' ? 'Kostum berhasil ditambahkan!' : 'Kostum berhasil diupdate!'; ?>
    </div>
<?php endif; ?>

<?php if (isset($_GET['delete'])): ?>
    <div class="alert alert-success">
        Kostum berhasil dihapus!
    </div>
<?php endif; ?>

<div class="filters">
    <form method="GET" action="">
        <div class="filter-row" style="display: flex; gap: 1rem; margin-bottom: 1rem;">
            <div class="form-group">
                <label>Kategori</label>
                <select name="kategori">
                    <option value="">Semua Kategori</option>
                    <?php foreach ($categories as $cat): ?>
                        <option value="<?php echo $cat['id_kategori']; ?>"
                            <?php echo isset($_GET['kategori']) && $_GET['kategori'] == $cat['id_kategori'] ? 'selected' : ''; ?>>
                            <?php echo $cat['nama_kategori']; ?>
                        </option>
                    <?php endforeach; ?>
                </select>
            </div>

            <div class="form-group">
                <label>Status</label>
                <select name="status">
                    <option value="">Semua Status</option>
                    <option value="active" <?php echo isset($_GET['status']) && $_GET['status'] == 'active' ? 'selected' : ''; ?>>
                        Active
                    </option>
                    <option value="inactive" <?php echo isset($_GET['status']) && $_GET['status'] == 'inactive' ? 'selected' : ''; ?>>
                        Inactive
                    </option>
                </select>
            </div>
        </div>

        <button type="submit" class="btn btn-primary">Filter</button>
        <a href="kostum.php" class="btn btn-secondary" style="margin-left: 10px;">Reset</a>
    </form>
</div>

<div class="section">
    <div style="overflow-x: auto;">
        <table class="data-table" width="100%">
            <thead>
                <tr>
                    <th>No</th>
                    <th>Foto</th>
                    <th>Nama Kostum</th>
                    <th>Kategori</th>
                    <th>Ukuran</th>
                    <th>Harga Sewa</th>
                    <th>Stok</th>
                    <th>Status</th>
                    <th>Aksi</th>
                </tr>
            </thead>

            <tbody>
                <?php
                $no = $total_data;
                foreach ($costumes as $costume):
                ?>
                    <tr>
                        <td><?php echo $no--; ?></td>

                        <td>
                            <img src="<?php echo $BASE_PATH; ?>/assets/img/uploads/<?php echo $costume['foto'] ?: 'default.jpg'; ?>"
                                 alt="<?php echo $costume['nama_kostum']; ?>"
                                 style="width: 60px; height: 60px; object-fit: cover; border-radius: 5px;">
                        </td>

                        <td><?php echo htmlspecialchars($costume['nama_kostum']); ?></td>
                        <td><?php echo htmlspecialchars($costume['nama_kategori']); ?></td>
                        <td><?php echo $costume['ukuran']; ?></td>

                        <td>Rp <?php echo number_format($costume['harga_sewa'], 0, ',', '.'); ?></td>
                        <td><?php echo $costume['stok']; ?></td>

                        <td>
                            <span class="status-badge <?php echo $costume['status'] == 'active' ? 'status-paid' : 'status-cancelled'; ?>">
                                <?php echo strtoupper($costume['status']); ?>
                            </span>
                        </td>

                        <td>
                            <a href="edit_kostum.php?id=<?php echo $costume['id_kostum']; ?>"
                               class="btn btn-primary"
                               style="padding: 0.3rem 0.8rem; margin-right: 0.5rem;">
                                Edit
                            </a>

                            <a href="hapus_kostum.php?id=<?php echo $costume['id_kostum']; ?>"
                               class="btn btn-danger"
                               style="padding: 0.3rem 0.8rem;"
                               onclick="return confirm('Yakin ingin menghapus kostum ini?')">
                                Hapus
                            </a>
                        </td>
                    </tr>
                <?php endforeach; ?>

                <?php if (empty($costumes)): ?>
                    <tr>
                        <td colspan="9" style="text-align: center; padding: 1rem;">
                            Data kostum belum tersedia.
                        </td>
                    </tr>
                <?php endif; ?>
            </tbody>
        </table>
    </div>
</div>

<?php require_once __DIR__ . '/views/default/layout_bottom.php'; ?>
