@extends('layouts.app')

@section('title', 'Tambah Monitor Aktif — RedSim')
@section('header', 'Tambah Monitor Aktif')
@section('subheader', 'Pantau keutuhan halaman penting situs Anda secara berkala')
@section('page_feature', 'monitoring')

@section('content')
@php
    $activeMonitorsCount = \App\Models\WebsiteMonitor::where('user_id', Auth::id())->count();
    $maxMonitors         = (int) ((new \ReflectionClass(\App\Http\Controllers\WebsiteMonitorController::class))->getConstant('MAX_MONITORS') ?: 2);
    $initialUrls         = array_values(array_filter((array) old('monitored_urls', [])));
    $intervals           = [
        15   => '15 menit',
        30   => '30 menit',
        60   => '1 jam · Disarankan',
        360  => '6 jam',
        720  => '12 jam',
        1440 => '24 jam',
    ];
    $thresholds          = [
        5  => ['title' => 'Tinggi · 5%',          'desc' => 'Perubahan kecil pada teks atau struktur langsung memicu alert.'],
        10 => ['title' => 'Normal · 10% (Disarankan)', 'desc' => 'Seimbang untuk mayoritas situs profil, portal layanan, dan aplikasi web.'],
        25 => ['title' => 'Rendah · 25%',         'desc' => 'Hanya memberi peringatan saat terjadi perubahan konten cukup besar.'],
        50 => ['title' => 'Sangat rendah · 50%',  'desc' => 'Hanya memberi peringatan saat separuh isi halaman berubah drastis.'],
    ];
@endphp

@include('components.rs-shell-styles')

