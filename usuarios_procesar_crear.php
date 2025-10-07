<?php
session_start();
require_once 'conexion.php';
require_once 'config.php';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $nombre_usuario   = trim($_POST['nombre_usuario'] ?? '');
    $nombre_completo  = trim($_POST['nombre_completo'] ?? '');
    $email            = trim($_POST['email'] ?? '');
    $password         = $_POST['password'] ?? '';
    $rol              = $_POST['rol'] ?? '';
    $activo_input     = $_POST['activo'] ?? '';

    // Validaciones básicas
    if ($nombre_usuario === '' || $password === '' || $rol === '' || $activo_input === '' || $email === '') {
        $_SESSION['mensaje'] = "Todos los campos obligatorios deben ser completados.";
        $_SESSION['mensaje_tipo'] = "danger";
        header("Location: usuarios_listar.php");
        exit;
    }

    if (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
        $_SESSION['mensaje'] = "El formato del correo electrónico no es válido.";
        $_SESSION['mensaje_tipo'] = "danger";
        header("Location: usuarios_listar.php");
        exit;
    }

    if (strlen($password) < 6) {
        $_SESSION['mensaje'] = "La contraseña debe tener al menos 6 caracteres.";
        $_SESSION['mensaje_tipo'] = "danger";
        header("Location: usuarios_listar.php");
        exit;
    }

    // Verificar si ya existe el usuario
    $stmt = $conexion->prepare("SELECT id_usuario FROM usuarios WHERE nombre_usuario = ?");
    $stmt->bind_param("s", $nombre_usuario);
    $stmt->execute();
    $stmt->store_result();

    if ($stmt->num_rows > 0) {
        $_SESSION['mensaje'] = "El nombre de usuario ya está registrado.";
        $_SESSION['mensaje_tipo'] = "warning";
        header("Location: usuarios_listar.php");
        exit;
    }
    $stmt->close();

    // Hashear la contraseña
    $password_hash = hash('sha3-256', $password);

    // Lógica para valores reales a insertar
    if ($activo_input == '0') {
        $activo = 2;              // Marcado como "inactivo"
        $intentos_fallidos = 3;   // Bloqueado por defecto
    } else {
        $activo = 1;              // Activo
        $intentos_fallidos = 0;   // Sin bloqueos
    }

    // Insertar usuario (con email agregado)
    $stmt = $conexion->prepare("
        INSERT INTO usuarios 
        (nombre_usuario, password_hash, nombre_completo, email, rol, activo, intentos_fallidos) 
        VALUES (?, ?, ?, ?, ?, ?, ?)
    ");

    if ($stmt === false) {
        $_SESSION['mensaje'] = "Error al preparar la consulta: " . $conexion->error;
        $_SESSION['mensaje_tipo'] = "danger";
        header("Location: usuarios_listar.php");
        exit;
    }

    $stmt->bind_param("sssssii", $nombre_usuario, $password_hash, $nombre_completo, $email, $rol, $activo, $intentos_fallidos);

    if ($stmt->execute()) {
        // Registrar en bitácora
        $tabla = "usuarios";
        $accion = "INSERT";
        $detalles = "Usuario '$nombre_usuario' agregado con rol '$rol' y correo '$email'.";
        $realizado_por = $_SESSION['nombre_completo'] ?? 'Sistema';

        $stmt_bitacora = $conexion->prepare("INSERT INTO bitacora (tabla_afectada, accion, detalles, cambio_realizado_por) VALUES (?, ?, ?, ?)");
        if ($stmt_bitacora) {
            $stmt_bitacora->bind_param("ssss", $tabla, $accion, $detalles, $realizado_por);
            $stmt_bitacora->execute();
            $stmt_bitacora->close();
        }

        $_SESSION['mensaje'] = "Usuario agregado exitosamente.";
        $_SESSION['mensaje_tipo'] = "success";
        header("Location: usuarios_listar.php");
    } else {
        $_SESSION['mensaje'] = "Error al guardar el usuario.";
        $_SESSION['mensaje_tipo'] = "danger";
        header("Location: usuarios_listar.php");
    }

    $stmt->close();
    $conexion->close();
} else {
    header("Location: usuarios_listar.php");
    exit;
}
