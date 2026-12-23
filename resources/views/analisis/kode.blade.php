@extends('layouts.app')
@section('title', 'Analisis Kode — RedSim')
@section('header', 'Analisis Kode')
@section('subheader', 'Tempel atau unggah kode sumber untuk analisis kerentanan keamanan')
@section('page_feature', 'analisis-kode')

@section('content')
@php
    $scanToday   = Auth::user()->scan_count_today ?? 0;
    $maxScan     = (int) config('services.limits.max_scans_per_day_free', 10);
    $scanPercent = min(100, max(0, round(($scanToday / max(1, $maxScan)) * 100)));
    $userAiCfg   = Auth::check() ? \App\Models\UserAiConfig::getActiveForUser(Auth::id()) : null;
    $hasPersonalAi = (bool) ($userAiCfg && !empty($userAiCfg->getActiveKey()));
    $bahasaList  = [
        'php'        => 'PHP',
        'javascript' => 'JavaScript',
        'python'     => 'Python',
        'java'       => 'Java',
        'go'         => 'Go',
        'ruby'       => 'Ruby',
    ];
@endphp

<div class="analisis-kode"
     x-data="kodeForm({
         initialCode: @js(old('kode', '')),
         initialBahasa: @js(old('bahasa', 'php')),
         initialModeAi: @js(old('mode_ai', 'dengan_ai')),
         initialModeRag: @js(old('mode_rag', 'dengan_rag')),
         initialModel: @js(old('model_ai', ''))
     })"
     x-init="init()">

    {{-- ═════════ KEPALA HALAMAN ═════════ --}}
    <div class="ak-head">
        <div class="ak-head-text">
            <h1 class="ak-title">Analisis Kode</h1>
            <p class="ak-subtitle">Periksa kode sumber Anda dari celah keamanan, lengkap dengan lokasi dan saran perbaikan.</p>
        </div>

        <div class="ak-head-meta">
            <div class="ak-pill"
                 :style="aiStatus === 'available'
                     ? 'border-color:var(--rs-success-border);background:var(--rs-success-bg);color:var(--rs-success);'
                     : (aiStatus === 'checking'
                         ? 'border-color:var(--rs-info-border);background:var(--rs-info-bg);color:var(--rs-info);'
                         : (aiStatus === 'unconfigured'
                             ? 'border-color:var(--rs-warning-border);background:var(--rs-warning-bg);color:var(--rs-warning);'
                             : 'border-color:var(--rs-danger-border);background:var(--rs-danger-bg);color:var(--rs-danger);'))">
                <span class="rs-status-dot"
                      :class="aiStatus === 'checking' ? 'rs-pulse-dot' : ''"
                      :style="aiStatus === 'available'
                          ? 'background:var(--rs-success);'
                          : (aiStatus === 'checking'
                              ? 'background:var(--rs-info);'
                              : (aiStatus === 'unconfigured' ? 'background:var(--rs-warning);' : 'background:var(--rs-danger);'))"></span>
                <span x-text="aiStatus === 'available' ? 'AI aktif' : (aiStatus === 'checking' ? 'Memeriksa AI…' : (aiStatus === 'unconfigured' ? 'AI belum diatur' : 'AI terbatas'))">Memeriksa AI…</span>
            </div>
            <div class="ak-quota" title="Kuota analisis harian">
                <span class="ak-quota-label">Analisis hari ini</span>
                <span class="ak-quota-value"><strong>{{ $scanToday }}</strong> / {{ $maxScan }}</span>
                <span class="ak-quota-bar"><span style="width: {{ $scanPercent }}%; background-color: {{ $scanPercent >= 90 ? 'var(--rs-danger)' : ($scanPercent >= 70 ? 'var(--rs-warning)' : 'var(--rs-success)') }};"></span></span>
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
                    Hubungkan API Key atau akun Google AI pribadi Anda terlebih dahulu sebelum menjalankan analisis kode berbasis AI.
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

    {{-- Banner error validasi --}}
    @if($errors->any())
    <div class="ak-alert" role="alert">
        <svg class="w-5 h-5 shrink-0" style="color:var(--rs-danger)" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true">
            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 9v2m0 4h.01m-6.938 4h13.856c1.54 0 2.502-1.667 1.732-3L13.732 4c-.77-1.333-2.694-1.333-3.464 0L3.34 16c-.77 1.333.192 3 1.732 3z"/>
        </svg>
        <div class="min-w-0">
            <p class="ak-alert-title">Periksa kembali isian Anda</p>
            <ul class="ak-alert-list">
                @foreach($errors->all() as $error)
                    <li>{{ $error }}</li>
                @endforeach
            </ul>
        </div>
    </div>
    @endif

    <form method="POST" action="{{ route('analisis.kode') }}" class="ak-grid" @submit="onSubmit($event)">
        @csrf

        {{-- ═════════ KOLOM KIRI: EDITOR + OPSI AI ═════════ --}}
        <div class="ak-main">

            {{-- Kartu 1: Kode sumber --}}
            <section class="ak-card" aria-labelledby="ak-h-kode">
                <div class="ak-card-head">
                    <div class="ak-card-title-wrap">
                        <h2 id="ak-h-kode" class="ak-card-title">Kode sumber</h2>
                        <p class="ak-card-hint">Tempel kode, atau unggah / seret file ke editor.</p>
                    </div>
                    <button type="button"
                            @click="$dispatch('open-help', { feature: 'analisis-kode' })"
                            class="ak-icon-btn"
                            title="Bantuan Analisis Kode"
                            aria-label="Bantuan Analisis Kode">
                        <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M8.228 9c.549-1.165 2.03-2 3.772-2 2.21 0 4 1.343 4 3 0 1.4-1.278 2.575-3.006 2.907-.542.104-.994.54-.994 1.093m0 3h.01M21 12a9 9 0 11-18 0 9 9 0 0118 0z"/>
                        </svg>
                    </button>
                </div>

                {{-- Pilihan bahasa --}}
                <div class="ak-field">
                    <span id="ak-lbl-bahasa" class="ak-label">Bahasa pemrograman</span>
                    <div class="ak-langs" role="radiogroup" aria-labelledby="ak-lbl-bahasa">
                        @foreach($bahasaList as $val => $label)
                        <label class="ak-lang">
                            <input type="radio" name="bahasa" value="{{ $val }}" class="sr-only" x-model="bahasa">
                            <span>{{ $label }}</span>
                        </label>
                        @endforeach
                    </div>
                </div>

                {{-- Editor --}}
                <div class="ak-editor"
                     :class="dragging ? 'is-drag' : ''"
                     @dragover.prevent="dragging = true"
                     @dragleave.prevent="dragging = false"
                     @drop.prevent="onDrop($event)">

                    <div class="ak-editor-bar">
                        <div class="ak-editor-info">
                            <span class="ak-file-chip" x-show="fileName" x-cloak>
                                <svg class="w-3.5 h-3.5 shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 12h6m-6 4h6m2 5H7a2 2 0 01-2-2V5a2 2 0 012-2h5.586a1 1 0 01.707.293l5.414 5.414a1 1 0 01.293.707V19a2 2 0 01-2 2z"/></svg>
                                <span class="truncate" x-text="fileName"></span>
                            </span>
                            <span class="ak-count" x-text="kode.length ? (lineCount + ' baris · ' + charCount + ' karakter') : 'Belum ada kode'">Belum ada kode</span>
                        </div>
                        <div class="ak-editor-actions">
                            <button type="button" class="ak-btn-sm" @click="$refs.file.click()">
                                <svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4 16v1a3 3 0 003 3h10a3 3 0 003-3v-1m-4-8l-4-4m0 0L8 8m4-4v12"/></svg>
                                Pilih file
                            </button>
                            <button type="button" class="ak-btn-sm" x-show="kode.length" x-cloak @click="clearCode()">
                                <svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12"/></svg>
                                Kosongkan
                            </button>
                        </div>
                    </div>

                    <div class="ak-editor-body">
                        <pre class="ak-gutter" x-ref="gutter" aria-hidden="true" x-text="gutterText">1</pre>
                        <textarea id="kode" name="kode" x-ref="editor" x-model="kode" required
                                  wrap="off" spellcheck="false" autocomplete="off" autocapitalize="off"
                                  aria-label="Kode sumber"
                                  class="ak-textarea"
                                  @scroll="syncScroll()"></textarea>

                        {{-- Keadaan kosong: area unggah besar --}}
                        <div class="ak-empty" x-show="!kode.length" x-cloak>
                            <div class="ak-empty-icon">
                                <svg class="w-6 h-6" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.6" d="M10 20l4-16m4 4l4 4-4 4M6 16l-4-4 4-4"/></svg>
                            </div>
                            <p class="ak-empty-title">Tempel kode di sini atau seret file ke area ini</p>
                            <p class="ak-empty-hint">Mendukung file <span class="rs-mono">.php .js .ts .py .java .go .rb .txt</span> · maksimal 1 MB</p>
                        </div>

                        {{-- Overlay saat seret file --}}
                        <div class="ak-drop" x-show="dragging" x-cloak>Lepaskan file untuk memuat kode</div>
                    </div>

                    <input type="file" x-ref="file" class="sr-only" tabindex="-1"
                           accept=".php,.js,.mjs,.cjs,.ts,.py,.java,.go,.rb,.txt"
                           @change="onPick($event)">
                </div>

                <p class="ak-msg" :class="fileError ? 'is-error' : (kode.length > 0 && !validCode ? 'is-warn' : '')"
                   x-show="fileError || (kode.length > 0 && !validCode)" x-cloak
                   x-text="fileError || 'Kode terlalu pendek — minimal 10 karakter.'"></p>
            </section>
        </div>

        {{-- ═════════ KOLOM KANAN: RINGKASAN + AKSI + PANDUAN ═════════ --}}
        <aside class="ak-rail" aria-label="Ringkasan konfigurasi">

            {{-- Kartu 2: Opsi analisis AI --}}
            <section class="ak-card ak-ai" aria-labelledby="ak-h-ai">
                <div class="ak-card-head">
                    <div class="ak-card-title-wrap">
                        <h2 id="ak-h-ai" class="ak-card-title">Opsi analisis AI</h2>
                        <p class="ak-card-hint">Pilih apakah kode dianalisis dengan bantuan AI.</p>
                    </div>
                </div>

                {{-- Status koneksi AI --}}
                <div class="ak-status flex-wrap"
                     :style="aiStatus === 'available'
                         ? 'background:var(--rs-success-bg);border-color:var(--rs-success-border);'
                         : (aiStatus === 'checking'
                             ? 'background:var(--rs-surface-3);border-color:var(--rs-border);'
                             : (aiStatus === 'unconfigured'
                                 ? 'background:var(--rs-warning-bg);border-color:var(--rs-warning-border);'
                                 : 'background:var(--rs-danger-bg);border-color:var(--rs-danger-border);'))">
                    <span class="rs-status-dot"
                          :class="aiStatus === 'checking' ? 'rs-pulse-dot' : ''"
                          :style="aiStatus === 'available'
                              ? 'background:var(--rs-success);'
                              : (aiStatus === 'checking'
                                  ? 'background:var(--rs-info);'
                                  : (aiStatus === 'unconfigured' ? 'background:var(--rs-warning);' : 'background:var(--rs-danger);'))"></span>
                    <span class="ak-status-text"
                          :style="aiStatus === 'available'
                              ? 'color:var(--rs-text);'
                              : (aiStatus === 'checking'
                                  ? 'color:var(--rs-text-2);'
                                  : (aiStatus === 'unconfigured' ? 'color:var(--rs-warning);' : 'color:var(--rs-danger);'))"
                          x-text="aiStatus === 'available' ? ((aiProvider ? aiProvider + ' · ' : '') + (aiModel || 'AI terhubung')) : aiMessage"></span>
                    <a x-show="aiStatus === 'unconfigured'"
                       x-cloak
                       href="{{ route('profile.ai') }}"
                       class="text-xs font-semibold underline shrink-0"
                       style="color:var(--rs-warning);">Atur AI</a>
                    <span x-show="aiStatus !== 'unconfigured'"
                          class="ak-status-state"
                          :style="aiStatus === 'available' ? 'color:var(--rs-success);' : (aiStatus === 'checking' ? 'color:var(--rs-info);' : 'color:var(--rs-danger);')"
                          x-text="aiStatus === 'available' ? 'Terhubung' : (aiStatus === 'checking' ? 'Memeriksa' : 'Offline')"></span>
                </div>

                {{-- Mode analisis --}}
                <div class="ak-choices">
                    <label class="ak-choice">
                        <input type="radio" name="mode_ai" value="dengan_ai" class="peer sr-only" x-model="modeAi">
                        <div class="rs-choice-card h-full" :class="modeAi === 'dengan_ai' ? 'selected' : ''">
                            <div class="ak-choice-head">
                                <svg class="w-4 h-4 shrink-0" style="color:var(--rs-text-2)" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.75" d="M9.75 17L9 20l-1 1h8l-1-1-.75-3M3 13h18M5 17h14a2 2 0 002-2V5a2 2 0 00-2-2H5a2 2 0 00-2 2v10a2 2 0 002 2z"/></svg>
                                <h3>Scan + AI</h3>
                                <span class="rs-tag">Disarankan</span>
                            </div>
                            <p>Temuan dijelaskan AI lengkap dengan saran perbaikan kode.</p>
                        </div>
                    </label>
                    <label class="ak-choice">
                        <input type="radio" name="mode_ai" value="tanpa_ai" class="peer sr-only" x-model="modeAi">
                        <div class="rs-choice-card h-full" :class="modeAi === 'tanpa_ai' ? 'selected' : ''">
                            <div class="ak-choice-head">
                                <svg class="w-4 h-4 shrink-0" style="color:var(--rs-text-2)" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.75" d="M13 10V3L4 14h7v7l9-11h-7z"/></svg>
                                <h3>Scan tanpa AI</h3>
                                <span class="rs-tag">Lebih cepat</span>
                            </div>
                            <p>Pemeriksaan teknis cepat berbasis aturan, tanpa analisis AI.</p>
                        </div>
                    </label>
                </div>

                {{-- Opsi lanjutan (model & RAG) --}}
                <div class="ak-advanced" x-show="modeAi === 'dengan_ai'" x-transition>
                    <button type="button" class="ak-advanced-toggle" @click="advanced = !advanced" :aria-expanded="advanced">
                        <span class="ak-advanced-title">Opsi lanjutan</span>
                        <span class="ak-advanced-value" x-text="selectedModelName + ' · ' + (modeRag === 'dengan_rag' ? 'Dengan RAG' : 'Tanpa RAG')"></span>
                        <svg class="w-4 h-4 shrink-0 transition-transform duration-150" :class="advanced ? 'rotate-180' : ''" style="color:var(--rs-text-3)" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.75" d="m6 9 6 6 6-6"/></svg>
                    </button>

                    <div class="ak-advanced-body" x-show="advanced" x-transition x-cloak>
                        {{-- Model AI (combobox opaque) --}}
                        <div class="ak-field">
                            <label class="ak-label" for="ak-model-trigger">Model AI yang digunakan</label>
                            <div class="relative"
                                 @keydown.escape.window="if (comboOpen) { comboOpen = false; $refs.modelTrigger && $refs.modelTrigger.focus(); }">
                                <button x-ref="modelTrigger" id="ak-model-trigger" type="button"
                                        @click="toggleCombo()"
                                        @keydown.arrow-down.prevent="openAndMove(1)"
                                        @keydown.arrow-up.prevent="openAndMove(-1)"
                                        class="rs-input w-full flex items-center justify-between text-left cursor-pointer"
                                        aria-haspopup="listbox" :aria-expanded="comboOpen">
                                    <span class="truncate text-sm" style="color:var(--rs-text);" x-text="selectedModelLabel()"></span>
                                    <svg class="w-4 h-4 shrink-0 transition-transform duration-150" :class="comboOpen ? 'rotate-180' : ''" style="color:var(--rs-text-3)" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.75" d="m6 9 6 6 6-6"/></svg>
                                </button>

                                <div x-show="comboOpen" @click="comboOpen = false" class="md:hidden fixed inset-0"
                                     style="background: rgba(0,0,0,0.55); z-index: calc(var(--rs-z-modal) - 1);" x-cloak></div>

                                <div x-show="comboOpen" @click.outside="comboOpen = false"
                                     class="rs-dropdown-panel fixed md:absolute left-0 right-0 bottom-0 md:bottom-auto md:top-full md:mt-1.5 w-full"
                                     style="z-index: var(--rs-z-modal);"
                                     role="listbox" aria-label="Daftar model AI" x-cloak>
                                    <div class="md:hidden pt-2 pb-1 flex flex-col items-center">
                                        <span class="w-10 h-1 rounded-full" style="background: var(--rs-border-strong);"></span>
                                        <span class="text-xs font-semibold mt-2" style="color: var(--rs-text);">Pilih Model AI</span>
                                    </div>
                                    <div x-show="availableModels.length > 5" class="p-2" style="border-bottom: 1px solid var(--rs-border-subtle);">
                                        <input x-ref="modelSearch" type="text" x-model="modelQuery"
                                               @keydown.arrow-down.prevent="moveActive(1)"
                                               @keydown.arrow-up.prevent="moveActive(-1)"
                                               @keydown.enter.prevent="selectActive()"
                                               placeholder="Cari model atau provider..."
                                               class="rs-input w-full text-xs"
                                               style="height: 34px; background: var(--rs-surface-2);">
                                    </div>
                                    <div class="max-h-60 overflow-y-auto p-1 space-y-0.5">
                                        <template x-for="(m, idx) in filteredModels" :key="m.id">
                                            <button type="button" role="option"
                                                    :aria-selected="m.id === selectedModel"
                                                    :data-active="idx === activeIndex"
                                                    @click="chooseModel(m.id)"
                                                    @mouseenter="activeIndex = idx"
                                                    class="rs-dropdown-item">
                                                <div class="min-w-0 flex-1 pr-2">
                                                    <p class="text-xs font-medium truncate" style="color: var(--rs-text);" x-text="m.name"></p>
                                                    <p class="text-[11px] truncate" style="color: var(--rs-text-3);" x-text="m.provider"></p>
                                                </div>
                                                <svg x-show="m.id === selectedModel" class="w-4 h-4 shrink-0" style="color: var(--rs-text);" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M5 13l4 4L19 7"/></svg>
                                            </button>
                                        </template>
                                        <div x-show="filteredModels.length === 0" class="px-3 py-4 text-center text-xs" style="color: var(--rs-text-3);">
                                            Tidak ada model yang cocok.
                                        </div>
                                    </div>
                                </div>
                            </div>
                            <input type="hidden" name="model_ai" :value="selectedModel">
                        </div>

                        {{-- Sumber knowledge base --}}
                        <div class="ak-field">
                            <span class="ak-label">Sumber knowledge base (RAG)</span>
                            <div class="ak-choices">
                                <label class="ak-choice">
                                    <input type="radio" name="mode_rag" value="dengan_rag" class="peer sr-only" x-model="modeRag">
                                    <div class="rs-choice-card h-full" :class="modeRag === 'dengan_rag' ? 'selected' : ''">
                                        <h3 class="ak-choice-sub">Dengan RAG</h3>
                                        <p>Mengacu pada dataset terpercaya:</p>
                                        <div class="ak-tags">
                                            <span class="rs-tag">NVD CVE</span>
                                            <span class="rs-tag">MITRE ATT&amp;CK</span>
                                            <span class="rs-tag">CAPEC</span>
                                            <span class="rs-tag">CWE</span>
                                            <span class="rs-tag">OWASP</span>
                                        </div>
                                    </div>
                                </label>
                                <label class="ak-choice">
                                    <input type="radio" name="mode_rag" value="tanpa_rag" class="peer sr-only" x-model="modeRag">
                                    <div class="rs-choice-card h-full" :class="modeRag === 'tanpa_rag' ? 'selected' : ''">
                                        <h3 class="ak-choice-sub">Tanpa RAG</h3>
                                        <p>Hanya mengandalkan pengetahuan model AI, tanpa dataset RAG.</p>
                                    </div>
                                </label>
                            </div>
                        </div>
                    </div>
                </div>
            </section>

            <section class="ak-card ak-summary">
                <h2 class="ak-card-title">Ringkasan konfigurasi</h2>
                <dl class="ak-rows">
                    <div class="ak-row">
                        <dt>Bahasa</dt>
                        <dd x-text="bahasaLabel"></dd>
                    </div>
                    <div class="ak-row">
                        <dt>Ukuran kode</dt>
                        <dd x-text="kode.length ? (lineCount + ' baris · ' + charCount + ' karakter') : 'Belum diisi'" :style="kode.length ? '' : 'color:var(--rs-text-4)'">Belum diisi</dd>
                    </div>
                    <div class="ak-row">
                        <dt>Analisis</dt>
                        <dd x-text="modeAi === 'dengan_ai' ? 'Scan + AI' : 'Scan tanpa AI'"></dd>
                    </div>
                    <div class="ak-row">
                        <dt>Sumber pengetahuan</dt>
                        <dd x-text="modeAi === 'tanpa_ai' ? 'Tidak aktif' : (modeRag === 'dengan_rag' ? 'Dengan RAG' : 'Tanpa RAG')"></dd>
                    </div>
                    <div class="ak-row">
                        <dt>Model AI</dt>
                        <dd class="truncate" x-text="modeAi === 'tanpa_ai' ? '—' : selectedModelName"></dd>
                    </div>
                </dl>

                <div class="ak-ready"
                     :class="canSubmit ? 'is-ready' : ''">
                    <svg class="w-4 h-4 shrink-0 mt-0.5" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true">
                        <path x-show="canSubmit" stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M5 13l4 4L19 7"/>
                        <path x-show="!canSubmit" stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M13 16h-1v-4h-1m1-4h.01M21 12a9 9 0 11-18 0 9 9 0 0118 0z"/>
                    </svg>
                    <p x-text="canSubmit ? 'Siap dianalisis.' : 'Tempel atau unggah kode sumber (minimal 10 karakter) untuk memulai.'"></p>
                </div>
            </section>

            {{-- Aksi utama (lengket di bawah pada layar kecil) --}}
            <div class="ak-action">
                <button type="submit"
                        @click="if (modeAi === 'dengan_ai' && window.rsRequireAiConfig && !window.rsRequireAiConfig('Analisis Kode berbasis AI')) { $event.preventDefault(); }"
                        class="btn-primary ak-submit"
                        :disabled="!canSubmit">
                    <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true" x-show="!submitting">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M21 21l-6-6m2-5a7 7 0 11-14 0 7 7 0 0114 0z"/>
                    </svg>
                    <span class="w-4 h-4 rounded-full border-2 border-t-transparent animate-spin" x-show="submitting" x-cloak style="border-color:currentColor;border-top-color:transparent;"></span>
                    <span x-text="submitting ? 'Memulai analisis…' : 'Mulai Analisis'">Mulai Analisis</span>
                </button>
                <p class="ak-action-note">Gunakan hanya pada kode milik Anda atau yang Anda berhak periksa.</p>
            </div>

        </aside>

        <section class="ak-card ak-guide">
            <h2 class="ak-card-title">Sebelum Anda mulai</h2>
            <ul class="ak-guide-list">
                <li>
                    <span class="ak-guide-icon"><svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M10 20l4-16m4 4l4 4-4 4M6 16l-4-4 4-4"/></svg></span>
                    <div>
                        <h3>Satu bahasa per analisis</h3>
                        <p>Pilih bahasa yang sesuai agar aturan pemeriksaan dan saran perbaikan tepat.</p>
                    </div>
                </li>
                <li>
                    <span class="ak-guide-icon"><svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 12l2 2 4-4m5.618-4.016A11.955 11.955 0 0112 2.944a11.955 11.955 0 01-8.618 3.04A12.02 12.02 0 003 9c0 5.591 3.824 10.29 9 11.622 5.176-1.332 9-6.03 9-11.622 0-1.042-.133-2.052-.382-3.016z"/></svg></span>
                    <div>
                        <h3>Hasil yang Anda dapat</h3>
                        <p>Daftar temuan per tingkat keparahan, lokasi, penjelasan, dan saran perbaikan.</p>
                    </div>
                </li>
                <li>
                    <span class="ak-guide-icon"><svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 15v2m-6 4h12a2 2 0 002-2v-6a2 2 0 00-2-2H6a2 2 0 00-2 2v6a2 2 0 002 2zm10-10V7a4 4 0 00-8 0v4h8z"/></svg></span>
                    <div>
                        <h3>Kerahasiaan kode</h3>
                        <p>Dengan Scan + AI, kode dikirim ke penyedia model AI yang dipilih. Hindari menyertakan kunci rahasia.</p>
                    </div>
                </li>
            </ul>
        </section>
    </form>
