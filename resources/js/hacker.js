/*
 * Hacker mode (typed "hack", see secret-words.js).
 *
 * The screen goes black, Persian letters rain down in green like the Matrix,
 * and a terminal opens with a few commands (help, about, projects, hire...).
 * Commands are English, answers come in the page's language; each output line
 * gets dir="auto" so Persian reads right to left and English left to right.
 *
 * Everything typed is printed with textContent, never as HTML.
 */

import { bambooRain } from './bamboo-rain';
import { reducedMotion } from './shower';

const fun = window.bambooFun || {};
const t = fun.hacker || {};

// Array.from splits by character, not UTF-16 unit, so the emoji stays whole.
const LETTERS = Array.from('ابپتثجچحخدذرزژسشصضطظعغفقکگلمنوهی۰۱۲۳۴۵۶۷۸۹🎋');
const PANDA = [
    '   ▄▄▄       ▄▄▄   ',
    '  █████▄▄▄▄▄█████  ',
    '   ▀█▀       ▀█▀   ',
    '   █  ▄█▄ ▄█▄  █   ',
    '   █  ▀█▀ ▀█▀  █   ',
    '   ▀▄     ▼   ▄▀   ',
    '     ▀▀▄▄▄▄▄▀▀     ',
].join('\n');

let open = false;

function matrixRain(canvas) {
    const ctx = canvas.getContext('2d');
    const size = 16;
    let columns = [];
    let raf;
    let running = true;

    const resize = () => {
        canvas.width = window.innerWidth;
        canvas.height = window.innerHeight;
        columns = Array.from({ length: Math.ceil(canvas.width / size) }, () => Math.random() * -50);
    };

    const draw = () => {
        ctx.fillStyle = 'rgba(0, 0, 0, 0.08)';
        ctx.fillRect(0, 0, canvas.width, canvas.height);
        ctx.font = `${size}px monospace`;

        columns.forEach((y, i) => {
            const char = LETTERS[Math.floor(Math.random() * LETTERS.length)];
            ctx.fillStyle = Math.random() < 0.04 ? '#bbf7d0' : '#22c55e';
            ctx.fillText(char, i * size, y * size);
            columns[i] = y * size > canvas.height && Math.random() > 0.975 ? 0 : y + 1;
        });
    };

    let tick = 0;
    const loop = () => {
        // About 30 frames a second is plenty for falling letters.
        if (running && tick++ % 2 === 0) draw();
        raf = requestAnimationFrame(loop);
    };

    resize();
    window.addEventListener('resize', resize);
    if (!reducedMotion()) loop();

    return {
        toggle() { running = !running; },
        stop() {
            cancelAnimationFrame(raf);
            window.removeEventListener('resize', resize);
        },
    };
}

