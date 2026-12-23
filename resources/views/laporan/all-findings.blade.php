@extends('layouts.app')

@section('title', 'Hub Seluruh Temuan Keamanan — RedSim')
@section('breadcrumb', 'Hub Temuan')
@section('header', 'Hub Seluruh Temuan Keamanan')
@section('subheader', 'Agregasi terpusat seluruh kerentanan dari pemindaian URL, repositori kode, dan log sistem Anda')
@section('page_feature', 'hub-temuan')

@section('content')
@php
    $critTone = \App\Support\RsUi::getCountTone($stats['kritis_tinggi'] ?? 0, 'danger');
    $baruTone = \App\Support\RsUi::getCountTone($stats['baru'] ?? 0, 'warning');

    $qVal        = trim((string) request('q', ''));
    $kepVal      = request('keparahan', 'all') ?: 'all';
    $statusVal   = request('status', 'all') ?: 'all';
    $tipeVal     = request('tipe_scan', 'all') ?: 'all';

    $activeFilterCount = 0;
    if ($kepVal !== 'all')    $activeFilterCount++;
    if ($statusVal !== 'all') $activeFilterCount++;
    if ($tipeVal !== 'all')   $activeFilterCount++;

    $hasAnyFilter = $qVal !== '' || $activeFilterCount > 0;

    $kepLabels = [
        'kritis' => 'Kritis',
        'tinggi' => 'Tinggi',
        'sedang' => 'Sedang',
        'rendah' => 'Rendah',
        'info'   => 'Info',
    ];
    $statusLabels = [
        'baru'             => 'Baru',
        'dalam_penanganan' => 'Dalam Penanganan',
        'selesai'          => 'Selesai',
    ];
    $tipeLabels = [
        'url'  => 'URL Scanner',
        'kode' => 'Analisis Kode',
        'log'  => 'Log Analyzer',
    ];
@endphp

<style>
.rs-temuan-page {
    width: 100%;
    max-width: 1280px;
    margin: 0 auto;
    min-width: 0;
}
.rs-temuan-heading h1 {
    font-size: clamp(20px, 1.15rem + 0.9vw, 26px);
    font-weight: 700;
    line-height: 1.25;
    letter-spacing: -0.02em;
    color: var(--rs-text);
    margin: 0;
}
.rs-temuan-heading p {
    font-size: 13.5px;
    line-height: 1.5;
    color: var(--rs-text-3);
    margin: 4px 0 0;
}

/* Stat cards: zero collision on narrow Android screens */
.rs-temuan-stats {
    display: grid;
    grid-template-columns: repeat(2, minmax(0, 1fr));
    gap: 10px;
}
@media (min-width: 768px) {
    .rs-temuan-stats {
        grid-template-columns: repeat(3, minmax(0, 1fr));
        gap: 12px;
    }
}
@media (min-width: 1024px) {
    .rs-temuan-stats {
        grid-template-columns: repeat(5, minmax(0, 1fr));
        gap: 14px;
    }
}
.rs-temuan-stat-card {
    min-width: 0;
    padding: 14px;
    display: flex;
    flex-direction: column;
    justify-content: space-between;
    gap: 8px;
}
.rs-temuan-stat-card.is-full-mobile {
    grid-column: span 2 / span 2;
}
@media (min-width: 768px) {
    .rs-temuan-stat-card.is-full-mobile {
        grid-column: auto;
    }
}
.rs-temuan-stat-val {
    font-family: var(--rs-font-mono);
    font-size: clamp(20px, 1.1rem + 0.6vw, 24px);
    font-weight: 700;
    line-height: 1.15;
    font-variant-numeric: tabular-nums;
}

/* Mobile inputs >= 16px to prevent iOS/Android auto-zoom; touch targets >= 44px */
.rs-temuan-input {
    width: 100%;
    min-width: 0;
    min-height: 44px;
    font-size: 16px;
    line-height: 1.4;
}
@media (min-width: 768px) {
    .rs-temuan-input {
        min-height: 38px;
        height: 38px;
        font-size: 13px;
    }
}
.rs-temuan-btn {
    display: inline-flex;
    align-items: center;
    justify-content: center;
    gap: 6px;
    min-height: 44px;
    padding: 0 14px;
    border-radius: var(--rs-r-sm);
    font-size: 13px;
    font-weight: 500;
    line-height: 1.2;
    cursor: pointer;
    text-decoration: none;
    white-space: nowrap;
    transition: background var(--rs-dur-fast), border-color var(--rs-dur-fast), color var(--rs-dur-fast);
    -webkit-tap-highlight-color: transparent;
    touch-action: manipulation;
}
@media (min-width: 768px) and (pointer: fine) {
    .rs-temuan-btn {
        min-height: 34px;
        padding: 0 12px;
        font-size: 12px;
    }
}
.rs-temuan-btn-neutral {
    background: var(--rs-surface-2);
    border: 1px solid var(--rs-border);
    color: var(--rs-text-2);
}
.rs-temuan-btn-neutral:hover {
    background: var(--rs-surface-3);
    border-color: var(--rs-border-strong);
    color: var(--rs-text);
}
.rs-temuan-btn-success {
    background: var(--rs-success-bg);
    border: 1px solid var(--rs-success-border);
    color: var(--rs-success);
}
.rs-temuan-btn-warning {
    background: var(--rs-warning-bg);
    border: 1px solid var(--rs-warning-border);
    color: var(--rs-warning);
}