</div>

<style>
/* ═══════════════════════════════════════════════════════════════
   ANALISIS KODE — gaya berbasis token (semua warna via CSS vars)
   ═══════════════════════════════════════════════════════════════ */
.analisis-kode {
  display: flex;
  flex-direction: column;
  gap: 20px;
  width: 100%;
  max-width: 1440px;
  margin-inline: auto;
  padding: clamp(16px, 2vw, 28px);
  background-color: var(--rs-surface-1);
  border: 1px solid var(--rs-border-subtle);
  border-radius: var(--rs-r-lg);
}

/* Kepala */
.analisis-kode .ak-head {
  display: flex;
  flex-wrap: wrap;
  align-items: flex-end;
  justify-content: space-between;
  gap: 16px;
  padding-bottom: 20px;
  border-bottom: 1px solid var(--rs-border-subtle);
}
.analisis-kode .ak-head-text { flex: 1 1 260px; min-width: 0; }
.analisis-kode .ak-title {
  margin: 0;
  font-weight: 700;
  color: var(--rs-text);
  font-size: clamp(22px, 1.2rem + 1vw, 28px);
  letter-spacing: -0.02em;
  line-height: 1.2;
}
.analisis-kode .ak-subtitle { margin: 6px 0 0; color: var(--rs-text-3); font-size: 14px; line-height: 1.5; }
.analisis-kode .ak-head-meta { display: flex; flex-wrap: wrap; align-items: center; gap: 10px; }
.analisis-kode .ak-pill {
  display: inline-flex; align-items: center; gap: 8px;
  padding: 6px 14px; border: 1px solid; border-radius: 999px;
  font-size: 12px; font-weight: 500; white-space: nowrap;
}
.analisis-kode .ak-quota {
  display: flex; align-items: center; flex-wrap: wrap; gap: 8px 10px;
  padding: 7px 14px;
  background: var(--rs-surface-2);
  border: 1px solid var(--rs-border);
  border-radius: var(--rs-r-sm);
  font-size: 12px; color: var(--rs-text-3);
}
.analisis-kode .ak-quota-value { font-family: var(--rs-font-mono); color: var(--rs-text-4); }
.analisis-kode .ak-quota-value strong { color: var(--rs-text); font-weight: 600; }
.analisis-kode .ak-quota-bar { width: 72px; height: 4px; border-radius: 2px; background: var(--rs-border); overflow: hidden; flex-shrink: 0; }
.analisis-kode .ak-quota-bar > span { display: block; height: 100%; border-radius: 2px; transition: width .4s ease; }

