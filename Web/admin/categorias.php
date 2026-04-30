<?php
session_start();
require_once __DIR__ . '/../includes/db.php';

if (!isset($_SESSION['usuario_id']) || strtolower(trim((string) ($_SESSION['usuario_rol'] ?? ''))) !== 'admin') {
    header("Location: login.php");
    exit;
}

$error = '';
$mensaje = '';

if (empty($_SESSION['categorias_csrf'])) {
    $_SESSION['categorias_csrf'] = bin2hex(random_bytes(32));
}

$temasCategoria = [
    'light' => 'Fondo claro',
    'red' => 'Fondo rojo',
    'light compact' => 'Fondo claro compacto',
];

function normalizarTemaCategoriaAdmin(string $tema): string
{
    $tema = trim(strtolower($tema));
    $temasPermitidos = ['light', 'red', 'light compact'];

    return in_array($tema, $temasPermitidos, true) ? $tema : 'light';
}

function columnaCategoriaExisteAdmin(mysqli $conn, string $columna): bool
{
    $columna = $conn->real_escape_string($columna);
    $result = $conn->query("SHOW COLUMNS FROM categorias LIKE '{$columna}'");

    return $result && $result->num_rows > 0;
}

function asegurarCampoTemaCategoria(mysqli $conn): void
{
    if (columnaCategoriaExisteAdmin($conn, 'tema_categoria')) {
        return;
    }

    if (!$conn->query("ALTER TABLE categorias ADD tema_categoria VARCHAR(30) NOT NULL DEFAULT 'light' AFTER orden_categoria")) {
        error_log('Error añadiendo tema_categoria a categorias: ' . $conn->error);
        return;
    }

    $conn->query("UPDATE categorias SET tema_categoria = 'red' WHERE LOWER(nombre_categoria) LIKE '%queso%'");
    $conn->query("UPDATE categorias SET tema_categoria = 'light compact' WHERE LOWER(nombre_categoria) LIKE '%otro%'");
}

function asegurarCampoDescripcionCategoria(mysqli $conn): void
{
    if (columnaCategoriaExisteAdmin($conn, 'descripcion_categoria')) {
        return;
    }

    if (!$conn->query("ALTER TABLE categorias ADD descripcion_categoria TEXT NULL AFTER nombre_categoria")) {
        error_log('Error añadiendo descripcion_categoria a categorias: ' . $conn->error);
        return;
    }

    $conn->query("UPDATE categorias SET descripcion_categoria = 'Trabajamos jamón ibérico puro en todas sus variedades, siempre de máxima calidad. Seleccionamos cada pieza en origen para ofrecer producto con sabor, aroma y corte excelentes.' WHERE LOWER(nombre_categoria) LIKE '%jam%'");
    $conn->query("UPDATE categorias SET descripcion_categoria = 'Una selección cuidada de quesos artesanos con denominación de origen, nacionales e internacionales, con carácter y personalidad. Trabajamos con queseros de confianza para garantizar calidad real.' WHERE LOWER(nombre_categoria) LIKE '%queso%'");
    $conn->query("UPDATE categorias SET descripcion_categoria = 'Completamos nuestra selección con productos ibéricos y especialidades de calidad. Siempre con el mismo criterio: producto que merece la pena.' WHERE LOWER(nombre_categoria) LIKE '%otro%'");
}

function categoriaFormularioVacio(): array
{
    return [
        'id_categoria' => 0,
        'nombre_categoria' => '',
        'descripcion_categoria' => '',
        'orden_categoria' => '',
        'tema_categoria' => 'light',
    ];
}

function obtenerSiguienteOrdenCategoria(mysqli $conn): int
{
    $ordenResult = $conn->query("SELECT COALESCE(MAX(orden_categoria), 0) + 1 AS siguiente FROM categorias");
    $ordenRow = $ordenResult ? $ordenResult->fetch_assoc() : null;

    return (int) ($ordenRow['siguiente'] ?? 1);
}

function obtenerCategoriaPorId(mysqli $conn, int $idCategoria): ?array
{
    $stmt = $conn->prepare(
        "SELECT id_categoria, nombre_categoria, descripcion_categoria, orden_categoria, tema_categoria
         FROM categorias
         WHERE id_categoria = ?
         LIMIT 1"
    );

    if (!$stmt) {
        error_log('Error preparando consulta de categoría: ' . $conn->error);
        return null;
    }

    $stmt->bind_param("i", $idCategoria);
    $stmt->execute();
    $result = $stmt->get_result();
    $categoria = $result ? $result->fetch_assoc() : null;
    $stmt->close();

    return $categoria ?: null;
}

