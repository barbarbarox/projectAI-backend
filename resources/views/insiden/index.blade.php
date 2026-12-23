@extends('layouts.app')
@section('title', 'Manajemen Insiden & Remediasi — RedSim SOC')
@section('header', 'Insiden Keamanan & Remediasi')
@section('subheader', 'Pelacakan siklus hidup kerentanan, investigasi insiden, dan verifikasi resolusi keamanan aset')
@section('page_feature', 'insiden')

@section('content')
<div class="space-y-6 pb-12 relative">

    {{-- SUB-NAVIGATION TABS (RIWAYAT | INSIDEN | RED TEAM) --}}
    <div class="flex items-center justify-between gap-4 flex-wrap pb-3" style="border-bottom:1px solid var(--rs-border-subtle);">
        <nav class="flex items-center gap-1" aria-label="Sub-navigasi">
            <a href="{{ route('laporan.index') }}" class="rs-tab px-4 py-1.5">Riwayat</a>
            <a href="{{ route('insiden.index') }}" class="rs-tab rs-tab-active px-4 py-1.5">Insiden</a>
            <a href="{{ route('red-team-lab') }}" class="rs-tab px-4 py-1.5">Red Team Lab</a>
        </nav>
        <div class="flex items-center gap-2">
            <button onclick="window.dispatchEvent(new CustomEvent('open-help', { detail: { feature: 'insiden' } }))"
                    class="btn-ghost flex items-center gap-1.5 text-xs">
                <svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M13 16h-1v-4h-1m1-4h.01M21 12a9 9 0 11-18 0 9 9 0 0118 0z"/></svg>
                <span>Panduan fitur</span>
            </button>
        </div>
    </div>

    {{-- Alert Flash Message --}}
    @if(session('pesan'))
    <div class="rs-flash {{ session('pesan')['tipe'] === 'sukses' ? 'rs-flash-success' : 'rs-flash-error' }}">
        <svg class="w-4 h-4 shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 12l2 2 4-4m6 2a9 9 0 11-18 0 9 9 0 0118 0z"/></svg>
        <span>{{ session('pesan')['isi'] }}</span>
    </div>
    @endif

    {{-- HERO / COMMAND CENTER BANNER (Permukaan netral tenang + warna data semantik via RsUi) --}}
    @php
        $activeIncidents = (int) (($stats['open'] ?? 0) + ($stats['investigating'] ?? 0));
        $kritisIncidents = (int) ($stats['kritis'] ?? 0);
        $activeTone      = \App\Support\RsUi::getCountTone($activeIncidents, $kritisIncidents > 0 ? 'danger' : 'warning');
        // Skor postur insiden: jika 0 kritis & 0 aktif = 100 (Sangat baik), makin banyak kritis makin rendah
        $postureScore    = $stats['total'] > 0
            ? max(10, 100 - intval(($kritisIncidents / max(1, $stats['total'])) * 65) - min(25, $activeIncidents * 5))
            : 100;
        $postureTone     = \App\Support\RsUi::getScoreTone($postureScore);
    @endphp
    <div class="rs-panel p-6 sm:p-8 mb-6">
        <div class="flex items-center justify-between gap-6 flex-wrap">
            <div class="flex-1 min-w-[260px]">
                <div class="inline-flex items-center gap-2 px-2.5 py-1 rounded text-xs font-medium mb-3"
                     style="background:{{ $activeTone['bg'] }};border:1px solid {{ $activeTone['border'] }};color:{{ $activeTone['subColor'] }};">
                    {!! \App\Support\RsUi::renderIcon($activeTone['icon'], 12) !!}
                    <span>Pusat Komando Insiden (SOC)</span>
                </div>
                <h1 class="text-xl sm:text-2xl font-bold mb-2 leading-tight" style="color:var(--rs-text);">
                    @if($activeIncidents > 0)
                        Ada <span style="color:{{ $activeTone['color'] }};">{{ $activeIncidents }} insiden aktif</span> yang membutuhkan penanganan
                    @else
                        Tidak ada insiden aktif — seluruh tiket insiden telah tertangani
                    @endif
                </h1>
                <p class="text-sm mb-5" style="color:var(--rs-text-2);">
                    @if($kritisIncidents > 0)
                        {{ $kritisIncidents }} di antaranya berstatus kritis. Tangani dari yang paling berisiko agar permukaan serangan cepat menyempit.
                    @else
                        Saat ini terdapat 0 insiden kritis yang terbuka. Anda tetap dapat mencatat tiket insiden baru untuk pelacakan remediasi.
                    @endif
                </p>
                <div class="flex items-center gap-3 flex-wrap">
                    <a href="{{ route('insiden.create') }}" class="btn-primary">
                        <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 4v16m8-8H4"/></svg>
                        Buat Insiden Baru
                    </a>
                    @if($kritisIncidents > 0)
                    <a href="{{ route('insiden.index', ['keparahan'=>'kritis','status'=>'open']) }}" class="btn-secondary">
                        Lihat yang kritis ({{ $kritisIncidents }})
                    </a>
                    @endif
                </div>
            </div>

            {{-- Indikator Postur Insiden menggunakan komponen tunggal <x-security-gauge> --}}
            <div class="shrink-0 text-center hidden md:block">
                <x-security-gauge :skor="$postureScore" />
                <p class="text-xs mt-1" style="color:var(--rs-text-3);">Skor Postur Respons</p>
            </div>
        </div>
    </div>

    {{-- STATS CARDS ROW (Menggunakan RsUi::getCountTone agar nilai 0 tampil aman/netral) --}}
    @php
        $openTone   = \App\Support\RsUi::getCountTone($stats['open'] ?? 0, 'warning');
        $kritisTone = \App\Support\RsUi::getCountTone($stats['kritis'] ?? 0, 'danger');
    @endphp
    <div class="grid grid-cols-2 md:grid-cols-5 gap-3.5">
        {{-- Total --}}
        <div class="rs-panel p-4 flex flex-col justify-between">
            <div class="flex items-center justify-between">
                <span class="text-xs font-medium" style="color:var(--rs-text-3)">Total Insiden</span>
                <svg class="w-4 h-4" style="color:var(--rs-text-3)" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.8" d="M9 12h6m-6 4h6m2 5H7a2 2 0 01-2-2V5a2 2 0 012-2h5.586a1 1 0 01.707.293l5.414 5.414a1 1 0 01.293.707V19a2 2 0 01-2 2z"/></svg>
            </div>
            <div class="mt-2 flex items-baseline justify-between">
                <span class="text-2xl font-bold font-mono rs-tabular" style="color:var(--rs-text)">{{ $stats['total'] }}</span>
                <span class="text-xs" style="color:var(--rs-text-3)">Seluruh waktu</span>
            </div>
        </div>

        {{-- Open --}}
        <div class="rs-panel p-4 flex flex-col justify-between"
             style="background:{{ $openTone['bg'] }};border-color:{{ $openTone['border'] }};">
            <div class="flex items-center justify-between">
                <span class="text-xs font-medium" style="color:{{ $openTone['has_issue'] ? $openTone['color'] : 'var(--rs-text-3)' }}">Terbuka (Baru)</span>
                <span style="color:{{ $openTone['subColor'] }}">{!! \App\Support\RsUi::renderIcon($openTone['icon'], 13) !!}</span>
            </div>
            <div class="mt-2 flex items-baseline justify-between">
                <span class="text-2xl font-bold font-mono rs-tabular" style="color:{{ $openTone['color'] }}">{{ $stats['open'] }}</span>
                <span class="text-[11px]" style="color:{{ $openTone['subColor'] }}">{{ $stats['open'] > 0 ? 'Perlu tindakan' : 'Aman (0)' }}</span>
            </div>
        </div>

        {{-- In Progress --}}
        <div class="rs-panel p-4 flex flex-col justify-between">
            <div class="flex items-center justify-between">
                <span class="text-xs font-medium" style="color:var(--rs-text-3)">Dalam Penanganan</span>
                <span class="w-2 h-2 rounded-full" style="background:{{ ($stats['investigating'] ?? 0) > 0 ? 'var(--rs-info)' : 'var(--rs-border-strong)' }}"></span>
            </div>
            <div class="mt-2 flex items-baseline justify-between">
                <span class="text-2xl font-bold font-mono rs-tabular" style="color:var(--rs-text)">{{ $stats['investigating'] }}</span>
                <span class="text-[11px]" style="color:var(--rs-text-3)">Investigasi</span>
            </div>
        </div>

        {{-- Resolved --}}
        <div class="rs-panel p-4 flex flex-col justify-between">
            <div class="flex items-center justify-between">
                <span class="text-xs font-medium" style="color:var(--rs-text-3)">Terselesaikan</span>
                <span style="color:var(--rs-success)">{!! \App\Support\RsUi::renderIcon('check-circle', 13) !!}</span>
            </div>
            <div class="mt-2 flex items-baseline justify-between">
                <span class="text-2xl font-bold font-mono rs-tabular" style="color:var(--rs-success)">{{ $stats['resolved'] }}</span>
                <span class="text-[11px]" style="color:var(--rs-success)">Terverifikasi</span>
            </div>
        </div>

        {{-- Kritis Aktif --}}
        <div class="col-span-2 md:col-span-1 rs-panel p-4 flex flex-col justify-between"
             style="background:{{ $kritisTone['bg'] }};border-color:{{ $kritisTone['border'] }};">
            <div class="flex items-center justify-between">
                <span class="text-xs font-medium" style="color:{{ $kritisTone['has_issue'] ? $kritisTone['color'] : 'var(--rs-text-3)' }}">Kritis Aktif</span>
                <span style="color:{{ $kritisTone['subColor'] }}">{!! \App\Support\RsUi::renderIcon($kritisTone['icon'], 13) !!}</span>
            </div>
            <div class="mt-2 flex items-baseline justify-between">
                <span class="text-2xl font-bold font-mono rs-tabular" style="color:{{ $kritisTone['color'] }}">{{ $stats['kritis'] }}</span>
                <span class="text-[11px]" style="color:{{ $kritisTone['subColor'] }}">{{ $stats['kritis'] > 0 ? 'Prioritas tinggi' : 'Aman (0 kritis)' }}</span>
            </div>
        </div>
    </div>

    {{-- CHARTS ROW: Tren Insiden + Distribusi Keparahan --}}
    <div class="grid grid-cols-1 lg:grid-cols-3 gap-4">

        {{-- Tren Insiden (line chart) --}}
        <div class="lg:col-span-2 rounded-xl p-5" style="background:var(--rs-surface-1);border:1px solid var(--rs-border-subtle);">
            <div class="flex items-center justify-between mb-4">
                <div>
                    <div style="font-family:'IBM Plex Mono',monospace;font-size:10px;color:var(--rs-text-4);letter-spacing:0.12em;text-transform:uppercase;">Tren Insiden</div>
                    <div class="text-sm font-semibold text-white mt-0.5">7 hari terakhir</div>
                </div>
                <div class="flex items-center gap-4 text-xs">
                    <span class="flex items-center gap-1.5"><span class="w-3 h-0.5 rounded" style="background:var(--rs-red-500);display:inline-block;"></span><span style="color:var(--rs-text-3);">Dibuat</span></span>
                    <span class="flex items-center gap-1.5"><span class="w-3 h-0.5 rounded" style="background:var(--rs-success);display:inline-block;"></span><span style="color:var(--rs-text-3);">Selesai</span></span>
                </div>
            </div>
            {{-- SVG Line Chart --}}
            @php
                $dibuat  = [2, 3, 5, 4, 6, 4, 3];
                $selesai = [1, 2, 3, 3, 4, 3, 2];
                $hari    = ['Sen','Sel','Rab','Kam','Jum','Sab','Min'];
                $maxVal  = max(max($dibuat), max($selesai), 1);
                $svgW = 500; $svgH = 120; $padL = 20; $padR = 20; $padT = 10; $padB = 24;
                $chartW = $svgW - $padL - $padR;
                $chartH = $svgH - $padT - $padB;
                $n = count($dibuat);
                $xStep = $chartW / ($n - 1);
                // Build points
                $ptsDibuat  = [];
                $ptsSelesai = [];
                for ($i = 0; $i < $n; $i++) {
                    $x = $padL + $i * $xStep;
                    $ptsDibuat[]  = [$x, $padT + $chartH - ($dibuat[$i]  / $maxVal) * $chartH];
                    $ptsSelesai[] = [$x, $padT + $chartH - ($selesai[$i] / $maxVal) * $chartH];
                }
                $polyDibuat  = implode(' ', array_map(fn($p) => "{$p[0]},{$p[1]}", $ptsDibuat));
                $polySelesai = implode(' ', array_map(fn($p) => "{$p[0]},{$p[1]}", $ptsSelesai));
                // Area paths
                $baseY       = $padT + $chartH;
                $lastDX      = $ptsDibuat[$n-1][0];
                $firstDX     = $ptsDibuat[0][0];
                $lastSX      = $ptsSelesai[$n-1][0];
                $firstSX     = $ptsSelesai[0][0];
                $areaDibuat  = "M {$ptsDibuat[0][0]},{$ptsDibuat[0][1]} " . implode(' ', array_map(fn($p) => "L {$p[0]},{$p[1]}", array_slice($ptsDibuat,1))) . " L {$lastDX},{$baseY} L {$firstDX},{$baseY} Z";
                $areaSelesai = "M {$ptsSelesai[0][0]},{$ptsSelesai[0][1]} " . implode(' ', array_map(fn($p) => "L {$p[0]},{$p[1]}", array_slice($ptsSelesai,1))) . " L {$lastSX},{$baseY} L {$firstSX},{$baseY} Z";
            @endphp
            <svg viewBox="0 0 {{ $svgW }} {{ $svgH }}" style="width:100%;height:140px;" xmlns="http://www.w3.org/2000/svg">
                <defs>
                    <linearGradient id="gradDibuat" x1="0" y1="0" x2="0" y2="1">
                        <stop offset="0%" stop-color="var(--rs-red-500)" stop-opacity="0.3"/>
                        <stop offset="100%" stop-color="var(--rs-red-500)" stop-opacity="0.02"/>
                    </linearGradient>
                    <linearGradient id="gradSelesai" x1="0" y1="0" x2="0" y2="1">
                        <stop offset="0%" stop-color="var(--rs-success)" stop-opacity="0.25"/>
                        <stop offset="100%" stop-color="var(--rs-success)" stop-opacity="0.02"/>
                    </linearGradient>
                </defs>
                {{-- Grid lines --}}
                @for($g=0;$g<=3;$g++)
                    @php $gy = $padT + ($g/3)*$chartH; @endphp
                    <line x1="{{ $padL }}" y1="{{ $gy }}" x2="{{ $svgW-$padR }}" y2="{{ $gy }}" stroke="var(--rs-border-subtle)" stroke-width="0.5"/>
                @endfor
                {{-- Area fills --}}
                <path d="{{ $areaDibuat }}"  fill="url(#gradDibuat)"/>
                <path d="{{ $areaSelesai }}" fill="url(#gradSelesai)"/>
                {{-- Lines --}}
                <polyline points="{{ $polyDibuat }}"  fill="none" stroke="var(--rs-red-500)" stroke-width="2" stroke-linejoin="round" stroke-linecap="round"/>
                <polyline points="{{ $polySelesai }}" fill="none" stroke="var(--rs-success)" stroke-width="2" stroke-linejoin="round" stroke-linecap="round"/>
                {{-- Dots --}}
                @foreach($ptsDibuat as $p)
                    <circle cx="{{ $p[0] }}" cy="{{ $p[1] }}" r="3.5" fill="var(--rs-surface-1)" stroke="var(--rs-red-500)" stroke-width="2"/>
                @endforeach
                @foreach($ptsSelesai as $p)
                    <circle cx="{{ $p[0] }}" cy="{{ $p[1] }}" r="3.5" fill="var(--rs-surface-1)" stroke="var(--rs-success)" stroke-width="2"/>
                @endforeach
                {{-- X labels --}}
                @foreach($hari as $idx => $h)
                    @php $lx = $padL + $idx * $xStep; @endphp
                    <text x="{{ $lx }}" y="{{ $svgH - 4 }}" text-anchor="middle" font-size="9" fill="var(--rs-text-4)" font-family="IBM Plex Mono,monospace">{{ $h }}</text>
                @endforeach
            </svg>
        </div>

        {{-- Distribusi Keparahan (donut chart) --}}
        <div class="rounded-xl p-5" style="background:var(--rs-surface-1);border:1px solid var(--rs-border-subtle);">
            <div style="font-family:'IBM Plex Mono',monospace;font-size:10px;color:var(--rs-text-4);letter-spacing:0.12em;text-transform:uppercase;margin-bottom:4px;">Distribusi Keparahan</div>
            @php
                $distKritis = $stats['kritis'] ?? 0;
                $distTinggi = max(0, ($stats['open'] ?? 0) - $distKritis);
                $distSedang = max(0, ($stats['investigating'] ?? 0));
                $distRendah = max(0, ($stats['resolved'] ?? 0));
                $distTotal  = max(1, $distKritis + $distTinggi + $distSedang + $distRendah);
                // Donut slices (circumference of r=40: 251.3)
                $circ = 251.3;
                $offsets = [];
                $pcts = [$distKritis/$distTotal, $distTinggi/$distTotal, $distSedang/$distTotal, $distRendah/$distTotal];
                $colors = ['var(--rs-red-500)','var(--rs-sev-high)','var(--rs-warning)','var(--rs-red-500)'];
                $labels = ['Kritis','Tinggi','Sedang','Rendah'];
                $counts = [$distKritis,$distTinggi,$distSedang,$distRendah];
                $dash = 0;
                foreach($pcts as $pct) { $offsets[] = $dash; $dash += $pct * $circ; }
            @endphp
            <div class="flex items-center gap-4 mt-3">
                {{-- Donut --}}
                <div class="relative shrink-0" style="width:88px;height:88px;">
                    <svg viewBox="0 0 100 100" width="88" height="88" style="transform:rotate(-90deg)">
                        @foreach($pcts as $i => $pct)
                        <circle cx="50" cy="50" r="40"
                            fill="none"
                            stroke="{{ $colors[$i] }}"
                            stroke-width="18"
                            stroke-dasharray="{{ $pct * $circ }} {{ $circ }}"
                            stroke-dashoffset="-{{ $offsets[$i] }}"
                            opacity="0.85"/>
                        @endforeach
                    </svg>
                    <div class="absolute inset-0 flex flex-col items-center justify-center">
                        <div class="text-lg font-black text-white">{{ $stats['total'] }}</div>
                        <div style="font-size:9px;color:var(--rs-text-3);letter-spacing:0.08em;font-family:'IBM Plex Mono',monospace;">TOTAL</div>
                    </div>
                </div>
                {{-- Legend --}}
                <div class="flex flex-col gap-2 flex-1">
                    @foreach($labels as $i => $lbl)
                    <div class="flex items-center justify-between text-xs">
                        <span class="flex items-center gap-1.5">
                            <span class="w-2.5 h-2.5 rounded-sm shrink-0" style="background:{{ $colors[$i] }};"></span>
                            <span style="color:var(--rs-text-3);">{{ $lbl }}</span>
                        </span>
                        <span class="font-bold font-mono" style="color:{{ $colors[$i] }};">{{ $counts[$i] }}</span>
                    </div>
                    @endforeach
                </div>
            </div>
        </div>
    </div>

    {{-- FILTER & SEARCH TOOLBAR --}}
    <div class="rounded-xl bg-[var(--rs-surface-1)] border border-[--rs-border-subtle] p-4 flex flex-col md:flex-row items-stretch md:items-center justify-between gap-3">
        <form method="GET" action="{{ route('insiden.index') }}" class="w-full flex-1 flex flex-col sm:flex-row sm:flex-wrap items-stretch sm:items-center gap-2.5 min-w-0">
            {{-- Search Bar --}}
            <div class="relative flex-1 min-w-0 sm:min-w-[200px]">
                <input type="text"
                       name="q"
                       value="{{ request('q') }}"
                       placeholder="Cari nomor insiden, judul, target, PIC..."
                       class="w-full bg-[var(--rs-canvas)] border border-[--rs-border-subtle] rounded-xl px-3.5 py-2 text-base sm:text-xs text-white placeholder-[var(--rs-text-4)] focus:outline-none focus:border-[var(--rs-red-500)] pl-9 min-h-[40px]">
                <svg class="w-4 h-4 absolute left-3 top-1/2 -translate-y-1/2 pointer-events-none" style="color:var(--rs-text-4)" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M21 21l-6-6m2-5a7 7 0 11-14 0 7 7 0 0114 0z"/></svg>
            </div>

            {{-- Status Filter --}}
            <select name="status"
                    onchange="this.form.submit()"
                    class="w-full sm:w-auto bg-[var(--rs-canvas)] border border-[--rs-border-subtle] rounded-xl px-3 py-2 text-base sm:text-xs text-white focus:outline-none focus:border-[var(--rs-red-500)] min-h-[40px]">
                <option value="all" {{ request('status') === 'all' || !request('status') ? 'selected' : '' }}>Semua Status</option>
                <option value="open" {{ request('status') === 'open' ? 'selected' : '' }}>Open</option>
                <option value="investigating" {{ request('status') === 'investigating' ? 'selected' : '' }}>Investigating</option>
                <option value="patching" {{ request('status') === 'patching' ? 'selected' : '' }}>Patching</option>
                <option value="resolved" {{ request('status') === 'resolved' ? 'selected' : '' }}>Resolved</option>
                <option value="closed" {{ request('status') === 'closed' ? 'selected' : '' }}>Closed</option>
            </select>

            {{-- Keparahan Filter --}}
            <select name="keparahan"
                    onchange="this.form.submit()"
                    class="w-full sm:w-auto bg-[var(--rs-canvas)] border border-[--rs-border-subtle] rounded-xl px-3 py-2 text-base sm:text-xs text-white focus:outline-none focus:border-[var(--rs-red-500)] min-h-[40px]">
                <option value="all" {{ request('keparahan') === 'all' || !request('keparahan') ? 'selected' : '' }}>Semua Keparahan</option>
                <option value="kritis" {{ request('keparahan') === 'kritis' ? 'selected' : '' }}>Kritis</option>
                <option value="tinggi" {{ request('keparahan') === 'tinggi' ? 'selected' : '' }}>Tinggi</option>
                <option value="sedang" {{ request('keparahan') === 'sedang' ? 'selected' : '' }}>Sedang</option>
                <option value="rendah" {{ request('keparahan') === 'rendah' ? 'selected' : '' }}>Rendah</option>
            </select>

            <div class="flex items-center gap-2">
                <button type="submit" class="flex-1 sm:flex-none px-4 py-2 rounded-xl bg-[var(--rs-red-tint)] border border-[--rs-red-tint] text-xs text-[var(--rs-red-500)] font-medium transition-colors min-h-[40px]">
                    Filter
                </button>
                @if(request()->anyFilled(['q', 'status', 'keparahan']))
                <a href="{{ route('insiden.index') }}" class="text-xs text-[--rs-text-3] hover:text-[--rs-text-2] transition-colors px-2">
                    Reset
                </a>
                @endif
            </div>
        </form>

        {{-- Create Action Button --}}
        <div class="shrink-0">
            <a href="{{ route('insiden.create') }}"
               class="btn-primary w-full md:w-auto justify-center min-h-[42px]">
                <svg class="w-4 h-4 shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 4v16m8-8H4"/></svg>
                <span>Buat Insiden Baru</span>
            </a>
        </div>
    </div>

    {{-- INCIDENT LIST TABLE --}}
    <div class="rounded-xl bg-[var(--rs-surface-1)] border border-[--rs-border-subtle] overflow-hidden">
        <div class="overflow-x-auto">
            <table class="w-full text-left border-collapse">
                <thead>
                    <tr class="border-b border-[--rs-border-subtle] bg-[var(--rs-canvas)] text-[11px] uppercase tracking-wider font-semibold" style="color:var(--rs-text-3)">
                        <th class="py-3 px-4">No. Insiden</th>
                        <th class="py-3 px-4">Judul Insiden &amp; Target</th>
                        <th class="py-3 px-4">Keparahan</th>
                        <th class="py-3 px-4">Status</th>
                        <th class="py-3 px-4">PIC / Assignee</th>
                        <th class="py-3 px-4">Dibuat</th>
                        <th class="py-3 px-4 text-right">Aksi</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-[var(--rs-border-subtle)]/50 text-xs">
                    @forelse($insidens as $inc)
                    @php
                        // Helper styling keparahan
                        $sevBadge = match($inc->tingkat_keparahan) {
                            'kritis' => ['bg' => 'bg-red-500/15',    'border' => 'border-red-500/30',    'text' => 'text-red-400',    'label' => 'KRITIS'],
                            'tinggi' => ['bg' => 'bg-orange-500/15', 'border' => 'border-orange-500/30', 'text' => 'text-orange-400', 'label' => 'TINGGI'],
                            'sedang' => ['bg' => 'bg-yellow-500/15', 'border' => 'border-yellow-500/30', 'text' => 'text-yellow-400', 'label' => 'SEDANG'],
                            default  => ['bg' => 'bg-[--rs-surface-2]/40',  'border' => 'border-[--rs-border]',  'text' => 'text-[--rs-text-3]',  'label' => 'RENDAH'],
                        };

                        // Helper styling status
                        $statusBadge = match($inc->status) {
                            'open'          => ['bg' => 'bg-amber-500/15',   'border' => 'border-amber-500/30',   'text' => 'text-amber-400',   'label' => 'Open',          'dot' => 'bg-amber-400 animate-pulse'],
                            'investigating' => ['bg' => 'bg-purple-500/15',  'border' => 'border-purple-500/30',  'text' => 'text-purple-400',  'label' => 'Investigating', 'dot' => 'bg-purple-400'],
                            'patching'      => ['bg' => 'bg-violet-500/15',  'border' => 'border-violet-500/30',  'text' => 'text-violet-400',  'label' => 'Patching',      'dot' => 'bg-violet-400'],
                            'resolved'      => ['bg' => 'bg-emerald-500/15', 'border' => 'border-emerald-500/30', 'text' => 'text-emerald-400', 'label' => 'Resolved',      'dot' => 'bg-emerald-400'],
                            'closed'        => ['bg' => 'bg-zinc-700/40',    'border' => 'border-zinc-600/40',    'text' => 'text-zinc-400',    'label' => 'Closed',        'dot' => 'bg-zinc-500'],
                            default         => ['bg' => 'bg-zinc-700/40',    'border' => 'border-zinc-600/40',    'text' => 'text-zinc-400',    'label' => $inc->status,    'dot' => 'bg-zinc-500'],
                        };
                    @endphp
                    <tr class="hover:bg-[--rs-red-tint]/50 transition-colors">
                        {{-- No. Insiden --}}
                        <td class="py-3 px-4 font-mono font-semibold text-[var(--rs-red-500)] whitespace-nowrap">
                            <a href="{{ route('insiden.show', $inc->id) }}" class="hover:underline flex items-center gap-1.5">
                                <span>{{ $inc->nomor_insiden }}</span>
                                <svg class="w-3 h-3" style="color:var(--rs-text-4)" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M10 6H6a2 2 0 00-2 2v10a2 2 0 002 2h10a2 2 0 002-2v-4M14 4h6m0 0v6m0-6L10 14"/></svg>
                            </a>
                        </td>

                        {{-- Judul & Target --}}
                        <td class="py-3 px-4">
                            <div class="max-w-md">
                                <a href="{{ route('insiden.show', $inc->id) }}" class="font-medium text-white hover:text-[var(--rs-red-500)] transition-colors truncate block">
                                    {{ $inc->judul }}
                                </a>
                                <div class="text-[11px]flex items-center gap-2 mt-0.5 flex-wrap" style="color:var(--rs-text-3)">
                                    @if($inc->target)
                                    <span class="font-monotruncate max-w-xs" style="color:var(--rs-text-3)">{{ $inc->target }}</span>
                                    @endif
                                    @if($inc->temuan_id)
                                    <span class="px-1.5 py-0.5 rounded text-[10px] bg-red-500/10 text-red-400 border border-red-500/20">Temuan Scan</span>
                                    @elseif($inc->scan_id)
                                    <span class="px-1.5 py-0.5 rounded text-[10px] bg-purple-500/10 text-purple-400 border border-purple-500/20">Subdomain/Scan</span>
                                    @endif
                                </div>
                            </div>
                        </td>

                        {{-- Keparahan --}}
                        <td class="py-3 px-4 whitespace-nowrap">
                            <span class="px-2.5 py-1 rounded-full text-[10px] font-bold border {{ $sevBadge['bg'] }} {{ $sevBadge['border'] }} {{ $sevBadge['text'] }}">
                                {{ $sevBadge['label'] }}
                            </span>
                        </td>

                        {{-- Status --}}
                        <td class="py-3 px-4 whitespace-nowrap">
                            <span class="px-2.5 py-1 rounded-full text-[10px] font-semibold border flex items-center gap-1.5 w-max {{ $statusBadge['bg'] }} {{ $statusBadge['border'] }} {{ $statusBadge['text'] }}">
                                <span class="w-1.5 h-1.5 rounded-full {{ $statusBadge['dot'] }}"></span>
                                <span>{{ $statusBadge['label'] }}</span>
                            </span>
                        </td>

                        {{-- PIC / Assignee --}}
                        <td class="py-3 px-4 whitespace-nowrap" style="color:var(--rs-text-2);">
                            {{ $inc->assigned_to ?? 'Belum Ditugaskan' }}
                        </td>

                        {{-- Dibuat --}}
                        <td class="py-3 px-4 whitespace-nowraptext-[11px]" style="color:var(--rs-text-3)">
                            {{ $inc->created_at->format('d M Y, H:i') }}
                        </td>

                        {{-- Actions --}}
                        <td class="py-3 px-4 text-right whitespace-nowrap">
                            <div class="flex items-center justify-end gap-2">
                                <a href="{{ route('insiden.show', $inc->id) }}"
                                   class="px-2.5 py-1 rounded-lg bg-[var(--rs-red-tint)] hover:bg-[var(--rs-red-tint)] text-[11px] text-[var(--rs-red-500)] hover:text-red-300 transition-colors">
                                    Detail
                                </a>
                                <form method="POST" action="{{ route('insiden.destroy', $inc->id) }}"
                                      data-confirm="Tiket insiden ini akan dihapus secara permanen."
                                      data-confirm-title="Hapus Insiden"
                                      data-confirm-text="Ya, hapus insiden">
                                    @csrf
                                    @method('DELETE')
                                    <button type="submit" class="p-1 rounded-lg hover:bg-red-500/10hover:text-red-400 transition-colors" style="color:var(--rs-text-3)" title="Hapus Insiden">
                                        <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 7l-.867 12.142A2 2 0 0116.138 21H7.862a2 2 0 01-1.995-1.858L5 7m5 4v6m4-6v6m1-10V4a1 1 0 00-1-1h-4a1 1 0 00-1 1v3M4 7h16"/></svg>
                                    </button>
                                </form>
                            </div>
                        </td>
                    </tr>
                    @empty
                    <tr>
                        <td colspan="7" class="py-12 text-center" style="color:var(--rs-text-3)">
                            <div class="max-w-sm mx-auto space-y-3">
                                <div class="w-12 h-12 rounded-xl bg-[var(--rs-red-tint)] border border-[--rs-red-tint] flex items-center justify-center mx-auto" style="color:var(--rs-text-3)">
                                    <svg class="w-6 h-6" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.5" d="M9 12h6m-6 4h6m2 5H7a2 2 0 01-2-2V5a2 2 0 012-2h5.586a1 1 0 01.707.293l5.414 5.414a1 1 0 01.293.707V19a2 2 0 01-2 2z"/></svg>
                                </div>
                                <p class="text-sm font-medium" style="color:var(--rs-text-2);">Belum ada insiden keamanan yang terdaftar</p>
                                <p class="text-xs" style="color:var(--rs-text-3)">Insiden dapat dibuat secara otomatis dari temuan scan kerentanan atau dibuat secara manual.</p>
                                <div class="pt-2">
                                    <a href="{{ route('insiden.create') }}" class="px-3.5 py-1.5 rounded-lg bg-[var(--rs-red-tint)] hover:bg-[var(--rs-red-tint)] border border-[--rs-red-tint] text-xs text-[var(--rs-red-500)] font-medium transition-colors inline-block">
                                        Buat Insiden Baru
                                    </a>
                                </div>
                            </div>
                        </td>
                    </tr>
                    @endforelse
                </tbody>
            </table>
        </div>

        {{-- Pagination --}}
        @if($insidens->hasPages())
        <div class="p-4 border-t border-[--rs-border-subtle]">
            {{ $insidens->links() }}
        </div>
        @endif
    </div>

    {{-- ── PANDUAN REMEDIASI (MATCHING POPUP MODAL PETUNJUK STYLE) ── --}}
    <div class="rounded-xl p-4 flex items-start justify-between gap-4 flex-wrap"
         style="background:var(--rs-red-tint); border:1px solid var(--rs-red-tint);">
        <div class="flex items-start gap-3.5 max-w-3xl">
            <div class="w-6 h-6 rounded-full flex items-center justify-center shrink-0 mt-0.5"
                 style="border:1.5px solid var(--rs-red-500); color:var(--rs-red-500); font-size:11px; font-weight:800;">!</div>
            <div>
                <p style="color:var(--rs-red-500); font-size:0.62rem; letter-spacing:0.14em; text-transform:uppercase; font-weight:700; font-family:'IBM Plex Mono',monospace; margin-bottom:0.25rem;">
                    PANDUAN REMEDIASI &amp; SIKLUS HIDUP INSIDEN
                </p>
                <p style="color:var(--rs-text-3); font-size:0.78rem; line-height:1.65;">
                    Tangani insiden dari tingkat keparahan <strong class="text-red-400">Kritis</strong> terlebih dahulu untuk memperkecil celah eksploitasi. Siklus status:
                    <span class="text-amber-400 font-mono">Open</span> &rarr;
                    <span class="text-purple-400 font-mono">Investigating</span> &rarr;
                    <span class="text-violet-400 font-mono">Patching</span> &rarr;
                    <span class="text-emerald-400 font-mono">Resolved</span>. Setelah perbaikan selesai, lakukan scan ulang target untuk verifikasi otomatis.
                </p>
            </div>
        </div>
        <button onclick="window.dispatchEvent(new CustomEvent('open-help', { detail: { feature: 'insiden' } }))"
                class="px-4 py-2 rounded-lg text-xs font-semibold text-white transition-all hover:opacity-90 shrink-0"
                style="background:linear-gradient(135deg,var(--rs-red-500),var(--rs-red-500)); box-shadow:0 2px 10px rgba(239,68,68,0.3);">
            Buka Panduan
        </button>
    </div>

    {{-- FLOATING ACTION BUTTON (FAB) --}}
    <div class="fixed bottom-6 right-6 z-40">
        <a href="{{ route('insiden.create') }}"
           class="w-12 h-12 rounded-2xl flex items-center justify-center text-white transition-all transform hover:scale-110 active:scale-95 shadow-xl group"
           style="background:linear-gradient(135deg, var(--rs-red-500) 0%, var(--rs-red-500) 100%); box-shadow:0 0 20px rgba(239,68,68,0.5);"
           title="Buat Insiden Baru (Pintasan)">
            <svg class="w-5 h-5 text-white group-hover:rotate-12 transition-transform" fill="currentColor" viewBox="0 0 20 20">
                <path fill-rule="evenodd" d="M11.3 1.046A1 1 0 0112 2v5h4a1 1 0 01.82 1.573l-7 10A1 1 0 018 18v-5H4a1 1 0 01-.82-1.573l7-10a1 1 0 011.12-.38z" clip-rule="evenodd"/>
            </svg>
        </a>
    </div>

</div>
@endsection
