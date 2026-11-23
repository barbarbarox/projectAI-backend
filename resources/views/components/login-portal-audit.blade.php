{{--
    login-portal-audit.blade.php
    Audit portal login & akses administratif.
    Props: $loginAudit (array)
--}}
@php
    $audit      = $loginAudit ?? [];
    $portals    = $audit['portals'] ?? [];
    $totalFound = count($portals);
    $posture    = $audit['posture'] ?? 'aman';
    $hasWaf     = (bool) ($audit['has_waf'] ?? false);

    $postureColor = match($posture) {
        'kritis'  => 'var(--rs-sev-critical)',
        'waspada' => 'var(--rs-sev-high)',
        default   => 'var(--rs-success)',
    };
@endphp

@if($totalFound > 0)
<div class="rs-panel space-y-5">
    {{-- Header --}}
    <div class="flex items-start justify-between gap-4 flex-wrap pb-4"
         style="border-bottom: 1px solid var(--rs-border-subtle);">
        <div>
            <div class="flex items-center gap-2 flex-wrap">
                <svg class="w-4 h-4 shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24"
                     style="color:var(--rs-text-3);" aria-hidden="true">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                          d="M15 7a2 2 0 012 2m4 0a6 6 0 01-7.743 5.743L11 17H9v2H7v2H4a1 1 0 01-1-1v-2.586a1 1 0 01.293-.707l5.964-5.964A6 6 0 1121 9z"/>
                </svg>
                <h3 class="text-sm font-semibold" style="color:var(--rs-text);">
                    Audit portal login &amp; akses administratif
                    <span class="rs-tabular" style="color:var(--rs-text-3);">({{ $totalFound }} endpoint)</span>
                </h3>
                {{-- Status postur --}}
                <span class="rs-status">
                    <span class="rs-status-dot" style="background:{{ $postureColor }};" aria-hidden="true"></span>
                    {{ ucfirst($posture) }}
                </span>
            </div>
            <p class="text-xs mt-1" style="color:var(--rs-text-3);">
                Evaluasi keamanan antarmuka login dan manajemen yang terbuka ke internet publik.
            </p>
        </div>

        {{-- WAF indicator --}}
        <span class="rs-status">
            <span class="rs-status-dot"
                  style="background:{{ $hasWaf ? 'var(--rs-success)' : 'var(--rs-sev-high)' }};"
                  aria-hidden="true"></span>
            WAF: {{ $hasWaf ? 'Terdeteksi' : 'Tidak terdeteksi' }}
        </span>
    </div>

    {{-- Tabel portal --}}
    <div class="overflow-x-auto">
        <table class="rs-table w-full">
            <thead>
                <tr>
                    <th>Path endpoint</th>
                    <th>Tipe / layanan</th>
                    <th class="text-center">Status HTTP</th>
                    <th>Tingkat risiko</th>
                    <th>Evaluasi keamanan</th>
                </tr>
            </thead>
            <tbody>
                @foreach($portals as $portal)
                <tr>
                    <td class="rs-mono">
                        <a href="{{ $portal['url'] }}" target="_blank" rel="noopener noreferrer"
                           class="inline-flex items-center gap-1 hover:underline"
                           style="color:var(--rs-text);">
                            {{ $portal['path'] }}
                            <svg class="w-3 h-3 shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                                      d="M10 6H6a2 2 0 00-2 2v10a2 2 0 002 2h10a2 2 0 002-2v-4M14 4h6m0 0v6m0-6L10 14"/>
                            </svg>
                        </a>
                    </td>
                    <td style="color:var(--rs-text-2);">{{ $portal['deskripsi'] }}</td>
                    <td class="text-center">
                        <span class="rs-mono text-xs px-2 py-0.5 rounded"
                              style="{{ $portal['status_http'] === 200
                                ? 'background:rgba(255,77,106,.12);color:var(--rs-sev-critical);border:1px solid rgba(255,77,106,.3);'
                                : 'background:var(--rs-surface-2);color:var(--rs-text-2);border:1px solid var(--rs-border);' }}">
                            HTTP {{ $portal['status_http'] }}
                        </span>
                    </td>
                    <td>
                        <x-rs-severity-chip :severity="$portal['risiko']" />
                    </td>
                    <td>
                        @if(!empty($portal['issues']))
                        <ul class="space-y-0.5 text-xs" style="color:var(--rs-sev-high);">
                            @foreach($portal['issues'] as $iss)
                            <li class="flex items-center gap-1.5">
                                <span aria-hidden="true" class="font-bold shrink-0">!</span>
                                <span>{{ $iss }}</span>
                            </li>
                            @endforeach
                        </ul>
                        @else
                        <span class="text-xs flex items-center gap-1" style="color:var(--rs-success);">
                            <svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M5 13l4 4L19 7"/>
                            </svg>
                            Terlindungi akses dasar
                        </span>
                        @endif
                    </td>
                </tr>
                @endforeach
            </tbody>
        </table>
    </div>

    {{-- Rekomendasi --}}
    @if(!empty($audit['recommendations']))
    <div class="rs-panel" style="background:var(--rs-surface-2);">
        <p class="text-xs font-medium mb-2" style="color:var(--rs-text-3);">Rekomendasi pengamanan akses login</p>
        <ul class="space-y-1 text-xs" style="color:var(--rs-text-2);">
            @foreach($audit['recommendations'] as $rec)
            <li class="flex items-start gap-2">
                <span style="color:var(--rs-red-400);" aria-hidden="true" class="shrink-0 mt-0.5">›</span>
                <span>{{ $rec }}</span>
            </li>
            @endforeach
        </ul>
    </div>
    @endif
</div>
@endif
