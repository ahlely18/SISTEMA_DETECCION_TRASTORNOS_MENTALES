<?php
require_once 'config.php';
checkRole('admin');
?>
<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8" />
    <title>AFCA Health - Admin</title>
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

      .psychologists-container, .students-container {
        background-color: #ffffff;
        padding: 30px 20px;
        border-radius: 16px;
        box-shadow: 0 12px 30px rgba(0, 0, 0, 0.15);
        width: 1200px;
        margin: 40px auto;
        text-align: center;
      }

      .psychologists-container h1, .students-container h1 {
        margin: 0;
        color: #1d3557;
        font-size: 28px;
      }

      .psychologists-table, .students-table {
        width: 100%;
        border-collapse: collapse;
        margin-top: 20px;
        font-size: 14px;
      }

      .psychologists-table thead, .students-table thead {
        background-color: #457b9d;
        color: white;
      }

      .psychologists-table th, .psychologists-table td,
      .students-table th, .students-table td {
        padding: 10px 8px;
        border: 1px solid #ddd;
        text-align: left;
      }

      .psychologists-table tbody tr:nth-child(even),
      .students-table tbody tr:nth-child(even) {
        background-color: #f1f1f1;
      }

      .psychologists-table tbody tr:hover,
      .students-table tbody tr:hover {
        background-color: #d3e0ea;
      }

      .psychologists-container a button, .students-container a button {
        background-color: #45a049;
        color: white;
        border: none;
        border-radius: 15px;
        padding: 6px 12px;
        cursor: pointer;
        font-size: 13px;
        margin: 2px;
      }

      .psychologists-container a button:hover, .students-container a button:hover {
        background-color: #a3c7e1;
      }

      #psychologists-searchInput, #students-searchInput {
        width: 100%;
        padding: 10px;
        border-radius: 8px;
        border: 1px solid #ccc;
        font-size: 14px;
      }

      .psychologists-page-btn, .students-page-btn {
        background-color: #4caf50;
        color: white;
        border: none;
        border-radius: 50%;
        width: 40px;
        height: 40px;
        font-size: 18px;
        cursor: pointer;
        margin: 0 5px;
        transition: background-color 0.3s;
      }

      .psychologists-page-btn:hover:not(:disabled),
      .students-page-btn:hover:not(:disabled) {
        background-color: #45a049;
      }

      .psychologists-page-btn:disabled, .students-page-btn:disabled {
        opacity: 0.5;
        cursor: not-allowed;
      }

      .psychologists-container a, .students-container a {
        text-decoration: none;
      }

      .btn-add {
        padding: 0 16px;
        height: 40px;
        background-color: #4CAF50;
        color: white;
        border: none;
        border-radius: 8px;
        cursor: pointer;
        font-size: 14px;
      }

      .btn-add:hover {
        background-color: #45a049;
      }
    </style>
</head>

