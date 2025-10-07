<?php
// pedidos_cambiar_estado.php
require_once 'config.php';     // PRIMERO
$page_title = "Cambiar Estado del Pedido";
require_once 'conexion.php';   // SEGUNDO

// --- DEFINICIÓN DE LA FUNCIÓN AUXILIAR ---
if (!function_exists('obtenerClaseEstado')) {
    function obtenerClaseEstado($estado_param = null) {
        if ($estado_param === null) return 'light text-dark';
        switch ($estado_param) { 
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
}
// --- FIN DE DEFINICIÓN DE FUNCIÓN ---

require_once 'templates/header.php'; // TERCERO: Muestra el encabezado HTML

$id_pedido_get = null;
$pedido_actual = null;
$error_message_display = '';

if (isset($_GET['id']) && is_numeric($_GET['id'])) {
    $id_pedido_get = intval($_GET['id']);

    if (!isset($conexion) || !$conexion->ping()) {
        $error_message_display = "<div class='alert alert-danger'>Error crítico: La conexión a la base de datos no está disponible...</div>";
    } else {
        $stmt = $conexion->prepare("SELECT id_pedido, estado_pedido, fecha_entrega_real FROM pedidos WHERE id_pedido = ?");
        if ($stmt) {
            $stmt->bind_param("i", $id_pedido_get);
            if ($stmt->execute()) {
                $result = $stmt->get_result();
                if ($result->num_rows === 1) {
                    $pedido_actual = $result->fetch_assoc();
                } else {
                    $error_message_display = "<div class='alert alert-warning'>Pedido con ID " . htmlspecialchars($id_pedido_get) . " no encontrado...</div>";
                }
            } else {
                 $error_message_display = "<div class='alert alert-danger'>Error al ejecutar la consulta...: " . htmlspecialchars($stmt->error) . "</div>";
            }
            $stmt->close();
        } else {
            $error_message_display = "<div class='alert alert-danger'>Error al preparar la consulta...: " . htmlspecialchars($conexion->error) . "</div>";
        }
    }
} else {
    $error_message_display = "<div class='alert alert-danger'>No se especificó un ID de pedido válido...</div>";
}

/* // ---- BLOQUE DE DEPURACIÓN COMENTADO ----
echo "<!-- INICIO DEBUG PHP -->";
// ... (contenido del bloque de depuración) ...
echo "<!-- FIN DEBUG PHP -->";
*/ // ---- FIN DE BLOQUE DE DEPURACIÓN COMENTADO ----
?>

<h1><?php echo htmlspecialchars($page_title); ?> <?php if ($pedido_actual && isset($pedido_actual['id_pedido'])) echo "#" . htmlspecialchars($pedido_actual['id_pedido']); ?></h1>

<?php
if (!empty($error_message_display)) { // Mostrar error de carga si existe
    echo $error_message_display;
}

if (isset($_SESSION['mensaje_estado'])) {
    echo '<div class="alert alert-' . htmlspecialchars($_SESSION['mensaje_tipo_estado']) . '">' . htmlspecialchars($_SESSION['mensaje_estado']) . '</div>';
    unset($_SESSION['mensaje_estado']);
    unset($_SESSION['mensaje_tipo_estado']);
} elseif (isset($_SESSION['mensaje']) && empty($error_message_display)) { 
    echo '<div class="alert alert-' . htmlspecialchars($_SESSION['mensaje_tipo']) . '">' . htmlspecialchars($_SESSION['mensaje']) . '</div>';
    unset($_SESSION['mensaje']);
    unset($_SESSION['mensaje_tipo']);
}
?>

<?php if ($pedido_actual && isset($pedido_actual['estado_pedido'])): ?>
    <p>Estado actual: 
        <span class="badge bg-<?php echo htmlspecialchars(obtenerClaseEstado($pedido_actual['estado_pedido'])); ?>">
            <?php echo htmlspecialchars($pedido_actual['estado_pedido']); ?>
        </span>
    </p>

    <form action="pedidos_procesar_cambiar_estado.php" method="POST">
        <input type="hidden" name="id_pedido" value="<?php echo htmlspecialchars($pedido_actual['id_pedido']); ?>">
        
        <div class="form-group mb-3">
            <label for="nuevo_estado">Seleccionar Nuevo Estado:</label>
            <select name="nuevo_estado" id="nuevo_estado" class="form-control" required>
                <?php 
                $todos_estados_pedido = ['Recibido','En Proceso','Diseño Pendiente','Esperando Aprobación Cliente','Listo para Bordar','Bordando','Control de Calidad','Listo para Entrega','Entregado','Cancelado'];
                foreach ($todos_estados_pedido as $estado_opcion): ?>
                    <option value="<?php echo htmlspecialchars($estado_opcion); ?>" <?php echo ($pedido_actual['estado_pedido'] == $estado_opcion) ? 'selected' : ''; ?>>
                        <?php echo htmlspecialchars($estado_opcion); ?>
                    </option>
                <?php endforeach; ?>
            </select>
        </div>

        <div id="campo_fecha_entrega_real" class="form-group mb-3" style="display: none;">
            <label for="fecha_entrega_real_cambio">Fecha de Entrega Real:</label>
            <input type="date" name="fecha_entrega_real_cambio" id="fecha_entrega_real_cambio" class="form-control" value="<?php echo htmlspecialchars($pedido_actual['fecha_entrega_real'] ?? ''); ?>">
        </div>
        
        <button type="submit" class="btn btn-primary">Actualizar Estado</button>
        <a href="<?php echo BASE_URL; ?>/pedidos_ver.php?id=<?php echo htmlspecialchars($pedido_actual['id_pedido']); ?>" class="btn btn-secondary">Cancelar</a>
    </form>

    <script>
    document.addEventListener('DOMContentLoaded', function() {
        const selectEstado = document.getElementById('nuevo_estado');
        const campoFechaEntrega = document.getElementById('campo_fecha_entrega_real');
        const inputFechaEntrega = document.getElementById('fecha_entrega_real_cambio');
        const estadoActualPHP = "<?php echo isset($pedido_actual['estado_pedido']) ? addslashes($pedido_actual['estado_pedido']) : ''; ?>";

        function toggleFechaEntrega() {
            if (selectEstado && selectEstado.value === 'Entregado') {
                if(campoFechaEntrega) campoFechaEntrega.style.display = 'block';
                if (inputFechaEntrega && !inputFechaEntrega.value && estadoActualPHP !== 'Entregado') {
                     const today = new Date().toISOString().split('T')[0];
                     inputFechaEntrega.value = today;
                }
            } else {
                if(campoFechaEntrega) campoFechaEntrega.style.display = 'none';
            }
        }
        if (selectEstado) {
            selectEstado.addEventListener('change', toggleFechaEntrega);
            toggleFechaEntrega(); 
        }
    });
    </script>

<?php elseif ($pedido_actual && !isset($pedido_actual['estado_pedido'])): ?>
    <div class="alert alert-warning">El pedido se cargó (ID: <?php echo htmlspecialchars($pedido_actual['id_pedido']); ?>), pero no se encontró el campo 'estado_pedido' en los datos. Verifica la consulta SQL y la estructura de la tabla 'pedidos'.</div>
    <p class="mt-3"><a href="<?php echo BASE_URL; ?>/pedidos_listar.php" class="btn btn-primary">Volver al Listado de Pedidos</a></p>
<?php else: ?>
    <p class="mt-3"><a href="<?php echo BASE_URL; ?>/pedidos_listar.php" class="btn btn-primary">Volver al Listado de Pedidos</a></p>
<?php endif; ?>

<?php
// La función obtenerClaseEstado ya está definida arriba.

if(isset($conexion) && $conexion->ping()) {
    $conexion->close();
}
require_once 'templates/footer.php';
?>