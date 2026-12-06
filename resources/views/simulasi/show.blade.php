@extends('layouts.app')

@section('title', 'Detail Simulasi — RedSim')
@section('header', 'Simulasi Serangan Red Team')
@section('subheader', 'Skenario: ' . $simulasi->nama_skenario)

@section('content')
@php
    $temuanTerkait = $simulasi->temuan;
@endphp
<div class="w-full max-w-[1440px] mx-auto pb-20 space-y-6" x-data="simulasiWorkbench()" x-init="init()">

    {{-- ===== BAR NAVIGASI & AKSI UTAMA ===== --}}
    <div class="flex flex-wrap items-center justify-between gap-3">
        <div class="flex flex-wrap items-center gap-3 min-w-0">
            <a href="{{ route('simulasi.index', $scan->id) }}"
               class="inline-flex items-center gap-2 text-sm font-medium no-underline transition-colors"
               style="color:var(--rs-text-2)">
                <svg class="w-4 h-4 shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M10 19l-7-7m0 0l7-7m-7 7h18"/>
                </svg>
                <span>Daftar Skenario</span>
            </a>
            <span style="color:var(--rs-border-strong)">/</span>
            <a href="{{ route('laporan.detail', $scan->id) }}"
               class="text-xs font-medium no-underline hover:underline"
               style="color:var(--rs-text-3)">
                Laporan Scan
            </a>
        </div>

        <div class="flex flex-wrap items-center gap-2.5">
            {{-- Progress Badge --}}
            <span class="inline-flex items-center gap-1.5 px-3 py-1.5 rounded-lg text-xs font-medium border"
                  :style="isRunningStep
                      ? 'background:var(--rs-info-bg);color:var(--rs-info);border-color:var(--rs-info-border);'
                      : (completedSteps.length >= stagePlan.length
                          ? 'background:var(--rs-success-bg);color:var(--rs-success);border-color:var(--rs-success-border);'
                          : 'background:var(--rs-surface-2);color:var(--rs-text-2);border-color:var(--rs-border);')">
                <span x-show="isRunningStep" class="w-2 h-2 rounded-full animate-pulse" style="background:var(--rs-info)"></span>
                <span x-show="!isRunningStep && completedSteps.length >= stagePlan.length">✓</span>
                <span x-text="isRunningStep ? ('Menjalankan Tahap ' + runningStepNumber + ' (AI)...') : ('Progres: ' + completedSteps.length + '/' + stagePlan.length + ' Tahap')"></span>
            </span>

            {{-- Reset Simulasi --}}
            <button type="button"
                    x-show="completedSteps.length > 0 && !isRunningStep"
                    @click="resetSimulasi()"
                    class="btn-ghost px-3.5 py-2 min-h-[42px] text-xs font-medium cursor-pointer"
                    x-cloak>
                Reset Progres
            </button>

            {{-- Export PDF Berbasis Teks --}}
            <form method="POST" action="{{ route('simulasi.pdf', [$scan->id, $simulasi->id]) }}" x-show="completedSteps.length > 0" class="inline" x-cloak>
                @csrf
                <input type="hidden" name="hasilAI" :value="buildPdfPayloadJson()">
                <button type="submit"
                        class="btn-secondary px-4 py-2 min-h-[42px] text-xs font-semibold inline-flex items-center gap-2 cursor-pointer">
                    <svg class="w-4 h-4 shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 10v6m0 0l-3-3m3 3l3-3m2 8H7a2 2 0 01-2-2V5a2 2 0 012-2h5.586a1 1 0 01.707.293l5.414 5.414a1 1 0 01.293.707V19a2 2 0 01-2 2z"/>
                    </svg>
                    <span>Unduh PDF (Teks)</span>
                </button>
            </form>

            {{-- SATU Tombol Utama Per Layar (Jalankan Tahap Berikutnya) --}}
            <button type="button"
                    x-show="nextPendingStep() !== null"
                    :disabled="isRunningStep"
                    @click="runStep(nextPendingStep())"
                    class="btn-primary px-5 py-2.5 min-h-[42px] text-sm font-semibold inline-flex items-center gap-2 cursor-pointer">
                <svg x-show="!isRunningStep" class="w-4 h-4 shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M14.752 11.168l-3.197-2.132A1 1 0 0010 9.87v4.263a1 1 0 001.555.832l3.197-2.132a1 1 0 000-1.664z"/>
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M21 12a9 9 0 11-18 0 9 9 0 0118 0z"/>
                </svg>
                <svg x-show="isRunningStep" class="w-4 h-4 shrink-0 animate-spin" fill="none" viewBox="0 0 24 24" x-cloak>
                    <circle class="opacity-25" cx="12" cy="12" r="10" stroke="currentColor" stroke-width="4"></circle>
                    <path class="opacity-75" fill="currentColor" d="M4 12a8 8 0 018-8V0C5.373 0 0 5.373 0 12h4z"></path>
                </svg>
                <span x-text="isRunningStep
                    ? ('Memproses Tahap ' + runningStepNumber + '...')
                    : (completedSteps.length === 0 ? 'Mulai Tahap 1' : ('Lanjut ke Tahap ' + nextPendingStep() + ' →'))"></span>
            </button>
        </div>
    </div>

    {{-- ===== PANEL KONTEKS SKENARIO & TEMUAN TERKAIT ===== --}}
    <section class="rs-panel p-5 sm:p-6">
        <div class="flex flex-col lg:flex-row lg:items-start justify-between gap-4">
            <div class="space-y-2.5 min-w-0 flex-1">
                <div class="flex flex-wrap items-center gap-2">
                    @if($temuanTerkait)
                        <x-rs-severity-chip :severity="$temuanTerkait->tingkat_keparahan" />
                        @if($temuanTerkait->cwe_id)
                            <span class="px-2 py-0.5 rounded text-xs font-mono"
                                  style="background:var(--rs-surface-2);border:1px solid var(--rs-border);color:var(--rs-text-2)">{{ $temuanTerkait->cwe_id }}</span>
                        @endif
                        @if($temuanTerkait->cve_id)
                            <span class="px-2 py-0.5 rounded text-xs font-mono"
                                  style="background:var(--rs-surface-2);border:1px solid var(--rs-border);color:var(--rs-red-400)">{{ $temuanTerkait->cve_id }}</span>
                        @endif
                    @endif
                    <span class="px-2 py-0.5 rounded text-xs"
                          style="background:var(--rs-surface-2);border:1px solid var(--rs-border);color:var(--rs-text-3)">
                        Mode Edukatif Sandbox (Tanpa Serangan Live)
                    </span>
                </div>

                <h1 class="text-lg sm:text-xl font-bold leading-snug break-words m-0" style="color:var(--rs-text)">
                    {{ $simulasi->nama_skenario }}
                </h1>
                <p class="text-sm leading-relaxed m-0" style="color:var(--rs-text-2)">
                    {{ $simulasi->narasi_eksekutif }}
                </p>

                @if($temuanTerkait && $temuanTerkait->lokasi)
                <div class="text-xs flex flex-wrap items-center gap-2 pt-1" style="color:var(--rs-text-3)">
                    <span>Lokasi Temuan Terkait:</span>
                    <code class="px-2 py-0.5 rounded font-mono break-all"
                          style="background:var(--rs-surface-2);border:1px solid var(--rs-border);color:var(--rs-warning)">{{ $temuanTerkait->lokasi }}</code>
                </div>
                @endif
            </div>

            <div class="grid grid-cols-2 sm:grid-cols-3 lg:grid-cols-1 gap-2.5 shrink-0 lg:min-w-[230px]">
                <div class="p-3 rounded-lg border" style="background:var(--rs-surface-2);border-color:var(--rs-border);">
                    <div class="text-[11px]" style="color:var(--rs-text-3)">Target &amp; Profil</div>
                    <div class="text-xs font-mono font-semibold truncate mt-0.5" style="color:var(--rs-text)">{{ $scan->target ?? $scan->nama_file }}</div>
                    <div class="text-[11px] mt-0.5" style="color:var(--rs-text-3)">{{ str_replace('_', ' ', ucfirst($simulasi->profil_penyerang ?? 'oportunistik')) }}</div>
                </div>
                <div class="p-3 rounded-lg border flex items-center justify-between gap-4" style="background:var(--rs-surface-2);border-color:var(--rs-border);">
                    <div>
                        <div class="text-[11px]" style="color:var(--rs-text-3)">Kemungkinan</div>
                        <div class="text-base font-bold rs-tabular" style="color:var(--rs-sev-high)">{{ $simulasi->skor_kemungkinan }}/10</div>
                    </div>
                    <div class="text-right">
                        <div class="text-[11px]" style="color:var(--rs-text-3)">Dampak</div>
                        <div class="text-base font-bold rs-tabular" style="color:var(--rs-sev-critical)">{{ $simulasi->skor_dampak }}/10</div>
                    </div>
                </div>
            </div>
        </div>
    </section>

    {{-- ===== TIMELINE HORIZONTAL (KIRI → KANAN) — KONTROL PER TAHAP ===== --}}
    <section class="rs-panel p-4 sm:p-5 space-y-3" aria-label="Alur Tahap Simulasi Kiri ke Kanan">
        <div class="flex flex-wrap items-center justify-between gap-2">
            <div>
                <h2 class="text-sm font-semibold m-0" style="color:var(--rs-text)">
                    Alur Simulasi Bertahap (Kiri → Kanan)
                </h2>
                <p class="text-xs m-0 mt-0.5" style="color:var(--rs-text-3)">
                    Tiap tahap diproses dengan <strong>1 request AI terpisah</strong> agar artefak Burp Suite, Terminal, &amp; Browser sangat rinci. Anda bebas berhenti di tahap mana saja.
                </p>
            </div>
            <div class="text-xs font-mono rs-tabular" style="color:var(--rs-text-3)"
                 x-text="'Aktif melihat: Tahap ' + activeStep + ' dari ' + stagePlan.length"></div>
        </div>

        {{-- Horizontal Track (Selalu Kiri -> Kanan, Scrollable di Mobile, Full Row di Desktop) --}}
        <div class="flex flex-row items-stretch gap-2 overflow-x-auto pb-2 custom-scrollbar">
            <template x-for="(plan, pIdx) in stagePlan" :key="'st-' + plan.nomor">
                <div class="flex items-stretch shrink-0 xl:flex-1">
                    <button type="button"
                            @click="selectOrRunStage(plan.nomor)"
                            :disabled="isRunningStep"
                            class="w-[235px] xl:w-full text-left p-3.5 rounded-xl border transition-all flex flex-col justify-between gap-2.5 cursor-pointer min-h-[112px]"
                            :style="stageCardStyle(plan.nomor)">
                        <div class="flex items-center justify-between gap-2">
                            <div class="flex items-center gap-2">
                                <span class="w-7 h-7 rounded-full flex items-center justify-center text-xs font-bold font-mono shrink-0"
                                      :style="stageBadgeStyle(plan.nomor)"
                                      x-text="isStepDone(plan.nomor) ? '✓' : plan.nomor"></span>
                                <span class="text-[11px] font-semibold px-2 py-0.5 rounded"
                                      style="background:var(--rs-surface-3);color:var(--rs-text-2);border:1px solid var(--rs-border-subtle);"
                                      x-text="toolShortLabel(plan)"></span>
                            </div>

                            <span class="text-[10.5px] font-semibold"
                                  :style="isStepDone(plan.nomor)
                                      ? 'color:var(--rs-success);'
                                      : (nextPendingStep() === plan.nomor ? 'color:var(--rs-red-400);' : 'color:var(--rs-text-3);')"
                                  x-text="isRunningStep && runningStepNumber === plan.nomor
                                      ? 'Memproses...'
                                      : (isStepDone(plan.nomor)
                                          ? (activeStep === plan.nomor ? 'Dibuka' : 'Selesai')
                                          : (nextPendingStep() === plan.nomor ? 'Siap Lanjut' : 'Menunggu'))"></span>
                        </div>

                        <div class="min-w-0">
                            <div class="text-xs font-semibold leading-snug line-clamp-2" style="color:var(--rs-text)" x-text="plan.judul"></div>
                            <div class="text-[11px] mt-1 line-clamp-2 leading-snug" style="color:var(--rs-text-3)" x-text="plan.ringkasan_rencana"></div>
                        </div>
                    </button>

                    {{-- Horizontal Arrow Connector --}}
                    <div x-show="pIdx < stagePlan.length - 1"
                         class="flex items-center justify-center px-1 shrink-0 select-none"
                         :style="isStepDone(plan.nomor) ? 'color:var(--rs-success);' : 'color:var(--rs-border-strong);'">
                        <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 5l7 7-7 7"/>
                        </svg>
                    </div>
                </div>
            </template>
        </div>
    </section>

    {{-- ===== ERROR BANNER ===== --}}
    <div x-show="isError" x-cloak
         class="p-4 rounded-xl border flex flex-col sm:flex-row sm:items-center justify-between gap-3"
         style="background:var(--rs-danger-bg);border-color:var(--rs-danger-border);color:var(--rs-danger);">
        <div class="text-sm">
            <strong>Gagal memproses tahap simulasi:</strong>
            <span x-text="pesanError"></span>
        </div>
        <button type="button" @click="runStep(runningStepNumber || activeStep)"
                class="btn-secondary px-3.5 py-2 text-xs shrink-0 cursor-pointer">
            Coba Ulangi Tahap Ini
        </button>
    </div>

    {{-- ===== PENJELASAN & ANALISIS TAHAP AKTIF ===== --}}
    <section class="rs-panel p-5 space-y-4">
        {{-- Jika tahap aktif BELUM dijalankan --}}
        <template x-if="!activeStageData()">
            <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-4">
                <div class="space-y-1.5 min-w-0">
                    <div class="flex flex-wrap items-center gap-2">
                        <span class="px-2 py-0.5 rounded text-xs font-mono font-semibold"
                              style="background:var(--rs-surface-2);border:1px solid var(--rs-border);color:var(--rs-text)"
                              x-text="'Tahap ' + activeStep + ' dari ' + stagePlan.length"></span>
                        <span class="text-xs font-mono" style="color:var(--rs-text-3)" x-text="currentPlanStage()?.fase_attck"></span>
                    </div>
                    <h2 class="text-base font-bold m-0" style="color:var(--rs-text)" x-text="currentPlanStage()?.judul"></h2>
                    <p class="text-sm m-0 leading-relaxed" style="color:var(--rs-text-2)" x-text="currentPlanStage()?.ringkasan_rencana"></p>
                    <p class="text-xs m-0" style="color:var(--rs-text-3)">
                        Burp Suite Target di bawah sudah terisi peta situs &amp; request awal dari hasil pemindaian. Klik tombol di samping untuk menjalankan analisis AI khusus tahap ini.
                    </p>
                </div>
                <button type="button"
                        :disabled="isRunningStep"
                        @click="runStep(activeStep)"
                        class="btn-primary px-5 py-3 text-sm font-semibold shrink-0 cursor-pointer">
                    <span x-text="isRunningStep ? 'Meminta AI...' : ('Jalankan Tahap ' + activeStep + ' (1 Request AI)')"></span>
                </button>
            </div>
        </template>

        {{-- Jika tahap aktif SUDAH dijalankan --}}
        <template x-if="activeStageData()">
            <div class="space-y-4">
                <div class="flex flex-wrap items-start justify-between gap-3 pb-3 border-b" style="border-color:var(--rs-border-subtle);">
                    <div class="space-y-1.5 min-w-0 flex-1">
                        <div class="flex flex-wrap items-center gap-2">
                            <span class="px-2 py-0.5 rounded text-xs font-mono font-bold"
                                  style="background:var(--rs-surface-3);color:var(--rs-text);border:1px solid var(--rs-border);"
                                  x-text="'Tahap ' + activeStageData().nomor"></span>
                            <span class="text-xs font-mono" style="color:var(--rs-info)" x-text="activeStageData().fase_attck"></span>
                            <span x-show="activeStageData().evidence_type === 'verified_raw'"
                                  class="px-2 py-0.5 rounded text-[11px] font-semibold"
                                  style="background:var(--rs-success-bg);color:var(--rs-success);border:1px solid var(--rs-success-border);">
                                ✓ Berbasis Data Scan
                            </span>
                            <span x-show="activeStageData().evidence_type === 'generated_scenario'"
                                  class="px-2 py-0.5 rounded text-[11px] font-semibold"
                                  style="background:var(--rs-warning-bg);color:var(--rs-warning);border:1px solid var(--rs-warning-border);">
                                ⚠ Skenario Ilustratif (AI)
                            </span>
                        </div>
                        <h2 class="text-base sm:text-lg font-bold m-0" style="color:var(--rs-text)" x-text="activeStageData().judul"></h2>
                    </div>

                    <div class="flex flex-wrap items-center gap-2">
                        <button type="button"
                                :disabled="isRunningStep"
                                @click="runStep(activeStep, true)"
                                class="btn-secondary px-3 py-1.5 min-h-[38px] text-xs cursor-pointer">
                            Regenerasi Tahap Ini
                        </button>
                        <button type="button"
                                x-show="nextPendingStep() !== null"
                                :disabled="isRunningStep"
                                @click="runStep(nextPendingStep())"
                                class="btn-secondary px-3.5 py-1.5 min-h-[38px] text-xs font-semibold cursor-pointer"
                                style="border-color:var(--rs-red-400);color:var(--rs-red-400);">
                            <span x-text="'Lanjut ke Tahap ' + nextPendingStep() + ' →'"></span>
                        </button>
                    </div>
                </div>

                {{-- Operator Note + Narasi Rinci + Temuan Kunci --}}
                <div class="grid grid-cols-1 lg:grid-cols-12 gap-4">
                    <div class="lg:col-span-8 space-y-2.5">
                        <div class="text-xs font-mono px-3 py-2 rounded-lg border"
                             style="background:var(--rs-surface-2);border-color:var(--rs-border-subtle);color:var(--rs-text-3);"
                             x-text="'# ' + activeStageData().komentar_operator"></div>
                        <p class="text-sm leading-relaxed m-0 whitespace-pre-line" style="color:var(--rs-text)" x-text="activeStageData().narasi_tahap"></p>
                    </div>
                    <div class="lg:col-span-4 space-y-2.5">
                        <div class="p-3.5 rounded-xl border space-y-1"
                             style="background:var(--rs-success-bg);border-color:var(--rs-success-border);">
                            <div class="text-xs font-semibold" style="color:var(--rs-success)">✓ Temuan Kunci Tahap Ini</div>
                            <p class="text-xs leading-relaxed m-0" style="color:var(--rs-text)" x-text="activeStageData().temuan_kunci"></p>
                        </div>
                        <template x-if="activeStageData().mitigasi_tahap">
                            <div class="p-3.5 rounded-xl border space-y-1"
                                 style="background:var(--rs-surface-2);border-color:var(--rs-border);">
                                <div class="text-xs font-semibold" style="color:var(--rs-text-2)">Saran Pencegahan Tahap Ini</div>
                                <p class="text-xs leading-relaxed m-0" style="color:var(--rs-text-3)" x-text="activeStageData().mitigasi_tahap"></p>
                            </div>
                        </template>
                    </div>
                </div>
            </div>
        </template>
    </section>

    {{-- ===== WORKBENCH ALAT BERSKALA BESAR (BURP SUITE · TERMINAL CLI · TAB BROWSER) ===== --}}
    <section class="space-y-3" aria-label="Area Kerja Alat Simulasi">
        <div class="flex flex-wrap items-center justify-between gap-3">
            <div class="flex flex-wrap items-center gap-2" role="tablist" aria-label="Pilih Tampilan Alat Simulasi">
                <button type="button"
                        role="tab"
                        :aria-selected="activeWorkbench === 'burpsuite'"
                        @click="activeWorkbench = 'burpsuite'"
                        class="px-4 py-2.5 min-h-[44px] rounded-lg text-xs font-semibold border inline-flex items-center gap-2 cursor-pointer transition-colors"
                        :style="activeWorkbench === 'burpsuite'
                            ? 'background:var(--rs-surface-2);border-color:#E75719;color:var(--rs-text);'
                            : 'background:var(--rs-surface-1);border-color:var(--rs-border);color:var(--rs-text-3);'">
                    <span class="w-3.5 h-3.5 rounded-[2px] flex items-center justify-center text-[9px] font-bold"
                          style="background:#E75719;color:#fff;">B</span>
                    <span>Burp Suite Workbench (8 Menu)</span>
                    <span x-show="recommendedToolForActive() === 'burpsuite'"
                          class="px-1.5 py-0.5 rounded text-[10px]"
                          style="background:rgba(231,87,25,0.16);color:#E75719;">Utama</span>
                </button>

                <button type="button"
                        role="tab"
                        :aria-selected="activeWorkbench === 'terminal'"
                        @click="activeWorkbench = 'terminal'"
                        class="px-4 py-2.5 min-h-[44px] rounded-lg text-xs font-semibold border inline-flex items-center gap-2 cursor-pointer transition-colors"
                        :style="activeWorkbench === 'terminal'
                            ? 'background:var(--rs-surface-2);border-color:var(--rs-text);color:var(--rs-text);'
                            : 'background:var(--rs-surface-1);border-color:var(--rs-border);color:var(--rs-text-3);'">
                    <span class="font-mono text-xs" style="color:var(--rs-success)">&gt;_</span>
                    <span>Terminal CLI &amp; PoC</span>
                    <span x-show="recommendedToolForActive() === 'terminal'"
                          class="px-1.5 py-0.5 rounded text-[10px]"
                          style="background:var(--rs-success-bg);color:var(--rs-success);">Utama</span>
                </button>

                <button type="button"
                        role="tab"
                        :aria-selected="activeWorkbench === 'browser'"
                        @click="activeWorkbench = 'browser'"
                        class="px-4 py-2.5 min-h-[44px] rounded-lg text-xs font-semibold border inline-flex items-center gap-2 cursor-pointer transition-colors"
                        :style="activeWorkbench === 'browser'
                            ? 'background:var(--rs-surface-2);border-color:var(--rs-info);color:var(--rs-text);'
                            : 'background:var(--rs-surface-1);border-color:var(--rs-border);color:var(--rs-text-3);'">
                    <svg class="w-4 h-4 shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.8" d="M21 12a9 9 0 01-9 9m9-9a9 9 0 00-9-9m9 9H3m9 9a9 9 0 01-9-9m9 9c1.657 0 3-4.03 3-9s-1.343-9-3-9"/>
                    </svg>
                    <span>Tab Website (Browser)</span>
                    <span x-show="recommendedToolForActive() === 'browser'"
                          class="px-1.5 py-0.5 rounded text-[10px]"
                          style="background:var(--rs-info-bg);color:var(--rs-info);">Utama</span>
                </button>
            </div>

            <div class="text-xs" style="color:var(--rs-text-3)">
                Anda dapat beralih bebas antar alat untuk mengecek artefak tahap ini secara menyeluruh.
            </div>
        </div>

        {{-- Workbench 1: Burp Suite 8 Menu Lengkap --}}
        <div x-show="activeWorkbench === 'burpsuite'">
            @include('simulasi.partials.burp-workbench')
        </div>

        {{-- Workbench 2: Terminal CLI + PoC --}}
        <div x-show="activeWorkbench === 'terminal'" x-cloak>
            @include('simulasi.partials.terminal-workbench')
        </div>

        {{-- Workbench 3: Tab Browser Website --}}
        <div x-show="activeWorkbench === 'browser'" x-cloak>
            @include('simulasi.partials.browser-workbench')
        </div>
    </section>

    {{-- ===== ANALISIS DAMPAK & REKOMENDASI MITIGASI (MUNCUL SAAT >= 1 TAHAP SELESAI) ===== --}}
    <section x-show="completedSteps.length > 0 && summary" x-cloak class="space-y-5 pt-4">
        <div class="flex flex-wrap items-center justify-between gap-3">
            <h2 class="text-base font-bold m-0" style="color:var(--rs-text)"
                x-text="completedSteps.length >= stagePlan.length ? 'Analisis Lengkap &amp; Mitigasi Akhir' : ('Ringkasan Progres Sementara (' + completedSteps.length + '/' + stagePlan.length + ' Tahap)')"></h2>

            <div class="flex flex-wrap items-center gap-2">
                <button type="button"
                        x-show="nextPendingStep() !== null"
                        :disabled="isRunningStep"
                        @click="runStep(nextPendingStep())"
                        class="btn-primary px-4 py-2 min-h-[42px] text-xs font-semibold cursor-pointer">
                    <span x-text="'Lanjut ke Tahap ' + nextPendingStep() + ' →'"></span>
                </button>
            </div>
        </div>

        <div class="rs-panel p-5 sm:p-6 space-y-5">
            <div>
                <div class="text-xs font-semibold mb-1.5" style="color:var(--rs-text-3)">Ringkasan Simulasi</div>
                <p class="text-sm leading-relaxed m-0" style="color:var(--rs-text)" x-text="summary?.ringkasan_simulasi"></p>
            </div>

            <div class="p-4 rounded-xl border" style="background:var(--rs-danger-bg);border-color:var(--rs-danger-border);">
                <div class="text-xs font-semibold mb-1.5" style="color:var(--rs-danger)">Analisis Dampak Potensial</div>
                <p class="text-sm leading-relaxed m-0" style="color:var(--rs-text)" x-text="summary?.analisis_dampak"></p>
            </div>

            <div class="grid grid-cols-1 sm:grid-cols-2 gap-3">
                <div class="p-3.5 rounded-xl border" style="background:var(--rs-surface-2);border-color:var(--rs-border);">
                    <div class="text-xs mb-1" style="color:var(--rs-text-3)">Vektor Serangan Utama</div>
                    <div class="text-sm font-semibold" style="color:var(--rs-sev-high)" x-text="summary?.vektor_serangan_utama || '-'"></div>
                </div>
                <div class="p-3.5 rounded-xl border" style="background:var(--rs-surface-2);border-color:var(--rs-border);">
                    <div class="text-xs mb-1" style="color:var(--rs-text-3)">Tingkat Kesulitan Eksploitasi</div>
                    <div class="text-sm font-bold uppercase" style="color:var(--rs-text)" x-text="(summary?.tingkat_kesulitan || 'sedang').replace('_', ' ')"></div>
                </div>
            </div>

            <div>
                <div class="text-xs font-semibold mb-2.5" style="color:var(--rs-text-3)">Rekomendasi Mitigasi</div>
                <div class="space-y-2">
                    <template x-for="(rek, ri) in (summary?.rekomendasi_mitigasi || [])" :key="'mit-'+ri">
                        <div class="flex items-start gap-3 p-3 rounded-xl border"
                             style="background:var(--rs-surface-2);border-color:var(--rs-border-subtle);">
                            <span class="w-5 h-5 rounded-full flex items-center justify-center text-[11px] font-bold shrink-0 mt-0.5"
                                  style="background:var(--rs-surface-3);color:var(--rs-text);"
                                  x-text="ri + 1"></span>
                            <span class="text-sm leading-relaxed" style="color:var(--rs-text-2)" x-text="rek"></span>
                        </div>
                    </template>
                </div>
            </div>
        </div>
    </section>

