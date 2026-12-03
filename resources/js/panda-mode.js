/*
 * Panda mode: five quick clicks on the site name in the footer turn the whole
 * site black and white. It lasts for the visit (sessionStorage), and a button
 * at the bottom brings the colour back. The class is put on <html> by an
 * inline script in the layout's <head>, so pages do not flash colour first.
 */

import { toast } from './toast';

const fun = window.bambooFun || {};
const root = document.documentElement;
const trigger = document.querySelector('[data-panda-mode]');

let clicks = 0;
let timer;
let button;

function showButton() {
    button = document.createElement('button');
    button.type = 'button';
    button.className = 'fixed bottom-6 left-1/2 z-[70] -translate-x-1/2 border border-slate-900 bg-white px-4 py-2 '
        + 'text-sm font-bold text-slate-900 shadow-soft hover:bg-slate-100';
    button.textContent = fun.pandaModeOff;
    button.addEventListener('click', () => set(false));
    document.body.appendChild(button);
}

function set(on) {
    root.classList.toggle('panda-mode', on);

    if (on) {
        sessionStorage.setItem('pandaMode', '1');
        showButton();
        toast(fun.pandaModeOn);
    } else {
        sessionStorage.removeItem('pandaMode');
        button?.remove();
    }
}

if (root.classList.contains('panda-mode')) showButton();

trigger?.addEventListener('click', () => {
    clearTimeout(timer);
    timer = setTimeout(() => (clicks = 0), 1500);

    if (++clicks === 5) {
        clicks = 0;
        set(!root.classList.contains('panda-mode'));
    }
});
