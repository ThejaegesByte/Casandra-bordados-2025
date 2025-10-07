<?php
session_start();
require_once 'conexion.php';

header('Content-Type: application/json');

if (!isset($_POST['id_usuario'])) {
    echo json_encode(['rol' => null]);
    exit;
}

$id_usuario = intval($_POST['id_usuario']);

$sql = "SELECT rol FROM usuarios WHERE id_usuario = ?";
$stmt = $conexion->prepare($sql);
$stmt->bind_param('i', $id_usuario);
$stmt->execute();
$stmt->bind_result($rol);

if ($stmt->fetch()) {
    echo json_encode(['rol' => $rol]);
} else {
    echo json_encode(['rol' => null]);
}
$stmt->close();
?>
