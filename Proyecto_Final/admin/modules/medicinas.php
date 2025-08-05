<?php
require_once __DIR__ . '/../../includes/config.php';
require_once __DIR__ . '/../../includes/auth.php';

verificarAutenticacion();
soloParaRoles(['dba']);

$conn = conectarDB();
$accion = $_GET['accion'] ?? '';
$id = $_GET['id'] ?? 0;

// Procesar acciones
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $id = $_POST['id'] ?? 0;
    $nombre = $_POST['nombre'] ?? '';
    $precio = $_POST['precio'] ?? 0;
    $stock = $_POST['stock'] ?? 0;
    $id_laboratorio = $_POST['id_laboratorio'] ?? 0;
    
    try {
        if (empty($id)) {
            // Insertar nueva medicina
            $stmt = $conn->prepare("INSERT INTO medicina (nombre, precio, stock, id_laboratorio) VALUES (?, ?, ?, ?)");
            $stmt->execute([$nombre, $precio, $stock, $id_laboratorio]);
            $mensaje = "Medicina agregada correctamente";
        } else {
            // Actualizar medicina existente
            $stmt = $conn->prepare("UPDATE medicina SET nombre = ?, precio = ?, stock = ?, id_laboratorio = ? WHERE id_medicina = ?");
            $stmt->execute([$nombre, $precio, $stock, $id_laboratorio, $id]);
            $mensaje = "Medicina actualizada correctamente";
        }
        
        $_SESSION['mensaje'] = $mensaje;
        header("Location: " . ADMIN_PATH . "/?module=medicinas");
        exit();
    } catch (PDOException $e) {
        $error = "Error al guardar la medicina: " . $e->getMessage();
    }
}

// Obtener medicina para edición
$medicina = null;
if ($accion === 'editar' && $id > 0) {
    $stmt = $conn->prepare("SELECT * FROM medicina WHERE id_medicina = ?");
    $stmt->execute([$id]);
    $medicina = $stmt->fetch();
}

// Eliminar medicina
if ($accion === 'eliminar' && $id > 0) {
    try {
        $stmt = $conn->prepare("DELETE FROM medicina WHERE id_medicina = ?");
        $stmt->execute([$id]);
        $_SESSION['mensaje'] = "Medicina eliminada correctamente";
        header("Location: " . ADMIN_PATH . "/?module=medicinas");
        exit();
    } catch (PDOException $e) {
        $error = "Error al eliminar la medicina: " . $e->getMessage();
    }
}

