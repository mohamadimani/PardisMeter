/*
 * A short message at the bottom of the screen, for the site's little surprises.
 * Only one is shown at a time; a new one replaces the last.
 */

let current;

export function toast(html, ms = 5000) {
    current?.remove();

    const el = document.createElement('div');
    el.setAttribute('role', 'status');
    el.className = 'fun-toast fixed bottom-24 left-1/2 z-[70] max-w-[90vw] -translate-x-1/2 border border-slate-700 '
        + 'bg-slate-900 px-5 py-3 text-center text-sm font-medium text-white shadow-soft sm:bottom-8';
    el.innerHTML = html;
    document.body.appendChild(el);
    current = el;

    setTimeout(() => {
        el.classList.add('is-leaving');
        setTimeout(() => el.remove(), 400);
    }, ms);
}
