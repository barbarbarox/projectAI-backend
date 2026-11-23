@props(['faseList' => [], 'aktif' => []])
@php
    $semuaFase = ['reconnaissance','resource-development','initial-access','execution','persistence','privilege-escalation','defense-evasion','credential-access','discovery','lateral-movement','collection','command-and-control','exfiltration','impact'];
    $labelId = [
        'reconnaissance'       => 'Pengintaian',
        'resource-development' => 'Pengembangan Sumber Daya',
        'initial-access'       => 'Akses Awal',
        'execution'            => 'Eksekusi',
        'persistence'          => 'Persistensi',
        'privilege-escalation' => 'Eskalasi Hak',
        'defense-evasion'      => 'Penghindaran Deteksi',
        'credential-access'    => 'Akses Kredensial',
        'discovery'            => 'Penemuan',
        'lateral-movement'     => 'Pergerakan Lateral',
        'collection'           => 'Pengumpulan',
        'command-and-control'  => 'Komando & Kontrol',
        'exfiltration'         => 'Eksfiltrasi',
        'impact'               => 'Dampak',
    ];
@endphp

<div class="overflow-x-auto pb-2">
    <div class="flex items-center gap-1 min-w-max" role="list" aria-label="Fase serangan MITRE ATT&CK">
        @foreach($semuaFase as $idx => $fase)
        @php $isActive = in_array($fase, $aktif); @endphp
        <div class="flex items-center" role="listitem">
            <div class="flex flex-col items-center">
                <div class="w-8 h-8 rounded-full flex items-center justify-center text-xs font-semibold
                    {{ $isActive
                        ? 'text-white'
                        : '' }}"
                    style="{{ $isActive
                        ? 'background:var(--rs-sev-critical);'
                        : 'background:var(--rs-surface-2);color:var(--rs-text-disabled);' }}">
                    {{ $idx + 1 }}
                </div>
                <p class="text-[9px] mt-1 text-center max-w-[60px]"
                   style="{{ $isActive ? 'color:var(--rs-sev-critical);' : 'color:var(--rs-text-disabled);' }}">
                    {{ $labelId[$fase] ?? $fase }}
                </p>
            </div>
            @if($idx < count($semuaFase) - 1)
            <div class="w-4 h-0.5 mx-0.5 mt-[-12px]"
                 style="{{ ($isActive && in_array($semuaFase[$idx+1] ?? '', $aktif))
                    ? 'background:var(--rs-sev-critical);'
                    : 'background:var(--rs-border-subtle);' }}">
            </div>
            @endif
        </div>
        @endforeach
    </div>
</div>
