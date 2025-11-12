<?php
require_once 'config.php';
checkRole('admin');

$id = isset($_GET['id']) ? (int)$_GET['id'] : 0;

if ($id > 0) {
    $db = getDB();
    
    // Primero obtener el user_id asociado
    $stmt = $db->prepare("SELECT user_id FROM psychologists WHERE psychologist_id = ?");
    $stmt->bind_param("i", $id);
    $stmt->execute();
    $result = $stmt->get_result();
    $psy = $result->fetch_assoc();
    
    if ($psy) {
        $user_id = $psy['user_id'];
        
        // Eliminar psicólogo
        $stmt = $db->prepare("DELETE FROM psychologists WHERE psychologist_id = ?");
        $stmt->bind_param("i", $id);
        $stmt->execute();
        
        // Eliminar usuario asociado
        $stmt = $db->prepare("DELETE FROM users WHERE user_id = ?");
        $stmt->bind_param("i", $user_id);
        $stmt->execute();
    }
    
    $stmt->close();
    $db->close();
}

header("Location: admin.php");
exit();
?>