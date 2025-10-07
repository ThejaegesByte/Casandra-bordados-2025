<?php
// materiales_listar.php
require_once 'config.php';     // PRIMERO: Para BASE_URL, sesión, y display_errors
$page_title = "Listado de Materiales de Trabajo";
require_once 'conexion.php';   // SEGUNDO: Para la variable $conexion
require_once 'templates/header.php'; // TERCERO: Muestra el encabezado HTML

// --- DEFINICIÓN DE FUNCIONES AUXILIARES (si las necesitas específicamente aquí) ---
// Por ejemplo, si quisieras formatear el stock o precios de alguna manera especial
// O una función para indicar si el stock está bajo (aunque esto se puede hacer en el HTML)
// --- FIN DE DEFINICIÓN DE FUNCIÓN ---


// Consulta para obtener todos los materiales
$sql = "SELECT 
            id_material, 
            nombre_material, 
            descripcion, 
            unidad_medida, 
            stock_actual, 
            stock_minimo, 
            precio_unitario_compra,
            fecha_ultima_actualizacion_stock
        FROM materiales_trabajo 
        ORDER BY nombre_material ASC";

$resultado = null;
if (isset($conexion) && $conexion->ping()) {
    $resultado = $conexion->query($sql);
    if (!$resultado) {
        // Si display_errors está activo, el error de SQL se mostrará.
        // Si no, puedes poner un mensaje aquí.
        echo "<div class='alert alert-danger'>Error al ejecutar la consulta de materiales: " . htmlspecialchars($conexion->error) . "</div>";
    }
} else {
    echo "<div class='alert alert-danger'>Error: No hay conexión a la base de datos para listar materiales.</div>";
}

?>



<h1><?php echo htmlspecialchars($page_title); ?></h1>
<p class="mb-3">
    <a href="<?php echo BASE_URL; ?>/materiales_crear.php" class="btn btn-success">Añadir Nuevo Material</a>
</p>

<?php
// Mostrar mensajes de sesión (éxito, error, etc. de operaciones anteriores)
if (isset($_SESSION['mensaje'])) {
    echo '<div class="alert alert-' . htmlspecialchars($_SESSION['mensaje_tipo']) . ' alert-dismissible fade show" role="alert">';
    echo htmlspecialchars($_SESSION['mensaje']);
    // Opcional: Botón de cierre para la alerta (si usas Bootstrap JS)
    // echo '<button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button>';
    echo '</div>';
    unset($_SESSION['mensaje']);
    unset($_SESSION['mensaje_tipo']);
}
?>

<?php if ($resultado && $resultado->num_rows > 0): ?>
    <div class="table-responsive">
        <table id="materialestabla" class="table table-striped table-bordered" style="width:100%",>
            <thead>
                <tr>
                    <th>ID</th>
                    <th>Nombre del Material</th>
                    <th>Descripción</th>
                    <th>Unidad</th>
                    <th>Stock Actual</th>
                    <th>Stock Mínimo</th>
                    <th>Precio Compra Unit.</th>
                    <th>Últ. Actualización Stock</th>
                    <th>Acciones</th>
                </tr>
            </thead>
            <tbody>
                <?php $i = 1; ?>
                <?php while($material = $resultado->fetch_assoc()): ?>
                    <tr class="<?php echo ($material['stock_actual'] <= $material['stock_minimo'] && $material['stock_minimo'] > 0) ? 'table-danger' : ''; // Resaltar si el stock está bajo ?>">
                        <td><?php echo $i++; ?></td>
                        <td><?php echo htmlspecialchars($material['nombre_material']); ?></td>
                        <td><?php echo nl2br(htmlspecialchars($material['descripcion'] ?? 'N/A')); ?></td>
                        <td><?php echo htmlspecialchars($material['unidad_medida'] ?? 'N/A'); ?></td>
                        <td><?php echo htmlspecialchars(number_format($material['stock_actual'], 2)); ?></td>
                        <td><?php echo htmlspecialchars(number_format($material['stock_minimo'], 2)); ?></td>
                        <td>$<?php echo htmlspecialchars(number_format($material['precio_unitario_compra'] ?? 0, 2)); ?></td>
                        <td><?php echo htmlspecialchars(date("d/m/Y H:i", strtotime($material['fecha_ultima_actualizacion_stock']))); ?></td>
                       <td class="table-actions">
    <div class="d-flex gap-2">
        <a href="<?php echo BASE_URL; ?>/materiales_editar.php?id=<?php echo $material['id_material']; ?>" class="btn btn-warning btn-sm" title="Editar Material">
            Editar
        </a>
        <a href="#" class="btn btn-danger btn-sm eliminar-material" data-id="<?php echo $material['id_material']; ?>">
            Eliminar
        </a>
    </div>
</td>
                    </tr>
                <?php endwhile; ?>
            </tbody>
        </table>
    </div>
<?php elseif($resultado): // $resultado existe pero num_rows es 0 ?>
    <div class="alert alert-info">No hay materiales registrados.</div>
<?php else: // $resultado es null o false (error de conexión o consulta) - el mensaje ya se mostró arriba ?>
    <!-- No mostrar nada más aquí si ya se mostró un error de conexión/consulta -->
<?php endif; ?>



<script>
document.addEventListener('DOMContentLoaded', function () {
    const botonesEliminar = document.querySelectorAll('.eliminar-material');

    botonesEliminar.forEach(boton => {
        boton.addEventListener('click', function (e) {
            e.preventDefault();

            const materialId = this.getAttribute('data-id');

            Swal.fire({
                title: '¿Estás seguro de que deseas eliminar este material?',
                text: "Esta acción no se puede deshacer.",
                icon: 'warning',
                showCancelButton: true,
                confirmButtonColor: '#d33',
                cancelButtonColor: '#3085d6',
                confirmButtonText: 'Sí, eliminar',
                cancelButtonText: 'Cancelar'
            }).then((result) => {
                if (result.isConfirmed) {
                    // Redirige al archivo PHP para procesar la eliminación
                    window.location.href = `<?php echo BASE_URL; ?>/materiales_eliminar_procesar.php?id=${materialId}`;
                }
            });
        });
    });
});
</script>

<script>
    $(document).ready(function() {
    $('#materialestabla').DataTable({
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
if(isset($conexion) && $conexion->ping()) {
    $conexion->close();
}
require_once 'templates/footer.php';
?>