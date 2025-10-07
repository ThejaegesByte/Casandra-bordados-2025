<?php
// index.php
$page_title = "Panel de Control"; // Título específico para esta página
require_once 'config.php';
require_once 'templates/header.php'; // Encabezado común
?>


<h1><?php echo htmlspecialchars($page_title); ?></h1>
<p>Bienvenido al sistema de gestión de Casandra Bordados. Selecciona una opción para comenzar:</p>

<div class="dashboard-grid">

    <div class="dashboard-card clientes">
        <div class="icon"><i class="bi bi-people-fill" style="font-size: 2rem;"></i></div>
        <h3>Clientes</h3>
        <p>Administra la información de tus clientes, registra nuevos y consulta existentes.</p>
        <a href="<?php echo BASE_URL; ?>/clientes_listar.php" class="btn btn-success">Gestionar Clientes</a>
    </div>

    <div class="dashboard-card pedidos">
        <div class="icon"><i class="bi bi-journal-text" style="font-size: 2rem;"></i></div>
        <h3>Pedidos</h3>
        <p>Registra nuevos pedidos, actualiza su estado y realiza el seguimiento completo.</p>
        <a href="http://localhost/casandra_bordados/pedidos_listar.php" class="btn btn-warning" style="color: white;">Gestionar Pedidos</a>
    </div>

    <div class="dashboard-card materiales">
        <div class="icon"><i class="bi bi-box-seam" style="font-size: 2rem;"></i></div>
        <h3>Materiales</h3>
        <p>Controla el inventario de hilos, telas y otros materiales de trabajo esenciales diariamente.</p>
        <a href="<?php echo BASE_URL; ?>/materiales_listar.php" class="btn btn-info">Gestionar Materiales</a>
    </div>

    <div class="dashboard-card disenos">
        <div class="icon"><i class="bi bi-palette-fill" style="font-size: 2rem;"></i></div>
        <h3>Diseños</h3>
        <p>Administra tu catálogo de diseños y modelos ofrecidos para bordado.</p>
        <a href="<?php echo BASE_URL; ?>/disenos_listar.php" class="btn btn-disenos">Gestionar Diseños</a>
    </div>

<?php if ($_SESSION['rol'] !== 'empleado'): ?>
    <div class="dashboard-card usuarios">
        <div class="icon"><i class="bi bi-person-plus-fill" style="font-size: 2rem;"></i></div>
        <h3>Agregar Usuarios</h3>
        <p>Registra nuevos usuarios del sistema y asigna permisos personalizados.</p>
        <a href="<?php echo BASE_URL; ?>/usuarios_listar.php" class="btn btn-usuarios">Agregar Usuario</a>
    </div>

    <div class="dashboard-card bitacora">
        <div class="icon"><i class="bi bi-clipboard-data-fill" style="font-size: 2rem;color: #d94c4c;"></i></div>
        <h3>Bitácora</h3>
        <p>Consulta el registro de actividades realizadas en el sistema.</p>
        <a href="<?php echo BASE_URL; ?>/bitacora.php" class="btn btn-bitacora">Ver Bitácora</a>
    </div>
<?php endif; ?>

<?php if ($_SESSION['rol'] === 'empleado'): ?>
    <div class="dashboard-card bienvenida full-span">
        <div class="icon"><i class="bi bi-stars" style="font-size: 2rem; color: #0dcaf0;"></i></div>
        <h3>¡Bienvenido al Panel!</h3>
        <p>Desde aquí puedes administrar clientes, pedidos, materiales y diseños. Todo en un solo lugar para facilitar tu trabajo diario. ¡Gracias por usar nuestro sistema!</p>
    </div>
<?php endif; ?>



</div>


<style>
    .dashboard-grid {
        display: grid;
        grid-template-columns: repeat(auto-fit, minmax(280px, 1fr));
        gap: 20px;
        margin-top: 20px;
    }

    .dashboard-card {
        background-color: #f8f9fa;
        padding: 20px;
        border-radius: 12px;
        box-shadow: 0 2px 6px rgba(0,0,0,0.08);
        text-align: center;
        transition: transform 0.2s ease-in-out, box-shadow 0.3s ease-in-out;
    }

    .dashboard-card:hover {
        box-shadow: 0 4px 16px rgba(0, 0, 0, 0.15);
        transform: translateY(-3px);
    }

    .icon {
        margin-bottom: 10px;
        color: #6c757d;
    }

    .btn {
        margin-top: 10px;
        transition: box-shadow 0.3s ease-in-out;
    }

    .btn:hover {
        box-shadow: 0 4px 10px rgba(0, 0, 0, 0.15);
    }

    .btn-usuarios {
        background-color: #0d6efd;
        border-color: #0d6efd;
        color: white;
    }

    .btn-usuarios:hover {
        background-color: #0b5ed7;
        border-color: #0a58ca;
    }

    .btn-bitacora {
        background-color: #d94c4c;
        border-color: #d94c4c;
        color: white;
    }

    .btn-bitacora:hover {
        background-color: #bb2d3b;
        border-color: #b02a37;
    }

    .btn-disenos {
        background-color: #6f42c1;
        border-color: #6f42c1;
        color: white;
    }

    .btn-disenos:hover {
        background-color: #5a32a3;
        border-color: #522c96;
    }
</style>

<style>
        .dashboard-card.bienvenida {
        border-left: 5px solid #2856b7;
        border-right: 5px solid #2856b7;
        border-top: 5px solid #2856b7;
        border-bottom: 5px solid #2856b7;
    }

    .dashboard-card.bienvenida h3 {
        color: #0d6efd;
    }

    .dashboard-card.bienvenida p {
        font-size: large;
        color: #444;
    }

    .dashboard-card.full-span {
        grid-column: span 2;
    }

    @media (max-width: 768px) {
        .dashboard-card.full-span {
            grid-column: span 1;
        }
    }


    .btn-warning {
        color: #ffffff;
        background-color: #e9b722;
        border-color: #ffc107;
    }

</style>

<?php
require_once 'templates/footer.php'; // Pie de página común
?>
