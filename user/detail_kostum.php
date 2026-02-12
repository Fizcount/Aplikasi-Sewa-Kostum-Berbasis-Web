<?php
require_once '../config/database.php';
require_once '../lib/auth.php';
must_user();

$database = new Database();
$db = $database->getConnection();

$id = isset($_GET['id']) ? $_GET['id'] : die('ERROR: missing ID.');

$query = "SELECT k.*, kat.nama_kategori 
          FROM kostum k
          LEFT JOIN kategori kat ON k.id_kategori = kat.id_kategori
          WHERE k.id_kostum = :id AND k.status = 'active'";

$stmt = $db->prepare($query);
$stmt->bindParam(':id', $id);
$stmt->execute();

if ($stmt->rowCount() == 0) {
    header('Location: katalog.php');
    exit;
}

$costume = $stmt->fetch();
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?php echo $costume['nama_kostum']; ?> - Sewa Kostum</title>
    <link rel="stylesheet" href="../assets/css/style.css">
</head>
<body>
    <?php include '../includes/header_user.php'; ?>

    <div class="container" style="padding: 2rem 0;">
        <a href="katalog.php" class="btn btn-secondary" style="display: inline-block; margin-bottom: 1rem;">
            ← Kembali ke Katalog
        </a>

        <div style="background: white; border-radius: 10px; padding: 2rem; box-shadow: 0 4px 6px rgba(0,0,0,0.1);">
            <div style="display: grid; grid-template-columns: 1fr 1fr; gap: 2rem;">
                <!-- Image -->
                <div>
                    <img src="../assets/img/uploads/<?php echo $costume['foto'] ?: 'default.jpg'; ?>" 
                         alt="<?php echo $costume['nama_kostum']; ?>"
                         style="width: 100%; border-radius: 10px; height: 400px; object-fit: cover;"
                         onerror="this.src='../assets/img/default.jpg'">
                </div>

                <!-- Info -->
                <div>
                    <h1 style="color: var(--dark); margin-bottom: 1rem;"><?php echo $costume['nama_kostum']; ?></h1>
                    
                    <p><strong>Kategori:</strong> <?php echo $costume['nama_kategori']; ?></p>
                    <p><strong>Ukuran:</strong> <?php echo $costume['ukuran']; ?></p>
                    <p><strong>Harga Sewa:</strong> <span style="font-size: 1.5rem; color: var(--primary); font-weight: bold;">
                        Rp <?php echo number_format($costume['harga_sewa'], 0, ',', '.'); ?>/hari
                    </span></p>
                    <p><strong>Stok Tersedia:</strong> 
                        <span style="color: <?php echo $costume['stok'] > 0 ? 'var(--success)' : 'var(--danger)'; ?>; font-weight: bold;">
                            <?php echo $costume['stok']; ?> <?php echo $costume['stok'] > 0 ? '✓' : '✗'; ?>
                        </span>
                    </p>
                    
                    <hr style="margin: 1.5rem 0; border: none; border-top: 1px solid var(--border);">
                    
                    <h3>Deskripsi</h3>
                    <p style="line-height: 1.8;"><?php echo nl2br(htmlspecialchars($costume['deskripsi'])); ?></p>
                    
                    <?php if ($costume['stok'] > 0): ?>
                        <a href="booking.php?id=<?php echo $costume['id_kostum']; ?>" class="btn btn-primary" style="margin-top: 1.5rem; padding: 1rem; font-size: 1.1rem;">
                            Sewa Sekarang →
                        </a>
                    <?php else: ?>
                        <button class="btn btn-secondary" disabled style="margin-top: 1.5rem;">
                            Stok Habis
                        </button>
                    <?php endif; ?>
                </div>
            </div>
        </div>
    </div>
</body>
</html>