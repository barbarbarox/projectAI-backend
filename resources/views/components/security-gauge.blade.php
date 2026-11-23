@props(['skor' => 0])
@php
    $radius = 54;
    $circumference = 2 * M_PI * $radius;
    $offset = $circumference - ($skor / 100) * $circumference;
    // Per 04-security-data-ui.md score bands
    $color = match(true) {
        $skor >= 90 => 'var(--rs-success)',
        $skor >= 75 => 'var(--rs-sev-low)',
        $skor >= 50 => 'var(--rs-sev-medium)',
        $skor >= 25 => 'var(--rs-sev-high)',
        default     => 'var(--rs-sev-critical)',
    };
    $label = match(true) {
        $skor >= 90 => 'Sangat baik',
        $skor >= 75 => 'Baik',
        $skor >= 50 => 'Perlu perhatian',
        $skor >= 25 => 'Berisiko',
        default     => 'Kritis',
    };
@endphp

<div class="relative inline-flex items-center justify-center" role="img" aria-label="Skor keamanan: {{ $skor }} dari 100 — {{ $label }}">
    <svg class="w-32 h-32 -rotate-90" viewBox="0 0 120 120" aria-hidden="true">
        <circle cx="60" cy="60" r="{{ $radius }}"
                stroke="var(--rs-border-subtle)" stroke-width="8" fill="none"/>
        <circle cx="60" cy="60" r="{{ $radius }}"
                stroke="{{ $color }}" stroke-width="8" fill="none"
                stroke-linecap="round"
                stroke-dasharray="{{ $circumference }}"
                stroke-dashoffset="{{ $offset }}"
                style="transition: stroke-dashoffset 1s ease-in-out"/>
    </svg>
    <div class="absolute inset-0 flex flex-col items-center justify-center">
        <span class="rs-tabular text-3xl font-semibold" style="color: {{ $color }}">{{ $skor }}</span>
        <span class="text-xs" style="color: var(--rs-text-3)">/100</span>
    </div>
</div>
