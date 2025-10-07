<?php
// materiales_procesar_editar.php
session_start();
require_once 'config.php';
require_once 'conexion.php';

if ($_SERVER["REQUEST_METHOD"] == "POST" && isset($_POST['id_material'])) {

    $id_material_a_editar = filter_input(INPUT_POST, 'id_material', FILTER_VALIDATE_INT);

    if (!$id_material_a_editar) {
        $_SESSION['mensaje'] = "ID de material no válido para la actualización.";
        $_SESSION['mensaje_tipo'] = "danger";
        header("Location: " . BASE_URL . "/materiales_listar.php");
        exit();
    }

    if (!isset($conexion) || !$conexion->ping()) {
        $_SESSION['errores_material_editar'] = ["Error crítico: No se pudo establecer la conexión a la base de datos."];
        $_SESSION['form_data_material_editar'] = $_POST;
        header("Location: " . BASE_URL . "/materiales_editar.php?id=" . $id_material_a_editar);
        exit();
    }

    // 1. Recoger y sanitizar
    $nombre_material = trim($_POST['nombre_material'] ?? '');
    $descripcion = trim($_POST['descripcion'] ?? '');
    $unidad_medida = trim($_POST['unidad_medida'] ?? 'unidad');

    $stock_actual = filter_var(str_replace(',', '.', $_POST['stock_actual'] ?? '0'), FILTER_VALIDATE_FLOAT);
    $stock_minimo = filter_var(str_replace(',', '.', $_POST['stock_minimo'] ?? '0'), FILTER_VALIDATE_FLOAT);
    $precio_unitario_compra = filter_var(str_replace(',', '.', $_POST['precio_unitario_compra'] ?? '0'), FILTER_VALIDATE_FLOAT);

    // 2. Validación
    $errores = [];
    if (empty($nombre_material)) {
        $errores[] = "El nombre del material es obligatorio.";
    }
    if (strlen($nombre_material) > 100) {
        $errores[] = "El nombre del material no puede exceder los 100 caracteres.";
    }
    if (empty($unidad_medida)) {
        $errores[] = "La unidad de medida es obligatoria.";
    }
    if (strlen($unidad_medida) > 50) {
        $errores[] = "La unidad de medida no puede exceder los 50 caracteres.";
    }
    if ($stock_actual === false || $stock_actual < 0) {
        $errores[] = "El stock actual no es válido.";
    }
    if ($stock_minimo === false || $stock_minimo < 0) {
        $errores[] = "El stock mínimo no es válido.";
    }
    if ($precio_unitario_compra === false || $precio_unitario_compra < 0) {
        $errores[] = "El precio unitario de compra no es válido.";
    }

    // Validar nombre único (para otro material)
    if (empty($errores)) {
        $stmt_check_nombre = $conexion->prepare("SELECT id_material FROM materiales_trabajo WHERE nombre_material = ? AND id_material != ?");
        $stmt_check_nombre->bind_param("si", $nombre_material, $id_material_a_editar);
        $stmt_check_nombre->execute();
        $stmt_check_nombre->store_result();
        if ($stmt_check_nombre->num_rows > 0) {
            $errores[] = "Ya existe otro material con el nombre '" . htmlspecialchars($nombre_material) . "'.";
        }
        $stmt_check_nombre->close();
    }

    if (!empty($errores)) {
        $_SESSION['errores_material_editar'] = $errores;
        $_SESSION['form_data_material_editar'] = $_POST;
        header("Location: " . BASE_URL . "/materiales_editar.php?id=" . $id_material_a_editar);
        exit();
    }

    // 3. Actualizar
    $sql = "UPDATE materiales_trabajo SET 
                nombre_material = ?, 
                descripcion = ?, 
                unidad_medida = ?, 
                stock_actual = ?, 
                stock_minimo = ?, 
                precio_unitario_compra = ? 
            WHERE id_material = ?";

    $stmt = $conexion->prepare($sql);
    $stmt->bind_param("sssdddi", 
        $nombre_material, 
        $descripcion, 
        $unidad_medida, 
        $stock_actual, 
        $stock_minimo, 
        $precio_unitario_compra,
        $id_material_a_editar
    );

    try {
        if ($stmt->execute()) {
            if ($stmt->affected_rows > 0) {
                $_SESSION['mensaje'] = "Material '" . htmlspecialchars($nombre_material) . "' actualizado exitosamente.";
                $_SESSION['mensaje_tipo'] = "success";

                // === REGISTRO EN BITÁCORA ===
                $tabla = 'materiales_trabajo';
                $accion = 'UPDATE';
                $detalles = "Se actualizó el material '$nombre_material'";
                $realizado_por = $_SESSION['nombre_completo'] ?? 'Sistema';

                $bitacora = $conexion->prepare("INSERT INTO bitacora (tabla_afectada, accion, detalles, cambio_realizado_por) VALUES (?, ?, ?, ?)");
                $bitacora->bind_param("ssss", $tabla, $accion, $detalles, $realizado_por);
                $bitacora->execute();
                // =============================
            } else {
                $_SESSION['mensaje'] = "No se realizaron cambios en el material (los datos eran los mismos o el material no fue encontrado).";
                $_SESSION['mensaje_tipo'] = "info";
            }

            unset($_SESSION['form_data_material_editar']);
        } else {
            throw new Exception("Error al actualizar el material: " . $stmt->error);
        }
    } catch (mysqli_sql_exception $e_sql) {
        $_SESSION['errores_material_editar'] = ["Error de BD al actualizar: " . $e_sql->getMessage() . " (Código: " . $e_sql->getCode() . ")"];
        $_SESSION['form_data_material_editar'] = $_POST;
        header("Location: " . BASE_URL . "/materiales_editar.php?id=" . $id_material_a_editar);
        exit();
    } catch (Exception $e) {
        $_SESSION['errores_material_editar'] = [$e->getMessage()];
        $_SESSION['form_data_material_editar'] = $_POST;
        header("Location: " . BASE_URL . "/materiales_editar.php?id=" . $id_material_a_editar);
        exit();
    } finally {
        $stmt->close();
    }

    $conexion->close();

    header("Location: " . BASE_URL . "/materiales_listar.php");
    exit();

} else {
    $_SESSION['mensaje'] = "Acceso no válido o datos incompletos para editar el material.";
    $_SESSION['mensaje_tipo'] = "danger";
    header("Location: " . BASE_URL . "/materiales_listar.php");
    exit();
}
