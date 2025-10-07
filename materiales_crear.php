<?php
// materiales_crear.php
require_once 'config.php';     // PRIMERO
$page_title = "Registrar Nuevo Material";
require_once 'conexion.php';   // SEGUNDO (opcional aquí si no cargas datos para el form, pero bueno para consistencia)
require_once 'templates/header.php'; // TERCERO

// La sesión ya está iniciada por config.php

// Rellenar con datos del POST si hubo un error y se guardaron en sesión
$form_data = $_SESSION['form_data_material_crear'] ?? [];
$nombre_material_form = $form_data['nombre_material'] ?? '';
$descripcion_form = $form_data['descripcion'] ?? '';
$unidad_medida_form = $form_data['unidad_medida'] ?? 'unidad'; // Valor por defecto
$stock_actual_form = $form_data['stock_actual'] ?? '0.00';
$stock_minimo_form = $form_data['stock_minimo'] ?? '0.00';
$precio_unitario_compra_form = $form_data['precio_unitario_compra'] ?? '0.00';

// Limpiar los datos del formulario de la sesión después de usarlos
// Se limpian aquí para que si el usuario refresca la página de creación después de un error (sin reenviar el form),
// el formulario aparezca limpio o con sus valores por defecto, no con los datos erróneos anteriores.
unset($_SESSION['form_data_material_crear']);
?>

<h1><?php echo htmlspecialchars($page_title); ?></h1>

<?php
// Mostrar mensajes de error de validación si existen (establecidos por _procesar_crear.php)
if (isset($_SESSION['errores_material_crear'])) {
    echo '<div class="alert alert-danger"><strong>Por favor, corrige los siguientes errores:</strong><ul>';
    foreach ($_SESSION['errores_material_crear'] as $error) {
        echo '<li>' . htmlspecialchars($error) . '</li>';
    }
    echo '</ul></div>';
    unset($_SESSION['errores_material_crear']); // Limpiar errores después de mostrarlos
}
// Mostrar mensajes generales (éxito/error de _procesar_crear.php si redirige aquí por alguna razón)
elseif (isset($_SESSION['mensaje'])) {
    echo '<div class="alert alert-' . htmlspecialchars($_SESSION['mensaje_tipo']) . '">' . htmlspecialchars($_SESSION['mensaje']) . '</div>';
    unset($_SESSION['mensaje']);
    unset($_SESSION['mensaje_tipo']);
}
?>

<form action="materiales_procesar_crear.php" method="POST">
    <div class="row">
        <div class="col-md-8">
            <div class="form-group mb-3">
                <label for="nombre_material">Nombre del Material:</label>
                <input type="text" name="nombre_material" id="nombre_material" class="form-control" 
                       value="<?php echo htmlspecialchars($nombre_material_form); ?>" required maxlength="100">
            </div>
        </div>
        <div class="col-md-4">
            <div class="form-group mb-3">
                <label for="unidad_medida">Unidad de Medida:</label>
                <input type="text" name="unidad_medida" id="unidad_medida" class="form-control" 
                       value="<?php echo htmlspecialchars($unidad_medida_form); ?>" maxlength="50" placeholder="Ej: bobina, metro, pieza">
                <small class="form-text text-muted">Ej: metros, bobina, pieza, cm2, etc.</small>
            </div>
        </div>
    </div>

    <div class="form-group mb-3">
        <label for="descripcion">Descripción (Opcional):</label>
        <textarea name="descripcion" id="descripcion" class="form-control" rows="3"><?php echo htmlspecialchars($descripcion_form); ?></textarea>
    </div>

    <div class="row">
        <div class="col-md-4">
            <div class="form-group mb-3">
                <label for="stock_actual">Stock Actual:</label>
                <input type="number" name="stock_actual" id="stock_actual" class="form-control" 
                       value="<?php echo htmlspecialchars($stock_actual_form); ?>" step="0.01" min="0" required>
            </div>
        </div>
        <div class="col-md-4">
            <div class="form-group mb-3">
                <label for="stock_minimo">Stock Mínimo (para alertas):</label>
                <input type="number" name="stock_minimo" id="stock_minimo" class="form-control" 
                       value="<?php echo htmlspecialchars($stock_minimo_form); ?>" step="0.01" min="0">
            </div>
        </div>
        <div class="col-md-4">
            <div class="form-group mb-3">
                <label for="precio_unitario_compra">Precio Unitario de Compra ($):</label>
                <input type="number" name="precio_unitario_compra" id="precio_unitario_compra" class="form-control" 
                       value="<?php echo htmlspecialchars($precio_unitario_compra_form); ?>" step="0.01" min="0">
            </div>
        </div>
    </div>
    
    <hr>
    <div class="form-group mt-3">
        <button type="submit" class="btn btn-primary">Guardar Material</button>
        <a href="<?php echo BASE_URL; ?>/materiales_listar.php" class="btn btn-secondary">Cancelar</a>
    </div>
</form>

<?php
// No es necesario cerrar la conexión aquí si solo estamos mostrando el formulario
// y no se hizo una consulta en este script.
// if(isset($conexion) && $conexion->ping()) {
//     $conexion->close();
// }
require_once 'templates/footer.php';
?>