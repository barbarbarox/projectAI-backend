@props(['severity' => 'info', 'size' => 'sm'])
@php
$map = [
    'kritis'   => ['color' => 'var(--rs-sev-critical)', 'label' => 'Kritis',  'bg' => 'rgba(255,77,106,1)',   'text' => 'var(--rs-on-red)', 'solid' => true],
    'tinggi'   => ['color' => 'var(--rs-sev-high)',     'label' => 'Tinggi',  'bg' => 'rgba(242,140,40,.12)', 'text' => 'var(--rs-sev-high)', 'solid' => false],
    'sedang'   => ['color' => 'var(--rs-sev-medium)',   'label' => 'Sedang',  'bg' => 'rgba(233,192,63,.12)', 'text' => 'var(--rs-sev-medium)', 'solid' => false],
    'rendah'   => ['color' => 'var(--rs-sev-low)',      'label' => 'Rendah',  'bg' => 'rgba(61,183,164,.12)', 'text' => 'var(--rs-sev-low)', 'solid' => false],
    'info'     => ['color' => 'var(--rs-sev-info)',     'label' => 'Info',    'bg' => 'rgba(110,168,224,.12)','text' => 'var(--rs-sev-info)', 'solid' => false],
    // English aliases
    'critical' => ['color' => 'var(--rs-sev-critical)', 'label' => 'Kritis',  'bg' => 'rgba(255,77,106,1)',   'text' => 'var(--rs-on-red)', 'solid' => true],
    'high'     => ['color' => 'var(--rs-sev-high)',     'label' => 'Tinggi',  'bg' => 'rgba(242,140,40,.12)', 'text' => 'var(--rs-sev-high)', 'solid' => false],
    'medium'   => ['color' => 'var(--rs-sev-medium)',   'label' => 'Sedang',  'bg' => 'rgba(233,192,63,.12)', 'text' => 'var(--rs-sev-medium)', 'solid' => false],
    'low'      => ['color' => 'var(--rs-sev-low)',      'label' => 'Rendah',  'bg' => 'rgba(61,183,164,.12)', 'text' => 'var(--rs-sev-low)', 'solid' => false],
];
$s = $map[strtolower($severity)] ?? $map['info'];
@endphp
<span style="display:inline-flex;align-items:center;gap:4px;padding:2px 8px;border-radius:var(--rs-r-xs);background:{{ $s['bg'] }};color:{{ $s['text'] }};border:1px solid {{ $s['solid'] ? 'transparent' : $s['color'] }};font-size:12px;font-weight:500;white-space:nowrap;" role="status" aria-label="Tingkat keparahan: {{ $s['label'] }}">
    @if($s['label'] === 'Kritis')
    <svg width="12" height="12" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><polygon points="7.86 2 16.14 2 22 7.86 22 16.14 16.14 22 7.86 22 2 16.14 2 7.86 7.86 2"/><line x1="12" y1="8" x2="12" y2="12"/><line x1="12" y1="16" x2="12.01" y2="16"/></svg>
    @elseif($s['label'] === 'Tinggi')
    <svg width="12" height="12" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M10.29 3.86L1.82 18a2 2 0 001.71 3h16.94a2 2 0 001.71-3L13.71 3.86a2 2 0 00-3.42 0z"/><line x1="12" y1="9" x2="12" y2="13"/><line x1="12" y1="17" x2="12.01" y2="17"/></svg>
    @elseif($s['label'] === 'Sedang')
    <svg width="12" height="12" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><circle cx="12" cy="12" r="10"/><line x1="12" y1="8" x2="12" y2="12"/><line x1="12" y1="16" x2="12.01" y2="16"/></svg>
    @elseif($s['label'] === 'Rendah')
    <svg width="12" height="12" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M12 22s8-4 8-10V5l-8-3-8 3v7c0 6 8 10 8 10z"/><polyline points="9 12 11 14 15 10"/></svg>
    @else
    <svg width="12" height="12" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><circle cx="12" cy="12" r="10"/><line x1="12" y1="16" x2="12" y2="12"/><line x1="12" y1="8" x2="12.01" y2="8"/></svg>
    @endif
    {{ $s['label'] }}
</span>
