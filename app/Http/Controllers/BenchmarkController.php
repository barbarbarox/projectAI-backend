<?php

namespace App\Http\Controllers;

use App\Models\Scan;
use App\Models\Temuan;
use Illuminate\Support\Collection;

/**
 * BenchmarkController — Monitoring Kualitas AI & RAG (Area Admin)
 *
 * Memantau kesehatan dan kualitas operasional lapisan AI + Dual-RAG RedSim:
 * - Tingkat keberhasilan analisis AI (selesai vs gagal, rincian kuota vs error)
 * - Rata-rata skor relevansi chunk RAG (0–100%)
 * - Jumlah referensi keamanan RAG terpakai per pemindaian & sebaran sumber dataset
 * - Waktu respons analisis (rata-rata & median durasi pemindaian)
 * - Distribusi CVSS v3.1 temuan & performa per model AI
 */
class BenchmarkController extends Controller
{
    private const RAG_SOURCE_LABELS = [
        'nvd-cve'          => 'NVD CVE',
        'cwe'              => 'CWE',
        'capec'            => 'CAPEC',
        'owasp-cheatsheet' => 'OWASP',
        'attck'            => 'MITRE ATT&CK',
        'cisa-kev'         => 'CISA KEV',
    ];

    public function index()
    {
        // ──────────────────────────────────────────────────────────
        // 1. RINGKASAN EKSEKUSI ANALISIS AI
        // ──────────────────────────────────────────────────────────
        $aiScans = Scan::where(function ($q) {
                $q->whereNull('mode_ai')->orWhere('mode_ai', '!=', 'tanpa_ai');
            })
            ->withCount('temuan')
            ->latest('created_at')
            ->get([
                'id', 'target', 'nama_file', 'tipe_scan', 'mode_scan',
                'mode_ai', 'mode_rag', 'model_ai', 'status', 'skor_keamanan',
                'confidence_score', 'error_message', 'rag_references',
                'rag_chunks_used', 'rag_avg_similarity', 'created_at', 'selesai_at',
            ]);

        $totalAiScans   = $aiScans->count();
        $completedScans = $aiScans->where('status', 'selesai')->values();
        $failedScans    = $aiScans->where('status', 'gagal')->values();
        $finishedCount  = $completedScans->count();
        $failedCount    = $failedScans->count();
        $evaluatedTotal = $finishedCount + $failedCount;

        $successRate = $evaluatedTotal > 0
            ? round(($finishedCount / $evaluatedTotal) * 100, 1)
            : 0.0;

        $quotaFailedCount = $failedScans->filter(function ($s) {
            $msg = (string) ($s->error_message ?? '');
            return str_contains($msg, '[AI_QUOTA]') || str_contains($msg, '429') || stripos($msg, 'quota') !== false;
        })->count();

        // ──────────────────────────────────────────────────────────
        // 2. METRIK KUALITAS RAG (RELEVANSI & JUMLAH CHUNK / SCAN)
        // ──────────────────────────────────────────────────────────
        $ragScans = $completedScans->filter(fn ($s) => ($s->mode_rag ?? 'dengan_rag') === 'dengan_rag')->values();

        $similarityValues = [];
        $chunkCounts      = [];
        $sourceCounts     = [];
        $totalChunksUsed  = 0;
        $ragHitScans      = 0;

        foreach ($ragScans as $scan) {
            [$chunksUsed, $avgSim, $sources] = $this->extractRagMetrics($scan);

            if ($chunksUsed > 0) {
                $ragHitScans++;
                $totalChunksUsed += $chunksUsed;
                $chunkCounts[] = $chunksUsed;
            }
            if ($avgSim !== null) {
                $similarityValues[] = $avgSim;
            }
            foreach ($sources as $srcKey) {
                $sourceCounts[$srcKey] = ($sourceCounts[$srcKey] ?? 0) + 1;
            }
        }

        $avgRagSimilarityPct = !empty($similarityValues)
            ? round((array_sum($similarityValues) / count($similarityValues)) * 100, 1)
            : 0.0;

        $avgRagChunksPerScan = $ragScans->count() > 0
            ? round($totalChunksUsed / $ragScans->count(), 1)
            : 0.0;

        $ragCoverageRate = $ragScans->count() > 0
            ? round(($ragHitScans / $ragScans->count()) * 100, 1)
            : 0.0;

        arsort($sourceCounts);
        $sourceDistribution = collect($sourceCounts)
            ->map(fn ($count, $key) => [
                'key'   => $key,
                'label' => self::RAG_SOURCE_LABELS[$key] ?? strtoupper($key),
                'count' => $count,
            ])
            ->values();

        // ──────────────────────────────────────────────────────────
        // 3. WAKTU RESPONS ANALISIS (DETIK: RATA-RATA & MEDIAN)
        // ──────────────────────────────────────────────────────────
        $durations = [];
        foreach ($completedScans as $scan) {
            $dur = $this->computeDurationSeconds($scan);
            if ($dur !== null) {
                $durations[] = $dur;
            }
        }
        sort($durations);

        $avgResponseSec    = !empty($durations) ? round(array_sum($durations) / count($durations), 1) : null;
        $medianResponseSec = $this->computeMedian($durations);
        $p90ResponseSec    = $this->computePercentile($durations, 90);

        // ──────────────────────────────────────────────────────────
        // 4. DISTRIBUSI CVSS v3.1 TEMUAN (STANDAR FIRST)
        // ──────────────────────────────────────────────────────────
        $temuanAll   = Temuan::get(['tingkat_keparahan', 'cvss_score', 'cve_id', 'cwe_id']);
        $totalTemuan = $temuanAll->count();

        $cvssDist = [
            'Kritis' => ['label' => 'Kritis (9.0–10.0)', 'count' => 0, 'tone' => 'kritis'],
            'Tinggi' => ['label' => 'Tinggi (7.0–8.9)',  'count' => 0, 'tone' => 'tinggi'],
            'Sedang' => ['label' => 'Sedang (4.0–6.9)',  'count' => 0, 'tone' => 'sedang'],
            'Rendah' => ['label' => 'Rendah (0.1–3.9)',  'count' => 0, 'tone' => 'rendah'],
            'Info'   => ['label' => 'Info (0.0)',        'count' => 0, 'tone' => 'info'],
        ];

        $cvssScores = [];
        $withCweOrCve = 0;

        foreach ($temuanAll as $t) {
            if (!empty($t->cwe_id) || !empty($t->cve_id)) {
                $withCweOrCve++;
            }
            if ($t->cvss_score !== null) {
                $score = (float) $t->cvss_score;
                $cvssScores[] = $score;
                if ($score >= 9.0) {
                    $cvssDist['Kritis']['count']++;
                } elseif ($score >= 7.0) {
                    $cvssDist['Tinggi']['count']++;
                } elseif ($score >= 4.0) {
                    $cvssDist['Sedang']['count']++;
                } elseif ($score > 0.0) {
                    $cvssDist['Rendah']['count']++;
                } else {
                    $cvssDist['Info']['count']++;
                }
            } else {
                $sevKey = match (strtolower((string) $t->tingkat_keparahan)) {
                    'kritis', 'critical' => 'Kritis',
                    'tinggi', 'high'     => 'Tinggi',
                    'sedang', 'medium'   => 'Sedang',
                    'rendah', 'low'      => 'Rendah',
                    default              => 'Info',
                };
                $cvssDist[$sevKey]['count']++;
            }
        }

        $avgCvssScore = !empty($cvssScores) ? round(array_sum($cvssScores) / count($cvssScores), 1) : null;
        $refGroundedPct = $totalTemuan > 0 ? round(($withCweOrCve / $totalTemuan) * 100, 1) : 0.0;

        // ──────────────────────────────────────────────────────────
        // 5. TREN KUALITAS AI & RAG — 7 HARI TERAKHIR
        // ──────────────────────────────────────────────────────────
        $trend = [];
        for ($i = 6; $i >= 0; $i--) {
            $dateStr  = now()->subDays($i)->format('Y-m-d');
            $dayLabel = now()->subDays($i)->format('d/m');

            $dayScans = $aiScans->filter(fn ($s) => $s->created_at && $s->created_at->format('Y-m-d') === $dateStr);
            $dayOk    = $dayScans->where('status', 'selesai');
            $dayFail  = $dayScans->where('status', 'gagal')->count();
            $dayEval  = $dayOk->count() + $dayFail;

            $daySims = [];
            foreach ($dayOk as $ds) {
                [, $sim] = $this->extractRagMetrics($ds);
                if ($sim !== null) {
                    $daySims[] = $sim;
                }
            }

            $trend[] = [
                'label'        => $dayLabel,
                'total'        => $dayEval,
                'selesai'      => $dayOk->count(),
                'gagal'        => $dayFail,
                'success_rate' => $dayEval > 0 ? round(($dayOk->count() / $dayEval) * 100, 1) : null,
                'avg_sim_pct'  => !empty($daySims) ? round((array_sum($daySims) / count($daySims)) * 100, 1) : null,
            ];
        }

        // ──────────────────────────────────────────────────────────
        // 6. PERFORMA PER MODEL AI
        // ──────────────────────────────────────────────────────────
        $modelStats = $aiScans
            ->groupBy(fn ($s) => trim((string) ($s->model_ai ?: 'Default Provider')))
            ->map(function (Collection $group, string $modelName) {
                $ok    = $group->where('status', 'selesai');
                $fail  = $group->where('status', 'gagal');
                $eval  = $ok->count() + $fail->count();
                $sims  = [];
                $chks  = [];
                $durs  = [];

                foreach ($ok as $s) {
                    [$c, $sim] = $this->extractRagMetrics($s);
                    if ($c > 0) $chks[] = $c;
                    if ($sim !== null) $sims[] = $sim;
                    $d = $this->computeDurationSeconds($s);
                    if ($d !== null) $durs[] = $d;
                }

                return [
                    'model'          => $modelName,
                    'total'          => $group->count(),
                    'selesai'        => $ok->count(),
                    'gagal'          => $fail->count(),
                    'success_rate'   => $eval > 0 ? round(($ok->count() / $eval) * 100, 1) : 0.0,
                    'avg_chunks'     => !empty($chks) ? round(array_sum($chks) / count($chks), 1) : 0.0,
                    'avg_sim_pct'    => !empty($sims) ? round((array_sum($sims) / count($sims)) * 100, 1) : null,
                    'avg_response_s' => !empty($durs) ? round(array_sum($durs) / count($durs), 1) : null,
                ];
            })
            ->sortByDesc('total')
            ->take(8)
            ->values();

        // ──────────────────────────────────────────────────────────
        // 7. PEMINDAIAN TERBARU (AUDIT RAG & WAKTU RESPONS)
        // ──────────────────────────────────────────────────────────
        $recentScans = $aiScans->take(8)->map(function ($scan) {
            [$chunksUsed, $avgSim, $sources] = $this->extractRagMetrics($scan);
            return [
                'scan'          => $scan,
                'chunks_used'   => $chunksUsed,
                'avg_sim_pct'   => $avgSim !== null ? round($avgSim * 100, 1) : null,
                'sources_count' => count(array_unique($sources)),
                'duration_sec'  => $this->computeDurationSeconds($scan),
            ];
        });

        return view('benchmark.index', compact(
            'totalAiScans', 'finishedCount', 'failedCount', 'quotaFailedCount',
            'successRate', 'avgRagSimilarityPct', 'avgRagChunksPerScan', 'ragCoverageRate',
            'totalChunksUsed', 'ragHitScans', 'sourceDistribution',
            'avgResponseSec', 'medianResponseSec', 'p90ResponseSec',
            'totalTemuan', 'cvssDist', 'avgCvssScore', 'refGroundedPct',
            'trend', 'modelStats', 'recentScans'
        ));
    }

