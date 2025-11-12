<?php
require_once 'config.php';
checkRole('psychologist');

// Incluir TCPDF
require_once('tcpdf/tcpdf.php');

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

if (!$stmt) {
    die("Error en la consulta SQL principal: " . $conn->error);
}

$stmt->bind_param('i', $result_id);
$stmt->execute();
$result = $stmt->get_result();

if ($result->num_rows === 0) {
    die("No se encontró el reporte con ID: " . $result_id);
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

if (!$stmt_tras) {
    die("Error en la consulta de trastornos: " . $conn->error);
}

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

// Crear PDF
class ReportePDF extends TCPDF {
    public function Header() {
        // Logo o encabezado
        $this->SetFont('helvetica', 'B', 16);
        $this->SetTextColor(29, 53, 87);
        $this->Cell(0, 10, 'REPORTE DE ANÁLISIS PSICOLÓGICO', 0, 1, 'C');
        
        $this->SetFont('helvetica', '', 10);
        $this->SetTextColor(100, 100, 100);
        $this->Cell(0, 5, 'I.E.P. Príncipe de Asturias', 0, 1, 'C');
        
        $this->Ln(5);
        $this->SetDrawColor(29, 53, 87);
        $this->SetLineWidth(0.5);
        $this->Line(15, $this->GetY(), 195, $this->GetY());
        $this->Ln(3);
    }
    
    public function Footer() {
        $this->SetY(-15);
        $this->SetFont('helvetica', 'I', 8);
        $this->SetTextColor(150, 150, 150);
        $this->Cell(0, 10, 'Página ' . $this->getAliasNumPage() . ' de ' . $this->getAliasNbPages(), 0, 0, 'C');
    }
}

$pdf = new ReportePDF(PDF_PAGE_ORIENTATION, PDF_UNIT, PDF_PAGE_FORMAT, true, 'UTF-8', false);

// Configuración del documento
$pdf->SetCreator('Sistema de Análisis Psicológico');
$pdf->SetAuthor('I.E.P. Príncipe de Asturias');
$pdf->SetTitle('Reporte #' . str_pad($result_id, 4, '0', STR_PAD_LEFT));
$pdf->SetSubject('Análisis Psicológico');

// Configuración de márgenes
$pdf->SetMargins(15, 35, 15);
$pdf->SetHeaderMargin(10);
$pdf->SetFooterMargin(10);
$pdf->SetAutoPageBreak(TRUE, 20);

$pdf->AddPage();

// Información del reporte
$pdf->SetFont('helvetica', '', 9);
$pdf->SetTextColor(100, 100, 100);

$info_html = '
<table cellpadding="4" style="border: 1px solid #ddd;">
    <tr>
        <td width="25%" style="background-color: #f8f9fa; font-weight: bold;">N° de Reporte:</td>
        <td width="25%">#' . str_pad($result_id, 4, '0', STR_PAD_LEFT) . '</td>
        <td width="25%" style="background-color: #f8f9fa; font-weight: bold;">Fecha de Evaluación:</td>
        <td width="25%">' . date('d/m/Y', strtotime($reporte['assessment_date'])) . '</td>
    </tr>
    <tr>
        <td style="background-color: #f8f9fa; font-weight: bold;">Psicólogo(a):</td>
        <td colspan="3">' . htmlspecialchars($reporte['psych_first_name'] . ' ' . $reporte['psych_last_name']) . '</td>
    </tr>
</table>
';

$pdf->writeHTML($info_html, true, false, true, false, '');
$pdf->Ln(8);

// Sección 1: Datos del Estudiante
$pdf->SetFont('helvetica', 'B', 14);
$pdf->SetTextColor(29, 53, 87);
$pdf->Cell(0, 8, '1. DATOS DEL ESTUDIANTE', 0, 1, 'L');
$pdf->Ln(2);

$pdf->SetFont('helvetica', '', 9);
$pdf->SetTextColor(60, 60, 60);

$estudiante_html = '
<table cellpadding="4" style="border: 1px solid #ddd;">
    <tr>
        <td width="30%" style="background-color: #f8f9fa; font-weight: bold;">Apellidos y Nombres:</td>
        <td width="70%">' . htmlspecialchars($reporte['first_name'] . ' ' . $reporte['last_name']) . '</td>
    </tr>
    <tr>
        <td style="background-color: #f8f9fa; font-weight: bold;">DNI:</td>
        <td>' . htmlspecialchars($reporte['dni']) . '</td>
    </tr>
    <tr>
        <td style="background-color: #f8f9fa; font-weight: bold;">Fecha de Nacimiento:</td>
        <td>' . date('d/m/Y', strtotime($reporte['birth_date'])) . ' (' . $edad . ' años)</td>
    </tr>
    <tr>
        <td style="background-color: #f8f9fa; font-weight: bold;">Género:</td>
        <td>' . $genero . '</td>
    </tr>
    <tr>
        <td style="background-color: #f8f9fa; font-weight: bold;">Grado y Sección:</td>
        <td>' . htmlspecialchars($reporte['grade']) . ' - ' . htmlspecialchars($reporte['section'] ?? 'N/A') . '</td>
    </tr>
    <tr>
        <td style="background-color: #f8f9fa; font-weight: bold;">Teléfono de Contacto:</td>
        <td>' . htmlspecialchars($reporte['phone'] ?? 'No registrado') . '</td>
    </tr>
</table>
';

$pdf->writeHTML($estudiante_html, true, false, true, false, '');
$pdf->Ln(8);

// Sección 2: Resultados de Evaluación
$pdf->SetFont('helvetica', 'B', 14);
$pdf->SetTextColor(29, 53, 87);
$pdf->Cell(0, 8, '2. RESULTADOS DE EVALUACIÓN', 0, 1, 'L');
$pdf->Ln(2);

// Determinar color según nivel de riesgo
$color_riesgo = '#28a745'; // Verde por defecto
$texto_riesgo = $reporte['nivel_riesgo'];
switch($texto_riesgo) {
    case 'Crítico':
        $color_riesgo = '#dc3545';
        break;
    case 'Alto':
        $color_riesgo = '#fd7e14';
        break;
    case 'Medio':
        $color_riesgo = '#ffc107';
        break;
    case 'Bajo':
        $color_riesgo = '#28a745';
        break;
}

$pdf->SetFont('helvetica', '', 9);
$resultados_html = '
<table cellpadding="6" style="border: 1px solid #ddd;">
    <tr>
        <td width="40%" style="background-color: #f8f9fa; font-weight: bold;">Nivel de Riesgo Identificado:</td>
        <td width="60%" style="color: ' . $color_riesgo . '; font-weight: bold; font-size: 11pt;">' . htmlspecialchars($texto_riesgo) . '</td>
    </tr>
    <tr>
        <td style="background-color: #f8f9fa; font-weight: bold;">Estado Clínico:</td>
        <td style="font-weight: bold;">' . htmlspecialchars($reporte['estado_deteccion']) . '</td>
    </tr>
    <tr>
        <td style="background-color: #f8f9fa; font-weight: bold;">Puntuación Global Normalizada:</td>
        <td>' . number_format($reporte['puntuacion_global'], 4) . '</td>
    </tr>
    <tr>
        <td style="background-color: #f8f9fa; font-weight: bold;">Confianza del Análisis:</td>
        <td>' . number_format($reporte['confianza'] * 100, 1) . '%</td>
    </tr>
    <tr>
        <td style="background-color: #f8f9fa; font-weight: bold;">Modelo de Análisis:</td>
        <td>' . htmlspecialchars($reporte['modelo_version']) . '</td>
    </tr>
</table>
';

$pdf->writeHTML($resultados_html, true, false, true, false, '');
$pdf->Ln(4);

// Descripción del estado
$pdf->SetFont('helvetica', 'I', 9);
$pdf->SetTextColor(60, 60, 60);
$pdf->MultiCell(0, 5, 'Descripción: ' . htmlspecialchars($reporte['descripcion_estado']), 0, 'L', false, 1);
$pdf->Ln(6);

// Sección 3: Instrumentos Aplicados
$pdf->SetFont('helvetica', 'B', 14);
$pdf->SetTextColor(29, 53, 87);
$pdf->Cell(0, 8, '3. INSTRUMENTOS APLICADOS Y PUNTAJES', 0, 1, 'L');
$pdf->Ln(2);

$pdf->SetFont('helvetica', '', 9);
$pdf->SetTextColor(60, 60, 60);

$instrumentos_html = '<table cellpadding="4" style="border: 1px solid #ddd;">
    <thead>
        <tr style="background-color: #1d3557; color: white; font-weight: bold;">
            <th width="60%" align="left">Instrumento</th>
            <th width="20%" align="center">Puntaje</th>
            <th width="20%" align="center">Rango</th>
        </tr>
    </thead>
    <tbody>';

$instrumentos = [
    ['PHQ9_score', 'PHQ-9 (Depresión)', '0-27'],
    ['GAD7_score', 'GAD-7 (Ansiedad)', '0-21'],
    ['BDI_II_score', 'BDI-II (Inventario de Depresión)', '0-63'],
    ['BAI_score', 'BAI (Inventario de Ansiedad)', '0-63'],
    ['EAT26_score', 'EAT-26 (Trastornos Alimentarios)', '0-78'],
    ['BULIT_R_score', 'BULIT-R (Bulimia)', '28-140'],
    ['GHQ28_score', 'GHQ-28 (Salud Mental General)', '0-84']
];

$count = 0;
foreach ($instrumentos as $inst) {
    if ($reporte[$inst[0]] !== null) {
        $bg = $count % 2 == 0 ? '#ffffff' : '#f8f9fa';
        $instrumentos_html .= '
        <tr style="background-color: ' . $bg . ';">
            <td>' . $inst[1] . '</td>
            <td align="center"><strong>' . $reporte[$inst[0]] . '</strong></td>
            <td align="center">' . $inst[2] . '</td>
        </tr>';
        $count++;
    }
}

$instrumentos_html .= '</tbody></table>';

$pdf->writeHTML($instrumentos_html, true, false, true, false, '');
$pdf->Ln(8);

// Factores Contextuales
$pdf->SetFont('helvetica', 'B', 12);
$pdf->SetTextColor(29, 53, 87);
$pdf->Cell(0, 6, '3.1 Factores Contextuales', 0, 1, 'L');
$pdf->Ln(2);

$pdf->SetFont('helvetica', '', 9);
$factores_html = '
<table cellpadding="4" style="border: 1px solid #ddd;">
    <tr style="background-color: #f8f9fa;">
        <td width="50%" style="font-weight: bold;">Rendimiento Académico:</td>
        <td width="50%">' . number_format($reporte['rendimiento'], 2) . ' / 20</td>
    </tr>
    <tr>
        <td style="font-weight: bold;">Porcentaje de Asistencia:</td>
        <td>' . number_format($reporte['asistencia'], 1) . '%</td>
    </tr>
    <tr style="background-color: #f8f9fa;">
        <td style="font-weight: bold;">Nivel de Aislamiento Social:</td>
        <td>' . $reporte['aislamiento_social'] . ' / 5 (1=Muy sociable, 5=Muy aislado)</td>
    </tr>
</table>
';

$pdf->writeHTML($factores_html, true, false, true, false, '');
$pdf->Ln(8);

// Sección 4: Trastornos Detectados
$pdf->SetFont('helvetica', 'B', 14);
$pdf->SetTextColor(29, 53, 87);
$pdf->Cell(0, 8, '4. HALLAZGOS CLÍNICOS', 0, 1, 'L');
$pdf->Ln(2);

if (count($trastornos) > 0) {
    $pdf->SetFont('helvetica', '', 9);
    
    $trastornos_html = '<table cellpadding="5" style="border: 1px solid #ddd;">
        <thead>
            <tr style="background-color: #1d3557; color: white; font-weight: bold;">
                <th width="50%" align="left">Trastorno Identificado</th>
                <th width="25%" align="center">Severidad</th>
                <th width="25%" align="center">Confianza</th>
            </tr>
        </thead>
        <tbody>';
    
    $count = 0;
    foreach ($trastornos as $tras) {
        $bg = $count % 2 == 0 ? '#ffffff' : '#f8f9fa';
        $color_sev = '#28a745';
        switch($tras['severidad']) {
            case 'Severa':
                $color_sev = '#dc3545';
                break;
            case 'Moderada':
                $color_sev = '#ffc107';
                break;
            case 'Leve':
                $color_sev = '#28a745';
                break;
        }
        
        $trastornos_html .= '
        <tr style="background-color: ' . $bg . ';">
            <td>' . htmlspecialchars($tras['trastorno']) . '</td>
            <td align="center" style="color: ' . $color_sev . '; font-weight: bold;">' . htmlspecialchars($tras['severidad']) . '</td>
            <td align="center">' . number_format($tras['confianza'] * 100, 0) . '%</td>
        </tr>';
        $count++;
    }
    
    $trastornos_html .= '</tbody></table>';
    
    $pdf->writeHTML($trastornos_html, true, false, true, false, '');
} else {
    $pdf->SetFont('helvetica', 'I', 10);
    $pdf->SetTextColor(100, 100, 100);
    $pdf->MultiCell(0, 5, 'No se detectaron indicadores significativos de trastornos psicológicos. Los resultados de las evaluaciones se encuentran dentro de rangos considerados normales.', 1, 'L', false, 1);
}

$pdf->Ln(8);

// Sección 5: Observaciones Clínicas
$pdf->SetFont('helvetica', 'B', 14);
$pdf->SetTextColor(29, 53, 87);
$pdf->Cell(0, 8, '5. OBSERVACIONES CLÍNICAS DEL PROFESIONAL', 0, 1, 'L');
$pdf->Ln(2);

$pdf->SetFont('helvetica', '', 9);
$pdf->SetTextColor(60, 60, 60);
$pdf->MultiCell(0, 5, $reporte['observaciones'], 1, 'J', false, 1);

$pdf->Ln(10);

// Nota al pie
$pdf->SetFont('helvetica', 'I', 8);
$pdf->SetTextColor(120, 120, 120);
$nota = 'NOTA: Este reporte ha sido generado mediante el análisis de instrumentos psicológicos estandarizados y procesado con algoritmos de aprendizaje automático (' . htmlspecialchars($reporte['modelo_version']) . '). Los resultados deben ser interpretados por un profesional de salud mental calificado y no constituyen un diagnóstico definitivo por sí solos.';
$pdf->MultiCell(0, 4, $nota, 0, 'L', false, 1);

$pdf->Ln(8);

// Firma del psicólogo
$pdf->SetDrawColor(29, 53, 87);
$pdf->Line(120, $pdf->GetY(), 180, $pdf->GetY());
$pdf->Ln(2);

$pdf->SetFont('helvetica', 'B', 10);
$pdf->SetTextColor(29, 53, 87);
$pdf->Cell(0, 5, htmlspecialchars($reporte['psych_first_name'] . ' ' . $reporte['psych_last_name']), 0, 1, 'R');


// Salida del PDF
$pdf->Output('Reporte_' . str_pad($result_id, 4, '0', STR_PAD_LEFT) . '_' . $reporte['dni'] . '.pdf', 'D');
?>