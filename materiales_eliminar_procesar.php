<?php
session_start(); // Asegura que la sesión esté iniciada

require_once 'config.php';     // PRIMERO
require_once 'conexion.php';   // SEGUNDO

if (isset($_GET['id']) && is_numeric($_GET['id'])) {
    $id_material_a_eliminar = intval($_GET['id']);

    if (!isset($conexion) || !$conexion->ping()) {
        $_SESSION['mensaje'] = "Error crítico: No se pudo establecer la conexión a la base de datos.";
        $_SESSION['mensaje_tipo'] = "danger";
        header("Location: " . BASE_URL . "/materiales_listar.php");
        exit();
    }

    // Obtener nombre del material para mensajes y bitácora
    $nombre_material_display = "(ID: " . $id_material_a_eliminar . ")";
    $stmt_nombre = $conexion->prepare("SELECT nombre_material FROM materiales_trabajo WHERE id_material = ?");
    if ($stmt_nombre) {
        $stmt_nombre->bind_param("i", $id_material_a_eliminar);
        $stmt_nombre->execute();
        $result_nombre = $stmt_nombre->get_result();
        if ($material_info = $result_nombre->fetch_assoc()) {
            $nombre_material_display = htmlspecialchars($material_info['nombre_material']);
        }
        $stmt_nombre->close();
    }

    mysqli_report(MYSQLI_REPORT_ERROR | MYSQLI_REPORT_STRICT);

    $sql = "DELETE FROM materiales_trabajo WHERE id_material = ?";
    $stmt = $conexion->prepare($sql);

    if ($stmt) {
        $stmt->bind_param("i", $id_material_a_eliminar);
        try {
            $stmt->execute();

            if ($stmt->affected_rows > 0) {
                $_SESSION['mensaje'] = "Material '" . $nombre_material_display . "' eliminado exitosamente.";
                $_SESSION['mensaje_tipo'] = "success";

                // === REGISTRO EN BITÁCORA ===
                $tabla = 'materiales_trabajo';
                $accion = 'DELETE';
                $detalles = "Se eliminó el material '" . $nombre_material_display . "'";
                $realizado_por = $_SESSION['nombre_completo'] ?? 'Sistema';

                $bitacora = $conexion->prepare("INSERT INTO bitacora (tabla_afectada, accion, detalles, cambio_realizado_por) VALUES (?, ?, ?, ?)");
                $bitacora->bind_param("ssss", $tabla, $accion, $detalles, $realizado_por);
                $bitacora->execute();
                // =============================
            } else {
                $_SESSION['mensaje'] = "No se encontró el material con ID " . $id_material_a_eliminar . " para eliminar, o ya había sido eliminado.";
                $_SESSION['mensaje_tipo'] = "warning";
            }
        } catch (mysqli_sql_exception $e) {
            if ($e->getCode() == 1451) {
                $_SESSION['mensaje'] = "Error al eliminar el material '" . $nombre_material_display . "': No se puede eliminar porque está vinculado a uno o más pedidos. Primero debe eliminar esas asociaciones.";
                $_SESSION['mensaje_tipo'] = "danger";
            } else {
                $_SESSION['mensaje'] = "Error de base de datos al eliminar el material '" . $nombre_material_display . "'. (Error: " . $e->getMessage() . ")";
                $_SESSION['mensaje_tipo'] = "danger";
            }
        } finally {
            $stmt->close();
        }
    } else {
        $_SESSION['mensaje'] = "Error al preparar la eliminación del material. (Error: " . $conexion->error . ")";
        $_SESSION['mensaje_tipo'] = "danger";
    }

    $conexion->close();
    header("Location: " . BASE_URL . "/materiales_listar.php");
    exit();

} else {
    $_SESSION['mensaje'] = "Acceso no válido o ID de material no proporcionado para eliminar.";
    $_SESSION['mensaje_tipo'] = "danger";
    header("Location: " . BASE_URL . "/materiales_listar.php");
    exit();
}
