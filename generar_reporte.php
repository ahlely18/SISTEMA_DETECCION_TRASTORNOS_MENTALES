<?php
require_once 'config.php';
checkRole('psychologist');

// Conectar a la base de datos
$conn = new mysqli(DB_HOST, DB_USER, DB_PASS, DB_NAME);

// Verificar conexión
if ($conn->connect_error) {
    die("Error de conexión: " . $conn->connect_error);
}

// Obtener cuestionarios activos desde la BD
$sql_cuestionarios = "SELECT 
                        questionnaire_id as id,
                        title as nombre,
                        total_questions as preguntas,
                        score_range as rango
                      FROM questionnaires 
                      WHERE is_active = 1
                      ORDER BY title";

$result_cuestionarios = $conn->query($sql_cuestionarios);
$cuestionarios = [];
while ($row = $result_cuestionarios->fetch_assoc()) {
    $cuestionarios[] = $row;
}
?>

<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Generar Reporte</title>
</head>
<body>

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
        padding: 20px;
    }

    .page-header {
        margin-bottom: 30px;
        text-align: center;
    }

    .page-title {
        color: white;
        font-size: 36px;
        font-weight: bold;
        margin-bottom: 10px;
        text-shadow: 0 2px 4px rgba(0,0,0,0.2);
    }

    .page-subtitle {
        color: rgba(255, 255, 255, 0.9);
        font-size: 16px;
    }

    .form-section {
        background: white;
        border-radius: 16px;
        padding: 30px;
        box-shadow: 0 8px 32px rgba(0, 0, 0, 0.2);
        margin-bottom: 25px;
    }

    .section-title {
        color: #1d3557;
        font-size: 20px;
        font-weight: bold;
        margin-bottom: 20px;
        padding-bottom: 10px;
        border-bottom: 3px solid #457b9d;
        display: flex;
        align-items: center;
        gap: 10px;
    }

    .busqueda-estudiante {
        display: grid;
        grid-template-columns: 1fr auto;
        gap: 15px;
        margin-bottom: 20px;
    }

    .input-group {
        display: flex;
        flex-direction: column;
    }

    .input-group label {
        color: #1d3557;
        font-weight: 600;
        margin-bottom: 5px;
        font-size: 14px;
    }

    .input-group input {
        padding: 12px;
        border: 2px solid #e0e0e0;
        border-radius: 8px;
        font-size: 14px;
        transition: border-color 0.3s;
    }

    .input-group input:focus {
        outline: none;
        border-color: #457b9d;
    }

    .input-group input:disabled {
        background-color: #f5f5f5;
        cursor: not-allowed;
    }

    .btn-buscar {
        background: linear-gradient(135deg, #2196F3 0%, #1976D2 100%);
        color: white;
        border: none;
        padding: 12px 30px;
        border-radius: 8px;
        cursor: pointer;
        font-size: 14px;
        font-weight: bold;
        transition: all 0.3s;
        height: fit-content;
        align-self: flex-end;
    }

    .btn-buscar:hover {
        transform: translateY(-2px);
        box-shadow: 0 4px 12px rgba(33, 150, 243, 0.3);
    }

    .datos-estudiante {
        display: grid;
        grid-template-columns: repeat(3, 1fr);
        gap: 20px;
        margin-top: 20px;
    }

    .cuestionarios-table {
        width: 100%;
        border-collapse: collapse;
        margin-top: 15px;
    }

    .cuestionarios-table thead {
        background: linear-gradient(135deg, #1d3557 0%, #457b9d 100%);
        color: white;
    }

    .cuestionarios-table th {
        padding: 12px;
        text-align: left;
        font-weight: 600;
        font-size: 14px;
    }

    .cuestionarios-table td {
        padding: 12px;
        border-bottom: 1px solid #e0e0e0;
        font-size: 14px;
    }

    .cuestionarios-table tbody tr:hover {
        background-color: #f0f8ff;
    }

    .checkbox-cell {
        text-align: center;
        width: 60px;
    }

    .checkbox-cell input[type="checkbox"] {
        width: 20px;
        height: 20px;
        cursor: pointer;
    }

    .puntaje-input {
        width: 100px;
        padding: 8px;
        border: 2px solid #e0e0e0;
        border-radius: 6px;
        font-size: 14px;
        text-align: center;
    }

    .puntaje-input:disabled {
        background-color: #f5f5f5;
        cursor: not-allowed;
    }

    .puntaje-input:enabled {
        border-color: #4CAF50;
        background-color: #f0fff4;
    }

    .observaciones-group {
        margin-top: 20px;
    }

    .observaciones-group label {
        color: #1d3557;
        font-weight: 600;
        margin-bottom: 8px;
        display: block;
        font-size: 14px;
    }

    .observaciones-group textarea {
        width: 100%;
        min-height: 150px;
        padding: 12px;
        border: 2px solid #e0e0e0;
        border-radius: 8px;
        font-size: 14px;
        font-family: inherit;
        resize: vertical;
        transition: border-color 0.3s;
    }

    .observaciones-group textarea:focus {
        outline: none;
        border-color: #457b9d;
    }

    .form-actions {
        display: flex;
        gap: 15px;
        justify-content: flex-end;
        margin-top: 30px;
    }

    .btn-cancelar {
        background: #f5f5f5;
        color: #666;
        border: 2px solid #e0e0e0;
        padding: 12px 30px;
        border-radius: 8px;
        cursor: pointer;
        font-size: 14px;
        font-weight: bold;
        transition: all 0.3s;
    }

    .btn-cancelar:hover {
        background: #e0e0e0;
    }

    .btn-generar {
        background: linear-gradient(135deg, #4CAF50 0%, #45a049 100%);
        color: white;
        border: none;
        padding: 12px 40px;
        border-radius: 8px;
        cursor: pointer;
        font-size: 16px;
        font-weight: bold;
        transition: all 0.3s;
        box-shadow: 0 4px 15px rgba(76, 175, 80, 0.3);
    }

    .btn-generar:hover {
        transform: translateY(-2px);
        box-shadow: 0 6px 20px rgba(76, 175, 80, 0.4);
    }

    .info-badge {
        display: inline-block;
        background: #e3f2fd;
        color: #1976d2;
        padding: 4px 12px;
        border-radius: 12px;
        font-size: 12px;
        font-weight: 600;
        margin-right: 5px;
    }

    .rango-badge {
        display: inline-block;
        background: #fff3cd;
        color: #856404;
        padding: 4px 12px;
        border-radius: 12px;
        font-size: 12px;
        font-weight: 600;
    }

    .alert-info {
        background: rgba(255, 255, 255, 0.95);
        border-left: 4px solid #2196F3;
        padding: 15px 20px;
        border-radius: 8px;
        margin-bottom: 20px;
        color: #1565c0;
        font-size: 14px;
        box-shadow: 0 4px 15px rgba(0, 0, 0, 0.1);
    }

    .estudiante-card {
        background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
        color: white;
        padding: 20px;
        border-radius: 12px;
        margin-bottom: 20px;
        display: none;
        box-shadow: 0 4px 15px rgba(0, 0, 0, 0.2);
    }

    .estudiante-card.active {
        display: block;
    }

    .estudiante-card h3 {
        margin: 0 0 10px 0;
        font-size: 20px;
    }

    .estudiante-card p {
        margin: 5px 0;
        opacity: 0.95;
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
</style>

<div class="reporte-container">
    <a href="normal.php?page=registro_reportes" class="btn-volver">← Volver</a>

    <div class="page-header">
        <h1 class="page-title">📝 Ingreso de Reporte de Análisis</h1>
        <p class="page-subtitle">Complete todos los campos para generar un reporte psicológico completo</p>
    </div>

    <div class="alert-info">
        ℹ️ <strong>Instrucciones:</strong> Busque al estudiante por DNI, seleccione los cuestionarios aplicados e ingrese los puntajes obtenidos dentro del rango permitido.
    </div>

    <!-- Sección 1: Datos del Estudiante -->
    <div class="form-section">
        <h2 class="section-title">
            👤 Datos del Estudiante
        </h2>

        <div class="busqueda-estudiante">
            <div class="input-group">
                <label>DNI del Estudiante *</label>
                <input type="text" id="dni-busqueda" placeholder="Ingrese el DNI..." maxlength="20">
            </div>
            <button class="btn-buscar" onclick="buscarEstudiante()">
                🔍 Buscar
            </button>
        </div>

        <div class="estudiante-card" id="estudiante-card">
            <h3 id="estudiante-nombre">-</h3>
            <p><strong>DNI:</strong> <span id="estudiante-dni">-</span></p>
            <p><strong>Edad:</strong> <span id="estudiante-edad">-</span> | <strong>Grado:</strong> <span id="estudiante-grado">-</span></p>
        </div>

        <div class="datos-estudiante">
            <div class="input-group">
                <label>Nombres Completos</label>
                <input type="text" id="estudiante-nombres" disabled placeholder="Se completará automáticamente">
            </div>
            <div class="input-group">
                <label>Fecha de Nacimiento</label>
                <input type="date" id="estudiante-fecha" disabled>
            </div>
            <div class="input-group">
                <label>Género</label>
                <input type="text" id="estudiante-genero" disabled placeholder="Se completará automáticamente">
            </div>
            <div class="input-group">
                <label>Grado</label>
                <input type="text" id="estudiante-grado-input" disabled placeholder="Se completará automáticamente">
            </div>
            <div class="input-group">
                <label>Sección</label>
                <input type="text" id="estudiante-seccion" disabled placeholder="Se completará automáticamente">
            </div>
            <div class="input-group">
                <label>Teléfono</label>
                <input type="text" id="estudiante-telefono" disabled placeholder="Se completará automáticamente">
            </div>
        </div>
        <input type="hidden" id="student-id" value="">
    </div>

    <!-- Sección 2: Cuestionarios Aplicados -->
    <div class="form-section">
        <h2 class="section-title">
            📋 Cuestionarios Aplicados y Puntajes
        </h2>

        <table class="cuestionarios-table">
            <thead>
                <tr>
                    <th class="checkbox-cell">✓</th>
                    <th>Cuestionario</th>
                    <th style="text-align: center;">N° Preguntas</th>
                    <th style="text-align: center;">Rango de Puntaje</th>
                    <th style="text-align: center;">Puntaje Obtenido</th>
                </tr>
            </thead>
            <tbody>
                <?php if (count($cuestionarios) > 0): ?>
                    <?php foreach ($cuestionarios as $cuest): ?>
                    <tr>
                        <td class="checkbox-cell">
                            <input type="checkbox" 
                                   class="cuestionario-check" 
                                   data-id="<?= $cuest['id'] ?>"
                                   data-rango="<?= htmlspecialchars($cuest['rango']) ?>"
                                   onchange="togglePuntaje(this, <?= $cuest['id'] ?>)">
                        </td>
                        <td>
                            <strong><?= htmlspecialchars($cuest['nombre']) ?></strong>
                        </td>
                        <td style="text-align: center;">
                            <span class="info-badge"><?= $cuest['preguntas'] ?> preguntas</span>
                        </td>
                        <td style="text-align: center;">
                            <span class="rango-badge"><?= htmlspecialchars($cuest['rango'] ?? 'N/A') ?></span>
                        </td>
                        <td style="text-align: center;">
                            <input type="number" 
                                   class="puntaje-input" 
                                   id="puntaje-<?= $cuest['id'] ?>"
                                   placeholder="0"
                                   step="0.01"
                                   disabled>
                        </td>
                    </tr>
                    <?php endforeach; ?>
                <?php else: ?>
                    <tr>
                        <td colspan="5" style="text-align: center; padding: 30px; color: #999;">
                            No hay cuestionarios activos disponibles
                        </td>
                    </tr>
                <?php endif; ?>
            </tbody>
        </table>
    </div>

    <!-- Sección 2.5: Factores Contextuales -->
<div class="form-section">
    <h2 class="section-title">
        📊 Factores Contextuales del Estudiante
    </h2>
    
    <div class="datos-estudiante">
        <div class="input-group">
            <label>Rendimiento Académico (0-20) *</label>
            <input type="number" 
                   id="rendimiento" 
                   placeholder="Promedio académico" 
                   min="0" 
                   max="20" 
                   step="0.1"
                   required>
            <small style="color: #666; font-size: 12px;">Promedio de notas del estudiante</small>
        </div>
        
        <div class="input-group">
            <label>Asistencia (0-100%) *</label>
            <input type="number" 
                   id="asistencia" 
                   placeholder="Porcentaje de asistencia" 
                   min="0" 
                   max="100" 
                   step="0.1"
                   required>
            <small style="color: #666; font-size: 12px;">Porcentaje de asistencia a clases</small>
        </div>
        
        <div class="input-group">
            <label>Nivel de Aislamiento Social (1-5) *</label>
            <input type="number" 
                   id="aislamiento" 
                   placeholder="Escala 1-5" 
                   min="1" 
                   max="5" 
                   step="1"
                   required>
            <small style="color: #666; font-size: 12px;">1=Muy sociable, 5=Muy aislado</small>
        </div>
    </div>
</div>

    <!-- Sección 3: Observaciones -->
    <div class="form-section">
        <h2 class="section-title">
            💭 Observaciones y Comentarios
        </h2>

        <div class="observaciones-group">
            <label>Observaciones Clínicas *</label>
            <textarea 
                id="observaciones" 
                placeholder="Ingrese las observaciones clínicas, hallazgos importantes, recomendaciones, etc..."
                style="width: 100%; min-height: 150px; padding: 12px; border: 2px solid #e0e0e0; border-radius: 8px; font-size: 14px; font-family: inherit; resize: vertical;"
            ></textarea>
        </div>
    </div>

    <!-- Botones de Acción -->
    <div class="form-actions">
        <button class="btn-generar" onclick="generarReporte()">
            ✓ Generar Reporte
        </button>
    </div>
</div>

<script>
    let estudianteSeleccionado = null;

    // Buscar estudiante por DNI usando AJAX
    function buscarEstudiante() {
        const dni = document.getElementById('dni-busqueda').value.trim();
        
        if (!dni) {
            alert('Por favor, ingrese un DNI');
            return;
        }

        // Petición AJAX a la BD
        fetch('buscar_estudiante.php', {
            method: 'POST',
            headers: {
                'Content-Type': 'application/x-www-form-urlencoded',
            },
            body: 'dni=' + encodeURIComponent(dni)
        })
        .then(response => response.json())
        .then(data => {
            if (data.success) {
                estudianteSeleccionado = data.estudiante;
                
                // Calcular edad
                const birthDate = new Date(data.estudiante.birth_date);
                const today = new Date();
                let age = today.getFullYear() - birthDate.getFullYear();
                const monthDiff = today.getMonth() - birthDate.getMonth();
                if (monthDiff < 0 || (monthDiff === 0 && today.getDate() < birthDate.getDate())) {
                    age--;
                }

                // Traducir género
                const generos = {
                    'male': 'Masculino',
                    'female': 'Femenino',
                    'other': 'Otro'
                };

                // Llenar formulario
                document.getElementById('student-id').value = data.estudiante.student_id;
                document.getElementById('estudiante-nombres').value = data.estudiante.first_name + ' ' + data.estudiante.last_name;
                document.getElementById('estudiante-fecha').value = data.estudiante.birth_date;
                document.getElementById('estudiante-genero').value = generos[data.estudiante.gender] || data.estudiante.gender;
                document.getElementById('estudiante-grado-input').value = data.estudiante.grade;
                document.getElementById('estudiante-seccion').value = data.estudiante.section || 'N/A';
                document.getElementById('estudiante-telefono').value = data.estudiante.phone || 'N/A';

                // Mostrar card de resumen
                document.getElementById('estudiante-nombre').textContent = data.estudiante.first_name + ' ' + data.estudiante.last_name;
                document.getElementById('estudiante-dni').textContent = dni;
                document.getElementById('estudiante-edad').textContent = age + ' años';
                document.getElementById('estudiante-grado').textContent = data.estudiante.grade + (data.estudiante.section ? ' - ' + data.estudiante.section : '');
                document.getElementById('estudiante-card').classList.add('active');

            } else {
                alert('No se encontró ningún estudiante con el DNI: ' + dni);
                limpiarFormulario();
            }
        })
        .catch(error => {
            console.error('Error:', error);
            alert('Error al buscar estudiante. Por favor, intente nuevamente.');
        });
    }

    function togglePuntaje(checkbox, id) {
        const puntajeInput = document.getElementById('puntaje-' + id);
        puntajeInput.disabled = !checkbox.checked;
        if (!checkbox.checked) {
            puntajeInput.value = '';
        } else {
            // Establecer min y max según el rango
            const rango = checkbox.dataset.rango;
            if (rango && rango !== 'N/A') {
                const [min, max] = rango.split('-').map(Number);
                puntajeInput.min = min;
                puntajeInput.max = max;
            }
        }
    }

    function generarReporte() {
    // Validar estudiante
    if (!estudianteSeleccionado) {
        alert('Por favor, busque y seleccione un estudiante');
        return;
    }

    // Validar cuestionarios seleccionados
    const cuestionariosSeleccionados = [];
    const checkboxes = document.querySelectorAll('.cuestionario-check:checked');
    
    if (checkboxes.length === 0) {
        alert('Por favor, seleccione al menos un cuestionario');
        return;
    }

    // Validar puntajes
    let puntajesValidos = true;
    let errorMessage = '';
    
    checkboxes.forEach(checkbox => {
        const id = checkbox.dataset.id;
        const puntajeInput = document.getElementById('puntaje-' + id);
        const puntaje = puntajeInput.value;
        
        if (!puntaje || puntaje === '') {
            puntajesValidos = false;
            errorMessage = 'Por favor, ingrese el puntaje para todos los cuestionarios seleccionados';
        } else {
            const puntajeNum = parseFloat(puntaje);
            const min = parseFloat(puntajeInput.min);
            const max = parseFloat(puntajeInput.max);
            
            if (!isNaN(min) && !isNaN(max) && (puntajeNum < min || puntajeNum > max)) {
                puntajesValidos = false;
                errorMessage = `El puntaje debe estar entre ${min} y ${max}`;
            } else {
                cuestionariosSeleccionados.push({
                    id: id,
                    puntaje: puntajeNum
                });
            }
        }
    });

    if (!puntajesValidos) {
        alert(errorMessage);
        return;
    }

    // Validar factores contextuales
    const rendimiento = document.getElementById('rendimiento').value;
    const asistencia = document.getElementById('asistencia').value;
    const aislamiento = document.getElementById('aislamiento').value;
    
    if (!rendimiento || !asistencia || !aislamiento) {
        alert('Por favor, complete todos los factores contextuales');
        return;
    }

    // Validar observaciones
    const observaciones = document.getElementById('observaciones').value.trim();
    if (!observaciones) {
        alert('Por favor, ingrese las observaciones clínicas');
        return;
    }

    // Mostrar indicador de carga
    const btnGenerar = document.querySelector('.btn-generar');
    const textoOriginal = btnGenerar.innerHTML;
    btnGenerar.innerHTML = '⏳ Generando análisis...';
    btnGenerar.disabled = true;

    // Enviar datos al servidor
    const formData = new FormData();
    formData.append('student_id', document.getElementById('student-id').value);
    formData.append('cuestionarios', JSON.stringify(cuestionariosSeleccionados));
    formData.append('observaciones', observaciones);
    formData.append('rendimiento', rendimiento);
    formData.append('asistencia', asistencia);
    formData.append('aislamiento', aislamiento);

    fetch('guardar_reporte.php', {
        method: 'POST',
        body: formData
    })
    .then(response => response.json())
    .then(data => {
        if (data.success) {
            alert('✅ Reporte generado exitosamente\n\n' +
                  `📊 Nivel de Riesgo: ${data.ml_analisis.nivel_riesgo}\n` +
                  `🔍 Estado: ${data.ml_analisis.estado}\n` +
                  `⚠️ Trastornos detectados: ${data.ml_analisis.trastornos_detectados}`);
            window.location.href = 'normal.php?page=registro_reportes';
        } else {
            alert('❌ Error al generar reporte: ' + data.message);
            btnGenerar.innerHTML = textoOriginal;
            btnGenerar.disabled = false;
        }
    })
    .catch(error => {
        console.error('Error:', error);
        alert('❌ Error al generar reporte. Por favor, intente nuevamente.');
        btnGenerar.innerHTML = textoOriginal;
        btnGenerar.disabled = false;
    });
}
</script>

</body>
</html>