/**
 * Lightweight homepage motion: card rails, count-up figures and scroll reveals.
 * No external dependencies; autoplay pauses off-screen, on hover/focus and
 * whenever the document is hidden. Respects reduced-motion preferences.
 */
const reducedMotion = window.matchMedia?.('(prefers-reduced-motion: reduce)').matches ?? false;

const initRails = () => {
    document.querySelectorAll('[data-home-rail]').forEach((rail) => {
        if (rail.dataset.railReady === 'true') return;
        const track = rail.querySelector('[data-rail-track]');
        const items = Array.from(track?.children ?? []);
        if (!track || items.length < 2) return;

        rail.dataset.railReady = 'true';
        const previous = rail.querySelector('[data-rail-prev]');
        const next = rail.querySelector('[data-rail-next]');
        const progress = rail.querySelector('[data-rail-progress]');
        let timer = null;
        let visible = false;
        let hovered = false;
        let focused = false;

        const stepSize = () => {
            const item = items[0];
            const style = window.getComputedStyle(track);
            const gap = Number.parseFloat(style.columnGap || style.gap || '0') || 0;
            return item.getBoundingClientRect().width + gap;
        };

        const updateProgress = () => {
            if (!progress) return;
            const max = Math.max(0, track.scrollWidth - track.clientWidth);
            const ratio = max === 0 ? 1 : track.scrollLeft / max;
            const normalized = Math.min(1, Math.max(0, Math.abs(ratio)));
            progress.style.transform = `scaleX(${normalized})`;
        };

        const move = (direction) => {
            const distance = stepSize() * Math.max(1, Math.floor(track.clientWidth / stepSize()));
            const rtl = document.documentElement.dir === 'rtl';
            track.scrollBy({ left: direction * distance * (rtl ? -1 : 1), behavior: reducedMotion ? 'auto' : 'smooth' });
        };

        const stop = () => {
            if (timer !== null) window.clearInterval(timer);
            timer = null;
        };

        const start = () => {
            stop();
            if (reducedMotion || !visible || hovered || focused || document.hidden || track.scrollWidth <= track.clientWidth + 4) return;
            timer = window.setInterval(() => {
                const max = track.scrollWidth - track.clientWidth;
                const atEnd = Math.abs(track.scrollLeft) >= max - 8;
                if (atEnd) track.scrollTo({ left: 0, behavior: 'smooth' });
                else move(1);
            }, 5200);
        };

        previous?.addEventListener('click', () => { move(-1); start(); });
        next?.addEventListener('click', () => { move(1); start(); });
        track.addEventListener('scroll', updateProgress, { passive: true });
        rail.addEventListener('mouseenter', () => { hovered = true; stop(); });
        rail.addEventListener('mouseleave', () => { hovered = false; start(); });
        rail.addEventListener('focusin', () => { focused = true; stop(); });
        rail.addEventListener('focusout', (event) => {
            if (!rail.contains(event.relatedTarget)) { focused = false; start(); }
        });
        document.addEventListener('visibilitychange', () => document.hidden ? stop() : start());
        window.addEventListener('resize', () => { updateProgress(); start(); }, { passive: true });

        if ('IntersectionObserver' in window) {
            const observer = new IntersectionObserver(([entry]) => {
                visible = entry.isIntersecting;
                if (visible) start(); else stop();
            }, { threshold: 0.15 });
            observer.observe(rail);
        } else {
            visible = true;
            start();
        }
        updateProgress();
    });
};

const initCounters = () => {
    const counters = Array.from(document.querySelectorAll('[data-count-up]'));
    if (!counters.length) return;
    const locale = document.documentElement.lang || undefined;
    const formatter = new Intl.NumberFormat(locale);
    const animate = (element) => {
        if (element.dataset.counted === 'true') return;
        element.dataset.counted = 'true';
        const target = Math.max(0, Number.parseInt(element.dataset.countUp || '0', 10) || 0);
        if (reducedMotion || target === 0) {
            element.textContent = formatter.format(target);
            return;
        }
        const duration = Math.min(1800, Math.max(650, target.toString().length * 180));
        const start = performance.now();
        const frame = (now) => {
            const progress = Math.min(1, (now - start) / duration);
            const eased = 1 - Math.pow(1 - progress, 3);
            element.textContent = formatter.format(Math.round(target * eased));
            if (progress < 1) requestAnimationFrame(frame);
        };
        requestAnimationFrame(frame);
    };

    if (!('IntersectionObserver' in window)) {
        counters.forEach(animate);
        return;
    }
    const observer = new IntersectionObserver((entries) => {
        entries.forEach((entry) => {
            if (entry.isIntersecting) {
                animate(entry.target);
                observer.unobserve(entry.target);
            }
        });
    }, { threshold: 0.45 });
    counters.forEach((counter) => observer.observe(counter));
};

const initScrollReveals = () => {
    if (reducedMotion || !('IntersectionObserver' in window) || !document.querySelector('[data-home-slider]')) return;
    const sections = Array.from(document.querySelectorAll('main > section'));
    sections.forEach((section) => section.setAttribute('data-home-reveal', ''));
    document.documentElement.classList.add('home-motion-ready');
    const observer = new IntersectionObserver((entries) => {
        entries.forEach((entry) => {
            if (entry.isIntersecting) {
                entry.target.classList.add('is-home-visible');
                observer.unobserve(entry.target);
            }
        });
    }, { threshold: 0.08, rootMargin: '0px 0px -35px 0px' });
    sections.forEach((section) => observer.observe(section));
};

const initHomepageMotion = () => {
    initRails();
    initCounters();
    initTestimonials();
    initScrollReveals();
};

