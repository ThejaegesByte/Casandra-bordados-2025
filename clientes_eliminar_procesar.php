<?php
session_start();

require_once 'config.php';
require_once 'conexion.php';

if (isset($_GET['id']) && is_numeric($_GET['id'])) {
    $id_cliente_a_eliminar = intval($_GET['id']);

    if (!isset($conexion) || !$conexion->ping()) {
        $_SESSION['mensaje'] = "Error crítico: No se pudo establecer la conexión a la base de datos.";
        $_SESSION['mensaje_tipo'] = "danger";
        header("Location: " . BASE_URL . "/clientes_listar.php");
        exit();
    }

    // Obtener nombre para mensaje amigable
    $nombre_cliente_display = "(ID: " . $id_cliente_a_eliminar . ")";
    $stmt_nombre = $conexion->prepare("SELECT nombre, apellido FROM clientes WHERE id_cliente = ?");
    if ($stmt_nombre) {
        $stmt_nombre->bind_param("i", $id_cliente_a_eliminar);
        $stmt_nombre->execute();
        $result_nombre = $stmt_nombre->get_result();
        if ($cliente_info = $result_nombre->fetch_assoc()) {
            $nombre_cliente_display = htmlspecialchars($cliente_info['nombre'] . " " . $cliente_info['apellido']);
        }
        $stmt_nombre->close();
    }

    mysqli_report(MYSQLI_REPORT_ERROR | MYSQLI_REPORT_STRICT);

    $sql = "DELETE FROM clientes WHERE id_cliente = ?";
    $stmt = $conexion->prepare($sql);

    if ($stmt) {
        $stmt->bind_param("i", $id_cliente_a_eliminar);
        try {
            $stmt->execute();

            if ($stmt->affected_rows > 0) {
                // === Registro en bitácora ===
                $tabla = 'clientes';
                $accion = 'DELETE';
                $detalles = "Se eliminó el cliente '$nombre_cliente_display'";
                $realizado_por = $_SESSION['nombre_completo'] ?? 'Sistema';

                $bitacora = $conexion->prepare("INSERT INTO bitacora (tabla_afectada, accion, detalles, cambio_realizado_por) VALUES (?, ?, ?, ?)");
                $bitacora->bind_param("ssss", $tabla, $accion, $detalles, $realizado_por);
                $bitacora->execute();
                // ===========================

                $_SESSION['mensaje'] = "Cliente '" . $nombre_cliente_display . "' eliminado exitosamente.";
                $_SESSION['mensaje_tipo'] = "success";
            } else {
                $_SESSION['mensaje'] = "No se encontró el cliente con ID " . $id_cliente_a_eliminar . " para eliminar, o ya había sido eliminado.";
                $_SESSION['mensaje_tipo'] = "warning";
            }
        } catch (mysqli_sql_exception $e) {
            // Código 1451: fallo de restricción FOREIGN KEY
            if ($e->getCode() == 1451) {
                $_SESSION['mensaje'] = "Error al eliminar el cliente '" . $nombre_cliente_display . "': No se puede eliminar porque tiene pedidos asociados. Primero debe eliminar o reasignar sus pedidos.";
                $_SESSION['mensaje_tipo'] = "danger";
            } else {
                $_SESSION['mensaje'] = "Error de base de datos al eliminar el cliente '" . $nombre_cliente_display . "'. (Error: " . $e->getMessage() . ")";
                $_SESSION['mensaje_tipo'] = "danger";
            }
        } finally {
            $stmt->close();
        }
    } else {
        $_SESSION['mensaje'] = "Error al preparar la eliminación del cliente. (Error: " . $conexion->error . ")";
        $_SESSION['mensaje_tipo'] = "danger";
    }

    $conexion->close();

    header("Location: " . BASE_URL . "/clientes_listar.php");
    exit();

} else {
    $_SESSION['mensaje'] = "Acceso no válido o ID de cliente no proporcionado para eliminar.";
    $_SESSION['mensaje_tipo'] = "danger";
    header("Location: " . BASE_URL . "/clientes_listar.php");
    exit();
}