/* Finding cards */
.rs-finding-card {
    min-width: 0;
    padding: 16px;
    display: flex;
    flex-direction: column;
    gap: 12px;
}
@media (min-width: 640px) {
    .rs-finding-card {
        padding: 18px 20px;
        gap: 14px;
    }
}
.rs-finding-title {
    font-size: 15px;
    font-weight: 600;
    line-height: 1.4;
    color: var(--rs-text);
    overflow-wrap: anywhere;
    word-break: break-word;
    margin: 0;
}
.rs-finding-meta {
    display: flex;
    flex-wrap: wrap;
    align-items: center;
    gap: 8px 14px;
    font-size: 12.5px;
    color: var(--rs-text-3);
    min-width: 0;
}
.rs-finding-meta-item {
    display: inline-flex;
    align-items: center;
    gap: 6px;
    min-width: 0;
    max-width: 100%;
    overflow-wrap: anywhere;
    word-break: break-word;
}
.rs-finding-actions {
    display: grid;
    grid-template-columns: repeat(2, minmax(0, 1fr));
    gap: 8px;
    padding-top: 12px;
    border-top: 1px solid var(--rs-border-subtle);
}
.rs-finding-actions form {
    display: flex;
    min-width: 0;
}
.rs-finding-actions form > button,
.rs-finding-actions > a,
.rs-finding-actions > button {
    width: 100%;
    min-width: 0;
}
.rs-finding-actions .rs-action-expand {
    grid-column: span 2 / span 2;
}
@media (min-width: 640px) {
    .rs-finding-actions {
        display: flex;
        flex-wrap: wrap;
        align-items: center;
        justify-content: flex-end;
        gap: 8px;
    }
    .rs-finding-actions form > button,
    .rs-finding-actions > a,
    .rs-finding-actions > button {
        width: auto;
    }
    .rs-finding-actions .rs-action-expand {
        grid-column: auto;
        margin-left: auto;
    }
}

/* Mobile Filter Bottom Sheet */
.rs-sheet-backdrop {
    position: fixed;
    inset: 0;
    background: rgba(0, 0, 0, 0.56);
    z-index: 75;
}
.rs-sheet-panel {
    position: fixed;
    left: 0;
    right: 0;
    bottom: 0;
    max-height: 90dvh;
    overflow-y: auto;
    background: var(--rs-surface-1);
    border-top: 1px solid var(--rs-border-strong);
    border-radius: 16px 16px 0 0;
    padding: 12px 16px calc(18px + env(safe-area-inset-bottom, 0px));
    z-index: 80;
    box-shadow: var(--rs-shadow-overlay);
}

/* Pagination safe wrap on 320px */
.rs-temuan-pagination nav {
    max-width: 100%;
    overflow-x: auto;
}
</style>

