@extends('layouts.app')
@section('title', 'Pemindaian URL — RedSim')
@section('header', 'Pemindaian URL')
@section('subheader', 'Konfigurasikan target dan analisis keamanan mendalam berbasis AI.')
@section('page_feature', 'pemindai-url')

@section('content')
@php
    $scanToday = Auth::user()->scan_count_today ?? 0;
    $maxScan = (int) config('services.limits.max_scans_per_day_free', 10);
    $scanPercent = min(100, max(0, round(($scanToday / max(1, $maxScan)) * 100)));
    $userAiCfg = Auth::check() ? \App\Models\UserAiConfig::getActiveForUser(Auth::id()) : null;
    $hasPersonalAi = (bool) ($userAiCfg && !empty($userAiCfg->getActiveKey()));
@endphp

<div class="pemindaian-URL"
     x-data="urlScannerForm({
         initialUrl: '{{ old('url', request('target') ?? request('url')) }}',
         initialModeScan: '{{ old('mode_scan', 'biasa') }}',
         initialModeAi: '{{ old('mode_ai', 'dengan_ai') }}',
         initialModeRag: '{{ old('mode_rag', 'dengan_rag') }}',
         initialModelAi: '{{ old('model_ai', '') }}',
         initialDisclaimer: {{ old('disclaimer_check') ? 'true' : 'false' }}
     })"
     x-init="init()">

    {{-- ════════════════════════════════════════════════════════════════════════
         KEPALA HALAMAN (Page Header Banner)
         ════════════════════════════════════════════════════════════════════════ --}}
    <div class="kepala-halaman">
        <div class="pengantar-halaman">
            <div class="konteks-produk">REDSIM / ANALISIS KEAMANAN</div>
            <h1 class="judul-halaman">Pemindaian URL</h1>
            <p class="deskripsi-halaman">Konfigurasikan target dan analisis keamanan mendalam berbasis AI.</p>
        </div>

        <div class="status-layanan-dan">
            {{-- AI Aktif Pill (Hijau saat tersedia, Biru saat memeriksa, Amber saat belum diatur, Merah saat gangguan) --}}
            <div class="status-AI rs-status"
                 :style="aiStatus === 'available'
                     ? 'border: 1px solid var(--rs-success-border); background: var(--rs-success-bg);'
                     : (aiStatus === 'checking'
                         ? 'border: 1px solid var(--rs-info-border); background: var(--rs-info-bg);'
                         : (aiStatus === 'unconfigured'
                             ? 'border: 1px solid var(--rs-warning-border); background: var(--rs-warning-bg);'
                             : 'border: 1px solid var(--rs-danger-border); background: var(--rs-danger-bg);'))">
                <span class="rs-status-dot"
                      :class="aiStatus === 'checking' ? 'rs-pulse-dot' : ''"
                      :style="aiStatus === 'available'
                          ? 'background: var(--rs-success);'
                          : (aiStatus === 'checking'
                              ? 'background: var(--rs-info);'
                              : (aiStatus === 'unconfigured' ? 'background: var(--rs-warning);' : 'background: var(--rs-danger);'))"></span>
                <span class="status-layanan"
                      :style="aiStatus === 'available'
                          ? 'color: var(--rs-success);'
                          : (aiStatus === 'checking'
                              ? 'color: var(--rs-info);'
                              : (aiStatus === 'unconfigured' ? 'color: var(--rs-warning);' : 'color: var(--rs-danger);'))"
                      x-text="aiStatus === 'available' ? 'AI aktif' : (aiStatus === 'checking' ? 'Memeriksa...' : (aiStatus === 'unconfigured' ? 'AI belum diatur' : 'AI terbatas'))">Memeriksa...</span>
            </div>

            {{-- Daily Usage Counter --}}
            <div class="penggunaan-harian">
                <div class="div-2">
                    <span class="label-penggunaan">Scan hari ini</span>
                    <p class="nilai-penggunaan">
                        <span class="text-wrapper">{{ $scanToday }}</span>
                        <span class="span"> / {{ $maxScan }}</span>
                    </p>
                </div>
                <div class="kuota-penggunaan">
                    <div class="kuota-terpakai"
                         style="width: {{ $scanPercent }}%; background-color: {{ $scanPercent >= 90 ? 'var(--rs-danger)' : ($scanPercent >= 70 ? 'var(--rs-warning)' : 'var(--rs-success)') }};"></div>
                </div>
            </div>
        </div>
    </div>

    {{-- Peringatan Wajib Atur Model AI Pribadi --}}
    @if(!$hasPersonalAi)
    <div class="w-full p-4 rounded-xl flex flex-col sm:flex-row sm:items-center justify-between gap-3.5"
         role="alert"
         style="background:var(--rs-warning-bg);border:1px solid var(--rs-warning-border);">
        <div class="flex items-start gap-3 min-w-0">
            <svg class="w-5 h-5 shrink-0 mt-0.5" style="color:var(--rs-warning);" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true">
                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 9v2m0 4h.01m-6.938 4h13.856c1.54 0 2.502-1.667 1.732-3L13.732 4c-.77-1.333-2.694-1.333-3.464 0L3.34 16c-.77 1.333.192 3 1.732 3z"/>
            </svg>
            <div class="min-w-0">
                <p class="text-sm font-semibold" style="color:var(--rs-warning);">Model AI pribadi belum diatur</p>
                <p class="text-xs leading-relaxed mt-0.5" style="color:var(--rs-text-2);">
                    Setiap pengguna wajib menghubungkan API Key atau akun Google AI pribadinya terlebih dahulu sebelum memulai pemindaian berbasis AI.
                </p>
            </div>
        </div>
        <a href="{{ route('profile.ai') }}"
           class="btn-secondary shrink-0 justify-center no-underline"
           style="min-height:40px;font-size:13px;white-space:nowrap;">
            Atur Model AI sekarang
        </a>
    </div>
    @endif

    {{-- Error Banner --}}
    @if($errors->any())
    <div class="w-full p-4 rounded-xl border border-red-500/30 bg-red-500/10 text-red-300 text-sm flex items-start gap-3">
        <svg class="w-5 h-5 text-red-400 shrink-0 mt-0.5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 9v2m0 4h.01m-6.938 4h13.856c1.54 0 2.502-1.667 1.732-3L13.732 4c-.77-1.333-2.694-1.333-3.464 0L3.34 16c-.77 1.333.192 3 1.732 3z"/>
        </svg>
        <div class="flex-1">
            <p class="font-semibold text-red-200 mb-1">Perhatian saat konfigurasi:</p>
            <ul class="list-disc list-inside space-y-0.5 text-xs text-red-300/90">
                @foreach($errors->all() as $error)
                    <li>{{ $error }}</li>
                @endforeach
            </ul>
        </div>
    </div>
    @endif

    {{-- Main Form Container --}}
    <form method="POST" action="{{ route('analisis.url') }}" class="w-full flex flex-col gap-6" id="formPemindaianUrl" @submit="onSubmit($event)">
        @csrf

        {{-- ════════════════════════════════════════════════════════════════════════
             2-COLUMN SECTION: FORMULIR & RINGKASAN
             ════════════════════════════════════════════════════════════════════════ --}}
        <div class="konfigurasi">

            {{-- ── LEFT COLUMN: FORMULIR KONFIGURASI ── --}}
            <div class="formulir-konfigurasi">

                {{-- ──────── STEP 01: Target & Mode Pemindaian ──────── --}}
                <div class="target-dan-mode">
                    <div class="kepala-konfigurasi">
                        <div class="langkah-konfigurasi">
                            <span class="nomor-langkah">01</span>
                        </div>
                        <div class="keterangan-bagian">
                            <h2 class="text-wrapper-2">Target &amp; mode pemindaian</h2>
                            <p class="petunjuk-bagian">Tentukan URL dan kedalaman pemeriksaan yang Anda butuhkan.</p>
                        </div>
                    </div>

                    {{-- Target URL Input --}}
                    <div class="div-3">
                        <div class="div-2 w-full justify-between">
                            <label for="url" class="label-kolom">
                                <span class="text-wrapper">URL Target </span>
                                <span class="text-wrapper-3">*</span>
                            </label>
                            <button type="button"
                                    @click="$dispatch('open-help', { feature: 'pemindai-url' })"
                                    class="circle-help hover:opacity-80 transition-opacity"
                                    aria-label="Panduan Target URL"
                                    title="Panduan Target URL">
                                <svg class="vector w-4 h-4" style="color:var(--rs-red-500)" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M8.228 9c.549-1.165 2.03-2 3.772-2 2.21 0 4 1.343 4 3 0 1.4-1.278 2.575-3.006 2.907-.542.104-.994.54-.994 1.093m0 3h.01M21 12a9 9 0 11-18 0 9 9 0 0118 0z"/>
                                </svg>
                            </button>
                        </div>

                        <div class="masukan-URL-kosong">
                            <div class="vector-wrapper">
                                <svg class="img w-4 h-4 text-rs-red" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.8" d="M21 12a9 9 0 01-9 9m9-9a9 9 0 00-9-9m9 9H3m9 9a9 9 0 01-9-9m9 9c1.657 0 3-4.03 3-9s-1.343-9-3-9"/>
                                </svg>
                            </div>
                            <input type="url"
                                   id="url"
                                   name="url"
                                   x-model="targetUrl"
                                   required
                                   autocomplete="url"
                                   placeholder="https://contoh.com"
                                   class="bg-transparent border-none outline-none font-mono text-base sm:text-sm w-full min-w-0">
                        </div>
                        <p class="petunjuk-URL">
                            <span class="text-wrapper-4">Masukkan URL lengkap termasuk </span>
                            <span class="text-wrapper-5">https://</span>
                        </p>
                    </div>

                    {{-- Mode Selection Cards --}}
                    <div class="pemilihan-mode">
                        <label class="text-wrapper-6">Mode Pemindaian</label>
                        <div class="rs-url-choice-grid">
                            {{-- Option 1: Scan Biasa --}}
                            <div class="cursor-pointer transition-all duration-200"
                                 :class="modeScan === 'biasa' ? 'pilihan-konfigurasi' : 'pilihan-konfigurasi-2'"
                                 @click="modeScan = 'biasa'">
                                <input type="radio" name="mode_scan" value="biasa" class="sr-only" :checked="modeScan === 'biasa'">
                                
                                <div class="identitas-pilihan">
                                    <div class="vector-wrapper">
                                        <svg class="vector-2 w-4 h-4 text-rs-red" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M21 21l-6-6m2-5a7 7 0 11-14 0 7 7 0 0114 0z"/>
                                        </svg>
                                    </div>
                                    <span class="nama-pilihan">Scan Biasa</span>
                                    <div class="tombol-radio">
                                        <div x-show="modeScan === 'biasa'" class="pilihan-aktif"></div>
                                    </div>
                                </div>

                                <div class="kategori-pilihan">STANDAR</div>
                                <p class="deskripsi-pilihan">Pemindaian cepat menggunakan VirusTotal &amp; URLScan. Tidak butuh verifikasi kepemilikan.</p>

                                <div class="cakupan-pilihan">
                                    <div class="label-cakupan"><span class="nama-cakupan">Reputasi Domain</span></div>
                                    <div class="label-cakupan"><span class="nama-cakupan">SSL Check</span></div>
                                    <div class="label-cakupan"><span class="nama-cakupan">Security Headers</span></div>
                                </div>
                            </div>

                            {{-- Option 2: Scan Intens --}}
                            <div class="cursor-pointer transition-all duration-200"
                                 :class="modeScan === 'intens' ? 'pilihan-konfigurasi' : 'pilihan-konfigurasi-2'"
                                 @click="modeScan = 'intens'">
                                <input type="radio" name="mode_scan" value="intens" class="sr-only" :checked="modeScan === 'intens'">
                                
                                <div class="identitas-pilihan">
                                    <div class="vector-wrapper">
                                        <svg class="vector-3 w-4 h-4 text-rs-red" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M13 10V3L4 14h7v7l9-11h-7z"/>
                                        </svg>
                                    </div>
                                    <span class="nama-pilihan">Scan Intens</span>
                                    <div class="tombol-radio" :class="modeScan === 'intens' ? '' : 'opacity-60'">
                                        <div x-show="modeScan === 'intens'" class="pilihan-aktif"></div>
                                    </div>
                                </div>

                                <div :class="modeScan === 'intens' ? 'kategori-pilihan' : 'kategori-pilihan-2'">DIDUKUNG AI</div>
                                <p class="deskripsi-pilihan">Pemindaian mendalam. Membutuhkan verifikasi kepemilikan domain terlebih dahulu.</p>

                                <div class="cakupan-pilihan">
                                    <div :class="modeScan === 'intens' ? 'label-cakupan' : 'nama-cakupan-wrapper'"><span :class="modeScan === 'intens' ? 'nama-cakupan' : 'nama-cakupan-2'">File Sensitif</span></div>
                                    <div :class="modeScan === 'intens' ? 'label-cakupan' : 'nama-cakupan-wrapper'"><span :class="modeScan === 'intens' ? 'nama-cakupan' : 'nama-cakupan-2'">IP &amp; ASN</span></div>
                                    <div :class="modeScan === 'intens' ? 'label-cakupan' : 'nama-cakupan-wrapper'"><span :class="modeScan === 'intens' ? 'nama-cakupan' : 'nama-cakupan-2'">Analisis AI</span></div>
                                </div>
                            </div>
                        </div>

                        {{-- Notice when Intens is chosen (Netral/Info, bukan merah) --}}
                        <div x-show="modeScan === 'intens'" x-transition class="w-full mt-2 p-3.5 rounded-lg flex items-start gap-2.5" style="border: 1px solid var(--rs-border); background: var(--rs-surface-3)">
                            <svg class="w-4 h-4 shrink-0 mt-0.5" style="color:var(--rs-text-2)" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M13 16h-1v-4h-1m1-4h.01M21 12a9 9 0 11-18 0 9 9 0 0118 0z"/>
                            </svg>
                            <p class="text-xs leading-relaxed" style="color:var(--rs-text-2)">
                                <strong>Catatan Scan Intens:</strong> Memerlukan verifikasi kepemilikan domain. Anda akan diarahkan ke langkah verifikasi DNS atau meta-tag/file HTML sebelum pemindaian aktif berjalan.
                            </p>
                        </div>
                    </div>
                </div>

                {{-- ──────── STEP 02: Opsi Analisis AI ──────── --}}
                <div class="opsi-analisis-AI">
                    <div class="kepala-konfigurasi">
                        <div class="langkah-konfigurasi">
                            <span class="nomor-langkah">02</span>
                        </div>
                        <div class="keterangan-bagian">
                            <h2 class="text-wrapper-2">Opsi Analisis AI</h2>
                            <p class="petunjuk-bagian">Atur bantuan AI, model analisis, dan sumber pengetahuan.</p>
                        </div>
                    </div>

                    {{-- AI Connection Status Bar (Hijau saat terhubung, Amber saat belum diatur, Merah saat offline) --}}
                    <div class="koneksi-penyedia-AI flex-wrap"
                         :style="aiStatus === 'available'
                             ? 'background: var(--rs-success-bg); border: 1px solid var(--rs-success-border);'
                             : (aiStatus === 'checking'
                                 ? 'background: var(--rs-surface-3); border: 1px solid var(--rs-border);'
                                 : (aiStatus === 'unconfigured'
                                     ? 'background: var(--rs-warning-bg); border: 1px solid var(--rs-warning-border);'
                                     : 'background: var(--rs-danger-bg); border: 1px solid var(--rs-danger-border);'))">
                        <div class="div rs-status-dot"
                             :class="aiStatus === 'checking' ? 'rs-pulse-dot' : ''"
                             :style="aiStatus === 'available'
                                 ? 'background: var(--rs-success);'
                                 : (aiStatus === 'checking'
                                     ? 'background: var(--rs-info);'
                                     : (aiStatus === 'unconfigured' ? 'background: var(--rs-warning);' : 'background: var(--rs-danger);'))"></div>
                        <span class="penyedia-aktif"
                              :style="aiStatus === 'available'
                                  ? 'color: var(--rs-text);'
                                  : (aiStatus === 'checking'
                                      ? 'color: var(--rs-text-2);'
                                      : (aiStatus === 'unconfigured' ? 'color: var(--rs-warning);' : 'color: var(--rs-danger);'))"
                              x-text="aiMessage">Memeriksa koneksi AI...</span>
                        <a x-show="aiStatus === 'unconfigured'"
                           x-cloak
                           href="{{ route('profile.ai') }}"
                           class="text-xs font-semibold underline shrink-0"
                           style="color: var(--rs-warning);">Atur Model AI</a>
                        <span x-show="aiStatus !== 'unconfigured'"
                              class="status-koneksi"
                              :style="aiStatus === 'available'
                                  ? 'color: var(--rs-success);'
                                  : (aiStatus === 'checking' ? 'color: var(--rs-info);' : 'color: var(--rs-danger);')"
                              x-text="aiStatus === 'available' ? 'Terhubung' : (aiStatus === 'checking' ? 'Memeriksa' : 'Offline')">Memeriksa</span>
                    </div>

                    {{-- AI Mode (Scan + AI vs Scan Tanpa AI) --}}
                    <div class="rs-url-choice-grid">
                        {{-- Mode Scan + AI --}}
                        <div class="cursor-pointer transition-all duration-200"
                             :class="modeAi === 'dengan_ai' ? 'pilihan-konfigurasi' : 'pilihan-konfigurasi-2'"
                             @click="modeAi = 'dengan_ai'">
                            <input type="radio" name="mode_ai" value="dengan_ai" class="sr-only" :checked="modeAi === 'dengan_ai'">
                            <div class="identitas-pilihan">
                                <div class="vector-wrapper">
                                    <svg class="vector-4 w-4 h-4 text-rs-red" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9.75 17L9 20l-1 1h8l-1-1-.75-3M3 13h18M5 17h14a2 2 0 002-2V5a2 2 0 00-2-2H5a2 2 0 00-2 2v10a2 2 0 002 2z"/>
                                    </svg>
                                </div>
                                <span class="nama-pilihan">Scan + AI</span>
                                <div class="tombol-radio">
                                    <div x-show="modeAi === 'dengan_ai'" class="pilihan-aktif"></div>
                                </div>
                            </div>
                            <p class="deskripsi-pilihan">Analisis intens menggunakan script eksploitasi + RAG + AI untuk analisis mendalam.</p>
                        </div>

                        {{-- Mode Scan Tanpa AI --}}
                        <div class="cursor-pointer transition-all duration-200"
                             :class="modeAi === 'tanpa_ai' ? 'pilihan-konfigurasi' : 'pilihan-konfigurasi-2'"
                             @click="modeAi = 'tanpa_ai'">
                            <input type="radio" name="mode_ai" value="tanpa_ai" class="sr-only" :checked="modeAi === 'tanpa_ai'">
                            <div class="identitas-pilihan">
                                <div class="vector-wrapper">
                                    <svg class="vector-5 w-4 h-4 text-rs-muted" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M13 10V3L4 14h7v7l9-11h-7z"/>
                                    </svg>
                                </div>
                                <span class="nama-pilihan">Scan Tanpa AI</span>
                                <div class="tombol-radio" :class="modeAi === 'tanpa_ai' ? '' : 'opacity-60'">
                                    <div x-show="modeAi === 'tanpa_ai'" class="pilihan-aktif"></div>
                                </div>
                            </div>
                            <p class="deskripsi-pilihan">Analisis menggunakan script eksploitasi/parsing saja. Lebih cepat, tanpa AI.</p>
                        </div>
                    </div>

                    {{-- Model Selector Combobox (Opaque, Pencarian, Keyboard Nav, Centang, Bottom Sheet di Mobile) --}}
                    <div class="div-3 transition-opacity duration-200"
                         :class="modeAi === 'tanpa_ai' ? 'opacity-40 pointer-events-none' : ''"
                         @keydown.escape.window="if (comboOpen) { comboOpen = false; $refs.urlModelTrigger && $refs.urlModelTrigger.focus(); }">
                        <label class="text-wrapper-7">Model AI yang Digunakan</label>
                        <input type="hidden" name="model_ai" :value="selectedModel">

                        <div class="relative w-full">
                            <button x-ref="urlModelTrigger"
                                    type="button"
                                    @click="toggleCombo()"
                                    @keydown.arrow-down.prevent="openAndMove(1)"
                                    @keydown.arrow-up.prevent="openAndMove(-1)"
                                    class="pemilih-model rs-input w-full text-xs font-sans flex items-center justify-between text-left cursor-pointer"
                                    aria-haspopup="listbox"
                                    :aria-expanded="comboOpen">
                                <span class="truncate" style="color: var(--rs-text);" x-text="selectedModelLabel()"></span>
                                <svg class="w-4 h-4 flex-shrink-0 transition-transform duration-150"
                                     :class="comboOpen ? 'rotate-180' : ''"
                                     style="color: var(--rs-text-3);" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 9l-7 7-7-7"/>
                                </svg>
                            </button>

                            {{-- Mobile Bottom Sheet Backdrop --}}
                            <div x-show="comboOpen"
                                 @click="comboOpen = false"
                                 class="md:hidden fixed inset-0"
                                 style="background: rgba(0,0,0,0.55); z-index: calc(var(--rs-z-modal) - 1);"
                                 x-cloak></div>

                            {{-- Panel Opaque Combobox --}}
                            <div x-show="comboOpen"
                                 @click.outside="comboOpen = false"
                                 class="rs-dropdown-panel fixed md:absolute left-0 right-0 bottom-0 md:bottom-auto md:top-full md:mt-1.5 w-full"
                                 style="z-index: var(--rs-z-modal);"
                                 role="listbox"
                                 aria-label="Daftar model AI"
                                 x-cloak>
                                <div class="md:hidden pt-2 pb-1 flex flex-col items-center">
                                    <span class="w-10 h-1 rounded-full" style="background: var(--rs-border-strong);"></span>
                                    <span class="text-xs font-semibold mt-2" style="color: var(--rs-text);">Pilih Model AI</span>
                                </div>
                                <div x-show="availableModels.length > 5" class="p-2" style="border-bottom: 1px solid var(--rs-border-subtle);">
                                    <input x-ref="urlModelSearch"
                                           type="text"
                                           x-model="modelQuery"
                                           @keydown.arrow-down.prevent="moveActive(1)"
                                           @keydown.arrow-up.prevent="moveActive(-1)"
                                           @keydown.enter.prevent="selectActive()"
                                           placeholder="Cari model atau provider..."
                                           class="rs-input w-full text-xs"
                                           style="height: 34px; background: var(--rs-surface-2);">
                                </div>
                                <div class="max-h-60 overflow-y-auto p-1 space-y-0.5">
                                    <template x-for="(m, idx) in filteredModels" :key="m.id">
                                        <button type="button"
                                                role="option"
                                                :aria-selected="m.id === selectedModel"
                                                :data-active="idx === activeIndex"
                                                @click="chooseModel(m.id)"
                                                @mouseenter="activeIndex = idx"
                                                class="rs-dropdown-item">
                                            <div class="min-w-0 flex-1 pr-2">
                                                <p class="text-xs font-medium truncate" style="color: var(--rs-text);" x-text="m.name"></p>
                                                <p class="text-[11px] truncate" style="color: var(--rs-text-3);" x-text="m.provider"></p>
                                            </div>
                                            <svg x-show="m.id === selectedModel" class="w-4 h-4 flex-shrink-0" style="color: var(--rs-text);" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M5 13l4 4L19 7"/>
                                            </svg>
                                        </button>
                                    </template>
                                    <div x-show="filteredModels.length === 0" class="px-3 py-4 text-center text-xs" style="color: var(--rs-text-3);">
                                        Tidak ada model yang cocok.
                                    </div>
                                </div>
                            </div>
                        </div>
                    </div>

                    {{-- Knowledge Base Source (RAG) --}}
                    <div class="div-3 transition-opacity duration-200" :class="modeAi === 'tanpa_ai' ? 'opacity-40 pointer-events-none' : ''">
                        <label class="text-wrapper-7">Sumber Knowledge Base (RAG)</label>
                        <div class="rs-url-choice-grid">
                            {{-- Option 1: Dengan RAG --}}
                            <div class="cursor-pointer transition-all duration-200"
                                 :class="modeRag === 'dengan_rag' ? 'pilihan-konfigurasi' : 'pilihan-konfigurasi-2'"
                                 @click="modeRag = 'dengan_rag'">
                                <input type="radio" name="mode_rag" value="dengan_rag" class="sr-only" :checked="modeRag === 'dengan_rag'">
                                <div class="identitas-pilihan">
                                    <div class="vector-wrapper">
                                        <svg class="vector-7 w-4 h-4 text-rs-red" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 6.253v13m0-13C10.832 5.477 9.246 5 7.5 5S4.168 5.477 3 6.253v13C4.168 18.477 5.754 18 7.5 18s3.332.477 4.5 1.253m0-13C13.168 5.477 14.754 5 16.5 5c1.747 0 3.332.477 4.5 1.253v13C19.832 18.477 18.247 18 16.5 18c-1.746 0-3.332.477-4.5 1.253"/>
                                        </svg>
                                    </div>
                                    <span class="nama-pilihan">Dengan RAG</span>
                                    <div class="tombol-radio">
                                        <div x-show="modeRag === 'dengan_rag'" class="pilihan-aktif"></div>
                                    </div>
                                </div>
                                <div class="deskripsi-pilihan">Analisis menggunakan dataset terpercaya:</div>
                                <div class="cakupan-pilihan">
                                    <div class="label-cakupan"><span class="nama-cakupan">NVD-CVE</span></div>
                                    <div class="label-cakupan"><span class="nama-cakupan">MITRE ATT&amp;CK</span></div>
                                    <div class="label-cakupan"><span class="nama-cakupan">CAPEC</span></div>
                                    <div class="label-cakupan"><span class="nama-cakupan">CWE</span></div>
                                    <div class="label-cakupan"><span class="nama-cakupan">OWASP</span></div>
                                </div>
                            </div>

                            {{-- Option 2: Tanpa RAG --}}
                            <div class="cursor-pointer transition-all duration-200"
                                 :class="modeRag === 'tanpa_rag' ? 'pilihan-konfigurasi' : 'pilihan-konfigurasi-2'"
                                 @click="modeRag = 'tanpa_rag'">
                                <input type="radio" name="mode_rag" value="tanpa_rag" class="sr-only" :checked="modeRag === 'tanpa_rag'">
                                <div class="identitas-pilihan">
                                    <div class="vector-wrapper">
                                        <svg class="vector-8 w-4 h-4 text-rs-muted" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M13 16h-1v-4h-1m1-4h.01M21 12a9 9 0 11-18 0 9 9 0 0118 0z"/>
                                        </svg>
                                    </div>
                                    <span class="nama-pilihan">Tanpa RAG</span>
                                    <div class="tombol-radio" :class="modeRag === 'tanpa_rag' ? '' : 'opacity-60'">
                                        <div x-show="modeRag === 'tanpa_rag'" class="pilihan-aktif"></div>
                                    </div>
                                </div>
                                <p class="deskripsi-pilihan">Analisis berdasarkan pengetahuan AI saja tanpa mengacu dataset lokal.</p>
                            </div>
                        </div>
                    </div>
                </div>

            </div>

            {{-- ── RIGHT COLUMN: RINGKASAN & PANDUAN (Sticky) ── --}}
            <div class="ringkasan-dan">

                {{-- Card 1: Ringkasan Konfigurasi --}}
                <div class="ringkasan">
                    <div class="aksen-ringkasan"></div>
                    <div class="isi-ringkasan">
                        <div class="div-5">
                            <h3 class="text-wrapper-2">Ringkasan konfigurasi</h3>
                            <div class="vector-wrapper">
                                <svg class="vector-9 w-4 h-4 text-rs-red" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 6V4m0 2a2 2 0 100 4m0-4a2 2 0 110 4m-6 8a2 2 0 100-4m0 4a2 2 0 110-4m0 4v2m0-6V4m6 6v10m6-2a2 2 0 100-4m0 4a2 2 0 110-4m0 4v2m0-6V4"/>
                                </svg>
                            </div>
                        </div>

                        {{-- Target Display --}}
                        <div class="target-ringkasan">
                            <span class="label-target">URL TARGET</span>
                            <div class="div-6 w-full overflow-hidden">
                                <div class="img-wrapper shrink-0">
                                    <svg class="vector-10 w-3.5 h-3.5" style="color:var(--rs-text-2)" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M13.828 10.172a4 4 0 00-5.656 0l-4 4a4 4 0 105.656 5.656l1.102-1.101m-.758-4.899a4 4 0 005.656 0l4-4a4 4 0 00-5.656-5.656l-1.1 1.1"/>
                                    </svg>
                                </div>
                                <span x-show="!targetUrl" class="target-belum-diisi">Belum diisi</span>
                                <span x-show="targetUrl" x-text="targetUrl" class="text-sm font-mono truncate block w-full" style="color:var(--rs-text)" :title="targetUrl"></span>
                            </div>
                        </div>

                        {{-- Configuration Details --}}
                        <div class="pilihan-saat-ini">
                            <div class="rincian-konfigurasi">
                                <span class="text-wrapper-8">Mode pemindaian</span>
                                <div class="nilai-konfigurasi">
                                    <div class="penanda-pilihan"></div>
                                    <span class="nilai-rincian" x-text="modeScan === 'biasa' ? 'Scan Biasa' : 'Scan Intens'">Scan Biasa</span>
                                </div>
                            </div>

                            <div class="rincian-konfigurasi">
                                <span class="text-wrapper-8">Analisis</span>
                                <div class="nilai-konfigurasi">
                                    <div class="penanda-pilihan"></div>
                                    <span class="nilai-rincian" x-text="modeAi === 'dengan_ai' ? 'Scan + AI' : 'Scan Tanpa AI'">Scan + AI</span>
                                </div>
                            </div>

                            <div class="rincian-konfigurasi">
                                <span class="text-wrapper-8">Sumber pengetahuan</span>
                                <div class="nilai-konfigurasi">
                                    <div class="penanda-pilihan"></div>
                                    <span class="nilai-rincian" x-text="modeAi === 'tanpa_ai' ? 'Tidak aktif' : (modeRag === 'dengan_rag' ? 'Dengan RAG' : 'Tanpa RAG')">Dengan RAG</span>
                                </div>
                            </div>

                            <div class="rincian-konfigurasi">
                                <span class="text-wrapper-8">Model AI</span>
                                <div class="nilai-konfigurasi">
                                    <span class="text-wrapper-7 text-xs truncate max-w-[170px]" x-text="modeAi === 'tanpa_ai' ? '—' : (selectedModelName || 'Gemini Flash')">Gemini 3.5 Flash Lite</span>
                                </div>
                            </div>

                            <div class="rincian-konfigurasi" style="border-bottom: none;">
                                <span class="text-wrapper-8">Otorisasi pengguna</span>
                                <div class="nilai-konfigurasi">
                                    <span class="text-xs font-medium"
                                          :style="disclaimerAccepted ? 'color: var(--rs-success);' : 'color: var(--rs-text-3);'"
                                          x-text="disclaimerAccepted ? '✓ Disetujui' : 'Belum disetujui'">Belum disetujui</span>
                                </div>
                            </div>
                        </div>

                        {{-- Readiness Hint --}}
                        <div class="pengingat-persiapan">
                            <div class="img-wrapper shrink-0 mt-0.5">
                                <svg class="vector-10 w-4 h-4 text-rs-red" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 9v2m0 4h.01m-6.938 4h13.856c1.54 0 2.502-1.667 1.732-3L13.732 4c-.77-1.333-2.694-1.333-3.464 0L3.34 16c-.77 1.333.192 3 1.732 3z"/>
                                </svg>
                            </div>
                            <p class="petunjuk-mulai">Lengkapi URL target dan persetujuan otorisasi sebelum memulai pemindaian.</p>
                        </div>
                    </div>
                </div>

                {{-- Card 2: Panduan Pemindaian --}}
                <div class="panduan-pemindaian">
                    <h3 class="judul-panduan">Sebelum Anda mulai</h3>

                    <div class="div-4 items-start">
                        <div class="lambang-panduan shrink-0">
                            <div class="img-wrapper">
                                <svg class="vector-11 w-4 h-4 text-rs-red" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M13 10V3L4 14h7v7l9-11h-7z"/>
                                </svg>
                            </div>
                        </div>
                        <div class="isi-panduan">
                            <h4 class="text-wrapper-6">Pemeriksaan cepat, tanpa verifikasi</h4>
                            <p class="keterangan-panduan">Scan Biasa menggunakan VirusTotal &amp; URLScan untuk memeriksa reputasi domain, SSL, dan security headers.</p>
                        </div>
                    </div>

                    <div class="div-4 items-start">
                        <div class="lambang-panduan shrink-0">
                            <div class="img-wrapper">
                                <svg class="vector-12 w-4 h-4 text-rs-red" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 12l2 2 4-4m5.618-4.016A11.955 11.955 0 0112 2.944a11.955 11.955 0 01-8.618 3.04A12.02 12.02 0 003 9c0 5.591 3.824 10.29 9 11.622 5.176-1.332 9-6.03 9-11.622 0-1.042-.133-2.052-.382-3.016z"/>
                                </svg>
                            </div>
                        </div>
                        <div class="isi-panduan">
                            <h4 class="text-wrapper-6">Verifikasi untuk Scan Intens</h4>
                            <p class="keterangan-panduan">Verifikasi kepemilikan domain diperlukan terlebih dahulu untuk pemindaian mendalam, termasuk file sensitif serta IP &amp; ASN.</p>
                        </div>
                    </div>

                    <div class="div-4 items-start">
                        <div class="lambang-panduan shrink-0">
                            <div class="img-wrapper">
                                <svg class="vector-13 w-4 h-4 text-rs-red" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 11H5m14 0a2 2 0 012 2v6a2 2 0 01-2 2H5a2 2 0 01-2-2v-6a2 2 0 012-2m14 0V9a2 2 0 00-2-2M5 11V9a2 2 0 012-2m0 0V5a2 2 0 012-2h6a2 2 0 012 2v2M7 7h10"/>
                                </svg>
                            </div>
                        </div>
                        <div class="isi-panduan">
                            <h4 class="text-wrapper-6">Konteks tambahan dari RAG</h4>
                            <p class="keterangan-panduan">Dengan RAG, analisis AI mengacu pada dataset NVD-CVE, MITRE ATT&amp;CK, CAPEC, CWE, dan OWASP.</p>
                        </div>
                    </div>
                </div>

            </div>

        </div>

        {{-- ════════════════════════════════════════════════════════════════════════
             BOTTOM SECTION: PERSETUJUAN & AKSI
             ════════════════════════════════════════════════════════════════════════ --}}
        <div class="persetujuan-dan">
            {{-- Otorisasi & Tanggung Jawab Pengguna --}}
            <div class="otorisasi-dan">
                <div class="shield-alert shrink-0">
                    <svg class="vector-14 w-5 h-5 text-rs-red" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 9v2m0 4h.01m-6.938 4h13.856c1.54 0 2.502-1.667 1.732-3L13.732 4c-.77-1.333-2.694-1.333-3.464 0L3.34 16c-.77 1.333.192 3 1.732 3z"/>
                    </svg>
                </div>
                <div class="persetujuan-pengguna">
                    <p class="judul-legal">Otorisasi &amp; Tanggung Jawab Pengguna</p>
                    <div class="div-4 items-start gap-3">
                        <label class="neon-checkbox shrink-0 mt-0.5" for="disclaimer_check" aria-label="Saya menyetujui otorisasi dan tanggung jawab pemindaian">
                            <input type="checkbox"
                                   id="disclaimer_check"
                                   name="disclaimer_check"
                                   x-model="disclaimerAccepted"
                                   required />
                            <div class="neon-checkbox__frame">
                                <div class="neon-checkbox__box">
                                    <div class="neon-checkbox__check-container">
                                        <svg viewBox="0 0 24 24" class="neon-checkbox__check">
                                            <path d="M3,12.5l7,7L21,5"></path>
                                        </svg>
                                    </div>
                                    <div class="neon-checkbox__glow"></div>
                                    <div class="neon-checkbox__borders">
                                        <span></span><span></span><span></span><span></span>
                                    </div>
                                </div>
                                <div class="neon-checkbox__effects">
                                    <div class="neon-checkbox__particles">
                                        <span></span><span></span><span></span><span></span>
                                        <span></span><span></span><span></span><span></span>
                                        <span></span><span></span><span></span><span></span>
                                    </div>
                                    <div class="neon-checkbox__rings">
                                        <div class="ring"></div>
                                        <div class="ring"></div>
                                        <div class="ring"></div>
                                    </div>
                                    <div class="neon-checkbox__sparks">
                                        <span></span><span></span><span></span><span></span>
                                    </div>
                                </div>
                            </div>
                        </label>
                        <label for="disclaimer_check" class="pernyataan-otorisasi cursor-pointer">
                            <span class="text-wrapper-4">Saya menyatakan bahwa saya </span>
                            <span class="text-wrapper-9">memiliki izin eksplisit</span>
                            <span class="text-wrapper-4"> untuk melakukan pemindaian keamanan terhadap URL yang dimasukkan. Pemindaian terhadap sistem milik orang lain tanpa izin merupakan </span>
                            <span class="text-wrapper-10">tindakan ilegal.</span>
                            <span class="text-wrapper-4"> Saya bertanggung jawab penuh atas penggunaan tool ini sesuai dengan </span>
                            <a href="{{ route('ketentuan-layanan') }}" target="_blank" class="text-wrapper-11">Ketentuan Layanan</a>
                            <span class="text-wrapper-4"> RedSim.</span>
                        </label>
                    </div>
                </div>
            </div>

            {{-- Action Row --}}
            <div class="rs-url-action-row">
                <div class="div-6 min-w-0">
                    <div class="img-wrapper shrink-0">
                        <svg class="vector-13 w-4 h-4 text-rs-muted" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 12l2 2 4-4m5.618-4.016A11.955 11.955 0 0112 2.944a11.955 11.955 0 01-8.618 3.04A12.02 12.02 0 003 9c0 5.591 3.824 10.29 9 11.622 5.176-1.332 9-6.03 9-11.622 0-1.042-.133-2.052-.382-3.016z"/>
                        </svg>
                    </div>
                    <p class="text-wrapper-8">Gunakan hanya pada sistem milik Anda atau dengan izin pemilik.</p>
                </div>

                <button type="submit"
                        @click="onActionClick($event)"
                        class="mulai-pemindaian group transition-all duration-200">
                    <div class="vector-wrapper">
                        <svg class="vector-15 w-4 h-4 text-white" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2.5" d="M21 21l-6-6m2-5a7 7 0 11-14 0 7 7 0 0114 0z"/>
                        </svg>
                    </div>
                    <span class="label-tombol">Mulai Pemindaian</span>
                    <div class="img-wrapper transition-transform duration-200 group-hover:translate-x-0.5">
                        <svg class="vector-16 w-3.5 h-3.5 text-white" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2.5" d="M14 5l7 7m0 0l-7 7m7-7H3"/>
                        </svg>
                    </div>
                </button>
            </div>
        </div>

    </form>
