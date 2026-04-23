// Menu movil
const menuToggle = document.querySelector('.header__menu-toggle');
const mobileMenu = document.querySelector('.header__mobile-menu');
const menuClose = document.querySelector('.header__menu-close');
const mobileLinks = document.querySelectorAll('.header__mobile-menu a');

const closeMenu = () => {
    if (!mobileMenu || !menuToggle) {
        return;
    }

    mobileMenu.hidden = true;
    mobileMenu.classList.remove('is-open');
    menuToggle.setAttribute('aria-expanded', 'false');
    document.body.classList.remove('menu-open');
};

if (menuToggle && mobileMenu && menuClose) {
    menuToggle.addEventListener('click', () => {
        mobileMenu.hidden = false;
        mobileMenu.classList.add('is-open');
        menuToggle.setAttribute('aria-expanded', 'true');
        document.body.classList.add('menu-open');
    });

    menuClose.addEventListener('click', closeMenu);

    mobileLinks.forEach((link) => {
        link.addEventListener('click', closeMenu);
    });
}

// Slider de productos
document.querySelectorAll('[data-slider]').forEach((slider) => {
    const viewport = slider.querySelector('[data-slider-viewport]');
    const track = slider.querySelector('.productos__track');
    const cards = Array.from(slider.querySelectorAll('.producto-card'));
    const prevButton = slider.querySelector('[data-slider-prev]');
    const nextButton = slider.querySelector('[data-slider-next]');
    const dotsContainer = slider.querySelector('[data-slider-dots]');

    if (!viewport || !track || cards.length === 0 || !prevButton || !nextButton || !dotsContainer) {
        return;
    }

    const getCardStep = () => {
        if (cards.length < 2) {
            return cards[0].offsetWidth;
        }

        return cards[1].offsetLeft - cards[0].offsetLeft;
    };

    const getPages = () => {
        const step = getCardStep();
        const maxScroll = viewport.scrollWidth - viewport.clientWidth;
        return Math.max(1, Math.round(maxScroll / step) + 1);
    };

    const renderDots = () => {
        const pages = getPages();
        dotsContainer.innerHTML = '';

        for (let index = 0; index < pages; index += 1) {
            const dot = document.createElement('button');
            dot.type = 'button';
            dot.className = 'productos__dot';
            dot.setAttribute('aria-label', `Ir a la posicion ${index + 1}`);
            dot.addEventListener('click', () => {
                viewport.scrollTo({
                    left: getCardStep() * index,
                    behavior: 'smooth',
                });
            });
            dotsContainer.appendChild(dot);
        }
    };

    const updateState = () => {
        const step = getCardStep();
        const index = Math.round(viewport.scrollLeft / step);
        const dots = Array.from(dotsContainer.children);
        const maxScroll = viewport.scrollWidth - viewport.clientWidth;

        dots.forEach((dot, dotIndex) => {
            dot.classList.toggle('is-active', dotIndex === index);
        });

        prevButton.disabled = viewport.scrollLeft <= 8;
        nextButton.disabled = viewport.scrollLeft >= maxScroll - 8;
    };

    prevButton.addEventListener('click', () => {
        viewport.scrollBy({
            left: -getCardStep(),
            behavior: 'smooth',
        });
    });

    nextButton.addEventListener('click', () => {
        viewport.scrollBy({
            left: getCardStep(),
            behavior: 'smooth',
        });
    });

    viewport.addEventListener('scroll', updateState, { passive: true });
    window.addEventListener('resize', () => {
        renderDots();
        updateState();
    });

    renderDots();
    updateState();
});
