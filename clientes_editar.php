<?php
require_once 'conexion.php';
require_once 'config.php';
require_once 'templates/elementos_necesarios.php';
require_once "./verificar_sesion.php";


$id_cliente = null;
$cliente = null; // Para almacenar los datos del cliente

// Verificar si se proporcionó un ID de cliente
if (isset($_GET['id']) && is_numeric($_GET['id'])) {
    $id_cliente = intval($_GET['id']);

    // Preparar la consulta para obtener los datos del cliente
    $stmt = $conexion->prepare("SELECT nombre, apellido, telefono, email, direccion FROM clientes WHERE id_cliente = ?");
    if ($stmt) {
        $stmt->bind_param("i", $id_cliente);
        $stmt->execute();
        $resultado = $stmt->get_result();

        if ($resultado->num_rows === 1) {
            $cliente = $resultado->fetch_assoc();
        } else {
            // Cliente no encontrado, podrías redirigir o mostrar un error
            echo "<p>Error: Cliente no encontrado.</p>";
            // exit; // O manejarlo de otra forma
            $cliente = ['nombre' => '', 'apellido' => '', 'telefono' => '', 'email' => '', 'direccion' => '']; // Para evitar errores en el form si no se encuentra
        }
        $stmt->close();
    } else {
        echo "<p>Error al preparar la consulta: " . $conexion->error . "</p>";
        $cliente = ['nombre' => '', 'apellido' => '', 'telefono' => '', 'email' => '', 'direccion' => ''];
    }
} else {
    // ID no proporcionado o no válido
    echo "<p>Error: ID de cliente no válido.</p>";
    // exit; // O manejarlo de otra forma
    $cliente = ['nombre' => '', 'apellido' => '', 'telefono' => '', 'email' => '', 'direccion' => ''];
}

// No cerramos la conexión aquí porque el HTML la usa implícitamente
// Se cerrará al final del script si es necesario, o si se incluye este script en otro mayor
?>
<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Editar Cliente - Casandra Bordados</title>
    <style>
        /* ... (mismos estilos que antes) ... */
        body { font-family: sans-serif; margin: 20px; background-color: #f4f4f4; color: #333; }
        .container { background-color: #fff; padding: 20px; border-radius: 8px; box-shadow: 0 0 10px rgba(0,0,0,0.1); max-width: 600px; margin: 40px auto; }
        h1 { color: #d63384; }
        .form-group { margin-bottom: 15px; }
        .form-group label { display: block; margin-bottom: 5px; font-weight: bold; }
        .form-group input[type="text"],
        .form-group input[type="email"],
        .form-group input[type="tel"],
        .form-group textarea {
            width: calc(100% - 22px);
            padding: 10px;
            border: 1px solid #ccc;
            border-radius: 4px;
            box-sizing: border-box;
        }
        .form-group textarea { resize: vertical; min-height: 80px; }
        .btn-submit {
            display: inline-block;
            padding: 10px 20px;
            background-color: #007bff;
            color: white;
            text-decoration: none;
            border: none;
            border-radius: 5px;
            cursor: pointer;
            font-size: 16px;
        }
        .btn-submit:hover { background-color: #0056b3; }
        .btn-cancel {
            display: inline-block;
            padding: 10px 20px;
            background-color: #6c757d;
            color: white;
            text-decoration: none;
            border: none;
            border-radius: 5px;
            cursor: pointer;
            font-size: 16px;
            margin-left: 10px;
        }
        .btn-cancel:hover { background-color: #5a6268; }
        nav { margin-bottom: 20px; background-color: #343a40; padding: 10px; border-radius: 5px;}
        nav a { color: white; margin-right: 15px; text-decoration: none; font-weight: bold;}
        nav a:hover { text-decoration: underline; }
    </style>
</head>
<body>
    <div class="container">
        <nav>
            <a href="index.php">Inicio</a>
            <a href="clientes_listar.php">Clientes</a>
            <a href="pedidos_listar.php">Pedidos</a>
            <a href="materiales_listar.php">Materiales</a>
            <a href="disenos_listar.php">Diseños</a>
        </nav>

        <h1>Editar Cliente</h1>

        <?php if ($id_cliente && $cliente): // Solo mostrar el formulario si tenemos un cliente válido ?>
            <form action="clientes_procesar_editar.php" method="POST">
                <input type="hidden" name="id_cliente" value="<?php echo htmlspecialchars($id_cliente); ?>">

                <div class="form-group">
                    <label for="nombre">Nombre:</label>
                    <input type="text" id="nombre" name="nombre" value="<?php echo htmlspecialchars($cliente['nombre']); ?>" required>
                </div>

                <div class="form-group">
                    <label for="apellido">Apellido:</label>
                    <input type="text" id="apellido" name="apellido" value="<?php echo htmlspecialchars($cliente['apellido'] ?? ''); ?>">
                </div>

                <div class="form-group">
                    <label for="telefono">Teléfono:</label>
                    <input type="tel" id="telefono" name="telefono" value="<?php echo htmlspecialchars($cliente['telefono'] ?? ''); ?>">
                </div>

                <div class="form-group">
                    <label for="email">Email:</label>
                    <input type="email" id="email" name="email" value="<?php echo htmlspecialchars($cliente['email'] ?? ''); ?>">
                </div>

                <div class="form-group">
                    <label for="direccion">Dirección:</label>
                    <textarea id="direccion" name="direccion"><?php echo htmlspecialchars($cliente['direccion'] ?? ''); ?></textarea>
                </div>

                <button type="submit" class="btn-submit">Guardar Cambios</button>
                <a href="clientes_listar.php" class="btn-cancel">Cancelar</a>
            </form>
        <?php elseif (!$id_cliente): ?>
            <p>No se especificó un cliente para editar.</p>
        <?php else: ?>
             <p>El cliente solicitado no existe o no se pudo cargar.</p>
        <?php endif; ?>
        <?php
        // Cerrar la conexión si está abierta y no es necesaria más adelante
        if (isset($conexion) && !isset($stmt)) { // Si $stmt se usó, ya se cerró, la conexión sigue abierta
             // $conexion->close(); // Podrías cerrarla o dejarla para el final del script principal si este es un include
        }
        ?>
    </div>
</body>
</html>