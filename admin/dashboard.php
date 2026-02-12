<?php
$page_title = "Dashboard Admin - Sewa Kostum";

/*
    CSS khusus halaman dashboard (yang tadi kamu hardcode di <style>)
    sekarang dipindah ke variable ini biar layout_top.php yang render.
*/
$extra_css = '
<style>
    .stats-grid {
        display: grid;
        grid-template-columns: repeat(auto-fit, minmax(250px, 1fr));
        gap: 1.5rem;
        margin-bottom: 2rem;
    }

    .stat-card {
        background: white;
        padding: 1.5rem;
        border-radius: 10px;
        box-shadow: 0 2px 8px rgba(0,0,0,0.1);
    }

    .stat-card h3 {
        color: #6b7280;
        font-size: 0.9rem;
        margin-bottom: 0.5rem;
    }

    .stat-number {
        font-size: 2rem;
        font-weight: bold;
        color: #6366f1;
    }

    .section {
        background: white;
        padding: 1.5rem;
        border-radius: 10px;
        box-shadow: 0 2px 8px rgba(0,0,0,0.1);
        margin-bottom: 2rem;
    }

    .section h2 {
        margin-bottom: 1rem;
        color: #1f2937;
        padding-bottom: 0.5rem;
        border-bottom: 2px solid #6366f1;
    }

    .popular-list {
        display: grid;
        grid-template-columns: repeat(auto-fit, minmax(200px, 1fr));
        gap: 1rem;
        margin-top: 1rem;
    }

    .popular-item {
        display: flex;
        align-items: center;
        gap: 1rem;
        padding: 0.8rem;
        background: #f9fafb;
        border-radius: 5px;
    }

    .popular-item img {
        width: 50px;
        height: 50px;
        object-fit: cover;
        border-radius: 5px;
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

// Total kostum yang berstatus aktif
$total_kostum_query = $db->query("SELECT COUNT(*) as total FROM kostum WHERE status = 'active'");
$total_kostum = $total_kostum_query->fetch()['total'];

// Kostum tersedia (Menghitung total stok fisik yang ada di gudang)
$kostum_tersedia_query = $db->query("SELECT SUM(stok) as total FROM kostum WHERE status = 'active'");
$kostum_tersedia = $kostum_tersedia_query->fetch()['total'] ?? 0;

// Pesanan hari ini
$today = date('Y-m-d');
$pesanan_hari_ini_query = $db->query("SELECT COUNT(*) as total FROM sewa WHERE DATE(created_at) = '$today'");
$pesanan_hari_ini = $pesanan_hari_ini_query->fetch()['total'];

// Pendapatan bulan ini
$first_day = date('Y-m-01');
$penghasilan_bulan_ini_query = $db->query("SELECT SUM(total_harga) as total FROM sewa WHERE status IN ('paid', 'returned') AND tanggal_sewa >= '$first_day'");
$penghasilan_bulan_ini = $penghasilan_bulan_ini_query->fetch()['total'] ?? 0;

// Pesanan terbaru
$query_orders = "SELECT s.*, u.nama as nama_user 
                 FROM sewa s
                 JOIN users u ON s.id_user = u.id_user
                 ORDER BY s.created_at DESC LIMIT 10";
$pesanan_terbaru = $db->query($query_orders)->fetchAll();

// Kostum terlaris
$query_popular = "SELECT k.nama_kostum, k.foto, SUM(sd.qty) as total_sewa
                  FROM sewa_detail sd
                  JOIN kostum k ON sd.id_kostum = k.id_kostum
                  JOIN sewa s ON sd.id_sewa = s.id_sewa
                  WHERE s.status IN ('paid', 'returned')
                  GROUP BY sd.id_kostum
                  ORDER BY total_sewa DESC LIMIT 5";
$kostum_terlaris = $db->query($query_popular)->fetchAll();
?>

<div class="admin-header">
    <h1>Dashboard Admin</h1>
    <div class="user-info">
        <span>Halo, <strong><?php echo htmlspecialchars($_SESSION['nama']); ?></strong></span>
        <a href="<?php echo $BASE_PATH; ?>/auth/logout.php" class="btn-logout">Logout</a>
    </div>
</div>

<div class="stats-grid">
    <div class="stat-card">
        <h3>Total Kostum Aktif</h3>
        <p class="stat-number"><?php echo $total_kostum; ?></p>
    </div>

    <div class="stat-card">
        <h3>Total Stok Kostum</h3>
        <p class="stat-number"><?php echo $kostum_tersedia; ?></p>
    </div>

    <div class="stat-card">
        <h3>Pesanan Baru Hari Ini</h3>
        <p class="stat-number"><?php echo $pesanan_hari_ini; ?></p>
    </div>

    <div class="stat-card">
        <h3>Pendapatan Bulan Ini</h3>
        <p class="stat-number">Rp <?php echo number_format($penghasilan_bulan_ini, 0, ',', '.'); ?></p>
    </div>
</div>

<div class="section">
    <h2>10 Pesanan Terakhir</h2>
    <div style="overflow-x: auto;">
        <table class="data-table" width="100%">
            <thead>
                <tr>
                    <th>ID Pesanan</th>
                    <th>Nama Pelanggan</th>
                    <th>Tanggal Sewa</th>
                    <th>Jumlah Item</th>
                    <th>Total Harga</th>
                    <th>Status</th>
                    <th>Tindakan</th>
                </tr>
            </thead>
            <tbody>
                <?php foreach ($pesanan_terbaru as $order): ?>
                    <tr>
                        <td>#<?php echo $order['id_sewa']; ?></td>
                        <td><?php echo htmlspecialchars($order['nama_user']); ?></td>
                        <td><?php echo date('d/m/Y', strtotime($order['tanggal_sewa'])); ?></td>
                        <td style="text-align: center;">
                            <strong><?php echo $order['total_item']; ?></strong> unit
                        </td>
                        <td>Rp <?php echo number_format($order['total_harga'], 0, ',', '.'); ?></td>
                        <td>
                            <span class="status-badge status-<?php echo $order['status']; ?>">
                                <?php echo strtoupper($order['status']); ?>
                            </span>
                        </td>
                        <td>
                            <a href="detail_sewa.php?id=<?php echo $order['id_sewa']; ?>" 
                               class="btn btn-primary" style="padding: 0.3rem 0.8rem;">
                                Lihat Detail
                            </a>
                        </td>
                    </tr>
                <?php endforeach; ?>

                <?php if (empty($pesanan_terbaru)): ?>
                    <tr>
                        <td colspan="7" style="text-align: center; padding: 1rem;">
                            Belum ada data transaksi.
                        </td>
                    </tr>
                <?php endif; ?>
            </tbody>
        </table>
    </div>
</div>

<div class="section">
    <h2>5 Kostum Paling Sering Disewa</h2>
    <div class="popular-list">
        <?php foreach ($kostum_terlaris as $item): ?>
            <div class="popular-item">
                <img src="<?php echo $BASE_PATH; ?>/assets/img/uploads/<?php echo $item['foto'] ?: 'default.jpg'; ?>" 
                     alt="<?php echo $item['nama_kostum']; ?>">

                <div>
                    <div style="font-weight: 500; font-size: 0.9rem;">
                        <?php echo $item['nama_kostum']; ?>
                    </div>
                    <div style="color: #6b7280; font-size: 0.8rem;">
                        Sudah disewa sebanyak <strong><?php echo $item['total_sewa']; ?> unit</strong>
                    </div>
                </div>
            </div>
        <?php endforeach; ?>

        <?php if (empty($kostum_terlaris)): ?>
            <p style="padding: 1rem; color: #6b7280;">Data belum tersedia.</p>
        <?php endif; ?>
    </div>
</div>

<?php require_once __DIR__ . '/views/default/layout_bottom.php'; ?>
