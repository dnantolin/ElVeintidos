<?php
session_start();
require_once __DIR__ . '/layout.php';

// Protege el panel: cualquier usuario no administrador vuelve al formulario de login.
if (!isset($_SESSION['usuario_id']) || strtolower(trim((string) ($_SESSION['usuario_rol'] ?? ''))) !== 'admin') {
    header("Location: login.php");
    exit;
}

// Nombre usado en el saludo; si no existe en sesión, se muestra un valor por defecto.
$usuarioNombre = $_SESSION['usuario_nombre'] ?? 'Administrador';
?>

<!DOCTYPE html>
<html lang="es">
<?php adminHead('Panel'); ?>

<body class="admin-panel">
<?php adminNavbar('dashboard'); ?>

<main class="container admin-shell">
    <div class="d-flex flex-column flex-lg-row justify-content-between gap-3 mb-4">
        <div>
            <p class="text-uppercase text-danger fw-semibold small mb-2">Administración</p>
            <h1 class="display-6 mb-1">Bienvenido al panel</h1>
            <p class="text-secondary mb-0">Hola, <?php echo htmlspecialchars($usuarioNombre); ?></p>
        </div>
        <div class="align-self-lg-end">
            <a class="btn btn-outline-danger" href="logout.php">Cerrar sesión</a>
        </div>
    </div>

    <div class="row g-3">
        <!-- Accesos rápidos a las zonas principales de administración. -->
        <div class="col-12 col-md-4">
            <a class="card admin-card-link text-decoration-none text-reset border-0 shadow-sm h-100" href="productos.php">
                <div class="card-body d-flex flex-column">
                    <span class="badge text-bg-danger align-self-start mb-3">Catálogo</span>
                    <h2 class="h5">Gestionar productos</h2>
                    <p class="text-secondary mb-0 mt-auto">Alta, edición, imágenes y estado de cada producto.</p>
                </div>
            </a>
        </div>

        <div class="col-12 col-md-4">
            <a class="card admin-card-link text-decoration-none text-reset border-0 shadow-sm h-100" href="categorias.php">
                <div class="card-body d-flex flex-column">
                    <span class="badge text-bg-secondary align-self-start mb-3">Secciones</span>
                    <h2 class="h5">Gestionar categorías</h2>
                    <p class="text-secondary mb-0 mt-auto">Orden, descripción y tema visual de las secciones.</p>
                </div>
            </a>
        </div>

        <div class="col-12 col-md-4">
            <a class="card admin-card-link text-decoration-none text-reset border-0 shadow-sm h-100" href="usuarios.php">
                <div class="card-body d-flex flex-column">
                    <span class="badge text-bg-dark align-self-start mb-3">Equipo</span>
                    <h2 class="h5">Gestionar usuarios</h2>
                    <p class="text-secondary mb-0 mt-auto">Crea y revisa usuarios administradores.</p>
                </div>
            </a>
        </div>
    </div>
</main>

<?php adminScripts(); ?>

</body>
</html>
