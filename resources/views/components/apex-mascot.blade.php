{{--
    Maskot Fierce Apex Cyber-Academic Owl dengan eye tracking & 3D parallax (terhubung ke resources/js/app.js).
    Pemakaian:
        <x-apex-mascot class="w-72 sm:w-80" />
--}}
<svg
    id="owl-mascot"
    viewBox="0 0 320 340"
    fill="none"
    xmlns="http://www.w3.org/2000/svg"
    {{ $attributes->merge(['class' => 'relative z-10 h-auto w-[300px] sm:w-[335px]']) }}
    style="filter: drop-shadow(0 24px 40px rgba(158, 255, 77, 0.28));"
    role="img"
    aria-label="Maskot GPA Rank Apex Owl"
>
    <defs>
        <linearGradient id="apexDark" x1="160" y1="30" x2="160" y2="330" gradientUnits="userSpaceOnUse">
            <stop offset="0%" stop-color="#222A1E" />
            <stop offset="52%" stop-color="#111510" />
            <stop offset="100%" stop-color="#070907" />
        </linearGradient>
        <linearGradient id="apexLime" x1="0" y1="0" x2="1" y2="1">
            <stop offset="0%" stop-color="#D9FF9E" />
            <stop offset="55%" stop-color="#9EFF4D" />
            <stop offset="100%" stop-color="#48A80E" />
        </linearGradient>
        <linearGradient id="eyeFire" x1="0" y1="0" x2="0" y2="1">
            <stop offset="0%" stop-color="#E8FFBF" />
            <stop offset="50%" stop-color="#9EFF4D" />
            <stop offset="100%" stop-color="#5FD418" />
        </linearGradient>
        <linearGradient id="beakMetal" x1="160" y1="175" x2="160" y2="232" gradientUnits="userSpaceOnUse">
            <stop offset="0%" stop-color="#D8FF8C" />
            <stop offset="55%" stop-color="#9EFF4D" />
            <stop offset="100%" stop-color="#3C7D10" />
        </linearGradient>
        <clipPath id="clipEyeL">
            <polygon points="84,132 149,150 143,178 96,174" />
        </clipPath>
        <clipPath id="clipEyeR">
            <polygon points="236,132 171,150 177,178 224,174" />
        </clipPath>
    </defs>

    <!-- Sharp swept-back wings -->
    <path d="M70 198 L24 238 L42 308 L82 288 L78 230 Z" fill="#0D110C" stroke="#9EFF4D" stroke-opacity="0.35" stroke-width="1.8" />
    <path d="M250 198 L296 238 L278 308 L238 288 L242 230 Z" fill="#0D110C" stroke="#9EFF4D" stroke-opacity="0.35" stroke-width="1.8" />
    <path d="M40 245 L68 232 L64 268 Z" fill="#9EFF4D" opacity="0.22" />
    <path d="M280 245 L252 232 L256 268 Z" fill="#9EFF4D" opacity="0.22" />

    <!-- Sculpted torso -->
    <path d="M84 186 L66 256 L108 326 L160 336 L212 326 L254 256 L236 186 Z" fill="url(#apexDark)" stroke="rgba(158,255,77,0.3)" stroke-width="2" />
    <path d="M110 242 L160 272 L210 242 L198 258 L160 284 L122 258 Z" fill="url(#apexLime)" opacity="0.9" />
    <path d="M124 274 L160 296 L196 274 L186 287 L160 305 L134 287 Z" fill="#9EFF4D" opacity="0.45" />
    <path d="M140 304 L160 317 L180 304 L160 324 Z" fill="#9EFF4D" opacity="0.28" />

    <!-- Fierce horned ear tufts -->
    <polygon points="88,118 46,44 128,86" fill="url(#apexDark)" stroke="#9EFF4D" stroke-width="2.4" stroke-linejoin="round" />
    <polygon points="232,118 274,44 192,86" fill="url(#apexDark)" stroke="#9EFF4D" stroke-width="2.4" stroke-linejoin="round" />
    <polygon points="62,62 114,92 92,108" fill="url(#apexLime)" opacity="0.88" />
    <polygon points="258,62 206,92 228,108" fill="url(#apexLime)" opacity="0.88" />

    <!-- Angular head crest -->
    <polygon points="160,68 238,104 252,166 220,218 160,236 100,218 68,166 82,104" fill="url(#apexDark)" stroke="rgba(158,255,77,0.45)" stroke-width="2.2" stroke-linejoin="round" />

    <!-- Cheek armor facets -->
    <polygon points="72,164 104,182 116,214 94,206" fill="#182016" stroke="#9EFF4D" stroke-opacity="0.25" />
    <polygon points="248,164 216,182 204,214 226,206" fill="#182016" stroke="#9EFF4D" stroke-opacity="0.25" />

    <!-- Orbital sockets -->
    <polygon points="80,126 154,148 146,184 92,178" fill="#040504" />
    <polygon points="240,126 166,148 174,184 228,178" fill="#040504" />

    <!-- Glowing electric-lime slanted eyes -->
    <polygon points="84,132 149,150 143,178 96,174" fill="url(#eyeFire)" />
    <polygon points="236,132 171,150 177,178 224,174" fill="url(#eyeFire)" />

    <!-- Cursor-tracking apex slit pupils -->
    <g clip-path="url(#clipEyeL)">
        <g id="owl-pupil-left">
            <ellipse cx="122" cy="158" rx="9.5" ry="16" fill="#050805" />
            <circle cx="126" cy="151" r="3.5" fill="#FFFFFF" />
        </g>
    </g>
    <g clip-path="url(#clipEyeR)">
        <g id="owl-pupil-right">
            <ellipse cx="198" cy="158" rx="9.5" ry="16" fill="#050805" />
            <circle cx="202" cy="151" r="3.5" fill="#FFFFFF" />
        </g>
    </g>

    <!-- Razor furrowed brow ridge -->
    <path d="M68 112 L160 148 L252 112 L238 134 L160 162 L82 134 Z" fill="url(#apexLime)" />
    <path d="M74 114 L160 149 L246 114" stroke="#F0FFD4" stroke-width="2" fill="none" />

    <!-- Sharp metallic beak -->
    <polygon points="160,164 176,192 160,224 144,192" fill="url(#beakMetal)" stroke="#070907" stroke-width="2" stroke-linejoin="round" />
    <polygon points="160,164 160,224 176,192" fill="#000000" opacity="0.22" />

    <!-- Tactical academic cap -->
    <polygon points="160,20 232,54 160,78 88,54" fill="#0C0F0B" stroke="#9EFF4D" stroke-width="2.4" stroke-linejoin="round" />
    <polygon points="160,30 212,54 160,69 108,54" fill="#9EFF4D" opacity="0.12" />
    <path d="M228 55 L238 96" stroke="#9EFF4D" stroke-width="3.5" stroke-linecap="round" />
    <polygon points="238,94 245,108 238,116 231,108" fill="#9EFF4D" />
</svg>
