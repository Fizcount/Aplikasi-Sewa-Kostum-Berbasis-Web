<?php
$page_title = "Laporan Keuangan & Penyewaan";

$extra_css = '
<style>
    .report-stats { 
        display: grid; 
        grid-template-columns: repeat(auto-fit, minmax(220px, 1fr)); 
        gap: 1.5rem; 
        margin-bottom: 2rem; 
    }
    .stat-box { 
        background: white; 
        padding: 1.5rem; 
        border-radius: 10px; 
        box-shadow: 0 4px 6px rgba(0,0,0,0.05); 
        text-align: center; 
        border: 1px solid #e9ecef; 
    }
    .stat-box h3 { 
        color: #6c757d; 
        font-size: 0.85rem; 
        margin-bottom: 0.5rem; 
        text-transform: uppercase; 
        letter-spacing: 1px; 
    }
    .stat-box .number { 
        font-size: 1.6rem; 
        font-weight: bold; 
        color: #212529; 
    }

    .filter-box { 
        background: white; 
        padding: 1.5rem; 
        border-radius: 10px; 
        box-shadow: 0 4px 6px rgba(0,0,0,0.05); 
        margin-bottom: 2rem; 
        border: 1px solid #e9ecef; 
    }

    .table-responsive { 
        background: white; 
        padding: 1rem; 
        border-radius: 10px; 
        box-shadow: 0 4px 6px rgba(0,0,0,0.05); 
        border: 1px solid #e9ecef; 
    }
    .data-table { 
        width: 100%; 
        border-collapse: collapse; 
        background: white; 
    }
    .data-table thead th { 
        background-color: #f8f9fa !important;
        color: #343a40 !important;
        padding: 12px 15px; 
        text-align: left; 
        border-bottom: 3px solid #dee2e6; 
        font-size: 0.85rem; 
        text-transform: uppercase;
        font-weight: 700;
    }
    .data-table tbody td { 
        padding: 12px 15px; 
        border-bottom: 1px solid #f1f3f5; 
        font-size: 0.9rem; 
        color: #495057;
    }
    .data-table tbody tr:hover { 
        background-color: #fcfcfc; 
    }

    @media print {
        .sidebar, .admin-header, .filter-box, .no-print, .btn-detail { 
            display: none !important; 
        }
        .main-content { 
            padding: 0; 
        }
        .admin-container { 
            display: block; 
        }
        body { 
            background: white; 
        }
        .stat-box { 
            box-shadow: none; 
            border: 1px solid #eee; 
            margin-bottom: 10px; 
        }
        .data-table thead th { 
            background-color: #eee !important; 
            border-bottom: 2px solid #333 !important; 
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


// Default date range: current month
$start_date = date('Y-m-01');
$end_date = date('Y-m-t');

if (isset($_GET['start_date']) && isset($_GET['end_date'])) {
    $start_date = $_GET['start_date'];
    $end_date = $_GET['end_date'];
}

$start_with_time = $start_date . ' 00:00:00';
$end_with_time = $end_date . ' 23:59:59';


// Get rentals in date range
$query = "SELECT s.*, u.nama as nama_user, p.status_bayar
          FROM sewa s
          JOIN users u ON s.id_user = u.id_user
          LEFT JOIN pembayaran p ON s.id_sewa = p.id_sewa
          WHERE s.created_at BETWEEN :start AND :end
          ORDER BY s.created_at DESC";

$stmt = $db->prepare($query);
$stmt->bindValue(':start', $start_with_time);
$stmt->bindValue(':end', $end_with_time);
$stmt->execute();
$rentals = $stmt->fetchAll();


// Get statistics
$total_transactions = count($rentals);
$total_revenue = 0;
$total_units_rented = 0; 
$total_denda = 0;
$confirmed_payments = 0;

foreach ($rentals as $rental) {
    if (in_array($rental['status'], ['terbayar', 'returned'])) {
        $total_revenue += ($rental['total_harga'] + $rental['denda']);
        $total_units_rented += $rental['total_item'];
        $total_denda += $rental['denda'];
    }

    if ($rental['status_bayar'] === 'confirmed') {
        $confirmed_payments++;
    }
}


// Ambil Kostum Terlaris
$query_popular = "SELECT k.nama_kostum, SUM(sd.qty) as total 
                  FROM sewa_detail sd 
                  JOIN kostum k ON sd.id_kostum = k.id_kostum 
                  JOIN sewa s ON sd.id_sewa = s.id_sewa 
                  WHERE s.created_at BETWEEN :start AND :end 
                  AND s.status IN ('terbayar', 'returned')
                  GROUP BY sd.id_kostum 
                  ORDER BY total DESC 
                  LIMIT 3";

$stmt_pop = $db->prepare($query_popular);
$stmt_pop->execute([':start' => $start_with_time, ':end' => $end_with_time]);
$popular_items = $stmt_pop->fetchAll();
?>

<div class="admin-header">
    <h1>Laporan Keuangan & Penyewaan</h1>
    <div class="no-print" style="display: flex; gap: 1rem;">
        <button onclick="window.print()" class="btn btn-primary">🖨️ Cetak Laporan</button>
        <a href="<?php echo $BASE_PATH; ?>/auth/logout.php" class="btn-logout no-print">Logout</a>
    </div>
</div>

<div class="filter-box no-print">
    <form method="GET">
        <div style="display: grid; grid-template-columns: 1fr 1fr; gap: 1rem; margin-bottom: 1rem;">
            <div class="form-group">
                <label>Dari Tanggal</label>
                <input type="date" name="start_date" value="<?php echo $start_date; ?>">
            </div>
            <div class="form-group">
                <label>Sampai Tanggal</label>
                <input type="date" name="end_date" value="<?php echo $end_date; ?>">
            </div>
        </div>
        <button type="submit" class="btn btn-primary">Tampilkan Data</button>
        <a href="laporan.php" class="btn btn-secondary">Reset</a>
    </form>
</div>

<div class="report-stats">
    <div class="stat-box">
        <h3>Total Transaksi</h3>
        <div class="number"><?php echo $total_transactions; ?></div>
    </div>
    <div class="stat-box">
        <h3>Unit Tersewa</h3>
        <div class="number"><?php echo $total_units_rented; ?></div>
    </div>
    <div class="stat-box">
        <h3>Total Denda</h3>
        <div class="number" style="color: #e63946;">Rp <?php echo number_format($total_denda, 0, ',', '.'); ?></div>
    </div>
    <div class="stat-box">
        <h3>Total Pendapatan</h3>
        <div class="number" style="color: #2b9348;">Rp <?php echo number_format($total_revenue, 0, ',', '.'); ?></div>
    </div>
</div>

<div class="table-responsive">
    <div style="margin-bottom: 1.5rem; border-bottom: 1px solid #eee; padding-bottom: 1rem;">
        <strong>Periode Laporan:</strong> 
        <?php echo date('d M Y', strtotime($start_date)); ?> - <?php echo date('d M Y', strtotime($end_date)); ?>
    </div>

    <table class="data-table">
        <thead>
            <tr>
                <th>ID</th>
                <th>Tanggal</th>
                <th>Pelanggan</th>
                <th>Unit</th>
                <th>Harga Sewa</th>
                <th>Denda</th>
                <th>Total Bayar</th>
                <th>Status</th>
                <th class="no-print">Aksi</th>
            </tr>
        </thead>

        <tbody>
            <?php foreach ($rentals as $rental): 
                $grand_total = $rental['total_harga'] + $rental['denda'];
            ?>
                <tr>
                    <td>#<?php echo $rental['id_sewa']; ?></td>
                    <td><?php echo date('d/m/y H:i', strtotime($rental['created_at'])); ?></td>
                    <td><strong><?php echo htmlspecialchars($rental['nama_user']); ?></strong></td>
                    <td style="text-align: center;"><?php echo $rental['total_item']; ?></td>
                    <td>Rp <?php echo number_format($rental['total_harga'], 0, ',', '.'); ?></td>
                    <td style="color: #e63946;">Rp <?php echo number_format($rental['denda'], 0, ',', '.'); ?></td>
                    <td><strong>Rp <?php echo number_format($grand_total, 0, ',', '.'); ?></strong></td>
                    <td>
                        <span class="status-badge status-<?php echo $rental['status']; ?>">
                            <?php echo strtoupper($rental['status']); ?>
                        </span>
                    </td>
                    <td class="no-print">
                        <a href="detail_sewa.php?id=<?php echo $rental['id_sewa']; ?>" 
                           class="btn btn-primary btn-detail"
                           style="padding: 5px 10px; font-size: 11px; text-decoration:none;">
                            Detail
                        </a>
                    </td>
                </tr>
            <?php endforeach; ?>

            <?php if(empty($rentals)): ?>
                <tr>
                    <td colspan="9" style="text-align:center; padding: 2rem;">
                        Tidak ada transaksi pada periode ini.
                    </td>
                </tr>
            <?php endif; ?>
        </tbody>

        <?php if(!empty($rentals)): ?>
        <tfoot>
            <tr style="background: #f8f9fa; font-weight: bold; border-top: 2px solid #dee2e6;">
                <td colspan="6" style="text-align: right; padding: 1rem;">TOTAL PENDAPATAN (LUNAS):</td>
                <td colspan="3" style="color: #2b9348; padding: 1rem; font-size: 1.1rem;">
                    Rp <?php echo number_format($total_revenue, 0, ',', '.'); ?>
                </td>
            </tr>
        </tfoot>
        <?php endif; ?>
    </table>
</div>

<?php require_once __DIR__ . '/views/default/layout_bottom.php'; ?>
