<?php
// pedidos_procesar_editar.php
require_once 'config.php';
require_once 'conexion.php';

// La sesión ya está iniciada por config.php

if ($_SERVER["REQUEST_METHOD"] == "POST" && isset($_POST['id_pedido'])) {
    $id_pedido_a_editar = filter_input(INPUT_POST, 'id_pedido', FILTER_VALIDATE_INT);

    if (!$id_pedido_a_editar) {
        $_SESSION['mensaje'] = "ID de pedido no válido para la actualización.";
        $_SESSION['mensaje_tipo'] = "danger";
        header("Location: " . BASE_URL . "/pedidos_listar.php");
        exit();
    }

    // Verificar que $conexion esté disponible al inicio
    if (!isset($conexion) || !$conexion->ping()) {
        $_SESSION['mensaje_error_pedido_edit'] = "Error crítico: No se pudo establecer la conexión a la base de datos.";
        $redirect_url = defined('BASE_URL') ? (BASE_URL . "/pedidos_editar.php?id=" . $id_pedido_a_editar) : "pedidos_editar.php?id=" . $id_pedido_a_editar;
        header("Location: " . $redirect_url);
        exit();
    }

    $conexion->begin_transaction();

    try {
        // Obtener el nombre completo del cliente actual (antes de actualizar)
        $sql_nombre_cliente = "SELECT CONCAT(nombre, ' ', apellido) AS nombre_completo FROM clientes 
                              WHERE id_cliente = (SELECT id_cliente FROM pedidos WHERE id_pedido = ?)";
        $stmt_nombre_cliente = $conexion->prepare($sql_nombre_cliente);
        if (!$stmt_nombre_cliente) {
            throw new Exception("Error preparando consulta para nombre del cliente: " . $conexion->error);
        }
        $stmt_nombre_cliente->bind_param("i", $id_pedido_a_editar);
        $stmt_nombre_cliente->execute();
        $result_nombre_cliente = $stmt_nombre_cliente->get_result();
        $nombre_cliente = '';
        if ($row_cliente = $result_nombre_cliente->fetch_assoc()) {
            $nombre_cliente = $row_cliente['nombre_completo'];
        }
        $stmt_nombre_cliente->close();

        // 1. Recoger y sanitizar/validar datos del pedido principal
        $id_cliente = filter_input(INPUT_POST, 'id_cliente', FILTER_VALIDATE_INT);
        
        // Fechas: permitir NULL si están vacías
        $fecha_entrega_estimada_raw = isset($_POST['fecha_entrega_estimada']) ? trim($_POST['fecha_entrega_estimada']) : '';
        $fecha_entrega_estimada = ($fecha_entrega_estimada_raw === '') ? NULL : $fecha_entrega_estimada_raw;

        $fecha_entrega_real_raw = isset($_POST['fecha_entrega_real']) ? trim($_POST['fecha_entrega_real']) : '';
        $fecha_entrega_real = ($fecha_entrega_real_raw === '') ? NULL : $fecha_entrega_real_raw;

        // Usar trim para cadenas
        $descripcion_general_pedido = isset($_POST['descripcion_general_pedido']) ? trim($_POST['descripcion_general_pedido']) : '';
        $estado_pedido = isset($_POST['estado_pedido']) ? trim($_POST['estado_pedido']) : '';
        $direccion_entrega = isset($_POST['direccion_entrega']) ? trim($_POST['direccion_entrega']) : '';
        $notas_internas = isset($_POST['notas_internas']) ? trim($_POST['notas_internas']) : '';

        // Números
        $precio_total_acordado_str = isset($_POST['precio_total_acordado']) ? $_POST['precio_total_acordado'] : '0';
        $anticipo_recibido_str = isset($_POST['anticipo_recibido']) ? $_POST['anticipo_recibido'] : '0';
        
        $precio_total_acordado = filter_var($precio_total_acordado_str, FILTER_VALIDATE_FLOAT);
        $anticipo_recibido = filter_var($anticipo_recibido_str, FILTER_VALIDATE_FLOAT);

        // Validaciones
        if (empty($id_cliente)) throw new Exception("El cliente es obligatorio.");
        $estados_validos = ['Recibido','En Proceso','Diseño Pendiente','Esperando Aprobación Cliente','Listo para Bordar','Bordando','Control de Calidad','Listo para Entrega','Entregado','Cancelado'];
        if (empty($estado_pedido) || !in_array($estado_pedido, $estados_validos)) throw new Exception("El estado del pedido no es válido.");
        if ($precio_total_acordado === false || $precio_total_acordado < 0) throw new Exception("El precio total acordado no es válido.");
        if ($anticipo_recibido === false || $anticipo_recibido < 0) throw new Exception("El anticipo recibido no es válido.");
        if ($anticipo_recibido > $precio_total_acordado) throw new Exception("El anticipo no puede ser mayor al precio total.");

        // 2. Actualizar pedido
        $sql_update_pedido = "UPDATE pedidos SET 
                                id_cliente = ?,                 
                                fecha_entrega_estimada = ?,     
                                fecha_entrega_real = ?,         
                                descripcion_general_pedido = ?, 
                                estado_pedido = ?,              
                                precio_total_acordado = ?,      
                                anticipo_recibido = ?,          
                                direccion_entrega = ?,          
                                notas_internas = ?              
                              WHERE id_pedido = ?";
        $stmt_update_pedido = $conexion->prepare($sql_update_pedido);
        if (!$stmt_update_pedido) {
            throw new Exception("Error preparando actualización del pedido: " . $conexion->error);
        }
        $stmt_update_pedido->bind_param("issssddssi",
            $id_cliente, 
            $fecha_entrega_estimada,
            $fecha_entrega_real,
            $descripcion_general_pedido, 
            $estado_pedido, 
            $precio_total_acordado, 
            $anticipo_recibido,
            $direccion_entrega,
            $notas_internas,
            $id_pedido_a_editar
        );
        if (!$stmt_update_pedido->execute()) {
            throw new mysqli_sql_exception("Error al actualizar el pedido: " . $stmt_update_pedido->error, $stmt_update_pedido->errno);
        }
        $stmt_update_pedido->close();

        // 3. Procesar ítems del pedido (actualizar, insertar, eliminar)
        $ids_items_enviados_o_actualizados = [];

        if (isset($_POST['items']) && is_array($_POST['items'])) {
            $sql_insert_item = "INSERT INTO detalle_pedidos (id_pedido, id_diseno, nombre_diseno_personalizado, descripcion_item, cantidad, precio_unitario_item) VALUES (?, ?, ?, ?, ?, ?)";
            $stmt_insert_item = $conexion->prepare($sql_insert_item);
            if (!$stmt_insert_item) throw new Exception("Error preparando inserción de ítem: " . $conexion->error);

            $sql_update_item = "UPDATE detalle_pedidos SET id_diseno = ?, nombre_diseno_personalizado = ?, descripcion_item = ?, cantidad = ?, precio_unitario_item = ? WHERE id_detalle_pedido = ? AND id_pedido = ?";
            $stmt_update_item = $conexion->prepare($sql_update_item);
            if (!$stmt_update_item) throw new Exception("Error preparando actualización de ítem: " . $conexion->error);

            foreach ($_POST['items'] as $index => $item_form) {
                $id_detalle_pedido_form = isset($item_form['id_detalle_pedido']) ? filter_var($item_form['id_detalle_pedido'], FILTER_VALIDATE_INT) : null;
                
                $id_diseno_item_raw = isset($item_form['id_diseno']) ? trim($item_form['id_diseno']) : '';
                $id_diseno_item = ($id_diseno_item_raw === '') ? NULL : filter_var($id_diseno_item_raw, FILTER_VALIDATE_INT);

                $nombre_diseno_personalizado_item = isset($item_form['nombre_diseno_personalizado']) ? trim($item_form['nombre_diseno_personalizado']) : '';
                $descripcion_item = isset($item_form['descripcion_item']) ? trim($item_form['descripcion_item']) : '';
                
                $cantidad_item_str = isset($item_form['cantidad']) ? $item_form['cantidad'] : '0';
                $precio_unitario_item_str = isset($item_form['precio_unitario_item']) ? $item_form['precio_unitario_item'] : '0';

                $cantidad_item = filter_var($cantidad_item_str, FILTER_VALIDATE_INT);
                $precio_unitario_item = filter_var($precio_unitario_item_str, FILTER_VALIDATE_FLOAT);

                if (empty($id_diseno_item) && empty($nombre_diseno_personalizado_item)) continue; // Omitir si no hay diseño
                if ($cantidad_item === false || $cantidad_item <= 0) throw new Exception("Ítem ".($index+1).": Cantidad no válida.");
                if ($precio_unitario_item === false || $precio_unitario_item < 0) throw new Exception("Ítem ".($index+1).": Precio unitario no válido.");

                if ($id_detalle_pedido_form) { // Ítem existente, actualizar
                    $stmt_update_item->bind_param("issidii", 
                        $id_diseno_item, 
                        $nombre_diseno_personalizado_item, 
                        $descripcion_item, 
                        $cantidad_item, 
                        $precio_unitario_item, 
                        $id_detalle_pedido_form,
                        $id_pedido_a_editar
                    );
                    if (!$stmt_update_item->execute()) {
                        throw new mysqli_sql_exception("Error actualizando ítem ID $id_detalle_pedido_form: " . $stmt_update_item->error, $stmt_update_item->errno);
                    }
                    $ids_items_enviados_o_actualizados[] = $id_detalle_pedido_form;
                } else { // Ítem nuevo, insertar
                    $stmt_insert_item->bind_param("iissid", 
                        $id_pedido_a_editar, 
                        $id_diseno_item, 
                        $nombre_diseno_personalizado_item, 
                        $descripcion_item, 
                        $cantidad_item, 
                        $precio_unitario_item
                    );
                    if (!$stmt_insert_item->execute()) {
                        throw new mysqli_sql_exception("Error insertando nuevo ítem: " . $stmt_insert_item->error, $stmt_insert_item->errno);
                    }
                    $ids_items_enviados_o_actualizados[] = $stmt_insert_item->insert_id;
                }
            }
            if (isset($stmt_insert_item)) $stmt_insert_item->close();
            if (isset($stmt_update_item)) $stmt_update_item->close();
        }

        // Eliminar ítems que estaban en la BD pero no se enviaron en el formulario
        $sql_items_actuales_db = "SELECT id_detalle_pedido FROM detalle_pedidos WHERE id_pedido = ?";
        $stmt_items_actuales_db = $conexion->prepare($sql_items_actuales_db);
        $stmt_items_actuales_db->bind_param("i", $id_pedido_a_editar);
        $stmt_items_actuales_db->execute();
        $result_items_actuales_db = $stmt_items_actuales_db->get_result();
        $ids_items_en_db = [];
        while ($row_db_item = $result_items_actuales_db->fetch_assoc()) {
            $ids_items_en_db[] = $row_db_item['id_detalle_pedido'];
        }
        $stmt_items_actuales_db->close();

        $items_a_eliminar_de_db = array_diff($ids_items_en_db, $ids_items_enviados_o_actualizados);
        if (!empty($items_a_eliminar_de_db)) {
            $sql_delete_item_db = "DELETE FROM detalle_pedidos WHERE id_detalle_pedido = ? AND id_pedido = ?";
            $stmt_delete_item_db = $conexion->prepare($sql_delete_item_db);
            if (!$stmt_delete_item_db) throw new Exception("Error preparando eliminación de ítem de DB: " . $conexion->error);
            
            foreach ($items_a_eliminar_de_db as $id_item_a_eliminar_db) {
                $stmt_delete_item_db->bind_param("ii", $id_item_a_eliminar_db, $id_pedido_a_editar);
                if (!$stmt_delete_item_db->execute()) {
                    throw new mysqli_sql_exception("Error eliminando ítem ID $id_item_a_eliminar_db de DB: " . $stmt_delete_item_db->error, $stmt_delete_item_db->errno);
                }
            }
            $stmt_delete_item_db->close();
        }
        // Fin de la lógica de ítems

        // 4. Agregar registro en la bitácora de pedidos (audit trail)
        $usuario_id = $_SESSION['usuario_id'] ?? null; // Ajusta según cómo guardes el id del usuario en sesión
        if ($usuario_id !== null) {
            $accion = "Se ha actualizado el pedido de \"$nombre_cliente\"";
            $sql_bitacora = "INSERT INTO bitacora_pedidos (id_pedido, id_usuario, accion, fecha_hora) VALUES (?, ?, ?, NOW())";
            $stmt_bitacora = $conexion->prepare($sql_bitacora);
            if ($stmt_bitacora) {
                $stmt_bitacora->bind_param("iis", $id_pedido_a_editar, $usuario_id, $accion);
                $stmt_bitacora->execute();
                $stmt_bitacora->close();
            }
            // No detenemos el proceso si falla la bitácora
        }

        $conexion->commit();
        $_SESSION['mensaje'] = "Pedido #$id_pedido_a_editar actualizado exitosamente.";
        $_SESSION['mensaje_tipo'] = "success";
        unset($_SESSION['form_data_pedido_edit']);
        header("Location: " . BASE_URL . "/pedidos_ver.php?id=" . $id_pedido_a_editar);
        exit();

    } catch (mysqli_sql_exception $e_sql) {
        if ($conexion->transaction_active) $conexion->rollback();
        $_SESSION['mensaje_error_pedido_edit'] = "Error de base de datos al actualizar el pedido: " . $e_sql->getMessage() . " (Código: " . $e_sql->getCode() . ")";
        $_SESSION['form_data_pedido_edit'] = $_POST; 
        header("Location: " . BASE_URL . "/pedidos_editar.php?id=" . $id_pedido_a_editar);
        exit();
    } catch (Exception $e) {
        if ($conexion->transaction_active) $conexion->rollback();
        $_SESSION['mensaje_error_pedido_edit'] = "Error al actualizar el pedido: " . $e->getMessage();
        $_SESSION['form_data_pedido_edit'] = $_POST; 
        header("Location: " . BASE_URL . "/pedidos_editar.php?id=" . $id_pedido_a_editar);
        exit();
    } finally {
        if (isset($conexion) && $conexion->ping()) {
            $conexion->close();
        }
    }

} else {
    $_SESSION['mensaje'] = "Acceso no válido o ID de pedido no proporcionado para editar.";
    $_SESSION['mensaje_tipo'] = "danger";
    $redirect_url = defined('BASE_URL') ? (BASE_URL . "/pedidos_listar.php") : "pedidos_listar.php";
    header("Location: " . $redirect_url);
    exit();
}
?>