function existeCategoriaConNombre(mysqli $conn, string $nombre, int $idIgnorar = 0): bool
{
    $stmt = $conn->prepare(
        "SELECT id_categoria
         FROM categorias
         WHERE nombre_categoria = ? AND id_categoria <> ?
         LIMIT 1"
    );

    if (!$stmt) {
        error_log('Error preparando comprobación de categoría: ' . $conn->error);
        return false;
    }

    $stmt->bind_param("si", $nombre, $idIgnorar);
    $stmt->execute();
    $result = $stmt->get_result();
    $existe = $result && $result->fetch_assoc();
    $stmt->close();

    return (bool) $existe;
}

function contarProductosPorCategoria(mysqli $conn, int $idCategoria): int
{
    $stmt = $conn->prepare("SELECT COUNT(*) AS total FROM productos WHERE id_categoria = ?");

    if (!$stmt) {
        error_log('Error preparando conteo de productos por categoría: ' . $conn->error);
        return 0;
    }

    $stmt->bind_param("i", $idCategoria);
    $stmt->execute();
    $result = $stmt->get_result();
    $row = $result ? $result->fetch_assoc() : null;
    $stmt->close();

    return (int) ($row['total'] ?? 0);
}

asegurarCampoTemaCategoria($conn);
asegurarCampoDescripcionCategoria($conn);

$categoriaFormulario = categoriaFormularioVacio();
$modoEdicion = false;

if (($_SERVER['REQUEST_METHOD'] ?? '') === 'POST') {
    $token = $_POST['csrf_token'] ?? '';
    $accion = $_POST['accion'] ?? 'crear';
    $idCategoria = (int) ($_POST['id_categoria'] ?? 0);

    if (!hash_equals($_SESSION['categorias_csrf'], $token)) {
        $error = 'Formulario no válido. Recarga la página e inténtalo de nuevo.';
    } elseif (!in_array($accion, ['crear', 'actualizar', 'eliminar'], true)) {
        $error = 'Acción no válida.';
    } elseif ($accion === 'eliminar') {
        if ($idCategoria <= 0) {
            $error = 'Categoría no válida.';
        } elseif (contarProductosPorCategoria($conn, $idCategoria) > 0) {
            $error = 'No puedes eliminar una categoría con productos asociados.';
        } else {
            $delete = $conn->prepare("DELETE FROM categorias WHERE id_categoria = ? LIMIT 1");

            if ($delete) {
                $delete->bind_param("i", $idCategoria);

                if ($delete->execute() && $delete->affected_rows > 0) {
                    $mensaje = 'Categoría eliminada correctamente.';
                    $_SESSION['categorias_csrf'] = bin2hex(random_bytes(32));
                } else {
                    $error = 'No se pudo eliminar la categoría o ya no existe.';
                }

                $delete->close();
            } else {
                error_log('Error preparando borrado de categoría: ' . $conn->error);
                $error = 'No se pudo preparar el borrado de categoría.';
            }
        }
    } else {
        $nombre = trim($_POST['nombre_categoria'] ?? '');
        $descripcion = trim($_POST['descripcion_categoria'] ?? '');
        $ordenCategoriaValor = trim($_POST['orden_categoria'] ?? '');
        $temaCategoria = normalizarTemaCategoriaAdmin($_POST['tema_categoria'] ?? 'light');
        $ordenCategoria = 0;

        $categoriaFormulario = [
            'id_categoria' => $idCategoria,
            'nombre_categoria' => $nombre,
            'descripcion_categoria' => $descripcion,
            'orden_categoria' => $ordenCategoriaValor,
            'tema_categoria' => $temaCategoria,
        ];
        $modoEdicion = $accion === 'actualizar';

        if ($accion === 'actualizar' && $idCategoria <= 0) {
            $error = 'Categoría no válida.';
        } elseif ($accion === 'actualizar' && !obtenerCategoriaPorId($conn, $idCategoria)) {
            $error = 'La categoría que quieres editar no existe.';
        } elseif ($nombre === '') {
            $error = 'Rellena el nombre de la categoría.';
        } elseif (existeCategoriaConNombre($conn, $nombre, $accion === 'actualizar' ? $idCategoria : 0)) {
            $error = 'Ya existe una categoría con ese nombre.';
        } else {
            if ($ordenCategoriaValor === '') {
                $ordenCategoria = obtenerSiguienteOrdenCategoria($conn);
            } else {
                $ordenCategoria = (int) $ordenCategoriaValor;
            }

            if ($ordenCategoria < 1) {
                $error = 'El orden debe ser mayor que cero.';
            }
        }

        if ($error === '') {
            $categoriaFormulario['orden_categoria'] = $ordenCategoria;

            if ($accion === 'crear') {
                $insert = $conn->prepare(
                    "INSERT INTO categorias (nombre_categoria, descripcion_categoria, orden_categoria, tema_categoria)
                     VALUES (?, ?, ?, ?)"
                );

                if ($insert) {
                    $insert->bind_param("ssis", $nombre, $descripcion, $ordenCategoria, $temaCategoria);

                    if ($insert->execute()) {
                        $mensaje = 'Categoría creada correctamente.';
                        $_SESSION['categorias_csrf'] = bin2hex(random_bytes(32));
                        $categoriaFormulario = categoriaFormularioVacio();
                    } else {
                        error_log('Error creando categoría: ' . $insert->error);
                        $error = 'No se pudo crear la categoría.';
                    }

                    $insert->close();
                } else {
                    error_log('Error preparando alta de categoría: ' . $conn->error);
                    $error = 'No se pudo preparar el alta de categoría.';
                }
            } else {
                $update = $conn->prepare(
                    "UPDATE categorias
                     SET nombre_categoria = ?, descripcion_categoria = ?, orden_categoria = ?, tema_categoria = ?
                     WHERE id_categoria = ?
                     LIMIT 1"
                );

                if ($update) {
                    $update->bind_param("ssisi", $nombre, $descripcion, $ordenCategoria, $temaCategoria, $idCategoria);

                    if ($update->execute()) {
                        $mensaje = 'Categoría actualizada correctamente.';
                        $_SESSION['categorias_csrf'] = bin2hex(random_bytes(32));
                        $categoriaFormulario = categoriaFormularioVacio();
                        $modoEdicion = false;
                    } else {
                        error_log('Error actualizando categoría: ' . $update->error);
                        $error = 'No se pudo actualizar la categoría.';
                    }

                    $update->close();
                } else {
                    error_log('Error preparando actualización de categoría: ' . $conn->error);
                    $error = 'No se pudo preparar la actualización de categoría.';
                }
            }
        }
    }
}

