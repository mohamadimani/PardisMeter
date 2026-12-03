/*
 * Accordion sidebar: only one navigation group stays open at a time.
 *
 * Filament keeps the open/closed state of the groups in an Alpine store called
 * `sidebar` and puts no limit on how many can be open at once. Here
 * toggleCollapsedGroup is wrapped so that opening one group closes the rest.
 *
 * The store API (`toggleCollapsedGroup`, `groupIsCollapsed`, `collapsedGroups`)
 * is the same in Filament v3 and v4, but the group element's Alpine data must
 * expose `label` — which it does in both, via `x-data="{ label: ... }"` in
 * the sidebar group template.
 */
/*
 * One-off reset of the persisted group state.
 *
 * Filament seeds `collapsedGroups` from the panel's ->collapsed() config only
 * when localStorage is empty. Anyone who opened the panel before that config
 * existed already has a stored "nothing is collapsed", and it is never read
 * again — so the groups keep opening expanded no matter what the server says.
 *
 * Keyed by a version string so it happens once per browser: after this, a
 * group the user opens by hand stays their choice.
 *
 * Runs synchronously, before Alpine reads the persisted value at alpine:init.
 */
(function () {
    var SEED = 'accordion-v1'

    if (localStorage.getItem('sidebarGroupsSeed') === SEED) {
        return
    }

    var labels = Array.from(document.querySelectorAll('.fi-sidebar-group'))
        .map(function (group) { return group.dataset.groupLabel })
        .filter(Boolean)

    if (labels.length) {
        localStorage.setItem('collapsedGroups', JSON.stringify(labels))
        localStorage.setItem('sidebarGroupsSeed', SEED)
    }
})();

/*
 * Landing on the dashboard closes every group.
 *
 * The dashboard is where you arrive after logging in and where you come back to
 * start something new, so it is the natural place for the sidebar to reset to a
 * clean state. This also covers "all groups closed on first login" without a
 * separate rule: login lands on the dashboard.
 *
 * Only on arrival, never while you are already there — otherwise a group you
 * opened on the dashboard would snap shut under your hand.
 *
 * Written straight to localStorage rather than through the Alpine store,
 * because at this point in the page's life the store does not exist yet. On
 * later navigations the store is updated instead, since by then it is what the
 * sidebar is actually rendering from.
 */
(function () {
    function groupLabels() {
        return Array.from(document.querySelectorAll('.fi-sidebar-group'))
            .map(function (group) { return group.dataset.groupLabel })
            .filter(Boolean)
    }

    function onDashboard() {
        return !! document.querySelector('.fi-dashboard-page')
    }

    function collapseAll() {
        var labels = groupLabels()

        if (! labels.length) {
            return
        }

        localStorage.setItem('collapsedGroups', JSON.stringify(labels))

        // Alpine is only present after the first paint; when it is, the store is
        // the live source of truth and localStorage alone would be ignored.
        if (window.Alpine && Alpine.store('sidebar')) {
            Alpine.store('sidebar').collapsedGroups = labels
        }
    }

    /*
     * Any other page opens the group it belongs to, and (accordion) closes
     * the rest. Without this, arriving from a link elsewhere — the chat, the
     * dashboard, a notification — left the current page's group shut and the
     * previously opened one open, because the stored state wins.
     */
    function openActiveGroup() {
        var group = document.querySelector('.fi-sidebar-group.fi-active')
        var label = group && group.dataset.groupLabel

        if (! label) {
            return
        }

        var others = groupLabels().filter(function (l) { return l !== label })

        localStorage.setItem('collapsedGroups', JSON.stringify(others))

        if (window.Alpine && Alpine.store('sidebar')) {
            Alpine.store('sidebar').collapsedGroups = others
        }
    }

    function sync() {
        if (onDashboard()) {
            collapseAll()
        } else {
            openActiveGroup()
        }
    }

    sync()

    // Filament moves between pages with wire:navigate, which swaps the body
    // without a page load — so a plain DOMContentLoaded listener would fire
    // once and never again.
    document.addEventListener('livewire:navigated', sync)
})();

document.addEventListener('alpine:init', () => {
    // Filament registers the sidebar store on this same event, so wait one
    // microtask to be sure it exists before wrapping it.
    queueMicrotask(() => {
        const store = Alpine.store('sidebar')

        if (! store || typeof store.toggleCollapsedGroup !== 'function') {
            return
        }

        // Every sidebar group's label, read from the element's own Alpine data.
        const allGroupLabels = () =>
            Array.from(document.querySelectorAll('.fi-sidebar-group'))
                .map((element) => {
                    try {
                        return Alpine.$data(element).label
                    } catch {
                        return null
                    }
                })
                .filter((label) => typeof label === 'string' && label.length > 0)

        const original = store.toggleCollapsedGroup.bind(store)

        store.toggleCollapsedGroup = function (group) {
            const wasCollapsed = this.groupIsCollapsed(group)

            if (! wasCollapsed) {
                // The group was open and is being closed — normal behaviour.
                original(group)

                return
            }

            // The group is being opened: collapse every other one.
            this.collapsedGroups = allGroupLabels().filter((label) => label !== group)
        }
    })
})
