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
    $direccion = $_POST['direccion'] ?? '';
    $telefono = $_POST['telefono'] ?? '';
    
    try {
        if (empty($id)) {
            // Insertar nuevo laboratorio
            $stmt = $conn->prepare("INSERT INTO laboratorio (nombre, direccion, telefono) VALUES (?, ?, ?)");
            $stmt->execute([$nombre, $direccion, $telefono]);
            $mensaje = "Laboratorio agregado correctamente";
        } else {
            // Actualizar laboratorio existente
            $stmt = $conn->prepare("UPDATE laboratorio SET nombre = ?, direccion = ?, telefono = ? WHERE id_laboratorio = ?");
            $stmt->execute([$nombre, $direccion, $telefono, $id]);
            $mensaje = "Laboratorio actualizado correctamente";
        }
        
        $_SESSION['mensaje'] = $mensaje;
        header("Location: " . ADMIN_PATH . "/?module=laboratorios");
        exit();
    } catch (PDOException $e) {
        $error = "Error al guardar el laboratorio: " . $e->getMessage();
    }
}

// Obtener laboratorio para edición
$laboratorio = null;
if ($accion === 'editar' && $id > 0) {
    $stmt = $conn->prepare("SELECT * FROM laboratorio WHERE id_laboratorio = ?");
    $stmt->execute([$id]);
    $laboratorio = $stmt->fetch();
}

// Eliminar laboratorio
if ($accion === 'eliminar' && $id > 0) {
    try {
        // Verificar si hay medicinas asociadas
        $stmt = $conn->prepare("SELECT COUNT(*) FROM medicina WHERE id_laboratorio = ?");
        $stmt->execute([$id]);
        $count = $stmt->fetchColumn();
        
        if ($count > 0) {
            $_SESSION['error'] = "No se puede eliminar, hay medicinas asociadas a este laboratorio";
        } else {
            $stmt = $conn->prepare("DELETE FROM laboratorio WHERE id_laboratorio = ?");
            $stmt->execute([$id]);
            $_SESSION['mensaje'] = "Laboratorio eliminado correctamente";
        }
        
        header("Location: " . ADMIN_PATH . "/?module=laboratorios");
        exit();
    } catch (PDOException $e) {
        $error = "Error al eliminar el laboratorio: " . $e->getMessage();
    }
}

// Obtener lista de laboratorios
$laboratorios = $conn->query("SELECT * FROM laboratorio ORDER BY nombre")->fetchAll();
?>

<div class="container-fluid">
    <?php if (isset($error)): ?>
        <div class="alert alert-danger"><?php echo $error; ?></div>
    <?php endif; ?>
    
    <?php if (isset($_SESSION['error'])): ?>
        <div class="alert alert-danger"><?php echo $_SESSION['error']; unset($_SESSION['error']); ?></div>
    <?php endif; ?>
    
    <?php if (isset($_SESSION['mensaje'])): ?>
        <div class="alert alert-success"><?php echo $_SESSION['mensaje']; unset($_SESSION['mensaje']); ?></div>
    <?php endif; ?>

    <div class="card shadow-sm mb-4">
        <div class="card-header d-flex justify-content-between align-items-center">
            <h5 class="mb-0">
                <i class="bi bi-building me-2"></i> Listado de Laboratorios
            </h5>
            <button class="btn btn-primary btn-sm" data-bs-toggle="modal" data-bs-target="#laboratorioModal">
                <i class="bi bi-plus-lg me-1"></i> Nuevo Laboratorio
            </button>
        </div>
        <div class="card-body">
            <div class="table-responsive">
                <table class="table table-hover" id="tablaLaboratorios">
                    <thead class="table-light">
                        <tr>
                            <th>ID</th>
                            <th>Nombre</th>
                            <th>Dirección</th>
                            <th>Teléfono</th>
                            <th>Acciones</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach ($laboratorios as $lab): ?>
                        <tr>
                            <td><?php echo $lab['id_laboratorio']; ?></td>
                            <td><?php echo htmlspecialchars($lab['nombre']); ?></td>
                            <td><?php echo htmlspecialchars($lab['direccion']); ?></td>
                            <td><?php echo $lab['telefono']; ?></td>
                            <td>
                                <a href="<?php echo ADMIN_PATH; ?>/?module=laboratorios&accion=editar&id=<?php echo $lab['id_laboratorio']; ?>" 
                                   class="btn btn-sm btn-warning">
                                    <i class="bi bi-pencil"></i>
                                </a>
                                <a href="<?php echo ADMIN_PATH; ?>/?module=laboratorios&accion=eliminar&id=<?php echo $lab['id_laboratorio']; ?>" 
                                   class="btn btn-sm btn-danger" 
                                   onclick="return confirm('¿Eliminar este laboratorio?')">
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

<!-- Modal para laboratorio -->
<div class="modal fade" id="laboratorioModal" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog">
        <div class="modal-content">
            <div class="modal-header">
                <h5 class="modal-title"><?php echo empty($laboratorio) ? 'Nuevo Laboratorio' : 'Editar Laboratorio'; ?></h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
            </div>
            <form method="POST" action="<?php echo ADMIN_PATH; ?>/?module=laboratorios">
                <div class="modal-body">
                    <input type="hidden" name="id" value="<?php echo $laboratorio['id_laboratorio'] ?? ''; ?>">
                    <div class="mb-3">
                        <label for="nombre" class="form-label">Nombre</label>
                        <input type="text" class="form-control" id="nombre" name="nombre" 
                               value="<?php echo $laboratorio['nombre'] ?? ''; ?>" required>
                    </div>
                    <div class="mb-3">
                        <label for="direccion" class="form-label">Dirección</label>
                        <input type="text" class="form-control" id="direccion" name="direccion" 
                               value="<?php echo $laboratorio['direccion'] ?? ''; ?>">
                    </div>
                    <div class="mb-3">
                        <label for="telefono" class="form-label">Teléfono</label>
                        <input type="text" class="form-control" id="telefono" name="telefono" 
                               value="<?php echo $laboratorio['telefono'] ?? ''; ?>">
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
    $('#tablaLaboratorios').DataTable({
        language: {
            url: '//cdn.datatables.net/plug-ins/1.11.5/i18n/es-ES.json'
        },
        order: [[1, 'asc']]
    });
    
    <?php if ($accion === 'editar'): ?>
        $('#laboratorioModal').modal('show');
    <?php endif; ?>
});
</script>