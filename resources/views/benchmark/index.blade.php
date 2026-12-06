@extends('layouts.app')

@section('title', 'Benchmark Riset — RedSim')
@section('header', 'Benchmark Riset')
@section('subheader', 'Evaluasi empiris inter-rater LLM + RAG vs Ensemble ML (Random Forest 40% + XGBoost 60% · 150.444 NVD CVE)')

@section('content')
<div class="max-w-7xl mx-auto pb-16 space-y-6 min-w-0">

    {{-- ===== TOP KPI CARDS (Token semantik RsUi — Mode Gelap & Terang) ===== --}}
    @php
        $agreeTone = \App\Support\RsUi::getScoreTone($agreementRate);
        $confTone  = \App\Support\RsUi::getScoreTone($avgMlConfidence);
    @endphp
    <div class="grid grid-cols-2 lg:grid-cols-4 gap-3 sm:gap-4">
        {{-- Agreement Rate + Cohen's Kappa --}}
        <div class="rs-panel p-4 sm:p-5 min-w-0">
            <div class="text-xs font-medium mb-1" style="color:var(--rs-text-3)">Agreement Rate</div>
            <div class="text-2xl sm:text-3xl font-black rs-tabular mb-1" style="color:{{ $agreeTone['color'] }}">
                {{ $agreementRate }}%
            </div>
            <div class="text-xs flex items-center gap-1 flex-wrap" style="color:{{ $agreeTone['color'] }}">
                {!! \App\Support\RsUi::renderIcon($agreeTone['icon'], 12) !!}
                <span>{{ $agreeTone['label'] }} · LLM &amp; ML setuju</span>
            </div>
            @if($cohenKappa !== null)
            <div class="mt-2 inline-flex items-center gap-1.5 px-2 py-0.5 rounded-md text-[11px] font-mono"
                 style="background:var(--rs-surface-2);border:1px solid var(--rs-border);color:var(--rs-text-2);"
                 title="Cohen's Kappa mengukur reliabilitas kesepakatan di atas peluang kebetulan">
                <span>&kappa; = {{ number_format($cohenKappa, 3) }}</span>
                <span style="color:var(--rs-text-3);font-family:var(--rs-font-sans);">({{ $kappaLabel }})</span>
            </div>
            @endif
            <div class="mt-3 h-1.5 rounded-full overflow-hidden" style="background:var(--rs-surface-3)">
                <div class="h-full rounded-full" style="width:{{ $agreementRate }}%;background:{{ $agreeTone['color'] }}"></div>
            </div>
        </div>

        {{-- Total Diprediksi ML --}}
        <div class="rs-panel p-4 sm:p-5 min-w-0">
            <div class="text-xs font-medium mb-1" style="color:var(--rs-text-3)">Prediksi ML Aktif</div>
            <div class="text-2xl sm:text-3xl font-black rs-tabular mb-1" style="color:var(--rs-text)">{{ number_format($totalMlPrediksi) }}</div>
            <div class="text-xs" style="color:var(--rs-text-3)">dari {{ number_format($totalTemuan) }} total temuan</div>
            <div class="mt-3 h-1.5 rounded-full overflow-hidden" style="background:var(--rs-surface-3)">
                @php $pct = $totalTemuan > 0 ? round(($totalMlPrediksi / $totalTemuan) * 100) : 0; @endphp
                <div class="h-full rounded-full" style="width:{{ $pct }}%;background:var(--rs-text-2)"></div>
            </div>
        </div>

        {{-- Avg ML Confidence --}}
        <div class="rs-panel p-4 sm:p-5 min-w-0">
            <div class="text-xs font-medium mb-1" style="color:var(--rs-text-3)">Rata-rata ML Confidence</div>
            <div class="text-2xl sm:text-3xl font-black rs-tabular mb-1" style="color:{{ $confTone['color'] }}">{{ $avgMlConfidence }}%</div>
            <div class="text-xs" style="color:var(--rs-text-3)">probabilitas keyakinan Ensemble ML</div>
            <div class="mt-3 h-1.5 rounded-full overflow-hidden" style="background:var(--rs-surface-3)">
                <div class="h-full rounded-full" style="width:{{ $avgMlConfidence }}%;background:{{ $confTone['color'] }}"></div>
            </div>
        </div>

        {{-- Total Scan & Export CSV --}}
        <div class="rs-panel p-4 sm:p-5 min-w-0">
            <div class="text-xs font-medium mb-1" style="color:var(--rs-text-3)">Total Scan Selesai</div>
            <div class="text-2xl sm:text-3xl font-black rs-tabular mb-1" style="color:var(--rs-text)">{{ number_format($totalScans) }}</div>
            <div class="text-xs" style="color:var(--rs-text-3)">{{ number_format($totalCompared) }} temuan dibandingkan</div>
            <div class="mt-3">
                <a href="{{ route('admin.benchmark.csv') }}"
                   class="inline-flex items-center gap-1.5 text-xs font-semibold px-2.5 py-1.5 rounded-lg transition-colors"
                   style="background:var(--rs-surface-2);border:1px solid var(--rs-border);color:var(--rs-text);text-decoration:none;">
                    <svg class="w-3.5 h-3.5 shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4 16v1a3 3 0 003 3h10a3 3 0 003-3v-1m-4-4l-4 4m0 0l-4-4m4 4V4"/>
                    </svg>
                    <span>Export CSV Riset</span>
                </a>
            </div>
        </div>
    </div>

    {{-- ===== SYSTEM INFO ===== --}}
    <div class="rs-panel p-4 sm:p-5 flex items-start gap-3">
        <div class="mt-0.5 shrink-0" style="color:var(--rs-info);">
            <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M13 16h-1v-4h-1m1-4h.01M21 12a9 9 0 11-18 0 9 9 0 0118 0z"/>
            </svg>
        </div>
        <div class="min-w-0">
            <div class="text-sm font-semibold mb-1" style="color:var(--rs-text);">Ensemble ML: Random Forest (40%) + XGBoost (60%) — 150.444 sampel NVD CVE 2022–2026</div>
            <div class="text-xs leading-relaxed" style="color:var(--rs-text-2);">
                Dilatih pada dataset NVD CVE (120.355 latih &amp; 30.089 uji, SMOTE) menggunakan 47 fitur bergaya CVSS dengan metode <em>Weighted Soft Voting</em>. Ekstraksi fitur kini berjalan <strong>independen tanpa membaca label LLM</strong> agar perbandingan kesepakatan (<em>inter-rater agreement</em>) dan nilai Cohen's Kappa tetap objektif.
            </div>
        </div>
    </div>

    {{-- ===== DISTRIBUSI SEVERITY + AGREEMENT MATRIX ===== --}}
    <div class="grid grid-cols-1 lg:grid-cols-2 gap-6">

        {{-- Bar Chart: Distribusi --}}
        <div class="rs-panel p-5 sm:p-6 min-w-0">
            <div class="flex items-center justify-between flex-wrap gap-2 mb-5">
                <div>
                    <div class="text-sm font-bold" style="color:var(--rs-text);">Distribusi Prediksi Severity</div>
                    <div class="text-xs mt-0.5" style="color:var(--rs-text-3);">LLM + RAG vs Ensemble ML (RF + XGBoost)</div>
                </div>
                <div class="flex items-center gap-3 text-xs" style="color:var(--rs-text-2);">
                    <span class="flex items-center gap-1.5"><span class="w-2.5 h-2.5 rounded-sm inline-block" style="background:var(--rs-info);"></span>LLM</span>
                    <span class="flex items-center gap-1.5"><span class="w-2.5 h-2.5 rounded-sm inline-block" style="background:var(--rs-success);"></span>ML</span>
                </div>
            </div>

            @php
                $maxVal = max(array_merge(array_values($llmDist), array_values($mlDist), [1]));
            @endphp

            <div class="space-y-4">
                @foreach($sevOrder as $sev)
                    @php
                        $lv = $llmDist[$sev] ?? 0;
                        $mv = $mlDist[$sev] ?? 0;
                        $lp = round(($lv / $maxVal) * 100);
                        $mp = round(($mv / $maxVal) * 100);
                    @endphp
                    <div>
                        <div class="flex items-center justify-between text-xs mb-1.5">
                            <span class="font-mono font-semibold" style="color:var(--rs-text);">{{ $sev }}</span>
                            <span class="rs-tabular" style="color:var(--rs-text-3);">LLM: {{ $lv }} · ML: {{ $mv }}</span>
                        </div>
                        <div class="space-y-1">
                            <div class="h-2 rounded-full overflow-hidden" style="background:var(--rs-surface-3);">
                                <div class="h-full rounded-full transition-all" style="width: {{ $lp }}%;background:var(--rs-info);"></div>
                            </div>
                            <div class="h-2 rounded-full overflow-hidden" style="background:var(--rs-surface-3);">
                                <div class="h-full rounded-full transition-all" style="width: {{ $mp }}%;background:var(--rs-success);"></div>
                            </div>
                        </div>
                    </div>
                @endforeach
            </div>
        </div>

        {{-- Agreement Matrix (Inter-Rater LLM vs ML) --}}
        <div class="rs-panel p-5 sm:p-6 min-w-0">
            <div class="mb-5">
                <div class="text-sm font-bold" style="color:var(--rs-text);">Agreement Matrix (LLM vs ML)</div>
                <div class="text-xs mt-0.5" style="color:var(--rs-text-3);">Baris = Penilaian LLM, Kolom = Prediksi Ensemble ML</div>
            </div>

            @php
                $matMax = 1;
                foreach($confusionMatrix as $row) {
                    foreach($row as $val) {
                        $matMax = max($matMax, $val);
                    }
                }
                $matColors = [
                    'CRITICAL' => 'var(--rs-sev-critical)',
                    'HIGH'     => 'var(--rs-sev-high)',
                    'MEDIUM'   => 'var(--rs-sev-medium)',
                    'LOW'      => 'var(--rs-sev-low)',
                ];
            @endphp

            <div class="overflow-x-auto">
                <table class="w-full text-xs">
                    <thead>
                        <tr>
                            <th class="text-left pb-2 pr-2 text-[11px] font-medium" style="color:var(--rs-text-3);">LLM &darr; / ML &rarr;</th>
                            @foreach($labels as $col)
                                <th class="text-center pb-2 font-mono text-[11px] font-semibold" style="color: {{ $matColors[$col] ?? 'var(--rs-text-3)' }}">{{ substr($col, 0, 4) }}</th>
                            @endforeach
                        </tr>
                    </thead>
                    <tbody>
                        @foreach($labels as $row)
                        <tr>
                            <td class="pr-2 py-1.5 font-mono text-[11px] font-semibold" style="color: {{ $matColors[$row] ?? 'var(--rs-text-3)' }}">{{ substr($row, 0, 4) }}</td>
                            @foreach($labels as $col)
                                @php
                                    $val = $confusionMatrix[$row][$col] ?? 0;
                                    $isDiag = $row === $col;
                                    $intensity = $matMax > 0 ? $val / $matMax : 0;
                                    $alpha = $val > 0 ? max(0.18, round($intensity * 0.65, 2)) : 0;
                                @endphp
                                <td class="text-center py-1.5 px-1">
                                    <div class="rounded-md py-1.5 px-2 text-xs font-bold rs-tabular min-w-[36px] inline-block"
                                         style="background: {{ $val > 0 ? 'rgba(' . ($isDiag ? '16,185,129' : '220,38,38') . ', ' . $alpha . ')' : 'var(--rs-surface-2)' }};
                                                border: 1px solid {{ $isDiag ? 'var(--rs-success-border)' : 'var(--rs-border-subtle)' }};
                                                color: {{ $val > 0 ? 'var(--rs-text)' : 'var(--rs-text-3)' }};">
                                        {{ $val }}
                                    </div>
                                </td>
                            @endforeach
                        </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
            <div class="mt-3 text-[11px] flex items-center gap-2" style="color:var(--rs-text-3);">
                <span class="w-3 h-3 rounded-sm inline-block shrink-0" style="background:var(--rs-success-bg);border:1px solid var(--rs-success-border);"></span>
                <span>Sel diagonal hijau menunjukkan kedua model sepakat pada kelas keparahan yang sama.</span>
            </div>
        </div>
    </div>

    {{-- ===== TREND 7 HARI ===== --}}
    <div class="rs-panel p-5 sm:p-6 min-w-0">
        <div class="flex items-center justify-between flex-wrap gap-2 mb-6">
            <div>
                <div class="text-sm font-bold" style="color:var(--rs-text);">Tren Agreement Rate — 7 Hari Terakhir</div>
                <div class="text-xs mt-0.5" style="color:var(--rs-text-3);">Persentase kesepakatan prediksi LLM dan Ensemble ML per hari</div>
            </div>
        </div>

        @if(collect($trend)->sum('total') > 0)
            <div class="flex items-end gap-2 h-36">
                @foreach($trend as $day)
                    @php
                        $rate = $day['rate'];
                        $height = $rate !== null ? max(6, $rate) : 6;
                        $barColor = $rate === null ? 'var(--rs-surface-3)' : ($rate >= 80 ? 'var(--rs-success)' : ($rate >= 60 ? 'var(--rs-warning)' : 'var(--rs-sev-high)'));
                    @endphp
                    <div class="flex-1 flex flex-col items-center gap-1 min-w-0">
                        <div class="text-[10px] font-mono rs-tabular" style="color:var(--rs-text-2)">
                            {{ $rate !== null ? $rate.'%' : '-' }}
                        </div>
                        <div class="w-full rounded-t-md transition-all relative group"
                             style="height: {{ $height }}%;background: {{ $barColor }};"
                             title="{{ $day['agree'] }}/{{ $day['total'] }} temuan sepakat pada {{ $day['label'] }}">
                        </div>
                        <div class="text-[10px] font-mono" style="color:var(--rs-text-3)">{{ $day['label'] }}</div>
                    </div>
                @endforeach
            </div>
        @else
            <div class="text-center py-8 text-sm" style="color:var(--rs-text-3);">
                Belum ada data prediksi ML dalam 7 hari terakhir. Jalankan pemindaian baru untuk mengumpulkan data benchmark.
            </div>
        @endif
    </div>

    {{-- ===== BOTTOM ROW: Tipe Differ (Ternormalisasi) + Recent Scans ===== --}}
    <div class="grid grid-cols-1 lg:grid-cols-2 gap-6">

        {{-- Tipe temuan paling sering differ --}}
        <div class="rs-panel p-5 sm:p-6 min-w-0">
            <div class="text-sm font-bold mb-1" style="color:var(--rs-text);">Top Kategori Temuan yang Berbeda</div>
            <div class="text-xs mb-5" style="color:var(--rs-text-3);">Tipe temuan dengan perbedaan penilaian LLM vs ML (setelah normalisasi bahasa)</div>

            @if($differByType->isNotEmpty())
                @php $maxDiffer = $differByType->max('total'); @endphp
                <div class="space-y-3.5">
                    @foreach($differByType as $item)
                        <div>
                            <div class="flex items-center justify-between gap-2 text-xs mb-1">
                                <span class="font-medium capitalize truncate" style="color:var(--rs-text);">{{ str_replace('_', ' ', $item->tipe) }}</span>
                                <span class="font-semibold rs-tabular shrink-0" style="color:var(--rs-sev-high);">
                                    {{ $item->total }}/{{ $item->total_tipe }} beda ({{ $item->differ_pct }}%)
                                </span>
                            </div>
                            <div class="h-1.5 rounded-full overflow-hidden" style="background:var(--rs-surface-3);">
                                <div class="h-full rounded-full"
                                     style="width: {{ $maxDiffer > 0 ? round(($item->total / $maxDiffer) * 100) : 0 }}%;background:var(--rs-sev-high);"></div>
                            </div>
                        </div>
                    @endforeach
                </div>
            @else
                <div class="text-center py-6 text-xs" style="color:var(--rs-text-3);">
                    Belum ada perbedaan prediksi — seluruh penilaian LLM dan ML sepakat, atau belum ada data ML.
                </div>
            @endif
        </div>

        {{-- Scan terbaru dengan ML --}}
        <div class="rs-panel p-5 sm:p-6 min-w-0">
            <div class="text-sm font-bold mb-1" style="color:var(--rs-text);">Scan Terbaru dengan Validasi ML</div>
            <div class="text-xs mb-5" style="color:var(--rs-text-3);">5 pemindaian terakhir yang dinilai bersama oleh LLM dan Ensemble ML</div>

            @if($recentScans->isNotEmpty())
                <div class="space-y-2.5">
                    @foreach($recentScans as $item)
                        @php
                            $scan = $item['scan'];
                            $ap   = $item['agreement_pct'];
                            $apTone = \App\Support\RsUi::getScoreTone($ap);
                        @endphp
                        <div class="flex items-center gap-3 p-3 rounded-xl" style="background:var(--rs-surface-2);border:1px solid var(--rs-border-subtle);">
                            <div class="w-10 h-10 rounded-lg flex items-center justify-center text-xs font-bold rs-tabular shrink-0"
                                 style="background:{{ $apTone['bg'] }};border:1px solid {{ $apTone['border'] }};color:{{ $apTone['color'] }};">
                                {{ $ap }}%
                            </div>
                            <div class="flex-1 min-w-0">
                                <div class="text-xs font-semibold truncate" style="color:var(--rs-text);">{{ $scan->target }}</div>
                                <div class="text-[11px] mt-0.5" style="color:var(--rs-text-3);">
                                    {{ $item['agree'] }}/{{ $item['total_ml'] }} sepakat · Confidence {{ $item['avg_conf'] }}%
                                </div>
                            </div>
                            <a href="{{ route('analisis.hasil', $scan->id) }}"
                               class="text-xs font-medium shrink-0 px-2.5 py-1.5 rounded-lg"
                               style="background:var(--rs-surface-1);border:1px solid var(--rs-border);color:var(--rs-text-2);text-decoration:none;">
                                Detail
                            </a>
                        </div>
                    @endforeach
                </div>
            @else
                <div class="text-center py-6 text-xs" style="color:var(--rs-text-3);">
                    Belum ada pemindaian dengan data validasi ML.
                </div>
            @endif
        </div>
    </div>

    {{-- ===== CATATAN METODOLOGI RISET ===== --}}
    <div class="rs-panel p-5 sm:p-6">
        <div class="flex items-start gap-3.5">
            <div class="w-9 h-9 rounded-xl flex items-center justify-center shrink-0"
                 style="background:var(--rs-info-bg);border:1px solid var(--rs-info-border);color:var(--rs-info);">
                <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.8" d="M12 14l9-5-9-5-9 5 9 5zm0 0l6.16-3.422a12.083 12.083 0 01.665 6.479A11.952 11.952 0 0012 20.055a11.952 11.952 0 00-6.824-2.998 12.078 12.078 0 01.665-6.479L12 14zm-4 6v-7.5"/>
                </svg>
            </div>
            <div class="min-w-0">
                <div class="text-sm font-semibold mb-2" style="color:var(--rs-text);">Catatan Metodologi Evaluasi Empiris</div>
                <div class="text-xs space-y-1.5 leading-relaxed" style="color:var(--rs-text-2);">
                    <p><strong style="color:var(--rs-text);">Inter-Rater Agreement:</strong> Agreement Rate ({{ $agreementRate }}%) dan Cohen's Kappa ({{ $cohenKappa !== null ? number_format($cohenKappa, 3) : '—' }}) mengukur konsistensi kesepakatan antara LLM+RAG dan Ensemble ML yang bekerja secara independen.</p>
                    <p><strong style="color:var(--rs-text);">Validasi Ground Truth:</strong> Untuk menghitung akurasi absolut (Precision, Recall, Macro F1) pada Bab 4 laporan penelitian, unduh file <strong>Export CSV Riset</strong> lalu bandingkan kedua prediksi terhadap label referensi CVSS v3.1 / verifikasi pakar keamanan.</p>
                </div>
            </div>
        </div>
    </div>

</div>
@endsection
