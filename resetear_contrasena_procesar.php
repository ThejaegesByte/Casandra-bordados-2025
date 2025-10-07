<?php
require_once 'config.php';
require_once 'conexion.php';
session_start();

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    header("Location: recuperar_contrasena.php?mensaje=Acceso inválido&tipo=error");
    exit;
}

$nueva_contrasena     = $_POST['nueva_contrasena'] ?? '';
$confirmar_contrasena = $_POST['confirmar_contrasena'] ?? '';
$token                = $_POST['token'] ?? '';

// Validaciones básicas
if (empty($nueva_contrasena) || empty($confirmar_contrasena) || empty($token)) {
    header("Location: resetear_contrasena.php?mensaje=Faltan datos obligatorios&tipo=error&token=" . urlencode($token));
    exit;
}

if ($nueva_contrasena !== $confirmar_contrasena) {
    header("Location: resetear_contrasena.php?mensaje=Las contraseñas no coinciden&tipo=error&token=" . urlencode($token));
    exit;
}

// Validar seguridad mínima de la contraseña
$regex = '/^(?=.*[A-Za-z])(?=.*\d)(?=.*[^A-Za-z\d])[A-Za-z\d\S]{8,}$/';
if (!preg_match($regex, $nueva_contrasena)) {
    header("Location: resetear_contrasena.php?mensaje=La contraseña no cumple con los requisitos&tipo=error&token=" . urlencode($token));
    exit;
}

// Buscar usuario por token
$sql = "SELECT id_usuario, token_expiracion FROM usuarios WHERE token_reset = ? AND activo = 1 LIMIT 1";
$stmt = $conexion->prepare($sql);
$stmt->bind_param("s", $token);
$stmt->execute();
$resultado = $stmt->get_result();

if ($resultado->num_rows !== 1) {
    header("Location: recuperar_contrasena.php?mensaje=Token inválido o ya usado&tipo=error");
    exit;
}

$usuario = $resultado->fetch_assoc();

// Validar que el token no haya expirado
$ahora = new DateTime();
$expiracion = new DateTime($usuario['token_expiracion']);
if ($ahora > $expiracion) {
    $stmtLimpiar = $conexion->prepare("UPDATE usuarios SET token_reset = NULL, token_expiracion = NULL WHERE id_usuario = ?");
    $stmtLimpiar->bind_param("i", $usuario['id_usuario']);
    $stmtLimpiar->execute();

    header("Location: recuperar_contrasena.php?mensaje=El enlace ha expirado, solicita uno nuevo&tipo=error");
    exit;
}

// Hashear la contraseña usando SHA3-256
$password_hash = hash('sha3-256', $nueva_contrasena);

// Actualizar en la base de datos
$sqlUpdate = "UPDATE usuarios SET password_hash = ?, token_reset = NULL, token_expiracion = NULL, intentos_fallidos = 0 WHERE id_usuario = ?";
$stmtUpdate = $conexion->prepare($sqlUpdate);
$stmtUpdate->bind_param("si", $password_hash, $usuario['id_usuario']);

if ($stmtUpdate->execute()) {
    header("Location: login.php?mensaje=Contraseña actualizada correctamente&tipo=success");
    exit;
} else {
    header("Location: resetear_contrasena.php?mensaje=No se pudo actualizar la contraseña&tipo=error&token=" . urlencode($token));
    exit;
}
