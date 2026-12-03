/*
 * Amount fields (App\Support\Money::input → data-toman): the amount in
 * Persian words under the field, e.g. "دوازده میلیون و پانصد هزار تومان",
 * so a missing or extra zero is obvious at a glance. The thousands
 * separators themselves come from the field's $money mask.
 *
 * Persian/Arabic digits typed on a Persian keyboard are turned into Latin
 * digits first (capture phase, before the mask sees them), otherwise the mask
 * would drop them.
 *
 * Fields appear later too (repeaters, modals, wire:navigate), so they are
 * picked up on input and by a MutationObserver rather than once on load.
 */
(function () {
    var ONES = ['', 'یک', 'دو', 'سه', 'چهار', 'پنج', 'شش', 'هفت', 'هشت', 'نه']
    var TEENS = ['ده', 'یازده', 'دوازده', 'سیزده', 'چهارده', 'پانزده', 'شانزده', 'هفده', 'هجده', 'نوزده']
    var TENS = ['', '', 'بیست', 'سی', 'چهل', 'پنجاه', 'شصت', 'هفتاد', 'هشتاد', 'نود']
    var HUNDREDS = ['', 'صد', 'دویست', 'سیصد', 'چهارصد', 'پانصد', 'ششصد', 'هفتصد', 'هشتصد', 'نهصد']
    var SCALES = ['', 'هزار', 'میلیون', 'میلیارد', 'هزار میلیارد']

    function threeDigits(n) {
        var parts = []
        var h = Math.floor(n / 100), rest = n % 100
        if (h) parts.push(HUNDREDS[h])
        if (rest >= 10 && rest < 20) parts.push(TEENS[rest - 10])
        else {
            if (Math.floor(rest / 10)) parts.push(TENS[Math.floor(rest / 10)])
            if (rest % 10) parts.push(ONES[rest % 10])
        }
        return parts.join(' و ')
    }

    function toWords(n) {
        if (! n) return 'صفر'
        var groups = []
        var i = 0
        while (n > 0 && i < SCALES.length) {
            var g = n % 1000
            // "هزار", not "یک هزار".
            if (g) groups.unshift(g === 1 && i === 1 ? SCALES[i] : threeDigits(g) + (SCALES[i] ? ' ' + SCALES[i] : ''))
            n = Math.floor(n / 1000)
            i++
        }
        return groups.join(' و ')
    }

    function latinDigits(s) {
        return String(s).replace(/[۰-۹]/g, function (d) { return '۰۱۲۳۴۵۶۷۸۹'.indexOf(d) })
            .replace(/[٠-٩]/g, function (d) { return '٠١٢٣٤٥٦٧٨٩'.indexOf(d) })
    }

    function hintFor(input) {
        var wrap = input.closest('.fi-input-wrp') || input
        var hint = wrap.nextElementSibling
        if (! hint || ! hint.classList || ! hint.classList.contains('toman-words')) {
            hint = document.createElement('div')
            hint.className = 'toman-words'
            hint.setAttribute('aria-live', 'polite')
            wrap.insertAdjacentElement('afterend', hint)
        }
        return hint
    }

    function update(input) {
        var digits = latinDigits(input.value).replace(/\D/g, '')
        var hint = hintFor(input)
        var n = digits === '' ? 0 : Number(digits)
        hint.textContent = digits === '' ? '' : toWords(n) + ' تومان'
    }

    function scan(root) {
        (root.querySelectorAll ? root : document).querySelectorAll('input[data-toman]').forEach(update)
    }

    // Persian digits → Latin before the mask handles the event.
    document.addEventListener('input', function (e) {
        var el = e.target
        if (! el.matches || ! el.matches('input[data-toman]')) return
        var fixed = latinDigits(el.value)
        if (fixed !== el.value) {
            el.value = fixed
        }
    }, true)

    // Words after the mask has formatted the value.
    document.addEventListener('input', function (e) {
        if (e.target.matches && e.target.matches('input[data-toman]')) {
            setTimeout(function () { update(e.target) }, 0)
        }
    })

    function start() {
        scan(document)
        new MutationObserver(function (mutations) {
            mutations.forEach(function (m) {
                m.addedNodes.forEach(function (node) {
                    if (node.nodeType !== 1) return
                    if (node.matches && node.matches('input[data-toman]')) update(node)
                    else if (node.querySelector && node.querySelector('input[data-toman]')) scan(node)
                })
            })
        }).observe(document.body, { childList: true, subtree: true })
    }

    if (document.readyState === 'loading') document.addEventListener('DOMContentLoaded', start)
    else start()
    document.addEventListener('livewire:navigated', function () { scan(document) })
    // Livewire morphs values in place (no new node), e.g. after a save.
    document.addEventListener('livewire:init', function () {
        if (window.Livewire && Livewire.hook) Livewire.hook('morph.updated', function (ctx) {
            if (ctx.el && ctx.el.matches && ctx.el.matches('input[data-toman]')) setTimeout(function () { update(ctx.el) }, 0)
        })
    })

    window.tomanWords = toWords
})()
