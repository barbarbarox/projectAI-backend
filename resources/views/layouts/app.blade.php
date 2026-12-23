<!DOCTYPE html>
<html lang="id" data-theme="dark">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0, viewport-fit=cover">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <meta name="theme-color" id="rs-meta-theme-color" content="#0E0C0D">
    <meta name="description" content="RedSim — Platform Penilaian Keamanan Sistem Berbasis AI">
    @hasSection('page_feature')
    <meta name="page-feature" content="@yield('page_feature')">
    @endif
    <title>@yield('title', 'RedSim — Platform Keamanan AI')</title>

    {{-- Inisialisasi Tema Tanpa Kedipan (Anti-FOUC) + Utilitas Warna Tunggal window.RsUi --}}
    <script>
        (function () {
            function getSavedMode() {
                try {
                    var v = localStorage.getItem('rs-theme');
                    if (v === 'light' || v === 'dark' || v === 'system') return v;
                } catch (e) {}
                return 'system';
            }

            function resolveTheme(mode) {
                if (mode === 'light' || mode === 'dark') return mode;
                try {
                    return window.matchMedia('(prefers-color-scheme: light)').matches ? 'light' : 'dark';
                } catch (e) {
                    return 'dark';
                }
            }

            function applyTheme(mode, withTransition) {
                var resolved = resolveTheme(mode);
                var root = document.documentElement;

                if (withTransition) {
                    root.classList.add('rs-theme-transitioning');
                    window.setTimeout(function () {
                        root.classList.remove('rs-theme-transitioning');
                    }, 170);
                }

                root.setAttribute('data-theme', resolved);
                root.setAttribute('data-theme-mode', mode);
                root.style.colorScheme = resolved;
                root.classList.toggle('dark', resolved === 'dark');
                root.classList.toggle('light', resolved === 'light');

                var meta = document.getElementById('rs-meta-theme-color');
                if (meta) {
                    meta.setAttribute('content', resolved === 'light' ? '#F6F3F3' : '#0E0C0D');
                }

                var hljsLink = document.getElementById('rs-hljs-theme');
                if (hljsLink) {
                    hljsLink.href = resolved === 'light'
                        ? 'https://cdnjs.cloudflare.com/ajax/libs/highlight.js/11.9.0/styles/github.min.css'
                        : 'https://cdnjs.cloudflare.com/ajax/libs/highlight.js/11.9.0/styles/github-dark.min.css';
                }

                try {
                    window.dispatchEvent(new CustomEvent('rs-theme-changed', {
                        detail: { mode: mode, resolved: resolved }
                    }));
                } catch (e) {}
            }

            var initialMode = getSavedMode();
            applyTheme(initialMode, false);

            window.RsTheme = {
                getMode: getSavedMode,
                getResolved: function () { return resolveTheme(getSavedMode()); },
                set: function (mode) {
                    if (mode !== 'light' && mode !== 'dark' && mode !== 'system') mode = 'system';
                    try { localStorage.setItem('rs-theme', mode); } catch (e) {}
                    applyTheme(mode, true);
                }
            };

            try {
                var mq = window.matchMedia('(prefers-color-scheme: light)');
                var listener = function () {
                    if (getSavedMode() === 'system') applyTheme('system', true);
                };
                if (mq.addEventListener) mq.addEventListener('change', listener);
            } catch (e) {}

            /* Satu Sumber Kebenaran Warna Data (window.RsUi) untuk Komponen JS/Alpine */
            window.RsUi = {
                getScoreTone: function (score) {
                    if (score === null || score === undefined || score === '' || isNaN(Number(score))) {
                        return { tone: 'neutral', band: 'none', color: 'var(--rs-text-3)', bg: 'var(--rs-surface-2)', border: 'var(--rs-border)', label: 'Belum ada data', icon: 'minus' };
                    }
                    var v = Math.max(0, Math.min(100, Number(score)));
                    if (v >= 90) return { tone: 'success', band: 'excellent', color: 'var(--rs-success)', bg: 'var(--rs-success-bg)', border: 'var(--rs-success-border)', label: 'Sangat baik', icon: 'shield-check' };
                    if (v >= 75) return { tone: 'success', band: 'good', color: 'var(--rs-success)', bg: 'var(--rs-success-bg)', border: 'var(--rs-success-border)', label: 'Baik', icon: 'check-circle' };
                    if (v >= 50) return { tone: 'warning', band: 'warning', color: 'var(--rs-warning)', bg: 'var(--rs-warning-bg)', border: 'var(--rs-warning-border)', label: 'Perlu perhatian', icon: 'circle-alert' };
                    if (v >= 25) return { tone: 'high', band: 'risk', color: 'var(--rs-sev-high)', bg: 'var(--rs-sev-high-bg)', border: 'var(--rs-sev-high-border)', label: 'Berisiko', icon: 'triangle-alert' };
                    return { tone: 'danger', band: 'critical', color: 'var(--rs-danger)', bg: 'var(--rs-danger-bg)', border: 'var(--rs-danger-border)', label: 'Kritis', icon: 'octagon-alert' };
                },
                getSeverityTone: function (sev) {
                    var k = String(sev || '').toLowerCase().trim();
                    if (k === 'kritis' || k === 'critical') return { tone: 'critical', color: 'var(--rs-sev-critical)', bg: 'var(--rs-sev-critical)', text: 'var(--rs-on-sev-critical)', border: 'var(--rs-sev-critical)', label: 'Kritis', icon: 'octagon-alert' };
                    if (k === 'tinggi' || k === 'high') return { tone: 'high', color: 'var(--rs-sev-high)', bg: 'var(--rs-sev-high-bg)', text: 'var(--rs-sev-high)', border: 'var(--rs-sev-high-border)', label: 'Tinggi', icon: 'triangle-alert' };
                    if (k === 'sedang' || k === 'medium') return { tone: 'medium', color: 'var(--rs-sev-medium)', bg: 'var(--rs-sev-medium-bg)', text: 'var(--rs-sev-medium)', border: 'var(--rs-sev-medium-border)', label: 'Sedang', icon: 'circle-alert' };
                    if (k === 'rendah' || k === 'low') return { tone: 'low', color: 'var(--rs-sev-low)', bg: 'var(--rs-sev-low-bg)', text: 'var(--rs-sev-low)', border: 'var(--rs-sev-low-border)', label: 'Rendah', icon: 'shield-check' };
                    return { tone: 'info', color: 'var(--rs-sev-info)', bg: 'var(--rs-sev-info-bg)', text: 'var(--rs-sev-info)', border: 'var(--rs-sev-info-border)', label: 'Info', icon: 'info' };
                },
                getStatusTone: function (st) {
                    var k = String(st || '').toLowerCase().trim();
                    if (['selesai','completed','resolved','closed','aman','clean','valid','active','aktif','ok','online','available','connected','terhubung','verified'].indexOf(k) !== -1) {
                        return { tone: 'success', color: 'var(--rs-success)', bg: 'var(--rs-success-bg)', border: 'var(--rs-success-border)', label: k === 'available' ? 'Tersedia' : (k === 'terhubung' || k === 'connected' ? 'Terhubung' : 'Aktif'), icon: 'check-circle' };
                    }
                    if (['berjalan','running','memproses','processing','scanning','checking','memeriksa'].indexOf(k) !== -1) {
                        return { tone: 'info', color: 'var(--rs-info)', bg: 'var(--rs-info-bg)', border: 'var(--rs-info-border)', label: 'Berjalan', icon: 'loader' };
                    }
                    if (['sebagian','partial','mencurigakan','suspicious','self_signed','warning','peringatan','menunggu','investigating','dalam_penanganan','baru','open'].indexOf(k) !== -1) {
                        return { tone: 'warning', color: 'var(--rs-warning)', bg: 'var(--rs-warning-bg)', border: 'var(--rs-warning-border)', label: 'Perlu perhatian', icon: 'circle-alert' };
                    }
                    if (['gagal','failed','error','berbahaya','malicious','defaced','expired','tidak_https','offline','disconnected','terputus','unavailable'].indexOf(k) !== -1) {
                        return { tone: 'danger', color: 'var(--rs-danger)', bg: 'var(--rs-danger-bg)', border: 'var(--rs-danger-border)', label: 'Gagal', icon: 'octagon-alert' };
                    }
                    return { tone: 'neutral', color: 'var(--rs-text-3)', bg: 'var(--rs-surface-2)', border: 'var(--rs-border)', label: st || 'Netral', icon: 'minus' };
                },
                getCountTone: function (count, negativeSeverity) {
                    var n = Number(count || 0);
                    if (n <= 0) {
                        return { tone: 'safe', color: 'var(--rs-text)', subColor: 'var(--rs-success)', bg: 'var(--rs-surface-1)', border: 'var(--rs-border-subtle)', label: 'Aman · Tidak ada', has_issue: false };
                    }
                    if (negativeSeverity === 'warning') {
                        return { tone: 'warning', color: 'var(--rs-warning)', subColor: 'var(--rs-warning)', bg: 'var(--rs-warning-bg)', border: 'var(--rs-warning-border)', label: 'Perlu perhatian', has_issue: true };
                    }
                    return { tone: 'danger', color: 'var(--rs-danger)', subColor: 'var(--rs-danger)', bg: 'var(--rs-danger-bg)', border: 'var(--rs-danger-border)', label: 'Perlu tindakan', has_issue: true };
                },
                getTrendTone: function (delta, higherIsBetter) {
                    var d = Number(delta || 0);
                    var hib = higherIsBetter !== false;
                    if (d === 0) return { tone: 'neutral', color: 'var(--rs-text-3)', bg: 'var(--rs-surface-2)', label: 'Stabil', arrow: 'flat' };
                    var good = (d > 0 && hib) || (d < 0 && !hib);
                    return {
                        tone: good ? 'success' : 'danger',
                        color: good ? 'var(--rs-success)' : 'var(--rs-danger)',
                        bg: good ? 'var(--rs-success-bg)' : 'var(--rs-danger-bg)',
                        label: good ? 'Membaik' : 'Memburuk',
                        arrow: d > 0 ? 'up' : 'down'
                    };
                }
            };
            try {
                if (localStorage.getItem('rs-sidebar-collapsed') === '1') {
                    document.documentElement.classList.add('rs-sb-collapsed');
                }
            } catch (e) {}
        })();
    </script>

    <link rel="stylesheet" href="{{ asset('css/magic-bento.css') }}">
    <link rel="stylesheet" href="{{ asset('css/branched-menu.css') }}">
    @vite(['resources/css/app.css', 'resources/js/app.js'])
    <style>
        [x-cloak] { display: none !important; }

        /* ═══════════════════════════════════════════════════════════
           ADAPTIVE APP SHELL & SIDEBAR (Mobile-First, Anti-FOUC)
           xs-sm (<768px)      : Drawer kiri (overlay, swipe, dvh, safe-area)
           md-lg (768-1279px)  : Rail ikon 72px + buka penuh 272px sbg overlay
           xl+ (>=1280px)      : Penuh 272px, dapat diciutkan ke rail 72px
           Lanskap pendek (<500px tinggi): Topbar 48px, drawer kiri, tanpa tabbar
           ═══════════════════════════════════════════════════════════ */
        html.rs-drawer-lock,
        html.rs-drawer-lock body {
            overflow: hidden !important;
            overscroll-behavior: none;
        }

        #rs-sidebar-backdrop {
            position: fixed;
            inset: 0;
            background: rgba(0, 0, 0, 0.58);
            z-index: 65;
            touch-action: none;
        }

        #sidebar {
            position: fixed;
            left: 0;
            top: 0;
            bottom: 0;
            height: 100vh;
            height: 100dvh;
            max-height: 100dvh;
            width: min(284px, calc(100vw - 48px));
            background: var(--rs-surface-1);
            border-right: 1px solid var(--rs-border-subtle);
            display: flex;
            flex-direction: column;
            z-index: 70;
            transform: translateX(-105%);
            transition: transform var(--rs-dur-slow) var(--rs-ease),
                        width var(--rs-dur-base) var(--rs-ease),
                        box-shadow var(--rs-dur-base) var(--rs-ease);
            will-change: transform, width;
            box-sizing: border-box;
        }

        #sidebar[data-dragging="true"] {
            transition: none !important;
        }

        #sidebar[data-drawer-open="true"] {
            transform: translateX(0);
            box-shadow: var(--rs-shadow-overlay);
        }

        #sidebar-header {
            flex-shrink: 0;
            display: flex;
            align-items: center;
            justify-content: space-between;
            gap: 8px;
            min-height: 56px;
            padding: max(10px, env(safe-area-inset-top, 0px)) 14px 10px max(16px, env(safe-area-inset-left, 0px));
            border-bottom: 1px solid var(--rs-border-subtle);
        }

        #sidebar-nav-scroll {
            flex: 1 1 0%;
            min-height: 0;
            padding: 10px 10px;
            overflow-y: auto;
            overflow-x: hidden;
            overscroll-behavior: contain;
            -webkit-overflow-scrolling: touch;
        }

        #sidebar-footer {
            flex-shrink: 0;
            padding: 10px 12px max(12px, env(safe-area-inset-bottom, 0px)) max(12px, env(safe-area-inset-left, 0px));
            border-top: 1px solid var(--rs-border-subtle);
            background: var(--rs-surface-1);
        }

        #main-content {
            margin-left: 0;
            min-height: 100vh;
            min-height: 100dvh;
            transition: margin-left var(--rs-dur-base) var(--rs-ease);
        }

        #rs-topbar {
            height: 56px;
            padding-top: env(safe-area-inset-top, 0px);
            background: var(--rs-surface-1);
            border-bottom: 1px solid var(--rs-border-subtle);
            z-index: 30;
            display: flex;
            align-items: center;
        }

        .rs-icon-tap {
            display: inline-flex;
            align-items: center;
            justify-content: center;
            width: 36px;
            height: 36px;
            border-radius: var(--rs-r-sm);
            color: var(--rs-text-2);
            background: transparent;
            border: 1px solid transparent;
            cursor: pointer;
            flex-shrink: 0;
            -webkit-tap-highlight-color: transparent;
            touch-action: manipulation;
            transition: background var(--rs-dur-fast), color var(--rs-dur-fast), border-color var(--rs-dur-fast);
        }
        @media (hover: hover) and (pointer: fine) {
            .rs-icon-tap:hover {
                background: var(--rs-surface-2);
                color: var(--rs-text);
            }
        }
        @media (pointer: coarse) {
            .rs-icon-tap {
                width: 44px;
                height: 44px;
            }
            .rs-sidebar-user-btn {
                min-height: 48px;
            }
            .rs-theme-pill-btn {
                min-height: 38px;
            }
        }

        /* ── Tablet & Laptop Kecil (768px - 1279px, tinggi normal) ── */
        @media (min-width: 768px) and (max-width: 1279px) and (min-height: 501px) {
            #sidebar {
                width: 72px;
                transform: translateX(0);
                z-index: 35;
                box-shadow: none;
            }
            #sidebar[data-expanded-overlay="true"] {
                width: 272px;
                z-index: 70;
                box-shadow: var(--rs-shadow-overlay);
            }
            #main-content {
                margin-left: 72px;
            }
        }

        /* ── Desktop & Layar Lebar (>= 1280px, tinggi normal) ── */
        @media (min-width: 1280px) and (min-height: 501px) {
            #sidebar {
                width: 272px;
                transform: translateX(0);
                z-index: 35;
                box-shadow: none;
            }
            #main-content {
                margin-left: 272px;
            }
            html.rs-sb-collapsed #sidebar {
                width: 72px;
            }
            html.rs-sb-collapsed #main-content {
                margin-left: 72px;
            }
        }

        /* ── Penyesuaian elemen internal saat Sidebar dalam mode Rail 72px (termasuk pra-Alpine anti-FOUC) ── */
        #sidebar[data-rail="true"] #sidebar-header {
            justify-content: center;
            padding-left: 8px;
            padding-right: 8px;
        }
        #sidebar[data-rail="true"] .rs-brand-label,
        #sidebar[data-rail="true"] .rs-user-meta,
        #sidebar[data-rail="true"] .rs-mobile-drawer-meta {
            display: none !important;
        }
        @media (min-width: 768px) and (max-width: 1279px) and (min-height: 501px) {
            #sidebar:not([data-expanded-overlay="true"]) #sidebar-header {
                justify-content: center;
                padding-left: 8px;
                padding-right: 8px;
            }
            #sidebar:not([data-expanded-overlay="true"]) .rs-brand-label,
            #sidebar:not([data-expanded-overlay="true"]) .rs-user-meta {
                display: none !important;
            }
        }
        @media (min-width: 1280px) and (min-height: 501px) {
            html.rs-sb-collapsed #sidebar .rs-brand-label,
            html.rs-sb-collapsed #sidebar .rs-user-meta {
                display: none !important;
            }
        }
        #sidebar[data-rail="true"] #sidebar-nav-scroll {
            padding: 10px 6px;
        }
        #sidebar[data-rail="true"] #sidebar-footer {
            padding-left: 8px;
            padding-right: 8px;
            overflow: visible;
        }
        #sidebar[data-rail="true"] .rs-sidebar-user-btn {
            justify-content: center;
            padding: 6px;
        }
        #sidebar[data-rail="true"] .rs-user-dropdown {
            left: 8px !important;
            right: auto !important;
            width: 236px;
        }

        /* ── Bar Tab Bawah Ponsel (< 768px) ── */
        .rs-mobile-tabbar {
            position: fixed;
            bottom: 0;
            left: 0;
            right: 0;
            min-height: 56px;
            padding-bottom: env(safe-area-inset-bottom, 0px);
            padding-left: env(safe-area-inset-left, 0px);
            padding-right: env(safe-area-inset-right, 0px);
            background: var(--rs-surface-1);
            border-top: 1px solid var(--rs-border-subtle);
            z-index: 30;
            display: flex;
            align-items: center;
            justify-content: space-around;
        }
        .rs-mobile-tabbar-spacer {
            height: calc(60px + env(safe-area-inset-bottom, 0px));
            flex-shrink: 0;
        }
        @media (min-width: 768px) {
            .rs-mobile-tabbar,
            .rs-mobile-tabbar-spacer {
                display: none !important;
            }
        }

        /* ── Ponsel Lanskap (tinggi <= 500px): topbar 48px, tabbar disembunyikan, sidebar drawer ── */
        @media (max-height: 500px) and (max-width: 1279px) {
            #rs-topbar {
                height: 48px;
            }
            #sidebar-header {
                min-height: 48px;
                padding-top: 6px;
                padding-bottom: 6px;
            }
            .rs-mobile-tabbar,
            .rs-mobile-tabbar-spacer {
                display: none !important;
            }
        }

        /* ── Tooltip mengambang untuk mode Rail 72px (tidak terpotong overflow) ── */
        #rs-rail-tooltip {
            position: fixed;
            left: 80px;
            top: 0;
            transform: translateY(-50%);
            padding: 5px 10px;
            border-radius: var(--rs-r-sm);
            background: var(--rs-surface-3);
            color: var(--rs-text);
            border: 1px solid var(--rs-border-strong);
            box-shadow: var(--rs-shadow-overlay);
            font-size: 12px;
            font-weight: 500;
            white-space: nowrap;
            pointer-events: none;
            z-index: 80;
            opacity: 0;
            visibility: hidden;
            transition: opacity 120ms ease;
        }
        #rs-rail-tooltip[data-visible="true"] {
            opacity: 1;
            visibility: visible;
        }

        @media (prefers-reduced-motion: reduce) {
            #sidebar, #main-content, #rs-rail-tooltip {
                transition: none !important;
            }
        }
    </style>
    @stack('styles')
