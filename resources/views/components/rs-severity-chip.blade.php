@props(['severity' => 'info', 'size' => 'sm'])
@php
    $s = \App\Support\RsUi::getSeverityTone($severity);
@endphp
<span style="display:inline-flex;align-items:center;gap:4px;padding:2px 8px;border-radius:var(--rs-r-xs);background:{{ $s['bg'] }};color:{{ $s['text'] }};border:1px solid {{ $s['border'] }};font-size:12px;font-weight:500;white-space:nowrap;"
      role="status"
      aria-label="Tingkat keparahan: {{ $s['label'] }}">
    {!! \App\Support\RsUi::renderIcon($s['icon'], 12) !!}
    <span>{{ $s['label'] }}</span>
</span>
