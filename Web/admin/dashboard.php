<?php
session_start();

if (!isset($_SESSION['usuario_id']) || strtolower(trim((string) ($_SESSION['usuario_rol'] ?? ''))) !== 'admin') {
    header("Location: login.php");
    exit;
}

$usuarioNombre = $_SESSION['usuario_nombre'] ?? 'Administrador';
?>

<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <title>Panel</title>
</head>
<body>

<h1>Bienvenido al panel</h1>

<p>Hola, <?php echo htmlspecialchars($usuarioNombre); ?></p>

<p><a href="productos.php">Gestionar productos</a></p>
<p><a href="categorias.php">Gestionar categorías</a></p>
<p><a href="usuarios.php">Gestionar usuarios</a></p>

<a href="logout.php">Cerrar sesión</a>

</body>
</html>
