<?php
// pedidos_crear.php
$page_title = "Registrar Nuevo Pedido";
require_once 'conexion.php';
require_once 'config.php';
require_once 'templates/header.php';

// Obtener lista de clientes para el select
$clientes_sql = "SELECT id_cliente, nombre, apellido FROM clientes ORDER BY nombre, apellido";
$clientes_result = $conexion->query($clientes_sql);

// Obtener lista de diseños para el select (simplificado por ahora)
$disenos_sql = "SELECT id_diseno, nombre_diseno, precio_base_diseno FROM disenos_modelos ORDER BY nombre_diseno";
$disenos_result = $conexion->query($disenos_sql);

// Estados del pedido para el select (opcional si quieres permitir seleccionar estado inicial)
$estados_pedido = [
    'Recibido' => 'Recibido',
    'En Proceso' => 'En Proceso',
    'Diseño Pendiente' => 'Diseño Pendiente',
    'Esperando Aprobación Cliente' => 'Esperando Aprobación Cliente',
    // ... puedes añadir más si es relevante al crear
];
?>

<h1><?php echo htmlspecialchars($page_title); ?></h1>

<?php
// Mostrar mensajes de error/éxito de intentos anteriores si los hay
if (isset($_SESSION['mensaje_error_pedido'])) {
    echo '<div class="alert alert-danger">' . htmlspecialchars($_SESSION['mensaje_error_pedido']) . '</div>';
    unset($_SESSION['mensaje_error_pedido']);
}
?>

<form action="pedidos_procesar_crear.php" method="POST" id="formCrearPedido">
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
                                <option value="<?php echo htmlspecialchars($cliente['id_cliente']); ?>">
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
                    <input type="date" name="fecha_entrega_estimada" id="fecha_entrega_estimada" class="form-control">
                </div>
            </div>
        </div>

        <div class="form-group">
            <label for="descripcion_general_pedido">Descripción General del Pedido:</label>
            <textarea name="descripcion_general_pedido" id="descripcion_general_pedido" class="form-control" rows="3"></textarea>
        </div>
        
        <div class="row">
            <div class="col-md-4">
                <div class="form-group">
                    <label for="estado_pedido">Estado Inicial:</label>
                    <select name="estado_pedido" id="estado_pedido" class="form-control" required>
                        <?php foreach ($estados_pedido as $valor => $texto): ?>
                            <option value="<?php echo htmlspecialchars($valor); ?>" <?php echo ($valor == 'Recibido') ? 'selected' : ''; ?>>
                                <?php echo htmlspecialchars($texto); ?>
                            </option>
                        <?php endforeach; ?>
                    </select>
                </div>
            </div>
            <div class="col-md-4">
                <div class="form-group">
                    <label for="precio_total_acordado">Precio Total Acordado ($):</label>
                    <input type="number" name="precio_total_acordado" id="precio_total_acordado" class="form-control" step="0.01" min="0" value="0.00">
                </div>
            </div>
            <div class="col-md-4">
                <div class="form-group">
                    <label for="anticipo_recibido">Anticipo Recibido ($):</label>
                    <input type="number" name="anticipo_recibido" id="anticipo_recibido" class="form-control" step="0.01" min="0" value="0.00">
                </div>
            </div>
        </div>
        <div class="form-group">
            <label for="direccion_entrega">Dirección de Entrega (si es diferente a la del cliente):</label>
            <textarea name="direccion_entrega" id="direccion_entrega" class="form-control" rows="2"></textarea>
        </div>
        <div class="form-group">
            <label for="notas_internas">Notas Internas (solo para el personal):</label>
            <textarea name="notas_internas" id="notas_internas" class="form-control" rows="2"></textarea>
        </div>
    </fieldset>

    <fieldset class="mb-3">
        <legend>Ítems del Pedido</legend>
        <div id="items_pedido_container">
            <!-- El primer ítem del pedido -->
            <div class="item-pedido mb-3 p-3 border rounded">
                <h5>Ítem 1</h5>
                <div class="row">
                    <div class="col-md-5">
                        <div class="form-group">
                            <label for="items[0][id_diseno]">Diseño (Catálogo):</label>
                            <select name="items[0][id_diseno]" class="form-control item-diseno">
                                <option value="">Seleccione un diseño...</option>
                                <?php if ($disenos_result && $disenos_result->num_rows > 0): ?>
                                    <?php mysqli_data_seek($disenos_result, 0); // Reiniciar puntero del resultado ?>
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
                    <textarea name="items[0][descripcion_item]" class="form-control" rows="2" placeholder="Ej: Bordado en bolsillo izquierdo de camisa azul talla M, color de hilo principal: rojo"></textarea>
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
        </div>
        <button type="button" id="btnAnadirItem" class="btn btn-info btn-sm mb-3">Añadir Otro Ítem</button>
    </fieldset>
    
    <hr>
    <div class="form-group mt-3">
        <button type="submit" class="btn btn-primary">Guardar Pedido</button>
        <a href="<?php echo BASE_URL; ?>/pedidos_listar.php" class="btn btn-secondary">Cancelar</a>
    </div>
</form>

<script>
// Script para añadir más ítems dinámicamente y calcular precios (simplificado)
document.addEventListener('DOMContentLoaded', function() {
    const container = document.getElementById('items_pedido_container');
    const btnAnadirItem = document.getElementById('btnAnadirItem');
    let itemIndex = 1; // Ya tenemos el ítem 0

    // Clonar los diseños para nuevos items
    let disenosOptionsHTML = '';
    const primerSelectDiseno = container.querySelector('.item-diseno');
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
        // Listener para autocompletar precio si se selecciona diseño
        document.querySelectorAll('.item-diseno').forEach(selectDiseno => {
            selectDiseno.removeEventListener('change', autocompletarPrecioDiseno); // Evitar duplicados
            selectDiseno.addEventListener('change', autocompletarPrecioDiseno);
        });

        // Listeners para botones de eliminar ítem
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
        } else if (precioInput) {
            // precioInput.value = '0.00'; // Opcional: resetear si no hay precio
        }
    }

    function eliminarItem(event) {
        if (container.querySelectorAll('.item-pedido').length > 1) { // No permitir eliminar el último
            event.target.closest('.item-pedido').remove();
            // Re-indexar títulos de ítems (opcional, solo cosmético)
            container.querySelectorAll('.item-pedido h5').forEach((h5, index) => {
                const deleteButtonHTML = h5.querySelector('.btn-eliminar-item') ? h5.querySelector('.btn-eliminar-item').outerHTML : '';
                h5.innerHTML = `Ítem ${index + 1} ${deleteButtonHTML}`;
            });
        } else {
            alert('Debe haber al menos un ítem en el pedido.');
        }
    }
    
    actualizarListenersItems(); // Para el primer ítem
});
</script>

<?php
if(isset($conexion)) {
    $conexion->close();
}
require_once 'templates/footer.php';
?>