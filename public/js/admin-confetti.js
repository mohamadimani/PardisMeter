/*
 * Confetti for opening a new request in the panel.
 *
 * EditPricingRequest and EditQuoteRequest call window.bambooConfetti() through
 * Livewire's $this->js() the first time an unread request is opened — the same
 * moment the panel marks it read — so it fires once per request, never again.
 *
 * Plain DOM and the Web Animations API, no library: like the rest of the panel's
 * scripts this is served straight from public/ with no build step.
 */
(function () {
    var COLORS = ['#16a34a', '#84cc16', '#f59e0b', '#ef4444', '#3b82f6', '#a855f7', '#ec4899'];
    var EXTRAS = ['🎉', '🐼', '🎋'];

    function rand(min, max) {
        return min + Math.random() * (max - min);
    }

    function piece(content, isEmoji) {
        var el = document.createElement('span');
        var size = isEmoji ? 26 : rand(7, 12);

        el.setAttribute('aria-hidden', 'true');
        el.style.cssText = 'position:fixed;top:-30px;left:' + rand(0, 100) + 'vw;z-index:100;pointer-events:none;'
            + (isEmoji
                ? 'font-size:' + size + 'px;line-height:1;'
                : 'width:' + size + 'px;height:' + size * 0.45 + 'px;background:' + content + ';border-radius:1px;');
        if (isEmoji) el.textContent = content;
        document.body.appendChild(el);

        var drift = rand(-140, 140);
        var spin = rand(-900, 900);

        el.animate(
            [
                { transform: 'translate(0, 0) rotate(0deg)' },
                { transform: 'translate(' + drift + 'px, calc(100vh + 60px)) rotate(' + spin + 'deg)' },
            ],
            { duration: rand(2500, 4500), delay: rand(0, 900), easing: 'cubic-bezier(.25,.6,.5,1)', fill: 'backwards' }
        ).finished.then(function () { el.remove(); });
    }

    window.bambooConfetti = function () {
        if (window.matchMedia('(prefers-reduced-motion: reduce)').matches) return;

        for (var i = 0; i < 140; i++) piece(COLORS[i % COLORS.length], false);
        for (var j = 0; j < 8; j++) piece(EXTRAS[j % EXTRAS.length], true);
    };
})();