<div class="fs-root mon-create"
     x-data="monitorCreateForm({
         initialUrl: @js(old('target_url', session('verified_url', ''))),
         initialNama: @js(old('nama', '')),
         initialAutoDiscover: {{ old('auto_discover_pages', '1') ? 'true' : 'false' }},
         initialSelectedUrls: @js($initialUrls),
         initialInterval: {{ (int) old('interval_menit', 60) }},
         initialThreshold: {{ (int) old('threshold_pct', 10) }},
         initialDynamic: {{ old('is_dynamic_content') ? 'true' : 'false' }},
         initialWa: {{ old('alert_wa', '1') ? 'true' : 'false' }},
         initialConsent: {{ old('disclaimer_check') ? 'true' : 'false' }},
         cooldown: {{ (int) ($cooldownRemaining ?? 0) }}
     })"
     x-init="init()">

    {{-- ═════════ KEPALA HALAMAN ═════════ --}}
    <div class="fs-head">
        <div class="fs-head-text">
            <h1 class="fs-title">Tambah Monitor Aktif</h1>
            <p class="fs-subtitle">Daftarkan domain yang ingin dipantau secara berkala terhadap perubahan tak sah atau defacement.</p>
        </div>

        <div class="fs-head-meta">
            <div class="fs-pill" :class="cooldownLeft > 0 ? 'is-warning' : 'is-success'">
                <span class="rs-status-dot"
                      :style="cooldownLeft > 0 ? 'background:var(--rs-warning);' : 'background:var(--rs-success);'"></span>
                <span x-text="cooldownLeft > 0 ? ('Jeda ' + cooldownLabel) : 'Siap menambahkan'">Siap menambahkan</span>
            </div>

            <div class="fs-pill is-neutral" title="Jumlah monitor aktif pada akun Anda">
                <span>Slot monitor: <strong style="color:var(--rs-text)" class="rs-mono">{{ $activeMonitorsCount }}/{{ $maxMonitors }}</strong></span>
            </div>
        </div>
    </div>

    {{-- Flash sukses dari alur verifikasi domain --}}
    @if(session('success'))
    <div class="fs-alert is-success" role="status">
        <svg class="w-5 h-5 shrink-0" style="color:var(--rs-success)" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true">
            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 12l2 2 4-4m6 2a9 9 0 11-18 0 9 9 0 0118 0z"/>
        </svg>
        <div class="min-w-0">
            <p class="fs-alert-title">Verifikasi berhasil</p>
            <p>{{ session('success') }}</p>
        </div>
    </div>
    @endif

    {{-- Banner error validasi --}}
    @if($errors->any())
    <div class="fs-alert is-danger" role="alert">
        <svg class="w-5 h-5 shrink-0" style="color:var(--rs-danger)" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true">
            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 9v2m0 4h.01m-6.938 4h13.856c1.54 0 2.502-1.667 1.732-3L13.732 4c-.77-1.333-2.694-1.333-3.464 0L3.34 16c-.77 1.333.192 3 1.732 3z"/>
        </svg>
        <div class="min-w-0">
            <p class="fs-alert-title">Periksa kembali konfigurasi monitor</p>
            <ul class="fs-alert-list">
                @foreach($errors->all() as $err)
                    <li>{{ $err }}</li>
                @endforeach
            </ul>
        </div>
    </div>
    @endif

    {{-- Banner jeda / cooldown --}}
    <div class="fs-alert is-warning" x-show="cooldownLeft > 0" x-cloak role="status">
        <svg class="w-5 h-5 shrink-0" style="color:var(--rs-warning)" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true">
            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 8v4l3 3m6-3a9 9 0 11-18 0 9 9 0 0118 0z"/>
        </svg>
        <div class="min-w-0">
            <p class="fs-alert-title">Jeda pembuatan monitor sedang aktif</p>
            <p>Anda dapat mengisi konfigurasi sekarang; tombol aktif otomatis dalam <strong style="color:var(--rs-text)" x-text="cooldownLabel"></strong>.</p>
        </div>
    </div>

    <form action="{{ route('monitoring.store') }}" method="POST" class="fs-grid" @submit="onSubmit($event)">
        @csrf

        {{-- ═════════ KOLOM KIRI: TARGET + JADWAL & NOTIFIKASI ═════════ --}}
        <div class="fs-main">

            {{-- Kartu 1: Target & Cakupan Halaman --}}
            <section class="fs-card" aria-labelledby="mc-h-target">
                <div class="fs-card-head">
                    <div>
                        <h2 id="mc-h-target" class="fs-card-title">Target &amp; cakupan halaman</h2>
                        <p class="fs-card-hint">Tentukan URL utama situs dan hingga 4 sub-halaman penting dalam domain yang sama.</p>
                    </div>
                    <button type="button"
                            @click="$dispatch('open-help', { feature: 'monitoring' })"
                            class="mc-help-btn"
                            title="Panduan Monitor Aktif"
                            aria-label="Panduan Monitor Aktif">
                        <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M8.228 9c.549-1.165 2.03-2 3.772-2 2.21 0 4 1.343 4 3 0 1.4-1.278 2.575-3.006 2.907-.542.104-.994.54-.994 1.093m0 3h.01M21 12a9 9 0 11-18 0 9 9 0 0118 0z"/>
                        </svg>
                    </button>
                </div>

                {{-- URL Target Utama --}}
                <div class="fs-field">
                    <label for="mc-target-url" class="fs-label">URL target utama <span class="fs-req">*</span></label>
                    <div class="fs-row-inline">
                        <input id="mc-target-url" type="url" name="target_url" x-model="targetUrl"
                               placeholder="https://contoh.id"
                               autocomplete="url"
                               class="rs-input rs-mono w-full"
                               required>
                        <button type="button" class="fs-btn" @click="scanPages()" :disabled="discovering || !isValidUrl">
                            <svg x-show="!discovering" class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M21 21l-6-6m2-5a7 7 0 11-14 0 7 7 0 0114 0z"/>
                            </svg>
                            <span x-show="discovering" x-cloak class="w-4 h-4 rounded-full border-2 border-t-transparent animate-spin" style="border-color:currentColor;border-top-color:transparent;"></span>
                            <span x-text="discovering ? 'Memindai…' : 'Deteksi Sub-Halaman'">Deteksi Sub-Halaman</span>
                        </button>
                    </div>
                    <p class="fs-hint" x-show="!targetUrl.length || isValidUrl">Gunakan URL lengkap termasuk <code class="rs-mono">https://</code>. Domain yang belum terverifikasi akan diarahkan ke proses verifikasi kepemilikan.</p>
                    <p class="fs-warn" x-show="targetUrl.length > 0 && !isValidUrl" x-cloak>Masukkan URL lengkap yang diawali <code class="rs-mono">https://</code> atau <code class="rs-mono">http://</code>.</p>
                    @error('target_url')
                        <p class="fs-error">{{ $message }}</p>
                    @enderror
                </div>

                {{-- Nama Monitor --}}
                <div class="fs-field">
                    <label for="mc-nama" class="fs-label">Nama monitor <small>(opsional)</small></label>
                    <input id="mc-nama" type="text" name="nama" x-model="nama"
                           placeholder="Misal: Portal Utama Kampus, Website Instansi"
                           maxlength="100"
                           class="rs-input w-full">
                </div>

                {{-- Panel Cakupan Multi-Halaman (Maks 5 Halaman) --}}
                <div class="mc-scope">
                    <div class="mc-scope-head">
                        <div>
                            <h3 class="mc-scope-title">Daftar halaman yang dipantau</h3>
                            <p class="mc-scope-desc">Maksimal 5 halaman per monitor (1 halaman utama + hingga 4 sub-halaman seperti <code class="rs-mono">/login</code>, <code class="rs-mono">/tentang</code>, <code class="rs-mono">/kontak</code>).</p>
                        </div>
                        <span class="fs-badge" x-text="(1 + selectedUrls.length) + ' / 5 halaman'">1 / 5 halaman</span>
                    </div>

                    {{-- Chip Halaman Aktif --}}
                    <div class="mc-active-pages" aria-label="Halaman yang dipilih">
                        <span class="mc-page-chip is-primary">
                            <svg class="w-3.5 h-3.5 shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M5 13l4 4L19 7"/></svg>
                            <span>/ (Halaman utama · wajib)</span>
                        </span>
                        <template x-for="(u, idx) in selectedUrls" :key="u + '-' + idx">
                            <span class="mc-page-chip">
                                <input type="hidden" name="monitored_urls[]" :value="u">
                                <span class="truncate" x-text="u"></span>
                                <button type="button" @click="removePage(idx)" class="mc-chip-remove" :aria-label="'Hapus ' + u" title="Hapus halaman">
                                    <svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12"/></svg>
                                </button>
                            </span>
                        </template>
                    </div>

                    {{-- Tambah Path Manual --}}
                    <div class="fs-row-inline">
                        <input type="text" x-model="manualPath"
                               @keydown.enter.prevent="addManualPage()"
                               :disabled="selectedUrls.length >= 4"
                               placeholder="Tambah path penting manual, misal: /login atau /tentang"
                               aria-label="Tambah path sub-halaman manual"
                               class="rs-input rs-mono w-full">
                        <button type="button" class="fs-btn" @click="addManualPage()" :disabled="!manualPath.trim() || selectedUrls.length >= 4">
                            <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 4v16m8-8H4"/></svg>
                            <span>Tambah</span>
                        </button>
                    </div>

                    <p x-show="discoverError" x-cloak x-text="discoverError" class="fs-warn"></p>

                    {{-- Hasil Deteksi Sub-Halaman Otomatis --}}
                    <div x-show="discoveredPages.length > 0" x-cloak class="mc-discovered">
                        <p class="mc-discovered-label">Sub-halaman terdeteksi dari situs (klik untuk memilih / membatalkan):</p>
                        <div class="mc-discovered-list">
                            <template x-for="page in discoveredPages" :key="page.url">
                                <button type="button"
                                        @click="toggleDiscovered(page.url)"
                                        class="mc-disc-btn"
                                        :class="selectedUrls.includes(page.url) ? 'is-selected' : ''">
                                    <svg x-show="selectedUrls.includes(page.url)" class="w-3.5 h-3.5 shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2.2" d="M5 13l4 4L19 7"/></svg>
                                    <span class="rs-mono" x-text="page.path"></span>
                                    <span class="mc-disc-src" x-text="page.source"></span>
                                </button>
                            </template>
                        </div>
                    </div>

                    {{-- Toggle Auto-Discover --}}
                    <label class="fs-toggle">
                        <span class="fs-toggle-text">
                            <strong>Lengkapi sub-halaman otomatis</strong>
                            <small>Sertakan halaman dari <code class="rs-mono">sitemap.xml</code> atau tautan internal bila slot di bawah 5 halaman.</small>
                        </span>
                        <input type="hidden" name="auto_discover_pages" value="0">
                        <input type="checkbox" name="auto_discover_pages" value="1" class="sr-only" x-model="autoDiscover">
                        <span class="fs-switch" aria-hidden="true"></span>
                    </label>
                </div>
            </section>

            {{-- Kartu 2: Jadwal, Sensitivitas & Notifikasi --}}
            <section class="fs-card" aria-labelledby="mc-h-config">
                <div class="fs-card-head">
                    <div>
                        <h2 id="mc-h-config" class="fs-card-title">Jadwal, sensitivitas &amp; notifikasi</h2>
                        <p class="fs-card-hint">Atur seberapa sering halaman diperiksa dan kapan peringatan dikirimkan.</p>
                    </div>
                </div>

                {{-- Interval Pemeriksaan --}}
                <div class="fs-field">
                    <span id="mc-lbl-interval" class="fs-label">Interval pemeriksaan <span class="fs-req">*</span> <small>(minimum 15 menit)</small></span>
                    <div class="fs-chips" role="radiogroup" aria-labelledby="mc-lbl-interval">
                        @foreach($intervals as $mins => $lbl)
                        <label class="fs-chip">
                            <input type="radio" name="interval_menit" value="{{ $mins }}" class="sr-only" x-model.number="intervalMenit">
                            <span>{{ $lbl }}</span>
                        </label>
                        @endforeach
                    </div>
                </div>

                {{-- Sensitivitas Alert --}}
                <div class="fs-field">
                    <span id="mc-lbl-threshold" class="fs-label">Sensitivitas perubahan <small>(ambang perubahan minimum pemicu alert)</small></span>
                    <div class="fs-choices" role="radiogroup" aria-labelledby="mc-lbl-threshold">
                        @foreach($thresholds as $pct => $meta)
                        <label class="fs-choice">
                            <input type="radio" name="threshold_pct" value="{{ $pct }}" class="peer sr-only" x-model.number="thresholdPct">
                            <div class="rs-choice-card" :class="Number(thresholdPct) === {{ $pct }} ? 'selected' : ''">
                                <h3>{{ $meta['title'] }}</h3>
                                <p>{{ $meta['desc'] }}</p>
                            </div>
                        </label>
                        @endforeach
                    </div>
                </div>

                {{-- Toggle Mode Konten Dinamis & WhatsApp --}}
                <div class="mc-toggles">
                    <label class="fs-toggle">
                        <span class="fs-toggle-text">
                            <strong>Mode konten dinamis</strong>
                            <small>Cocok untuk portal berita, blog, atau e-commerce agar perubahan artikel harian tidak memicu peringatan palsu.</small>
                        </span>
                        <input type="hidden" name="is_dynamic_content" value="0">
                        <input type="checkbox" name="is_dynamic_content" value="1" class="sr-only" x-model="isDynamic">
                        <span class="fs-switch" aria-hidden="true"></span>
                    </label>

                    <label class="fs-toggle">
                        <span class="fs-toggle-text">
                            <strong>Notifikasi WhatsApp</strong>
                            <small>Kirim peringatan ke nomor WhatsApp akun Anda saat terdeteksi anomali atau perubahan status integritas baru.</small>
                        </span>
                        <input type="hidden" name="alert_wa" value="0">
                        <input type="checkbox" name="alert_wa" value="1" class="sr-only" x-model="alertWa">
                        <span class="fs-switch" aria-hidden="true"></span>
                    </label>
                </div>
            </section>
        </div>

        {{-- ═════════ KOLOM KANAN: RINGKASAN + OTORISASI + AKSI ═════════ --}}
        <aside class="fs-rail" aria-label="Ringkasan konfigurasi monitor">

            <section class="fs-card fs-summary">
                <h2 class="fs-card-title">Ringkasan konfigurasi</h2>
                <dl class="fs-rows">
                    <div class="fs-row">
                        <dt>Target utama</dt>
                        <dd class="is-mono"
                            :style="targetUrl.trim() ? '' : 'color:var(--rs-text-4);font-family:var(--rs-font-sans);'"
                            x-text="targetUrl.trim() || 'Belum diisi'">Belum diisi</dd>
                    </div>
                    <div class="fs-row" x-show="nama.trim()" x-cloak>
                        <dt>Nama monitor</dt>
                        <dd x-text="nama.trim()"></dd>
                    </div>
                    <div class="fs-row">
                        <dt>Cakupan</dt>
                        <dd x-text="(1 + selectedUrls.length) + ' halaman' + (autoDiscover && selectedUrls.length < 4 ? ' (+ auto)' : '')">1 halaman</dd>
                    </div>
                    <div class="fs-row">
                        <dt>Interval cek</dt>
                        <dd x-text="intervalLabel"></dd>
                    </div>
                    <div class="fs-row">
                        <dt>Sensitivitas</dt>
                        <dd x-text="thresholdLabel"></dd>
                    </div>
                    <div class="fs-row">
                        <dt>Mode konten</dt>
                        <dd x-text="isDynamic ? 'Dinamis' : 'Statis standar'"></dd>
                    </div>
                    <div class="fs-row">
                        <dt>Alert WhatsApp</dt>
                        <dd :style="alertWa ? 'color:var(--rs-success)' : 'color:var(--rs-text-3)'"
                            x-text="alertWa ? '✓ Aktif' : 'Nonaktif'"></dd>
                    </div>
                    <div class="fs-row" style="border-bottom:0;padding-bottom:0;">
                        <dt>Otorisasi</dt>
                        <dd :style="consent ? 'color:var(--rs-success)' : 'color:var(--rs-text-3)'"
                            x-text="consent ? '✓ Disetujui' : 'Belum disetujui'">Belum disetujui</dd>
                    </div>
                </dl>

                <div class="fs-ready" :class="canSubmit ? 'is-ready' : (cooldownLeft > 0 ? 'is-warning' : '')">
                    <svg class="w-4 h-4 shrink-0 mt-0.5" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true">
                        <path x-show="canSubmit" stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M5 13l4 4L19 7"/>
                        <path x-show="!canSubmit" stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M13 16h-1v-4h-1m1-4h.01M21 12a9 9 0 11-18 0 9 9 0 0118 0z"/>
                    </svg>
                    <p x-text="readyMessage"></p>
                </div>
            </section>

            {{-- Kartu Otorisasi --}}
            <section class="fs-card fs-consent" aria-labelledby="mc-h-consent">
                <h2 id="mc-h-consent" class="fs-card-title">Pernyataan otorisasi</h2>
                <label class="fs-consent-box" for="disclaimer_check">
                    <input type="checkbox" name="disclaimer_check" id="disclaimer_check" value="1" x-model="consent" required>
                    <span>
                        Saya menyatakan memiliki <strong>izin sah</strong> untuk memantau domain di atas secara berkala sesuai
                        <a href="{{ route('ketentuan-layanan') }}" target="_blank" style="color:var(--rs-text);text-decoration:underline;font-weight:500;">Ketentuan Layanan</a> RedSim.
                    </span>
                </label>
                @error('disclaimer_check')
                    <p class="fs-error">{{ $message }}</p>
                @enderror
            </section>

            {{-- Aksi Utama --}}
            <div class="fs-action">
                <button type="submit" class="btn-primary fs-submit" :disabled="!canSubmit">
                    <svg x-show="!submitting" class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 12l2 2 4-4m5.618-4.016A11.955 11.955 0 0112 2.944a11.955 11.955 0 01-8.618 3.04A12.02 12.02 0 003 9c0 5.591 3.824 10.29 9 11.622 5.176-1.332 9-6.03 9-11.622 0-1.042-.133-2.052-.382-3.016z"/>
                    </svg>
                    <span x-show="submitting" x-cloak class="w-4 h-4 rounded-full border-2 border-t-transparent animate-spin" style="border-color:currentColor;border-top-color:transparent;"></span>
                    <span x-text="submitting ? 'Mengaktifkan monitor…' : 'Aktifkan Monitor'">Aktifkan Monitor</span>
                </button>
                <a href="{{ route('monitoring.index') }}" class="fs-btn fs-secondary">Kembali ke Monitor Aktif</a>
            </div>
        </aside>

        {{-- ═════════ PANDUAN BAWAH 3 KOLOM ═════════ --}}
        <section class="fs-card fs-guide" aria-labelledby="mc-h-guide">
            <h2 id="mc-h-guide" class="fs-card-title">Sebelum Anda mulai</h2>
            <ul class="fs-guide-list">
                <li>
                    <span class="fs-guide-icon">
                        <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 12l2 2 4-4m5.618-4.016A11.955 11.955 0 0112 2.944a11.955 11.955 0 01-8.618 3.04A12.02 12.02 0 003 9c0 5.591 3.824 10.29 9 11.622 5.176-1.332 9-6.03 9-11.622 0-1.042-.133-2.052-.382-3.016z"/></svg>
                    </span>
                    <div>
                        <h3>Wajib verifikasi domain</h3>
                        <p>Jika domain belum diverifikasi di akun Anda, sistem otomatis mengarahkan ke verifikasi DNS TXT, meta-tag, atau file HTML.</p>
                    </div>
                </li>
                <li>
                    <span class="fs-guide-icon">
                        <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4 6h16M4 12h16M4 18h10"/></svg>
                    </span>
                    <div>
                        <h3>Hingga 5 halaman penting</h3>
                        <p>Pantau halaman utama bersama halaman bernilai tinggi seperti halaman masuk, profil organisasi, atau pengumuman resmi.</p>
                    </div>
                </li>
                <li>
                    <span class="fs-guide-icon">
                        <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 17h5l-1.405-1.405A2.032 2.032 0 0118 14.158V11a6.002 6.002 0 00-4-5.659V5a2 2 0 10-4 0v.341C7.67 6.165 6 8.388 6 11v3.159c0 .538-.214 1.055-.595 1.436L4 17h5m6 0v1a3 3 0 11-6 0v-1m6 0H9"/></svg>
                    </span>
                    <div>
                        <h3>Peringatan bebas spam</h3>
                        <p>Pemeriksaan tetap berjalan rutin sesuai interval, sementara pesan WhatsApp hanya dikirim saat status integritas berubah.</p>
                    </div>
                </li>
            </ul>
        </section>
    </form>
