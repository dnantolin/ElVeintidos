<?php
session_start();
require_once __DIR__ . '/../includes/db.php';
require_once __DIR__ . '/layout.php';

// Control de acceso: solo los administradores pueden gestionar productos.
if (!isset($_SESSION['usuario_id']) || strtolower(trim((string) ($_SESSION['usuario_rol'] ?? ''))) !== 'admin') {
    header("Location: login.php");
    exit;
}

$error = '';
$mensaje = '';

// Token CSRF independiente para proteger altas, ediciones y borrados de productos.
if (empty($_SESSION['productos_csrf'])) {
    $_SESSION['productos_csrf'] = bin2hex(random_bytes(32));
}

// Unifica formatos de ruta para que la web pública y el panel usen referencias coherentes.
function normalizarRutaImagen(string $ruta): string
{
    $ruta = trim(str_replace('\\', '/', $ruta));

    if ($ruta === '') {
        return '';
    }

    if (preg_match('/^(https?:)?\/\//', $ruta)) {
        return $ruta;
    }

    if (str_starts_with($ruta, 'Web/images/')) {
        $ruta = './' . substr($ruta, 4);
    }

    if (str_starts_with($ruta, 'images/')) {
        $ruta = './' . $ruta;
    }

    if (str_starts_with($ruta, '/images/')) {
        $ruta = '.' . $ruta;
    }

    if (str_starts_with($ruta, './images/otros/')) {
        return './images/productos/otros/' . basename($ruta);
    }

    return $ruta;
}

// Convierte rutas públicas de imagen en rutas válidas desde la carpeta /admin.
function rutaImagenPanel(string $ruta): string
{
    $ruta = normalizarRutaImagen($ruta);

    if ($ruta === '' || preg_match('/^(https?:)?\/\//', $ruta)) {
        return $ruta;
    }

    if (str_starts_with($ruta, './')) {
        return '../' . substr($ruta, 2);
    }

    if (str_starts_with($ruta, '/')) {
        return '..' . $ruta;
    }

    return '../' . ltrim($ruta, '/');
}

// Comprueba la existencia de una columna antes de modificar la tabla.
function columnaProductoExiste(mysqli $conn, string $columna): bool
{
    $columna = $conn->real_escape_string($columna);
    $result = $conn->query("SHOW COLUMNS FROM productos LIKE '{$columna}'");

    return $result && $result->num_rows > 0;
}

// Añade la imagen secundaria si la instalación todavía usa una tabla antigua.
function asegurarCampoImagenHoverProducto(mysqli $conn): void
{
    if (columnaProductoExiste($conn, 'imagen_hover')) {
        return;
    }

    if (!$conn->query("ALTER TABLE productos ADD imagen_hover VARCHAR(255) NULL AFTER imagen")) {
        error_log('Error añadiendo imagen_hover a productos: ' . $conn->error);
    }
}

// Valores por defecto usados al crear un producto o limpiar el formulario.
function productoFormularioVacio(): array
{
    return [
        'id_producto' => 0,
        'id_categoria' => '',
        'nombre_producto' => '',
        'badge' => '',
        'tipo' => '',
        'descripcion' => '',
        'origen' => '',
        'imagen' => '',
        'imagen_hover' => '',
        'alt_imagen' => '',
        'activo' => 1,
        'orden_producto' => '',
    ];
}

// Calcula la siguiente posición de orden cuando se deja el campo vacío.
function obtenerSiguienteOrdenProducto(mysqli $conn): int
{
    $ordenResult = $conn->query("SELECT COALESCE(MAX(orden_producto), 0) + 1 AS siguiente FROM productos");
    $ordenRow = $ordenResult ? $ordenResult->fetch_assoc() : null;

    return (int) ($ordenRow['siguiente'] ?? 1);
}

