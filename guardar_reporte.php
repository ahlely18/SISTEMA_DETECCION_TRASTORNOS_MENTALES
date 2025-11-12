<?php
// Evitar cualquier salida antes del JSON
ob_start();

error_reporting(E_ALL);
ini_set('display_errors', 0); // No mostrar errores en pantalla

session_start();

// Función para enviar respuesta JSON limpia
function send_json_response($data) {
    ob_clean(); // Limpiar buffer
    header('Content-Type: application/json');
    echo json_encode($data, JSON_UNESCAPED_UNICODE);
    exit;
}

// Verificar sesión y rol
if (!isset($_SESSION['user_id']) || $_SESSION['role'] !== 'psychologist') {
    send_json_response(['success' => false, 'message' => 'No autorizado']);
}

// Verificar que sea POST
if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    send_json_response(['success' => false, 'message' => 'Método no permitido']);
}

// Configuración de base de datos
require_once 'config.php';

// Obtener datos del POST
$student_id = $_POST['student_id'] ?? null;
$cuestionarios_json = $_POST['cuestionarios'] ?? '[]';
$observaciones = $_POST['observaciones'] ?? '';
$rendimiento = $_POST['rendimiento'] ?? null;
$asistencia = $_POST['asistencia'] ?? null;
$aislamiento = $_POST['aislamiento'] ?? null;

// Validaciones básicas
if (!$student_id) {
    send_json_response(['success' => false, 'message' => 'Falta student_id']);
}

if (empty($observaciones)) {
    send_json_response(['success' => false, 'message' => 'Faltan observaciones']);
}

if ($rendimiento === null || $asistencia === null || $aislamiento === null) {
    send_json_response(['success' => false, 'message' => 'Faltan factores contextuales (rendimiento, asistencia, aislamiento)']);
}

// Decodificar cuestionarios
$cuestionarios = json_decode($cuestionarios_json, true);
if (!is_array($cuestionarios) || empty($cuestionarios)) {
    send_json_response(['success' => false, 'message' => 'Debe seleccionar al menos un cuestionario']);
}

$psychologist_id = $_SESSION['user_id'];

// Conectar a la base de datos
$conn = new mysqli(DB_HOST, DB_USER, DB_PASS, DB_NAME);

if ($conn->connect_error) {
    send_json_response(['success' => false, 'message' => 'Error de conexión a la base de datos']);
}

$conn->begin_transaction();

