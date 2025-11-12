<?php
$servername = "localhost";
$username = "root";
$password = "root";
$dbname = "mental_health_school";

// Crear conexión
$conn = new mysqli($servername, $username, $password, $dbname);

// Establecer el charset a utf8 para evitar problemas con tildes y caracteres especiales
$conn->set_charset("utf8");

// Verificar conexión
if ($conn->connect_error) {
  die("Conexión fallida: " . $conn->connect_error);
}else{
  die("Conexión exitosa");
}
?>