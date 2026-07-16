<?php
include 'db.php';
$id = $_GET['id'] ?? null;

if ($id) {
    $stmt = $db->prepare("DELETE FROM cargos WHERE id = ?");
    $stmt->execute([$id]);
}
header("Location: liste.php");
exit;
?>
