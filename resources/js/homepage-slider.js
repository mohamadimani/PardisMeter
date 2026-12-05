/**
 * Public homepage image carousel.
 *
 * Slides are supplied by active GalleryImage records in the "slider"
 * collection. This module only handles presentation and controls.
 */
const initHomepageSliders = () => {
    document.querySelectorAll('[data-home-slider]').forEach((slider) => {
        if (slider.dataset.homeSliderReady === 'true') return;

        const slides = Array.from(slider.querySelectorAll('[data-home-slide]'));
        if (slides.length === 0) return;

        slider.dataset.homeSliderReady = 'true';

        const previous = slider.querySelector('[data-home-slider-prev]');
        const next = slider.querySelector('[data-home-slider-next]');
        const dots = Array.from(slider.querySelectorAll('[data-home-slider-dot]'));
        const reducedMotion = window.matchMedia?.('(prefers-reduced-motion: reduce)').matches ?? false;

        let activeIndex = slides.findIndex((slide) => slide.getAttribute('aria-hidden') !== 'true');
        if (activeIndex < 0) activeIndex = 0;

        let timer = null;
        let pointerStartX = null;

        const showSlide = (requestedIndex) => {
            activeIndex = (requestedIndex + slides.length) % slides.length;

            slides.forEach((slide, index) => {
                const isActive = index === activeIndex;

                slide.classList.toggle('opacity-100', isActive);
                slide.classList.toggle('opacity-0', !isActive);
                slide.classList.toggle('pointer-events-none', !isActive);
                slide.setAttribute('aria-hidden', isActive ? 'false' : 'true');
            });

            dots.forEach((dot, index) => {
                const isActive = index === activeIndex;

                dot.classList.toggle('w-7', isActive);
                dot.classList.toggle('w-2.5', !isActive);
                dot.classList.toggle('bg-white', isActive);
                dot.classList.toggle('bg-white/55', !isActive);
                dot.setAttribute('aria-current', isActive ? 'true' : 'false');
            });
        };

        const stopAutoplay = () => {
            if (timer !== null) {
                window.clearInterval(timer);
                timer = null;
            }
        };

        const startAutoplay = () => {
            stopAutoplay();

            if (slides.length < 2 || reducedMotion || document.hidden) return;

            timer = window.setInterval(() => showSlide(activeIndex + 1), 5000);
        };

        previous?.addEventListener('click', () => {
            showSlide(activeIndex - 1);
            startAutoplay();
        });

        next?.addEventListener('click', () => {
            showSlide(activeIndex + 1);
            startAutoplay();
        });

        dots.forEach((dot) => {
            dot.addEventListener('click', () => {
                const index = Number.parseInt(dot.dataset.homeSliderDot ?? '', 10);

                if (Number.isInteger(index)) {
                    showSlide(index);
                    startAutoplay();
                }
            });
        });

        slider.addEventListener('keydown', (event) => {
            if (event.key === 'ArrowLeft') {
                event.preventDefault();
                showSlide(activeIndex + 1);
                startAutoplay();
            } else if (event.key === 'ArrowRight') {
                event.preventDefault();
                showSlide(activeIndex - 1);
                startAutoplay();
            }
        });

        slider.addEventListener('pointerdown', (event) => {
            if (event.target.closest('button')) return;
            pointerStartX = event.clientX;
        });

        slider.addEventListener('pointerup', (event) => {
            if (pointerStartX === null) return;

            const distance = event.clientX - pointerStartX;
            pointerStartX = null;

            if (Math.abs(distance) < 45) return;

            // Swipe left advances; swipe right goes back (natural in LTR).
            showSlide(activeIndex + (distance < 0 ? 1 : -1));
            startAutoplay();
        });

        slider.addEventListener('pointercancel', () => {
            pointerStartX = null;
        });

        slider.addEventListener('mouseenter', stopAutoplay);
        slider.addEventListener('mouseleave', startAutoplay);
        slider.addEventListener('focusin', stopAutoplay);
        slider.addEventListener('focusout', (event) => {
            if (!slider.contains(event.relatedTarget)) startAutoplay();
        });

        document.addEventListener('visibilitychange', () => {
            if (document.hidden) stopAutoplay();
            else startAutoplay();
        });

        showSlide(activeIndex);
        startAutoplay();
    });
};

if (document.readyState === 'loading') {
    document.addEventListener('DOMContentLoaded', initHomepageSliders, { once: true });
} else {
    initHomepageSliders();
}
