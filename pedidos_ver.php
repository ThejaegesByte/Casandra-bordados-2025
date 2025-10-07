<?php
// pedidos_ver.php
$page_title = "Detalles del Pedido";
require_once 'conexion.php';
require_once 'config.php';

require_once 'templates/header.php';

$id_pedido = null;
$pedido = null;
$cliente = null;
$items_pedido = [];

if (isset($_GET['id']) && is_numeric($_GET['id'])) {
    $id_pedido = intval($_GET['id']);

    // Obtener datos del pedido
    $stmt_pedido = $conexion->prepare(
        "SELECT p.*, c.nombre AS nombre_cliente, c.apellido AS apellido_cliente, c.email AS email_cliente, c.telefono AS telefono_cliente 
         FROM pedidos p 
         JOIN clientes c ON p.id_cliente = c.id_cliente 
         WHERE p.id_pedido = ?"
    );
    if ($stmt_pedido) {
        $stmt_pedido->bind_param("i", $id_pedido);
        $stmt_pedido->execute();
        $result_pedido = $stmt_pedido->get_result();
        if ($result_pedido->num_rows === 1) {
            $pedido = $result_pedido->fetch_assoc();
        }
        $stmt_pedido->close();
    } else {
        $_SESSION['mensaje'] = "Error al preparar la consulta del pedido: " . $conexion->error;
        $_SESSION['mensaje_tipo'] = "danger";
        // Considerar redirigir si no se puede preparar la consulta
    }

    if ($pedido) {
        // Obtener ítems del pedido
        $stmt_items = $conexion->prepare(
            "SELECT dp.*, dm.nombre_diseno AS nombre_diseno_catalogo 
             FROM detalle_pedidos dp 
             LEFT JOIN disenos_modelos dm ON dp.id_diseno = dm.id_diseno 
             WHERE dp.id_pedido = ? 
             ORDER BY dp.id_detalle_pedido ASC"
        );
        if ($stmt_items) {
            $stmt_items->bind_param("i", $id_pedido);
            $stmt_items->execute();
            $result_items = $stmt_items->get_result();
            while ($item = $result_items->fetch_assoc()) {
                $items_pedido[] = $item;
            }
            $stmt_items->close();
        } else {
             $_SESSION['mensaje'] = "Error al preparar la consulta de ítems: " . $conexion->error;
             $_SESSION['mensaje_tipo'] = "danger";
        }
    } else {
        if (!isset($_SESSION['mensaje'])) { // No sobrescribir mensaje de error de preparación
            $_SESSION['mensaje'] = "Pedido no encontrado.";
            $_SESSION['mensaje_tipo'] = "warning";
        }
        // Redirigir si el pedido no se encuentra, después de establecer el mensaje
        // header("Location: " . BASE_URL . "/pedidos_listar.php");
        // exit();
    }

} else {
    $_SESSION['mensaje'] = "ID de pedido no válido.";
    $_SESSION['mensaje_tipo'] = "danger";
    // header("Location: " . BASE_URL . "/pedidos_listar.php");
    // exit();
}
?>

<h1><?php echo htmlspecialchars($page_title); ?> #<?php echo htmlspecialchars($id_pedido ?? ''); ?></h1>

<?php
// Mostrar mensajes de sesión (éxito, error, etc.)
if (isset($_SESSION['mensaje'])) {
    echo '<div class="alert alert-' . htmlspecialchars($_SESSION['mensaje_tipo']) . '">' . htmlspecialchars($_SESSION['mensaje']) . '</div>';
    unset($_SESSION['mensaje']);
    unset($_SESSION['mensaje_tipo']);
}
?>

