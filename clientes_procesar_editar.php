<?php
session_start();
// clientes_procesar_editar.php

require_once 'config.php';     // Para BASE_URL, sesión, y display_errors
require_once 'conexion.php';   // Para la variable $conexion

if ($_SERVER["REQUEST_METHOD"] == "POST" && isset($_POST['id_cliente'])) {

    $id_cliente = filter_input(INPUT_POST, 'id_cliente', FILTER_VALIDATE_INT);

    if ($id_cliente === false || $id_cliente === null) {
        $_SESSION['mensaje'] = "ID de cliente no válido para la actualización.";
        $_SESSION['mensaje_tipo'] = "danger";
        header("Location: " . BASE_URL . "/clientes_listar.php");
        exit();
    }

    $nombre    = filter_input(INPUT_POST, 'nombre', FILTER_SANITIZE_STRING);
    $apellido  = filter_input(INPUT_POST, 'apellido', FILTER_SANITIZE_STRING);
    $telefono  = filter_input(INPUT_POST, 'telefono', FILTER_SANITIZE_STRING);
    $email     = filter_input(INPUT_POST, 'email', FILTER_SANITIZE_EMAIL);
    $direccion = filter_input(INPUT_POST, 'direccion', FILTER_SANITIZE_STRING);

    $errores = [];
    if (empty($nombre)) {
        $errores[] = "El nombre es obligatorio.";
    }
    if (strlen($nombre) > 100) {
        $errores[] = "El nombre no puede exceder los 100 caracteres.";
    }
    if (!empty($email) && !filter_var($email, FILTER_VALIDATE_EMAIL)) {
        $errores[] = "El formato del email no es válido.";
    }

    if (!empty($errores)) {
        $_SESSION['errores_cliente_editar'] = $errores;
        $_SESSION['form_data_cliente_editar'] = $_POST;
        header("Location: " . BASE_URL . "/clientes_editar.php?id=" . $id_cliente);
        exit();
    }

    if (!isset($conexion) || !$conexion->ping()) {
        $_SESSION['mensaje'] = "Error crítico: No se pudo establecer o se perdió la conexión a la base de datos.";
        $_SESSION['mensaje_tipo'] = "danger";
        header("Location: " . BASE_URL . "/clientes_listar.php");
        exit();
    }

    $sql = "UPDATE clientes SET 
                nombre = ?, 
                apellido = ?, 
                telefono = ?, 
                email = ?, 
                direccion = ? 
            WHERE id_cliente = ?";

    $stmt = $conexion->prepare($sql);

    if ($stmt) {
        $stmt->bind_param("sssssi", $nombre, $apellido, $telefono, $email, $direccion, $id_cliente);

        if ($stmt->execute()) {
            if ($stmt->affected_rows > 0) {
                $_SESSION['mensaje'] = "Cliente actualizado exitosamente.";
                $_SESSION['mensaje_tipo'] = "success";

                // === REGISTRO EN BITÁCORA ===
                $tabla = 'clientes';
                $accion = 'UPDATE';
                $detalles = "Cliente actualizado: $nombre $apellido";
                $realizado_por = $_SESSION['nombre_completo'] ?? 'Sistema';

                $bitacora = $conexion->prepare("INSERT INTO bitacora (tabla_afectada, accion, detalles, cambio_realizado_por) VALUES (?, ?, ?, ?)");
                $bitacora->bind_param("ssss", $tabla, $accion, $detalles, $realizado_por);
                $bitacora->execute();
                // =============================

            } else {
                $_SESSION['mensaje'] = "No se realizaron cambios en el cliente (o el cliente no fue encontrado con ese ID).";
                $_SESSION['mensaje_tipo'] = "info";
            }
        } else {
            $_SESSION['mensaje'] = "Error al actualizar el cliente. Por favor, inténtalo de nuevo. Error: " . $stmt->error;
            $_SESSION['mensaje_tipo'] = "danger";
        }
        $stmt->close();
    } else {
        $_SESSION['mensaje'] = "Error al preparar la actualización del cliente. Error: " . $conexion->error;
        $_SESSION['mensaje_tipo'] = "danger";
    }

    if (isset($conexion)) {
        $conexion->close();
    }

    header("Location: " . BASE_URL . "/clientes_listar.php");
    exit();

} else {
    $_SESSION['mensaje'] = "Acceso no válido o datos incompletos para editar el cliente.";
    $_SESSION['mensaje_tipo'] = "danger";
    header("Location: " . BASE_URL . "/clientes_listar.php");
    exit();
}
?>
