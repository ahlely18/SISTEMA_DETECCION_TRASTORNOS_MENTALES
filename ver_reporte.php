<?php
require_once 'config.php';
checkRole('psychologist');

$result_id = $_GET['id'] ?? null;

if (!$result_id) {
    header('Location: normal.php?page=registro_reportes');
    exit;
}

// Conectar a la base de datos
$conn = new mysqli(DB_HOST, DB_USER, DB_PASS, DB_NAME);

if ($conn->connect_error) {
    die("Error de conexión: " . $conn->connect_error);
}

// Obtener datos del reporte
$sql = "SELECT 
            ar.*,
            s.dni,
            s.first_name,
            s.last_name,
            s.birth_date,
            s.gender,
            s.grade,
            s.section,
            s.phone,
            s.address,
            p.first_name as psych_first_name,
            p.last_name as psych_last_name,
            p.specialty,
            ai.nivel_riesgo,
            ai.estado_deteccion,
            ai.puntuacion_global,
            ai.confianza,
            ai.descripcion_estado,
            ai.modelo_version,
            ai.processed_at
        FROM assessment_results ar
        INNER JOIN students s ON ar.student_id = s.student_id
        LEFT JOIN users u ON ar.psychologist_id = u.user_id
        LEFT JOIN psychologists p ON u.user_id = p.user_id
        LEFT JOIN ai_analysis ai ON ar.result_id = ai.result_id
        WHERE ar.result_id = ?";

$stmt = $conn->prepare($sql);
$stmt->bind_param('i', $result_id);
$stmt->execute();
$result = $stmt->get_result();

if ($result->num_rows === 0) {
    header('Location: normal.php?page=registro_reportes');
    exit;
}

$reporte = $result->fetch_assoc();
$stmt->close();

// Obtener trastornos detectados
$sql_trastornos = "SELECT 
                    dd.trastorno,
                    dd.severidad,
                    dd.confianza
                   FROM detected_disorders dd
                   INNER JOIN ai_analysis ai ON dd.analysis_id = ai.analysis_id
                   WHERE ai.result_id = ?
                   ORDER BY dd.severidad DESC, dd.confianza DESC";

$stmt_tras = $conn->prepare($sql_trastornos);
$stmt_tras->bind_param('i', $result_id);
$stmt_tras->execute();
$result_tras = $stmt_tras->get_result();

$trastornos = [];
while ($row = $result_tras->fetch_assoc()) {
    $trastornos[] = $row;
}
$stmt_tras->close();

$conn->close();

// Calcular edad
$birth_date = new DateTime($reporte['birth_date']);
$today = new DateTime();
$edad = $birth_date->diff($today)->y;

// Traducir género
$generos = [
    'male' => 'Masculino',
    'female' => 'Femenino',
    'other' => 'Otro'
];
$genero = $generos[$reporte['gender']] ?? $reporte['gender'];
?>

