@extends('layouts.app')

@php
    $isKode     = ($scan->tipe_scan ?? 'url') === 'kode';
    $isBiasa    = ($scan->mode_scan ?? 'biasa') !== 'intens';
    $modeAiInit = $scan->mode_ai ?? 'dengan_ai';
    $modeRag    = $scan->mode_rag ?? 'dengan_rag';

    if ($isKode) {
        $stageItems = [
            ['id' => 1, 'min' => 0,  'label' => 'Ekstraksi & validasi kode', 'desc' => 'Membaca struktur baris, ukuran berkas, dan konteks bahasa pemrograman.'],
            ['id' => 2, 'min' => 30, 'label' => 'Pemeriksaan pola kerentanan (SAST)', 'desc' => 'Memindai titik injeksi, penanganan input, autentikasi, dan konfigurasi rawan.'],
            ['id' => 3, 'min' => 60, 'label' => $modeAiInit === 'dengan_ai' ? 'Evaluasi kontekstual AI & RAG' : 'Korelasi aturan keamanan', 'desc' => $modeAiInit === 'dengan_ai' ? 'Menyusun analisis dampak, pemetaan CWE/OWASP, dan rekomendasi kode perbaikan.' : 'Memetakan temuan terhadap kategori kerentanan standar CWE dan OWASP.'],
            ['id' => 4, 'min' => 88, 'label' => 'Penyusunan laporan hasil', 'desc' => 'Menghitung skor keamanan dan menyiapkan ringkasan temuan.'],
        ];
    } else {
        $rawStages  = \App\Models\Scan::pipelineStages();
        $wantedKeys = $isBiasa ? [1, 2, 3, 5, 6] : [1, 2, 3, 4, 5, 6];
        $stageItems = [];
        $countKeys  = count($wantedKeys);
        foreach ($wantedKeys as $idx => $key) {
            if (!isset($rawStages[$key])) continue;
            $st = $rawStages[$key];
            if ($key === 6 && $modeAiInit === 'tanpa_ai') {
                $st['label'] = 'Penyusunan laporan';
                $st['desc']  = 'Menghitung skor akhir dan merangkum seluruh temuan teknis.';
            }
            $stageItems[] = [
                'id'    => $key,
                'min'   => (int) floor(($idx / max(1, $countKeys)) * 90),
                'label' => $st['label'],
                'desc'  => $st['desc'],
            ];
        }
    }

    $retryUrl = $isKode
        ? route('analisis.kode')
        : route('analisis.url', ['target' => $scan->target]);

    $elapsedInitial = $scan->created_at ? max(0, (int) now()->diffInSeconds($scan->created_at, true)) : 0;
@endphp

@section('title', ($isKode ? 'Analisis Kode Berlangsung' : 'Pemindaian URL Berlangsung') . ' — RedSim')
@section('header', $isKode ? 'Analisis Kode' : 'Pemindaian URL')
@section('subheader', 'Memproses ' . $scan->target)

@section('content')
@include('components.rs-shell-styles')

