/*
 * Home hero globe: an orthographic d3-geo projection drawn on <canvas>.
 *
 * - Land is a field of dots (resources/data/globe-dots.json, generated; see docs/map-generation.md).
 * - Threads arc above the surface from diaspora cities to Yola, with a light travelling home.
 * - Drag (mouse or touch) or arrow keys turn it; it spins slowly on its own and coasts after a flick.
 * - focus(code) turns the globe to show the thread from that country to Yola.
 * - prefers-reduced-motion: no spin, no travelling lights; it only redraws when the visitor turns it.
 * - Paused while off-screen or in a background tab.
 */
import { geoDistance, geoGraticule10, geoInterpolate, geoOrthographic, geoPath } from 'd3-geo';
import dots from '../data/globe-dots.json';

const YOLA = [12.4954, 9.2035];
const START = [-8, -20];
const SPIN = 0.004; // degrees per millisecond (about 4° a second)
const COLORS = {
    oceanLight: '#1e6b60',
    ocean: '#0c3e38',
    oceanDeep: '#06211e',
    land: '213, 231, 227',
    thread: '223, 170, 85',
    threadBright: '255, 244, 223',
    label: '255, 255, 255',
};

const RAD = Math.PI / 180;
const DOT_BANDS = 6; // dots are filled in a few depth bands rather than one by one

// Land dots as unit vectors, worked out once: [cos φ cos λ, cos φ sin λ, sin φ]
const DOT_COUNT = dots.length / 2;
const DOT_A = new Float32Array(DOT_COUNT);
const DOT_B = new Float32Array(DOT_COUNT);
const DOT_Z = new Float32Array(DOT_COUNT);
for (let i = 0; i < DOT_COUNT; i++) {
    const lambda = (dots[i * 2] / 10) * RAD;
    const phi = (dots[i * 2 + 1] / 10) * RAD;
    DOT_A[i] = Math.cos(phi) * Math.cos(lambda);
    DOT_B[i] = Math.cos(phi) * Math.sin(lambda);
    DOT_Z[i] = Math.sin(phi);
}

// The same turn as d3's geoRotation([λ, φ]), as plain sines and cosines (no allocation per point)
function turn([lambda, phi]) {
    return { cl: Math.cos(lambda * RAD), sl: Math.sin(lambda * RAD), cp: Math.cos(phi * RAD), sp: Math.sin(phi * RAD) };
}

const ease = (t) => (t < 0.5 ? 4 * t * t * t : 1 - Math.pow(-2 * t + 2, 3) / 2);
const clamp = (v, lo, hi) => Math.min(hi, Math.max(lo, v));
const wrap = (deg) => ((((deg + 180) % 360) + 360) % 360) - 180;

