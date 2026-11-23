<!DOCTYPE html>
<html lang="id" class="dark">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0, viewport-fit=cover">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <meta name="description" content="RedSim — Platform Penilaian Keamanan Sistem Berbasis AI">
    @hasSection('page_feature')
    <meta name="page-feature" content="@yield('page_feature')">
    @endif
    <title>@yield('title', 'RedSim — Platform Keamanan AI')</title>
    {{-- Font IBM Plex tersedia di tokens.css via Bunny Fonts CDN --}}
    <link rel="stylesheet" href="{{ asset('css/magic-bento.css') }}">
    <link rel="stylesheet" href="{{ asset('css/branched-menu.css') }}">
    @vite(['resources/css/app.css', 'resources/js/app.js'])
    <style>[x-cloak] { display: none !important; }</style>
    @stack('styles')
</head>
<body class="min-h-screen antialiased"
    x-data="{
        sidebarOpen: window.innerWidth >= 1024,
        isMobile: window.innerWidth < 768,
        isTablet: window.innerWidth >= 768 && window.innerWidth < 1280,
        isDesktop: window.innerWidth >= 1280
    }"
    @resize.window="
        isMobile = window.innerWidth < 768;
        isTablet = window.innerWidth >= 768 && window.innerWidth < 1280;
        isDesktop = window.innerWidth >= 1280;
        if (isDesktop) sidebarOpen = true;
        if (isMobile) sidebarOpen = false;
    ">

    {{-- Skip link aksesibilitas --}}
    <a href="#main-content" class="rs-skip-link">Lewati ke konten</a>

    <div class="flex min-h-screen">

        {{-- ══════════════ SIDEBAR ══════════════ --}}
        {{-- Overlay mobile --}}
        <div x-show="sidebarOpen && isMobile"
             x-transition:enter="transition-opacity ease-in-out duration-200"
             x-transition:enter-start="opacity-0"
             x-transition:enter-end="opacity-100"
             x-transition:leave="transition-opacity ease-in-out duration-200"
             x-transition:leave-start="opacity-100"
             x-transition:leave-end="opacity-0"
             @click="sidebarOpen = false"
             class="fixed inset-0 lg:hidden"
             style="background:rgba(0,0,0,0.6);z-index:var(--rs-z-sidebar);"
             x-cloak></div>

        <aside
            class="fixed left-0 top-0 h-full flex flex-col transition-transform"
            style="
                width: 272px;
                background: var(--rs-surface-1);
                border-right: 1px solid var(--rs-border-subtle);
                z-index: calc(var(--rs-z-sidebar) + 1);
                transform: translateX(-272px);
                transition: transform var(--rs-dur-slow) var(--rs-ease);
            "
            :style="sidebarOpen ? 'transform:translateX(0)' : 'transform:translateX(-272px)'"
            aria-label="Navigasi utama">

            {{-- Logo --}}
            <div class="px-5 py-4 flex-shrink-0" style="border-bottom: 1px solid var(--rs-border-subtle);">
                <a href="{{ Auth::check() ? route('dashboard') : route('beranda') }}" class="flex items-center gap-3">
                    <img src="{{ asset('logo-redsim1:1.svg') }}" alt="Logo RedSim" class="w-9 h-9 rounded-lg object-contain">
                    <span class="text-base font-semibold" style="color: var(--rs-red-400); letter-spacing: -0.01em;">RedSim</span>
                </a>
            </div>

            {{-- Navigasi --}}
            <div class="flex-1 px-3 py-3 overflow-y-auto overflow-x-hidden" style="min-height: 0;">
                <x-branched-menu />
            </div>

            {{-- Kartu pengguna (footer sidebar) --}}
            <div class="px-3 py-3 flex-shrink-0" style="border-top: 1px solid var(--rs-border-subtle);">
                @auth
                <div x-data="{ menuOpen: false }" class="relative">
                    <button
                        @click="menuOpen = !menuOpen"
                        class="w-full flex items-center gap-3 px-3 py-2 rounded-lg text-left"
                        style="border-radius: var(--rs-r-sm); transition: background var(--rs-dur-fast);"
                        :style="menuOpen ? 'background: var(--rs-surface-2)' : ''"
                        @mouseenter="$el.style.background = 'var(--rs-surface-2)'"
                        @mouseleave="if (!menuOpen) $el.style.background = 'transparent'"
                        aria-haspopup="true"
                        :aria-expanded="menuOpen">
                        {{-- Avatar --}}
                        @if(Auth::user()->avatar)
                        <img src="{{ Auth::user()->avatar }}"
                             class="w-8 h-8 rounded-full object-cover flex-shrink-0"
                             style="border: 1px solid var(--rs-border);"
                             alt="Avatar {{ Auth::user()->name }}"
                             referrerpolicy="no-referrer">
                        @else
                        <div class="w-8 h-8 rounded-full flex items-center justify-center text-xs font-semibold text-white flex-shrink-0"
                             style="background: var(--rs-red-500);">
                            {{ mb_strtoupper(mb_substr(Auth::user()->name, 0, 1)) }}
                        </div>
                        @endif
                        <div class="flex-1 min-w-0">
                            <p class="text-sm font-medium truncate" style="color: var(--rs-text);">{{ Auth::user()->name }}</p>
                            @if(Auth::user()->is_admin ?? false)
                            <span class="text-xs" style="color: var(--rs-text-3); border: 1px solid var(--rs-border-strong); border-radius: var(--rs-r-xs); padding: 0 4px;">Admin</span>
                            @else
                            <p class="text-xs truncate" style="color: var(--rs-text-3);">Pengguna</p>
                            @endif
                        </div>
                        <svg class="w-4 h-4 flex-shrink-0" style="color: var(--rs-text-3);" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.5" d="M19 9l-7 7-7-7"/>
                        </svg>
                    </button>

                    {{-- Menu dropdown user --}}
                    <div x-show="menuOpen"
                         x-transition:enter="transition ease-out duration-100"
                         x-transition:enter-start="opacity-0 scale-95"
                         x-transition:enter-end="opacity-100 scale-100"
                         x-transition:leave="transition ease-in duration-75"
                         x-transition:leave-start="opacity-100 scale-100"
                         x-transition:leave-end="opacity-0 scale-95"
                         @click.outside="menuOpen = false"
                         class="absolute bottom-full left-0 right-0 mb-1"
                         style="background: var(--rs-surface-3); border: 1px solid var(--rs-border); border-radius: var(--rs-r-md); box-shadow: var(--rs-shadow-overlay); padding: 4px; z-index: var(--rs-z-dropdown);"
                         x-cloak>
                        <a href="{{ route('profile.edit') }}"
                           class="flex items-center gap-3 px-3 py-2 text-sm"
                           style="color: var(--rs-text-2); border-radius: var(--rs-r-sm); transition: background var(--rs-dur-fast), color var(--rs-dur-fast);"
                           @mouseenter="$el.style.background='var(--rs-surface-2)'; $el.style.color='var(--rs-text)'"
                           @mouseleave="$el.style.background='transparent'; $el.style.color='var(--rs-text-2)'">
                            <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.5" d="M16 7a4 4 0 11-8 0 4 4 0 018 0zM12 14a7 7 0 00-7 7h14a7 7 0 00-7-7z"/>
                            </svg>
                            Edit profil
                        </a>
                        <form method="POST" action="{{ route('keluar') }}">
                            @csrf
                            <button type="submit"
                                    class="w-full flex items-center gap-3 px-3 py-2 text-sm text-left"
                                    style="color: var(--rs-red-400); border-radius: var(--rs-r-sm); background: transparent; border: none; cursor: pointer; transition: background var(--rs-dur-fast);"
                                    @mouseenter="$el.style.background='var(--rs-red-tint)'"
                                    @mouseleave="$el.style.background='transparent'">
                                <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true">
                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.5" d="M17 16l4-4m0 0l-4-4m4 4H7m6 4v1a3 3 0 01-3 3H6a3 3 0 01-3-3V7a3 3 0 013-3h4a3 3 0 013 3v1"/>
                                </svg>
                                Keluar
                            </button>
                        </form>
                    </div>
                </div>
                @else
                <div class="flex flex-col gap-2">
                    <a href="{{ route('masuk') }}"
                       class="w-full flex items-center justify-center gap-2 px-3 py-2 text-sm font-medium"
                       style="color: var(--rs-red-400); border: 1px solid color-mix(in srgb, var(--rs-red-500) 25%, transparent); border-radius: var(--rs-r-sm);">
                        Masuk
                    </a>
                    <a href="{{ route('daftar') }}"
                       class="w-full flex items-center justify-center gap-2 px-3 py-2 text-sm font-semibold text-white"
                       style="background: var(--rs-red-500); border-radius: var(--rs-r-sm);">
                        Daftar gratis
                    </a>
                </div>
                @endauth
            </div>
        </aside>

        {{-- ══════════════ KONTEN UTAMA ══════════════ --}}
        <main id="main-content"
              class="flex-1 min-h-screen flex flex-col"
              style="transition: margin-left var(--rs-dur-slow) var(--rs-ease);"
              :style="sidebarOpen && !isMobile ? 'margin-left: 272px;' : 'margin-left: 0;'">

            {{-- Topbar (sticky) --}}
            <header class="sticky top-0 px-4 sm:px-6"
                    style="
                        height: 56px;
                        background: var(--rs-surface-1);
                        border-bottom: 1px solid var(--rs-border-subtle);
                        z-index: var(--rs-z-sticky);
                        display: flex;
                        align-items: center;
                    ">
                <div class="flex items-center justify-between w-full gap-3">

                    {{-- Kiri: toggle + breadcrumb --}}
                    <div class="flex items-center gap-3 min-w-0">
                        <button @click="sidebarOpen = !sidebarOpen"
                                class="p-1.5 rounded-lg flex-shrink-0"
                                style="color: var(--rs-text-3); border-radius: var(--rs-r-sm); transition: background var(--rs-dur-fast), color var(--rs-dur-fast);"
                                @mouseenter="$el.style.background='var(--rs-surface-2)'; $el.style.color='var(--rs-text)'"
                                @mouseleave="$el.style.background='transparent'; $el.style.color='var(--rs-text-3)'"
                                :aria-label="sidebarOpen ? 'Tutup navigasi' : 'Buka navigasi'"
                                aria-controls="sidebar">
                            <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.5" d="M4 6h16M4 12h16M4 18h16"/>
                            </svg>
                        </button>

                        {{-- Breadcrumb --}}
                        <nav aria-label="Breadcrumb" class="hidden sm:block min-w-0">
                            <p class="text-sm truncate" style="color: var(--rs-text-2);">@yield('breadcrumb', 'Beranda')</p>
                        </nav>
                    </div>

                    {{-- Kanan: status & aksi --}}
                    <div class="flex items-center gap-2 flex-shrink-0">

                        {{-- Tombol Panduan --}}
                        @hasSection('page_feature')
                        @php $pf = trim(\Illuminate\Support\Facades\View::yieldContent('page_feature')); @endphp
                        @if($pf && $pf !== 'welcome')
                        <button data-feature="{{ $pf }}"
                                onclick="window.dispatchEvent(new CustomEvent('open-help', { detail: { feature: this.dataset.feature } }))"
                                class="btn-ghost"
                                style="height: 32px; padding: 0 10px; font-size: 12px;"
                                aria-label="Buka panduan halaman ini">
                            <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.75" d="M8.228 9c.549-1.165 2.03-2 3.772-2 2.21 0 4 1.343 4 3 0 1.4-1.278 2.575-3.006 2.907-.542.104-.994.54-.994 1.093m0 3h.01M21 12a9 9 0 11-18 0 9 9 0 0118 0z"/>
                            </svg>
                            <span class="hidden sm:inline">Panduan</span>
                        </button>
                        @endif
                        @endif

                        {{-- Indikator AI --}}
                        @auth
                        @php
                            $aiStatus = session('ai_connected', true);
                        @endphp
                        <a href="{{ route('profile.ai') }}"
                           class="hidden sm:flex items-center gap-2 text-xs"
                           style="
                               background: var(--rs-surface-3);
                               border: 1px solid var(--rs-border);
                               border-radius: var(--rs-r-sm);
                               padding: 4px 10px;
                               color: var(--rs-text-2);
                               text-decoration: none;
                               transition: border-color var(--rs-dur-fast);
                           "
                           title="Status AI — klik untuk konfigurasi model">
                            <span class="w-1.5 h-1.5 rounded-full flex-shrink-0"
                                  style="background: var(--rs-success);"
                                  aria-label="AI terhubung"></span>
                            <span class="hidden md:inline" style="color: var(--rs-text-3);">AI</span>
                        </a>

                        {{-- Alert monitoring --}}
                        @php
                            $monitoringUnreadCount = \App\Models\WebsiteIntegrityAlert::query()
                                ->where('user_id', Auth::id())
                                ->where('is_read', false)
                                ->where('alert_type', '!=', 'clean')
                                ->count();
                        @endphp
                        @if($monitoringUnreadCount > 0)
                        <a href="{{ route('monitoring.alerts') }}"
                           class="relative flex items-center gap-1.5 text-xs font-medium"
                           style="
                               background: color-mix(in srgb, var(--rs-warning) 8%, transparent);
                               border: 1px solid color-mix(in srgb, var(--rs-warning) 25%, transparent);
                               border-radius: var(--rs-r-sm);
                               padding: 4px 10px;
                               color: var(--rs-warning);
                               text-decoration: none;
                           "
                           aria-label="{{ $monitoringUnreadCount }} alert monitoring belum dibaca">
                            <svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 17h5l-1.405-1.405A2.032 2.032 0 0118 14.158V11a6.002 6.002 0 00-4-5.659V5a2 2 0 10-4 0v.341C7.67 6.165 6 8.388 6 11v3.159c0 .538-.214 1.055-.595 1.436L4 17h5m6 0v1a3 3 0 11-6 0v-1m6 0H9"/>
                            </svg>
                            <span>{{ $monitoringUnreadCount > 99 ? '99+' : $monitoringUnreadCount }}</span>
                            <span class="hidden sm:inline" style="color: color-mix(in srgb, var(--rs-warning) 70%, transparent);">Alert</span>
                        </a>
                        @endif

                        {{-- Kuota --}}
                        <div class="text-xs"
                             style="
                                 background: var(--rs-surface-3);
                                 border: 1px solid var(--rs-border);
                                 border-radius: var(--rs-r-sm);
                                 padding: 4px 10px;
                                 color: var(--rs-text-3);
                                 white-space: nowrap;
                             ">
                            @php
                                $maxScans = env('MAX_SCANS_PER_DAY_FREE', 10);
                                $usedScans = Auth::user()->scan_count_today;
                            @endphp
                            @if($maxScans <= 0)
                                <span>Tanpa batas</span>
                            @else
                                Pemindaian: <span class="font-semibold" style="color: var(--rs-text);">{{ $usedScans }}/{{ $maxScans }}</span>
                            @endif
                        </div>
                        @else
                        <a href="{{ route('masuk') }}" class="text-xs" style="color: var(--rs-red-400);">
                            Masuk untuk analisis
                        </a>
                        @endauth
                    </div>
                </div>
            </header>

            {{-- Flash messages --}}
            @if(session('success'))
            <div class="mx-4 sm:mx-6 mt-4" x-data="{ show: true }" x-show="show" x-transition>
                <div class="rs-flash rs-flash-success">
                    <svg class="w-4 h-4 shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M5 13l4 4L19 7"/>
                    </svg>
                    <span>{{ session('success') }}</span>
                    <button @click="show = false" class="ml-auto" style="color: var(--rs-success); opacity: 0.6; background: none; border: none; cursor: pointer;" aria-label="Tutup pesan">×</button>
                </div>
            </div>
            @endif

            @if(session('error'))
            <div class="mx-4 sm:mx-6 mt-4" x-data="{ show: true }" x-show="show" x-transition>
                <div class="rs-flash rs-flash-error">
                    <svg class="w-4 h-4 shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 9v2m0 4h.01m-6.938 4h13.856c1.54 0 2.502-1.667 1.732-3L13.732 4c-.77-1.333-2.694-1.333-3.464 0L3.34 16c-.77 1.333.192 3 1.732 3z"/>
                    </svg>
                    <span>{{ session('error') }}</span>
                    <button @click="show = false" class="ml-auto" style="color: var(--rs-danger); opacity: 0.6; background: none; border: none; cursor: pointer;" aria-label="Tutup pesan">×</button>
                </div>
            </div>
            @endif

            @if($errors->any())
            <div class="mx-4 sm:mx-6 mt-4">
                <div class="rs-flash rs-flash-error">
                    <svg class="w-4 h-4 shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 9v2m0 4h.01m-6.938 4h13.856c1.54 0 2.502-1.667 1.732-3L13.732 4c-.77-1.333-2.694-1.333-3.464 0L3.34 16c-.77 1.333.192 3 1.732 3z"/>
                    </svg>
                    <ul class="list-disc list-inside space-y-1">
                        @foreach($errors->all() as $error)
                        <li>{{ $error }}</li>
                        @endforeach
                    </ul>
                </div>
            </div>
            @endif

            {{-- Konten halaman --}}
            <div class="flex-1 p-4 sm:p-6">
                @yield('content')
            </div>

            {{-- Bar tab bawah (mobile only) --}}
            <nav class="sm:hidden fixed bottom-0 left-0 right-0 flex items-center justify-around"
                 style="
                     height: 56px;
                     background: var(--rs-surface-1);
                     border-top: 1px solid var(--rs-border-subtle);
                     z-index: var(--rs-z-sticky);
                     padding-bottom: env(safe-area-inset-bottom);
                 "
                 aria-label="Navigasi cepat">
                <a href="{{ route('dashboard') }}"
                   class="flex flex-col items-center gap-0.5 px-3 py-2 min-w-[44px] min-h-[44px] justify-center"
                   style="color: {{ request()->routeIs('dashboard') ? 'var(--rs-red-400)' : 'var(--rs-text-3)' }};"
                   aria-label="Beranda">
                    <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.5" d="M3 12l2-2m0 0l7-7 7 7M5 10v10a1 1 0 001 1h3m10-11l2 2m-2-2v10a1 1 0 01-1 1h-3m-6 0a1 1 0 001-1v-4a1 1 0 011-1h2a1 1 0 011 1v4a1 1 0 001 1m-6 0h6"/>
                    </svg>
                    <span class="text-[10px]">Beranda</span>
                </a>
                <a href="{{ route('analisis.url') }}"
                   class="flex flex-col items-center gap-0.5 px-3 py-2 min-w-[44px] min-h-[44px] justify-center"
                   style="color: {{ request()->routeIs('analisis.url*') ? 'var(--rs-red-400)' : 'var(--rs-text-3)' }};"
                   aria-label="Pindai">
                    <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.5" d="M21 21l-6-6m2-5a7 7 0 11-14 0 7 7 0 0114 0z"/>
                    </svg>
                    <span class="text-[10px]">Pindai</span>
                </a>
                <a href="{{ route('laporan.index') }}"
                   class="flex flex-col items-center gap-0.5 px-3 py-2 min-w-[44px] min-h-[44px] justify-center"
                   style="color: {{ request()->routeIs('laporan*') ? 'var(--rs-red-400)' : 'var(--rs-text-3)' }};"
                   aria-label="Riwayat">
                    <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.5" d="M9 5H7a2 2 0 00-2 2v12a2 2 0 002 2h10a2 2 0 002-2V7a2 2 0 00-2-2h-2M9 5a2 2 0 002 2h2a2 2 0 002-2M9 5a2 2 0 012-2h2a2 2 0 012 2"/>
                    </svg>
                    <span class="text-[10px]">Riwayat</span>
                </a>
                <a href="{{ route('temuan.index') }}"
                   class="flex flex-col items-center gap-0.5 px-3 py-2 min-w-[44px] min-h-[44px] justify-center"
                   style="color: {{ request()->routeIs('temuan*') ? 'var(--rs-red-400)' : 'var(--rs-text-3)' }};"
                   aria-label="Temuan">
                    <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.5" d="M9 12l2 2 4-4m5.618-4.016A11.955 11.955 0 0112 2.944a11.955 11.955 0 01-8.618 3.04A12.02 12.02 0 003 9c0 5.591 3.824 10.29 9 11.622 5.176-1.332 9-6.03 9-11.622 0-1.042-.133-2.052-.382-3.016z"/>
                    </svg>
                    <span class="text-[10px]">Temuan</span>
                </a>
                <button @click="sidebarOpen = true"
                        class="flex flex-col items-center gap-0.5 px-3 py-2 min-w-[44px] min-h-[44px] justify-center"
                        style="color: var(--rs-text-3); background: none; border: none; cursor: pointer;"
                        aria-label="Buka menu navigasi">
                    <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.5" d="M4 6h16M4 12h16M4 18h16"/>
                    </svg>
                    <span class="text-[10px]">Menu</span>
                </button>
            </nav>

            {{-- Spasi untuk bar tab bawah di mobile --}}
            <div class="sm:hidden h-14"></div>
        </main>
    </div>

    @include('chat-widget')

    <script defer src="https://cdn.jsdelivr.net/npm/alpinejs@3.x.x/dist/cdn.min.js"></script>
    <script src="https://cdnjs.cloudflare.com/ajax/libs/gsap/3.12.2/gsap.min.js"></script>
    <script src="{{ asset('js/magic-bento.js') }}"></script>

    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/highlight.js/11.9.0/styles/github-dark.min.css">
    <script src="https://cdnjs.cloudflare.com/ajax/libs/highlight.js/11.9.0/highlight.min.js"></script>
    <script src="https://cdnjs.cloudflare.com/ajax/libs/marked/9.1.6/marked.min.js"></script>
    <script src="https://cdnjs.cloudflare.com/ajax/libs/dompurify/3.0.6/purify.min.js"></script>

    <script src="{{ asset('js/markdown-renderer.js') }}"></script>
    <script src="{{ asset('js/chat-widget.js') }}"></script>

    @stack('scripts')

    {{-- Global Feature Help Modal --}}
    @include('components.feature-help-modal')

    {{-- Global Confirm Modal (mengganti window.confirm() native) --}}
    @include('components.confirm-modal')
</body>
</html>
