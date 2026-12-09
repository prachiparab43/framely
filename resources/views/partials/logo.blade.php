@php
    $size = $size ?? 30;
    $gradId = $gradId ?? 'framelyLogoGrad';
@endphp

<span class="framely-logo-3d d-inline-flex align-items-center justify-content-center flex-shrink-0" style="width: {{ $size }}px; height: {{ $size }}px;" aria-hidden="true">
    <span class="framely-logo-cube">
        <span class="framely-logo-depth"></span>
        <svg class="framely-logo-svg" width="{{ $size }}" height="{{ $size }}" viewBox="0 0 36 36" fill="none">
            <defs>
                <linearGradient id="{{ $gradId }}-frame" x1="3" y1="3" x2="33" y2="33" gradientUnits="userSpaceOnUse">
                    <stop offset="0%" stop-color="#A78BFA"/>
                    <stop offset="50%" stop-color="#3B82F6"/>
                    <stop offset="100%" stop-color="#22D3EE"/>
                </linearGradient>
                <linearGradient id="{{ $gradId }}-core" x1="11" y1="10" x2="25" y2="26" gradientUnits="userSpaceOnUse">
                    <stop offset="0%" stop-color="#22D3EE"/>
                    <stop offset="100%" stop-color="#8B5CF6"/>
                </linearGradient>
            </defs>
            {{-- Layered Outer Glass Prism Frame --}}
            <rect x="4" y="4" width="28" height="28" rx="9" fill="rgba(15, 23, 42, 0.72)" stroke="url(#{{ $gradId }}-frame)" stroke-width="2.4"/>
            {{-- Inner 3D Geometric "F" / Prism Aperture --}}
            <path d="M13 11.5H23.5M13 11.5V24.5M13 18H20.5" stroke="url(#{{ $gradId }}-core)" stroke-width="2.6" stroke-linecap="round" stroke-linejoin="round"/>
            {{-- Floating Depth Spark --}}
            <circle class="framely-logo-spark" cx="24" cy="23.5" r="2.3" fill="#22D3EE"/>
        </svg>
    </span>
</span>
