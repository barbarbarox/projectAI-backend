@extends('layouts.app')
@section('title', 'Konfigurasi WhatsApp Gateway — Admin RedSim')
@section('breadcrumb', 'Admin / WhatsApp Gateway')
@section('header', 'Konfigurasi WhatsApp Gateway')
@section('subheader', 'Kelola koneksi OpenWA Gateway, tautan perangkat admin, dan uji pengiriman notifikasi')

@section('content')
<style>
.wa-page {
    font-family: var(--rs-font-sans);
    width: 100%;
    min-width: 0;
}

/* PAGE HEADING (mengikuti pola halaman Model AI) */
.wa-heading {
    margin-bottom: 22px;
    display: flex;
    align-items: flex-start;
    justify-content: space-between;
    gap: 16px;
    flex-wrap: wrap;
}
.wa-heading h1 {
    font-weight: 600;
    color: var(--rs-text);
    font-size: clamp(22px, 1.3rem + 0.6vw, 28px);
    line-height: 1.3;
    letter-spacing: -0.02em;
    margin: 0;
}
.wa-heading .subtitle {
    color: var(--rs-text-2);
    font-size: 14px;
    line-height: 20px;
    margin: 4px 0 0;
}

/* SHARED PANEL SURFACE */
.wa-card {
    position: relative;
    width: 100%;
    min-width: 0;
    background-color: var(--rs-surface-1);
    border-radius: var(--rs-r-md);
    border: 1px solid var(--rs-border-subtle);
    box-shadow: var(--rs-shadow-panel);
    padding: 20px;
}
@media (min-width: 640px) {
    .wa-card {
        padding: 24px;
    }
}

/* STATUS CARD (FULL WIDTH) */
.wa-status-card {
    overflow: hidden;
    margin-bottom: 20px;
}
.wa-status-card .card-accent {
    position: absolute;
    top: 20px;
    left: 0;
    width: 3px;
    height: 68px;
    background-color: var(--rs-border-strong);
    border-radius: 1px;
}
.wa-status-top {
    display: flex;
    align-items: center;
    justify-content: space-between;
    gap: 12px;
    flex-wrap: wrap;
    margin-bottom: 16px;
}
.wa-kicker {
    font-size: 12px;
    font-weight: 500;
    color: var(--rs-text-3);
    line-height: 16px;
}
.wa-badge {
    display: inline-flex;
    align-items: center;
    gap: 6px;
    padding: 4px 12px;
    border-radius: 999px;
    font-size: 12px;
    font-weight: 500;
    white-space: nowrap;
}
.wa-badge-dot {
    width: 6px;
    height: 6px;
    border-radius: 50%;
    flex-shrink: 0;
}
.wa-badge-success {
    background: var(--rs-success-bg);
    border: 1px solid var(--rs-success-border);
    color: var(--rs-success);
}
.wa-badge-warning {
    background: var(--rs-warning-bg);
    border: 1px solid var(--rs-warning-border);
    color: var(--rs-warning);
}
.wa-badge-danger {
    background: var(--rs-danger-bg);
    border: 1px solid var(--rs-danger-border);
    color: var(--rs-danger);
}

.wa-info-row {
    display: flex;
    align-items: center;
    justify-content: space-between;
    gap: 16px 24px;
    flex-wrap: wrap;
}
.wa-identity {
    display: flex;
    align-items: center;
    gap: 14px;
    min-width: 0;
    flex: 1 1 280px;
}
.wa-avatar-box {
    width: 44px;
    height: 44px;
    border-radius: var(--rs-r-md);
    background-color: var(--rs-surface-2);
    border: 1px solid var(--rs-border);
    display: flex;
    align-items: center;
    justify-content: center;
    flex-shrink: 0;
    color: var(--rs-text-2);
}
.wa-device-name {
    font-size: 17px;
    font-weight: 600;
    color: var(--rs-text);
    line-height: 24px;
    margin: 0;
}
.wa-device-sub {
    font-size: 13px;
    color: var(--rs-text-3);
    line-height: 19px;
    margin: 2px 0 0;
    overflow-wrap: anywhere;
}
.wa-phone-chip {
    display: inline-flex;
    align-items: center;
    padding: 2px 9px;
    border-radius: var(--rs-r-xs);
    background: var(--rs-success-bg);
    border: 1px solid var(--rs-success-border);
    color: var(--rs-success);
    font-family: var(--rs-font-mono);
    font-size: 12px;
    font-weight: 600;
}
.wa-meta-pills {
    display: flex;
    align-items: center;
    flex-wrap: wrap;
    gap: 8px 16px;
    margin-top: 16px;
    padding-top: 14px;
    border-top: 1px solid var(--rs-border-subtle);
    font-size: 12px;
    color: var(--rs-text-3);
}
.wa-meta-pair {
    display: inline-flex;
    align-items: center;
    gap: 6px;
    min-width: 0;
    max-width: 100%;
}
.wa-meta-code {
    font-family: var(--rs-font-mono);
    color: var(--rs-text-2);
    background: var(--rs-surface-2);
    border: 1px solid var(--rs-border);
    border-radius: var(--rs-r-xs);
    padding: 2px 8px;
    font-size: 11.5px;
    overflow-wrap: anywhere;
}