/* Banner error */
.analisis-kode .ak-alert {
  display: flex; gap: 12px; align-items: flex-start;
  padding: 14px 16px;
  background: var(--rs-danger-bg);
  border: 1px solid var(--rs-danger-border);
  border-radius: var(--rs-r-md);
}
.analisis-kode .ak-alert-title { margin: 0 0 4px; font-size: 13px; font-weight: 600; color: var(--rs-text); }
.analisis-kode .ak-alert-list { margin: 0; padding-left: 16px; font-size: 12px; color: var(--rs-text-2); list-style: disc; }

/* Grid dua kolom */
.analisis-kode .ak-grid {
  display: grid;
  grid-template-columns: minmax(0, 1fr);
  gap: 20px;
  align-items: start;
}
.analisis-kode .ak-main { display: flex; flex-direction: column; gap: 20px; min-width: 0; order: 1; }
.analisis-kode .ak-rail { display: contents; }
.analisis-kode .ak-ai { order: 2; }
.analisis-kode .ak-summary { order: 3; }
.analisis-kode .ak-guide { order: 4; }
.analisis-kode .ak-action { order: 5; }

@media (min-width: 1024px) {
  .analisis-kode .ak-grid { grid-template-columns: minmax(0, 1fr) clamp(300px, 32%, 380px); }
  .analisis-kode .ak-rail {
    display: flex; flex-direction: column; gap: 16px;
    position: sticky; top: 76px; order: 2; min-width: 0;
  }
  .analisis-kode .ak-ai, .analisis-kode .ak-summary, .analisis-kode .ak-action { order: 0; }
  .analisis-kode .ak-guide { order: 3; grid-column: 1 / -1; }
}