</div>
@endsection

@push('scripts')
<style>
.custom-scrollbar::-webkit-scrollbar { width: 5px; height: 5px; }
.custom-scrollbar::-webkit-scrollbar-track { background: transparent; }
.custom-scrollbar::-webkit-scrollbar-thumb { background: var(--rs-border-strong); border-radius: 999px; }
</style>

<script>
@php
    $simBootPayload = [
        'scanId'         => $scan->id,
        'simulasiId'     => $simulasi->id,
        'targetUrl'      => $scan->target ?: ($scan->nama_file ?: 'https://target.redsim.local'),
        'targetHost'     => parse_url((string) ($scan->target ?? ''), PHP_URL_HOST) ?: ($scan->nama_file ?: 'target.local'),
        'stagePlan'      => $stagePlan,
        'initialBurp'    => $initialBurpState,
        'savedSteps'     => $savedState['steps'] ?? new \stdClass(),
        'completedSteps' => $savedState['completed_steps'] ?? [],
        'summary'        => $savedState['summary'] ?? null,
    ];
@endphp
window.__RS_SIM_INIT__ = @json($simBootPayload);

function simulasiWorkbench() {
    const boot = window.__RS_SIM_INIT__ || {};

    return {
        scanId: boot.scanId,
        simulasiId: boot.simulasiId,
        targetUrl: boot.targetUrl,
        targetHost: boot.targetHost,
        csrfToken: document.querySelector('meta[name="csrf-token"]')?.content ?? '',

        stagePlan: Array.isArray(boot.stagePlan) ? boot.stagePlan : [],
        stepsMap: (boot.savedSteps && !Array.isArray(boot.savedSteps)) ? { ...boot.savedSteps } : {},
        completedSteps: Array.isArray(boot.completedSteps) ? [...boot.completedSteps] : [],
        summary: boot.summary || null,
        burp: boot.initialBurp || {},

        activeStep: 1,
        runningStepNumber: null,
        isRunningStep: false,
        isRepeaterSending: false,
        isError: false,
        pesanError: '',

        activeWorkbench: 'burpsuite',
        activeBurpTab: 'target',
        activeBurpSubTab: {
            target: 'sitemap',
            proxy: 'http_history',
            intruder: 'results',
            repeater: 'repeater',
            decoder: 'decoder',
            comparer: 'comparer',
            logger: 'log',
            organizer: 'saved',
        },

        burpToolTabs: [
            { id: 'target', label: 'Target' },
            { id: 'proxy', label: 'Proxy' },
            { id: 'intruder', label: 'Intruder' },
            { id: 'repeater', label: 'Repeater' },
            { id: 'decoder', label: 'Decoder' },
            { id: 'comparer', label: 'Comparer' },
            { id: 'logger', label: 'Logger' },
            { id: 'organizer', label: 'Organizer' },
        ],

        burpSearch: { target: '', proxy: '', logger: '' },
        selectedSitemapIdx: 0,
        selectedProxyIdx: 0,
        selectedIntruderIdx: 0,
        activeRepeaterIdx: 0,
        selectedLoggerIdx: 0,
        selectedOrganizerIdx: 0,

        proxyReqFormat: 'pretty',
        proxyResFormat: 'pretty',
        repeaterReqFormat: 'pretty',
        repeaterResFormat: 'pretty',
        decoderInMode: 'text',
        decoderOutMode: 'text',
        decoderActionLabel: 'READY',
        comparerMode: 'words',
        loggerToolFilter: 'all',
        terminalCopied: false,

        init() {
            if (this.completedSteps.length > 0) {
                const lastDone = Math.max(...this.completedSteps);
                this.activeStep = lastDone;
                this.syncRecommendedTool(this.activeStageData());
            } else if (this.stagePlan.length > 0) {
                this.activeStep = 1;
                this.syncRecommendedTool(this.stagePlan[0]);
            }
        },

        isStepDone(num) {
            return this.completedSteps.includes(Number(num)) && !!this.stepsMap[String(num)];
        },

        nextPendingStep() {
            for (const p of this.stagePlan) {
                if (!this.isStepDone(p.nomor)) {
                    return p.nomor;
                }
            }
            return null;
        },

        activeStageData() {
            return this.stepsMap[String(this.activeStep)] || null;
        },

        currentPlanStage() {
            return this.stagePlan.find(p => Number(p.nomor) === Number(this.activeStep)) || this.stagePlan[0] || null;
        },

        recommendedToolForActive() {
            const st = this.activeStageData() || this.currentPlanStage();
            return st?.tool_utama || 'burpsuite';
        },

        syncRecommendedTool(stageObj) {
            if (!stageObj) return;
            if (stageObj.tool_utama === 'browser') {
                this.activeWorkbench = 'browser';
            } else if (stageObj.tool_utama === 'terminal') {
                this.activeWorkbench = 'terminal';
            } else {
                this.activeWorkbench = 'burpsuite';
            }
            const bt = stageObj.burp_tab_utama || stageObj.burp_tab;
            if (bt && this.burpToolTabs.some(t => t.id === bt)) {
                this.activeBurpTab = bt;
            }
        },

        selectOrRunStage(num) {
            const targetStep = Number(num);
            if (this.isStepDone(targetStep)) {
                this.activeStep = targetStep;
                this.syncRecommendedTool(this.activeStageData());
                return;
            }
            if (targetStep === this.nextPendingStep()) {
                this.runStep(targetStep);
                return;
            }
            // Select preview so user sees what stage does
            this.activeStep = targetStep;
            this.syncRecommendedTool(this.currentPlanStage());
        },

        async runStep(stepNum, regenerate = false) {
            if (window.rsRequireAiConfig && !window.rsRequireAiConfig('Simulasi Serangan AI')) {
                return;
            }
            const n = Number(stepNum);
            if (!n || this.isRunningStep) return;

            this.activeStep = n;
            this.runningStepNumber = n;
            this.isRunningStep = true;
            this.isError = false;
            this.pesanError = '';

            try {
                const res = await fetch(`/simulasi/${this.scanId}/${this.simulasiId}/run-step`, {
                    method: 'POST',
                    headers: {
                        'X-CSRF-TOKEN': this.csrfToken,
                        'Accept': 'application/json',
                        'Content-Type': 'application/json',
                    },
                    body: JSON.stringify({ step: n, regenerate: !!regenerate }),
                });

                const json = await res.json();
                if (!res.ok || !json.sukses || !json.stage) {
                    throw new Error(json.pesan ?? 'Gagal menghasilkan simulasi tahap ini.');
                }

                this.stepsMap[String(n)] = json.stage;
                this.burp = json.burp_state || this.burp;
                this.summary = json.summary || this.summary;
                this.completedSteps = Array.isArray(json.completed_steps) ? json.completed_steps : this.completedSteps;
                this.activeStep = n;
                this.syncRecommendedTool(json.stage);
            } catch (err) {
                this.isError = true;
                this.pesanError = err?.message || 'Terjadi kesalahan saat menjalankan tahap simulasi.';
            } finally {
                this.isRunningStep = false;
                this.runningStepNumber = null;
            }
        },

        async resetSimulasi() {
            try {
                const res = await fetch(`/simulasi/${this.scanId}/${this.simulasiId}/reset`, {
                    method: 'POST',
                    headers: {
                        'X-CSRF-TOKEN': this.csrfToken,
                        'Accept': 'application/json',
                    },
                });
                const json = await res.json();
                if (json.sukses) {
                    this.stepsMap = {};
                    this.completedSteps = [];
                    this.summary = null;
                    this.burp = json.burp_state || this.burp;
                    this.activeStep = 1;
                    this.isError = false;
                    this.pesanError = '';
                    this.syncRecommendedTool(this.stagePlan[0]);
                }
            } catch (e) {}
        },

        async sendRepeaterRequest() {
            if (window.rsRequireAiConfig && !window.rsRequireAiConfig('Burp Repeater Simulator')) {
                return;
            }
            const tab = this.activeRepeater();
            if (!tab || this.isRepeaterSending) return;

            this.isRepeaterSending = true;
            try {
                const res = await fetch(`/simulasi/${this.scanId}/${this.simulasiId}/repeater-send`, {
                    method: 'POST',
                    headers: {
                        'X-CSRF-TOKEN': this.csrfToken,
                        'Accept': 'application/json',
                        'Content-Type': 'application/json',
                    },
                    body: JSON.stringify({
                        request_raw: tab.request_raw,
                        target_host: tab.target_host,
                    }),
                });
                const json = await res.json();
                if (!res.ok || !json.sukses) {
                    throw new Error(json.pesan ?? 'Gagal mensimulasikan request Repeater.');
                }
                tab.response_raw = json.response_raw;
                tab.status_text = json.status_text;
                tab.duration_ms = json.duration_ms;
                tab.bytes = json.bytes;
                tab.note = json.note;
                if (json.log_entry && Array.isArray(this.burp.logger)) {
                    this.burp.logger.unshift(json.log_entry);
                }
            } catch (err) {
                alert(err?.message || 'Gagal menjalankan Repeater Send.');
            } finally {
                this.isRepeaterSending = false;
            }
        },

        buildPdfPayloadJson() {
            const orderedSteps = [];
            for (const p of this.stagePlan) {
                const st = this.stepsMap[String(p.nomor)];
                if (st) orderedSteps.push(st);
            }
            return JSON.stringify({
                langkah_simulasi: orderedSteps,
                ringkasan_simulasi: this.summary?.ringkasan_simulasi ?? '',
                analisis_dampak: this.summary?.analisis_dampak ?? '',
                vektor_serangan_utama: this.summary?.vektor_serangan_utama ?? '',
                tingkat_kesulitan: this.summary?.tingkat_kesulitan ?? 'sedang',
                rekomendasi_mitigasi: this.summary?.rekomendasi_mitigasi ?? [],
            });
        },

        stageCardStyle(num) {
            const done = this.isStepDone(num);
            const viewing = Number(this.activeStep) === Number(num);
            const next = this.nextPendingStep() === Number(num);

            if (viewing && done) {
                return 'background:var(--rs-surface-2);border-color:var(--rs-success);box-shadow:0 0 0 1px var(--rs-success);';
            }
            if (viewing && next) {
                return 'background:var(--rs-surface-2);border-color:var(--rs-red-500);box-shadow:0 0 0 1px var(--rs-red-500);';
            }
            if (done) {
                return 'background:var(--rs-surface-1);border-color:var(--rs-success-border);';
            }
            if (next) {
                return 'background:var(--rs-surface-2);border-color:var(--rs-border-strong);';
            }
            return 'background:var(--rs-surface-1);border-color:var(--rs-border-subtle);opacity:0.78;';
        },

        stageBadgeStyle(num) {
            const done = this.isStepDone(num);
            const next = this.nextPendingStep() === Number(num);
            if (done) return 'background:var(--rs-success);color:#ffffff;';
            if (next) return 'background:var(--rs-red-500);color:#ffffff;';
            return 'background:var(--rs-surface-3);color:var(--rs-text-3);';
        },

        toolShortLabel(plan) {
            if (plan.tool_utama === 'browser') return 'Tab Browser';
            if (plan.tool_utama === 'terminal') return 'Terminal CLI';
            const bt = plan.burp_tab ? (plan.burp_tab.charAt(0).toUpperCase() + plan.burp_tab.slice(1)) : 'Target';
            return 'Burp · ' + bt;
        },

        // === BURP WORKBENCH HELPERS ===
        selectBurpTab(id) {
            this.activeBurpTab = id;
        },

        getSubTabs(tabId) {
            switch (tabId) {
                case 'target':
                    return [
                        { id: 'sitemap', label: 'Site map' },
                        { id: 'scope', label: 'Scope' },
                        { id: 'issues', label: 'Issue definitions' },
                    ];
                case 'proxy':
                    return [
                        { id: 'http_history', label: 'HTTP history' },
                        { id: 'intercept', label: 'Intercept' },
                        { id: 'websockets', label: 'WebSockets history' },
                        { id: 'match_replace', label: 'Match and replace' },
                        { id: 'settings', label: 'Proxy settings' },
                    ];
                case 'intruder':
                    return [{ id: 'results', label: 'Results' }];
                case 'comparer':
                    return [{ id: 'comparer', label: 'Comparison' }];
                case 'logger':
                    return [{ id: 'log', label: 'HTTP log' }];
                case 'organizer':
                    return [{ id: 'saved', label: 'Saved items' }];
                default:
                    return [];
            }
        },

        getBurpTabCount(tabId) {
            switch (tabId) {
                case 'target': return (this.burp.sitemap || []).length;
                case 'proxy': return (this.burp.proxy_history || []).length;
                case 'intruder': return (this.burp.intruder?.cases || []).length;
                case 'repeater': return (this.burp.repeater_tabs || []).length;
                case 'logger': return (this.burp.logger || []).length;
                case 'organizer': return (this.burp.organizer || []).length;
                default: return 0;
            }
        },

        statusChipStyle(code) {
            const c = Number(code || 200);
            if (c >= 200 && c < 300) return 'background:var(--rs-success-bg);color:var(--rs-success);';
            if (c >= 300 && c < 400) return 'background:var(--rs-info-bg);color:var(--rs-info);';
            if (c >= 400 && c < 500) return 'background:var(--rs-warning-bg);color:var(--rs-warning);';
            return 'background:var(--rs-danger-bg);color:var(--rs-danger);';
        },

        filteredSitemap() {
            const list = this.burp.sitemap || [];
            const q = (this.burpSearch.target || '').toLowerCase().trim();
            if (!q) return list;
            return list.filter(n => (n.path + ' ' + n.note).toLowerCase().includes(q));
        },

        selectedSitemapNode() {
            const list = this.filteredSitemap();
            return list[this.selectedSitemapIdx] || list[0] || null;
        },

        buildRequestFromNode(node) {
            const method = node?.method || 'GET';
            const path = node?.path || '/';
            const host = this.burp.host || this.targetHost;
            return `${method} ${path} HTTP/2\nHost: ${host}\nUser-Agent: Mozilla/5.0 (RedSim Security Auditor)\nAccept: text/html,application/json\nConnection: close`;
        },

        buildResponseFromNode(node) {
            const st = node?.status || 200;
            const mime = node?.mime || 'HTML';
            const note = node?.note || 'Endpoint dipetakan dari hasil pemindaian';
            return `HTTP/2 ${st} ${st === 200 ? 'OK' : (st === 404 ? 'Not Found' : 'Response')}\nContent-Type: ${mime}\nX-RedSim-Sitemap-Note: ${note}\n\n<!-- ${note} -->`;
        },

        filteredProxyHistory() {
            const list = this.burp.proxy_history || [];
            const q = (this.burpSearch.proxy || '').toLowerCase().trim();
            if (!q) return list;
            return list.filter(i => (i.url + ' ' + i.method + ' ' + i.host + ' ' + i.status).toLowerCase().includes(q));
        },

        selectedProxyItem() {
            const list = this.filteredProxyHistory();
            return list[this.selectedProxyIdx] || list[0] || null;
        },

        selectedIntruderCase() {
            const list = this.burp.intruder?.cases || [];
            return list[this.selectedIntruderIdx] || list[0] || null;
        },

        activeRepeater() {
            const tabs = this.burp.repeater_tabs || [];
            return tabs[this.activeRepeaterIdx] || tabs[0] || null;
        },

        addRepeaterTab() {
            if (!Array.isArray(this.burp.repeater_tabs)) this.burp.repeater_tabs = [];
            const num = this.burp.repeater_tabs.length + 1;
            const cur = this.activeRepeater();
            this.burp.repeater_tabs.push({
                id: num,
                title: `${num}  Tab Baru`,
                target_host: cur?.target_host || `${this.targetHost}:443`,
                status_text: '200 OK',
                duration_ms: 0,
                bytes: 0,
                request_raw: cur?.request_raw || `GET / HTTP/2\nHost: ${this.targetHost}`,
                response_raw: 'Klik "Send (Simulasi)" untuk menguji request ini via AI.',
                note: 'Tab Repeater baru',
            });
            this.activeRepeaterIdx = this.burp.repeater_tabs.length - 1;
        },

        sendHttpToRepeater(item) {
            if (!item) return;
            this.sendRawToRepeater(item.request_raw, item.response_raw, item.url);
        },

        sendRawToRepeater(reqRaw, resRaw = '', pathHint = '/custom') {
            if (!Array.isArray(this.burp.repeater_tabs)) this.burp.repeater_tabs = [];
            const num = this.burp.repeater_tabs.length + 1;
            this.burp.repeater_tabs.unshift({
                id: num,
                title: `${num}  ${(pathHint || '/').slice(0, 22)}`,
                target_host: `${this.burp.host || this.targetHost}:${this.burp.port || 443}`,
                status_text: '200 OK',
                duration_ms: 95,
                bytes: (resRaw || '').length,
                request_raw: reqRaw || '',
                response_raw: resRaw || 'Siap dikirim lewat Send (Simulasi).',
                note: 'Dikirim dari Proxy ke Repeater',
            });
            this.activeRepeaterIdx = 0;
            this.activeBurpTab = 'repeater';
        },

        currentRepeaterAsEntry() {
            const tab = this.activeRepeater();
            if (!tab) return null;
            const m = (tab.request_raw || '').match(/^([A-Z]+)\s+(\S+)/);
            return {
                tool: 'Repeater',
                method: m ? m[1] : 'GET',
                url: m ? m[2] : '/',
                status: this.parseStatusCode(tab.status_text),
                request_raw: tab.request_raw,
                response_raw: tab.response_raw,
                note: tab.note,
            };
        },

        sendHttpToComparer(item, side = 'b') {
            if (!item) return;
            if (!this.burp.comparer) this.burp.comparer = { pair_a: {}, pair_b: {} };
            const targetKey = side === 'a' ? 'pair_a' : 'pair_b';
            this.burp.comparer[targetKey] = {
                label: side === 'a' ? 'A · Baseline' : 'B · Uji / Follow-up',
                source: item.tool || 'Proxy',
                description: `${item.method || 'GET'} ${item.url || '/'}`,
                captured: item.time || 'Baru saja',
                raw: item.response_raw || item.request_raw || '',
            };
            this.activeBurpTab = 'comparer';
        },

        saveHttpToOrganizer(item) {
            if (!item) return;
            if (!Array.isArray(this.burp.organizer)) this.burp.organizer = [];
            this.burp.organizer.unshift({
                id: this.burp.organizer.length + 1,
                source: item.tool || 'Proxy',
                method: item.method || 'GET',
                url: item.url || '/',
                status: item.status || 200,
                review_status: 'Follow-up',
                comment: item.note || 'Disimpan dari ' + (item.tool || 'Proxy'),
                note: item.note || 'Bukti transaksi HTTP disimpan oleh analis.',
                time: new Date().toTimeString().slice(0, 8),
                request_raw: item.request_raw || '',
                response_raw: item.response_raw || '',
            });
            this.selectedOrganizerIdx = 0;
            this.activeBurpTab = 'organizer';
        },

        parseStatusCode(txt) {
            const m = String(txt || '200').match(/\b(\d{3})\b/);
            return m ? Number(m[1]) : 200;
        },

        inspectRepeater() {
            const req = this.activeRepeater()?.request_raw || '';
            const lines = req.split('\n').filter(Boolean);
            const first = (lines[0] || 'GET / HTTP/2').split(/\s+/);
            const fullPath = first[1] || '/';
            const [pathOnly, qs] = fullPath.split('?');
            const params = [];
            if (qs) {
                qs.split('&').forEach(pair => {
                    const [k, v = ''] = pair.split('=');
                    if (k) params.push({ k, v });
                });
            }
            const headers = [];
            for (let i = 1; i < lines.length; i++) {
                if (lines[i].trim() === '') break;
                if (lines[i].includes(':')) headers.push(lines[i].trim());
            }
            return {
                method: first[0] || 'GET',
                protocol: (this.burp.scheme || 'https').toUpperCase(),
                path: pathOnly || '/',
                params,
                reqHeaders: headers,
            };
        },

        splitLines(str) {
            return String(str || '').split('\n');
        },

        formatBodyIfPretty(raw, pretty) {
            const s = String(raw || '');
            if (!pretty) return s;
            const splitIdx = s.indexOf('\n\n');
            if (splitIdx === -1) return s;
            const head = s.slice(0, splitIdx);
            const body = s.slice(splitIdx + 2).trim();
            if (body.startsWith('{') || body.startsWith('[')) {
                try {
                    return head + '\n\n' + JSON.stringify(JSON.parse(body), null, 2);
                } catch (e) {}
            }
            return s;
        },

        toHexDump(str) {
            const s = String(str || '').slice(0, 600);
            let out = '';
            for (let i = 0; i < s.length; i += 16) {
                const slice = s.slice(i, i + 16);
                const hex = Array.from(slice).map(c => c.charCodeAt(0).toString(16).padStart(2, '0')).join(' ');
                const ascii = Array.from(slice).map(c => (c.charCodeAt(0) >= 32 && c.charCodeAt(0) <= 126) ? c : '.').join('');
                out += `${i.toString(16).padStart(6, '0')}  ${hex.padEnd(47, ' ')}  |${ascii}|\n`;
            }
            return out || '000000  (kosong)';
        },

        // === DECODER LIVE JS ===
        decoderReset() {
            if (!this.burp.decoder) this.burp.decoder = { input: '', decoded: '' };
            this.burp.decoder.input = '';
            this.burp.decoder.decoded = '';
            this.decoderActionLabel = 'RESET';
        },

        decoderRun(op) {
            const inp = String(this.burp.decoder?.input || '');
            try {
                if (op === 'b64_dec') {
                    this.burp.decoder.decoded = decodeURIComponent(escape(atob(inp.trim().replace(/-/g, '+').replace(/_/g, '/'))));
                    this.decoderActionLabel = 'BASE64 → TEXT';
                } else if (op === 'b64_enc') {
                    this.burp.decoder.decoded = btoa(unescape(encodeURIComponent(inp)));
                    this.decoderActionLabel = 'TEXT → BASE64';
                } else if (op === 'url_dec') {
                    this.burp.decoder.decoded = decodeURIComponent(inp);
                    this.decoderActionLabel = 'URL → TEXT';
                } else if (op === 'url_enc') {
                    this.burp.decoder.decoded = encodeURIComponent(inp);
                    this.decoderActionLabel = 'TEXT → URL';
                } else if (op === 'hex_enc') {
                    this.burp.decoder.decoded = Array.from(inp).map(c => c.charCodeAt(0).toString(16).padStart(2, '0')).join('');
                    this.decoderActionLabel = 'TEXT → HEX';
                } else if (op === 'hex_dec') {
                    const clean = inp.replace(/\s+/g, '');
                    let res = '';
                    for (let i = 0; i < clean.length; i += 2) res += String.fromCharCode(parseInt(clean.substr(i, 2), 16));
                    this.burp.decoder.decoded = res;
                    this.decoderActionLabel = 'HEX → TEXT';
                } else if (op === 'html_dec') {
                    const el = document.createElement('textarea');
                    el.innerHTML = inp;
                    this.burp.decoder.decoded = el.value;
                    this.decoderActionLabel = 'HTML → TEXT';
                }
            } catch (e) {
                this.burp.decoder.decoded = '[Gagal memproses format input: ' + e.message + ']';
                this.decoderActionLabel = 'ERROR';
            }
        },

        decoderSmart() {
            const inp = String(this.burp.decoder?.input || '').trim();
            if (inp.split('.').length === 3 && inp.startsWith('eyJ')) {
                try {
                    const parts = inp.split('.');
                    const h = atob(parts[0].replace(/-/g, '+').replace(/_/g, '/'));
                    const p = atob(parts[1].replace(/-/g, '+').replace(/_/g, '/'));
                    this.burp.decoder.decoded = `JWT Header:\n${h}\n\nJWT Payload:\n${p}`;
                    this.decoderActionLabel = 'JWT SMART DECODE';
                    return;
                } catch (e) {}
            }
            if (/%[0-9A-Fa-f]{2}/.test(inp)) {
                this.decoderRun('url_dec');
                return;
            }
            if (/^[A-Za-z0-9+/=_-]{8,}$/.test(inp)) {
                this.decoderRun('b64_dec');
                return;
            }
            this.burp.decoder.decoded = inp;
            this.decoderActionLabel = 'PLAIN TEXT';
        },

        async decoderHashSha256() {
            const inp = String(this.burp.decoder?.input || '');
            if (window.crypto && window.crypto.subtle) {
                const buf = new TextEncoder().encode(inp);
                const digest = await window.crypto.subtle.digest('SHA-256', buf);
                const hex = Array.from(new Uint8Array(digest)).map(b => b.toString(16).padStart(2, '0')).join('');
                this.burp.decoder.decoded = hex;
                this.decoderActionLabel = 'SHA-256';
            }
        },

        // === COMPARER LIVE DIFF ===
        computeComparerRows() {
            const rawA = this.comparerMode === 'bytes'
                ? this.toHexDump(this.burp.comparer?.pair_a?.raw || '')
                : String(this.burp.comparer?.pair_a?.raw || '');
            const rawB = this.comparerMode === 'bytes'
                ? this.toHexDump(this.burp.comparer?.pair_b?.raw || '')
                : String(this.burp.comparer?.pair_b?.raw || '');

            const linesA = rawA.split('\n');
            const linesB = rawB.split('\n');
            const max = Math.max(linesA.length, linesB.length);
            const rows = [];
            for (let i = 0; i < max; i++) {
                const a = linesA[i] ?? '';
                const b = linesB[i] ?? '';
                rows.push({ a, b, diff: a !== b });
            }
            return rows;
        },

        computeDiffStats() {
            const rows = this.computeComparerRows();
            return { changed: rows.filter(r => r.diff).length, total: rows.length };
        },

        // === LOGGER & ORGANIZER ===
        filteredLogger() {
            const list = this.burp.logger || [];
            const q = (this.burpSearch.logger || '').toLowerCase().trim();
            return list.filter(item => {
                if (this.loggerToolFilter !== 'all' && item.tool !== this.loggerToolFilter) return false;
                if (!q) return true;
                return (item.url + ' ' + item.method + ' ' + (item.note || '') + ' ' + item.tool).toLowerCase().includes(q);
            });
        },

        selectedLoggerEntry() {
            const list = this.filteredLogger();
            return list[this.selectedLoggerIdx] || list[0] || null;
        },

        selectedOrganizerItem() {
            const list = this.burp.organizer || [];
            return list[this.selectedOrganizerIdx] || list[0] || null;
        },

        // === TERMINAL & BROWSER HELPERS ===
        terminalLineStyle(tipe) {
            switch (tipe) {
                case 'success': return 'color:#3fb950;';
                case 'error':   return 'color:#f85149;';
                case 'warning': return 'color:#d29922;';
                case 'info':    return 'color:#58a6ff;';
                default:        return 'color:#d1d5db;';
            }
        },

        copyTerminalCommands(stage) {
            if (!stage || !Array.isArray(stage.baris_terminal)) return;
            const cmds = stage.baris_terminal
                .filter(b => b.tipe === 'command')
                .map(b => b.teks)
                .join('\n');
            if (!cmds) return;
            navigator.clipboard?.writeText(cmds).then(() => {
                this.terminalCopied = true;
                setTimeout(() => { this.terminalCopied = false; }, 1800);
            });
        },

        activeBrowser() {
            return this.activeStageData()?.browser_preview || {
                url: this.targetUrl,
                tab_title: this.currentPlanStage()?.judul || 'Tab Website Target',
                status_label: 'Siap Disimulasikan',
                page_heading: 'Halaman Target',
                page_html_summary: 'Jalankan tahap ini untuk melihat simulasi sisi klien & tampilan browser.',
                injected_payload: '',
                alert_triggered: false,
                alert_text: '',
                response_note: 'Belum dijalankan.',
            };
        },
    };
}
</script>
@endpush
