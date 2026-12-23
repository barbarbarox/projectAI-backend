@extends('layouts.app')
@section('title', 'Panel Admin — RedSim')
@section('breadcrumb', 'Admin / Ringkasan')
@section('header', 'Panel Admin')
@section('subheader', 'Ringkasan operasional platform, pengguna, dan layanan RedSim')

@section('content')
<div class="w-full max-w-7xl mx-auto space-y-6 min-w-0">

    {{-- Heading --}}
    <div class="flex items-start justify-between flex-wrap gap-3">
        <div>
            <h1 class="font-semibold tracking-tight" style="font-size:clamp(22px,1.2rem+0.8vw,28px);color:var(--rs-text);">Dashboard Admin</h1>
            <p class="text-sm mt-1" style="color:var(--rs-text-2);">Pantau aktivitas pengguna, pemindaian, dan kesehatan layanan platform RedSim.</p>
        </div>
    </div>

    {{-- Strip Status Mode Pemeliharaan --}}
    @php $maintActive = (bool) ($maintenance['enabled'] ?? false); @endphp
    <div class="rs-panel p-4 sm:px-5 flex flex-col sm:flex-row sm:items-center justify-between gap-3 min-w-0"
         style="{{ $maintActive ? 'border-color:var(--rs-warning-border);' : '' }}">
        <div class="flex items-start sm:items-center gap-3 min-w-0">
            <span class="w-2.5 h-2.5 rounded-full shrink-0 mt-1.5 sm:mt-0"
                  style="background:{{ $maintActive ? 'var(--rs-warning)' : 'var(--rs-success)' }};"
                  aria-hidden="true"></span>
            <div class="min-w-0">
                <p class="text-sm font-semibold" style="color:var(--rs-text);">
                    {{ $maintActive ? 'Mode pemeliharaan sedang aktif' : 'Status akses publik: Normal (terbuka)' }}
                </p>
                <p class="text-xs mt-0.5" style="color:var(--rs-text-2);">
                    {{ $maintActive
                        ? 'Landing page dan seluruh fitur pengguna biasa ditutup. Akun Admin tetap dapat mengakses penuh.'
                        : 'Seluruh halaman publik dan fitur pengguna aktif seperti biasa.' }}
                </p>
            </div>
        </div>
        <div class="flex items-center gap-2 shrink-0 flex-wrap">
            <a href="{{ route('admin.pemeliharaan.pratinjau') }}" target="_blank" rel="noopener"
               class="inline-flex items-center justify-center px-3 py-1.5 text-xs font-medium rounded-md no-underline"
               style="background:var(--rs-surface-2);border:1px solid var(--rs-border);color:var(--rs-text-2);min-height:36px;">
                Pratinjau
            </a>
            <a href="{{ route('admin.kesehatan-sistem') }}"
               class="inline-flex items-center justify-center px-3.5 py-1.5 text-xs font-medium rounded-md no-underline"
               style="{{ $maintActive
                    ? 'background:var(--rs-warning-bg);border:1px solid var(--rs-warning-border);color:var(--rs-warning);'
                    : 'background:var(--rs-surface-2);border:1px solid var(--rs-border);color:var(--rs-text);' }}min-height:36px;">
                {{ $maintActive ? 'Kelola / Nonaktifkan' : 'Atur pemeliharaan' }}
            </a>
        </div>
    </div>

    {{-- Stats Row (2 kolom di ponsel, 4 di desktop) --}}
    <div class="grid grid-cols-2 lg:grid-cols-4 gap-3.5">
        <div class="rs-panel p-4 sm:p-5 flex flex-col justify-between gap-2 min-w-0">
            <p class="text-xs font-medium" style="color:var(--rs-text-3);">Total Pengguna</p>
            <p class="text-2xl font-bold font-mono rs-tabular" style="color:var(--rs-text);">{{ number_format($stats['total_users'], 0, ',', '.') }}</p>
        </div>
        <div class="rs-panel p-4 sm:p-5 flex flex-col justify-between gap-2 min-w-0">
            <p class="text-xs font-medium" style="color:var(--rs-text-3);">Total Pemindaian</p>
            <p class="text-2xl font-bold font-mono rs-tabular" style="color:var(--rs-text);">{{ number_format($stats['total_scans'], 0, ',', '.') }}</p>
        </div>
        <div class="rs-panel p-4 sm:p-5 flex flex-col justify-between gap-2 min-w-0">
            <p class="text-xs font-medium" style="color:var(--rs-text-3);">Pemindaian Hari Ini</p>
            <p class="text-2xl font-bold font-mono rs-tabular" style="color:var(--rs-text);">{{ number_format($stats['scans_hari_ini'], 0, ',', '.') }}</p>
        </div>
        <div class="rs-panel p-4 sm:p-5 flex flex-col justify-between gap-2 min-w-0">
            <p class="text-xs font-medium" style="color:var(--rs-text-3);">Pengguna dengan AI Aktif</p>
            <p class="text-2xl font-bold font-mono rs-tabular" style="color:var(--rs-success);">{{ number_format($stats['users_with_ai'] ?? 0, 0, ',', '.') }}</p>
        </div>
    </div>

    {{-- Quick Links --}}
    <div class="grid grid-cols-1 sm:grid-cols-2 xl:grid-cols-4 gap-3.5">
        <a href="{{ route('admin.users.index') }}"
           class="rs-panel p-4 flex items-center gap-3.5 no-underline transition-colors"
           style="color:var(--rs-text);">
            <div class="w-10 h-10 rounded-lg flex items-center justify-center shrink-0"
                 style="background:var(--rs-surface-2);border:1px solid var(--rs-border);color:var(--rs-text-2);">
                <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.6" d="M12 4.354a4 4 0 110 5.292M15 21H3v-1a6 6 0 0112 0v1zm0 0h6v-1a6 6 0 00-9-5.197M13 7a4 4 0 11-8 0 4 4 0 018 0z"/>
                </svg>
            </div>
            <div class="min-w-0">
                <h2 class="text-sm font-semibold truncate" style="color:var(--rs-text);">Manajemen Pengguna</h2>
                <p class="text-xs mt-0.5" style="color:var(--rs-text-3);">Persetujuan &amp; kelola akun</p>
            </div>
        </a>

        <a href="{{ route('admin.wa-settings') }}"
           class="rs-panel p-4 flex items-center gap-3.5 no-underline transition-colors"
           style="color:var(--rs-text);">
            <div class="w-10 h-10 rounded-lg flex items-center justify-center shrink-0"
                 style="background:var(--rs-surface-2);border:1px solid var(--rs-border);color:var(--rs-text-2);">
                <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.6" d="M8 12h.01M12 12h.01M16 12h.01M21 12c0 4.418-4.03 8-9 8a9.863 9.863 0 01-4.255-.949L3 20l1.395-3.72C3.512 15.042 3 13.574 3 12c0-4.418 4.03-8 9-8s9 3.582 9 8z"/>
                </svg>
            </div>
            <div class="min-w-0">
                <h2 class="text-sm font-semibold truncate" style="color:var(--rs-text);">WhatsApp Gateway</h2>
                <p class="text-xs mt-0.5" style="color:var(--rs-text-3);">Koneksi OpenWA &amp; QR</p>
            </div>
        </a>

        <a href="{{ route('admin.kesehatan-sistem') }}"
           class="rs-panel p-4 flex items-center gap-3.5 no-underline transition-colors"
           style="color:var(--rs-text);">
            <div class="w-10 h-10 rounded-lg flex items-center justify-center shrink-0"
                 style="background:var(--rs-surface-2);border:1px solid var(--rs-border);color:var(--rs-text-2);">
                <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.6" d="M9 19v-6a2 2 0 00-2-2H5a2 2 0 00-2 2v6a2 2 0 002 2h2a2 2 0 002-2zm0 0V9a2 2 0 012-2h2a2 2 0 012 2v10m-6 0a2 2 0 002 2h2a2 2 0 002-2m0 0V5a2 2 0 012-2h2a2 2 0 012 2v14a2 2 0 01-2 2h-2a2 2 0 01-2-2z"/>
                </svg>
            </div>
            <div class="min-w-0">
                <h2 class="text-sm font-semibold truncate" style="color:var(--rs-text);">Kesehatan Sistem</h2>
                <p class="text-xs mt-0.5" style="color:var(--rs-text-3);">DB, Pinecone, ML &amp; Worker</p>
            </div>
        </a>

        <a href="{{ route('profile.ai') }}"
           class="rs-panel p-4 flex items-center gap-3.5 no-underline transition-colors"
           style="color:var(--rs-text);">
            <div class="w-10 h-10 rounded-lg flex items-center justify-center shrink-0"
                 style="background:var(--rs-surface-2);border:1px solid var(--rs-border);color:var(--rs-text-2);">
                <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.6" d="M9.75 17L9 20l-1 1h8l-1-1-.75-3M3 13h18M5 17h14a2 2 0 002-2V5a2 2 0 00-2-2H5a2 2 0 00-2 2v10a2 2 0 002 2z"/>
                </svg>
            </div>
            <div class="min-w-0">
                <h2 class="text-sm font-semibold truncate" style="color:var(--rs-text);">Model AI Pribadi</h2>
                <p class="text-xs mt-0.5" style="color:var(--rs-text-3);">Atur kunci AI akun Anda</p>
            </div>
        </a>
    </div>

    {{-- Model AI Pribadi Pengguna Terbaru --}}
    <div class="rs-panel overflow-hidden">
        <div class="px-5 py-4 flex items-center justify-between gap-3 flex-wrap" style="border-bottom:1px solid var(--rs-border-subtle);">
            <div>
                <h2 class="text-sm font-semibold" style="color:var(--rs-text);">Model AI Pribadi Aktif</h2>
                <p class="text-xs mt-0.5" style="color:var(--rs-text-3);">Setiap pengguna menghubungkan API Key atau OAuth AI pribadinya sendiri melalui halaman Model AI.</p>
            </div>
            <span class="text-xs font-mono px-2.5 py-1 rounded-md"
                  style="background:var(--rs-surface-2);border:1px solid var(--rs-border);color:var(--rs-text-2);">
                {{ number_format($stats['users_with_ai'] ?? 0, 0, ',', '.') }} akun aktif
            </span>
        </div>

        <div class="divide-y" style="border-color:var(--rs-border-subtle);">
            @forelse($recentUserAiConfigs as $cfg)
            <div class="px-5 py-3.5 flex items-center justify-between gap-3 flex-wrap">
                <div class="flex items-center gap-3 min-w-0">
                    <span class="w-2 h-2 rounded-full shrink-0" style="background:var(--rs-success);" aria-hidden="true"></span>
                    <div class="min-w-0">
                        <p class="text-sm font-medium truncate" style="color:var(--rs-text);">{{ $cfg->user->name ?? 'Pengguna' }}</p>
                        <p class="text-xs font-mono truncate" style="color:var(--rs-text-3);">{{ $cfg->provider_label }} — {{ $cfg->selected_model }}</p>
                    </div>
                </div>
                <span class="text-xs px-2.5 py-1 rounded-md shrink-0"
                      style="background:var(--rs-surface-2);border:1px solid var(--rs-border);color:var(--rs-text-2);">
                    {{ $cfg->method_label }}
                </span>
            </div>
            @empty
            <div class="px-5 py-8 text-center text-sm" style="color:var(--rs-text-3);">
                Belum ada pengguna yang menautkan Model AI pribadi.
            </div>
            @endforelse
        </div>
    </div>

</div>
@endsection
