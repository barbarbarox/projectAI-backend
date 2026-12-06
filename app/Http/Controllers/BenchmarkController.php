<?php

namespace App\Http\Controllers;

use App\Models\Scan;
use App\Models\Temuan;

class BenchmarkController extends Controller
{
    private const SEVERITY_MAP = [
        'kritis'   => 'CRITICAL', 'critical' => 'CRITICAL',
        'tinggi'   => 'HIGH',     'high'     => 'HIGH',
        'sedang'   => 'MEDIUM',   'medium'   => 'MEDIUM',
        'rendah'   => 'LOW',      'low'      => 'LOW',
        'info'     => 'NONE',     'none'     => 'NONE',
    ];

    private function normalizeSeverity(?string $raw): string
    {
        $key = strtolower(trim((string) $raw));
        return self::SEVERITY_MAP[$key] ?? strtoupper($key);
    }

    public function index()
    {
        // ──────────────────────────────────────────────────────────
        // 1. TOTAL COUNTS
        // ──────────────────────────────────────────────────────────
        $totalTemuan     = Temuan::count();
        $totalMlPrediksi = Temuan::whereNotNull('ml_predicted_severity')->count();
        $totalScans      = Scan::where('status', 'selesai')->count();

        // ──────────────────────────────────────────────────────────
        // 2. AGREEMENT RATE (LLM == ML setelah normalisasi bahasa)
        // ──────────────────────────────────────────────────────────
        $temuanDenganML = Temuan::whereNotNull('ml_predicted_severity')
            ->whereNotNull('tingkat_keparahan')
            ->get(['tipe', 'tingkat_keparahan', 'ml_predicted_severity', 'ml_confidence', 'konsensus_severity']);

        $agreeCount = 0;
        foreach ($temuanDenganML as $t) {
            if ($this->normalizeSeverity($t->tingkat_keparahan) === $this->normalizeSeverity($t->ml_predicted_severity)) {
                $agreeCount++;
            }
        }

        $totalCompared   = $temuanDenganML->count();
        $agreementRate   = $totalCompared > 0 ? round(($agreeCount / $totalCompared) * 100, 1) : 0;
        $avgMlConfidence = $totalCompared > 0
            ? round($temuanDenganML->avg('ml_confidence') * 100, 1)
            : 0;

        // ──────────────────────────────────────────────────────────
        // 3. DISTRIBUSI SEVERITY — LLM vs ML
        // ──────────────────────────────────────────────────────────
        $sevOrder = ['CRITICAL', 'HIGH', 'MEDIUM', 'LOW', 'NONE'];

        $llmDist = array_fill_keys($sevOrder, 0);
        $mlDist  = array_fill_keys($sevOrder, 0);

        foreach ($temuanDenganML as $t) {
            $llm = $this->normalizeSeverity($t->tingkat_keparahan);
            $ml  = $this->normalizeSeverity($t->ml_predicted_severity);
            if (isset($llmDist[$llm])) $llmDist[$llm]++;
            if (isset($mlDist[$ml]))   $mlDist[$ml]++;
        }

        // ──────────────────────────────────────────────────────────
        // 4. AGREEMENT MATRIX (LLM-axis vs ML-axis) + COHEN'S KAPPA
        // ──────────────────────────────────────────────────────────
        $confusionMatrix = [];
        $labels = ['CRITICAL', 'HIGH', 'MEDIUM', 'LOW'];
        foreach ($labels as $l) {
            foreach ($labels as $m) {
                $confusionMatrix[$l][$m] = 0;
            }
        }

        $matrixTotal = 0;
        foreach ($temuanDenganML as $t) {
            $llm = $this->normalizeSeverity($t->tingkat_keparahan);
            $ml  = $this->normalizeSeverity($t->ml_predicted_severity);
            if (in_array($llm, $labels, true) && in_array($ml, $labels, true)) {
                $confusionMatrix[$llm][$ml]++;
                $matrixTotal++;
            }
        }

        // Hitung Cohen's Kappa (κ) — reliabilitas antar-penilai (inter-rater agreement)
        $cohenKappa = null;
        $kappaLabel = 'Belum cukup data';
        if ($matrixTotal > 0) {
            $observedAgree = 0;
            $expectedChance = 0.0;
            foreach ($labels as $cls) {
                $observedAgree += $confusionMatrix[$cls][$cls];
                $rowSum = array_sum($confusionMatrix[$cls]);
                $colSum = 0;
                foreach ($labels as $r) {
                    $colSum += $confusionMatrix[$r][$cls];
                }
                $expectedChance += ($rowSum / $matrixTotal) * ($colSum / $matrixTotal);
            }
            $po = $observedAgree / $matrixTotal;
            if ((1.0 - $expectedChance) > 1e-9) {
                $cohenKappa = round(($po - $expectedChance) / (1.0 - $expectedChance), 3);
                $kappaLabel = match (true) {
                    $cohenKappa >= 0.81 => 'Kesepakatan sangat kuat',
                    $cohenKappa >= 0.61 => 'Kesepakatan kuat',
                    $cohenKappa >= 0.41 => 'Kesepakatan sedang',
                    $cohenKappa >= 0.21 => 'Kesepakatan cukup',
                    $cohenKappa >= 0.0  => 'Kesepakatan lemah',
                    default             => 'Di bawah kebetulan',
                };
            } else {
                $cohenKappa = 1.0;
                $kappaLabel = 'Kesepakatan penuh';
            }
        }

        // ──────────────────────────────────────────────────────────
        // 5. TREND AGREEMENT — 7 hari terakhir
        // ──────────────────────────────────────────────────────────
        $trendDays = 7;
        $trend = [];
        for ($i = $trendDays - 1; $i >= 0; $i--) {
            $date  = now()->subDays($i)->format('Y-m-d');
            $label = now()->subDays($i)->format('d/m');
            $rows  = Temuan::whereDate('created_at', $date)
                ->whereNotNull('ml_predicted_severity')
                ->whereNotNull('tingkat_keparahan')
                ->get(['tingkat_keparahan', 'ml_predicted_severity']);

            $dayTotal = $rows->count();
            $dayAgree = 0;
            foreach ($rows as $t) {
                if ($this->normalizeSeverity($t->tingkat_keparahan) === $this->normalizeSeverity($t->ml_predicted_severity)) {
                    $dayAgree++;
                }
            }

            $trend[] = [
                'label' => $label,
                'total' => $dayTotal,
                'agree' => $dayAgree,
                'rate'  => $dayTotal > 0 ? round(($dayAgree / $dayTotal) * 100, 1) : null,
            ];
        }

        // ──────────────────────────────────────────────────────────
        // 6. TIPE TEMUAN — paling sering "differ" (TERNORMALISASI)
        //    Sebelumnya query SQL membandingkan label Inggris vs Indonesia
        //    tanpa pemetaan sehingga 100% temuan terhitung berbeda.
        // ──────────────────────────────────────────────────────────
        $differCounts = [];
        $typeTotals   = [];
        foreach ($temuanDenganML as $t) {
            $tipe = trim((string) ($t->tipe ?: 'lainnya'));
            $typeTotals[$tipe] = ($typeTotals[$tipe] ?? 0) + 1;
            if ($this->normalizeSeverity($t->tingkat_keparahan) !== $this->normalizeSeverity($t->ml_predicted_severity)) {
                $differCounts[$tipe] = ($differCounts[$tipe] ?? 0) + 1;
            }
        }
        arsort($differCounts);
        $differByType = collect(array_slice($differCounts, 0, 5, true))
            ->map(fn ($count, $tipe) => (object) [
                'tipe'       => $tipe,
                'total'      => $count,
                'total_tipe' => $typeTotals[$tipe] ?? $count,
                'differ_pct' => ($typeTotals[$tipe] ?? 0) > 0 ? round(($count / $typeTotals[$tipe]) * 100, 1) : 0,
            ])
            ->values();

        // ──────────────────────────────────────────────────────────
        // 7. SCAN TERBARU dengan DATA ML
        // ──────────────────────────────────────────────────────────
        $recentScans = Scan::with(['temuan' => function ($q) {
                $q->whereNotNull('ml_predicted_severity');
            }])
            ->where('status', 'selesai')
            ->whereHas('temuan', fn ($q) => $q->whereNotNull('ml_predicted_severity'))
            ->latest('selesai_at')
            ->limit(5)
            ->get()
            ->map(function ($scan) {
                $temuanML = $scan->temuan;
                $agree = $temuanML->filter(function ($t) {
                    return $this->normalizeSeverity($t->tingkat_keparahan) === $this->normalizeSeverity($t->ml_predicted_severity);
                })->count();
                $total = $temuanML->count();
                return [
                    'scan'          => $scan,
                    'total_ml'      => $total,
                    'agree'         => $agree,
                    'agreement_pct' => $total > 0 ? round(($agree / $total) * 100) : 0,
                    'avg_conf'      => $total > 0 ? round($temuanML->avg('ml_confidence') * 100, 1) : 0,
                ];
            });

        return view('benchmark.index', compact(
            'totalTemuan', 'totalMlPrediksi', 'totalScans', 'totalCompared',
            'agreementRate', 'avgMlConfidence', 'cohenKappa', 'kappaLabel',
            'llmDist', 'mlDist', 'sevOrder', 'labels',
            'confusionMatrix', 'trend', 'differByType', 'recentScans'
        ));
    }

