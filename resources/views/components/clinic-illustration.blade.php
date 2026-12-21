{{-- Decorative drawing of a clinic. Movement is CSS only, so the reduced motion rule in app.css stops it. --}}
<div x-data="{ paused: false }" :class="paused && 'clinic-paused'" {{ $attributes->class('clinic relative overflow-hidden rounded-2xl border border-slate-200') }}>
    <svg viewBox="0 30 440 500" class="block w-full h-auto" aria-hidden="true" focusable="false">
        <defs>
            <clipPath id="clinic-doorway"><rect x="180" y="356" width="80" height="74" /></clipPath>
        </defs>

        {{-- Sky --}}
        <rect width="440" height="540" fill="#dbeafe" />
        <circle cx="356" cy="84" r="34" fill="#fef3c7" />
        <g fill="#ffffff">
            <path class="clinic-cloud" d="M40 104a18 18 0 0 1 18-18 26 26 0 0 1 49-6 20 20 0 0 1 27 24z" />
            <path class="clinic-cloud clinic-cloud-slow" d="M286 150a14 14 0 0 1 14-14 21 21 0 0 1 40-4 16 16 0 0 1 22 18z" opacity=".85" />
        </g>

        {{-- Town behind --}}
        <path fill="#bfdbfe" d="M0 430V296h44v-34h52v60h40v108zM304 430V286h46v-30h48v52h42v122z" />

        {{-- Main building --}}
        <rect x="96" y="172" width="248" height="258" fill="#ffffff" />
        <rect x="316" y="172" width="28" height="258" fill="#e2e8f0" />
        <rect x="86" y="160" width="268" height="14" rx="3" fill="#1e40af" />

        {{-- Roof sign --}}
        <rect x="182" y="84" width="76" height="76" rx="14" fill="#1d4ed8" />
        <path class="clinic-cross" fill="#ffffff" d="M211 100h18v13h13v18h-13v13h-18v-13h-13v-18h13z" />

        {{-- Windows --}}
        @foreach ([196, 254] as $row => $y)
            @foreach ([114, 164, 214, 264] as $column => $x)
                <rect x="{{ $x }}" y="{{ $y }}" width="34" height="40" rx="3" fill="#bfdbfe" />
                <rect class="clinic-light" style="animation-delay: -{{ ($row * 3 + $column * 5) % 8 }}s" x="{{ $x }}" y="{{ $y }}" width="34" height="40" rx="3" fill="#fde68a" />
                <path d="M{{ $x + 17 }} {{ $y }}v40M{{ $x }} {{ $y + 20 }}h34" stroke="#ffffff" stroke-width="2" />
            @endforeach
        @endforeach
        <g fill="#bfdbfe"><rect x="112" y="356" width="46" height="46" rx="3" /><rect x="270" y="356" width="38" height="46" rx="3" /></g>

        {{-- Entrance --}}
        <rect x="180" y="356" width="80" height="74" fill="#fef3c7" />
        <path d="M196 430v-20h48v20z" fill="#0f766e" />
        <circle cx="220" cy="398" r="8" fill="#1e3a8a" />
        <g clip-path="url(#clinic-doorway)" stroke="#1d4ed8" stroke-width="2" fill="#93c5fd">
            <rect class="clinic-door-left" x="180" y="356" width="40" height="75" />
            <rect class="clinic-door-right" x="220" y="356" width="40" height="75" />
        </g>
        <rect x="160" y="326" width="120" height="30" rx="4" fill="#1d4ed8" />
        <text x="220" y="346" text-anchor="middle" fill="#ffffff" font-size="15" font-weight="700">CareNest</text>
        <path d="M168 356v74M272 356v74" stroke="#94a3b8" stroke-width="4" />

        {{-- Garden and path --}}
        <rect y="430" width="440" height="110" fill="#99d5c9" />
        <path d="M176 430h88l46 110H130z" fill="#f1f5f9" />
        <g class="clinic-tree">
            <path d="M58 432v-60" stroke="#78716c" stroke-width="7" />
            <path d="M58 282c26 0 38 26 38 54s-16 48-38 48-38-20-38-48 12-54 38-54z" fill="#0f766e" />
        </g>
        <g class="clinic-tree clinic-tree-late">
            <path d="M390 432v-46" stroke="#78716c" stroke-width="6" />
            <path d="M390 312c21 0 31 21 31 43s-13 39-31 39-31-17-31-39 10-43 31-43z" fill="#0d9488" />
        </g>
        <g fill="#0f766e"><ellipse cx="124" cy="432" rx="26" ry="14" /><ellipse cx="318" cy="432" rx="28" ry="14" /></g>
    </svg>

    <button type="button" @click="paused = ! paused" :aria-pressed="paused" aria-label="Pause animation"
        class="clinic-pause absolute top-3 right-3 w-9 h-9 rounded-full bg-white border border-slate-300 text-slate-700 hover:text-blue-700 flex items-center justify-center">
        <span x-show="! paused">@svg('heroicon-m-pause', 'w-4 h-4', ['aria-hidden' => 'true'])</span>
        <span x-show="paused" x-cloak>@svg('heroicon-m-play', 'w-4 h-4', ['aria-hidden' => 'true'])</span>
    </button>
</div>
