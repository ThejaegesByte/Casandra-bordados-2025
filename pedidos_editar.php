<?php
// pedidos_editar.php
$page_title = "Editar Pedido";
require_once 'conexion.php';
require_once 'config.php';

require_once 'templates/header.php';

$id_pedido = null;
$pedido_data = null;
$items_data = [];

if (isset($_GET['id']) && is_numeric($_GET['id'])) {
    $id_pedido = intval($_GET['id']);

    // Obtener datos del pedido principal
    $stmt_pedido_main = $conexion->prepare("SELECT * FROM pedidos WHERE id_pedido = ?");
    if ($stmt_pedido_main) {
        $stmt_pedido_main->bind_param("i", $id_pedido);
        $stmt_pedido_main->execute();
        $result_pedido_main = $stmt_pedido_main->get_result();
        if ($result_pedido_main->num_rows === 1) {
            $pedido_data = $result_pedido_main->fetch_assoc();
        }
        $stmt_pedido_main->close();
    }

    // Obtener ítems del pedido
    if ($pedido_data) {
        $stmt_items_data = $conexion->prepare("SELECT * FROM detalle_pedidos WHERE id_pedido = ? ORDER BY id_detalle_pedido ASC");
        if ($stmt_items_data) {
            $stmt_items_data->bind_param("i", $id_pedido);
            $stmt_items_data->execute();
            $result_items_data = $stmt_items_data->get_result();
            while ($item_row = $result_items_data->fetch_assoc()) {
                $items_data[] = $item_row;
            }
            $stmt_items_data->close();
        }
    }

    if (!$pedido_data) {
        $_SESSION['mensaje'] = "Pedido no encontrado para editar.";
        $_SESSION['mensaje_tipo'] = "warning";
        header("Location: " . BASE_URL . "/pedidos_listar.php");
        exit();
    }
} else {
    $_SESSION['mensaje'] = "ID de pedido no válido para editar.";
    $_SESSION['mensaje_tipo'] = "danger";
    header("Location: " . BASE_URL . "/pedidos_listar.php");
    exit();
}

// Obtener lista de clientes para el select
$clientes_sql = "SELECT id_cliente, nombre, apellido FROM clientes ORDER BY nombre, apellido";
$clientes_result = $conexion->query($clientes_sql);

// Obtener lista de diseños para el select
$disenos_sql = "SELECT id_diseno, nombre_diseno, precio_base_diseno FROM disenos_modelos ORDER BY nombre_diseno";
$disenos_result = $conexion->query($disenos_sql);

// Estados del pedido para el select
$estados_pedido_enum = ['Recibido','En Proceso','Diseño Pendiente','Esperando Aprobación Cliente','Listo para Bordar','Bordando','Control de Calidad','Listo para Entrega','Entregado','Cancelado'];

?>

<h1><?php echo htmlspecialchars($page_title); ?> #<?php echo htmlspecialchars($id_pedido); ?></h1>

<?php
if (isset($_SESSION['mensaje_error_pedido_edit'])) {
    echo '<div class="alert alert-danger">' . htmlspecialchars($_SESSION['mensaje_error_pedido_edit']) . '</div>';
    unset($_SESSION['mensaje_error_pedido_edit']);
}
?>

