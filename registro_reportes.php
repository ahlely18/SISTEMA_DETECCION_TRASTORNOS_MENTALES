<?php
require_once 'config.php';
checkRole('psychologist');

// Conectar a la base de datos
$conn = new mysqli(DB_HOST, DB_USER, DB_PASS, DB_NAME);

if ($conn->connect_error) {
    die("Error de conexión: " . $conn->connect_error);
}

// Obtener filtros
$filtro_estudiante = $_GET['estudiante'] ?? '';
$filtro_estado = $_GET['estado'] ?? '';
$filtro_fecha_desde = $_GET['fecha_desde'] ?? '';
$filtro_fecha_hasta = $_GET['fecha_hasta'] ?? '';

// Construir consulta SQL base
$sql = "SELECT 
            ar.result_id,
            ar.assessment_date,
            ar.observaciones,
            s.student_id,
            s.dni,
            s.first_name,
            s.last_name,
            u.username as psychologist_name,
            p.first_name as psych_first_name,
            p.last_name as psych_last_name,
            ai.nivel_riesgo,
            ai.estado_deteccion,
            ai.puntuacion_global,
            ai.confianza,
            ai.descripcion_estado,
            ai.processed_at
        FROM assessment_results ar
        INNER JOIN students s ON ar.student_id = s.student_id
        LEFT JOIN users u ON ar.psychologist_id = u.user_id
        LEFT JOIN psychologists p ON u.user_id = p.user_id
        LEFT JOIN ai_analysis ai ON ar.result_id = ai.result_id";

$conditions = [];
$params = [];
$types = '';

// Aplicar filtros
if (!empty($filtro_estudiante)) {
    $conditions[] = "(s.first_name LIKE ? OR s.last_name LIKE ? OR s.dni LIKE ?)";
    $busqueda = "%$filtro_estudiante%";
    $params[] = $busqueda;
    $params[] = $busqueda;
    $params[] = $busqueda;
    $types .= 'sss';
}

if (!empty($filtro_estado)) {
    $conditions[] = "ai.estado_deteccion = ?";
    $params[] = $filtro_estado;
    $types .= 's';
}

if (!empty($filtro_fecha_desde)) {
    $conditions[] = "ar.assessment_date >= ?";
    $params[] = $filtro_fecha_desde;
    $types .= 's';
}

if (!empty($filtro_fecha_hasta)) {
    $conditions[] = "ar.assessment_date <= ?";
    $params[] = $filtro_fecha_hasta;
    $types .= 's';
}

// Agregar condiciones WHERE si existen
if (!empty($conditions)) {
    $sql .= " WHERE " . implode(" AND ", $conditions);
}

$sql .= " ORDER BY ar.assessment_date DESC, ar.result_id DESC";

// Preparar y ejecutar
if (!empty($params)) {
    $stmt = $conn->prepare($sql);
    
    if (!$stmt) {
        die("Error en la consulta SQL: " . $conn->error);
    }
    
    // Bind params dinámicamente
    $bind_params = [$types];
    foreach ($params as $key => $value) {
        $bind_params[] = &$params[$key];
    }
    call_user_func_array([$stmt, 'bind_param'], $bind_params);
    
    $stmt->execute();
    $result = $stmt->get_result();
} else {
    // Sin filtros, ejecutar directamente
    $result = $conn->query($sql);
    
    if (!$result) {
        die("Error en la consulta: " . $conn->error);
    }
}

$reportes = [];
while ($row = $result->fetch_assoc()) {
    // Obtener cantidad de trastornos para este reporte
    $sql_trastornos = "SELECT COUNT(*) as total 
                       FROM detected_disorders dd
                       INNER JOIN ai_analysis ai ON dd.analysis_id = ai.analysis_id
                       WHERE ai.result_id = ?";
    $stmt_tras = $conn->prepare($sql_trastornos);
    $stmt_tras->bind_param('i', $row['result_id']);
    $stmt_tras->execute();
    $result_tras = $stmt_tras->get_result();
    $trastornos_data = $result_tras->fetch_assoc();
    $row['total_trastornos'] = $trastornos_data['total'];
    $stmt_tras->close();
    
    $reportes[] = $row;
}