<?php if ($pedido): ?>
    <div class="row mb-4">
        <div class="col-md-6">
            <div class="card">
                <div class="card-header">
                    Información del Pedido
                </div>
                <ul class="list-group list-group-flush">
                    <li class="list-group-item"><strong>ID Pedido:</strong> <?php echo htmlspecialchars($pedido['id_pedido']); ?></li>
                    <li class="list-group-item"><strong>Fecha Pedido:</strong> <?php echo htmlspecialchars(date("d/m/Y H:i", strtotime($pedido['fecha_pedido']))); ?></li>
                    <li class="list-group-item"><strong>Fecha Entrega Estimada:</strong> <?php echo !empty($pedido['fecha_entrega_estimada']) ? htmlspecialchars(date("d/m/Y", strtotime($pedido['fecha_entrega_estimada']))) : 'N/A'; ?></li>
                    <li class="list-group-item"><strong>Fecha Entrega Real:</strong> <?php echo !empty($pedido['fecha_entrega_real']) ? htmlspecialchars(date("d/m/Y", strtotime($pedido['fecha_entrega_real']))) : 'Pendiente'; ?></li>
                    <li class="list-group-item"><strong>Estado:</strong> <span class="badge bg-<?php echo obtenerClaseEstado($pedido['estado_pedido']); ?>"><?php echo htmlspecialchars($pedido['estado_pedido']); ?></span></li>
                </ul>
            </div>
        </div>
        <div class="col-md-6">
            <div class="card">
                <div class="card-header">
                    Información del Cliente
                </div>
                <ul class="list-group list-group-flush">
                    <li class="list-group-item"><strong>Nombre:</strong> <?php echo htmlspecialchars($pedido['nombre_cliente'] . ' ' . $pedido['apellido_cliente']); ?></li>
                    <li class="list-group-item"><strong>Email:</strong> <?php echo htmlspecialchars($pedido['email_cliente'] ?? 'N/A'); ?></li>
                    <li class="list-group-item"><strong>Teléfono:</strong> <?php echo htmlspecialchars($pedido['telefono_cliente'] ?? 'N/A'); ?></li>
                </ul>
            </div>
        </div>
    </div>

    <div class="card mb-4">
        <div class="card-header">
            Detalles Financieros
        </div>
        <ul class="list-group list-group-flush">
            <li class="list-group-item"><strong>Precio Total Acordado:</strong> $<?php echo htmlspecialchars(number_format($pedido['precio_total_acordado'], 2)); ?></li>
            <li class="list-group-item"><strong>Anticipo Recibido:</strong> $<?php echo htmlspecialchars(number_format($pedido['anticipo_recibido'], 2)); ?></li>
            <li class="list-group-item"><strong>Saldo Pendiente:</strong> $<?php echo htmlspecialchars(number_format($pedido['saldo_pendiente'], 2)); ?></li>
        </ul>
    </div>
    
    <?php if (!empty($pedido['descripcion_general_pedido'])): ?>
    <div class="card mb-4">
        <div class="card-header">Descripción General del Pedido</div>
        <div class="card-body">
            <p><?php echo nl2br(htmlspecialchars($pedido['descripcion_general_pedido'])); ?></p>
        </div>
    </div>
    <?php endif; ?>

    <?php if (!empty($pedido['direccion_entrega'])): ?>
    <div class="card mb-4">
        <div class="card-header">Dirección de Entrega</div>
        <div class="card-body">
            <p><?php echo nl2br(htmlspecialchars($pedido['direccion_entrega'])); ?></p>
        </div>
    </div>
    <?php endif; ?>

    <?php if (!empty($pedido['notas_internas'])): ?>
    <div class="card mb-4">
        <div class="card-header">Notas Internas</div>
        <div class="card-body">
            <p><?php echo nl2br(htmlspecialchars($pedido['notas_internas'])); ?></p>
        </div>
    </div>
    <?php endif; ?>


    <h3>Ítems del Pedido</h3>
    <?php if (!empty($items_pedido)): ?>
        <div class="table-responsive">
            <table class="table table-bordered">
                <thead>
                    <tr>
                        <th>#</th>
                        <th>Diseño</th>
                        <th>Descripción Específica</th>
                        <th>Cantidad</th>
                        <th>Precio Unit.</th>
                        <th>Subtotal</th>
                    </tr>
                </thead>
                <tbody>
                    <?php $item_count = 1; foreach ($items_pedido as $item): ?>
                        <tr>
                            <td><?php echo $item_count++; ?></td>
                            <td>
                                <?php 
                                if (!empty($item['nombre_diseno_catalogo'])) {
                                    echo htmlspecialchars($item['nombre_diseno_catalogo']) . " (Catálogo)";
                                } elseif (!empty($item['nombre_diseno_personalizado'])) {
                                    echo htmlspecialchars($item['nombre_diseno_personalizado']) . " (Personalizado)";
                                } else {
                                    echo "Diseño no especificado";
                                }
                                ?>
                            </td>
                            <td><?php echo nl2br(htmlspecialchars($item['descripcion_item'] ?? '')); ?></td>
                            <td><?php echo htmlspecialchars($item['cantidad']); ?></td>
                            <td>$<?php echo htmlspecialchars(number_format($item['precio_unitario_item'], 2)); ?></td>
                            <td>$<?php echo htmlspecialchars(number_format($item['subtotal_item'], 2)); ?></td>
                        </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        </div>
    <?php else: ?>
        <div class="alert alert-info">Este pedido no tiene ítems detallados.</div>
    <?php endif; ?>

    <div class="mt-4">
        <a href="<?php echo BASE_URL; ?>/pedidos_editar.php?id=<?php echo $id_pedido; ?>" class="btn btn-warning">Editar Pedido</a>
        <a href="<?php echo BASE_URL; ?>/pedidos_cambiar_estado.php?id=<?php echo $id_pedido; ?>" class="btn btn-info">Cambiar Estado</a>
        <a href="<?php echo BASE_URL; ?>/pedidos_listar.php" class="btn btn-secondary">Volver al Listado</a>
        <!-- Considerar añadir un botón para "Imprimir Pedido" o "Generar PDF" -->
    </div>

<?php else: ?>
    <?php if (!isset($_SESSION['mensaje'])): // Si no hay mensaje de error ya establecido por la lógica de carga ?>
        <div class="alert alert-danger">No se pudo cargar la información del pedido solicitado.</div>
    <?php endif; ?>
    <a href="<?php echo BASE_URL; ?>/pedidos_listar.php" class="btn btn-primary">Volver al Listado</a>
<?php endif; ?>

<?php
// Función auxiliar para obtener una clase CSS basada en el estado del pedido (para los badges)
// Copiada de pedidos_listar.php para que este archivo sea autocontenido si se necesita.
// En un proyecto más grande, estas funciones auxiliares irían en un archivo helper.
function obtenerClaseEstado($estado) {
    switch ($estado) {
        case 'Recibido': return 'secondary';
        case 'En Proceso': case 'Bordando': return 'primary';
        case 'Diseño Pendiente': case 'Esperando Aprobación Cliente': return 'warning text-dark';
        case 'Listo para Bordar': case 'Control de Calidad': return 'info text-dark';
        case 'Listo para Entrega': return 'success';
        case 'Entregado': return 'dark';
        case 'Cancelado': return 'danger';
        default: return 'light text-dark';
    }
}

if(isset($conexion)) {
    $conexion->close();
}
require_once 'templates/footer.php';
?>