<?php
require_once 'config.php';

// Verificar que el usuario esté logueado
if (!isset($_SESSION['user_id'])) {
    echo json_encode([
        'success' => false,
        'message' => 'No autorizado'
    ]);
    exit;
}

// Conectar a la base de datos
$conn = new mysqli(DB_HOST, DB_USER, DB_PASS, DB_NAME);

// Verificar conexión
if ($conn->connect_error) {
    echo json_encode([
        'success' => false,
        'message' => 'Error de conexión a la base de datos'
    ]);
    exit;
}

header('Content-Type: application/json');

if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['dni'])) {
    $dni = trim($_POST['dni']);
    
    $stmt = $conn->prepare("SELECT 
                            student_id,
                            dni,
                            first_name,
                            last_name,
                            birth_date,
                            gender,
                            grade,
                            section,
                            phone
                        FROM students 
                        WHERE dni = ?");
    
    if (!$stmt) {
        echo json_encode([
            'success' => false,
            'message' => 'Error en la consulta: ' . $conn->error
        ]);
        exit;
    }
    
    $stmt->bind_param("s", $dni);
    $stmt->execute();
    $result = $stmt->get_result();
    
    if ($result->num_rows > 0) {
        $estudiante = $result->fetch_assoc();
        echo json_encode([
            'success' => true,
            'estudiante' => $estudiante
        ]);
    } else {
        echo json_encode([
            'success' => false,
            'message' => 'Estudiante no encontrado'
        ]);
    }
    
    $stmt->close();
} else {
    echo json_encode([
        'success' => false,
        'message' => 'Petición inválida'
    ]);
}

$conn->close();
?>