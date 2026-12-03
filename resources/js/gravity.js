/*
 * Gravity mode (typed "gravity", see secret-words.js; on phones, a shake or a
 * long press on the footer's site name, see shake-gravity.js).
 *
 * With { tilt: true } gravity follows the phone: tilting it tips the whole pile
 * towards that side. A ceiling is added in that mode, since "down" can now
 * point up.
 *
 * Every visible piece of the page — headings, paragraphs, images, buttons,
 * links — is lifted into a full-screen stage and handed to a physics engine
 * (Matter.js), one after another, so the page falls apart and piles up at the
 * bottom of the screen. Pieces can be grabbed and thrown with the mouse or a
 * finger. "Put it all back" flies every piece home to where it came from.
 *
 * Each piece leaves an invisible clone of itself behind, so the layout under
 * the stage does not collapse, and it takes its inherited text styles with it,
 * since it no longer sits inside the elements it inherited them from.
 */

import Matter from 'matter-js';
import { toast } from './toast';

const { Engine, Bodies, Body, Composite, Mouse, MouseConstraint } = Matter;

const fun = window.bambooFun || {};

const SELECTOR = 'h1, h2, h3, h4, p, li, img, svg, a, button, input, textarea, select, label, figure, blockquote, table';
const INHERITED = ['color', 'fontFamily', 'fontSize', 'fontWeight', 'fontStyle', 'lineHeight', 'letterSpacing',
    'textAlign', 'direction', 'whiteSpace', 'textTransform', 'wordSpacing', 'listStyleType'];
const MAX_PIECES = 140;

let active = false;

function candidates() {
    const vw = window.innerWidth;
    const vh = window.innerHeight;
    const picked = [];

    for (const el of document.body.querySelectorAll(SELECTOR)) {
        if (el.closest('[data-no-gravity]') || picked.some((p) => p.contains(el))) continue;

        const rect = el.getBoundingClientRect();
        const style = getComputedStyle(el);

        if (rect.width < 8 || rect.height < 8) continue;
        if (rect.bottom <= 0 || rect.top >= vh || rect.right <= 0 || rect.left >= vw) continue;
        if (rect.width > vw * 0.95 && rect.height > vh * 0.6) continue;
        if (style.visibility === 'hidden' || style.display === 'none' || +style.opacity === 0) continue;

        picked.push(el);
        if (picked.length === MAX_PIECES) break;
    }

    return picked;
}

function restoreStyle(p) {
    if (p.style === null) p.el.removeAttribute('style');
    else p.el.setAttribute('style', p.style);
}

/**
 * Gravity from the phone's tilt: beta is front/back, gamma is left/right, in
 * degrees. Rotated by the screen orientation so "down" stays down in landscape.
 */
function tiltToGravity(beta, gamma) {
    const angle = (screen.orientation && screen.orientation.angle) || window.orientation || 0;
    const clamp = (v) => Math.max(-1, Math.min(1, v / 45));
    const [x, y] = [clamp(gamma), clamp(beta)];

    // 90: turned anticlockwise, the phone's top now points left.
    switch ((angle + 360) % 360) {
        case 90: return [y, x];
        case 180: return [-x, -y];
        case 270: return [-y, -x];
        default: return [x, y];
    }
}

export function isGravityActive() {
    return active;
}

