/*
 * Words typed anywhere on the page (outside form fields) that unlock a secret:
 *
 *   gravity  → the page falls apart and can be thrown around (gravity.js)
 *   hack     → a hacker terminal with falling letters (hacker.js)
 *
 * Letters are matched by key position (`code`), so the words also work on a
 * Persian keyboard layout. Each secret is its own chunk and is only downloaded
 * once someone types its word.
 */

const WORDS = {
    gravity: () => import('./gravity').then((m) => m.startGravity()),
    hack: () => import('./hacker').then((m) => m.openHacker()),
};

let typed = '';

document.addEventListener('keydown', (e) => {
    const target = e.target;
    if (target.isContentEditable || ['INPUT', 'TEXTAREA', 'SELECT'].includes(target.tagName)) return;
    if (e.ctrlKey || e.metaKey || e.altKey) return;

    const letter = /^Key([A-Z])$/.exec(e.code);
    if (!letter) return;

    typed = (typed + letter[1].toLowerCase()).slice(-10);

    for (const [word, unlock] of Object.entries(WORDS)) {
        if (typed.endsWith(word)) {
            typed = '';
            unlock();
        }
    }
});

window.bambooSecrets = WORDS;