if (document.readyState === 'loading') {
    document.addEventListener('DOMContentLoaded', initHomepageMotion, { once: true });
} else {
    initHomepageMotion();
}


const initTestimonials = () => {
    document.querySelectorAll('[data-testimonial-slider]').forEach((slider) => {
        if (slider.dataset.testimonialReady === 'true') return;
        const slides = Array.from(slider.querySelectorAll('[data-testimonial-slide]'));
        if (slides.length === 0) return;

        slider.dataset.testimonialReady = 'true';
        const dots = Array.from(slider.parentElement.querySelectorAll('[data-testimonial-dot]'));
        const previous = slider.parentElement.querySelector('[data-testimonial-prev]');
        const next = slider.parentElement.querySelector('[data-testimonial-next]');
        let active = Math.max(0, slides.findIndex((slide) => slide.classList.contains('is-active')));
        let timer = null;
        let visible = false;
        let paused = false;

        const show = (index) => {
            active = (index + slides.length) % slides.length;
            slides.forEach((slide, i) => {
                const current = i === active;
                slide.classList.toggle('is-active', current);
                slide.setAttribute('aria-hidden', current ? 'false' : 'true');
            });
            dots.forEach((dot, i) => {
                const current = i === active;
                dot.classList.toggle('is-active', current);
                dot.setAttribute('aria-current', current ? 'true' : 'false');
            });
        };
        const stop = () => {
            if (timer !== null) window.clearInterval(timer);
            timer = null;
        };
        const start = () => {
            stop();
            if (slides.length < 2 || reducedMotion || !visible || paused || document.hidden) return;
            timer = window.setInterval(() => show(active + 1), 6500);
        };

        previous?.addEventListener('click', () => { show(active - 1); start(); });
        next?.addEventListener('click', () => { show(active + 1); start(); });
        dots.forEach((dot) => dot.addEventListener('click', () => {
            const index = Number.parseInt(dot.dataset.testimonialDot || '', 10);
            if (Number.isInteger(index)) { show(index); start(); }
        }));
        slider.addEventListener('mouseenter', () => { paused = true; stop(); });
        slider.addEventListener('mouseleave', () => { paused = false; start(); });
        slider.addEventListener('focusin', () => { paused = true; stop(); });
        slider.addEventListener('focusout', (event) => {
            if (!slider.contains(event.relatedTarget)) { paused = false; start(); }
        });
        document.addEventListener('visibilitychange', () => document.hidden ? stop() : start());

        if ('IntersectionObserver' in window) {
            const observer = new IntersectionObserver(([entry]) => {
                visible = entry.isIntersecting;
                if (visible) start(); else stop();
            }, { threshold: 0.25 });
            observer.observe(slider);
        } else {
            visible = true;
            start();
        }
        show(active);
    });
};

const initHomepageMotion = () => {
    initRails();
    initCounters();
    initTestimonials();
    initScrollReveals();
};

if (document.readyState === 'loading') {
    document.addEventListener('DOMContentLoaded', initHomepageMotion, { once: true });
} else {
    initHomepageMotion();
}


const initTestimonials = () => {
    document.querySelectorAll('[data-testimonial-slider]').forEach((slider) => {
        if (slider.dataset.testimonialReady === 'true') return;
        const slides = Array.from(slider.querySelectorAll('[data-testimonial-slide]'));
        if (slides.length === 0) return;

        slider.dataset.testimonialReady = 'true';
        const dots = Array.from(slider.parentElement.querySelectorAll('[data-testimonial-dot]'));
        const previous = slider.parentElement.querySelector('[data-testimonial-prev]');
        const next = slider.parentElement.querySelector('[data-testimonial-next]');
        let active = Math.max(0, slides.findIndex((slide) => slide.classList.contains('is-active')));
        let timer = null;
        let visible = false;
        let paused = false;

        const show = (index) => {
            active = (index + slides.length) % slides.length;
            slides.forEach((slide, i) => {
                const current = i === active;
                slide.classList.toggle('is-active', current);
                slide.setAttribute('aria-hidden', current ? 'false' : 'true');
            });
            dots.forEach((dot, i) => {
                const current = i === active;
                dot.classList.toggle('is-active', current);
                dot.setAttribute('aria-current', current ? 'true' : 'false');
            });
        };
        const stop = () => {
            if (timer !== null) window.clearInterval(timer);
            timer = null;
        };
        const start = () => {
            stop();
            if (slides.length < 2 || reducedMotion || !visible || paused || document.hidden) return;
            timer = window.setInterval(() => show(active + 1), 6500);
        };

        previous?.addEventListener('click', () => { show(active - 1); start(); });
        next?.addEventListener('click', () => { show(active + 1); start(); });
        dots.forEach((dot) => dot.addEventListener('click', () => {
            const index = Number.parseInt(dot.dataset.testimonialDot || '', 10);
            if (Number.isInteger(index)) { show(index); start(); }
        }));
        slider.addEventListener('mouseenter', () => { paused = true; stop(); });
        slider.addEventListener('mouseleave', () => { paused = false; start(); });
        slider.addEventListener('focusin', () => { paused = true; stop(); });
        slider.addEventListener('focusout', (event) => {
            if (!slider.contains(event.relatedTarget)) { paused = false; start(); }
        });
        document.addEventListener('visibilitychange', () => document.hidden ? stop() : start());

        if ('IntersectionObserver' in window) {
            const observer = new IntersectionObserver(([entry]) => {
                visible = entry.isIntersecting;
                if (visible) start(); else stop();
            }, { threshold: 0.25 });
            observer.observe(slider);
        } else {
            visible = true;
            start();
        }
        show(active);
    });
};
