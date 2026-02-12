<?php
require_once '../config/database.php';
require_once '../lib/auth.php';

// BASE_PATH dari .env (kalau tidak ada, fallback default)
$BASE_PATH = $_ENV['BASE_PATH'] ?? '/sewa/sewa_kostum';

// Jika sudah login, redirect sesuai role
if (is_logged_in()) {
    if (is_admin()) {
        header("Location: {$BASE_PATH}/admin/dashboard.php");
    } else {
        header("Location: {$BASE_PATH}/user/katalog.php");
    }
    exit;
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $database = new Database();
    $db = $database->getConnection();

    $email = $_POST['email'];
    $password = $_POST['password'];

    // Mengambil semua data user termasuk status_verifikasi
    $query = "SELECT * FROM users WHERE email = :email LIMIT 1";
    $stmt = $db->prepare($query);
    $stmt->bindParam(':email', $email);
    $stmt->execute();

    if ($stmt->rowCount() > 0) {
        $user = $stmt->fetch();

        if (password_verify($password, $user['password'])) {
            // Simpan session user
            set_user_session($user);

            if ($user['role'] === 'admin') {
                header("Location: {$BASE_PATH}/admin/dashboard.php");
            } else {
                header("Location: {$BASE_PATH}/user/katalog.php");
            }
            exit;
        } else {
            $error = "Email atau password salah!";
        }
    } else {
        $error = "Email atau password salah!";
    }
}
?>

<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Login - Sewa Kostum</title>
    <link rel="stylesheet" href="../assets/css/style.css">
</head>
<body>
    <div class="auth-container">
        <div class="auth-box">
            <h2>Login</h2>
            <p class="subtitle">Masuk ke akun Anda</p>

            <?php if (isset($_GET['registered'])): ?>
                <div class="alert alert-success">
                    Registrasi berhasil! Silakan login.
                </div>
            <?php endif; ?>

            <?php if (isset($error)): ?>
                <div class="alert alert-error"><?php echo $error; ?></div>
            <?php endif; ?>

            <form method="POST" action="">
                <div class="form-group">
                    <label>Email</label>
                    <input type="email" name="email" required autofocus>
                </div>

                <div class="form-group">
                    <label>Password</label>
                    <input type="password" name="password" required>
                </div>

                <button type="submit" class="btn btn-primary btn-block">Login</button>
            </form>

            <p class="auth-link">
                Belum punya akun? <a href="register.php">Daftar disini</a>
            </p>
        </div>
    </div>
</body>
</html>
