<?php
require_once 'config.php';
checkRole('admin');

$page = isset($_GET['page']) ? (int)$_GET['page'] : 1;
$per_page = 7;
$offset = ($page - 1) * $per_page;

$db = getDB();

// Obtener total de estudiantes
$count_result = $db->query("SELECT COUNT(*) as total FROM students");
$total_count = $count_result->fetch_assoc()['total'];
$total_pages = ceil($total_count / $per_page);

// Obtener estudiantes para la página actual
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
?>

<style>
.students-container {
    max-width: 1400px;
    margin: 0 auto;
    padding: 20px;
}

.students-container h1 {
    color: #1d3557;
    font-size: 32px;
    margin-bottom: 30px;
}

.search-add-row {
    display: flex;
    align-items: center;
    gap: 15px;
    margin-bottom: 25px;
}

#students-searchInput {
    flex: 1;
    padding: 12px 16px;
    border-radius: 10px;
    border: 2px solid #e0e0e0;
    font-size: 14px;
    transition: all 0.3s;
}

#students-searchInput:focus {
    outline: none;
    border-color: #457b9d;
    box-shadow: 0 0 0 3px rgba(69, 123, 157, 0.1);
}

.btn-add {
    padding: 12px 24px;
    height: 46px;
    background: linear-gradient(135deg, #4CAF50 0%, #45a049 100%);
    color: white;
    border: none;
    border-radius: 10px;
    cursor: pointer;
    font-size: 14px;
    font-weight: 600;
    transition: all 0.3s;
    box-shadow: 0 4px 12px rgba(76, 175, 80, 0.3);
}

.btn-add:hover {
    transform: translateY(-2px);
    box-shadow: 0 6px 16px rgba(76, 175, 80, 0.4);
}

.students-table {
    width: 100%;
    border-collapse: collapse;
    background-color: white;
    border-radius: 16px;
    overflow: hidden;
    box-shadow: 0 8px 20px rgba(0, 0, 0, 0.1);
}

.students-table thead {
    background: linear-gradient(135deg, #1d3557 0%, #457b9d 100%);
    color: white;
}

.students-table th {
    padding: 16px 12px;
    text-align: left;
    font-size: 14px;
    font-weight: 600;
    letter-spacing: 0.5px;
}

.students-table td {
    padding: 14px 12px;
    border-bottom: 1px solid #f0f0f0;
    font-size: 14px;
    color: #1d3557;
}

.students-table tbody tr {
    transition: all 0.3s;
}

.students-table tbody tr:hover {
    background-color: #f0f8ff;
    transform: scale(1.01);
}

.students-table tbody tr:last-child td {
    border-bottom: none;
}

.students-table a {
    text-decoration: none;
}

.students-table button {
    background: linear-gradient(135deg, #457b9d 0%, #1d3557 100%);
    color: white;
    border: none;
    border-radius: 8px;
    padding: 8px 14px;
    cursor: pointer;
    font-size: 13px;
    margin: 2px;
    transition: all 0.3s;
    box-shadow: 0 2px 8px rgba(69, 123, 157, 0.3);
}

.students-table button:hover {
    transform: translateY(-2px);
    box-shadow: 0 4px 12px rgba(69, 123, 157, 0.5);
}

.gender-badge {
    padding: 4px 10px;
    border-radius: 12px;
    font-size: 12px;
    font-weight: 600;
}

.gender-M {
    background-color: #e3f2fd;
    color: #1976d2;
}

.gender-F {
    background-color: #fce4ec;
    color: #c2185b;
}

.grade-badge {
    background-color: #fff3e0;
    color: #e65100;
    padding: 4px 10px;
    border-radius: 12px;
    font-size: 12px;
    font-weight: 600;
}

.pagination-container {
    margin-top: 25px;
    text-align: center;
    display: flex;
    justify-content: center;
    align-items: center;
    gap: 15px;
}

.students-page-btn {
    background: linear-gradient(135deg, #457b9d 0%, #1d3557 100%);
    color: white;
    border: none;
    border-radius: 50%;
    width: 45px;
    height: 45px;
    font-size: 18px;
    font-weight: bold;
    cursor: pointer;
    transition: all 0.3s;
    box-shadow: 0 4px 12px rgba(69, 123, 157, 0.3);
}

.students-page-btn:hover:not(:disabled) {
    transform: translateY(-2px);
    box-shadow: 0 6px 16px rgba(69, 123, 157, 0.5);
}

.students-page-btn:disabled {
    opacity: 0.3;
    cursor: not-allowed;
    transform: none;
}

.page-number {
    font-size: 16px;
    font-weight: bold;
    color: #1d3557;
    padding: 8px 16px;
    background-color: #f0f4f2;
    border-radius: 8px;
}

.empty-state {
    text-align: center;
    padding: 60px 20px;
    color: #6b7280;
}

.empty-state-icon {
    font-size: 64px;
    margin-bottom: 16px;
}

.empty-state-text {
    font-size: 18px;
    color: #457b9d;
}
</style>

<div class="students-container">
    <h1>🎓 Lista de Estudiantes</h1>

    <div class="search-add-row">
        <input type="text" id="students-searchInput" placeholder="🔍 Buscar por DNI, nombre o apellido...">
        <a href="student_add.php" style="text-decoration: none;">
            <button type="button" class="btn-add">➕ Agregar Estudiante</button>
        </a>
    </div>

    <?php if (empty($students)): ?>
    <div class="empty-state">
        <div class="empty-state-icon">📚</div>
        <div class="empty-state-text">No hay estudiantes registrados</div>
    </div>
    <?php else: ?>
    <table class="students-table">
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
                <th>Acciones</th>
            </tr>
        </thead>
        <tbody>
            <?php foreach ($students as $student): ?>
            <tr>
                <td><strong><?php echo htmlspecialchars($student['dni']); ?></strong></td>
                <td><?php echo htmlspecialchars($student['first_name']); ?></td>
                <td><?php echo htmlspecialchars($student['last_name']); ?></td>
                <td><?php echo date('d/m/Y', strtotime($student['birth_date'])); ?></td>
                <td>
                    <span class="gender-badge gender-<?php echo htmlspecialchars($student['gender']); ?>">
                        <?php
                            if ($student['gender'] === 'male') {
                                echo '👨 Masculino';
                            } elseif ($student['gender'] === 'female') {
                                echo '👩 Femenino';
                            } else {
                                echo '⚧ Other';
                            }
                        ?>
                    </span>

                </td>
                <td><span class="grade-badge"><?php echo htmlspecialchars($student['grade']); ?></span></td>
                <td><?php echo htmlspecialchars($student['section']); ?></td>
                <td><?php echo htmlspecialchars($student['phone']); ?></td>
                <td>
                    <a href="student_edit.php?id=<?php echo $student['student_id']; ?>"><button>✏️ Editar</button></a>
                    <a href="student_delete.php?id=<?php echo $student['student_id']; ?>" onclick="return confirm('¿Eliminar este estudiante?')"><button>🗑️ Eliminar</button></a>
                    <a href="student_view.php?id=<?php echo $student['student_id']; ?>"><button>👁️ Ver</button></a>
                </td>
            </tr>
            <?php endforeach; ?>
        </tbody>
    </table>

    <div class="pagination-container">
        <button class="students-page-btn" onclick="loadStudents(<?php echo $page - 1; ?>)" <?php echo $page <= 1 ? 'disabled' : ''; ?>>
            ‹
        </button>
        <span class="page-number">Página <?php echo $page; ?> de <?php echo $total_pages; ?></span>
        <button class="students-page-btn" onclick="loadStudents(<?php echo $page + 1; ?>)" <?php echo $page >= $total_pages ? 'disabled' : ''; ?>>
            ›
        </button>
    </div>
    <?php endif; ?>
</div>