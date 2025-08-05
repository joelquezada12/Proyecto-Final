<?php
$conn = conectarDB();
$accion = $_GET['accion'] ?? '';
$id = $_GET['id'] ?? 0;

// Procesar acciones
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $id = $_POST['id'] ?? 0;
    $nombre = $_POST['nombre'] ?? '';
    $telefono = $_POST['telefono'] ?? '';
    $direccion = $_POST['direccion'] ?? '';
    $email = $_POST['email'] ?? '';
    
    try {
        if (empty($id)) {
            // Insertar nuevo cliente
            $stmt = $conn->prepare("INSERT INTO cliente (nombre, telefono, direccion, email) VALUES (?, ?, ?, ?)");
            $stmt->execute([$nombre, $telefono, $direccion, $email]);
            $mensaje = "Cliente agregado correctamente";
        } else {
            // Actualizar cliente existente
            $stmt = $conn->prepare("UPDATE cliente SET nombre = ?, telefono = ?, direccion = ?, email = ? WHERE id_cliente = ?");
            $stmt->execute([$nombre, $telefono, $direccion, $email, $id]);
            $mensaje = "Cliente actualizado correctamente";
        }
        
        $_SESSION['mensaje'] = $mensaje;
        header("Location: " . ADMIN_PATH . "/?module=clientes");
        exit();
    } catch (PDOException $e) {
        $error = "Error al guardar el cliente: " . $e->getMessage();
    }
}

// Obtener cliente para edición
$cliente = null;
if ($accion === 'editar' && $id > 0) {
    $stmt = $conn->prepare("SELECT * FROM cliente WHERE id_cliente = ?");
    $stmt->execute([$id]);
    $cliente = $stmt->fetch();
}

// Eliminar cliente
if ($accion === 'eliminar' && $id > 0) {
    try {
        $stmt = $conn->prepare("DELETE FROM cliente WHERE id_cliente = ?");
        $stmt->execute([$id]);
        $_SESSION['mensaje'] = "Cliente eliminado correctamente";
        header("Location: " . ADMIN_PATH . "/?module=clientes");
        exit();
    } catch (PDOException $e) {
        $error = "Error al eliminar el cliente: " . $e->getMessage();
    }
}

// Obtener lista de clientes
$clientes = $conn->query("SELECT * FROM cliente ORDER BY nombre")->fetchAll();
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
                <i class="bi bi-list-ul me-2"></i> Listado de Clientes
            </h5>
            <button class="btn btn-primary btn-sm" data-bs-toggle="modal" data-bs-target="#clienteModal">
                <i class="bi bi-plus-lg me-1"></i> Nuevo Cliente
            </button>
        </div>
        <div class="card-body">
            <div class="table-responsive">
                <table class="table table-hover" id="tablaClientes">
                    <thead class="table-light">
                        <tr>
                            <th>ID</th>
                            <th>Nombre</th>
                            <th>Teléfono</th>
                            <th>Email</th>
                            <th>Registro</th>
                            <th>Acciones</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach ($clientes as $c): ?>
                        <tr>
                            <td><?php echo $c['id_cliente']; ?></td>
                            <td><?php echo htmlspecialchars($c['nombre']); ?></td>
                            <td><?php echo $c['telefono']; ?></td>
                            <td><?php echo htmlspecialchars($c['email']); ?></td>
                            <td><?php echo date('d/m/Y', strtotime($c['fecha_registro'])); ?></td>
                            <td>
                                <a href="<?php echo ADMIN_PATH; ?>/?module=clientes&accion=editar&id=<?php echo $c['id_cliente']; ?>" 
                                   class="btn btn-sm btn-warning">
                                    <i class="bi bi-pencil"></i>
                                </a>
                                <a href="<?php echo ADMIN_PATH; ?>/?module=clientes&accion=eliminar&id=<?php echo $c['id_cliente']; ?>" 
                                   class="btn btn-sm btn-danger" 
                                   onclick="return confirm('¿Eliminar este cliente?')">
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

<!-- Modal para cliente -->
<div class="modal fade" id="clienteModal" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog">
        <div class="modal-content">
            <div class="modal-header">
                <h5 class="modal-title"><?php echo empty($cliente) ? 'Nuevo Cliente' : 'Editar Cliente'; ?></h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
            </div>
            <form method="POST" action="<?php echo ADMIN_PATH; ?>/?module=clientes">
                <div class="modal-body">
                    <input type="hidden" name="id" value="<?php echo $cliente['id_cliente'] ?? ''; ?>">
                    <div class="mb-3">
                        <label for="nombre" class="form-label">Nombre</label>
                        <input type="text" class="form-control" id="nombre" name="nombre" 
                               value="<?php echo $cliente['nombre'] ?? ''; ?>" required>
                    </div>
                    <div class="mb-3">
                        <label for="telefono" class="form-label">Teléfono</label>
                        <input type="text" class="form-control" id="telefono" name="telefono" 
                               value="<?php echo $cliente['telefono'] ?? ''; ?>">
                    </div>
                    <div class="mb-3">
                        <label for="direccion" class="form-label">Dirección</label>
                        <input type="text" class="form-control" id="direccion" name="direccion" 
                               value="<?php echo $cliente['direccion'] ?? ''; ?>">
                    </div>
                    <div class="mb-3">
                        <label for="email" class="form-label">Email</label>
                        <input type="email" class="form-control" id="email" name="email" 
                               value="<?php echo $cliente['email'] ?? ''; ?>">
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
    $('#tablaClientes').DataTable({
        language: {
            url: '//cdn.datatables.net/plug-ins/1.11.5/i18n/es-ES.json'
        },
        order: [[1, 'asc']]
    });
    
    <?php if ($accion === 'editar'): ?>
        $('#clienteModal').modal('show');
    <?php endif; ?>
});
</script>