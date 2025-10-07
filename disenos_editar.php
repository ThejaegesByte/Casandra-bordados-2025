<?php
// disenos_editar.php
require_once 'config.php';     // PRIMERO
$page_title = "Editar Diseño/Modelo";
require_once 'conexion.php';   // SEGUNDO
require_once 'templates/header.php'; // TERCERO

$id_diseno_get = null;
$diseno_data = null; // Para almacenar los datos del diseño a editar
$error_carga_diseno = '';

if (isset($_GET['id']) && is_numeric($_GET['id'])) {
    $id_diseno_get = intval($_GET['id']);

    if (!isset($conexion) || !$conexion->ping()) {
        $error_carga_diseno = "<div class='alert alert-danger'>Error crítico: La conexión a la base de datos no está disponible.</div>";
    } else {
        $stmt = $conexion->prepare("SELECT * FROM disenos_modelos WHERE id_diseno = ?");
        if ($stmt) {
            $stmt->bind_param("i", $id_diseno_get);
            if ($stmt->execute()) {
                $result = $stmt->get_result();
                if ($result->num_rows === 1) {
                    $diseno_data = $result->fetch_assoc();
                } else {
                    $error_carga_diseno = "<div class='alert alert-warning'>Diseño con ID " . htmlspecialchars($id_diseno_get) . " no encontrado.</div>";
                }
            } else {
                $error_carga_diseno = "<div class='alert alert-danger'>Error al ejecutar la consulta para cargar el diseño: " . htmlspecialchars($stmt->error) . "</div>";
            }
            $stmt->close();
        } else {
            $error_carga_diseno = "<div class='alert alert-danger'>Error al preparar la consulta para cargar el diseño: " . htmlspecialchars($conexion->error) . "</div>";
        }
    }
} else {
    $error_carga_diseno = "<div class='alert alert-danger'>No se especificó un ID de diseño válido para editar.</div>";
}

if (!$diseno_data) {
    if (!empty($error_carga_diseno) && strpos($error_carga_diseno, "<div") !== false) {
        $_SESSION['mensaje'] = strip_tags($error_carga_diseno);
        $_SESSION['mensaje_tipo'] = "danger";
    } elseif (empty($error_carga_diseno)) {
        $_SESSION['mensaje'] = "Diseño no encontrado o error desconocido al cargar.";
        $_SESSION['mensaje_tipo'] = "warning";
    }
    header("Location: " . BASE_URL . "/disenos_listar.php");
    exit();
}

// Rellenar con datos del POST si hubo un error de validación en _procesar_editar.php
$form_data_session = $_SESSION['form_data_diseno_editar'] ?? [];

$nombre_diseno_form = $form_data_session['nombre_diseno'] ?? ($diseno_data['nombre_diseno'] ?? '');
$descripcion_form = $form_data_session['descripcion'] ?? ($diseno_data['descripcion'] ?? '');
$imagen_referencia_url_form = $form_data_session['imagen_referencia_url'] ?? ($diseno_data['imagen_referencia_url'] ?? '');
$precio_base_diseno_form = $form_data_session['precio_base_diseno'] ?? (isset($diseno_data['precio_base_diseno']) ? number_format($diseno_data['precio_base_diseno'], 2, '.', '') : '0.00');
$tiempo_estimado_bordado_min_form = $form_data_session['tiempo_estimado_bordado_min'] ?? ($diseno_data['tiempo_estimado_bordado_min'] ?? '');

unset($_SESSION['form_data_diseno_editar']); // Limpiar después de usar
?>

<h1><?php echo htmlspecialchars($page_title); ?>: <?php echo htmlspecialchars($diseno_data['nombre_diseno']); ?></h1>

<?php
if (isset($_SESSION['errores_diseno_editar'])) {
    echo '<div class="alert alert-danger"><strong>Por favor, corrige los siguientes errores:</strong><ul>';
    foreach ($_SESSION['errores_diseno_editar'] as $error) {
        echo '<li>' . htmlspecialchars($error) . '</li>';
    }
    echo '</ul></div>';
    unset($_SESSION['errores_diseno_editar']);
}
elseif (isset($_SESSION['mensaje']) && empty($error_carga_diseno)) { // Mostrar mensajes generales si no hubo error de carga
    echo '<div class="alert alert-' . htmlspecialchars($_SESSION['mensaje_tipo']) . '">' . htmlspecialchars($_SESSION['mensaje']) . '</div>';
    unset($_SESSION['mensaje']);
    unset($_SESSION['mensaje_tipo']);
}
?>

<form action="disenos_procesar_editar.php" method="POST">
    <input type="hidden" name="id_diseno" value="<?php echo htmlspecialchars($diseno_data['id_diseno']); ?>">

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
        <small class="form-text text-muted">
            Si la imagen actual es: <code><?php echo htmlspecialchars($diseno_data['imagen_referencia_url'] ?? 'Ninguna'); ?></code><br>
            Deja este campo vacío si no quieres cambiar la imagen. Si implementas subida de archivos, aquí iría un campo <code>type="file"</code>.
        </small>
    </div>
    
    <div class="row">
        <div class="col-md-6">
            <div class="form-group mb-3">
                <label for="precio_base_diseno">Precio Base del Diseño ($) (Opcional):</label>
                <input type="number" name="precio_base_diseno" id="precio_base_diseno" class="form-control" 
                       value="<?php echo htmlspecialchars($precio_base_diseno_form); ?>" step="0.01" min="0">
                <small class="form-text text-muted">Costo base solo por el diseño, si aplica.</small>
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
    
    <div class="form-group mb-3">
        <p class="text-muted">Fecha de creación: <?php echo htmlspecialchars(date("d/m/Y H:i", strtotime($diseno_data['fecha_creacion']))); ?></p>
    </div>

    <hr>
    <div class="form-group mt-3">
        <button type="submit" class="btn btn-primary">Guardar Cambios</button>
        <a href="<?php echo BASE_URL; ?>/disenos_listar.php" class="btn btn-secondary">Cancelar</a>
    </div>
</form>

<?php
if(isset($conexion) && $conexion->ping()) {
    $conexion->close();
}
require_once 'templates/footer.php';
?>