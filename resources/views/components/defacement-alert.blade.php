{{--
    defacement-alert.blade.php
    Alert untuk defacement / SEO-spam yang terdeteksi.
    Props: $defacementData (array), $scan (optional, for escalation link)
--}}
@php
    $defacement = $defacementData ?? [];
    $isDefaced  = (bool) ($defacement['is_defaced'] ?? false);
    $type       = $defacement['type'] ?? 'clean';
    $severity   = $defacement['severity'] ?? 'info';
    $isKritis   = $severity === 'kritis';
@endphp

@if($isDefaced)
{{-- ── Terdeteksi ───────────────────────────────────────────── --}}
<div class="rs-panel space-y-4"
     style="border-left: 3px solid {{ $isKritis ? 'var(--rs-sev-critical)' : 'var(--rs-sev-high)' }};"
     role="alert">

    {{-- Header --}}
    <div class="flex items-start justify-between gap-4 flex-wrap">
        <div class="flex items-start gap-3">
            {{-- Ikon sinyal --}}
            <span class="shrink-0 mt-0.5" aria-hidden="true">
                <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24"
                     style="color: {{ $isKritis ? 'var(--rs-sev-critical)' : 'var(--rs-sev-high)' }}">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                          d="M12 9v2m0 4h.01m-6.938 4h13.856c1.54 0 2.502-1.667 1.732-3L13.732 4c-.77-1.333-2.694-1.333-3.464 0L3.34 16c-.77 1.333.192 3 1.732 3z"/>
                </svg>
            </span>

            <div>
                {{-- Badge jenis + tingkat --}}
                <div class="flex items-center gap-2 flex-wrap mb-1">
                    <x-rs-severity-chip :severity="$severity" />
                    <span class="rs-mono text-xs px-2 py-0.5 rounded"
                          style="background:var(--rs-surface-3);color:var(--rs-text-2);border:1px solid var(--rs-border);">
                        {{ $type === 'classic_defacement' ? 'Web Defacement' : ($type === 'hidden_backlinks' ? 'Cloaked SEO Injections' : 'SEO-Spam Judi Online') }}
                    </span>
                    <span class="text-xs" style="color:var(--rs-text-3);">
                        Confidence: <strong style="color:var(--rs-text);">{{ $defacement['confidence'] ?? 'Tinggi' }}</strong>
                    </span>
                </div>

                <h3 class="text-sm font-semibold" style="color:var(--rs-text);">
                    {{ $type === 'classic_defacement'
                        ? 'Indikasi peretasan web defacement terdeteksi'
                        : 'Indikasi injeksi konten perjudian ilegal / slot gacor terdeteksi' }}
                </h3>
                <p class="text-xs mt-1 leading-relaxed max-w-3xl" style="color:var(--rs-text-2);">
                    {{ $defacement['summary'] ?? 'Ditemukan tanda-tanda modifikasi konten tidak sah atau injeksi kata kunci promosi perjudian ilegal di halaman web target.' }}
                </p>
            </div>
        </div>

        {{-- Eskalasi ke Insiden SOC --}}
        @if(isset($scan))
        <a href="{{ route('insiden.create') }}?judul={{ urlencode('Insiden Defacement/SEO-Spam pada ' . $scan->target) }}&severity={{ $severity }}"
           class="btn-primary shrink-0 flex items-center gap-2">
            <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true">
                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                      d="M12 9v2m0 4h.01m-6.938 4h13.856c1.54 0 2.502-1.667 1.732-3L13.732 4c-.77-1.333-2.694-1.333-3.464 0L3.34 16c-.77 1.333.192 3 1.732 3z"/>
            </svg>
            <span>Eskalasi ke Insiden SOC</span>
        </a>
        @endif
    </div>

    {{-- Signature terdeteksi --}}
    @if(!empty($defacement['detected_signatures']))
    <div class="pt-3" style="border-top: 1px solid var(--rs-border-subtle);">
        <p class="text-xs font-medium mb-2" style="color:var(--rs-text-3);">Signature &amp; kata kunci terdeteksi</p>
        <div class="flex items-center gap-1.5 flex-wrap">
            @foreach($defacement['detected_signatures'] as $sig)
            <span class="rs-mono text-xs px-2.5 py-1 rounded"
                  style="background:var(--rs-surface-3);color:var(--rs-text-2);border:1px solid var(--rs-border);">
                "{{ $sig['kata'] ?? '' }}"
            </span>
            @endforeach
        </div>
    </div>
    @endif

    {{-- Kutipan konten --}}
    @if(!empty($defacement['evidence_snippets']))
    <div class="space-y-1.5">
        <p class="text-xs font-medium" style="color:var(--rs-text-3);">Kutipan konten terinfeksi</p>
        @foreach($defacement['evidence_snippets'] as $snippet)
        <div class="rs-code-block text-xs break-all">{{ $snippet }}</div>
        @endforeach
    </div>
    @endif
</div>

@else
{{-- ── Bersih ──────────────────────────────────────────────── --}}
<div class="rs-panel flex items-center justify-between gap-4 flex-wrap">
    <div class="flex items-center gap-3">
        <span style="color:var(--rs-success);" aria-hidden="true">
            <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                      d="M9 12l2 2 4-4m5.618-4.016A11.955 11.955 0 0112 2.944a11.955 11.955 0 01-8.618 3.04A12.02 12.02 0 003 9c0 5.591 3.824 10.29 9 11.622 5.176-1.332 9-6.03 9-11.622 0-1.042-.133-2.052-.382-3.016z"/>
            </svg>
        </span>
        <div>
            <h4 class="text-sm font-semibold" style="color:var(--rs-text);">
                Integritas konten: bersih dari defacement &amp; SEO-spam
            </h4>
            <p class="text-xs mt-0.5" style="color:var(--rs-text-3);">
                Tidak ditemukan pola hacktivism defacement tradisional maupun injeksi kata kunci perjudian ilegal pada halaman web target.
            </p>
        </div>
    </div>
    <span class="rs-status">
        <span class="rs-status-dot" style="background:var(--rs-success);" aria-hidden="true"></span>
        Terverifikasi bersih
    </span>
</div>
@endif