    /**
     * Export data monitoring kualitas AI & RAG ke CSV.
     */
    public function exportCsv()
    {
        $scans = Scan::withCount('temuan')
            ->withMax('temuan', 'cvss_score')
            ->where(function ($q) {
                $q->whereNull('mode_ai')->orWhere('mode_ai', '!=', 'tanpa_ai');
            })
            ->latest('created_at')
            ->limit(2000)
            ->get();

        $headers = [
            'Content-Type'        => 'text/csv; charset=UTF-8',
            'Content-Disposition' => 'attachment; filename="redsim_monitoring_ai_rag_' . now()->format('YmdHis') . '.csv"',
        ];

        $callback = function () use ($scans) {
            $handle = fopen('php://output', 'w');
            fputcsv($handle, [
                'scan_id', 'target', 'tipe_scan', 'mode_scan', 'mode_ai', 'mode_rag',
                'model_ai', 'status', 'skor_keamanan', 'jumlah_temuan', 'max_cvss_v31',
                'rag_chunks_used', 'rag_avg_similarity_pct', 'rag_sources',
                'response_time_sec', 'created_at', 'selesai_at',
            ]);

            foreach ($scans as $scan) {
                [$chunksUsed, $avgSim, $sources] = $this->extractRagMetrics($scan);
                $dur = $this->computeDurationSeconds($scan);

                fputcsv($handle, [
                    $scan->id,
                    $scan->target ?? $scan->nama_file ?? '',
                    $scan->tipe_scan ?? '',
                    $scan->mode_scan ?? '',
                    $scan->mode_ai ?? '',
                    $scan->mode_rag ?? '',
                    $scan->model_ai ?? 'default',
                    $scan->status ?? '',
                    $scan->skor_keamanan ?? '',
                    $scan->temuan_count ?? 0,
                    $scan->temuan_max_cvss_score !== null ? number_format((float) $scan->temuan_max_cvss_score, 1) : '',
                    $chunksUsed,
                    $avgSim !== null ? round($avgSim * 100, 1) : '',
                    implode('|', array_values(array_unique($sources))),
                    $dur !== null ? $dur : '',
                    $scan->created_at?->toDateTimeString() ?? '',
                    $scan->selesai_at?->toDateTimeString() ?? '',
                ]);
            }

            fclose($handle);
        };

        return response()->stream($callback, 200, $headers);
    }

