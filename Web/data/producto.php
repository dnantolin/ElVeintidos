
<?php
require_once __DIR__ . '/../includes/db.php';

$sql = "SELECT * FROM productos WHERE activo = 1 ORDER BY orden_producto ASC";
$result = $conn->query($sql);

$productosPorSeccion = [];

$categorias = [
    1 => 'productos',
    2 => 'quesos',
    3 => 'otros-productos',
];

if ($result && $result->num_rows > 0) {
    while ($row = $result->fetch_assoc()) {
        $seccion = $categorias[(int) $row['id_categoria']] ?? 'productos';
        $productosPorSeccion[$seccion][] = $row;
    }
}
