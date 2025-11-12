<?php
require_once 'config.php';
checkRole('admin');

$page = isset($_GET['page']) ? (int)$_GET['page'] : 1;
$per_page = 7;
$offset = ($page - 1) * $per_page;

$db = getDB();

// Obtener total de psicólogos
$count_result = $db->query("SELECT COUNT(*) as total FROM psychologists");
$total_count = $count_result->fetch_assoc()['total'];
$total_pages = ceil($total_count / $per_page);

// Obtener psicólogos para la página actual
$stmt = $db->prepare("
    SELECT p.psychologist_id, u.username, p.first_name, p.last_name, p.phone, p.specialty, p.address, p.email
    FROM psychologists p
    JOIN users u ON p.user_id = u.user_id
    ORDER BY p.psychologist_id DESC
    LIMIT ? OFFSET ?
");
$stmt->bind_param("ii", $per_page, $offset);
$stmt->execute();
$result = $stmt->get_result();
$psychologists = $result->fetch_all(MYSQLI_ASSOC);

$stmt->close();
$db->close();
?>

<style>
.psychologists-container {
    max-width: 1400px;
    margin: 0 auto;
    padding: 20px;
}

.psychologists-container h1 {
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

#psychologists-searchInput {
    flex: 1;
    padding: 12px 16px;
    border-radius: 10px;
    border: 2px solid #e0e0e0;
    font-size: 14px;
    transition: all 0.3s;
}

#psychologists-searchInput:focus {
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

.psychologists-table {
    width: 100%;
    border-collapse: collapse;
    background-color: white;
    border-radius: 16px;
    overflow: hidden;
    box-shadow: 0 8px 20px rgba(0, 0, 0, 0.1);
}

.psychologists-table thead {
    background: linear-gradient(135deg, #1d3557 0%, #457b9d 100%);
    color: white;
}

.psychologists-table th {
    padding: 16px 12px;
    text-align: left;
    font-size: 14px;
    font-weight: 600;
    letter-spacing: 0.5px;
}

.psychologists-table td {
    padding: 14px 12px;
    border-bottom: 1px solid #f0f0f0;
    font-size: 14px;
    color: #1d3557;
}

.psychologists-table tbody tr {
    transition: all 0.3s;
}

.psychologists-table tbody tr:hover {
    background-color: #f0f8ff;
    transform: scale(1.01);
}

.psychologists-table tbody tr:last-child td {
    border-bottom: none;
}

.psychologists-table a {
    text-decoration: none;
}

.psychologists-table button {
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

.psychologists-table button:hover {
    transform: translateY(-2px);
    box-shadow: 0 4px 12px rgba(69, 123, 157, 0.5);
}

.pagination-container {
    margin-top: 25px;
    text-align: center;
    display: flex;
    justify-content: center;
    align-items: center;
    gap: 15px;
}

.psychologists-page-btn {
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

.psychologists-page-btn:hover:not(:disabled) {
    transform: translateY(-2px);
    box-shadow: 0 6px 16px rgba(69, 123, 157, 0.5);
}

.psychologists-page-btn:disabled {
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

<div class="psychologists-container">
    <h1>👨‍⚕️ Lista de Psicólogos</h1>

    <div class="search-add-row">
        <input type="text" id="psychologists-searchInput" placeholder="🔍 Buscar por nombre, apellido o especialidad...">
        <a href="psychologist_add.php" style="text-decoration: none;">
            <button type="button" class="btn-add">➕ Agregar Psicólogo</button>
        </a>
    </div>

    <?php if (empty($psychologists)): ?>
    <div class="empty-state">
        <div class="empty-state-icon">📋</div>
        <div class="empty-state-text">No hay psicólogos registrados</div>
    </div>
    <?php else: ?>
    <table class="psychologists-table">
        <thead>
            <tr>
                <th>Usuario</th>
                <th>Nombre</th>
                <th>Apellido</th>
                <th>Teléfono</th>
                <th>Especialidad</th>
                <th>Dirección</th>
                <th>Email</th>
                <th>Acciones</th>
            </tr>
        </thead>
        <tbody>
            <?php foreach ($psychologists as $psy): ?>
            <tr>
                <td><strong><?php echo htmlspecialchars($psy['username']); ?></strong></td>
                <td><?php echo htmlspecialchars($psy['first_name']); ?></td>
                <td><?php echo htmlspecialchars($psy['last_name']); ?></td>
                <td><?php echo htmlspecialchars($psy['phone']); ?></td>
                <td><span style="background-color: #e8f5e9; color: #2e7d32; padding: 4px 10px; border-radius: 12px; font-size: 12px; font-weight: 600;"><?php echo htmlspecialchars($psy['specialty']); ?></span></td>
                <td><?php echo htmlspecialchars($psy['address']); ?></td>
                <td><?php echo htmlspecialchars($psy['email']); ?></td>
                <td>
                    <a href="psychologist_edit.php?id=<?php echo $psy['psychologist_id']; ?>"><button>✏️ Editar</button></a>
                    <a href="psychologist_delete.php?id=<?php echo $psy['psychologist_id']; ?>" onclick="return confirm('¿Eliminar este psicólogo?')"><button>🗑️ Eliminar</button></a>
                    <a href="psychologist_view.php?id=<?php echo $psy['psychologist_id']; ?>"><button>👁️ Ver</button></a>
                </td>
            </tr>
            <?php endforeach; ?>
        </tbody>
    </table>

    <div class="pagination-container">
        <button class="psychologists-page-btn" onclick="loadPsychologists(<?php echo $page - 1; ?>)" <?php echo $page <= 1 ? 'disabled' : ''; ?>>
            ‹
        </button>
        <span class="page-number">Página <?php echo $page; ?> de <?php echo $total_pages; ?></span>
        <button class="psychologists-page-btn" onclick="loadPsychologists(<?php echo $page + 1; ?>)" <?php echo $page >= $total_pages ? 'disabled' : ''; ?>>
            ›
        </button>
    </div>
    <?php endif; ?>
</div>

<script>
document.addEventListener('DOMContentLoaded', () => {
    const searchInput = document.getElementById('psychologists-searchInput');
    const rows = document.querySelectorAll('.psychologists-table tbody tr');

    searchInput.addEventListener('input', () => {
        const term = searchInput.value.toLowerCase().trim();

        rows.forEach(row => {
            const name = row.children[1].textContent.toLowerCase();
            const lastName = row.children[2].textContent.toLowerCase();
            const specialty = row.children[4].textContent.toLowerCase();

            // Mostrar solo las filas que coinciden con nombre, apellido o especialidad
            if (name.includes(term) || lastName.includes(term) || specialty.includes(term)) {
                row.style.display = '';
            } else {
                row.style.display = 'none';
            }
        });
    });
});
</script>
