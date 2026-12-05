@php
    /*
     * Hero globe. A still SVG globe shows first (and is all a visitor without JavaScript sees);
     * resources/js/globe.js then draws the interactive canvas globe over it.
     * Points come from resources/data/country-points.json: { "GB": [lon, lat, km from Yola, city?] }.
     * Generated with d3-geo from Natural Earth (world-atlas); see docs/map-generation.md.
     */
    $points = json_decode(file_get_contents(resource_path('data/country-points.json')), true);

    // Threads drawn on load: where Adamawa's people already are
    $ambient = ['GB', 'DE', 'SA', 'AE', 'US', 'CA', 'ZA', 'MY', 'CN', 'IN', 'NG', 'QA'];
    $labelled = ['GB', 'SA', 'US', 'CA', 'ZA', 'MY', 'CN'];
@endphp

<figure {{ $attributes->merge(['class' => 'globe']) }} data-globe>
    <div class="relative aspect-square">
        <img
            src="{{ asset('images/home/globe-poster.svg') }}"
            alt=""
            width="600"
            height="600"
            class="globe__poster absolute inset-[6.5%] size-[87%] select-none"
            draggable="false"
        >
        <canvas
            class="globe__canvas absolute inset-0 size-full"
            tabindex="0"
            role="img"
            aria-label="A globe with threads from cities around the world to Yola. Drag it, or use the arrow keys, to turn it."
        ></canvas>
    </div>

    <figcaption class="mt-1 text-center text-sm text-white/75 [text-shadow:0_1px_8px_rgb(6_33_30/0.6)]">
        Drag the globe. Every thread leads home to Yola.
    </figcaption>

    <script type="application/json" id="country-points">@json(['points' => $points, 'ambient' => $ambient, 'labelled' => $labelled])</script>
</figure>
