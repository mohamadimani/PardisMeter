/*
 * Jalali (Solar Hijri) date picker for the admin panel.
 *
 * Written by hand rather than pulled from a package: the host cannot reach
 * github.com, so composer/npm cannot run there, and every dependency has to be
 * shipped as a vendor zip by hand. This is one file, served as a plain script.
 *
 * The conversion below is the standard jalaali algorithm (Borkowski's
 * breaks table), which is exact for the years the calendar covers — a naive
 * 33-year-cycle approximation gets leap years wrong and would silently shift
 * dates around Esfand.
 */
(function () {
    function div(a, b) { return ~~(a / b) }
    function mod(a, b) { return a - ~~(a / b) * b }

    var BREAKS = [-61, 9, 38, 199, 426, 686, 756, 818, 1111, 1181, 1210,
        1635, 2060, 2097, 2192, 2262, 2324, 2394, 2456, 3178]

    function jalCal(jy) {
        var bl = BREAKS.length, gy = jy + 621, leapJ = -14, jp = BREAKS[0]
        var jm, jump = 0, leap, n, i

        for (i = 1; i < bl; i += 1) {
            jm = BREAKS[i]
            jump = jm - jp
            if (jy < jm) break
            leapJ = leapJ + div(jump, 33) * 8 + div(mod(jump, 33), 4)
            jp = jm
        }
        n = jy - jp

        leapJ = leapJ + div(n, 33) * 8 + div(mod(n, 33) + 3, 4)
        if (mod(jump, 33) === 4 && jump - n === 4) leapJ += 1

        var leapG = div(gy, 4) - div((div(gy, 100) + 1) * 3, 4) - 150
        var march = 20 + leapJ - leapG

        if (jump - n < 6) n = n - jump + div(jump + 4, 33) * 33
        leap = mod(mod(n + 1, 33) - 1, 4)
        if (leap === -1) leap = 4

        return { leap: leap, gy: gy, march: march }
    }

    function g2d(gy, gm, gd) {
        var d = div((gy + div(gm - 8, 6) + 100100) * 1461, 4)
            + div(153 * mod(gm + 9, 12) + 2, 5) + gd - 34840408
        return d - div(div(gy + 100100 + div(gm - 8, 6), 100) * 3, 4) + 752
    }

    function d2g(jdn) {
        var j = 4 * jdn + 139361631
        j = j + div(div(4 * jdn + 183187720, 146097) * 3, 4) * 4 - 3908
        var i = div(mod(j, 1461), 4) * 5 + 308
        var gd = div(mod(i, 153), 5) + 1
        var gm = mod(div(i, 153), 12) + 1
        var gy = div(j, 1461) - 100100 + div(8 - gm, 6)
        return { gy: gy, gm: gm, gd: gd }
    }

    function j2d(jy, jm, jd) {
        var r = jalCal(jy)
        return g2d(r.gy, 3, r.march) + (jm - 1) * 31 - div(jm, 7) * (jm - 7) + jd - 1
    }

    function d2j(jdn) {
        var gy = d2g(jdn).gy, jy = gy - 621, r = jalCal(jy)
        var jdn1f = g2d(gy, 3, r.march), jd, jm, k = jdn - jdn1f

        if (k >= 0) {
            if (k <= 185) return { jy: jy, jm: 1 + div(k, 31), jd: mod(k, 31) + 1 }
            k -= 186
        } else {
            jy -= 1
            k += 179
            if (r.leap === 1) k += 1
        }
        jm = 7 + div(k, 30)
        jd = mod(k, 30) + 1
        return { jy: jy, jm: jm, jd: jd }
    }

    function isLeap(jy) { return jalCal(jy).leap === 0 }
    function monthLength(jy, jm) {
        if (jm <= 6) return 31
        if (jm <= 11) return 30
        return isLeap(jy) ? 30 : 29
    }

    var MONTHS = ['فروردین', 'اردیبهشت', 'خرداد', 'تیر', 'مرداد', 'شهریور',
        'مهر', 'آبان', 'آذر', 'دی', 'بهمن', 'اسفند']
    var WEEKDAYS = ['ش', 'ی', 'د', 'س', 'چ', 'پ', 'ج']

    function pad(n) { return (n < 10 ? '0' : '') + n }
    function toFa(s) {
        return String(s).replace(/\d/g, function (d) { return '۰۱۲۳۴۵۶۷۸۹'[d] })
    }
    function toEn(s) {
        return String(s).replace(/[۰-۹٠-٩]/g, function (d) {
            var i = '۰۱۲۳۴۵۶۷۸۹'.indexOf(d)
            return i > -1 ? i : '٠١٢٣٤٥٦٧٨٩'.indexOf(d)
        })
    }

    function parse(value) {
        var m = toEn(value || '').trim().replace(/[-.]/g, '/').match(/^(\d{4})\/(\d{1,2})\/(\d{1,2})$/)
        if (!m) return null
        var jy = +m[1], jm = +m[2], jd = +m[3]
        if (jm < 1 || jm > 12 || jd < 1 || jd > monthLength(jy, jm)) return null
        return { jy: jy, jm: jm, jd: jd }
    }

    document.addEventListener('alpine:init', function () {
        /*
         * withTime: the state is "date time" ("۱۴۰۵/۰۷/۱۹ ۱۴:۳۰") and a time
         * input sits next to the date. Used for an article's publish moment,
         * where the hour matters for scheduling; a project's completion day
         * stays date-only.
         */
        Alpine.data('jalaliPicker', function (statePath, withTime) {
            return {
                open: false,
                value: '',
                time: '',
                viewYear: 0,
                viewMonth: 0,

                init: function () {
                    var raw = String(this.$wire.get(statePath) || '').trim()

                    if (withTime) {
                        var parts = raw.split(/\s+/)
                        this.value = parts[0] || ''
                        this.time = toEn(parts[1] || '')
                    } else {
                        this.value = raw
                    }

                    var p = parse(this.value) || this.todayJalali()
                    this.viewYear = p.jy
                    this.viewMonth = p.jm

                    // Keep Livewire in step when the field is typed into directly.
                    this.$watch('value', this.sync.bind(this))
                    this.$watch('time', this.sync.bind(this))
                },

                sync: function () {
                    var v = this.value
                    if (withTime && v && this.time) v = v + ' ' + toFa(this.time)
                    this.$wire.set(statePath, v, false)
                },

                // The admin work manager always follows Tehran wall time,
                // even when the browser or hosting server is in another zone.
                nowTime: function () {
                    var parts = new Intl.DateTimeFormat('en-GB', {
                        timeZone: 'Asia/Tehran',
                        hour: '2-digit',
                        minute: '2-digit',
                        hourCycle: 'h23'
                    }).formatToParts(new Date())
                    var values = {}
                    parts.forEach(function (part) { values[part.type] = part.value })
                    return values.hour + ':' + values.minute
                },

                todayJalali: function () {
                    var parts = new Intl.DateTimeFormat('en-US', {
                        timeZone: 'Asia/Tehran',
                        year: 'numeric',
                        month: 'numeric',
                        day: 'numeric'
                    }).formatToParts(new Date())
                    var values = {}
                    parts.forEach(function (part) { values[part.type] = Number(part.value) })
                    return d2j(g2d(values.year, values.month, values.day))
                },

                get monthLabel() {
                    return MONTHS[this.viewMonth - 1] + ' ' + toFa(this.viewYear)
                },

                get weekdays() { return WEEKDAYS },

                /* Leading blanks so the 1st lands under the right weekday.
                   Jalali weeks start on Saturday; JS getDay() has Sunday = 0. */
                get days() {
                    var firstJdn = j2d(this.viewYear, this.viewMonth, 1)
                    var g = d2g(firstJdn)
                    var dow = new Date(Date.UTC(g.gy, g.gm - 1, g.gd)).getUTCDay()
                    var offset = (dow + 1) % 7

                    var cells = [], i
                    for (i = 0; i < offset; i += 1) cells.push(null)
                    var len = monthLength(this.viewYear, this.viewMonth)
                    for (i = 1; i <= len; i += 1) cells.push(i)
                    return cells
                },

                label: function (d) { return toFa(d) },

                isSelected: function (d) {
                    var p = parse(this.value)
                    return !!p && p.jy === this.viewYear && p.jm === this.viewMonth && p.jd === d
                },

                isToday: function (d) {
                    var t = this.todayJalali()
                    return t.jy === this.viewYear && t.jm === this.viewMonth && t.jd === d
                },

                prev: function () {
                    this.viewMonth -= 1
                    if (this.viewMonth < 1) { this.viewMonth = 12; this.viewYear -= 1 }
                },

                next: function () {
                    this.viewMonth += 1
                    if (this.viewMonth > 12) { this.viewMonth = 1; this.viewYear += 1 }
                },

                pick: function (d) {
                    // A date picked with no time yet gets the current time, so
                    // "publish today" means now rather than last midnight.
                    if (withTime && !this.time) this.time = this.nowTime()
                    this.value = toFa(this.viewYear + '/' + pad(this.viewMonth) + '/' + pad(d))
                    this.open = false
                },

                today: function () {
                    var t = this.todayJalali()
                    this.viewYear = t.jy
                    this.viewMonth = t.jm
                    if (withTime) this.time = this.nowTime()
                    this.pick(t.jd)
                },

                clear: function () {
                    this.value = ''
                    this.time = ''
                    this.open = false
                },
            }
        })
    })
})()