// Recupera un producto para cargarlo en el formulario de edición.
function obtenerProductoPorId(mysqli $conn, int $idProducto): ?array
{
    $stmt = $conn->prepare(
        "SELECT id_producto, id_categoria, nombre_producto, badge, tipo, descripcion, origen, imagen, imagen_hover, alt_imagen, activo, orden_producto
         FROM productos
         WHERE id_producto = ?
         LIMIT 1"
    );

    if (!$stmt) {
        error_log('Error preparando consulta de producto: ' . $conn->error);
        return null;
    }

    $stmt->bind_param("i", $idProducto);
    $stmt->execute();
    $result = $stmt->get_result();
    $producto = $result ? $result->fetch_assoc() : null;
    $stmt->close();

    return $producto ?: null;
}

// Mantiene la tabla preparada para gestionar imagen normal e imagen hover.
asegurarCampoImagenHoverProducto($conn);

// Carga las categorías para el selector del formulario y para validar la categoría enviada.
$categorias = [];
$categoriasPorId = [];
$resultCategorias = $conn->query("SELECT id_categoria, nombre_categoria FROM categorias ORDER BY orden_categoria ASC, id_categoria ASC");

if ($resultCategorias) {
    while ($row = $resultCategorias->fetch_assoc()) {
        $categorias[] = $row;
        $categoriasPorId[(int) $row['id_categoria']] = $row;
    }
}

// Recorre la carpeta de imágenes para alimentar el datalist del formulario.
$imagenesDisponibles = [];
$imagenesDir = realpath(__DIR__ . '/../images');

if ($imagenesDir) {
    $iterator = new RecursiveIteratorIterator(new RecursiveDirectoryIterator($imagenesDir, FilesystemIterator::SKIP_DOTS));

    foreach ($iterator as $archivo) {
        if (!$archivo->isFile()) {
            continue;
        }

        $extension = strtolower($archivo->getExtension());

        if (!in_array($extension, ['png', 'jpg', 'jpeg', 'webp', 'gif', 'svg'], true)) {
            continue;
        }

        $rutaRelativa = str_replace('\\', '/', substr($archivo->getPathname(), strlen(realpath(__DIR__ . '/..')) + 1));
        $imagenesDisponibles[] = './' . $rutaRelativa;
    }

    sort($imagenesDisponibles);
}

$productoFormulario = productoFormularioVacio();
$modoEdicion = false;