    /**
     * Export data benchmark ke CSV untuk keperluan laporan/skripsi.
     */
    public function exportCsv()
    {
        $rows = Temuan::with('scan:id,target,tipe_scan,selesai_at')
            ->whereNotNull('ml_predicted_severity')
            ->whereNotNull('tingkat_keparahan')
            ->latest()
            ->limit(5000)
            ->get();

        $headers = [
            'Content-Type'        => 'text/csv',
            'Content-Disposition' => 'attachment; filename="redsim_benchmark_' . now()->format('YmdHis') . '.csv"',
        ];

        $callback = function () use ($rows) {
            $handle = fopen('php://output', 'w');
            fputcsv($handle, [
                'scan_id', 'target', 'tipe_scan', 'tipe_temuan',
                'llm_severity', 'llm_severity_normalized',
                'ml_severity', 'ml_confidence',
                'konsensus_severity', 'agreement', 'created_at',
            ]);
            foreach ($rows as $t) {
                $llmNorm = $this->normalizeSeverity($t->tingkat_keparahan);
                $mlNorm  = $this->normalizeSeverity($t->ml_predicted_severity);
                fputcsv($handle, [
                    $t->scan_id,
                    $t->scan->target ?? '',
                    $t->scan->tipe_scan ?? '',
                    $t->tipe,
                    $t->tingkat_keparahan,
                    $llmNorm,
                    $mlNorm,
                    round($t->ml_confidence * 100, 2) . '%',
                    $t->konsensus_severity ?? '',
                    $llmNorm === $mlNorm ? 'AGREE' : 'DIFFER',
                    $t->created_at,
                ]);
            }
            fclose($handle);
        };

        return response()->stream($callback, 200, $headers);
    }
}
