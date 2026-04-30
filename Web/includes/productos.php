<?php
$sliderSection = isset($sliderSection) && is_array($sliderSection) ? $sliderSection : [];
$sliderSection = array_merge(
    [
        'id' => 'productos',
        'theme' => 'light',
        'eyebrow' => '',
        'titlePrefix' => '',
        'titleHighlight' => '',
        'heading' => '',
        'description' => '',
        'note' => '',
        'availability' => '',
        'cards' => [],
    ],
    $sliderSection
);

$sectionCards = is_array($sliderSection['cards']) ? $sliderSection['cards'] : [];
$productos = isset($productos) && is_array($productos) ? $productos : $sectionCards;
$whatsappUrl = isset($whatsappUrl) && is_string($whatsappUrl) ? $whatsappUrl : '#';

$sectionId = (string) $sliderSection['id'];
$sectionTheme = (string) $sliderSection['theme'];
$sectionEyebrow = (string) $sliderSection['eyebrow'];
$sectionTitlePrefix = (string) $sliderSection['titlePrefix'];
$sectionTitleHighlight = (string) $sliderSection['titleHighlight'];
$sectionHeading = (string) $sliderSection['heading'];
$sectionDescription = (string) $sliderSection['description'];
$sectionNote = (string) $sliderSection['note'];
$sectionAvailability = (string) $sliderSection['availability'];
$sectionThemeTokens = preg_split('/\s+/', trim(strtolower($sectionTheme))) ?: [];
$sectionThemeClasses = '';
$sectionHasInverseHeading = false;

foreach ($sectionThemeTokens as $themeToken) {
    $themeToken = preg_replace('/[^a-z0-9-]/', '', $themeToken);

    if ($themeToken === '') {
        continue;
    }

    $sectionThemeClasses .= ' productos--' . $themeToken;

    if ($themeToken === 'red') {
        $sectionHasInverseHeading = true;
    }
}

if ($sectionThemeClasses === '') {
    $sectionThemeClasses = ' productos--light';
}