// Procesa las acciones enviadas desde los formularios: crear, actualizar o eliminar.
if (($_SERVER['REQUEST_METHOD'] ?? '') === 'POST') {
    $token = $_POST['csrf_token'] ?? '';
    $accion = $_POST['accion'] ?? 'crear';
    $idProducto = (int) ($_POST['id_producto'] ?? 0);

    if (!hash_equals($_SESSION['productos_csrf'], $token)) {
        $error = 'Formulario no válido. Recarga la página e inténtalo de nuevo.';
    } elseif (!in_array($accion, ['crear', 'actualizar', 'eliminar'], true)) {
        $error = 'Acción no válida.';
    } elseif ($accion === 'eliminar') {
        if ($idProducto <= 0) {
            $error = 'Producto no válido.';
        } else {
            // El borrado se limita por id para afectar solo al producto solicitado.
            $delete = $conn->prepare("DELETE FROM productos WHERE id_producto = ? LIMIT 1");

            if ($delete) {
                $delete->bind_param("i", $idProducto);

                if ($delete->execute() && $delete->affected_rows > 0) {
                    $mensaje = 'Producto eliminado correctamente.';
                    $_SESSION['productos_csrf'] = bin2hex(random_bytes(32));
                } else {
                    $error = 'No se pudo eliminar el producto o ya no existe.';
                }

                $delete->close();
            } else {
                error_log('Error preparando borrado de producto: ' . $conn->error);
                $error = 'No se pudo preparar el borrado de producto.';
            }
        }
    } else {
        $idCategoria = (int) ($_POST['id_categoria'] ?? 0);
        $nombre = trim($_POST['nombre_producto'] ?? '');
        $badge = trim($_POST['badge'] ?? '');
        $tipo = trim($_POST['tipo'] ?? '');
        $descripcion = trim($_POST['descripcion'] ?? '');
        $origen = trim($_POST['origen'] ?? '');
        $imagen = normalizarRutaImagen($_POST['imagen'] ?? '');
        $imagenHover = normalizarRutaImagen($_POST['imagen_hover'] ?? '');
        $altImagen = trim($_POST['alt_imagen'] ?? '');
        $activo = isset($_POST['activo']) ? 1 : 0;
        $ordenProductoValor = trim($_POST['orden_producto'] ?? '');
        $ordenProducto = 0;

        // Conserva lo escrito para repintar el formulario si aparece algún error.
        $productoFormulario = [
            'id_producto' => $idProducto,
            'id_categoria' => $idCategoria,
            'nombre_producto' => $nombre,
            'badge' => $badge,
            'tipo' => $tipo,
            'descripcion' => $descripcion,
            'origen' => $origen,
            'imagen' => $imagen,
            'imagen_hover' => $imagenHover,
            'alt_imagen' => $altImagen,
            'activo' => $activo,
            'orden_producto' => $ordenProductoValor,
        ];
        $modoEdicion = $accion === 'actualizar';

        if ($accion === 'actualizar' && $idProducto <= 0) {
            $error = 'Producto no válido.';
        } elseif ($accion === 'actualizar' && !obtenerProductoPorId($conn, $idProducto)) {
            $error = 'El producto que quieres editar no existe.';
        } elseif (!isset($categoriasPorId[$idCategoria])) {
            $error = 'Selecciona una categoría válida.';
        } elseif ($nombre === '' || $descripcion === '' || $imagen === '') {
            $error = 'Rellena nombre, descripción e imagen.';
        } else {
            if ($altImagen === '') {
                // Si no se indica texto alternativo, se usa el nombre del producto.
                $altImagen = $nombre;
            }

            if ($ordenProductoValor === '') {
                $ordenProducto = obtenerSiguienteOrdenProducto($conn);
            } else {
                // El formulario manda texto; se convierte a entero antes de validar y guardar.
                $ordenProducto = (int) $ordenProductoValor;
            }

            if ($ordenProducto < 1) {
                $error = 'El orden debe ser mayor que cero.';
            }
        }

        if ($error === '') {
            $productoFormulario['alt_imagen'] = $altImagen;
            $productoFormulario['orden_producto'] = $ordenProducto;

            if ($accion === 'crear') {
                $insert = $conn->prepare(
                    "INSERT INTO productos
                        (id_categoria, nombre_producto, badge, tipo, descripcion, origen, imagen, imagen_hover, alt_imagen, activo, orden_producto, creado_en, actualizado_en)
                     VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, NOW(), NOW())"
                );

                if ($insert) {
                    $insert->bind_param(
                        "issssssssii",
                        $idCategoria,
                        $nombre,
                        $badge,
                        $tipo,
                        $descripcion,
                        $origen,
                        $imagen,
                        $imagenHover,
                        $altImagen,
                        $activo,
                        $ordenProducto
                    );

                    if ($insert->execute()) {
                        $mensaje = 'Producto creado correctamente.';
                        $_SESSION['productos_csrf'] = bin2hex(random_bytes(32));
                        $productoFormulario = productoFormularioVacio();
                    } else {
                        error_log('Error creando producto: ' . $insert->error);
                        $error = 'No se pudo crear el producto.';
                    }

                    $insert->close();
                } else {
                    error_log('Error preparando alta de producto: ' . $conn->error);
                    $error = 'No se pudo preparar el alta de producto.';
                }
            } else {
                $update = $conn->prepare(
                    "UPDATE productos
                     SET id_categoria = ?, nombre_producto = ?, badge = ?, tipo = ?, descripcion = ?, origen = ?, imagen = ?, imagen_hover = ?, alt_imagen = ?, activo = ?, orden_producto = ?, actualizado_en = NOW()
                     WHERE id_producto = ?
                     LIMIT 1"
                );

                if ($update) {
                    $update->bind_param(
                        "issssssssiii",
                        $idCategoria,
                        $nombre,
                        $badge,
                        $tipo,
                        $descripcion,
                        $origen,
                        $imagen,
                        $imagenHover,
                        $altImagen,
                        $activo,
                        $ordenProducto,
                        $idProducto
                    );

                    if ($update->execute()) {
                        $mensaje = 'Producto actualizado correctamente.';
                        $_SESSION['productos_csrf'] = bin2hex(random_bytes(32));
                        $productoFormulario = productoFormularioVacio();
                        $modoEdicion = false;
                    } else {
                        error_log('Error actualizando producto: ' . $update->error);
                        $error = 'No se pudo actualizar el producto.';
                    }

                    $update->close();
                } else {
                    error_log('Error preparando actualización de producto: ' . $conn->error);
                    $error = 'No se pudo preparar la actualización de producto.';
                }
            }
        }
    }
}

