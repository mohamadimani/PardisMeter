/*
 * Gravity mode on phones, where nobody can type "gravity":
 *
 *  - Shake the phone: three hard jolts within a second.
 *  - Or press and hold the site name in the footer for a moment.
 *
 * Either way gravity then follows the phone's tilt (gravity.js, { tilt: true }).
 *
 * iPhones only report motion after the visitor allows it, and that question can
 * only be asked from a real tap. So on an iPhone a shake cannot be noticed
 * until permission exists; the long press is the way in there — its release
 * asks for permission and starts gravity in the same gesture.
 *
 * The physics chunk is still only downloaded when one of these happens.
 */

const JOLT = 25;       // m/s² change between two readings that counts as a jolt
const JOLTS = 3;       // jolts needed…
const WINDOW = 1000;   // …within this many ms
const HOLD = 700;      // ms of pressing that counts as a long press

const needsPermission = typeof DeviceMotionEvent !== 'undefined'
    && typeof DeviceMotionEvent.requestPermission === 'function';

let busy = false;

async function start() {
    if (busy) return;
    busy = true;

    try {
        const { startGravity, isGravityActive } = await import('./gravity');
        if (!isGravityActive()) startGravity({ tilt: true });
    } finally {
        busy = false;
    }
}

/* Shake ------------------------------------------------------------------- */

let last = null;
let jolts = 0;
let firstJolt = 0;

window.addEventListener('devicemotion', (e) => {
    const a = e.accelerationIncludingGravity;
    if (!a || a.x === null) return;

    if (last) {
        const change = Math.abs(a.x - last.x) + Math.abs(a.y - last.y) + Math.abs(a.z - last.z);

        if (change > JOLT) {
            const now = Date.now();
            if (now - firstJolt > WINDOW) {
                firstJolt = now;
                jolts = 0;
            }
            if (++jolts >= JOLTS) {
                jolts = 0;
                start();
            }
        }
    }

    last = { x: a.x, y: a.y, z: a.z };
});

/* Long press on the footer's site name ----------------------------------- */

const name = document.querySelector('[data-panda-mode]');
let pressedAt = 0;

name?.addEventListener('touchstart', () => {
    pressedAt = Date.now();
}, { passive: true });

name?.addEventListener('touchmove', () => {
    pressedAt = 0;
}, { passive: true });

name?.addEventListener('touchend', async (e) => {
    if (!pressedAt || Date.now() - pressedAt < HOLD) return;
    pressedAt = 0;

    // Not a tap: keep it from counting towards panda mode's five clicks.
    e.preventDefault();

    if (needsPermission) {
        // Asked here, inside the touch, because iOS refuses it anywhere else.
        // Gravity starts either way; without permission it simply does not tilt.
        try {
            await Promise.all([
                DeviceMotionEvent.requestPermission(),
                typeof DeviceOrientationEvent.requestPermission === 'function'
                    ? DeviceOrientationEvent.requestPermission()
                    : 'granted',
            ]);
        } catch (error) {
            // Declined or unavailable.
        }
    }

    start();
});
