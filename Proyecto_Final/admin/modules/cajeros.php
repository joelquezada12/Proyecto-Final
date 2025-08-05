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
    $telefono = $_POST['telefono'] ?? '';
    $direccion = $_POST['direccion'] ?? '';
    $salario = $_POST['salario'] ?? 0;
    $horario = $_POST['horario'] ?? '';
    $comision = $_POST['comision'] ?? 0;
    
    try {
        if (empty($id)) {
            // Insertar nuevo cajero
            $stmt = $conn->prepare("INSERT INTO cajero (nombre, telefono, direccion, salario, horario, comision) VALUES (?, ?, ?, ?, ?, ?)");
            $stmt->execute([$nombre, $telefono, $direccion, $salario, $horario, $comision]);
            $mensaje = "Cajero agregado correctamente";
        } else {
            // Actualizar cajero existente
            $stmt = $conn->prepare("UPDATE cajero SET nombre = ?, telefono = ?, direccion = ?, salario = ?, horario = ?, comision = ? WHERE id_cajero = ?");
            $stmt->execute([$nombre, $telefono, $direccion, $salario, $horario, $comision, $id]);
            $mensaje = "Cajero actualizado correctamente";
        }
        
        $_SESSION['mensaje'] = $mensaje;
        header("Location: " . ADMIN_PATH . "/?module=cajeros");
        exit();
    } catch (PDOException $e) {
        $error = "Error al guardar el cajero: " . $e->getMessage();
    }
}

// Obtener cajero para edición
$cajero = null;
if ($accion === 'editar' && $id > 0) {
    $stmt = $conn->prepare("SELECT * FROM cajero WHERE id_cajero = ?");
    $stmt->execute([$id]);
    $cajero = $stmt->fetch();
}

// Eliminar cajero
if ($accion === 'eliminar' && $id > 0) {
    try {
        // Verificar si hay facturas asociadas
        $stmt = $conn->prepare("SELECT COUNT(*) FROM factura WHERE id_cajero = ?");
        $stmt->execute([$id]);
        $count = $stmt->fetchColumn();
        
        if ($count > 0) {
            $_SESSION['error'] = "No se puede eliminar, hay facturas asociadas a este cajero";
        } else {
            $stmt = $conn->prepare("DELETE FROM cajero WHERE id_cajero = ?");
            $stmt->execute([$id]);
            $_SESSION['mensaje'] = "Cajero eliminado correctamente";
        }
        
        header("Location: " . ADMIN_PATH . "/?module=cajeros");
        exit();
    } catch (PDOException $e) {
        $error = "Error al eliminar el cajero: " . $e->getMessage();
    }
}

// Obtener lista de cajeros
$cajeros = $conn->query("SELECT * FROM cajero ORDER BY nombre")->fetchAll();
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
                <i class="bi bi-person-badge me-2"></i> Listado de Cajeros
            </h5>
            <button class="btn btn-primary btn-sm" data-bs-toggle="modal" data-bs-target="#cajeroModal">
                <i class="bi bi-plus-lg me-1"></i> Nuevo Cajero
            </button>
        </div>
        <div class="card-body">
            <div class="table-responsive">
                <table class="table table-hover" id="tablaCajeros">
                    <thead class="table-light">
                        <tr>
                            <th>ID</th>
                            <th>Nombre</th>
                            <th>Teléfono</th>
                            <th>Salario</th>
                            <th>Horario</th>
                            <th>Comisión</th>
                            <th>Acciones</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach ($cajeros as $c): ?>
                        <tr>
                            <td><?php echo $c['id_cajero']; ?></td>
                            <td><?php echo htmlspecialchars($c['nombre']); ?></td>
                            <td><?php echo $c['telefono']; ?></td>
                            <td>$<?php echo number_format($c['salario'], 2); ?></td>
                            <td><?php echo htmlspecialchars($c['horario']); ?></td>
                            <td><?php echo $c['comision']; ?>%</td>
                            <td>
                                <a href="<?php echo ADMIN_PATH; ?>/?module=cajeros&accion=editar&id=<?php echo $c['id_cajero']; ?>" 
                                   class="btn btn-sm btn-warning">
                                    <i class="bi bi-pencil"></i>
                                </a>
                                <a href="<?php echo ADMIN_PATH; ?>/?module=cajeros&accion=eliminar&id=<?php echo $c['id_cajero']; ?>" 
                                   class="btn btn-sm btn-danger" 
                                   onclick="return confirm('¿Eliminar este cajero?')">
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

<!-- Modal para cajero -->
<div class="modal fade" id="cajeroModal" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog">
        <div class="modal-content">
            <div class="modal-header">
                <h5 class="modal-title"><?php echo empty($cajero) ? 'Nuevo Cajero' : 'Editar Cajero'; ?></h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
            </div>
            <form method="POST" action="<?php echo ADMIN_PATH; ?>/?module=cajeros">
                <div class="modal-body">
                    <input type="hidden" name="id" value="<?php echo $cajero['id_cajero'] ?? ''; ?>">
                    <div class="mb-3">
                        <label for="nombre" class="form-label">Nombre</label>
                        <input type="text" class="form-control" id="nombre" name="nombre" 
                               value="<?php echo $cajero['nombre'] ?? ''; ?>" required>
                    </div>
                    <div class="mb-3">
                        <label for="telefono" class="form-label">Teléfono</label>
                        <input type="text" class="form-control" id="telefono" name="telefono" 
                               value="<?php echo $cajero['telefono'] ?? ''; ?>">
                    </div>
                    <div class="mb-3">
                        <label for="direccion" class="form-label">Dirección</label>
                        <input type="text" class="form-control" id="direccion" name="direccion" 
                               value="<?php echo $cajero['direccion'] ?? ''; ?>">
                    </div>
                    <div class="row mb-3">
                        <div class="col-md-6">
                            <label for="salario" class="form-label">Salario</label>
                            <div class="input-group">
                                <span class="input-group-text">$</span>
                                <input type="number" step="0.01" class="form-control" id="salario" name="salario" 
                                       value="<?php echo $cajero['salario'] ?? ''; ?>" required>
                            </div>
                        </div>
                        <div class="col-md-6">
                            <label for="comision" class="form-label">Comisión (%)</label>
                            <input type="number" class="form-control" id="comision" name="comision" 
                                   value="<?php echo $cajero['comision'] ?? 0; ?>" required>
                        </div>
                    </div>
                    <div class="mb-3">
                        <label for="horario" class="form-label">Horario</label>
                        <input type="text" class="form-control" id="horario" name="horario" 
                               value="<?php echo $cajero['horario'] ?? ''; ?>" required>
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
    $('#tablaCajeros').DataTable({
        language: {
            url: '//cdn.datatables.net/plug-ins/1.11.5/i18n/es-ES.json'
        },
        order: [[1, 'asc']]
    });
    
    <?php if ($accion === 'editar'): ?>
        $('#cajeroModal').modal('show');
    <?php endif; ?>
});
</script>