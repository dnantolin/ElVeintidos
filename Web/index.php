<?php
require_once './includes/db.php';
require_once './data/producto.php';
?>

<?php
// Configuracion general
$whatsappUrl = 'https://wa.me/34916122208';

// Beneficios destacados
$beneficios = [
    'JAMÓN IBÉRICO DE BELLOTA',
    'QUESOS ARTESANOS D.O.',
    'EMBUTIDOS PREMIUM',
    'SELECCIÓN GOURMET',
    'ENVÍO EN 24H',
];

// Ventajas de la marca
$ventajas = [
    [
        'titulo' => 'Selección en origen',
        'descripcion' => 'Trabajamos directamente con ganaderos y queseros de confianza, eligiendo cada pieza personalmente desde la dehesa al mercado.',
        'icono' => 'pin',
        'destacado' => false,
    ],
    [
        'titulo' => 'Calidad sin concesiones',
        'descripcion' => 'Jamón ibérico puro y quesos con denominación de origen. Solo seleccionamos productos que realmente merecen la pena y cumplen nuestros estándares.',
        'icono' => 'star',
        'destacado' => false,
    ],
    [
        'titulo' => 'Atención cercana',
        'descripcion' => 'Te asesoramos como en los mercados de siempre, compartiendo nuestra pasión para que te lleves justo lo que buscas en cada ocasión.',
        'icono' => 'chat',
        'destacado' => true,
    ],
];

