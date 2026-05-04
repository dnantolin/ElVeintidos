<?php
session_start();
require_once __DIR__ . '/../includes/db.php';
require_once __DIR__ . '/layout.php';

$error = '';

// Si ya existe una sesión de administrador, no hace falta volver a pedir login.
if (isset($_SESSION['usuario_id']) && strtolower(trim((string) ($_SESSION['usuario_rol'] ?? ''))) === 'admin') {
    header('Location: dashboard.php');
    exit;
}

// Procesa las credenciales enviadas desde el formulario.
if (($_SERVER['REQUEST_METHOD'] ?? '') === 'POST') {
    $email = trim($_POST['email'] ?? '');
    $password = $_POST['password'] ?? '';

    // Busca el usuario por email usando una consulta preparada para evitar inyección SQL.
    $sql = "SELECT id_usuario, nombre_usuario, password_usuario, rol FROM usuarios WHERE email = ? LIMIT 1";
    $stmt = $conn->prepare($sql);

    if ($stmt) {
        $stmt->bind_param("s", $email);
        $stmt->execute();

        $result = $stmt->get_result();
        $usuario = $result->fetch_assoc();
        $rol = strtolower(trim((string) ($usuario['rol'] ?? '')));

        // Solo permite entrar a usuarios administradores con contraseña válida.
        if ($usuario && $rol === 'admin' && password_verify($password, $usuario['password_usuario'])) {
            // Cambia el identificador de sesión después del login para reducir riesgos de fijación de sesión.
            session_regenerate_id(true);

            $_SESSION['usuario_id'] = $usuario['id_usuario'];
            $_SESSION['usuario_nombre'] = $usuario['nombre_usuario'];
            $_SESSION['usuario_rol'] = $usuario['rol'];

            header("Location: dashboard.php");
            exit;
        }
    } else {
        error_log('Error preparando login admin: ' . $conn->error);
    }

    // Se muestra un mensaje genérico para no revelar si falló el email o la contraseña.
    $error = "Email o contraseña incorrectos";
}
?>

<!DOCTYPE html>
<html lang="es">
<?php adminHead('Login panel'); ?>

<body class="admin-login">
    <main class="card border-0 shadow-sm admin-login__card">
        <div class="card-body p-4 p-sm-5">
            <p class="text-uppercase text-danger fw-semibold small mb-2">El Veintidós</p>
            <h1 class="h3 mb-4">Panel de administración</h1>

            <?php if ($error): ?>
                <div class="alert alert-danger" role="alert"><?php echo htmlspecialchars($error); ?></div>
            <?php endif; ?>

            <form method="POST" class="vstack gap-3">
                <div>
                    <label for="email" class="form-label">Email</label>
                    <input id="email" class="form-control" type="email" name="email" required autocomplete="email">
                </div>

                <div>
                    <label for="password" class="form-label">Contraseña</label>
                    <input id="password" class="form-control" type="password" name="password" required autocomplete="current-password">
                </div>

                <button class="btn btn-danger w-100" type="submit">Entrar</button>
            </form>
        </div>
    </main>

    <?php adminScripts(); ?>

</body>
</html>