</div>

<style>
/* ═══════════════════════════════════════════════════════════════
   PEMINDAIAN URL — Token-based styles (all colors via CSS vars)
   ═══════════════════════════════════════════════════════════════ */

/* Page Root */
.pemindaian-URL {
  display: flex;
  flex-direction: column;
  align-items: flex-start;
  gap: 20px;
  padding: clamp(14px, 2.4vw, 32px);
  position: relative;
  background-color: var(--rs-surface-1);
  border-radius: var(--rs-r-lg);
  overflow-x: clip;
  border: 1px solid var(--rs-border-subtle);
  width: 100%;
  max-width: 1440px;
  margin-inline: auto;
  box-sizing: border-box;
}

@media (max-width: 767.98px) {
  .pemindaian-URL {
    padding: 14px;
    gap: 16px;
    border-radius: var(--rs-r-md);
  }
}

/* Page Header */
.pemindaian-URL .kepala-halaman {
  display: flex;
  align-items: flex-end;
  justify-content: space-between;
  gap: 16px 24px;
  position: relative;
  align-self: stretch;
  width: 100%;
  flex: 0 0 auto;
  padding-bottom: 18px;
  border-bottom: 1px solid var(--rs-border-subtle);
  flex-wrap: wrap;
}

.pemindaian-URL .pengantar-halaman {
  display: flex;
  flex-direction: column;
  align-items: flex-start;
  gap: 6px;
  position: relative;
  flex: 1 1 240px;
  min-width: 0;
}

