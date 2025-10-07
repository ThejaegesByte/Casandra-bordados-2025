<?php
// clientes_crear.php
require_once 'conexion.php';
require_once 'config.php';
require_once 'templates/librerias.php';
require_once 'templates/elementos_necesarios.php';
require_once "./verificar_sesion.php";
?>

<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Añadir Nuevo Cliente - Casandra Bordados</title>
    
    <style>
        body { font-family: sans-serif; margin: 20px; background-color: #f4f4f4; color: #333; }
        .container { background-color: #fff; padding: 20px; border-radius: 8px; box-shadow: 0 0 10px rgba(0,0,0,0.1); max-width: 600px; margin: 40px auto; }
        h1 { color: #d63384; }
        .form-group { margin-bottom: 15px; }
        .form-group label { display: block; margin-bottom: 5px; font-weight: bold; }
        .form-group input[type="text"],
        .form-group input[type="email"],
        .form-group input[type="tel"],
        .form-group textarea {
            width: calc(100% - 22px);
            padding: 10px;
            border: 1px solid #ccc;
            border-radius: 4px;
            box-sizing: border-box;
        }
        .form-group textarea { resize: vertical; min-height: 80px; }
        .btn-submit {
            display: inline-block;
            padding: 10px 20px;
            background-color: #007bff;
            color: white;
            text-decoration: none;
            border: none;
            border-radius: 5px;
            cursor: pointer;
            font-size: 16px;
        }
        .btn-submit:hover { background-color: #0056b3; }
        .btn-cancel {
            display: inline-block;
            padding: 10px 20px;
            background-color: #6c757d;
            color: white;
            text-decoration: none;
            border: none;
            border-radius: 5px;
            cursor: pointer;
            font-size: 16px;
            margin-left: 10px;
        }
        .btn-cancel:hover { background-color: #5a6268; }
        nav { margin-bottom: 20px; background-color: #343a40; padding: 10px; border-radius: 5px;}
        nav a { color: white; margin-right: 15px; text-decoration: none; font-weight: bold;}
        nav a:hover { text-decoration: underline; }
    </style>
</head>
<body>
    <div class="container">
        <nav>
            <a href="index.php">Inicio</a>
            <a href="clientes_listar.php">Clientes</a>
            <a href="pedidos_listar.php">Pedidos</a>
            <a href="materiales_listar.php">Materiales</a>
            <a href="disenos_listar.php">Diseños</a>
        </nav>

        <h1>Añadir Nuevo Cliente</h1>

        <form id="clienteForm" action="clientes_procesar_crear.php" method="POST">
            <div class="form-group">
                <label for="nombre">Nombre:</label>
                <input type="text" id="nombre" name="nombre">
            </div>

            <div class="form-group">
                <label for="apellido">Apellido:</label>
                <input type="text" id="apellido" name="apellido">
            </div>

            <div class="form-group">
                <label for="telefono">Teléfono:</label>
                <input type="tel" id="telefono" name="telefono">
            </div>

            <div class="form-group">
                <label for="email">Email:</label>
                <input type="email" id="email" name="email">
            </div>

            <div class="form-group">
                <label for="direccion">Dirección:</label>
                <textarea id="direccion" name="direccion"></textarea>
            </div>

            <button type="submit" class="btn-submit">Guardar Cliente</button>
            <a href="clientes_listar.php" class="btn-cancel">Cancelar</a>
        </form>

        <?php
        if(isset($conexion)) {
            // $conexion->close();
        }
        ?>
    </div>

    <!-- Script de validación -->
    <script>
    document.getElementById("clienteForm").addEventListener("submit", function(e) {
        const nombre = document.getElementById("nombre").value.trim();
        const apellido = document.getElementById("apellido").value.trim();
        const telefono = document.getElementById("telefono").value.trim();
        const email = document.getElementById("email").value.trim();
        const direccion = document.getElementById("direccion").value.trim();

        toastr.clear();

        let errores = [];

        if (nombre === "") {
            errores.push("El nombre es obligatorio.");
        }

        if (email !== "" && !/^[^\s@]+@[^\s@]+\.[^\s@]+$/.test(email)) {
            errores.push("El correo electrónico no tiene un formato válido.");
        }

        if (telefono !== "" && !/^[0-9+\-\s()]{7,20}$/.test(telefono)) {
            errores.push("El teléfono no tiene un formato válido.");
        }

        if (errores.length > 0) {
            e.preventDefault(); // Evita el envío del formulario
            errores.forEach(msg => toastr.error(msg));
        }
    });
    </script>
</body>
</html>
