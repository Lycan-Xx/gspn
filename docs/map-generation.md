# Home page map: how it was generated

The hero on `/` shows the world as an **azimuthal equidistant projection centred on Yola**
(12.4954 E, 9.2035 N). In that projection every straight-line distance from the centre is a
true distance, so the rings (2,500 / 5,000 / 10,000 km) and the figures in the
"Where do you live now?" readout are real.

Files it produced:

| File | What it is |
| --- | --- |
| `public/images/home/world-from-yola.svg` | Land outline (Natural Earth 1:110m, Antarctica removed), viewBox cropped to `110 110 780 780` |
| `resources/data/country-points.json` | `{ "GB": [x, y, kmFromYola, "London"], ... }` for 235 countries. Large diaspora countries use a city, others the country's centroid |

Scale: 27 px per 1,000 km in the 1000 × 1000 projection box. The Blade component
(`resources/views/components/home/distance-map.blade.php`) and `resources/js/home.js`
both draw threads as a quadratic curve from a point to (500, 500).

## Regenerating

Run outside the project (the packages are not app dependencies):

```bash
mkdir gspn-map && cd gspn-map && npm init -y
npm i d3-geo topojson-client world-atlas i18n-iso-countries
# save the script below as gen.mjs, then:
node gen.mjs
sed -i 's/fill="currentColor"/fill="#1B5A51"/; s/viewBox="0 0 1000 1000"/viewBox="110 110 780 780"/' yola-world.svg
cp yola-world.svg ../gspn/public/images/home/world-from-yola.svg
cp country-points.json ../gspn/resources/data/country-points.json
```

```js
import fs from 'fs';
import * as d3 from 'd3-geo';
import * as topo from 'topojson-client';
import countries from 'i18n-iso-countries';

const YOLA = [12.4954, 9.2035];          // lon, lat
const SIZE = 1000, CLIP = 165;
const R = SIZE / 2 - 4;
const proj = d3.geoAzimuthalEquidistant()
  .rotate([-YOLA[0], -YOLA[1]])
  .clipAngle(CLIP)
  .scale(R / (CLIP * Math.PI / 180))
  .translate([SIZE / 2, SIZE / 2])
  .precision(0.5);
const path = d3.geoPath(proj).digits(0);

const land = JSON.parse(fs.readFileSync('node_modules/world-atlas/land-110m.json'));
const landGeo = topo.feature(land, land.objects.land);
for (const f of (landGeo.features ?? [landGeo])) {
  f.geometry.coordinates = f.geometry.coordinates.filter(poly => d3.geoCentroid({type:'Polygon',coordinates:poly})[1] > -58);
}
const landD = path(landGeo);

// Graticule rings every 2,500 km, drawn in the page SVG instead
const kmPerPx = (CLIP * Math.PI / 180 * 6371) / R;

const svg = `<svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 ${SIZE} ${SIZE}"><path d="${landD}" fill="currentColor"/></svg>`;
fs.writeFileSync('yola-world.svg', svg);

const c50 = JSON.parse(fs.readFileSync('node_modules/world-atlas/countries-50m.json'));
const feats = topo.feature(c50, c50.objects.countries).features;
const out = {};
for (const f of feats) {
  const a2 = countries.numericToAlpha2(f.id);
  if (!a2) continue;
  let pt = d3.geoCentroid(f), city = null;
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
  if (CITIES[a2]) { city = CITIES[a2][0]; pt = [CITIES[a2][1], CITIES[a2][2]]; }
  const p = proj(pt);
  if (!p) continue;
  const km = Math.round(d3.geoDistance(YOLA, pt) * 6371 / 10) * 10;
  out[a2] = [Math.round(p[0] * 10) / 10, Math.round(p[1] * 10) / 10, km].concat(city ? [city] : []);
}
fs.writeFileSync('country-points.json', JSON.stringify(out));
console.log(Object.keys(out).length, 'countries;', (svg.length / 1024).toFixed(1), 'KB svg; px per 1000km', (1000 / kmPerPx).toFixed(1));
console.log('GB', out.GB, 'US', out.US, 'NG', out.NG, 'SA', out.SA, 'NZ', out.NZ);
```