// Obtener lista de medicinas con información de laboratorio
$medicinas = $conn->query("
    SELECT m.*, l.nombre as laboratorio 
    FROM medicina m 
    LEFT JOIN laboratorio l ON m.id_laboratorio = l.id_laboratorio
    ORDER BY m.nombre
")->fetchAll();

// Obtener laboratorios para el select
$laboratorios = $conn->query("SELECT * FROM laboratorio ORDER BY nombre")->fetchAll();
?>

<div class="container-fluid">
    <?php if (isset($error)): ?>
        <div class="alert alert-danger"><?php echo $error; ?></div>
    <?php endif; ?>
    
    <?php if (isset($_SESSION['mensaje'])): ?>
        <div class="alert alert-success"><?php echo $_SESSION['mensaje']; unset($_SESSION['mensaje']); ?></div>
    <?php endif; ?>

    <div class="card shadow-sm mb-4">
        <div class="card-header d-flex justify-content-between align-items-center">
            <h5 class="mb-0">
                <i class="bi bi-capsule me-2"></i> Listado de Medicinas
            </h5>
            <button class="btn btn-primary btn-sm" data-bs-toggle="modal" data-bs-target="#medicinaModal">
                <i class="bi bi-plus-lg me-1"></i> Nueva Medicina
            </button>
        </div>
        <div class="card-body">
            <div class="table-responsive">
                <table class="table table-hover" id="tablaMedicinas">
                    <thead class="table-light">
                        <tr>
                            <th>ID</th>
                            <th>Nombre</th>
                            <th>Precio</th>
                            <th>Stock</th>
                            <th>Laboratorio</th>
                            <th>Acciones</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach ($medicinas as $m): ?>
                        <tr>
                            <td><?php echo $m['id_medicina']; ?></td>
                            <td><?php echo htmlspecialchars($m['nombre']); ?></td>
                            <td>$<?php echo number_format($m['precio'], 2); ?></td>
                            <td><?php echo $m['stock']; ?></td>
                            <td><?php echo htmlspecialchars($m['laboratorio'] ?? 'N/A'); ?></td>
                            <td>
                                <a href="<?php echo ADMIN_PATH; ?>/?module=medicinas&accion=editar&id=<?php echo $m['id_medicina']; ?>" 
                                   class="btn btn-sm btn-warning">
                                    <i class="bi bi-pencil"></i>
                                </a>
                                <a href="<?php echo ADMIN_PATH; ?>/?module=medicinas&accion=eliminar&id=<?php echo $m['id_medicina']; ?>" 
                                   class="btn btn-sm btn-danger" 
                                   onclick="return confirm('¿Eliminar esta medicina?')">
                                    <i class="bi bi-trash"></i>
                                </a>
                            </td>
                        </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
        </div>
    </div>
</div>

<!-- Modal para medicina -->
<div class="modal fade" id="medicinaModal" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog">
        <div class="modal-content">
            <div class="modal-header">
                <h5 class="modal-title"><?php echo empty($medicina) ? 'Nueva Medicina' : 'Editar Medicina'; ?></h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
            </div>
            <form method="POST" action="<?php echo ADMIN_PATH; ?>/?module=medicinas">
                <div class="modal-body">
                    <input type="hidden" name="id" value="<?php echo $medicina['id_medicina'] ?? ''; ?>">
                    <div class="mb-3">
                        <label for="nombre" class="form-label">Nombre</label>
                        <input type="text" class="form-control" id="nombre" name="nombre" 
                               value="<?php echo $medicina['nombre'] ?? ''; ?>" required>
                    </div>
                    <div class="row mb-3">
                        <div class="col-md-6">
                            <label for="precio" class="form-label">Precio</label>
                            <div class="input-group">
                                <span class="input-group-text">$</span>
                                <input type="number" step="0.01" class="form-control" id="precio" name="precio" 
                                       value="<?php echo $medicina['precio'] ?? ''; ?>" required>
                            </div>
                        </div>
                        <div class="col-md-6">
                            <label for="stock" class="form-label">Stock</label>
                            <input type="number" class="form-control" id="stock" name="stock" 
                                   value="<?php echo $medicina['stock'] ?? 0; ?>" required>
                        </div>
                    </div>
                    <div class="mb-3">
                        <label for="id_laboratorio" class="form-label">Laboratorio</label>
                        <select class="form-select" id="id_laboratorio" name="id_laboratorio">
                            <option value="">Seleccionar laboratorio...</option>
                            <?php foreach ($laboratorios as $lab): ?>
                            <option value="<?php echo $lab['id_laboratorio']; ?>"
                                <?php echo (isset($medicina['id_laboratorio']) && $medicina['id_laboratorio'] == $lab['id_laboratorio']) ? 'selected' : ''; ?>>
                                <?php echo htmlspecialchars($lab['nombre']); ?>
                            </option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Cancelar</button>
                    <button type="submit" class="btn btn-primary">Guardar</button>
                </div>
            </form>
        </div>
    </div>
</div>

<script>
$(document).ready(function() {
    $('#tablaMedicinas').DataTable({
        language: {
            url: '//cdn.datatables.net/plug-ins/1.11.5/i18n/es-ES.json'
        },
        order: [[1, 'asc']]
    });
    
    <?php if ($accion === 'editar'): ?>
        $('#medicinaModal').modal('show');
    <?php endif; ?>
});
</script>