/* QR PANEL */
.wa-qr-box {
    display: flex;
    flex-direction: column;
    gap: 20px;
    padding: 18px;
    border-radius: var(--rs-r-md);
    background: var(--rs-surface-2);
    border: 1px solid var(--rs-warning-border);
}
@media (min-width: 640px) {
    .wa-qr-box {
        flex-direction: row;
        align-items: center;
    }
}
.wa-qr-frame {
    background: #ffffff;
    padding: 10px;
    border-radius: var(--rs-r-sm);
    border: 1px solid var(--rs-border);
    flex-shrink: 0;
    align-self: center;
}

/* TWO COLUMN ROW (7fr / 5fr seperti halaman Model AI) */
.wa-two-col {
    display: grid;
    grid-template-columns: 1fr;
    gap: 20px;
    margin-bottom: 20px;
}
@media (min-width: 1024px) {
    .wa-two-col {
        grid-template-columns: 7fr 5fr;
        align-items: start;
    }
}

.wa-card-head {
    display: flex;
    align-items: center;
    gap: 12px;
    margin-bottom: 10px;
}
.wa-icon-box {
    width: 34px;
    height: 34px;
    background-color: var(--rs-surface-2);
    border: 1px solid var(--rs-border);
    border-radius: var(--rs-r-sm);
    display: flex;
    align-items: center;
    justify-content: center;
    color: var(--rs-text-2);
    flex-shrink: 0;
}
.wa-card-title {
    font-weight: 600;
    color: var(--rs-text);
    font-size: 16px;
    line-height: 24px;
    margin: 0;
}
.wa-card-desc {
    color: var(--rs-text-2);
    font-size: 13px;
    line-height: 20px;
    margin: 0 0 18px;
}

/* FORM FIELDS */
.wa-form-grid {
    display: grid;
    grid-template-columns: 1fr;
    gap: 14px;
}
@media (min-width: 640px) {
    .wa-form-grid-2 {
        grid-template-columns: repeat(2, minmax(0, 1fr));
    }
}
.wa-field {
    min-width: 0;
}
.wa-label {
    display: block;
    font-weight: 500;
    color: var(--rs-text-2);
    font-size: 12.5px;
    line-height: 18px;
    margin-bottom: 6px;
}
.wa-input {
    width: 100%;
    min-width: 0;
    min-height: 44px;
    background-color: var(--rs-surface-3);
    border-radius: var(--rs-r-sm);
    border: 1px solid var(--rs-border);
    color: var(--rs-text);
    font-family: var(--rs-font-mono);
    font-size: 16px;
    padding: 0 12px;
    outline: none;
    transition: border-color var(--rs-dur-fast), box-shadow var(--rs-dur-fast);
}
@media (min-width: 768px) {
    .wa-input {
        min-height: 40px;
        height: 40px;
        font-size: 13px;
    }
}
.wa-input:focus {
    border-color: var(--rs-border-strong);
    box-shadow: 0 0 0 2px var(--rs-red-ring);
}
.wa-input::placeholder {
    color: var(--rs-text-disabled);
}
.wa-hint {
    margin: 5px 0 0;
    font-size: 11.5px;
    line-height: 16px;
    color: var(--rs-text-3);
}
.wa-error {
    margin: 5px 0 0;
    font-size: 12px;
    color: var(--rs-danger);
}

/* BUTTONS */
.wa-btn {
    display: inline-flex;
    align-items: center;
    justify-content: center;
    gap: 7px;
    min-height: 44px;
    padding: 0 16px;
    border-radius: var(--rs-r-sm);
    font-size: 13px;
    font-weight: 500;
    cursor: pointer;
    text-decoration: none;
    white-space: nowrap;
    transition: background var(--rs-dur-fast), border-color var(--rs-dur-fast), color var(--rs-dur-fast);
    -webkit-tap-highlight-color: transparent;
    touch-action: manipulation;
}
@media (min-width: 768px) and (pointer: fine) {
    .wa-btn {
        min-height: 38px;
        height: 38px;
    }
}
.wa-btn-primary {
    background-color: var(--rs-red-500);
    border: 1px solid var(--rs-red-500);
    color: var(--rs-on-red);
}
.wa-btn-primary:hover {
    background-color: var(--rs-red-600);
    border-color: var(--rs-red-600);
}
.wa-btn-secondary {
    background-color: var(--rs-surface-3);
    border: 1px solid var(--rs-border);
    color: var(--rs-text);
}
.wa-btn-secondary:hover {
    background-color: var(--rs-surface-2);
    border-color: var(--rs-border-strong);
}
.wa-btn-danger-ghost {
    background-color: var(--rs-surface-2);
    border: 1px solid var(--rs-border);
    color: var(--rs-text-2);
}
.wa-btn-danger-ghost:hover {
    background-color: var(--rs-danger-bg);
    border-color: var(--rs-danger-border);
    color: var(--rs-danger);
}
.wa-btn:disabled {
    opacity: 0.6;
    cursor: not-allowed;
}