try {
    // =================================================================
    // PASO 1: Preparar datos para el modelo ML
    // =================================================================
    
    $datos_ml = [
        'student_id' => $student_id,
        'rendimiento' => (float)$rendimiento,
        'asistencia' => (float)$asistencia,
        'aislamiento' => (int)$aislamiento
    ];
    
    // Mapeo de cuestionarios
    $mapeo_cuestionarios = [
        'PHQ-9' => 'PHQ9',
        'GAD-7' => 'GAD7',
        'BDI-II' => 'BDI_II',
        'BAI' => 'BAI',
        'EAT-26' => 'EAT26',
        'BULIT-R' => 'BULIT_R',
        'GHQ-28' => 'GHQ28'
    ];
    
    // Obtener nombres de cuestionarios de la BD
    $ids_cuestionarios = array_column($cuestionarios, 'id');
    
    if (empty($ids_cuestionarios)) {
        throw new Exception('No se pudieron extraer los IDs de cuestionarios');
    }
    
    $placeholders = implode(',', array_fill(0, count($ids_cuestionarios), '?'));
    $types = str_repeat('i', count($ids_cuestionarios));
    
    $stmt = $conn->prepare("SELECT questionnaire_id, title FROM questionnaires WHERE questionnaire_id IN ($placeholders)");
    
    if (!$stmt) {
        throw new Exception('Error al preparar consulta de cuestionarios: ' . $conn->error);
    }
    
    $stmt->bind_param($types, ...$ids_cuestionarios);
    $stmt->execute();
    $result = $stmt->get_result();
    
    $nombres_cuestionarios = [];
    while ($row = $result->fetch_assoc()) {
        $nombres_cuestionarios[$row['questionnaire_id']] = $row['title'];
    }
    $stmt->close();
    
    // Mapear puntajes
    foreach ($cuestionarios as $cuest) {
        $nombre = $nombres_cuestionarios[$cuest['id']] ?? null;
        if ($nombre && isset($mapeo_cuestionarios[$nombre])) {
            $clave_ml = $mapeo_cuestionarios[$nombre];
            $datos_ml[$clave_ml] = (float)$cuest['puntaje'];
        }
    }
    
    // =================================================================
    // PASO 2: Llamar al servicio ML
    // =================================================================
    
    $ml_service_url = 'http://127.0.0.1:5001/analizar';
    
    $ch = curl_init($ml_service_url);
    curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
    curl_setopt($ch, CURLOPT_POST, true);
    curl_setopt($ch, CURLOPT_POSTFIELDS, json_encode($datos_ml));
    curl_setopt($ch, CURLOPT_HTTPHEADER, [
        'Content-Type: application/json',
        'Content-Length: ' . strlen(json_encode($datos_ml))
    ]);
    curl_setopt($ch, CURLOPT_TIMEOUT, 10);
    curl_setopt($ch, CURLOPT_CONNECTTIMEOUT, 5);
    
    $ml_response = curl_exec($ch);
    $ml_http_code = curl_getinfo($ch, CURLINFO_HTTP_CODE);
    $curl_error = curl_error($ch);
    curl_close($ch);
    
    if ($ml_http_code !== 200) {
        throw new Exception('Error al comunicarse con el servicio ML (código ' . $ml_http_code . '): ' . $curl_error);
    }
    
    if (!$ml_response) {
        throw new Exception('El servicio ML no devolvió respuesta');
    }
    
    $ml_resultado = json_decode($ml_response, true);
    
    if (!$ml_resultado || !isset($ml_resultado['success']) || !$ml_resultado['success']) {
        throw new Exception('El análisis ML falló: ' . ($ml_resultado['error'] ?? 'Error desconocido'));
    }
    
    // =================================================================
    // PASO 3: Guardar en assessment_results
    // =================================================================
    
    $sql_result = "INSERT INTO assessment_results (
        student_id, 
        assessment_date,
        PHQ9_score, 
        GAD7_score, 
        BDI_II_score, 
        BAI_score, 
        EAT26_score, 
        BULIT_R_score, 
        GHQ28_score,
        rendimiento,
        asistencia,
        aislamiento_social,
        observaciones,
        psychologist_id
    ) VALUES (?, NOW(), ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)";
    
    $stmt = $conn->prepare($sql_result);
    
    if (!$stmt) {
        throw new Exception('Error al preparar inserción de resultados: ' . $conn->error);
    }
    
    $phq9 = $datos_ml['PHQ9'] ?? null;
    $gad7 = $datos_ml['GAD7'] ?? null;
    $bdi = $datos_ml['BDI_II'] ?? null;
    $bai = $datos_ml['BAI'] ?? null;
    $eat26 = $datos_ml['EAT26'] ?? null;
    $bulit = $datos_ml['BULIT_R'] ?? null;
    $ghq28 = $datos_ml['GHQ28'] ?? null;
    
    $stmt->bind_param(
        'idddddddddisi',
        $student_id,
        $phq9,
        $gad7,
        $bdi,
        $bai,
        $eat26,
        $bulit,
        $ghq28,
        $rendimiento,
        $asistencia,
        $aislamiento,
        $observaciones,
        $psychologist_id
    );
    
    if (!$stmt->execute()) {
        throw new Exception('Error al guardar resultados: ' . $stmt->error);
    }
    
    $result_id = $stmt->insert_id;
    $stmt->close();
    
    // =================================================================
    // PASO 4: Guardar análisis AI
    // =================================================================
    
    $sql_ai = "INSERT INTO ai_analysis (
        result_id,
        nivel_riesgo,
        puntuacion_global,
        confianza,
        estado_deteccion,
        descripcion_estado,
        modelo_version
    ) VALUES (?, ?, ?, ?, ?, ?, ?)";
    
    $stmt_ai = $conn->prepare($sql_ai);
    
    if (!$stmt_ai) {
        throw new Exception('Error al preparar inserción de análisis AI: ' . $conn->error);
    }
    
    $modelo_version = $ml_resultado['modelo'] ?? 'Híbrido (RF + SVM)';
    
    $stmt_ai->bind_param(
        'isddsss',
        $result_id,
        $ml_resultado['nivel_riesgo'],
        $ml_resultado['puntuacion_global'],
        $ml_resultado['confianza_rf'],
        $ml_resultado['estado_deteccion'],
        $ml_resultado['descripcion_estado'],
        $modelo_version
    );
    
    if (!$stmt_ai->execute()) {
        throw new Exception('Error al guardar análisis AI: ' . $stmt_ai->error);
    }
    
    $analysis_id = $stmt_ai->insert_id;
    $stmt_ai->close();
    
    // =================================================================
    // PASO 5: Guardar trastornos detectados
    // =================================================================
    
    if (isset($ml_resultado['trastornos']) && count($ml_resultado['trastornos']) > 0) {
        $sql_disorder = "INSERT INTO detected_disorders (
            analysis_id,
            trastorno,
            severidad,
            confianza
        ) VALUES (?, ?, ?, ?)";
        
        $stmt_disorder = $conn->prepare($sql_disorder);
        
        if (!$stmt_disorder) {
            throw new Exception('Error al preparar inserción de trastornos: ' . $conn->error);
        }
        
        foreach ($ml_resultado['trastornos'] as $trastorno) {
            $confianza_trastorno = match($trastorno['severidad']) {
                'Severa' => 0.95,
                'Moderada' => 0.75,
                'Leve' => 0.60,
                default => 0.50
            };
            
            $stmt_disorder->bind_param(
                'issd',
                $analysis_id,
                $trastorno['nombre'],
                $trastorno['severidad'],
                $confianza_trastorno
            );
            
            if (!$stmt_disorder->execute()) {
                throw new Exception('Error al guardar trastorno: ' . $stmt_disorder->error);
            }
        }
        
        $stmt_disorder->close();
    }
    
    // =================================================================
    // COMMIT
    // =================================================================
    
    $conn->commit();
    $conn->close();
    
    send_json_response([
        'success' => true,
        'message' => 'Reporte generado exitosamente',
        'result_id' => $result_id,
        'ml_analisis' => [
            'nivel_riesgo' => $ml_resultado['nivel_riesgo'],
            'estado' => $ml_resultado['estado_deteccion'],
            'trastornos_detectados' => count($ml_resultado['trastornos'] ?? [])
        ]
    ]);
    
} catch (Exception $e) {
    $conn->rollback();
    $conn->close();
    
    send_json_response([
        'success' => false,
        'message' => $e->getMessage()
    ]);
}
?>