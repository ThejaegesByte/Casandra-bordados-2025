<?php
session_start();
require_once 'config.php';
require_once 'conexion.php';

if ($_SERVER["REQUEST_METHOD"] == "POST") {
    if (!isset($conexion) || !$conexion->ping()) {
        $_SESSION['mensaje_error_pedido'] = "Error crítico: No se pudo establecer la conexión a la base de datos.";
        $redirect_url = defined('BASE_URL') ? (BASE_URL . "/pedidos_crear.php") : "pedidos_crear.php";
        header("Location: " . $redirect_url);
        exit();
    }

    $conexion->begin_transaction();

    try {
        $id_cliente = filter_input(INPUT_POST, 'id_cliente', FILTER_VALIDATE_INT);
        $fecha_entrega_estimada = !empty($_POST['fecha_entrega_estimada']) ? trim($_POST['fecha_entrega_estimada']) : NULL;
        $descripcion_general_pedido = filter_input(INPUT_POST, 'descripcion_general_pedido', FILTER_SANITIZE_STRING);
        $estado_pedido = filter_input(INPUT_POST, 'estado_pedido', FILTER_SANITIZE_STRING);
        $precio_total_acordado_str = filter_input(INPUT_POST, 'precio_total_acordado', FILTER_SANITIZE_STRING);
        $anticipo_recibido_str = filter_input(INPUT_POST, 'anticipo_recibido', FILTER_SANITIZE_STRING);
        $direccion_entrega = filter_input(INPUT_POST, 'direccion_entrega', FILTER_SANITIZE_STRING);
        $notas_internas = filter_input(INPUT_POST, 'notas_internas', FILTER_SANITIZE_STRING);

        $precio_total_acordado = filter_var($precio_total_acordado_str, FILTER_VALIDATE_FLOAT);
        $anticipo_recibido = filter_var($anticipo_recibido_str, FILTER_VALIDATE_FLOAT);

        if (empty($id_cliente)) throw new Exception("El cliente es obligatorio.");
        if (empty($estado_pedido)) throw new Exception("El estado del pedido es obligatorio.");
        if ($precio_total_acordado === false || $precio_total_acordado < 0) throw new Exception("El precio total acordado no es válido.");
        if ($anticipo_recibido === false || $anticipo_recibido < 0) throw new Exception("El anticipo recibido no es válido.");
        if ($anticipo_recibido > $precio_total_acordado) throw new Exception("El anticipo no puede ser mayor que el precio total.");
        if ($fecha_entrega_estimada === "") $fecha_entrega_estimada = NULL;

        $sql_pedido = "INSERT INTO pedidos (id_cliente, fecha_entrega_estimada, descripcion_general_pedido, estado_pedido, precio_total_acordado, anticipo_recibido, direccion_entrega, notas_internas) 
                       VALUES (?, ?, ?, ?, ?, ?, ?, ?)";
        $stmt_pedido = $conexion->prepare($sql_pedido);
        if (!$stmt_pedido) throw new Exception("Error al preparar el pedido: " . $conexion->error);

        $stmt_pedido->bind_param("isssddss", 
            $id_cliente, 
            $fecha_entrega_estimada, 
            $descripcion_general_pedido, 
            $estado_pedido, 
            $precio_total_acordado, 
            $anticipo_recibido,
            $direccion_entrega,
            $notas_internas
        );

        if (!$stmt_pedido->execute()) {
            throw new mysqli_sql_exception("Error al guardar el pedido: " . $stmt_pedido->error, $stmt_pedido->errno);
        }
        $id_pedido_insertado = $stmt_pedido->insert_id;
        $stmt_pedido->close();

        // Ítems del pedido
        if (isset($_POST['items']) && is_array($_POST['items']) && count($_POST['items']) > 0) {
            $sql_detalle = "INSERT INTO detalle_pedidos (id_pedido, id_diseno, nombre_diseno_personalizado, descripcion_item, cantidad, precio_unitario_item) 
                            VALUES (?, ?, ?, ?, ?, ?)";
            $stmt_detalle = $conexion->prepare($sql_detalle);
            if (!$stmt_detalle) throw new Exception("Error al preparar detalle: " . $conexion->error);

            foreach ($_POST['items'] as $index => $item_data) {
                $id_diseno_item = !empty($item_data['id_diseno']) ? filter_var($item_data['id_diseno'], FILTER_VALIDATE_INT) : NULL;
                $nombre_diseno_personalizado_item = !empty($item_data['nombre_diseno_personalizado']) ? filter_var($item_data['nombre_diseno_personalizado'], FILTER_SANITIZE_STRING) : NULL;
                $descripcion_item = filter_var($item_data['descripcion_item'] ?? '', FILTER_SANITIZE_STRING);
                $cantidad_item = filter_var($item_data['cantidad'] ?? '0', FILTER_VALIDATE_INT);
                $precio_unitario_item = filter_var($item_data['precio_unitario_item'] ?? '0', FILTER_VALIDATE_FLOAT);

                if (empty($id_diseno_item) && empty($nombre_diseno_personalizado_item)) continue;
                if ($cantidad_item === false || $cantidad_item <= 0) throw new Exception("Ítem ".($index+1).": Cantidad no válida.");
                if ($precio_unitario_item === false || $precio_unitario_item < 0) throw new Exception("Ítem ".($index+1).": Precio no válido.");

                $stmt_detalle->bind_param("iissid", 
                    $id_pedido_insertado, 
                    $id_diseno_item, 
                    $nombre_diseno_personalizado_item, 
                    $descripcion_item, 
                    $cantidad_item, 
                    $precio_unitario_item
                );

                if (!$stmt_detalle->execute()) {
                    throw new mysqli_sql_exception("Error en ítem " . ($index+1) . ": " . $stmt_detalle->error, $stmt_detalle->errno);
                }
            }
            $stmt_detalle->close();
        } else {
            throw new Exception("El pedido debe tener al menos un ítem.");
        }

        // Obtener nombre del cliente
        $nombre_cliente = "ID $id_cliente";
        $stmt_cliente = $conexion->prepare("SELECT nombre, apellido FROM clientes WHERE id_cliente = ?");
        if ($stmt_cliente) {
            $stmt_cliente->bind_param("i", $id_cliente);
            $stmt_cliente->execute();
            $res_cliente = $stmt_cliente->get_result();
            if ($row_cliente = $res_cliente->fetch_assoc()) {
                $nombre_cliente = $row_cliente['nombre'] . ' ' . $row_cliente['apellido'];
            }
            $stmt_cliente->close();
        }

        // Bitácora
        $tabla = "pedidos";
        $accion = "INSERT";
        $detalles = "Se creó el pedido para el cliente '$nombre_cliente'.";
        $realizado_por = $_SESSION['nombre_completo'] ?? 'Sistema';

        $stmt_bitacora = $conexion->prepare("INSERT INTO bitacora (tabla_afectada, accion, detalles, cambio_realizado_por) VALUES (?, ?, ?, ?)");
        $stmt_bitacora->bind_param("ssss", $tabla, $accion, $detalles, $realizado_por);
        $stmt_bitacora->execute();
        $stmt_bitacora->close();

        $conexion->commit();
        $_SESSION['mensaje'] = "Pedido registrado exitosamente con ID: " . $id_pedido_insertado;
        $_SESSION['mensaje_tipo'] = "success";
        unset($_SESSION['form_data_pedido_crear']);
        header("Location: " . BASE_URL . "/pedidos_ver.php?id=" . $id_pedido_insertado);
        exit();

    } catch (mysqli_sql_exception $e_sql) {
        $conexion->rollback();
        $_SESSION['mensaje_error_pedido'] = "Error de base de datos: " . $e_sql->getMessage();
        $_SESSION['form_data_pedido_crear'] = $_POST;
        header("Location: " . BASE_URL . "/pedidos_crear.php");
        exit();
    } catch (Exception $e) {
        if ($conexion->transaction_active ?? false) {
            $conexion->rollback();
        }
        $_SESSION['mensaje_error_pedido'] = "Error: " . $e->getMessage();
        $_SESSION['form_data_pedido_crear'] = $_POST;
        header("Location: " . BASE_URL . "/pedidos_crear.php");
        exit();
    } finally {
        if (isset($conexion) && $conexion->ping()) {
            $conexion->close();
        }
    }

} else {
    $_SESSION['mensaje'] = "Acceso no válido para crear pedido.";
    $_SESSION['mensaje_tipo'] = "danger";
    header("Location: " . BASE_URL . "/pedidos_listar.php");
    exit();
}
?>
