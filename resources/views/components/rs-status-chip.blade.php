@props(['status' => 'selesai'])
@php
    $s = \App\Support\RsUi::getStatusTone($status);
@endphp
<span style="display:inline-flex;align-items:center;gap:6px;padding:2px 8px;border-radius:var(--rs-r-xs);background:{{ $s['bg'] }};border:1px solid {{ $s['border'] }};font-size:12px;font-weight:500;color:{{ $s['color'] }};white-space:nowrap;"
      role="status"
      aria-label="Status: {{ $s['label'] }}">
    <span style="width:6px;height:6px;border-radius:50%;background:{{ $s['color'] }};flex-shrink:0;{{ ($s['pulse'] ?? false) ? 'animation:rs-dot-pulse 1s ease-in-out infinite;' : '' }}" aria-hidden="true"></span>
    {!! \App\Support\RsUi::renderIcon($s['icon'], 12) !!}
    <span>{{ $s['label'] }}</span>
</span>