/* Kartu */
.analisis-kode .ak-card {
  container-type: inline-size;
  display: flex; flex-direction: column; gap: 16px;
  padding: clamp(16px, 2vw, 22px);
  min-width: 0;
  background: var(--rs-surface-2);
  border: 1px solid var(--rs-border);
  border-radius: var(--rs-r-md);
}
.analisis-kode .ak-card-head { display: flex; align-items: flex-start; justify-content: space-between; gap: 12px; }
.analisis-kode .ak-card-title { margin: 0; font-size: 15px; font-weight: 600; color: var(--rs-text); line-height: 1.3; }
.analisis-kode .ak-card-hint { margin: 3px 0 0; font-size: 12px; color: var(--rs-text-3); line-height: 1.5; }
.analisis-kode .ak-icon-btn {
  display: inline-flex; align-items: center; justify-content: center;
  width: 32px; height: 32px; flex-shrink: 0;
  color: var(--rs-text-3);
  background: transparent; border: 1px solid transparent; border-radius: var(--rs-r-sm);
  cursor: pointer; transition: background .15s, color .15s;
}
.analisis-kode .ak-icon-btn:hover { background: var(--rs-surface-3); color: var(--rs-text); }

.analisis-kode .ak-field { display: flex; flex-direction: column; gap: 8px; min-width: 0; }
.analisis-kode .ak-label { font-size: 12px; font-weight: 500; color: var(--rs-text-2); }

