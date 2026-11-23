{{--
    tech-stack-badges.blade.php
    Menampilkan tech stack terdeteksi + screenshot target.
    Usage: @include('components.tech-stack-badges', ['techStack' => $scan->tech_stack, 'screenshot' => ...])
--}}
@php
    $ts = $techStack ?? [];
    if (is_string($ts)) $ts = json_decode($ts, true) ?? [];

    $badgeGroups = [
        'cdn'         => ['CDN',         'cloud'],
        'server'      => ['Server',      'server'],
        'os'          => ['OS',          'chip'],
        'tls_version' => ['TLS',         'lock'],
        'cloud'       => ['Cloud',       'cloud'],
        'language'    => ['Bahasa',      'code'],
        'framework'   => ['Framework',   'layers'],
        'cms'         => ['CMS',         'grid'],
        'js_libs'     => ['JS Library',  'bolt'],
        'analytics'   => ['Analytics',   'chart'],
    ];
@endphp

@if(!empty($ts) || !empty($screenshot))
<div class="rs-panel space-y-4">
    {{-- Screenshot --}}
    @if(!empty($screenshot))
    <div style="border:1px solid var(--rs-border-subtle);border-radius:var(--rs-r-md);overflow:hidden;">
        <div class="flex items-center gap-2 px-3 py-2 text-xs font-medium"
             style="background:var(--rs-surface-2);border-bottom:1px solid var(--rs-border-subtle);color:var(--rs-text-3);">
            <svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true">
                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                      d="M15 10l4.553-2.069A1 1 0 0121 8.82v6.36a1 1 0 01-1.447.894L15 14M3 8a2 2 0 012-2h10a2 2 0 012 2v8a2 2 0 01-2 2H5a2 2 0 01-2-2V8z"/>
            </svg>
            <span>Visual evidence</span>
            <a href="{{ $screenshot }}" target="_blank" rel="noopener"
               class="ml-auto hover:underline" style="color:var(--rs-red-400);">Buka</a>
        </div>
        <div class="relative overflow-hidden" style="max-height:180px;background:var(--rs-canvas);">
            <img src="{{ $screenshot }}" alt="Screenshot target"
                 class="w-full block" style="object-fit:cover;object-position:top;filter:brightness(.9);"
                 onerror="this.parentElement.style.display='none'">
            <span class="absolute bottom-2 right-2 inline-flex items-center gap-1 text-[9px] font-semibold px-2 py-0.5 rounded-full"
                  style="background:rgba(0,0,0,.7);color:var(--rs-success);border:1px solid rgba(61,183,164,.3);">
                Live Capture
            </span>
        </div>
    </div>
    @endif

    {{-- Tech Stack Badges --}}
    @if(!empty($ts))
    @php
        $totalItems = 0;
        foreach($ts as $v) { $totalItems += is_array($v) ? count($v) : 1; }
    @endphp
    <div>
        <div class="flex items-center gap-2 mb-2">
            <svg class="w-3.5 h-3.5 shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24"
                 style="color:var(--rs-text-3);" aria-hidden="true">
                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                      d="M9 3H5a2 2 0 00-2 2v4m6-6h10a2 2 0 012 2v4M9 3v18m0 0h10a2 2 0 002-2V9M9 21H5a2 2 0 01-2-2V9m0 0h18"/>
            </svg>
            <span class="text-xs font-medium" style="color:var(--rs-text-2);">Tech stack terdeteksi</span>
            <span class="rs-tabular text-xs ml-auto" style="color:var(--rs-text-disabled);">{{ $totalItems }} komponen</span>
        </div>

        <div class="flex flex-wrap gap-1.5">
            @foreach($badgeGroups as $key => [$label, $icon])
                @if(!empty($ts[$key]))
                @php $values = is_array($ts[$key]) ? $ts[$key] : [$ts[$key]]; @endphp
                @foreach($values as $val)
                <span class="inline-flex items-center gap-1.5 text-xs px-2.5 py-1 rounded"
                      style="background:var(--rs-surface-2);border:1px solid var(--rs-border);color:var(--rs-text-2);">
                    <span class="text-[9px] font-medium shrink-0" style="color:var(--rs-text-3);">{{ $label }}</span>
                    <span class="font-medium" style="color:var(--rs-text);">{{ $val }}</span>
                </span>
                @endforeach
                @endif
            @endforeach

            @if(!empty($ts['country']))
            <span class="inline-flex items-center gap-1.5 text-xs px-2.5 py-1 rounded"
                  style="background:var(--rs-surface-2);border:1px solid var(--rs-border);color:var(--rs-text-2);">
                <span class="text-[9px] shrink-0" style="color:var(--rs-text-3);">Country</span>
                <span style="color:var(--rs-text);">{{ $ts['country'] }}</span>
            </span>
            @endif

            @if(!empty($ts['asn']))
            <span class="inline-flex items-center gap-1.5 text-xs px-2.5 py-1 rounded"
                  style="background:var(--rs-surface-2);border:1px solid var(--rs-border);color:var(--rs-text-2);"
                  title="{{ $ts['asn'] }}">
                <span class="text-[9px] shrink-0" style="color:var(--rs-text-3);">ASN</span>
                <span style="color:var(--rs-text);">{{ Str::limit($ts['asn'], 30) }}</span>
            </span>
            @endif
        </div>
    </div>
    @endif
</div>
@endif