// Si se accede con ?editar=ID, el formulario pasa a modo edición.
if (($_SERVER['REQUEST_METHOD'] ?? '') !== 'POST') {
    $idProductoEditar = (int) ($_GET['editar'] ?? 0);

    if ($idProductoEditar > 0) {
        $productoEditando = obtenerProductoPorId($conn, $idProductoEditar);

        if ($productoEditando) {
            $productoFormulario = $productoEditando;
            $modoEdicion = true;
        } else {
            $error = 'Producto no encontrado.';
        }
    }
}

// Listado completo de productos con su categoría para la tabla del panel.
$productos = [];
$resultProductos = $conn->query(
    "SELECT p.id_producto, p.nombre_producto, p.badge, p.tipo, p.descripcion, p.origen, p.imagen, p.imagen_hover, p.alt_imagen, p.activo, p.orden_producto, p.actualizado_en, c.nombre_categoria
     FROM productos p
     LEFT JOIN categorias c ON c.id_categoria = p.id_categoria
     ORDER BY p.orden_producto ASC, p.id_producto ASC"
);

if ($resultProductos) {
    while ($row = $resultProductos->fetch_assoc()) {
        $productos[] = $row;
    }
}

$totalProductos = count($productos);
$totalActivos = 0;

// Cuenta activos e inactivos para mostrar los indicadores superiores.
foreach ($productos as $producto) {
    if ((int) ($producto['activo'] ?? 0) === 1) {
        $totalActivos++;
    }
}
?>
<!DOCTYPE html>
<html lang="es">
<?php adminHead('Productos | Panel'); ?>

