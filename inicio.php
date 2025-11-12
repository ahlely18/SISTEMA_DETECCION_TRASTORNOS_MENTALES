<?php
require_once 'config.php';
checkRole('psychologist');
?>

<style>
    .inicio-container {
        max-width: 1400px;
        margin: 0 auto;
    }

    .section-title {
        color: #1d3557;
        font-size: 24px;
        margin: 30px 0 20px 0;
        padding-bottom: 10px;
        border-bottom: 3px solid #457b9d;
    }

    .evaluaciones-table, .alertas-table {
        width: 100%;
        border-collapse: collapse;
        background-color: white;
        border-radius: 12px;
        overflow: hidden;
        box-shadow: 0 4px 15px rgba(0, 0, 0, 0.1);
        margin-bottom: 40px;
    }

    .evaluaciones-table thead, .alertas-table thead {
        background: linear-gradient(135deg, #1d3557 0%, #457b9d 100%);
        color: white;
    }

    .evaluaciones-table th, .evaluaciones-table td,
    .alertas-table th, .alertas-table td {
        padding: 15px 12px;
        text-align: left;
        border-bottom: 1px solid #e0e0e0;
    }

    .evaluaciones-table tbody tr:hover,
    .alertas-table tbody tr:hover {
        background-color: #f0f8ff;
        transition: background-color 0.3s;
    }

    .nivel-bajo { 
        background-color: #d4edda; 
        color: #155724; 
        padding: 6px 12px; 
        border-radius: 20px;
        font-weight: bold;
        display: inline-block;
        font-size: 12px;
    }

    .nivel-medio { 
        background-color: #fff3cd; 
        color: #856404; 
        padding: 6px 12px; 
        border-radius: 20px;
        font-weight: bold;
        display: inline-block;
        font-size: 12px;
    }

    .nivel-alto { 
        background-color: #f8d7da; 
        color: #721c24; 
        padding: 6px 12px; 
        border-radius: 20px;
        font-weight: bold;
        display: inline-block;
        font-size: 12px;
    }

    .btn-ver {
        background: linear-gradient(135deg, #4CAF50 0%, #45a049 100%);
        color: white;
        border: none;
        padding: 8px 20px;
        border-radius: 20px;
        cursor: pointer;
        font-size: 13px;
        transition: all 0.3s;
        box-shadow: 0 2px 8px rgba(76, 175, 80, 0.3);
    }

    .btn-ver:hover {
        transform: translateY(-2px);
        box-shadow: 0 4px 12px rgba(76, 175, 80, 0.4);
    }

    .graficos-container {
        display: grid;
        grid-template-columns: repeat(2, 1fr);
        gap: 30px;
        margin-top: 40px;
    }

    .grafico-card {
        background-color: white;
        border-radius: 16px;
        padding: 25px;
        box-shadow: 0 8px 20px rgba(0, 0, 0, 0.1);
    }

    .grafico-card h3 {
        color: #1d3557;
        font-size: 18px;
        margin-bottom: 20px;
        text-align: center;
    }

    .grafico-card iframe {
        width: 100%;
        height: 350px;
        border: none;
        border-radius: 8px;
    }

    .stats-cards {
        display: grid;
        grid-template-columns: repeat(4, 1fr);
        gap: 20px;
        margin-bottom: 40px;
    }

    .stat-card {
        background: linear-gradient(135deg, #1d3557 0%, #457b9d 100%);
        color: white;
        padding: 25px;
        border-radius: 16px;
        text-align: center;
        box-shadow: 0 4px 15px rgba(0, 0, 0, 0.2);
    }

    .stat-card .number {
        font-size: 36px;
        font-weight: bold;
        margin-bottom: 8px;
    }

    .stat-card .label {
        font-size: 14px;
        opacity: 0.9;
    }
</style>

<div class="inicio-container">
    <h1 style="color: #1d3557; font-size: 32px; margin-bottom: 30px;">📊 Panel de Control</h1>

    <!-- Tarjetas de Estadísticas -->
    <div class="stats-cards">
        <div class="stat-card">
            <div class="number">156</div>
            <div class="label">Evaluaciones Totales</div>
        </div>
        <div class="stat-card">
            <div class="number">23</div>
            <div class="label">Alertas de Alto Riesgo</div>
        </div>
        <div class="stat-card">
            <div class="number">45</div>
            <div class="label">Evaluaciones este Mes</div>
        </div>
        <div class="stat-card">
            <div class="number">89%</div>
            <div class="label">Tasa de Seguimiento</div>
        </div>
    </div>

    <!-- Tabla de Evaluaciones Recientes -->
    <h2 class="section-title">📋 Evaluaciones Recientes</h2>
    <table class="evaluaciones-table">
        <thead>
            <tr>
                <th>Estudiante</th>
                <th>Fecha de Evaluación</th>
                <th>Resultado</th>
                <th>Nivel de Riesgo</th>
                <th>Acción</th>
            </tr>
        </thead>
        <tbody>
            <tr>
                <td>María González Pérez</td>
                <td>10/11/2025</td>
                <td>Ansiedad Generalizada</td>
                <td><span class="nivel-alto">Alto</span></td>
                <td><button class="btn-ver" onclick="verDetalle(1)">Ver Detalle</button></td>
            </tr>
            <tr>
                <td>Carlos Rodríguez López</td>
                <td>09/11/2025</td>
                <td>Depresión Leve</td>
                <td><span class="nivel-medio">Medio</span></td>
                <td><button class="btn-ver" onclick="verDetalle(2)">Ver Detalle</button></td>
            </tr>
            <tr>
                <td>Ana Martínez Silva</td>
                <td>08/11/2025</td>
                <td>Estrés Académico</td>
                <td><span class="nivel-medio">Medio</span></td>
                <td><button class="btn-ver" onclick="verDetalle(3)">Ver Detalle</button></td>
            </tr>
            <tr>
                <td>José Fernández Torres</td>
                <td>07/11/2025</td>
                <td>TDAH</td>
                <td><span class="nivel-alto">Alto</span></td>
                <td><button class="btn-ver" onclick="verDetalle(4)">Ver Detalle</button></td>
            </tr>
            <tr>
                <td>Laura Sánchez Díaz</td>
                <td>06/11/2025</td>
                <td>Sin indicadores</td>
                <td><span class="nivel-bajo">Bajo</span></td>
                <td><button class="btn-ver" onclick="verDetalle(5)">Ver Detalle</button></td>
            </tr>
            <tr>
                <td>Pedro Ramírez Cruz</td>
                <td>05/11/2025</td>
                <td>Fobia Social</td>
                <td><span class="nivel-medio">Medio</span></td>
                <td><button class="btn-ver" onclick="verDetalle(6)">Ver Detalle</button></td>
            </tr>
            <tr>
                <td>Sofia Morales Vega</td>
                <td>04/11/2025</td>
                <td>Trastorno de Pánico</td>
                <td><span class="nivel-alto">Alto</span></td>
                <td><button class="btn-ver" onclick="verDetalle(7)">Ver Detalle</button></td>
            </tr>
            <tr>
                <td>Miguel Herrera Castro</td>
                <td>03/11/2025</td>
                <td>Estrés Postraumático</td>
                <td><span class="nivel-alto">Alto</span></td>
                <td><button class="btn-ver" onclick="verDetalle(8)">Ver Detalle</button></td>
            </tr>
        </tbody>
    </table>

    <!-- Tabla de Alertas de Alto Riesgo -->
    <h2 class="section-title">⚠️ Alertas de Alto Riesgo</h2>
    <table class="alertas-table">
        <thead>
            <tr>
                <th>Estudiante</th>
                <th>Fecha de Evaluación</th>
                <th>Resultado</th>
                <th>Acción</th>
            </tr>
        </thead>
        <tbody>
            <tr>
                <td>María González Pérez</td>
                <td>10/11/2025</td>
                <td>Ansiedad Generalizada - Ideación Suicida</td>
                <td><button class="btn-ver" onclick="verDetalle(1)">Ver Detalle</button></td>
            </tr>
            <tr>
                <td>José Fernández Torres</td>
                <td>07/11/2025</td>
                <td>TDAH Severo - Comportamiento Impulsivo</td>
                <td><button class="btn-ver" onclick="verDetalle(4)">Ver Detalle</button></td>
            </tr>
            <tr>
                <td>Sofia Morales Vega</td>
                <td>04/11/2025</td>
                <td>Trastorno de Pánico - Crisis Frecuentes</td>
                <td><button class="btn-ver" onclick="verDetalle(7)">Ver Detalle</button></td>
            </tr>
            <tr>
                <td>Miguel Herrera Castro</td>
                <td>03/11/2025</td>
                <td>Estrés Postraumático - Flashbacks</td>
                <td><button class="btn-ver" onclick="verDetalle(8)">Ver Detalle</button></td>
            </tr>
        </tbody>
    </table>

    <!-- Gráficos de Tendencia -->
    <h2 class="section-title">📈 Análisis de Tendencias</h2>
    <div class="graficos-container">
        <div class="grafico-card">
            <h3>Trastornos Más Frecuentes</h3>
            <iframe src="grafico_trastornos.html"></iframe>
        </div>
        <div class="grafico-card">
            <h3>Evolución Mensual de Casos</h3>
            <iframe src="grafico_evolucion.html"></iframe>
        </div>
    </div>
</div>

<script>
    function verDetalle(id) {
        alert('Ver detalle de evaluación #' + id + '\n(Funcionalidad en desarrollo)');
    }
</script>