<form action="pedidos_procesar_editar.php" method="POST" id="formEditarPedido">
    <input type="hidden" name="id_pedido" value="<?php echo htmlspecialchars($id_pedido); ?>">

    <fieldset class="mb-3">
        <legend>Información del Cliente y Pedido</legend>
        <div class="row">
            <div class="col-md-6">
                <div class="form-group">
                    <label for="id_cliente">Cliente:</label>
                    <select name="id_cliente" id="id_cliente" class="form-control" required>
                        <option value="">Seleccione un cliente...</option>
                        <?php if ($clientes_result && $clientes_result->num_rows > 0): ?>
                            <?php while($cliente = $clientes_result->fetch_assoc()): ?>
                                <option value="<?php echo htmlspecialchars($cliente['id_cliente']); ?>" <?php echo ($pedido_data['id_cliente'] == $cliente['id_cliente']) ? 'selected' : ''; ?>>
                                    <?php echo htmlspecialchars($cliente['nombre'] . ' ' . $cliente['apellido']); ?>
                                </option>
                            <?php endwhile; ?>
                        <?php endif; ?>
                    </select>
                </div>
            </div>
            <div class="col-md-6">
                <div class="form-group">
                    <label for="fecha_entrega_estimada">Fecha Entrega Estimada:</label>
                    <input type="date" name="fecha_entrega_estimada" id="fecha_entrega_estimada" class="form-control" value="<?php echo htmlspecialchars($pedido_data['fecha_entrega_estimada'] ?? ''); ?>">
                </div>
            </div>
        </div>
         <div class="form-group">
            <label for="descripcion_general_pedido">Descripción General del Pedido:</label>
            <textarea name="descripcion_general_pedido" id="descripcion_general_pedido" class="form-control" rows="3"><?php echo htmlspecialchars($pedido_data['descripcion_general_pedido'] ?? ''); ?></textarea>
        </div>
        <div class="row">
            <div class="col-md-4">
                 <div class="form-group">
                    <label for="estado_pedido">Estado:</label>
                    <select name="estado_pedido" id="estado_pedido" class="form-control" required>
                        <?php foreach ($estados_pedido_enum as $estado_val): ?>
                            <option value="<?php echo htmlspecialchars($estado_val); ?>" <?php echo ($pedido_data['estado_pedido'] == $estado_val) ? 'selected' : ''; ?>>
                                <?php echo htmlspecialchars($estado_val); // Asumiendo que el valor del enum es el texto a mostrar ?>
                            </option>
                        <?php endforeach; ?>
                    </select>
                </div>
            </div>
            <div class="col-md-4">
                <div class="form-group">
                    <label for="precio_total_acordado">Precio Total Acordado ($):</label>
                    <input type="number" name="precio_total_acordado" id="precio_total_acordado" class="form-control" step="0.01" min="0" value="<?php echo htmlspecialchars($pedido_data['precio_total_acordado'] ?? '0.00'); ?>">
                </div>
            </div>
            <div class="col-md-4">
                 <div class="form-group">
                    <label for="anticipo_recibido">Anticipo Recibido ($):</label>
                    <input type="number" name="anticipo_recibido" id="anticipo_recibido" class="form-control" step="0.01" min="0" value="<?php echo htmlspecialchars($pedido_data['anticipo_recibido'] ?? '0.00'); ?>">
                </div>
            </div>
        </div>
        <div class="form-group">
             <label for="fecha_entrega_real">Fecha Entrega Real (si aplica):</label>
             <input type="date" name="fecha_entrega_real" id="fecha_entrega_real" class="form-control" value="<?php echo htmlspecialchars($pedido_data['fecha_entrega_real'] ?? ''); ?>">
        </div>
         <div class="form-group">
            <label for="direccion_entrega">Dirección de Entrega:</label>
            <textarea name="direccion_entrega" id="direccion_entrega" class="form-control" rows="2"><?php echo htmlspecialchars($pedido_data['direccion_entrega'] ?? ''); ?></textarea>
        </div>
        <div class="form-group">
            <label for="notas_internas">Notas Internas:</label>
            <textarea name="notas_internas" id="notas_internas" class="form-control" rows="2"><?php echo htmlspecialchars($pedido_data['notas_internas'] ?? ''); ?></textarea>
        </div>
    </fieldset>

    <fieldset class="mb-3">
        <legend>Ítems del Pedido</legend>
        <div id="items_pedido_container">
            <?php if (!empty($items_data)): ?>
                <?php foreach ($items_data as $index => $item_existente): ?>
                    <div class="item-pedido mb-3 p-3 border rounded">
                        <h5>Ítem <?php echo $index + 1; ?> <button type="button" class="btn btn-danger btn-sm float-end btn-eliminar-item">Eliminar</button></h5>
                        <input type="hidden" name="items[<?php echo $index; ?>][id_detalle_pedido]" value="<?php echo htmlspecialchars($item_existente['id_detalle_pedido']); ?>">
                        <div class="row">
                            <div class="col-md-5">
                                <div class="form-group">
                                    <label for="items[<?php echo $index; ?>][id_diseno]">Diseño (Catálogo):</label>
                                    <select name="items[<?php echo $index; ?>][id_diseno]" class="form-control item-diseno">
                                        <option value="">Seleccione un diseño...</option>
                                        <?php if ($disenos_result && $disenos_result->num_rows > 0): ?>
                                            <?php mysqli_data_seek($disenos_result, 0); ?>
                                            <?php while($diseno = $disenos_result->fetch_assoc()): ?>
                                                <option value="<?php echo htmlspecialchars($diseno['id_diseno']); ?>" 
                                                        data-precio="<?php echo htmlspecialchars($diseno['precio_base_diseno']); ?>"
                                                        <?php echo ($item_existente['id_diseno'] == $diseno['id_diseno']) ? 'selected' : ''; ?>>
                                                    <?php echo htmlspecialchars($diseno['nombre_diseno']); ?>
                                                </option>
                                            <?php endwhile; ?>
                                        <?php endif; ?>
                                    </select>
                                </div>
                            </div>
                            <div class="col-md-7">
                                <div class="form-group">
                                    <label for="items[<?php echo $index; ?>][nombre_diseno_personalizado]">o Nombre Diseño Personalizado:</label>
                                    <input type="text" name="items[<?php echo $index; ?>][nombre_diseno_personalizado]" class="form-control" value="<?php echo htmlspecialchars($item_existente['nombre_diseno_personalizado'] ?? ''); ?>">
                                </div>
                            </div>
                        </div>
                        <div class="form-group">
                            <label for="items[<?php echo $index; ?>][descripcion_item]">Descripción Específica del Ítem:</label>
                            <textarea name="items[<?php echo $index; ?>][descripcion_item]" class="form-control" rows="2" placeholder="Ej: Bordado en bolsillo izquierdo..."><?php echo htmlspecialchars($item_existente['descripcion_item'] ?? ''); ?></textarea>
                        </div>
                        <div class="row">
                            <div class="col-md-6">
                                <div class="form-group">
                                    <label for="items[<?php echo $index; ?>][cantidad]">Cantidad:</label>
                                    <input type="number" name="items[<?php echo $index; ?>][cantidad]" class="form-control item-cantidad" min="1" value="<?php echo htmlspecialchars($item_existente['cantidad']); ?>" required>
                                </div>
                            </div>
                            <div class="col-md-6">
                                <div class="form-group">
                                    <label for="items[<?php echo $index; ?>][precio_unitario_item]">Precio Unitario Ítem ($):</label>
                                    <input type="number" name="items[<?php echo $index; ?>][precio_unitario_item]" class="form-control item-precio" step="0.01" min="0" value="<?php echo htmlspecialchars(number_format($item_existente['precio_unitario_item'], 2, '.', '')); ?>" required>
                                </div>
                            </div>
                        </div>
                    </div>
                <?php endforeach; ?>
            <?php else: // Si no hay ítems existentes, mostrar uno vacío para empezar ?>
                <div class="item-pedido mb-3 p-3 border rounded">
                    <h5>Ítem 1 <button type="button" class="btn btn-danger btn-sm float-end btn-eliminar-item">Eliminar</button></h5>
                    <div class="row">
                        <div class="col-md-5">
                            <div class="form-group">
                                <label for="items[0][id_diseno]">Diseño (Catálogo):</label>
                                <select name="items[0][id_diseno]" class="form-control item-diseno">
                                    <option value="">Seleccione un diseño...</option>
                                    <?php if ($disenos_result && $disenos_result->num_rows > 0): ?>
                                        <?php mysqli_data_seek($disenos_result, 0); ?>
                                        <?php while($diseno = $disenos_result->fetch_assoc()): ?>
                                            <option value="<?php echo htmlspecialchars($diseno['id_diseno']); ?>" data-precio="<?php echo htmlspecialchars($diseno['precio_base_diseno']); ?>">
                                                <?php echo htmlspecialchars($diseno['nombre_diseno']); ?>
                                            </option>
                                        <?php endwhile; ?>
                                    <?php endif; ?>
                                </select>
                            </div>
                        </div>
                        <div class="col-md-7">
                             <div class="form-group">
                                <label for="items[0][nombre_diseno_personalizado]">o Nombre Diseño Personalizado:</label>
                                <input type="text" name="items[0][nombre_diseno_personalizado]" class="form-control">
                            </div>
                        </div>
                    </div>
                    <div class="form-group">
                        <label for="items[0][descripcion_item]">Descripción Específica del Ítem:</label>
                        <textarea name="items[0][descripcion_item]" class="form-control" rows="2" placeholder="Ej: Bordado en bolsillo izquierdo..."></textarea>
                    </div>
                    <div class="row">
                        <div class="col-md-6">
                            <div class="form-group">
                                <label for="items[0][cantidad]">Cantidad:</label>
                                <input type="number" name="items[0][cantidad]" class="form-control item-cantidad" min="1" value="1" required>
                            </div>
                        </div>
                        <div class="col-md-6">
                            <div class="form-group">
                                <label for="items[0][precio_unitario_item]">Precio Unitario Ítem ($):</label>
                                <input type="number" name="items[0][precio_unitario_item]" class="form-control item-precio" step="0.01" min="0" value="0.00" required>
                            </div>
                        </div>
                    </div>
                </div>
            <?php endif; ?>
        </div>
        <button type="button" id="btnAnadirItem" class="btn btn-info btn-sm mb-3">Añadir Otro Ítem</button>
        <input type="hidden" id="itemIndexGlobal" value="<?php echo count($items_data); // Para el JS ?>">
    </fieldset>
    
    <hr>
    <div class="form-group mt-3">
        <button type="submit" class="btn btn-primary">Guardar Cambios</button>
        <a href="<?php echo BASE_URL; ?>/pedidos_ver.php?id=<?php echo $id_pedido; ?>" class="btn btn-secondary">Cancelar y Ver</a>
    </div>
