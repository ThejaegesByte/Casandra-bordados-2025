<?php
// usuarios_listar.php
$page_title = "Listado de Usuarios";
require_once 'conexion.php';
require_once 'config.php';
require_once 'templates/header.php';

if ($_SESSION['rol'] === 'empleado') {
    header("Location: index.php");
    exit;
}

// Consulta para obtener todos los usuarios, incluyendo email
$sql = "SELECT id_usuario, nombre_usuario, nombre_completo, email, rol, fecha_creacion, activo FROM usuarios ORDER BY nombre_usuario";
$resultado = $conexion->query($sql);
?>

<!-- Contenido -->
<div>
    <h1><?php echo htmlspecialchars($page_title); ?></h1>
    <p class="mb-3">
        <a href="<?php echo BASE_URL; ?>/usuarios_crear.php" class="btn btn-success">Añadir Nuevo Usuario</a>
    </p>

    <?php
    if (isset($_SESSION['mensaje'])) {
        echo '<div class="alert alert-' . htmlspecialchars($_SESSION['mensaje_tipo']) . '">' . htmlspecialchars($_SESSION['mensaje']) . '</div>';
        unset($_SESSION['mensaje']);
        unset($_SESSION['mensaje_tipo']);
    }
    ?>

    <?php if ($resultado && $resultado->num_rows > 0): ?>
        <div class="table-responsive">
        <table id="usuariostabla" class="table table-striped table-bordered" style="width:100%">
            <thead>
                <tr>
                    <th>ID</th>
                    <th>Nombre de Usuario</th>
                    <th>Nombre Completo</th>
                    <th>Correo Electrónico</th> <!-- NUEVA COLUMNA -->
                    <th>Rol</th>
                    <th>Fecha de Creación</th>
                    <th>Activo</th>
                    <th>Acciones</th>
                </tr>
            </thead>
            <tbody>
                <?php
                $contador = 1;
                while ($usuario = $resultado->fetch_assoc()):
                ?>
                <tr>
                    <td><?php echo $contador++; ?></td>
                    <td><?php echo htmlspecialchars($usuario['nombre_usuario']); ?></td>
                    <td><?php echo htmlspecialchars($usuario['nombre_completo']); ?></td>
                    <td><?php echo htmlspecialchars($usuario['email']); ?></td> <!-- NUEVA CELDA -->
                    <td><?php echo htmlspecialchars(ucfirst($usuario['rol'])); ?></td>
                    <td><?php echo htmlspecialchars($usuario['fecha_creacion']); ?></td>
                    <td><?php echo $usuario['activo'] == 1 ? 'Sí' : 'No'; ?></td>
                    <td>
                        <div class="d-flex gap-2">
                        <a href="<?php echo BASE_URL; ?>/usuarios_editar.php?id=<?php echo $usuario['id_usuario']; ?>" class="btn btn-warning btn-sm">Editar</a>
                        <button type="button" data-id="<?php echo $usuario['id_usuario']; ?>" class="btn btn-danger btn-sm eliminar-usuario">Eliminar</button>
                        </div>
                    </td>
                </tr>
                <?php endwhile; ?>
            </tbody>
        </table>
    <?php else: ?>
        <div class="alert alert-info">No hay usuarios registrados.</div>
    <?php endif; ?>
</div>

<!-- Configuración DataTables -->
<script>
$(document).ready(function() {
    $('#usuariostabla').DataTable({
        responsive: true,
        language: {
            url: './JS/Spanish.json'
        },
        "aLengthMenu": [[5, 10, 25, -1], [5, 10, 25, "Todos"]],
        "iDisplayLength": 5
    });

    // Lógica de eliminación con SweetAlert2
    $('.eliminar-usuario').on('click', function() {
        const idUsuario = $(this).data('id');

        $.ajax({
            url: 'get_rol_usuario.php',
            method: 'POST',
            data: { id_usuario: idUsuario },
            dataType: 'json',
            success: function(response) {
                if (response.rol === 'administrador') {
                    Swal.fire({
                        title: 'Confirmar eliminación de administrador',
                        html:
                          `<input type="password" id="passSesion" class="swal2-input" placeholder="Tú contraseña">` +
                          `<input type="password" id="passEliminar" class="swal2-input" placeholder="Contraseña del admin">`,
                        focusConfirm: false,
                        showCancelButton: true,
                        confirmButtonText: 'Eliminar',
                        cancelButtonText: 'Cancelar',
                        preConfirm: () => {
                            const passSesion = Swal.getPopup().querySelector('#passSesion').value;
                            const passEliminar = Swal.getPopup().querySelector('#passEliminar').value;
                            if (!passSesion || !passEliminar) {
                                Swal.showValidationMessage('Ambas contraseñas son requeridas');
                            }
                            return { passSesion, passEliminar };
                        }
                    }).then((result) => {
                        if (result.isConfirmed) {
                            $.ajax({
                                url: 'validar_contrasenas.php',
                                method: 'POST',
                                data: {
                                    pass_sesion: result.value.passSesion,
                                    pass_eliminar: result.value.passEliminar,
                                    id_usuario_eliminar: idUsuario
                                },
                                dataType: 'json',
                                success: function(res) {
                                    if (res.success) {
                                        window.location.href = 'usuarios_eliminar_procesar.php?id=' + idUsuario;
                                    } else {
                                        Swal.fire('Error', res.message, 'error');
                                    }
                                },
                                error: function() {
                                    Swal.fire('Error', 'Error en la validación, intente de nuevo.', 'error');
                                }
                            });
                        }
                    });

                } else if (response.rol === 'empleado') {
                    Swal.fire({
                        title: '¿Estás seguro de eliminar este usuario?',
                        text: "Esta acción no se puede deshacer.",
                        icon: 'warning',
                        showCancelButton: true,
                        confirmButtonColor: '#d33',
                        cancelButtonColor: '#3085d6',
                        confirmButtonText: 'Sí, eliminar',
                        cancelButtonText: 'Cancelar'
                    }).then((result) => {
                        if (result.isConfirmed) {
                            window.location.href = 'usuarios_eliminar_procesar.php?id=' + idUsuario;
                        }
                    });
                } else {
                    Swal.fire('Error', 'Rol no reconocido o error.', 'error');
                }
            },
            error: function() {
                Swal.fire('Error', 'Error al obtener el rol del usuario.', 'error');
            }
        });
    });
});
</script>

<style>
    #usuariostabla_wrapper {
        /* Puedes añadir estilos si deseas */
    }
</style>

<?php
if (isset($conexion)) {
    $conexion->close();
}
require_once 'templates/footer.php';
?>
