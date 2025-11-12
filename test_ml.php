<?php
/**
 * Script de prueba para verificar conexión con el servicio ML
 * Versión actualizada para Modelo Híbrido (Random Forest + SVM)
 */

echo "<h1>🧪 Prueba de Conexión con Servicio ML Híbrido</h1>";
echo "<hr>";

// URL del servicio
$ml_service_url = 'http://127.0.0.1:5001';

// =============================================================================
// PRUEBA 1: Health Check
// =============================================================================
echo "<h2>1️⃣ Verificando estado del servicio...</h2>";

$ch = curl_init($ml_service_url . '/health');
curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
curl_setopt($ch, CURLOPT_TIMEOUT, 5);
curl_setopt($ch, CURLOPT_CONNECTTIMEOUT, 5);

$response = curl_exec($ch);
$http_code = curl_getinfo($ch, CURLINFO_HTTP_CODE);
$error = curl_error($ch);
curl_close($ch);

if ($http_code === 200) {
    echo "✅ <strong style='color:green;'>Servicio ACTIVO</strong><br>";
    $health = json_decode($response, true);
    
    echo "<div style='background:white; padding:15px; border-radius:8px; margin:10px 0;'>";
    echo "<p><strong>📦 Modelo:</strong> {$health['modelo']}</p>";
    echo "<p><strong>🔢 Versión:</strong> {$health['version']}</p>";
    echo "<p><strong>✅ Estado:</strong> " . ($health['entrenado'] ? 'Entrenado' : 'Sin entrenar') . "</p>";
    echo "</div>";
} else {
    echo "❌ <strong style='color:red;'>ERROR de conexión</strong><br>";
    echo "Código HTTP: $http_code<br>";
    echo "Error: " . htmlspecialchars($error) . "<br>";
    exit;
}

echo "<hr>";

// =============================================================================
// PRUEBA 2: Análisis de estudiante de ejemplo
// =============================================================================
echo "<h2>2️⃣ Probando análisis de estudiante...</h2>";

// Datos de ejemplo (estudiante con riesgo crítico)
$datos_estudiante = [
    'student_id' => 'EST-001',
    'PHQ9' => 21,          // Depresión alta
    'GAD7' => 18,          // Ansiedad alta
    'BDI_II' => 45,        // Depresión severa
    'BAI' => 38,           // Ansiedad severa
    'EAT26' => 15,
    'BULIT_R' => 68,
    'GHQ28' => 42,
    'rendimiento' => 9.2,  // Bajo rendimiento
    'asistencia' => 65,    // Baja asistencia
    'aislamiento' => 5     // Aislamiento alto
];

echo "📊 <strong>Datos enviados:</strong><br>";
echo "<pre>" . json_encode($datos_estudiante, JSON_PRETTY_PRINT) . "</pre>";

$ch = curl_init($ml_service_url . '/analizar');
curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
curl_setopt($ch, CURLOPT_POST, true);
curl_setopt($ch, CURLOPT_POSTFIELDS, json_encode($datos_estudiante));
curl_setopt($ch, CURLOPT_HTTPHEADER, [
    'Content-Type: application/json',
    'Content-Length: ' . strlen(json_encode($datos_estudiante))
]);
curl_setopt($ch, CURLOPT_TIMEOUT, 10);

$response = curl_exec($ch);
$http_code = curl_getinfo($ch, CURLINFO_HTTP_CODE);
$error = curl_error($ch);
curl_close($ch);