/* Pilihan bahasa */
.analisis-kode .ak-langs { display: flex; flex-wrap: wrap; gap: 8px; }
.analisis-kode .ak-lang { cursor: pointer; }
.analisis-kode .ak-lang span {
  display: inline-flex; align-items: center; justify-content: center;
  min-height: 34px; padding: 0 14px;
  font-size: 13px; font-weight: 500; color: var(--rs-text-2);
  background: var(--rs-surface-3);
  border: 1px solid var(--rs-border);
  border-radius: var(--rs-r-sm);
  transition: border-color .15s, background .15s, color .15s;
}
.analisis-kode .ak-lang:hover span { border-color: var(--rs-border-strong); color: var(--rs-text); }
.analisis-kode .ak-lang input:checked + span {
  color: var(--rs-text);
  border-color: var(--rs-text);
  box-shadow: 0 0 0 1px var(--rs-text);
  font-weight: 600;
}
.analisis-kode .ak-lang input:focus-visible + span { outline: 2px solid var(--rs-red-400); outline-offset: 2px; }

/* Editor */
.analisis-kode .ak-editor {
  display: flex; flex-direction: column;
  background: var(--rs-surface-1);
  border: 1px solid var(--rs-border);
  border-radius: var(--rs-r-md);
  overflow: hidden;
  transition: border-color .15s, box-shadow .15s;
}
.analisis-kode .ak-editor:focus-within { border-color: var(--rs-border-strong); box-shadow: 0 0 0 1px var(--rs-border-strong); }
.analisis-kode .ak-editor.is-drag { border-color: var(--rs-text); box-shadow: 0 0 0 1px var(--rs-text); }
.analisis-kode .ak-editor-bar {
  display: flex; flex-wrap: wrap; align-items: center; justify-content: space-between; gap: 8px;
  padding: 8px 12px;
  background: var(--rs-surface-3);
  border-bottom: 1px solid var(--rs-border);
}
.analisis-kode .ak-editor-info { display: flex; flex-wrap: wrap; align-items: center; gap: 8px 12px; min-width: 0; }
.analisis-kode .ak-editor-actions { display: flex; gap: 6px; }
.analisis-kode .ak-file-chip {
  display: inline-flex; align-items: center; gap: 6px; max-width: 220px;
  padding: 2px 8px; font-size: 12px; color: var(--rs-text-2);
  background: var(--rs-surface-2); border: 1px solid var(--rs-border); border-radius: var(--rs-r-xs);
}
.analisis-kode .ak-count { font-family: var(--rs-font-mono); font-size: 11px; color: var(--rs-text-3); }
.analisis-kode .ak-btn-sm {
  display: inline-flex; align-items: center; gap: 6px;
  min-height: 30px; padding: 0 10px;
  font-size: 12px; font-weight: 500; color: var(--rs-text-2);
  background: var(--rs-surface-2); border: 1px solid var(--rs-border); border-radius: var(--rs-r-sm);
  cursor: pointer; transition: border-color .15s, color .15s;
}
.analisis-kode .ak-btn-sm:hover { border-color: var(--rs-border-strong); color: var(--rs-text); }