/* konteks-produk: removed — anti-pattern (ALL-CAPS breadcrumb). Hide it. */
.pemindaian-URL .konteks-produk {
  display: none;
}

.pemindaian-URL .judul-halaman {
  position: relative;
  align-self: stretch;
  font-family: var(--rs-font-sans);
  font-weight: 700;
  color: var(--rs-text);
  font-size: clamp(22px, 1.4rem + 0.5vw, 28px);
  letter-spacing: -0.02em;
  line-height: 1.2;
  margin: 0;
}

.pemindaian-URL .deskripsi-halaman {
  position: relative;
  max-width: 100%;
  font-family: var(--rs-font-sans);
  font-weight: 400;
  color: var(--rs-text-3);
  font-size: 14px;
  letter-spacing: 0;
  line-height: 1.5;
  overflow-wrap: anywhere;
  margin: 0;
}

/* Header Right: AI Status & Usage */
.pemindaian-URL .status-layanan-dan {
  display: flex;
  flex-direction: column;
  align-items: flex-end;
  gap: 10px;
  position: relative;
  flex: 0 0 auto;
  max-width: 100%;
}

@media (max-width: 639.98px) {
  .pemindaian-URL .status-layanan-dan {
    width: 100%;
    flex-direction: row;
    flex-wrap: wrap;
    align-items: center;
    justify-content: space-between;
  }
  .pemindaian-URL .penggunaan-harian {
    flex: 1 1 180px;
    justify-content: space-between;
  }
}

