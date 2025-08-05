<?php
require_once __DIR__ . '/../../includes/config.php';
require_once __DIR__ . '/../../includes/auth.php';

verificarAutenticacion();
soloParaRoles(['cajero']);

$conn = conectarDB();
$cajero = $conn->query("SELECT * FROM cajero WHERE id_cajero = {$_SESSION['id_cajero']}")->fetch();

$tituloPagina = "Generar Factura";
require_once __DIR__ . '/../../includes/header.php';

// Procesar nueva factura
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $id_cliente = $_POST['id_cliente'] ?? 0;
    $detalle = json_decode($_POST['detalle'], true) ?? [];
    
    // Validaciones
    if (!isset($_SESSION['id_cajero']) || $_SESSION['id_cajero'] <= 0) {
        $error = "No se ha asignado un cajero válido a esta sesión";
    }
    
    if (empty($detalle)) {
        $error = "Debe agregar al menos una medicina a la factura";
    }
    
    // Verificar que el cliente exista
    $stmt = $conn->prepare("SELECT COUNT(*) FROM cliente WHERE id_cliente = ?");
    $stmt->execute([$id_cliente]);
    if ($stmt->fetchColumn() == 0) {
        $error = "El cliente seleccionado no existe";
    }
    
    if (!isset($error)) {
        try {
            $conn->beginTransaction();
            
            // Calcular totales
            $subtotal = 0;
            foreach ($detalle as $item) {
                $subtotal += $item['precio'] * $item['cantidad'];
            }
            $impuesto = $subtotal * 0.13;
            $total = $subtotal + $impuesto;
            
            // Insertar factura
            $stmt = $conn->prepare("INSERT INTO factura (id_cliente, id_cajero, subtotal, impuesto, total) 
                                   VALUES (?, ?, ?, ?, ?)");
            $stmt->execute([
                $id_cliente,
                $_SESSION['id_cajero'],
                $subtotal,
                $impuesto,
                $total
            ]);
            $id_factura = $conn->lastInsertId();
            
            // Insertar detalle
            foreach ($detalle as $item) {
                $stmt = $conn->prepare("INSERT INTO detalle_factura (id_factura, id_medicina, cantidad, precio_unitario) 
                                       VALUES (?, ?, ?, ?)");
                $stmt->execute([$id_factura, $item['id'], $item['cantidad'], $item['precio']]);
                
                // Actualizar stock
                $stmt = $conn->prepare("UPDATE medicina SET stock = stock - ? WHERE id_medicina = ?");
                $stmt->execute([$item['cantidad'], $item['id']]);
            }
            
            $conn->commit();
            
            $_SESSION['mensaje'] = "Factura generada correctamente (No. $id_factura)";
            header("Location: " . CAJERO_PATH . "/facturas.php");
            exit();
        } catch (PDOException $e) {
            $conn->rollBack();
            $error = "Error al generar la factura: " . $e->getMessage();
        }
    }
}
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
                <i class="bi bi-receipt me-2"></i> Generar Nueva Factura
                <span class="badge bg-primary float-end">
                    Cajero: <?php echo $cajero['nombre']; ?>
                </span>
            </h5>
        </div>
        <div class="card-body">
            <form id="formFactura" method="POST">
                <div class="row mb-3">
                    <div class="col-md-6">
                        <label class="form-label">Cliente</label>
                        <select class="form-select" id="id_cliente" name="id_cliente" required>
                            <option value="">Seleccionar cliente...</option>
                            <?php
                            $clientes = $conn->query("SELECT * FROM cliente ORDER BY nombre");
                            while ($cliente = $clientes->fetch()): ?>
                            <option value="<?php echo $cliente['id_cliente']; ?>">
                                <?php echo htmlspecialchars($cliente['nombre']); ?> - <?php echo $cliente['telefono']; ?>
                            </option>
                            <?php endwhile; ?>
                        </select>
                    </div>
                    <div class="col-md-6">
                        <label class="form-label">Fecha</label>
                        <input type="text" class="form-control" value="<?php echo date('d/m/Y H:i'); ?>" readonly>
                    </div>
                </div>

                <h5 class="mb-3"><i class="bi bi-cart-plus me-2"></i> Detalle de Factura</h5>
                <div class="table-responsive mb-3">
                    <table class="table" id="tablaDetalle">
                        <thead class="table-light">
                            <tr>
                                <th>Medicina</th>
                                <th width="100">Cantidad</th>
                                <th width="120">Precio</th>
                                <th width="120">Subtotal</th>
                                <th width="50"></th>
                            </tr>
                        </thead>
                        <tbody></tbody>
                        <tfoot>
                            <tr>
                                <th colspan="3" class="text-end">Subtotal:</th>
                                <th id="subtotal">$0.00</th>
                                <th></th>
                            </tr>
                            <tr>
                                <th colspan="3" class="text-end">Impuesto (13%):</th>
                                <th id="impuesto">$0.00</th>
                                <th></th>
                            </tr>
                            <tr>
                                <th colspan="3" class="text-end">Total:</th>
                                <th id="total">$0.00</th>
                                <th></th>
                            </tr>
                        </tfoot>
                    </table>
                </div>

                <input type="hidden" name="subtotal" id="inputSubtotal" value="0">
                <input type="hidden" name="impuesto" id="inputImpuesto" value="0">
                <input type="hidden" name="total" id="inputTotal" value="0">
                <input type="hidden" name="detalle" id="inputDetalle" value="[]">

                <div class="text-end">
                    <button type="submit" class="btn btn-success">
                        <i class="bi bi-save me-1"></i> Guardar Factura
                    </button>
                </div>
            </form>
        </div>
    </div>

    <div class="card shadow-sm">
        <div class="card-header">
            <h5 class="mb-0">
                <i class="bi bi-capsule me-2"></i> Medicinas Disponibles
            </h5>
        </div>
        <div class="card-body" style="max-height: 400px; overflow-y: auto;">
            <div class="row g-3" id="listaMedicinas">
                <?php
                $medicinas = $conn->query("SELECT m.*, l.nombre as laboratorio 
                                          FROM medicina m JOIN laboratorio l ON m.id_laboratorio = l.id_laboratorio
                                          WHERE m.stock > 0");
                while ($med = $medicinas->fetch()): ?>
                <div class="col-md-6">
                    <div class="card h-100 medicina-item" 
                         data-id="<?php echo $med['id_medicina']; ?>"
                         data-nombre="<?php echo htmlspecialchars($med['nombre']); ?>"
                         data-precio="<?php echo $med['precio']; ?>"
                         data-stock="<?php echo $med['stock']; ?>">
                        <div class="card-body">
                            <h6 class="card-title"><?php echo htmlspecialchars($med['nombre']); ?></h6>
                            <p class="card-text">
                                <small class="text-muted"><?php echo htmlspecialchars($med['laboratorio']); ?></small><br>
                                <strong>$<?php echo number_format($med['precio'], 2); ?></strong> | 
                                Stock: <?php echo $med['stock']; ?>
                            </p>
                        </div>
                    </div>
                </div>
                <?php endwhile; ?>
            </div>
        </div>
    </div>
</div>

<!-- Modal para cantidad -->
<div class="modal fade" id="cantidadModal" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog">
        <div class="modal-content">
            <div class="modal-header">
                <h5 class="modal-title">Agregar Medicina</h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
            </div>
            <div class="modal-body">
                <div class="mb-3">
                    <label class="form-label">Medicina:</label>
                    <input type="text" class="form-control" id="medicinaNombre" readonly>
                </div>
                <div class="mb-3">
                    <label class="form-label">Precio Unitario:</label>
                    <input type="text" class="form-control" id="medicinaPrecio" readonly>
                </div>
                <div class="mb-3">
                    <label class="form-label">Stock Disponible:</label>
                    <input type="text" class="form-control" id="medicinaStock" readonly>
                </div>
                <div class="mb-3">
                    <label class="form-label">Cantidad:</label>
                    <input type="number" class="form-control" id="medicinaCantidad" min="1" value="1">
                </div>
            </div>
            <div class="modal-footer">
                <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Cancelar</button>
                <button type="button" class="btn btn-primary" id="btnAgregarMedicina">Agregar</button>
            </div>
        </div>
    </div>
</div>

<script>
$(document).ready(function() {
    const detalle = [];
    let medicinaActual = null;

    // Mostrar modal para agregar medicina
    $('.medicina-item').click(function() {
        medicinaActual = {
            id: $(this).data('id'),
            nombre: $(this).data('nombre'),
            precio: parseFloat($(this).data('precio')),
            stock: parseInt($(this).data('stock'))
        };
        
        $('#medicinaNombre').val(medicinaActual.nombre);
        $('#medicinaPrecio').val('$' + medicinaActual.precio.toFixed(2));
        $('#medicinaStock').val(medicinaActual.stock);
        $('#medicinaCantidad').val(1).attr('max', medicinaActual.stock);
        $('#cantidadModal').modal('show');
    });

    // Agregar medicina al detalle
    $('#btnAgregarMedicina').click(function() {
        const cantidad = parseInt($('#medicinaCantidad').val());
        
        if (cantidad <= 0 || cantidad > medicinaActual.stock) {
            alert('Cantidad no válida');
            return;
        }
        
        // Verificar si ya existe en el detalle
        const index = detalle.findIndex(item => item.id === medicinaActual.id);
        
        if (index >= 0) {
            detalle[index].cantidad += cantidad;
        } else {
            detalle.push({
                id: medicinaActual.id,
                nombre: medicinaActual.nombre,
                precio: medicinaActual.precio,
                cantidad: cantidad
            });
        }
        
        actualizarTablaDetalle();
        $('#cantidadModal').modal('hide');
    });

    // Actualizar tabla de detalle
    function actualizarTablaDetalle() {
        const tbody = $('#tablaDetalle tbody');
        tbody.empty();
        
        let subtotal = 0;
        
        detalle.forEach((item, index) => {
            const itemSubtotal = item.precio * item.cantidad;
            subtotal += itemSubtotal;
            
            const tr = $(`
                <tr>
                    <td>${item.nombre}</td>
                    <td><input type="number" class="form-control form-control-sm cantidad-item" 
                               value="${item.cantidad}" min="1" data-index="${index}"></td>
                    <td>$${item.precio.toFixed(2)}</td>
                    <td>$${itemSubtotal.toFixed(2)}</td>
                    <td><button class="btn btn-sm btn-danger btn-eliminar-item" data-index="${index}">
                        <i class="bi bi-trash"></i></button></td>
                </tr>
            `);
            
            tbody.append(tr);
        });
        
        const impuesto = subtotal * 0.13;
        const total = subtotal + impuesto;
        
        $('#subtotal').text('$' + subtotal.toFixed(2));
        $('#impuesto').text('$' + impuesto.toFixed(2));
        $('#total').text('$' + total.toFixed(2));
        
        $('#inputSubtotal').val(subtotal.toFixed(2));
        $('#inputImpuesto').val(impuesto.toFixed(2));
        $('#inputTotal').val(total.toFixed(2));
        $('#inputDetalle').val(JSON.stringify(detalle));
    }

    // Eliminar item del detalle
    $(document).on('click', '.btn-eliminar-item', function() {
        const index = $(this).data('index');
        detalle.splice(index, 1);
        actualizarTablaDetalle();
    });

    // Actualizar cantidad
    $(document).on('change', '.cantidad-item', function() {
        const index = $(this).data('index');
        const nuevaCantidad = parseInt($(this).val());
        
        if (nuevaCantidad > 0) {
            detalle[index].cantidad = nuevaCantidad;
            actualizarTablaDetalle();
        } else {
            alert('Cantidad no válida');
            $(this).val(detalle[index].cantidad);
        }
    });

    // Enviar factura
    $('#formFactura').submit(function(e) {
        e.preventDefault();
        
        if (detalle.length === 0) {
            alert('Debe agregar al menos una medicina');
            return;
        }
        
        if (!$('#id_cliente').val()) {
            alert('Debe seleccionar un cliente');
            return;
        }
        
        this.submit();
    });
});
</script>

<?php require_once __DIR__ . '/../../includes/footer.php'; ?>