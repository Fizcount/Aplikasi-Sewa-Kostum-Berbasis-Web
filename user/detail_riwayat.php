<?php
require_once '../config/database.php';
require_once '../lib/auth.php';
must_user();

$database = new Database();
$db = $database->getConnection();

// Ambil ID Sewa dari URL
$id_sewa = $_GET['id'] ?? null;
$user_id = $_SESSION['user_id'];

if (!$id_sewa) {
    header("Location: riwayat.php");
    exit;
}

// Function label status enum
function labelStatus($status) {
    if ($status === 'pending') return 'Pending';
    if ($status === 'terbayar') return 'Terbayar';
    if ($status === 'siap_diambil') return 'Siap Diambil';
    if ($status === 'sedang_disewa') return 'Sedang Disewa';
    if ($status === 'returned') return 'Returned';
    if ($status === 'cancelled') return 'Cancelled';
    return $status;
}

// 1. Query Data Master (Informasi Transaksi milik user ini)
$query_master = "SELECT s.*, p.bukti_bayar, p.status_bayar, p.tanggal_bayar
                 FROM sewa s 
                 LEFT JOIN pembayaran p ON s.id_sewa = p.id_sewa 
                 WHERE s.id_sewa = :id AND s.id_user = :user_id";
$stmt_master = $db->prepare($query_master);
$stmt_master->execute([':id' => $id_sewa, ':user_id' => $user_id]);
$master = $stmt_master->fetch();

if (!$master) {
    header("Location: riwayat.php");
    exit;
}

// 2. Query Data Detail (Daftar kostum yang ada di dalam sewa tersebut)
$query_detail = "SELECT sd.*, k.nama_kostum, k.foto 
                 FROM sewa_detail sd 
                 JOIN kostum k ON sd.id_kostum = k.id_kostum 
                 WHERE sd.id_sewa = :id";
$stmt_detail = $db->prepare($query_detail);
$stmt_detail->execute([':id' => $id_sewa]);
$items = $stmt_detail->fetchAll();

