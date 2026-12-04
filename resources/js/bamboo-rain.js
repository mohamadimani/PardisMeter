/*
 * The legacy 404 page calls this after its visitor feeds the panda.
 * No global keyboard shortcut or page-wide Easter egg is registered here.
 */

import { drop, rand, reducedMotion } from './shower';

const GREENS = ['#4d7c0f', '#65a30d', '#84cc16', '#a3e635', '#15803d'];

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

    // Kept only for the existing 404 feeding interaction.
    for (let i = 0; i < 4; i++) {
        drop('🐼', 44, rand(300, 2200));
    }

    setTimeout(() => (raining = false), 9000);
}

window.bambooRain = bambooRain;