<body class="admin-panel">
    <?php adminNavbar('productos'); ?>

    <main class="container-fluid admin-shell px-3 px-lg-4">
        <div class="d-flex flex-column flex-lg-row justify-content-between gap-3 mb-4">
            <div>
                <p class="text-uppercase text-danger fw-semibold small mb-2">Administración</p>
                <h1 class="display-6 mb-0">Productos</h1>
            </div>
            <div class="align-self-lg-end">
                <a class="btn btn-outline-secondary" href="dashboard.php">Volver al panel</a>
            </div>
        </div>

        <?php if ($mensaje): ?>
            <div class="alert alert-success" role="alert"><?php echo htmlspecialchars($mensaje); ?></div>
        <?php endif; ?>

        <?php if ($error): ?>
            <div class="alert alert-danger" role="alert"><?php echo htmlspecialchars($error); ?></div>
        <?php endif; ?>

        <section class="card border-0 shadow-sm mb-4">
            <div class="card-body">
                <div class="d-flex justify-content-between align-items-start gap-3 mb-3">
                    <h2 class="h5 mb-0"><?php echo $modoEdicion ? 'Editar producto' : 'Crear producto'; ?></h2>
                    <?php if ($modoEdicion): ?>
                        <span class="badge text-bg-warning">#<?php echo htmlspecialchars((string) ($productoFormulario['id_producto'] ?? '')); ?></span>
                    <?php endif; ?>
                </div>

                <!-- Formulario reutilizado para crear productos y editar el producto seleccionado. -->
                <form method="POST" action="productos.php" class="row g-3">
                    <input type="hidden" name="csrf_token" value="<?php echo htmlspecialchars($_SESSION['productos_csrf']); ?>">
                    <input type="hidden" name="accion" value="<?php echo $modoEdicion ? 'actualizar' : 'crear'; ?>">

                    <?php if ($modoEdicion): ?>
                        <input type="hidden" name="id_producto" value="<?php echo htmlspecialchars((string) ($productoFormulario['id_producto'] ?? '')); ?>">
                    <?php endif; ?>

                    <div class="col-12 col-md-6 col-xl-3">
                        <label for="id_categoria" class="form-label">Categoría</label>
                        <select id="id_categoria" class="form-select" name="id_categoria" required>
                            <option value="">Selecciona una categoría</option>
                            <?php foreach ($categorias as $categoria): ?>
                                <option value="<?php echo htmlspecialchars((string) $categoria['id_categoria']); ?>" <?php echo (int) ($productoFormulario['id_categoria'] ?? 0) === (int) $categoria['id_categoria'] ? 'selected' : ''; ?>>
                                    <?php echo htmlspecialchars((string) $categoria['nombre_categoria']); ?>
                                </option>
                            <?php endforeach; ?>
                        </select>
                    </div>

                    <div class="col-12 col-md-6 col-xl-3">
                        <label for="nombre_producto" class="form-label">Nombre</label>
                        <input id="nombre_producto" class="form-control" type="text" name="nombre_producto" value="<?php echo htmlspecialchars((string) ($productoFormulario['nombre_producto'] ?? '')); ?>" required>
                    </div>

                    <div class="col-12 col-md-6 col-xl-3">
                        <label for="badge" class="form-label">Badge</label>
                        <input id="badge" class="form-control" type="text" name="badge" value="<?php echo htmlspecialchars((string) ($productoFormulario['badge'] ?? '')); ?>" placeholder="PREMIUM, ARTESANO, D.O...">
                    </div>

                    <div class="col-12 col-md-6 col-xl-3">
                        <label for="tipo" class="form-label">Tipo</label>
                        <input id="tipo" class="form-control" type="text" name="tipo" value="<?php echo htmlspecialchars((string) ($productoFormulario['tipo'] ?? '')); ?>" placeholder="JAMONES, QUESOS, EMBUTIDOS...">
                    </div>

                    <div class="col-12 col-lg-8">
                        <label for="descripcion" class="form-label">Descripción</label>
                        <textarea id="descripcion" class="form-control" name="descripcion" rows="5" required><?php echo htmlspecialchars((string) ($productoFormulario['descripcion'] ?? '')); ?></textarea>
                    </div>

                    <div class="col-12 col-lg-4">
                        <div class="row g-3">
                            <div class="col-12">
                                <label for="origen" class="form-label">Origen</label>
                                <input id="origen" class="form-control" type="text" name="origen" value="<?php echo htmlspecialchars((string) ($productoFormulario['origen'] ?? '')); ?>" placeholder="D.O. GUIJUELO, CUENCA...">
                            </div>

                            <div class="col-12">
                                <label for="alt_imagen" class="form-label">Texto alternativo de imagen</label>
                                <input id="alt_imagen" class="form-control" type="text" name="alt_imagen" value="<?php echo htmlspecialchars((string) ($productoFormulario['alt_imagen'] ?? '')); ?>" placeholder="Si lo dejas vacío, se usará el nombre">
                            </div>
                        </div>
                    </div>

                    <div class="col-12 col-md-6">
                        <label for="imagen" class="form-label">Imagen</label>
                        <input id="imagen" class="form-control" type="text" name="imagen" list="imagenes-producto" value="<?php echo htmlspecialchars((string) ($productoFormulario['imagen'] ?? '')); ?>" placeholder="./images/productos/jamones/prod01.png" required>
                    </div>

                    <div class="col-12 col-md-6">
                        <label for="imagen_hover" class="form-label">Imagen hover</label>
                        <input id="imagen_hover" class="form-control" type="text" name="imagen_hover" list="imagenes-producto" value="<?php echo htmlspecialchars((string) ($productoFormulario['imagen_hover'] ?? '')); ?>" placeholder="./images/productos/jamones/producto-plato.png">
                    </div>

                    <!-- Sugerencias con las imágenes disponibles dentro de Web/images. -->
                    <datalist id="imagenes-producto">
                        <?php foreach ($imagenesDisponibles as $imagenDisponible): ?>
                            <option value="<?php echo htmlspecialchars($imagenDisponible); ?>"></option>
                        <?php endforeach; ?>
                    </datalist>

                    <div class="col-12 col-md-4 col-xl-2">
                        <label for="orden_producto" class="form-label">Orden</label>
                        <input id="orden_producto" class="form-control" type="number" name="orden_producto" min="1" value="<?php echo htmlspecialchars((string) ($productoFormulario['orden_producto'] ?? '')); ?>" placeholder="Automático">
                    </div>

                    <div class="col-12 col-md-4 col-xl-2 d-flex align-items-end">
                        <div class="form-check form-switch mb-2">
                            <input id="activo" class="form-check-input" type="checkbox" role="switch" name="activo" value="1" <?php echo ((int) ($productoFormulario['activo'] ?? 0)) === 1 ? 'checked' : ''; ?>>
                            <label class="form-check-label" for="activo">Producto activo</label>
                        </div>
                    </div>

                    <div class="col-12 d-flex flex-wrap gap-2">
                        <button class="btn btn-danger" type="submit"><?php echo $modoEdicion ? 'Guardar cambios' : 'Crear producto'; ?></button>

                        <?php if ($modoEdicion): ?>
                            <a class="btn btn-outline-secondary" href="productos.php">Cancelar edición</a>
                        <?php endif; ?>
                    </div>
                </form>
            </div>
        </section>

        <section class="card border-0 shadow-sm">
            <div class="card-body">
                <div class="d-flex flex-column flex-lg-row justify-content-between align-items-lg-center gap-3 mb-3">
                    <h2 class="h5 mb-0">Productos creados</h2>
                    <div class="d-flex flex-wrap gap-2">
                        <span class="badge text-bg-light border">Total: <?php echo htmlspecialchars((string) $totalProductos); ?></span>
                        <span class="badge text-bg-success">Activos: <?php echo htmlspecialchars((string) $totalActivos); ?></span>
                        <span class="badge text-bg-secondary">Inactivos: <?php echo htmlspecialchars((string) ($totalProductos - $totalActivos)); ?></span>
                    </div>
                </div>

                <!-- Tabla de productos con previsualización de imágenes y acciones. -->
                <?php if (empty($productos)): ?>
                    <div class="alert alert-secondary mb-0" role="alert">No hay productos creados todavía.</div>
                <?php else: ?>
                    <div class="table-responsive">
                        <table class="table table-striped table-hover align-middle mb-0">
                            <thead class="table-light">
                                <tr>
                                    <th scope="col">ID</th>
                                    <th scope="col">Orden</th>
                                    <th scope="col">Imagen</th>
                                    <th scope="col">Imagen hover</th>
                                    <th scope="col">Alt imagen</th>
                                    <th scope="col">Producto</th>
                                    <th scope="col">Categoría</th>
                                    <th scope="col">Tipo</th>
                                    <th scope="col">Badge</th>
                                    <th scope="col">Origen</th>
                                    <th scope="col">Estado</th>
                                    <th scope="col">Actualizado</th>
                                    <th scope="col">Acciones</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php foreach ($productos as $producto): ?>
                                    <?php
                                    // Variables preparadas para simplificar la salida de cada fila.
                                    $idProductoTabla = (int) ($producto['id_producto'] ?? 0);
                                    $imagenPanel = rutaImagenPanel((string) ($producto['imagen'] ?? ''));
                                    $imagenHoverPanel = rutaImagenPanel((string) ($producto['imagen_hover'] ?? ''));
                                    $altImagen = (string) (($producto['alt_imagen'] ?? '') ?: ($producto['nombre_producto'] ?? 'Producto'));
                                    $activo = ((int) ($producto['activo'] ?? 0)) === 1;
                                    ?>
                                    <tr>
                                        <td><?php echo htmlspecialchars((string) $idProductoTabla); ?></td>
                                        <td><?php echo htmlspecialchars((string) ($producto['orden_producto'] ?? '')); ?></td>
                                        <td>
                                            <?php if ($imagenPanel !== ''): ?>
                                                <img class="admin-table-image rounded border" src="<?php echo htmlspecialchars($imagenPanel); ?>" alt="<?php echo htmlspecialchars($altImagen); ?>">
                                                <small class="admin-table-path d-block text-secondary text-break mt-1"><?php echo htmlspecialchars((string) ($producto['imagen'] ?? '')); ?></small>
                                            <?php else: ?>
                                                <span class="text-secondary">Sin imagen</span>
                                            <?php endif; ?>
                                        </td>
                                        <td>
                                            <?php if ($imagenHoverPanel !== ''): ?>
                                                <img class="admin-table-image rounded border" src="<?php echo htmlspecialchars($imagenHoverPanel); ?>" alt="">
                                                <small class="admin-table-path d-block text-secondary text-break mt-1"><?php echo htmlspecialchars((string) ($producto['imagen_hover'] ?? '')); ?></small>
                                            <?php else: ?>
                                                <span class="text-secondary">Sin imagen hover</span>
                                            <?php endif; ?>
                                        </td>
                                        <td><?php echo htmlspecialchars($altImagen); ?></td>
                                        <td class="admin-description-cell">
                                            <strong><?php echo htmlspecialchars((string) ($producto['nombre_producto'] ?? '')); ?></strong>
                                            <small class="d-block text-secondary mt-1"><?php echo nl2br(htmlspecialchars((string) ($producto['descripcion'] ?? ''))); ?></small>
                                        </td>
                                        <td><?php echo htmlspecialchars((string) ($producto['nombre_categoria'] ?? 'Sin categoría')); ?></td>
                                        <td><?php echo htmlspecialchars((string) ($producto['tipo'] ?? '')); ?></td>
                                        <td>
                                            <?php if ((string) ($producto['badge'] ?? '') !== ''): ?>
                                                <span class="badge text-bg-light border"><?php echo htmlspecialchars((string) ($producto['badge'] ?? '')); ?></span>
                                            <?php endif; ?>
                                        </td>
                                        <td><?php echo htmlspecialchars((string) ($producto['origen'] ?? '')); ?></td>
                                        <td>
                                            <span class="badge <?php echo $activo ? 'text-bg-success' : 'text-bg-secondary'; ?>"><?php echo $activo ? 'Activo' : 'Inactivo'; ?></span>
                                        </td>
                                        <td><?php echo htmlspecialchars((string) ($producto['actualizado_en'] ?? '')); ?></td>
                                        <td class="admin-actions">
                                            <div class="d-flex flex-wrap gap-2">
                                                <a class="btn btn-sm btn-outline-primary" href="productos.php?editar=<?php echo htmlspecialchars((string) $idProductoTabla); ?>">Editar</a>
                                                <form method="POST" action="productos.php" onsubmit="return confirm('¿Seguro que quieres eliminar este producto?');">
                                                    <input type="hidden" name="csrf_token" value="<?php echo htmlspecialchars($_SESSION['productos_csrf']); ?>">
                                                    <input type="hidden" name="accion" value="eliminar">
                                                    <input type="hidden" name="id_producto" value="<?php echo htmlspecialchars((string) $idProductoTabla); ?>">
                                                    <button class="btn btn-sm btn-outline-danger" type="submit">Eliminar</button>
                                                </form>
                                            </div>
                                        </td>
                                    </tr>
                                <?php endforeach; ?>
                            </tbody>
                        </table>
                    </div>
                <?php endif; ?>
            </div>
        </section>
    </main>

    <?php adminScripts(); ?>
</body>

</html>