</head>
@php
    $shellMaxScans = (int) env('MAX_SCANS_PER_DAY_FREE', 10);
    $shellUsedScans = Auth::check() ? (int) (Auth::user()->scan_count_today ?? 0) : 0;
    $shellUnreadAlerts = Auth::check()
        ? \App\Models\WebsiteIntegrityAlert::query()
            ->where('user_id', Auth::id())
            ->where('is_read', false)
            ->where('alert_type', '!=', 'clean')
            ->count()
        : 0;
@endphp
<body class="min-h-screen antialiased"
    x-data="rsAppShell()"
    @rs-theme-changed.window="
        themeMode = $event.detail.mode;
        themeResolved = $event.detail.resolved;
    "
    @rs-nav-click.window="closeDrawer()"
    @keydown.escape.window="if (isOverlayOpen) { closeDrawer(true); }"
    @resize.window="handleResize()"
    @touchstart.window.passive="handleEdgeTouchStart($event)"
    @touchmove.window.passive="handleEdgeTouchMove($event)"
    @touchend.window.passive="handleEdgeTouchEnd()">

    {{-- Skip link aksesibilitas --}}
    <a href="#main-content" class="rs-skip-link">Lewati ke konten</a>

    {{-- Tooltip mengambang khusus ikon Rail 72px --}}
    <div id="rs-rail-tooltip" role="tooltip" aria-hidden="true"></div>

    <div class="flex min-h-screen">

        {{-- ══════════════ SIDEBAR & OVERLAY DRAWER ══════════════ --}}
        <div id="rs-sidebar-backdrop"
             x-show="isOverlayOpen"
             x-transition:enter="transition-opacity ease-out duration-200"
             x-transition:enter-start="opacity-0"
             x-transition:enter-end="opacity-100"
             x-transition:leave="transition-opacity ease-in duration-150"
             x-transition:leave-start="opacity-100"
             x-transition:leave-end="opacity-0"
             @click="closeDrawer(true)"
             aria-hidden="true"
             x-cloak></div>

        <aside
            id="sidebar"
            x-ref="sidebarEl"
            :data-rail="isRail ? 'true' : null"
            :data-drawer-open="(isMobile && drawerOpen) ? 'true' : null"
            :data-expanded-overlay="(isTablet && drawerOpen) ? 'true' : null"
            :data-dragging="isDragging ? 'true' : null"
            :style="dragStyle"
            @touchstart.passive="handleSidebarTouchStart($event)"
            @touchmove.passive="handleSidebarTouchMove($event)"
            @touchend.passive="handleSidebarTouchEnd()"
            @touchcancel.passive="handleSidebarTouchEnd()"
            aria-label="Navigasi utama">

            {{-- Header Logo & Tombol Tutup Drawer --}}
            <div id="sidebar-header">
                <a href="{{ Auth::check() ? route('dashboard') : route('beranda') }}"
                   class="flex items-center gap-3 no-underline min-w-0"
                   title="RedSim — Beranda">
                    <img src="{{ asset('logo-redsim1:1.svg') }}" alt="Logo RedSim" class="w-8 h-8 rounded-lg object-contain flex-shrink-0">
                    <span class="rs-brand-label text-base font-semibold truncate" style="color: var(--rs-text); letter-spacing: -0.01em;">RedSim</span>
                </a>
                <button x-show="isOverlayOpen"
                        @click="closeDrawer(true)"
                        type="button"
                        class="rs-icon-tap"
                        aria-label="Tutup menu navigasi"
                        x-cloak>
                    <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.75" d="M6 18L18 6M6 6l12 12"/>
                    </svg>
                </button>
            </div>

            {{-- Navigasi Scrollable --}}
            <div id="sidebar-nav-scroll">
                <x-branched-menu />
            </div>

            {{-- Ringkasan Status Cepat (khusus drawer ponsel, karena chip topbar disembunyikan di layar kecil) --}}
            @auth
            <div x-show="isMobile"
                 class="rs-mobile-drawer-meta px-3 py-2.5 flex items-center justify-between gap-2 text-xs"
                 style="border-top: 1px solid var(--rs-border-subtle); background: var(--rs-surface-2);"
                 x-cloak>
                <a href="{{ route('profile.ai') }}"
                   @click="closeDrawer()"
                   class="inline-flex items-center gap-1.5 no-underline font-medium min-w-0"
                   style="color: {{ !empty($hasUserAiConfig) ? 'var(--rs-text-2)' : 'var(--rs-warning)' }};">
                    <span class="w-2 h-2 rounded-full flex-shrink-0"
                          style="background: {{ !empty($hasUserAiConfig) ? 'var(--rs-success)' : 'var(--rs-warning)' }};"
                          aria-hidden="true"></span>
                    <span class="truncate">{{ !empty($hasUserAiConfig) ? 'AI Terhubung' : 'Atur Model AI' }}</span>
                </a>
                <span class="rs-tabular flex-shrink-0" style="color: var(--rs-text-3);">
                    @if($shellMaxScans <= 0)
                        Tanpa batas
                    @else
                        Kuota: <strong style="color: var(--rs-text);">{{ $shellUsedScans }}/{{ $shellMaxScans }}</strong>
                    @endif
                </span>
            </div>
            @endauth

            {{-- Kartu Pengguna & Pemilih Tema (Footer Sidebar) --}}
            <div id="sidebar-footer">
                @auth
                <div x-data="{ menuOpen: false }"
                     @keydown.escape.window="if (menuOpen) { menuOpen = false; $refs.userMenuBtn && $refs.userMenuBtn.focus(); }"
                     class="relative">
                    <button
                        x-ref="userMenuBtn"
                        type="button"
                        @click="menuOpen = !menuOpen"
                        class="rs-sidebar-user-btn w-full flex items-center gap-3 px-2.5 py-2 rounded-lg text-left"
                        style="border-radius: var(--rs-r-sm); background: transparent; border: none; cursor: pointer; transition: background var(--rs-dur-fast);"
                        :style="menuOpen ? 'background: var(--rs-surface-2)' : ''"
                        title="{{ Auth::user()->name }}"
                        @mouseenter="$el.style.background = 'var(--rs-surface-2)'"
                        @mouseleave="if (!menuOpen) $el.style.background = 'transparent'"
                        aria-haspopup="menu"
                        :aria-expanded="menuOpen ? 'true' : 'false'">
                        {{-- Avatar (Netral, bukan merah) --}}
                        @if(Auth::user()->avatar)
                        <img src="{{ Auth::user()->avatar }}"
                             class="w-8 h-8 rounded-full object-cover flex-shrink-0"
                             style="border: 1px solid var(--rs-border);"
                             alt="Avatar {{ Auth::user()->name }}"
                             referrerpolicy="no-referrer">
                        @else
                        <div class="w-8 h-8 rounded-full flex items-center justify-center text-xs font-semibold flex-shrink-0"
                             style="background: var(--rs-surface-3); color: var(--rs-text); border: 1px solid var(--rs-border-strong);">
                            {{ mb_strtoupper(mb_substr(Auth::user()->name, 0, 1)) }}
                        </div>
                        @endif
                        <div class="rs-user-meta flex-1 min-w-0">
                            <p class="text-sm font-medium truncate" style="color: var(--rs-text);">{{ Auth::user()->name }}</p>
                            @if((Auth::user()->tier ?? '') === 'admin' || (Auth::user()->is_admin ?? false))
                            <span class="text-[11px]" style="color: var(--rs-text-3); border: 1px solid var(--rs-border); border-radius: var(--rs-r-xs); padding: 0 5px;">Admin</span>
                            @else
                            <p class="text-xs truncate" style="color: var(--rs-text-3);">Pengguna</p>
                            @endif
                        </div>
                        <svg class="rs-user-meta w-4 h-4 flex-shrink-0 transition-transform duration-150"
                             :class="menuOpen ? 'rotate-180' : ''"
                             style="color: var(--rs-text-3);" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.75" d="M19 9l-7 7-7-7"/>
                        </svg>
                    </button>

                    {{-- Menu dropdown user (Opaque surface-3, keyboard accessible, tidak terpotong pada mode rail 72px) --}}
                    <div x-show="menuOpen"
                         x-transition:enter="transition ease-out duration-100"
                         x-transition:enter-start="opacity-0 scale-95"
                         x-transition:enter-end="opacity-100 scale-100"
                         x-transition:leave="transition ease-in duration-75"
                         x-transition:leave-start="opacity-100 scale-100"
                         x-transition:leave-end="opacity-0 scale-95"
                         @click.outside="menuOpen = false"
                         role="menu"
                         class="rs-dropdown-panel rs-user-dropdown absolute bottom-full left-0 right-0 mb-1.5"
                         x-cloak>

                        {{-- Pemilih Tema Cepat di dalam Menu Pengguna / Drawer --}}
                        <div class="px-2.5 py-1.5" style="border-bottom: 1px solid var(--rs-border-subtle);">
                            <p class="text-[11px] font-medium mb-1.5" style="color: var(--rs-text-3);">Tema tampilan</p>
                            <div class="grid grid-cols-3 gap-1">
                                <button type="button" @click="setTheme('light')"
                                        class="rs-theme-pill-btn px-2 py-1.5 text-xs rounded flex items-center justify-center gap-1 cursor-pointer"
                                        :style="themeMode === 'light' ? 'background: var(--rs-surface-1); color: var(--rs-text); border: 1px solid var(--rs-border-strong); font-weight: 600;' : 'background: transparent; color: var(--rs-text-2); border: 1px solid transparent;'">
                                    <span>Terang</span>
                                    <span x-show="themeMode === 'light'" aria-hidden="true">✓</span>
                                </button>
                                <button type="button" @click="setTheme('dark')"
                                        class="rs-theme-pill-btn px-2 py-1.5 text-xs rounded flex items-center justify-center gap-1 cursor-pointer"
                                        :style="themeMode === 'dark' ? 'background: var(--rs-surface-1); color: var(--rs-text); border: 1px solid var(--rs-border-strong); font-weight: 600;' : 'background: transparent; color: var(--rs-text-2); border: 1px solid transparent;'">
                                    <span>Gelap</span>
                                    <span x-show="themeMode === 'dark'" aria-hidden="true">✓</span>
                                </button>
                                <button type="button" @click="setTheme('system')"
                                        class="rs-theme-pill-btn px-2 py-1.5 text-xs rounded flex items-center justify-center gap-1 cursor-pointer"
                                        :style="themeMode === 'system' ? 'background: var(--rs-surface-1); color: var(--rs-text); border: 1px solid var(--rs-border-strong); font-weight: 600;' : 'background: transparent; color: var(--rs-text-2); border: 1px solid transparent;'">
                                    <span>Sistem</span>
                                    <span x-show="themeMode === 'system'" aria-hidden="true">✓</span>
                                </button>
                            </div>
                        </div>

                        <a href="{{ route('profile.edit') }}"
                           @click="menuOpen = false; closeDrawer()"
                           role="menuitem"
                           class="rs-dropdown-item mt-1 no-underline">
                            <span class="flex items-center gap-2.5">
                                <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true">
                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.5" d="M16 7a4 4 0 11-8 0 4 4 0 018 0zM12 14a7 7 0 00-7 7h14a7 7 0 00-7-7z"/>
                                </svg>
                                <span>Edit profil</span>
                            </span>
                        </a>
                        <form method="POST" action="{{ route('keluar') }}">
                            @csrf
                            <button type="submit"
                                    role="menuitem"
                                    class="rs-dropdown-item w-full">
                                <span class="flex items-center gap-2.5">
                                    <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true">
                                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.5" d="M17 16l4-4m0 0l-4-4m4 4H7m6 4v1a3 3 0 01-3 3H6a3 3 0 01-3-3V7a3 3 0 013-3h4a3 3 0 013 3v1"/>
                                    </svg>
                                    <span>Keluar</span>
                                </span>
                            </button>
                        </form>
                    </div>
                </div>
                @else
                <div class="rs-user-meta flex flex-col gap-2">
                    <a href="{{ route('masuk') }}" class="btn-secondary w-full justify-center">Masuk</a>
                    <a href="{{ route('daftar') }}" class="btn-primary w-full justify-center">Daftar gratis</a>
                </div>
                @endauth
            </div>
        </aside>

        {{-- ══════════════ KONTEN UTAMA ══════════════ --}}
        <main id="main-content" class="flex-1 flex flex-col min-w-0">

            {{-- Topbar (sticky) --}}
            <header id="rs-topbar" class="sticky top-0 px-3 sm:px-6">
                <div class="flex items-center justify-between w-full gap-2 sm:gap-3">

                    {{-- Kiri: toggle + breadcrumb --}}
                    <div class="flex items-center gap-2 sm:gap-3 min-w-0">
                        <button x-ref="sidebarToggleBtn"
                                @click="toggleSidebar()"
                                type="button"
                                class="rs-icon-tap"
                                :aria-label="sidebarOpen ? 'Ciutkan atau tutup navigasi' : 'Buka navigasi'"
                                :aria-expanded="sidebarOpen ? 'true' : 'false'"
                                aria-controls="sidebar">
                            <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.6" d="M4 6h16M4 12h16M4 18h16"/>
                            </svg>
                        </button>

                        {{-- Breadcrumb --}}
                        <nav aria-label="Breadcrumb" class="min-w-0">
                            <p class="text-sm truncate font-medium" style="color: var(--rs-text-2);">@yield('breadcrumb', 'Beranda')</p>
                        </nav>
                    </div>

                    {{-- Kanan: status, toggle tema & aksi --}}
                    <div class="flex items-center gap-2 flex-shrink-0">

                        {{-- Tombol Panduan --}}
                        @hasSection('page_feature')
                        @php $pf = trim(\Illuminate\Support\Facades\View::yieldContent('page_feature')); @endphp
                        @if($pf && $pf !== 'welcome')
                        <button data-feature="{{ $pf }}"
                                type="button"
                                onclick="window.dispatchEvent(new CustomEvent('open-help', { detail: { feature: this.dataset.feature } }))"
                                class="btn-ghost"
                                style="height: 34px; padding: 0 10px; font-size: 12px;"
                                aria-label="Buka panduan halaman ini">
                            <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.75" d="M8.228 9c.549-1.165 2.03-2 3.772-2 2.21 0 4 1.343 4 3 0 1.4-1.278 2.575-3.006 2.907-.542.104-.994.54-.994 1.093m0 3h.01M21 12a9 9 0 11-18 0 9 9 0 0118 0z"/>
                            </svg>
                            <span class="hidden sm:inline">Panduan</span>
                        </button>
                        @endif
                        @endif

                        {{-- ── TOGGLE MODE GELAP / TERANG / IKUTI SISTEM ── --}}
                        <div x-data="{ themeOpen: false }"
                             @keydown.escape.window="if (themeOpen) { themeOpen = false; $refs.themeBtn && $refs.themeBtn.focus(); }"
                             class="relative">
                            <button x-ref="themeBtn"
                                    type="button"
                                    @click="themeOpen = !themeOpen"
                                    class="flex items-center gap-1.5 text-xs"
                                    style="
                                        height: 34px;
                                        padding: 0 10px;
                                        background: var(--rs-surface-3);
                                        border: 1px solid var(--rs-border);
                                        border-radius: var(--rs-r-sm);
                                        color: var(--rs-text-2);
                                        cursor: pointer;
                                    "
                                    aria-label="Ubah tema"
                                    aria-haspopup="menu"
                                    :aria-expanded="themeOpen"
                                    title="Ubah tema (Terang / Gelap / Ikuti sistem)">
                                {{-- Ikon Matahari (saat terang) --}}
                                <svg x-show="themeResolved === 'light'" class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true">
                                    <circle cx="12" cy="12" r="4" stroke-width="1.75"/>
                                    <path stroke-linecap="round" stroke-width="1.75" d="M12 2v2m0 16v2M4.93 4.93l1.41 1.41m11.32 11.32l1.41 1.41M2 12h2m16 0h2M4.93 19.07l1.41-1.41m11.32-11.32l1.41-1.41"/>
                                </svg>
                                {{-- Ikon Bulan (saat gelap) --}}
                                <svg x-show="themeResolved !== 'light'" class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true">
                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.75" d="M21 12.79A9 9 0 1111.21 3 7 7 0 0021 12.79z"/>
                                </svg>
                                <span class="hidden md:inline" x-text="themeMode === 'light' ? 'Terang' : (themeMode === 'dark' ? 'Gelap' : 'Sistem')"></span>
                                <svg class="w-3.5 h-3.5 transition-transform duration-150"
                                     :class="themeOpen ? 'rotate-180' : ''"
                                     fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true">
                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.75" d="M19 9l-7 7-7-7"/>
                                </svg>
                            </button>

                            {{-- Menu Opaque 3 Pilihan Tema --}}
                            <div x-show="themeOpen"
                                 x-transition:enter="transition ease-out duration-100"
                                 x-transition:enter-start="opacity-0 scale-95"
                                 x-transition:enter-end="opacity-100 scale-100"
                                 x-transition:leave="transition ease-in duration-75"
                                 x-transition:leave-start="opacity-100 scale-100"
                                 x-transition:leave-end="opacity-0 scale-95"
                                 @click.outside="themeOpen = false"
                                 role="menu"
                                 aria-label="Pilihan tema tampilan"
                                 class="rs-dropdown-panel absolute right-0 mt-1.5 w-44"
                                 x-cloak>
                                <button type="button"
                                        role="menuitemradio"
                                        :aria-checked="themeMode === 'light'"
                                        :aria-selected="themeMode === 'light'"
                                        @click="setTheme('light'); themeOpen = false"
                                        class="rs-dropdown-item">
                                    <span class="flex items-center gap-2.5">
                                        <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true">
                                            <circle cx="12" cy="12" r="4" stroke-width="1.75"/>
                                            <path stroke-linecap="round" stroke-width="1.75" d="M12 2v2m0 16v2M4.93 4.93l1.41 1.41m11.32 11.32l1.41 1.41M2 12h2m16 0h2M4.93 19.07l1.41-1.41m11.32-11.32l1.41-1.41"/>
                                        </svg>
                                        <span>Terang</span>
                                    </span>
                                    <svg x-show="themeMode === 'light'" class="w-4 h-4" style="color: var(--rs-text);" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true">
                                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M5 13l4 4L19 7"/>
                                    </svg>
                                </button>
                                <button type="button"
                                        role="menuitemradio"
                                        :aria-checked="themeMode === 'dark'"
                                        :aria-selected="themeMode === 'dark'"
                                        @click="setTheme('dark'); themeOpen = false"
                                        class="rs-dropdown-item">
                                    <span class="flex items-center gap-2.5">
                                        <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true">
                                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.75" d="M21 12.79A9 9 0 1111.21 3 7 7 0 0021 12.79z"/>
                                        </svg>
                                        <span>Gelap</span>
                                    </span>
                                    <svg x-show="themeMode === 'dark'" class="w-4 h-4" style="color: var(--rs-text);" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true">
                                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M5 13l4 4L19 7"/>
                                    </svg>
                                </button>
                                <button type="button"
                                        role="menuitemradio"
                                        :aria-checked="themeMode === 'system'"
                                        :aria-selected="themeMode === 'system'"
                                        @click="setTheme('system'); themeOpen = false"
                                        class="rs-dropdown-item">
                                    <span class="flex items-center gap-2.5">
                                        <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true">
                                            <rect x="2" y="3" width="20" height="14" rx="2" stroke-width="1.75"/>
                                            <path stroke-linecap="round" stroke-width="1.75" d="M8 21h8m-4-4v4"/>
                                        </svg>
                                        <span>Ikuti sistem</span>
                                    </span>
                                    <svg x-show="themeMode === 'system'" class="w-4 h-4" style="color: var(--rs-text);" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true">
                                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M5 13l4 4L19 7"/>
                                    </svg>
                                </button>
                            </div>
                        </div>

                        {{-- Indikator AI (Hijau saat terhubung, Amber saat belum diatur) --}}
                        @auth
                        <a href="{{ route('profile.ai') }}"
                           class="hidden sm:flex items-center gap-2 text-xs font-medium"
                           style="
                               height: 34px;
                               background: {{ !empty($hasUserAiConfig) ? 'var(--rs-surface-3)' : 'var(--rs-warning-bg)' }};
                               border: 1px solid {{ !empty($hasUserAiConfig) ? 'var(--rs-border)' : 'var(--rs-warning-border)' }};
                               border-radius: var(--rs-r-sm);
                               padding: 0 10px;
                               color: {{ !empty($hasUserAiConfig) ? 'var(--rs-text-2)' : 'var(--rs-warning)' }};
                               text-decoration: none;
                           "
                           title="{{ !empty($hasUserAiConfig) ? 'Status AI: Terhubung — klik untuk kelola model' : 'Model AI belum diatur — klik untuk menghubungkan' }}">
                            <span class="w-2 h-2 rounded-full flex-shrink-0"
                                  style="background: {{ !empty($hasUserAiConfig) ? 'var(--rs-success)' : 'var(--rs-warning)' }};"
                                  aria-hidden="true"></span>
                            <span class="hidden md:inline" style="color: {{ !empty($hasUserAiConfig) ? 'var(--rs-text-2)' : 'var(--rs-warning)' }};">
                                {{ !empty($hasUserAiConfig) ? 'AI Terhubung' : 'Atur Model AI' }}
                            </span>
                        </a>

                        {{-- Alert monitoring --}}
                        @if($shellUnreadAlerts > 0)
                        <a href="{{ route('monitoring.alerts') }}"
                           class="relative flex items-center gap-1.5 text-xs font-medium"
                           style="
                               height: 34px;
                               background: var(--rs-warning-bg);
                               border: 1px solid var(--rs-warning-border);
                               border-radius: var(--rs-r-sm);
                               padding: 0 10px;
                               color: var(--rs-warning);
                               text-decoration: none;
                           "
                           aria-label="{{ $shellUnreadAlerts }} alert monitoring belum dibaca">
                            <svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 17h5l-1.405-1.405A2.032 2.032 0 0118 14.158V11a6.002 6.002 0 00-4-5.659V5a2 2 0 10-4 0v.341C7.67 6.165 6 8.388 6 11v3.159c0 .538-.214 1.055-.595 1.436L4 17h5m6 0v1a3 3 0 11-6 0v-1m6 0H9"/>
                            </svg>
                            <span>{{ $shellUnreadAlerts > 99 ? '99+' : $shellUnreadAlerts }}</span>
                            <span class="hidden sm:inline">Alert</span>
                        </a>
                        @endif

                        {{-- Kuota --}}
                        <div class="hidden sm:flex items-center text-xs"
                             style="
                                 height: 34px;
                                 background: var(--rs-surface-3);
                                 border: 1px solid var(--rs-border);
                                 border-radius: var(--rs-r-sm);
                                 padding: 0 10px;
                                 color: var(--rs-text-3);
                                 white-space: nowrap;
                             ">
                            @if($shellMaxScans <= 0)
                                <span>Kuota: Tanpa batas</span>
                            @else
                                Pemindaian: <span class="font-semibold ml-1 rs-tabular" style="color: var(--rs-text);">{{ $shellUsedScans }}/{{ $shellMaxScans }}</span>
                            @endif
                        </div>
                        @else
                        <a href="{{ route('masuk') }}" class="text-xs font-medium" style="color: var(--rs-text);">
                            Masuk
                        </a>
                        @endauth
                    </div>
                </div>
            </header>

            {{-- Banner Pengingat Khusus Admin saat Mode Pemeliharaan Aktif --}}
            @if(Auth::check() && Auth::user()->tier === 'admin' && app(\App\Services\MaintenanceService::class)->isEnabled())
            <div class="mx-4 sm:mx-6 mt-4" role="status">
                <div class="rs-flash flex-wrap gap-2"
                     style="background: var(--rs-warning-bg); border: 1px solid var(--rs-warning-border); color: var(--rs-warning);">
                    <svg class="w-4 h-4 shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 9v2m0 4h.01m-6.938 4h13.856c1.54 0 2.502-1.667 1.732-3L13.732 4c-.77-1.333-2.694-1.333-3.464 0L3.34 16c-.77 1.333.192 3 1.732 3z"/>
                    </svg>
                    <span class="min-w-0 break-words text-xs sm:text-sm font-medium">Mode pemeliharaan sedang aktif — seluruh akses tamu dan pengguna biasa ditutup (Admin tetap bebas akses).</span>
                    <div class="ml-auto flex items-center gap-2 shrink-0">
                        <a href="{{ route('admin.pemeliharaan.pratinjau') }}" target="_blank" rel="noopener"
                           class="text-xs font-medium underline no-underline px-2 py-1 rounded"
                           style="color: var(--rs-warning); border: 1px solid var(--rs-warning-border);">Pratinjau</a>
                        <a href="{{ route('admin.kesehatan-sistem') }}"
                           class="text-xs font-semibold px-2.5 py-1 rounded no-underline"
                           style="background: var(--rs-surface-1); color: var(--rs-text); border: 1px solid var(--rs-warning-border);">Kelola</a>
                    </div>
                </div>
            </div>
            @endif

            {{-- Flash messages --}}
            @if(session('success'))
            <div class="mx-4 sm:mx-6 mt-4" x-data="{ show: true }" x-show="show" x-transition>
                <div class="rs-flash rs-flash-success">
                    <svg class="w-4 h-4 shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M5 13l4 4L19 7"/>
                    </svg>
                    <span>{{ session('success') }}</span>
                    <button @click="show = false" class="ml-auto" style="color: var(--rs-success); opacity: 0.7; background: none; border: none; cursor: pointer;" aria-label="Tutup pesan">×</button>
                </div>
            </div>
            @endif

            @if(session('warning'))
            <div class="mx-4 sm:mx-6 mt-4" x-data="{ show: true }" x-show="show" x-transition>
                <div class="rs-flash"
                     role="alert"
                     style="background: var(--rs-warning-bg); border: 1px solid var(--rs-warning-border); color: var(--rs-warning);">
                    <svg class="w-4 h-4 shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 9v2m0 4h.01m-6.938 4h13.856c1.54 0 2.502-1.667 1.732-3L13.732 4c-.77-1.333-2.694-1.333-3.464 0L3.34 16c-.77 1.333.192 3 1.732 3z"/>
                    </svg>
                    <span class="min-w-0 break-words">{{ session('warning') }}</span>
                    <button @click="show = false" class="ml-auto" style="color: var(--rs-warning); opacity: 0.8; background: none; border: none; cursor: pointer;" aria-label="Tutup pesan">×</button>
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
                    <button @click="show = false" class="ml-auto" style="color: var(--rs-danger); opacity: 0.7; background: none; border: none; cursor: pointer;" aria-label="Tutup pesan">×</button>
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
            <div class="flex-1 p-4 sm:p-6 min-w-0">
                @yield('content')
            </div>

            {{-- Bar tab bawah ponsel (< 768px; area admin memakai drawer saja sesuai rule responsif) --}}
            @unless(request()->is('admin*'))
            <nav class="rs-mobile-tabbar" aria-label="Navigasi cepat">
                <a href="{{ route('dashboard') }}"
                   class="flex flex-col items-center gap-0.5 px-2.5 py-2 min-w-[44px] min-h-[44px] justify-center no-underline"
                   style="color: {{ request()->routeIs('dashboard') ? 'var(--rs-text)' : 'var(--rs-text-3)' }}; font-weight: {{ request()->routeIs('dashboard') ? '600' : '400' }};"
                   aria-label="Beranda">
                    <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.5" d="M3 12l2-2m0 0l7-7 7 7M5 10v10a1 1 0 001 1h3m10-11l2 2m-2-2v10a1 1 0 01-1 1h-3m-6 0a1 1 0 001-1v-4a1 1 0 011-1h2a1 1 0 011 1v4a1 1 0 001 1m-6 0h6"/>
                    </svg>
                    <span class="text-[10px]">Beranda</span>
                </a>
                <a href="{{ route('analisis.url') }}"
                   class="flex flex-col items-center gap-0.5 px-2.5 py-2 min-w-[44px] min-h-[44px] justify-center no-underline"
                   style="color: {{ request()->routeIs('analisis.url*') ? 'var(--rs-text)' : 'var(--rs-text-3)' }}; font-weight: {{ request()->routeIs('analisis.url*') ? '600' : '400' }};"
                   aria-label="Pindai">
                    <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.5" d="M21 21l-6-6m2-5a7 7 0 11-14 0 7 7 0 0114 0z"/>
                    </svg>
                    <span class="text-[10px]">Pindai</span>
                </a>
                <a href="{{ route('laporan.index') }}"
                   class="flex flex-col items-center gap-0.5 px-2.5 py-2 min-w-[44px] min-h-[44px] justify-center no-underline"
                   style="color: {{ request()->routeIs('laporan*') ? 'var(--rs-text)' : 'var(--rs-text-3)' }}; font-weight: {{ request()->routeIs('laporan*') ? '600' : '400' }};"
                   aria-label="Riwayat">
                    <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.5" d="M9 5H7a2 2 0 00-2 2v12a2 2 0 002 2h10a2 2 0 002-2V7a2 2 0 00-2-2h-2M9 5a2 2 0 002 2h2a2 2 0 002-2M9 5a2 2 0 012-2h2a2 2 0 012 2"/>
                    </svg>
                    <span class="text-[10px]">Riwayat</span>
                </a>
                <a href="{{ route('temuan.index') }}"
                   class="flex flex-col items-center gap-0.5 px-2.5 py-2 min-w-[44px] min-h-[44px] justify-center no-underline"
                   style="color: {{ request()->routeIs('temuan*') ? 'var(--rs-text)' : 'var(--rs-text-3)' }}; font-weight: {{ request()->routeIs('temuan*') ? '600' : '400' }};"
                   aria-label="Temuan">
                    <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.5" d="M9 12l2 2 4-4m5.618-4.016A11.955 11.955 0 0112 2.944a11.955 11.955 0 01-8.618 3.04A12.02 12.02 0 003 9c0 5.591 3.824 10.29 9 11.622 5.176-1.332 9-6.03 9-11.622 0-1.042-.133-2.052-.382-3.016z"/>
                    </svg>
                    <span class="text-[10px]">Temuan</span>
                </a>
                <button @click="toggleSidebar()"
                        type="button"
                        class="flex flex-col items-center gap-0.5 px-2.5 py-2 min-w-[44px] min-h-[44px] justify-center"
                        :style="drawerOpen ? 'color: var(--rs-text); font-weight: 600; background: none; border: none; cursor: pointer;' : 'color: var(--rs-text-3); background: none; border: none; cursor: pointer;'"
                        :aria-expanded="drawerOpen ? 'true' : 'false'"
                        aria-controls="sidebar"
                        aria-label="Buka menu navigasi">
                    <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.5" d="M4 6h16M4 12h16M4 18h16"/>
                    </svg>
                    <span class="text-[10px]">Menu</span>
                </button>
            </nav>

            <div class="rs-mobile-tabbar-spacer"></div>
            @endunless
        </main>
    </div>

    {{-- Global Popup Prioritas: Pengaturan Awal Model AI (Beranda) & Peringatan Fitur AI --}}
    @auth
    <div id="rs-ai-required-modal"
         class="rs-ai-modal-backdrop"
         role="dialog"
         aria-modal="true"
         aria-labelledby="rs-ai-modal-title"
         aria-describedby="rs-ai-modal-desc"
         aria-hidden="true"
         style="display:none;">
        <div class="rs-ai-modal-sheet" role="document">
            <div class="rs-ai-modal-top-bar" aria-hidden="true"></div>
            <div class="rs-ai-modal-handle" aria-hidden="true"></div>

            <div class="rs-ai-modal-body">
                <div class="rs-ai-modal-badge-row">
                    <span id="rs-ai-modal-badge" class="rs-ai-modal-priority-badge">
                        <span class="rs-ai-modal-badge-dot" aria-hidden="true"></span>
                        <span id="rs-ai-modal-badge-text">Penting · Pengaturan Awal</span>
                    </span>
                    <button type="button" id="rs-ai-modal-close" class="rs-ai-modal-close" aria-label="Tutup peringatan">
                        <svg width="16" height="16" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12"/>
                        </svg>
                    </button>
                </div>

                <div class="rs-ai-modal-head">
                    <div class="rs-ai-modal-icon" aria-hidden="true">
                        <svg width="22" height="22" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 9v2m0 4h.01m-6.938 4h13.856c1.54 0 2.502-1.667 1.732-3L13.732 4c-.77-1.333-2.694-1.333-3.464 0L3.34 16c-.77 1.333.192 3 1.732 3z"/>
                        </svg>
                    </div>
                    <div style="flex:1;min-width:0;">
                        <h3 id="rs-ai-modal-title" class="rs-ai-modal-title">Atur Model AI Anda Terlebih Dahulu</h3>
                        <p id="rs-ai-modal-feature" class="rs-ai-modal-subtitle">Banyak fitur inti RedSim bergantung pada Model AI aktif.</p>
                    </div>
                </div>

                <p id="rs-ai-modal-desc" class="rs-ai-modal-desc">
                    Anda belum menghubungkan Model AI pribadi (Google OAuth atau API Key). Atur terlebih dahulu di menu <strong>Model AI</strong> agar fitur pemindaian AI, analisis kerentanan, dan asisten keamanan dapat digunakan secara penuh.
                </p>

                <div id="rs-ai-modal-features-wrap" class="rs-ai-modal-features">
                    <span class="rs-ai-modal-features-label">Fitur yang membutuhkan Model AI:</span>
                    <div class="rs-ai-modal-feature-chips">
                        <span>Pemindai URL AI</span>
                        <span>Analisis Kode</span>
                        <span>CVE Intelligence</span>
                        <span>Chat / Tanya AI</span>
                        <span>Threat Hunt</span>
                        <span>AI Fix Temuan</span>
                        <span>Simulasi Serangan</span>
                    </div>
                </div>

                <div class="rs-ai-modal-tip">
                    <span class="rs-ai-modal-tip-dot" aria-hidden="true"></span>
                    <span><strong>Cara tercepat:</strong> Pilih <strong>Hubungkan via Google OAuth</strong> di menu Model AI — langsung aktif dalam 1 klik tanpa perlu menyalin API Key manual.</span>
                </div>

                <div class="rs-ai-modal-actions">
                    <a id="rs-ai-modal-cta" href="{{ route('profile.ai') }}?rekomendasi=oauth#google-oauth-card" class="rs-ai-modal-cta">
                        <svg width="16" height="16" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M13 10V3L4 14h7v7l9-11h-7z"/>
                        </svg>
                        <span>Atur Model AI Sekarang</span>
                    </a>
                    <button type="button" id="rs-ai-modal-later" class="rs-ai-modal-cancel">Nanti Saja</button>
                </div>
            </div>
        </div>
    </div>

    <style>
        html.rs-ai-modal-lock,
        html.rs-ai-modal-lock body {
            overflow: hidden !important;
        }
        .rs-ai-modal-backdrop {
            position: fixed;
            inset: 0;
            z-index: 1200;
            background: rgba(0, 0, 0, 0.72);
            display: flex;
            align-items: flex-end;
            justify-content: center;
            padding: 0;
        }
        .rs-ai-modal-sheet {
            width: 100%;
            max-height: 92dvh;
            overflow-y: auto;
            background: var(--rs-surface-1);
            border: 1px solid var(--rs-border-strong);
            border-radius: 16px 16px 0 0;
            box-shadow: 0 -12px 48px rgba(0, 0, 0, 0.55);
            color: var(--rs-text);
            animation: rsAiSheetUp 0.22s cubic-bezier(0.16, 1, 0.3, 1);
            box-sizing: border-box;
        }
        .rs-ai-modal-top-bar {
            height: 3px;
            width: 100%;
            background: var(--rs-warning);
        }
        .rs-ai-modal-handle {
            width: 38px;
            height: 4px;
            border-radius: 999px;
            background: var(--rs-border-strong);
            margin: 10px auto 2px;
        }
        .rs-ai-modal-body {
            padding: 14px 20px calc(20px + env(safe-area-inset-bottom, 0px));
        }
        .rs-ai-modal-badge-row {
            display: flex;
            align-items: center;
            justify-content: space-between;
            gap: 10px;
            margin-bottom: 14px;
        }
        .rs-ai-modal-priority-badge {
            display: inline-flex;
            align-items: center;
            gap: 7px;
            padding: 4px 11px;
            border-radius: 999px;
            background: var(--rs-warning-bg);
            border: 1px solid var(--rs-warning-border);
            color: var(--rs-warning);
            font-size: 11.5px;
            font-weight: 600;
        }
        .rs-ai-modal-badge-dot {
            width: 7px;
            height: 7px;
            border-radius: 50%;
            background: var(--rs-warning);
            flex-shrink: 0;
        }
        .rs-ai-modal-head {
            display: flex;
            align-items: flex-start;
            gap: 12px;
            margin-bottom: 12px;
        }
        .rs-ai-modal-icon {
            width: 42px;
            height: 42px;
            border-radius: 10px;
            background: var(--rs-warning-bg);
            border: 1px solid var(--rs-warning-border);
            color: var(--rs-warning);
            display: flex;
            align-items: center;
            justify-content: center;
            flex-shrink: 0;
        }
        .rs-ai-modal-title {
            margin: 0;
            font-size: clamp(16px, 1rem + 0.35vw, 18px);
            font-weight: 700;
            color: var(--rs-text);
            line-height: 1.3;
        }
        .rs-ai-modal-subtitle {
            margin: 3px 0 0;
            font-size: 12.5px;
            color: var(--rs-warning);
            font-weight: 500;
            line-height: 1.4;
        }
        .rs-ai-modal-close {
            width: 36px;
            height: 36px;
            border-radius: 8px;
            background: var(--rs-surface-2);
            border: 1px solid var(--rs-border);
            color: var(--rs-text-2);
            display: inline-flex;
            align-items: center;
            justify-content: center;
            cursor: pointer;
            flex-shrink: 0;
        }
        .rs-ai-modal-close:hover {
            background: var(--rs-surface-3);
            color: var(--rs-text);
        }
        @media (pointer: coarse) {
            .rs-ai-modal-close {
                width: 44px;
                height: 44px;
            }
        }
        .rs-ai-modal-desc {
            margin: 0 0 14px;
            font-size: 13.5px;
            line-height: 1.6;
            color: var(--rs-text-2);
        }
        .rs-ai-modal-features {
            margin-bottom: 14px;
            padding: 11px 13px;
            border-radius: 10px;
            background: var(--rs-surface-2);
            border: 1px solid var(--rs-border-subtle);
        }
        .rs-ai-modal-features-label {
            display: block;
            font-size: 11.5px;
            font-weight: 600;
            color: var(--rs-text-3);
            margin-bottom: 8px;
        }
        .rs-ai-modal-feature-chips {
            display: flex;
            flex-wrap: wrap;
            gap: 6px;
        }
        .rs-ai-modal-feature-chips span {
            display: inline-flex;
            align-items: center;
            padding: 3px 9px;
            border-radius: var(--rs-r-xs, 4px);
            background: var(--rs-surface-3);
            border: 1px solid var(--rs-border);
            color: var(--rs-text-2);
            font-size: 11.5px;
            font-weight: 500;
        }
        .rs-ai-modal-tip {
            display: flex;
            align-items: flex-start;
            gap: 9px;
            padding: 11px 13px;
            border-radius: 10px;
            background: var(--rs-success-bg);
            border: 1px solid var(--rs-success-border);
            color: var(--rs-text);
            font-size: 12.5px;
            line-height: 1.5;
            margin-bottom: 18px;
        }
        .rs-ai-modal-tip-dot {
            width: 8px;
            height: 8px;
            border-radius: 50%;
            background: var(--rs-success);
            flex-shrink: 0;
            margin-top: 5px;
        }
        .rs-ai-modal-actions {
            display: flex;
            flex-direction: column;
            gap: 8px;
        }
        .rs-ai-modal-cta {
            display: inline-flex;
            align-items: center;
            justify-content: center;
            gap: 8px;
            min-height: 46px;
            padding: 10px 18px;
            border-radius: var(--rs-r-sm, 6px);
            background: var(--rs-red-500);
            color: var(--rs-on-red, #ffffff);
            font-size: 14px;
            font-weight: 600;
            text-decoration: none;
            transition: background 0.15s ease;
        }
        .rs-ai-modal-cta:hover {
            background: var(--rs-red-600);
        }
        .rs-ai-modal-cancel {
            display: inline-flex;
            align-items: center;
            justify-content: center;
            min-height: 44px;
            padding: 10px 16px;
            border-radius: var(--rs-r-sm, 6px);
            background: var(--rs-surface-2);
            border: 1px solid var(--rs-border);
            color: var(--rs-text-2);
            font-size: 13px;
            font-weight: 500;
            cursor: pointer;
        }
        .rs-ai-modal-cancel:hover {
            background: var(--rs-surface-3);
            color: var(--rs-text);
        }
        @media (min-width: 768px) {
            .rs-ai-modal-backdrop {
                align-items: center;
                padding: 20px;
            }
            .rs-ai-modal-sheet {
                max-width: 500px;
                border-radius: 14px;
                box-shadow: 0 24px 64px rgba(0, 0, 0, 0.55);
            }
            .rs-ai-modal-handle {
                display: none;
            }
            .rs-ai-modal-body {
                padding: 20px 24px 24px;
            }
            .rs-ai-modal-actions {
                flex-direction: row-reverse;
            }
            .rs-ai-modal-cta {
                flex: 1;
            }
        }
        @keyframes rsAiSheetUp {
            from { opacity: 0; transform: translateY(14px); }
            to { opacity: 1; transform: translateY(0); }
        }
        @media (prefers-reduced-motion: reduce) {
            .rs-ai-modal-sheet { animation: none; }
        }
    </style>

    <script>
        (function () {
            window.RS_HAS_AI_CONFIG = {{ !empty($hasUserAiConfig) ? 'true' : 'false' }};
            window.RS_AI_SETUP_URL = '{{ route('profile.ai') }}?rekomendasi=oauth#google-oauth-card';
            window.RS_IS_DASHBOARD = {{ request()->routeIs('dashboard') ? 'true' : 'false' }};
            window.RS_JUST_AUTHENTICATED = {{ session('just_authenticated') ? 'true' : 'false' }};

            var modalEl = document.getElementById('rs-ai-required-modal');
            var badgeTextEl = document.getElementById('rs-ai-modal-badge-text');
            var titleEl = document.getElementById('rs-ai-modal-title');
            var featureEl = document.getElementById('rs-ai-modal-feature');
            var descEl = document.getElementById('rs-ai-modal-desc');
            var featuresWrapEl = document.getElementById('rs-ai-modal-features-wrap');
            var ctaEl = document.getElementById('rs-ai-modal-cta');
            var closeBtn = document.getElementById('rs-ai-modal-close');
            var laterBtn = document.getElementById('rs-ai-modal-later');
            var currentMode = 'feature';
            var lastActiveEl = null;

            function closeAiModal() {
                if (!modalEl) return;
                modalEl.style.display = 'none';
                modalEl.setAttribute('aria-hidden', 'true');
                document.documentElement.classList.remove('rs-ai-modal-lock');
                if (currentMode === 'onboarding') {
                    try { sessionStorage.setItem('rs_ai_onboarding_dismissed', '1'); } catch (e) {}
                }
                if (lastActiveEl && typeof lastActiveEl.focus === 'function') {
                    try { lastActiveEl.focus(); } catch (e) {}
                }
            }

            window.rsShowAiConfigModal = function (featureName, customMessage, options) {
                if (!modalEl) {
                    window.location.href = window.RS_AI_SETUP_URL;
                    return;
                }
                var opts = options || {};
                currentMode = opts.mode === 'onboarding' ? 'onboarding' : 'feature';
                lastActiveEl = document.activeElement;

                if (currentMode === 'onboarding') {
                    if (badgeTextEl) badgeTextEl.textContent = 'Penting · Pengaturan Awal';
                    if (titleEl) titleEl.textContent = 'Atur Model AI Anda Terlebih Dahulu';
                    if (featureEl) featureEl.textContent = 'Sebagian besar fitur inti RedSim membutuhkan koneksi Model AI aktif.';
                    if (descEl) {
                        descEl.textContent = customMessage || 'Selamat datang di RedSim! Sebelum mulai memindai atau menganalisis keamanan, silakan hubungkan Model AI pribadi Anda di menu Model AI agar seluruh fitur AI dapat berjalan tanpa hambatan.';
                    }
                    if (featuresWrapEl) featuresWrapEl.style.display = '';
                } else {
                    if (badgeTextEl) badgeTextEl.textContent = 'Peringatan · Model AI Belum Diatur';
                    if (titleEl) titleEl.textContent = 'Model AI Pribadi Belum Diatur';
                    if (featureEl) {
                        featureEl.textContent = featureName
                            ? ('Diperlukan untuk fitur: ' + featureName)
                            : 'Fitur ini memerlukan koneksi Model AI aktif.';
                    }
                    if (descEl) {
                        descEl.textContent = customMessage || 'Anda belum menghubungkan Model AI pribadi (Google OAuth atau API Key). Silakan atur Model AI terlebih dahulu di menu Model AI agar fitur ini dapat dijalankan.';
                    }
                    if (featuresWrapEl) featuresWrapEl.style.display = 'none';
                }

                modalEl.style.display = 'flex';
                modalEl.setAttribute('aria-hidden', 'false');
                document.documentElement.classList.add('rs-ai-modal-lock');
                if (ctaEl && typeof ctaEl.focus === 'function') {
                    window.setTimeout(function () {
                        try { ctaEl.focus(); } catch (e) {}
                    }, 50);
                }
            };

            window.rsRequireAiConfig = function (featureName, customMessage) {
                if (window.RS_HAS_AI_CONFIG) return true;
                window.rsShowAiConfigModal(featureName, customMessage, { mode: 'feature' });
                return false;
            };

            if (closeBtn) closeBtn.addEventListener('click', closeAiModal);
            if (laterBtn) laterBtn.addEventListener('click', closeAiModal);
            if (modalEl) {
                modalEl.addEventListener('click', function (e) {
                    if (e.target === modalEl) closeAiModal();
                });
            }
            document.addEventListener('keydown', function (e) {
                if (e.key === 'Escape' && modalEl && modalEl.style.display === 'flex') {
                    e.stopImmediatePropagation();
                    closeAiModal();
                }
            }, true);

            // Intercept AJAX 422 responses indicating AI_NOT_CONFIGURED automatically
            if (typeof window.fetch === 'function' && !window.__rsAiFetchWrapped) {
                window.__rsAiFetchWrapped = true;
                var origFetch = window.fetch.bind(window);
                window.fetch = function () {
                    return origFetch.apply(window, arguments).then(function (resp) {
                        if (resp && resp.status === 422) {
                            try {
                                resp.clone().json().then(function (data) {
                                    if (data && (data.code === 'AI_NOT_CONFIGURED' || (data.setup_url && String(data.setup_url).indexOf('/profil/ai') !== -1))) {
                                        window.RS_HAS_AI_CONFIG = false;
                                        window.rsShowAiConfigModal('', data.message || data.pesan || data.error || '', { mode: 'feature' });
                                    }
                                }).catch(function () {});
                            } catch (e) {}
                        }
                        return resp;
                    });
                };
            }

            // 1. Jika baru diarahkan dari aksi yang ditolak karena AI belum diatur
            @if(session('ai_not_configured') && !request()->routeIs('profile.ai*'))
            document.addEventListener('DOMContentLoaded', function () {
                window.rsShowAiConfigModal('', @json(session('warning') ?: 'Silakan hubungkan Model AI pribadi Anda terlebih dahulu.'), { mode: 'feature' });
            });
            // 2. Prioritas di Beranda: munculkan popup penting di atas popup lain setelah login/register jika Model AI belum diatur
            @elseif(request()->routeIs('dashboard') && empty($hasUserAiConfig))
            document.addEventListener('DOMContentLoaded', function () {
                var dismissed = false;
                if (window.RS_JUST_AUTHENTICATED) {
                    try { sessionStorage.removeItem('rs_ai_onboarding_dismissed'); } catch (e) {}
                } else {
                    try { dismissed = sessionStorage.getItem('rs_ai_onboarding_dismissed') === '1'; } catch (e) {}
                }
                if (!dismissed) {
                    window.setTimeout(function () {
                        if (!window.RS_HAS_AI_CONFIG) {
                            window.rsShowAiConfigModal('', '', { mode: 'onboarding' });
                        }
                    }, 150);
                }
            });
            @endif
        })();
    </script>
    @endauth

    @include('chat-widget')

    <script>
        function rsAppShell() {
            function calcViewport() {
                var w = window.innerWidth;
                var h = window.innerHeight;
                var landscapeCompact = h <= 500 && w < 1280;
                var mobile = w < 768 || landscapeCompact;
                var tablet = !mobile && w < 1280;
                var desktop = !mobile && w >= 1280;
                return { mobile: mobile, tablet: tablet, desktop: desktop };
            }

            var vp = calcViewport();
            var savedCollapsed = false;
            try {
                savedCollapsed = localStorage.getItem('rs-sidebar-collapsed') === '1';
            } catch (e) {}

            return {
                isMobile: vp.mobile,
                isTablet: vp.tablet,
                isDesktop: vp.desktop,
                drawerOpen: false,
                desktopCollapsed: savedCollapsed,

                /* State gestur sentuh (swipe drawer di Android/layar sentuh) */
                isDragging: false,
                dragOffsetX: 0,
                touchStartX: 0,
                touchStartY: 0,
                touchStartTime: 0,
                touchAxis: null,
                edgeTracking: false,

                themeMode: window.RsTheme ? window.RsTheme.getMode() : 'system',
                themeResolved: window.RsTheme ? window.RsTheme.getResolved() : 'dark',

                get isOverlayOpen() {
                    return (this.isMobile || this.isTablet) && this.drawerOpen;
                },

                get isRail() {
                    return (this.isTablet && !this.drawerOpen) || (this.isDesktop && this.desktopCollapsed);
                },

                get sidebarOpen() {
                    return this.isDesktop ? !this.desktopCollapsed : this.drawerOpen;
                },
                set sidebarOpen(val) {
                    if (this.isDesktop) {
                        this.setDesktopCollapsed(!val);
                    } else {
                        this.drawerOpen = Boolean(val);
                        this.syncBodyLock();
                    }
                },

                get dragStyle() {
                    if (this.isDragging && this.dragOffsetX < 0) {
                        return 'transform: translateX(' + Math.round(this.dragOffsetX) + 'px);';
                    }
                    return '';
                },

                init() {
                    this.syncHtmlClasses();
                    this.setupRailTooltip();
                },

                syncHtmlClasses() {
                    document.documentElement.classList.toggle('rs-sb-collapsed', this.desktopCollapsed);
                    this.syncBodyLock();
                },

                syncBodyLock() {
                    document.documentElement.classList.toggle('rs-drawer-lock', this.isOverlayOpen);
                },

                setDesktopCollapsed(val) {
                    this.desktopCollapsed = Boolean(val);
                    try {
                        localStorage.setItem('rs-sidebar-collapsed', this.desktopCollapsed ? '1' : '0');
                    } catch (e) {}
                    document.documentElement.classList.toggle('rs-sb-collapsed', this.desktopCollapsed);
                },

                toggleSidebar() {
                    if (this.isDesktop) {
                        this.setDesktopCollapsed(!this.desktopCollapsed);
                    } else {
                        this.drawerOpen = !this.drawerOpen;
                        this.syncBodyLock();
                    }
                },

                openDrawer() {
                    if (!this.isDesktop) {
                        this.drawerOpen = true;
                        this.syncBodyLock();
                    }
                },

                closeDrawer(restoreFocus) {
                    var wasOpen = this.drawerOpen;
                    this.drawerOpen = false;
                    this.isDragging = false;
                    this.dragOffsetX = 0;
                    this.syncBodyLock();
                    if (restoreFocus && wasOpen && this.$refs.sidebarToggleBtn) {
                        this.$refs.sidebarToggleBtn.focus();
                    }
                },

                handleResize() {
                    var next = calcViewport();
                    var modeChanged = next.mobile !== this.isMobile || next.tablet !== this.isTablet || next.desktop !== this.isDesktop;
                    this.isMobile = next.mobile;
                    this.isTablet = next.tablet;
                    this.isDesktop = next.desktop;
                    if (modeChanged && this.isDesktop) {
                        this.drawerOpen = false;
                    }
                    this.syncBodyLock();
                },

                /* Geser kiri di dalam drawer untuk menutup */
                handleSidebarTouchStart(e) {
                    if (!this.isOverlayOpen || !e.touches || e.touches.length !== 1) return;
                    this.touchStartX = e.touches[0].clientX;
                    this.touchStartY = e.touches[0].clientY;
                    this.touchStartTime = Date.now();
                    this.touchAxis = null;
                    this.dragOffsetX = 0;
                },

                handleSidebarTouchMove(e) {
                    if (!this.isOverlayOpen || !e.touches || e.touches.length !== 1) return;
                    var dx = e.touches[0].clientX - this.touchStartX;
                    var dy = e.touches[0].clientY - this.touchStartY;

                    if (!this.touchAxis) {
                        if (Math.abs(dx) < 8 && Math.abs(dy) < 8) return;
                        this.touchAxis = Math.abs(dx) > Math.abs(dy) * 1.25 ? 'x' : 'y';
                    }

                    if (this.touchAxis === 'x' && dx < 0) {
                        this.isDragging = true;
                        this.dragOffsetX = Math.max(-290, Math.min(0, dx));
                    }
                },

                handleSidebarTouchEnd() {
                    if (!this.isDragging) {
                        this.touchAxis = null;
                        return;
                    }
                    var elapsed = Math.max(1, Date.now() - this.touchStartTime);
                    var shouldClose = this.dragOffsetX < -64 || (this.dragOffsetX < -32 && elapsed < 240);
                    this.isDragging = false;
                    this.dragOffsetX = 0;
                    this.touchAxis = null;
                    if (shouldClose) {
                        this.closeDrawer(false);
                    }
                },

                /* Geser kanan dari tepi kiri layar ponsel (<= 20px) untuk membuka drawer */
                handleEdgeTouchStart(e) {
                    if (!this.isMobile || this.drawerOpen || !e.touches || e.touches.length !== 1) {
                        this.edgeTracking = false;
                        return;
                    }
                    var x = e.touches[0].clientX;
                    var tag = e.target && e.target.tagName ? e.target.tagName.toLowerCase() : '';
                    if (x <= 20 && tag !== 'input' && tag !== 'textarea' && tag !== 'select') {
                        this.edgeTracking = true;
                        this.touchStartX = x;
                        this.touchStartY = e.touches[0].clientY;
                    } else {
                        this.edgeTracking = false;
                    }
                },

                handleEdgeTouchMove(e) {
                    if (!this.edgeTracking || !e.touches || e.touches.length !== 1) return;
                    var dx = e.touches[0].clientX - this.touchStartX;
                    var dy = e.touches[0].clientY - this.touchStartY;
                    if (Math.abs(dy) > 32 && Math.abs(dy) > Math.abs(dx)) {
                        this.edgeTracking = false;
                        return;
                    }
                    if (dx > 64 && dx > Math.abs(dy) * 1.4) {
                        this.edgeTracking = false;
                        this.openDrawer();
                    }
                },

                handleEdgeTouchEnd() {
                    this.edgeTracking = false;
                },

                /* Tooltip mengambang pada mode Rail 72px agar tidak terpotong overflow scroll */
                setupRailTooltip() {
                    var tip = document.getElementById('rs-rail-tooltip');
                    var sb = this.$refs.sidebarEl;
                    if (!tip || !sb) return;
                    var self = this;

                    var showTip = function (e) {
                        if (!self.isRail) {
                            tip.removeAttribute('data-visible');
                            return;
                        }
                        var item = e.target && e.target.closest ? e.target.closest('[data-tooltip]') : null;
                        if (!item || !sb.contains(item)) {
                            tip.removeAttribute('data-visible');
                            return;
                        }
                        var label = item.getAttribute('data-tooltip');
                        if (!label) return;
                        var rect = item.getBoundingClientRect();
                        tip.textContent = label;
                        tip.style.top = Math.round(rect.top + rect.height / 2) + 'px';
                        tip.setAttribute('data-visible', 'true');
                    };

                    var hideTip = function () {
                        tip.removeAttribute('data-visible');
                    };

                    sb.addEventListener('mouseover', showTip);
                    sb.addEventListener('focusin', showTip);
                    sb.addEventListener('mouseout', hideTip);
                    sb.addEventListener('focusout', hideTip);
                    var navScroll = document.getElementById('sidebar-nav-scroll');
                    if (navScroll) {
                        navScroll.addEventListener('scroll', hideTip, { passive: true });
                    }
                },

                setTheme(m) {
                    if (window.RsTheme) {
                        window.RsTheme.set(m);
                        this.themeMode = window.RsTheme.getMode();
                        this.themeResolved = window.RsTheme.getResolved();
                    }
                }
            };
        }
    </script>
    <script defer src="https://cdn.jsdelivr.net/npm/alpinejs@3.x.x/dist/cdn.min.js"></script>
    <script src="https://cdnjs.cloudflare.com/ajax/libs/gsap/3.12.2/gsap.min.js"></script>
    <script src="{{ asset('js/magic-bento.js') }}"></script>

    <link id="rs-hljs-theme" rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/highlight.js/11.9.0/styles/github-dark.min.css">
    <script src="https://cdnjs.cloudflare.com/ajax/libs/highlight.js/11.9.0/highlight.min.js"></script>
    <script src="https://cdnjs.cloudflare.com/ajax/libs/marked/9.1.6/marked.min.js"></script>
    <script src="https://cdnjs.cloudflare.com/ajax/libs/dompurify/3.0.6/purify.min.js"></script>

    <script src="{{ asset('js/markdown-renderer.js') }}"></script>
    <script src="{{ asset('js/chat-widget.js') }}"></script>

    @stack('scripts')

    {{-- Global Feature Help Modal --}}
    @include('components.feature-help-modal')

    {{-- Global Confirm Modal --}}
    @include('components.confirm-modal')
</body>
</html>
