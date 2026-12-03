/*
 * Back-to-top panda (resources/views/partials/panda-climber.blade.php).
 *
 * --p on the button is the scroll position, 0 at the top of the page and 1 at
 * the bottom; CSS places the panda on the stalk from it. While the page moves
 * up the paws take turns, so it looks like the panda is the one climbing.
 */

import { reducedMotion } from './shower';

const climber = document.querySelector('[data-panda-climber]');

if (climber) {
    let last = window.scrollY;
    let queued = false;
    let rest;
    let upRest;

    const update = () => {
        queued = false;

        const max = document.documentElement.scrollHeight - window.innerHeight;
        const p = max > 0 ? Math.min(Math.max(window.scrollY / max, 0), 1) : 0;

        climber.style.setProperty('--p', p.toFixed(4));
        climber.classList.toggle('is-visible', window.scrollY > 400);
        climber.classList.toggle('is-climbing', window.scrollY < last);

        // On a phone the stalk sits over the text being read, so it shows only
        // while the page moves up — the moment someone wants the top — and
        // fades a couple of seconds after (the CSS applies this below sm).
        if (window.scrollY < last) {
            climber.classList.add('is-heading-up');
            clearTimeout(upRest);
            upRest = setTimeout(() => climber.classList.remove('is-heading-up'), 2500);
        } else if (window.scrollY > last) {
            climber.classList.remove('is-heading-up');
        }
        last = window.scrollY;

        clearTimeout(rest);
        rest = setTimeout(() => climber.classList.remove('is-climbing'), 150);
    };

    window.addEventListener('scroll', () => {
        if (!queued) {
            queued = true;
            requestAnimationFrame(update);
        }
    }, { passive: true });

    climber.addEventListener('click', () => {
        window.scrollTo({ top: 0, behavior: reducedMotion() ? 'auto' : 'smooth' });
    });

    update();
}
