<?php
require_once 'config.php';
checkRole('admin');

$page = isset($_GET['page']) ? (int)$_GET['page'] : 1;
$per_page = 7;
$offset = ($page - 1) * $per_page;

$db = getDB();

$count_result = $db->query("SELECT COUNT(*) as total FROM questionnaires");
$total_count = $count_result->fetch_assoc()['total'];
$total_pages = ceil($total_count / $per_page);

$stmt = $db->prepare("
    SELECT q.questionnaire_id, q.title, q.description, q.version, q.is_active, q.created_at, 
           u.username as created_by_name
    FROM questionnaires q
    LEFT JOIN users u ON q.created_by = u.user_id
    ORDER BY q.questionnaire_id DESC
    LIMIT ? OFFSET ?
");
$stmt->bind_param("ii", $per_page, $offset);
$stmt->execute();
$result = $stmt->get_result();
$questionnaires = $result->fetch_all(MYSQLI_ASSOC);

$stmt->close();
$db->close();
?>

<style>
/* --- Contenedor General --- */
.page-wrapper {
    display: flex;
    justify-content: center;
    padding: 40px;
    background-color: #f0f4f2;
}

.questionnaires-container {
    width: 100%;
    max-width: 1300px;
    background-color: #ffffff;
    border-radius: 16px;
    box-shadow: 0 8px 24px rgba(0,0,0,0.08);
    padding: 35px 40px;
    overflow: hidden;
}

/* --- Título --- */
.questionnaires-container h1 {
    color: #1d3557;
    font-size: 32px;
    margin-bottom: 25px;
    font-weight: 700;
    text-align: center;
}

/* --- Buscador y botón --- */
.search-add-row {
    display: flex;
    align-items: center;
    justify-content: space-between;
    gap: 20px;
    margin-bottom: 30px;
}

#questionnaires-searchInput {
    flex: 1;
    padding: 14px 18px;
    border-radius: 10px;
    border: 2px solid #dcdcdc;
    font-size: 15px;
    transition: all 0.3s;
}

#questionnaires-searchInput:focus {
    outline: none;
    border-color: #457b9d;
    box-shadow: 0 0 0 3px rgba(69, 123, 157, 0.15);
}

