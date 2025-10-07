<?php
session_start();

require_once 'config.php';     // PRIMERO
require_once 'conexion.php';   // SEGUNDO

if (isset($_GET['id']) && is_numeric($_GET['id'])) {
    $id_diseno_a_eliminar = intval($_GET['id']);

    // Verificar conexión
    if (!isset($conexion) || !$conexion->ping()) {
        $_SESSION['mensaje'] = "Error crítico: No se pudo establecer la conexión a la base de datos.";
        $_SESSION['mensaje_tipo'] = "danger";
        header("Location: " . BASE_URL . "/disenos_listar.php");
        exit();
    }

    // Obtener info del diseño (nombre y ruta de imagen)
    $nombre_diseno_display = "(ID: " . $id_diseno_a_eliminar . ")";
    // $imagen_url_a_eliminar = null;

    $stmt_info = $conexion->prepare("SELECT nombre_diseno, imagen_referencia_url FROM disenos_modelos WHERE id_diseno = ?");
    if ($stmt_info) {
        $stmt_info->bind_param("i", $id_diseno_a_eliminar);
        $stmt_info->execute();
        $result_info = $stmt_info->get_result();
        if ($diseno_info = $result_info->fetch_assoc()) {
            $nombre_diseno_display = htmlspecialchars($diseno_info['nombre_diseno']);
            // $imagen_url_a_eliminar = $diseno_info['imagen_referencia_url'];
        }
        $stmt_info->close();
    }

    // Habilitar reporte de errores SQL
    mysqli_report(MYSQLI_REPORT_ERROR | MYSQLI_REPORT_STRICT);

    // Preparar eliminación
    $stmt = $conexion->prepare("DELETE FROM disenos_modelos WHERE id_diseno = ?");
    if ($stmt) {
        $stmt->bind_param("i", $id_diseno_a_eliminar);

        try {
            $stmt->execute();

            if ($stmt->affected_rows > 0) {

                // Insertar en bitácora la eliminación
                $tabla = "disenos_modelos";
                $accion = "DELETE";
                $detalles = "Se eliminó el diseño '$nombre_diseno_display'";
                $realizado_por = $_SESSION['nombre_completo'] ?? 'Sistema';

                $stmt_bitacora = $conexion->prepare("INSERT INTO bitacora (tabla_afectada, accion, detalles, cambio_realizado_por) VALUES (?, ?, ?, ?)");
                $stmt_bitacora->bind_param("ssss", $tabla, $accion, $detalles, $realizado_por);
                $stmt_bitacora->execute();
                $stmt_bitacora->close();

                $_SESSION['mensaje'] = "Diseño '" . $nombre_diseno_display . "' eliminado exitosamente.";
                $_SESSION['mensaje_tipo'] = "success";

                // Lógica opcional: eliminar archivo de imagen
                /*
                if (!empty($imagen_url_a_eliminar)) {
                    $ruta_completa = BASE_PATH . '/' . ltrim($imagen_url_a_eliminar, '/');
                    if (file_exists($ruta_completa) && is_file($ruta_completa)) {
                        if (unlink($ruta_completa)) {
                            $_SESSION['mensaje'] .= " El archivo de imagen también fue eliminado.";
                        } else {
                            $_SESSION['mensaje'] .= " No se pudo eliminar el archivo de imagen del servidor.";
                        }
                    }
                }
                */

            } else {
                $_SESSION['mensaje'] = "No se encontró el diseño con ID $id_diseno_a_eliminar o ya fue eliminado.";
                $_SESSION['mensaje_tipo'] = "warning";
            }
        } catch (mysqli_sql_exception $e) {
            $_SESSION['mensaje'] = "Error de base de datos al eliminar el diseño '" . $nombre_diseno_display . "'. (Error: " . $e->getMessage() . ")";
            $_SESSION['mensaje_tipo'] = "danger";
        } finally {
            $stmt->close();
        }
    } else {
        $_SESSION['mensaje'] = "Error al preparar la eliminación del diseño: " . $conexion->error;
        $_SESSION['mensaje_tipo'] = "danger";
    }

    $conexion->close();

    header("Location: " . BASE_URL . "/disenos_listar.php");
    exit();

} else {
    $_SESSION['mensaje'] = "Acceso no válido o ID de diseño no proporcionado para eliminar.";
    $_SESSION['mensaje_tipo'] = "danger";
    header("Location: " . BASE_URL . "/disenos_listar.php");
    exit();
}