if ($http_code === 200) {
    echo "<br>✅ <strong style='color:green;'>Análisis EXITOSO</strong><br><br>";
    
    $resultado = json_decode($response, true);
    
    echo "<div style='background:#f0f8ff; padding:25px; border-radius:15px; border:3px solid #457b9d;'>";
    echo "<h3>📋 Resultados del Modelo Híbrido</h3>";
    
    // =================================================================
    // RESULTADOS RANDOM FOREST
    // =================================================================
    echo "<div style='background:white; padding:15px; border-radius:10px; margin:15px 0; border-left:5px solid #007bff;'>";
    echo "<h4>🌳 Random Forest (Ecuación 4)</h4>";
    
    // Nivel de riesgo con color
    $color = 'green';
    if ($resultado['nivel_riesgo'] == 'Crítico') $color = 'darkred';
    elseif ($resultado['nivel_riesgo'] == 'Alto') $color = 'red';
    elseif ($resultado['nivel_riesgo'] == 'Medio') $color = 'orange';
    
    echo "<p><strong>🚨 Nivel de Riesgo:</strong> <span style='color:$color; font-size:24px; font-weight:bold;'>{$resultado['nivel_riesgo']}</span></p>";
    echo "<p><strong>🎯 Confianza RF:</strong> <span style='font-size:20px; color:#007bff;'>" . round($resultado['confianza_rf'] * 100, 1) . "%</span></p>";
    
    // Votación de los 100 árboles
    if (isset($resultado['votos_rf'])) {
        echo "<p><strong>🗳️ Votación de 100 árboles:</strong></p>";
        echo "<ul style='list-style:none; padding-left:0;'>";
        arsort($resultado['votos_rf']); // Ordenar de mayor a menor
        foreach ($resultado['votos_rf'] as $clase => $votos) {
            $width = ($votos / 100) * 100; // Porcentaje
            $bar_color = ($clase == $resultado['nivel_riesgo']) ? '#007bff' : '#e0e0e0';
            echo "<li style='margin:8px 0;'>";
            echo "<span style='display:inline-block; width:100px;'><strong>$clase:</strong></span> ";
            echo "<span style='display:inline-block; width:200px; background:#f0f0f0; border-radius:5px; overflow:hidden;'>";
            echo "<span style='display:block; width:{$width}%; background:$bar_color; padding:2px 8px; color:white; font-weight:bold;'>$votos votos</span>";
            echo "</span>";
            echo "</li>";
        }
        echo "</ul>";
    }
    
    echo "</div>";
    
    // =================================================================
    // RESULTADOS SVM
    // =================================================================
    echo "<div style='background:white; padding:15px; border-radius:10px; margin:15px 0; border-left:5px solid #28a745;'>";
    echo "<h4>🎯 SVM con Kernel RBF (Ecuación 5)</h4>";
    
    $estado_color = $resultado['estado_deteccion'] == 'En Riesgo' ? 'red' : 'green';
    echo "<p><strong>🔍 Estado de Detección:</strong> <span style='color:$estado_color; font-size:22px; font-weight:bold;'>{$resultado['estado_deteccion']}</span></p>";
    echo "<p><strong>📈 Probabilidad de Riesgo SVM:</strong> <span style='font-size:20px; color:#28a745;'>" . round($resultado['probabilidad_riesgo_svm'] * 100, 1) . "%</span></p>";
    echo "<p><strong>📝 Descripción:</strong> {$resultado['descripcion_estado']}</p>";
    
    echo "</div>";
    
    // =================================================================
    // MÉTRICAS GENERALES
    // =================================================================
    echo "<div style='background:white; padding:15px; border-radius:10px; margin:15px 0; border-left:5px solid #6c757d;'>";
    echo "<h4>📊 Métricas de Preprocesamiento</h4>";
    echo "<p><strong>🔢 Puntuación Global (Ecuación 3):</strong> " . round($resultado['puntuacion_global'], 3) . "</p>";
    echo "<p><small style='color:#666;'>Calculada mediante normalización Min-Max Scaling y aplicación de pesos según Tabla 1</small></p>";
    echo "</div>";
    
    // =================================================================
    // TRASTORNOS DETECTADOS
    // =================================================================
    echo "<div style='background:white; padding:15px; border-radius:10px; margin:15px 0;'>";
    echo "<h4>🔍 Trastornos Detectados (" . count($resultado['trastornos']) . ")</h4>";
    
    if (count($resultado['trastornos']) > 0) {
        echo "<ul style='line-height:2.2;'>";
        foreach ($resultado['trastornos'] as $trastorno) {
            $badge_color = $trastorno['severidad'] == 'Severa' ? '#dc3545' : 
                          ($trastorno['severidad'] == 'Moderada' ? '#fd7e14' : '#28a745');
            echo "<li>";
            echo "<strong>{$trastorno['nombre']}</strong> ";
            echo "<span style='background:$badge_color; color:white; padding:4px 12px; border-radius:15px; font-size:12px; font-weight:bold;'>";
            echo "{$trastorno['severidad']}";
            echo "</span>";
            
            if (isset($trastorno['instrumentos'])) {
                echo "<br><small style='color:#666; padding-left:20px;'>📋 Instrumentos: ";
                $instrumentos = [];
                foreach ($trastorno['instrumentos'] as $test => $puntaje) {
                    $instrumentos[] = "$test = $puntaje";
                }
                echo implode(', ', $instrumentos);
                echo "</small>";
            }
            echo "</li>";
        }
        echo "</ul>";
    } else {
        echo "<p style='color:green; font-weight:bold;'>✅ No se detectaron trastornos significativos</p>";
    }
    
    echo "</div>";
    
    // =================================================================
    // ECUACIONES APLICADAS
    // =================================================================
    if (isset($resultado['ecuaciones_aplicadas'])) {
        echo "<div style='background:#fff3cd; padding:15px; border-radius:10px; margin:15px 0; border:2px solid #ffc107;'>";
        echo "<h4>📐 Ecuaciones Aplicadas</h4>";
        echo "<ul>";
        foreach ($resultado['ecuaciones_aplicadas'] as $ecuacion) {
            echo "<li><strong>$ecuacion</strong></li>";
        }
        echo "</ul>";
        echo "</div>";
    }
    
    echo "</div>"; // Cierre del contenedor principal
    
    // =================================================================
    // RESPUESTA JSON COMPLETA
    // =================================================================
    echo "<br><details><summary style='cursor:pointer; background:white; padding:15px; border-radius:8px; font-weight:bold;'>🔬 Ver respuesta completa (JSON)</summary>";
    echo "<pre style='background:#2d2d2d; color:#f8f8f2; padding:20px; border-radius:8px; overflow-x:auto;'>" . json_encode($resultado, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE) . "</pre>";
    echo "</details>";
    
} else {
    echo "❌ <strong style='color:red;'>ERROR en el análisis</strong><br>";
    echo "Código HTTP: $http_code<br>";
    echo "Error: " . htmlspecialchars($error) . "<br>";
    echo "Respuesta: <pre>" . htmlspecialchars($response) . "</pre>";
}