<body>
    <div class="sidebar">
        <h1>AFCA Health</h1>
        <h2>Bienvenido, <?php echo htmlspecialchars($_SESSION['username']); ?></h2>

        <button onclick="loadPsychologists()">Psicólogos</button>
        <button onclick="loadStudents()">Estudiantes</button>
        <button onclick="loadQuestionnaires()">Cuestionarios y Entrevistas</button>
        <button onclick="loadReports()">Reportes</button>
        <button onclick="loadDashboard()">Dashboard</button>
        <a href="logout.php"><button>Cerrar Sesión</button></a>
    </div>

    <div class="main-content" id="mainContent">
        <h1>Dashboard</h1>
        <p>Contenido del dashboard por defecto...</p>
    </div>

    <script>
        // ==================== PSICÓLOGOS ====================
        function loadPsychologists(page = 1) {
            fetch("psychologists_list.php?page=" + page)
                .then(response => response.text())
                .then(html => {
                    document.getElementById("mainContent").innerHTML = html;
                    const searchInput = document.getElementById("psychologists-searchInput");
                    if (searchInput) {
                        searchInput.addEventListener("keyup", filterPsychologistsTable);
                    }
                });
        }

        function filterPsychologistsTable() {
            const input = document.getElementById("psychologists-searchInput");
            const filter = input.value.toLowerCase();
            const table = document.querySelector(".psychologists-table");
            const trs = table.getElementsByTagName("tr");

            for (let i = 1; i < trs.length; i++) {
                const tds = trs[i].getElementsByTagName("td");
                let show = false;
                for (let j = 1; j <= 2; j++) {
                    if (tds[j].innerText.toLowerCase().includes(filter)) {
                        show = true;
                        break;
                    }
                }
                trs[i].style.display = show ? "" : "none";
            }
        }

        // ==================== ESTUDIANTES ====================
        function loadStudents(page = 1) {
            fetch("students_list.php?page=" + page)
                .then(response => response.text())
                .then(html => {
                    document.getElementById("mainContent").innerHTML = html;
                    const searchInput = document.getElementById("students-searchInput");
                    if (searchInput) {
                        searchInput.addEventListener("keyup", filterStudentsTable);
                    }
                });
        }

        function filterStudentsTable() {
            const input = document.getElementById("students-searchInput");
            const filter = input.value.toLowerCase();
            const table = document.querySelector(".students-table");
            const trs = table.getElementsByTagName("tr");

            for (let i = 1; i < trs.length; i++) {
                const tds = trs[i].getElementsByTagName("td");
                let show = false;
                for (let j = 0; j <= 1; j++) {
                    if (tds[j].innerText.toLowerCase().includes(filter)) {
                        show = true;
                        break;
                    }
                }
                trs[i].style.display = show ? "" : "none";
            }
        }

        // ==================== OTROS MÓDULOS ====================
        function loadQuestionnaires(page = 1) {
            fetch("questionnaires_list.php?page=" + page)
                .then(response => response.text())
                .then(html => {
                    document.getElementById("mainContent").innerHTML = html;
                    const searchInput = document.getElementById("questionnaires-searchInput");
                    if (searchInput) {
                        searchInput.addEventListener("keyup", filterQuestionnairesTable);
                    }
                });
        }
        function filterQuestionnairesTable() {
            const input = document.getElementById("questionnaires-searchInput");
            const filter = input.value.toLowerCase();
            const table = document.querySelector(".questionnaires-table");
            const trs = table.getElementsByTagName("tr");

            for (let i = 1; i < trs.length; i++) {
                const tds = trs[i].getElementsByTagName("td");
                let show = false;
                for (let j = 0; j <= 1; j++) {
                    if (tds[j].innerText.toLowerCase().includes(filter)) {
                        show = true;
                        break;
                    }
                }
                trs[i].style.display = show ? "" : "none";
            }
        }

        function loadReports() {
            document.getElementById("mainContent").innerHTML = "<h1>Reportes</h1><p>Módulo en construcción...</p>";
        }

        function loadDashboard() {
            fetch("dashboard.php")
                .then(response => response.text())
                .then(html => {
                    document.getElementById("mainContent").innerHTML = html;
                    initDashboardChart(); // 👈 crea el gráfico después de insertar el HTML
                });
        }





    </script>
    <script src="https://cdn.jsdelivr.net/npm/chart.js"></script>
<script>
function initDashboardChart() {
    const ctx = document.getElementById('graficoTrastornos');
    if (!ctx) return;

    new Chart(ctx, {
        type: 'bar',
        data: {
            labels: ['Depresión', 'Ansiedad', 'Estrés', 'Déficit de atención', 'Otro'],
            datasets: [{
                label: 'Casos detectados',
                data: [15, 25, 10, 18, 5],
                backgroundColor: ['#1d3557', '#457b9d', '#a8dadc', '#2a9d8f', '#52b788']
            }]
        },
        options: {
            responsive: true,
            scales: {
                y: { beginAtZero: true }
            }
        }
    });
}
</script>

</body>

</html>