.analisis-kode .ak-editor-body {
  position: relative; display: flex;
  height: clamp(340px, 56dvh, 600px);
}
.analisis-kode .ak-gutter,
.analisis-kode .ak-textarea {
  margin: 0;
  font-family: var(--rs-font-mono);
  font-size: 13px;
  line-height: 20px;
  tab-size: 4;
}
.analisis-kode .ak-gutter {
  flex: 0 0 auto; min-width: 44px;
  padding: 12px 10px 12px 12px;
  overflow: hidden;
  text-align: right;
  color: var(--rs-text-4);
  background: var(--rs-surface-2);
  border-right: 1px solid var(--rs-border-subtle);
  user-select: none;
}
.analisis-kode .ak-textarea {
  flex: 1 1 auto; min-width: 0; width: 100%; height: 100%;
  padding: 12px 14px;
  color: var(--rs-text);
  background: transparent;
  border: 0; outline: 0; resize: none;
  white-space: pre; overflow: auto;
}
.analisis-kode .ak-empty {
  position: absolute; inset: 0 0 0 var(--ak-gutter-w, 44px);
  display: flex; flex-direction: column; align-items: center; justify-content: center; gap: 8px;
  padding: 16px; text-align: center; pointer-events: none;
}
.analisis-kode .ak-empty-icon {
  display: flex; align-items: center; justify-content: center;
  width: 48px; height: 48px; color: var(--rs-text-3);
  background: var(--rs-surface-3); border: 1px dashed var(--rs-border-strong); border-radius: var(--rs-r-md);
}
.analisis-kode .ak-empty-title { margin: 4px 0 0; font-size: 14px; font-weight: 500; color: var(--rs-text-2); }
.analisis-kode .ak-empty-hint { margin: 0; font-size: 12px; color: var(--rs-text-4); line-height: 1.5; }
.analisis-kode .ak-drop {
  position: absolute; inset: 0; display: flex; align-items: center; justify-content: center;
  font-size: 14px; font-weight: 600; color: var(--rs-text);
  background: color-mix(in srgb, var(--rs-surface-1) 88%, transparent);
  pointer-events: none;
}
.analisis-kode .ak-msg { margin: -4px 0 0; font-size: 12px; line-height: 1.5; }
.analisis-kode .ak-msg.is-error { color: var(--rs-danger); }
.analisis-kode .ak-msg.is-warn { color: var(--rs-warning); }

/* Status AI */
.analisis-kode .ak-status {
  display: flex; align-items: center; gap: 10px;
  padding: 10px 14px; border: 1px solid; border-radius: var(--rs-r-sm);
}
.analisis-kode .ak-status-text {
  flex: 1 1 160px; min-width: 0; overflow-wrap: anywhere;
  font-family: var(--rs-font-mono); font-size: 12px; line-height: 1.45;
}
.analisis-kode .ak-status-state { flex-shrink: 0; font-size: 11px; font-weight: 600; }

