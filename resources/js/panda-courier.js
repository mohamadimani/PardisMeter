/*
 * The courier panda: after a form is sent, a panda runs across the bottom of
 * the screen holding the envelope over its head. It runs in reading direction.
 *
 * The Livewire forms call window.pandaCourier() through $this->js() once the
 * message is stored; the pricing form redirects, so its success notice carries
 * data-panda-courier and the run starts on page load instead.
 */

import { reducedMotion } from './shower';

const PANDA = `<svg viewBox="0 0 120 120" width="100%" height="100%" aria-hidden="true">
    <g class="courier-body">
        <path d="M42 66 L38 30 M78 66 L82 30" stroke="#1e293b" stroke-width="11" stroke-linecap="round"/>
        <ellipse cx="60" cy="84" rx="26" ry="22" fill="#fff" stroke="#1e293b" stroke-width="4"/>
        <circle cx="42" cy="30" r="9" fill="#1e293b"/>
        <circle cx="78" cy="30" r="9" fill="#1e293b"/>
        <circle cx="60" cy="52" r="22" fill="#fff" stroke="#1e293b" stroke-width="4"/>
        <ellipse cx="51" cy="50" rx="6" ry="8" fill="#1e293b" transform="rotate(25 51 50)"/>
        <ellipse cx="69" cy="50" rx="6" ry="8" fill="#1e293b" transform="rotate(-25 69 50)"/>
        <circle cx="52" cy="49" r="2.5" fill="#fff"/>
        <circle cx="68" cy="49" r="2.5" fill="#fff"/>
        <ellipse cx="60" cy="60" rx="4" ry="3" fill="#1e293b"/>
        <path d="M55 65 Q60 70 65 65" fill="none" stroke="#1e293b" stroke-width="2.5" stroke-linecap="round"/>
        <g transform="translate(36 2)">
            <rect width="48" height="30" fill="#fff" stroke="#1e293b" stroke-width="3"/>
            <path d="M0 0 L24 17 L48 0" fill="none" stroke="#1e293b" stroke-width="3" stroke-linejoin="round"/>
            <path d="M24 22 C20 18 17 15 20 12.5 C22 11 24 12.5 24 14 C24 12.5 26 11 28 12.5 C31 15 28 18 24 22 Z" fill="#ef4444"/>
        </g>
    </g>
    <ellipse class="courier-leg-a" cx="47" cy="108" rx="10" ry="8" fill="#1e293b"/>
    <ellipse class="courier-leg-b" cx="73" cy="108" rx="10" ry="8" fill="#1e293b"/>
</svg>`;

export function pandaCourier() {
    if (reducedMotion()) return;

    const el = document.createElement('div');
    el.className = 'panda-courier';
    el.setAttribute('aria-hidden', 'true');
    el.innerHTML = PANDA;
    el.style.cssText = 'position:fixed;left:0;bottom:1.25rem;width:80px;height:80px;z-index:65;pointer-events:none;';
    document.body.appendChild(el);

    const rtl = document.documentElement.dir === 'rtl';
    const [from, to] = rtl ? [window.innerWidth + 20, -100] : [-100, window.innerWidth + 20];

    el.animate(
        [{ transform: `translateX(${from}px)` }, { transform: `translateX(${to}px)` }],
        { duration: 3200, easing: 'linear' },
    ).finished.then(() => el.remove());
}

window.pandaCourier = pandaCourier;

if (document.querySelector('[data-panda-courier]')) {
    setTimeout(pandaCourier, 500);
}