<div class="fs-root scan-status"
     x-data="scanProgressView({
         status: @js($scan->status),
         step: @js($scan->progress_step ?? 'Memulai inisialisasi…'),
         persen: {{ (int) ($scan->progress_persen ?? 5) }},
         pipelineStage: {{ (int) ($scan->pipeline_stage ?? 0) }},
         isKode: {{ $isKode ? 'true' : 'false' }},
         stages: @js($stageItems),
         error: @js($scan->error_message ?? ''),
         elapsedSeconds: {{ $elapsedInitial }},
         statusUrl: @js(route('analisis.status', $scan)),
         resultUrl: @js(route('analisis.hasil', $scan))
     })"
     x-init="init()">

    {{-- ═════════ KEPALA HALAMAN ═════════ --}}
    <div class="fs-head">
        <div class="fs-head-text">
            <h1 class="fs-title"
                x-text="status === 'gagal'
                    ? ({{ $isKode ? "'Analisis Kode Gagal'" : "'Pemindaian URL Gagal'" }})
                    : (status === 'selesai'
                        ? ({{ $isKode ? "'Analisis Kode Selesai'" : "'Pemindaian URL Selesai'" }})
                        : ({{ $isKode ? "'Analisis Kode Berlangsung'" : "'Pemindaian URL Berlangsung'" }}))">
                {{ $isKode ? 'Analisis Kode Berlangsung' : 'Pemindaian URL Berlangsung' }}
            </h1>
            <p class="fs-subtitle">
                Target: <strong style="color:var(--rs-text)" class="rs-mono">{{ $scan->target }}</strong>
                <span style="color:var(--rs-text-4)">· #{{ substr($scan->id, 0, 8) }}</span>
            </p>
        </div>

        <div class="fs-head-meta">
            <div class="fs-pill"
                 :class="status === 'gagal' ? 'is-danger' : (status === 'selesai' ? 'is-success' : 'is-info')">
                <span class="rs-status-dot"
                      :class="status === 'memproses' ? 'rs-pulse-dot' : ''"
                      :style="status === 'gagal'
                          ? 'background:var(--rs-danger);'
                          : (status === 'selesai' ? 'background:var(--rs-success);' : 'background:var(--rs-info);')"></span>
                <span x-text="status === 'gagal' ? 'Gagal' : (status === 'selesai' ? 'Selesai' : 'Sedang berjalan')">Sedang berjalan</span>
            </div>

            <div class="fs-pill is-neutral" title="Durasi sejak pemindaian dimulai">
                <svg class="w-3.5 h-3.5" style="color:var(--rs-text-3)" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 8v4l3 3m6-3a9 9 0 11-18 0 9 9 0 0118 0z"/>
                </svg>
                <span class="rs-mono" x-text="elapsedFormatted">00:00</span>
            </div>
        </div>
    </div>

    <div class="fs-grid">

        {{-- ═════════ KOLOM KIRI: PROGRES + TAHAPAN / ERROR + LOG ═════════ --}}
        <div class="fs-main">

            {{-- Kartu 1: Status & Batang Progres --}}
            <section class="fs-card st-hero" :class="status === 'memproses' ? 'is-running' : ''" aria-live="polite">
                <div class="st-top-bar" x-show="status === 'memproses'" aria-hidden="true"></div>

                <div class="st-hero-row">
                    <div class="min-w-0 flex-1">
                        <p class="st-eyebrow" x-text="status === 'gagal' ? 'Proses terhenti' : (status === 'selesai' ? 'Seluruh tahap selesai — mengalihkan ke laporan…' : ('Tahap ' + currentOrder + ' dari ' + stages.length))"></p>
                        <h2 class="st-step-title" x-text="step">Memulai…</h2>
                    </div>
                    <div class="st-pct-wrap">
                        <span class="st-pct"
                              :style="status === 'gagal' ? 'color:var(--rs-danger)' : (status === 'selesai' ? 'color:var(--rs-success)' : 'color:var(--rs-text)')"
                              x-text="persen + '%'">0%</span>
                        <span class="st-pct-sub">progres</span>
                    </div>
                </div>

                <div class="st-meter" role="progressbar" :aria-valuenow="persen" aria-valuemin="0" aria-valuemax="100" aria-label="Progres analisis">
                    <div class="st-meter-fill"
                         :class="status === 'gagal' ? 'is-danger' : (status === 'selesai' ? 'is-success' : 'is-info')"
                         :style="'width:' + Math.max(4, Math.min(100, persen)) + '%'"></div>
                </div>

                <div class="st-meta-strip">
                    <span class="rs-tag">{{ $isKode ? 'Analisis Kode' : ('URL · ' . ucfirst($scan->mode_scan ?? 'biasa')) }}</span>
                    <span class="rs-tag">{{ $modeAiInit === 'dengan_ai' ? 'Scan + AI' : 'Scan tanpa AI' }}</span>
                    @if($modeAiInit === 'dengan_ai')
                        <span class="rs-tag">{{ $modeRag === 'dengan_rag' ? 'Dengan RAG' : 'Tanpa RAG' }}</span>
                    @endif
                    <span class="st-poll-note" x-show="status === 'memproses'">Diperbarui otomatis setiap 2 detik</span>
                </div>
            </section>

            {{-- Kartu 2A: State Gagal (Alasan jelas + Tombol Coba Lagi) --}}
            <section class="fs-card st-fail" x-show="status === 'gagal'" x-cloak role="alert">
                <div class="st-fail-head">
                    <span class="st-fail-icon" aria-hidden="true">
                        <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 9v2m0 4h.01m-6.938 4h13.856c1.54 0 2.502-1.667 1.732-3L13.732 4c-.77-1.333-2.694-1.333-3.464 0L3.34 16c-.77 1.333.192 3 1.732 3z"/></svg>
                    </span>
                    <div class="min-w-0 flex-1">
                        <h2 class="fs-card-title">Pemindaian tidak dapat diselesaikan</h2>
                        <p class="fs-card-hint">Periksa penyebab di bawah ini, lalu ulangi pemindaian atau buka laporan parsial bila tersedia.</p>
                    </div>
                </div>

                <div class="st-fail-reason" x-show="error">
                    <span class="st-fail-label">Detail kendala</span>
                    <p x-text="error"></p>
                </div>

                <div class="st-fail-actions">
                    <a href="{{ $retryUrl }}" class="btn-primary">
                        <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4 4v5h.582m15.356 2A8.001 8.001 0 004.582 9m0 0H9m11 11v-5h-.581m0 0a8.003 8.003 0 01-15.357-2m15.357 2H15"/></svg>
                        <span>Coba Lagi</span>
                    </a>
                    <a href="{{ route('laporan.detail', $scan) }}" class="fs-btn">Lihat Detail Laporan</a>
                    <a href="{{ route('laporan.index') }}" class="fs-btn">Ke Riwayat Scan</a>
                </div>
            </section>

            {{-- Kartu 2B: Daftar Tahapan Pipeline --}}
            <section class="fs-card" x-show="status !== 'gagal'" aria-labelledby="st-h-pipeline">
                <div class="fs-card-head">
                    <div>
                        <h2 id="st-h-pipeline" class="fs-card-title">Tahapan pemeriksaan</h2>
                        <p class="fs-card-hint">Urutan proses yang dijalankan sistem sebelum menghasilkan laporan akhir.</p>
                    </div>
                    <span class="fs-badge" x-text="doneCount + ' / ' + stages.length + ' selesai'">0 / {{ count($stageItems) }} selesai</span>
                </div>

                <ol class="st-stage-list">
                    <template x-for="(item, idx) in stages" :key="item.id">
                        <li class="st-stage" :class="'is-' + stateOf(idx)">
                            <span class="st-stage-indicator" aria-hidden="true">
                                <svg x-show="stateOf(idx) === 'done'" class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2.4" d="M5 13l4 4L19 7"/></svg>
                                <span x-show="stateOf(idx) === 'active'" class="w-4 h-4 rounded-full border-2 border-t-transparent animate-spin" style="border-color:currentColor;border-top-color:transparent;"></span>
                                <span x-show="stateOf(idx) === 'pending'" class="rs-mono text-xs" x-text="idx + 1"></span>
                            </span>

                            <div class="min-w-0 flex-1">
                                <div class="st-stage-top">
                                    <h3 x-text="item.label"></h3>
                                    <span class="st-stage-chip"
                                          :class="'is-' + stateOf(idx)"
                                          x-text="stateOf(idx) === 'done' ? '✓ Selesai' : (stateOf(idx) === 'active' ? 'Berjalan' : 'Menunggu')"></span>
                                </div>
                                <p x-text="item.desc"></p>
                            </div>
                        </li>
                    </template>
                </ol>
            </section>

            {{-- Kartu 3: Panel Lipat Log Aktivitas Langsung --}}
            <section class="fs-card st-log-card">
                <button type="button" class="st-log-toggle" @click="logOpen = !logOpen" :aria-expanded="logOpen">
                    <div class="flex items-center gap-2 min-w-0">
                        <span class="fs-card-title">Catatan progres langsung</span>
                        <span class="rs-tag rs-mono" x-text="logs.length + ' entri'"></span>
                    </div>
                    <svg class="w-4 h-4 shrink-0 transition-transform duration-150" :class="logOpen ? 'rotate-180' : ''" style="color:var(--rs-text-3)" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.75" d="m6 9 6 6 6-6"/></svg>
                </button>

                <div class="st-log-body" x-show="logOpen" x-transition>
                    <ul class="st-log-list">
                        <template x-for="(entry, i) in logs" :key="i">
                            <li>
                                <span class="st-log-time rs-mono" x-text="entry.time"></span>
                                <span class="st-log-msg" x-text="entry.msg"></span>
                                <span class="st-log-pct rs-mono" x-text="entry.pct + '%'"></span>
                            </li>
                        </template>
                    </ul>
                </div>
            </section>
        </div>

        {{-- ═════════ KOLOM KANAN: RINGKASAN KONFIGURASI + AKSI ═════════ --}}
        <aside class="fs-rail" aria-label="Ringkasan pemindaian">

            <section class="fs-card fs-summary">
                <h2 class="fs-card-title">Ringkasan pemindaian</h2>
                <dl class="fs-rows">
                    <div class="fs-row">
                        <dt>Target</dt>
                        <dd class="is-mono">{{ $scan->target }}</dd>
                    </div>
                    <div class="fs-row">
                        <dt>Jenis modul</dt>
                        <dd>{{ $isKode ? 'Analisis Kode (SAST)' : 'Pemindaian URL' }}</dd>
                    </div>
                    <div class="fs-row">
                        <dt>Kedalaman</dt>
                        <dd>{{ $isKode ? 'Otomatis menyeluruh' : ($isBiasa ? 'Scan Biasa' : 'Scan Intens') }}</dd>
                    </div>
                    <div class="fs-row">
                        <dt>Mode analisis</dt>
                        <dd>{{ $modeAiInit === 'dengan_ai' ? 'Scan + AI' : 'Scan tanpa AI' }}</dd>
                    </div>
                    <div class="fs-row">
                        <dt>Sumber pengetahuan</dt>
                        <dd>{{ $modeAiInit === 'tanpa_ai' ? 'Tidak aktif' : ($modeRag === 'dengan_rag' ? 'Dengan RAG' : 'Tanpa RAG') }}</dd>
                    </div>
                    @if(!empty($scan->model_ai) && $modeAiInit === 'dengan_ai')
                    <div class="fs-row">
                        <dt>Model AI</dt>
                        <dd class="is-mono">{{ $scan->model_ai }}</dd>
                    </div>
                    @endif
                    <div class="fs-row">
                        <dt>Waktu mulai</dt>
                        <dd class="is-mono">{{ $scan->created_at ? $scan->created_at->format('H:i:s') . ' WIB' : '-' }}</dd>
                    </div>
                    <div class="fs-row" style="border-bottom:0;padding-bottom:0;">
                        <dt>Durasi berjalan</dt>
                        <dd class="is-mono" x-text="elapsedFormatted">00:00</dd>
                    </div>
                </dl>

                <div class="fs-ready" :class="status === 'selesai' ? 'is-ready' : (status === 'gagal' ? 'is-warning' : '')">
                    <svg class="w-4 h-4 shrink-0 mt-0.5" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M13 16h-1v-4h-1m1-4h.01M21 12a9 9 0 11-18 0 9 9 0 0118 0z"/>
                    </svg>
                    <p x-text="status === 'selesai'
                        ? 'Laporan siap dibuka. Mengalihkan secara otomatis…'
                        : (status === 'gagal'
                            ? 'Pemindaian berhenti sebelum selesai. Gunakan tombol Coba Lagi untuk mengulangi.'
                            : 'Proses tetap berjalan di latar belakang meskipun Anda membuka menu lain. Hasil otomatis tersimpan di Riwayat Scan.')"></p>
                </div>
            </section>

            {{-- Bar Aksi --}}
            <div class="fs-action">
                <a x-show="status === 'selesai'" x-cloak
                   href="{{ route('analisis.hasil', $scan) }}"
                   class="btn-primary fs-submit">
                    <span>Buka Hasil Analisis</span>
                    <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M14 5l7 7m0 0l-7 7m7-7H3"/></svg>
                </a>

                <a x-show="status === 'gagal'" x-cloak
                   href="{{ $retryUrl }}"
                   class="btn-primary fs-submit">
                    <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4 4v5h.582m15.356 2A8.001 8.001 0 004.582 9m0 0H9m11 11v-5h-.581m0 0a8.003 8.003 0 01-15.357-2m15.357 2H15"/></svg>
                    <span>Ulangi Pemindaian</span>
                </a>

                <a href="{{ route('laporan.index') }}" class="fs-btn fs-secondary">Buka Riwayat Scan</a>
                <a href="{{ $retryUrl }}" x-show="status === 'memproses'" class="fs-btn fs-secondary">Konfigurasi Pemindaian Baru</a>
            </div>
        </aside>

        {{-- ═════════ PANDUAN BAWAH 3 KOLOM ═════════ --}}
        <section class="fs-card fs-guide" aria-labelledby="st-h-guide">
            <h2 id="st-h-guide" class="fs-card-title">Apa yang dikerjakan sistem saat ini</h2>
            <ul class="fs-guide-list">
                <li>
                    <span class="fs-guide-icon">
                        <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 12l2 2 4-4m5.618-4.016A11.955 11.955 0 0112 2.944a11.955 11.955 0 01-8.618 3.04A12.02 12.02 0 003 9c0 5.591 3.824 10.29 9 11.622 5.176-1.332 9-6.03 9-11.622 0-1.042-.133-2.052-.382-3.016z"/></svg>
                    </span>
                    <div>
                        <h3>{{ $isKode ? 'Deteksi celah kode sumber' : 'Pemeriksaan berlapis' }}</h3>
                        <p>{{ $isKode ? 'Memeriksa alur input pengguna, kueri basis data, eksekusi perintah, dan potensi kebocoran kredensial.' : 'Mengumpulkan informasi DNS/SSL, security headers, reputasi domain, dan indikator eksposur layanan.' }}</p>
                    </div>
                </li>
                <li>
                    <span class="fs-guide-icon">
                        <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 11H5m14 0a2 2 0 012 2v6a2 2 0 01-2 2H5a2 2 0 01-2-2v-6a2 2 0 012-2m14 0V9a2 2 0 00-2-2M5 11V9a2 2 0 012-2m0 0V5a2 2 0 012-2h6a2 2 0 012 2v2M7 7h10"/></svg>
                    </span>
                    <div>
                        <h3>Korelasi referensi standar</h3>
                        <p>Setiap indikasi kerentanan dipetakan ke standar NVD CVE, CWE, CAPEC, MITRE ATT&amp;CK, dan OWASP bila relevan.</p>
                    </div>
                </li>
                <li>
                    <span class="fs-guide-icon">
                        <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 17v-2m3 2v-4m3 4v-6m2 10H7a2 2 0 01-2-2V5a2 2 0 012-2h5.586a1 1 0 01.707.293l5.414 5.414a1 1 0 01.293.707V19a2 2 0 01-2 2z"/></svg>
                    </span>
                    <div>
                        <h3>Otomatis beralih ke hasil</h3>
                        <p>Begitu progres mencapai 100%, Anda langsung diarahkan ke laporan lengkap beserta panduan remediasi.</p>
                    </div>
                </li>
            </ul>
        </section>
    </div>
