<?php
$page_title = "Manajemen User - Admin";

$extra_css = '
<style>
    .section-card {
        background: white;
        padding: 1.5rem;
        border-radius: 10px;
        box-shadow: 0 4px 6px -1px rgba(0, 0, 0, 0.1);
        margin-bottom: 1.5rem;
    }

    .data-table {
        width: 100%;
        border-collapse: collapse;
        margin-top: 1rem;
    }

    .data-table th {
        background: #f3f4f6;
        padding: 1rem;
        text-align: left;
        font-size: 0.85rem;
        text-transform: uppercase;
        color: #4b5563;
        border-bottom: 2px solid #e5e7eb;
    }

    .data-table td {
        padding: 1rem;
        border-bottom: 1px solid #f3f4f6;
        font-size: 0.9rem;
        vertical-align: middle;
    }

    .badge-role {
        padding: 0.3rem 0.7rem;
        border-radius: 9999px;
        font-size: 0.75rem;
        font-weight: 700;
        display: inline-block;
    }
    .role-admin { background: #fee2e2; color: #991b1b; }
    .role-user { background: #dbeafe; color: #1d4ed8; }

    .badge-verif {
        padding: 0.3rem 0.7rem;
        border-radius: 9999px;
        font-size: 0.75rem;
        font-weight: 700;
        display: inline-block;
    }
    .verif-unverified { background: #e5e7eb; color: #374151; }
    .verif-pending { background: #fef3c7; color: #92400e; }
    .verif-verified { background: #d1fae5; color: #065f46; }
    .verif-ditolak { background: #fee2e2; color: #991b1b; }

    .alert {
        padding: 1rem;
        border-radius: 8px;
        margin-bottom: 1.5rem;
        font-weight: 500;
    }
    .alert-success { background: #d1fae5; color: #065f46; border: 1px solid #10b981; }
    .alert-error { background: #fee2e2; color: #991b1b; border: 1px solid #ef4444; }

    .modal {
        display: none;
        position: fixed;
        z-index: 9999;
        left: 0; top: 0;
        width: 100%; height: 100%;
        background: rgba(0,0,0,0.7);
        backdrop-filter: blur(5px);
    }

    .modal-content {
        background: white;
        margin: 5% auto;
        padding: 2rem;
        border-radius: 12px;
        width: 90%;
        max-width: 650px;
        max-height: 85vh;
        overflow-y: auto;
        position: relative;
    }

    .close-modal {
        position: absolute;
        top: 1rem;
        right: 1.5rem;
        font-size: 2rem;
        cursor: pointer;
        color: #9ca3af;
    }

    .form-grid {
        display: grid;
        grid-template-columns: 1fr 1fr;
        gap: 1rem;
    }

    @media (max-width: 768px) {
        .form-grid {
            grid-template-columns: 1fr;
        }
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

$error = '';
$success = '';

// ==============================
// HANDLE TAMBAH USER
// ==============================
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['action']) && $_POST['action'] === 'add_user') {

    $nama = trim($_POST['nama']);
    $email = trim($_POST['email']);
    $password = $_POST['password'];
    $no_hp = trim($_POST['no_hp']);
    $alamat = trim($_POST['alamat']);
    $role = $_POST['role'];
    $status_verifikasi = $_POST['status_verifikasi'];

    if ($nama == '' || $email == '' || $password == '') {
        $error = "Nama, Email, dan Password wajib diisi.";
    } else {
        // cek email unik
        $check = $db->prepare("SELECT COUNT(*) as total FROM users WHERE email = :email");
        $check->execute([':email' => $email]);
        $exists = $check->fetch()['total'];

        if ($exists > 0) {
            $error = "Email sudah digunakan user lain.";
        } else {
            $password_hash = password_hash($password, PASSWORD_DEFAULT);

            $query = "INSERT INTO users (nama, email, password, no_hp, alamat, role, status_verifikasi)
                      VALUES (:nama, :email, :password, :no_hp, :alamat, :role, :status_verifikasi)";

            $stmt = $db->prepare($query);
            $ok = $stmt->execute([
                ':nama' => $nama,
                ':email' => $email,
                ':password' => $password_hash,
                ':no_hp' => $no_hp,
                ':alamat' => $alamat,
                ':role' => $role,
                ':status_verifikasi' => $status_verifikasi
            ]);

            if ($ok) {
                header("Location: users.php?success=add");
                exit;
            } else {
                $error = "Gagal menambahkan user.";
            }
        }
    }
}

// ==============================
// HANDLE EDIT USER
// ==============================
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['action']) && $_POST['action'] === 'edit_user') {

    $id_user = $_POST['id_user'];
    $nama = trim($_POST['nama']);
    $email = trim($_POST['email']);
    $no_hp = trim($_POST['no_hp']);
    $alamat = trim($_POST['alamat']);
    $role = $_POST['role'];
    $status_verifikasi = $_POST['status_verifikasi'];
    $new_password = $_POST['password'];

    if ($nama == '' || $email == '') {
        $error = "Nama dan Email wajib diisi.";
    } else {

        // cek email unik kecuali user sendiri
        $check = $db->prepare("SELECT COUNT(*) as total FROM users WHERE email = :email AND id_user != :id");
        $check->execute([':email' => $email, ':id' => $id_user]);
        $exists = $check->fetch()['total'];

        if ($exists > 0) {
            $error = "Email sudah digunakan user lain.";
        } else {

            if ($new_password != '') {
                $password_hash = password_hash($new_password, PASSWORD_DEFAULT);

                $query = "UPDATE users SET 
                            nama = :nama,
                            email = :email,
                            password = :password,
                            no_hp = :no_hp,
                            alamat = :alamat,
                            role = :role,
                            status_verifikasi = :status_verifikasi
                          WHERE id_user = :id";

                $stmt = $db->prepare($query);
                $ok = $stmt->execute([
                    ':nama' => $nama,
                    ':email' => $email,
                    ':password' => $password_hash,
                    ':no_hp' => $no_hp,
                    ':alamat' => $alamat,
                    ':role' => $role,
                    ':status_verifikasi' => $status_verifikasi,
                    ':id' => $id_user
                ]);

            } else {
                // tidak update password
                $query = "UPDATE users SET 
                            nama = :nama,
                            email = :email,
                            no_hp = :no_hp,
                            alamat = :alamat,
                            role = :role,
                            status_verifikasi = :status_verifikasi
                          WHERE id_user = :id";

                $stmt = $db->prepare($query);
                $ok = $stmt->execute([
                    ':nama' => $nama,
                    ':email' => $email,
                    ':no_hp' => $no_hp,
                    ':alamat' => $alamat,
                    ':role' => $role,
                    ':status_verifikasi' => $status_verifikasi,
                    ':id' => $id_user
                ]);
            }

            if ($ok) {
                header("Location: users.php?success=edit");
                exit;
            } else {
                $error = "Gagal update user.";
            }
        }
    }
}

// ==============================
// HANDLE DELETE USER
// ==============================
if (isset($_GET['delete'])) {
    $id_user = $_GET['delete'];

    // jangan hapus admin sendiri
    if ($id_user == $_SESSION['user_id']) {
        header("Location: users.php?error=Tidak boleh menghapus akun admin yang sedang login.");
        exit;
    }

    // cek apakah user punya transaksi sewa
    $checkSewa = $db->prepare("SELECT COUNT(*) as total FROM sewa WHERE id_user = :id");
    $checkSewa->execute([':id' => $id_user]);
    $hasSewa = $checkSewa->fetch()['total'];

    if ($hasSewa > 0) {
        header("Location: users.php?error=User tidak bisa dihapus karena memiliki data transaksi sewa.");
        exit;
    }

    // hapus foto ktp kalau ada
    $stmt = $db->prepare("SELECT foto_ktp FROM users WHERE id_user = :id");
    $stmt->execute([':id' => $id_user]);
    $user = $stmt->fetch();

    if ($user && !empty($user['foto_ktp'])) {
        $path = __DIR__ . "/../assets/img/ktp/" . $user['foto_ktp'];
        if (file_exists($path)) {
            unlink($path);
        }
    }

    // delete user
    $del = $db->prepare("DELETE FROM users WHERE id_user = :id");
    $ok = $del->execute([':id' => $id_user]);

    if ($ok) {
        header("Location: users.php?success=delete");
        exit;
    } else {
        header("Location: users.php?error=Gagal menghapus user.");
        exit;
    }
}


// ==============================
// AMBIL DATA USERS
// ==============================
$search = $_GET['search'] ?? '';

if ($search != '') {
    $stmt = $db->prepare("SELECT * FROM users 
                          WHERE nama LIKE :search OR email LIKE :search
                          ORDER BY id_user DESC");
    $stmt->execute([':search' => "%$search%"]);
    $users = $stmt->fetchAll();
} else {
    $users = $db->query("SELECT * FROM users ORDER BY id_user DESC")->fetchAll();
}


// ==============================
// NOTIF
// ==============================
if (isset($_GET['success'])) {
    if ($_GET['success'] === 'add') $success = "User berhasil ditambahkan.";
    if ($_GET['success'] === 'edit') $success = "User berhasil diupdate.";
    if ($_GET['success'] === 'delete') $success = "User berhasil dihapus.";
}

if (isset($_GET['error'])) {
    $error = $_GET['error'];
}
?>

<div class="admin-header">
    <h1>Manajemen User</h1>
    <a href="<?php echo $BASE_PATH; ?>/auth/logout.php" class="btn-logout">Logout</a>
</div>

<?php if ($success): ?>
    <div class="alert alert-success"><?php echo htmlspecialchars($success); ?></div>
<?php endif; ?>

<?php if ($error): ?>
    <div class="alert alert-error"><?php echo htmlspecialchars($error); ?></div>
<?php endif; ?>

<div class="section-card">
    <div style="display:flex; justify-content: space-between; align-items:center; gap: 1rem; flex-wrap: wrap;">
        <button onclick="openAddModal()" class="btn btn-primary">➕ Tambah User</button>

        <form method="GET" style="display:flex; gap: 10px;">
            <input type="text" name="search" placeholder="Cari nama / email..." value="<?php echo htmlspecialchars($search); ?>">
            <button type="submit" class="btn btn-secondary">Cari</button>
            <a href="users.php" class="btn btn-secondary">Reset</a>
        </form>
    </div>

    <div style="overflow-x:auto; margin-top: 1rem;">
        <table class="data-table">
            <thead>
                <tr>
                    <th>ID</th>
                    <th>Nama</th>
                    <th>Email</th>
                    <th>No HP</th>
                    <th>Role</th>
                    <th>Verifikasi</th>
                    <th>KTP</th>
                    <th>Aksi</th>
                </tr>
            </thead>
            <tbody>
                <?php foreach ($users as $u): ?>
                    <tr>
                        <td>#<?php echo $u['id_user']; ?></td>
                        <td><strong><?php echo htmlspecialchars($u['nama']); ?></strong></td>
                        <td><?php echo htmlspecialchars($u['email']); ?></td>
                        <td><?php echo htmlspecialchars($u['no_hp'] ?? '-'); ?></td>
                        <td>
                            <span class="badge-role <?php echo $u['role'] === 'admin' ? 'role-admin' : 'role-user'; ?>">
                                <?php echo strtoupper($u['role']); ?>
                            </span>
                        </td>
                        <td>
                            <span class="badge-verif verif-<?php echo $u['status_verifikasi']; ?>">
                                <?php echo strtoupper($u['status_verifikasi']); ?>
                            </span>
                        </td>
                        <td>
                            <?php if (!empty($u['foto_ktp'])): ?>
                                <a href="<?php echo $BASE_PATH; ?>/assets/img/ktp/<?php echo $u['foto_ktp']; ?>" target="_blank" style="color:#6366f1; text-decoration:none;">
                                    Lihat
                                </a>
                            <?php else: ?>
                                <span style="color:#9ca3af;">-</span>
                            <?php endif; ?>
                        </td>
                        <td>
                            <div style="display:flex; gap: 8px; flex-wrap: wrap;">
                                <button class="btn btn-primary" style="padding: 0.3rem 0.7rem;"
                                    onclick="openEditModal(
                                        '<?php echo $u['id_user']; ?>',
                                        '<?php echo htmlspecialchars($u['nama'], ENT_QUOTES); ?>',
                                        '<?php echo htmlspecialchars($u['email'], ENT_QUOTES); ?>',
                                        '<?php echo htmlspecialchars($u['no_hp'] ?? '', ENT_QUOTES); ?>',
                                        '<?php echo htmlspecialchars($u['alamat'] ?? '', ENT_QUOTES); ?>',
                                        '<?php echo $u['role']; ?>',
                                        '<?php echo $u['status_verifikasi']; ?>'
                                    )">
                                    Edit
                                </button>

                                <a href="?delete=<?php echo $u['id_user']; ?>"
                                   class="btn btn-danger"
                                   style="padding: 0.3rem 0.7rem; text-decoration:none;"
                                   onclick="return confirm('Yakin ingin menghapus user ini?')">
                                   Hapus
                                </a>
                            </div>
                        </td>
                    </tr>
                <?php endforeach; ?>

                <?php if (empty($users)): ?>
                    <tr>
                        <td colspan="8" style="text-align:center; padding: 1rem;">
                            Data user tidak ditemukan.
                        </td>
                    </tr>
                <?php endif; ?>
            </tbody>
        </table>
    </div>
</div>


<!-- MODAL ADD USER -->
<div id="addModal" class="modal">
    <div class="modal-content">
        <span class="close-modal" onclick="closeAddModal()">&times;</span>
        <h2 style="margin-bottom: 1rem;">Tambah User Baru</h2>

        <form method="POST">
            <input type="hidden" name="action" value="add_user">

            <div class="form-grid">
                <div class="form-group">
                    <label>Nama *</label>
                    <input type="text" name="nama" required>
                </div>

                <div class="form-group">
                    <label>Email *</label>
                    <input type="email" name="email" required>
                </div>

                <div class="form-group">
                    <label>Password *</label>
                    <input type="password" name="password" required>
                </div>

                <div class="form-group">
                    <label>No HP</label>
                    <input type="text" name="no_hp">
                </div>

                <div class="form-group">
                    <label>Role</label>
                    <select name="role">
                        <option value="user">USER</option>
                        <option value="admin">ADMIN</option>
                    </select>
                </div>

                <div class="form-group">
                    <label>Status Verifikasi</label>
                    <select name="status_verifikasi">
                        <option value="unverified">UNVERIFIED</option>
                        <option value="pending">PENDING</option>
                        <option value="verified">VERIFIED</option>
                        <option value="ditolak">DITOLAK</option>
                    </select>
                </div>
            </div>

            <div class="form-group">
                <label>Alamat</label>
                <textarea name="alamat" rows="3"></textarea>
            </div>

            <button type="submit" class="btn btn-primary btn-block">Simpan User</button>
        </form>
    </div>
</div>


<!-- MODAL EDIT USER -->
<div id="editModal" class="modal">
    <div class="modal-content">
        <span class="close-modal" onclick="closeEditModal()">&times;</span>
        <h2 style="margin-bottom: 1rem;">Edit User</h2>

        <form method="POST">
            <input type="hidden" name="action" value="edit_user">
            <input type="hidden" name="id_user" id="edit_id_user">

            <div class="form-grid">
                <div class="form-group">
                    <label>Nama *</label>
                    <input type="text" name="nama" id="edit_nama" required>
                </div>

                <div class="form-group">
                    <label>Email *</label>
                    <input type="email" name="email" id="edit_email" required>
                </div>

                <div class="form-group">
                    <label>Password Baru (opsional)</label>
                    <input type="password" name="password" placeholder="Kosongkan jika tidak ingin mengubah">
                </div>

                <div class="form-group">
                    <label>No HP</label>
                    <input type="text" name="no_hp" id="edit_no_hp">
                </div>

                <div class="form-group">
                    <label>Role</label>
                    <select name="role" id="edit_role">
                        <option value="user">USER</option>
                        <option value="admin">ADMIN</option>
                    </select>
                </div>

                <div class="form-group">
                    <label>Status Verifikasi</label>
                    <select name="status_verifikasi" id="edit_status_verifikasi">
                        <option value="unverified">UNVERIFIED</option>
                        <option value="pending">PENDING</option>
                        <option value="verified">VERIFIED</option>
                        <option value="ditolak">DITOLAK</option>
                    </select>
                </div>
            </div>

            <div class="form-group">
                <label>Alamat</label>
                <textarea name="alamat" id="edit_alamat" rows="3"></textarea>
            </div>

            <button type="submit" class="btn btn-primary btn-block">Update User</button>
        </form>
    </div>
</div>


<script>
    function openAddModal() {
        document.getElementById('addModal').style.display = 'block';
    }

    function closeAddModal() {
        document.getElementById('addModal').style.display = 'none';
    }

    function openEditModal(id, nama, email, no_hp, alamat, role, status_verifikasi) {
        document.getElementById('edit_id_user').value = id;
        document.getElementById('edit_nama').value = nama;
        document.getElementById('edit_email').value = email;
        document.getElementById('edit_no_hp').value = no_hp;
        document.getElementById('edit_alamat').value = alamat;
        document.getElementById('edit_role').value = role;
        document.getElementById('edit_status_verifikasi').value = status_verifikasi;

        document.getElementById('editModal').style.display = 'block';
    }

    function closeEditModal() {
        document.getElementById('editModal').style.display = 'none';
    }

    window.onclick = function(event) {
        if (event.target == document.getElementById('addModal')) closeAddModal();
        if (event.target == document.getElementById('editModal')) closeEditModal();
    }
</script>

<?php require_once __DIR__ . '/views/default/layout_bottom.php'; ?>
