<?php
require_once '../config/database.php';
require_once '../lib/auth.php';
must_user();

$database = new Database();
$db = $database->getConnection();
$user_id = $_SESSION['user_id'];

// Ambil riwayat penyewaan user (Master Data)
$query = "SELECT s.*, p.bukti_bayar, p.status_bayar, p.tanggal_bayar
          FROM sewa s
          LEFT JOIN pembayaran p ON s.id_sewa = p.id_sewa
          WHERE s.id_user = :uid
          ORDER BY s.created_at DESC";

$stmt = $db->prepare($query);
$stmt->execute([':uid' => $user_id]);
$rentals = $stmt->fetchAll();

function labelStatus($status) {
    if ($status === 'pending') return 'Pending';
    if ($status === 'terbayar') return 'Terbayar';
    if ($status === 'siap_diambil') return 'Siap Diambil';
    if ($status === 'sedang_disewa') return 'Sedang Disewa';
    if ($status === 'returned') return 'Returned';
    if ($status === 'cancelled') return 'Cancelled';
    return $status;
}
?>

<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Riwayat Sewa - Sewa Kostum</title>
    <link rel="stylesheet" href="../assets/css/style.css">
    <style>
        .riwayat-container { padding: 2rem 0; color: white; }

        .card-riwayat { 
            background: white; 
            border-radius: 12px; 
            padding: 1.5rem; 
            margin-bottom: 1.5rem; 
            color: #333; 
            box-shadow: 0 4px 6px rgba(0,0,0,0.1);
            border-left: 5px solid #6366f1;
        }

        .header-riwayat { 
            display: flex; 
            justify-content: space-between; 
            align-items: center; 
            border-bottom: 1px solid #eee; 
            padding-bottom: 1rem; 
            margin-bottom: 1rem; 
        }

        .status-badge { 
            padding: 5px 12px; 
            border-radius: 20px; 
            font-size: 0.8rem; 
            font-weight: bold; 
            text-transform: uppercase;
            display: inline-block;
        }

        /* ENUM BARU */
        .status-pending { background: #fef3c7; color: #92400e; }
        .status-terbayar { background: #d1fae5; color: #065f46; }
        .status-siap_diambil { background: #e0f2fe; color: #075985; }
        .status-sedang_disewa { background: #fef9c3; color: #854d0e; }
        .status-returned { background: #e0e7ff; color: #3730a3; }
        .status-cancelled { background: #fee2e2; color: #991b1b; }

        .item-list { font-size: 0.9rem; color: #666; margin-bottom: 1rem; }

        .total-section { 
            display: flex; 
            justify-content: space-between; 
            align-items: flex-end; 
            background: #f8fafc; 
            padding: 1rem; 
            border-radius: 8px; 
        }

        .denda-text { 
            color: #ef4444; 
            font-weight: bold; 
            font-size: 0.85rem; 
        }

        .payment-status {
            font-size: 0.8rem;
            font-weight: bold;
            margin-top: 5px;
        }

        .payment-confirmed { color: green; }
        .payment-pending { color: orange; }
        .payment-rejected { color: red; }
    </style>
</head>
<body>
    <?php include '../includes/header_user.php'; ?>

    <div class="container riwayat-container">
        <h1>📜 Riwayat Penyewaan</h1>
        <p style="margin-bottom: 2rem;">Pantau status penyewaan dan pembayaran Anda di sini.</p>

        <?php if (count($rentals) > 0): ?>
            <?php foreach ($rentals as $r): 

                // Ambil rincian item untuk setiap invoice
                $query_item = "SELECT sd.*, k.nama_kostum 
                               FROM sewa_detail sd 
                               JOIN kostum k ON sd.id_kostum = k.id_kostum 
                               WHERE sd.id_sewa = :id_sewa";
                $stmt_item = $db->prepare($query_item);
                $stmt_item->execute([':id_sewa' => $r['id_sewa']]);
                $items = $stmt_item->fetchAll();

                $grand_total = $r['total_harga'] + $r['denda'];
            ?>
                <div class="card-riwayat">
                    <div class="header-riwayat">
                        <div>
                            <span style="color: #666; font-size: 0.8rem;">No. Invoice</span>
                            <h3 style="margin: 0;">#<?php echo $r['id_sewa']; ?></h3>
                        </div>

                        <div style="text-align: right;">
                            <span class="status-badge status-<?php echo $r['status']; ?>">
                                <?php echo labelStatus($r['status']); ?>
                            </span>

                            <p style="font-size: 0.75rem; color: #999; margin-top: 5px;">
                                Dipesan pada: <?php echo date('d M Y H:i', strtotime($r['created_at'])); ?>
                            </p>

                            <?php if (!empty($r['status_bayar'])): ?>
                                <div class="payment-status 
                                    <?php 
                                        if($r['status_bayar'] == 'confirmed') echo 'payment-confirmed';
                                        elseif($r['status_bayar'] == 'pending') echo 'payment-pending';
                                        elseif($r['status_bayar'] == 'rejected') echo 'payment-rejected';
                                    ?>
                                ">
                                    (<?php echo strtoupper($r['status_bayar']); ?>)
                                </div>
                            <?php endif; ?>
                        </div>
                    </div>

                    <div class="item-list">
                        <strong>Daftar Kostum:</strong>
                        <ul style="margin-top: 5px; padding-left: 20px;">
                            <?php foreach ($items as $it): ?>
                                <li><?php echo htmlspecialchars($it['nama_kostum']); ?> (<?php echo $it['qty']; ?> Unit)</li>
                            <?php endforeach; ?>
                        </ul>
                    </div>

                    <div style="font-size: 0.9rem; margin-bottom: 1rem;">
                        📅 <strong>Periode:</strong>
                        <?php echo date('d/m/Y', strtotime($r['tanggal_sewa'])); ?>
                        s/d
                        <?php echo date('d/m/Y', strtotime($r['tanggal_kembali'])); ?>
                    </div>

                    <div class="total-section">
                        <div>
                            <?php if ($r['status'] === 'pending' && empty($r['bukti_bayar'])): ?>
                                <a href="upload_bukti.php?id_sewa=<?php echo $r['id_sewa']; ?>" 
                                   class="btn btn-primary" 
                                   style="padding: 8px 15px; font-size: 0.85rem;">
                                    💳 Bayar Sekarang
                                </a>

                            <?php elseif ($r['status'] === 'pending' && !empty($r['bukti_bayar'])): ?>
                                <span style="color: #f59e0b; font-size: 0.85rem; font-weight: bold;">
                                    ⏳ Menunggu Verifikasi Admin
                                </span>

                            <?php elseif ($r['status'] === 'siap_diambil'): ?>
                                <span style="color: #0284c7; font-size: 0.85rem; font-weight: bold;">
                                    📦 Kostum Siap Diambil
                                </span>

                            <?php elseif ($r['status'] === 'sedang_disewa'): ?>
                                <span style="color: #ca8a04; font-size: 0.85rem; font-weight: bold;">
                                    🎭 Sedang Disewa
                                </span>

                            <?php elseif ($r['status'] === 'returned'): ?>
                                <span style="color: #4f46e5; font-size: 0.85rem; font-weight: bold;">
                                    ✅ Sudah Dikembalikan
                                </span>

                            <?php elseif ($r['status'] === 'cancelled'): ?>
                                <span style="color: #dc2626; font-size: 0.85rem; font-weight: bold;">
                                    ❌ Pesanan Dibatalkan
                                </span>
                            <?php endif; ?>

                            <a href="detail_riwayat.php?id=<?php echo $r['id_sewa']; ?>" 
                               style="margin-left: 10px; font-size: 0.85rem; color: #6366f1; text-decoration: none;">
                               Lihat Detail →
                            </a>
                        </div>

                        <div style="text-align: right;">
                            <?php if ($r['denda'] > 0): ?>
                                <div class="denda-text">
                                    Denda: Rp <?php echo number_format($r['denda'], 0, ',', '.'); ?>
                                </div>
                            <?php endif; ?>

                            <span style="font-size: 0.8rem; color: #666;">Total Bayar:</span>
                            <h3 style="margin: 0; color: #1f2937;">
                                Rp <?php echo number_format($grand_total, 0, ',', '.'); ?>
                            </h3>
                        </div>
                    </div>
                </div>
            <?php endforeach; ?>
        <?php else: ?>
            <div style="background: white; border-radius: 12px; padding: 4rem; text-align: center; color: #333;">
                <h2 style="margin-bottom: 1rem;">Belum Ada Riwayat</h2>
                <p>Anda belum pernah melakukan penyewaan kostum.</p>
                <a href="katalog.php" class="btn btn-primary" style="margin-top: 1.5rem;">Sewa Sekarang</a>
            </div>
        <?php endif; ?>
    </div>
</body>
</html>