// Calcular estadísticas
$sql_stats = "SELECT 
                COUNT(*) as total,
                SUM(CASE WHEN ai.nivel_riesgo = 'Crítico' THEN 1 ELSE 0 END) as criticos,
                SUM(CASE WHEN ai.nivel_riesgo = 'Alto' THEN 1 ELSE 0 END) as altos,
                SUM(CASE WHEN ai.nivel_riesgo = 'Medio' THEN 1 ELSE 0 END) as medios,
                SUM(CASE WHEN ai.nivel_riesgo = 'Bajo' THEN 1 ELSE 0 END) as bajos,
                SUM(CASE WHEN ai.estado_deteccion = 'En Riesgo' THEN 1 ELSE 0 END) as en_riesgo,
                SUM(CASE WHEN ai.estado_deteccion = 'Estable' THEN 1 ELSE 0 END) as estables
              FROM assessment_results ar
              LEFT JOIN ai_analysis ai ON ar.result_id = ai.result_id";

$result_stats = $conn->query($sql_stats);
$stats = $result_stats->fetch_assoc();

if (isset($stmt)) {
    $stmt->close();
}
$conn->close();
?>

<style>
    .reportes-container {
        max-width: 1400px;
        margin: 0 auto;
        padding: 20px;
    }

    .header-section {
        display: flex;
        justify-content: space-between;
        align-items: center;
        margin-bottom: 30px;
    }

    .page-title {
        color: #1d3557;
        font-size: 32px;
        font-weight: bold;
    }

    .btn-nuevo-reporte {
        background: linear-gradient(135deg, #4CAF50 0%, #45a049 100%);
        color: white;
        border: none;
        padding: 12px 30px;
        border-radius: 25px;
        cursor: pointer;
        font-size: 16px;
        font-weight: bold;
        transition: all 0.3s;
        box-shadow: 0 4px 15px rgba(76, 175, 80, 0.3);
        text-decoration: none;
        display: inline-block;
    }

    .btn-nuevo-reporte:hover {
        transform: translateY(-3px);
        box-shadow: 0 6px 20px rgba(76, 175, 80, 0.4);
    }

    .filtros-section {
        background: white;
        padding: 20px;
        border-radius: 16px;
        box-shadow: 0 4px 15px rgba(0, 0, 0, 0.1);
        margin-bottom: 30px;
        display: grid;
        grid-template-columns: repeat(4, 1fr) auto;
        gap: 15px;
    }

    .filtro-group {
        display: flex;
        flex-direction: column;
    }

    .filtro-group label {
        color: #1d3557;
        font-weight: 600;
        margin-bottom: 5px;
        font-size: 14px;
    }

    .filtro-group input,
    .filtro-group select {
        padding: 10px;
        border: 2px solid #e0e0e0;
        border-radius: 8px;
        font-size: 14px;
        transition: border-color 0.3s;
    }

    .filtro-group input:focus,
    .filtro-group select:focus {
        outline: none;
        border-color: #457b9d;
    }

    .btn-filtrar {
        background: linear-gradient(135deg, #2196F3 0%, #1976D2 100%);
        color: white;
        border: none;
        padding: 10px 20px;
        border-radius: 8px;
        cursor: pointer;
        font-size: 14px;
        font-weight: bold;
        align-self: flex-end;
        transition: all 0.3s;
    }

    .btn-filtrar:hover {
        transform: translateY(-2px);
        box-shadow: 0 4px 8px rgba(33, 150, 243, 0.3);
    }

    .reportes-table {
        width: 100%;
        border-collapse: collapse;
        background-color: white;
        border-radius: 12px;
        overflow: hidden;
        box-shadow: 0 4px 15px rgba(0, 0, 0, 0.1);
    }

    .reportes-table thead {
        background: linear-gradient(135deg, #1d3557 0%, #457b9d 100%);
        color: white;
    }

    .reportes-table th {
        padding: 15px 12px;
        text-align: left;
        font-weight: 600;
        font-size: 14px;
    }

    .reportes-table td {
        padding: 15px 12px;
        text-align: left;
        border-bottom: 1px solid #e0e0e0;
        font-size: 14px;
    }

    .reportes-table tbody tr:hover {
        background-color: #f0f8ff;
        transition: background-color 0.3s;
    }

    .badge-riesgo {
        padding: 6px 12px;
        border-radius: 20px;
        font-weight: bold;
        font-size: 12px;
        display: inline-block;
    }

    .badge-bajo {
        background-color: #d4edda;
        color: #155724;
    }

    .badge-medio {
        background-color: #fff3cd;
        color: #856404;
    }

    .badge-alto {
        background-color: #f8d7da;
        color: #721c24;
    }

    .badge-critico {
        background-color: #dc3545;
        color: white;
    }

    .badge-estado {
        padding: 6px 12px;
        border-radius: 20px;
        font-weight: bold;
        font-size: 11px;
        display: inline-block;
    }

    .badge-estable {
        background-color: #d1ecf1;
        color: #0c5460;
    }

    .badge-en-riesgo {
        background-color: #f8d7da;
        color: #721c24;
    }

    .acciones-btns {
        display: flex;
        gap: 8px;
    }

    .btn-accion {
        padding: 6px 12px;
        border: none;
        border-radius: 6px;
        cursor: pointer;
        font-size: 12px;
        transition: all 0.3s;
        text-decoration: none;
        display: inline-block;
    }

    .btn-ver {
        background: linear-gradient(135deg, #2196F3 0%, #1976D2 100%);
        color: white;
    }

    .btn-descargar {
        background: linear-gradient(135deg, #4CAF50 0%, #45a049 100%);
        color: white;
    }

    .btn-accion:hover {
        transform: translateY(-2px);
        box-shadow: 0 4px 8px rgba(0, 0, 0, 0.2);
    }

    .empty-state {
        text-align: center;
        padding: 60px 20px;
        color: #666;
        background: white;
        border-radius: 12px;
        box-shadow: 0 4px 15px rgba(0, 0, 0, 0.1);
    }

    .empty-state i {
        font-size: 64px;
        color: #ccc;
        margin-bottom: 20px;
    }

    .stats-mini {
        display: grid;
        grid-template-columns: repeat(4, 1fr);
        gap: 20px;
        margin-bottom: 30px;
    }

    .stat-mini-card {
        background: white;
        padding: 20px;
        border-radius: 12px;
        box-shadow: 0 4px 15px rgba(0, 0, 0, 0.1);
        border-left: 4px solid #457b9d;
    }

    .stat-mini-card .number {
        font-size: 28px;
        font-weight: bold;
        color: #1d3557;
        margin-bottom: 5px;
    }

    .stat-mini-card .label {
        font-size: 13px;
        color: #666;
    }

    .trastornos-count {
        background: #fff3cd;
        color: #856404;
        padding: 4px 8px;
        border-radius: 12px;
        font-size: 11px;
        font-weight: bold;
        margin-left: 5px;
    }
</style>

<div class="reportes-container">
    <div class="header-section">
        <h1 class="page-title">📋 Registro de Reportes</h1>
        <a href="generar_reporte.php" class="btn-nuevo-reporte">
            + Nuevo Reporte
        </a>
    </div>

    <!-- Mini Estadísticas -->
    <div class="stats-mini">
        <div class="stat-mini-card">
            <div class="number"><?= $stats['total'] ?? 0 ?></div>
            <div class="label">Reportes Totales</div>
        </div>
        <div class="stat-mini-card" style="border-left-color: #dc3545;">
            <div class="number"><?= ($stats['criticos'] ?? 0) + ($stats['altos'] ?? 0) ?></div>
            <div class="label">Casos Críticos/Altos</div>
        </div>
        <div class="stat-mini-card" style="border-left-color: #ffc107;">
            <div class="number"><?= $stats['medios'] ?? 0 ?></div>
            <div class="label">Riesgo Medio</div>
        </div>
        <div class="stat-mini-card" style="border-left-color: #28a745;">
            <div class="number"><?= $stats['bajos'] ?? 0 ?></div>
            <div class="label">Riesgo Bajo</div>
        </div>
    </div>

    <!-- Filtros -->
    <form method="GET" action="">
        <input type="hidden" name="page" value="registro_reportes">
        <div class="filtros-section">
            <div class="filtro-group">
                <label>Buscar Estudiante</label>
                <input type="text" name="estudiante" placeholder="Nombre o DNI..." value="<?= htmlspecialchars($filtro_estudiante) ?>">
            </div>
            <div class="filtro-group">
                <label>Estado</label>
                <select name="estado">
                    <option value="">Todos</option>
                    <option value="Estable" <?= $filtro_estado === 'Estable' ? 'selected' : '' ?>>Estable</option>
                    <option value="En Riesgo" <?= $filtro_estado === 'En Riesgo' ? 'selected' : '' ?>>En Riesgo</option>
                </select>
            </div>
            <div class="filtro-group">
                <label>Fecha Desde</label>
                <input type="date" name="fecha_desde" value="<?= htmlspecialchars($filtro_fecha_desde) ?>">
            </div>
            <div class="filtro-group">
                <label>Fecha Hasta</label>
                <input type="date" name="fecha_hasta" value="<?= htmlspecialchars($filtro_fecha_hasta) ?>">
            </div>
            <button type="submit" class="btn-filtrar">🔍 Filtrar</button>
        </div>
    </form>

    <!-- Tabla de Reportes -->
    <?php if (count($reportes) > 0): ?>
    <table class="reportes-table">
        <thead>
            <tr>
                <th>ID</th>
                <th>Estudiante</th>
                <th>DNI</th>
                <th>Fecha Evaluación</th>
                <th>Psicólogo</th>
                <th>Nivel de Riesgo</th>
                <th>Estado</th>
                <th>Trastornos</th>
                <th>Acciones</th>
            </tr>
        </thead>
        <tbody>
            <?php foreach ($reportes as $reporte): ?>
            <tr>
                <td><strong>#<?= str_pad($reporte['result_id'], 4, '0', STR_PAD_LEFT) ?></strong></td>
                <td><?= htmlspecialchars($reporte['first_name'] . ' ' . $reporte['last_name']) ?></td>
                <td><?= htmlspecialchars($reporte['dni']) ?></td>
                <td><?= date('d/m/Y', strtotime($reporte['assessment_date'])) ?></td>
                <td><?= htmlspecialchars(($reporte['psych_first_name'] ?? '') . ' ' . ($reporte['psych_last_name'] ?? $reporte['psychologist_name'] ?? 'N/A')) ?></td>
                <td>
                    <?php
                    $nivel = $reporte['nivel_riesgo'] ?? 'N/A';
                    $badge_class = match($nivel) {
                        'Crítico' => 'badge-critico',
                        'Alto' => 'badge-alto',
                        'Medio' => 'badge-medio',
                        'Bajo' => 'badge-bajo',
                        default => 'badge-medio'
                    };
                    ?>
                    <span class="badge-riesgo <?= $badge_class ?>"><?= $nivel ?></span>
                </td>
                <td>
                    <?php
                    $estado = $reporte['estado_deteccion'] ?? 'N/A';
                    $badge_estado_class = $estado === 'En Riesgo' ? 'badge-en-riesgo' : 'badge-estable';
                    ?>
                    <span class="badge-estado <?= $badge_estado_class ?>"><?= $estado ?></span>
                </td>
                <td>
                    <?php if ($reporte['total_trastornos'] > 0): ?>
                        <span class="trastornos-count"><?= $reporte['total_trastornos'] ?> detectados</span>
                    <?php else: ?>
                        <span style="color: #999;">Sin trastornos</span>
                    <?php endif; ?>
                </td>
                <td>
                    <div class="acciones-btns">
                        <a href="ver_reporte.php?id=<?= $reporte['result_id'] ?>" class="btn-accion btn-ver">Ver</a>
                        <a href="descargar_reporte_pdf.php?id=<?= $reporte['result_id'] ?>" class="btn-accion btn-descargar">PDF</a>
                    </div>
                </td>
            </tr>
            <?php endforeach; ?>
        </tbody>
    </table>
    <?php else: ?>
    <div class="empty-state">
        <div style="font-size: 64px; color: #ccc; margin-bottom: 20px;">📋</div>
        <h3>No hay reportes generados</h3>
        <p>Comienza generando tu primer reporte de análisis psicológico</p>
        <br>
        <a href="generar_reporte.php" class="btn-nuevo-reporte">+ Crear Primer Reporte</a>
    </div>
    <?php endif; ?>
</div>