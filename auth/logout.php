<?php
require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../lib/auth.php';

$BASE_PATH = $_ENV['BASE_PATH'] ?? '/sewa/sewa_kostum';

destroy_session();

header("Location: {$BASE_PATH}/index.php");
exit;
?>
