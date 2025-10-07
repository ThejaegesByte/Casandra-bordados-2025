<?php
session_start();
require_once 'conexion.php';

if (!isset($_GET['id']) || !is_numeric($_GET['id'])) {
    $_SESSION['mensaje'] = "ID de usuario no válido o no especificado.";
    $_SESSION['mensaje_tipo'] = "danger";
    header('Location: usuarios_listar.php');
    exit();
}

$id_usuario = intval($_GET['id']);

// Activar modo de errores por excepción (solo si no está activado globalmente)
mysqli_report(MYSQLI_REPORT_ERROR | MYSQLI_REPORT_STRICT);

try {
    // Obtener nombre de usuario para mensaje amigable (opcional)
    $nombre_display = "ID: $id_usuario";
    $stmt_nombre = $conexion->prepare("SELECT nombre_completo FROM usuarios WHERE id_usuario = ?");
    if ($stmt_nombre) {
        $stmt_nombre->bind_param("i", $id_usuario);
        $stmt_nombre->execute();
        $result = $stmt_nombre->get_result();
        if ($usuario = $result->fetch_assoc()) {
            $nombre_display = htmlspecialchars($usuario['nombre_completo']);
        }
        $stmt_nombre->close();
    }

    // Eliminar usuario
    $stmt = $conexion->prepare("DELETE FROM usuarios WHERE id_usuario = ?");
    $stmt->bind_param("i", $id_usuario);
    $stmt->execute();

    if ($stmt->affected_rows > 0) {
        $_SESSION['mensaje'] = "Usuario '$nombre_display' eliminado correctamente.";
        $_SESSION['mensaje_tipo'] = "success";

        // Registrar en bitácora
        $tabla = "usuarios";
        $accion = "DELETE";
        $detalles = "Usuario eliminado: '$nombre_display'";
        $realizado_por = $_SESSION['nombre_completo'] ?? 'Sistema';

        $stmt_bitacora = $conexion->prepare("INSERT INTO bitacora (tabla_afectada, accion, detalles, cambio_realizado_por) VALUES (?, ?, ?, ?)");
        if ($stmt_bitacora) {
            $stmt_bitacora->bind_param("ssss", $tabla, $accion, $detalles, $realizado_por);
            $stmt_bitacora->execute();
            $stmt_bitacora->close();
        }
    } else {
        $_SESSION['mensaje'] = "No se encontró el usuario con ID $id_usuario o ya había sido eliminado.";
        $_SESSION['mensaje_tipo'] = "warning";
    }

    $stmt->close();
} catch (mysqli_sql_exception $e) {
    // Verificar si fue por clave foránea (si aplica en tu BD)
    if ($e->getCode() == 1451) {
        $_SESSION['mensaje'] = "No se puede eliminar el usuario '$nombre_display' porque está relacionado con otros datos.";
    } else {
        $_SESSION['mensaje'] = "Error al eliminar el usuario '$nombre_display'. (" . $e->getMessage() . ")";
    }
    $_SESSION['mensaje_tipo'] = "danger";
}

$conexion->close();
header('Location: usuarios_listar.php');
exit();
?>
