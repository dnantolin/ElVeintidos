<?php
session_start();
require_once __DIR__ . '/../includes/db.php';

if (!isset($_SESSION['usuario_id']) || strtolower(trim((string) ($_SESSION['usuario_rol'] ?? ''))) !== 'admin') {
    header("Location: login.php");
    exit;
}

$error = '';
$mensaje = '';

if (empty($_SESSION['productos_csrf'])) {
    $_SESSION['productos_csrf'] = bin2hex(random_bytes(32));
}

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

function columnaProductoExiste(mysqli $conn, string $columna): bool
{
    $columna = $conn->real_escape_string($columna);
    $result = $conn->query("SHOW COLUMNS FROM productos LIKE '{$columna}'");

    return $result && $result->num_rows > 0;
}

function asegurarCampoImagenHoverProducto(mysqli $conn): void
{
    if (columnaProductoExiste($conn, 'imagen_hover')) {
        return;
    }

    if (!$conn->query("ALTER TABLE productos ADD imagen_hover VARCHAR(255) NULL AFTER imagen")) {
        error_log('Error añadiendo imagen_hover a productos: ' . $conn->error);
    }
}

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

function obtenerSiguienteOrdenProducto(mysqli $conn): int
{
    $ordenResult = $conn->query("SELECT COALESCE(MAX(orden_producto), 0) + 1 AS siguiente FROM productos");
    $ordenRow = $ordenResult ? $ordenResult->fetch_assoc() : null;

    return (int) ($ordenRow['siguiente'] ?? 1);
}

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

asegurarCampoImagenHoverProducto($conn);

$categorias = [];
$categoriasPorId = [];
$resultCategorias = $conn->query("SELECT id_categoria, nombre_categoria FROM categorias ORDER BY orden_categoria ASC, id_categoria ASC");