export function createGlobe(canvas, { points, ambient, labelled, reducedMotion }) {
    const ctx = canvas.getContext('2d');
    const projection = geoOrthographic().clipAngle(90).precision(0.6);
    const path = geoPath(projection, ctx);
    const graticule = geoGraticule10();
    const backdrop = document.createElement('canvas'); // halo, ocean and rim: redrawn only on resize

    let width = 0;
    let dpr = 1;
    let radius = 0;
    let rotation = [...START];
    let velocity = [0, 0];
    let dragging = null;
    let transition = null;
    let focused = null; // { code, place, label, startedAt }
    let idleUntil = 0;
    let visible = true;
    let frame = null;
    let startedAt = performance.now();
    let ready = false;

    // The threads drawn on load: one great circle from each city to Yola
    const threads = ambient
        .filter((code) => points[code])
        .map((code, i) => {
            const [lon, lat, , city] = points[code];
            return { place: [lon, lat], label: labelled.includes(code) ? city : null, delay: 250 + i * 110, phase: Math.random() };
        });

    function resize() {
        const rect = canvas.getBoundingClientRect();
        dpr = Math.min(window.devicePixelRatio || 1, 2);
        width = rect.width;
        canvas.width = Math.round(width * dpr);
        canvas.height = Math.round(width * dpr);
        radius = width * 0.42;
        projection.scale(radius * dpr).translate([(width / 2) * dpr, (width / 2) * dpr]);
        paintBackdrop();
        draw(performance.now());
    }

    // A unit vector [a, b, z] after the turn m, seen from the viewer: x right, y up, z towards us
    function view(a, b, z, m) {
        const x = a * m.cl - b * m.sl;
        return [b * m.cl + a * m.sl, z * m.cp + x * m.sp, x * m.cp - z * m.sp];
    }

    function toView([lon, lat], m) {
        const phi = lat * RAD;
        const lambda = lon * RAD;
        return view(Math.cos(phi) * Math.cos(lambda), Math.cos(phi) * Math.sin(lambda), Math.sin(phi), m);
    }

    function paintBackdrop() {
        const size = Math.round(width * dpr);
        const c = size / 2;
        const r = radius * dpr;
        backdrop.width = size;
        backdrop.height = size;
        const g = backdrop.getContext('2d');

        // Atmosphere
        const halo = g.createRadialGradient(c, c, r * 0.92, c, c, r * 1.2);
        halo.addColorStop(0, 'rgba(169, 206, 198, 0.45)');
        halo.addColorStop(1, 'rgba(169, 206, 198, 0)');
        g.fillStyle = halo;
        g.beginPath();
        g.arc(c, c, r * 1.2, 0, Math.PI * 2);
        g.fill();

        // Ocean, lit from the top left
        const ocean = g.createRadialGradient(c - r * 0.35, c - r * 0.4, r * 0.1, c, c, r);
        ocean.addColorStop(0, COLORS.oceanLight);
        ocean.addColorStop(0.6, COLORS.ocean);
        ocean.addColorStop(1, COLORS.oceanDeep);
        g.fillStyle = ocean;
        g.beginPath();
        g.arc(c, c, r, 0, Math.PI * 2);
        g.fill();
    }

    function screen(v, lift = 0) {
        const c = (width / 2) * dpr;
        const r = radius * dpr * (1 + lift);
        return [c + v[0] * r, c - v[1] * r];
    }

    // A thread lifted above the surface; segments hidden behind the globe are skipped
    function strokeArc(from, to, m, progress, style) {
        const interpolate = geoInterpolate(from, to);
        const distance = geoDistance(from, to);
        const height = Math.min(0.08 + distance * 0.12, 0.36);
        const steps = Math.max(12, Math.round(distance * 40));
        const end = Math.round(steps * progress);

        ctx.beginPath();
        let pen = false;
        for (let i = 0; i <= end; i++) {
            const t = i / steps;
            const lift = height * Math.sin(Math.PI * t);
            const v = toView(interpolate(t), m);
            const hidden = v[2] < 0 && Math.hypot(v[0], v[1]) * (1 + lift) < 1;
            if (hidden) {
                pen = false;
                continue;
            }
            const [x, y] = screen(v, lift);
            pen ? ctx.lineTo(x, y) : ctx.moveTo(x, y);
            pen = true;
        }
        ctx.strokeStyle = style.color;
        ctx.lineWidth = style.width * dpr;
        ctx.lineCap = 'round';
        ctx.stroke();

        return { interpolate, height };
    }

    function travellingLight(arc, t, m) {
        const lift = arc.height * Math.sin(Math.PI * t);
        const v = toView(arc.interpolate(t), m);
        if (v[2] < 0 && Math.hypot(v[0], v[1]) * (1 + lift) < 1) return;
        const [x, y] = screen(v, lift);
        const glow = ctx.createRadialGradient(x, y, 0, x, y, 7 * dpr);
        glow.addColorStop(0, `rgba(${COLORS.threadBright}, ${Math.sin(Math.PI * t)})`);
        glow.addColorStop(1, `rgba(${COLORS.thread}, 0)`);
        ctx.fillStyle = glow;
        ctx.beginPath();
        ctx.arc(x, y, 7 * dpr, 0, Math.PI * 2);
        ctx.fill();
    }

    function marker(lonLat, m, { size, color, label, bold = false }) {
        const v = toView(lonLat, m);
        if (v[2] <= 0.02) return;
        const [x, y] = screen(v);
        ctx.globalAlpha = clamp(v[2] * 2, 0, 1);
        ctx.fillStyle = color;
        ctx.beginPath();
        ctx.arc(x, y, size * dpr, 0, Math.PI * 2);
        ctx.fill();

        if (label) {
            ctx.font = `${bold ? 600 : 500} ${(bold ? 13 : 11.5) * dpr}px "Inter Variable", system-ui, sans-serif`;
            // Labels near the rim point inwards so they never fall off the canvas
            const outward = Math.abs(v[0]) < 0.55 ? v[0] >= 0 : v[0] < 0;
            ctx.textAlign = outward ? 'left' : 'right';
            ctx.textBaseline = 'middle';
            const dx = (outward ? 1 : -1) * (size + 5) * dpr;
            ctx.lineWidth = 3 * dpr;
            ctx.strokeStyle = 'rgba(6, 33, 30, 0.55)';
            ctx.strokeText(label, x + dx, y);
            ctx.fillStyle = `rgba(${COLORS.label}, ${bold ? 1 : 0.85})`;
            ctx.fillText(label, x + dx, y);
        }
        ctx.globalAlpha = 1;
    }

    function draw(now) {
        if (!width) return;
        const size = width * dpr;
        const c = size / 2;
        const r = radius * dpr;
        const m = turn(rotation);
        projection.rotate(rotation);
        ctx.clearRect(0, 0, size, size);

        ctx.drawImage(backdrop, 0, 0);

        ctx.beginPath();
        path(graticule);
        ctx.strokeStyle = 'rgba(213, 231, 227, 0.07)';
        ctx.lineWidth = 1 * dpr;
        ctx.stroke();

        // Land dots, fading towards the edge so the globe reads as round
        const dot = Math.max(1.1, width / 340) * dpr;
        const bands = Array.from({ length: DOT_BANDS }, () => new Path2D());
        for (let i = 0; i < DOT_COUNT; i++) {
            const x = DOT_A[i] * m.cl - DOT_B[i] * m.sl;
            const depth = x * m.cp - DOT_Z[i] * m.sp;
            if (depth <= 0) continue;
            const sx = c + (DOT_B[i] * m.cl + DOT_A[i] * m.sl) * r;
            const sy = c - (DOT_Z[i] * m.cp + x * m.sp) * r;
            const s = dot * (0.55 + 0.45 * depth);
            bands[Math.min(DOT_BANDS - 1, (depth * DOT_BANDS) | 0)].rect(sx - s / 2, sy - s / 2, s, s);
        }
        ctx.fillStyle = `rgb(${COLORS.land})`;
        bands.forEach((band, i) => {
            ctx.globalAlpha = 0.18 + (0.72 * (i + 0.5)) / DOT_BANDS;
            ctx.fill(band);
        });
        ctx.globalAlpha = 1;

        // Rim light
        ctx.beginPath();
        ctx.arc(c, c, r, 0, Math.PI * 2);
        ctx.strokeStyle = 'rgba(213, 231, 227, 0.35)';
        ctx.lineWidth = 1 * dpr;
        ctx.stroke();

        const elapsed = now - startedAt;
        const calm = reducedMotion.matches;

        // Ambient threads (dimmed while a country is picked)
        const ambientAlpha = focused ? 0.22 : 0.75;
        for (const thread of threads) {
            const progress = calm ? 1 : clamp((elapsed - thread.delay) / 1400, 0, 1);
            if (progress <= 0) continue;
            const arc = strokeArc(thread.place, YOLA, m, ease(progress), {
                color: `rgba(${COLORS.thread}, ${ambientAlpha})`,
                width: 1.4,
            });
            if (!calm && !focused && progress === 1) {
                const t = ((elapsed / 3200 + thread.phase) % 1);
                travellingLight(arc, t, m);
            }
            marker(thread.place, m, {
                size: 2.6,
                color: `rgba(255, 255, 255, ${focused ? 0.4 : 0.9})`,
                label: focused ? null : thread.label,
            });
        }

        // The visitor's country
        if (focused) {
            const progress = calm ? 1 : clamp((now - focused.startedAt) / focused.duration, 0, 1);
            const arc = strokeArc(focused.place, YOLA, m, ease(progress), {
                color: `rgba(${COLORS.thread}, 1)`,
                width: 3,
            });
            if (!calm && progress === 1) travellingLight(arc, ((now - focused.startedAt - focused.duration) / 2600) % 1, m);
            marker(focused.place, m, { size: 4.5, color: '#fbfaf7', label: focused.label, bold: true });
        }

        // Yola, with a slow pulse
        const yola = toView(YOLA, m);
        if (yola[2] > 0) {
            const [x, y] = screen(yola);
            if (!calm) {
                const t = (elapsed % 2400) / 2400;
                ctx.beginPath();
                ctx.arc(x, y, (4 + t * 14) * dpr, 0, Math.PI * 2);
                ctx.strokeStyle = `rgba(${COLORS.thread}, ${0.7 * (1 - t)})`;
                ctx.lineWidth = 1.5 * dpr;
                ctx.stroke();
            }
        }
        marker(YOLA, m, { size: 4.5, color: `rgb(${COLORS.thread})`, label: 'Yola', bold: true });

        if (!ready) {
            ready = true;
            canvas.closest('[data-globe]')?.classList.add('is-ready');
        }
    }

    function animating() {
        return !reducedMotion.matches || dragging || transition || Math.hypot(...velocity) > 0.01;
    }

    let last = performance.now();
    function tick(now) {
        frame = null;
        const dt = Math.min(now - last, 64);
        last = now;

        if (transition) {
            const t = clamp((now - transition.start) / transition.duration, 0, 1);
            const e = reducedMotion.matches ? 1 : ease(t);
            rotation = [transition.from[0] + transition.delta[0] * e, transition.from[1] + transition.delta[1] * e, 0];
            if (t === 1) transition = null;
        } else if (!dragging) {
            if (Math.hypot(...velocity) > 0.01) {
                rotation = [rotation[0] + velocity[0] * dt, clamp(rotation[1] + velocity[1] * dt, -60, 60), 0];
                const decay = Math.pow(0.94, dt / 16);
                velocity = [velocity[0] * decay, velocity[1] * decay];
            } else if (!reducedMotion.matches && !focused && now > idleUntil) {
                rotation = [rotation[0] + SPIN * dt, rotation[1] + (START[1] - rotation[1]) * 0.002 * dt, 0];
            }
        }

        draw(now);
        if (visible && !document.hidden && animating()) frame = requestAnimationFrame(tick);
    }

    function kick() {
        if (frame === null && visible && !document.hidden) {
            last = performance.now();
            frame = requestAnimationFrame(tick);
        }
    }

    function turnTo(target, duration = 1200) {
        const from = [rotation[0], rotation[1]];
        transition = {
            from,
            delta: [wrap(target[0] - from[0]), clamp(target[1], -60, 60) - from[1]],
            start: performance.now(),
            duration,
        };
        velocity = [0, 0];
        kick();
    }

    // Drag to turn; the surface roughly follows the pointer
    canvas.addEventListener('pointerdown', (event) => {
        dragging = { id: event.pointerId, x: event.clientX, y: event.clientY, t: performance.now() };
        transition = null;
        velocity = [0, 0];
        canvas.setPointerCapture(event.pointerId);
        canvas.classList.add('is-dragging');
        kick();
    });

    canvas.addEventListener('pointermove', (event) => {
        if (!dragging || event.pointerId !== dragging.id) return;
        const perPx = 57.3 / radius;
        const dx = event.clientX - dragging.x;
        const dy = event.clientY - dragging.y;
        const now = performance.now();
        const dt = Math.max(now - dragging.t, 1);
        rotation = [rotation[0] + dx * perPx, clamp(rotation[1] - dy * perPx, -60, 60), 0];
        velocity = [(dx * perPx) / dt, (-dy * perPx) / dt];
        dragging = { ...dragging, x: event.clientX, y: event.clientY, t: now };
    });

    const release = (event) => {
        if (!dragging || event.pointerId !== dragging.id) return;
        if (performance.now() - dragging.t > 80 || reducedMotion.matches) velocity = [0, 0];
        dragging = null;
        idleUntil = performance.now() + 2500;
        canvas.classList.remove('is-dragging');
        kick();
    };
    canvas.addEventListener('pointerup', release);
    canvas.addEventListener('pointercancel', release);

    canvas.addEventListener('keydown', (event) => {
        const step = { ArrowLeft: [-15, 0], ArrowRight: [15, 0], ArrowUp: [0, -10], ArrowDown: [0, 10] }[event.key];
        if (!step) return;
        event.preventDefault();
        idleUntil = performance.now() + 4000;
        turnTo([rotation[0] + step[0], rotation[1] + step[1]], 400);
    });

    new ResizeObserver(resize).observe(canvas);
    new IntersectionObserver(([entry]) => {
        visible = entry.isIntersecting;
        if (visible) kick();
    }).observe(canvas);
    document.addEventListener('visibilitychange', kick);
    reducedMotion.addEventListener('change', kick);

    resize();
    kick();

    return {
        focus(code, label) {
            const point = points[code];
            if (!code || !point) {
                focused = null;
                idleUntil = performance.now() + 1500;
                kick();
                return;
            }
            const place = [point[0], point[1]];
            const middle = geoInterpolate(place, YOLA)(0.5);
            const duration = 900 + Math.min(point[2] / 12, 900);
            focused = { place, label: point[3] ?? label, startedAt: performance.now() + 500, duration };
            turnTo([-middle[0], -middle[1]]);
        },
    };
}
