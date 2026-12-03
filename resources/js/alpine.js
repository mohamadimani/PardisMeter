/*
 * Standalone Alpine for pages that do not mount a Livewire component.
 *
 * Alpine used to arrive inside livewire.js, so when that stopped loading
 * everywhere the language dropdown, the mobile menu and the hero slider all
 * went dead. Livewire ships its own Alpine, so this bundle is included only on
 * pages where Livewire is absent — loading both would throw
 * "Alpine has already been initialised".
 */
import Alpine from 'alpinejs'

window.Alpine = Alpine
Alpine.start()
