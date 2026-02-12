<?php
// layout_top.php

ob_start(); // WAJIB: supaya header() masih bisa dipakai walaupun layout sudah include HTML

require_once __DIR__ . '/../../../config/database.php';
require_once __DIR__ . '/../../../lib/auth.php';
must_admin();

$BASE_PATH = $_ENV['BASE_PATH'] ?? '/sewa/sewa_kostum';

$database = new Database();
$db = $database->getConnection();

// Notif verifikasi pending (dipakai di sidebar)
$pending_ktp_query = $db->query("SELECT COUNT(*) as total FROM users WHERE status_verifikasi = 'pending'");
$pending_ktp = $pending_ktp_query->fetch()['total'] ?? 0;

// aktif menu sidebar otomatis
$current_page = basename($_SERVER['PHP_SELF']);
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?php echo $page_title ?? "Admin Panel"; ?></title>
    <link rel="stylesheet" href="<?php echo $BASE_PATH; ?>/assets/css/style.css">

    <style>
        * { margin: 0; padding: 0; box-sizing: border-box; }

        .admin-container {
            display: flex;
            align-items: flex-start;
            background: #f9fafb;
            min-height: 100vh;
        }

        .sidebar {
            width: 250px;
            background: #1f2937;
            color: white;
            padding: 1.5rem 0;
            position: sticky;
            top: 0;
            height: 100vh;
            overflow-y: auto;
            flex-shrink: 0;
        }

        .sidebar h2 {
            padding: 0 1.5rem;
            margin-bottom: 2rem;
            font-size: 1.3rem;
        }

        .sidebar-menu {
            list-style: none;
        }

        .sidebar-menu li {
            padding: 0.8rem 1.5rem;
            border-left: 4px solid transparent;
        }

        .sidebar-menu li:hover,
        .sidebar-menu li.active {
            background: #374151;
            border-left-color: #6366f1;
        }

        .sidebar-menu a {
            color: white;
            text-decoration: none;
            display: flex;
            align-items: center;
            justify-content: space-between;
            font-weight: 500;
        }

        .main-content {
            flex: 1;
            padding: 2rem;
            width: 100%;
        }

        .admin-header {
            display: flex;
            justify-content: space-between;
            align-items: center;
            margin-bottom: 2rem;
            padding-bottom: 1rem;
            border-bottom: 1px solid #e5e7eb;
        }

        .admin-header h1 {
            color: #1f2937;
        }

        .btn-logout {
            background: #ef4444;
            color: white;
            padding: 0.5rem 1rem;
            border: none;
            border-radius: 5px;
            cursor: pointer;
            text-decoration: none;
            display: inline-block;
        }

        .badge-pending {
            background: #ef4444;
            color: white;
            padding: 2px 8px;
            border-radius: 10px;
            font-size: 0.75rem;
            font-weight: bold;
        }
    </style>

    <?php
    // tambahan css khusus halaman (opsional)
    if (isset($extra_css)) {
        echo $extra_css;
    }
    ?>
</head>
<body>
<div class="admin-container">

    <?php require_once __DIR__ . '/sidebar.php'; ?>

    <div class="main-content">
