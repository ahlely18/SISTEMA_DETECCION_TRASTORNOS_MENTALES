<?php
require_once 'config.php';
checkRole('admin');

$id = isset($_GET['id']) ? (int)$_GET['id'] : 0;

$db = getDB();
$stmt = $db->prepare("
    SELECT p.*, u.username 
    FROM psychologists p 
    JOIN users u ON p.user_id = u.user_id 
    WHERE p.psychologist_id = ?
");
$stmt->bind_param("i", $id);
$stmt->execute();
$result = $stmt->get_result();
$psy = $result->fetch_assoc();

if (!$psy) {
    echo "Psicólogo no encontrado";
    exit();
}

$stmt->close();
$db->close();
?>
<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <title>Detalle Psicólogo</title>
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
            min-width: 180px;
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
    </style>
</head>
<body>
    <div class="detail-container">
        <h1>🧠 Detalle del Psicólogo</h1>

        <div class="info-box">
            ℹ️ Información detallada del psicólogo seleccionado
        </div>

        <div class="detail-item">
            <strong>Usuario:</strong> <?php echo htmlspecialchars($psy['username']); ?>
        </div>

        <div class="detail-item">
            <strong>Nombre:</strong> <?php echo htmlspecialchars($psy['first_name']); ?>
        </div>

        <div class="detail-item">
            <strong>Apellido:</strong> <?php echo htmlspecialchars($psy['last_name']); ?>
        </div>

        <div class="detail-item">
            <strong>Teléfono:</strong> <?php echo htmlspecialchars($psy['phone']); ?>
        </div>

        <div class="detail-item">
            <strong>Especialidad:</strong> <?php echo htmlspecialchars($psy['specialty']); ?>
        </div>

        <div class="detail-item">
            <strong>Dirección:</strong> <?php echo htmlspecialchars($psy['address']); ?>
        </div>

        <div class="detail-item">
            <strong>Email:</strong> <?php echo htmlspecialchars($psy['email']); ?>
        </div>

        <a href="admin.php" class="back-btn">← Volver al Panel</a>
    </div>
</body>
</html>
