@php
    /**
     * Confirms a human rendered this page, and reports how long they stayed.
     *
     * Deliberately tiny and inline: a separate file would be one more request
     * on a site whose TTFB is the thing we are trying not to make worse. It
     * carries no cookie and no identifier of its own — the key is the same
     * per-day hash the server already computed, so this adds nothing about the
     * visitor that the server did not already know.
     *
     * $visitorKey is shared by the AppServiceProvider view composer.
     */
@endphp

@if (filled($visitorKey ?? null))
    <script>
        (function () {
            var key = @js($visitorKey);
            var url = @js(route('analytics.beacon'));
            var start = Date.now();
            var sent = false;

            function send(seconds) {
                if (sent) return;
                sent = true;

                var body = new URLSearchParams({
                    key: key,
                    seconds: String(seconds),
                    width: String(window.innerWidth || 0),
                });

                // sendBeacon survives the page being closed, which a fetch() at
                // unload does not. Without it, every visitor who simply closes
                // the tab would be recorded with no time on page.
                if (navigator.sendBeacon) {
                    navigator.sendBeacon(url, body);
                } else {
                    fetch(url, { method: 'POST', body: body, keepalive: true }).catch(function () {});
                }
            }

            // Confirm the human early, so a visitor who leaves after two seconds
            // still counts as a person rather than as a suspected crawler.
            setTimeout(function () {
                if (!sent) {
                    var b = new URLSearchParams({ key: key, width: String(window.innerWidth || 0) });
                    if (navigator.sendBeacon) navigator.sendBeacon(url, b);
                }
            }, 1500);

            // Then correct the duration on the way out. visibilitychange fires on
            // mobile where unload often does not.
            document.addEventListener('visibilitychange', function () {
                if (document.visibilityState === 'hidden') {
                    send(Math.round((Date.now() - start) / 1000));
                }
            });

            window.addEventListener('pagehide', function () {
                send(Math.round((Date.now() - start) / 1000));
            });
        })();
    </script>
@endif
