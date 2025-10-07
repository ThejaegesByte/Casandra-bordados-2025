<?php
// materiales_procesar_crear.php
session_start();
require_once 'config.php';     // PRIMERO: Para BASE_URL, sesión, display_errors
require_once 'conexion.php';   // SEGUNDO: Para la variable $conexion

// La sesión ya está iniciada por config.php

if ($_SERVER["REQUEST_METHOD"] == "POST") {

    // Verificar que $conexion esté disponible al inicio
    if (!isset($conexion) || !$conexion->ping()) {
        $_SESSION['errores_material_crear'] = ["Error crítico: No se pudo establecer la conexión a la base de datos."];
        $_SESSION['form_data_material_crear'] = $_POST;
        header("Location: " . (defined('BASE_URL') ? BASE_URL : '.') . "/materiales_crear.php");
        exit();
    }

    // 1. Recoger y sanitizar/validar los datos del formulario
    $nombre_material = isset($_POST['nombre_material']) ? trim($_POST['nombre_material']) : '';
    $descripcion = isset($_POST['descripcion']) ? trim($_POST['descripcion']) : null;
    $unidad_medida = isset($_POST['unidad_medida']) ? trim($_POST['unidad_medida']) : 'unidad';
    
    $stock_actual_str = $_POST['stock_actual'] ?? '0';
    $stock_minimo_str = $_POST['stock_minimo'] ?? '0';
    $precio_unitario_compra_str = $_POST['precio_unitario_compra'] ?? '0';

    // Convertir strings numéricos con coma a punto (MySQL usa punto decimal)
    $stock_actual = filter_var(str_replace(',', '.', $stock_actual_str), FILTER_VALIDATE_FLOAT);
    $stock_minimo = filter_var(str_replace(',', '.', $stock_minimo_str), FILTER_VALIDATE_FLOAT);
    $precio_unitario_compra = filter_var(str_replace(',', '.', $precio_unitario_compra_str), FILTER_VALIDATE_FLOAT);

    // 2. Validar los datos
    $errores = [];
    if (empty($nombre_material)) {
        $errores[] = "El nombre del material es obligatorio.";
    } elseif (strlen($nombre_material) > 100) {
        $errores[] = "El nombre del material no puede exceder los 100 caracteres.";
    }

    if (empty($unidad_medida)) {
        $errores[] = "La unidad de medida es obligatoria.";
    } elseif (strlen($unidad_medida) > 50) {
        $errores[] = "La unidad de medida no puede exceder los 50 caracteres.";
    }

    if ($stock_actual === false || $stock_actual < 0) {
        $errores[] = "El stock actual no es válido (debe ser un número mayor o igual a 0).";
    }

    if ($stock_minimo === false || $stock_minimo < 0) {
        $errores[] = "El stock mínimo no es válido (debe ser un número mayor o igual a 0).";
    }

    if ($precio_unitario_compra === false || $precio_unitario_compra < 0) {
        $errores[] = "El precio unitario de compra no es válido (debe ser un número mayor o igual a 0).";
    }

    // Validar que no exista un material con el mismo nombre
    if (empty($errores)) {
        $stmt_check = $conexion->prepare("SELECT id_material FROM materiales_trabajo WHERE nombre_material = ?");
        $stmt_check->bind_param("s", $nombre_material);
        $stmt_check->execute();
        $stmt_check->store_result();
        if ($stmt_check->num_rows > 0) {
            $errores[] = "Ya existe un material con el nombre '" . htmlspecialchars($nombre_material) . "'.";
        }
        $stmt_check->close();
    }

    if (!empty($errores)) {
        $_SESSION['errores_material_crear'] = $errores;
        $_SESSION['form_data_material_crear'] = $_POST;
        header("Location: " . BASE_URL . "/materiales_crear.php");
        exit();
    }

    // 3. Insertar material
    $sql = "INSERT INTO materiales_trabajo (nombre_material, descripcion, unidad_medida, stock_actual, stock_minimo, precio_unitario_compra) 
            VALUES (?, ?, ?, ?, ?, ?)";
    $stmt = $conexion->prepare($sql);

    if ($stmt) {
        $stmt->bind_param("sssddd", 
            $nombre_material, 
            $descripcion, 
            $unidad_medida, 
            $stock_actual, 
            $stock_minimo, 
            $precio_unitario_compra
        );

        try {
            if ($stmt->execute()) {
                $nuevo_id_material = $stmt->insert_id;

                // === REGISTRO EN BITÁCORA ===
                $tabla = 'materiales_trabajo';
                $accion = 'INSERT';
                $detalles = "Se registró el material '$nombre_material'";
                $realizado_por = $_SESSION['nombre_completo'] ?? 'Sistema';

                $bitacora = $conexion->prepare("INSERT INTO bitacora (tabla_afectada, accion, detalles, cambio_realizado_por) VALUES (?, ?, ?, ?)");
                $bitacora->bind_param("ssss", $tabla, $accion, $detalles, $realizado_por);
                $bitacora->execute();
                // ============================

                $_SESSION['mensaje'] = "Material '" . htmlspecialchars($nombre_material) . "' registrado exitosamente.";
                $_SESSION['mensaje_tipo'] = "success";
                unset($_SESSION['form_data_material_crear']);
            } else {
                throw new Exception("Error al registrar el material: " . $stmt->error);
            }
        } catch (mysqli_sql_exception $e_sql) {
            $_SESSION['mensaje'] = "Error de base de datos al registrar el material: " . $e_sql->getMessage();
            $_SESSION['mensaje_tipo'] = "danger";
            $_SESSION['form_data_material_crear'] = $_POST;
            header("Location: " . BASE_URL . "/materiales_crear.php");
            exit();
        } catch (Exception $e) {
            $_SESSION['mensaje'] = $e->getMessage();
            $_SESSION['mensaje_tipo'] = "danger";
            $_SESSION['form_data_material_crear'] = $_POST;
            header("Location: " . BASE_URL . "/materiales_crear.php");
            exit();
        } finally {
            $stmt->close();
        }
    } else {
        $_SESSION['mensaje'] = "Error al preparar el registro del material: " . $conexion->error;
        $_SESSION['mensaje_tipo'] = "danger";
        $_SESSION['form_data_material_crear'] = $_POST;
        header("Location: " . BASE_URL . "/materiales_crear.php");
        exit();
    }

    $conexion->close();

    header("Location: " . BASE_URL . "/materiales_listar.php");
    exit();

} else {
    $_SESSION['mensaje'] = "Acceso no válido para crear material.";
    $_SESSION['mensaje_tipo'] = "danger";
    header("Location: " . BASE_URL . "/materiales_listar.php");
    exit();
}
