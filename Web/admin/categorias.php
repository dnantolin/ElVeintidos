<?php
session_start();
require_once __DIR__ . '/../includes/db.php';
require_once __DIR__ . '/layout.php';

// Impide el acceso a cualquier usuario que no tenga sesión de administrador.
if (!isset($_SESSION['usuario_id']) || strtolower(trim((string) ($_SESSION['usuario_rol'] ?? ''))) !== 'admin') {
    header("Location: login.php");
    exit;
}

$error = '';
$mensaje = '';

// Token CSRF independiente para proteger las acciones de categorías.
if (empty($_SESSION['categorias_csrf'])) {
    $_SESSION['categorias_csrf'] = bin2hex(random_bytes(32));
}

// Opciones de tema que luego se guardan en la categoría y se usan en la web pública.
$temasCategoria = [
    'light' => 'Fondo claro',
    'red' => 'Fondo rojo',
    'light compact' => 'Fondo claro compacto',
];

// Asegura que el tema recibido esté dentro de los valores permitidos.
function normalizarTemaCategoriaAdmin(string $tema): string
{
    $tema = trim(strtolower($tema));
    $temasPermitidos = ['light', 'red', 'light compact'];

    return in_array($tema, $temasPermitidos, true) ? $tema : 'light';
}

// Comprueba si una columna existe antes de intentar crearla.
function columnaCategoriaExisteAdmin(mysqli $conn, string $columna): bool
{
    $columna = $conn->real_escape_string($columna);
    $result = $conn->query("SHOW COLUMNS FROM categorias LIKE '{$columna}'");

    return $result && $result->num_rows > 0;
}

// Añade el campo de tema si la base de datos todavía no lo tiene.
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

// Añade el campo de descripción y rellena textos iniciales para categorías existentes.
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

// Valores por defecto para mantener el formulario estable al crear o limpiar datos.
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

// Calcula el siguiente orden disponible cuando el administrador deja el campo vacío.
function obtenerSiguienteOrdenCategoria(mysqli $conn): int
{
    $ordenResult = $conn->query("SELECT COALESCE(MAX(orden_categoria), 0) + 1 AS siguiente FROM categorias");
    $ordenRow = $ordenResult ? $ordenResult->fetch_assoc() : null;

    return (int) ($ordenRow['siguiente'] ?? 1);
}

// Recupera una categoría concreta para cargar sus datos en modo edición.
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

// Evita crear dos categorías con el mismo nombre; al editar ignora la propia categoría.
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

// Se usa antes de borrar para no eliminar categorías con productos asociados.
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

// Mantiene la base de datos compatible aunque falten columnas añadidas después.
asegurarCampoTemaCategoria($conn);
asegurarCampoDescripcionCategoria($conn);

$categoriaFormulario = categoriaFormularioVacio();
$modoEdicion = false;

// Procesa crear, actualizar o eliminar categorías según la acción enviada.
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
            // Bloquea el borrado para no dejar productos apuntando a una categoría inexistente.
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

        // Si hay errores de validación, estos datos permiten repintar el formulario con lo escrito.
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
                // El formulario envía texto; aquí se fuerza a número antes de guardar.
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

// Si se llega por GET con ?editar=ID, carga esa categoría en el formulario.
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

// Listado principal con contador de productos por categoría.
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
<?php adminHead('Categorías | Panel'); ?>