<div class="rs-temuan-page space-y-5 pb-10"
     x-data="{ filterSheetOpen: false }"
     @keydown.escape.window="filterSheetOpen = false">

    {{-- Page Heading --}}
    <div class="rs-temuan-heading">
        <h1>Hub Temuan Keamanan</h1>
        <p>Seluruh kerentanan dari pemindaian URL, analisis kode, dan log sistem untuk segera ditindaklanjuti.</p>
    </div>

    {{-- Alert Flash Message --}}
    @if(session('pesan'))
    @php
        $isPesanSuccess = (session('pesan')['tipe'] ?? '') === 'sukses';
    @endphp
    <div class="p-3.5 rounded-xl border flex items-start gap-3 text-sm"
         role="status"
         style="background: {{ $isPesanSuccess ? 'var(--rs-success-bg)' : 'var(--rs-warning-bg)' }};
                border-color: {{ $isPesanSuccess ? 'var(--rs-success-border)' : 'var(--rs-warning-border)' }};
                color: {{ $isPesanSuccess ? 'var(--rs-success)' : 'var(--rs-warning)' }};">
        <span class="shrink-0 mt-0.5">{!! \App\Support\RsUi::renderIcon($isPesanSuccess ? 'check-circle' : 'circle-alert', 16) !!}</span>
        <span class="min-w-0 break-words">{{ session('pesan')['isi'] ?? '' }}</span>
    </div>
    @endif

    {{-- STATS CARDS ROW (2 kolom ponsel, 3 tablet, 5 desktop; warna mengikuti nilai via RsUi) --}}
    <div class="rs-temuan-stats">
        {{-- Total Temuan --}}
        <div class="rs-panel rs-temuan-stat-card">
            <span class="text-xs font-medium" style="color:var(--rs-text-3)">Total Temuan</span>
            <div class="flex flex-col gap-0.5 min-w-0">
                <span class="rs-temuan-stat-val" style="color:var(--rs-text)">{{ number_format($stats['total'], 0, ',', '.') }}</span>
                <span class="text-xs" style="color:var(--rs-text-3)">Semua aset</span>
            </div>
        </div>

        {{-- Kritis & Tinggi --}}
        <div class="rs-panel rs-temuan-stat-card"
             style="background:{{ $critTone['bg'] }};border-color:{{ $critTone['border'] }};">
            <div class="flex items-center justify-between gap-2">
                <span class="text-xs font-medium" style="color:{{ $critTone['has_issue'] ? $critTone['color'] : 'var(--rs-text-3)' }}">Kritis &amp; Tinggi</span>
                <span class="shrink-0" style="color:{{ $critTone['subColor'] }}">{!! \App\Support\RsUi::renderIcon($critTone['icon'], 13) !!}</span>
            </div>
            <div class="flex flex-col gap-0.5 min-w-0">
                <span class="rs-temuan-stat-val" style="color:{{ $critTone['color'] }}">{{ number_format($stats['kritis_tinggi'], 0, ',', '.') }}</span>
                <span class="text-xs" style="color:{{ $critTone['has_issue'] ? $critTone['subColor'] : 'var(--rs-success)' }}">
                    @if($stats['kritis_tinggi'] > 0)
                        {{ $stats['kritis'] }} kritis, {{ $stats['tinggi'] }} tinggi
                    @else
                        Aman, 0 kritis
                    @endif
                </span>
            </div>
        </div>

        {{-- Belum Ditangani --}}
        <div class="rs-panel rs-temuan-stat-card"
             style="background:{{ $baruTone['bg'] }};border-color:{{ $baruTone['border'] }};">
            <div class="flex items-center justify-between gap-2">
                <span class="text-xs font-medium" style="color:{{ $baruTone['has_issue'] ? $baruTone['color'] : 'var(--rs-text-3)' }}">Belum Ditangani</span>
                <span class="shrink-0" style="color:{{ $baruTone['subColor'] }}">{!! \App\Support\RsUi::renderIcon($baruTone['icon'], 13) !!}</span>
            </div>
            <div class="flex flex-col gap-0.5 min-w-0">
                <span class="rs-temuan-stat-val" style="color:{{ $baruTone['color'] }}">{{ number_format($stats['baru'], 0, ',', '.') }}</span>
                <span class="text-xs" style="color:{{ $baruTone['subColor'] }}">
                    {{ $stats['baru'] > 0 ? 'Perlu perhatian' : 'Semua tertangani' }}
                </span>
            </div>
        </div>

        {{-- Dalam Proses --}}
        <div class="rs-panel rs-temuan-stat-card">
            <div class="flex items-center justify-between gap-2">
                <span class="text-xs font-medium" style="color:var(--rs-text-3)">Dalam Proses</span>
                <span class="w-2 h-2 rounded-full shrink-0" style="background:{{ $stats['dalam_penanganan'] > 0 ? 'var(--rs-info)' : 'var(--rs-border-strong)' }}" aria-hidden="true"></span>
            </div>
            <div class="flex flex-col gap-0.5 min-w-0">
                <span class="rs-temuan-stat-val" style="color:var(--rs-text)">{{ number_format($stats['dalam_penanganan'], 0, ',', '.') }}</span>
                <span class="text-xs" style="color:var(--rs-text-3)">Investigasi &amp; perbaikan</span>
            </div>
        </div>

        {{-- Tingkat Resolusi --}}
        <div class="rs-panel rs-temuan-stat-card is-full-mobile">
            <div class="flex items-center justify-between gap-2">
                <span class="text-xs font-medium" style="color:var(--rs-text-3)">Tingkat Resolusi</span>
                <span class="shrink-0" style="color:var(--rs-success)">{!! \App\Support\RsUi::renderIcon('check-circle', 13) !!}</span>
            </div>
            <div class="flex flex-col gap-0.5 min-w-0">
                <span class="rs-temuan-stat-val" style="color:var(--rs-success)">{{ $stats['resolution_rate'] }}%</span>
                <span class="text-xs" style="color:var(--rs-success)">{{ number_format($stats['selesai'], 0, ',', '.') }} selesai</span>
            </div>
        </div>
    </div>

    {{-- FILTER & SEARCH TOOLBAR (Mobile: search + tombol Filter sheet; Desktop: inline toolbar) --}}
    <div class="rs-panel p-3.5 sm:p-4">
        {{-- Mobile Compact Search + Filter Trigger (< 768px) --}}
        <form method="GET" action="{{ route('temuan.index') }}" class="flex md:hidden items-center gap-2">
            @if($kepVal !== 'all')<input type="hidden" name="keparahan" value="{{ $kepVal }}">@endif
            @if($statusVal !== 'all')<input type="hidden" name="status" value="{{ $statusVal }}">@endif
            @if($tipeVal !== 'all')<input type="hidden" name="tipe_scan" value="{{ $tipeVal }}">@endif

            <div class="relative flex-1 min-w-0">
                <input type="search"
                       name="q"
                       value="{{ $qVal }}"
                       placeholder="Cari temuan, CVE, CWE..."
                       aria-label="Cari temuan keamanan"
                       class="rs-input rs-temuan-input pl-9 pr-3">
                <svg class="w-4 h-4 absolute left-3 top-1/2 -translate-y-1/2 pointer-events-none" style="color:var(--rs-text-4)" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M21 21l-6-6m2-5a7 7 0 11-14 0 7 7 0 0114 0z"/>
                </svg>
            </div>

            <button type="button"
                    @click="filterSheetOpen = true"
                    class="rs-temuan-btn rs-temuan-btn-neutral shrink-0"
                    :aria-expanded="filterSheetOpen ? 'true' : 'false'"
                    aria-controls="temuan-filter-sheet">
                <svg class="w-4 h-4 shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.75" d="M3 4a1 1 0 011-1h16a1 1 0 011 1v2.586a1 1 0 01-.293.707l-6.414 6.414a1 1 0 00-.293.707V17l-4 4v-6.586a1 1 0 00-.293-.707L3.293 7.293A1 1 0 013 6.586V4z"/>
                </svg>
                <span>Filter</span>
                @if($activeFilterCount > 0)
                <span class="inline-flex items-center justify-center min-w-[20px] h-5 px-1.5 rounded-full text-[11px] font-semibold rs-tabular"
                      style="background:var(--rs-surface-3);color:var(--rs-text);border:1px solid var(--rs-border-strong);">
                    {{ $activeFilterCount }}
                </span>
                @endif
            </button>
        </form>

        {{-- Active Filter Summary Pills on Mobile --}}
        @if($hasAnyFilter)
        <div class="flex md:hidden flex-wrap items-center gap-1.5 mt-3 pt-2.5" style="border-top:1px solid var(--rs-border-subtle);">
            @if($kepVal !== 'all')
            <span class="inline-flex items-center px-2 py-1 rounded-md text-xs" style="background:var(--rs-surface-2);border:1px solid var(--rs-border);color:var(--rs-text-2);">
                Keparahan: {{ $kepLabels[$kepVal] ?? ucfirst($kepVal) }}
            </span>
            @endif
            @if($statusVal !== 'all')
            <span class="inline-flex items-center px-2 py-1 rounded-md text-xs" style="background:var(--rs-surface-2);border:1px solid var(--rs-border);color:var(--rs-text-2);">
                Status: {{ $statusLabels[$statusVal] ?? ucfirst($statusVal) }}
            </span>
            @endif
            @if($tipeVal !== 'all')
            <span class="inline-flex items-center px-2 py-1 rounded-md text-xs" style="background:var(--rs-surface-2);border:1px solid var(--rs-border);color:var(--rs-text-2);">
                Sumber: {{ $tipeLabels[$tipeVal] ?? strtoupper($tipeVal) }}
            </span>
            @endif
            <a href="{{ route('temuan.index') }}"
               class="inline-flex items-center px-2 py-1 text-xs font-medium no-underline ml-auto"
               style="color:var(--rs-text-2);text-decoration:underline;">
                Reset filter
            </a>
        </div>
        @endif

        {{-- Desktop & Tablet Inline Filter Form (>= 768px) --}}
        <form method="GET" action="{{ route('temuan.index') }}" class="hidden md:flex flex-wrap items-center gap-2.5">
            <div class="relative flex-1 min-w-[220px]">
                <input type="search"
                       name="q"
                       value="{{ $qVal }}"
                       placeholder="Cari judul, CVE-ID, CWE, atau lokasi endpoint..."
                       aria-label="Cari temuan keamanan"
                       class="rs-input rs-temuan-input pl-9 pr-3">
                <svg class="w-4 h-4 absolute left-3 top-1/2 -translate-y-1/2 pointer-events-none" style="color:var(--rs-text-4)" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M21 21l-6-6m2-5a7 7 0 11-14 0 7 7 0 0114 0z"/>
                </svg>
            </div>

            <select name="keparahan"
                    onchange="this.form.submit()"
                    aria-label="Filter keparahan"
                    class="rs-input rs-temuan-input"
                    style="width:auto;padding:0 12px;">
                <option value="all" {{ $kepVal === 'all' ? 'selected' : '' }}>Semua keparahan</option>
                <option value="kritis" {{ $kepVal === 'kritis' ? 'selected' : '' }}>Kritis</option>
                <option value="tinggi" {{ $kepVal === 'tinggi' ? 'selected' : '' }}>Tinggi</option>
                <option value="sedang" {{ $kepVal === 'sedang' ? 'selected' : '' }}>Sedang</option>
                <option value="rendah" {{ $kepVal === 'rendah' ? 'selected' : '' }}>Rendah</option>
                <option value="info" {{ $kepVal === 'info' ? 'selected' : '' }}>Info</option>
            </select>

            <select name="status"
                    onchange="this.form.submit()"
                    aria-label="Filter status"
                    class="rs-input rs-temuan-input"
                    style="width:auto;padding:0 12px;">
                <option value="all" {{ $statusVal === 'all' ? 'selected' : '' }}>Semua status</option>
                <option value="baru" {{ $statusVal === 'baru' ? 'selected' : '' }}>Baru</option>
                <option value="dalam_penanganan" {{ $statusVal === 'dalam_penanganan' ? 'selected' : '' }}>Dalam penanganan</option>
                <option value="selesai" {{ $statusVal === 'selesai' ? 'selected' : '' }}>Selesai</option>
            </select>

            <select name="tipe_scan"
                    onchange="this.form.submit()"
                    aria-label="Filter sumber pemindaian"
                    class="rs-input rs-temuan-input"
                    style="width:auto;padding:0 12px;">
                <option value="all" {{ $tipeVal === 'all' ? 'selected' : '' }}>Semua sumber</option>
                <option value="url" {{ $tipeVal === 'url' ? 'selected' : '' }}>URL Scanner</option>
                <option value="kode" {{ $tipeVal === 'kode' ? 'selected' : '' }}>Analisis Kode (SAST)</option>
                <option value="log" {{ $tipeVal === 'log' ? 'selected' : '' }}>Log Analyzer</option>
            </select>

            <button type="submit" class="btn-secondary" style="height:38px;padding:0 14px;font-size:13px;">
                Terapkan
            </button>

            @if($hasAnyFilter)
            <a href="{{ route('temuan.index') }}" class="text-xs font-medium px-2" style="color:var(--rs-text-3);">
                Reset
            </a>
            @endif
        </form>
    </div>

    {{-- MOBILE FILTER BOTTOM SHEET (< 768px) --}}
    <div x-show="filterSheetOpen"
         x-transition.opacity
         @click="filterSheetOpen = false"
         class="rs-sheet-backdrop md:hidden"
         aria-hidden="true"
         x-cloak></div>

    <div id="temuan-filter-sheet"
         x-show="filterSheetOpen"
         x-transition:enter="transition ease-out duration-200"
         x-transition:enter-start="translate-y-full"
         x-transition:enter-end="translate-y-0"
         x-transition:leave="transition ease-in duration-150"
         x-transition:leave-start="translate-y-0"
         x-transition:leave-end="translate-y-full"
         role="dialog"
         aria-modal="true"
         aria-labelledby="temuan-filter-sheet-title"
         class="rs-sheet-panel md:hidden"
         x-cloak>
        <div class="w-10 h-1 rounded-full mx-auto mb-3" style="background:var(--rs-border-strong);" aria-hidden="true"></div>
        <div class="flex items-center justify-between gap-3 mb-4">
            <h2 id="temuan-filter-sheet-title" class="text-base font-semibold" style="color:var(--rs-text);">Filter temuan</h2>
            <button type="button"
                    @click="filterSheetOpen = false"
                    class="rs-icon-tap"
                    aria-label="Tutup filter">
                <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.75" d="M6 18L18 6M6 6l12 12"/>
                </svg>
            </button>
        </div>

        <form method="GET" action="{{ route('temuan.index') }}" class="space-y-4">
            <div>
                <label for="mobile-filter-q" class="block text-xs font-medium mb-1.5" style="color:var(--rs-text-2);">Kata kunci</label>
                <input id="mobile-filter-q"
                       type="search"
                       name="q"
                       value="{{ $qVal }}"
                       placeholder="Judul, CVE-ID, CWE, lokasi..."
                       class="rs-input rs-temuan-input px-3">
            </div>

            <div>
                <label for="mobile-filter-keparahan" class="block text-xs font-medium mb-1.5" style="color:var(--rs-text-2);">Tingkat keparahan</label>
                <select id="mobile-filter-keparahan" name="keparahan" class="rs-input rs-temuan-input px-3">
                    <option value="all" {{ $kepVal === 'all' ? 'selected' : '' }}>Semua keparahan</option>
                    <option value="kritis" {{ $kepVal === 'kritis' ? 'selected' : '' }}>Kritis</option>
                    <option value="tinggi" {{ $kepVal === 'tinggi' ? 'selected' : '' }}>Tinggi</option>
                    <option value="sedang" {{ $kepVal === 'sedang' ? 'selected' : '' }}>Sedang</option>
                    <option value="rendah" {{ $kepVal === 'rendah' ? 'selected' : '' }}>Rendah</option>
                    <option value="info" {{ $kepVal === 'info' ? 'selected' : '' }}>Info</option>
                </select>
            </div>

            <div>
                <label for="mobile-filter-status" class="block text-xs font-medium mb-1.5" style="color:var(--rs-text-2);">Status penanganan</label>
                <select id="mobile-filter-status" name="status" class="rs-input rs-temuan-input px-3">
                    <option value="all" {{ $statusVal === 'all' ? 'selected' : '' }}>Semua status</option>
                    <option value="baru" {{ $statusVal === 'baru' ? 'selected' : '' }}>Baru</option>
                    <option value="dalam_penanganan" {{ $statusVal === 'dalam_penanganan' ? 'selected' : '' }}>Dalam penanganan</option>
                    <option value="selesai" {{ $statusVal === 'selesai' ? 'selected' : '' }}>Selesai</option>
                </select>
            </div>

            <div>
                <label for="mobile-filter-tipe" class="block text-xs font-medium mb-1.5" style="color:var(--rs-text-2);">Sumber pemindaian</label>
                <select id="mobile-filter-tipe" name="tipe_scan" class="rs-input rs-temuan-input px-3">
                    <option value="all" {{ $tipeVal === 'all' ? 'selected' : '' }}>Semua sumber</option>
                    <option value="url" {{ $tipeVal === 'url' ? 'selected' : '' }}>URL Scanner</option>
                    <option value="kode" {{ $tipeVal === 'kode' ? 'selected' : '' }}>Analisis Kode (SAST)</option>
                    <option value="log" {{ $tipeVal === 'log' ? 'selected' : '' }}>Log Analyzer</option>
                </select>
            </div>

            <div class="grid grid-cols-2 gap-2.5 pt-2">
                <a href="{{ route('temuan.index') }}" class="rs-temuan-btn rs-temuan-btn-neutral">
                    Reset
                </a>
                <button type="submit" class="btn-primary justify-center" style="min-height:44px;">
                    Terapkan filter
                </button>
            </div>
        </form>
    </div>

    {{-- FINDINGS LIST --}}
    <div class="space-y-3.5">
        @forelse($temuans as $temuan)
        @php
            $sevTone    = \App\Support\RsUi::getSeverityTone($temuan->tingkat_keparahan);
            $statusTone = \App\Support\RsUi::getStatusTone($temuan->status);
            $cvssInfo   = $temuan->cvss_detail;
            $cvssTone   = $cvssInfo['tone'];
        @endphp

        <article class="rs-panel rs-finding-card" x-data="{ openDetail: false }">

            {{-- Row 1: Priority + Status Badges (selalu terbaca jelas di ponsel 320px maupun desktop) --}}
            <div class="flex items-center justify-between flex-wrap gap-2">
                <div class="flex items-center flex-wrap gap-1.5 min-w-0">
                    {{-- Severity Pill (Ikon + Kata) --}}
                    <span class="inline-flex items-center gap-1.5 px-2.5 py-1 rounded-md text-xs font-semibold shrink-0"
                          style="background:{{ $sevTone['bg'] }};border:1px solid {{ $sevTone['border'] }};color:{{ $sevTone['text'] }};">
                        {!! \App\Support\RsUi::renderIcon($sevTone['icon'], 12) !!}
                        <span>{{ $sevTone['label'] }}</span>
                    </span>

                    @if($temuan->cve_id)
                    <a href="{{ route('analisis.cve-intel') }}?cve={{ urlencode($temuan->cve_id) }}"
                       target="_blank"
                       rel="noopener"
                       class="inline-flex items-center gap-1 text-xs font-mono font-medium px-2 py-0.5 rounded-md no-underline hover:underline"
                       style="color:var(--rs-text);background:var(--rs-surface-2);border:1px solid var(--rs-border);">
                        <span>{{ $temuan->cve_id }}</span>
                        <svg class="w-3 h-3 shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M10 6H6a2 2 0 00-2 2v10a2 2 0 002 2h10a2 2 0 002-2v-4M14 4h6m0 0v6m0-6L10 14"/>
                        </svg>
                    </a>
                    @endif

                    @if($temuan->cwe_id)
                    <span class="inline-flex items-center text-[11px] font-mono px-2 py-0.5 rounded-md"
                          style="color:var(--rs-text-3);background:var(--rs-surface-2);border:1px solid var(--rs-border);">
                        {{ $temuan->cwe_id }}
                    </span>
                    @endif

                    <span class="inline-flex items-center gap-1 text-[11px] font-mono px-2 py-0.5 rounded-md font-medium rs-tabular"
                          style="color:{{ $cvssTone['text'] }};background:{{ $cvssTone['bg'] }};border:1px solid {{ $cvssTone['border'] }};"
                          title="{{ $cvssInfo['vector_string'] }}">
                        CVSS {{ $cvssInfo['score_formatted'] }}
                    </span>

                    @if($temuan->capec_id)
                    <span class="inline-flex items-center text-[11px] font-mono px-2 py-0.5 rounded-md"
                          style="color:var(--rs-text-3);background:var(--rs-surface-2);border:1px solid var(--rs-border);">
                        {{ $temuan->capec_id }}
                    </span>
                    @endif
                </div>

                {{-- Status Pill (Ikon + Kata) --}}
                <span class="inline-flex items-center gap-1.5 px-2.5 py-1 rounded-full text-xs font-medium shrink-0"
                      style="background:{{ $statusTone['bg'] }};border:1px solid {{ $statusTone['border'] }};color:{{ $statusTone['color'] }};">
                    {!! \App\Support\RsUi::renderIcon($statusTone['icon'], 12) !!}
                    <span>{{ $statusTone['label'] }}</span>
                </span>
            </div>

            {{-- Row 2: Finding Title & Metadata (wrapping alami, anti overflow URL panjang) --}}
            <div class="space-y-2 min-w-0">
                <h3 class="rs-finding-title">{{ $temuan->judul }}</h3>

                <div class="rs-finding-meta">
                    @if($temuan->scan)
                    <a href="{{ route('laporan.detail', $temuan->scan->id) }}"
                       class="rs-finding-meta-item font-mono no-underline hover:underline"
                       style="color:var(--rs-text-2);">
                        <span class="uppercase text-[10px] px-1.5 py-0.5 rounded font-semibold shrink-0"
                              style="background:var(--rs-surface-2);border:1px solid var(--rs-border);color:var(--rs-text-2);">
                            {{ $temuan->scan->tipe_scan }}
                        </span>
                        <span class="min-w-0">{{ $temuan->scan->target ?? $temuan->scan->nama_file }}</span>
                    </a>
                    @endif

                    <span class="rs-finding-meta-item">
                        <svg class="w-3.5 h-3.5 shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.75" d="M8 7V3m8 4V3m-9 8h10M5 21h14a2 2 0 002-2V7a2 2 0 00-2-2H5a2 2 0 00-2 2v12a2 2 0 002 2z"/>
                        </svg>
                        <span>Ditemukan {{ $temuan->created_at->format('d M Y') }}</span>
                    </span>

                    @if($temuan->lokasi)
                    <span class="rs-finding-meta-item font-mono" title="{{ $temuan->lokasi }}">
                        <svg class="w-3.5 h-3.5 shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.75" d="M17.657 16.657L13.414 20.9a1.998 1.998 0 01-2.827 0l-4.244-4.243a8 8 0 1111.314 0z"/>
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.75" d="M15 11a3 3 0 11-6 0 3 3 0 016 0z"/>
                        </svg>
                        <span>{{ $temuan->lokasi }}</span>
                    </span>
                    @endif
                </div>
            </div>

            {{-- Row 3: Action Bar (Target sentuh >= 44px di Android, ringkas di Desktop) --}}
            <div class="rs-finding-actions">
                {{-- Tautan Simulasi Serangan Khusus Temuan --}}
                @if($temuan->simulasiSerangan && $temuan->scan_id)
                <a href="{{ route('simulasi.show', [$temuan->scan_id, $temuan->simulasiSerangan->id]) }}"
                   class="rs-temuan-btn rs-temuan-btn-neutral"
                   title="Jalankan Simulasi Serangan untuk temuan ini">
                    <svg class="w-3.5 h-3.5 shrink-0" style="color:var(--rs-red-400);" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.8" d="M14.752 11.168l-3.197-2.132A1 1 0 0010 9.87v4.263a1 1 0 001.555.832l3.197-2.132a1 1 0 000-1.664z"/>
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.8" d="M21 12a9 9 0 11-18 0 9 9 0 0118 0z"/>
                    </svg>
                    <span>Simulasi</span>
                </a>
                @elseif($temuan->scan_id)
                <a href="{{ route('simulasi.index', $temuan->scan_id) }}"
                   class="rs-temuan-btn rs-temuan-btn-neutral"
                   title="Buka Ruang Simulasi scan ini">
                    <svg class="w-3.5 h-3.5 shrink-0" style="color:var(--rs-red-400);" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.8" d="M14.752 11.168l-3.197-2.132A1 1 0 0010 9.87v4.263a1 1 0 001.555.832l3.197-2.132a1 1 0 000-1.664z"/>
                    </svg>
                    <span>Simulasi</span>
                </a>
                @endif

                {{-- Eskalasi atau Tautan Insiden --}}
                @if($temuan->insiden)
                <a href="{{ route('insiden.show', $temuan->insiden->id) }}"
                   class="rs-temuan-btn rs-temuan-btn-warning font-mono">
                    {!! \App\Support\RsUi::renderIcon('triangle-alert', 13) !!}
                    <span class="truncate">{{ $temuan->insiden->nomor_insiden }}</span>
                </a>
                @else
                <form method="POST" action="{{ route('insiden.store-from-temuan', $temuan->id) }}">
                    @csrf
                    <button type="submit" class="rs-temuan-btn rs-temuan-btn-warning">
                        {!! \App\Support\RsUi::renderIcon('triangle-alert', 13) !!}
                        <span>Eskalasi Insiden</span>
                    </button>
                </form>
                @endif

                {{-- Toggle Resolve / Reopen --}}
                @if($temuan->status !== 'selesai')
                <form method="POST" action="{{ route('temuan.resolve', $temuan->id) }}">
                    @csrf
                    @method('PATCH')
                    <button type="submit" class="rs-temuan-btn rs-temuan-btn-success">
                        {!! \App\Support\RsUi::renderIcon('check-circle', 13) !!}
                        <span>Tandai Selesai</span>
                    </button>
                </form>
                @else
                <form method="POST" action="{{ route('temuan.reopen', $temuan->id) }}">
                    @csrf
                    @method('PATCH')
                    <button type="submit" class="rs-temuan-btn rs-temuan-btn-neutral" title="Buka kembali temuan">
                        <svg class="w-3.5 h-3.5 shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.75" d="M4 4v5h.582m15.356 2A8.001 8.001 0 004.582 9m0 0H9m11 11v-5h-.581m0 0a8.003 8.003 0 01-15.357-2m15.357 2H15"/>
                        </svg>
                        <span>Buka Ulang</span>
                    </button>
                </form>
                @endif

                {{-- Detail Expand Toggle --}}
                <button type="button"
                        @click="openDetail = !openDetail"
                        :aria-expanded="openDetail ? 'true' : 'false'"
                        class="rs-temuan-btn rs-temuan-btn-neutral rs-action-expand">
                    <span x-text="openDetail ? 'Tutup detail' : 'Lihat detail'">Lihat detail</span>
                    <svg class="w-4 h-4 shrink-0 transition-transform duration-150"
                         :class="openDetail && 'rotate-180'"
                         fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 9l-7 7-7-7"/>
                    </svg>
                </button>
            </div>

            {{-- Expandable Detail Panel --}}
            <div x-show="openDetail"
                 x-collapse
                 x-cloak
                 class="pt-3.5 space-y-3.5 min-w-0"
                 style="border-top:1px solid var(--rs-border);">
                @if($temuan->deskripsi)
                <div class="min-w-0">
                    <h4 class="text-xs font-semibold mb-1.5" style="color:var(--rs-text-3);">Deskripsi kerentanan</h4>
                    <p class="text-sm leading-relaxed break-words" style="color:var(--rs-text-2);overflow-wrap:anywhere;">{{ $temuan->deskripsi }}</p>
                </div>
                @endif

                @if($temuan->remediasi)
                <div class="p-3.5 rounded-lg min-w-0" style="background:var(--rs-surface-2);border:1px solid var(--rs-border-subtle);">
                    <h4 class="text-xs font-semibold flex items-center gap-1.5 mb-1.5" style="color:var(--rs-text);">
                        <svg class="w-4 h-4 shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.75" d="M10.325 4.317c.426-1.756 2.924-1.756 3.35 0a1.724 1.724 0 002.573 1.066c1.543-.94 3.31.826 2.37 2.37a1.724 1.724 0 001.066 2.573c1.756.426 1.756 2.924 0 3.35a1.724 1.724 0 00-1.066 2.573c.94 1.543-.826 3.31-2.37 2.37a1.724 1.724 0 00-2.573 1.066c-.426 1.756-2.924 1.756-3.35 0a1.724 1.724 0 00-2.573-1.066c-1.543.94-3.31-.826-2.37-2.37a1.724 1.724 0 00-1.066-2.573c-1.756-.426-1.756-2.924 0-3.35a1.724 1.724 0 001.066-2.573c-.94-1.543.826-3.31 2.37-2.37.996.608 2.296.07 2.572-1.065z"/>
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.75" d="M15 12a3 3 0 11-6 0 3 3 0 016 0z"/>
                        </svg>
                        <span>Panduan remediasi</span>
                    </h4>
                    <p class="text-sm leading-relaxed break-words" style="color:var(--rs-text-2);overflow-wrap:anywhere;">{{ $temuan->remediasi }}</p>
                </div>
                @endif

                @if($temuan->status === 'selesai' && $temuan->resolved_at)
                <div class="text-xs p-3 rounded-lg flex flex-col sm:flex-row sm:items-center sm:justify-between gap-1.5"
                     style="color:var(--rs-success);background:var(--rs-success-bg);border:1px solid var(--rs-success-border);">
                    <span>Diselesaikan pada {{ $temuan->resolved_at->format('d M Y, H:i') }} WIB oleh {{ $temuan->resolver?->name ?? 'Pengguna' }}</span>
                    @if($temuan->resolution_notes)
                    <span class="italic break-words" style="color:var(--rs-text-2);">"{{ $temuan->resolution_notes }}"</span>
                    @endif
                </div>
                @endif
            </div>

        </article>
        @empty
        <div class="rs-panel py-12 px-4 text-center">
            <div class="max-w-sm mx-auto space-y-3">
                <div class="w-12 h-12 rounded-xl flex items-center justify-center mx-auto"
                     style="background:var(--rs-surface-2);border:1px solid var(--rs-border);color:var(--rs-text-3);">
                    <svg class="w-6 h-6" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.5" d="M9 12l2 2 4-4m5.618-4.016A11.955 11.955 0 0112 2.944a11.955 11.955 0 01-8.618 3.04A12.02 12.02 0 003 9c0 5.591 3.824 10.29 9 11.622 5.176-1.332 9-6.03 9-11.622 0-1.042-.133-2.052-.382-3.016z"/>
                    </svg>
                </div>
                <p class="text-sm font-medium" style="color:var(--rs-text-2);">Tidak ada temuan kerentanan yang sesuai kriteria</p>
                <p class="text-xs leading-relaxed" style="color:var(--rs-text-3);">Sesuaikan kata kunci pencarian atau ubah filter keparahan dan status penanganan.</p>
                @if($hasAnyFilter)
                <div class="pt-1">
                    <a href="{{ route('temuan.index') }}" class="rs-temuan-btn rs-temuan-btn-neutral">
                        Tampilkan semua temuan
                    </a>
                </div>
                @endif
            </div>
        </div>
        @endforelse
    </div>

    {{-- Pagination --}}
    @if($temuans->hasPages())
    <div class="rs-temuan-pagination pt-2">
        {{ $temuans->links() }}
    </div>
    @endif

</div>
@endsection
