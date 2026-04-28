<?php
session_start();
require_once __DIR__ . '/../includes/db.php';

$error = '';

if (isset($_SESSION['usuario_id']) && strtolower(trim((string) ($_SESSION['usuario_rol'] ?? ''))) === 'admin') {
    header('Location: dashboard.php');
    exit;
}

if (($_SERVER['REQUEST_METHOD'] ?? '') === 'POST') {
    $email = trim($_POST['email'] ?? '');
    $password = $_POST['password'] ?? '';

    $sql = "SELECT id_usuario, nombre_usuario, password_usuario, rol FROM usuarios WHERE email = ? LIMIT 1";
    $stmt = $conn->prepare($sql);

    if ($stmt) {
        $stmt->bind_param("s", $email);
        $stmt->execute();

        $result = $stmt->get_result();
        $usuario = $result->fetch_assoc();
        $rol = strtolower(trim((string) ($usuario['rol'] ?? '')));

        if ($usuario && $rol === 'admin' && password_verify($password, $usuario['password_usuario'])) {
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

    $error = "Email o contraseña incorrectos";
}
?>

<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <title>Login panel</title>
</head>
<body>

<h1>Panel de administración</h1>

<?php if ($error): ?>
    <p style="color:red;"><?php echo htmlspecialchars($error); ?></p>
<?php endif; ?>

<form method="POST">
    <label>Email</label>
    <input type="email" name="email" required>

    <label>Contraseña</label>
    <input type="password" name="password" required>

    <button type="submit">Entrar</button>
</form>

</body>
</html>
