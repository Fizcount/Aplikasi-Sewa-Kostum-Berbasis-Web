<?php
$page_title = "Verifikasi User - Admin";

$extra_css = '
<style>
    .ktp-preview { 
        width: 100px; 
        height: 60px; 
        object-fit: cover; 
        cursor: pointer; 
        border-radius: 5px; 
        transition: 0.3s; 
        border: 1px solid #ddd; 
    }
    .ktp-preview:hover { 
        transform: scale(1.1); 
    }

    /* Modal Style */
    .modal { 
        display: none; 
        position: fixed; 
        z-index: 1000; 
        left: 0; 
        top: 0; 
        width: 100%; 
        height: 100%; 
        background: rgba(0,0,0,0.8); 
    }

    .modal-content { 
        margin: 5% auto; 
        display: block; 
        max-width: 80%; 
        max-height: 80vh; 
        border-radius: 10px; 
    }

    .close { 
        position: absolute; 
        top: 20px; 
        right: 35px; 
        color: white; 
        font-size: 40px; 
        font-weight: bold; 
        cursor: pointer; 
    }

    .btn-group { 
        display: flex; 
        flex-direction: column; 
        gap: 5px; 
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


// --- HANDLE AKSI (VERIFIKASI, REJECT, HAPUS) ---
if (isset($_GET['action']) && isset($_GET['id'])) {
    $id_user = $_GET['id'];
    $action = $_GET['action'];

    if ($action === 'verify') {
        $status = 'verified';
    } elseif ($action === 'reject') {
        $status = 'ditolak';
    } elseif ($action === 'delete') {

        // Ambil nama file foto lama untuk dihapus dari folder
        $stmt = $db->prepare("SELECT foto_ktp FROM users WHERE id_user = :id");
        $stmt->execute([':id' => $id_user]);
        $user_data = $stmt->fetch();

        if ($user_data && $user_data['foto_ktp']) {
            $path = "../assets/img/ktp/" . $user_data['foto_ktp'];
            if (file_exists($path)) {
                unlink($path); // Hapus file fisik
            }
        }

        // Kosongkan data KTP di database
        $update = $db->prepare("UPDATE users SET foto_ktp = NULL, status_verifikasi = 'unverified' WHERE id_user = :id");
        $update->execute([':id' => $id_user]);

        header("Location: verifikasi_user.php?msg=deleted");
        exit;
    }

    if (isset($status)) {
        $update = $db->prepare("UPDATE users SET status_verifikasi = :status WHERE id_user = :id");
        $update->execute([':status' => $status, ':id' => $id_user]);

        header("Location: verifikasi_user.php?msg=" . $status);
        exit;
    }
}


// Ambil semua user yang sudah upload KTP
$query = "SELECT id_user, nama, email, no_hp, foto_ktp, status_verifikasi 
          FROM users 
          WHERE foto_ktp IS NOT NULL 
          ORDER BY (status_verifikasi = 'pending') DESC, id_user DESC";
$users = $db->query($query)->fetchAll();
?>

<div class="admin-header">
    <h1>Verifikasi Identitas User</h1>
</div>

<?php if (isset($_GET['msg'])): ?>
    <div class="alert alert-success">
        <?php 
            if($_GET['msg'] == 'deleted') echo "Data KTP berhasil dihapus.";
            else echo "Status user berhasil diperbarui menjadi: <strong>".htmlspecialchars($_GET['msg'])."</strong>";
        ?>
    </div>
<?php endif; ?>

<div class="section" style="background: white; padding: 1.5rem; border-radius: 10px; box-shadow: 0 2px 8px rgba(0,0,0,0.1);">
    <table class="data-table" width="100%">
        <thead>
            <tr>
                <th>User</th>
                <th>Kontak</th>
                <th>Foto KTP</th>
                <th>Status</th>
                <th>Aksi</th>
            </tr>
        </thead>

        <tbody>
            <?php foreach ($users as $u): ?>
                <tr>
                    <td>
                        <strong><?php echo htmlspecialchars($u['nama']); ?></strong><br>
                        <small><?php echo htmlspecialchars($u['email']); ?></small>
                    </td>

                    <td><?php echo htmlspecialchars($u['no_hp']); ?></td>

                    <td>
                        <img src="../assets/img/ktp/<?php echo $u['foto_ktp']; ?>" 
                             class="ktp-preview" 
                             onclick="openModal(this.src)">
                    </td>

                    <td>
                        <span class="status-badge status-<?php echo $u['status_verifikasi']; ?>">
                            <?php echo strtoupper($u['status_verifikasi']); ?>
                        </span>
                    </td>

                    <td>
                        <div class="btn-group">

                            <?php if ($u['status_verifikasi'] === 'pending' || $u['status_verifikasi'] === 'ditolak'): ?>
                                <a href="?action=verify&id=<?php echo $u['id_user']; ?>" 
                                   class="btn btn-success" style="padding: 0.3rem 0.6rem; text-align:center;" 
                                   onclick="return confirm('Verifikasi user ini?')">
                                   Setujui
                                </a>
                            <?php endif; ?>
                            
                            <?php if ($u['status_verifikasi'] === 'pending' || $u['status_verifikasi'] === 'verified'): ?>
                                <a href="?action=reject&id=<?php echo $u['id_user']; ?>" 
                                   class="btn btn-danger" style="padding: 0.3rem 0.6rem; text-align:center;" 
                                   onclick="return confirm('Tolak KTP user ini?')">
                                   Tolak
                                </a>
                            <?php endif; ?>

                            <a href="?action=delete&id=<?php echo $u['id_user']; ?>" 
                               class="btn btn-secondary" style="padding: 0.3rem 0.6rem; text-align:center; background: #6b7280;" 
                               onclick="return confirm('Hapus data KTP ini? User harus upload ulang.')">
                               Hapus KTP
                            </a>

                        </div>
                    </td>
                </tr>
            <?php endforeach; ?>

            <?php if (empty($users)): ?>
                <tr>
                    <td colspan="5" style="text-align:center; padding: 2rem;">
                        Belum ada user yang mengunggah KTP.
                    </td>
                </tr>
            <?php endif; ?>
        </tbody>
    </table>
</div>


<!-- MODAL -->
<div id="myModal" class="modal">
    <span class="close" onclick="closeModal()">&times;</span>
    <img class="modal-content" id="img01">
</div>

<script>
    function openModal(src) {
        document.getElementById("myModal").style.display = "block";
        document.getElementById("img01").src = src;
    }

    function closeModal() {
        document.getElementById("myModal").style.display = "none";
    }

    window.onclick = function(event) {
        if (event.target == document.getElementById("myModal")) closeModal();
    }
</script>

<?php require_once __DIR__ . '/views/default/layout_bottom.php'; ?>
