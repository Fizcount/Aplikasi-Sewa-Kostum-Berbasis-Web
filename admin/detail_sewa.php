<?php
$page_title = "Detail Penyewaan - Admin";

$extra_css = '
<style>
    .detail-grid {
        display: grid;
        grid-template-columns: 1fr 350px;
        gap: 2rem;
    }

    .card {
        background: white;
        padding: 1.5rem;
        border-radius: 10px;
        box-shadow: 0 2px 8px rgba(0,0,0,0.1);
        margin-bottom: 2rem;
    }

    .card-title {
        font-size: 1.1rem;
        font-weight: bold;
        margin-bottom: 1.5rem;
        padding-bottom: 0.5rem;
        border-bottom: 2px solid #f3f4f6;
        color: #1f2937;
    }

    .info-table {
        width: 100%;
        border-collapse: collapse;
    }

    .info-table td {
        padding: 0.8rem 0;
        border-bottom: 1px solid #f3f4f6;
        font-size: 0.9rem;
    }

    .info-table td:first-child {
        color: #6b7280;
        width: 140px;
    }

    .info-table td:last-child {
        font-weight: 600;
        color: #1f2937;
    }

    .item-table {
        width: 100%;
        border-collapse: collapse;
        margin-top: 1rem;
    }

    .item-table th {
        background: #f8fafc;
        padding: 1rem;
        text-align: left;
        font-size: 0.8rem;
        color: #64748b;
        text-transform: uppercase;
    }

    .item-table td {
        padding: 1rem;
        border-bottom: 1px solid #f1f5f9;
        vertical-align: middle;
    }

    .img-preview {
        width: 60px;
        height: 60px;
        object-fit: cover;
        border-radius: 8px;
    }

    .badge {
        padding: 4px 10px;
        border-radius: 20px;
        font-size: 0.75rem;
        font-weight: bold;
        display: inline-block;
    }

    .badge-pending { background: #fef3c7; color: #92400e; }
    .badge-terbayar { background: #d1fae5; color: #065f46; }
    .badge-siap_diambil { background: #e0f2fe; color: #075985; }
    .badge-sedang_disewa { background: #fef9c3; color: #854d0e; }
    .badge-returned { background: #e0e7ff; color: #3730a3; }
    .badge-cancelled { background: #fee2e2; color: #991b1b; }

    .btn-action-area {
        display: flex;
        gap: 10px;
        margin-top: 1.5rem;
    }

    @media print {
        .sidebar, .no-print {
            display: none !important;
        }
        .main-content {
            padding: 0;
        }
        .card {
            box-shadow: none;
            border: 1px solid #ddd;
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


// 1. Ambil ID Sewa dari URL
$id_sewa = isset($_GET['id']) ? $_GET['id'] : die('ERROR: ID tidak ditemukan.');


// 2. Query Data Master (Informasi Penyewa & Status Transaksi)
$query_master = "SELECT s.*, u.nama as nama_user, u.email, u.no_hp, u.alamat,
                        p.bukti_bayar, p.status_bayar, p.tanggal_bayar
                 FROM sewa s
                 JOIN users u ON s.id_user = u.id_user
                 LEFT JOIN pembayaran p ON s.id_sewa = p.id_sewa
                 WHERE s.id_sewa = :id";

$stmt_master = $db->prepare($query_master);
$stmt_master->execute([':id' => $id_sewa]);
$order = $stmt_master->fetch();

if (!$order) {
    die('ERROR: Data pesanan tidak ditemukan.');
}


// 3. Query Data Detail (Daftar Kostum yang ada dalam invoice ini)
$query_detail = "SELECT sd.*, k.nama_kostum, k.foto, k.harga_sewa as harga_asli
                 FROM sewa_detail sd
                 JOIN kostum k ON sd.id_kostum = k.id_kostum
                 WHERE sd.id_sewa = :id";

$stmt_detail = $db->prepare($query_detail);
$stmt_detail->execute([':id' => $id_sewa]);
$items = $stmt_detail->fetchAll();


// Hitung durasi hari
$tgl1 = new DateTime($order['tanggal_sewa']);
$tgl2 = new DateTime($order['tanggal_kembali']);
$durasi = $tgl1->diff($tgl2)->days;


// badge status enum
function getStatusBadgeClass($status) {
    if ($status === 'pending') return 'badge-pending';
    if ($status === 'terbayar') return 'badge-terbayar';
    if ($status === 'siap_diambil') return 'badge-siap_diambil';
    if ($status === 'sedang_disewa') return 'badge-sedang_disewa';
    if ($status === 'returned') return 'badge-returned';
    if ($status === 'cancelled') return 'badge-cancelled';
    return 'badge-pending';
}
?>

<div style="display: flex; justify-content: space-between; align-items: center; margin-bottom: 2rem;">
    <h1>Detail Penyewaan #<?php echo $id_sewa; ?></h1>
    <div class="no-print" style="display: flex; gap: 10px;">
        <button onclick="window.print()" class="btn btn-secondary">🖨️ Cetak Invoice</button>
        <a href="sewa.php" class="btn btn-primary">Kembali</a>
    </div>
</div>

<div class="detail-grid">
    <div class="left-column">
        <div class="card">
            <div class="card-title">🛒 Daftar Kostum yang Disewa</div>

            <table class="item-table">
                <thead>
                    <tr>
                        <th>Kostum</th>
                        <th>Harga/Hari</th>
                        <th>Qty</th>
                        <th>Subtotal</th>
                    </tr>
                </thead>

                <tbody>
                    <?php foreach ($items as $item): ?>
                        <tr>
                            <td style="display: flex; align-items: center; gap: 15px;">
                                <img src="../assets/img/uploads/<?php echo $item['foto'] ?: 'default.jpg'; ?>" class="img-preview">
                                <strong><?php echo htmlspecialchars($item['nama_kostum']); ?></strong>
                            </td>

                            <td>Rp <?php echo number_format($item['harga_satuan'], 0, ',', '.'); ?></td>
                            <td><?php echo $item['qty']; ?> Unit</td>
                            <td><strong>Rp <?php echo number_format($item['subtotal'], 0, ',', '.'); ?></strong></td>
                        </tr>
                    <?php endforeach; ?>
                </tbody>

                <tfoot>
                    <tr>
                        <td colspan="3" style="text-align: right; padding: 1rem;">
                            <strong>Total Bayar (<?php echo $durasi; ?> Hari):</strong>
                        </td>
                        <td style="padding: 1rem;">
                            <h2 style="color: #6366f1;">
                                Rp <?php echo number_format($order['total_harga'], 0, ',', '.'); ?>
                            </h2>
                        </td>
                    </tr>
                </tfoot>
            </table>
        </div>

        <div class="card">
            <div class="card-title">📝 Informasi Pelanggan</div>

            <table class="info-table">
                <tr>
                    <td>Nama Lengkap</td>
                    <td><?php echo htmlspecialchars($order['nama_user']); ?></td>
                </tr>
                <tr>
                    <td>Email</td>
                    <td><?php echo htmlspecialchars($order['email']); ?></td>
                </tr>
                <tr>
                    <td>No. WhatsApp</td>
                    <td><?php echo htmlspecialchars($order['no_hp']); ?></td>
                </tr>
                <tr>
                    <td>Alamat Pengiriman</td>
                    <td><?php echo htmlspecialchars($order['alamat']); ?></td>
                </tr>
            </table>
        </div>
    </div>

    <div class="right-column">
        <div class="card">
            <div class="card-title">⚡ Status Transaksi</div>

            <table class="info-table">
                <tr>
                    <td>Status Sewa</td>
                    <td>
                        <span class="badge <?php echo getStatusBadgeClass($order['status']); ?>">
                            <?php echo strtoupper($order['status']); ?>
                        </span>
                    </td>
                </tr>
                <tr>
                    <td>Tgl Sewa</td>
                    <td><?php echo date('d/m/Y', strtotime($order['tanggal_sewa'])); ?></td>
                </tr>
                <tr>
                    <td>Tgl Kembali</td>
                    <td><?php echo date('d/m/Y', strtotime($order['tanggal_kembali'])); ?></td>
                </tr>
            </table>

            <?php if ($order['status'] === 'pending' && $order['bukti_bayar']): ?>
                <div class="btn-action-area no-print">
                    <a href="sewa.php?confirm=<?php echo $id_sewa; ?>" 
                       class="btn btn-success" 
                       style="flex:1; text-align:center;" 
                       onclick="return confirm('Konfirmasi pembayaran?')">
                        Terima
                    </a>

                    <a href="sewa.php?reject=<?php echo $id_sewa; ?>" 
                       class="btn btn-danger" 
                       style="flex:1; text-align:center;" 
                       onclick="return confirm('Tolak pembayaran?')">
                        Tolak
                    </a>
                </div>
            <?php endif; ?>
        </div>

        <div class="card">
            <div class="card-title">📸 Bukti Pembayaran</div>

            <?php if ($order['bukti_bayar']): ?>
                <p style="font-size: 0.8rem; color: #666; margin-bottom: 10px;">
                    Diupload pada: <?php echo $order['tanggal_bayar']; ?>
                </p>

                <a href="../assets/img/uploads/<?php echo $order['bukti_bayar']; ?>" target="_blank">
                    <img src="../assets/img/uploads/<?php echo $order['bukti_bayar']; ?>" 
                         style="width: 100%; border-radius: 8px; border: 1px solid #ddd;">
                </a>

                <p style="text-align: center; font-size: 0.8rem; margin-top: 5px; color: #6366f1;">
                    (Klik gambar untuk memperbesar)
                </p>
            <?php else: ?>
                <div style="text-align: center; padding: 2rem; color: #9ca3af; background: #f9fafb; border-radius: 8px; border: 2px dashed #ddd;">
                    Belum ada bukti pembayaran.
                </div>
            <?php endif; ?>
        </div>
    </div>
</div>

<?php require_once __DIR__ . '/views/default/layout_bottom.php'; ?>