.pemindaian-URL .status-AI {
  display: inline-flex;
  align-items: center;
  gap: 8px;
  padding: 6px 14px;
  position: relative;
  flex: 0 0 auto;
  border-radius: 20px;
  overflow: hidden;
  border: 1px solid;
  transition: all 0.3s ease;
}

.pemindaian-URL .status-AI .div {
  position: relative;
  width: 7px;
  height: 7px;
  border-radius: 50%;
  flex-shrink: 0;
  transition: all 0.3s ease;
}

.pemindaian-URL .status-layanan {
  position: relative;
  width: fit-content;
  font-family: var(--rs-font-mono);
  font-weight: 500;
  font-size: 11px;
  letter-spacing: 0.08em;
  line-height: normal;
  white-space: nowrap;
}

/* Daily Usage */
.pemindaian-URL .penggunaan-harian {
  display: flex;
  align-items: center;
  gap: 12px;
  position: relative;
  flex: 0 0 auto;
  padding: 8px 14px;
  background-color: var(--rs-surface-2);
  border-radius: var(--rs-r-sm);
  border: 1px solid var(--rs-border);
}

.pemindaian-URL .div-2 {
  display: flex;
  align-items: center;
  gap: 8px;
  position: relative;
  flex: 0 0 auto;
}

.pemindaian-URL .label-penggunaan {
  position: relative;
  width: fit-content;
  font-family: var(--rs-font-sans);
  font-weight: 400;
  color: var(--rs-text-3);
  font-size: 11px;
  letter-spacing: 0;
  line-height: normal;
  white-space: nowrap;
}