export function startGravity({ tilt = false } = {}) {
    if (active) return;
    active = true;

    const stage = document.createElement('div');
    stage.setAttribute('data-no-gravity', '');
    stage.style.cssText = 'position:fixed;inset:0;z-index:80;overflow:hidden;cursor:grab;touch-action:none;';

    // Pieces are links and buttons; while they fly around they are toys, not controls.
    stage.addEventListener('click', (e) => { e.preventDefault(); e.stopPropagation(); }, true);
    stage.addEventListener('dragstart', (e) => e.preventDefault());

    // Snapshot everything first, then move: moving one piece would shift the rest.
    const pieces = candidates().map((el) => {
        const rect = el.getBoundingClientRect();
        const computed = getComputedStyle(el);
        const placeholder = el.cloneNode(true);

        placeholder.style.visibility = 'hidden';
        placeholder.removeAttribute('id');
        placeholder.querySelectorAll('[id]').forEach((n) => n.removeAttribute('id'));

        return {
            el,
            placeholder,
            rect,
            style: el.getAttribute('style'),
            inherited: INHERITED.map((prop) => [prop, computed[prop]]),
            display: computed.display,
            w: rect.width,
            h: rect.height,
        };
    });

    pieces.forEach((p) => {
        p.el.replaceWith(p.placeholder);

        p.inherited.forEach(([prop, value]) => (p.el.style[prop] = value));
        Object.assign(p.el.style, {
            position: 'absolute',
            left: '0',
            top: '0',
            margin: '0',
            boxSizing: 'border-box',
            width: `${p.w}px`,
            height: `${p.h}px`,
            maxWidth: 'none',
            display: p.display === 'inline' ? 'inline-block' : p.display,
            transformOrigin: '50% 50%',
            willChange: 'transform',
            userSelect: 'none',
            transform: `translate(${p.rect.left}px, ${p.rect.top}px)`,
        });

        stage.appendChild(p.el);
    });

    document.body.appendChild(stage);
    document.documentElement.style.overflow = 'hidden';

    /* Physics ------------------------------------------------------------- */

    const W = window.innerWidth;
    const H = window.innerHeight;
    const engine = Engine.create();
    engine.gravity.y = 1.1;

    // Floor and two tall walls. Without tilt there is no ceiling, so a hard
    // throw can fly up and fall back down; with tilt gravity can point up, so
    // the screen is closed off a little above its top edge.
    const wall = { isStatic: true };
    Composite.add(engine.world, [
        Bodies.rectangle(W / 2, H + 50, W * 3, 100, wall),
        Bodies.rectangle(-50, H / 2 - 1000, 100, H * 2 + 2000, wall),
        Bodies.rectangle(W + 50, H / 2 - 1000, 100, H * 2 + 2000, wall),
    ]);

    if (tilt) Composite.add(engine.world, Bodies.rectangle(W / 2, -150, W * 3, 100, wall));

    const onTilt = (e) => {
        if (e.beta === null || e.gamma === null) return;
        [engine.gravity.x, engine.gravity.y] = tiltToGravity(e.beta, e.gamma).map((v) => v * 1.1);
    };
    if (tilt) window.addEventListener('deviceorientation', onTilt);

    pieces.forEach((p) => {
        p.body = Bodies.rectangle(p.rect.left + p.w / 2, p.rect.top + p.h / 2, Math.max(p.w, 4), Math.max(p.h, 4), {
            restitution: 0.25,
            friction: 0.5,
            frictionAir: 0.012,
            chamfer: { radius: 2 },
        });
    });

    // Released one by one, in a random order, so the page crumbles instead of
    // dropping as a slab.
    const queue = [...pieces].sort(() => Math.random() - 0.5);
    const timers = queue.map((p, i) => setTimeout(() => {
        Body.setAngularVelocity(p.body, (Math.random() - 0.5) * 0.05);
        Composite.add(engine.world, p.body);
        p.live = true;
    }, 150 + (i / queue.length) * 1600));

    const mouse = Mouse.create(stage);
    mouse.pixelRatio = 1;
    const drag = MouseConstraint.create(engine, { mouse, constraint: { stiffness: 0.2, render: { visible: false } } });
    Composite.add(engine.world, drag);

    let raf;
    let last = performance.now();

    const step = (now) => {
        Engine.update(engine, Math.min(now - last, 33));
        last = now;

        for (const p of pieces) {
            if (!p.live) continue;
            const { x, y } = p.body.position;
            p.el.style.transform = `translate(${x - p.w / 2}px, ${y - p.h / 2}px) rotate(${p.body.angle}rad)`;
        }

        raf = requestAnimationFrame(step);
    };
    raf = requestAnimationFrame(step);

    /* Putting it back ----------------------------------------------------- */

    const button = document.createElement('button');
    button.type = 'button';
    button.setAttribute('data-no-gravity', '');
    button.className = 'fixed left-1/2 top-4 z-[90] -translate-x-1/2 border border-slate-900 bg-white px-5 py-2.5 '
        + 'text-sm font-bold text-slate-900 shadow-soft hover:bg-slate-100';
    button.textContent = fun.gravityRestore;
    document.body.appendChild(button);

    const restore = () => {
        cancelAnimationFrame(raf);
        timers.forEach(clearTimeout);
        document.removeEventListener('keydown', onKey);
        window.removeEventListener('deviceorientation', onTilt);
        button.remove();

        // Where each piece lies now, measured before it goes home.
        const from = pieces.map((p) => (p.live
            ? { x: p.body.position.x - p.w / 2, y: p.body.position.y - p.h / 2, angle: p.body.angle }
            : { x: p.rect.left, y: p.rect.top, angle: 0 }));

        pieces.forEach((p) => {
            restoreStyle(p);
            p.placeholder.replaceWith(p.el);
        });

        stage.remove();
        document.documentElement.style.overflow = '';
        Mouse.clearSourceEvents(mouse);
        Composite.clear(engine.world);
        Engine.clear(engine);

        // Fly home: start each piece where it lay, then transition the offset away.
        pieces.forEach((p, i) => {
            const home = p.el.getBoundingClientRect();

            p.el.style.transition = 'none';
            p.el.style.transformOrigin = '50% 50%';
            p.el.style.transform = `translate(${from[i].x - home.left}px, ${from[i].y - home.top}px) rotate(${from[i].angle}rad)`;
        });

        void document.body.offsetWidth;

        pieces.forEach((p, i) => {
            p.el.style.transition = `transform 0.7s cubic-bezier(0.34, 1.3, 0.64, 1) ${Math.min(i * 6, 300)}ms`;
            p.el.style.transform = '';
        });

        setTimeout(() => {
            pieces.forEach(restoreStyle);
            active = false;
        }, 1100);
    };

    const onKey = (e) => e.key === 'Escape' && restore();
    button.addEventListener('click', restore);
    document.addEventListener('keydown', onKey);

    toast(tilt ? fun.gravityTilt : fun.gravityOn, 4000);
}
