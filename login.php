<?php
require_once 'templates/librerias.php';
?>

<!DOCTYPE html>
<html lang="es">
<head>
  <meta charset="UTF-8" />
  <meta http-equiv="X-UA-Compatible" content="IE=edge" />
  <meta name="viewport" content="width=device-width, initial-scale=1.0" />
  <title>Casandra Bordados</title>

  <link rel="stylesheet" href="./css/login.css" />

  <!-- Google Fonts -->
  <link href="https://fonts.googleapis.com/css2?family=Playfair+Display:wght@400;600&family=Raleway:wght@400;500&display=swap" rel="stylesheet" />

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
      height: 37px; /* Aumentado un 20% del tamaño estándar (31px) */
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
    <form method="post" action="login_procesar.php">
      <div class="username">
        <input type="text" name="username" id="username" placeholder=" " />
        <label for="username">Nombre de usuario</label>
      </div>
      <div class="contrasena">
        <input type="password" name="password" id="password" placeholder=" " />
        <label for="password">Contraseña</label>
      </div>

      <!-- Google reCAPTCHA -->
      <div class="g-recaptcha" data-sitekey="6LdocKYnAAAAAMN4M8cszM-yfPNh-kJWCUa2T_Ie"></div>

      <input type="submit" value="Iniciar sesión" />

      <div class="registrarse">
        <p>¿Olvidó su contraseña? <a href="recuperar_contrasena.php">Recuperar</a></p>
      </div>
    </form>
  </div>

  <!-- Creative Commons Badge (más grande) -->
  <div class="cc-badge">
    <a rel="license" href="https://creativecommons.org/licenses/by-sa/4.0/" target="_blank">
      <img alt="Licencia Creative Commons" src="./images/licencia.png" />
    </a>
    <span>
      <a>
        Creative Commons
      </a> © 2025
    </span>
  </div>


  <script>
    $(document).ready(function () {
      const urlParams = new URLSearchParams(window.location.search);

      if (urlParams.has("error")) {
        const error = urlParams.get("error");
        if (error === "usuario") {
          toastr.error("Usuario o contraseña incorrectos");
        } else if (error === "vacío") {
          toastr.warning("Por favor completa todos los campos");
        } else if (error === "bloqueado") {
          toastr.error("Cuenta bloqueada por múltiples intentos fallidos.");
        } else if (error === "captcha") {
          toastr.warning("Debe completar el captcha para continuar.");
        }
      }

      if (urlParams.has("success")) {
        toastr.success("Has iniciado sesión correctamente");
      }
    });
  </script>

    <script>
    $(document).ready(function () {
      const urlParams = new URLSearchParams(window.location.search);
      if (urlParams.has("mensaje")) {
        const mensaje = urlParams.get("mensaje");
        const tipo = urlParams.get("tipo") || "info";

        switch (tipo) {
          case "success":
            toastr.success(mensaje);
            break;
          case "warning":
            toastr.warning(mensaje);
            break;
          case "danger":
          case "error":
            toastr.error(mensaje);
            break;
          default:
            toastr.info(mensaje);
        }
      }
    });
  </script>
  
</body>
</html>