.wa-divider {
    height: 1px;
    background: var(--rs-border-subtle);
    margin: 20px 0;
}

.wa-warn-box {
    padding: 12px 14px;
    border-radius: var(--rs-r-sm);
    background: var(--rs-warning-bg);
    border: 1px solid var(--rs-warning-border);
    display: flex;
    align-items: flex-start;
    gap: 10px;
}

/* BOTTOM GUIDE CARD (2 kolom seperti .info-card pada Model AI) */
.wa-guide-grid {
    display: grid;
    grid-template-columns: 1fr;
    gap: 20px;
}
@media (min-width: 768px) {
    .wa-guide-grid {
        grid-template-columns: 1fr 1px 1fr;
        gap: 28px;
    }
}
.wa-guide-divider {
    display: none;
    background-color: var(--rs-border-subtle);
}
@media (min-width: 768px) {
    .wa-guide-divider {
        display: block;
    }
}
.wa-guide-col {
    display: flex;
    flex-direction: column;
    gap: 16px;
    min-width: 0;
}
.wa-step {
    display: flex;
    align-items: flex-start;
    gap: 12px;
    min-width: 0;
}
.wa-step-num {
    width: 24px;
    height: 24px;
    border-radius: 999px;
    background: var(--rs-surface-2);
    border: 1px solid var(--rs-border-strong);
    color: var(--rs-text);
    font-size: 11px;
    font-weight: 600;
    font-family: var(--rs-font-mono);
    display: flex;
    align-items: center;
    justify-content: center;
    flex-shrink: 0;
    margin-top: 1px;
}
.wa-step-title {
    font-size: 13.5px;
    font-weight: 600;
    color: var(--rs-text);
    margin: 0 0 4px;
}
.wa-step-desc {
    font-size: 12.5px;
    line-height: 1.55;
    color: var(--rs-text-2);
    margin: 0;
}
.wa-code-block {
    margin-top: 8px;
    padding: 10px 12px;
    border-radius: var(--rs-r-sm);
    background: var(--rs-surface-2);
    border: 1px solid var(--rs-border);
    font-family: var(--rs-font-mono);
    font-size: 12px;
    line-height: 1.6;
    color: var(--rs-text);
    overflow-x: auto;
    white-space: pre;
}
.wa-inline-code {
    font-family: var(--rs-font-mono);
    font-size: 12px;
    padding: 1px 6px;
    border-radius: var(--rs-r-xs);
    background: var(--rs-surface-2);
    border: 1px solid var(--rs-border);
    color: var(--rs-text);
}

/* FOOTER */
.wa-footer {
    margin-top: 24px;
    padding-top: 16px;
    border-top: 1px solid var(--rs-border-subtle);
    display: flex;
    align-items: center;
    justify-content: space-between;
    gap: 12px;
    flex-wrap: wrap;
}
.wa-footer-left {
    display: flex;
    align-items: center;
    gap: 10px;
    flex-wrap: wrap;
}
.wa-footer-brand {
    font-weight: 600;
    color: var(--rs-text-2);
    font-size: 11px;
}
.wa-footer-desc,
.wa-footer-right {
    color: var(--rs-text-3);
    font-size: 11px;
}
</style>