</div>

<style>
.mon-create .mc-help-btn {
  display: inline-flex; align-items: center; justify-content: center;
  width: 32px; height: 32px; flex-shrink: 0; color: var(--rs-text-3);
  background: transparent; border: 1px solid transparent; border-radius: var(--rs-r-sm);
  cursor: pointer; transition: background .15s, color .15s;
}
.mon-create .mc-help-btn:hover { background: var(--rs-surface-3); color: var(--rs-text); }

.mon-create .mc-scope {
  display: flex; flex-direction: column; gap: 12px;
  padding: 14px; background: var(--rs-surface-1);
  border: 1px solid var(--rs-border); border-radius: var(--rs-r-md);
}
.mon-create .mc-scope-head { display: flex; flex-wrap: wrap; align-items: flex-start; justify-content: space-between; gap: 10px; }
.mon-create .mc-scope-head > div { flex: 1 1 240px; min-width: 0; }
.mon-create .mc-scope-title { margin: 0; font-size: 13px; font-weight: 600; color: var(--rs-text); }
.mon-create .mc-scope-desc { margin: 2px 0 0; font-size: 12px; line-height: 1.5; color: var(--rs-text-3); }

.mon-create .mc-active-pages { display: flex; flex-wrap: wrap; gap: 6px; }
.mon-create .mc-page-chip {
  display: inline-flex; align-items: center; gap: 6px; max-width: 100%;
  min-height: 30px; padding: 3px 10px;
  font-family: var(--rs-font-mono); font-size: 12px; color: var(--rs-text);
  background: var(--rs-surface-2); border: 1px solid var(--rs-border-strong); border-radius: var(--rs-r-sm);
}
.mon-create .mc-page-chip.is-primary {
  color: var(--rs-success); background: var(--rs-success-bg); border-color: var(--rs-success-border);
}
.mon-create .mc-chip-remove {
  display: inline-flex; align-items: center; justify-content: center;
  width: 20px; height: 20px; padding: 0; color: var(--rs-text-3);
  background: transparent; border: 0; border-radius: var(--rs-r-xs); cursor: pointer;
}
.mon-create .mc-chip-remove:hover { color: var(--rs-danger); background: var(--rs-surface-3); }

