/*
 * Home page hero: "Where do you live now?"
 * Picking a country draws a thread from there to Yola, shows the true distance,
 * and points the register button at /register?country=XX. Without JavaScript the
 * picker is a plain GET form to /register, so it still works.
 */

const SVG_NS = 'http://www.w3.org/2000/svg';
const reducedMotion = window.matchMedia('(prefers-reduced-motion: reduce)');

function threadPath(x, y) {
    const dx = 500 - x;
    const dy = 500 - y;
    const len = Math.max(Math.hypot(dx, dy), 0.001);
    const bend = Math.min(len * 0.24, 80);
    const qx = (x + 500) / 2 + (-dy / len) * bend;
    const qy = (y + 500) / 2 + (dx / len) * bend;

    return `M${x.toFixed(1)} ${y.toFixed(1)}Q${qx.toFixed(1)} ${qy.toFixed(1)} 500 500`;
}

function el(name, attrs = {}) {
    const node = document.createElementNS(SVG_NS, name);
    for (const [key, value] of Object.entries(attrs)) node.setAttribute(key, value);
    return node;
}

function initDistanceMap(root) {
    const figure = root.querySelector('.distance-map');
    const svg = root.querySelector('[data-map]');
    const active = root.querySelector('[data-active]');
    const select = root.querySelector('[data-country]');
    const readout = root.querySelector('[data-readout]');
    const cta = root.querySelector('[data-cta]');
    const dataNode = document.getElementById('country-points');

    if (!figure || !svg || !active || !select || !readout || !cta || !dataNode) return;

    const points = JSON.parse(dataNode.textContent);
    const defaultReadout = readout.innerHTML;
    const defaultCta = cta.textContent.trim();
    const numberFormat = new Intl.NumberFormat('en-GB');

    function render(code) {
        active.replaceChildren();
        const point = points[code];
        const name = select.selectedOptions[0]?.textContent.trim() ?? '';

        if (!code || !point) {
            figure.classList.remove('is-picking');
            readout.innerHTML = defaultReadout;
            cta.textContent = defaultCta;
            return;
        }

        const [x, y, km, city] = point;
        figure.classList.add('is-picking');

        const path = el('path', { d: threadPath(x, y), class: 'distance-map__active', pathLength: '1' });
        const dot = el('circle', { cx: x, cy: y, r: '7', class: 'distance-map__picked' });
        const label = el('text', {
            x: x < 500 ? x - 14 : x + 14,
            y: y + 6,
            'text-anchor': x < 500 ? 'end' : 'start',
            class: 'distance-map__picked-label',
            'font-size': '22',
        });
        label.textContent = city ?? name;
        active.append(path, dot, label);

        if (!reducedMotion.matches) {
            path.animate([{ strokeDashoffset: 1 }, { strokeDashoffset: 0 }], {
                duration: 900 + Math.min(km / 12, 900),
                easing: 'cubic-bezier(.33,0,.15,1)',
                fill: 'forwards',
            });
        } else {
            path.style.strokeDashoffset = '0';
        }

        const place = city ? `${city}, ${name},` : name;
        const about = city ? '' : 'about ';
        readout.innerHTML = '';
        const figureLine = document.createElement('p');
        figureLine.className = 'font-display text-5xl leading-none text-ochre-300 tabular-nums md:text-6xl';
        figureLine.textContent = `${numberFormat.format(km)} km`;
        const words = document.createElement('p');
        words.className = 'mt-3 text-green-100/85';
        words.textContent = km < 1500
            ? `${place} is ${about}${numberFormat.format(km)} km from Yola. Close enough to help in person.`
            : `${place} is ${about}${numberFormat.format(km)} km from Yola. Distance doesn’t stop you contributing.`;
        readout.append(figureLine, words);

        cta.textContent = `Register from ${name}`;
    }

    select.addEventListener('change', () => render(select.value));
    if (select.value) render(select.value);

    startPulses(svg, root);
}

/*
 * Every few seconds a small light travels along one of the threads towards Yola.
 * Runs only while the hero is on screen; never with reduced motion.
 */
function startPulses(svg, root) {
    if (reducedMotion.matches) return;

    const threads = [...svg.querySelectorAll('.distance-map__thread')];
    if (threads.length === 0) return;

    let visible = true;
    let timer = null;

    const pulse = () => {
        if (!visible || document.hidden) return;

        const thread = threads[Math.floor(Math.random() * threads.length)];
        const length = thread.getTotalLength();
        const dot = el('circle', { r: '5', class: 'distance-map__pulse' });
        thread.parentNode.append(dot);

        const duration = 1600 + length * 2;
        const start = performance.now();

        const step = (now) => {
            const t = Math.min((now - start) / duration, 1);
            const eased = t < 0.5 ? 2 * t * t : 1 - Math.pow(-2 * t + 2, 2) / 2;
            const p = thread.getPointAtLength(eased * length);
            dot.setAttribute('cx', p.x);
            dot.setAttribute('cy', p.y);
            dot.style.opacity = String(Math.sin(Math.PI * t));
            if (t < 1) requestAnimationFrame(step);
            else dot.remove();
        };
        requestAnimationFrame(step);
    };

    // First pulse once the threads have finished drawing
    setTimeout(() => {
        pulse();
        timer = setInterval(pulse, 2600);
    }, 2400);

    new IntersectionObserver(([entry]) => {
        visible = entry.isIntersecting;
    }).observe(root);

    reducedMotion.addEventListener('change', () => reducedMotion.matches && clearInterval(timer));
}

document.querySelectorAll('[data-distance-hero]').forEach(initDistanceMap);
