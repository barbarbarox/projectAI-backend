@props(['skor' => 0])
@php
    $tone = \App\Support\RsUi::getScoreTone($skor);
    $val = $tone['score'] ?? 0;
    $radius = 54;
    $circumference = 2 * M_PI * $radius;
    $offset = $circumference - ($val / 100) * $circumference;
@endphp

<div class="inline-flex flex-col items-center gap-2" role="img" aria-label="Skor keamanan: {{ $val }} dari 100 — {{ $tone['label'] }}">
    <div class="relative inline-flex items-center justify-center">
        <svg class="w-32 h-32 -rotate-90" viewBox="0 0 120 120" aria-hidden="true">
            <circle cx="60" cy="60" r="{{ $radius }}"
                    stroke="var(--rs-border-subtle)" stroke-width="8" fill="none"/>
            <circle cx="60" cy="60" r="{{ $radius }}"
                    stroke="{{ $tone['color'] }}" stroke-width="8" fill="none"
                    stroke-linecap="round"
                    stroke-dasharray="{{ $circumference }}"
                    stroke-dashoffset="{{ $offset }}"
                    style="transition: stroke-dashoffset 1s ease-in-out"/>
        </svg>
        <div class="absolute inset-0 flex flex-col items-center justify-center">
            <span class="rs-tabular text-3xl font-semibold" style="color: {{ $tone['color'] }}">{{ round($val) }}</span>
            <span class="text-xs" style="color: var(--rs-text-3)">/100</span>
        </div>
    </div>
    <span class="inline-flex items-center gap-1 px-2.5 py-0.5 text-xs font-medium rounded"
          style="background: {{ $tone['bg'] }}; color: {{ $tone['color'] }}; border: 1px solid {{ $tone['border'] }};">
        {!! \App\Support\RsUi::renderIcon($tone['icon'], 12) !!}
        <span>{{ $tone['label'] }}</span>
    </span>
</div>
