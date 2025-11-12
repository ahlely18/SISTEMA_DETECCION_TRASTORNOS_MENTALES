<?php
// Script para crear usuario administrador inicial
// Ejecutar una sola vez desde el navegador: http://localhost/tu-proyecto/create_user.php

$host = "localhost";
$user = "root";
$password = "root";
$database = "mental_health_school";

// Conexión
$conn = new mysqli($host, $user, $password, $database);

if ($conn->connect_error) {
    die("Error de conexión: " . $conn->connect_error);
}

// Datos del usuario admin
$username = "admin";
$pass = "admin123";
$role = "admin";

// Hash de la contraseña
$hashed = password_hash($pass, PASSWORD_BCRYPT);

// Insertar usuario
$stmt = $conn->prepare("INSERT INTO users (username, password_hash, role) VALUES (?, ?, ?)");
$stmt->bind_param("sss", $username, $hashed, $role);

if ($stmt->execute()) {
    echo "✓ Usuario administrador creado correctamente<br>";
    echo "Username: admin<br>";
    echo "Password: admin123<br>";
} else {
    echo "Error: " . $stmt->error;
}

// Crear un psicólogo de prueba
$username_psy = "JuanPerez";
$pass_psy = "psico1";
$role_psy = "psychologist";

$hashed_psy = password_hash($pass_psy, PASSWORD_BCRYPT);

$stmt = $conn->prepare("INSERT INTO users (username, password_hash, role) VALUES (?, ?, ?)");
$stmt->bind_param("sss", $username_psy, $hashed_psy, $role_psy);

if ($stmt->execute()) {
    $user_id = $conn->insert_id;
    
    // Datos del psicólogo
    $first_name = "Juan";
    $last_name = "Perez";
    $phone = "999999999";
    $specialty = "Depresión y Ansiedad";
    $address = "Av. Los Angeles 123";
    $email = "jperez@gmail.com";
    
    $stmt = $conn->prepare("INSERT INTO psychologists (user_id, first_name, last_name, phone, specialty, address, email) VALUES (?, ?, ?, ?, ?, ?, ?)");
    $stmt->bind_param("issssss", $user_id, $first_name, $last_name, $phone, $specialty, $address, $email);
    
    if ($stmt->execute()) {
        echo "<br>✓ Psicólogo de prueba creado correctamente<br>";
        echo "Username: JuanPerez<br>";
        echo "Password: psico1<br>";
    }
}

$stmt->close();
$conn->close();

echo "<br><br><a href='login.php'>Ir al Login</a>";
?>