    /**
     * Ekstrak metrik RAG [chunks_used, avg_similarity (0..1), source_keys[]] dari satu Scan,
     * dengan fallback membaca langsung dari rag_references JSON untuk scan historis.
     *
     * @return array{0: int, 1: ?float, 2: string[]}
     */
    protected function extractRagMetrics(Scan $scan): array
    {
        $refs = is_array($scan->rag_references) ? $scan->rag_references : [];

        $chunksUsed = $scan->rag_chunks_used !== null
            ? (int) $scan->rag_chunks_used
            : count($refs);

        $avgSim = $scan->rag_avg_similarity !== null && (float) $scan->rag_avg_similarity > 0
            ? (float) $scan->rag_avg_similarity
            : null;

        $sources = [];
        $scores  = [];

        foreach ($refs as $ref) {
            if (!is_array($ref)) {
                continue;
            }
            $src = strtolower(str_replace('hf:', '', trim((string) ($ref['source'] ?? ''))));
            if ($src !== '') {
                $sources[] = $src;
            }
            $s = $ref['final_score'] ?? $ref['sem_score'] ?? $ref['score'] ?? null;
            if (is_numeric($s) && (float) $s > 0) {
                $scores[] = (float) $s;
            }
        }

        if ($avgSim === null && !empty($scores)) {
            $avgSim = round(array_sum($scores) / count($scores), 4);
        }

        return [$chunksUsed, $avgSim, $sources];
    }

    /**
     * Hitung durasi eksekusi pemindaian (detik) dengan batas kewajaran (<= 1800 dtk).
     */
    protected function computeDurationSeconds(Scan $scan): ?float
    {
        if (!$scan->created_at || !$scan->selesai_at) {
            return null;
        }

        $diff = $scan->created_at->diffInSeconds($scan->selesai_at, false);
        if ($diff < 0 || $diff > 1800) {
            return null;
        }

        return (float) $diff;
    }

    protected function computeMedian(array $sortedValues): ?float
    {
        $count = count($sortedValues);
        if ($count === 0) {
            return null;
        }
        $mid = intdiv($count, 2);
        if ($count % 2 === 1) {
            return round($sortedValues[$mid], 1);
        }
        return round(($sortedValues[$mid - 1] + $sortedValues[$mid]) / 2, 1);
    }

    protected function computePercentile(array $sortedValues, int $percentile): ?float
    {
        $count = count($sortedValues);
        if ($count === 0) {
            return null;
        }
        $idx = (int) ceil(($percentile / 100) * $count) - 1;
        $idx = max(0, min($count - 1, $idx));
        return round($sortedValues[$idx], 1);
    }
}
