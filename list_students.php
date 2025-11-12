<?php
require_once 'config.php';
checkRole('psychologist');

$page = isset($_GET['page']) ? (int)$_GET['page'] : 1;
$per_page = 7;
$offset = ($page - 1) * $per_page;

$db = getDB();

// === ESTADÍSTICAS GLOBALES ===
$stats = [
    'total' => 0,
    'male' => 0,
    'female' => 0,
    'other' => 0,
    'top_grade' => 'N/A',
    'top_grade_count' => 0
];

// Total y géneros
$res = $db->query("SELECT gender, COUNT(*) as count FROM students GROUP BY gender");
while ($row = $res->fetch_assoc()) {
    $stats['total'] += $row['count'];
    $stats[$row['gender']] = $row['count'];
}

// Grado con más alumnos
$res = $db->query("SELECT grade, COUNT(*) as count FROM students GROUP BY grade ORDER BY count DESC LIMIT 1");
if ($res && $res->num_rows > 0) {
    $row = $res->fetch_assoc();
    $stats['top_grade'] = $row['grade'];
    $stats['top_grade_count'] = $row['count'];
}

// === PAGINACIÓN Y LISTADO ===
$count_result = $db->query("SELECT COUNT(*) as total FROM students");
$total_count = $count_result->fetch_assoc()['total'];
$total_pages = ceil($total_count / $per_page);