/* Kartu pilihan */
.analisis-kode .ak-choices { display: grid; grid-template-columns: minmax(0, 1fr); gap: 12px; }
@container (min-width: 520px) { .analisis-kode .ak-choices { grid-template-columns: repeat(2, minmax(0, 1fr)); } }
.analisis-kode .ak-choice { position: relative; display: block; cursor: pointer; min-width: 0; }
.analisis-kode .ak-choice.is-disabled { opacity: .5; pointer-events: none; }
.analisis-kode .ak-choice .rs-choice-card { padding: 14px 16px; background: var(--rs-surface-3); }
.analisis-kode .ak-choice-head { display: flex; align-items: center; gap: 8px; margin-bottom: 6px; padding-right: 26px; flex-wrap: wrap; }
.analisis-kode .ak-choice-head h3,
.analisis-kode .ak-choice-sub { margin: 0; font-size: 14px; font-weight: 600; color: var(--rs-text); }
.analisis-kode .ak-choice-sub { margin-bottom: 4px; padding-right: 26px; }
.analisis-kode .ak-choice p { margin: 0; font-size: 12px; line-height: 1.5; color: var(--rs-text-3); }
.analisis-kode .ak-tags { display: flex; flex-wrap: wrap; gap: 4px; margin-top: 8px; }

/* Opsi lanjutan */
.analisis-kode .ak-advanced {
  background: var(--rs-surface-3);
  border: 1px solid var(--rs-border);
  border-radius: var(--rs-r-sm);
}
.analisis-kode .ak-advanced-toggle {
  display: flex; align-items: center; gap: 10px; width: 100%; min-height: 44px;
  padding: 10px 14px; text-align: left;
  background: transparent; border: 0; cursor: pointer;
}
.analisis-kode .ak-advanced-title { font-size: 13px; font-weight: 600; color: var(--rs-text); flex-shrink: 0; }
.analisis-kode .ak-advanced-value {
  flex: 1; min-width: 0; overflow: hidden; text-overflow: ellipsis; white-space: nowrap;
  font-size: 12px; color: var(--rs-text-3);
}
.analisis-kode .ak-advanced-body {
  display: flex; flex-direction: column; gap: 16px;
  padding: 14px; border-top: 1px solid var(--rs-border);
}

/* Ringkasan */
.analisis-kode .ak-rows { display: flex; flex-direction: column; margin: 0; }
.analisis-kode .ak-row {
  display: flex; align-items: center; justify-content: space-between; gap: 12px;
  padding: 10px 0; border-bottom: 1px solid var(--rs-border-subtle);
}
.analisis-kode .ak-row:first-child { padding-top: 0; }
.analisis-kode .ak-row dt { font-size: 12px; color: var(--rs-text-3); flex-shrink: 0; }
.analisis-kode .ak-row dd { margin: 0; min-width: 0; font-size: 13px; font-weight: 500; color: var(--rs-text); text-align: right; }
.analisis-kode .ak-ready {
  display: flex; align-items: flex-start; gap: 8px;
  padding: 10px 12px;
  color: var(--rs-text-3);
  background: var(--rs-surface-3);
  border: 1px solid var(--rs-border);
  border-radius: var(--rs-r-sm);
}
.analisis-kode .ak-ready p { margin: 0; flex: 1; font-size: 12px; line-height: 1.5; }
.analisis-kode .ak-ready.is-ready {
  color: var(--rs-success);
  background: var(--rs-success-bg);
  border-color: var(--rs-success-border);
}

/* Aksi utama */
.analisis-kode .ak-action { display: flex; flex-direction: column; gap: 8px; }
.analisis-kode .ak-submit { width: 100%; height: 48px; justify-content: center; font-size: 14px; font-weight: 600; }
.analisis-kode .ak-action-note { margin: 0; text-align: center; font-size: 11px; line-height: 1.5; color: var(--rs-text-4); }
@media (max-width: 1023.98px) {
  .analisis-kode .ak-action {
    position: sticky;
    bottom: 0;
    z-index: 20;
    margin-inline: calc(-1 * clamp(14px, 2vw, 28px));
    padding: 12px clamp(14px, 2vw, 28px) calc(12px + env(safe-area-inset-bottom));
    background: var(--rs-surface-1);
    border-top: 1px solid var(--rs-border);
  }
}
@media (max-width: 767.98px) {
  .analisis-kode {
    padding: 14px;
    border-radius: var(--rs-r-md);
  }
  .analisis-kode .ak-action {
    bottom: calc(56px + env(safe-area-inset-bottom, 0px));
    margin-inline: -14px;
    padding: 10px 14px;
  }
}
@media (max-height: 500px) and (max-width: 1279px) {
  .analisis-kode .ak-action {
    bottom: 0;
  }
}

/* Panduan */
.analisis-kode .ak-guide-list { display: grid; grid-template-columns: minmax(0, 1fr); gap: 14px 24px; margin: 0; padding: 0; list-style: none; }
@container (min-width: 640px) { .analisis-kode .ak-guide-list { grid-template-columns: repeat(3, minmax(0, 1fr)); } }
.analisis-kode .ak-guide-list li { display: flex; align-items: flex-start; gap: 12px; }
.analisis-kode .ak-guide-icon {
  display: inline-flex; align-items: center; justify-content: center; flex-shrink: 0;
  width: 30px; height: 30px; color: var(--rs-text-2);
  background: var(--rs-surface-3); border: 1px solid var(--rs-border); border-radius: var(--rs-r-sm);
}
.analisis-kode .ak-guide-list h3 { margin: 0 0 2px; font-size: 13px; font-weight: 600; color: var(--rs-text); }
.analisis-kode .ak-guide-list p { margin: 0; font-size: 12px; line-height: 1.5; color: var(--rs-text-3); }

/* Layar sentuh: target ≥ 44px */
@media (pointer: coarse) {
  .analisis-kode .ak-lang span { min-height: 44px; }
  .analisis-kode .ak-btn-sm { min-height: 44px; padding: 0 14px; }
  .analisis-kode .ak-icon-btn { width: 44px; height: 44px; }
}

