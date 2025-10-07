<?php
session_start();
require_once 'conexion.php';
require_once 'config.php';

// Librería para enviar correos (usa PHPMailer o mail() simple)
require_once 'vendor/autoload.php'; // si usas PHPMailer
require './vendor/phpmailer/phpmailer/src/Exception.php';
require './vendor/phpmailer/phpmailer/src/PHPMailer.php';
require './vendor/phpmailer/phpmailer/src/SMTP.php';


use PHPMailer\PHPMailer\PHPMailer;
use PHPMailer\PHPMailer\Exception;

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $email = trim($_POST['email'] ?? '');

    if (empty($email) || !filter_var($email, FILTER_VALIDATE_EMAIL)) {
        $_SESSION['mensaje'] = "Correo electrónico inválido.";
        $_SESSION['mensaje_tipo'] = "danger";
        header("Location: recuperar_contrasena.php");
        exit;
    }

    // Verificar si email existe en usuarios
    $stmt = $conexion->prepare("SELECT id_usuario, nombre_usuario FROM usuarios WHERE email = ?");
    $stmt->bind_param("s", $email);
    $stmt->execute();
    $resultado = $stmt->get_result();

    if ($resultado->num_rows === 0) {
        // No revelar que no existe para no dar pistas
        $_SESSION['mensaje'] = "Si el correo está registrado, recibirás un enlace para restablecer la contraseña.";
        $_SESSION['mensaje_tipo'] = "info";
        header("Location: recuperar_contrasena.php");
        exit;
    }

    $usuario = $resultado->fetch_assoc();
    $userId = $usuario['id_usuario'];

    // Generar token seguro y expiración (ej. 1 hora)
    $token = bin2hex(random_bytes(32));
    $expiracion = date("Y-m-d H:i:s", strtotime('+1 hour'));

    // Guardar token y expiración en BD (tabla usuarios: agregar columnas token_reset, token_expiracion)
    $sql = "UPDATE usuarios SET token_reset = ?, token_expiracion = ? WHERE id_usuario = ?";
    $stmt2 = $conexion->prepare($sql);
    $stmt2->bind_param("ssi", $token, $expiracion, $userId);
    $stmt2->execute();

    // Construir enlace de recuperación
    $url_base = (isset($_SERVER['HTTPS']) && $_SERVER['HTTPS'] === 'on' ? "https" : "http") . "://$_SERVER[HTTP_HOST]";
    $reset_link = $url_base . "/casandra_bordados/resetear_contrasena.php?token=" . $token;

    // Enviar correo (Ejemplo básico con PHPMailer)
    $mail = new PHPMailer(true);
    try {
    // Configurar el servidor SMTP
        $mail->SMTPDebug = 0;                 
        $mail->isSMTP();
        $mail->Host = 'smtp.gmail.com';
        $mail->SMTPAuth = true;
        $mail->Username = 'casandrabordados@gmail.com';
        $mail->Password = 'ywersdfifwdcpghi';
        $mail->SMTPSecure = PHPMailer::ENCRYPTION_SMTPS;
        $mail->Port = 465;

        $mail->setFrom('no-reply@tudominio.com', 'Casandra Bordados');
        $mail->addAddress($email, $usuario['nombre_usuario']);
        $mail->Subject = 'Restauracion de clave';
        $mail->isHTML(true);
        $mail->Body = "
            <p>Hola " . htmlspecialchars($usuario['nombre_usuario']) . ",</p>
            <p>Has solicitado restablecer tu contraseña. Haz clic en el siguiente enlace para continuar:</p>
            <p><a href='$reset_link'>$reset_link</a></p>
            <p>Este enlace expirará en 1 hora.</p>
            <p>Si no solicitaste este cambio, ignora este correo.</p>
            <br>
            <p>Casandra Bordados</p>
        ";

        $mail->send();

        $_SESSION['mensaje'] = "Si el correo está registrado, recibirás un enlace para restablecer la contraseña.";
        $_SESSION['mensaje_tipo'] = "info";
        header("Location: recuperar_contrasena.php");
        exit;
    } catch (Exception $e) {
        $_SESSION['mensaje'] = "No se pudo enviar el correo. Intente más tarde.";
        $_SESSION['mensaje_tipo'] = "danger";
        header("Location: recuperar_contrasena.php");
        exit;
    }
} else {
    header("Location: recuperar_contrasena.php");
    exit;
}
