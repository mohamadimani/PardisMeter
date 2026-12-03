/*
 * Persian occasions, read off the Solar Hijri calendar in Tehran time:
 *
 *   Yalda   28 Azar → 1 Dey          pomegranate seeds fall, the pandas wear a scarf
 *   Nowruz  25 Esfand → 13 Farvardin blossoms fall, the pandas wear a flower
 *
 * The calendar comes from the browser's own Intl (ca-persian), so nothing has
 * to be updated year to year. The shower and the greeting run once per visit;
 * the pandas keep their outfit on every page. Add #yalda or #nowruz to a URL
 * to preview either one out of season.
 */

import { drop, rand, reducedMotion } from './shower';
import { toast } from './toast';

const fun = window.bambooFun || {};

function persianToday() {
    const parts = new Intl.DateTimeFormat('en-u-ca-persian-nu-latn', {
        month: 'numeric', day: 'numeric', timeZone: 'Asia/Tehran',
    }).formatToParts(new Date());

    const get = (type) => Number(parts.find((p) => p.type === type)?.value);

    return { m: get('month'), d: get('day') };
}

function current() {
    if (location.hash === '#yalda' || location.hash === '#nowruz') return location.hash.slice(1);

    const { m, d } = persianToday();

    if ((m === 9 && d >= 28) || (m === 10 && d === 1)) return 'yalda';
    if ((m === 12 && d >= 25) || (m === 1 && d <= 13)) return 'nowruz';

    return null;
}

const SEED = '<svg viewBox="0 0 10 12" width="100%" height="100%"><path d="M5 0C8 3 10 6 10 8a5 4 0 0 1-10 0C0 6 2 3 5 0Z" fill="#b91c1c"/><ellipse cx="3.5" cy="7" rx="1.2" ry="2" fill="#fecaca" opacity=".7"/></svg>';
const PETAL = (c) => `<svg viewBox="0 0 12 12" width="100%" height="100%"><path d="M6 0C9 2 12 5 12 8a6 4 0 0 1-12 0C0 5 3 2 6 0Z" fill="${c}"/></svg>`;
const PINKS = ['#fbcfe8', '#f9a8d4', '#fce7f3', '#f472b6'];

const OCCASIONS = {
    yalda: {
        greeting: () => `🍉 ${fun.yalda}`,
        shower() {
            for (let i = 0; i < 45; i++) drop(SEED, rand(10, 16), rand(0, 2500), 1.2);
            for (let i = 0; i < 3; i++) drop('🍉', 34, rand(200, 2000), 1);
        },
    },
    nowruz: {
        greeting: () => `<span class="fun-fish">🐟</span> ${fun.nowruz} 🌸`,
        shower() {
            for (let i = 0; i < 50; i++) drop(PETAL(PINKS[i % PINKS.length]), rand(12, 20), rand(0, 2500), 1);
            for (let i = 0; i < 3; i++) drop('🌸', 30, rand(200, 2000), 1);
        },
    },
};

const occasion = current();

if (occasion && fun.yalda) {
    document.documentElement.classList.add(`occasion-${occasion}`);

    const key = `occasion-shown-${occasion}`;

    if (!sessionStorage.getItem(key)) {
        sessionStorage.setItem(key, '1');

        setTimeout(() => {
            if (!reducedMotion()) OCCASIONS[occasion].shower();
            toast(OCCASIONS[occasion].greeting(), 6000);
        }, 800);
    }
}
