@props(['subdomainData' => [], 'scan' => null])

@php
    $data          = $subdomainData ?? [];
    $subdomains    = $data['subdomains'] ?? [];
    $total         = $data['total'] ?? count($subdomains);
    $liveCount     = $data['live_count'] ?? count(array_filter($subdomains, fn($s) => !empty($s['is_alive'])));
    $takeoverRisks = $data['takeover_risks'] ?? array_filter($subdomains, fn($s) => !empty($s['takeover_risk']));
    $interesting   = $data['interesting'] ?? array_filter($subdomains, fn($s) => !empty($s['is_interesting']) || !empty($s['menarik']));
@endphp

@if(!empty($subdomains))
<div class="rs-panel space-y-4"
     x-data="{
        filter: 'all',
        search: '',
        items: @js(array_values($subdomains)),
        get filtered() {
            return this.items.filter(item => {
                const name  = (item.subdomain || item.name || '').toLowerCase();
                const ip    = (item.ip_address || '').toLowerCase();
                const cname = (item.cname || '').toLowerCase();
                const matchSearch = !this.search
                    || name.includes(this.search.toLowerCase())
                    || ip.includes(this.search.toLowerCase())
                    || cname.includes(this.search.toLowerCase());
                if (!matchSearch) return false;
                if (this.filter === 'live')        return item.is_alive;
                if (this.filter === 'takeover')    return item.takeover_risk;
                if (this.filter === 'interesting') return item.is_interesting || item.menarik;
                return true;
            });
        }
     }">

    {{-- Header ──────────────────────────────────────────── --}}
    <div class="flex items-start justify-between gap-3 flex-wrap">
        <div>
            <h3 class="text-sm font-semibold" style="color:var(--rs-text);">
                Asset Discovery &amp; Subdomain Recon
                <span class="rs-tag ml-1">ASM</span>
            </h3>
            <p class="text-xs mt-0.5" style="color:var(--rs-text-3);">
                Multi-source discovery (CT Logs, HackerTarget, DNS) dengan resolusi &amp; live probing.
            </p>
        </div>

        {{-- Stats strip --}}
        <div class="flex items-center gap-2 flex-wrap">
            <span class="rs-status">
                <span class="rs-status-dot" style="background:var(--rs-text-disabled);" aria-hidden="true"></span>
                {{ $total }} total
            </span>
            <span class="rs-status">
                <span class="rs-status-dot" style="background:var(--rs-success);" aria-hidden="true"></span>
                {{ $liveCount }} live
            </span>
            @if(count($takeoverRisks) > 0)
            <span class="rs-status">
                <span class="rs-status-dot rs-pulse-dot" style="background:var(--rs-sev-critical);" aria-hidden="true"></span>
                {{ count($takeoverRisks) }} takeover risk
            </span>
            @endif
        </div>
    </div>

    {{-- Takeover banner ──────────────────────────────────── --}}
    @if(count($takeoverRisks) > 0)
    <div class="p-4 rounded-md space-y-3"
         style="background:rgba(255,77,106,.08);border:1px solid rgba(255,77,106,.3);border-left:3px solid var(--rs-sev-critical);"
         role="alert">
        <div class="flex items-start gap-2">
            <svg class="w-4 h-4 shrink-0 mt-0.5" fill="none" stroke="currentColor" viewBox="0 0 24 24"
                 style="color:var(--rs-sev-critical);" aria-hidden="true">
                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                      d="M12 9v2m0 4h.01m-6.938 4h13.856c1.54 0 2.502-1.667 1.732-3L13.732 4c-.77-1.333-2.694-1.333-3.464 0L3.34 16c-.77 1.333.192 3 1.732 3z"/>
            </svg>
            <div>
                <h4 class="text-sm font-semibold" style="color:var(--rs-sev-critical);">
                    Subdomain takeover terdeteksi
                </h4>
                <p class="text-xs mt-0.5 leading-relaxed" style="color:var(--rs-text-2);">
                    Record CNAME menunjuk ke layanan pihak ketiga yang tidak aktif (dangling CNAME). Penyerang dapat membajak subdomain ini untuk mencuri cookie/session pengguna.
                </p>
            </div>
        </div>
        <div class="space-y-1.5">
            @foreach($takeoverRisks as $tr)
            <div class="rs-mono text-xs flex items-center justify-between flex-wrap gap-2 px-3 py-2 rounded"
                 style="background:var(--rs-surface-2);border:1px solid var(--rs-border);">
                <span style="color:var(--rs-text);">{{ $tr['subdomain'] ?? $tr['name'] }}</span>
                <div class="flex items-center gap-2 flex-wrap" style="color:var(--rs-text-3);">
                    <span>CNAME: <strong style="color:var(--rs-sev-high);">{{ $tr['cname'] ?? '-' }}</strong>
                        ({{ $tr['takeover_service'] ?? 'Cloud' }})</span>
                    @if($scan)
                    <form method="POST" action="{{ route('insiden.store-from-takeover') }}" class="inline">
                        @csrf
                        <input type="hidden" name="scan_id"         value="{{ $scan->id }}">
                        <input type="hidden" name="subdomain"        value="{{ $tr['subdomain'] ?? $tr['name'] }}">
                        <input type="hidden" name="cname"            value="{{ $tr['cname'] ?? '' }}">
                        <input type="hidden" name="takeover_service" value="{{ $tr['takeover_service'] ?? '' }}">
                        <button type="submit" class="btn-primary text-[10px] px-2 py-0.5 rounded">
                            Eskalasi insiden
                        </button>
                    </form>
                    @endif
                </div>
            </div>
            @endforeach
        </div>
    </div>
    @endif

    {{-- Filter + Search ─────────────────────────────────── --}}
    <div class="flex items-center justify-between gap-3 flex-wrap">
        <div class="flex items-center gap-1 p-1 rounded" style="background:var(--rs-surface-2);border:1px solid var(--rs-border);">
            <button @click="filter = 'all'" class="rs-tab px-3 py-1 text-xs"
                    :class="filter === 'all' ? 'rs-tab-active' : ''">
                Semua ({{ $total }})
            </button>
            <button @click="filter = 'live'" class="rs-tab px-3 py-1 text-xs"
                    :class="filter === 'live' ? 'rs-tab-active' : ''">
                Live ({{ $liveCount }})
            </button>
            @if(count($takeoverRisks) > 0)
            <button @click="filter = 'takeover'" class="rs-tab px-3 py-1 text-xs"
                    :class="filter === 'takeover' ? 'rs-tab-active' : ''">
                Takeover ({{ count($takeoverRisks) }})
            </button>
            @endif
            @if(count($interesting) > 0)
            <button @click="filter = 'interesting'" class="rs-tab px-3 py-1 text-xs"
                    :class="filter === 'interesting' ? 'rs-tab-active' : ''">
                Menarik ({{ count($interesting) }})
            </button>
            @endif
        </div>

        <div class="relative w-full sm:w-56">
            <svg class="absolute left-2.5 top-1/2 -translate-y-1/2 w-3.5 h-3.5 pointer-events-none"
                 fill="none" stroke="currentColor" viewBox="0 0 24 24"
                 style="color:var(--rs-text-disabled);" aria-hidden="true">
                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                      d="M21 21l-6-6m2-5a7 7 0 11-14 0 7 7 0 0114 0z"/>
            </svg>
            <input type="text" x-model="search"
                   placeholder="Cari subdomain, IP, CNAME…"
                   class="rs-input w-full pl-8 py-1.5 text-xs"
                   aria-label="Cari subdomain">
        </div>
    </div>

    {{-- Daftar subdomain ─────────────────────────────────── --}}
    <div style="border:1px solid var(--rs-border-subtle);border-radius:var(--rs-r-md);overflow:hidden;">
        <div class="max-h-96 overflow-y-auto divide-y" style="divide-color:var(--rs-border-subtle);">
            <template x-for="(sub, idx) in filtered" :key="idx">
                <div class="flex items-center justify-between gap-3 flex-wrap px-3 py-2.5 text-xs transition-colors hover:bg-[var(--rs-surface-2)]"
                     :style="sub.takeover_risk
                        ? 'border-left:3px solid var(--rs-sev-critical);background:rgba(255,77,106,.05);'
                        : ((sub.is_interesting || sub.menarik)
                            ? 'border-left:3px solid var(--rs-sev-medium);'
                            : '')">
                    {{-- Status dot --}}
                    <div class="flex items-center gap-2 min-w-0">
                        <template x-if="sub.takeover_risk">
                            <span class="rs-status-dot rs-pulse-dot shrink-0"
                                  style="background:var(--rs-sev-critical);" aria-label="Takeover risk"></span>
                        </template>
                        <template x-if="!sub.takeover_risk && sub.is_alive">
                            <span class="rs-status-dot shrink-0"
                                  style="background:var(--rs-success);" aria-label="Live"></span>
                        </template>
                        <template x-if="!sub.takeover_risk && !sub.is_alive">
                            <span class="rs-status-dot shrink-0"
                                  style="background:var(--rs-text-disabled);" aria-label="Offline"></span>
                        </template>

                        {{-- Name + meta --}}
                        <div class="min-w-0">
                            <div class="flex items-center gap-1.5 flex-wrap">
                                <a :href="'https://' + (sub.subdomain || sub.name)"
                                   target="_blank" rel="noopener"
                                   class="rs-mono font-medium hover:underline flex items-center gap-1"
                                   :style="sub.takeover_risk
                                       ? 'color:var(--rs-sev-critical);'
                                       : (sub.is_alive ? 'color:var(--rs-text);' : 'color:var(--rs-text-2);')">
                                    <span x-text="sub.subdomain || sub.name"></span>
                                    <svg class="w-3 h-3 shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24"
                                         style="color:var(--rs-text-disabled);" aria-hidden="true">
                                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                                              d="M10 6H6a2 2 0 00-2 2v10a2 2 0 002 2h10a2 2 0 002-2v-4M14 4h6m0 0v6m0-6L10 14"/>
                                    </svg>
                                </a>
                                <template x-if="sub.status_http">
                                    <span class="rs-mono text-[10px] px-1.5 py-px rounded"
                                          :style="sub.status_http >= 200 && sub.status_http < 300
                                              ? 'background:rgba(61,183,164,.12);color:var(--rs-sev-low);border:1px solid rgba(61,183,164,.3);'
                                              : (sub.status_http >= 400 && sub.status_http < 500
                                                  ? 'background:rgba(233,192,63,.12);color:var(--rs-sev-medium);border:1px solid rgba(233,192,63,.3);'
                                                  : (sub.status_http >= 500
                                                      ? 'background:rgba(255,77,106,.12);color:var(--rs-sev-critical);border:1px solid rgba(255,77,106,.3);'
                                                      : 'background:var(--rs-surface-2);color:var(--rs-text-2);border:1px solid var(--rs-border);'))"
                                          x-text="'HTTP ' + sub.status_http"></span>
                                </template>
                                <template x-if="sub.takeover_risk">
                                    <span class="text-[10px] px-1.5 py-px rounded font-semibold"
                                          style="background:rgba(255,77,106,.15);color:var(--rs-sev-critical);border:1px solid rgba(255,77,106,.35);">
                                        Takeover risk (<span x-text="sub.takeover_service || 'Cloud'"></span>)
                                    </span>
                                </template>
                                <template x-if="sub.is_interesting || sub.menarik">
                                    <span class="rs-tag text-[10px]">Prioritas recon</span>
                                </template>
                            </div>
                            <div class="flex items-center gap-3 flex-wrap mt-0.5" style="color:var(--rs-text-3);">
                                <template x-if="sub.ip_address">
                                    <span class="rs-mono" x-text="'IP: ' + sub.ip_address"></span>
                                </template>
                                <template x-if="sub.cname">
                                    <span class="rs-mono" x-text="'CNAME: ' + sub.cname"></span>
                                </template>
                                <template x-if="sub.server_header">
                                    <span x-text="'Server: ' + sub.server_header"></span>
                                </template>
                            </div>
                        </div>
                    </div>

                    {{-- Aksi --}}
                    <a :href="'{{ route('analisis.url') }}?target=' + encodeURIComponent('https://' + (sub.subdomain || sub.name))"
                       class="btn-secondary text-[11px] shrink-0">
                        Pindai target
                    </a>
                </div>
            </template>

            <template x-if="filtered.length === 0">
                <div class="py-8 text-center text-sm" style="color:var(--rs-text-disabled);">
                    Tidak ada subdomain yang cocok dengan filter atau pencarian.
                </div>
            </template>
        </div>
    </div>
</div>
@endif
