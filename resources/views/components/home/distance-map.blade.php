@php
    /*
     * Hero map: the world drawn as an azimuthal equidistant projection centred on Yola,
     * so every distance from the centre is true (27 px per 1,000 km in a 1000×1000 box, shown cropped to the middle 780).
     * Points come from resources/data/country-points.json: [x, y, km from Yola, city?].
     * Generated with d3-geo from Natural Earth (world-atlas); see docs/map-generation.md.
     */
    $points = json_decode(file_get_contents(resource_path('data/country-points.json')), true);

    $pxPer1000Km = 27.0;
    $rings = [2500, 5000, 10000];

    // Threads drawn on load: where Adamawa's people already are
    $ambient = ['GB', 'DE', 'SA', 'AE', 'US', 'CA', 'ZA', 'MY', 'CN', 'IN', 'NG'];
    $labelled = ['GB' => 'end', 'SA' => 'start', 'US' => 'below', 'CA' => 'end', 'ZA' => 'start', 'MY' => 'below', 'CN' => 'start'];

    // A gentle curve from a place towards Yola (500, 500)
    $thread = function (float $x, float $y): string {
        $dx = 500 - $x;
        $dy = 500 - $y;
        $len = max(hypot($dx, $dy), 0.001);
        $bend = min($len * 0.24, 80);
        $qx = ($x + 500) / 2 + (-$dy / $len) * $bend;
        $qy = ($y + 500) / 2 + ($dx / $len) * $bend;

        return sprintf('M%.1f %.1fQ%.1f %.1f 500 500', $x, $y, $qx, $qy);
    };
@endphp

<figure {{ $attributes->merge(['class' => 'distance-map']) }}>
    <div class="distance-map__frame relative aspect-square">
        <img
            src="{{ asset('images/home/world-from-yola.svg') }}"
            alt=""
            width="1000"
            height="1000"
            fetchpriority="high"
            class="absolute inset-0 size-full select-none"
            draggable="false"
        >

        <svg viewBox="110 110 780 780" class="absolute inset-0 size-full overflow-visible" aria-hidden="true" focusable="false" data-map>
            {{-- Distance rings: true distances from Yola --}}
            <g fill="none" stroke="currentColor" class="text-base-100">
                @foreach ($rings as $km)
                    <circle cx="500" cy="500" r="{{ $km / 1000 * $pxPer1000Km }}" stroke-opacity=".16" />
                @endforeach
            </g>
            <g class="fill-green-100/60 font-sans" font-size="16" text-anchor="middle">
                @foreach ($rings as $km)
                    <text x="500" y="{{ 500 + $km / 1000 * $pxPer1000Km + 20 }}">{{ number_format($km) }} km</text>
                @endforeach
            </g>

            {{-- Threads home --}}
            <g class="distance-map__ambient" data-ambient>
                @foreach ($ambient as $i => $code)
                    @isset($points[$code])
                        <path
                            class="distance-map__thread"
                            style="--d: {{ number_format(0.25 + $i * 0.11, 2) }}s"
                            d="{{ $thread($points[$code][0], $points[$code][1]) }}"
                            pathLength="1"
                        />
                    @endisset
                @endforeach
                @foreach ($ambient as $i => $code)
                    @isset($points[$code])
                        <circle class="distance-map__place" style="--d: {{ number_format(0.25 + $i * 0.11, 2) }}s" cx="{{ $points[$code][0] }}" cy="{{ $points[$code][1] }}" r="4.5" />
                    @endisset
                @endforeach
                <g class="fill-base-100/75 font-sans" font-size="19">
                    @foreach ($labelled as $code => $anchor)
                        @isset($points[$code][3])
                            <text
                                class="distance-map__label"
                                x="{{ $points[$code][0] + match ($anchor) { 'end' => -12, 'start' => 12, default => 0 } }}"
                                y="{{ $points[$code][1] + ($anchor === 'below' ? 26 : 6) }}"
                                text-anchor="{{ $anchor === 'below' ? 'middle' : $anchor }}"
                            >{{ $points[$code][3] }}</text>
                        @endisset
                    @endforeach
                </g>
            </g>

            {{-- The thread for the country the visitor picks (drawn by resources/js/home.js) --}}
            <g data-active></g>

            {{-- Yola --}}
            <circle cx="500" cy="500" r="22" class="distance-map__halo" />
            <circle cx="500" cy="500" r="8" class="fill-ochre-300" />
            <text x="514" y="530" class="fill-base-100 font-sans" font-size="20" font-weight="600">Yola</text>
        </svg>
    </div>

    <figcaption class="mt-4 text-center text-sm text-green-100/70">
        The world measured from Yola. Each ring is a true distance from home.
    </figcaption>

    <script type="application/json" id="country-points">@json($points)</script>
</figure>