.mon-create .mc-discovered { display: flex; flex-direction: column; gap: 8px; padding-top: 4px; border-top: 1px solid var(--rs-border-subtle); }
.mon-create .mc-discovered-label { margin: 0; font-size: 12px; font-weight: 500; color: var(--rs-text-2); }
.mon-create .mc-discovered-list { display: flex; flex-wrap: wrap; gap: 6px; }
.mon-create .mc-disc-btn {
  display: inline-flex; align-items: center; gap: 6px; min-height: 32px; padding: 4px 10px;
  font-size: 12px; color: var(--rs-text-2);
  background: var(--rs-surface-2); border: 1px solid var(--rs-border); border-radius: var(--rs-r-sm);
  cursor: pointer; transition: border-color .15s, color .15s, background .15s;
}
.mon-create .mc-disc-btn:hover { border-color: var(--rs-border-strong); color: var(--rs-text); }
.mon-create .mc-disc-btn.is-selected {
  color: var(--rs-text); background: var(--rs-surface-3);
  border-color: var(--rs-text); box-shadow: 0 0 0 1px var(--rs-text); font-weight: 600;
}
.mon-create .mc-disc-src { font-size: 10px; color: var(--rs-text-4); }

.mon-create .mc-toggles { display: flex; flex-direction: column; gap: 10px; }