.pemindaian-URL .nilai-penggunaan {
  position: relative;
  width: fit-content;
  font-family: var(--rs-font-mono);
  font-size: 12px;
  letter-spacing: 0;
  line-height: normal;
  margin: 0;
  white-space: nowrap;
}

.pemindaian-URL .nilai-penggunaan .text-wrapper {
  font-weight: 600;
  color: var(--rs-text);
}

.pemindaian-URL .nilai-penggunaan .span {
  font-weight: 400;
  color: var(--rs-text-4);
}

.pemindaian-URL .kuota-penggunaan {
  position: relative;
  width: 80px;
  height: 4px;
  background-color: var(--rs-border);
  border-radius: 2px;
  overflow: hidden;
  flex-shrink: 0;
}

.pemindaian-URL .kuota-terpakai {
  position: absolute;
  top: 0;
  left: 0;
  height: 100%;
  background-color: var(--rs-red-500);
  border-radius: 2px;
  transition: width 0.4s ease;
}

/* 2-Column Layout */
.pemindaian-URL .konfigurasi {
  display: grid;
  grid-template-columns: minmax(0, 1fr);
  align-items: start;
  gap: 20px;
  position: relative;
  width: 100%;
}

@media (min-width: 1024px) {
  .pemindaian-URL .konfigurasi {
    grid-template-columns: minmax(0, 1fr) clamp(300px, 34%, 390px);
    gap: 24px;
  }
}

/* Left Column: Form */
.pemindaian-URL .formulir-konfigurasi {
  display: flex;
  flex-direction: column;
  align-items: stretch;
  gap: 18px;
  position: relative;
  min-width: 0;
  width: 100%;
}

/* Step Cards */
.pemindaian-URL .target-dan-mode,
.pemindaian-URL .opsi-analisis-AI {
  display: flex;
  flex-direction: column;
  align-items: stretch;
  gap: 18px;
  padding: clamp(14px, 2vw, 24px);
  position: relative;
  width: 100%;
  min-width: 0;
  box-sizing: border-box;
  background-color: var(--rs-surface-2);
  border-radius: var(--rs-r-md);
  overflow: visible;
  border: 1px solid var(--rs-border);
}

/* Step Header */
.pemindaian-URL .kepala-konfigurasi {
  display: flex;
  align-items: flex-start;
  gap: 14px;
  position: relative;
  align-self: stretch;
  width: 100%;
  flex: 0 0 auto;
}

.pemindaian-URL .langkah-konfigurasi {
  display: flex;
  width: 36px;
  height: 36px;
  align-items: center;
  justify-content: center;
  position: relative;
  flex: 0 0 auto;
  background-color: var(--rs-surface-3);
  border-radius: var(--rs-r-sm);
  border: 1px solid var(--rs-border);
}

.pemindaian-URL .nomor-langkah {
  position: relative;
  width: fit-content;
  font-family: var(--rs-font-mono);
  font-weight: 700;
  color: var(--rs-text-2);
  font-size: 13px;
  letter-spacing: 0.05em;
  line-height: normal;
}

.pemindaian-URL .keterangan-bagian {
  display: flex;
  flex-direction: column;
  align-items: flex-start;
  gap: 4px;
  position: relative;
  flex: 1;
  min-width: 0;
}

.pemindaian-URL .text-wrapper-2 {
  position: relative;
  max-width: 100%;
  font-family: var(--rs-font-sans);
  font-weight: 600;
  color: var(--rs-text);
  font-size: 15px;
  letter-spacing: 0;
  line-height: 1.35;
  overflow-wrap: anywhere;
  margin: 0;
}

.pemindaian-URL .petunjuk-bagian {
  position: relative;
  align-self: stretch;
  font-family: var(--rs-font-sans);
  font-weight: 400;
  color: var(--rs-text-3);
  font-size: 13px;
  letter-spacing: 0;
  line-height: 1.5;
  margin: 0;
}

/* URL Input Field Container */
.pemindaian-URL .div-3 {
  display: flex;
  flex-direction: column;
  align-items: flex-start;
  gap: 8px;
  position: relative;
  align-self: stretch;
  width: 100%;
  flex: 0 0 auto;
}

.pemindaian-URL .label-kolom {
  display: flex;
  align-items: center;
  gap: 6px;
  position: relative;
  align-self: stretch;
  width: 100%;
  flex: 0 0 auto;
}

.pemindaian-URL .label-kolom .text-wrapper {
  position: relative;
  width: fit-content;
  font-family: var(--rs-font-sans);
  font-weight: 500;
  color: var(--rs-text-2);
  font-size: 12px;
  letter-spacing: 0.03em;
  line-height: normal;
}

.pemindaian-URL .label-kolom .text-wrapper-3 {
  color: var(--rs-red-500);
  font-size: 12px;
  font-weight: 700;
}

.pemindaian-URL .circle-help {
  display: flex;
  align-items: center;
  justify-content: center;
  width: 20px;
  height: 20px;
  background: transparent;
  border: none;
  padding: 0;
  cursor: pointer;
  margin-left: auto;
}

.pemindaian-URL .masukan-URL-kosong {
  display: flex;
  align-items: center;
  gap: 10px;
  min-height: 44px;
  padding: 10px 14px;
  position: relative;
  align-self: stretch;
  width: 100%;
  min-width: 0;
  box-sizing: border-box;
  flex: 0 0 auto;
  background-color: var(--rs-surface-3);
  border-radius: var(--rs-r-sm);
  overflow: hidden;
  border: 1px solid var(--rs-border);
  transition: border-color 0.2s ease, box-shadow 0.2s ease;
}

.pemindaian-URL .masukan-URL-kosong:focus-within {
  border-color: var(--rs-red-400);
  box-shadow: 0 0 0 2px color-mix(in srgb, var(--rs-red-500) 15%, transparent);
}

.pemindaian-URL .vector-wrapper {
  position: relative;
  width: 16px;
  height: 16px;
  display: flex;
  align-items: center;
  justify-content: center;
  flex-shrink: 0;
}

.pemindaian-URL .petunjuk-URL {
  position: relative;
  width: fit-content;
  font-family: var(--rs-font-sans);
  font-size: 11px;
  letter-spacing: 0;
  line-height: normal;
  margin: 0;
}

.pemindaian-URL .petunjuk-URL .text-wrapper-4 {
  color: var(--rs-text-4);
}

.pemindaian-URL .petunjuk-URL .text-wrapper-5 {
  color: var(--rs-red-500);
  font-family: var(--rs-font-mono);
  font-weight: 500;
}