if (($_SERVER['REQUEST_METHOD'] ?? '') !== 'POST') {
    $idCategoriaEditar = (int) ($_GET['editar'] ?? 0);

    if ($idCategoriaEditar > 0) {
        $categoriaEditando = obtenerCategoriaPorId($conn, $idCategoriaEditar);

        if ($categoriaEditando) {
            $categoriaFormulario = $categoriaEditando;
            $modoEdicion = true;
        } else {
            $error = 'Categoría no encontrada.';
        }
    }
}

$categorias = [];
$resultCategorias = $conn->query(
    "SELECT c.id_categoria, c.nombre_categoria, c.descripcion_categoria, c.orden_categoria, c.tema_categoria, COUNT(p.id_producto) AS total_productos
     FROM categorias c
     LEFT JOIN productos p ON p.id_categoria = c.id_categoria
     GROUP BY c.id_categoria, c.nombre_categoria, c.descripcion_categoria, c.orden_categoria, c.tema_categoria
     ORDER BY c.orden_categoria ASC, c.id_categoria ASC"
);

if ($resultCategorias) {
    while ($row = $resultCategorias->fetch_assoc()) {
        $categorias[] = $row;
    }
}

$totalCategorias = count($categorias);
?>
<!DOCTYPE html>
<html lang="es">

<head>
    <meta charset="UTF-8">
    <title>Categorías | Panel</title>
</head>