@media (pointer: coarse) {
  .mon-create .mc-help-btn { width: 44px; height: 44px; }
  .mon-create .mc-disc-btn { min-height: 44px; }
}
</style>

<script>
function monitorCreateForm(cfg) {
    const INTERVAL_MAP = { 15: 'Setiap 15 menit', 30: 'Setiap 30 menit', 60: 'Setiap 1 jam', 360: 'Setiap 6 jam', 720: 'Setiap 12 jam', 1440: 'Setiap 24 jam' };
    const THRESHOLD_MAP = { 5: 'Tinggi (5%)', 10: 'Normal (10%)', 25: 'Rendah (25%)', 50: 'Sangat rendah (50%)' };

    return {
        targetUrl: cfg.initialUrl || '',
        nama: cfg.initialNama || '',
        autoDiscover: Boolean(cfg.initialAutoDiscover),
        selectedUrls: Array.isArray(cfg.initialSelectedUrls) ? cfg.initialSelectedUrls : [],
        manualPath: '',
        discovering: false,
        discoverError: '',
        discoveredPages: [],

        intervalMenit: Number(cfg.initialInterval) || 60,
        thresholdPct: Number(cfg.initialThreshold) || 10,
        isDynamic: Boolean(cfg.initialDynamic),
        alertWa: Boolean(cfg.initialWa),
        consent: Boolean(cfg.initialConsent),

        cooldownLeft: Number(cfg.cooldown) || 0,
        cooldownTimer: null,
        submitting: false,

        get isValidUrl() {
            const v = this.targetUrl.trim();
            if (!/^https?:\/\/[^/\s]+\.[^/\s]+/i.test(v)) return false;
            try { new URL(v); return true; } catch (_) { return false; }
        },
        get intervalLabel() { return INTERVAL_MAP[this.intervalMenit] || (this.intervalMenit + ' menit'); },
        get thresholdLabel() { return THRESHOLD_MAP[this.thresholdPct] || (this.thresholdPct + '%'); },
        get cooldownLabel() {
            const m = Math.floor(this.cooldownLeft / 60);
            const s = this.cooldownLeft % 60;
            return m > 0 ? (m + ' menit ' + s + ' detik') : (s + ' detik');
        },
        get canSubmit() {
            return this.isValidUrl && this.consent && this.cooldownLeft <= 0 && !this.submitting;
        },
        get readyMessage() {
            if (this.cooldownLeft > 0) return 'Menunggu jeda selesai (' + this.cooldownLabel + ').';
            if (!this.targetUrl.trim()) return 'Masukkan URL target utama (diawali https://) untuk memulai.';
            if (!this.isValidUrl) return 'Format URL belum lengkap. Contoh: https://contoh.id';
            if (!this.consent) return 'Centang pernyataan otorisasi sebelum mengaktifkan monitor.';
            return 'Siap diaktifkan. Sistem akan memeriksa verifikasi domain dan mengambil baseline awal.';
        },

        init() {
            if (this.cooldownLeft > 0) {
                this.cooldownTimer = setInterval(() => {
                    if (this.cooldownLeft > 0) this.cooldownLeft--;
                    else clearInterval(this.cooldownTimer);
                }, 1000);
            }
        },

        addManualPage() {
            let val = this.manualPath.trim();
            if (!val) return;
            if (this.selectedUrls.length >= 4) {
                this.discoverError = 'Maksimal 5 halaman per monitor (1 halaman utama + 4 sub-halaman).';
                return;
            }
            if (!val.startsWith('http://') && !val.startsWith('https://') && !val.startsWith('/')) {
                val = '/' + val;
            }
            if (val === '/') {
                this.manualPath = '';
                this.discoverError = 'Halaman utama (/) sudah disertakan secara otomatis.';
                return;
            }
            if (!this.selectedUrls.includes(val)) {
                this.selectedUrls.push(val);
            }
            this.manualPath = '';
            this.discoverError = '';
        },

        removePage(idx) {
            this.selectedUrls.splice(idx, 1);
            this.discoverError = '';
        },

        toggleDiscovered(url) {
            const idx = this.selectedUrls.indexOf(url);
            if (idx !== -1) {
                this.selectedUrls.splice(idx, 1);
                this.discoverError = '';
            } else {
                if (this.selectedUrls.length >= 4) {
                    this.discoverError = 'Maksimal 5 halaman per monitor (termasuk halaman utama).';
                    return;
                }
                this.selectedUrls.push(url);
                this.discoverError = '';
            }
        },

        async scanPages() {
            if (!this.isValidUrl) {
                this.discoverError = 'Masukkan URL target utama yang valid terlebih dahulu.';
                return;
            }
            this.discovering = true;
            this.discoverError = '';
            try {
                const res = await fetch('{{ route("monitoring.discover-pages") }}', {
                    method: 'POST',
                    headers: {
                        'Content-Type': 'application/json',
                        'X-CSRF-TOKEN': document.querySelector('meta[name=csrf-token]').content,
                        'Accept': 'application/json'
                    },
                    body: JSON.stringify({ target_url: this.targetUrl.trim() })
                });
                const data = await res.json();
                if (data.status === 'success') {
                    const rootClean = this.targetUrl.trim().replace(/\/+$/, '');
                    this.discoveredPages = (data.pages || []).filter(p => (p.url || '').replace(/\/+$/, '') !== rootClean);
                    if (this.discoveredPages.length === 0) {
                        this.discoverError = 'Tidak ditemukan sub-halaman tambahan. Anda tetap dapat menambahkan path secara manual.';
                    } else if (this.selectedUrls.length === 0) {
                        this.discoveredPages.slice(0, 4).forEach(p => {
                            if (!this.selectedUrls.includes(p.url)) this.selectedUrls.push(p.url);
                        });
                    }
                } else {
                    this.discoverError = data.message || 'Gagal mendeteksi sub-halaman.';
                }
            } catch (_) {
                this.discoverError = 'Gagal menghubungi server untuk mendeteksi sub-halaman.';
            } finally {
                this.discovering = false;
            }
        },

        onSubmit(e) {
            if (!this.canSubmit) {
                e.preventDefault();
                return;
            }
            this.submitting = true;
        }
    };
}
</script>
@endsection