/* Mode Selection Label */
.pemindaian-URL .pemilihan-mode {
  display: flex;
  flex-direction: column;
  align-items: flex-start;
  gap: 10px;
  position: relative;
  align-self: stretch;
  width: 100%;
  flex: 0 0 auto;
}

.pemindaian-URL .text-wrapper-6 {
  position: relative;
  width: fit-content;
  font-family: var(--rs-font-sans);
  font-weight: 500;
  color: var(--rs-text-2);
  font-size: 12px;
  letter-spacing: 0.03em;
  line-height: normal;
}

.pemindaian-URL .text-wrapper-7 {
  position: relative;
  width: fit-content;
  font-family: var(--rs-font-sans);
  font-weight: 500;
  color: var(--rs-text-2);
  font-size: 12px;
  letter-spacing: 0.03em;
  line-height: normal;
}

/* Option Cards Grid (Mobile 1-col full-width, >=640px 2-col equal height) */
.pemindaian-URL .rs-url-choice-grid {
  display: grid;
  grid-template-columns: minmax(0, 1fr);
  gap: 12px;
  width: 100%;
}
@media (min-width: 640px) {
  .pemindaian-URL .rs-url-choice-grid {
    grid-template-columns: repeat(2, minmax(0, 1fr));
  }
}

.pemindaian-URL .div-4 {
  display: flex;
  align-items: flex-start;
  gap: 12px;
  position: relative;
  align-self: stretch;
  width: 100%;
  min-width: 0;
  flex: 0 0 auto;
}

/* Active option card (Netral kontras, bukan tint merah) */
.pemindaian-URL .pilihan-konfigurasi {
  display: flex;
  flex-direction: column;
  align-items: flex-start;
  gap: 10px;
  padding: clamp(14px, 1.8vw, 16px);
  position: relative;
  width: 100%;
  height: 100%;
  min-width: 0;
  box-sizing: border-box;
  background-color: var(--rs-surface-3);
  border-radius: var(--rs-r-sm);
  overflow: hidden;
  border: 1.5px solid var(--rs-text);
}

/* Inactive option card */
.pemindaian-URL .pilihan-konfigurasi-2 {
  display: flex;
  flex-direction: column;
  align-items: flex-start;
  gap: 10px;
  padding: clamp(14px, 1.8vw, 16px);
  position: relative;
  width: 100%;
  height: 100%;
  min-width: 0;
  box-sizing: border-box;
  background-color: var(--rs-surface-2);
  border-radius: var(--rs-r-sm);
  overflow: hidden;
  border: 1px solid var(--rs-border);
  transition: border-color 0.2s ease;
}

.pemindaian-URL .pilihan-konfigurasi-2:hover {
  border-color: var(--rs-border-strong);
}

/* Option Card internals */
.pemindaian-URL .identitas-pilihan {
  display: flex;
  align-items: center;
  gap: 8px;
  position: relative;
  align-self: stretch;
  width: 100%;
  flex: 0 0 auto;
}

.pemindaian-URL .nama-pilihan {
  position: relative;
  flex: 1;
  font-family: var(--rs-font-sans);
  font-weight: 600;
  color: var(--rs-text);
  font-size: 13px;
  letter-spacing: 0;
  line-height: normal;
}

/* Radio button */
.pemindaian-URL .tombol-radio {
  position: relative;
  width: 16px;
  height: 16px;
  border-radius: 8px;
  border: 1.5px solid var(--rs-border-strong);
  display: flex;
  align-items: center;
  justify-content: center;
  flex-shrink: 0;
}

.pemindaian-URL .pilihan-aktif {
  position: relative;
  width: 8px;
  height: 8px;
  background-color: var(--rs-text);
  border-radius: 4px;
}

/* Category label */
.pemindaian-URL .kategori-pilihan {
  position: relative;
  width: fit-content;
  font-family: var(--rs-font-mono);
  font-weight: 500;
  color: var(--rs-text-2);
  font-size: 10px;
  letter-spacing: 0.08em;
  line-height: normal;
}

.pemindaian-URL .kategori-pilihan-2 {
  position: relative;
  width: fit-content;
  font-family: var(--rs-font-mono);
  font-weight: 500;
  color: var(--rs-text-4);
  font-size: 10px;
  letter-spacing: 0.08em;
  line-height: normal;
}

.pemindaian-URL .deskripsi-pilihan {
  position: relative;
  align-self: stretch;
  font-family: var(--rs-font-sans);
  font-weight: 400;
  color: var(--rs-text-3);
  font-size: 12px;
  letter-spacing: 0;
  line-height: 1.5;
  margin: 0;
}

/* Scope tags */
.pemindaian-URL .cakupan-pilihan {
  display: flex;
  align-items: center;
  gap: 6px;
  position: relative;
  align-self: stretch;
  width: 100%;
  flex: 0 0 auto;
  flex-wrap: wrap;
}

.pemindaian-URL .label-cakupan {
  display: flex;
  align-items: center;
  gap: 3px;
  padding: 3px 8px;
  position: relative;
  flex: 0 0 auto;
  background-color: var(--rs-surface-2);
  border-radius: var(--rs-r-xs);
  border: 1px solid var(--rs-border);
}

.pemindaian-URL .nama-cakupan {
  position: relative;
  width: fit-content;
  font-family: var(--rs-font-mono);
  font-weight: 500;
  color: var(--rs-text-2);
  font-size: 10px;
  letter-spacing: 0.04em;
  line-height: normal;
}

.pemindaian-URL .nama-cakupan-wrapper {
  display: flex;
  align-items: center;
  gap: 3px;
  padding: 3px 8px;
  position: relative;
  flex: 0 0 auto;
  background-color: var(--rs-surface-3);
  border-radius: var(--rs-r-xs);
  border: 1px solid var(--rs-border);
}

.pemindaian-URL .nama-cakupan-2 {
  position: relative;
  width: fit-content;
  font-family: var(--rs-font-mono);
  font-weight: 500;
  color: var(--rs-text-4);
  font-size: 10px;
  letter-spacing: 0.08em;
  line-height: normal;
}

/* AI Connection Bar */
.pemindaian-URL .koneksi-penyedia-AI {
  display: flex;
  align-items: center;
  gap: 8px;
  padding: 10px 14px;
  position: relative;
  align-self: stretch;
  width: 100%;
  flex: 0 0 auto;
  border-radius: var(--rs-r-sm);
  overflow: hidden;
  transition: all 0.3s ease;
}

.pemindaian-URL .koneksi-penyedia-AI .div {
  position: relative;
  width: 7px;
  height: 7px;
  border-radius: 50%;
  flex-shrink: 0;
  transition: all 0.3s ease;
}

.pemindaian-URL .penyedia-aktif {
  position: relative;
  flex: 1 1 160px;
  min-width: 0;
  font-family: var(--rs-font-mono);
  font-weight: 400;
  font-size: 11px;
  letter-spacing: 0.02em;
  line-height: 1.45;
  overflow-wrap: anywhere;
}

.pemindaian-URL .status-koneksi {
  position: relative;
  width: fit-content;
  font-family: var(--rs-font-mono);
  font-weight: 600;
  font-size: 10px;
  letter-spacing: 0.12em;
  line-height: normal;
  flex-shrink: 0;
}

/* Model Selector */
.pemindaian-URL .pemilih-model {
  transition: border-color 0.2s ease, box-shadow 0.2s ease;
}

.pemindaian-URL .pemilih-model:focus {
  box-shadow: 0 0 0 2px color-mix(in srgb, var(--rs-red-500) 15%, transparent);
}

/* img-wrapper generic */
.pemindaian-URL .img-wrapper {
  position: relative;
  width: 16px;
  height: 16px;
  display: flex;
  align-items: center;
  justify-content: center;
}

/* Right Column (Sticky & Cards) */
.pemindaian-URL .ringkasan-dan {
  display: flex;
  flex-direction: column;
  width: 100%;
  min-width: 0;
  align-items: stretch;
  gap: 18px;
  position: relative;
}

@media (min-width: 1024px) {
  .pemindaian-URL .ringkasan-dan {
    position: sticky;
    top: 76px;
  }
}

.pemindaian-URL .ringkasan {
  display: flex;
  flex-direction: column;
  align-items: stretch;
  position: relative;
  width: 100%;
  min-width: 0;
  background-color: var(--rs-surface-2);
  border-radius: var(--rs-r-md);
  overflow: hidden;
  border: 1px solid var(--rs-border);
}

.pemindaian-URL .aksen-ringkasan {
  position: relative;
  align-self: stretch;
  width: 100%;
  height: 2px;
  background-color: var(--rs-border-strong);
}

.pemindaian-URL .isi-ringkasan {
  gap: 16px;
  padding: clamp(14px, 2vw, 24px);
  width: 100%;
  min-width: 0;
  box-sizing: border-box;
  display: flex;
  flex-direction: column;
  align-items: stretch;
  position: relative;
}

.pemindaian-URL .div-5 {
  justify-content: space-between;
  display: flex;
  align-items: center;
  position: relative;
  align-self: stretch;
  width: 100%;
  flex: 0 0 auto;
}

.pemindaian-URL .target-ringkasan {
  display: flex;
  flex-direction: column;
  align-items: flex-start;
  gap: 8px;
  padding: 14px;
  position: relative;
  align-self: stretch;
  width: 100%;
  flex: 0 0 auto;
  background-color: var(--rs-surface-3);
  border-radius: var(--rs-r-sm);
  overflow: hidden;
  border: 1px solid var(--rs-border);
}

.pemindaian-URL .label-target {
  position: relative;
  width: fit-content;
  font-family: var(--rs-font-mono);
  font-weight: 500;
  color: var(--rs-text-4);
  font-size: 10px;
  letter-spacing: 0.08em;
  line-height: normal;
  white-space: nowrap;
}

.pemindaian-URL .div-6 {
  display: inline-flex;
  align-items: center;
  gap: 9px;
  position: relative;
  flex: 0 0 auto;
}

.pemindaian-URL .target-belum-diisi {
  position: relative;
  width: fit-content;
  font-family: var(--rs-font-sans);
  font-weight: 400;
  color: var(--rs-text-4);
  font-size: 13px;
  letter-spacing: 0;
  line-height: normal;
}