.btn-add {
    padding: 12px 26px;
    height: 48px;
    background: linear-gradient(135deg, #4CAF50 0%, #45a049 100%);
    color: white;
    border: none;
    border-radius: 10px;
    cursor: pointer;
    font-size: 15px;
    font-weight: 600;
    transition: all 0.3s;
    box-shadow: 0 4px 12px rgba(76, 175, 80, 0.3);
}

.btn-add:hover {
    transform: translateY(-2px);
    box-shadow: 0 6px 16px rgba(76, 175, 80, 0.45);
}

/* --- Tabla --- */
.table-wrapper {
    background: #ffffff;
    border-radius: 14px;
    box-shadow: 0 6px 18px rgba(0, 0, 0, 0.06);
    overflow: hidden;
}

.questionnaires-table {
    width: 100%;
    border-collapse: collapse;
    background-color: white;
}

.questionnaires-table thead {
    background: linear-gradient(135deg, #1d3557 0%, #457b9d 100%);
    color: white;
}

.questionnaires-table th {
    padding: 16px 14px;
    text-align: left;
    font-size: 14px;
    font-weight: 600;
    letter-spacing: 0.3px;
}

.questionnaires-table td {
    padding: 14px 14px;
    border-bottom: 1px solid #f0f0f0;
    font-size: 14.5px;
    color: #1d3557;
}

.questionnaires-table tbody tr:hover {
    background-color: #f1f7ff;
    transition: all 0.3s;
}

/* --- Badges --- */
.status-badge {
    padding: 6px 12px;
    border-radius: 12px;
    font-size: 13px;
    font-weight: 600;
    display: inline-block;
}

.status-active {
    background-color: #d4edda;
    color: #155724;
}

.status-inactive {
    background-color: #f8d7da;
    color: #721c24;
}

.version-badge {
    background-color: #e3f2fd;
    color: #1976d2;
    padding: 6px 12px;
    border-radius: 12px;
    font-size: 13px;
    font-weight: 600;
}

/* --- Botones de acción --- */
.questionnaires-table button {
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

.questionnaires-table button:hover {
    transform: translateY(-2px);
    box-shadow: 0 4px 12px rgba(69, 123, 157, 0.5);
}

/* --- Paginación --- */
.pagination-container {
    margin-top: 25px;
    display: flex;
    justify-content: center;
    align-items: center;
    gap: 15px;
}

.questionnaires-page-btn {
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

.questionnaires-page-btn:hover:not(:disabled) {
    transform: translateY(-2px);
    box-shadow: 0 6px 16px rgba(69, 123, 157, 0.5);
}

.questionnaires-page-btn:disabled {
    opacity: 0.3;
    cursor: not-allowed;
}

.page-number {
    font-size: 16px;
    font-weight: bold;
    color: #1d3557;
    padding: 8px 16px;
    background-color: #f0f4f2;
    border-radius: 8px;
}
</style>

<div class="page-wrapper">
  <div class="questionnaires-container">
    <h1>📝 Cuestionarios y Entrevistas</h1>

    <div class="search-add-row">
        <input type="text" id="questionnaires-searchInput" placeholder="🔍 Buscar por título o descripción...">
        <a href="questionnaire_add.php" style="text-decoration: none;">
            <button type="button" class="btn-add">➕ Agregar Cuestionario</button>
        </a>
    </div>

    <?php if (empty($questionnaires)): ?>
      <div style="text-align:center; padding:60px 20px; color:#6b7280;">
        <div style="font-size:60px;">📋</div>
        <div style="font-size:18px; color:#457b9d;">No hay cuestionarios registrados</div>
      </div>
    <?php else: ?>
      <div class="table-wrapper">
        <table class="questionnaires-table">
            <thead>
                <tr>
                    <th>ID</th>
                    <th>Título</th>
                    <th>Descripción</th>
                    <th>Versión</th>
                    <th>Estado</th>
                    <th>Creado por</th>
                    <th>Fecha Creación</th>
                    <th>Acciones</th>
                </tr>
            </thead>
            <tbody>
                <?php foreach ($questionnaires as $q): ?>
                <tr>
                    <td><strong>#<?php echo htmlspecialchars($q['questionnaire_id']); ?></strong></td>
                    <td><strong><?php echo htmlspecialchars($q['title']); ?></strong></td>
                    <td><span style="color:#6b7280;"><?php echo htmlspecialchars(substr($q['description'], 0, 60)) . (strlen($q['description']) > 60 ? '...' : ''); ?></span></td>
                    <td><span class="version-badge">v<?php echo htmlspecialchars($q['version']); ?></span></td>
                    <td>
                        <span class="status-badge <?php echo $q['is_active'] ? 'status-active' : 'status-inactive'; ?>">
                            <?php echo $q['is_active'] ? '✓ Activo' : '✗ Inactivo'; ?>
                        </span>
                    </td>
                    <td><?php echo htmlspecialchars($q['created_by_name'] ?? 'N/A'); ?></td>
                    <td><?php echo date('d/m/Y', strtotime($q['created_at'])); ?></td>
                    <td>
                        <a href="questionnaire_edit.php?id=<?php echo $q['questionnaire_id']; ?>"><button>✏️ Editar</button></a>
                        <a href="questionnaire_delete.php?id=<?php echo $q['questionnaire_id']; ?>" onclick="return confirm('¿Eliminar este cuestionario?')"><button>🗑️ Eliminar</button></a>
                        <a href="questionnaire_view.php?id=<?php echo $q['questionnaire_id']; ?>"><button>👁️ Ver</button></a>
                    </td>
                </tr>
                <?php endforeach; ?>
            </tbody>
        </table>
      </div>

      <div class="pagination-container">
          <button class="questionnaires-page-btn" onclick="loadQuestionnaires(<?php echo $page - 1; ?>)" <?php echo $page <= 1 ? 'disabled' : ''; ?>>‹</button>
          <span class="page-number">Página <?php echo $page; ?> de <?php echo $total_pages; ?></span>
          <button class="questionnaires-page-btn" onclick="loadQuestionnaires(<?php echo $page + 1; ?>)" <?php echo $page >= $total_pages ? 'disabled' : ''; ?>>›</button>
      </div>
    <?php endif; ?>
  </div>
</div>

<script>
function filterQuestionnairesTable() {
    const input = document.getElementById("questionnaires-searchInput");
    const filter = input.value.toLowerCase();
    const table = document.querySelector(".questionnaires-table");
    const trs = table.getElementsByTagName("tr");

    for (let i = 1; i < trs.length; i++) {
        const tds = trs[i].getElementsByTagName("td");
        if (tds.length > 0) {
            const title = tds[1].innerText.toLowerCase();
            const description = tds[2].innerText.toLowerCase();
            trs[i].style.display = (title.includes(filter) || description.includes(filter)) ? "" : "none";
        }
    }
}
document.getElementById("questionnaires-searchInput").addEventListener("keyup", filterQuestionnairesTable);
</script>
