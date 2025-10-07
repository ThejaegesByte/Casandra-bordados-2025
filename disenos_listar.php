<?php
// disenos_listar.php
require_once 'config.php';     // PRIMERO
$page_title = "Listado de Diseños y Modelos";
require_once 'conexion.php';   // SEGUNDO
require_once 'templates/header.php'; // TERCERO

$resultado = null;
$error_consulta = ''; // Para almacenar mensajes de error de la consulta

if (isset($conexion) && $conexion->ping()) {
    // Consulta para obtener todos los diseños
    $sql = "SELECT 
                id_diseno, 
                nombre_diseno, 
                descripcion, 
                imagen_referencia_url, 
                precio_base_diseno,
                tiempo_estimado_bordado_min,
                fecha_creacion
            FROM disenos_modelos 
            ORDER BY nombre_diseno ASC";
    
    $resultado = $conexion->query($sql);

    if (!$resultado) {
        // Guardar el error para mostrarlo después del header
        $error_consulta = "<div class='alert alert-danger'>Error al ejecutar la consulta de diseños: " . htmlspecialchars($conexion->error) . "</div>";
    }
} else {
    $error_consulta = "<div class='alert alert-danger'>Error: No hay conexión a la base de datos para listar diseños.</div>";
}
?>

<h1><?php echo htmlspecialchars($page_title); ?></h1>
<p class="mb-3">
    <a href="<?php echo BASE_URL; ?>/disenos_crear.php" class="btn btn-success">Añadir Nuevo Diseño</a>
</p>

<?php
// Mostrar mensajes de sesión
if (isset($_SESSION['mensaje'])) {
    echo '<div class="alert alert-' . htmlspecialchars($_SESSION['mensaje_tipo']) . ' alert-dismissible fade show" role="alert">';
    echo htmlspecialchars($_SESSION['mensaje']);
    echo '</div>';
    unset($_SESSION['mensaje']);
    unset($_SESSION['mensaje_tipo']);
}

// Mostrar error de consulta si lo hubo
if (!empty($error_consulta)) {
    echo $error_consulta;
}
?>

<?php if ($resultado && $resultado->num_rows > 0): ?>
    <div class="table-responsive">
        <table id="disenostabla" class="table table-striped table-bordered" style="width:100%",>
            <thead>
                <tr>
                    <th>ID</th>
                    <th>Nombre del Diseño</th>
                    <th>Descripción</th>
                    <th>Imagen (URL/Ruta)</th>
                    <th>Precio Base ($)</th>
                    <th>Tiempo Estimado (min)</th>
                    <th>Fecha Creación</th>
                    <th>Acciones</th>
                </tr>
            </thead>
            <tbody>
                <?php $i = 1; ?>
                <?php while($diseno = $resultado->fetch_assoc()): ?>
                    <tr>
                        <td><?php echo $i++; ?></td>
                        <td><?php echo htmlspecialchars($diseno['nombre_diseno']); ?></td>
                        <td><?php echo nl2br(htmlspecialchars($diseno['descripcion'] ?? 'N/A')); ?></td>
                        <td>
                            <?php if (!empty($diseno['imagen_referencia_url'])): ?>
                                <?php 
                                    $imageUrl = $diseno['imagen_referencia_url'];
                                    // Podrías añadir lógica para construir la URL completa si es relativa
                                    // if (strpos($imageUrl, 'http://') !== 0 && strpos($imageUrl, 'https://') !== 0) {
                                    //     $imageUrl = BASE_URL . '/uploads/disenos/' . ltrim($imageUrl, '/');
                                    // }
                                ?>
                                <a href="<?php echo htmlspecialchars($imageUrl); ?>" target="_blank" title="Ver imagen"><?php echo htmlspecialchars(basename($imageUrl)); ?></a>
                                <?php /* Miniatura opcional:
                                <img src="<?php echo htmlspecialchars($imageUrl); ?>" alt="<?php echo htmlspecialchars($diseno['nombre_diseno']); ?>" style="max-width: 80px; max-height: 60px; cursor:pointer;" onclick="window.open('<?php echo htmlspecialchars($imageUrl); ?>', '_blank');">
                                */ ?>
                            <?php else: ?>
                                N/A
                            <?php endif; ?>
                        </td>
                        <td><?php echo htmlspecialchars(number_format($diseno['precio_base_diseno'] ?? 0, 2)); ?></td>
                        <td><?php echo htmlspecialchars($diseno['tiempo_estimado_bordado_min'] ?? 'N/A'); ?></td>
                        <td><?php echo htmlspecialchars(date("d/m/Y", strtotime($diseno['fecha_creacion']))); ?></td>
                        <td class="table-actions">
                            <div class="d-flex gap-2">
                            <a href="<?php echo BASE_URL; ?>/disenos_editar.php?id=<?php echo $diseno['id_diseno']; ?>" class="btn btn-warning btn-sm" title="Editar Diseño">Editar</a>
                            <a href="#" class="btn btn-danger btn-sm eliminar-diseno" data-id="<?php echo $diseno['id_diseno']; ?>"> Eliminar</a>
                            </div>
                        </td>
                    </tr>
                <?php endwhile; ?>
            </tbody>
        </table>
    </div>
<?php elseif ($resultado && $resultado->num_rows === 0 && empty($error_consulta)): 
    // Si la consulta fue exitosa ($resultado no es false) Y no hay filas Y no hubo un error de consulta previo
?>
    <div class="alert alert-info">No hay diseños o modelos registrados.</div>
<?php elseif (empty($error_consulta)): 
    // Este caso es si $resultado es false o null, pero $error_consulta también está vacío.
    // Es una salvaguarda, pero $error_consulta debería tener algo si $resultado no es válido.
?>
    <div class="alert alert-warning">No se pudieron cargar los diseños.</div>
<?php endif; 
// Si $error_consulta tiene un mensaje, ya se mostró arriba.
?>

<script>
document.addEventListener('DOMContentLoaded', function () {
    const botonesEliminar = document.querySelectorAll('.eliminar-diseno');

    botonesEliminar.forEach(boton => {
        boton.addEventListener('click', function (e) {
            e.preventDefault();

            const disenoId = this.getAttribute('data-id');

            Swal.fire({
                title: '¿Estás seguro de que deseas eliminar este diseño?',
                text: " Los pedidos que usen este diseño tendrán su campo de diseño asociado como NULO.",
                icon: 'warning',
                showCancelButton: true,
                confirmButtonColor: '#d33',
                cancelButtonColor: '#3085d6',
                confirmButtonText: 'Sí, eliminar',
                cancelButtonText: 'Cancelar'
            }).then((result) => {
                if (result.isConfirmed) {
                    // Redirige al archivo PHP para procesar la eliminación
                    window.location.href = `<?php echo BASE_URL; ?>/disenos_eliminar_procesar.php?id=${disenoId}`;
                }
            });
        });
    });
});
</script>

<script>
    $(document).ready(function() {
    $('#disenostabla').DataTable({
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