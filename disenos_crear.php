<?php
// disenos_crear.php
require_once 'config.php';     // PRIMERO
$page_title = "Registrar Nuevo Diseño/Modelo";
// La conexión a BD no es estrictamente necesaria aquí si solo mostramos el form,
// pero se incluye por consistencia y si el header/footer la usaran.
require_once 'conexion.php';   // SEGUNDO (opcional para este form en particular)
require_once 'templates/header.php'; // TERCERO

// La sesión ya está iniciada por config.php

// Rellenar con datos del POST si hubo un error y se guardaron en sesión
$form_data = $_SESSION['form_data_diseno_crear'] ?? [];
$nombre_diseno_form = $form_data['nombre_diseno'] ?? '';
$descripcion_form = $form_data['descripcion'] ?? '';
$imagen_referencia_url_form = $form_data['imagen_referencia_url'] ?? '';
$precio_base_diseno_form = $form_data['precio_base_diseno'] ?? '0.00';
$tiempo_estimado_bordado_min_form = $form_data['tiempo_estimado_bordado_min'] ?? '';

// Limpiar los datos del formulario de la sesión después de usarlos
unset($_SESSION['form_data_diseno_crear']);
?>

<h1><?php echo htmlspecialchars($page_title); ?></h1>

<?php
// Mostrar mensajes de error de validación si existen
if (isset($_SESSION['errores_diseno_crear'])) {
    echo '<div class="alert alert-danger"><strong>Por favor, corrige los siguientes errores:</strong><ul>';
    foreach ($_SESSION['errores_diseno_crear'] as $error) {
        echo '<li>' . htmlspecialchars($error) . '</li>';
    }
    echo '</ul></div>';
    unset($_SESSION['errores_diseno_crear']); // Limpiar errores después de mostrarlos
}
// Mostrar mensajes generales
elseif (isset($_SESSION['mensaje'])) {
    echo '<div class="alert alert-' . htmlspecialchars($_SESSION['mensaje_tipo']) . '">' . htmlspecialchars($_SESSION['mensaje']) . '</div>';
    unset($_SESSION['mensaje']);
    unset($_SESSION['mensaje_tipo']);
}
?>

<!-- 
    IMPORTANTE sobre la subida de archivos:
    Si vas a implementar la subida de archivos de imagen, el <form> necesitará:
    enctype="multipart/form-data"
    Y un campo <input type="file" name="archivo_imagen">
    El procesamiento en disenos_procesar_crear.php será más complejo.
    Por ahora, este formulario solo pide una URL o ruta como texto.
-->
<form action="disenos_procesar_crear.php" method="POST">
    <div class="form-group mb-3">
        <label for="nombre_diseno">Nombre del Diseño/Modelo:</label>
        <input type="text" name="nombre_diseno" id="nombre_diseno" class="form-control" 
               value="<?php echo htmlspecialchars($nombre_diseno_form); ?>" required maxlength="150">
    </div>

    <div class="form-group mb-3">
        <label for="descripcion">Descripción (Opcional):</label>
        <textarea name="descripcion" id="descripcion" class="form-control" rows="4"><?php echo htmlspecialchars($descripcion_form); ?></textarea>
    </div>

    <div class="form-group mb-3">
        <label for="imagen_referencia_url">URL o Ruta de la Imagen de Referencia (Opcional):</label>
        <input type="text" name="imagen_referencia_url" id="imagen_referencia_url" class="form-control" 
               value="<?php echo htmlspecialchars($imagen_referencia_url_form); ?>" maxlength="255" placeholder="Ej: http://ejemplo.com/imagen.jpg o img/disenos/mi_diseno.png">
    </div>
    
    <div class="row">
        <div class="col-md-6">
            <div class="form-group mb-3">
                <label for="precio_base_diseno">Precio Base del Diseño ($) (Opcional):</label>
                <input type="number" name="precio_base_diseno" id="precio_base_diseno" class="form-control" 
                       value="<?php echo htmlspecialchars($precio_base_diseno_form); ?>" step="0.01" min="0">
                <small class="form-text text-muted">Costo base solo por el diseño, si aplica. El precio final en un pedido puede variar.</small>
            </div>
        </div>
        <div class="col-md-6">
            <div class="form-group mb-3">
                <label for="tiempo_estimado_bordado_min">Tiempo Estimado de Bordado (minutos) (Opcional):</label>
                <input type="number" name="tiempo_estimado_bordado_min" id="tiempo_estimado_bordado_min" class="form-control" 
                       value="<?php echo htmlspecialchars($tiempo_estimado_bordado_min_form); ?>" min="0">
            </div>
        </div>
    </div>
    
    <hr>
    <div class="form-group mt-3">
        <button type="submit" class="btn btn-primary">Guardar Diseño</button>
        <a href="<?php echo BASE_URL; ?>/disenos_listar.php" class="btn btn-secondary">Cancelar</a>
    </div>
</form>

<?php
// if(isset($conexion) && $conexion->ping()) {
//     $conexion->close(); // No es estrictamente necesario cerrar aquí si solo mostramos el form
// }
require_once 'templates/footer.php';
?>