<?php
require_once 'config.php';
checkRole('psychologist');
?>
<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8" />
    <title>AFCA Health - Psicólogo</title>
    <style>
      * {
        box-sizing: border-box;
      }

      body {
        margin: 0;
        font-family: "Arial", sans-serif;
        display: flex;
        height: 100vh;
      }

      .sidebar {
        width: 240px;
        background-color: #1d3557;
        color: white;
        display: flex;
        flex-direction: column;
        padding: 20px 0px;
      }

      .sidebar h1 {
        font-size: 20px;
        margin-bottom: 10px;
        margin-top: 30px;
        color: #a3c7e1;
        text-align: center;
      }

      .sidebar h2 {
        font-size: 16px;
        font-weight: normal;
        margin-bottom: 20px;
        text-align: center;
      }

      .sidebar button {
        width: 100%;
        padding: 12px;
        margin: 4px 0;
        border: none;
        font-size: 14px;
        cursor: pointer;
        background-color: #457b9d;
        color: white;
        transition: background-color 0.3s;
      }

      .sidebar button:hover {
        background-color: #a3c7e1;
        color: #1d3557;
      }

      .main-content {
        flex: 1;
        padding: 30px;
        background-color: #f0f4f2;
        overflow-y: auto;
      }

      .main-content h1 {
        color: #1d3557;
        font-size: 26px;
      }

      .main-content p {
        font-size: 16px;
        color: #457b9d;
      }
    </style>
</head>

<body>
    <div class="sidebar">
        <h1>AFCA Health</h1>
        <h2>Bienvenido, <?php echo htmlspecialchars($_SESSION['username']); ?></h2>

        <button onclick="loadInicio()">Inicio</button>
        <button onclick="loadRegistroReportes()">Registro de Reportes</button>
        <button onclick="loadListaAlumnos()">Lista de Alumnos</button>
        <button onclick="loadDashboard()">Dashboard</button>
        <a href="logout.php"><button>Cerrar Sesión</button></a>
    </div>

    <div class="main-content" id="mainContent">
        <h1>Inicio</h1>
        <p>Bienvenido al sistema de gestión psicológica.</p>
    </div>

    <script>
        function loadInicio() {
            fetch("inicio.php")
                .then(response => response.text())
                .then(html => {
                    document.getElementById("mainContent").innerHTML = html;
                });
        }

        function loadRegistroReportes() {
            fetch("registro_reportes.php")
                .then(response => response.text())
                .then(html => {
                    document.getElementById("mainContent").innerHTML = html;
                });
        }

        function loadListaAlumnos() {
            fetch("list_students.php")
                .then(response => response.text())
                .then(html => {
                    document.getElementById("mainContent").innerHTML = html;
                });
        }

        function loadDashboard() {
            fetch("dashboard.php")
                .then(response => response.text())
                .then(html => {
                    document.getElementById("mainContent").innerHTML = html;
                });
        }

        // Cargar inicio al entrar
        window.addEventListener('DOMContentLoaded', function() {
            loadInicio();
        });
    </script>

</body>
</html>