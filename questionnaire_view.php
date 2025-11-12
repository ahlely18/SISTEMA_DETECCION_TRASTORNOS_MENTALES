<?php
require_once 'config.php';
checkRole('admin');

$id = isset($_GET['id']) ? (int)$_GET['id'] : 0;

$db = getDB();
$stmt = $db->prepare("
    SELECT q.*, u.username as created_by_name 
    FROM questionnaires q 
    LEFT JOIN users u ON q.created_by = u.user_id 
    WHERE q.questionnaire_id = ?
");
$stmt->bind_param("i", $id);
$stmt->execute();
$result = $stmt->get_result();
$questionnaire = $result->fetch_assoc();

if (!$questionnaire) {
    echo "Cuestionario no encontrado";
    exit();
}

$stmt->close();
$db->close();
?>
<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <title>Detalle Cuestionario</title>
    <style>
        * {
            margin: 0;
            padding: 0;
            box-sizing: border-box;
        }

        body {
            min-height: 100vh;
            display: flex;
            justify-content: center;
            align-items: center;
            background: linear-gradient(135deg, #1d3557 0%, #457b9d 100%);
            font-family: 'Arial', sans-serif;
            padding: 20px;
        }

        .detail-container {
            background-color: #ffffff;
            padding: 40px 35px;
            border-radius: 20px;
            box-shadow: 0 20px 60px rgba(0,0,0,0.3);
            width: 100%;
            max-width: 700px;
            position: relative;
            animation: slideIn 0.4s ease-out;
        }

        @keyframes slideIn {
            from {
                opacity: 0;
                transform: translateY(-30px);
            }
            to {
                opacity: 1;
                transform: translateY(0);
            }
        }

        h1 {
            text-align: center;
            color: #1d3557;
            font-size: 28px;
            margin-bottom: 25px;
            display: flex;
            align-items: center;
            justify-content: center;
            gap: 10px;
        }

        .detail-item {
            background-color: #f8f9fa;
            border: 2px solid #e0e0e0;
            border-radius: 10px;
            padding: 14px 18px;
            margin-bottom: 15px;
        }

        .detail-item strong {
            color: #1d3557;
            font-weight: 600;
            display: inline-block;
            min-width: 160px;
        }

        .status-badge {
            padding: 6px 14px;
            border-radius: 12px;
            font-size: 13px;
            font-weight: bold;
            display: inline-block;
            text-align: center;
        }

        .status-active {
            background-color: #4CAF50;
            color: white;
        }

        .status-inactive {
            background-color: #e63946;
            color: white;
        }

        .description-section {
            margin-top: 25px;
        }

        .description-section strong {
            color: #457b9d;
            font-size: 16px;
            display: block;
            margin-bottom: 8px;
        }

        .description-box {
            background-color: #f8f9fa;
            border: 2px solid #e0e0e0;
            padding: 16px;
            border-radius: 10px;
            line-height: 1.6;
            color: #333;
        }

        .back-btn {
            display: inline-flex;
            align-items: center;
            gap: 8px;
            background-color: #f0f4f2;
            color: #1d3557;
            text-decoration: none;
            font-weight: 600;
            padding: 12px 20px;
            border-radius: 10px;
            margin-top: 30px;
            justify-content: center;
        }

        .info-box {
            background-color: #e3f2fd;
            border-left: 4px solid #457b9d;
            padding: 12px 16px;
            border-radius: 8px;
            font-size: 13px;
            color: #1d3557;
            margin-bottom: 20px;
        }
    </style>
</head>
<body>
    <div class="detail-container">
        <h1>📄 Detalle del Cuestionario</h1>

        <div class="info-box">
            ℹ️ Información detallada del cuestionario seleccionado
        </div>

        <div class="detail-item">
            <strong>ID:</strong> <?php echo htmlspecialchars($questionnaire['questionnaire_id']); ?>
        </div>
        
        <div class="detail-item">
            <strong>Título:</strong> <?php echo htmlspecialchars($questionnaire['title']); ?>
        </div>
        
        <div class="detail-item">
            <strong>Versión:</strong> <?php echo htmlspecialchars($questionnaire['version']); ?>
        </div>
        
        <div class="detail-item">
            <strong>Estado:</strong> 
            <span class="status-badge <?php echo $questionnaire['is_active'] ? 'status-active' : 'status-inactive'; ?>">
                <?php echo $questionnaire['is_active'] ? 'Activo' : 'Inactivo'; ?>
            </span>
        </div>
        
        <div class="detail-item">
            <strong>Creado por:</strong> <?php echo htmlspecialchars($questionnaire['created_by_name'] ?? 'N/A'); ?>
        </div>
        
        <div class="detail-item">
            <strong>Fecha de creación:</strong> <?php echo date('d/m/Y H:i', strtotime($questionnaire['created_at'])); ?>
        </div>
        
        <?php if (!empty($questionnaire['description'])): ?>
        <div class="description-section">
            <strong>Descripción:</strong>
            <div class="description-box">
                <?php echo nl2br(htmlspecialchars($questionnaire['description'])); ?>
            </div>
        </div>
        <?php endif; ?>
        
        <a href="admin.php" class="back-btn">← Volver al Panel</a>
    </div>
</body>
</html>
