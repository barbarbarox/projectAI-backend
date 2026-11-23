@props(['status' => 'selesai'])
@php
$map = [
    'antrean'    => ['dot' => 'var(--rs-text-disabled)', 'label' => 'Antrean'],
    'berjalan'   => ['dot' => 'var(--rs-red-500)', 'label' => 'Berjalan', 'pulse' => true],
    'selesai'    => ['dot' => 'var(--rs-success)', 'label' => 'Selesai'],
    'sebagian'   => ['dot' => 'var(--rs-warning)', 'label' => 'Sebagian'],
    'gagal'      => ['dot' => 'var(--rs-danger)', 'label' => 'Gagal'],
    'dibatalkan' => ['dot' => 'var(--rs-text-disabled)', 'label' => 'Dibatalkan'],
    // English aliases
    'pending'    => ['dot' => 'var(--rs-text-disabled)', 'label' => 'Antrean'],
    'running'    => ['dot' => 'var(--rs-red-500)', 'label' => 'Berjalan', 'pulse' => true],
    'completed'  => ['dot' => 'var(--rs-success)', 'label' => 'Selesai'],
    'partial'    => ['dot' => 'var(--rs-warning)', 'label' => 'Sebagian'],
    'failed'     => ['dot' => 'var(--rs-danger)', 'label' => 'Gagal'],
    'cancelled'  => ['dot' => 'var(--rs-text-disabled)', 'label' => 'Dibatalkan'],
];
$s = $map[strtolower($status)] ?? ['dot' => 'var(--rs-text-disabled)', 'label' => ucfirst($status)];
@endphp
<span style="display:inline-flex;align-items:center;gap:5px;font-size:13px;color:var(--rs-text-2);">
    <span style="width:6px;height:6px;border-radius:50%;background:{{ $s['dot'] }};flex-shrink:0;{{ ($s['pulse'] ?? false) ? 'animation:rs-dot-pulse 1s ease-in-out infinite;' : '' }}"></span>
    {{ $s['label'] }}
</span>