<body class="admin-panel">
    <?php adminNavbar('categorias'); ?>

    <main class="container-fluid admin-shell px-3 px-lg-4">
        <div class="d-flex flex-column flex-lg-row justify-content-between gap-3 mb-4">
            <div>
                <p class="text-uppercase text-danger fw-semibold small mb-2">Administración</p>
                <h1 class="display-6 mb-0">Categorías</h1>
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

        <div class="row g-4">
            <section class="col-12 col-xl-4">
                <div class="card border-0 shadow-sm">
                    <div class="card-body">
                        <div class="d-flex justify-content-between align-items-start gap-3 mb-3">
                            <h2 class="h5 mb-0"><?php echo $modoEdicion ? 'Editar categoría' : 'Crear categoría'; ?></h2>
                            <?php if ($modoEdicion): ?>
                                <span class="badge text-bg-warning">#<?php echo htmlspecialchars((string) ($categoriaFormulario['id_categoria'] ?? '')); ?></span>
                            <?php endif; ?>
                        </div>

                        <!-- Formulario reutilizado para crear y editar categorías. -->
                        <form method="POST" action="categorias.php" class="vstack gap-3">
                            <input type="hidden" name="csrf_token" value="<?php echo htmlspecialchars($_SESSION['categorias_csrf']); ?>">
                            <input type="hidden" name="accion" value="<?php echo $modoEdicion ? 'actualizar' : 'crear'; ?>">

                            <?php if ($modoEdicion): ?>
                                <input type="hidden" name="id_categoria" value="<?php echo htmlspecialchars((string) ($categoriaFormulario['id_categoria'] ?? '')); ?>">
                            <?php endif; ?>

                            <div>
                                <label for="nombre_categoria" class="form-label">Nombre</label>
                                <input id="nombre_categoria" class="form-control" type="text" name="nombre_categoria" value="<?php echo htmlspecialchars((string) ($categoriaFormulario['nombre_categoria'] ?? '')); ?>" required>
                            </div>

                            <div>
                                <label for="descripcion_categoria" class="form-label">Descripción de la sección</label>
                                <textarea id="descripcion_categoria" class="form-control" name="descripcion_categoria" rows="5" placeholder="Texto que aparecerá bajo el título de esta sección"><?php echo htmlspecialchars((string) ($categoriaFormulario['descripcion_categoria'] ?? '')); ?></textarea>
                            </div>

                            <div>
                                <label for="orden_categoria" class="form-label">Orden</label>
                                <input id="orden_categoria" class="form-control" type="number" name="orden_categoria" min="1" value="<?php echo htmlspecialchars((string) ($categoriaFormulario['orden_categoria'] ?? '')); ?>" placeholder="Automático si lo dejas vacío">
                            </div>

                            <div>
                                <label for="tema_categoria" class="form-label">Color de fondo</label>
                                <select id="tema_categoria" class="form-select" name="tema_categoria" required>
                                    <?php foreach ($temasCategoria as $temaValor => $temaLabel): ?>
                                        <option value="<?php echo htmlspecialchars($temaValor); ?>" <?php echo normalizarTemaCategoriaAdmin((string) ($categoriaFormulario['tema_categoria'] ?? 'light')) === $temaValor ? 'selected' : ''; ?>>
                                            <?php echo htmlspecialchars($temaLabel); ?>
                                        </option>
                                    <?php endforeach; ?>
                                </select>
                            </div>

                            <div class="d-flex flex-wrap gap-2">
                                <button class="btn btn-danger" type="submit"><?php echo $modoEdicion ? 'Guardar cambios' : 'Crear categoría'; ?></button>

                                <?php if ($modoEdicion): ?>
                                    <a class="btn btn-outline-secondary" href="categorias.php">Cancelar edición</a>
                                <?php endif; ?>
                            </div>
                        </form>
                    </div>
                </div>
            </section>

            <section class="col-12 col-xl-8">
                <div class="card border-0 shadow-sm">
                    <div class="card-body">
                        <div class="d-flex justify-content-between align-items-center gap-3 mb-3">
                            <h2 class="h5 mb-0">Categorías creadas</h2>
                            <span class="badge text-bg-light border"><?php echo htmlspecialchars((string) $totalCategorias); ?> total</span>
                        </div>

                        <!-- Tabla de categorías con acciones de edición y borrado. -->
                        <?php if (empty($categorias)): ?>
                            <div class="alert alert-secondary mb-0" role="alert">No hay categorías creadas todavía.</div>
                        <?php else: ?>
                            <div class="table-responsive">
                                <table class="table table-striped table-hover align-middle mb-0">
                                    <thead class="table-light">
                                        <tr>
                                            <th scope="col">ID</th>
                                            <th scope="col">Orden</th>
                                            <th scope="col">Nombre</th>
                                            <th scope="col">Descripción</th>
                                            <th scope="col">Color de fondo</th>
                                            <th scope="col">Productos</th>
                                            <th scope="col">Acciones</th>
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
                                                <td class="fw-semibold"><?php echo htmlspecialchars((string) ($categoria['nombre_categoria'] ?? '')); ?></td>
                                                <td class="admin-description-cell text-secondary small"><?php echo nl2br(htmlspecialchars((string) ($categoria['descripcion_categoria'] ?? ''))); ?></td>
                                                <td><?php echo htmlspecialchars($temasCategoria[normalizarTemaCategoriaAdmin((string) ($categoria['tema_categoria'] ?? 'light'))] ?? 'Fondo claro'); ?></td>
                                                <td><span class="badge text-bg-light border"><?php echo htmlspecialchars((string) $totalProductos); ?></span></td>
                                                <td class="admin-actions">
                                                    <div class="d-flex flex-wrap gap-2">
                                                        <a class="btn btn-sm btn-outline-primary" href="categorias.php?editar=<?php echo htmlspecialchars((string) $idCategoriaTabla); ?>">Editar</a>
                                                        <form method="POST" action="categorias.php" onsubmit="return confirm('¿Seguro que quieres eliminar esta categoría?');">
                                                            <input type="hidden" name="csrf_token" value="<?php echo htmlspecialchars($_SESSION['categorias_csrf']); ?>">
                                                            <input type="hidden" name="accion" value="eliminar">
                                                            <input type="hidden" name="id_categoria" value="<?php echo htmlspecialchars((string) $idCategoriaTabla); ?>">
                                                            <button class="btn btn-sm btn-outline-danger" type="submit" <?php echo $totalProductos > 0 ? 'disabled' : ''; ?>>Eliminar</button>
                                                        </form>
                                                    </div>
                                                    <?php if ($totalProductos > 0): ?>
                                                        <small class="text-secondary d-block mt-1">No se puede eliminar con productos</small>
                                                    <?php endif; ?>
                                                </td>
                                            </tr>
                                        <?php endforeach; ?>
                                    </tbody>
                                </table>
                            </div>
                        <?php endif; ?>
                    </div>
                </div>
            </section>
        </div>
    </main>

    <?php adminScripts(); ?>
</body>

</html>
