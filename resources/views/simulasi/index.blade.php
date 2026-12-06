@extends('layouts.app')

@section('title', 'Simulasi Serangan — RedSim')
@section('header', 'Simulasi Serangan (Red Team)')
@section('subheader', 'Target: ' . ($scan->target ?? $scan->nama_file))

@section('content')
<div class="w-full max-w-[1440px] mx-auto space-y-6 pb-12">

    {{-- Header Navigasi --}}
    <div class="flex flex-wrap items-center justify-between gap-3">
        <a href="{{ route('laporan.detail', $scan->id) }}"
           class="inline-flex items-center gap-2 text-sm font-medium no-underline transition-colors"
           style="color:var(--rs-text-2)">
            <svg class="w-4 h-4 shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M10 19l-7-7m0 0l7-7m-7 7h18"/>
            </svg>
            <span>Kembali ke Laporan Analisis</span>
        </a>

        <div class="flex flex-wrap items-center gap-2 text-xs" style="color:var(--rs-text-3)">
            <span>Total Temuan: <strong style="color:var(--rs-text)">{{ $scan->temuan->count() }}</strong></span>
            <span>·</span>
            <span>Skenario Simulasi: <strong style="color:var(--rs-text)">{{ $scan->simulasiSerangan->count() }}</strong></span>
        </div>
    </div>

    {{-- Info Ringkas (Netral Kontras Dark & Light) --}}
    <div class="rs-panel p-5 sm:p-6">
        <div class="flex items-start gap-4">
            <div class="w-10 h-10 rounded-xl shrink-0 flex items-center justify-center"
                 style="background:var(--rs-surface-2);border:1px solid var(--rs-border);color:var(--rs-red-400);">
                <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.75" d="M13 10V3L4 14h7v7l9-11h-7z"/>
                </svg>
            </div>
            <div class="min-w-0 flex-1">
                <h2 class="text-lg font-semibold mb-1.5" style="color:var(--rs-text)">
                    Ruang Simulasi Serangan Bertahap (1 Temuan = 1 Skenario)
                </h2>
                <p class="text-sm leading-relaxed" style="color:var(--rs-text-2)">
                    Setiap temuan yang ditemukan pada target <span class="font-mono" style="color:var(--rs-text)">{{ $scan->target ?? $scan->nama_file }}</span> kini memiliki skenario simulasinya masing-masing. Di dalam simulasi, setiap tahap dijalankan <strong>satu per satu atas kendali Anda</strong> (1 request AI per tahap) dengan tampilan <strong>Burp Suite Workbench, Terminal CLI, dan Tab Browser</strong> berskala penuh.
                </p>

                @if($scan->simulasiSerangan->isEmpty())
                <div class="mt-4 inline-flex items-center gap-2 px-3 py-2 rounded-lg text-xs font-medium"
                     style="background:var(--rs-success-bg);color:var(--rs-success);border:1px solid var(--rs-success-border);">
                    <svg class="w-4 h-4 shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 12l2 2 4-4m6 2a9 9 0 11-18 0 9 9 0 0118 0z"/>
                    </svg>
                    <span>Tidak ada temuan kerentanan yang memerlukan simulasi serangan. Sistem relatif aman.</span>
                </div>
                @endif
            </div>
        </div>
    </div>

    {{-- Grid Skenario (1-to-1 per Temuan) --}}
    @if($scan->simulasiSerangan->isNotEmpty())
    <div class="grid grid-cols-1 lg:grid-cols-2 gap-4">
        @foreach($scan->simulasiSerangan as $index => $sim)
        @php
            $t = $sim->temuan;
            $savedSteps = is_array($sim->tahapan_state['completed_steps'] ?? null)
                ? count($sim->tahapan_state['completed_steps'])
                : 0;
            $planCount = count(\App\Services\SimulasiScenarioEnsureService::buildStagePlan($sim, $scan));
        @endphp
        <a href="{{ route('simulasi.show', [$scan->id, $sim->id]) }}"
           class="rs-panel group flex flex-col justify-between gap-4 no-underline transition-colors hover:border-[var(--rs-border-strong)]"
           style="padding: 20px;">

            <div class="space-y-3 min-w-0">
                <div class="flex items-start justify-between gap-3">
                    <div class="flex items-start gap-3 min-w-0">
                        <div class="w-8 h-8 rounded-lg flex items-center justify-center shrink-0 text-xs font-mono font-semibold"
                             style="background:var(--rs-surface-2);border:1px solid var(--rs-border);color:var(--rs-text-2)">
                            #{{ $index + 1 }}
                        </div>
                        <div class="min-w-0">
                            <h3 class="text-base font-semibold leading-snug break-words" style="color:var(--rs-text)">
                                {{ $sim->nama_skenario }}
                            </h3>
                            <p class="text-xs mt-1" style="color:var(--rs-text-3)">
                                Profil: {{ str_replace('_', ' ', ucfirst($sim->profil_penyerang ?? 'oportunistik')) }}
                            </p>
                        </div>
                    </div>

                    @if($savedSteps > 0)
                        <span class="shrink-0 px-2.5 py-1 rounded-md text-xs font-medium"
                              style="background:var(--rs-success-bg);color:var(--rs-success);border:1px solid var(--rs-success-border);">
                            {{ $savedSteps }}/{{ $planCount }} Tahap
                        </span>
                    @else
                        <span class="shrink-0 px-2.5 py-1 rounded-md text-xs font-medium"
                              style="background:var(--rs-surface-2);color:var(--rs-text-3);border:1px solid var(--rs-border);">
                            Siap Dijalankan
                        </span>
                    @endif
                </div>

                {{-- Badge Temuan Terkait --}}
                @if($t)
                <div class="p-2.5 rounded-lg flex flex-wrap items-center gap-2 text-xs"
                     style="background:var(--rs-surface-2);border:1px solid var(--rs-border-subtle);">
                    <x-rs-severity-chip :severity="$t->tingkat_keparahan" />
                    <span class="font-medium truncate min-w-0 flex-1" style="color:var(--rs-text)">{{ $t->judul }}</span>
                    @if($t->cwe_id)
                        <span class="font-mono text-[11px] px-1.5 py-0.5 rounded"
                              style="background:var(--rs-surface-3);color:var(--rs-text-2);border:1px solid var(--rs-border);">
                            {{ $t->cwe_id }}
                        </span>
                    @endif
                </div>
                @endif

                <p class="text-sm leading-relaxed line-clamp-3" style="color:var(--rs-text-2);overflow-wrap:anywhere;">
                    {{ $sim->narasi_eksekutif }}
                </p>

                @if(is_array($sim->fase_attck) && count($sim->fase_attck) > 0)
                <div class="flex flex-wrap gap-1.5">
                    @foreach(array_slice($sim->fase_attck, 0, 3) as $fase)
                    <span class="px-2 py-0.5 rounded text-[11px] font-mono"
                          style="background:var(--rs-surface-2);color:var(--rs-text-3);border:1px solid var(--rs-border-subtle);">
                        {{ $fase }}
                    </span>
                    @endforeach
                </div>
                @endif
            </div>

            <div class="pt-3 border-t flex items-center justify-between gap-3" style="border-color:var(--rs-border-subtle);">
                <div class="flex gap-4 text-xs">
                    <div>
                        <span style="color:var(--rs-text-3)">Kemungkinan: </span>
                        <span class="font-semibold rs-tabular"
                              style="color:{{ ($sim->skor_kemungkinan ?? 0) >= 7 ? 'var(--rs-sev-high)' : 'var(--rs-text)' }}">
                            {{ $sim->skor_kemungkinan }}/10
                        </span>
                    </div>
                    <div>
                        <span style="color:var(--rs-text-3)">Dampak: </span>
                        <span class="font-semibold rs-tabular"
                              style="color:{{ ($sim->skor_dampak ?? 0) >= 7 ? 'var(--rs-sev-critical)' : 'var(--rs-text)' }}">
                            {{ $sim->skor_dampak }}/10
                        </span>
                    </div>
                </div>

                <span class="inline-flex items-center gap-1.5 text-xs font-semibold" style="color:var(--rs-red-400)">
                    <span>{{ $savedSteps > 0 ? 'Buka & Lanjutkan' : 'Masuk ke Simulasi' }}</span>
                    <svg class="w-4 h-4 shrink-0 group-hover:translate-x-0.5 transition-transform" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 5l7 7-7 7"/>
                    </svg>
                </span>
            </div>
        </a>
        @endforeach
    </div>
    @endif

</div>
@endsection
