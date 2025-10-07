<?php
// bitacora_listar.php
$page_title = "Bitácora del Sistema"; // Título específico para esta página
require_once 'conexion.php';
require_once 'config.php';
require_once 'templates/header.php'; // Incluimos el encabezado común

if ($_SESSION['rol'] === 'empleado') {
    header("Location: index.php");
    exit;
}

// Consulta para obtener todos los registros de la bitácora
$sql = "SELECT id_bitacora, tabla_afectada, accion, fecha, detalles, cambio_realizado_por FROM bitacora ORDER BY fecha ASC";
$resultado = $conexion->query($sql);
?>

<!-- El contenido específico de la página comienza aquí -->
<h1><?php echo htmlspecialchars($page_title); ?></h1>

<?php
// Manejo de mensajes de éxito/error
if (isset($_SESSION['mensaje'])) {
    echo '<div class="alert alert-' . htmlspecialchars($_SESSION['mensaje_tipo']) . '">' . htmlspecialchars($_SESSION['mensaje']) . '</div>';
    unset($_SESSION['mensaje']); // Limpiar después de mostrar
    unset($_SESSION['mensaje_tipo']);
}
?>

<?php if ($resultado && $resultado->num_rows > 0): ?>
    <div class="table-responsive">
    <table id="bitacoratabla" class="table table-striped table-bordered" style="width:100%">
        <thead>
            <tr>
                <th>ID</th>
                <th>Tabla Afectada</th>
                <th>Acción</th>
                <th>Fecha</th>
                <th>Detalles</th>
                <th>Realizado por</th>
            </tr>
        </thead>
        <tbody>
            <?php $i = 1; ?>
            <?php while ($log = $resultado->fetch_assoc()): ?>
                <tr>
                    <td><?php echo $i++; ?></td>
                    <td><?php echo htmlspecialchars($log['tabla_afectada']); ?></td>
                    <td><?php echo htmlspecialchars($log['accion']); ?></td>
                    <td><?php echo htmlspecialchars($log['fecha']); ?></td>
                    <td><?php echo nl2br(htmlspecialchars($log['detalles'])); ?></td>
                    <td><?php echo htmlspecialchars($log['cambio_realizado_por']); ?></td>
                </tr>
            <?php endwhile; ?>
        </tbody>
    </table>
<?php else: ?>
    <div class="alert alert-info">No hay registros en la bitácora.</div>
<?php endif; ?>

<script>
    $(document).ready(function() {
    $('#bitacoratabla').DataTable({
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
if (isset($conexion)) {
    $conexion->close();
}
require_once 'templates/footer.php'; // Incluimos el pie de página común
?>
