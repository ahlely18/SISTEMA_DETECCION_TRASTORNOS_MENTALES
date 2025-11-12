<?php
require_once 'config.php';
checkRole('admin');

$error = null;
$success = null;

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $username = $_POST['username'] ?? '';
    $password = $_POST['password'] ?? '';
    $first_name = $_POST['first_name'] ?? '';
    $last_name = $_POST['last_name'] ?? '';
    $phone = $_POST['phone'] ?? '';
    $specialty = $_POST['specialty'] ?? '';
    $address = $_POST['address'] ?? '';
    $email = $_POST['email'] ?? '';
    
    $db = getDB();
    
    $stmt = $db->prepare("SELECT user_id FROM users WHERE username = ?");
    $stmt->bind_param("s", $username);
    $stmt->execute();
    $result = $stmt->get_result();
    
    if ($result->num_rows > 0) {
        $error = 'El nombre de usuario ya existe';
    } else {
        if (!empty($email)) {
            $stmt = $db->prepare("SELECT psychologist_id FROM psychologists WHERE email = ?");
            $stmt->bind_param("s", $email);
            $stmt->execute();
            $result = $stmt->get_result();
            
            if ($result->num_rows > 0) {
                $error = 'El email ya está registrado';
            }
        }
        
        if (!$error) {
            $hashed = password_hash($password, PASSWORD_BCRYPT);
            
            $stmt = $db->prepare("INSERT INTO users (username, password_hash, role) VALUES (?, ?, 'psychologist')");
            $stmt->bind_param("ss", $username, $hashed);
            
            if ($stmt->execute()) {
                $user_id = $db->insert_id;
                
                $stmt = $db->prepare("INSERT INTO psychologists (user_id, first_name, last_name, phone, specialty, address, email) VALUES (?, ?, ?, ?, ?, ?, ?)");
                $stmt->bind_param("issssss", $user_id, $first_name, $last_name, $phone, $specialty, $address, $email);
                
                if ($stmt->execute()) {
                    $success = '¡Psicólogo registrado correctamente!';
                    header("refresh:2;url=admin.php");
                } else {
                    $error = 'Error al crear el psicólogo: ' . $stmt->error;
                }
            } else {
                $error = 'Error al crear el usuario: ' . $stmt->error;
            }
        }
    }
    
    $stmt->close();
    $db->close();
}
?>
<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Registrar Psicólogo</title>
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
            display: flex;
            align-items: center;
            gap: 5px;
        }

        .required {
            color: #e63946;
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

        input:hover {
            border-color: #457b9d;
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
            <h1>👨‍⚕️ Registrar Psicólogo</h1>
            <p>Complete los datos del nuevo psicólogo</p>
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

        <div class="form-info">
            ℹ️ Los campos marcados con <span class="required">*</span> son obligatorios
        </div>

        <form method="POST">
            <div class="form-group">
                <label>Usuario <span class="required">*</span></label>
                <input type="text" name="username" required value="<?php echo isset($_POST['username']) ? htmlspecialchars($_POST['username']) : ''; ?>" placeholder="Ingrese el nombre de usuario">
            </div>

            <div class="form-group">
                <label>Contraseña <span class="required">*</span></label>
                <input type="password" name="password" required placeholder="Ingrese una contraseña segura">
            </div>

            <div class="form-row">
                <div class="form-group">
                    <label>Nombre <span class="required">*</span></label>
                    <input type="text" name="first_name" required value="<?php echo isset($_POST['first_name']) ? htmlspecialchars($_POST['first_name']) : ''; ?>" placeholder="Nombre">
                </div>

                <div class="form-group">
                    <label>Apellido <span class="required">*</span></label>
                    <input type="text" name="last_name" required value="<?php echo isset($_POST['last_name']) ? htmlspecialchars($_POST['last_name']) : ''; ?>" placeholder="Apellido">
                </div>
            </div>

            <div class="form-row">
                <div class="form-group">
                    <label>Teléfono</label>
                    <input type="text" name="phone" value="<?php echo isset($_POST['phone']) ? htmlspecialchars($_POST['phone']) : ''; ?>" placeholder="Ej: +51 999 999 999">
                </div>

                <div class="form-group">
                    <label>Especialidad</label>
                    <input type="text" name="specialty" value="<?php echo isset($_POST['specialty']) ? htmlspecialchars($_POST['specialty']) : ''; ?>" placeholder="Ej: Psicología Clínica">
                </div>
            </div>

            <div class="form-group">
                <label>Email</label>
                <input type="email" name="email" value="<?php echo isset($_POST['email']) ? htmlspecialchars($_POST['email']) : ''; ?>" placeholder="correo@ejemplo.com">
            </div>

            <div class="form-group">
                <label>Dirección</label>
                <input type="text" name="address" value="<?php echo isset($_POST['address']) ? htmlspecialchars($_POST['address']) : ''; ?>" placeholder="Dirección completa">
            </div>

            <button type="submit" class="submit-btn">✓ Registrar Psicólogo</button>
        </form>

        <a href="admin.php" class="back-btn">← Volver al Panel</a>
    </div>
</body>
</html>