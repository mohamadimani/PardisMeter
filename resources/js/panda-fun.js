/*
 * Small surprises spread across the public site. None of them carries any
 * information a visitor needs; they are there to make the site feel looked
 * after. Strings arrive translated in window.bambooFun (see layouts/app).
 *
 *  1. A panda and a hello in the DevTools console, for whoever reads the source.
 *  2. The tab title calls the visitor back while they are on another tab.
 *  3. A panda peeks over the footer once the visitor has scrolled to the end.
 *  4. Between 1 and 6 in the morning (the visitor's own clock) a sleepy panda
 *     dozes in the header. Add #zzz to any URL to wake it up during the day.
 */

const fun = window.bambooFun || {};

/* 1. Console ------------------------------------------------------------- */

const PANDA = [
    '  ▄▄▄           ▄▄▄  ',
    ' █████▄▄▄▄▄▄▄▄▄█████ ',
    '  ▀█▀           ▀█▀  ',
    '  █   ▄██▄  ▄██▄   █ ',
    '  █   ▀██▀  ▀██▀   █ ',
    '  ▀▄       ▼      ▄▀ ',
    '    ▀▀▄▄▄▄▄▄▄▄▄▀▀    ',
].join('\n');

if (fun.consoleTitle) {
    console.log(`%c${PANDA}`, 'font-family:monospace;font-size:12px;line-height:1.15;color:#0f172a');
    console.log(`%c${fun.consoleTitle}`, 'font-size:18px;font-weight:800;color:#16a34a');
    console.log(`%c${fun.consoleBody}\n%c${fun.quoteUrl}`, 'font-size:13px;line-height:1.8', 'font-size:13px;color:#16a34a');
}

/* 2. Tab title ----------------------------------------------------------- */

if (fun.tabAway) {
    let title = document.title;
    let restore;

    document.addEventListener('visibilitychange', () => {
        clearTimeout(restore);

        if (document.hidden) {
            title = document.title === fun.tabBack ? title : document.title;
            document.title = fun.tabAway;
        } else {
            document.title = fun.tabBack;
            restore = setTimeout(() => (document.title = title), 2500);
        }
    });
}

/* 3. Footer panda -------------------------------------------------------- */

const peek = document.querySelector('[data-footer-panda]');

if (peek && 'IntersectionObserver' in window) {
    // Watches the last strip of the footer, so it only counts once the visitor
    // is really at the bottom — and only after a real scroll, so a short page
    // that fits on screen does not congratulate anyone for reading it.
    const end = peek.closest('footer').lastElementChild;

    new IntersectionObserver(([entry]) => {
        peek.classList.toggle('is-peeking', entry.isIntersecting && window.scrollY > 300);
    }, { threshold: 0.9 }).observe(end);
}

/* 4. Sleepy panda -------------------------------------------------------- */

const sleepy = document.querySelector('[data-sleepy-panda]');
const hour = new Date().getHours();

if (sleepy && ((hour >= 1 && hour < 6) || location.hash === '#zzz')) {
    sleepy.hidden = false;
}
