<?php
require_once '../config/database.php';
require_once '../lib/auth.php';
must_admin();

$database = new Database();
$db = $database->getConnection();

if (isset($_GET['id'])) {
    $id = $_GET['id'];
    
    // Soft delete - set status to inactive
    $query = "UPDATE kostum SET status = 'inactive' WHERE id_kostum = :id";
    $stmt = $db->prepare($query);
    $stmt->bindParam(':id', $id);
    
    if ($stmt->execute()) {
        header('Location: kostum.php?delete=success');
    } else {
        header('Location: kostum.php?delete=failed');
    }
} else {
    header('Location: kostum.php');
}
?>