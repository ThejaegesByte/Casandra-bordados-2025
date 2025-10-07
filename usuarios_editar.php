<?php
require_once 'conexion.php';
require_once 'config.php';
require_once 'templates/librerias.php';
require_once 'templates/elementos_necesarios.php';
require_once "./verificar_sesion.php";

if ($_SESSION['rol'] === 'empleado') {
    header("Location: index.php");
    exit;
}

if (!isset($_GET['id']) || !is_numeric($_GET['id'])) {
    die('ID de usuario no válido.');
}

$id_usuario = intval($_GET['id']);

$sql = "SELECT * FROM usuarios WHERE id_usuario = ?";
$stmt = $conexion->prepare($sql);
$stmt->bind_param("i", $id_usuario);
$stmt->execute();
$resultado = $stmt->get_result();

if ($resultado->num_rows === 0) {
    die('Usuario no encontrado.');
}

$usuario = $resultado->fetch_assoc();
?>

<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Editar Usuario - Casandra Bordados</title>

    <style>
        body { font-family: sans-serif; margin: 20px; background-color: #f4f4f4; color: #333; }
        .container { background-color: #fff; padding: 20px; border-radius: 8px; box-shadow: 0 0 10px rgba(0,0,0,0.1); max-width: 600px; margin: 40px auto; }
        h1 { color: #d63384; }
        .form-group { margin-bottom: 15px; }
        .form-group label { display: block; margin-bottom: 5px; font-weight: bold; }
        .form-group input,
        .form-group select {
            width: calc(100% - 22px);
            padding: 10px;
            border: 1px solid #ccc;
            border-radius: 4px;
            box-sizing: border-box;
        }
        .btn-submit {
            display: inline-block;
            padding: 10px 20px;
            background-color: #28a745;
            color: white;
            text-decoration: none;
            border: none;
            border-radius: 5px;
            cursor: pointer;
            font-size: 16px;
        }
        .btn-submit:hover { background-color: #218838; }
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
            <a href="usuarios_listar.php">Usuarios</a>
            <a href="clientes_listar.php">Clientes</a>
        </nav>

        <h1>Editar Usuario</h1>

        <form id="usuarioForm" action="usuarios_procesar_editar.php" method="POST">
            <input type="hidden" name="id_usuario" value="<?php echo htmlspecialchars($usuario['id_usuario']); ?>">

            <div class="form-group">
                <label for="nombre_usuario">Nombre de Usuario:</label>
                <input type="text" id="nombre_usuario" name="nombre_usuario" value="<?php echo htmlspecialchars($usuario['nombre_usuario']); ?>">
            </div>

            <div class="form-group">
                <label for="nombre_completo">Nombre Completo:</label>
                <input type="text" id="nombre_completo" name="nombre_completo" value="<?php echo htmlspecialchars($usuario['nombre_completo']); ?>">
            </div>

            <div class="form-group">
                <label for="email">Correo Electrónico:</label>
                <input type="email" id="email" name="email" value="<?php echo htmlspecialchars($usuario['email']); ?>">
            </div>

            <div class="form-group">
                <label for="password">Nueva Contraseña (opcional):</label>
                <input type="password" id="password" name="password" placeholder="Déjelo en blanco si no desea cambiarla">
            </div>

            <div class="form-group">
                <label for="rol">Rol:</label>
                <select id="rol" name="rol">
                    <option value="">Seleccione un rol</option>
                    <option value="administrador" <?php if ($usuario['rol'] === 'administrador') echo 'selected'; ?>>Administrador</option>
                    <option value="empleado" <?php if ($usuario['rol'] === 'empleado') echo 'selected'; ?>>Empleado</option>
                </select>
            </div>

            <div class="form-group">
                <label for="activo">Estado:</label>
                <select id="activo" name="activo">
                    <option value="">Seleccione estado</option>
                    <option value="1" <?php if ($usuario['activo'] == 1) echo 'selected'; ?>>Activo</option>
                    <option value="0" <?php if ($usuario['activo'] == 0 || $usuario['activo'] == 2) echo 'selected'; ?>>Inactivo</option>
                </select>
            </div>

            <button type="submit" class="btn-submit">Actualizar Usuario</button>
            <a href="usuarios_listar.php" class="btn-cancel">Cancelar</a>
        </form>
    </div>

    <!-- Script de validación -->
    <script>
    document.getElementById("usuarioForm").addEventListener("submit", function(e) {
        const nombre_usuario = document.getElementById("nombre_usuario").value.trim();
        const email = document.getElementById("email").value.trim();
        const password = document.getElementById("password").value.trim();
        const rol = document.getElementById("rol").value;
        const activo = document.getElementById("activo").value;

        toastr.clear();
        let errores = [];

        if (nombre_usuario === "") {
            errores.push("El nombre de usuario es obligatorio.");
        }

        if (email === "") {
            errores.push("El correo electrónico es obligatorio.");
        } else {
            const regexEmail = /^[^\s@]+@[^\s@]+\.[^\s@]+$/;
            if (!regexEmail.test(email)) {
                errores.push("El formato del correo electrónico no es válido.");
            }
        }

        if (password.length > 0) {
            const regexContrasena = /^(?=.*[A-Za-z])(?=.*\d)(?=.*[^A-Za-z\d])[A-Za-z\d\S]{8,}$/;
            if (!regexContrasena.test(password)) {
                errores.push("La nueva contraseña debe tener al menos 8 caracteres, incluyendo una letra, un número y un carácter especial.");
            }
        }

        if (rol === "") {
            errores.push("Debe seleccionar un rol.");
        }

        if (activo === "") {
            errores.push("Debe seleccionar el estado del usuario.");
        }

        if (errores.length > 0) {
            e.preventDefault();
            errores.forEach(msg => toastr.error(msg));
        }
    });
    </script>
</body>
</html>
