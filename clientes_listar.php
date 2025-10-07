<?php
// clientes_listar.php
$page_title = "Listado de Clientes"; // Título específico para esta página
require_once 'conexion.php';         // Necesitamos la conexión para esta página
require_once 'config.php';

require_once 'templates/header.php'; // Incluimos el encabezado común

// Consulta para obtener todos los clientes
$sql = "SELECT id_cliente, nombre, apellido, telefono, email FROM clientes ORDER BY nombre, apellido";
$resultado = $conexion->query($sql);
?>

<!-- El contenido específico de la página comienza aquí -->
<h1><?php echo htmlspecialchars($page_title); ?></h1>
<p class="mb-3">
    <a href="<?php echo BASE_URL; ?>/clientes_crear.php" class="btn btn-success">Añadir Nuevo Cliente</a>
</p>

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
    <table id="clientestabla" class="table table-striped table-bordered" style="width:100%">
        <thead>
            <tr>
                <th>ID</th> <!-- Contador visual -->
                <th>Nombre</th>
                <th>Apellido</th>
                <th>Teléfono</th>
                <th>Email</th>
                <th>Acciones</th>
            </tr>
        </thead>
        <tbody>
            <?php $i = 1; ?>
            <?php while($cliente = $resultado->fetch_assoc()): ?>
                <tr>
                    <td><?php echo $i++; ?></td>
                    <td><?php echo htmlspecialchars($cliente['nombre']); ?></td>
                    <td><?php echo htmlspecialchars($cliente['apellido'] ?? ''); ?></td>
                    <td><?php echo htmlspecialchars($cliente['telefono'] ?? ''); ?></td>
                    <td><?php echo htmlspecialchars($cliente['email'] ?? ''); ?></td>
                    <td class="table-actions">
                        <div class="d-flex gap-2">
                        <a href="<?php echo BASE_URL; ?>/clientes_editar.php?id=<?php echo $cliente['id_cliente']; ?>" class="btn btn-warning btn-sm">Editar</a>
                        <a href="#" class="btn btn-danger btn-sm eliminar-cliente" data-id="<?php echo $cliente['id_cliente']; ?>"> Eliminar</a>
                        </div>

                    </td>
                </tr>
            <?php endwhile; ?>
        </tbody>
    </table>
<?php else: ?>
    <div class="alert alert-info">No hay clientes registrados.</div>
<?php endif; ?>


<script>
document.addEventListener('DOMContentLoaded', function () {
    const botonesEliminar = document.querySelectorAll('.eliminar-cliente');

    botonesEliminar.forEach(boton => {
        boton.addEventListener('click', function (e) {
            e.preventDefault();

            const clienteId = this.getAttribute('data-id');

            Swal.fire({
                title: '¿Estás seguro de que deseas eliminar este cliente?',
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
                    window.location.href = `<?php echo BASE_URL; ?>/clientes_eliminar_procesar.php?id=${clienteId}`;
                }
            });
        });
    });
});
</script>

<script>
    $(document).ready(function() {
    $('#clientestabla').DataTable({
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
