@props(['class' => ''])
{{-- Hero motif: thin ochre arcs from Adamawa to diaspora cities over a faint globe. Decorative. --}}
<svg {{ $attributes->merge(['class' => 'text-base-content '.$class]) }} viewBox="120 30 420 390" fill="none" aria-hidden="true" focusable="false">
    <style>
        .gspn-arc { stroke: var(--color-accent); stroke-width: 1.6; stroke-linecap: round; fill: none;
            stroke-dasharray: 1; stroke-dashoffset: 1; animation: gspn-draw 1.4s cubic-bezier(.4,0,.2,1) forwards; animation-delay: calc(.3s + var(--d)); }
        @keyframes gspn-draw { to { stroke-dashoffset: 0; } }
        @media (prefers-reduced-motion: reduce) { .gspn-arc { animation: none; stroke-dashoffset: 0; } }
    </style>
    <g stroke-width="1">
        <circle cx="330" cy="222" r="176" fill="none" stroke="currentColor" stroke-opacity=".16" />
        <ellipse cx="330" cy="222" rx="58" ry="176" fill="none" stroke="currentColor" stroke-opacity=".10" />
        <ellipse cx="330" cy="222" rx="118" ry="176" fill="none" stroke="currentColor" stroke-opacity=".10" />
        <line x1="330" y1="46" x2="330" y2="398" stroke="currentColor" stroke-opacity=".10" />
        <path d="M192.6 112 Q330 129.2 467.4 112" fill="none" stroke="currentColor" stroke-opacity=".10" />
        <path d="M162.8 167 Q330 177.6 497.2 167" fill="none" stroke="currentColor" stroke-opacity=".10" />
        <path d="M154.0 222 Q330 226.0 506.0 222" fill="none" stroke="currentColor" stroke-opacity=".10" />
        <path d="M162.8 277 Q330 287.6 497.2 277" fill="none" stroke="currentColor" stroke-opacity=".10" />
        <path d="M192.6 332 Q330 349.2 467.4 332" fill="none" stroke="currentColor" stroke-opacity=".10" />
    </g>
    <g>
        <path class="gspn-arc" style="--d:0.00s" d="M352 262 Q326.0 120.3 300 112" pathLength="1" />
        <path class="gspn-arc" style="--d:0.18s" d="M352 262 Q260.0 99.4 168 128" pathLength="1" />
        <path class="gspn-arc" style="--d:0.36s" d="M352 262 Q251.0 150.8 150 214" pathLength="1" />
        <path class="gspn-arc" style="--d:0.54s" d="M352 262 Q402.0 174.2 452 190" pathLength="1" />
        <path class="gspn-arc" style="--d:0.72s" d="M352 262 Q421.0 176.6 490 214" pathLength="1" />
        <path class="gspn-arc" style="--d:0.90s" d="M352 262 Q334.0 242.0 316 282" pathLength="1" />
    </g>
    <g>
        <circle cx="300" cy="112" r="3.5" class="fill-base-content" />
        <circle cx="168" cy="128" r="3.5" class="fill-base-content" />
        <circle cx="150" cy="214" r="3.5" class="fill-base-content" />
        <circle cx="452" cy="190" r="3.5" class="fill-base-content" />
        <circle cx="490" cy="214" r="3.5" class="fill-base-content" />
        <circle cx="316" cy="282" r="3.5" class="fill-base-content" />
        <circle cx="352" cy="262" r="11" class="fill-accent" fill-opacity=".18" />
        <circle cx="352" cy="262" r="5.5" class="fill-primary" />
    </g>
    <g>
        <text x="292" y="102" text-anchor="end" class="fill-muted" font-size="12" font-family="inherit">London</text>
        <text x="158" y="132" text-anchor="end" class="fill-muted" font-size="12" font-family="inherit">Toronto</text>
        <text x="140" y="218" text-anchor="end" class="fill-muted" font-size="12" font-family="inherit">Houston</text>
        <text x="462" y="194" text-anchor="start" class="fill-muted" font-size="12" font-family="inherit">Riyadh</text>
        <text x="500" y="218" text-anchor="start" class="fill-muted" font-size="12" font-family="inherit">Dubai</text>
        <text x="306" y="294" text-anchor="end" class="fill-muted" font-size="12" font-family="inherit">Abuja</text>
        <text x="366" y="280" class="fill-primary" font-size="12.5" font-weight="600" font-family="inherit">Adamawa</text>
    </g>
</svg>
