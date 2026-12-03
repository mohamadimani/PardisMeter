/*
 * Things falling down the screen: bamboo leaves for the Konami code,
 * pomegranate seeds on Yalda, blossoms at Nowruz.
 *
 * Each piece is a fixed, pointer-transparent span animated with the Web
 * Animations API and removed when it lands. Nothing runs under reduced motion.
 */

export function rand(min, max) {
    return min + Math.random() * (max - min);
}

export function reducedMotion() {
    return window.matchMedia('(prefers-reduced-motion: reduce)').matches;
}

/**
 * @param {string} html   markup or an emoji for one piece
 * @param {number} size   width in px; height follows `ratio`
 * @param {number} delay  ms before it starts falling
 * @param {number} ratio  height / width
 */
export function drop(html, size, delay, ratio = 0.3) {
    const el = document.createElement('span');
    el.innerHTML = html;
    el.setAttribute('aria-hidden', 'true');
    el.style.cssText = `position:fixed;top:-60px;left:${rand(0, 100)}vw;width:${size}px;`
        + `height:${size * ratio}px;font-size:${size * 0.6}px;line-height:1;`
        + 'pointer-events:none;z-index:60;will-change:transform;';
    document.body.appendChild(el);

    const sway = rand(40, 120) * (Math.random() < 0.5 ? -1 : 1);
    const spin = rand(-540, 540);

    el.animate(
        [
            { transform: 'translate(0, 0) rotate(0deg)', opacity: 1 },
            { transform: `translate(${sway}px, 55vh) rotate(${spin / 2}deg)`, opacity: 1, offset: 0.5 },
            { transform: `translate(${-sway / 2}px, calc(100vh + 80px)) rotate(${spin}deg)`, opacity: 0.85 },
        ],
        { duration: rand(3200, 6000), delay, easing: 'ease-in', fill: 'backwards' },
    ).finished.then(() => el.remove());
}
