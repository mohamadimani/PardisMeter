import './bootstrap';
import './bamboo-rain';
import './panda-fun';
import './occasions';
import './copy-sign';
import './panda-mode';
import './reading-bamboo';
import './panda-climber';
import './panda-courier';
import './secret-words';
import './shake-gravity';
import './phone-card';
import './app-install';

// The offline page with the Panda Runner game (public/sw.js, public/offline.html).
if ('serviceWorker' in navigator) {
    window.addEventListener('load', () => navigator.serviceWorker.register('/sw.js').catch(() => {}));
}
