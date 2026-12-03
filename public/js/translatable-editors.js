/**
 * Filament RichEditor (Trix) does not visually refresh when the
 * spatie-translatable LocaleSwitcher changes the active locale (the editor uses
 * a `wire:ignore` + deferred `$entangle`, so the server's per-locale value never
 * reaches the DOM). The server value IS correct, so our translatable pages
 * dispatch a `translatable-editors-refresh` event carrying the fresh form data
 * after each locale switch — here we push that value straight into each editor.
 */
document.addEventListener('livewire:init', () => {
    window.Livewire.on('translatable-editors-refresh', (event) => {
        const state =
            (event && event.state) ||
            (Array.isArray(event) && event[0] && event[0].state) ||
            {};

        // Let Livewire finish morphing the DOM first.
        setTimeout(() => {
            document.querySelectorAll('trix-editor').forEach((trix) => {
                if (!trix.editor) {
                    return;
                }

                const input = trix.getAttribute('input') || '';
                const key = input.replace(/^trix-value-/, '').replace(/^data\./, '');
                const value = state[key];

                if (typeof value === 'string' && trix.value !== value) {
                    trix.editor.loadHTML(value);
                }
            });
        }, 50);
    });
});
