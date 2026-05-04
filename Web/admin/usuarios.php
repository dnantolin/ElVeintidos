<?php
session_start();
require_once __DIR__ . '/../includes/db.php';
require_once __DIR__ . '/layout.php';

// Solo los administradores autenticados pueden acceder a esta pantalla.
if (!isset($_SESSION['usuario_id']) || strtolower(trim((string) ($_SESSION['usuario_rol'] ?? ''))) !== 'admin') {
    header("Location: login.php");
    exit;
}

$error = '';
$mensaje = '';

// Token CSRF propio de usuarios para proteger el alta de administradores.
if (empty($_SESSION['usuarios_csrf'])) {
    $_SESSION['usuarios_csrf'] = bin2hex(random_bytes(32));
}

// Gestiona el envío del formulario de creación de usuarios administradores.
if (($_SERVER['REQUEST_METHOD'] ?? '') === 'POST') {
    $token = $_POST['csrf_token'] ?? '';
    $nombre = trim($_POST['nombre_usuario'] ?? '');
    $password = $_POST['password'] ?? '';
    $email = trim($_POST['email'] ?? '');
    $rol = 'admin';

    if (!hash_equals($_SESSION['usuarios_csrf'], $token)) {
        $error = 'Formulario no válido. Recarga la página e inténtalo de nuevo.';
    } elseif ($nombre === '' || $email === '' || $password === '') {
        $error = 'Rellena todos los campos.';
    } elseif (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
        $error = 'El email no tiene un formato válido.';
    } else {
        // Comprueba antes de insertar para evitar emails duplicados.
        $stmt = $conn->prepare("SELECT id_usuario FROM usuarios WHERE email = ? LIMIT 1");

        if ($stmt) {
            $stmt->bind_param("s", $email);
            $stmt->execute();
            $usuarioExistente = $stmt->get_result()->fetch_assoc();

            if ($usuarioExistente) {
                $error = 'Ya existe un usuario con ese email.';
            } else {
                // Nunca se guarda la contraseña en claro: se almacena su hash.
                $passwordHash = password_hash($password, PASSWORD_DEFAULT);
                $insert = $conn->prepare(
                    "INSERT INTO usuarios (nombre_usuario, email, password_usuario, rol, creado_en)
                     VALUES (?, ?, ?, ?, NOW())"
                );

                if ($insert) {
                    $insert->bind_param("ssss", $nombre, $email, $passwordHash, $rol);

                    if ($insert->execute()) {
                        $mensaje = 'Usuario admin creado correctamente.';
                        $_SESSION['usuarios_csrf'] = bin2hex(random_bytes(32));
                    } else {
                        $error = 'No se pudo crear el usuario.';
                    }
                } else {
                    $error = 'No se pudo preparar el alta de usuario.';
                }
            }
        } else {
            $error = 'No se pudo comprobar si el email ya existe.';
        }
    }
}

// Carga la tabla de usuarios para mostrar el listado actualizado.
$usuarios = [];
$result = $conn->query("SELECT id_usuario, nombre_usuario, email, rol, creado_en FROM usuarios ORDER BY id_usuario ASC");

if ($result) {
    while ($row = $result->fetch_assoc()) {
        $usuarios[] = $row;
    }
}
?>
<!DOCTYPE html>
<html lang="es">
<?php adminHead('Usuarios | Panel'); ?>

<body class="admin-panel">
    <?php adminNavbar('usuarios'); ?>

    <main class="container admin-shell">
        <div class="d-flex flex-column flex-lg-row justify-content-between gap-3 mb-4">
            <div>
                <p class="text-uppercase text-danger fw-semibold small mb-2">Administración</p>
                <h1 class="display-6 mb-0">Usuarios</h1>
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
            <section class="col-12 col-lg-4">
                <div class="card border-0 shadow-sm">
                    <div class="card-body">
                        <h2 class="h5 mb-3">Crear administrador</h2>

                        <!-- Formulario para crear nuevos usuarios con rol administrador. -->
                        <form method="POST" class="vstack gap-3">
                            <input type="hidden" name="csrf_token" value="<?php echo htmlspecialchars($_SESSION['usuarios_csrf']); ?>">

                            <div>
                                <label for="nombre_usuario" class="form-label">Nombre</label>
                                <input id="nombre_usuario" class="form-control" type="text" name="nombre_usuario" required>
                            </div>

                            <div>
                                <label for="email" class="form-label">Email</label>
                                <input id="email" class="form-control" type="email" name="email" required>
                            </div>

                            <div>
                                <label for="password" class="form-label">Contraseña</label>
                                <input id="password" class="form-control" type="password" name="password" required>
                            </div>

                            <button class="btn btn-danger" type="submit">Crear admin</button>
                        </form>
                    </div>
                </div>
            </section>

            <section class="col-12 col-lg-8">
                <div class="card border-0 shadow-sm">
                    <div class="card-body">
                        <div class="d-flex justify-content-between align-items-center gap-3 mb-3">
                            <h2 class="h5 mb-0">Usuarios creados</h2>
                            <span class="badge text-bg-light border"><?php echo htmlspecialchars((string) count($usuarios)); ?> total</span>
                        </div>

                        <!-- Listado de usuarios registrados en la base de datos. -->
                        <div class="table-responsive">
                            <table class="table table-striped table-hover align-middle mb-0">
                                <thead class="table-light">
                                    <tr>
                                        <th scope="col">ID</th>
                                        <th scope="col">Nombre</th>
                                        <th scope="col">Email</th>
                                        <th scope="col">Rol</th>
                                        <th scope="col">Creado</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    <?php foreach ($usuarios as $usuario): ?>
                                        <tr>
                                            <td><?php echo htmlspecialchars($usuario['id_usuario']); ?></td>
                                            <td><?php echo htmlspecialchars($usuario['nombre_usuario']); ?></td>
                                            <td><?php echo htmlspecialchars($usuario['email']); ?></td>
                                            <td><span class="badge text-bg-dark"><?php echo htmlspecialchars($usuario['rol']); ?></span></td>
                                            <td><?php echo htmlspecialchars($usuario['creado_en']); ?></td>
                                        </tr>
                                    <?php endforeach; ?>
                                </tbody>
                            </table>
                        </div>
                    </div>
                </div>
            </section>
        </div>
    </main>

    <?php adminScripts(); ?>
</body>

</html>