<body>
    <h1>Categorías</h1>

    <p><a href="dashboard.php">Volver al panel</a></p>

    <?php if ($mensaje): ?>
        <p style="color:green;"><?php echo htmlspecialchars($mensaje); ?></p>
    <?php endif; ?>

    <?php if ($error): ?>
        <p style="color:red;"><?php echo htmlspecialchars($error); ?></p>
    <?php endif; ?>

    <h2><?php echo $modoEdicion ? 'Editar categoría' : 'Crear categoría'; ?></h2>

    <?php if ($modoEdicion): ?>
        <p>Editando categoría #<?php echo htmlspecialchars((string) ($categoriaFormulario['id_categoria'] ?? '')); ?></p>
    <?php endif; ?>

    <form method="POST" action="categorias.php">
        <input type="hidden" name="csrf_token" value="<?php echo htmlspecialchars($_SESSION['categorias_csrf']); ?>">
        <input type="hidden" name="accion" value="<?php echo $modoEdicion ? 'actualizar' : 'crear'; ?>">

        <?php if ($modoEdicion): ?>
            <input type="hidden" name="id_categoria" value="<?php echo htmlspecialchars((string) ($categoriaFormulario['id_categoria'] ?? '')); ?>">
        <?php endif; ?>

        <label>Nombre</label>
        <input type="text" name="nombre_categoria" value="<?php echo htmlspecialchars((string) ($categoriaFormulario['nombre_categoria'] ?? '')); ?>" required>

        <label>Descripción de la sección</label>
        <textarea name="descripcion_categoria" rows="5" placeholder="Texto que aparecerá bajo el título de esta sección"><?php echo htmlspecialchars((string) ($categoriaFormulario['descripcion_categoria'] ?? '')); ?></textarea>

        <label>Orden</label>
        <input type="number" name="orden_categoria" min="1" value="<?php echo htmlspecialchars((string) ($categoriaFormulario['orden_categoria'] ?? '')); ?>" placeholder="Automático si lo dejas vacío">

        <label>Color de fondo</label>
        <select name="tema_categoria" required>
            <?php foreach ($temasCategoria as $temaValor => $temaLabel): ?>
                <option value="<?php echo htmlspecialchars($temaValor); ?>" <?php echo normalizarTemaCategoriaAdmin((string) ($categoriaFormulario['tema_categoria'] ?? 'light')) === $temaValor ? 'selected' : ''; ?>>
                    <?php echo htmlspecialchars($temaLabel); ?>
                </option>
            <?php endforeach; ?>
        </select>

        <button type="submit"><?php echo $modoEdicion ? 'Guardar cambios' : 'Crear categoría'; ?></button>

        <?php if ($modoEdicion): ?>
            <a href="categorias.php">Cancelar edición</a>
        <?php endif; ?>
    </form>

    <h2>Categorías creadas</h2>

    <p>Total: <?php echo htmlspecialchars((string) $totalCategorias); ?></p>

    <?php if (empty($categorias)): ?>
        <p>No hay categorías creadas todavía.</p>
    <?php else: ?>
        <table border="1" cellpadding="8" cellspacing="0">
            <thead>
                <tr>
                    <th>ID</th>
                    <th>Orden</th>
                    <th>Nombre</th>
                    <th>Descripción</th>
                    <th>Color de fondo</th>
                    <th>Productos</th>
                    <th>Acciones</th>
                </tr>
            </thead>
            <tbody>
                <?php foreach ($categorias as $categoria): ?>
                    <?php
                    $idCategoriaTabla = (int) ($categoria['id_categoria'] ?? 0);
                    $totalProductos = (int) ($categoria['total_productos'] ?? 0);
                    ?>
                    <tr>
                        <td><?php echo htmlspecialchars((string) $idCategoriaTabla); ?></td>
                        <td><?php echo htmlspecialchars((string) ($categoria['orden_categoria'] ?? '')); ?></td>
                        <td><?php echo htmlspecialchars((string) ($categoria['nombre_categoria'] ?? '')); ?></td>
                        <td><?php echo nl2br(htmlspecialchars((string) ($categoria['descripcion_categoria'] ?? ''))); ?></td>
                        <td><?php echo htmlspecialchars($temasCategoria[normalizarTemaCategoriaAdmin((string) ($categoria['tema_categoria'] ?? 'light'))] ?? 'Fondo claro'); ?></td>
                        <td><?php echo htmlspecialchars((string) $totalProductos); ?></td>
                        <td>
                            <a href="categorias.php?editar=<?php echo htmlspecialchars((string) $idCategoriaTabla); ?>">Editar</a>
                            <form method="POST" action="categorias.php" style="display:inline;" onsubmit="return confirm('¿Seguro que quieres eliminar esta categoría?');">
                                <input type="hidden" name="csrf_token" value="<?php echo htmlspecialchars($_SESSION['categorias_csrf']); ?>">
                                <input type="hidden" name="accion" value="eliminar">
                                <input type="hidden" name="id_categoria" value="<?php echo htmlspecialchars((string) $idCategoriaTabla); ?>">
                                <button type="submit" <?php echo $totalProductos > 0 ? 'disabled' : ''; ?>>Eliminar</button>
                            </form>
                            <?php if ($totalProductos > 0): ?>
                                <small>No se puede eliminar con productos</small>
                            <?php endif; ?>
                        </td>
                    </tr>
                <?php endforeach; ?>
            </tbody>
        </table>
    <?php endif; ?>
</body>

</html>
