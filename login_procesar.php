<?php
session_start();
require_once 'conexion.php';

// Verificamos que viene por POST
if ($_SERVER["REQUEST_METHOD"] === "POST") {
    $username = trim($_POST['username']);
    $password = $_POST['password'];
    $captcha = $_POST['g-recaptcha-response'] ?? '';

    // Validar campos vacíos
    if (empty($username) || empty($password)) {
        header("Location: login.php?error=vacío");
        exit;
    }

    // Validar CAPTCHA
    if (empty($captcha)) {
        header("Location: login.php?error=captcha");
        exit;
    }

    // Verificar con Google
    $secretKey = "6LdocKYnAAAAAMBb0QvgkpMs51hasQoseHd3wYF3";
    $verifyUrl = "https://www.google.com/recaptcha/api/siteverify";
    $response = file_get_contents($verifyUrl . "?secret=" . $secretKey . "&response=" . $captcha);
    $captchaSuccess = json_decode($response);

    if (!$captchaSuccess->success) {
        header("Location: login.php?error=captcha");
        exit;
    }

    // Buscar el usuario
    $sql = "SELECT id_usuario, password_hash, nombre_completo, activo, intentos_fallidos, rol FROM usuarios WHERE nombre_usuario = ? LIMIT 1";
    $stmt = $conexion->prepare($sql);

    if ($stmt === false) {
        die("Error en la consulta: " . $conexion->error);
    }

    $stmt->bind_param("s", $username);
    $stmt->execute();
    $resultado = $stmt->get_result();

    if ($usuario = $resultado->fetch_assoc()) {
        // Si está bloqueado
        if ($usuario['activo'] == 2) {
            header("Location: login.php?error=bloqueado");
            exit;
        }

        // Verificar contraseña
        if (hash('sha3-256', $password) === $usuario['password_hash']) {
            // Login correcto, resetear intentos
            $reset = $conexion->prepare("UPDATE usuarios SET intentos_fallidos = 0 WHERE id_usuario = ?");
            $reset->bind_param("i", $usuario['id_usuario']);
            $reset->execute();

            // Guardar datos en sesión
            $_SESSION['id_usuario'] = $usuario['id_usuario'];
            $_SESSION['nombre_usuario'] = $username;
            $_SESSION['nombre_completo'] = $usuario['nombre_completo'];
            $_SESSION['rol'] = $usuario['rol'];

            // Registrar login en la bitácora
            $tabla = 'usuarios';
            $accion = 'LOGIN';
            $detalles = 'Inicio de sesión exitoso';
            $realizado_por = $usuario['nombre_completo'];

            $bitacora = $conexion->prepare("INSERT INTO bitacora (tabla_afectada, accion, detalles, cambio_realizado_por) VALUES (?, ?, ?, ?)");
            $bitacora->bind_param("ssss", $tabla, $accion, $detalles, $realizado_por);
            $bitacora->execute();

            header("Location: index.php?success=1");
            exit;
        } else {
            // Contraseña incorrecta
            $intentos = $usuario['intentos_fallidos'] + 1;

            if ($intentos >= 3) {
                $bloquear = $conexion->prepare("UPDATE usuarios SET intentos_fallidos = ?, activo = 2 WHERE id_usuario = ?");
                $bloquear->bind_param("ii", $intentos, $usuario['id_usuario']);
                $bloquear->execute();

                header("Location: login.php?error=bloqueado");
                exit;
            } else {
                $actualizar = $conexion->prepare("UPDATE usuarios SET intentos_fallidos = ? WHERE id_usuario = ?");
                $actualizar->bind_param("ii", $intentos, $usuario['id_usuario']);
                $actualizar->execute();

                header("Location: login.php?error=usuario");
                exit;
            }
        }
    } else {
        // Usuario no existe
        header("Location: login.php?error=usuario");
        exit;
    }
} else {
    header("Location: login.php");
    exit;
}