?>
<!-- Seccion de productos -->
<section class="productos<?php echo htmlspecialchars($sectionThemeClasses); ?>" id="<?php echo htmlspecialchars($sectionId); ?>">
    <div class="productos__inner">
        <!-- Encabezado -->
        <div class="section-heading section-heading--center<?php echo $sectionHasInverseHeading ? ' section-heading--inverse' : ''; ?>">
            <p class="section-heading__eyebrow"><?php echo htmlspecialchars($sectionEyebrow); ?></p>
            <h2 class="section-heading__title">
                <?php echo htmlspecialchars($sectionTitlePrefix); ?>
                <span><?php echo htmlspecialchars($sectionTitleHighlight); ?></span>
            </h2>
            <div class="section-heading__divider"></div>
        </div>

        <!-- Titulo auxiliar -->
        <?php if ($sectionHeading !== ''): ?>
            <p class="productos__heading"><?php echo htmlspecialchars($sectionHeading); ?></p>
        <?php endif; ?>

        <!-- Descripcion -->
        <p class="productos__description"><?php echo htmlspecialchars($sectionDescription); ?></p>

        <!-- Nota -->
        <?php if ($sectionNote !== ''): ?>
            <p class="productos__note"><?php echo htmlspecialchars($sectionNote); ?></p>
        <?php endif; ?>

        <!-- Slider -->
        <div class="productos__slider" data-slider>
            <div class="productos__viewport" data-slider-viewport>
                <div class="productos__track">
                    <?php
                    $rutasImagenesProducto = [
                        'prod01.png' => './images/productos/jamones/prod01.png',
                        'prod02.png' => './images/productos/quesos/prod02.png',
                        'prod03.png' => './images/productos/otros/prod03.png',
                        'prod04.png' => './images/productos/quesos/prod04.png',
                        'prod05.png' => './images/productos/otros/prod05.png',
                        'prod06.png' => './images/productos/pates/prod06.png',
                    ];
                    ?>
                    <?php foreach ($productos as $producto): ?>
                        <?php
                        $productoNombre = $producto['nombre_producto'] ?? $producto['titulo'] ?? '';
                        $productoBadge = $producto['badge'] ?? '';
                        $productoTipo = $producto['tipo'] ?? '';
                        $productoDescripcion = $producto['descripcion'] ?? '';
                        $productoOrigen = $producto['origen'] ?? '';
                        $productoImagen = str_replace('\\', '/', $producto['imagen'] ?? '');
                        $productoImagenNombre = basename($productoImagen);
                        $productoImagen = $rutasImagenesProducto[$productoImagenNombre] ?? $productoImagen;
                        if ($productoImagen !== '' && $productoImagen[0] === '/' && !preg_match('/^\/\//', $productoImagen)) {
                            $productoImagen = '.' . $productoImagen;
                        }
                        $productoImagenHover = str_replace('\\', '/', $producto['imagen_hover'] ?? '');
                        if ($productoImagenHover !== '' && $productoImagenHover[0] === '/' && !preg_match('/^\/\//', $productoImagenHover)) {
                            $productoImagenHover = '.' . $productoImagenHover;
                        }
                        $productoAlt = $producto['alt_imagen'] ?? $producto['alt'] ?? $productoNombre;
                        $productoEnlace = !empty($producto['enlace']) ? $producto['enlace'] : $whatsappUrl;
                        ?>
                        <!-- Tarjeta de producto -->
                        <article class="producto-card<?php echo $productoImagenHover !== '' ? ' producto-card--has-hover' : ''; ?>">
                            <div class="producto-card__media">
                                <span class="producto-card__badge"><?php echo htmlspecialchars($productoBadge); ?></span>
                                <img class="producto-card__image producto-card__image--base" src="<?php echo htmlspecialchars($productoImagen); ?>" alt="<?php echo htmlspecialchars($productoAlt); ?>">
                                <?php if ($productoImagenHover !== ''): ?>
                                    <img class="producto-card__image producto-card__image--hover" src="<?php echo htmlspecialchars($productoImagenHover); ?>" alt="" aria-hidden="true">
                                <?php endif; ?>
                            </div>

                            <div class="producto-card__content">
                                <p class="producto-card__type"><?php echo htmlspecialchars($productoTipo); ?></p>
                                <h3 class="producto-card__title"><?php echo htmlspecialchars($productoNombre); ?></h3>
                                <p class="producto-card__description"><?php echo htmlspecialchars($productoDescripcion); ?></p>
                                <div class="producto-card__footer">
                                    <span class="producto-card__origin"><?php echo htmlspecialchars($productoOrigen); ?></span>
                                    <a href="<?php echo htmlspecialchars($productoEnlace); ?>" class="producto-card__button">
                                        <svg fill="none" viewBox="0 0 360 362" aria-hidden="true">
                                            <path fill="currentColor" fill-rule="evenodd" d="M307.546 52.566C273.709 18.684 228.706.017 180.756 0 81.951 0 1.538 80.404 1.504 179.235c-.017 31.594 8.242 62.432 23.928 89.609L0 361.736l95.024-24.925c26.179 14.285 55.659 21.805 85.655 21.814h.077c98.788 0 179.21-80.413 179.244-179.244.017-47.898-18.608-92.926-52.454-126.807v-.008Zm-126.79 275.788h-.06c-26.73-.008-52.952-7.194-75.831-20.765l-5.44-3.231-56.391 14.791 15.05-54.981-3.542-5.638c-14.912-23.721-22.793-51.139-22.776-79.286.035-82.14 66.867-148.973 149.051-148.973 39.793.017 77.198 15.53 105.328 43.695 28.131 28.157 43.61 65.596 43.593 105.398-.035 82.149-66.867 148.982-148.982 148.982v.008Zm81.719-111.577c-4.478-2.243-26.497-13.073-30.606-14.568-4.108-1.496-7.09-2.243-10.073 2.243-2.982 4.487-11.568 14.577-14.181 17.559-2.613 2.991-5.226 3.361-9.704 1.117-4.477-2.243-18.908-6.97-36.02-22.226-13.313-11.878-22.304-26.54-24.916-31.027-2.613-4.486-.275-6.91 1.959-9.136 2.011-2.011 4.478-5.234 6.721-7.847 2.244-2.613 2.983-4.486 4.478-7.469 1.496-2.991.748-5.603-.369-7.847-1.118-2.243-10.073-24.289-13.812-33.253-3.636-8.732-7.331-7.546-10.073-7.692-2.613-.13-5.595-.155-8.586-.155-2.991 0-7.839 1.118-11.947 5.604-4.108 4.486-15.677 15.324-15.677 37.361s16.047 43.344 18.29 46.335c2.243 2.991 31.585 48.225 76.51 67.632 10.684 4.615 19.029 7.374 25.535 9.437 10.727 3.412 20.49 2.931 28.208 1.779 8.604-1.289 26.498-10.838 30.228-21.298 3.73-10.46 3.73-19.433 2.613-21.298-1.117-1.865-4.108-2.991-8.586-5.234l.008-.017Z" clip-rule="evenodd" />
                                        </svg>
                                        <span>CONSULTAR</span>
                                    </a>
                                </div>
                            </div>
                        </article>
                    <?php endforeach; ?>
                </div>
            </div>

            <!-- Controles del slider -->
            <div class="productos__controls">
                <button class="productos__arrow" type="button" aria-label="Producto anterior" data-slider-prev>‹</button>
                <div class="productos__dots" data-slider-dots></div>
                <button class="productos__arrow" type="button" aria-label="Producto siguiente" data-slider-next>›</button>
            </div>
        </div>

        <!-- Disponibilidad -->
        <p class="productos__availability"><?php echo htmlspecialchars($sectionAvailability); ?></p>
    </div>
</section>
