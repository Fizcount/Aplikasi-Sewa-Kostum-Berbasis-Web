<?php
session_start();

// Cek apakah user sudah login
function is_logged_in() {
    return isset($_SESSION['user_id']);
}

// Cek role user
function is_admin() {
    return isset($_SESSION['role']) && $_SESSION['role'] === 'admin';
}

function is_user() {
    return isset($_SESSION['role']) && $_SESSION['role'] === 'user';
}

// Redirect jika belum login
function must_login() {
    if (!is_logged_in()) {
        header('Location: auth/login.php');
        exit;
    }
}

// Redirect jika bukan admin
function must_admin() {
    must_login();
    if (!is_admin()) {
        header('Location: user/katalog.php');
        exit;
    }
}

// Redirect jika bukan user
function must_user() {
    must_login();
    if (!is_user()) {
        header('Location: admin/dashboard.php');
        exit;
    }
}

// Set session user
function set_user_session($user) {
    $_SESSION['user_id'] = $user['id_user'];
    $_SESSION['nama'] = $user['nama'];
    $_SESSION['email'] = $user['email'];
    $_SESSION['role'] = $user['role'];
    $_SESSION['alamat'] = $user['alamat'] ?? '';
    $_SESSION['no_hp'] = $user['no_hp'] ?? '';
}

// Destroy session
function destroy_session() {
    session_destroy();
}
?>