<div class="wa-page">

    {{-- PAGE HEADING --}}
    <div class="wa-heading">
        <div>
            <h1>Konfigurasi WhatsApp Gateway</h1>
            <p class="subtitle">Kelola tautan perangkat OpenWA admin, kredensial server gateway, dan uji pengiriman notifikasi otomatis.</p>
        </div>
    </div>

    {{-- 1. FULL-WIDTH STATUS KONEKSI CARD --}}
    <section class="wa-card wa-status-card"
             aria-label="Status koneksi WhatsApp Gateway"
             x-data="{
                 status: null,
                 loading: true,
                 actionLoading: false,
                 pollTimer: null,

                 fetchStatus() {
                     this.loading = true;
                     fetch('/admin/wa-settings/status')
                         .then(async r => {
                             if (!r.ok) {
                                 const text = await r.text();
                                 try { return JSON.parse(text); } catch(e) { return { status: 'error', message: 'HTTP ' + r.status + ': ' + text.substring(0, 120) }; }
                             }
                             return r.json();
                         })
                         .then(d => {
                             this.status = d;
                             this.loading = false;
                             if (this.status && (this.status.status === 'qr_ready' || this.status.status === 'initializing')) {
                                 if (!this.pollTimer) {
                                     this.pollTimer = setInterval(() => this.silentPoll(), 2500);
                                 }
                             } else if (this.pollTimer) {
                                 clearInterval(this.pollTimer);
                                 this.pollTimer = null;
                             }
                         })
                         .catch(e => {
                             this.status = { status: 'error', message: 'Gagal mengecek status: ' + e.message };
                             this.loading = false;
                         });
                 },

                 silentPoll() {
                     fetch('/admin/wa-settings/status')
                         .then(r => r.json())
                         .then(d => {
                             this.status = d;
                             if (d.status === 'ready' || d.status === 'connected') {
                                 clearInterval(this.pollTimer);
                                 this.pollTimer = null;
                             }
                         })
                         .catch(() => {});
                 },

                 startSession() {
                     this.actionLoading = true;
                     fetch('/admin/wa-settings/start', {
                         method: 'POST',
                         headers: {
                             'X-CSRF-TOKEN': '{{ csrf_token() }}',
                             'Accept': 'application/json'
                         }
                     })
                     .then(r => r.json())
                     .then(() => {
                         setTimeout(() => {
                             this.actionLoading = false;
                             this.fetchStatus();
                         }, 2000);
                     })
                     .catch(e => {
                         alert('Gagal memulai sesi: ' + e.message);
                         this.actionLoading = false;
                     });
                 },

                 logoutSession() {
                     rsConfirm({
                         title: 'Putuskan Tautan WhatsApp?',
                         message: 'Perangkat WhatsApp admin ini akan diputuskan dari sistem RedSim. Notifikasi otomatis tidak akan terkirim sampai Anda menautkan kembali.',
                         type: 'danger',
                         confirmText: 'Ya, putuskan tautan',
                         onConfirm: () => {
                             this.actionLoading = true;
                             fetch('/admin/wa-settings/logout', {
                                 method: 'POST',
                                 headers: {
                                     'X-CSRF-TOKEN': '{{ csrf_token() }}',
                                     'Accept': 'application/json'
                                 }
                             })
                             .then(r => r.json())
                             .then(() => {
                                 this.actionLoading = false;
                                 this.fetchStatus();
                             })
                             .catch(e => {
                                 alert('Gagal logout: ' + e.message);
                                 this.actionLoading = false;
                             });
                         }
                     });
                 },

                 destroy() {
                     if (this.pollTimer) {
                         clearInterval(this.pollTimer);
                         this.pollTimer = null;
                     }
                 }
             }"
             x-init="fetchStatus()">

        <div class="card-accent" aria-hidden="true"></div>

        {{-- Top Row: Kicker + Status Pill + Quick Actions --}}
        <div class="wa-status-top">
            <div class="wa-kicker">STATUS WHATSAPP GATEWAY</div>

            <div class="flex items-center flex-wrap gap-2">
                <template x-if="loading">
                    <span class="wa-badge wa-badge-warning">
                        <span class="wa-badge-dot rs-pulse-dot" style="background:var(--rs-warning);"></span>
                        Memeriksa status...
                    </span>
                </template>
                <template x-if="!loading && status && (status.status === 'ready' || status.status === 'connected')">
                    <span class="wa-badge wa-badge-success">
                        <span class="wa-badge-dot" style="background:var(--rs-success);"></span>
                        Terhubung
                    </span>
                </template>
                <template x-if="!loading && status && status.status === 'qr_ready'">
                    <span class="wa-badge wa-badge-warning">
                        <span class="wa-badge-dot rs-pulse-dot" style="background:var(--rs-warning);"></span>
                        Menunggu scan QR
                    </span>
                </template>
                <template x-if="!loading && status && status.status === 'initializing'">
                    <span class="wa-badge wa-badge-warning">
                        <span class="wa-badge-dot rs-pulse-dot" style="background:var(--rs-warning);"></span>
                        Memuat WhatsApp Web...
                    </span>
                </template>
                <template x-if="!loading && status && status.status !== 'ready' && status.status !== 'connected' && status.status !== 'qr_ready' && status.status !== 'initializing'">
                    <span class="wa-badge wa-badge-danger">
                        <span class="wa-badge-dot" style="background:var(--rs-danger);"></span>
                        Tidak terhubung
                    </span>
                </template>

                <button type="button"
                        @click="fetchStatus()"
                        :disabled="loading"
                        class="wa-btn wa-btn-secondary">
                    <svg class="w-4 h-4 shrink-0" :class="loading && 'animate-spin'" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.75" d="M4 4v5h.582m15.356 2A8.001 8.001 0 004.582 9m0 0H9m11 11v-5h-.581m0 0a8.003 8.003 0 01-15.357-2m15.357 2H15"/>
                    </svg>
                    <span>Perbarui</span>
                </button>
            </div>
        </div>

        {{-- State: Loading Skeleton --}}
        <template x-if="loading">
            <div class="wa-info-row">
                <div class="wa-identity">
                    <div class="wa-avatar-box">
                        <svg class="w-5 h-5 animate-spin" style="color:var(--rs-info);" fill="none" viewBox="0 0 24 24" aria-hidden="true">
                            <circle class="opacity-25" cx="12" cy="12" r="10" stroke="currentColor" stroke-width="4"></circle>
                            <path class="opacity-75" fill="currentColor" d="M4 12a8 8 0 018-8v4a4 4 0 00-4 4H4z"></path>
                        </svg>
                    </div>
                    <div>
                        <p class="wa-device-name">Menghubungi server OpenWA...</p>
                        <p class="wa-device-sub">Memeriksa sesi WhatsApp aktif pada gateway yang dikonfigurasi.</p>
                    </div>
                </div>
            </div>
        </template>

        {{-- State: Connected / Ready --}}
        <template x-if="!loading && status && (status.status === 'ready' || status.status === 'connected')">
            <div class="wa-info-row">
                <div class="wa-identity">
                    <div class="wa-avatar-box" style="background:var(--rs-success-bg);border-color:var(--rs-success-border);color:var(--rs-success);">
                        <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M5 13l4 4L19 7"/>
                        </svg>
                    </div>
                    <div class="min-w-0">
                        <div class="flex items-center flex-wrap gap-2">
                            <h2 class="wa-device-name" x-text="status.pushName || 'WhatsApp Admin'"></h2>
                            <span class="wa-phone-chip" x-text="status.phone ? ('+' + status.phone) : 'Nomor aktif'"></span>
                        </div>
                        <p class="wa-device-sub">Perangkat WhatsApp admin tertaut dan siap mengirim OTP verifikasi maupun notifikasi pemantauan.</p>
                    </div>
                </div>

                <div class="flex items-center gap-2 shrink-0 w-full sm:w-auto">
                    <button type="button"
                            @click="logoutSession()"
                            :disabled="actionLoading"
                            class="wa-btn wa-btn-danger-ghost w-full sm:w-auto">
                        <svg class="w-4 h-4 shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.75" d="M17 16l4-4m0 0l-4-4m4 4H7m6 4v1a3 3 0 01-3 3H6a3 3 0 01-3-3V7a3 3 0 013-3h4a3 3 0 013 3v1"/>
                        </svg>
                        <span x-text="actionLoading ? 'Memutuskan...' : 'Putuskan tautan'"></span>
                    </button>
                </div>
            </div>
        </template>

        {{-- State: QR Ready --}}
        <template x-if="!loading && status && status.status === 'qr_ready' && status.qr_code">
            <div class="wa-qr-box">
                <div class="wa-qr-frame">
                    <img :src="status.qr_code" alt="QR Code WhatsApp Admin" class="w-44 h-44 sm:w-48 sm:h-48 object-contain block">
                </div>
                <div class="space-y-2.5 min-w-0 flex-1">
                    <div class="flex items-center gap-2">
                        <span class="wa-badge-dot rs-pulse-dot" style="background:var(--rs-warning);"></span>
                        <h2 class="wa-device-name" style="font-size:16px;">Pindai QR Code dengan WhatsApp Admin</h2>
                    </div>
                    <ol class="text-xs sm:text-sm space-y-1 pl-4 list-decimal" style="color:var(--rs-text-2);line-height:1.55;">
                        <li>Buka aplikasi <strong>WhatsApp</strong> di ponsel khusus admin.</li>
                        <li>Ketuk menu <strong>titik tiga</strong> (Android) atau <strong>Pengaturan</strong> (iPhone).</li>
                        <li>Pilih <strong>Perangkat tertaut</strong> lalu ketuk <strong>Tautkan perangkat</strong>.</li>
                        <li>Arahkan kamera ke QR Code di samping. Status akan diperbarui otomatis.</li>
                    </ol>
                </div>
            </div>
        </template>

        {{-- State: Initializing --}}
        <template x-if="!loading && status && status.status === 'initializing'">
            <div class="wa-info-row">
                <div class="wa-identity">
                    <div class="wa-avatar-box" style="background:var(--rs-warning-bg);border-color:var(--rs-warning-border);color:var(--rs-warning);">
                        <svg class="w-5 h-5 animate-spin" fill="none" viewBox="0 0 24 24" aria-hidden="true">
                            <circle class="opacity-25" cx="12" cy="12" r="10" stroke="currentColor" stroke-width="4"></circle>
                            <path class="opacity-75" fill="currentColor" d="M4 12a8 8 0 018-8v4a4 4 0 00-4 4H4z"></path>
                        </svg>
                    </div>
                    <div class="min-w-0">
                        <h2 class="wa-device-name">Menyiapkan sesi WhatsApp Web...</h2>
                        <p class="wa-device-sub">Server OpenWA sedang memuat sesi browser. QR Code akan muncul otomatis dalam beberapa detik.</p>
                    </div>
                </div>
            </div>
        </template>

        {{-- State: Disconnected / Error --}}
        <template x-if="!loading && status && status.status !== 'ready' && status.status !== 'connected' && status.status !== 'qr_ready' && status.status !== 'initializing'">
            <div class="wa-info-row">
                <div class="wa-identity">
                    <div class="wa-avatar-box" style="background:var(--rs-danger-bg);border-color:var(--rs-danger-border);color:var(--rs-danger);">
                        <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.75" d="M18.364 5.636a9 9 0 010 12.728m-2.829-2.829a5 5 0 010-7.07m-4.243 4.243a1 1 0 101.414 1.414 1 1 0 00-1.414-1.414z"/>
                        </svg>
                    </div>
                    <div class="min-w-0">
                        <h2 class="wa-device-name">Perangkat WhatsApp belum tertaut</h2>
                        <p class="wa-device-sub">Mulai sesi untuk menampilkan QR Code agar perangkat WhatsApp khusus admin dapat ditautkan.</p>
                    </div>
                </div>

                <div class="flex items-center gap-2 shrink-0 w-full sm:w-auto">
                    <button type="button"
                            @click="startSession()"
                            :disabled="actionLoading"
                            class="wa-btn wa-btn-secondary w-full sm:w-auto">
                        <svg class="w-4 h-4 shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.75" d="M12 4v16m8-8H4"/>
                        </svg>
                        <span x-text="actionLoading ? 'Menghubungkan...' : 'Mulai tautkan (Tampilkan QR)'"></span>
                    </button>
                </div>
            </div>
        </template>

        {{-- Raw error diagnostic (jika gateway tidak terjangkau) --}}
        <template x-if="!loading && status && status.status === 'error'">
            <div class="wa-code-block mt-4" style="max-height:110px;overflow-y:auto;border-color:var(--rs-danger-border);color:var(--rs-danger);" x-text="JSON.stringify(status, null, 2)"></div>
        </template>

        {{-- Configured Endpoint Metadata Strip --}}
        <div class="wa-meta-pills">
            <span class="wa-meta-pair">
                <span>Server:</span>
                <span class="wa-meta-code">{{ $settings['openwa_base_url'] ?? 'http://localhost:3000' }}</span>
            </span>
            <span class="wa-meta-pair">
                <span>Sesi:</span>
                <span class="wa-meta-code">{{ $settings['openwa_session_id'] ?? 'default' }}</span>
            </span>
            @if(!empty($settings['wa_sender_number']))
            <span class="wa-meta-pair">
                <span>Pengirim:</span>
                <span class="wa-meta-code">{{ $settings['wa_sender_number'] }}</span>
            </span>
            @endif
        </div>
    </section>

    {{-- 2. TWO-COLUMN BALANCED ROW: KONFIGURASI SERVER (7fr) + TES KIRIM & CATATAN (5fr) --}}
    <div class="wa-two-col">

        {{-- LEFT CARD: KONFIGURASI SERVER OPENWA --}}
        <section class="wa-card" aria-labelledby="wa-server-title">
            <div class="wa-card-head">
                <div class="wa-icon-box">
                    <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.75" d="M10.325 4.317c.426-1.756 2.924-1.756 3.35 0a1.724 1.724 0 002.573 1.066c1.543-.94 3.31.826 2.37 2.37a1.724 1.724 0 001.066 2.573c1.756.426 1.756 2.924 0 3.35a1.724 1.724 0 00-1.066 2.573c.94 1.543-.826 3.31-2.37 2.37a1.724 1.724 0 00-2.573 1.066c-.426 1.756-2.924 1.756-3.35 0a1.724 1.724 0 00-2.573-1.066c-1.543.94-3.31-.826-2.37-2.37a1.724 1.724 0 00-1.066-2.573c-1.756-.426-1.756-2.924 0-3.35a1.724 1.724 0 001.066-2.573c-.94-1.543.826-3.31 2.37-2.37.996.608 2.296.07 2.572-1.065z"/>
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.75" d="M15 12a3 3 0 11-6 0 3 3 0 016 0z"/>
                    </svg>
                </div>
                <h2 id="wa-server-title" class="wa-card-title">Konfigurasi server OpenWA</h2>
            </div>
            <p class="wa-card-desc">Atur endpoint OpenWA API Gateway, API key operator, nama sesi, dan nomor WhatsApp pengirim.</p>

            <form method="POST" action="{{ route('admin.wa-settings.update') }}" class="space-y-4" x-data="{ showApiKey: false }">
                @csrf

                <div class="wa-form-grid wa-form-grid-2">
                    {{-- Base URL --}}
                    <div class="wa-field">
                        <label for="openwa_base_url" class="wa-label">
                            URL server OpenWA <span style="color:var(--rs-danger);">*</span>
                        </label>
                        <input id="openwa_base_url"
                               type="url"
                               name="openwa_base_url"
                               value="{{ old('openwa_base_url', $settings['openwa_base_url'] ?? 'http://localhost:3000') }}"
                               required
                               class="wa-input"
                               placeholder="http://localhost:3000">
                        <p class="wa-hint">Alamat host tempat layanan OpenWA berjalan.</p>
                        @error('openwa_base_url')
                        <p class="wa-error">{{ $message }}</p>
                        @enderror
                    </div>

                    {{-- Session ID --}}
                    <div class="wa-field">
                        <label for="openwa_session_id" class="wa-label">
                            Session ID <span style="color:var(--rs-danger);">*</span>
                        </label>
                        <input id="openwa_session_id"
                               type="text"
                               name="openwa_session_id"
                               value="{{ old('openwa_session_id', $settings['openwa_session_id'] ?? 'default') }}"
                               required
                               class="wa-input"
                               placeholder="default">
                        <p class="wa-hint">Nama sesi WhatsApp yang terdaftar di OpenWA.</p>
                        @error('openwa_session_id')
                        <p class="wa-error">{{ $message }}</p>
                        @enderror
                    </div>
                </div>

                <div class="wa-form-grid wa-form-grid-2">
                    {{-- API Key with Show/Hide --}}
                    <div class="wa-field">
                        <label for="openwa_api_key" class="wa-label">API Key OpenWA</label>
                        <div class="relative">
                            <input id="openwa_api_key"
                                   :type="showApiKey ? 'text' : 'password'"
                                   name="openwa_api_key"
                                   value="{{ old('openwa_api_key', $settings['openwa_api_key'] ?? '') }}"
                                   class="wa-input"
                                   style="padding-right:42px;"
                                   placeholder="Masukkan API Key (role: operator)">
                            <button type="button"
                                    @click="showApiKey = !showApiKey"
                                    class="absolute right-1.5 top-1/2 -translate-y-1/2 w-8 h-8 flex items-center justify-center rounded"
                                    style="color:var(--rs-text-3);background:transparent;border:none;cursor:pointer;"
                                    :aria-label="showApiKey ? 'Sembunyikan API Key' : 'Tampilkan API Key'">
                                <svg x-show="!showApiKey" class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true">
                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.75" d="M15 12a3 3 0 11-6 0 3 3 0 016 0z"/>
                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.75" d="M2.458 12C3.732 7.943 7.523 5 12 5c4.478 0 8.268 2.943 9.542 7-1.274 4.057-5.064 7-9.542 7-4.477 0-8.268-2.943-9.542-7z"/>
                                </svg>
                                <svg x-show="showApiKey" x-cloak class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true">
                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.75" d="M13.875 18.825A10.05 10.05 0 0112 19c-4.478 0-8.268-2.943-9.543-7a9.97 9.97 0 011.563-3.029m5.858.908a3 3 0 114.243 4.243M9.878 9.878l4.242 4.242M9.88 9.88l-3.29-3.29m7.532 7.532l3.29 3.29M3 3l3.59 3.59m0 0A9.953 9.953 0 0112 5c4.478 0 8.268 2.943 9.543 7a10.025 10.025 0 01-4.132 5.411m0 0L21 21"/>
                                </svg>
                            </button>
                        </div>
                        <p class="wa-hint">API Key dari dashboard OpenWA dengan role operator.</p>
                        @error('openwa_api_key')
                        <p class="wa-error">{{ $message }}</p>
                        @enderror
                    </div>

                    {{-- Nomor Pengirim --}}
                    <div class="wa-field">
                        <label for="wa_sender_number" class="wa-label">Nomor WhatsApp pengirim</label>
                        <input id="wa_sender_number"
                               type="text"
                               name="wa_sender_number"
                               value="{{ old('wa_sender_number', $settings['wa_sender_number'] ?? '') }}"
                               class="wa-input"
                               inputmode="numeric"
                               placeholder="628xxxxxxxxxx">
                        <p class="wa-hint">Format internasional tanpa tanda +, misal 628123456789.</p>
                        @error('wa_sender_number')
                        <p class="wa-error">{{ $message }}</p>
                        @enderror
                    </div>
                </div>

                <div class="pt-2 flex items-center justify-end sm:justify-start">
                    <button type="submit" class="wa-btn wa-btn-primary w-full sm:w-auto">
                        <svg class="w-4 h-4 shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M5 13l4 4L19 7"/>
                        </svg>
                        <span>Simpan konfigurasi</span>
                    </button>
                </div>
            </form>
        </section>

        {{-- RIGHT CARD: TES KIRIM PESAN & CATATAN KEAMANAN --}}
        <section class="wa-card" aria-labelledby="wa-test-title">
            <div class="wa-card-head">
                <div class="wa-icon-box">
                    <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.75" d="M8 12h.01M12 12h.01M16 12h.01M21 12c0 4.418-4.03 8-9 8a9.863 9.863 0 01-4.255-.949L3 20l1.395-3.72C3.512 15.042 3 13.574 3 12c0-4.418 4.03-8 9-8s9 3.582 9 8z"/>
                    </svg>
                </div>
                <h2 id="wa-test-title" class="wa-card-title">Tes kirim pesan</h2>
            </div>
            <p class="wa-card-desc">Kirim pesan percobaan ke nomor tujuan untuk memastikan koneksi OpenWA berjalan lancar.</p>

            <form method="POST" action="{{ route('admin.wa-settings.test') }}" class="space-y-3">
                @csrf
                <div class="wa-field">
                    <label for="test_phone" class="wa-label">Nomor tujuan</label>
                    <input id="test_phone"
                           type="text"
                           name="test_phone"
                           required
                           inputmode="numeric"
                           class="wa-input"
                           placeholder="628xxxxxxxxxx">
                    <p class="wa-hint">Awali dengan kode negara 62 tanpa spasi atau tanda +.</p>
                </div>

                <button type="submit" class="wa-btn wa-btn-secondary w-full">
                    <svg class="w-4 h-4 shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.75" d="M12 19l9 2-9-18-9 18 9-2zm0 0v-8"/>
                    </svg>
                    <span>Kirim pesan tes</span>
                </button>
            </form>

            <div class="wa-divider"></div>

            <div class="wa-warn-box">
                <svg class="w-4 h-4 shrink-0 mt-0.5" style="color:var(--rs-warning);" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 9v2m0 4h.01m-6.938 4h13.856c1.54 0 2.502-1.667 1.732-3L13.732 4c-.77-1.333-2.694-1.333-3.464 0L3.34 16c-.77 1.333.192 3 1.732 3z"/>
                </svg>
                <p class="text-xs leading-relaxed m-0" style="color:var(--rs-text-2);">
                    <strong style="color:var(--rs-warning);">Gunakan nomor khusus:</strong> Hindari memakai nomor WhatsApp pribadi utama untuk gateway agar terhindar dari pembatasan otomatis saat pengiriman notifikasi massal.
                </p>
            </div>
        </section>

    </div>

    {{-- 3. FULL-WIDTH PANDUAN SETUP OPENWA (2 KOLOM SEIMBANG) --}}
    <section class="wa-card" aria-labelledby="wa-guide-title">
        <div class="wa-card-head" style="margin-bottom:18px;">
            <div class="wa-icon-box">
                <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.75" d="M12 6.253v13m0-13C10.832 5.477 9.246 5 7.5 5S4.168 5.477 3 6.253v13C4.168 18.477 5.754 18 7.5 18s3.332.477 4.5 1.253m0-13C13.168 5.477 14.754 5 16.5 5c1.747 0 3.332.477 4.5 1.253v13C19.832 18.477 18.247 18 16.5 18c-1.746 0-3.332.477-4.5 1.253"/>
                </svg>
            </div>
            <h2 id="wa-guide-title" class="wa-card-title">Panduan setup OpenWA</h2>
        </div>

        <div class="wa-guide-grid">
            <div class="wa-guide-col">
                <div class="wa-step">
                    <span class="wa-step-num">1</span>
                    <div class="min-w-0 flex-1">
                        <h3 class="wa-step-title">Jalankan container OpenWA</h3>
                        <p class="wa-step-desc">Clone repositori OpenWA pada server lalu aktifkan layanan melalui Docker Compose.</p>
                        <pre class="wa-code-block">git clone https://github.com/rmyndharis/OpenWA.git