</form>

<script>
document.addEventListener('DOMContentLoaded', function() {
    const container = document.getElementById('items_pedido_container');
    const btnAnadirItem = document.getElementById('btnAnadirItem');
    let itemIndex = parseInt(document.getElementById('itemIndexGlobal').value) || (container.querySelectorAll('.item-pedido').length > 0 ? container.querySelectorAll('.item-pedido').length : 0);

    let disenosOptionsHTML = '';
    const primerSelectDiseno = document.querySelector('#items_pedido_container .item-diseno');
    if (primerSelectDiseno) {
        disenosOptionsHTML = primerSelectDiseno.innerHTML;
    }

    btnAnadirItem.addEventListener('click', function() {
        const nuevoItemDiv = document.createElement('div');
        nuevoItemDiv.classList.add('item-pedido', 'mb-3', 'p-3', 'border', 'rounded');
        nuevoItemDiv.innerHTML = `
            <h5>Ítem ${itemIndex + 1} <button type="button" class="btn btn-danger btn-sm float-end btn-eliminar-item">Eliminar</button></h5>
            <div class="row">
                 <div class="col-md-5">
                    <div class="form-group">
                        <label for="items[${itemIndex}][id_diseno]">Diseño (Catálogo):</label>
                        <select name="items[${itemIndex}][id_diseno]" class="form-control item-diseno">
                            ${disenosOptionsHTML}
                        </select>
                    </div>
                </div>
                <div class="col-md-7">
                    <div class="form-group">
                        <label for="items[${itemIndex}][nombre_diseno_personalizado]">o Nombre Diseño Personalizado:</label>
                        <input type="text" name="items[${itemIndex}][nombre_diseno_personalizado]" class="form-control">
                    </div>
                </div>
            </div>
            <div class="form-group">
                <label for="items[${itemIndex}][descripcion_item]">Descripción Específica del Ítem:</label>
                <textarea name="items[${itemIndex}][descripcion_item]" class="form-control" rows="2" placeholder="Ej: Bordado en bolsillo izquierdo..."></textarea>
            </div>
            <div class="row">
                <div class="col-md-6">
                    <div class="form-group">
                        <label for="items[${itemIndex}][cantidad]">Cantidad:</label>
                        <input type="number" name="items[${itemIndex}][cantidad]" class="form-control item-cantidad" min="1" value="1" required>
                    </div>
                </div>
                <div class="col-md-6">
                    <div class="form-group">
                        <label for="items[${itemIndex}][precio_unitario_item]">Precio Unitario Ítem ($):</label>
                        <input type="number" name="items[${itemIndex}][precio_unitario_item]" class="form-control item-precio" step="0.01" min="0" value="0.00" required>
                    </div>
                </div>
            </div>
        `;
        container.appendChild(nuevoItemDiv);
        itemIndex++;
        actualizarListenersItems();
    });

    function actualizarListenersItems() {
        document.querySelectorAll('.item-diseno').forEach(selectDiseno => {
            selectDiseno.removeEventListener('change', autocompletarPrecioDiseno);
            selectDiseno.addEventListener('change', autocompletarPrecioDiseno);
        });
        document.querySelectorAll('.btn-eliminar-item').forEach(btn => {
            btn.removeEventListener('click', eliminarItem);
            btn.addEventListener('click', eliminarItem);
        });
    }

    function autocompletarPrecioDiseno(event) {
        const selectedOption = event.target.options[event.target.selectedIndex];
        const precioBase = selectedOption.dataset.precio;
        const itemDiv = event.target.closest('.item-pedido');
        const precioInput = itemDiv.querySelector('.item-precio');
        if (precioBase && precioInput) {
            precioInput.value = parseFloat(precioBase).toFixed(2);
        }
    }

    function eliminarItem(event) {
        const itemDiv = event.target.closest('.item-pedido');
        const idDetallePedidoInput = itemDiv.querySelector('input[name*="[id_detalle_pedido]"]');
        const totalItems = container.querySelectorAll('.item-pedido').length;

        Swal.fire({
            title: '¿Estás seguro?',
            text: idDetallePedidoInput && idDetallePedidoInput.value
                ? 'Este ítem ya existe. ¿Deseas eliminarlo permanentemente?'
                : '¿Deseas eliminar este ítem del pedido?',
            icon: 'warning',
            showCancelButton: true,
            confirmButtonColor: '#d33',
            cancelButtonColor: '#3085d6',
            confirmButtonText: 'Sí, eliminar',
            cancelButtonText: 'Cancelar'
        }).then((result) => {
            if (result.isConfirmed) {
                if (idDetallePedidoInput && idDetallePedidoInput.value) {
                    // Aquí puedes añadir un input oculto para marcar eliminación si lo deseas
                    itemDiv.remove();
                } else {
                    if (totalItems > 1) {
                        itemDiv.remove();
                    } else {
                        Swal.fire('Atención', 'Debe haber al menos un ítem en el pedido.', 'info');
                        return;
                    }
                }

                // Reindexar títulos
                container.querySelectorAll('.item-pedido h5').forEach((h5, index) => {
                    const deleteButtonHTML = h5.querySelector('.btn-eliminar-item')?.outerHTML || '';
                    h5.innerHTML = `Ítem ${index + 1} ${deleteButtonHTML}`;
                });

                actualizarListenersItems(); // Para nuevos botones generados al actualizar DOM
            }
        });
    }

    actualizarListenersItems();
});
</script>

<?php
if(isset($conexion)) {
    $conexion->close();
}
require_once 'templates/footer.php';
?>