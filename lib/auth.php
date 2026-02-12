<?php
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

function is_logged_in() {
    return isset($_SESSION['user_id']) && !empty($_SESSION['user_id']);
}

function is_admin() {
    return isset($_SESSION['role']) && $_SESSION['role'] === 'admin';
}

function is_user() {
    return isset($_SESSION['role']) && $_SESSION['role'] === 'user';
}

function must_login() {
    $BASE_PATH = $_ENV['BASE_PATH'] ?? '/sewa/sewa_kostum';

    if (!is_logged_in()) {
        header("Location: {$BASE_PATH}/auth/login.php");
        exit;
    }
}

function must_admin() {
    $BASE_PATH = $_ENV['BASE_PATH'] ?? '/sewa/sewa_kostum';

    must_login();
    if (!is_admin()) {
        header("Location: {$BASE_PATH}/user/katalog.php");
        exit;
    }
}

function must_user() {
    $BASE_PATH = $_ENV['BASE_PATH'] ?? '/sewa/sewa_kostum';

    must_login();
    if (!is_user()) {
        header("Location: {$BASE_PATH}/admin/dashboard.php");
        exit;
    }
}

function set_user_session($user) {
    // sesuai DB: users.id_user
    $_SESSION['user_id'] = $user['id_user'];

    $_SESSION['nama'] = $user['nama'];
    $_SESSION['email'] = $user['email'];
    $_SESSION['role'] = $user['role'];

    $_SESSION['alamat'] = $user['alamat'] ?? '';
    $_SESSION['no_hp'] = $user['no_hp'] ?? '';

    $_SESSION['status_verifikasi'] = $user['status_verifikasi'] ?? 'belum';
}

function destroy_session() {
    session_unset();
    session_destroy();
}
?>
