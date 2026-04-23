<!-- Header principal -->
<header class="header">
    <!-- Logo -->
    <a href="#" class="header__logo" aria-label="El Veintidós, inicio">
        <img src="/ElVeintidos2.0/Web/images/logotipo-elveintidos-horizontal.png" alt="Logo El Veintidós">
    </a>

    <!-- Navegacion desktop -->
    <nav class="header__nav" aria-label="Navegación principal">
        <ul>
            <li><a href="#productos">PRODUCTOS</a></li>
            <li><a href="#nosotros">NOSOTROS</a></li>
            <li><a href="#ubicacion">DÓNDE ESTAMOS</a></li>
            <li><a href="#contacto" class="header__contact-link">CONTACTAR</a></li>
        </ul>
    </nav>

    <!-- Boton menu movil -->
    <button class="header__menu-toggle" aria-label="Abrir menú" aria-expanded="false" aria-controls="mobile-menu">
        <span></span>
        <span></span>
        <span></span>
    </button>
</header>

<!-- Menu movil -->
<nav class="header__mobile-menu" id="mobile-menu" aria-label="Menú móvil" hidden>
    <!-- Cabecera menu movil -->
    <div class="header__mobile-top">
        <a href="#" class="header__logo header__logo--mobile" aria-label="El Veintidós, inicio">
            <img src="/ElVeintidos2.0/Web/images/logotipo-elveintidos-horizontal.png" alt="Logo El Veintidós">
        </a>
        <button class="header__menu-close" aria-label="Cerrar menú">×</button>
    </div>

    <!-- Texto decorativo -->
    <div class="header__mobile-backdrop-text" aria-hidden="true">
        <span>Jamón ibérico y quesos premium en Móstoles</span>
    </div>

    <!-- Enlaces menu movil -->
    <ul>
        <li><a href="#productos">PRODUCTOS</a></li>
        <li><a href="#nosotros">NOSOTROS</a></li>
        <li><a href="#ubicacion">DÓNDE ESTAMOS</a></li>
        <li><a href="#contacto" class="header__mobile-contact-btn">CONTACTAR</a></li>
    </ul>

    <!-- Acceso rapido a WhatsApp -->
    <a href="https://wa.me/34916122208" class="header__mobile-whatsapp" aria-label="Escribir por WhatsApp">
        <svg viewBox="0 0 24 24" aria-hidden="true">
            <path fill="currentColor" d="M20.52 3.48A11.8 11.8 0 0 0 12.11 0C5.56 0 .22 5.33.2 11.9A11.8 11.8 0 0 0 1.8 17.8L0 24l6.37-1.67a11.9 11.9 0 0 0 5.7 1.45h.05c6.56 0 11.9-5.34 11.92-11.9a11.78 11.78 0 0 0-3.52-8.4Z" />
        </svg>
    </a>
</nav>
