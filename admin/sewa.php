<?php
$page_title = "Manajemen Penyewaan - Admin";

$extra_css = '
<style>
    .section-card {
        background: white;
        padding: 1.5rem;
        border-radius: 10px;
        box-shadow: 0 4px 6px -1px rgba(0, 0, 0, 0.1);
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

    .status-badge {
        padding: 0.4rem 0.8rem;
        border-radius: 9999px;
        font-size: 0.75rem;
        font-weight: 700;
        display: inline-block;
    }
    .status-pending { background: #fef3c7; color: #92400e; }
    .status-terbayar { background: #d1fae5; color: #065f46; }
    .status-siap_diambil { background: #e0f2fe; color: #075985; }
    .status-sedang_disewa { background: #fef9c3; color: #854d0e; }
    .status-returned { background: #e0e7ff; color: #3730a3; }
    .status-cancelled { background: #fee2e2; color: #991b1b; }

    .modal {
        display: none;
        position: fixed;
        z-index: 1000;
        left: 0; top: 0;
        width: 100%; height: 100%;
        background-color: rgba(0,0,0,0.7);
        backdrop-filter: blur(5px);
    }
    
    .modal-content {
        background-color: white;
        margin: 5% auto;
        padding: 2rem;
        border-radius: 12px;
        width: 90%;
        max-width: 500px;
        max-height: 80vh;
        overflow-y: auto;
        position: relative;
        box-shadow: 0 20px 25px -5px rgba(0, 0, 0, 0.1);
    }

    .close-modal {
        position: absolute;
        top: 1rem;
        right: 1.5rem;
        font-size: 2rem;
        cursor: pointer;
        color: #9ca3af;
    }

    .payment-proof-img {
        width: 100%;
        height: auto;
        border-radius: 8px;
        margin-top: 1rem;
        border: 1px solid #e5e7eb;
    }

    .action-group {
        display: flex;
        flex-direction: column;
        gap: 8px;
    }

    .alert {
        padding: 1rem;
        border-radius: 8px;
        margin-bottom: 1.5rem;
        font-weight: 500;
    }
    .alert-success { background: #d1fae5; color: #065f46; border: 1px solid #10b981; }
    .alert-error { background: #fee2e2; color: #991b1b; border: 1px solid #ef4444; }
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


// =======================================================
// HANDLE CANCEL PENDING (KADALUARSA / BELUM BAYAR)
// =======================================================
if (isset($_GET['cancel_expired'])) {
    $id_sewa = $_GET['cancel_expired'];

    $query = "UPDATE sewa SET status = 'cancelled' WHERE id_sewa = :id AND status = 'pending'";
    $stmt = $db->prepare($query);
    $stmt->execute([':id' => $id_sewa]);

    header('Location: sewa.php?msg=cancelled');
    exit;
}


// =======================================================
// KONFIRMASI PEMBAYARAN (POTONG STOK DISINI)
// STATUS: pending -> terbayar
// =======================================================
if (isset($_GET['confirm'])) {
    $id_sewa = $_GET['confirm'];

    try {
        $db->beginTransaction();

        $stmt_items = $db->prepare("SELECT id_kostum, qty FROM sewa_detail WHERE id_sewa = :id");
        $stmt_items->execute([':id' => $id_sewa]);
        $items = $stmt_items->fetchAll();

        if (!$items) {
            throw new Exception("Data detail sewa tidak ditemukan.");
        }

        foreach ($items as $item) {
            $stmt_stok = $db->prepare("SELECT stok, nama_kostum FROM kostum WHERE id_kostum = :id FOR UPDATE");
            $stmt_stok->execute([':id' => $item['id_kostum']]);
            $k = $stmt_stok->fetch();

            if ($k['stok'] < $item['qty']) {
                throw new Exception("Gagal Konfirmasi! Stok kostum '{$k['nama_kostum']}' tidak mencukupi (Sisa: {$k['stok']}).");
            }

            $query_potong = "UPDATE kostum SET stok = stok - :qty WHERE id_kostum = :id";
            $stmt_potong = $db->prepare($query_potong);
            $stmt_potong->execute([':qty' => $item['qty'], ':id' => $item['id_kostum']]);
        }

        $query_pay = "UPDATE pembayaran SET status_bayar = 'confirmed' WHERE id_sewa = :id";
        $db->prepare($query_pay)->execute([':id' => $id_sewa]);

        // status sesuai ENUM DB kamu
        $query_rent = "UPDATE sewa SET status = 'terbayar' WHERE id_sewa = :id";
        $db->prepare($query_rent)->execute([':id' => $id_sewa]);

        $db->commit();
        header('Location: sewa.php?msg=confirmed');
        exit;

    } catch (Exception $e) {
        $db->rollBack();
        header('Location: sewa.php?msg=error&text=' . urlencode($e->getMessage()));
        exit;
    }
}


// =======================================================
// REJECT PEMBAYARAN
// STATUS: pending -> cancelled
// =======================================================
if (isset($_GET['reject'])) {
    $id_sewa = $_GET['reject'];

    $query = "UPDATE pembayaran SET status_bayar = 'rejected' WHERE id_sewa = :id";
    $db->prepare($query)->execute([':id' => $id_sewa]);

    $query2 = "UPDATE sewa SET status = 'cancelled' WHERE id_sewa = :id";
    $db->prepare($query2)->execute([':id' => $id_sewa]);

    header('Location: sewa.php?msg=rejected');
    exit;
}


// =======================================================
// SIAP DIAMBIL
// STATUS: terbayar -> siap_diambil
// =======================================================
if (isset($_GET['siap_diambil'])) {
    $id_sewa = $_GET['siap_diambil'];

    $query = "UPDATE sewa SET status = 'siap_diambil' WHERE id_sewa = :id AND status = 'terbayar'";
    $stmt = $db->prepare($query);
    $stmt->execute([':id' => $id_sewa]);

    header('Location: sewa.php?msg=siap_diambil');
    exit;
}


// =======================================================
// SERAHKAN (SEDANG DISEWA)
// STATUS: siap_diambil -> sedang_disewa
// =======================================================
if (isset($_GET['serahkan'])) {
    $id_sewa = $_GET['serahkan'];

    $query = "UPDATE sewa SET status = 'sedang_disewa' WHERE id_sewa = :id AND status = 'siap_diambil'";
    $stmt = $db->prepare($query);
    $stmt->execute([':id' => $id_sewa]);

    header('Location: sewa.php?msg=serahkan');
    exit;
}


// =======================================================
// PENGEMBALIAN + DENDA
// STATUS: sedang_disewa -> returned
// =======================================================
if (isset($_POST['submit_return'])) {
    $id_sewa = $_POST['id_sewa'];
    $denda = $_POST['denda'] ?: 0;

    $get_details = $db->prepare("SELECT id_kostum, qty FROM sewa_detail WHERE id_sewa = :id");
    $get_details->execute([':id' => $id_sewa]);
    $items = $get_details->fetchAll();

    try {
        $db->beginTransaction();

        if ($items) {
            foreach ($items as $item) {
                $update_stock = $db->prepare("UPDATE kostum SET stok = stok + :jumlah WHERE id_kostum = :id");
                $update_stock->execute([':jumlah' => $item['qty'], ':id' => $item['id_kostum']]);
            }

            $query = "UPDATE sewa SET status = 'returned', denda = :denda WHERE id_sewa = :id";
            $stmt_ret = $db->prepare($query);
            $stmt_ret->execute([':denda' => $denda, ':id' => $id_sewa]);
        }

        $db->commit();
        header('Location: sewa.php?msg=returned');
        exit;

    } catch (Exception $e) {
        $db->rollBack();
        header('Location: sewa.php?msg=error&text=' . urlencode("Gagal memproses pengembalian barang."));
        exit;
    }
}


// =======================================================
// AMBIL DATA RENTAL
// =======================================================
$query_main = "SELECT s.*, u.nama as nama_user, u.email, u.no_hp, 
                      p.bukti_bayar, p.status_bayar, p.tanggal_bayar
               FROM sewa s
               JOIN users u ON s.id_user = u.id_user
               LEFT JOIN pembayaran p ON s.id_sewa = p.id_sewa
               ORDER BY s.created_at DESC";
$rentals = $db->query($query_main)->fetchAll();
?>

<div class="admin-header">
    <h1>Manajemen Penyewaan</h1>
    <a href="<?php echo $BASE_PATH; ?>/auth/logout.php" class="btn-logout">Logout</a>
</div>


<?php if (isset($_GET['msg']) && $_GET['msg'] === 'confirmed'): ?>
    <div class="alert alert-success">
        ✅ Pembayaran berhasil dikonfirmasi! Status menjadi TERBAYAR dan stok fisik telah dikurangi.
    </div>
<?php endif; ?>

<?php if (isset($_GET['msg']) && $_GET['msg'] === 'siap_diambil'): ?>
    <div class="alert alert-success">
        📦 Status pesanan berhasil diubah menjadi SIAP DIAMBIL.
    </div>
<?php endif; ?>

<?php if (isset($_GET['msg']) && $_GET['msg'] === 'serahkan'): ?>
    <div class="alert alert-success">
        🚚 Pesanan sudah diserahkan ke pelanggan. Status menjadi SEDANG DISEWA.
    </div>
<?php endif; ?>

<?php if (isset($_GET['msg']) && $_GET['msg'] === 'rejected'): ?>
    <div class="alert alert-success">
        ❌ Pembayaran ditolak. Pesanan telah dibatalkan.
    </div>
<?php endif; ?>

<?php if (isset($_GET['msg']) && $_GET['msg'] === 'returned'): ?>
    <div class="alert alert-success">
        🔄 Kostum telah kembali! Stok dikembalikan ke gudang dan denda dicatat (jika ada).
    </div>
<?php endif; ?>

<?php if (isset($_GET['msg']) && $_GET['msg'] === 'cancelled'): ?>
    <div class="alert alert-success">
        ⏳ Pesanan pending berhasil dibatalkan.
    </div>
<?php endif; ?>

<?php if (isset($_GET['msg']) && $_GET['msg'] === 'error'): ?>
    <div class="alert alert-error">
        ⚠️ <?php echo isset($_GET['text']) ? htmlspecialchars($_GET['text']) : "Terjadi error."; ?>
    </div>
<?php endif; ?>


<div class="section-card">
    <div style="overflow-x: auto;">
        <table class="data-table">
            <thead>
                <tr>
                    <th>ID Pesanan</th>
                    <th>Pelanggan</th>
                    <th>Tanggal Sewa</th>
                    <th>Total Item</th>
                    <th>Total Harga</th>
                    <th>Status Sewa</th>
                    <th>Pembayaran</th>
                    <th>Aksi</th>
                </tr>
            </thead>

            <tbody>
                <?php foreach ($rentals as $rental): ?>
                    <tr>
                        <td><strong>#<?php echo $rental['id_sewa']; ?></strong></td>

                        <td>
                            <strong><?php echo htmlspecialchars($rental['nama_user']); ?></strong><br>
                            <small><?php echo htmlspecialchars($rental['no_hp']); ?></small>
                        </td>

                        <td><?php echo date('d/m/Y', strtotime($rental['tanggal_sewa'])); ?></td>

                        <td style="text-align: center;">
                            <strong><?php echo $rental['total_item']; ?></strong> unit
                        </td>

                        <td>
                            <strong style="color: #6366f1;">
                                Rp <?php echo number_format($rental['total_harga'], 0, ',', '.'); ?>
                            </strong>

                            <?php if($rental['denda'] > 0): ?>
                                <br>
                                <small style="color: #ef4444;">
                                    + Denda: Rp <?php echo number_format($rental['denda'], 0, ',', '.'); ?>
                                </small>
                            <?php endif; ?>
                        </td>

                        <td>
                            <span class="status-badge status-<?php echo $rental['status']; ?>">
                                <?php echo strtoupper($rental['status']); ?>
                            </span>
                        </td>

                        <td>
                            <?php if ($rental['bukti_bayar']): ?>
                                <button onclick="showProof('<?php echo $rental['bukti_bayar']; ?>')" 
                                    class="btn btn-primary" style="padding: 0.3rem 0.6rem; font-size: 0.8rem;">
                                    Lihat Bukti
                                </button>
                                <br>
                                <small style="font-weight: bold; color: <?php echo $rental['status_bayar'] == 'confirmed' ? 'green' : ($rental['status_bayar'] == 'pending' ? 'orange' : 'red'); ?>">
                                    (<?php echo strtoupper($rental['status_bayar']); ?>)
                                </small>
                            <?php else: ?>
                                <span style="color: #9ca3af;">Belum bayar</span>
                            <?php endif; ?>
                        </td>

                        <td>
                            <div class="action-group">
                                <a href="detail_sewa.php?id=<?php echo $rental['id_sewa']; ?>" 
                                   class="btn btn-primary" style="text-align: center; font-size: 0.8rem;">
                                    🔍 Detail
                                </a>

                                <?php if ($rental['status'] === 'pending' && $rental['bukti_bayar']): ?>
                                    <a href="?confirm=<?php echo $rental['id_sewa']; ?>" 
                                       class="btn btn-success" style="text-align: center; font-size: 0.8rem;"
                                       onclick="return confirm('Konfirmasi pembayaran ini? Stok akan dipotong untuk semua item.')">
                                        ✅ Konfirmasi
                                    </a>

                                    <a href="?reject=<?php echo $rental['id_sewa']; ?>" 
                                       class="btn btn-danger" style="text-align: center; font-size: 0.8rem;"
                                       onclick="return confirm('Tolak pembayaran ini?')">
                                        ❌ Tolak
                                    </a>

                                <?php elseif ($rental['status'] === 'pending' && !$rental['bukti_bayar']): ?>
                                    <a href="?cancel_expired=<?php echo $rental['id_sewa']; ?>" 
                                       class="btn btn-danger" style="text-align: center; font-size: 0.8rem;"
                                       onclick="return confirm('Batalkan pesanan pending ini?')">
                                        ⏳ Batalkan
                                    </a>

                                <?php elseif ($rental['status'] === 'terbayar'): ?>
                                    <a href="?siap_diambil=<?php echo $rental['id_sewa']; ?>" 
                                       class="btn btn-warning" style="text-align: center; font-size: 0.8rem;"
                                       onclick="return confirm('Ubah status menjadi SIAP DIAMBIL?')">
                                        📦 Siap Diambil
                                    </a>

                                <?php elseif ($rental['status'] === 'siap_diambil'): ?>
                                    <a href="?serahkan=<?php echo $rental['id_sewa']; ?>" 
                                       class="btn btn-success" style="text-align: center; font-size: 0.8rem;"
                                       onclick="return confirm('Serahkan pesanan ke pelanggan? Status menjadi SEDANG DISEWA.')">
                                        🚚 Serahkan
                                    </a>

                                <?php elseif ($rental['status'] === 'sedang_disewa'): ?>
                                    <button onclick="openReturnModal('<?php echo $rental['id_sewa']; ?>', '<?php echo htmlspecialchars($rental['nama_user']); ?>')" 
                                        class="btn btn-danger" style="text-align: center; font-size: 0.8rem;">
                                        🔄 Kembalikan
                                    </button>

                                <?php endif; ?>
                            </div>
                        </td>
                    </tr>
                <?php endforeach; ?>

                <?php if(empty($rentals)): ?>
                    <tr>
                        <td colspan="8" style="text-align:center; padding: 1rem;">
                            Belum ada data penyewaan.
                        </td>
                    </tr>
                <?php endif; ?>
            </tbody>
        </table>
    </div>
</div>


<!-- MODAL BUKTI BAYAR -->
<div id="proofModal" class="modal">
    <div class="modal-content">
        <span class="close-modal" onclick="closeModal()">&times;</span>
        <h2 style="margin-bottom: 1rem; border-bottom: 1px solid #eee; padding-bottom: 0.5rem;">
            Bukti Pembayaran Pelanggan
        </h2>
        <img id="proofImage" src="" alt="Bukti Pembayaran" class="payment-proof-img">
    </div>
</div>


<!-- MODAL PENGEMBALIAN + DENDA -->
<div id="returnModal" class="modal">
    <div class="modal-content">
        <span class="close-modal" onclick="closeReturnModal()">&times;</span>
        <h2 style="margin-bottom: 1rem; border-bottom: 1px solid #eee; padding-bottom: 0.5rem;">
            Proses Pengembalian
        </h2>

        <form method="POST" action="">
            <input type="hidden" name="id_sewa" id="return_id_sewa">

            <div class="form-group" style="margin-bottom: 1rem;">
                <label>Nama Pelanggan</label>
                <input type="text" id="return_customer_name" disabled style="background: #f3f4f6;">
            </div>

            <div class="form-group" style="margin-bottom: 1.5rem;">
                <label>Nominal Denda (Jika ada)</label>
                <input type="number" name="denda" placeholder="0" min="0">
                <small style="color: #666;">
                    Isi 0 atau kosongkan jika tidak ada denda kerusakan/keterlambatan.
                </small>
            </div>

            <button type="submit" name="submit_return" class="btn btn-primary" style="width: 100%; padding: 0.8rem;">
                Konfirmasi Barang Kembali
            </button>
        </form>
    </div>
</div>


<script>
    function showProof(filename) {
        const modal = document.getElementById('proofModal');
        const img = document.getElementById('proofImage');
        img.src = '../assets/img/uploads/' + filename;
        modal.style.display = 'block';
    }

    function closeModal() {
        document.getElementById('proofModal').style.display = 'none';
    }

    function openReturnModal(id, name) {
        document.getElementById('return_id_sewa').value = id;
        document.getElementById('return_customer_name').value = name;
        document.getElementById('returnModal').style.display = 'block';
    }

    function closeReturnModal() {
        document.getElementById('returnModal').style.display = 'none';
    }

    window.onclick = function(event) {
        if (event.target == document.getElementById('proofModal')) closeModal();
        if (event.target == document.getElementById('returnModal')) closeReturnModal();
    }
</script>

<?php require_once __DIR__ . '/views/default/layout_bottom.php'; ?>
