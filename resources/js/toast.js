/*
 * Small, accessible status message used for lightweight interface feedback.
 * A new message replaces the previous one.
 */

let current;

export function toast(message, ms = 4000) {
    current?.remove();

    const el = document.createElement('div');
    el.setAttribute('role', 'status');
    el.className = 'site-toast fixed bottom-24 left-1/2 z-[70] max-w-[90vw] -translate-x-1/2 border border-slate-700 '
        + 'bg-slate-900 px-5 py-3 text-center text-sm font-medium text-white shadow-soft sm:bottom-8';
    el.textContent = String(message ?? '');
    document.body.appendChild(el);
    current = el;

    setTimeout(() => {
        el.classList.add('is-leaving');
        setTimeout(() => el.remove(), 400);
    }, ms);
}