</div>

<style>
.scan-status .st-hero { position: relative; overflow: hidden; }
.scan-status .st-top-bar {
  position: absolute; top: 0; left: 0; right: 0; height: 2px;
  background: var(--rs-border); overflow: hidden;
}
.scan-status .st-top-bar::after {
  content: ''; display: block; width: 35%; height: 100%;
  background: var(--rs-red-400);
  animation: st-slide 1.8s ease-in-out infinite;
}
@keyframes st-slide {
  0%   { transform: translateX(-100%); }
  100% { transform: translateX(390%); }
}
@media (prefers-reduced-motion: reduce) {
  .scan-status .st-top-bar::after { animation: none; width: 100%; opacity: .5; }
}

.scan-status .st-hero-row { display: flex; align-items: flex-start; justify-content: space-between; gap: 16px; }
.scan-status .st-eyebrow { margin: 0 0 4px; font-size: 12px; color: var(--rs-text-3); }
.scan-status .st-step-title { margin: 0; font-size: clamp(16px, 1rem + .4vw, 20px); font-weight: 600; color: var(--rs-text); line-height: 1.35; overflow-wrap: anywhere; }
.scan-status .st-pct-wrap { display: flex; flex-direction: column; align-items: flex-end; flex-shrink: 0; }
.scan-status .st-pct { font-family: var(--rs-font-mono); font-size: clamp(26px, 1.4rem + .8vw, 34px); font-weight: 700; line-height: 1; font-variant-numeric: tabular-nums; }
.scan-status .st-pct-sub { margin-top: 4px; font-size: 11px; color: var(--rs-text-4); }

