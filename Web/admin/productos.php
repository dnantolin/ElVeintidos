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

if (($_SERVER['REQUEST_METHOD'] ?? '') === 'POST') {
    $token = $_POST['csrf_token'] ?? '';
    $idCategoria = (int) ($_POST['id_categoria'] ?? 0);
    $nombre = trim($_POST['nombre_producto'] ?? '');
    $badge = trim($_POST['badge'] ?? '');
    $tipo = trim($_POST['tipo'] ?? '');
    $descripcion = trim($_POST['descripcion'] ?? '');
    $origen = trim($_POST['origen'] ?? '');
    $imagen = normalizarRutaImagen($_POST['imagen'] ?? '');
    $altImagen = trim($_POST['alt_imagen'] ?? '');
    $activo = isset($_POST['activo']) ? 1 : 0;
    $ordenProducto = trim($_POST['orden_producto'] ?? '');

    if (!hash_equals($_SESSION['productos_csrf'], $token)) {
        $error = 'Formulario no válido. Recarga la página e inténtalo de nuevo.';
    } elseif (!isset($categoriasPorId[$idCategoria])) {
        $error = 'Selecciona una categoría válida.';
    } elseif ($nombre === '' || $descripcion === '' || $imagen === '') {
        $error = 'Rellena nombre, descripción e imagen.';
    } else {
        if ($altImagen === '') {
            $altImagen = $nombre;
        }

        if ($ordenProducto === '') {
            $ordenResult = $conn->query("SELECT COALESCE(MAX(orden_producto), 0) + 1 AS siguiente FROM productos");
            $ordenRow = $ordenResult ? $ordenResult->fetch_assoc() : null;
            $ordenProducto = (int) ($ordenRow['siguiente'] ?? 1);
        } else {
            $ordenProducto = (int) $ordenProducto;
        }

        $insert = $conn->prepare(
            "INSERT INTO productos
                (id_categoria, nombre_producto, badge, tipo, descripcion, origen, imagen, alt_imagen, activo, orden_producto, creado_en, actualizado_en)
             VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, NOW(), NOW())"
        );

        if ($insert) {
            $insert->bind_param(
                "isssssssii",
                $idCategoria,
                $nombre,
                $badge,
                $tipo,
                $descripcion,
                $origen,
                $imagen,
                $altImagen,
                $activo,
                $ordenProducto
            );

            if ($insert->execute()) {
                $mensaje = 'Producto creado correctamente.';
                $_SESSION['productos_csrf'] = bin2hex(random_bytes(32));
            } else {
                error_log('Error creando producto: ' . $insert->error);
                $error = 'No se pudo crear el producto.';
            }

            $insert->close();
        } else {
            error_log('Error preparando alta de producto: ' . $conn->error);
            $error = 'No se pudo preparar el alta de producto.';
        }
    }
}

$productos = [];
$resultProductos = $conn->query(
    "SELECT p.id_producto, p.nombre_producto, p.badge, p.tipo, p.origen, p.imagen, p.activo, p.orden_producto, c.nombre_categoria
     FROM productos p
     LEFT JOIN categorias c ON c.id_categoria = p.id_categoria
     ORDER BY p.orden_producto ASC, p.id_producto ASC"
);

if ($resultProductos) {
    while ($row = $resultProductos->fetch_assoc()) {
        $productos[] = $row;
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

    <form method="POST">
        <input type="hidden" name="csrf_token" value="<?php echo htmlspecialchars($_SESSION['productos_csrf']); ?>">

        <label>Categoría</label>
        <select name="id_categoria" required>
            <option value="">Selecciona una categoría</option>
            <?php foreach ($categorias as $categoria): ?>
                <option value="<?php echo htmlspecialchars((string) $categoria['id_categoria']); ?>">
                    <?php echo htmlspecialchars((string) $categoria['nombre_categoria']); ?>
                </option>
            <?php endforeach; ?>
        </select>

        <label>Nombre</label>
        <input type="text" name="nombre_producto" required>

        <label>Badge</label>
        <input type="text" name="badge" placeholder="PREMIUM, ARTESANO, D.O...">

        <label>Tipo</label>
        <input type="text" name="tipo" placeholder="JAMONES, QUESOS, EMBUTIDOS...">

        <label>Descripción</label>
        <textarea name="descripcion" rows="5" required></textarea>

        <label>Origen</label>
        <input type="text" name="origen" placeholder="D.O. GUIJUELO, CUENCA...">

        <label>Imagen</label>
        <input type="text" name="imagen" list="imagenes-producto" placeholder="./images/productos/jamones/prod01.png" required>
        <datalist id="imagenes-producto">
            <?php foreach ($imagenesDisponibles as $imagenDisponible): ?>
                <option value="<?php echo htmlspecialchars($imagenDisponible); ?>"></option>
            <?php endforeach; ?>
        </datalist>

        <label>Texto alternativo de imagen</label>
        <input type="text" name="alt_imagen" placeholder="Si lo dejas vacío, se usará el nombre">

        <label>Orden</label>
        <input type="number" name="orden_producto" min="1" placeholder="Automático si lo dejas vacío">

        <label>
            <input type="checkbox" name="activo" value="1" checked>
            Producto activo
        </label>

        <button type="submit">Crear producto</button>
    </form>

    <h2>Productos creados</h2>

    <table border="1" cellpadding="8" cellspacing="0">
        <thead>
            <tr>
                <th>Orden</th>
                <th>Nombre</th>
                <th>Categoría</th>
                <th>Tipo</th>
                <th>Badge</th>
                <th>Origen</th>
                <th>Imagen</th>
                <th>Activo</th>
            </tr>
        </thead>
        <tbody>
            <?php foreach ($productos as $producto): ?>
                <tr>
                    <td><?php echo htmlspecialchars((string) ($producto['orden_producto'] ?? '')); ?></td>
                    <td><?php echo htmlspecialchars((string) ($producto['nombre_producto'] ?? '')); ?></td>
                    <td><?php echo htmlspecialchars((string) ($producto['nombre_categoria'] ?? '')); ?></td>
                    <td><?php echo htmlspecialchars((string) ($producto['tipo'] ?? '')); ?></td>
                    <td><?php echo htmlspecialchars((string) ($producto['badge'] ?? '')); ?></td>
                    <td><?php echo htmlspecialchars((string) ($producto['origen'] ?? '')); ?></td>
                    <td><?php echo htmlspecialchars((string) ($producto['imagen'] ?? '')); ?></td>
                    <td><?php echo ((int) ($producto['activo'] ?? 0)) === 1 ? 'Sí' : 'No'; ?></td>
                </tr>
            <?php endforeach; ?>
        </tbody>
    </table>
</body>

</html>
