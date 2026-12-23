@extends('layouts.app')

@section('title', 'Monitoring Kualitas AI & RAG — Admin RedSim')
@section('breadcrumb', 'Admin / Monitoring Kualitas AI & RAG')
@section('header', 'Monitoring Kualitas AI & RAG')
@section('subheader', 'Pantau relevansi chunk Dual-RAG, cakupan referensi keamanan, tingkat keberhasilan analisis AI, dan waktu respons')

@section('content')
@php
    $successTone = \App\Support\RsUi::getScoreTone($finishedCount + $failedCount > 0 ? $successRate : null);
    $simTone     = \App\Support\RsUi::getScoreTone($avgRagSimilarityPct > 0 ? $avgRagSimilarityPct : null);
    $formatDur   = function (?float $sec): string {
        if ($sec === null) return '—';
        if ($sec < 60) return number_format($sec, 1, ',', '.') . ' dtk';
        $m = floor($sec / 60);
        $s = round($sec - ($m * 60));
        return "{$m} mnt {$s} dtk";
    };
@endphp

<div class="w-full max-w-7xl mx-auto pb-16 space-y-6 min-w-0">

    {{-- ===== STRIP METRIK UTAMA DALAM SATU PANEL TERPADU ===== --}}
    <div class="rs-panel p-5 sm:p-6 min-w-0">
        <div class="flex items-start sm:items-center justify-between flex-wrap gap-3 pb-4 mb-5" style="border-bottom:1px solid var(--rs-border-subtle);">
            <div class="min-w-0">
                <h2 class="text-sm font-semibold m-0" style="color:var(--rs-text);">Ringkasan Performa Lapisan AI + Dual-RAG</h2>
                <p class="text-xs mt-0.5 m-0" style="color:var(--rs-text-3);">
                    Diukur dari {{ number_format($totalAiScans) }} pemindaian berbasis AI dan {{ number_format($totalTemuan) }} temuan terverifikasi CVSS v3.1
                </p>
            </div>
            <a href="{{ route('admin.benchmark.csv') }}"
               class="inline-flex items-center gap-1.5 text-xs font-medium px-3 py-2 rounded-md no-underline shrink-0"
               style="background:var(--rs-surface-2);border:1px solid var(--rs-border);color:var(--rs-text);min-height:38px;">
                <svg class="w-3.5 h-3.5 shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4 16v1a3 3 0 003 3h10a3 3 0 003-3v-1m-4-4l-4 4m0 0l-4-4m4 4V4"/>
                </svg>
                <span>Ekspor CSV Monitoring</span>
            </a>
        </div>

        <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-5">
            {{-- 1. Tingkat Keberhasilan Analisis AI --}}
            <div class="min-w-0 space-y-1.5">
                <div class="text-xs font-medium" style="color:var(--rs-text-3);">Tingkat keberhasilan AI</div>
                <div class="text-3xl font-bold rs-tabular leading-tight" style="color:{{ $successTone['color'] }};">
                    {{ ($finishedCount + $failedCount) > 0 ? number_format($successRate, 1, ',', '.') . '%' : '—' }}
                </div>
                <div class="text-xs flex items-center gap-1.5 flex-wrap" style="color:var(--rs-text-2);">
                    <span>{{ number_format($finishedCount) }} selesai</span>
                    <span style="color:var(--rs-text-3);">/</span>
                    <span style="color:{{ $failedCount > 0 ? 'var(--rs-danger)' : 'var(--rs-success)' }};">{{ number_format($failedCount) }} gagal</span>
                </div>
                @if($quotaFailedCount > 0)
                    <div class="text-[11px]" style="color:var(--rs-warning);">{{ $quotaFailedCount }} kegagalan akibat batas kuota API AI</div>
                @endif
            </div>

            {{-- 2. Rata-rata Skor Relevansi Chunk RAG --}}
            <div class="min-w-0 space-y-1.5 sm:pl-4 sm:border-l" style="border-color:var(--rs-border-subtle);">
                <div class="text-xs font-medium" style="color:var(--rs-text-3);">Rata-rata relevansi chunk RAG</div>
                <div class="text-3xl font-bold rs-tabular leading-tight" style="color:{{ $simTone['color'] }};">
                    {{ $avgRagSimilarityPct > 0 ? number_format($avgRagSimilarityPct, 1, ',', '.') . '%' : '—' }}
                </div>
                <div class="text-xs flex items-center gap-1.5" style="color:{{ $simTone['color'] }};">
                    {!! \App\Support\RsUi::renderIcon($simTone['icon'], 12) !!}
                    <span>{{ $avgRagSimilarityPct > 0 ? $simTone['label'] . ' · Cosine + BM25' : 'Belum ada data skor RAG' }}</span>
                </div>
            </div>

            {{-- 3. Referensi RAG Terpakai per Pemindaian --}}
            <div class="min-w-0 space-y-1.5 lg:pl-4 lg:border-l" style="border-color:var(--rs-border-subtle);">
                <div class="text-xs font-medium" style="color:var(--rs-text-3);">Referensi RAG / pemindaian</div>
                <div class="text-3xl font-bold rs-tabular leading-tight" style="color:var(--rs-text);">
                    {{ number_format($avgRagChunksPerScan, 1, ',', '.') }}
                    <span class="text-sm font-normal" style="color:var(--rs-text-3);">chunk</span>
                </div>
                <div class="text-xs" style="color:var(--rs-text-2);">
                    {{ number_format($totalChunksUsed) }} total chunk · cakupan {{ number_format($ragCoverageRate, 1, ',', '.') }}%
                </div>
            </div>

            {{-- 4. Waktu Respons Analisis --}}
            <div class="min-w-0 space-y-1.5 sm:pl-4 sm:border-l" style="border-color:var(--rs-border-subtle);">
                <div class="text-xs font-medium" style="color:var(--rs-text-3);">Waktu respons rata-rata</div>
                <div class="text-3xl font-bold rs-tabular leading-tight" style="color:var(--rs-text);">
                    {{ $formatDur($avgResponseSec) }}
                </div>
                <div class="text-xs rs-tabular" style="color:var(--rs-text-3);">
                    Median: <span style="color:var(--rs-text-2);">{{ $formatDur($medianResponseSec) }}</span>
                    · P90: <span style="color:var(--rs-text-2);">{{ $formatDur($p90ResponseSec) }}</span>
                </div>
            </div>
        </div>
    </div>

    {{-- ===== DISTRIBUSI SUMBER RAG + SEBARAN CVSS v3.1 ===== --}}
    <div class="grid grid-cols-1 lg:grid-cols-2 gap-6">

        {{-- Sebaran Sumber Pengetahuan RAG --}}
        <div class="rs-panel p-5 sm:p-6 min-w-0">
            <div class="mb-5">
                <h3 class="text-sm font-semibold m-0" style="color:var(--rs-text);">Distribusi Sumber Pengetahuan RAG</h3>
                <p class="text-xs mt-0.5 m-0" style="color:var(--rs-text-3);">Jumlah pemakaian chunk keamanan per dataset referensi (NVD, OWASP, CWE, CAPEC, ATT&amp;CK, CISA KEV)</p>
            </div>

            @if($sourceDistribution->isNotEmpty())
                @php $maxSrc = max(1, (int) $sourceDistribution->max('count')); @endphp
                <div class="space-y-3.5">
                    @foreach($sourceDistribution as $idx => $src)
                        @php $pct = round(($src['count'] / $maxSrc) * 100); @endphp
                        <div>
                            <div class="flex items-center justify-between gap-2 text-xs mb-1.5">
                                <span class="font-medium" style="color:var(--rs-text);">{{ $src['label'] }}</span>
                                <span class="font-mono rs-tabular" style="color:var(--rs-text-2);">{{ number_format($src['count']) }} chunk</span>
                            </div>
                            <div class="h-2 rounded-full overflow-hidden" style="background:var(--rs-surface-3);">
                                <div class="h-full rounded-full"
                                     style="width:{{ $pct }}%;background:{{ $idx === 0 ? 'var(--rs-red-400)' : 'var(--rs-text-2)' }};"></div>
                            </div>
                        </div>
                    @endforeach
                </div>
            @else
                <div class="text-center py-8 text-xs rounded-lg" style="background:var(--rs-surface-2);color:var(--rs-text-3);">
                    Belum ada catatan referensi chunk RAG pada pemindaian tersimpan.
                </div>
            @endif
        </div>

        {{-- Distribusi Temuan Menurut Skala FIRST CVSS v3.1 --}}
        <div class="rs-panel p-5 sm:p-6 min-w-0">
            <div class="flex items-start justify-between flex-wrap gap-2 mb-5">
                <div>
                    <h3 class="text-sm font-semibold m-0" style="color:var(--rs-text);">Distribusi Temuan (Standar FIRST CVSS v3.1)</h3>
                    <p class="text-xs mt-0.5 m-0" style="color:var(--rs-text-3);">
                        Rata-rata CVSS: <strong class="font-mono" style="color:var(--rs-text);">{{ $avgCvssScore !== null ? number_format($avgCvssScore, 1) . '/10.0' : '—' }}</strong>
                        · Rujukan CWE/CVE: <strong class="font-mono" style="color:var(--rs-text);">{{ number_format($refGroundedPct, 1, ',', '.') }}%</strong>
                    </p>
                </div>
            </div>

            @php $maxCvssCount = max(1, collect($cvssDist)->max('count')); @endphp
            <div class="space-y-3.5">
                @foreach($cvssDist as $bucket)
                    @php
                        $tone = \App\Support\RsUi::getSeverityTone($bucket['tone']);
                        $pct  = round(($bucket['count'] / $maxCvssCount) * 100);
                    @endphp
                    <div>
                        <div class="flex items-center justify-between gap-2 text-xs mb-1.5">
                            <span class="inline-flex items-center gap-1.5 font-medium" style="color:var(--rs-text);">
                                <span style="color:{{ $tone['color'] }};">{!! \App\Support\RsUi::renderIcon($tone['icon'], 12) !!}</span>
                                <span>{{ $bucket['label'] }}</span>
                            </span>
                            <span class="font-mono rs-tabular" style="color:var(--rs-text-2);">{{ number_format($bucket['count']) }} temuan</span>
                        </div>
                        <div class="h-2 rounded-full overflow-hidden" style="background:var(--rs-surface-3);">
                            <div class="h-full rounded-full" style="width:{{ $pct }}%;background:{{ $tone['color'] }};"></div>
                        </div>
                    </div>
                @endforeach
            </div>
        </div>
    </div>

    {{-- ===== TREN KUALITAS 7 HARI TERAKHIR ===== --}}
    <div class="rs-panel p-5 sm:p-6 min-w-0">
        <div class="flex items-center justify-between flex-wrap gap-2 mb-5">
            <div>
                <h3 class="text-sm font-semibold m-0" style="color:var(--rs-text);">Tren Keberhasilan &amp; Relevansi RAG — 7 Hari Terakhir</h3>
                <p class="text-xs mt-0.5 m-0" style="color:var(--rs-text-3);">Persentase pemindaian AI yang selesai normal per hari beserta skor relevansi RAG rata-rata</p>
            </div>
        </div>

        @if(collect($trend)->sum('total') > 0)
            <div class="flex items-end gap-2 sm:gap-3 h-40">
                @foreach($trend as $day)
                    @php
                        $rate   = $day['success_rate'];
                        $height = $rate !== null ? max(8, $rate) : 6;
                        $barCol = $rate === null
                            ? 'var(--rs-surface-3)'
                            : ($rate >= 85 ? 'var(--rs-success)' : ($rate >= 60 ? 'var(--rs-warning)' : 'var(--rs-danger)'));
                    @endphp
                    <div class="flex-1 flex flex-col items-center gap-1.5 min-w-0">
                        <div class="text-[11px] font-mono rs-tabular" style="color:var(--rs-text-2);">
                            {{ $rate !== null ? round($rate) . '%' : '—' }}
                        </div>
                        <div class="w-full rounded-t-md"
                             style="height:{{ $height }}%;background:{{ $barCol }};"
                             title="{{ $day['label'] }}: {{ $day['selesai'] }} selesai, {{ $day['gagal'] }} gagal{{ $day['avg_sim_pct'] !== null ? ' · Relevansi RAG ' . $day['avg_sim_pct'] . '%' : '' }}"></div>
                        <div class="text-[11px] font-mono" style="color:var(--rs-text-3);">{{ $day['label'] }}</div>
                        <div class="text-[10px] font-mono" style="color:var(--rs-text-3);">
                            {{ $day['avg_sim_pct'] !== null ? 'RAG ' . round($day['avg_sim_pct']) . '%' : $day['total'] . ' scan' }}
                        </div>
                    </div>
                @endforeach
            </div>
        @else
            <div class="text-center py-8 text-xs rounded-lg" style="background:var(--rs-surface-2);color:var(--rs-text-3);">
                Belum ada pemindaian AI dalam 7 hari terakhir.
            </div>
        @endif
    </div>

    {{-- ===== PERFORMA PER MODEL AI ===== --}}
    <div class="rs-panel p-5 sm:p-6 min-w-0">
        <div class="mb-4">
            <h3 class="text-sm font-semibold m-0" style="color:var(--rs-text);">Performa per Model AI</h3>
            <p class="text-xs mt-0.5 m-0" style="color:var(--rs-text-3);">Perbandingan tingkat keberhasilan, pemakaian chunk RAG, dan durasi respons berdasarkan model yang digunakan</p>
        </div>

        @if($modelStats->isNotEmpty())
            {{-- Desktop Table --}}
            <div class="hidden md:block overflow-x-auto">
                <table class="w-full text-xs border-collapse">
                    <thead>
                        <tr style="border-bottom:1px solid var(--rs-border);color:var(--rs-text-3);">
                            <th class="text-left py-2.5 pr-3 font-medium">Model AI</th>
                            <th class="text-right py-2.5 px-3 font-medium">Total Scan</th>
                            <th class="text-right py-2.5 px-3 font-medium">Keberhasilan</th>
                            <th class="text-right py-2.5 px-3 font-medium">Rata-rata Chunk</th>
                            <th class="text-right py-2.5 px-3 font-medium">Relevansi RAG</th>
                            <th class="text-right py-2.5 pl-3 font-medium">Waktu Respons</th>
                        </tr>
                    </thead>
                    <tbody>
                        @foreach($modelStats as $m)
                            @php $mTone = \App\Support\RsUi::getScoreTone($m['success_rate']); @endphp
                            <tr style="border-bottom:1px solid var(--rs-border-subtle);">
                                <td class="py-2.5 pr-3 font-mono font-medium" style="color:var(--rs-text);">{{ $m['model'] }}</td>
                                <td class="py-2.5 px-3 text-right rs-tabular" style="color:var(--rs-text-2);">{{ number_format($m['total']) }}</td>
                                <td class="py-2.5 px-3 text-right rs-tabular font-medium" style="color:{{ $mTone['color'] }};">
                                    {{ number_format($m['success_rate'], 1, ',', '.') }}% ({{ $m['selesai'] }}/{{ $m['selesai'] + $m['gagal'] }})
                                </td>
                                <td class="py-2.5 px-3 text-right rs-tabular font-mono" style="color:var(--rs-text-2);">{{ number_format($m['avg_chunks'], 1, ',', '.') }}</td>
                                <td class="py-2.5 px-3 text-right rs-tabular font-mono" style="color:var(--rs-text-2);">
                                    {{ $m['avg_sim_pct'] !== null ? number_format($m['avg_sim_pct'], 1, ',', '.') . '%' : '—' }}
                                </td>
                                <td class="py-2.5 pl-3 text-right rs-tabular font-mono" style="color:var(--rs-text-2);">{{ $formatDur($m['avg_response_s']) }}</td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>

            {{-- Mobile Cards --}}
            <div class="md:hidden space-y-2.5">
                @foreach($modelStats as $m)
                    @php $mTone = \App\Support\RsUi::getScoreTone($m['success_rate']); @endphp
                    <div class="p-3.5 rounded-lg space-y-2" style="background:var(--rs-surface-2);border:1px solid var(--rs-border-subtle);">
                        <div class="flex items-center justify-between gap-2">
                            <span class="font-mono text-xs font-semibold truncate" style="color:var(--rs-text);">{{ $m['model'] }}</span>
                            <span class="text-xs font-semibold rs-tabular shrink-0" style="color:{{ $mTone['color'] }};">{{ number_format($m['success_rate'], 1, ',', '.') }}%</span>
                        </div>
                        <div class="flex flex-wrap gap-x-4 gap-y-1 text-xs" style="color:var(--rs-text-3);">
                            <span>Scan: <strong style="color:var(--rs-text-2);">{{ $m['total'] }}</strong></span>
                            <span>RAG: <strong style="color:var(--rs-text-2);">{{ number_format($m['avg_chunks'], 1, ',', '.') }} chunk</strong></span>
                            <span>Respons: <strong style="color:var(--rs-text-2);">{{ $formatDur($m['avg_response_s']) }}</strong></span>
                        </div>
                    </div>
                @endforeach
            </div>
        @else
            <div class="text-center py-6 text-xs" style="color:var(--rs-text-3);">Belum ada riwayat eksekusi model AI.</div>
        @endif
    </div>

    {{-- ===== PEMINDAIAN TERBARU (AUDIT RAG & WAKTU RESPONS) ===== --}}
    <div class="rs-panel p-5 sm:p-6 min-w-0">
        <div class="mb-4">
            <h3 class="text-sm font-semibold m-0" style="color:var(--rs-text);">Pemindaian AI Terbaru</h3>
            <p class="text-xs mt-0.5 m-0" style="color:var(--rs-text-3);">8 eksekusi analisis terakhir beserta penggunaan referensi RAG dan durasi penyelesaian</p>
        </div>

        @if($recentScans->isNotEmpty())
            <div class="space-y-2.5">
                @foreach($recentScans as $row)
                    @php
                        $s      = $row['scan'];
                        $stTone = \App\Support\RsUi::getStatusTone($s->status);
                    @endphp
                    <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-3 p-3.5 rounded-lg"
                         style="background:var(--rs-surface-2);border:1px solid var(--rs-border-subtle);">
                        <div class="min-w-0 space-y-1">
                            <div class="flex items-center flex-wrap gap-2">
                                <span class="inline-flex items-center gap-1 px-2 py-0.5 rounded text-[11px] font-medium"
                                      style="background:{{ $stTone['bg'] }};border:1px solid {{ $stTone['border'] }};color:{{ $stTone['color'] }};">
                                    {!! \App\Support\RsUi::renderIcon($stTone['icon'], 11) !!}
                                    <span>{{ $s->status_label }}</span>
                                </span>
                                <span class="text-xs font-semibold truncate" style="color:var(--rs-text);">{{ $s->target ?? $s->nama_file ?? 'Tanpa target' }}</span>
                            </div>
                            <div class="flex flex-wrap items-center gap-x-3 gap-y-1 text-[11px]" style="color:var(--rs-text-3);">
                                <span class="font-mono">{{ $s->model_ai ?: 'Default AI' }}</span>
                                <span>RAG: <strong class="font-mono" style="color:var(--rs-text-2);">{{ $row['chunks_used'] }} chunk</strong>{{ $row['avg_sim_pct'] !== null ? ' (' . $row['avg_sim_pct'] . '%)' : '' }}</span>
                                <span>Durasi: <strong class="font-mono" style="color:var(--rs-text-2);">{{ $formatDur($row['duration_sec']) }}</strong></span>
                                <span>Temuan: <strong class="font-mono" style="color:var(--rs-text-2);">{{ $s->temuan_count }}</strong></span>
                            </div>
                        </div>

                        <a href="{{ route('analisis.hasil', $s->id) }}"
                           class="inline-flex items-center justify-center text-xs font-medium px-3 py-1.5 rounded-md no-underline shrink-0"
                           style="background:var(--rs-surface-1);border:1px solid var(--rs-border);color:var(--rs-text-2);min-height:34px;">
                            Lihat detail
                        </a>
                    </div>
                @endforeach
            </div>
        @else
            <div class="text-center py-6 text-xs" style="color:var(--rs-text-3);">Belum ada pemindaian AI tersimpan.</div>
        @endif
    </div>

</div>
@endsection
