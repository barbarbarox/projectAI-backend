<!DOCTYPE html>
<html lang="id" data-theme="dark">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0, viewport-fit=cover">
    <meta name="robots" content="noindex, nofollow">
    <meta name="theme-color" id="rs-meta-theme-color" content="#0E0C0D">
    <title>{{ $maintenance['title'] ?? 'Sistem sedang dalam pemeliharaan' }} — RedSim</title>

    {{-- Inisialisasi tema tanpa kedipan (sinkron dengan localStorage['rs-theme']) --}}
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
            function applyTheme(mode) {
                var resolved = resolveTheme(mode);
                var root = document.documentElement;
                root.setAttribute('data-theme', resolved);
                root.style.colorScheme = resolved;
                var meta = document.getElementById('rs-meta-theme-color');
                if (meta) meta.setAttribute('content', resolved === 'light' ? '#F6F3F3' : '#0E0C0D');
            }
            applyTheme(getSavedMode());
            window.rsToggleMaintenanceTheme = function () {
                var cur = document.documentElement.getAttribute('data-theme') === 'light' ? 'light' : 'dark';
                var next = cur === 'light' ? 'dark' : 'light';
                try { localStorage.setItem('rs-theme', next); } catch (e) {}
                applyTheme(next);
            };
        })();
    </script>

    <style>
        @import url('https://fonts.bunny.net/css?family=ibm-plex-sans:400,500,600,700|ibm-plex-mono:400,500&display=swap');

        :root,
        html[data-theme="dark"] {
            color-scheme: dark;
            --rs-font-sans: "IBM Plex Sans", system-ui, -apple-system, "Segoe UI", sans-serif;
            --rs-font-mono: "IBM Plex Mono", ui-monospace, "SF Mono", Consolas, monospace;

            --rs-canvas: #0E0C0D;
            --rs-surface-1: #151213;
            --rs-surface-2: #1C1819;
            --rs-surface-3: #262021;
            --rs-border-subtle: #2A2425;
            --rs-border: #3A3234;
            --rs-border-strong: #54494C;

            --rs-text: #F3EEEE;
            --rs-text-2: #B8AEB0;
            --rs-text-3: #90858A;

            --rs-red-500: #D92D31;
            --rs-red-600: #B5242A;
            --rs-red-ring: rgba(240, 87, 90, 0.55);
            --rs-on-red: #FFFFFF;

            --rs-warning: #E9C03F;
            --rs-warning-bg: rgba(233, 192, 63, 0.14);
            --rs-warning-border: rgba(233, 192, 63, 0.36);

            --rs-success: #3DBE7A;
            --rs-success-bg: rgba(61, 190, 122, 0.14);
            --rs-success-border: rgba(61, 190, 122, 0.36);

            --rs-info: #6EA8E0;
            --rs-info-bg: rgba(110, 168, 224, 0.14);
            --rs-info-border: rgba(110, 168, 224, 0.36);

            --rs-r-xs: 4px;
            --rs-r-sm: 6px;
            --rs-r-md: 10px;
            --rs-ease: cubic-bezier(0.2, 0.7, 0.2, 1);
        }

        html[data-theme="light"] {
            color-scheme: light;
            --rs-canvas: #F6F3F3;
            --rs-surface-1: #FFFFFF;
            --rs-surface-2: #FAF7F7;
            --rs-surface-3: #F1ECEC;
            --rs-border-subtle: #E6DFDF;
            --rs-border: #D6CDCE;
            --rs-border-strong: #B9ADAF;

            --rs-text: #1C1718;
            --rs-text-2: #5B5053;
            --rs-text-3: #6E6265;

            --rs-red-500: #C62A2F;
            --rs-red-600: #A32025;
            --rs-red-ring: rgba(198, 42, 47, 0.45);
            --rs-on-red: #FFFFFF;

            --rs-warning: #945F00;
            --rs-warning-bg: rgba(148, 95, 0, 0.10);
            --rs-warning-border: rgba(148, 95, 0, 0.32);

            --rs-success: #18794E;
            --rs-success-bg: rgba(24, 121, 78, 0.10);
            --rs-success-border: rgba(24, 121, 78, 0.30);

            --rs-info: #235FA4;
            --rs-info-bg: rgba(35, 95, 164, 0.10);
            --rs-info-border: rgba(35, 95, 164, 0.30);
        }

        *, *::before, *::after {
            box-sizing: border-box;
        }

        html, body {
            margin: 0;
            padding: 0;
            min-height: 100dvh;
            background-color: var(--rs-canvas);
            color: var(--rs-text);
            font-family: var(--rs-font-sans);
            -webkit-font-smoothing: antialiased;
            overflow-x: hidden;
        }

        .rs-maint-shell {
            min-height: 100dvh;
            display: flex;
            flex-direction: column;
            padding-top: env(safe-area-inset-top);
            padding-bottom: env(safe-area-inset-bottom);
        }

        /* Banner Pratinjau khusus Admin */
        .rs-preview-bar {
            background: var(--rs-info-bg);
            border-bottom: 1px solid var(--rs-info-border);
            color: var(--rs-info);
            padding: 10px clamp(16px, 3vw, 32px);
            display: flex;
            align-items: center;
            justify-content: space-between;
            gap: 12px;
            flex-wrap: wrap;
            font-size: 13px;
        }

        .rs-preview-bar a {
            display: inline-flex;
            align-items: center;
            gap: 6px;
            padding: 6px 12px;
            min-height: 36px;
            border-radius: var(--rs-r-sm);
            border: 1px solid var(--rs-info-border);
            background: var(--rs-surface-1);
            color: var(--rs-text);
            font-weight: 500;
            text-decoration: none;
            font-size: 13px;
        }

        @media (hover: hover) {
            .rs-preview-bar a:hover {
                border-color: var(--rs-border-strong);
            }
        }

        /* Header atas minimalis */
        .rs-maint-header {
            height: 60px;
            border-bottom: 1px solid var(--rs-border-subtle);
            background: var(--rs-surface-1);
            padding: 0 clamp(16px, 3vw, 32px);
            display: flex;
            align-items: center;
            justify-content: space-between;
            gap: 12px;
        }

        .rs-brand {
            display: inline-flex;
            align-items: center;
            gap: 8px;
            user-select: none;
        }

        .rs-brand-bar {
            width: 3px;
            height: 18px;
            border-radius: 2px;
            background: var(--rs-red-500);
        }

        .rs-brand-word {
            font-weight: 700;
            font-size: 18px;
            letter-spacing: -0.01em;
            line-height: 1;
        }

        .rs-brand-red {
            color: var(--rs-red-500);
        }

        .rs-header-right {
            display: flex;
            align-items: center;
            gap: 10px;
        }

        .rs-status-pill {
            display: inline-flex;
            align-items: center;
            gap: 6px;
            padding: 4px 10px;
            border-radius: var(--rs-r-xs);
            background: var(--rs-warning-bg);
            border: 1px solid var(--rs-warning-border);
            color: var(--rs-warning);
            font-size: 12px;
            font-weight: 500;
        }

        .rs-status-dot {
            width: 7px;
            height: 7px;
            border-radius: 9999px;
            background: var(--rs-warning);
            animation: rs-pulse-dot 1.8s ease-in-out infinite;
        }

        .rs-theme-btn {
            display: inline-flex;
            align-items: center;
            justify-content: center;
            width: 38px;
            height: 38px;
            border-radius: var(--rs-r-sm);
            border: 1px solid var(--rs-border);
            background: var(--rs-surface-2);
            color: var(--rs-text-2);
            cursor: pointer;
            transition: border-color 120ms var(--rs-ease), color 120ms var(--rs-ease);
        }

        @media (hover: hover) {
            .rs-theme-btn:hover {
                border-color: var(--rs-border-strong);
                color: var(--rs-text);
            }
        }

        .rs-theme-btn:focus-visible,
        .rs-btn:focus-visible,
        a:focus-visible {
            outline: 2px solid var(--rs-red-ring);
            outline-offset: 2px;
        }

        /* Konten utama */
        .rs-maint-main {
            flex: 1;
            display: flex;
            align-items: center;
            justify-content: center;
            padding: clamp(20px, 4vw, 40px) clamp(16px, 3vw, 24px);
        }

        .rs-maint-card {
            width: 100%;
            max-width: 620px;
            background: var(--rs-surface-1);
            border: 1px solid var(--rs-border);
            border-radius: var(--rs-r-md);
            overflow: hidden;
        }

        /* Panggung Ilustrasi Pembangunan & Perbaikan */
        .rs-scene-stage {
            background: var(--rs-surface-2);
            border-bottom: 1px solid var(--rs-border-subtle);
            padding: clamp(20px, 3vw, 28px) clamp(16px, 3vw, 28px) 16px;
            display: flex;
            flex-direction: column;
            align-items: center;
            gap: 14px;
        }

        .rs-scene-svg {
            width: 100%;
            max-width: 440px;
            height: auto;
            display: block;
        }

        /* Strip barikade peringatan tipis di bagian bawah panggung */
        .rs-hazard-rail {
            width: 100%;
            height: 5px;
            border-radius: 3px;
            background: repeating-linear-gradient(
                -45deg,
                var(--rs-warning),
                var(--rs-warning) 10px,
                var(--rs-surface-3) 10px,
                var(--rs-surface-3) 20px
            );
            opacity: 0.72;
        }

        /* Animasi SVG (hanya transform & opacity) */
        .rs-gear-cw {
            transform-box: fill-box;
            transform-origin: center;
            animation: rs-spin-cw 8s linear infinite;
        }

        .rs-gear-ccw {
            transform-box: fill-box;
            transform-origin: center;
            animation: rs-spin-ccw 5.3s linear infinite;
        }

        .rs-wrench-work {
            transform-box: fill-box;
            transform-origin: 22% 78%;
            animation: rs-wrench-turn 2.4s ease-in-out infinite;
        }

        .rs-crane-block {
            animation: rs-block-hoist 3.4s ease-in-out infinite;
        }

        .rs-crane-cable {
            transform-box: fill-box;
            transform-origin: top center;
            animation: rs-cable-stretch 3.4s ease-in-out infinite;
        }

        .rs-spark-1,
        .rs-spark-2 {
            transform-box: fill-box;
            transform-origin: center;
        }

        .rs-spark-1 {
            animation: rs-spark-flash 2.4s ease-in-out infinite;
        }

        .rs-spark-2 {
            animation: rs-spark-flash 2.4s ease-in-out 0.35s infinite;
        }

        .rs-led-blink {
            animation: rs-pulse-dot 1.6s ease-in-out infinite;
        }

        .rs-led-blink-delay {
            animation: rs-pulse-dot 1.6s ease-in-out 0.8s infinite;
        }

        .rs-code-scan {
            animation: rs-scan-sweep 2.8s ease-in-out infinite;
        }

        @keyframes rs-spin-cw {
            from { transform: rotate(0deg); }
            to { transform: rotate(360deg); }
        }

        @keyframes rs-spin-ccw {
            from { transform: rotate(360deg); }
            to { transform: rotate(0deg); }
        }

        @keyframes rs-wrench-turn {
            0%, 100% { transform: rotate(-14deg); }
            45% { transform: rotate(16deg); }
            55% { transform: rotate(16deg); }
        }

        @keyframes rs-block-hoist {
            0%, 100% { transform: translateY(0px); }
            45% { transform: translateY(15px); }
            60% { transform: translateY(15px); }
        }

        @keyframes rs-cable-stretch {
            0%, 100% { transform: scaleY(1); }
            45% { transform: scaleY(1.48); }
            60% { transform: scaleY(1.48); }
        }

        @keyframes rs-spark-flash {
            0%, 35%, 65%, 100% { opacity: 0; transform: scale(0.7); }
            48%, 55% { opacity: 1; transform: scale(1.1); }
        }

        @keyframes rs-pulse-dot {
            0%, 100% { opacity: 1; }
            50% { opacity: 0.32; }
        }

        @keyframes rs-scan-sweep {
            0%, 100% { transform: translateX(0px); opacity: 0.35; }
            50% { transform: translateX(42px); opacity: 0.9; }
        }

        /* Badan kartu */
        .rs-maint-body {
            padding: clamp(20px, 3vw, 28px);
        }

        .rs-maint-title {
            margin: 0 0 10px;
            font-size: clamp(22px, 1.2rem + 0.8vw, 26px);
            line-height: 1.3;
            font-weight: 600;
            letter-spacing: -0.01em;
            color: var(--rs-text);
        }

        .rs-maint-desc {
            margin: 0;
            font-size: 14px;
            line-height: 1.65;
            color: var(--rs-text-2);
            max-width: 65ch;
            overflow-wrap: anywhere;
        }

        /* Bar progres tak tentu */
        .rs-progress-track {
            margin-top: 20px;
            width: 100%;
            height: 4px;
            border-radius: 9999px;
            background: var(--rs-surface-3);
            overflow: hidden;
            position: relative;
        }

        .rs-progress-runner {
            position: absolute;
            top: 0;
            left: 0;
            height: 100%;
            width: 38%;
            border-radius: 9999px;
            background: var(--rs-warning);
            animation: rs-progress-slide 2.2s var(--rs-ease) infinite;
        }

        @keyframes rs-progress-slide {
            0% { transform: translateX(-110%); }
            100% { transform: translateX(300%); }
        }

        /* Grid info meta */
        .rs-meta-grid {
            margin-top: 20px;
            display: grid;
            grid-template-columns: 1fr;
            gap: 10px;
        }

        @media (min-width: 520px) {
            .rs-meta-grid {
                grid-template-columns: repeat(2, minmax(0, 1fr));
            }
        }

        .rs-meta-box {
            background: var(--rs-surface-2);
            border: 1px solid var(--rs-border-subtle);
            border-radius: var(--rs-r-sm);
            padding: 12px 14px;
            min-width: 0;
        }

        .rs-meta-label {
            font-size: 12px;
            font-weight: 500;
            color: var(--rs-text-3);
            margin-bottom: 4px;
        }

        .rs-meta-value {
            font-size: 13px;
            font-weight: 500;
            color: var(--rs-text);
            display: flex;
            align-items: center;
            gap: 7px;
            overflow-wrap: anywhere;
        }

        .rs-mono {
            font-family: var(--rs-font-mono);
            font-variant-numeric: tabular-nums;
        }

        /* Info pengguna yang sedang login */
        .rs-user-strip {
            margin-top: 16px;
            padding: 12px 14px;
            border-radius: var(--rs-r-sm);
            background: var(--rs-surface-2);
            border: 1px solid var(--rs-border-subtle);
            display: flex;
            align-items: center;
            justify-content: space-between;
            gap: 12px;
            flex-wrap: wrap;
            font-size: 13px;
            color: var(--rs-text-2);
        }

        /* Aksi */
        .rs-actions {
            margin-top: 22px;
            display: flex;
            align-items: center;
            gap: 10px;
            flex-wrap: wrap;
        }

        .rs-btn {
            display: inline-flex;
            align-items: center;
            justify-content: center;
            gap: 8px;
            min-height: 40px;
            padding: 0 16px;
            border-radius: var(--rs-r-sm);
            font-family: var(--rs-font-sans);
            font-size: 14px;
            font-weight: 500;
            cursor: pointer;
            text-decoration: none;
            transition: background 120ms var(--rs-ease), border-color 120ms var(--rs-ease);
        }

        .rs-btn-primary {
            background: var(--rs-red-500);
            color: var(--rs-on-red);
            border: 1px solid transparent;
        }

        @media (hover: hover) {
            .rs-btn-primary:hover {
                background: var(--rs-red-600);
            }
        }

        .rs-btn-secondary {
            background: var(--rs-surface-2);
            color: var(--rs-text);
            border: 1px solid var(--rs-border);
        }

        @media (hover: hover) {
            .rs-btn-secondary:hover {
                border-color: var(--rs-border-strong);
                background: var(--rs-surface-3);
            }
        }

        @media (max-height: 500px) {
            .rs-maint-header {
                height: 48px;
            }
            .rs-maint-main {
                padding: 16px;
            }
        }

        @media (pointer: coarse) {
            .rs-btn, .rs-theme-btn {
                min-height: 44px;
                min-width: 44px;
            }
        }

        @media (max-width: 479px) {
            .rs-actions .rs-btn {
                width: 100%;
            }
        }

        /* Footer */
        .rs-maint-footer {
            padding: 14px clamp(16px, 3vw, 32px);
            border-top: 1px solid var(--rs-border-subtle);
            display: flex;
            align-items: center;
            justify-content: space-between;
            flex-wrap: wrap;
            gap: 10px;
            font-size: 12px;
            color: var(--rs-text-3);
        }

        .rs-admin-link {
            color: var(--rs-text-3);
            text-decoration: none;
            display: inline-flex;
            align-items: center;
            gap: 5px;
            padding: 4px 0;
            min-height: 32px;
        }

        @media (hover: hover) {
            .rs-admin-link:hover {
                color: var(--rs-text);
            }
        }

        /* Hormati preferensi kurangi gerak */
        @media (prefers-reduced-motion: reduce) {
            .rs-gear-cw,
            .rs-gear-ccw,
            .rs-wrench-work,
            .rs-crane-block,
            .rs-crane-cable,
            .rs-spark-1,
            .rs-spark-2,
            .rs-led-blink,
            .rs-led-blink-delay,
            .rs-code-scan,
            .rs-status-dot,
            .rs-progress-runner {
                animation: none !important;
            }
            .rs-progress-runner {
                width: 55%;
                transform: translateX(0);
            }
        }
    </style>