.scan-status .st-meter {
  width: 100%; height: 10px; border-radius: 999px;
  background: var(--rs-surface-3); border: 1px solid var(--rs-border); overflow: hidden;
}
.scan-status .st-meter-fill {
  height: 100%; border-radius: 999px; transition: width .5s ease, background-color .3s ease;
}
.scan-status .st-meter-fill.is-info    { background: var(--rs-info); }
.scan-status .st-meter-fill.is-success { background: var(--rs-success); }
.scan-status .st-meter-fill.is-danger  { background: var(--rs-danger); }

.scan-status .st-meta-strip { display: flex; flex-wrap: wrap; align-items: center; gap: 6px; }
.scan-status .st-poll-note { margin-left: auto; font-size: 11px; color: var(--rs-text-4); }

/* Tahapan */
.scan-status .st-stage-list { display: flex; flex-direction: column; gap: 10px; margin: 0; padding: 0; list-style: none; }
.scan-status .st-stage {
  display: flex; align-items: flex-start; gap: 12px; padding: 12px 14px;
  background: var(--rs-surface-3); border: 1px solid var(--rs-border); border-radius: var(--rs-r-sm);
  transition: border-color .2s, background .2s, opacity .2s;
}
.scan-status .st-stage.is-done {
  background: var(--rs-success-bg); border-color: var(--rs-success-border);
}
.scan-status .st-stage.is-active {
  background: var(--rs-info-bg); border-color: var(--rs-info-border);
}
.scan-status .st-stage.is-pending { opacity: .62; }