if ($resultCategorias) {
    while ($row = $resultCategorias->fetch_assoc()) {
        $categorias[] = $row;
        $categoriasPorId[(int) $row['id_categoria']] = $row;
    }
}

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
                $altImagen = $nombre;
            }

            if ($ordenProductoValor === '') {
                $ordenProducto = obtenerSiguienteOrdenProducto($conn);
            } else {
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

foreach ($productos as $producto) {
    if ((int) ($producto['activo'] ?? 0) === 1) {
        $totalActivos++;
    }
}
?>
<!DOCTYPE html>
<html lang="es">

<head>
    <meta charset="UTF-8">
    <title>Productos | Panel</title>
</head>

<body>
    <h1>Productos</h1>

    <p><a href="dashboard.php">Volver al panel</a></p>

    <?php if ($mensaje): ?>
        <p style="color:green;"><?php echo htmlspecialchars($mensaje); ?></p>
    <?php endif; ?>

    <?php if ($error): ?>
        <p style="color:red;"><?php echo htmlspecialchars($error); ?></p>
    <?php endif; ?>

    <h2><?php echo $modoEdicion ? 'Editar producto' : 'Crear producto'; ?></h2>

    <?php if ($modoEdicion): ?>
        <p>Editando producto #<?php echo htmlspecialchars((string) ($productoFormulario['id_producto'] ?? '')); ?></p>
    <?php endif; ?>

    <form method="POST" action="productos.php">
        <input type="hidden" name="csrf_token" value="<?php echo htmlspecialchars($_SESSION['productos_csrf']); ?>">
        <input type="hidden" name="accion" value="<?php echo $modoEdicion ? 'actualizar' : 'crear'; ?>">

        <?php if ($modoEdicion): ?>
            <input type="hidden" name="id_producto" value="<?php echo htmlspecialchars((string) ($productoFormulario['id_producto'] ?? '')); ?>">
        <?php endif; ?>

        <label>Categoría</label>
        <select name="id_categoria" required>
            <option value="">Selecciona una categoría</option>
            <?php foreach ($categorias as $categoria): ?>
                <option value="<?php echo htmlspecialchars((string) $categoria['id_categoria']); ?>" <?php echo (int) ($productoFormulario['id_categoria'] ?? 0) === (int) $categoria['id_categoria'] ? 'selected' : ''; ?>>
                    <?php echo htmlspecialchars((string) $categoria['nombre_categoria']); ?>
                </option>
            <?php endforeach; ?>
        </select>

        <label>Nombre</label>
        <input type="text" name="nombre_producto" value="<?php echo htmlspecialchars((string) ($productoFormulario['nombre_producto'] ?? '')); ?>" required>

        <label>Badge</label>
        <input type="text" name="badge" value="<?php echo htmlspecialchars((string) ($productoFormulario['badge'] ?? '')); ?>" placeholder="PREMIUM, ARTESANO, D.O...">

        <label>Tipo</label>
        <input type="text" name="tipo" value="<?php echo htmlspecialchars((string) ($productoFormulario['tipo'] ?? '')); ?>" placeholder="JAMONES, QUESOS, EMBUTIDOS...">

        <label>Descripción</label>
        <textarea name="descripcion" rows="5" required><?php echo htmlspecialchars((string) ($productoFormulario['descripcion'] ?? '')); ?></textarea>

        <label>Origen</label>
        <input type="text" name="origen" value="<?php echo htmlspecialchars((string) ($productoFormulario['origen'] ?? '')); ?>" placeholder="D.O. GUIJUELO, CUENCA...">

        <label>Imagen</label>
        <input type="text" name="imagen" list="imagenes-producto" value="<?php echo htmlspecialchars((string) ($productoFormulario['imagen'] ?? '')); ?>" placeholder="./images/productos/jamones/prod01.png" required>

        <label>Imagen hover</label>
        <input type="text" name="imagen_hover" list="imagenes-producto" value="<?php echo htmlspecialchars((string) ($productoFormulario['imagen_hover'] ?? '')); ?>" placeholder="./images/productos/jamones/producto-plato.png">

        <datalist id="imagenes-producto">
            <?php foreach ($imagenesDisponibles as $imagenDisponible): ?>
                <option value="<?php echo htmlspecialchars($imagenDisponible); ?>"></option>
            <?php endforeach; ?>
        </datalist>

        <label>Texto alternativo de imagen</label>
        <input type="text" name="alt_imagen" value="<?php echo htmlspecialchars((string) ($productoFormulario['alt_imagen'] ?? '')); ?>" placeholder="Si lo dejas vacío, se usará el nombre">

        <label>Orden</label>
        <input type="number" name="orden_producto" min="1" value="<?php echo htmlspecialchars((string) ($productoFormulario['orden_producto'] ?? '')); ?>" placeholder="Automático si lo dejas vacío">

        <label>
            <input type="checkbox" name="activo" value="1" <?php echo ((int) ($productoFormulario['activo'] ?? 0)) === 1 ? 'checked' : ''; ?>>
            Producto activo
        </label>

        <button type="submit"><?php echo $modoEdicion ? 'Guardar cambios' : 'Crear producto'; ?></button>

        <?php if ($modoEdicion): ?>
            <a href="productos.php">Cancelar edición</a>
        <?php endif; ?>
    </form>

    <h2>Productos creados</h2>

    <p>
        Total: <?php echo htmlspecialchars((string) $totalProductos); ?> |
        Activos: <?php echo htmlspecialchars((string) $totalActivos); ?> |
        Inactivos: <?php echo htmlspecialchars((string) ($totalProductos - $totalActivos)); ?>
    </p>

    <?php if (empty($productos)): ?>
        <p>No hay productos creados todavía.</p>
    <?php else: ?>
        <table border="1" cellpadding="8" cellspacing="0">
            <thead>
                <tr>
                    <th>ID</th>
                    <th>Orden</th>
                    <th>Imagen</th>
                    <th>Imagen hover</th>
                    <th>Alt imagen</th>
                    <th>Producto</th>
                    <th>Categoría</th>
                    <th>Tipo</th>
                    <th>Badge</th>
                    <th>Origen</th>
                    <th>Estado</th>
                    <th>Actualizado</th>
                    <th>Acciones</th>
                </tr>
            </thead>
            <tbody>
                <?php foreach ($productos as $producto): ?>
                    <?php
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
                                <img src="<?php echo htmlspecialchars($imagenPanel); ?>" alt="<?php echo htmlspecialchars($altImagen); ?>" width="72" height="72" style="object-fit:cover;">
                                <br>
                                <small><?php echo htmlspecialchars((string) ($producto['imagen'] ?? '')); ?></small>
                            <?php else: ?>
                                Sin imagen
                            <?php endif; ?>
                        </td>
                        <td>
                            <?php if ($imagenHoverPanel !== ''): ?>
                                <img src="<?php echo htmlspecialchars($imagenHoverPanel); ?>" alt="" width="72" height="72" style="object-fit:cover;">
                                <br>
                                <small><?php echo htmlspecialchars((string) ($producto['imagen_hover'] ?? '')); ?></small>
                            <?php else: ?>
                                Sin imagen hover
                            <?php endif; ?>
                        </td>
                        <td><?php echo htmlspecialchars($altImagen); ?></td>
                        <td>
                            <strong><?php echo htmlspecialchars((string) ($producto['nombre_producto'] ?? '')); ?></strong>
                            <br>
                            <small><?php echo nl2br(htmlspecialchars((string) ($producto['descripcion'] ?? ''))); ?></small>
                        </td>
                        <td><?php echo htmlspecialchars((string) ($producto['nombre_categoria'] ?? 'Sin categoría')); ?></td>
                        <td><?php echo htmlspecialchars((string) ($producto['tipo'] ?? '')); ?></td>
                        <td><?php echo htmlspecialchars((string) ($producto['badge'] ?? '')); ?></td>
                        <td><?php echo htmlspecialchars((string) ($producto['origen'] ?? '')); ?></td>
                        <td><?php echo $activo ? 'Activo' : 'Inactivo'; ?></td>
                        <td><?php echo htmlspecialchars((string) ($producto['actualizado_en'] ?? '')); ?></td>
                        <td>
                            <a href="productos.php?editar=<?php echo htmlspecialchars((string) $idProductoTabla); ?>">Editar</a>
                            <form method="POST" action="productos.php" style="display:inline;" onsubmit="return confirm('¿Seguro que quieres eliminar este producto?');">
                                <input type="hidden" name="csrf_token" value="<?php echo htmlspecialchars($_SESSION['productos_csrf']); ?>">
                                <input type="hidden" name="accion" value="eliminar">
                                <input type="hidden" name="id_producto" value="<?php echo htmlspecialchars((string) $idProductoTabla); ?>">
                                <button type="submit">Eliminar</button>
                            </form>
                        </td>
                    </tr>
                <?php endforeach; ?>
            </tbody>
        </table>
    <?php endif; ?>
</body>

</html>
