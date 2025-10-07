<?php
// materiales_editar.php
require_once 'config.php';     // PRIMERO
$page_title = "Editar Material";
require_once 'conexion.php';   // SEGUNDO
require_once 'templates/header.php'; // TERCERO

$id_material_get = null;
$material_data = null; // Para almacenar los datos del material a editar
$error_carga_material = ''; // Para mensajes de error al cargar

if (isset($_GET['id']) && is_numeric($_GET['id'])) {
    $id_material_get = intval($_GET['id']);

    if (!isset($conexion) || !$conexion->ping()) {
        $error_carga_material = "<div class='alert alert-danger'>Error crítico: La conexión a la base de datos no está disponible.</div>";
    } else {
        $stmt = $conexion->prepare("SELECT * FROM materiales_trabajo WHERE id_material = ?");
        if ($stmt) {
            $stmt->bind_param("i", $id_material_get);
            if ($stmt->execute()) {
                $result = $stmt->get_result();
                if ($result->num_rows === 1) {
                    $material_data = $result->fetch_assoc();
                } else {
                    $error_carga_material = "<div class='alert alert-warning'>Material con ID " . htmlspecialchars($id_material_get) . " no encontrado.</div>";
                }
            } else {
                $error_carga_material = "<div class='alert alert-danger'>Error al ejecutar la consulta para cargar el material: " . htmlspecialchars($stmt->error) . "</div>";
            }
            $stmt->close();
        } else {
            $error_carga_material = "<div class='alert alert-danger'>Error al preparar la consulta para cargar el material: " . htmlspecialchars($conexion->error) . "</div>";
        }
    }
} else {
    $error_carga_material = "<div class='alert alert-danger'>No se especificó un ID de material válido para editar.</div>";
}

// Si hubo un error al cargar el material, redirigir o mostrar error y no el formulario.
if (!$material_data) {
    // Guardar el mensaje de error en sesión si no está vacío, para mostrarlo en la página de listado si redirigimos.
    if (!empty($error_carga_material) && strpos($error_carga_material, "<div") !== false) { // Es un mensaje HTML
        // Para pasarlo por sesión, mejor un texto plano
        $_SESSION['mensaje'] = strip_tags($error_carga_material); 
        $_SESSION['mensaje_tipo'] = "danger";
    } elseif (empty($error_carga_material)) { // Si $material_data es null pero no hay error_carga_material explícito
        $_SESSION['mensaje'] = "Material no encontrado o error desconocido al cargar.";
        $_SESSION['mensaje_tipo'] = "warning";
    }
    header("Location: " . BASE_URL . "/materiales_listar.php");
    exit();
}


// Rellenar con datos del POST si hubo un error de validación en _procesar_editar.php y se guardaron en sesión
$form_data = $_SESSION['form_data_material_editar'] ?? [];

// Priorizar datos de sesión (si hay error de validación previo), sino usar datos de la BD
$nombre_material_form = $form_data['nombre_material'] ?? ($material_data['nombre_material'] ?? '');
$descripcion_form = $form_data['descripcion'] ?? ($material_data['descripcion'] ?? '');
$unidad_medida_form = $form_data['unidad_medida'] ?? ($material_data['unidad_medida'] ?? 'unidad');
$stock_actual_form = $form_data['stock_actual'] ?? (isset($material_data['stock_actual']) ? number_format($material_data['stock_actual'], 2, '.', '') : '0.00');
$stock_minimo_form = $form_data['stock_minimo'] ?? (isset($material_data['stock_minimo']) ? number_format($material_data['stock_minimo'], 2, '.', '') : '0.00');
$precio_unitario_compra_form = $form_data['precio_unitario_compra'] ?? (isset($material_data['precio_unitario_compra']) ? number_format($material_data['precio_unitario_compra'], 2, '.', '') : '0.00');

unset($_SESSION['form_data_material_editar']); // Limpiar después de usar
?>

<h1><?php echo htmlspecialchars($page_title); ?>: <?php echo htmlspecialchars($material_data['nombre_material']); ?></h1>

<?php
// Mostrar mensajes de error de validación si existen (establecidos por _procesar_editar.php)
if (isset($_SESSION['errores_material_editar'])) {
    echo '<div class="alert alert-danger"><strong>Por favor, corrige los siguientes errores:</strong><ul>';
    foreach ($_SESSION['errores_material_editar'] as $error) {
        echo '<li>' . htmlspecialchars($error) . '</li>';
    }
    echo '</ul></div>';
    unset($_SESSION['errores_material_editar']);
}
// Mostrar mensajes generales si los hay y no hubo error de carga
elseif (isset($_SESSION['mensaje']) && empty($error_carga_material)) {
    echo '<div class="alert alert-' . htmlspecialchars($_SESSION['mensaje_tipo']) . '">' . htmlspecialchars($_SESSION['mensaje']) . '</div>';
    unset($_SESSION['mensaje']);
    unset($_SESSION['mensaje_tipo']);
}
?>

<form action="materiales_procesar_editar.php" method="POST">
    <input type="hidden" name="id_material" value="<?php echo htmlspecialchars($material_data['id_material']); ?>">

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
    
    <div class="form-group mb-3">
        <p class="text-muted">Última actualización de stock: <?php echo htmlspecialchars(date("d/m/Y H:i", strtotime($material_data['fecha_ultima_actualizacion_stock']))); ?></p>
    </div>

    <hr>
    <div class="form-group mt-3">
        <button type="submit" class="btn btn-primary">Guardar Cambios</button>
        <a href="<?php echo BASE_URL; ?>/materiales_listar.php" class="btn btn-secondary">Cancelar</a>
    </div>
</form>

<?php
if(isset($conexion) && $conexion->ping()) {
    $conexion->close();
}
require_once 'templates/footer.php';
?>