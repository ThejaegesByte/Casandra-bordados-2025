<?php
// config.php

// ---- HABILITAR VISUALIZACIÓN DE ERRORES PARA DESARROLLO ----
ini_set('display_errors', 1);
ini_set('display_startup_errors', 1);
error_reporting(E_ALL);
// ---- FIN DE HABILITACIÓN DE ERRORES ----

// Definición de BASE_URL
$protocol = (!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off' || $_SERVER['SERVER_PORT'] == 443) ? "https://" : "http://";
$host = $_SERVER['HTTP_HOST'];

// Obtener el nombre de la carpeta del proyecto dinámicamente
// Asume que config.php está en la raíz del proyecto (ej: /casandra_bordados/config.php)
$script_path = dirname($_SERVER['PHP_SELF']);
$project_folder = rtrim($script_path, '/\\'); 

define('BASE_URL', $protocol . $host . $project_folder);

// Definir la ruta del sistema de archivos base
define('BASE_PATH', __DIR__); 
?>