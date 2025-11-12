<?php
require_once 'config.php';
checkRole('admin');

$id = isset($_GET['id']) ? (int)$_GET['id'] : 0;
$error = null;
$success = false;

$db = getDB();

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $title = $_POST['title'] ?? '';
    $description = $_POST['description'] ?? '';
    $version = $_POST['version'] ?? '1.0';
    $is_active = isset($_POST['is_active']) ? 1 : 0;
    
    $stmt = $db->prepare("SELECT questionnaire_id FROM questionnaires WHERE title = ? AND questionnaire_id != ?");
    $stmt->bind_param("si", $title, $id);
    $stmt->execute();
    $result = $stmt->get_result();
    
    if ($result->num_rows > 0) {
        $error = "Ya existe otro cuestionario con ese título";
    } else {
        $stmt = $db->prepare("UPDATE questionnaires SET title=?, description=?, version=?, is_active=? WHERE questionnaire_id=?");
        $stmt->bind_param("sssii", $title, $description, $version, $is_active, $id);
        
        if ($stmt->execute()) {
            $success = true;
            header("refresh:2;url=admin.php");
        } else {
            $error = "Error al actualizar: " . $stmt->error;
        }
    }
    
    $stmt->close();
}

$stmt = $db->prepare("SELECT * FROM questionnaires WHERE questionnaire_id = ?");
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
    <title>Editar Cuestionario/Entrevista</title>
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

        .form-container {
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

        .form-header {
            text-align: center;
            margin-bottom: 35px;
        }

        .form-header h1 {
            color: #1d3557;
            font-size: 28px;
            margin-bottom: 8px;
            display: flex;
            align-items: center;
            justify-content: center;
            gap: 10px;
        }

        .form-header p {
            color: #6b7280;
            font-size: 14px;
        }

        .message {
            margin-bottom: 25px;
            padding: 14px 18px;
            border-radius: 12px;
            font-weight: 600;
            font-size: 14px;
            display: flex;
            align-items: center;
            gap: 10px;
            animation: fadeIn 0.3s ease-out;
        }

        .error-message {
            color: #721c24;
            background-color: #f8d7da;
            border: 1px solid #f5c6cb;
        }

        .success-message {
            color: #155724;
            background-color: #d4edda;
            border: 1px solid #c3e6cb;
        }

        form {
            display: flex;
            flex-direction: column;
            gap: 22px;
        }

        .form-group {
            display: flex;
            flex-direction: column;
            gap: 8px;
        }

        label {
            font-size: 14px;
            font-weight: 600;
            color: #1d3557;
        }

        input[type="text"], textarea {
            padding: 14px 16px;
            border: 2px solid #e0e0e0;
            border-radius: 10px;
            font-size: 15px;
            background-color: #f8f9fa;
            transition: all 0.3s;
        }

        textarea {
            resize: vertical;
            min-height: 130px;
        }

        input[type="text"]:focus, textarea:focus {
            outline: none;
            border-color: #457b9d;
            background-color: white;
            box-shadow: 0 0 0 3px rgba(69, 123, 157, 0.1);
        }

        .checkbox-wrapper {
            background-color: #f8f9fa;
            padding: 16px;
            border-radius: 10px;
            border: 2px solid #e0e0e0;
        }

        .checkbox-container {
            display: flex;
            align-items: center;
            gap: 12px;
        }

        .checkbox-container input[type="checkbox"] {
            width: 20px;
            height: 20px;
            accent-color: #4CAF50;
            cursor: pointer;
        }

        .submit-btn {
            padding: 15px;
            background: linear-gradient(135deg, #4CAF50 0%, #45a049 100%);
            color: white;
            border: none;
            border-radius: 12px;
            font-size: 16px;
            font-weight: 600;
            cursor: pointer;
            transition: all 0.3s;
            box-shadow: 0 4px 15px rgba(76, 175, 80, 0.3);
            margin-top: 5px;
        }

        .submit-btn:hover {
            transform: translateY(-2px);
            box-shadow: 0 6px 20px rgba(76, 175, 80, 0.4);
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
            transition: all 0.3s;
            margin-top: 20px;
            justify-content: center;
        }

        .back-btn:hover {
            background-color: #e0e7e4;
            transform: translateX(-3px);
        }
    </style>
</head>
<body>
    <div class="form-container">
        <div class="form-header">
            <h1>✏️ Editar Cuestionario</h1>
            <p>Modifique los datos del cuestionario o entrevista</p>
        </div>

        <?php if ($error): ?>
            <div class="message error-message">
                ❌ <?php echo htmlspecialchars($error); ?>
            </div>
        <?php endif; ?>

        <?php if ($success): ?>
            <div class="message success-message">
                ✅ Actualizado correctamente. Redirigiendo...
            </div>
        <?php endif; ?>

        <form method="POST">
            <div class="form-group">
                <label for="title">Título</label>
                <input type="text" name="title" id="title" required maxlength="150" 
                       value="<?php echo htmlspecialchars($questionnaire['title']); ?>">
            </div>

            <div class="form-group">
                <label for="description">Descripción</label>
                <textarea name="description" id="description"><?php echo htmlspecialchars($questionnaire['description']); ?></textarea>
            </div>

            <div class="form-group">
                <label for="version">Versión</label>
                <input type="text" name="version" id="version" maxlength="20"
                       value="<?php echo htmlspecialchars($questionnaire['version']); ?>">
            </div>

            <div class="checkbox-wrapper">
                <div class="checkbox-container">
                    <input type="checkbox" name="is_active" id="is_active" <?php echo $questionnaire['is_active'] ? 'checked' : ''; ?>>
                    <label for="is_active">✓ Cuestionario activo (disponible para uso)</label>
                </div>
            </div>

            <button type="submit" class="submit-btn">💾 Actualizar Cuestionario</button>
        </form>

        <a href="admin.php" class="back-btn">← Volver al Panel</a>
    </div>
</body>
</html>
