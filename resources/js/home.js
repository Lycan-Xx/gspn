/*
 * Home page hero.
 *
 * - "Where do you live now?": picking a country turns the globe to show the thread from there
 *   to Yola, shows the true distance, and points the register button at /register?country=XX.
 *   Without JavaScript the picker is a plain GET form to /register, so it still works.
 * - The globe (resources/js/globe.js, with d3-geo and the land dots) loads as its own chunk once
 *   the page is idle, so it never delays the first paint. A still SVG globe shows until then.
 * - The background photos cross-fade in CSS; the pause button stops them.
 */

const reducedMotion = window.matchMedia('(prefers-reduced-motion: reduce)');

function whenIdle(callback) {
    if ('requestIdleCallback' in window) requestIdleCallback(callback, { timeout: 1500 });
    else setTimeout(callback, 300);
}

function initHero(root) {
    const select = root.querySelector('[data-country]');
    const readout = root.querySelector('[data-readout]');
    const cta = root.querySelector('[data-cta]');
    const canvas = root.querySelector('[data-globe] canvas');
    const dataNode = document.getElementById('country-points');
    const pause = root.querySelector('[data-slides-toggle]');

    if (pause) {
        pause.addEventListener('click', () => {
            const paused = root.classList.toggle('is-paused');
            pause.setAttribute('aria-pressed', String(paused));
            pause.setAttribute('aria-label', paused ? 'Play background photos' : 'Pause background photos');
        });
    }

    if (!select || !readout || !cta || !dataNode) return;

    const config = JSON.parse(dataNode.textContent);
    const points = config.points;
    const defaultReadout = readout.innerHTML;
    const defaultCta = cta.textContent.trim();
    const numberFormat = new Intl.NumberFormat('en-GB');

    let globe = null;

    function render(code) {
        const point = points[code];
        const name = select.selectedOptions[0]?.textContent.trim() ?? '';
        globe?.focus(point ? code : null, name);

        if (!code || !point) {
            readout.innerHTML = defaultReadout;
            cta.textContent = defaultCta;
            return;
        }

        const [, , km, city] = point;
        const place = city ? `${city}, ${name},` : name;
        const about = city ? '' : 'about ';

        const figureLine = document.createElement('p');
        figureLine.className = 'font-display text-4xl leading-none text-ochre-200 tabular-nums md:text-5xl';
        figureLine.textContent = `${numberFormat.format(km)} km`;

        const words = document.createElement('p');
        words.className = 'mt-2 text-[15px] text-white/85';
        words.textContent = km < 1500
            ? `${place} is ${about}${numberFormat.format(km)} km from Yola. Close enough to help in person.`
            : `${place} is ${about}${numberFormat.format(km)} km from Yola. Distance doesn’t stop you contributing.`;

        readout.replaceChildren(figureLine, words);
        cta.textContent = `Register from ${name}`;
    }

    select.addEventListener('change', () => render(select.value));
    if (select.value) render(select.value);

    if (!canvas) return;

    whenIdle(async () => {
        const { createGlobe } = await import('./globe.js');
        globe = createGlobe(canvas, {
            points,
            ambient: config.ambient,
            labelled: config.labelled,
            reducedMotion,
        });
        if (select.value) render(select.value);
    });
}

document.querySelectorAll('[data-home-hero]').forEach(initHero);