cd OpenWA &amp;&amp; docker compose up -d</pre>
                    </div>
                </div>

                <div class="wa-step">
                    <span class="wa-step-num">2</span>
                    <div class="min-w-0 flex-1">
                        <h3 class="wa-step-title">Buka dashboard OpenWA</h3>
                        <p class="wa-step-desc">Akses <code class="wa-inline-code">http://localhost:3000</code> (atau alamat server Anda), buat sesi WhatsApp baru, lalu pindai QR Code pada kartu status di atas.</p>
                    </div>
                </div>
            </div>

            <div class="wa-guide-divider" aria-hidden="true"></div>

            <div class="wa-guide-col">
                <div class="wa-step">
                    <span class="wa-step-num">3</span>
                    <div class="min-w-0 flex-1">
                        <h3 class="wa-step-title">Buat API Key operator</h3>
                        <p class="wa-step-desc">Pada dashboard OpenWA, buat API key baru dengan role <code class="wa-inline-code">operator</code>. Salin dan tempelkan ke kolom API Key di panel konfigurasi server.</p>
                    </div>
                </div>

                <div class="wa-step">
                    <span class="wa-step-num">4</span>
                    <div class="min-w-0 flex-1">
                        <h3 class="wa-step-title">Simpan dan uji pengiriman</h3>
                        <p class="wa-step-desc">Klik <strong>Simpan konfigurasi</strong>, pastikan status di bagian atas berubah menjadi <strong>Terhubung</strong>, lalu kirim pesan percobaan melalui panel Tes kirim pesan.</p>
                    </div>
                </div>
            </div>
        </div>
    </section>

    {{-- FOOTER --}}
    <div class="wa-footer">
        <div class="wa-footer-left">
            <span class="wa-footer-brand">REDSIM</span>
            <span class="wa-footer-desc">Analisis keamanan. Simulasi serangan. Perbaikan.</span>
        </div>
        <span class="wa-footer-right">Konfigurasi WhatsApp Gateway</span>
    </div>

</div>
@endsection
