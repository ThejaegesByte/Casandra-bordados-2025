<?php
session_start();
// clientes_procesar_crear.php

require_once 'config.php';     // Contiene BASE_URL, session_start(), etc.
require_once 'conexion.php';   // Conexión a la BD

if ($_SERVER["REQUEST_METHOD"] == "POST") {

    // 1. Recoger y sanitizar los datos del formulario
    $nombre    = filter_input(INPUT_POST, 'nombre', FILTER_SANITIZE_STRING);
    $apellido  = filter_input(INPUT_POST, 'apellido', FILTER_SANITIZE_STRING);
    $telefono  = filter_input(INPUT_POST, 'telefono', FILTER_SANITIZE_STRING);
    $email     = filter_input(INPUT_POST, 'email', FILTER_SANITIZE_EMAIL);
    $direccion = filter_input(INPUT_POST, 'direccion', FILTER_SANITIZE_STRING);

    // 2. Validaciones básicas
    $errores = [];

    if (empty($nombre)) {
        $errores[] = "El nombre es obligatorio.";
    } elseif (strlen($nombre) > 100) {
        $errores[] = "El nombre no puede exceder los 100 caracteres.";
    }

    if (!empty($email) && !filter_var($email, FILTER_VALIDATE_EMAIL)) {
        $errores[] = "El formato del email no es válido.";
    }

    // Validación de email único
    if (!empty($email)) {
        $stmt_check_email = $conexion->prepare("SELECT id_cliente FROM clientes WHERE email = ?");
        if ($stmt_check_email) {
            $stmt_check_email->bind_param("s", $email);
            $stmt_check_email->execute();
            $stmt_check_email->store_result();
            if ($stmt_check_email->num_rows > 0) {
                $errores[] = "El email proporcionado ya está registrado.";
            }
            $stmt_check_email->close();
        }
    }

    // 3. Si hay errores, redirigir al formulario con mensajes
    if (!empty($errores)) {
        $_SESSION['errores_cliente_crear'] = $errores;
        $_SESSION['form_data_cliente_crear'] = $_POST;
        $_SESSION['mensaje'] = "Por favor corrige los errores en el formulario.";
        $_SESSION['mensaje_tipo'] = "warning";
        header("Location: " . BASE_URL . "/clientes_crear.php");
        exit();
    }

    // 4. Verificar conexión activa
    if (!isset($conexion) || !$conexion->ping()) {
        $_SESSION['mensaje'] = "Error crítico: No se pudo establecer o se perdió la conexión a la base de datos.";
        $_SESSION['mensaje_tipo'] = "danger";
        header("Location: " . BASE_URL . "/clientes_crear.php");
        exit();
    }

    // 5. Insertar nuevo cliente
    mysqli_report(MYSQLI_REPORT_ERROR | MYSQLI_REPORT_STRICT);

    try {
        $sql = "INSERT INTO clientes (nombre, apellido, telefono, email, direccion, fecha_registro) 
                VALUES (?, ?, ?, ?, ?, NOW())";

        $stmt = $conexion->prepare($sql);
        $stmt->bind_param("sssss", $nombre, $apellido, $telefono, $email, $direccion);
        $stmt->execute();

        $nuevo_id_cliente = $stmt->insert_id;

        $_SESSION['mensaje'] = "Cliente '" . htmlspecialchars($nombre) . "' registrado exitosamente (ID: $nuevo_id_cliente).";
        $_SESSION['mensaje_tipo'] = "success";
        unset($_SESSION['form_data_cliente_crear']);

        // === REGISTRO EN BITÁCORA ===
        $tabla = 'clientes';
        $accion = 'INSERT';
        $detalles = "Se registró al cliente '$nombre $apellido' con ID: $nuevo_id_cliente";
        $realizado_por = $_SESSION['nombre_completo'] ?? 'Sistema';

        $bitacora = $conexion->prepare("INSERT INTO bitacora (tabla_afectada, accion, detalles, cambio_realizado_por) VALUES (?, ?, ?, ?)");
        $bitacora->bind_param("ssss", $tabla, $accion, $detalles, $realizado_por);
        $bitacora->execute();
        // ============================

        $stmt->close();
        $conexion->close();

        header("Location: " . BASE_URL . "/clientes_listar.php");
        exit();

    } catch (mysqli_sql_exception $e) {
        $_SESSION['mensaje'] = "Error al registrar el cliente. Por favor intenta nuevamente. (Error: " . $e->getMessage() . ")";
        $_SESSION['mensaje_tipo'] = "danger";
        $_SESSION['form_data_cliente_crear'] = $_POST;
        header("Location: " . BASE_URL . "/clientes_crear.php");
        exit();
    }

} else {
    // Si no es una solicitud POST
    $_SESSION['mensaje'] = "Acceso no válido para crear cliente.";
    $_SESSION['mensaje_tipo'] = "danger";
    header("Location: " . BASE_URL . "/clientes_listar.php");
    exit();
}
?>
