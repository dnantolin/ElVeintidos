<?php

// Genera la etiqueta <head> común para todas las páginas del panel de administración.
function adminHead(string $title): void
{
    // Evita que el título recibido pueda romper el HTML o inyectar código.
    $safeTitle = htmlspecialchars($title, ENT_QUOTES, 'UTF-8');
    ?>
    <head>
        <meta charset="UTF-8">
        <meta name="viewport" content="width=device-width, initial-scale=1">
        <title><?php echo $safeTitle; ?></title>
        <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
        <link rel="stylesheet" href="admin.css">
    </head>
    <?php
}

// Dibuja la barra de navegación del panel y resalta la sección activa.
function adminNavbar(string $active = ''): void
{
    // En este arreglo se centralizan los enlaces visibles del menú superior.
    $items = [
        'dashboard' => ['href' => 'dashboard.php', 'label' => 'Panel'],
        'productos' => ['href' => 'productos.php', 'label' => 'Productos'],
        'categorias' => ['href' => 'categorias.php', 'label' => 'Categorías'],
        'usuarios' => ['href' => 'usuarios.php', 'label' => 'Usuarios'],
    ];
    ?>
    <nav class="navbar navbar-expand-lg bg-white border-bottom shadow-sm sticky-top">
        <div class="container-fluid px-3 px-lg-4">
            <a class="navbar-brand fw-semibold admin-navbar-logo" href="dashboard.php">El Veintidós</a>
            <button class="navbar-toggler" type="button" data-bs-toggle="collapse" data-bs-target="#admin-navbar" aria-controls="admin-navbar" aria-expanded="false" aria-label="Abrir navegación">
                <span class="navbar-toggler-icon"></span>
            </button>

            <div class="collapse navbar-collapse" id="admin-navbar">
                <ul class="navbar-nav me-auto mb-2 mb-lg-0">
                    <?php foreach ($items as $key => $item): ?>
                        <?php // Compara la clave del enlace con la sección actual para aplicar estilos de activo. ?>
                        <?php $isActive = $active === $key; ?>
                        <li class="nav-item">
                            <a class="nav-link <?php echo $isActive ? 'active fw-semibold' : ''; ?>" href="<?php echo htmlspecialchars($item['href']); ?>" <?php echo $isActive ? 'aria-current="page"' : ''; ?>>
                                <?php echo htmlspecialchars($item['label']); ?>
                            </a>
                        </li>
                    <?php endforeach; ?>
                </ul>
                <a class="btn btn-outline-danger btn-sm" href="logout.php">Cerrar sesión</a>
            </div>
        </div>
    </nav>
    <?php
}

// Carga los scripts comunes necesarios para los componentes interactivos de Bootstrap.
function adminScripts(): void
{
    ?>
    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>
    <?php
}