$stmt = $db->prepare("
    SELECT student_id, dni, first_name, last_name, birth_date, gender, grade, section, address, phone
    FROM students
    ORDER BY student_id DESC
    LIMIT ? OFFSET ?
");
$stmt->bind_param("ii", $per_page, $offset);
$stmt->execute();
$result = $stmt->get_result();
$students = $result->fetch_all(MYSQLI_ASSOC);

$stmt->close();
$db->close();

// Calcular porcentajes
$female_pct = $stats['total'] ? round(($stats['female'] / $stats['total']) * 100, 1) : 0;
$male_pct   = $stats['total'] ? round(($stats['male'] / $stats['total']) * 100, 1) : 0;
$other_pct  = $stats['total'] ? round(($stats['other'] / $stats['total']) * 100, 1) : 0;
?>
<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <title>Lista de Estudiantes</title>
    <meta name="viewport" content="width=device-width,initial-scale=1">
    <style>
        :root{
            --bg:#f5f7fa;
            --card:#ffffff;
            --accent-1:#1d3557;
            --accent-2:#457b9d;
            --muted:#6b7280;
        }

        html,body{height:100%;margin:0;font-family: Arial, sans-serif;background:var(--bg);}

        .students-container {
            width: 94%;
            max-width: 1200px;
            margin: 40px auto;
            background: var(--card);
            border-radius: 16px;
            padding: 28px 30px;
            box-shadow: 0 10px 30px rgba(0,0,0,0.08);
        }

        h1{
            margin:0 0 18px 0;
            color: var(--accent-1);
            font-size: 28px;
            font-weight:700;
            display:flex;
            align-items:center;
            gap:10px;
        }

        /* === TARJETAS DE ESTADÍSTICAS === */
        .stats-grid{
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(220px, 1fr));
            gap: 18px;
            margin-bottom: 24px;
        }
        .stat-card{
            background: linear-gradient(135deg,#fff,#f8fafc);
            border-radius:14px;
            padding:18px 20px;
            box-shadow: 0 4px 14px rgba(0,0,0,0.05);
            display:flex;
            align-items:center;
            gap:14px;
            transition:transform .18s ease;
        }
        .stat-card:hover{ transform: translateY(-3px); }
        .stat-icon{
            font-size:30px;
        }
        .stat-info h2{
            margin:0;
            font-size:22px;
            color:var(--accent-1);
        }
        .stat-info p{
            margin:4px 0 0 0;
            font-size:13px;
            color:var(--muted);
            font-weight:600;
        }

        /* Buscador + botón */
        .search-add-row{ display:flex; gap:16px; align-items:center; margin: 18px 0 22px 0; }
        #students-searchInput{
            flex:1;
            padding:12px 16px;
            border-radius:10px;
            border:2px solid #e0e0e0;
            font-size:14px;
            transition: all .18s ease;
        }
        #students-searchInput:focus{ outline:none; border-color:var(--accent-2); box-shadow:0 0 0 6px rgba(69,123,157,0.06); }

        .btn-add{
            padding:12px 20px; height:46px;
            background: linear-gradient(135deg,#4CAF50 0%,#45a049 100%);
            color:#fff; border:none; border-radius:10px; cursor:pointer; font-weight:600;
            box-shadow:0 4px 12px rgba(76,175,80,0.28);
            transition: transform .18s ease, box-shadow .18s ease;
        }
        .btn-add:hover{ transform: translateY(-2px); box-shadow:0 6px 18px rgba(76,175,80,0.36); }

        /* Tabla */
        .students-table{
            width:100%;
            border-collapse:collapse;
            background:var(--card);
            border-radius:12px;
            overflow:hidden;
            box-shadow:0 6px 18px rgba(0,0,0,0.04);
        }
        .students-table thead{
            background: linear-gradient(135deg,var(--accent-1) 0%, var(--accent-2) 100%);
            color:#fff;
        }
        th, td{ padding:12px; font-size:14px; }
        th{ text-align:left; font-weight:600; }
        td{ color:var(--accent-1); border-bottom:1px solid #f0f0f0; vertical-align:middle; }

        .gender-badge{ display:inline-block; padding:6px 10px; border-radius:12px; font-weight:600; font-size:13px; color:#fff; }
        .gender-male{ background:#1976d2; } .gender-female{ background:#d81b60; } .gender-other{ background:#6a1b9a; }
        .grade-badge{ background:#fff3e0; color:#e65100; padding:6px 10px; border-radius:12px; font-weight:600; font-size:13px; }

        /* Paginación */
        .pagination-container{ margin-top:18px; display:flex; justify-content:center; align-items:center; gap:14px; }
        .students-page-btn{ width:44px; height:44px; border-radius:50%; border:none; background: linear-gradient(135deg,#457b9d 0%, #1d3557 100%); color:#fff; font-size:18px; cursor:pointer; box-shadow:0 6px 16px rgba(69,123,157,0.24); }
        .students-page-btn:disabled{ opacity:.28; cursor:not-allowed; }
        .page-number{ background:#f0f4f2; padding:8px 14px; border-radius:8px; font-weight:700; color:var(--accent-1); }

        .empty-state{ text-align:center; padding:44px 18px; color:var(--muted); }

        @media (max-width:900px){
            .students-container{ padding:20px; }
            .students-table th, .students-table td{ padding:10px 8px; font-size:13px; }
        }
    </style>
</head>
<body>

<div class="students-container">
    <h1>🎓 Lista de Estudiantes</h1>

    <!-- === TARJETAS ESTADÍSTICAS === -->
    <div class="stats-grid">
        <div class="stat-card">
            <div class="stat-icon">👥</div>
            <div class="stat-info">
                <h2><?php echo $stats['total']; ?></h2>
                <p>Total registrados</p>
            </div>
        </div>
        <div class="stat-card">
            <div class="stat-icon">👩</div>
            <div class="stat-info">
                <h2><?php echo $female_pct; ?>%</h2>
                <p>Femenino (<?php echo $stats['female']; ?>)</p>
            </div>
        </div>
        <div class="stat-card">
            <div class="stat-icon">👨</div>
            <div class="stat-info">
                <h2><?php echo $male_pct; ?>%</h2>
                <p>Masculino (<?php echo $stats['male']; ?>)</p>
            </div>
        </div>
        <div class="stat-card">
            <div class="stat-icon">🏫</div>
            <div class="stat-info">
                <h2><?php echo htmlspecialchars($stats['top_grade']); ?></h2>
                <p>Grado con más alumnos (<?php echo $stats['top_grade_count']; ?>)</p>
            </div>
        </div>
    </div>

    <!-- BUSCADOR -->
    <div class="search-add-row">
        <input id="students-searchInput" type="text" placeholder="🔍 Buscar por DNI, nombre o apellido...">
        <a href="student_add.php" style="text-decoration:none"><button class="btn-add" type="button">➕ Agregar Estudiante</button></a>
    </div>

    <?php if (empty($students)): ?>
        <div class="empty-state">
            <div class="icon">📚</div>
            <div class="text">No hay estudiantes registrados</div>
        </div>
    <?php else: ?>
        <table class="students-table" id="students-table">
            <thead>
                <tr>
                    <th>DNI</th>
                    <th>Nombre</th>
                    <th>Apellido</th>
                    <th>F. Nacimiento</th>
                    <th>Género</th>
                    <th>Grado</th>
                    <th>Sección</th>
                    <th>Teléfono</th>
                </tr>
            </thead>
            <tbody>
                <?php foreach ($students as $student): ?>
                <tr>
                    <td><strong><?= htmlspecialchars($student['dni']); ?></strong></td>
                    <td><?= htmlspecialchars($student['first_name']); ?></td>
                    <td><?= htmlspecialchars($student['last_name']); ?></td>
                    <td><?= date('d/m/Y', strtotime($student['birth_date'])); ?></td>
                    <td>
                        <?php
                            $g = $student['gender'];
                            if ($g === 'male') { $label = '👨 Masculino'; $class = 'gender-male'; }
                            elseif ($g === 'female') { $label = '👩 Femenino'; $class = 'gender-female'; }
                            else { $label = '⚧ Otro'; $class = 'gender-other'; }
                        ?>
                        <span class="gender-badge <?= $class; ?>"><?= $label; ?></span>
                    </td>
                    <td><span class="grade-badge"><?= htmlspecialchars($student['grade']); ?></span></td>
                    <td><?= htmlspecialchars($student['section']); ?></td>
                    <td><?= htmlspecialchars($student['phone']); ?></td>
                </tr>
                <?php endforeach; ?>
            </tbody>
        </table>

        <div class="pagination-container">
            <form method="GET" style="display:inline;">
                <input type="hidden" name="page" value="<?= max(1, $page - 1); ?>">
                <button type="submit" class="students-page-btn" <?= $page <= 1 ? 'disabled' : ''; ?>>‹</button>
            </form>
            <div class="page-number">Página <?= $page; ?> de <?= $total_pages; ?></div>
            <form method="GET" style="display:inline;">
                <input type="hidden" name="page" value="<?= min($total_pages, $page + 1); ?>">
                <button type="submit" class="students-page-btn" <?= $page >= $total_pages ? 'disabled' : ''; ?>>›</button>
            </form>
        </div>
    <?php endif; ?>
</div>

<script>
document.getElementById('students-searchInput').addEventListener('input', function(){
    const q = this.value.toLowerCase().trim();
    const rows = document.querySelectorAll('#students-table tbody tr');
    rows.forEach(r=>{
        const dni = r.children[0].innerText.toLowerCase();
        const name = r.children[1].innerText.toLowerCase();
        const last = r.children[2].innerText.toLowerCase();
        r.style.display = (dni.includes(q)||name.includes(q)||last.includes(q)) ? '' : 'none';
    });
});
</script>

</body>
</html>
