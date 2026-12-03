/*
 * "Install the app" card on /{locale}/app (pages/app.blade.php).
 *
 * Chrome/Edge/Samsung on Android fire beforeinstallprompt: the button then
 * opens the real install dialog. iOS has no such event, so the button shows
 * the Safari "Add to Home Screen" steps instead; other browsers get the menu
 * hint. Inside the installed app the card stays hidden.
 */

const card = document.querySelector('[data-app-install]');

if (card && !document.documentElement.classList.contains('is-app')) {
    const button = card.querySelector('[data-app-install-button]');
    const isIos = /iphone|ipad|ipod/i.test(navigator.userAgent)
        || (navigator.platform === 'MacIntel' && navigator.maxTouchPoints > 1);
    let deferred = null;

    const showHint = (which) => {
        card.querySelectorAll('[data-app-install-hint]').forEach((el) => {
            el.classList.toggle('hidden', el.dataset.appInstallHint !== which);
        });
    };

    card.hidden = false;

    window.addEventListener('beforeinstallprompt', (event) => {
        event.preventDefault();
        deferred = event;
    });

    window.addEventListener('appinstalled', () => {
        card.hidden = true;
    });

    button?.addEventListener('click', async () => {
        if (deferred) {
            deferred.prompt();
            const { outcome } = await deferred.userChoice;
            deferred = null;
            if (outcome === 'accepted') card.hidden = true;
            return;
        }

        showHint(isIos ? 'ios' : 'other');
    });
}