echo "<hr>";
echo "<div style='background:white; padding:20px; border-radius:10px;'>";
echo "<h2>✅ Pruebas completadas</h2>";
echo "<p>Si ambas pruebas funcionaron correctamente, el <strong>Modelo Híbrido</strong> está listo para integrarse con tu sistema.</p>";
echo "<h3>📚 Características del Sistema:</h3>";
echo "<ul>";
echo "<li>✅ <strong>Random Forest:</strong> 100 árboles, clasificación en 4 niveles de riesgo</li>";
echo "<li>✅ <strong>SVM:</strong> Kernel RBF (γ=0.1), diagnóstico binario (Estable/En Riesgo)</li>";
echo "<li>✅ <strong>Preprocesamiento:</strong> Normalización Min-Max Scaling con 10 variables ponderadas</li>";
echo "<li>✅ <strong>Detección específica:</strong> Depresión, Ansiedad, Trastornos Alimentarios</li>";
echo "<li>✅ <strong>Validación:</strong> 5-fold cross-validation durante entrenamiento</li>";
echo "</ul>";
echo "</div>";
?>

<style>
    body {
        font-family: 'Segoe UI', Tahoma, Geneva, Verdana, sans-serif;
        max-width: 1200px;
        margin: 50px auto;
        padding: 20px;
        background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
        min-height: 100vh;
    }
    
    h1, h2, h3, h4 {
        color: white;
    }
    
    pre {
        background: #f5f5f5;
        padding: 15px;
        border-radius: 8px;
        overflow-x: auto;
        border-left: 4px solid #457b9d;
        font-size: 13px;
    }
    
    hr {
        border: none;
        border-top: 2px solid rgba(255,255,255,0.3);
        margin: 30px 0;
    }
    
    details {
        background: white;
        padding: 10px;
        border-radius: 8px;
        margin-top: 10px;
    }
    
    summary {
        cursor: pointer;
        font-weight: bold;
        padding: 10px;
        transition: background 0.3s;
    }
    
    summary:hover {
        background: #f0f0f0;
    }
    
    ul {
        line-height: 1.8;
    }
</style>