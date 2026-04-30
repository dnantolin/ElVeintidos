<?php
require_once __DIR__ . '/../includes/db.php';

function columnaCategoriaExiste(mysqli $conn, string $columna): bool
{
    $columna = $conn->real_escape_string($columna);
    $result = $conn->query("SHOW COLUMNS FROM categorias LIKE '{$columna}'");

    return $result && $result->num_rows > 0;
}

function normalizarTemaCategoria(string $tema): string
{
    $tema = trim(strtolower($tema));
    $temasPermitidos = ['light', 'red', 'light compact'];

    return in_array($tema, $temasPermitidos, true) ? $tema : 'light';
}

function slugCategoria(string $nombre, int $idCategoria): string
{
    $slug = trim(strtolower($nombre));
    $reemplazos = [
        'á' => 'a',
        'é' => 'e',
        'í' => 'i',
        'ó' => 'o',
        'ú' => 'u',
        'ü' => 'u',
        'ñ' => 'n',
    ];
    $slug = strtr($slug, $reemplazos);
    $slug = preg_replace('/[^a-z0-9]+/', '-', $slug);
    $slug = trim((string) $slug, '-');

    return $slug !== '' ? $slug : 'categoria-' . $idCategoria;
}

function plantillaCategoria(array $categoria): array
{
    $idCategoria = (int) ($categoria['id_categoria'] ?? 0);
    $nombre = (string) ($categoria['nombre_categoria'] ?? '');
    $slug = slugCategoria($nombre, $idCategoria);

    $plantillas = [
        1 => [
            'id' => 'productos',
            'theme' => 'light',
            'titlePrefix' => 'de',
            'titleHighlight' => 'Jamones',
            'heading' => 'JAMÓN IBÉRICO DE BELLOTA SELECCIONADO',
            'description' => 'Trabajamos jamón ibérico puro en todas sus variedades, desde el 100% hasta el 50%, siempre de máxima calidad. Nuestros jamones, de Juan Manuel, reconocidos con varios premios, son seleccionados pieza a pieza en origen, en contacto directo con ganaderos de Salamanca.',
            'note' => 'Corte, aroma y sabor que hablan por sí solos.',
            'availability' => 'Disponibilidad según selección en tienda. Consúltanos por WhatsApp para saber qué tenemos hoy.',
        ],
        2 => [
            'id' => 'quesos',
            'theme' => 'red',
            'titlePrefix' => 'de',
            'titleHighlight' => 'Quesos',
            'heading' => 'QUESOS ARTESANOS CON CARÁCTER',
            'description' => 'Una selección cuidada de quesos artesanos con denominación de origen, nacionales e internacionales, con carácter y personalidad. Trabajamos directamente con queseros de confianza, como Berzal Hnos. (Cuenca), seleccionando cada pieza para garantizar calidad real.',
            'note' => 'Porque un buen queso no se explica, se disfruta.',
            'availability' => 'Disponibilidad según selección en tienda. Consúltanos por WhatsApp para saber qué tenemos hoy.',
        ],
        3 => [
            'id' => 'otros-productos',
            'theme' => 'light compact',
            'titlePrefix' => 'Otros productos',
            'titleHighlight' => 'seleccionados',
            'heading' => '',
            'description' => 'Completamos nuestra selección con productos ibéricos y especialidades de calidad. Siempre con el mismo criterio: producto que merece la pena.',
            'note' => '',
            'availability' => 'Disponibilidad según selección en tienda. Consúltanos por WhatsApp.',
        ],
    ];

    $plantilla = $plantillas[$idCategoria] ?? [
        'id' => $slug,
        'theme' => 'light',
        'titlePrefix' => 'de',
        'titleHighlight' => $nombre,
        'heading' => strtoupper($nombre),
        'description' => 'Selección cuidada de ' . strtolower($nombre) . ' elegida con el mismo criterio de calidad de El Veintidós.',
        'note' => '',
        'availability' => 'Disponibilidad según selección en tienda. Consúltanos por WhatsApp.',
    ];

    if (!empty($categoria['tema_categoria'])) {
        $plantilla['theme'] = normalizarTemaCategoria((string) $categoria['tema_categoria']);
    }

    if (!empty($categoria['descripcion_categoria'])) {
        $plantilla['description'] = (string) $categoria['descripcion_categoria'];
    }

    $plantilla['eyebrow'] = 'NUESTRA SELECCIÓN';
    $plantilla['cards'] = [];

    return $plantilla;
}

$productosSections = [];
$productosPorSeccion = [];
$seccionesPorCategoria = [];

$tieneTemaCategoria = columnaCategoriaExiste($conn, 'tema_categoria');
$tieneDescripcionCategoria = columnaCategoriaExiste($conn, 'descripcion_categoria');
$campoTemaCategoria = $tieneTemaCategoria ? ', tema_categoria' : '';
$campoDescripcionCategoria = $tieneDescripcionCategoria ? ', descripcion_categoria' : '';
$sqlCategorias = "SELECT id_categoria, nombre_categoria, orden_categoria{$campoTemaCategoria}{$campoDescripcionCategoria}
                  FROM categorias
                  ORDER BY orden_categoria ASC, id_categoria ASC";
$resultCategorias = $conn->query($sqlCategorias);

if ($resultCategorias && $resultCategorias->num_rows > 0) {
    while ($categoria = $resultCategorias->fetch_assoc()) {
        $seccion = plantillaCategoria($categoria);
        $idCategoria = (int) $categoria['id_categoria'];

        $productosSections[] = $seccion;
        $seccionesPorCategoria[$idCategoria] = $seccion['id'];
    }
}

$sqlProductos = "SELECT * FROM productos WHERE activo = 1 ORDER BY id_categoria ASC, orden_producto ASC, id_producto ASC";
$resultProductos = $conn->query($sqlProductos);

if ($resultProductos && $resultProductos->num_rows > 0) {
    while ($producto = $resultProductos->fetch_assoc()) {
        $idCategoria = (int) ($producto['id_categoria'] ?? 0);
        $seccion = $seccionesPorCategoria[$idCategoria] ?? 'categoria-' . $idCategoria;
        $productosPorSeccion[$seccion][] = $producto;
    }
}

$productosSections = array_values(array_filter(
    $productosSections,
    static fn(array $seccion): bool => !empty($productosPorSeccion[$seccion['id']])
));
