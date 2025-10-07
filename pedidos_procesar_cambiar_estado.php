<?php
// pedidos_procesar_cambiar_estado.php
require_once 'config.php';     // PRIMERO: Para BASE_URL, sesión, display_errors
require_once 'conexion.php';   // SEGUNDO: Para la variable $conexion

// La sesión ya está iniciada por config.php

if ($_SERVER["REQUEST_METHOD"] == "POST" && isset($_POST['id_pedido'], $_POST['nuevo_estado'])) {
    $id_pedido_estado = filter_input(INPUT_POST, 'id_pedido', FILTER_VALIDATE_INT);
    $nuevo_estado = filter_input(INPUT_POST, 'nuevo_estado', FILTER_SANITIZE_STRING);
    $fecha_entrega_real_cambio = !empty($_POST['fecha_entrega_real_cambio']) ? $_POST['fecha_entrega_real_cambio'] : NULL;

    $estados_validos = ['Recibido','En Proceso','Diseño Pendiente','Esperando Aprobación Cliente','Listo para Bordar','Bordando','Control de Calidad','Listo para Entrega','Entregado','Cancelado'];
    
    if (!$id_pedido_estado) {
        $_SESSION['mensaje_estado'] = "ID de pedido no válido."; // Mensaje para el formulario de cambio de estado
        $_SESSION['mensaje_tipo_estado'] = "danger";
        // Si el ID original era malo, no podemos redirigir a pedidos_cambiar_estado.php?id=MAL_ID
        header("Location: " . BASE_URL . "/pedidos_listar.php"); 
        exit();
    }
    if (!in_array($nuevo_estado, $estados_validos)) {
        $_SESSION['mensaje_estado'] = "Estado seleccionado no válido.";
        $_SESSION['mensaje_tipo_estado'] = "danger";
        header("Location: " . BASE_URL . "/pedidos_cambiar_estado.php?id=" . $id_pedido_estado);
        exit();
    }

    if (!isset($conexion) || !$conexion->ping()) {
        $_SESSION['mensaje_estado'] = "Error crítico: No se pudo establecer la conexión a la base de datos.";
        $_SESSION['mensaje_tipo_estado'] = "danger";
        header("Location: " . BASE_URL . "/pedidos_cambiar_estado.php?id=" . $id_pedido_estado);
        exit();
    }

    $conexion->begin_transaction();
    try {
        if ($nuevo_estado == 'Entregado') {
            if (empty($fecha_entrega_real_cambio)) { 
                $fecha_entrega_real_cambio = date('Y-m-d'); 
            }
            $sql_update_estado = "UPDATE pedidos SET estado_pedido = ?, fecha_entrega_real = ? WHERE id_pedido = ?";
            $stmt = $conexion->prepare($sql_update_estado);
            if (!$stmt) throw new Exception("Error preparando actualización (entregado): " . $conexion->error);
            $stmt->bind_param("ssi", $nuevo_estado, $fecha_entrega_real_cambio, $id_pedido_estado);
        } else {
            // Si el nuevo estado NO es 'Entregado', podríamos limpiar fecha_entrega_real
            // $sql_update_estado = "UPDATE pedidos SET estado_pedido = ?, fecha_entrega_real = NULL WHERE id_pedido = ?";
            // $stmt = $conexion->prepare($sql_update_estado);
            // if (!$stmt) throw new Exception("Error preparando actualización (general): " . $conexion->error);
            // $stmt->bind_param("si", $nuevo_estado, $id_pedido_estado);
            // Por ahora, solo actualizamos el estado:
            $sql_update_estado = "UPDATE pedidos SET estado_pedido = ? WHERE id_pedido = ?";
            $stmt = $conexion->prepare($sql_update_estado);
            if (!$stmt) throw new Exception("Error preparando actualización (general): " . $conexion->error);
            $stmt->bind_param("si", $nuevo_estado, $id_pedido_estado);
        }
        
        if (!$stmt->execute()) {
            throw new mysqli_sql_exception("Error al actualizar el estado: " . $stmt->error, $stmt->errno);
        }
        $stmt->close();

        $conexion->commit();
        $_SESSION['mensaje'] = "Estado del pedido #$id_pedido_estado actualizado a '$nuevo_estado' exitosamente.";
        $_SESSION['mensaje_tipo'] = "success"; // Mensaje general para la página de destino
        header("Location: " . BASE_URL . "/pedidos_ver.php?id=" . $id_pedido_estado);
        exit();

    } catch (mysqli_sql_exception $e_sql) {
        if($conexion->transaction_active) $conexion->rollback();
        $_SESSION['mensaje_estado'] = "Error de BD al cambiar estado: " . $e_sql->getMessage();
        $_SESSION['mensaje_tipo_estado'] = "danger";
        header("Location: " . BASE_URL . "/pedidos_cambiar_estado.php?id=" . $id_pedido_estado);
        exit();
    } catch (Exception $e) {
        if($conexion->transaction_active) $conexion->rollback();
        $_SESSION['mensaje_estado'] = "Error al cambiar el estado: " . $e->getMessage();
        $_SESSION['mensaje_tipo_estado'] = "danger";
        header("Location: " . BASE_URL . "/pedidos_cambiar_estado.php?id=" . $id_pedido_estado);
        exit();
    } finally {
         if(isset($conexion) && $conexion->ping()) {
            $conexion->close();
        }
    }

} else {
    $_SESSION['mensaje'] = "Acceso no válido o datos incompletos para cambiar estado."; // Mensaje general
    $_SESSION['mensaje_tipo'] = "danger";
    // Intentar redirigir al listado o a la página de cambio si se pasó un ID de alguna forma
    $redirect_url = BASE_URL . "/pedidos_listar.php";
    $id_from_request = $_POST['id_pedido'] ?? $_GET['id'] ?? null;
    if ($id_from_request && filter_var($id_from_request, FILTER_VALIDATE_INT)) {
        $redirect_url = BASE_URL . "/pedidos_cambiar_estado.php?id=" . $id_from_request;
    }
    header("Location: " . $redirect_url);
    exit();
}
?>