<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Reporte #<?= str_pad($result_id, 4, '0', STR_PAD_LEFT) ?></title>
    <style>
        body {
            background: linear-gradient(135deg, #1d3557 0%, #457b9d 100%);
            min-height: 100vh;
            margin: 0;
            padding: 20px;
            font-family: 'Segoe UI', Tahoma, Geneva, Verdana, sans-serif;
        }

        .reporte-container {
            max-width: 1200px;
            margin: 0 auto;
        }

        .btn-volver {
            background: rgba(255, 255, 255, 0.2);
            color: white;
            border: 2px solid rgba(255, 255, 255, 0.5);
            padding: 10px 25px;
            border-radius: 8px;
            cursor: pointer;
            font-size: 14px;
            font-weight: bold;
            transition: all 0.3s;
            text-decoration: none;
            display: inline-block;
            margin-bottom: 20px;
        }

        .btn-volver:hover {
            background: rgba(255, 255, 255, 0.3);
            border-color: rgba(255, 255, 255, 0.8);
        }

        .header-reporte {
            background: white;
            padding: 30px;
            border-radius: 16px;
            box-shadow: 0 8px 32px rgba(0, 0, 0, 0.2);
            margin-bottom: 25px;
            display: grid;
            grid-template-columns: auto 1fr auto;
            gap: 30px;
            align-items: center;
        }

        .logo-institucion {
            width: 100px;
            height: 100px;
            background: linear-gradient(135deg, #667eea 0%, #50559bff 100%);
            border-radius: 50%;
            display: flex;
            align-items: center;
            justify-content: center;
            font-size: 48px;
            color: white;
        }

        .header-info h1 {
            margin: 0 0 10px 0;
            color: #1d3557;
            font-size: 28px;
        }

        .header-info p {
            margin: 5px 0;
            color: #666;
            font-size: 14px;
        }

        .reporte-id {
            background: linear-gradient(135deg, #667eea 0%, #4b5fa2ff 100%);
            color: white;
            padding: 20px 30px;
            border-radius: 12px;
            text-align: center;
        }

        .reporte-id .label {
            font-size: 12px;
            opacity: 0.9;
            margin-bottom: 5px;
        }

        .reporte-id .numero {
            font-size: 32px;
            font-weight: bold;
        }

        .seccion-card {
            background: white;
            padding: 30px;
            border-radius: 16px;
            box-shadow: 0 8px 32px rgba(0, 0, 0, 0.2);
            margin-bottom: 25px;
        }

        .seccion-titulo {
            color: #1d3557;
            font-size: 22px;
            font-weight: bold;
            margin-bottom: 20px;
            padding-bottom: 10px;
            border-bottom: 3px solid #1d3557;
            display: flex;
            align-items: center;
            gap: 10px;
        }

        .datos-grid {
            display: grid;
            grid-template-columns: repeat(3, 1fr);
            gap: 20px;
            margin-bottom: 20px;
        }

        .dato-item {
            padding: 15px;
            background: #f8f9fa;
            border-radius: 8px;
            border-left: 4px solid #1d3557;
        }

        .dato-item .label {
            font-size: 12px;
            color: #666;
            font-weight: 600;
            margin-bottom: 5px;
            text-transform: uppercase;
        }

        .dato-item .value {
            font-size: 18px;
            color: #1d3557;
            font-weight: bold;
        }

        .analisis-ml-card {
            background: linear-gradient(135deg, #667eea 0%, #4b51a2ff 100%);
            padding: 30px;
            border-radius: 16px;
            box-shadow: 0 8px 32px rgba(0, 0, 0, 0.2);
            margin-bottom: 25px;
            color: white;
        }

        .analisis-ml-card h2 {
            margin: 0 0 20px 0;
            font-size: 24px;
        }

        .ml-grid {
            display: grid;
            grid-template-columns: repeat(4, 1fr);
            gap: 20px;
        }

        .ml-metric {
            background: rgba(255, 255, 255, 0.2);
            padding: 20px;
            border-radius: 12px;
            backdrop-filter: blur(10px);
            text-align: center;
        }

        .ml-metric .label {
            font-size: 13px;
            opacity: 0.9;
            margin-bottom: 10px;
        }

        .ml-metric .value {
            font-size: 32px;
            font-weight: bold;
            margin-bottom: 5px;
        }

        .ml-metric .descripcion {
            font-size: 12px;
            opacity: 0.8;
        }

        .puntajes-grid {
            display: grid;
            grid-template-columns: repeat(4, 1fr);
            gap: 15px;
        }

        .puntaje-card {
            background: #f8f9fa;
            padding: 20px;
            border-radius: 12px;
            text-align: center;
            border: 2px solid #e0e0e0;
            transition: all 0.3s;
        }

        .puntaje-card:hover {
            border-color: #1d3557;
            transform: translateY(-2px);
            box-shadow: 0 4px 12px rgba(0, 0, 0, 0.1);
        }

        .puntaje-card .nombre {
            font-size: 14px;
            font-weight: bold;
            color: #1d3557;
            margin-bottom: 10px;
        }

        .puntaje-card .puntaje {
            font-size: 36px;
            font-weight: bold;
            color: #1d3557;
            margin-bottom: 5px;
        }

        .puntaje-card .rango {
            font-size: 11px;
            color: #999;
        }

        .trastornos-list {
            display: grid;
            gap: 15px;
        }

        .trastorno-item {
            background: #f8f9fa;
            padding: 20px;
            border-radius: 12px;
            display: grid;
            grid-template-columns: auto 1fr auto auto;
            gap: 20px;
            align-items: center;
            border-left: 5px solid #1d3557;
        }

        .trastorno-item.severa {
            border-left-color: #dc3545;
            background: #fff5f5;
        }

        .trastorno-item.moderada {
            border-left-color: #ffc107;
            background: #fffbf0;
        }

        .trastorno-item.leve {
            border-left-color: #28a745;
            background: #f0fff4;
        }

        .trastorno-icon {
            width: 50px;
            height: 50px;
            background: linear-gradient(135deg, #1d3557 0%, #4b5ba2ff 100%);
            border-radius: 50%;
            display: flex;
            align-items: center;
            justify-content: center;
            font-size: 24px;
            color: white;
        }

        .trastorno-info h3 {
            margin: 0 0 5px 0;
            color: #1d3557;
            font-size: 18px;
        }

        .trastorno-info p {
            margin: 0;
            color: #666;
            font-size: 13px;
        }

        .badge-severidad {
            padding: 8px 16px;
            border-radius: 20px;
            font-weight: bold;
            font-size: 13px;
        }

        .badge-severa {
            background: #dc3545;
            color: white;
        }

        .badge-moderada {
            background: #ffc107;
            color: #856404;
        }

        .badge-leve {
            background: #28a745;
            color: white;
        }

        .confianza-bar {
            width: 100px;
            height: 8px;
            background: #e0e0e0;
            border-radius: 10px;
            overflow: hidden;
        }

        .confianza-fill {
            height: 100%;
            background: linear-gradient(90deg, #667eea 0%, #4b5fa2ff 100%);
            transition: width 0.3s;
        }

        .observaciones-box {
            background: #f8f9fa;
            padding: 20px;
            border-radius: 12px;
            border-left: 4px solid #1d3557;
            line-height: 1.8;
            color: #333;
        }

        .acciones-footer {
            display: flex;
            gap: 15px;
            justify-content: flex-end;
            margin-top: 30px;
        }

        .btn-accion {
            padding: 12px 30px;
            border: none;
            border-radius: 8px;
            cursor: pointer;
            font-size: 14px;
            font-weight: bold;
            transition: all 0.3s;
            text-decoration: none;
            display: inline-block;
        }

        .btn-descargar {
            background: linear-gradient(135deg, #4CAF50 0%, #45a049 100%);
            color: white;
        }

        .btn-imprimir {
            background: linear-gradient(135deg, #2196F3 0%, #1976D2 100%);
            color: white;
        }

        .btn-accion:hover {
            transform: translateY(-2px);
            box-shadow: 0 4px 12px rgba(0, 0, 0, 0.2);
        }

        .badge-riesgo-grande {
            padding: 15px 30px;
            border-radius: 25px;
            font-weight: bold;
            font-size: 18px;
            display: inline-block;
            text-align: center;
        }

        .badge-critico {
            background: #dc3545;
            color: white;
        }

        .badge-alto {
            background: #fd7e14;
            color: white;
        }

        .badge-medio {
            background: #ffc107;
            color: #856404;
        }

        .badge-bajo {
            background: #28a745;
            color: white;
        }

        .empty-trastornos {
            text-align: center;
            padding: 40px;
            color: #999;
        }

        .empty-trastornos i {
            font-size: 48px;
            margin-bottom: 15px;
            display: block;
        }

        @media print {
            body {
                background: white;
            }
            .btn-volver, .acciones-footer {
                display: none;
            }
        }
    </style>
</head>
<body>

<div class="reporte-container">
    <a href="normal.php?page=registro_reportes" class="btn-volver">← Volver</a>

    <!-- Header del Reporte -->
    <div class="header-reporte">
        <div class="logo-institucion">
            🧠
        </div>
        <div class="header-info">
            <h1>Reporte de Análisis Psicológico</h1>
            <p><strong>Institución:</strong> I.E.P. Príncipe de Asturias</p>
            <p><strong>Fecha de Evaluación:</strong> <?= date('d/m/Y', strtotime($reporte['assessment_date'])) ?></p>
            <p><strong>Psicólogo(a):</strong> <?= htmlspecialchars($reporte['psych_first_name'] . ' ' . $reporte['psych_last_name']) ?> </p>
        </div>
        <div class="reporte-id">
            <div class="label">REPORTE</div>
            <div class="numero">#<?= str_pad($result_id, 4, '0', STR_PAD_LEFT) ?></div>
        </div>
    </div>

    <!-- Datos del Estudiante -->
    <div class="seccion-card">
        <h2 class="seccion-titulo">👤 Datos del Estudiante</h2>
        <div class="datos-grid">
            <div class="dato-item">
                <div class="label">Nombres Completos</div>
                <div class="value"><?= htmlspecialchars($reporte['first_name'] . ' ' . $reporte['last_name']) ?></div>
            </div>
            <div class="dato-item">
                <div class="label">DNI</div>
                <div class="value"><?= htmlspecialchars($reporte['dni']) ?></div>
            </div>
            <div class="dato-item">
                <div class="label">Edad</div>
                <div class="value"><?= $edad ?> años</div>
            </div>
            <div class="dato-item">
                <div class="label">Género</div>
                <div class="value"><?= $genero ?></div>
            </div>
            <div class="dato-item">
                <div class="label">Grado y Sección</div>
                <div class="value"><?= htmlspecialchars($reporte['grade']) ?> - <?= htmlspecialchars($reporte['section'] ?? 'N/A') ?></div>
            </div>
            <div class="dato-item">
                <div class="label">Teléfono</div>
                <div class="value"><?= htmlspecialchars($reporte['phone'] ?? 'No registrado') ?></div>
            </div>
        </div>
    </div>

    <div class="analisis-ml-card">
        <h2>🤖 Análisis y Diagnóstico (<?= htmlspecialchars($reporte['modelo_version']) ?>)</h2>
        <div class="ml-grid">
            <div class="ml-metric">
                <div class="label">NIVEL DE RIESGO</div>
                <div class="value"><?= htmlspecialchars($reporte['nivel_riesgo']) ?></div>
                <div class="descripcion">Clasificación Random Forest</div>
            </div>
            <div class="ml-metric">
                <div class="label">ESTADO CLÍNICO</div>
                <div class="value"><?= htmlspecialchars($reporte['estado_deteccion']) ?></div>
                <div class="descripcion">Diagnóstico SVM</div>
            </div>
            <div class="ml-metric">
                <div class="label">PUNTUACIÓN GLOBAL</div>
                <div class="value"><?= number_format($reporte['puntuacion_global'], 3) ?></div>
                <div class="descripcion">Normalizado Min-Max</div>
            </div>
            <div class="ml-metric">
                <div class="label">CONFIANZA</div>
                <div class="value"><?= number_format($reporte['confianza'] * 100, 1) ?>%</div>
                <div class="descripcion">Precisión del modelo</div>
            </div>
        </div>
        <div style="margin-top: 20px; padding: 15px; background: rgba(255,255,255,0.1); border-radius: 8px;">
            <strong>📋 Descripción:</strong> <?= htmlspecialchars($reporte['descripcion_estado']) ?>
        </div>
    </div>

    <!-- Puntajes de Cuestionarios -->
    <div class="seccion-card">
        <h2 class="seccion-titulo">📊 Puntajes de Cuestionarios Aplicados</h2>
        <div class="puntajes-grid">
            <?php if ($reporte['PHQ9_score'] !== null): ?>
            <div class="puntaje-card">
                <div class="nombre">PHQ-9</div>
                <div class="puntaje"><?= $reporte['PHQ9_score'] ?></div>
                <div class="rango">Rango: 0-27</div>
            </div>
            <?php endif; ?>

            <?php if ($reporte['GAD7_score'] !== null): ?>
            <div class="puntaje-card">
                <div class="nombre">GAD-7</div>
                <div class="puntaje"><?= $reporte['GAD7_score'] ?></div>
                <div class="rango">Rango: 0-21</div>
            </div>
            <?php endif; ?>

            <?php if ($reporte['BDI_II_score'] !== null): ?>
            <div class="puntaje-card">
                <div class="nombre">BDI-II</div>
                <div class="puntaje"><?= $reporte['BDI_II_score'] ?></div>
                <div class="rango">Rango: 0-63</div>
            </div>
            <?php endif; ?>

            <?php if ($reporte['BAI_score'] !== null): ?>
            <div class="puntaje-card">
                <div class="nombre">BAI</div>
                <div class="puntaje"><?= $reporte['BAI_score'] ?></div>
                <div class="rango">Rango: 0-63</div>
            </div>
            <?php endif; ?>

            <?php if ($reporte['EAT26_score'] !== null): ?>
            <div class="puntaje-card">
                <div class="nombre">EAT-26</div>
                <div class="puntaje"><?= $reporte['EAT26_score'] ?></div>
                <div class="rango">Rango: 0-78</div>
            </div>
            <?php endif; ?>

            <?php if ($reporte['BULIT_R_score'] !== null): ?>
            <div class="puntaje-card">
                <div class="nombre">BULIT-R</div>
                <div class="puntaje"><?= $reporte['BULIT_R_score'] ?></div>
                <div class="rango">Rango: 28-140</div>
            </div>
            <?php endif; ?>

            <?php if ($reporte['GHQ28_score'] !== null): ?>
            <div class="puntaje-card">
                <div class="nombre">GHQ-28</div>
                <div class="puntaje"><?= $reporte['GHQ28_score'] ?></div>
                <div class="rango">Rango: 0-84</div>
            </div>
            <?php endif; ?>
        </div>

        <h3 style="margin-top: 30px; color: #1d3557;">📈 Factores Contextuales</h3>
        <div class="puntajes-grid" style="grid-template-columns: repeat(3, 1fr);">
            <div class="puntaje-card">
                <div class="nombre">Rendimiento Académico</div>
                <div class="puntaje"><?= number_format($reporte['rendimiento'], 2) ?></div>
                <div class="rango">Rango: 0-20</div>
            </div>
            <div class="puntaje-card">
                <div class="nombre">Asistencia</div>
                <div class="puntaje"><?= number_format($reporte['asistencia'], 1) ?>%</div>
                <div class="rango">Rango: 0-100%</div>
            </div>
            <div class="puntaje-card">
                <div class="nombre">Aislamiento Social</div>
                <div class="puntaje"><?= $reporte['aislamiento_social'] ?></div>
                <div class="rango">Escala: 1-5</div>
            </div>
        </div>
    </div>

    <!-- Trastornos Detectados -->
    <div class="seccion-card">
        <h2 class="seccion-titulo">⚠️ Trastornos Detectados (<?= count($trastornos) ?>)</h2>
        
        <?php if (count($trastornos) > 0): ?>
        <div class="trastornos-list">
            <?php foreach ($trastornos as $trastorno): ?>
            <div class="trastorno-item <?= strtolower($trastorno['severidad']) ?>">
                <div class="trastorno-icon">⚕️</div>
                <div class="trastorno-info">
                    <h3><?= htmlspecialchars($trastorno['trastorno']) ?></h3>
                    <p>Detectado por el sistema mediante análisis de patrones clínicos</p>
                </div>
                <span class="badge-severidad badge-<?= strtolower($trastorno['severidad']) ?>">
                    <?= htmlspecialchars($trastorno['severidad']) ?>
                </span>
                <div style="text-align: center;">
                    <small style="color: #666; font-size: 11px;">Confianza</small>
                    <div class="confianza-bar">
                        <div class="confianza-fill" style="width: <?= ($trastorno['confianza'] * 100) ?>%"></div>
                    </div>
                    <small style="color: #667eea; font-weight: bold;"><?= number_format($trastorno['confianza'] * 100, 0) ?>%</small>
                </div>
            </div>
            <?php endforeach; ?>
        </div>
        <?php else: ?>
        <div class="empty-trastornos">
            <i>✅</i>
            <p><strong>No se detectaron trastornos significativos</strong></p>
            <p>Los indicadores están dentro de rangos normales</p>
        </div>
        <?php endif; ?>
    </div>

    <!-- Observaciones Clínicas -->
    <div class="seccion-card">
        <h2 class="seccion-titulo">💭 Observaciones Clínicas del Profesional</h2>
        <div class="observaciones-box">
            <?= nl2br(htmlspecialchars($reporte['observaciones'])) ?>
        </div>
    </div>

    <!-- Acciones -->
    <!-- <div class="acciones-footer">
        <button class="btn-accion btn-imprimir" onclick="window.print()">🖨️ Imprimir</button>
        <a href="descargar_reporte_pdf.php?id=<?= $result_id ?>" class="btn-accion btn-descargar">📄 Descargar PDF</a>
    </div> -->
</div>

</body>
</html>