.scan-status .st-stage-indicator {
  display: inline-flex; align-items: center; justify-content: center; flex-shrink: 0;
  width: 28px; height: 28px; border-radius: var(--rs-r-sm);
  background: var(--rs-surface-2); border: 1px solid var(--rs-border); color: var(--rs-text-3);
}
.scan-status .st-stage.is-done .st-stage-indicator {
  color: var(--rs-success); background: var(--rs-surface-1); border-color: var(--rs-success-border);
}
.scan-status .st-stage.is-active .st-stage-indicator {
  color: var(--rs-info); background: var(--rs-surface-1); border-color: var(--rs-info-border);
}

.scan-status .st-stage-top { display: flex; flex-wrap: wrap; align-items: center; justify-content: space-between; gap: 8px; }
.scan-status .st-stage h3 { margin: 0; font-size: 13px; font-weight: 600; color: var(--rs-text); }
.scan-status .st-stage p { margin: 3px 0 0; font-size: 12px; line-height: 1.5; color: var(--rs-text-3); }

.scan-status .st-stage-chip {
  display: inline-flex; align-items: center; padding: 1px 8px; border-radius: 999px;
  font-size: 11px; font-weight: 600; border: 1px solid var(--rs-border); color: var(--rs-text-3); background: var(--rs-surface-2);
}
.scan-status .st-stage-chip.is-done { color: var(--rs-success); border-color: var(--rs-success-border); background: var(--rs-surface-1); }
.scan-status .st-stage-chip.is-active { color: var(--rs-info); border-color: var(--rs-info-border); background: var(--rs-surface-1); }

