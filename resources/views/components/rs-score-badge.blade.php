@props(['skor' => null, 'size' => 'sm', 'showLabel' => true])
@php
    $t = \App\Support\RsUi::getScoreTone($skor);
@endphp
@if($t['score'] === null)
    <span class="inline-flex items-center gap-1 text-xs" style="color: var(--rs-text-3);" title="Skor belum tersedia">
        <span>—</span>
        @if($showLabel)
        <span class="text-[11px]">({{ $t['label'] }})</span>
        @endif
    </span>
@else
    <span class="inline-flex items-center gap-1.5 rs-tabular"
          role="status"
          aria-label="Skor keamanan {{ round($t['score']) }} dari 100: {{ $t['label'] }}">
        <span class="{{ $size === 'lg' ? 'text-3xl font-bold' : ($size === 'md' ? 'text-xl font-bold' : 'text-sm font-semibold') }}"
              style="color: {{ $t['color'] }};">
            {{ round($t['score']) }}<span class="text-xs font-normal" style="color: var(--rs-text-3);">/100</span>
        </span>
        @if($showLabel)
        <span class="inline-flex items-center gap-1 px-1.5 py-0.5 text-[11px] font-medium rounded"
              style="background: {{ $t['bg'] }}; color: {{ $t['color'] }}; border: 1px solid {{ $t['border'] }};">
            {!! \App\Support\RsUi::renderIcon($t['icon'], 11) !!}
            <span>{{ $t['label'] }}</span>
        </span>
        @endif
    </span>
@endif
