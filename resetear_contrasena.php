<?php
require_once 'templates/librerias.php';

// Capturar el token de la URL
$token = $_GET['token'] ?? '';
if (empty($token)) {
  header("Location: recuperar_contrasena.php?mensaje=Token no proporcionado&tipo=error");
  exit;
}
?>

<!DOCTYPE html>
<html lang="es">
<head>
  <meta charset="UTF-8" />
  <meta http-equiv="X-UA-Compatible" content="IE=edge" />
  <meta name="viewport" content="width=device-width, initial-scale=1.0" />
  <title>Actualizar Contraseña - Casandra Bordados</title>

  <link rel="stylesheet" href="./css/login.css" />

  <!-- Google Fonts -->
  <link href="https://fonts.googleapis.com/css2?family=Playfair+Display:wght@400;600&family=Raleway:wght@400;500&display=swap" rel="stylesheet" />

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

    <form id="actualizarContrasenaForm" method="post" action="resetear_contrasena_procesar.php" novalidate>
      <!-- Campo oculto con el token -->
      <input type="hidden" name="token" value="<?= htmlspecialchars($token) ?>" />

      <div class="username">
        <input type="password" name="nueva_contrasena" id="nueva_contrasena" placeholder=" " required />
        <label for="nueva_contrasena">Nueva contraseña</label>
      </div>

      <div class="username">
        <input type="password" name="confirmar_contrasena" id="confirmar_contrasena" placeholder=" " required />
        <label for="confirmar_contrasena">Confirmar nueva contraseña</label>
      </div>

      <input type="submit" value="Actualizar contraseña" />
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

  <script src="https://code.jquery.com/jquery-3.6.0.min.js"></script>
  <script src="https://cdnjs.cloudflare.com/ajax/libs/toastr.js/latest/toastr.min.js"></script>

  <script>
    $(document).ready(function () {
      $('#actualizarContrasenaForm').on('submit', function(e) {
        toastr.clear();

        const nueva = $('#nueva_contrasena').val().trim();
        const confirmar = $('#confirmar_contrasena').val().trim();
        const regexContrasena = /^(?=.*[A-Za-z])(?=.*\d)(?=.*[^A-Za-z\d])[A-Za-z\d\S]{8,}$/;

        if (nueva === '') {
          e.preventDefault();
          toastr.error('La nueva contraseña es obligatoria.');
          return;
        }

        if (!regexContrasena.test(nueva)) {
          e.preventDefault();
          toastr.error('La contraseña debe tener al menos 8 caracteres, incluyendo una letra, un número y un carácter especial.');
          return;
        }

        if (confirmar === '') {
          e.preventDefault();
          toastr.error('Debe confirmar la nueva contraseña.');
          return;
        }

        if (nueva !== confirmar) {
          e.preventDefault();
          toastr.error('Las contraseñas no coinciden.');
          return;
        }
      });

      // Mostrar mensajes pasados por URL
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
