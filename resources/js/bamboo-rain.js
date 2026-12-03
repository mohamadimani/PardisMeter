/*
 * Easter egg: typing the Konami code (↑ ↑ ↓ ↓ ← → ← → B A) anywhere on the site
 * lets bamboo leaves fall across the page.
 *
 * Keys are matched by `code`, not `key`, so B and A still count on a Persian
 * keyboard layout, where the same keys type «ذ» and «ش». window.bambooRain is
 * exposed so the 404 panda can set it off once it has eaten its fill.
 */

import { drop, rand, reducedMotion } from './shower';

const SEQUENCE = [
    'ArrowUp', 'ArrowUp', 'ArrowDown', 'ArrowDown',
    'ArrowLeft', 'ArrowRight', 'ArrowLeft', 'ArrowRight',
    'KeyB', 'KeyA',
];

const GREENS = ['#4d7c0f', '#65a30d', '#84cc16', '#a3e635', '#15803d'];

let position = 0;
let raining = false;

function leafSvg(color) {
    return `<svg viewBox="0 0 40 12" width="100%" height="100%" aria-hidden="true">
        <path d="M1 6C10-1 28-1 39 6 28 13 10 13 1 6Z" fill="${color}"/>
        <path d="M4 6H35" stroke="rgba(0,0,0,.18)" stroke-width=".8"/>
    </svg>`;
}

export function bambooRain() {
    if (raining || reducedMotion()) return;
    raining = true;

    for (let i = 0; i < 60; i++) {
        drop(leafSvg(GREENS[i % GREENS.length]), rand(26, 48), rand(0, 2500));
    }

    // A few pandas tumble down with the leaves.
    for (let i = 0; i < 4; i++) {
        drop('🐼', 44, rand(300, 2200));
    }

    setTimeout(() => (raining = false), 9000);
}

window.bambooRain = bambooRain;

document.addEventListener('keydown', (e) => {
    const target = e.target;
    if (target.isContentEditable || ['INPUT', 'TEXTAREA', 'SELECT'].includes(target.tagName)) return;

    if (e.code === SEQUENCE[position]) {
        position++;
        if (position === SEQUENCE.length) {
            position = 0;
            bambooRain();
        }
    } else if (e.code === 'ArrowUp') {
        // ↑↑↑ still leaves the last two presses as a valid start.
        position = position === 2 ? 2 : 1;
    } else {
        position = 0;
    }
});