</head>
<body>
    @php
        $startedFormatted = null;
        if (!empty($maintenance['started_at'])) {
            try {
                $startedFormatted = \Carbon\Carbon::parse($maintenance['started_at'])
                    ->locale('id')
                    ->translatedFormat('d M Y, H.i') . ' WIB';
            } catch (\Throwable $e) {
                $startedFormatted = null;
            }
        }
        $isPreview = $isPreview ?? false;
    @endphp

    <div class="rs-maint-shell">
        @if($isPreview)
        <div class="rs-preview-bar" role="status">
            <div style="display:flex;align-items:center;gap:8px;min-width:0;">
                <svg width="16" height="16" fill="none" stroke="currentColor" stroke-width="1.8" viewBox="0 0 24 24" aria-hidden="true">
                    <path stroke-linecap="round" stroke-linejoin="round" d="M15 12a3 3 0 11-6 0 3 3 0 016 0z"/>
                    <path stroke-linecap="round" stroke-linejoin="round" d="M2.458 12C3.732 7.943 7.523 5 12 5c4.478 0 8.268 2.943 9.542 7-1.274 4.057-5.064 7-9.542 7-4.477 0-8.268-2.943-9.542-7z"/>
                </svg>
                <span><strong>Mode Pratinjau Admin</strong> — Ini adalah tampilan yang dilihat tamu dan pengguna biasa ketika mode pemeliharaan aktif.</span>
            </div>
            <a href="{{ route('admin.kesehatan-sistem') }}">Kembali ke Kesehatan Sistem</a>
        </div>
        @endif

        <header class="rs-maint-header">
            <div class="rs-brand">
                <span class="rs-brand-bar" aria-hidden="true"></span>
                <span class="rs-brand-word"><span class="rs-brand-red">RED</span>SIM</span>
            </div>

            <div class="rs-header-right">
                <span class="rs-status-pill" aria-live="polite">
                    <span class="rs-status-dot" aria-hidden="true"></span>
                    <span>Mode pemeliharaan</span>
                </span>
                <button type="button" class="rs-theme-btn" onclick="window.rsToggleMaintenanceTheme()" aria-label="Ganti tema gelap atau terang" title="Ganti tema">
                    <svg width="16" height="16" fill="none" stroke="currentColor" stroke-width="1.75" viewBox="0 0 24 24" aria-hidden="true">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M12 3v1m0 16v1m9-9h-1M4 12H3m15.364 6.364l-.707-.707M6.343 6.343l-.707-.707m12.728 0l-.707.707M6.343 17.657l-.707.707M16 12a4 4 0 11-8 0 4 4 0 018 0z"/>
                    </svg>
                </button>
            </div>
        </header>

        <main class="rs-maint-main">
            <section class="rs-maint-card" aria-labelledby="maint-heading">

                {{-- Panggung Animasi Pembangunan & Perbaikan Sistem --}}
                <div class="rs-scene-stage">
                    <svg class="rs-scene-svg" viewBox="0 0 440 215" fill="none" xmlns="http://www.w3.org/2000/svg" role="img" aria-label="Ilustrasi animasi pembangunan dan perbaikan sistem RedSim">
                        {{-- Garis grid halus latar panggung --}}
                        <g stroke="var(--rs-border-subtle)" stroke-width="1" opacity="0.65">
                            <line x1="20" y1="190" x2="420" y2="190" />
                            <line x1="60" y1="30" x2="60" y2="190" stroke-dasharray="3 5" />
                            <line x1="380" y1="30" x2="380" y2="190" stroke-dasharray="3 5" />
                        </g>

                        {{-- Tiang Crane Pembangunan di sisi kiri --}}
                        <g stroke="var(--rs-border-strong)" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                            {{-- Menara vertikal crane --}}
                            <line x1="78" y1="30" x2="78" y2="190" />
                            <line x1="94" y1="30" x2="94" y2="190" />
                            <line x1="78" y1="54" x2="94" y2="70" />
                            <line x1="94" y1="54" x2="78" y2="70" />
                            <line x1="78" y1="86" x2="94" y2="102" />
                            <line x1="94" y1="86" x2="78" y2="102" />
                            <line x1="78" y1="118" x2="94" y2="134" />
                            <line x1="94" y1="118" x2="78" y2="134" />
                            <line x1="78" y1="150" x2="94" y2="166" />
                            <line x1="94" y1="150" x2="78" y2="166" />
                            {{-- Lengan horizontal boom crane --}}
                            <line x1="64" y1="36" x2="235" y2="36" stroke="var(--rs-warning)" stroke-width="2.5" />
                            <line x1="78" y1="24" x2="180" y2="36" stroke="var(--rs-border-strong)" stroke-width="1.5" />
                            <line x1="78" y1="24" x2="64" y2="36" stroke="var(--rs-border-strong)" stroke-width="1.5" />
                            {{-- Pondasi crane --}}
                            <rect x="66" y="182" width="40" height="8" rx="2" fill="var(--rs-surface-3)" stroke="var(--rs-border-strong)" />
                        </g>

                        {{-- Kabel & Modul yang sedang diangkat/dipasang --}}
                        <g>
                            <rect x="190" y="33" width="16" height="7" rx="2" fill="var(--rs-warning)" />
                            <line class="rs-crane-cable" x1="198" y1="40" x2="198" y2="66" stroke="var(--rs-text-3)" stroke-width="1.6" stroke-dasharray="3 2" />
                            <g class="rs-crane-block">
                                {{-- Pengait --}}
                                <path d="M198 66 L198 71 C198 74 202 74 202 71" stroke="var(--rs-warning)" stroke-width="1.8" stroke-linecap="round" />
                                {{-- Blok modul sistem baru yang dipasang --}}
                                <rect x="166" y="75" width="64" height="22" rx="4" fill="var(--rs-surface-1)" stroke="var(--rs-warning)" stroke-width="1.6" />
                                <rect x="174" y="83" width="22" height="5" rx="2" fill="var(--rs-warning)" opacity="0.85" />
                                <circle cx="216" cy="85.5" r="2.5" fill="var(--rs-success)" class="rs-led-blink" />
                                <circle cx="223" cy="85.5" r="2.5" fill="var(--rs-warning)" />
                            </g>
                        </g>

                        {{-- Rak Server / Platform RedSim Utama di tengah --}}
                        <g>
                            <rect x="148" y="114" width="108" height="76" rx="8" fill="var(--rs-surface-1)" stroke="var(--rs-border-strong)" stroke-width="1.8" />
                            {{-- Slot modul 1 --}}
                            <rect x="158" y="124" width="88" height="16" rx="3" fill="var(--rs-surface-3)" stroke="var(--rs-border)" stroke-width="1" />
                            <circle cx="166" cy="132" r="2.6" fill="var(--rs-success)" class="rs-led-blink" />
                            <circle cx="174" cy="132" r="2.6" fill="var(--rs-warning)" class="rs-led-blink-delay" />
                            <rect x="184" y="130" width="26" height="4" rx="2" fill="var(--rs-border-strong)" />
                            <rect x="184" y="130" width="12" height="4" rx="2" fill="var(--rs-red-500)" class="rs-code-scan" />

                            {{-- Slot modul 2 --}}
                            <rect x="158" y="146" width="88" height="16" rx="3" fill="var(--rs-surface-3)" stroke="var(--rs-border)" stroke-width="1" />
                            <circle cx="166" cy="154" r="2.6" fill="var(--rs-warning)" class="rs-led-blink-delay" />
                            <circle cx="174" cy="154" r="2.6" fill="var(--rs-border-strong)" />
                            <rect x="184" y="152" width="46" height="4" rx="2" fill="var(--rs-border-strong)" />

                            {{-- Slot modul 3 (label garis merah aksen RedSim) --}}
                            <rect x="158" y="168" width="88" height="14" rx="3" fill="var(--rs-surface-2)" stroke="var(--rs-border)" stroke-width="1" />
                            <rect x="163" y="172" width="3" height="6" rx="1" fill="var(--rs-red-500)" />
                            <rect x="171" y="173.5" width="32" height="3" rx="1.5" fill="var(--rs-text-3)" opacity="0.6" />
                            <circle cx="237" cy="175" r="2.2" fill="var(--rs-success)" />
                        </g>

                        {{-- Roda Gigi Besar Berputar Searah Jarum Jam (kanan atas) --}}
                        <g class="rs-gear-cw">
                            <g transform="translate(306, 98)">
                                <path d="M-4,-28 L4,-28 L6,-21 A21,21 0 0,1 13,-18 L19,-22 L25,-16 L21,-10 A21,21 0 0,1 24,-3 L31,-1 L31,7 L24,9 A21,21 0 0,1 21,16 L25,22 L19,28 L13,24 A21,21 0 0,1 6,27 L4,34 L-4,34 L-6,27 A21,21 0 0,1 -13,24 L-19,28 L-25,22 L-21,16 A21,21 0 0,1 -24,9 L-31,7 L-31,-1 L-24,-3 A21,21 0 0,1 -21,-10 L-25,-16 L-19,-22 L-13,-18 A21,21 0 0,1 -6,-21 Z"
                                      transform="translate(0,-3)"
                                      fill="var(--rs-surface-3)" stroke="var(--rs-border-strong)" stroke-width="1.7" stroke-linejoin="round" />
                                <circle cx="0" cy="0" r="10.5" fill="var(--rs-surface-2)" stroke="var(--rs-warning)" stroke-width="2" />
                                <circle cx="0" cy="0" r="3.5" fill="var(--rs-warning)" />
                            </g>
                        </g>

                        {{-- Roda Gigi Kecil Berputar Berlawanan Arah Jarum Jam (bertautan) --}}
                        <g class="rs-gear-ccw">
                            <g transform="translate(348, 134)">
                                <path d="M-3,-18 L3,-18 L4.5,-13 A13,13 0 0,1 9,-11 L13,-14 L17,-10 L14,-6 A13,13 0 0,1 16,-1.5 L21,0 L21,6 L16,7.5 A13,13 0 0,1 14,12 L17,16 L13,20 L9,17 A13,13 0 0,1 4.5,19 L3,24 L-3,24 L-4.5,19 A13,13 0 0,1 -9,17 L-13,20 L-17,16 L-14,12 A13,13 0 0,1 -16,7.5 L-21,6 L-21,0 L-16,-1.5 A13,13 0 0,1 -14,-6 L-17,-10 L-13,-14 L-9,-11 A13,13 0 0,1 -4.5,-13 Z"
                                      transform="translate(0,-3)"
                                      fill="var(--rs-surface-1)" stroke="var(--rs-border-strong)" stroke-width="1.6" stroke-linejoin="round" />
                                <circle cx="0" cy="0" r="6" fill="var(--rs-surface-2)" stroke="var(--rs-text-3)" stroke-width="1.6" />
                            </g>
                        </g>

                        {{-- Kunci Pas (Wrench) Bergerak Mengencangkan Baut Modul --}}
                        <g class="rs-wrench-work">
                            <g transform="translate(260, 140)">
                                <path d="M4,24 L30,-2 C33,-5 38,-6 42,-4 L37,1 L41,5 L46,0 C48,4 47,9 44,12 C40,16 35,16 31,14 L12,33 C9,36 5,36 3,33 C1,31 1,27 4,24 Z"
                                      fill="var(--rs-surface-1)" stroke="var(--rs-text-2)" stroke-width="1.8" stroke-linejoin="round" />
                                <circle cx="8" cy="28" r="2.2" fill="var(--rs-warning)" />
                            </g>
                        </g>

                        {{-- Percikan halus tanda aktivitas perbaikan --}}
                        <g stroke="var(--rs-warning)" stroke-width="1.8" stroke-linecap="round">
                            <g class="rs-spark-1">
                                <line x1="256" y1="158" x2="249" y2="152" />
                                <line x1="259" y1="152" x2="257" y2="145" />
                            </g>
                            <g class="rs-spark-2">
                                <line x1="254" y1="166" x2="246" y2="168" />
                            </g>
                        </g>

                        {{-- Kerucut peringatan kecil di kanan bawah --}}
                        <g transform="translate(362, 162)">
                            <path d="M12,2 L20,26 L4,26 Z" fill="var(--rs-warning)" opacity="0.9" />
                            <rect x="8.2" y="11" width="7.6" height="3.2" fill="var(--rs-surface-1)" />
                            <rect x="6.5" y="18" width="11" height="3.2" fill="var(--rs-surface-1)" />
                            <rect x="1" y="25" width="22" height="3.5" rx="1.5" fill="var(--rs-border-strong)" />
                        </g>
                    </svg>

                    <div class="rs-hazard-rail" aria-hidden="true"></div>
                </div>

                {{-- Isi Informasi Pemeliharaan --}}
                <div class="rs-maint-body">
                    <h1 id="maint-heading" class="rs-maint-title">
                        {{ $maintenance['title'] ?? 'Sistem sedang dalam pemeliharaan' }}
                    </h1>
                    <p class="rs-maint-desc">
                        {{ $maintenance['message'] ?? 'Kami sedang melakukan pembaruan dan peningkatan stabilitas platform RedSim. Seluruh layanan sementara ditutup dan akan segera kembali normal.' }}
                    </p>

                    <div class="rs-progress-track" role="progressbar" aria-label="Pemeliharaan sedang berlangsung">
                        <div class="rs-progress-runner"></div>
                    </div>

                    <div class="rs-meta-grid">
                        <div class="rs-meta-box">
                            <div class="rs-meta-label">Status layanan</div>
                            <div class="rs-meta-value" style="color: var(--rs-warning);">
                                <svg width="15" height="15" fill="none" stroke="currentColor" stroke-width="1.8" viewBox="0 0 24 24" aria-hidden="true">
                                    <path stroke-linecap="round" stroke-linejoin="round" d="M10.325 4.317c.426-1.756 2.924-1.756 3.35 0a1.724 1.724 0 002.573 1.066c1.543-.94 3.31.826 2.37 2.37a1.724 1.724 0 001.065 2.572c1.756.426 1.756 2.924 0 3.35a1.724 1.724 0 00-1.066 2.573c.94 1.543-.826 3.31-2.37 2.37a1.724 1.724 0 00-2.572 1.065c-.426 1.756-2.924 1.756-3.35 0a1.724 1.724 0 00-2.573-1.066c-1.543.94-3.31-.826-2.37-2.37a1.724 1.724 0 00-1.065-2.572c-1.756-.426-1.756-2.924 0-3.35a1.724 1.724 0 001.066-2.573c-.94-1.543.826-3.31 2.37-2.37.996.608 2.296.07 2.572-1.065z"/>
                                    <path stroke-linecap="round" stroke-linejoin="round" d="M15 12a3 3 0 11-6 0 3 3 0 016 0z"/>
                                </svg>
                                <span>Sedang diperbaiki</span>
                            </div>
                        </div>

                        <div class="rs-meta-box">
                            <div class="rs-meta-label">Estimasi selesai</div>
                            <div class="rs-meta-value">
                                <svg width="15" height="15" fill="none" stroke="currentColor" stroke-width="1.8" viewBox="0 0 24 24" aria-hidden="true" style="color: var(--rs-text-3);">
                                    <path stroke-linecap="round" stroke-linejoin="round" d="M12 8v4l3 3m6-3a9 9 0 11-18 0 9 9 0 0118 0z"/>
                                </svg>
                                <span class="rs-mono">{{ !empty($maintenance['estimate']) ? $maintenance['estimate'] : 'Segera kembali' }}</span>
                            </div>
                        </div>

                        @if($startedFormatted)
                        <div class="rs-meta-box" style="grid-column: 1 / -1;">
                            <div class="rs-meta-label">Dimulai pada</div>
                            <div class="rs-meta-value rs-mono">{{ $startedFormatted }}</div>
                        </div>
                        @endif
                    </div>

                    @if(Auth::check() && Auth::user()->tier !== 'admin')
                    <div class="rs-user-strip">
                        <span>Masuk sebagai <strong style="color: var(--rs-text);">{{ Auth::user()->nama_lengkap ?: Auth::user()->name }}</strong>. Akses akun Anda akan aktif kembali secara otomatis setelah pemeliharaan selesai.</span>
                        <form method="POST" action="{{ route('keluar') }}" style="margin:0;">
                            @csrf
                            <button type="submit" class="rs-btn rs-btn-secondary" style="min-height:34px;padding:0 12px;font-size:13px;">Keluar akun</button>
                        </form>
                    </div>
                    @endif

                    <div class="rs-actions">
                        <button type="button" class="rs-btn rs-btn-primary" onclick="window.location.reload()">
                            <svg width="15" height="15" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24" aria-hidden="true">
                                <path stroke-linecap="round" stroke-linejoin="round" d="M4 4v5h.582m15.356 2A8.001 8.001 0 004.582 9m0 0H9m11 11v-5h-.581m0 0a8.003 8.003 0 01-15.357-2m15.357 2H15"/>
                            </svg>
                            <span>Muat ulang halaman</span>
                        </button>
                        @if($isPreview)
                        <a href="{{ route('admin.kesehatan-sistem') }}" class="rs-btn rs-btn-secondary">
                            Kembali ke Kesehatan Sistem
                        </a>
                        @endif
                    </div>
                </div>
            </section>
        </main>

        <footer class="rs-maint-footer">
            <span>RedSim — Platform Analisis Keamanan Web</span>
            @guest
            <a href="{{ route('oauth.google') }}" class="rs-admin-link" title="Khusus akun Administrator RedSim">
                <svg width="13" height="13" fill="none" stroke="currentColor" stroke-width="1.8" viewBox="0 0 24 24" aria-hidden="true">
                    <path stroke-linecap="round" stroke-linejoin="round" d="M12 15v2m-6 4h12a2 2 0 002-2v-6a2 2 0 00-2-2H6a2 2 0 00-2 2v6a2 2 0 002 2zm10-10V7a4 4 0 00-8 0v4h8z"/>
                </svg>
                <span>Akses Administrator</span>
            </a>
            @endguest
        </footer>
    </div>
</body>
</html>
