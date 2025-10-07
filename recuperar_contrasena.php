<?php
require_once 'templates/librerias.php';
session_start();
$mensaje = $_SESSION['mensaje'] ?? null;
$tipo = $_SESSION['mensaje_tipo'] ?? null;
unset($_SESSION['mensaje'], $_SESSION['mensaje_tipo']);
?>

<!DOCTYPE html>
<html lang="es">
<head>
  <meta charset="UTF-8" />
  <meta http-equiv="X-UA-Compatible" content="IE=edge" />
  <meta name="viewport" content="width=device-width, initial-scale=1.0" />
  <title>Recuperar Contraseña - Casandra Bordados</title>

  <link rel="stylesheet" href="./css/login.css" />

  <!-- Google Fonts -->
  <link href="https://fonts.googleapis.com/css2?family=Playfair+Display:wght@400;600&family=Raleway:wght@400;500&display=swap" rel="stylesheet" />

  <!-- Toastr CSS -->
  <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/toastr.js/latest/toastr.min.css" />

  <!-- reCAPTCHA API -->
  <script src="https://www.google.com/recaptcha/api.js" async defer></script>

  <style>
    .cc-badge {
      position: fixed;
      bottom: 12px;
      right: 12px;
      font-size: 14px;
      font-family: 'Raleway', sans-serif;
      background-color: #f9f9f9;
      padding: 8px 14px;
      border-radius: 8px;
      box-shadow: 0 0 6px rgba(0,0,0,0.15);
      display: flex;
      align-items: center;
      gap: 8px;
      z-index: 999;
    }

    .cc-badge img {
      height: 37px;
    }

    .cc-badge a {
      text-decoration: none;
      color: inherit;
    }
  </style>
</head>
<body>
  <div class="formulario">
    <img src="Logo.png" alt="Casandra Bordados" class="logo" />
    <form id="recuperarForm" method="post" action="recuperar_contrasena_procesar.php" novalidate>
      <div class="username">
        <input type="email" name="email" id="email" placeholder=" " required />
        <label for="email">Correo Electrónico</label>
      </div>

      <input type="submit" value="Enviar enlace" />

      <div class="registrarse">
        <p><a href="login.php">Volver al inicio de sesión</a></p>
      </div>
    </form>
  </div>

  <!-- Creative Commons Badge -->
  <div class="cc-badge">
    <a rel="license" href="https://creativecommons.org/licenses/by-sa/4.0/" target="_blank">
      <img alt="Licencia Creative Commons" src="./images/licencia.png" />
    </a>
    <span>
      <a>Creative Commons</a> © 2025
    </span>
  </div>

  <!-- JS Scripts -->
  <script src="https://code.jquery.com/jquery-3.6.0.min.js"></script>
  <script src="https://cdnjs.cloudflare.com/ajax/libs/toastr.js/latest/toastr.min.js"></script>

  <script>
    $(document).ready(function () {
      $('#recuperarForm').on('submit', function(e) {
        toastr.clear();

        const email = $('#email').val().trim();
        const emailRegex = /^[^\s@]+@[^\s@]+\.[^\s@]+$/;

        if (email === '') {
          e.preventDefault();
          toastr.error('Por favor ingrese su correo electrónico.');
          return;
        }

        if (!emailRegex.test(email)) {
          e.preventDefault();
          toastr.error('Por favor ingrese un correo electrónico válido.');
          return;
        }
      });

      // Mostrar mensaje desde PHP (si existe)
      <?php if ($mensaje): ?>
        toastr.<?= $tipo ?>("<?= addslashes($mensaje) ?>");
      <?php endif; ?>
    });
  </script>
</body>
</html>
