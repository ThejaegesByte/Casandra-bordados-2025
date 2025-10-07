<?php
// disenos_procesar_crear.php
session_start();
require_once 'config.php';     // PRIMERO
require_once 'conexion.php';   // SEGUNDO

// La sesión ya está iniciada por config.php

if ($_SERVER["REQUEST_METHOD"] == "POST") {

    // Verificar que $conexion esté disponible
    if (!isset($conexion) || !$conexion->ping()) {
        $_SESSION['errores_diseno_crear'] = ["Error crítico: No se pudo establecer la conexión a la base de datos."];
        $_SESSION['form_data_diseno_crear'] = $_POST;
        header("Location: " . (defined('BASE_URL') ? BASE_URL : '.') . "/disenos_crear.php");
        exit();
    }

    // 1. Recoger y sanitizar/validar los datos del formulario
    $nombre_diseno = isset($_POST['nombre_diseno']) ? trim($_POST['nombre_diseno']) : '';
    $descripcion = isset($_POST['descripcion']) ? trim($_POST['descripcion']) : null; // Puede ser NULL
    $imagen_referencia_url = isset($_POST['imagen_referencia_url']) ? trim($_POST['imagen_referencia_url']) : null; // Puede ser NULL
    
    $precio_base_diseno_str = isset($_POST['precio_base_diseno']) ? $_POST['precio_base_diseno'] : '0';
    $tiempo_estimado_bordado_min_str = isset($_POST['tiempo_estimado_bordado_min']) ? $_POST['tiempo_estimado_bordado_min'] : '';

    // Convertir y validar números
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
    // Permitir 0 o nulo para precio, pero no negativo o no numérico si se ingresa algo
    if ($precio_base_diseno_str !== '' && ($precio_base_diseno === false || $precio_base_diseno < 0)) {
        $errores[] = "El precio base del diseño no es válido (debe ser un número >= 0 o dejarse vacío).";
    }
    // Permitir nulo para tiempo, pero no negativo o no numérico si se ingresa algo
    if ($tiempo_estimado_bordado_min_str !== '' && ($tiempo_estimado_bordado_min === false || $tiempo_estimado_bordado_min < 0)) {
        $errores[] = "El tiempo estimado de bordado no es válido (debe ser un número entero >= 0 o dejarse vacío).";
    }
    
    // Verificar si el nombre del diseño ya existe (UNIQUE KEY `nombre_diseno_unico`)
    if (empty($errores) && !empty($nombre_diseno)) {
        $stmt_check_nombre = $conexion->prepare("SELECT id_diseno FROM disenos_modelos WHERE nombre_diseno = ?");
        if ($stmt_check_nombre) {
            $stmt_check_nombre->bind_param("s", $nombre_diseno);
            $stmt_check_nombre->execute();
            $stmt_check_nombre->store_result();
            if ($stmt_check_nombre->num_rows > 0) {
                $errores[] = "Ya existe un diseño con el nombre '" . htmlspecialchars($nombre_diseno) . "'.";
            }
            $stmt_check_nombre->close();
        }
    }

    if (!empty($errores)) {
        $_SESSION['errores_diseno_crear'] = $errores;
        $_SESSION['form_data_diseno_crear'] = $_POST;
        header("Location: " . BASE_URL . "/disenos_crear.php");
        exit();
    }

    // 3. Preparar la consulta SQL para insertar el nuevo diseño
    $sql = "INSERT INTO disenos_modelos (nombre_diseno, descripcion, imagen_referencia_url, precio_base_diseno, tiempo_estimado_bordado_min) 
            VALUES (?, ?, ?, ?, ?)";

    $stmt = $conexion->prepare($sql);

    if ($stmt) {
        $stmt->bind_param("sssdi", 
            $nombre_diseno, 
            $descripcion, 
            $imagen_referencia_url, 
            $precio_base_diseno, 
            $tiempo_estimado_bordado_min
        );

        try {
            if ($stmt->execute()) {
                $nuevo_id_diseno = $stmt->insert_id;

                // Insertar en bitácora
                $tabla = "disenos_modelos";
                $accion = "INSERT";
                $detalles = "Se creó el diseño '$nombre_diseno'";
                $realizado_por = $_SESSION['nombre_completo'] ?? 'Sistema';

                $stmt_bitacora = $conexion->prepare("INSERT INTO bitacora (tabla_afectada, accion, detalles, cambio_realizado_por) VALUES (?, ?, ?, ?)");
                $stmt_bitacora->bind_param("ssss", $tabla, $accion, $detalles, $realizado_por);
                $stmt_bitacora->execute();
                $stmt_bitacora->close();

                $_SESSION['mensaje'] = "Diseño '" . htmlspecialchars($nombre_diseno) . "' registrado exitosamente con ID: " . $nuevo_id_diseno . ".";
                $_SESSION['mensaje_tipo'] = "success";
                unset($_SESSION['form_data_diseno_crear']);
            } else {
                throw new Exception("Error al registrar el diseño: " . $stmt->error);
            }
        } catch (mysqli_sql_exception $e_sql) {
            $_SESSION['mensaje'] = "Error de BD al registrar diseño: " . $e_sql->getMessage() . " (Código: " . $e_sql->getCode() . ")";
            $_SESSION['mensaje_tipo'] = "danger";
            $_SESSION['form_data_diseno_crear'] = $_POST;
            header("Location: " . BASE_URL . "/disenos_crear.php");
            exit();
        } catch (Exception $e) {
            $_SESSION['mensaje'] = $e->getMessage();
            $_SESSION['mensaje_tipo'] = "danger";
            $_SESSION['form_data_diseno_crear'] = $_POST;
            header("Location: " . BASE_URL . "/disenos_crear.php");
            exit();
        } finally {
            $stmt->close();
        }
    } else {
        $_SESSION['mensaje'] = "Error al preparar el registro del diseño: " . $conexion->error;
        $_SESSION['mensaje_tipo'] = "danger";
        $_SESSION['form_data_diseno_crear'] = $_POST;
        header("Location: " . BASE_URL . "/disenos_crear.php");
        exit();
    }

    $conexion->close();

    header("Location: " . BASE_URL . "/disenos_listar.php");
    exit();

} else {
    $_SESSION['mensaje'] = "Acceso no válido para crear diseño.";
    $_SESSION['mensaje_tipo'] = "danger";
    header("Location: " . BASE_URL . "/disenos_listar.php");
    exit();
}
?>