.pemindaian-URL .pilihan-saat-ini {
  display: flex;
  flex-direction: column;
  align-items: flex-start;
  position: relative;
  align-self: stretch;
  width: 100%;
  flex: 0 0 auto;
}

.pemindaian-URL .rincian-konfigurasi {
  display: flex;
  align-items: center;
  justify-content: space-between;
  gap: 12px;
  padding: 12px 0;
  position: relative;
  align-self: stretch;
  width: 100%;
  min-width: 0;
  flex: 0 0 auto;
  border-bottom: 1px solid var(--rs-border-subtle);
}

.pemindaian-URL .text-wrapper-8 {
  position: relative;
  font-family: var(--rs-font-sans);
  font-weight: 400;
  color: var(--rs-text-3);
  font-size: 12px;
  letter-spacing: 0;
  line-height: 1.45;
  margin: 0;
}

.pemindaian-URL .nilai-konfigurasi {
  display: inline-flex;
  align-items: center;
  justify-content: flex-end;
  gap: 7px;
  position: relative;
  min-width: 0;
  max-width: 62%;
  text-align: right;
}

.pemindaian-URL .penanda-pilihan {
  position: relative;
  width: 5px;
  height: 5px;
  background-color: var(--rs-text-2);
  border-radius: 2.5px;
  flex-shrink: 0;
}

.pemindaian-URL .nilai-rincian {
  position: relative;
  font-family: var(--rs-font-sans);
  font-weight: 500;
  color: var(--rs-text);
  font-size: 13px;
  letter-spacing: 0;
  line-height: 1.35;
  overflow-wrap: anywhere;
}

.pemindaian-URL .pengingat-persiapan {
  display: flex;
  align-items: flex-start;
  gap: 9px;
  position: relative;
  align-self: stretch;
  width: 100%;
  flex: 0 0 auto;
  padding: 10px 12px;
  background: var(--rs-surface-3);
  border: 1px solid var(--rs-border);
  border-radius: var(--rs-r-sm);
}

.pemindaian-URL .petunjuk-mulai {
  flex: 1;
  color: var(--rs-text-3);
  line-height: 1.5;
  position: relative;
  font-family: var(--rs-font-sans);
  font-weight: 400;
  font-size: 12px;
  letter-spacing: 0;
  margin: 0;
}

/* Guide Card */
.pemindaian-URL .panduan-pemindaian {
  flex-direction: column;
  gap: 16px;
  padding: clamp(14px, 2vw, 24px);
  background-color: var(--rs-surface-2);
  border-radius: var(--rs-r-md);
  overflow: hidden;
  border: 1px solid var(--rs-border);
  display: flex;
  align-items: stretch;
  position: relative;
  width: 100%;
  min-width: 0;
  box-sizing: border-box;
}

.pemindaian-URL .judul-panduan {
  font-family: var(--rs-font-sans);
  font-weight: 600;
  color: var(--rs-text);
  font-size: 15px;
  letter-spacing: 0;
  position: relative;
  line-height: 1.35;
  margin: 0;
}

.pemindaian-URL .lambang-panduan {
  display: flex;
  width: 32px;
  height: 32px;
  align-items: center;
  justify-content: center;
  position: relative;
  background-color: var(--rs-surface-3);
  border-radius: var(--rs-r-sm);
  overflow: hidden;
  border: 1px solid var(--rs-border);
}

.pemindaian-URL .isi-panduan {
  gap: 4px;
  flex: 1;
  min-width: 0;
  display: flex;
  flex-direction: column;
  align-items: flex-start;
  position: relative;
}

.pemindaian-URL .keterangan-panduan {
  position: relative;
  align-self: stretch;
  font-family: var(--rs-font-sans);
  font-weight: 400;
  color: var(--rs-text-3);
  font-size: 12px;
  letter-spacing: 0;
  line-height: 1.5;
  margin: 0;
}

/* Bottom Legal & Submit Section */
.pemindaian-URL .persetujuan-dan {
  display: flex;
  flex-direction: column;
  align-items: flex-start;
  gap: 20px;
  position: relative;
  align-self: stretch;
  width: 100%;
  flex: 0 0 auto;
}

.pemindaian-URL .otorisasi-dan {
  display: flex;
  align-items: flex-start;
  gap: 14px;
  padding: clamp(14px, 2vw, 22px);
  position: relative;
  align-self: stretch;
  width: 100%;
  min-width: 0;
  box-sizing: border-box;
  flex: 0 0 auto;
  background-color: var(--rs-surface-2);
  border-radius: var(--rs-r-md);
  overflow: visible;
  border: 1px solid var(--rs-border);
  border-left: 2px solid var(--rs-border-strong);
}

@media (max-width: 479.98px) {
  .pemindaian-URL .otorisasi-dan {
    flex-direction: column;
    gap: 10px;
  }
}

/* From Uiverse.io by 00Kubi — Neon Checkbox untuk Otorisasi Pemindaian */
.neon-checkbox {
  --primary: #00ffaa;
  --primary-dark: #00cc88;
  --primary-light: #88ffdd;
  --size: 30px;
  position: relative;
  display: inline-block;
  width: var(--size);
  height: var(--size);
  cursor: pointer;
  -webkit-tap-highlight-color: transparent;
}

.neon-checkbox input {
  position: absolute;
  inset: 0;
  width: 100%;
  height: 100%;
  margin: 0;
  opacity: 0;
  cursor: pointer;
  z-index: 2;
}

.neon-checkbox__frame {
  position: relative;
  width: 100%;
  height: 100%;
}

.neon-checkbox__box {
  position: absolute;
  inset: 0;
  background: rgba(0, 0, 0, 0.8);
  border-radius: 4px;
  border: 2px solid var(--primary-dark);
  transition: all 0.4s ease;
}

[data-theme="light"] .neon-checkbox__box {
  background: #0f172a;
}

.neon-checkbox__check-container {
  position: absolute;
  inset: 2px;
  display: flex;
  align-items: center;
  justify-content: center;
}

.neon-checkbox__check {
  width: 80%;
  height: 80%;
  fill: none;
  stroke: var(--primary);
  stroke-width: 3;
  stroke-linecap: round;
  stroke-linejoin: round;
  stroke-dasharray: 40;
  stroke-dashoffset: 40;
  transform-origin: center;
  transition: all 0.4s cubic-bezier(0.16, 1, 0.3, 1);
}

.neon-checkbox__glow {
  position: absolute;
  inset: -2px;
  border-radius: 6px;
  background: var(--primary);
  opacity: 0;
  filter: blur(8px);
  transform: scale(1.2);
  transition: all 0.4s ease;
}

.neon-checkbox__borders {
  position: absolute;
  inset: 0;
  border-radius: 4px;
  overflow: hidden;
}

.neon-checkbox__borders span {
  position: absolute;
  width: 40px;
  height: 1px;
  background: var(--primary);
  opacity: 0;
  transition: opacity 0.4s ease;
}

.neon-checkbox__borders span:nth-child(1) {
  top: 0;
  left: -100%;
  animation: borderFlow1 2s linear infinite;
}

.neon-checkbox__borders span:nth-child(2) {
  top: -100%;
  right: 0;
  width: 1px;
  height: 40px;
  animation: borderFlow2 2s linear infinite;
}

.neon-checkbox__borders span:nth-child(3) {
  bottom: 0;
  right: -100%;
  animation: borderFlow3 2s linear infinite;
}

.neon-checkbox__borders span:nth-child(4) {
  bottom: -100%;
  left: 0;
  width: 1px;
  height: 40px;
  animation: borderFlow4 2s linear infinite;
}

.neon-checkbox__particles span {
  position: absolute;
  width: 4px;
  height: 4px;
  background: var(--primary);
  border-radius: 50%;
  opacity: 0;
  pointer-events: none;
  top: 50%;
  left: 50%;
  box-shadow: 0 0 6px var(--primary);
}

.neon-checkbox__rings {
  position: absolute;
  inset: -20px;
  pointer-events: none;
}

.neon-checkbox__rings .ring {
  position: absolute;
  inset: 0;
  border-radius: 50%;
  border: 1px solid var(--primary);
  opacity: 0;
  transform: scale(0);
}

.neon-checkbox__sparks span {
  position: absolute;
  width: 20px;
  height: 1px;
  background: linear-gradient(90deg, var(--primary), transparent);
  opacity: 0;
  pointer-events: none;
}

.neon-checkbox:hover .neon-checkbox__box {
  border-color: var(--primary);
  transform: scale(1.05);
}

.neon-checkbox input:focus-visible ~ .neon-checkbox__frame .neon-checkbox__box {
  outline: 2px solid var(--primary);
  outline-offset: 3px;
}

.neon-checkbox input:checked ~ .neon-checkbox__frame .neon-checkbox__box {
  border-color: var(--primary);
  background: rgba(0, 255, 170, 0.14);
}

[data-theme="light"] .neon-checkbox input:checked ~ .neon-checkbox__frame .neon-checkbox__box {
  background: #064e3b;
}

.neon-checkbox input:checked ~ .neon-checkbox__frame .neon-checkbox__check {
  stroke-dashoffset: 0;
  transform: scale(1.1);
}

.neon-checkbox input:checked ~ .neon-checkbox__frame .neon-checkbox__glow {
  opacity: 0.25;
}

.neon-checkbox input:checked ~ .neon-checkbox__frame .neon-checkbox__borders span {
  opacity: 1;
}

.neon-checkbox input:checked ~ .neon-checkbox__frame .neon-checkbox__particles span {
  animation: particleExplosion 0.6s ease-out forwards;
}

.neon-checkbox input:checked ~ .neon-checkbox__frame .neon-checkbox__rings .ring {
  animation: ringPulse 0.6s ease-out forwards;
}

.neon-checkbox input:checked ~ .neon-checkbox__frame .neon-checkbox__sparks span {
  animation: sparkFlash 0.6s ease-out forwards;
}

@keyframes borderFlow1 {
  0% { transform: translateX(0); }
  100% { transform: translateX(200%); }
}

@keyframes borderFlow2 {
  0% { transform: translateY(0); }
  100% { transform: translateY(200%); }
}

