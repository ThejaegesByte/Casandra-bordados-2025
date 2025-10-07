<?php
session_start();
require_once 'conexion.php';

header('Content-Type: application/json');

if (!isset($_POST['pass_sesion'], $_POST['pass_eliminar'], $_POST['id_usuario_eliminar'])) {
    echo json_encode(['success' => false, 'message' => 'Datos incompletos.']);
    exit;
}

$id_sesion_usuario = $_SESSION['id_usuario']; // ID del admin en sesión
$pass_sesion = $_POST['pass_sesion'];
$pass_eliminar = $_POST['pass_eliminar'];
$id_eliminar = intval($_POST['id_usuario_eliminar']);

// Función para verificar contraseña usando hash sha3-256
function verificarContrasenaSHA3($conexion, $id_usuario, $passPlano) {
    $sql = "SELECT password_hash FROM usuarios WHERE id_usuario = ?";
    $stmt = $conexion->prepare($sql);
    $stmt->bind_param('i', $id_usuario);
    $stmt->execute();
    $stmt->bind_result($hashBD);
    if ($stmt->fetch()) {
        $stmt->close();
        $hashIngresado = hash('sha3-256', $passPlano);
        return hash_equals($hashBD, $hashIngresado); // Comparación segura
    }
    $stmt->close();
    return false;
}

// Validar contraseñas
if (!verificarContrasenaSHA3($conexion, $id_sesion_usuario, $pass_sesion)) {
    echo json_encode(['success' => false, 'message' => 'Contraseña del administrador en sesión incorrecta.']);
    exit;
}

if (!verificarContrasenaSHA3($conexion, $id_eliminar, $pass_eliminar)) {
    echo json_encode(['success' => false, 'message' => 'Contraseña del administrador a eliminar incorrecta.']);
    exit;
}

echo json_encode(['success' => true]);
?>