// Secciones de productos
$productosSections = isset($productosSections) ? $productosSections : [
    [
        'id' => 'productos',
        'theme' => 'light',
        'eyebrow' => 'NUESTRA SELECCIÓN',
        'titlePrefix' => 'de',
        'titleHighlight' => 'Jamones',
        'heading' => 'JAMÓN IBÉRICO DE BELLOTA SELECCIONADO',
        'description' => 'Trabajamos jamón ibérico puro en todas sus variedades, desde el 100% hasta el 50%, siempre de máxima calidad. Nuestros jamones, de Juan Manuel, reconocidos con varios premios, son seleccionados pieza a pieza en origen, en contacto directo con ganaderos de Salamanca.',
        'note' => 'Corte, aroma y sabor que hablan por sí solos.',
        'availability' => 'Disponibilidad según selección en tienda. Consúltanos por WhatsApp para saber qué tenemos hoy.',
        'cards' => [
            [
                'badge' => 'SELECCIÓN',
                'tipo' => 'EMBUTIDOS',
                'titulo' => 'Lomo Ibérico Bellota',
                'descripcion' => 'Lomo entero de cerdo ibérico de bellota, adobado con pimentón de la Vera y especias. Curación lenta que realza su veteado y sabor.',
                'origen' => 'EXTREMADURA',
                'imagen' => './images/productos/otros/prod03.png',
                'alt' => 'Lomo ibérico bellota',
                'enlace' => $whatsappUrl,
            ],
            [
                'badge' => 'D.O.',
                'tipo' => 'QUESOS',
                'titulo' => 'Queso Idiazabal Ahumado',
                'descripcion' => 'Queso vasco de leche cruda de oveja latxa, con ahumado natural en haya y cerezo. Corteza marrón oscura y pasta cremosa de sabor persistente.',
                'origen' => 'D.O. IDIAZABAL',
                'imagen' => './images/productos/quesos/prod04.png',
                'alt' => 'Queso idiazabal ahumado',
                'enlace' => $whatsappUrl,
            ],
            [
                'badge' => 'IBÉRICO',
                'tipo' => 'EMBUTIDOS',
                'titulo' => 'Chorizo Ibérico Cular Bellota',
                'descripcion' => 'Chorizo noble elaborado con carne ibérica y curación prolongada, con pimentón, ajo y un punto ahumado equilibrado.',
                'origen' => 'SIERRA DE HUELVA',
                'imagen' => './images/productos/otros/prod05.png',
                'alt' => 'Chorizo ibérico cular bellota',
                'enlace' => $whatsappUrl,
            ],
        ],
    ],
    [
        'id' => 'quesos',
        'theme' => 'red',
        'eyebrow' => 'NUESTRA SELECCIÓN',
        'titlePrefix' => 'de',
        'titleHighlight' => 'Quesos',
        'heading' => 'QUESOS ARTESANOS CON CARÁCTER',
        'description' => 'Una selección cuidada de quesos artesanos con denominación de origen, nacionales e internacionales, con carácter y personalidad. Trabajamos directamente con queseros de confianza, como Berzal Hnos. (Cuenca), seleccionando cada pieza para garantizar calidad real.',
        'note' => 'Porque un buen queso no se explica, se disfruta.',
        'availability' => 'Disponibilidad según selección en tienda. Consúltanos por WhatsApp para saber qué tenemos hoy.',
        'cards' => [
            [
                'badge' => 'PREMIUM',
                'tipo' => 'JAMONES',
                'titulo' => 'Jamón Ibérico de Bellota 100%',
                'descripcion' => 'Criado en libertad en dehesas de encinar. Curado un mínimo de 36 meses. Sabor profundo, grasa infiltrada y aroma inigualable.',
                'origen' => 'D.O. GUIJUELO',
                'imagen' => './images/productos/jamones/prod01.png',
                'alt' => 'Jamón ibérico de bellota',
                'enlace' => $whatsappUrl,
            ],
            [
                'badge' => 'ARTESANO',
                'tipo' => 'QUESOS',
                'titulo' => 'Queso Manchego Curado Extra',
                'descripcion' => 'Elaborado con leche cruda de oveja manchega. Curación de 12 meses que concentra sus aromas a hierba y su textura firme y granulada.',
                'origen' => 'D.O. LA MANCHA',
                'imagen' => './images/productos/quesos/prod02.png',
                'alt' => 'Queso manchego curado extra',
                'enlace' => $whatsappUrl,
            ],
            [
                'badge' => 'SELECCIÓN',
                'tipo' => 'EMBUTIDOS',
                'titulo' => 'Lomo Ibérico Bellota',
                'descripcion' => 'Lomo entero de cerdo ibérico de bellota, adobado con pimentón de la Vera y especias. Curación lenta que realza su veteado y sabor.',
                'origen' => 'EXTREMADURA',
                'imagen' => './images/productos/otros/prod03.png',
                'alt' => 'Lomo ibérico bellota',
                'enlace' => $whatsappUrl,
            ],
        ],
    ],
    [
        'id' => 'otros-productos',
        'theme' => 'light compact',
        'eyebrow' => 'NUESTRA SELECCIÓN',
        'titlePrefix' => 'Otros productos',
        'titleHighlight' => 'seleccionados',
        'heading' => '',
        'description' => 'Completamos nuestra selección con productos ibéricos y especialidades de calidad, como lomo ibérico y patés artesanos de Berzal Hnos. Siempre con el mismo criterio: producto que merece la pena.',
        'note' => '',
        'availability' => 'Disponibilidad según selección en tienda. Consúltanos por WhatsApp.',
        'cards' => [
            [
                'badge' => 'IBÉRICO',
                'tipo' => 'EMBUTIDOS',
                'titulo' => 'Lomo Ibérico de Bellota',
                'descripcion' => 'Lomo de cerdo ibérico de bellota, adobado con pimentón de la Vera. Sabor profundo y grasa infiltrada.',
                'origen' => 'EXTREMADURA',
                'imagen' => './images/productos/otros/prod03.png',
                'alt' => 'Lomo ibérico de bellota',
                'enlace' => $whatsappUrl,
            ],
            [
                'badge' => 'ARTESANO',
                'tipo' => 'PATÉS',
                'titulo' => 'Paté Ibérico de Bellota',
                'descripcion' => 'Paté artesano de Berzal Hnos. elaborado con cerdo ibérico de bellota. Textura cremosa y sabor intenso.',
                'origen' => 'CUENCA',
                'imagen' => './images/productos/quesos/prod04.png',
                'alt' => 'Paté ibérico de bellota',
                'enlace' => $whatsappUrl,
            ],
            [
                'badge' => 'IBÉRICO',
                'tipo' => 'EMBUTIDOS',
                'titulo' => 'Morcón Ibérico',
                'descripcion' => 'Embutido de carne ibérica en tripa natural, curado lentamente. Sabor recio y complejo, con notas ahumadas.',
                'origen' => 'SALAMANCA',
                'imagen' => './images/productos/otros/prod05.png',
                'alt' => 'Morcón ibérico',
                'enlace' => $whatsappUrl,
            ],
            [
                'badge' => 'CASA',
                'tipo' => 'PATÉS',
                'titulo' => 'Paté de Perdiz Artesano',
                'descripcion' => 'Paté de perdiz elaborado por Berzal Hnos. con receta tradicional. Sabor delicado e intenso, ideal para tabla.',
                'origen' => 'CUENCA',
                'imagen' => './images/productos/pates/prod06.png',
                'alt' => 'Paté de perdiz artesano',
                'enlace' => $whatsappUrl,
            ],
        ],
    ],
];
?>
<!DOCTYPE html>
<html lang="es">

