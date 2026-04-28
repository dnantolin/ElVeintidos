<?php
session_start();
require_once __DIR__ . '/../includes/db.php';

if (!isset($_SESSION['usuario_id']) || strtolower(trim((string) ($_SESSION['usuario_rol'] ?? ''))) !== 'admin') {
    header("Location: login.php");
    exit;
}

$error = '';
$mensaje = '';

if (empty($_SESSION['usuarios_csrf'])) {
    $_SESSION['usuarios_csrf'] = bin2hex(random_bytes(32));
}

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
        $stmt = $conn->prepare("SELECT id_usuario FROM usuarios WHERE email = ? LIMIT 1");

        if ($stmt) {
            $stmt->bind_param("s", $email);
            $stmt->execute();
            $usuarioExistente = $stmt->get_result()->fetch_assoc();

            if ($usuarioExistente) {
                $error = 'Ya existe un usuario con ese email.';
            } else {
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

<head>
    <meta charset="UTF-8">
    <title>Usuarios | Panel</title>
</head>

<body>
    <h1>Usuarios</h1>

    <p><a href="dashboard.php">Volver al panel</a></p>

    <?php if ($mensaje): ?>
        <p style="color:green;"><?php echo htmlspecialchars($mensaje); ?></p>
    <?php endif; ?>

    <?php if ($error): ?>
        <p style="color:red;"><?php echo htmlspecialchars($error); ?></p>
    <?php endif; ?>

    <form method="POST">
        <input type="hidden" name="csrf_token" value="<?php echo htmlspecialchars($_SESSION['usuarios_csrf']); ?>">

        <label>Nombre</label>
        <input type="text" name="nombre_usuario" required>

        <label>Email</label>
        <input type="email" name="email" required>

        <label>Contraseña</label>
        <input type="password" name="password" required>

        <button type="submit">Crear admin</button>
    </form>

    <h2>Usuarios creados</h2>

    <table border="1" cellpadding="8" cellspacing="0">
        <thead>
            <tr>
                <th>ID</th>
                <th>Nombre</th>
                <th>Email</th>
                <th>Rol</th>
                <th>Creado</th>
            </tr>
        </thead>
        <tbody>
            <?php foreach ($usuarios as $usuario): ?>
                <tr>
                    <td><?php echo htmlspecialchars($usuario['id_usuario']); ?></td>
                    <td><?php echo htmlspecialchars($usuario['nombre_usuario']); ?></td>
                    <td><?php echo htmlspecialchars($usuario['email']); ?></td>
                    <td><?php echo htmlspecialchars($usuario['rol']); ?></td>
                    <td><?php echo htmlspecialchars($usuario['creado_en']); ?></td>
                </tr>
            <?php endforeach; ?>
        </tbody>
    </table>
</body>

</html>