@keyframes borderFlow3 {
  0% { transform: translateX(0); }
  100% { transform: translateX(-200%); }
}

@keyframes borderFlow4 {
  0% { transform: translateY(0); }
  100% { transform: translateY(-200%); }
}

@keyframes particleExplosion {
  0% {
    transform: translate(-50%, -50%) scale(1);
    opacity: 0;
  }
  20% {
    opacity: 1;
  }
  100% {
    transform: translate(calc(-50% + var(--x, 20px)), calc(-50% + var(--y, 20px))) scale(0);
    opacity: 0;
  }
}

@keyframes ringPulse {
  0% {
    transform: scale(0);
    opacity: 1;
  }
  100% {
    transform: scale(2);
    opacity: 0;
  }
}

@keyframes sparkFlash {
  0% {
    transform: rotate(var(--r, 0deg)) translateX(0) scale(1);
    opacity: 1;
  }
  100% {
    transform: rotate(var(--r, 0deg)) translateX(30px) scale(0);
    opacity: 0;
  }
}

.neon-checkbox__particles span:nth-child(1) { --x: 25px; --y: -25px; }
.neon-checkbox__particles span:nth-child(2) { --x: -25px; --y: -25px; }
.neon-checkbox__particles span:nth-child(3) { --x: 25px; --y: 25px; }
.neon-checkbox__particles span:nth-child(4) { --x: -25px; --y: 25px; }
.neon-checkbox__particles span:nth-child(5) { --x: 35px; --y: 0px; }
.neon-checkbox__particles span:nth-child(6) { --x: -35px; --y: 0px; }
.neon-checkbox__particles span:nth-child(7) { --x: 0px; --y: 35px; }
.neon-checkbox__particles span:nth-child(8) { --x: 0px; --y: -35px; }
.neon-checkbox__particles span:nth-child(9) { --x: 20px; --y: -30px; }
.neon-checkbox__particles span:nth-child(10) { --x: -20px; --y: 30px; }
.neon-checkbox__particles span:nth-child(11) { --x: 30px; --y: 20px; }
.neon-checkbox__particles span:nth-child(12) { --x: -30px; --y: -20px; }

.neon-checkbox__sparks span:nth-child(1) { --r: 0deg; top: 50%; left: 50%; }
.neon-checkbox__sparks span:nth-child(2) { --r: 90deg; top: 50%; left: 50%; }
.neon-checkbox__sparks span:nth-child(3) { --r: 180deg; top: 50%; left: 50%; }
.neon-checkbox__sparks span:nth-child(4) { --r: 270deg; top: 50%; left: 50%; }

.neon-checkbox__rings .ring:nth-child(1) { animation-delay: 0s; }
.neon-checkbox__rings .ring:nth-child(2) { animation-delay: 0.1s; }
.neon-checkbox__rings .ring:nth-child(3) { animation-delay: 0.2s; }

.pemindaian-URL .shield-alert {
  position: relative;
  width: 22px;
  height: 22px;
}

.pemindaian-URL .persetujuan-pengguna {
  display: flex;
  flex-direction: column;
  align-items: flex-start;
  gap: 10px;
  position: relative;
  flex: 1;
  min-width: 0;
  width: 100%;
}

.pemindaian-URL .judul-legal {
  font-family: var(--rs-font-sans);
  font-weight: 600;
  color: var(--rs-text);
  font-size: 14px;
  letter-spacing: 0;
  position: relative;
  line-height: 1.35;
  margin: 0;
}

.pemindaian-URL .pernyataan-otorisasi {
  position: relative;
  flex: 1;
  min-width: 0;
  font-family: var(--rs-font-sans);
  font-weight: 400;
  font-size: 13px;
  letter-spacing: 0;
  line-height: 1.6;
  overflow-wrap: anywhere;
  margin: 0;
}

.pemindaian-URL .text-wrapper-9 {
  font-family: var(--rs-font-sans);
  font-weight: 600;
  color: var(--rs-text);
}

.pemindaian-URL .text-wrapper-10 {
  font-family: var(--rs-font-sans);
  font-weight: 600;
  color: var(--rs-text);
}

.pemindaian-URL .text-wrapper-11 {
  color: var(--rs-text);
  font-weight: 500;
  text-decoration: underline;
  cursor: pointer;
}

.pemindaian-URL .text-rs-red {
  color: var(--rs-text-2) !important;
}

.pemindaian-URL .text-wrapper-4 {
  color: var(--rs-text-3);
}

/* Action Row & Submit Button */
.pemindaian-URL .rs-url-action-row {
  display: flex;
  flex-direction: column-reverse;
  align-items: stretch;
  justify-content: space-between;
  gap: 12px;
  width: 100%;
  min-width: 0;
}

@media (min-width: 640px) {
  .pemindaian-URL .rs-url-action-row {
    flex-direction: row;
    align-items: center;
    gap: 16px;
  }
}

.pemindaian-URL .mulai-pemindaian {
  display: inline-flex;
  min-height: 48px;
  width: 100%;
  align-items: center;
  justify-content: center;
  gap: 10px;
  padding: 0 24px;
  position: relative;
  flex: 0 0 auto;
  background-color: var(--rs-red-500);
  border-radius: var(--rs-r-sm);
  overflow: hidden;
  border: none;
  cursor: pointer;
  transition: background-color 0.15s ease;
}

@media (min-width: 640px) {
  .pemindaian-URL .mulai-pemindaian {
    width: auto;
  }
}

.pemindaian-URL .mulai-pemindaian:hover {
  background-color: var(--rs-red-600);
}

.pemindaian-URL .label-tombol {
  position: relative;
  width: fit-content;
  font-family: var(--rs-font-sans);
  font-weight: 600;
  color: var(--rs-on-red);
  font-size: 14px;
  letter-spacing: 0;
  line-height: normal;
}
</style>

{{-- ════════════════════════════════════════════════════════════════════════════
     ALPINE LOGIC FOR REAL-TIME REACTIVITY
     ════════════════════════════════════════════════════════════════════════════ --}}
<script>
function urlScannerForm(config) {
    return {
        targetUrl: config.initialUrl || '',
        modeScan: config.initialModeScan || 'biasa',
        modeAi: config.initialModeAi || 'dengan_ai',
        modeRag: config.initialModeRag || 'dengan_rag',
        selectedModel: config.initialModelAi || '',
        selectedModelName: 'Belum diatur',
        disclaimerAccepted: Boolean(config.initialDisclaimer),
        aiStatus: 'checking',
        aiMessage: 'Memeriksa status AI...',
        aiProvider: '',
        aiModel: '',
        availableModels: [],
        comboOpen: false,
        modelQuery: '',
        activeIndex: 0,

        get filteredModels() {
            const q = this.modelQuery.trim().toLowerCase();
            if (!q) return this.availableModels;
            return this.availableModels.filter(m =>
                (m.name && m.name.toLowerCase().includes(q)) ||
                (m.provider && m.provider.toLowerCase().includes(q)) ||
                (m.id && m.id.toLowerCase().includes(q))
            );
        },

        selectedModelLabel() {
            const found = this.availableModels.find(m => m.id === this.selectedModel);
            if (found) return found.name + ' (' + found.provider + ')';
            if (this.aiStatus === 'unconfigured') return 'Model AI belum diatur — atur di menu Model AI';
            return this.selectedModelName || 'Memeriksa model...';
        },

        toggleCombo() {
            this.comboOpen = !this.comboOpen;
            if (this.comboOpen) {
                this.modelQuery = '';
                const idx = this.filteredModels.findIndex(m => m.id === this.selectedModel);
                this.activeIndex = idx >= 0 ? idx : 0;
                this.$nextTick(() => {
                    if (this.$refs.urlModelSearch && window.innerWidth >= 768) {
                        this.$refs.urlModelSearch.focus();
                    }
                });
            }
        },

        openAndMove(step) {
            if (!this.comboOpen) this.toggleCombo();
            else this.moveActive(step);
        },

        moveActive(step) {
            const len = this.filteredModels.length;
            if (len === 0) return;
            this.activeIndex = (this.activeIndex + step + len) % len;
        },

        selectActive() {
            const item = this.filteredModels[this.activeIndex];
            if (item) this.chooseModel(item.id);
        },

        chooseModel(id) {
            this.selectedModel = id;
            this.updateModelName();
            this.comboOpen = false;
            this.$nextTick(() => {
                if (this.$refs.urlModelTrigger) this.$refs.urlModelTrigger.focus();
            });
        },

        init() {
            this.checkAiHealth();
        },

        onActionClick(e) {
            if (this.modeAi === 'dengan_ai' && window.rsRequireAiConfig && !window.rsRequireAiConfig('Pemindaian URL berbasis AI')) {
                e.preventDefault();
                return false;
            }
        },

        onSubmit(e) {
            if (this.modeAi === 'dengan_ai' && window.rsRequireAiConfig && !window.rsRequireAiConfig('Pemindaian URL berbasis AI')) {
                e.preventDefault();
                return;
            }
        },

        async checkAiHealth() {
            try {
                const r = await fetch('{{ route("api.ai-health") }}', {
                    headers: { 'Accept': 'application/json', 'X-Requested-With': 'XMLHttpRequest' }
                });
                const d = await r.json();
                this.aiStatus = d.status;
                this.aiMessage = d.message || 'AI terhubung';
                this.aiProvider = d.provider || '';
                this.aiModel = d.model || '';
                this.availableModels = d.available_models || [];

                if (!this.selectedModel && d.model) {
                    this.selectedModel = d.model;
                }
                this.updateModelName();
            } catch (e) {
                this.aiStatus = 'error';
                this.aiMessage = 'Gagal memeriksa koneksi AI.';
                this.aiProvider = '';
                this.aiModel = 'offline';
            }
        },

        updateModelName() {
            if (!this.selectedModel) {
                this.selectedModelName = this.aiModel || (this.aiStatus === 'unconfigured' ? 'Belum diatur' : 'Model AI pribadi');
                return;
            }
            const found = this.availableModels.find(m => m.id === this.selectedModel);
            if (found) {
                this.selectedModelName = found.name;
            } else {
                this.selectedModelName = this.selectedModel;
            }
        }
    }
}
</script>
@endsection
