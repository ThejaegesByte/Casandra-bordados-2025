<?php
// disenos_procesar_editar.php
session_start();
require_once 'config.php';     // PRIMERO
require_once 'conexion.php';   // SEGUNDO

// La sesión ya está iniciada por config.php

if ($_SERVER["REQUEST_METHOD"] == "POST" && isset($_POST['id_diseno'])) {

    $id_diseno_a_editar = filter_input(INPUT_POST, 'id_diseno', FILTER_VALIDATE_INT);

    if (!$id_diseno_a_editar) {
        $_SESSION['mensaje'] = "ID de diseño no válido para la actualización.";
        $_SESSION['mensaje_tipo'] = "danger";
        header("Location: " . BASE_URL . "/disenos_listar.php");
        exit();
    }

    // Verificar que $conexion esté disponible
    if (!isset($conexion) || !$conexion->ping()) {
        $_SESSION['errores_diseno_editar'] = ["Error crítico: No se pudo establecer la conexión a la base de datos."];
        $_SESSION['form_data_diseno_editar'] = $_POST; // Guardar datos para rellenar
        header("Location: " . BASE_URL . "/disenos_editar.php?id=" . $id_diseno_a_editar);
        exit();
    }

    // 1. Recoger y sanitizar/validar los datos del formulario
    $nombre_diseno = isset($_POST['nombre_diseno']) ? trim($_POST['nombre_diseno']) : '';
    $descripcion = isset($_POST['descripcion']) ? trim($_POST['descripcion']) : null;
    
    $imagen_referencia_url = isset($_POST['imagen_referencia_url']) ? trim($_POST['imagen_referencia_url']) : null;
    if ($imagen_referencia_url === '') $imagen_referencia_url = null; // Si se envía vacío, tratar como NULL

    $precio_base_diseno_str = isset($_POST['precio_base_diseno']) ? $_POST['precio_base_diseno'] : '';
    $tiempo_estimado_bordado_min_str = isset($_POST['tiempo_estimado_bordado_min']) ? $_POST['tiempo_estimado_bordado_min'] : '';

    $precio_base_diseno = null;
    if ($precio_base_diseno_str !== '') {
        $precio_base_diseno = filter_var(str_replace(',', '.', $precio_base_diseno_str), FILTER_VALIDATE_FLOAT);
    }

    $tiempo_estimado_bordado_min = null;
    if ($tiempo_estimado_bordado_min_str !== '') {
        $tiempo_estimado_bordado_min = filter_var($tiempo_estimado_bordado_min_str, FILTER_VALIDATE_INT);
    }

    // 2. Validar los datos
    $errores = [];
    if (empty($nombre_diseno)) {
        $errores[] = "El nombre del diseño es obligatorio.";
    }
    if (strlen($nombre_diseno) > 150) {
        $errores[] = "El nombre del diseño no puede exceder los 150 caracteres.";
    }
    if ($imagen_referencia_url !== null && strlen($imagen_referencia_url) > 255) {
        $errores[] = "La URL/Ruta de la imagen no puede exceder los 255 caracteres.";
    }
    if ($precio_base_diseno_str !== '' && ($precio_base_diseno === false || $precio_base_diseno < 0)) {
        $errores[] = "El precio base del diseño no es válido.";
    }
    if ($tiempo_estimado_bordado_min_str !== '' && ($tiempo_estimado_bordado_min === false || $tiempo_estimado_bordado_min < 0)) {
        $errores[] = "El tiempo estimado de bordado no es válido.";
    }

    // Verificar si el nombre del diseño ya existe PARA OTRO diseño
    if (empty($errores) && !empty($nombre_diseno)) {
        $stmt_check_nombre = $conexion->prepare("SELECT id_diseno FROM disenos_modelos WHERE nombre_diseno = ? AND id_diseno != ?");
        if ($stmt_check_nombre) {
            $stmt_check_nombre->bind_param("si", $nombre_diseno, $id_diseno_a_editar);
            $stmt_check_nombre->execute();
            $stmt_check_nombre->store_result();
            if ($stmt_check_nombre->num_rows > 0) {
                $errores[] = "Ya existe otro diseño con el nombre '" . htmlspecialchars($nombre_diseno) . "'.";
            }
            $stmt_check_nombre->close();
        }
    }

    if (!empty($errores)) {
        $_SESSION['errores_diseno_editar'] = $errores;
        $_SESSION['form_data_diseno_editar'] = $_POST;
        header("Location: " . BASE_URL . "/disenos_editar.php?id=" . $id_diseno_a_editar);
        exit();
    }

    // 3. Preparar la consulta SQL para actualizar el diseño
    $sql = "UPDATE disenos_modelos SET 
                nombre_diseno = ?, 
                descripcion = ?, 
                imagen_referencia_url = ?, 
                precio_base_diseno = ?, 
                tiempo_estimado_bordado_min = ?
            WHERE id_diseno = ?";

    $stmt = $conexion->prepare($sql);

    if ($stmt) {
        $stmt->bind_param("sssidi", 
            $nombre_diseno, 
            $descripcion, 
            $imagen_referencia_url, 
            $precio_base_diseno, 
            $tiempo_estimado_bordado_min,
            $id_diseno_a_editar
        );

        try {
            if ($stmt->execute()) {
                if ($stmt->affected_rows > 0) {
                    $_SESSION['mensaje'] = "Diseño '" . htmlspecialchars($nombre_diseno) . "' actualizado exitosamente.";
                    $_SESSION['mensaje_tipo'] = "success";

                    // --- Registro en bitácora ---
                    $tabla = "disenos_modelos";
                    $accion = "UPDATE";
                    $detalles = "Diseño actualizado: '$nombre_diseno'";
                    $realizado_por = $_SESSION['nombre_completo'] ?? 'Sistema';

                    $stmt_bitacora = $conexion->prepare("INSERT INTO bitacora (tabla_afectada, accion, detalles, cambio_realizado_por) VALUES (?, ?, ?, ?)");
                    if ($stmt_bitacora) {
                        $stmt_bitacora->bind_param("ssss", $tabla, $accion, $detalles, $realizado_por);
                        $stmt_bitacora->execute();
                        $stmt_bitacora->close();
                    }
                    // -----------------------------

                } else {
                    $_SESSION['mensaje'] = "No se realizaron cambios en el diseño (los datos eran los mismos o el diseño no fue encontrado).";
                    $_SESSION['mensaje_tipo'] = "info";
                }
                unset($_SESSION['form_data_diseno_editar']);
            } else {
                throw new Exception("Error al actualizar el diseño: " . $stmt->error);
            }
        } catch (mysqli_sql_exception $e_sql) {
            $_SESSION['errores_diseno_editar'] = ["Error de BD al actualizar: " . $e_sql->getMessage() . " (Código: " . $e_sql->getCode() . ")"];
            $_SESSION['form_data_diseno_editar'] = $_POST;
            header("Location: " . BASE_URL . "/disenos_editar.php?id=" . $id_diseno_a_editar);
            exit();
        } catch (Exception $e) {
            $_SESSION['errores_diseno_editar'] = [$e->getMessage()];
            $_SESSION['form_data_diseno_editar'] = $_POST;
            header("Location: " . BASE_URL . "/disenos_editar.php?id=" . $id_diseno_a_editar);
            exit();
        } finally {
            if (isset($stmt)) {
                $stmt->close();
            }
        }
    } else {
        $_SESSION['errores_diseno_editar'] = ["Error al preparar la actualización del diseño: " . $conexion->error];
        $_SESSION['form_data_diseno_editar'] = $_POST;
        header("Location: " . BASE_URL . "/disenos_editar.php?id=" . $id_diseno_a_editar);
        exit();
    }

    if (isset($conexion)) {
        $conexion->close();
    }

    header("Location: " . BASE_URL . "/disenos_listar.php");
    exit();

} else {
    $_SESSION['mensaje'] = "Acceso no válido o datos incompletos para editar el diseño.";
    $_SESSION['mensaje_tipo'] = "danger";
    header("Location: " . BASE_URL . "/disenos_listar.php");
    exit();
}
?>