/* State Gagal */
.scan-status .st-fail { border-color: var(--rs-danger-border); }
.scan-status .st-fail-head { display: flex; align-items: flex-start; gap: 12px; }
.scan-status .st-fail-icon {
  display: inline-flex; align-items: center; justify-content: center; flex-shrink: 0;
  width: 36px; height: 36px; border-radius: var(--rs-r-sm);
  color: var(--rs-danger); background: var(--rs-danger-bg); border: 1px solid var(--rs-danger-border);
}
.scan-status .st-fail-reason {
  padding: 12px 14px; background: var(--rs-danger-bg); border: 1px solid var(--rs-danger-border); border-radius: var(--rs-r-sm);
}
.scan-status .st-fail-label { display: block; margin-bottom: 4px; font-size: 11px; font-weight: 600; color: var(--rs-danger); }
.scan-status .st-fail-reason p { margin: 0; font-size: 12px; line-height: 1.6; color: var(--rs-text); overflow-wrap: anywhere; }
.scan-status .st-fail-actions { display: flex; flex-wrap: wrap; gap: 10px; }

/* Log langsung */
.scan-status .st-log-card { gap: 0; padding: 0; overflow: hidden; }
.scan-status .st-log-toggle {
  display: flex; align-items: center; justify-content: space-between; gap: 12px;
  width: 100%; min-height: 48px; padding: 14px clamp(16px, 2vw, 22px);
  background: transparent; border: 0; cursor: pointer; text-align: left;
}
.scan-status .st-log-body {
  padding: 12px clamp(16px, 2vw, 22px) 16px;
  border-top: 1px solid var(--rs-border); background: var(--rs-surface-1);
}
.scan-status .st-log-list {
  display: flex; flex-direction: column; gap: 6px; margin: 0; padding: 0; list-style: none;
  max-height: 180px; overflow-y: auto;
}
.scan-status .st-log-list li {
  display: flex; align-items: baseline; gap: 10px; font-size: 12px; line-height: 1.5;
}
.scan-status .st-log-time { flex-shrink: 0; color: var(--rs-text-4); font-size: 11px; }
.scan-status .st-log-msg { flex: 1; min-width: 0; color: var(--rs-text-2); overflow-wrap: anywhere; }
.scan-status .st-log-pct { flex-shrink: 0; color: var(--rs-text-3); font-size: 11px; }
</style>

