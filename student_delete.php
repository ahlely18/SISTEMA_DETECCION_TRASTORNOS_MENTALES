<?php
require_once 'config.php';
checkRole('admin');

$id = isset($_GET['id']) ? (int)$_GET['id'] : 0;

if ($id > 0) {
    $db = getDB();
    
    // Eliminar estudiante
    $stmt = $db->prepare("DELETE FROM students WHERE student_id = ?");
    $stmt->bind_param("i", $id);
    $stmt->execute();
    
    $stmt->close();
    $db->close();
}

header("Location: admin.php");
exit();
?>