<?php
// pedidos_listar.php
$page_title = "Listado de Pedidos"; // Título específico para esta página
require_once 'conexion.php';         // Necesitamos la conexión para esta página
require_once 'config.php';
require_once 'templates/header.php'; // Incluimos el encabezado común

// Consulta para obtener los pedidos. Unimos con la tabla clientes para mostrar el nombre del cliente.
// Podrías añadir más joins si necesitas más información resumida aquí (ej. número de ítems).
// Ordenamos por fecha de pedido descendente para ver los más recientes primero.
$sql = "SELECT 
            p.id_pedido, 
            p.fecha_pedido, 
            p.fecha_entrega_estimada, 
            p.estado_pedido, 
            p.precio_total_acordado,
            c.nombre AS nombre_cliente, 
            c.apellido AS apellido_cliente
        FROM pedidos p
        JOIN clientes c ON p.id_cliente = c.id_cliente
        ORDER BY p.fecha_pedido DESC";

$resultado = $conexion->query($sql);

// Array para mapear los valores enum del estado a textos más amigables (opcional, pero mejora la UI)
$estados_amigables = [
    'Recibido' => 'Recibido',
    'En Proceso' => 'En Proceso',
    'Diseño Pendiente' => 'Diseño Pendiente',
    'Esperando Aprobación Cliente' => 'Esperando Aprobación Cliente',
    'Listo para Bordar' => 'Listo para Bordar',
    'Bordando' => 'Bordando',
    'Control de Calidad' => 'Control de Calidad',
    'Listo para Entrega' => 'Listo para Entrega',
    'Entregado' => 'Entregado',
    'Cancelado' => 'Cancelado'
];

?>

<!-- El contenido específico de la página comienza aquí -->
<h1><?php echo htmlspecialchars($page_title); ?></h1>
<p class="mb-3">
    <a href="<?php echo BASE_URL; ?>/pedidos_crear.php" class="btn btn-success">Registrar Nuevo Pedido</a>
</p>

<?php
// Mostrar mensajes de sesión (éxito, error, etc.)
if (isset($_SESSION['mensaje'])) {
    echo '<div class="alert alert-' . htmlspecialchars($_SESSION['mensaje_tipo']) . ' alert-dismissible fade show" role="alert">';
    echo htmlspecialchars($_SESSION['mensaje']);
    echo '<button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button>'; // Si usas Bootstrap 5 para el cierre
    echo '</div>';
    unset($_SESSION['mensaje']);
    unset($_SESSION['mensaje_tipo']);
}
?>

<?php if ($resultado && $resultado->num_rows > 0): ?>
    <div class="table-responsive"> <!-- Para mejor visualización en móviles -->
        <table id="pedidostabla" class="table table-striped table-bordered" style="width:100%",>
            <thead>
                <tr>
                    <th>ID</th>
                    <th>Cliente</th>
                    <th>Fecha Pedido</th>
                    <th>Fecha Entrega Estimada</th>
                    <th>Estado</th>
                    <th>Precio Total</th>
                    <th>Acciones</th>
                </tr>
            </thead>
            <tbody>
                <?php $i = 1; ?>
                <?php while($pedido = $resultado->fetch_assoc()): ?>
                    <tr>
                        <td><?php echo $i++; ?></td>
                        <td><?php echo htmlspecialchars($pedido['nombre_cliente'] . ' ' . $pedido['apellido_cliente']); ?></td>
                        <td><?php echo htmlspecialchars(date("d/m/Y H:i", strtotime($pedido['fecha_pedido']))); ?></td>
                        <td>
                            <?php 
                            if (!empty($pedido['fecha_entrega_estimada'])) {
                                echo htmlspecialchars(date("d/m/Y", strtotime($pedido['fecha_entrega_estimada'])));
                            } else {
                                echo "N/A";
                            }
                            ?>
                        </td>
                        <td>
                            <span class="badge bg-<?php echo obtenerClaseEstado($pedido['estado_pedido']); ?>">
                                <?php echo htmlspecialchars($estados_amigables[$pedido['estado_pedido']] ?? $pedido['estado_pedido']); ?>
                            </span>
                        </td>
                        <td>$<?php echo htmlspecialchars(number_format($pedido['precio_total_acordado'], 2)); ?></td>
                        <td class="table-actions">
                            <div class="d-flex gap-2">
                            <a href="<?php echo BASE_URL; ?>/pedidos_ver.php?id=<?php echo $pedido['id_pedido']; ?>" class="btn btn-info btn-sm" title="Ver Detalles">Ver</a>
                            <a href="<?php echo BASE_URL; ?>/pedidos_editar.php?id=<?php echo $pedido['id_pedido']; ?>" class="btn btn-warning btn-sm" title="Editar Pedido">Editar</a>
                            <?php if ($pedido['estado_pedido'] !== 'Entregado' && $pedido['estado_pedido'] !== 'Cancelado'): ?>
                                <a href="<?php echo BASE_URL; ?>/pedidos_cambiar_estado.php?id=<?php echo $pedido['id_pedido']; ?>" class="btn btn-primary btn-sm" title="Cambiar Estado">Estado</a>
                            <?php endif; ?>
                            <!-- Considera la lógica de eliminación: ¿se pueden eliminar pedidos? ¿O solo cancelar? -->
                            <!-- <a href="<?php echo BASE_URL; ?>/pedidos_eliminar.php?id=<?php echo $pedido['id_pedido']; ?>" class="btn btn-danger btn-sm" onclick="return confirm('¿Estás seguro? Esto podría ser irreversible.');">Eliminar</a> -->
                             </div>
                        </td>
                    </tr>
                <?php endwhile; ?>
            </tbody>
        </table>
    </div>
<?php else: ?>
    <div class="alert alert-info">No hay pedidos registrados.</div>
<?php endif; ?>


<script>
    $(document).ready(function() {
    $('#pedidostabla').DataTable({
        responsive: true,
        language: {
            url: './JS/Spanish.json'
        },
        "aLengthMenu": [[5, 10, 25, -1], [5, 10, 25, "Todos"]],
        "iDisplayLength": 5
    });
     }
        );

</script>

<?php
// Función auxiliar para obtener una clase CSS basada en el estado del pedido (para los badges)
// Puedes expandir esto con más colores/clases de tu style.css si es necesario
function obtenerClaseEstado($estado) {
    switch ($estado) {
        case 'Recibido':
            return 'secondary';
        case 'En Proceso':
        case 'Bordando':
            return 'primary';
        case 'Diseño Pendiente':
        case 'Esperando Aprobación Cliente':
            return 'warning text-dark'; // text-dark para que se lea en fondo amarillo
        case 'Listo para Bordar':
        case 'Control de Calidad':
            return 'info text-dark'; // text-dark para que se lea en fondo cian
        case 'Listo para Entrega':
            return 'success';
        case 'Entregado':
            return 'dark';
        case 'Cancelado':
            return 'danger';
        default:
            return 'light text-dark';
    }
}

if(isset($conexion)) {
    $conexion->close();
}
require_once 'templates/footer.php'; // Incluimos el pie de página común
?>