<script>
function scanProgressView(cfg) {
    function nowTimeStr() {
        const d = new Date();
        return [d.getHours(), d.getMinutes(), d.getSeconds()].map(n => String(n).padStart(2, '0')).join(':');
    }

    return {
        status: cfg.status || 'memproses',
        step: cfg.step || 'Memulai…',
        persen: Number(cfg.persen) || 5,
        pipelineStage: Number(cfg.pipelineStage) || 0,
        isKode: Boolean(cfg.isKode),
        stages: Array.isArray(cfg.stages) ? cfg.stages : [],
        error: cfg.error || '',
        elapsed: Number(cfg.elapsedSeconds) || 0,

        logOpen: true,
        logs: [],
        pollTimer: null,
        clockTimer: null,

        get elapsedFormatted() {
            const m = Math.floor(this.elapsed / 60);
            const s = this.elapsed % 60;
            return String(m).padStart(2, '0') + ':' + String(s).padStart(2, '0');
        },

        activeStageIndex() {
            if (this.status === 'selesai') return this.stages.length;
            if (!this.isKode && this.pipelineStage > 0) {
                const foundIdx = this.stages.findIndex(s => Number(s.id) === Number(this.pipelineStage));
                if (foundIdx !== -1) return foundIdx;
                // Bila pipelineStage berada di tahap yang dilewati mode biasa (mis. tahap 4), pilih tahap berikutnya
                const nextIdx = this.stages.findIndex(s => Number(s.id) > Number(this.pipelineStage));
                return nextIdx !== -1 ? nextIdx : (this.stages.length - 1);
            }
            let activeIdx = 0;
            for (let i = 0; i < this.stages.length; i++) {
                if (this.persen >= Number(this.stages[i].min || 0)) activeIdx = i;
            }
            return activeIdx;
        },

        stateOf(idx) {
            if (this.status === 'selesai') return 'done';
            const act = this.activeStageIndex();
            if (idx < act) return 'done';
            if (idx === act) return 'active';
            return 'pending';
        },

        get doneCount() {
            if (this.status === 'selesai') return this.stages.length;
            return Math.min(this.stages.length, this.activeStageIndex());
        },

        get currentOrder() {
            return Math.min(this.stages.length, this.activeStageIndex() + 1);
        },

        pushLog(msg, pct) {
            const clean = (msg || '').trim();
            if (!clean) return;
            const last = this.logs[this.logs.length - 1];
            if (last && last.msg === clean && last.pct === pct) return;
            this.logs.push({ time: nowTimeStr(), msg: clean, pct: pct });
        },

        init() {
            this.pushLog(this.step, this.persen);

            if (this.status === 'selesai') {
                window.location = cfg.resultUrl;
                return;
            }
            if (this.status === 'gagal') return;

            this.clockTimer = setInterval(() => {
                if (this.status === 'memproses') this.elapsed++;
            }, 1000);

            this.pollTimer = setInterval(async () => {
                if (document.hidden) return;
                try {
                    const r = await fetch(cfg.statusUrl, {
                        headers: { 'Accept': 'application/json', 'X-Requested-With': 'XMLHttpRequest' }
                    });
                    const d = await r.json();
                    this.status = d.status || this.status;
                    if (d.progress_step) this.step = d.progress_step;
                    if (typeof d.progress_persen === 'number') this.persen = d.progress_persen;
                    if (typeof d.pipeline_stage === 'number') this.pipelineStage = d.pipeline_stage;
                    this.error = d.error_message || '';
                    this.pushLog(this.step, this.persen);

                    if (d.status === 'selesai') {
                        this.persen = 100;
                        this.step = 'Analisis selesai — mengalihkan ke laporan…';
                        this.pushLog(this.step, 100);
                        clearInterval(this.pollTimer);
                        clearInterval(this.clockTimer);
                        setTimeout(() => { window.location = cfg.resultUrl; }, 900);
                    } else if (d.status === 'gagal') {
                        clearInterval(this.pollTimer);
                        clearInterval(this.clockTimer);
                    }
                } catch (e) {
                    console.error(e);
                }
            }, 2000);
        }
    };
}
</script>
@endsection
