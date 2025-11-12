<?php
require_once 'config.php';
checkRole('admin');

$id = isset($_GET['id']) ? (int)$_GET['id'] : 0;
$error = null;
$success = null;

$db = getDB();

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $dni = $_POST['dni'] ?? '';
    $first_name = $_POST['first_name'] ?? '';
    $last_name = $_POST['last_name'] ?? '';
    $birth_date = $_POST['birth_date'] ?? '';
    $gender = $_POST['gender'] ?? '';
    $grade = $_POST['grade'] ?? '';
    $section = $_POST['section'] ?? '';
    $address = $_POST['address'] ?? '';
    $phone = $_POST['phone'] ?? '';

    // Verificar si el DNI ya está registrado en otro estudiante
    $stmt = $db->prepare("SELECT student_id FROM students WHERE dni = ? AND student_id != ?");
    $stmt->bind_param("si", $dni, $id);
    $stmt->execute();
    $result = $stmt->get_result();

    if ($result->num_rows > 0) {
        $error = "El DNI ya está registrado en otro estudiante";
    } else {
        $stmt = $db->prepare("UPDATE students SET dni=?, first_name=?, last_name=?, birth_date=?, gender=?, grade=?, section=?, address=?, phone=? WHERE student_id=?");
        $stmt->bind_param("sssssssssi", $dni, $first_name, $last_name, $birth_date, $gender, $grade, $section, $address, $phone, $id);

        if ($stmt->execute()) {
            $success = "✅ ¡Estudiante actualizado correctamente!";
            header("refresh:2;url=admin.php");
        } else {
            $error = "Error al actualizar: " . $stmt->error;
        }
    }
    $stmt->close();
}

// Obtener datos del estudiante
$stmt = $db->prepare("SELECT * FROM students WHERE student_id = ?");
$stmt->bind_param("i", $id);
$stmt->execute();
$result = $stmt->get_result();
$student = $result->fetch_assoc();

if (!$student) {
    echo "Estudiante no encontrado";
    exit();
}

$stmt->close();
$db->close();
?>
<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <title>Editar Estudiante</title>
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
            max-width: 650px;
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

        .form-row {
            display: grid;
            grid-template-columns: 1fr 1fr;
            gap: 20px;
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

        input, select {
            padding: 12px 16px;
            border: 2px solid #e0e0e0;
            border-radius: 10px;
            font-size: 14px;
            transition: all 0.3s;
            background-color: #f8f9fa;
        }

        input:focus, select:focus {
            outline: none;
            border-color: #457b9d;
            background-color: white;
            box-shadow: 0 0 0 3px rgba(69, 123, 157, 0.1);
        }

        select {
            cursor: pointer;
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
            <h1>✏️ Editar Estudiante</h1>
            <p>Modifique los datos del estudiante seleccionado</p>
        </div>

        <?php if ($error): ?>
            <div class="message error-message">
                ❌ <?php echo htmlspecialchars($error); ?>
            </div>
        <?php endif; ?>

        <?php if ($success): ?>
            <div class="message success-message">
                ✅ <?php echo htmlspecialchars($success); ?><br>Redirigiendo al panel...
            </div>
        <?php endif; ?>

        <form method="POST">
            <div class="form-group">
                <label>DNI</label>
                <input type="text" name="dni" required value="<?php echo htmlspecialchars($student['dni']); ?>">
            </div>

            <div class="form-row">
                <div class="form-group">
                    <label>Nombre</label>
                    <input type="text" name="first_name" required value="<?php echo htmlspecialchars($student['first_name']); ?>">
                </div>

                <div class="form-group">
                    <label>Apellido</label>
                    <input type="text" name="last_name" required value="<?php echo htmlspecialchars($student['last_name']); ?>">
                </div>
            </div>

            <div class="form-row">
                <div class="form-group">
                    <label>Fecha de Nacimiento</label>
                    <input type="date" name="birth_date" required value="<?php echo htmlspecialchars($student['birth_date']); ?>">
                </div>

                <div class="form-group">
                    <label>Género</label>
                    <select name="gender" required>
                    <option value="male" <?= $student['gender'] === 'male' ? 'selected' : '' ?>>Masculino</option>
                    <option value="female" <?= $student['gender'] === 'female' ? 'selected' : '' ?>>Femenino</option>
                    <option value="other" <?= $student['gender'] === 'other' ? 'selected' : '' ?>>Otro</option>
                    </select>

                </div>
            </div>

            <div class="form-row">
                <div class="form-group">
                    <label>Grado</label>
                    <input type="text" name="grade" required value="<?php echo htmlspecialchars($student['grade']); ?>">
                </div>

                <div class="form-group">
                    <label>Sección</label>
                    <input type="text" name="section" value="<?php echo htmlspecialchars($student['section']); ?>">
                </div>
            </div>

            <div class="form-group">
                <label>Teléfono</label>
                <input type="text" name="phone" value="<?php echo htmlspecialchars($student['phone']); ?>">
            </div>

            <div class="form-group">
                <label>Dirección</label>
                <input type="text" name="address" value="<?php echo htmlspecialchars($student['address']); ?>">
            </div>

            <button type="submit" class="submit-btn">💾 Guardar Cambios</button>
        </form>

        <a href="admin.php" class="back-btn">← Volver al Panel</a>
    </div>
</body>
</html>
