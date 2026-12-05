# Home page globe: how its data was generated

The hero on `/` shows an interactive **orthographic globe** drawn on `<canvas>` with d3-geo
(`resources/js/globe.js`, rendered by `<x-home.globe>`). Threads run from diaspora cities to
Yola (12.4954 E, 9.2035 N), and the "Where do you live now?" readout shows the true
great-circle distance from Yola.

Files it uses:

| File | What it is |
| --- | --- |
| `resources/data/country-points.json` | `{ "GB": [lon, lat, kmFromYola, "London"], ... }` for 235 countries. Large diaspora countries use a city, others the country's centroid. Embedded in the page as JSON |
| `resources/data/globe-dots.json` | Land as dots: a flat array `[lon*10, lat*10, ...]` (Natural Earth 1:110m, about 3,350 dots, 1.8° spacing). Bundled into the lazy globe chunk |
| `public/images/home/globe-poster.svg` | The same globe as a still SVG in the starting rotation. Shown until the canvas draws, and to visitors without JavaScript |

d3-geo is an app dependency (the globe uses it at runtime). The generation packages below are not.

## Regenerating

Run outside the project:

```bash
mkdir gspn-map && cd gspn-map && npm init -y
npm i d3-geo topojson-client world-atlas i18n-iso-countries
# save the script below as gen-globe.mjs, then:
node gen-globe.mjs
cp country-points.json globe-dots.json ../gspn/resources/data/
cp globe-poster.svg ../gspn/public/images/home/
```

If you change `VIEW` (the starting rotation), change `START` in `resources/js/globe.js` to match.

```js
import fs from 'fs';
import * as d3 from 'd3-geo';
import * as topo from 'topojson-client';
import countries from 'i18n-iso-countries';

const YOLA = [12.4954, 9.2035]; // lon, lat
const VIEW = [-8, -20];         // initial globe rotation: Africa, Europe and the Gulf in view

const CITIES = {
  NG: ['Abuja', 7.4951, 9.0579], US: ['Houston', -95.37, 29.76], CA: ['Toronto', -79.38, 43.65],
  GB: ['London', -0.13, 51.51], RU: ['Moscow', 37.62, 55.75], CN: ['Beijing', 116.4, 39.9],
  AU: ['Sydney', 151.21, -33.87], SA: ['Riyadh', 46.68, 24.71], AE: ['Dubai', 55.27, 25.2],
  ZA: ['Johannesburg', 28.05, -26.2], DE: ['Berlin', 13.4, 52.52], MY: ['Kuala Lumpur', 101.69, 3.14],
  IE: ['Dublin', -6.26, 53.35], QA: ['Doha', 51.53, 25.29], GH: ['Accra', -0.19, 5.6],
  IN: ['Bengaluru', 77.59, 12.97], FR: ['Paris', 2.35, 48.86], NL: ['Amsterdam', 4.9, 52.37],
  TR: ['Istanbul', 28.98, 41.01], EG: ['Cairo', 31.24, 30.04], KE: ['Nairobi', 36.82, -1.29],
  CM: ['Yaoundé', 11.5, 3.87], SD: ['Khartoum', 32.56, 15.5], JP: ['Tokyo', 139.69, 35.69],
  BR: ['São Paulo', -46.63, -23.55], IT: ['Rome', 12.5, 41.9], ES: ['Madrid', -3.7, 40.42],
};

// 1. Country points: { "GB": [lon, lat, kmFromYola, "London"], ... }
const c50 = JSON.parse(fs.readFileSync('node_modules/world-atlas/countries-50m.json'));
const points = {};
for (const f of topo.feature(c50, c50.objects.countries).features) {
  const a2 = countries.numericToAlpha2(f.id);
  if (!a2) continue;
  let pt = d3.geoCentroid(f), city = null;
  if (CITIES[a2]) { city = CITIES[a2][0]; pt = [CITIES[a2][1], CITIES[a2][2]]; }
  const km = Math.round(d3.geoDistance(YOLA, pt) * 6371 / 10) * 10;
  points[a2] = [Math.round(pt[0] * 100) / 100, Math.round(pt[1] * 100) / 100, km].concat(city ? [city] : []);
}
fs.writeFileSync('country-points.json', JSON.stringify(points));

// 2. Land dots for the canvas globe: flat [lon*10, lat*10, ...], roughly equal-area spacing
const land110 = JSON.parse(fs.readFileSync('node_modules/world-atlas/land-110m.json'));
const land = topo.feature(land110, land110.objects.land);
const STEP = 1.8;
const dots = [];
for (let lat = -56; lat <= 80; lat += STEP) {
  const lonStep = STEP / Math.max(Math.cos(lat * Math.PI / 180), 0.2);
  for (let lon = -180; lon < 180; lon += lonStep) {
    if (d3.geoContains(land, [lon, lat])) dots.push(Math.round(lon * 10), Math.round(lat * 10));
  }
}
fs.writeFileSync('globe-dots.json', JSON.stringify(dots));

// 3. No-JavaScript poster: the same globe as a still SVG, in the starting rotation
const SIZE = 600, R = 290;
const proj = d3.geoOrthographic().rotate(VIEW).scale(R).translate([SIZE / 2, SIZE / 2]).clipAngle(90).precision(0.4);
const path = d3.geoPath(proj).digits(0);
const [yx, yy] = proj(YOLA);
const svg = `<svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 ${SIZE} ${SIZE}">`
  + `<defs><radialGradient id="o" cx="35%" cy="30%" r="75%"><stop offset="0" stop-color="#1e6b60"/><stop offset=".6" stop-color="#0c3e38"/><stop offset="1" stop-color="#06211e"/></radialGradient></defs>`
  + `<circle cx="300" cy="300" r="${R}" fill="url(#o)"/>`
  + `<path d="${path(land)}" fill="#a9cec6" fill-opacity=".55"/>`
  + `<circle cx="300" cy="300" r="${R}" fill="none" stroke="#d5e7e3" stroke-opacity=".35"/>`
  + `<circle cx="${yx.toFixed(1)}" cy="${yy.toFixed(1)}" r="5" fill="#dfaa55"/>`
  + `</svg>`;
fs.writeFileSync('globe-poster.svg', svg);

console.log(Object.keys(points).length, 'countries;', dots.length / 2, 'dots,', (JSON.stringify(dots).length / 1024).toFixed(1), 'KB;', (svg.length / 1024).toFixed(1), 'KB poster');
console.log('GB', points.GB, 'NG', points.NG, 'US', points.US);
```