$grand_total = $master['total_harga'] + $master['denda'];
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Rincian Pesanan #<?php echo $id_sewa; ?></title>
    <link rel="stylesheet" href="../assets/css/style.css">
    <style>
        .detail-box { 
            background: white; 
            border-radius: 10px; 
            padding: 2rem; 
            box-shadow: 0 4px 6px rgba(0,0,0,0.1); 
            margin-bottom: 2rem; 
        }

        .info-row { 
            display: flex; 
            justify-content: space-between; 
            padding: 0.8rem 0; 
            border-bottom: 1px solid #eee; 
        }

        .info-row:last-child { border-bottom: none; }

        .item-list { margin-top: 2rem; }

        .item-card { 
            display: flex; 
            align-items: center; 
            gap: 1rem; 
            padding: 1rem; 
            border: 1px solid #eee; 
            border-radius: 8px; 
            margin-bottom: 1rem; 
        }

        .item-card img { 
            width: 70px; 
            height: 70px; 
            object-fit: cover; 
            border-radius: 5px; 
        }

        .item-info { flex: 1; }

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

        .payment-confirmed { color: #28a745; font-weight: bold; }
        .payment-pending { color: #f59e0b; font-weight: bold; }
        .payment-rejected { color: #dc2626; font-weight: bold; }
        .payment-none { color: #6b7280; font-weight: bold; }

        .denda-text {
            color: #ef4444;
            font-weight: bold;
        }
    </style>
</head>
<body>
    <?php include '../includes/header_user.php'; ?>

    <div class="container" style="padding: 2rem 0;">
        <div style="display: flex; justify-content: space-between; align-items: center; margin-bottom: 2rem;">
            <h1 style="color: white; margin: 0;">Rincian Pesanan #<?php echo $id_sewa; ?></h1>
            <a href="riwayat.php" class="btn btn-secondary">Kembali</a>
        </div>

        <div class="detail-box">
            <h3>Informasi Penyewaan</h3>

            <div class="info-row">
                <span>Tanggal Sewa:</span>
                <strong><?php echo date('d F Y', strtotime($master['tanggal_sewa'])); ?></strong>
            </div>

            <div class="info-row">
                <span>Tanggal Kembali:</span>
                <strong><?php echo date('d F Y', strtotime($master['tanggal_kembali'])); ?></strong>
            </div>

            <div class="info-row">
                <span>Status Pesanan:</span>
                <span class="status-badge status-<?php echo $master['status']; ?>">
                    <?php echo strtoupper(labelStatus($master['status'])); ?>
                </span>
            </div>

            <div class="info-row">
                <span>Status Pembayaran:</span>
                <?php if ($master['status_bayar'] === 'confirmed'): ?>
                    <span class="payment-confirmed">(CONFIRMED)</span>
                <?php elseif ($master['status_bayar'] === 'pending'): ?>
                    <span class="payment-pending">(PENDING)</span>
                <?php elseif ($master['status_bayar'] === 'rejected'): ?>
                    <span class="payment-rejected">(REJECTED)</span>
                <?php else: ?>
                    <span class="payment-none">(BELUM BAYAR)</span>
                <?php endif; ?>
            </div>

            <?php if (!empty($master['tanggal_bayar'])): ?>
            <div class="info-row">
                <span>Tanggal Bayar:</span>
                <strong><?php echo date('d F Y H:i', strtotime($master['tanggal_bayar'])); ?></strong>
            </div>
            <?php endif; ?>

            <?php if (!empty($master['denda']) && $master['denda'] > 0): ?>
            <div class="info-row">
                <span>Denda:</span>
                <span class="denda-text">Rp <?php echo number_format($master['denda'], 0, ',', '.'); ?></span>
            </div>
            <?php endif; ?>

            <?php if (!empty($master['keterangan_denda'])): ?>
            <div class="info-row">
                <span>Keterangan Denda:</span>
                <strong><?php echo htmlspecialchars($master['keterangan_denda']); ?></strong>
            </div>
            <?php endif; ?>
        </div>

        <div class="detail-box">
            <h3>Daftar Kostum</h3>

            <div class="item-list">
                <?php foreach ($items as $item): ?>
                    <div class="item-card">
                        <img src="../assets/img/uploads/<?php echo $item['foto'] ?: 'default.jpg'; ?>" alt="Kostum">

                        <div class="item-info">
                            <h4 style="margin: 0;"><?php echo htmlspecialchars($item['nama_kostum']); ?></h4>
                            <p style="margin: 5px 0; color: #666; font-size: 0.9rem;">
                                Rp <?php echo number_format($item['harga_satuan'], 0, ',', '.'); ?> x <?php echo $item['qty']; ?> unit
                            </p>
                        </div>

                        <div style="text-align: right;">
                            <strong>Rp <?php echo number_format($item['subtotal'], 0, ',', '.'); ?></strong>
                        </div>
                    </div>
                <?php endforeach; ?>
            </div>

            <div style="margin-top: 2rem; padding-top: 1rem; border-top: 2px solid #6366f1; display: flex; justify-content: space-between; align-items: center;">
                <div>
                    <span style="font-size: 1.1rem;">Total Bayar:</span>
                    <?php if (!empty($master['denda']) && $master['denda'] > 0): ?>
                        <div style="font-size: 0.85rem; color: #ef4444; font-weight: bold;">
                            (Termasuk denda)
                        </div>
                    <?php endif; ?>
                </div>

                <h2 style="color: #6366f1; margin: 0;">
                    Rp <?php echo number_format($grand_total, 0, ',', '.'); ?>
                </h2>
            </div>
        </div>

        <?php if (empty($master['bukti_bayar']) && $master['status'] === 'pending'): ?>
            <a href="upload_bukti.php?id_sewa=<?php echo $id_sewa; ?>" class="btn btn-primary btn-block" style="padding: 1rem;">
                💳 Bayar Sekarang
            </a>
        <?php endif; ?>

    </div>
</body>
</html>
