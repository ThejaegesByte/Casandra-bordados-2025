<?php
session_start();
require_once 'conexion.php';
require_once 'config.php';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    // Sanitizar y validar
    $id_usuario = isset($_POST['id_usuario']) ? intval($_POST['id_usuario']) : 0;
    $nombre_usuario = trim($_POST['nombre_usuario'] ?? '');
    $nombre_completo = trim($_POST['nombre_completo'] ?? '');
    $email = trim($_POST['email'] ?? '');
    $password = trim($_POST['password'] ?? '');
    $rol = $_POST['rol'] ?? '';
    $activo_input = $_POST['activo'] ?? '';

    if ($id_usuario <= 0 || empty($nombre_usuario) || empty($rol) || $activo_input === '' || empty($email)) {
        die("Error: Datos incompletos o inválidos.");
    }

    if (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
        die("Error: Formato de correo electrónico inválido.");
    }

    // Ajustar valores reales según estado activo/inactivo
    if ($activo_input == '0') {
        $activo = 2;
        $intentos_fallidos = 3;
    } else {
        $activo = 1;
        $intentos_fallidos = 0;
    }

    // Validar contraseña solo si se proporciona
    $actualizarPassword = false;
    if (!empty($password)) {
        $regex = '/^(?=.*[A-Za-z])(?=.*\d)(?=.*[^A-Za-z\d])[A-Za-z\d\S]{8,}$/';
        if (!preg_match($regex, $password)) {
            die("Error: La contraseña no cumple con los requisitos de seguridad.");
        }
        $password_hash = hash('sha3-256', $password);
        $actualizarPassword = true;
    }

    // Preparar la consulta SQL con o sin contraseña
    if ($actualizarPassword) {
        $sql = "UPDATE usuarios SET nombre_usuario = ?, nombre_completo = ?, email = ?, password_hash = ?, rol = ?, activo = ?, intentos_fallidos = ? WHERE id_usuario = ?";
    } else {
        $sql = "UPDATE usuarios SET nombre_usuario = ?, nombre_completo = ?, email = ?, rol = ?, activo = ?, intentos_fallidos = ? WHERE id_usuario = ?";
    }

    $stmt = $conexion->prepare($sql);

    if (!$stmt) {
        die("Error al preparar la consulta: " . $conexion->error);
    }

    if ($actualizarPassword) {
        $stmt->bind_param("ssssssii", $nombre_usuario, $nombre_completo, $email, $password_hash, $rol, $activo, $intentos_fallidos, $id_usuario);
    } else {
        $stmt->bind_param("ssssiii", $nombre_usuario, $nombre_completo, $email, $rol, $activo, $intentos_fallidos, $id_usuario);
    }

    if ($stmt->execute()) {
        // Registrar en bitácora
        $tabla = "usuarios";
        $accion = "UPDATE";
        $detalles = "Usuario actualizado. Campos: nombre_usuario='$nombre_usuario', nombre_completo='$nombre_completo', email='$email', rol='$rol', activo='$activo', intentos_fallidos='$intentos_fallidos'" . ($actualizarPassword ? ", contraseña actualizada." : ".");
        $realizado_por = $_SESSION['nombre_completo'] ?? 'Sistema';

        $stmt_bitacora = $conexion->prepare("INSERT INTO bitacora (tabla_afectada, accion, detalles, cambio_realizado_por) VALUES (?, ?, ?, ?)");
        if ($stmt_bitacora) {
            $stmt_bitacora->bind_param("ssss", $tabla, $accion, $detalles, $realizado_por);
            $stmt_bitacora->execute();
            $stmt_bitacora->close();
        }

        header("Location: usuarios_listar.php?mensaje=actualizado");
        exit;
    } else {
        echo "Error al actualizar el usuario: " . $stmt->error;
    }

    $stmt->close();
    $conexion->close();
} else {
    echo "Acceso no autorizado.";
}
?>
