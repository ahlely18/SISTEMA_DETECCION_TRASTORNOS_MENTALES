<?php
require_once 'config.php';
checkRole('admin');

$id = isset($_GET['id']) ? (int)$_GET['id'] : 0;
$error = null;
$success = false;

$db = getDB();

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $first_name = $_POST['first_name'] ?? '';
    $last_name = $_POST['last_name'] ?? '';
    $phone = $_POST['phone'] ?? '';
    $specialty = $_POST['specialty'] ?? '';
    $address = $_POST['address'] ?? '';
    $email = $_POST['email'] ?? '';
    
    $stmt = $db->prepare("UPDATE psychologists SET first_name=?, last_name=?, phone=?, specialty=?, address=?, email=? WHERE psychologist_id=?");
    $stmt->bind_param("ssssssi", $first_name, $last_name, $phone, $specialty, $address, $email, $id);
    
    if ($stmt->execute()) {
        $success = true;
        header("refresh:2;url=admin.php");
    } else {
        $error = "Error al actualizar los datos.";
    }
    
    $stmt->close();
}

// Obtener datos del psicólogo
$stmt = $db->prepare("SELECT * FROM psychologists WHERE psychologist_id = ?");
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
    <title>Editar Psicólogo</title>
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
            max-width: 600px;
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

        @keyframes fadeIn {
            from { opacity: 0; }
            to { opacity: 1; }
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
            gap: 20px;
        }

        .form-group {
            display: flex;
            flex-direction: column;
            gap: 8px;
        }

        .form-row {
            display: grid;
            grid-template-columns: 1fr 1fr;
            gap: 20px;
        }

        label {
            font-size: 14px;
            font-weight: 600;
            color: #1d3557;
        }

        input {
            padding: 12px 16px;
            border: 2px solid #e0e0e0;
            border-radius: 10px;
            font-size: 14px;
            transition: all 0.3s;
            background-color: #f8f9fa;
        }

        input:focus {
            outline: none;
            border-color: #457b9d;
            background-color: white;
            box-shadow: 0 0 0 3px rgba(69, 123, 157, 0.1);
        }

        .submit-btn {
            padding: 14px;
            background: linear-gradient(135deg, #4CAF50 0%, #45a049 100%);
            color: white;
            border: none;
            border-radius: 12px;
            font-size: 16px;
            font-weight: 600;
            cursor: pointer;
            transition: all 0.3s;
            box-shadow: 0 4px 15px rgba(76, 175, 80, 0.3);
            margin-top: 10px;
        }

        .submit-btn:hover {
            transform: translateY(-2px);
            box-shadow: 0 6px 20px rgba(76, 175, 80, 0.4);
        }

        .submit-btn:active {
            transform: translateY(0);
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

        .form-info {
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
    <div class="form-container">
        <div class="form-header">
            <h1>✏️ Editar Psicólogo</h1>
            <p>Modifique los datos del psicólogo seleccionado</p>
        </div>

        <?php if ($error): ?>
            <div class="message error-message">❌ <?php echo htmlspecialchars($error); ?></div>
        <?php endif; ?>

        <?php if ($success): ?>
            <div class="message success-message">✅ Datos actualizados correctamente<br>Redirigiendo al panel...</div>
        <?php endif; ?>

        <div class="form-info">
            ℹ️ Puede actualizar los campos que sean necesarios
        </div>

        <form method="POST">
            <div class="form-row">
                <div class="form-group">
                    <label>Nombre</label>
                    <input type="text" name="first_name" value="<?php echo htmlspecialchars($psy['first_name']); ?>" required>
                </div>

                <div class="form-group">
                    <label>Apellido</label>
                    <input type="text" name="last_name" value="<?php echo htmlspecialchars($psy['last_name']); ?>" required>
                </div>
            </div>

            <div class="form-row">
                <div class="form-group">
                    <label>Teléfono</label>
                    <input type="text" name="phone" value="<?php echo htmlspecialchars($psy['phone']); ?>">
                </div>

                <div class="form-group">
                    <label>Especialidad</label>
                    <input type="text" name="specialty" value="<?php echo htmlspecialchars($psy['specialty']); ?>">
                </div>
            </div>

            <div class="form-group">
                <label>Email</label>
                <input type="email" name="email" value="<?php echo htmlspecialchars($psy['email']); ?>">
            </div>

            <div class="form-group">
                <label>Dirección</label>
                <input type="text" name="address" value="<?php echo htmlspecialchars($psy['address']); ?>">
            </div>

            <button type="submit" class="submit-btn">💾 Guardar Cambios</button>
        </form>

        <a href="admin.php" class="back-btn">← Volver al Panel</a>
    </div>
</body>
</html>
