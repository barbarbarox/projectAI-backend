@extends('layouts.app')

@section('title', 'Beranda — RedSim')
@section('breadcrumb', 'Beranda')

@section('content')
@php
    $nama = explode(' ', Auth::user()->name)[0];
    $batasHarian = (int) ($stats['batas_harian'] ?? 0);
    $scanHariIni = (int) ($stats['scan_hari_ini'] ?? 0);
    $pct = ($batasHarian > 0) ? min(100, round($scanHariIni / $batasHarian * 100)) : 0;
    $quotaBarColor = $pct >= 90 ? 'var(--rs-danger)' : ($pct >= 70 ? 'var(--rs-warning)' : 'var(--rs-success)');
@endphp

<div class="space-y-6">

    {{-- ── Header ──────────────────────────────────────────── --}}
    <div class="flex items-start justify-between gap-4 flex-wrap">
        <div>
            <h1 class="text-2xl font-semibold" style="color:var(--rs-text);">
                Halo, {{ $nama }}.
            </h1>
            <p class="text-sm mt-0.5" style="color:var(--rs-text-3);">
                {{ $stats['total_scan'] }} pemindaian total &middot; {{ $stats['scan_selesai'] }} selesai
                @if($batasHarian > 0)
                &middot; {{ $scanHariIni }}/{{ $batasHarian }} hari ini
                @endif
            </p>
        </div>
        <a href="{{ route('analisis.url') }}" class="btn-primary flex items-center justify-center gap-2 shrink-0 w-full sm:w-auto">
            <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true">
                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                      d="M21 21l-6-6m2-5a7 7 0 11-14 0 7 7 0 0114 0z"/>
            </svg>
            Pindai URL baru
        </a>
    </div>

    {{-- ── Panel Statistik Strip ──────────────────────────── --}}
    <div class="grid grid-cols-2 sm:grid-cols-4 gap-3">
        {{-- Total --}}
        <div class="rs-panel p-4">
            <p class="text-xs mb-1" style="color:var(--rs-text-3);">Total pemindaian</p>
            <p class="rs-tabular text-2xl font-semibold" style="color:var(--rs-text);">{{ $stats['total_scan'] }}</p>
        </div>
        {{-- Selesai --}}
        <div class="rs-panel p-4">
            <p class="text-xs mb-1" style="color:var(--rs-text-3);">Selesai</p>
            <p class="rs-tabular text-2xl font-semibold" style="color:var(--rs-success);">{{ $stats['scan_selesai'] }}</p>
        </div>
        {{-- Hari ini --}}
        <div class="rs-panel p-4">
            <p class="text-xs mb-1" style="color:var(--rs-text-3);">Hari ini</p>
            <p class="rs-tabular text-2xl font-semibold" style="color:var(--rs-text);">
                {{ $scanHariIni }}
                @if($batasHarian > 0)
                <span class="text-sm font-normal" style="color:var(--rs-text-3);">/{{ $batasHarian }}</span>
                @else
                <span class="text-sm font-normal" style="color:var(--rs-text-3);">tanpa batas</span>
                @endif
            </p>
            @if($batasHarian > 0)
            <div class="mt-2 h-1 rounded-full overflow-hidden" style="background:var(--rs-border-subtle);">
                <div class="h-full rounded-full" style="width:{{ $pct }}%;background:{{ $quotaBarColor }};"></div>
            </div>
            @endif
        </div>
        {{-- Poin --}}
        <div class="rs-panel p-4">
            <p class="text-xs mb-1" style="color:var(--rs-text-3);">Poin edukasi</p>
            <p class="rs-tabular text-2xl font-semibold" style="color:var(--rs-text);">{{ $stats['total_poin'] }}</p>
        </div>
    </div>

    {{-- ── Pintasan Modul (Ikon netral tenang) ──────────────────────────────────── --}}
    <div>
        <h2 class="text-sm font-semibold mb-3" style="color:var(--rs-text-2);">Modul analisis</h2>
        <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-3 gap-3">

            {{-- Pemindai URL --}}
            <a href="{{ route('analisis.url') }}"
               class="rs-panel flex items-center gap-3 p-4 no-underline transition-colors hover:border-[color:var(--rs-border)]"
               style="color:inherit;">
                <svg class="w-5 h-5 shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24"
                     style="color:var(--rs-text-2);" aria-hidden="true">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.5"
                          d="M21 12a9 9 0 01-9 9m9-9a9 9 0 00-9-9m9 9H3m9 9a9 9 0 01-9-9m9 9c1.657 0 3-4.03 3-9s-1.343-9-3-9"/>
                </svg>
                <div class="min-w-0">
                    <p class="text-sm font-medium" style="color:var(--rs-text);">Pemindai URL</p>
                    <p class="text-xs" style="color:var(--rs-text-3);">Pindai keamanan website secara real-time</p>
                </div>
            </a>

            {{-- Analisis Kode --}}
            <a href="{{ route('analisis.kode') }}"
               class="rs-panel flex items-center gap-3 p-4 no-underline transition-colors hover:border-[color:var(--rs-border)]"
               style="color:inherit;">
                <svg class="w-5 h-5 shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24"
                     style="color:var(--rs-text-2);" aria-hidden="true">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.5"
                          d="M10 20l4-16m4 4l4 4-4 4M6 16l-4-4 4-4"/>
                </svg>
                <div class="min-w-0">
                    <p class="text-sm font-medium" style="color:var(--rs-text);">Analisis Kode</p>
                    <p class="text-xs" style="color:var(--rs-text-3);">Deteksi celah keamanan di kode sumber</p>
                </div>
            </a>

            {{-- CVE Intelligence --}}
            <a href="{{ route('analisis.cve-intel') }}"
               class="rs-panel flex items-center gap-3 p-4 no-underline transition-colors hover:border-[color:var(--rs-border)]"
               style="color:inherit;">
                <svg class="w-5 h-5 shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24"
                     style="color:var(--rs-text-2);" aria-hidden="true">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.5"
                          d="M9 3H5a2 2 0 00-2 2v4m6-6h10a2 2 0 012 2v4M9 3v18m0 0h10a2 2 0 002-2V9M9 21H5a2 2 0 01-2-2V9m0 0h18"/>
                </svg>
                <div class="min-w-0">
                    <p class="text-sm font-medium" style="color:var(--rs-text);">CVE Intelligence
                        <span class="rs-tag ml-1">RAG</span>
                    </p>
                    <p class="text-xs" style="color:var(--rs-text-3);">Triage CVE berbasis AI, RAG, NVD &amp; CISA KEV</p>
                </div>
            </a>

            {{-- Threat Hunt --}}
            <a href="{{ route('threat-hunt.index') }}"
               class="rs-panel flex items-center gap-3 p-4 no-underline transition-colors hover:border-[color:var(--rs-border)]"
               style="color:inherit;">
                <svg class="w-5 h-5 shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24"
                     style="color:var(--rs-text-2);" aria-hidden="true">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.5"
                          d="M17.657 16.657L13.414 20.9a1.998 1.998 0 01-2.827 0l-4.244-4.243a8 8 0 1111.314 0z"/>
                </svg>
                <div class="min-w-0">
                    <p class="text-sm font-medium" style="color:var(--rs-text);">Threat Hunt
                        <span class="rs-tag ml-1">ASM</span>
                    </p>
                    <p class="text-xs" style="color:var(--rs-text-3);">Pemetaan aset &amp; subdomain recon</p>
                </div>
            </a>

            {{-- Monitor Aktif --}}
            <a href="{{ route('monitoring.index') }}"
               class="rs-panel flex items-center gap-3 p-4 no-underline transition-colors hover:border-[color:var(--rs-border)]"
               style="color:inherit;">
                <svg class="w-5 h-5 shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24"
                     style="color:var(--rs-text-2);" aria-hidden="true">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.5"
                          d="M15 12a3 3 0 11-6 0 3 3 0 016 0z M2.458 12C3.732 7.943 7.523 5 12 5c4.478 0 8.268 2.943 9.542 7-1.274 4.057-5.064 7-9.542 7-4.477 0-8.268-2.943-9.542-7z"/>
                </svg>
                <div class="min-w-0">
                    <p class="text-sm font-medium" style="color:var(--rs-text);">Monitor Aktif</p>
                    <p class="text-xs" style="color:var(--rs-text-3);">Pemantauan berkelanjutan target</p>
                </div>
            </a>

            {{-- Leaderboard --}}
            <a href="/edukasi/leaderboard"
               class="rs-panel flex items-center gap-3 p-4 no-underline transition-colors hover:border-[color:var(--rs-border)]"
               style="color:inherit;">
                <svg class="w-5 h-5 shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24"
                     style="color:var(--rs-text-2);" aria-hidden="true">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.5"
                          d="M5 3v4M3 5h4M6 17v4m-2-2h4m5-16l2.286 6.857L21 12l-5.714 2.143L13 21l-2.286-6.857L5 12l5.714-2.143L13 3z"/>
                </svg>
                <div class="min-w-0">
                    <p class="text-sm font-medium" style="color:var(--rs-text);">Leaderboard
                        <span class="rs-tag ml-1">EDU</span>
                    </p>
                    <p class="text-xs" style="color:var(--rs-text-3);">Peringkat &amp; poin tantangan keamanan</p>
                </div>
            </a>
        </div>
    </div>

    {{-- ── Pemindaian Terbaru ──────────────────────────────── --}}
    <div class="rs-panel overflow-hidden p-0">
        {{-- Panel header --}}
        <div class="flex items-center justify-between gap-4 px-5 py-4"
             style="border-bottom:1px solid var(--rs-border-subtle);">
            <h2 class="text-sm font-semibold" style="color:var(--rs-text);">Pemindaian terbaru</h2>
            <a href="{{ route('laporan.index') }}"
               class="text-xs font-medium hover:underline" style="color:var(--rs-text-2);">
                Lihat semua
            </a>
        </div>

        {{-- Daftar kartu khusus ponsel (< 640px) agar tidak perlu scroll horizontal --}}
        <div class="sm:hidden divide-y" style="border-color:var(--rs-border-subtle);">
            @forelse($scans as $scan)
            <a href="{{ $scan->status === 'selesai' ? route('laporan.detail', $scan) : '#' }}"
               class="block px-4 py-3.5 no-underline transition-colors active:opacity-80"
               style="color:inherit;">
                <div class="flex items-start justify-between gap-2.5 mb-2">
                    <div class="min-w-0 flex-1">
                        <p class="rs-mono text-xs font-medium break-all m-0" style="color:var(--rs-text);">
                            {{ Str::limit($scan->target ?? $scan->nama_file ?? 'Analisis ' . $scan->tipe_scan, 64) }}
                        </p>
                        <div class="flex items-center flex-wrap gap-2 mt-1.5">
                            <span class="rs-tag uppercase text-[10px]">{{ $scan->tipe_scan }}</span>
                            <span class="text-[11px]" style="color:var(--rs-text-3);">{{ $scan->created_at->diffForHumans() }}</span>
                        </div>
                    </div>
                    <div class="shrink-0">
                        <x-rs-score-badge :skor="$scan->skor_keamanan" size="sm" />
                    </div>
                </div>
                <div class="flex items-center justify-between gap-2">
                    <x-rs-status-chip :status="$scan->status" />
                    @if($scan->status === 'selesai')
                    <span class="text-xs font-medium" style="color:var(--rs-text-2);">Lihat detail</span>
                    @endif
                </div>
            </a>
            @empty
            <div class="py-10 px-4 text-center">
                <div class="rs-empty-state">
                    <svg class="w-6 h-6 mx-auto mb-2" fill="none" stroke="currentColor" viewBox="0 0 24 24"
                         style="color:var(--rs-text-disabled);" aria-hidden="true">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.5"
                              d="M9 5H7a2 2 0 00-2 2v12a2 2 0 002 2h10a2 2 0 002-2V7a2 2 0 00-2-2h-2M9 5a2 2 0 002 2h2a2 2 0 002-2M9 5a2 2 0 012-2h2a2 2 0 012 2"/>
                    </svg>
                    <h3>Belum ada pemindaian</h3>
                    <p>Pindai URL pertama Anda untuk melihat skor keamanan.</p>
                    <a href="{{ route('analisis.url') }}" class="btn-primary mt-3 inline-flex">
                        Pindai URL
                    </a>
                </div>
            </div>
            @endforelse
        </div>

        {{-- Tabel untuk tablet & desktop (>= 640px) --}}
        <div class="hidden sm:block overflow-x-auto">
            <table class="rs-table w-full">
                <thead>
                    <tr>
                        <th>Target / file</th>
                        <th>Tipe</th>
                        <th>Waktu</th>
                        <th class="text-right">Skor</th>
                        <th>Status</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse($scans as $scan)
                    <tr class="cursor-pointer"
                        onclick="window.location='{{ $scan->status === 'selesai' ? route('laporan.detail', $scan) : '#' }}'">
                        <td>
                            <div class="flex items-center gap-2 min-w-0">
                                {{-- Tipe ikon kecil --}}
                                <svg class="w-3.5 h-3.5 shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24"
                                     style="color:var(--rs-text-disabled);" aria-hidden="true">
                                    @if($scan->tipe_scan === 'kode' || $scan->tipe_scan === 'zip')
                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                                          d="M10 20l4-16m4 4l4 4-4 4M6 16l-4-4 4-4"/>
                                    @else
                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                                          d="M21 12a9 9 0 01-9 9m9-9a9 9 0 00-9-9m9 9H3"/>
                                    @endif
                                </svg>
                                <span class="rs-mono text-sm truncate max-w-xs" style="color:var(--rs-text);"
                                      title="{{ $scan->target ?? $scan->nama_file ?? '' }}">
                                    {{ Str::limit($scan->target ?? $scan->nama_file ?? 'Analisis ' . $scan->tipe_scan, 55) }}
                                </span>
                            </div>
                        </td>
                        <td>
                            <span class="rs-tag uppercase text-[10px]">{{ $scan->tipe_scan }}</span>
                        </td>
                        <td style="color:var(--rs-text-3);" class="text-xs whitespace-nowrap">
                            {{ $scan->created_at->diffForHumans() }}
                        </td>
                        <td class="text-right">
                            <x-rs-score-badge :skor="$scan->skor_keamanan" size="sm" />
                        </td>
                        <td>
                            <x-rs-status-chip :status="$scan->status" />
                        </td>
                    </tr>
                    @empty
                    <tr>
                        <td colspan="5" class="py-12 text-center">
                            <div class="rs-empty-state">
                                <svg class="w-6 h-6 mx-auto mb-2" fill="none" stroke="currentColor" viewBox="0 0 24 24"
                                     style="color:var(--rs-text-disabled);" aria-hidden="true">
                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.5"
                                          d="M9 5H7a2 2 0 00-2 2v12a2 2 0 002 2h10a2 2 0 002-2V7a2 2 0 00-2-2h-2M9 5a2 2 0 002 2h2a2 2 0 002-2M9 5a2 2 0 012-2h2a2 2 0 012 2"/>
                                </svg>
                                <h3>Belum ada pemindaian</h3>
                                <p>Pindai URL pertama Anda untuk melihat skor keamanan.</p>
                                <a href="{{ route('analisis.url') }}" class="btn-primary mt-3 inline-flex">
                                    Pindai URL
                                </a>
                            </div>
                        </td>
                    </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </div>

</div>
@endsection
