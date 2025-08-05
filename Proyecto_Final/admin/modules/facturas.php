<?php
require_once __DIR__ . '/../../includes/config.php';
require_once __DIR__ . '/../../includes/auth.php';

verificarAutenticacion();
soloParaRoles(['dba']);

$conn = conectarDB();
$id = $_GET['id'] ?? 0;

// Eliminar factura
if ($_GET['accion'] === 'eliminar' && $id > 0) {
    try {
        $conn->beginTransaction();
        
        // Restaurar stock de medicinas
        $stmt = $conn->prepare("
            UPDATE medicina m
            JOIN detalle_factura df ON m.id_medicina = df.id_medicina
            SET m.stock = m.stock + df.cantidad
            WHERE df.id_factura = ?
        ");
        $stmt->execute([$id]);
        
        // Eliminar detalle
        $stmt = $conn->prepare("DELETE FROM detalle_factura WHERE id_factura = ?");
        $stmt->execute([$id]);
        
        // Eliminar factura
        $stmt = $conn->prepare("DELETE FROM factura WHERE id_factura = ?");
        $stmt->execute([$id]);
        
        $conn->commit();
        
        $_SESSION['mensaje'] = "Factura eliminada correctamente";
        header("Location: " . ADMIN_PATH . "/?module=facturas");
        exit();
    } catch (PDOException $e) {
        $conn->rollBack();
        $error = "Error al eliminar la factura: " . $e->getMessage();
    }
}

// Obtener lista de facturas con información de cliente y cajero
$facturas = $conn->query("
    SELECT f.*, c.nombre as cliente, cj.nombre as cajero
    FROM factura f
    JOIN cliente c ON f.id_cliente = c.id_cliente
    JOIN cajero cj ON f.id_cajero = cj.id_cajero
    ORDER BY f.fecha DESC
")->fetchAll();
?>

<div class="container-fluid">
    <?php if (isset($error)): ?>
        <div class="alert alert-danger"><?php echo $error; ?></div>
    <?php endif; ?>
    
    <?php if (isset($_SESSION['mensaje'])): ?>
        <div class="alert alert-success"><?php echo $_SESSION['mensaje']; unset($_SESSION['mensaje']); ?></div>
    <?php endif; ?>

    <div class="card shadow-sm mb-4">
        <div class="card-header">
            <h5 class="mb-0">
                <i class="bi bi-receipt me-2"></i> Historial de Facturas
            </h5>
        </div>
        <div class="card-body">
            <div class="table-responsive">
                <table class="table table-hover" id="tablaFacturas">
                    <thead class="table-light">
                        <tr>
                            <th>No.</th>
                            <th>Fecha</th>
                            <th>Cliente</th>
                            <th>Cajero</th>
                            <th>Total</th>
                            <th>Acciones</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach ($facturas as $fac): ?>
                        <tr>
                            <td><?php echo $fac['id_factura']; ?></td>
                            <td><?php echo date('d/m/Y H:i', strtotime($fac['fecha'])); ?></td>
                            <td><?php echo htmlspecialchars($fac['cliente']); ?></td>
                            <td><?php echo htmlspecialchars($fac['cajero']); ?></td>
                            <td>$<?php echo number_format($fac['total'], 2); ?></td>
                            <td>
                                <a href="<?php echo ADMIN_PATH; ?>/?module=facturas&id=<?php echo $fac['id_factura']; ?>" 
                                   class="btn btn-sm btn-info">
                                    <i class="bi bi-eye"></i> Ver
                                </a>
                                <a href="<?php echo ADMIN_PATH; ?>/?module=facturas&accion=eliminar&id=<?php echo $fac['id_factura']; ?>" 
                                   class="btn btn-sm btn-danger" 
                                   onclick="return confirm('¿Eliminar esta factura? Se restaurará el stock de medicinas.')">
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
    
    <?php if ($id > 0): ?>
        <!-- Detalle de factura -->
        <div class="card shadow-sm">
            <div class="card-header">
                <h5 class="mb-0">
                    <i class="bi bi-list-ul me-2"></i> Detalle de Factura #<?php echo $id; ?>
                </h5>
            </div>
            <div class="card-body">
                <?php
                $detalle = $conn->prepare("
                    SELECT df.*, m.nombre as medicina
                    FROM detalle_factura df
                    JOIN medicina m ON df.id_medicina = m.id_medicina
                    WHERE df.id_factura = ?
                ");
                $detalle->execute([$id]);
                $detalle = $detalle->fetchAll();
                
                if (empty($detalle)) {
                    echo '<div class="alert alert-warning">No se encontró el detalle de esta factura</div>';
                } else {
                ?>
                <div class="table-responsive">
                    <table class="table">
                        <thead>
                            <tr>
                                <th>Medicina</th>
                                <th>Cantidad</th>
                                <th>Precio Unitario</th>
                                <th>Subtotal</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php foreach ($detalle as $item): ?>
                            <tr>
                                <td><?php echo htmlspecialchars($item['medicina']); ?></td>
                                <td><?php echo $item['cantidad']; ?></td>
                                <td>$<?php echo number_format($item['precio_unitario'], 2); ?></td>
                                <td>$<?php echo number_format($item['precio_unitario'] * $item['cantidad'], 2); ?></td>
                            </tr>
                            <?php endforeach; ?>
                        </tbody>
                    </table>
                </div>
                <?php } ?>
            </div>
        </div>
    <?php endif; ?>
</div>

<script>
$(document).ready(function() {
    $('#tablaFacturas').DataTable({
        language: {
            url: '//cdn.datatables.net/plug-ins/1.11.5/i18n/es-ES.json'
        },
        order: [[1, 'desc']]
    });
});
</script>