export function openHacker() {
    if (open) return;
    open = true;

    const overlay = document.createElement('div');
    overlay.setAttribute('data-no-gravity', '');
    overlay.setAttribute('role', 'dialog');
    overlay.setAttribute('aria-modal', 'true');
    overlay.style.cssText = 'position:fixed;inset:0;z-index:95;background:#000;';

    const canvas = document.createElement('canvas');
    canvas.style.cssText = 'position:absolute;inset:0;width:100%;height:100%;';
    overlay.appendChild(canvas);

    const term = document.createElement('div');
    term.className = 'hacker-terminal';
    term.innerHTML = `
        <div class="hacker-bar">
            <span>guest@bamboweb: ~</span>
            <button type="button" class="hacker-close" aria-label="exit">✕</button>
        </div>
        <div class="hacker-out" aria-live="polite"></div>
        <form class="hacker-line" dir="ltr">
            <label for="hacker-input">guest@bamboweb:~$</label>
            <input id="hacker-input" autocomplete="off" autocapitalize="off" spellcheck="false">
        </form>`;
    overlay.appendChild(term);
    document.body.appendChild(overlay);
    document.documentElement.style.overflow = 'hidden';

    const out = term.querySelector('.hacker-out');
    const form = term.querySelector('form');
    const input = term.querySelector('input');
    const rain = matrixRain(canvas);
    const history = [];
    let back = 0;

    const print = (text, cls = '') => {
        const line = document.createElement('div');
        line.setAttribute('dir', 'auto');
        if (cls) line.className = cls;
        line.textContent = text;
        out.appendChild(line);
        out.scrollTop = out.scrollHeight;
        return line;
    };

    const link = (text, url) => {
        const line = print(`${text} `);
        const a = document.createElement('a');
        a.href = url;
        a.textContent = url;
        a.setAttribute('dir', 'ltr');
        line.appendChild(a);
    };

    const close = () => {
        rain.stop();
        overlay.remove();
        document.documentElement.style.overflow = '';
        document.removeEventListener('keydown', onEsc);
        open = false;
    };

    const COMMANDS = {
        help: () => {
            print(t.help_title, 'hacker-dim');
            Object.entries(t.help || {}).forEach(([cmd, desc]) => {
                const line = print('');
                line.setAttribute('dir', 'ltr');
                const name = document.createElement('span');
                name.className = 'hacker-cmd';
                name.textContent = cmd.padEnd(10, ' ');
                const what = document.createElement('span');
                what.setAttribute('dir', 'auto');
                what.textContent = desc;
                line.append(name, what);
            });
        },
        about: () => print(t.about),
        projects: () => link(t.projects, t.urls.projects),
        articles: () => link(t.articles, t.urls.articles),
        hire: () => link(t.hire, t.urls.hire),
        contact: () => link(t.contact, t.urls.contact),
        whoami: () => print(t.whoami),
        ls: () => print('about.txt   projects/   hire.sh   secret.txt', 'hacker-dim'),
        'cat secret.txt': () => print(t.secret),
        'cat about.txt': () => print(t.about),
        './hire.sh': () => link(t.hire, t.urls.hire),
        panda: () => print(PANDA, 'hacker-pre'),
        bamboo: () => { print(t.bamboo); bambooRain(); },
        matrix: () => rain.toggle(),
        clear: () => { out.textContent = ''; },
        exit: close,
    };

    const run = (raw) => {
        const cmd = raw.trim().replace(/\s+/g, ' ');
        const echo = print('');
        echo.setAttribute('dir', 'ltr');
        echo.textContent = `guest@bamboweb:~$ ${raw}`;
        echo.className = 'hacker-dim';

        if (!cmd) return;
        if (cmd.startsWith('sudo')) return print(t.sudo, 'hacker-warn');

        const action = COMMANDS[cmd.toLowerCase()];
        if (action) action();
        else print((t.unknown || '').replace(':cmd', cmd), 'hacker-warn');
    };

    form.addEventListener('submit', (e) => {
        e.preventDefault();
        const value = input.value;
        if (value.trim()) history.push(value);
        back = history.length;
        input.value = '';
        run(value);
    });

    input.addEventListener('keydown', (e) => {
        if (e.key === 'ArrowUp' && back > 0) {
            input.value = history[--back];
            e.preventDefault();
        } else if (e.key === 'ArrowDown') {
            back = Math.min(back + 1, history.length);
            input.value = history[back] || '';
            e.preventDefault();
        }
    });

    const onEsc = (e) => e.key === 'Escape' && close();
    document.addEventListener('keydown', onEsc);
    term.querySelector('.hacker-close').addEventListener('click', close);
    term.addEventListener('click', (e) => {
        if (!e.target.closest('a, button')) input.focus();
    });

    // Boot sequence, typed out line by line.
    const boot = [
        ['> Initializing bamboo protocol...', 'hacker-dim'],
        ['> Bypassing panda firewall... ██████████ 100%', 'hacker-dim'],
        ['> Access granted 🐼', ''],
        [t.welcome, 'hacker-hi'],
    ];

    input.disabled = true;
    boot.forEach(([text, cls], i) => setTimeout(() => {
        if (!open) return;
        print(text, cls);
        if (i === boot.length - 1) {
            input.disabled = false;
            input.focus();
        }
    }, 350 + i * 450));
}