/* Ponsel: input minimal 16px agar tidak zoom otomatis */
@media (max-width: 767.98px) {
  .analisis-kode .ak-textarea { font-size: 16px; }
  .analisis-kode .ak-gutter { font-size: 13px; }
  .analisis-kode .ak-editor-body { height: clamp(280px, 46dvh, 420px); }
}
@media (max-height: 500px) and (orientation: landscape) {
  .analisis-kode .ak-editor-body { height: 60dvh; }
}
</style>

<script>
function kodeForm(config) {
    const BAHASA_LABEL = { php: 'PHP', javascript: 'JavaScript', python: 'Python', java: 'Java', go: 'Go', ruby: 'Ruby' };
    const EXT_MAP = { php: 'php', js: 'javascript', mjs: 'javascript', cjs: 'javascript', ts: 'javascript', py: 'python', java: 'java', go: 'go', rb: 'ruby' };
    const MAX_BYTES = 1024 * 1024;

    return {
        kode: config.initialCode || '',
        bahasa: config.initialBahasa || 'php',
        modeAi: config.initialModeAi || 'dengan_ai',
        modeRag: config.initialModeRag || 'dengan_rag',
        selectedModel: config.initialModel || '',
        selectedModelName: 'Model default',

        fileName: '',
        fileError: '',
        dragging: false,
        submitting: false,
        advanced: false,

        aiStatus: 'checking',
        aiMessage: 'Memeriksa koneksi AI…',
        aiProvider: '',
        aiModel: '',
        availableModels: [],
        comboOpen: false,
        modelQuery: '',
        activeIndex: 0,

        get lineCount() { return this.kode.length ? this.kode.split('\n').length : 1; },
        get charCount() { return this.kode.length.toLocaleString('id-ID'); },
        get validCode() { return this.kode.trim().length >= 10; },
        get canSubmit() { return this.validCode && !this.submitting; },
        get bahasaLabel() { return BAHASA_LABEL[this.bahasa] || this.bahasa; },
        get gutterText() {
            const n = this.lineCount;
            let out = '1';
            for (let i = 2; i <= n; i++) out += '\n' + i;
            return out;
        },
        get filteredModels() {
            const q = this.modelQuery.trim().toLowerCase();
            if (!q) return this.availableModels;
            return this.availableModels.filter(m =>
                (m.name && m.name.toLowerCase().includes(q)) ||
                (m.provider && m.provider.toLowerCase().includes(q)) ||
                (m.id && m.id.toLowerCase().includes(q))
            );
        },

        init() {
            this.checkAiHealth();
            this.$watch('kode', () => this.$nextTick(() => this.syncScroll()));
        },

        syncScroll() {
            if (this.$refs.gutter && this.$refs.editor) {
                this.$refs.gutter.scrollTop = this.$refs.editor.scrollTop;
            }
        },

        clearCode() {
            this.kode = '';
            this.fileName = '';
            this.fileError = '';
            if (this.$refs.file) this.$refs.file.value = '';
            this.$nextTick(() => this.$refs.editor && this.$refs.editor.focus());
        },

        onPick(e) {
            const file = e.target.files && e.target.files[0];
            if (file) this.loadFile(file);
        },

        onDrop(e) {
            this.dragging = false;
            const file = e.dataTransfer && e.dataTransfer.files && e.dataTransfer.files[0];
            if (file) this.loadFile(file);
        },

        loadFile(file) {
            this.fileError = '';
            const ext = (file.name.split('.').pop() || '').toLowerCase();
            if (file.size > MAX_BYTES) {
                this.fileError = 'File terlalu besar — maksimal 1 MB.';
                return;
            }
            if (!EXT_MAP[ext] && ext !== 'txt') {
                this.fileError = 'Format file tidak didukung. Gunakan .php, .js, .ts, .py, .java, .go, .rb, atau .txt.';
                return;
            }
            const reader = new FileReader();
            reader.onload = () => {
                this.kode = String(reader.result || '');
                this.fileName = file.name;
                if (EXT_MAP[ext]) this.bahasa = EXT_MAP[ext];
                this.$nextTick(() => this.syncScroll());
            };
            reader.onerror = () => { this.fileError = 'File tidak dapat dibaca. Coba lagi.'; };
            reader.readAsText(file);
        },

        onSubmit(e) {
            if (this.modeAi === 'dengan_ai' && window.rsRequireAiConfig && !window.rsRequireAiConfig('Analisis Kode berbasis AI')) {
                e.preventDefault();
                return;
            }
            if (!this.canSubmit) {
                e.preventDefault();
                return;
            }
            this.submitting = true;
        },

        selectedModelLabel() {
            const found = this.availableModels.find(m => m.id === this.selectedModel);
            if (found) return found.name + ' (' + found.provider + ')';
            return this.selectedModel || 'Pilih model AI';
        },

        toggleCombo() {
            this.comboOpen = !this.comboOpen;
            if (this.comboOpen) {
                this.modelQuery = '';
                const idx = this.filteredModels.findIndex(m => m.id === this.selectedModel);
                this.activeIndex = idx >= 0 ? idx : 0;
                this.$nextTick(() => {
                    if (this.$refs.modelSearch && window.innerWidth >= 768) this.$refs.modelSearch.focus();
                });
            }
        },
        openAndMove(step) {
            if (!this.comboOpen) this.toggleCombo(); else this.moveActive(step);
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
            this.$nextTick(() => this.$refs.modelTrigger && this.$refs.modelTrigger.focus());
        },

        updateModelName() {
            if (!this.selectedModel) {
                this.selectedModelName = this.aiModel || (this.aiStatus === 'unconfigured' ? 'Belum diatur' : 'Model AI pribadi');
                return;
            }
            const found = this.availableModels.find(m => m.id === this.selectedModel);
            this.selectedModelName = found ? found.name : this.selectedModel;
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
                if (!this.selectedModel && d.model) this.selectedModel = d.model;
                this.updateModelName();
                if (d.status !== 'available' && d.status !== 'unconfigured') this.modeAi = 'tanpa_ai';
            } catch (e) {
                this.aiStatus = 'error';
                this.aiMessage = 'Gagal memeriksa koneksi AI.';
            }
        }
    }
}
</script>
@endsection