<head>
    <!-- Metadatos y recursos -->
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>El Veintidós</title>
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Cormorant+Garamond:ital,wght@0,300..700;1,300..700&display=swap" rel="stylesheet">
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Montserrat:ital,wght@0,100..900;1,100..900&display=swap" rel="stylesheet">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="./css/styles.css">
</head>

<body>
    <!-- Header -->
    <?php include './includes/header.php'; ?>

    <main>
        <!-- Hero -->
        <section class="hero">
            <div class="hero__text">
                <p class="hero__subtitle">PRODUCTO GOURMET SELECCIONADO</p>
                <h1 class="hero__title">Jamón ibérico y quesos <span>premium</span> <strong>en Móstoles</strong></h1>
                <p class="hero__description">
                    Seleccionamos jamón ibérico de bellota y quesos artesanos de máxima calidad,
                    elegidos pieza a pieza desde el origen.
                </p>
                <a href="<?php echo htmlspecialchars($whatsappUrl); ?>" class="hero__button">
                    <span>CONSULTA POR WHATSAPP</span>
                    <svg viewBox="0 0 24 24" aria-hidden="true">
                        <path fill="currentColor" d="M20.52 3.48A11.8 11.8 0 0 0 12.11 0C5.56 0 .22 5.33.2 11.9A11.8 11.8 0 0 0 1.8 17.8L0 24l6.37-1.67a11.9 11.9 0 0 0 5.7 1.45h.05c6.56 0 11.9-5.34 11.92-11.9a11.78 11.78 0 0 0-3.52-8.4Zm-8.4 18.29h-.04a9.86 9.86 0 0 1-5.02-1.37l-.36-.21-3.78.99 1.01-3.68-.23-.38a9.88 9.88 0 0 1-1.52-5.22C2.2 6.43 6.63 2 12.1 2c2.64 0 5.12 1.03 6.99 2.9A9.82 9.82 0 0 1 22 11.9c-.02 5.47-4.45 9.88-9.88 9.88Zm5.42-7.41c-.3-.15-1.78-.88-2.05-.98-.28-.1-.48-.15-.69.15-.2.29-.79.98-.97 1.18-.18.2-.36.22-.66.08-.3-.15-1.28-.47-2.43-1.5-.9-.8-1.5-1.8-1.68-2.1-.18-.3-.02-.46.13-.6.14-.14.3-.36.45-.54.15-.18.2-.3.3-.5.1-.2.05-.38-.02-.53-.08-.15-.69-1.66-.94-2.27-.25-.6-.5-.51-.69-.52l-.58-.01c-.2 0-.53.08-.8.38-.28.3-1.06 1.04-1.06 2.54s1.08 2.96 1.23 3.16c.15.2 2.13 3.24 5.15 4.55.72.31 1.28.5 1.72.64.73.23 1.39.2 1.92.12.58-.08 1.78-.72 2.03-1.41.25-.7.25-1.29.18-1.41-.08-.13-.28-.2-.58-.35Z" />
                    </svg>
                </a>
                <p class="hero__note">Encarga y recógelo en nuestro puesto del mercado.</p>
            </div>

            <div class="hero__image">
                <img src="./images/jamon-iberico.png" alt="Jamón ibérico">
                <div class="hero__badge">Desde 1983 · Madrid, España</div>
            </div>
        </section>

        <!-- Beneficios -->
        <section class="beneficios">
            <ul class="beneficios__list">
                <?php foreach ($beneficios as $beneficio): ?>
                    <li class="beneficios__item"><?php echo htmlspecialchars($beneficio); ?></li>
                <?php endforeach; ?>
            </ul>
        </section>

        <!-- Nosotros -->
        <section class="nosotros" id="nosotros">
            <div class="nosotros__tradicion">
                <div class="nosotros__logo">
                    <img src="./images/logo-elveintidos-squared.png" alt="Logo El Veintidós">
                </div>
                <div class="nosotros__texto">
                    <h2>Tradición <span>y selección.</span></h2>
                    <p>Desde 1983, somos el puesto 22 del mercado de Móstoles, con una obsesión muy clara: ofrecer solo el producto que realmente merezca la pena.</p>
                    <p>Trabajamos con productores de confianza y seleccionamos personalmente cada pieza. Aquí no encontrarás de todo. Solo lo mejor.</p>
                </div>
            </div>

            <div class="nosotros__elegir">
                <div class="section-heading section-heading--center">
                    <p class="section-heading__eyebrow">NUESTRO COMPROMISO</p>
                    <h2 class="section-heading__title">Por qué elegir <span>El Veintidós</span></h2>
                    <div class="section-heading__divider"></div>
                </div>

                <div class="nosotros__cards">
                    <?php foreach ($ventajas as $ventaja): ?>
                        <article class="nosotros__card">
                            <div class="nosotros__icon-wrapper<?php echo $ventaja['destacado'] ? ' nosotros__icon-wrapper--red' : ''; ?>">
                                <?php if ($ventaja['icono'] === 'pin'): ?>
                                    <svg viewBox="0 0 24 24" aria-hidden="true">
                                        <path d="M12 21s-6-5.33-6-11a6 6 0 1 1 12 0c0 5.67-6 11-6 11Z" fill="none" stroke="currentColor" stroke-width="1.9" stroke-linecap="round" stroke-linejoin="round" />
                                        <circle cx="12" cy="10" r="2.3" fill="none" stroke="currentColor" stroke-width="1.9" />
                                    </svg>
                                <?php elseif ($ventaja['icono'] === 'star'): ?>
                                    <svg viewBox="0 0 24 24" aria-hidden="true">
                                        <path d="m12 3.8 2.47 5 5.53.8-4 3.9.94 5.5L12 16.4 7.06 19l.94-5.5-4-3.9 5.53-.8L12 3.8Z" fill="none" stroke="currentColor" stroke-width="1.9" stroke-linecap="round" stroke-linejoin="round" />
                                    </svg>
                                <?php else: ?>
                                    <svg viewBox="0 0 24 24" aria-hidden="true">
                                        <path d="M12 4.5c-4.14 0-7.5 2.98-7.5 6.65 0 1.9.9 3.61 2.35 4.82l-.57 3.03 2.9-1.59c.89.24 1.84.38 2.82.38 4.14 0 7.5-2.98 7.5-6.64S16.14 4.5 12 4.5Z" fill="none" stroke="currentColor" stroke-width="1.9" stroke-linecap="round" stroke-linejoin="round" />
                                    </svg>
                                <?php endif; ?>
                            </div>
                            <h3 class="nosotros__title"><?php echo htmlspecialchars($ventaja['titulo']); ?></h3>
                            <p class="nosotros__description"><?php echo htmlspecialchars($ventaja['descripcion']); ?></p>
                        </article>
                    <?php endforeach; ?>
                </div>
            </div>
        </section>

        <!-- Productos -->
        <?php foreach ($productosSections as $sliderSection): ?>
            <?php
            $productos = $productosPorSeccion[$sliderSection['id']] ?? [];
            include './includes/productos.php';
            ?>
        <?php endforeach; ?>


        <!-- CTA -->
        <section class="cta" id="contacto">
            <div class="section-heading section-heading--center">
                <h2 class="section-heading__title">Haz tu pedido por <span>WhatsApp</span></h2>
                <div class="section-heading__divider"></div>
            </div>
            <p class="cta__text">Escríbenos por WhatsApp o llámanos; te asesoramos personalmente y preparamos tu pedido para que lo recojas sin esperas.</p>
            <p class="cta__text">También ofrecemos reparto en la zona sur de Madrid.</p>
            <a href="<?php echo htmlspecialchars($whatsappUrl); ?>" class="cta__button">
                <svg fill="none" viewBox="0 0 360 362">
                    <path fill="currentColor" fill-rule="evenodd" d="M307.546 52.566C273.709 18.684 228.706.017 180.756 0 81.951 0 1.538 80.404 1.504 179.235c-.017 31.594 8.242 62.432 23.928 89.609L0 361.736l95.024-24.925c26.179 14.285 55.659 21.805 85.655 21.814h.077c98.788 0 179.21-80.413 179.244-179.244.017-47.898-18.608-92.926-52.454-126.807v-.008Zm-126.79 275.788h-.06c-26.73-.008-52.952-7.194-75.831-20.765l-5.44-3.231-56.391 14.791 15.05-54.981-3.542-5.638c-14.912-23.721-22.793-51.139-22.776-79.286.035-82.14 66.867-148.973 149.051-148.973 39.793.017 77.198 15.53 105.328 43.695 28.131 28.157 43.61 65.596 43.593 105.398-.035 82.149-66.867 148.982-148.982 148.982v.008Zm81.719-111.577c-4.478-2.243-26.497-13.073-30.606-14.568-4.108-1.496-7.09-2.243-10.073 2.243-2.982 4.487-11.568 14.577-14.181 17.559-2.613 2.991-5.226 3.361-9.704 1.117-4.477-2.243-18.908-6.97-36.02-22.226-13.313-11.878-22.304-26.54-24.916-31.027-2.613-4.486-.275-6.91 1.959-9.136 2.011-2.011 4.478-5.234 6.721-7.847 2.244-2.613 2.983-4.486 4.478-7.469 1.496-2.991.748-5.603-.369-7.847-1.118-2.243-10.073-24.289-13.812-33.253-3.636-8.732-7.331-7.546-10.073-7.692-2.613-.13-5.595-.155-8.586-.155-2.991 0-7.839 1.118-11.947 5.604-4.108 4.486-15.677 15.324-15.677 37.361s16.047 43.344 18.29 46.335c2.243 2.991 31.585 48.225 76.51 67.632 10.684 4.615 19.029 7.374 25.535 9.437 10.727 3.412 20.49 2.931 28.208 1.779 8.604-1.289 26.498-10.838 30.228-21.298 3.73-10.46 3.73-19.433 2.613-21.298-1.117-1.865-4.108-2.991-8.586-5.234l.008-.017Z" clip-rule="evenodd" />
                </svg>
                <span>ESCRIBIR POR WHATSAPP</span>
            </a>
            <p class="cta__note">Sin compra online. Sin envíos. Producto fresco, como debe ser.</p>
        </section>

        <!-- Visita -->
        <section class="visita" id="ubicacion">
            <div class="section-heading section-heading--center section-heading--inverse">
                <p class="section-heading__eyebrow">UNA EXPERIENCIA ÚNICA</p>
                <h2 class="section-heading__title">Ven a visitarnos <br>en el Mercado de Móstoles</h2>
            </div>
            <p class="visita__text">Estamos en la calle Pintor El Greco, s/n, puesto E122. Producto seleccionado y atención cercana para ayudarte a elegir bien.</p>
            <a href="https://maps.google.com/?q=Mercado+de+Móstoles" class="visita__button">
                <svg viewBox="0 0 24 24" aria-hidden="true">
                    <path d="M12 21s-6-5.33-6-11a6 6 0 1 1 12 0c0 5.67-6 11-6 11Z" fill="none" stroke="currentColor" stroke-width="1.9" stroke-linecap="round" stroke-linejoin="round" />
                    <circle cx="12" cy="10" r="2.3" fill="none" stroke="currentColor" stroke-width="1.9" />
                </svg>
                <span>CÓMO LLEGAR CON GOOGLE MAPS</span>
            </a>
        </section>
    </main>

    <!-- Footer -->
    <?php include './includes/footer.php'; ?>
    <!-- Scripts -->
    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>
    <script src="./js/main.js"></script>
</body>

</html>
