<?php

namespace App\Jobs;

use App\Models\WebsiteMonitor;
use App\Models\WebsiteBaseline;
use App\Models\WebsiteIntegrityAlert;
use App\Services\WebsiteIntegrityService;
use App\Services\DefacementDetectionService;
use App\Services\GeminiService;
use App\Services\WhatsappService;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Queue\Queueable;
use Illuminate\Queue\InteractsWithQueue;
use Illuminate\Queue\SerializesModels;
use Illuminate\Support\Facades\Log;

class WebsiteMonitoringCheckJob implements ShouldQueue
{
    use Queueable, InteractsWithQueue, SerializesModels;

    /**
     * Jangan retry otomatis dalam 1 siklus — jadwalkan ulang di interval berikutnya.
     */
    public int $tries   = 1;
    public int $timeout = 120;

    public function __construct(
        protected int $monitorId
    ) {
        $this->onQueue('monitoring');
    }

    public function handle(
        WebsiteIntegrityService $integrityService,
        DefacementDetectionService $defacementService,
        GeminiService $geminiService,
        WhatsappService $waService
    ): void {
        $monitor = WebsiteMonitor::with('currentBaseline', 'user')->find($this->monitorId);

        if (!$monitor) {
            Log::warning("MonitoringJob: monitor #{$this->monitorId} tidak ditemukan.");
            return;
        }

        // Self-healing: jika status sebelumnya 'error', pulihkan agar tetap diperiksa
        if (!in_array($monitor->status, ['active', 'error'], true)) {
            return;
        }

        $monitoredUrls = $monitor->monitored_urls_list;
        Log::info("MonitoringJob: mulai cek [{$monitor->target_url}] (" . count($monitoredUrls) . " halaman)");

        try {
            // 1. Fetch snapshot semua halaman yang dipantau (maks 5 halaman secara paralel)
            $snapshots = $integrityService->fetchMultiSnapshots($monitoredUrls, $monitor->is_dynamic_content);

            $primaryUrl      = $monitoredUrls[0];
            $primarySnapshot = $snapshots[$primaryUrl] ?? ['error' => 'Gagal mengambil halaman utama.'];

            // Cek apakah minimal ada 1 halaman yang berhasil di-fetch
            $validSnapshots = array_filter($snapshots, fn($s) => !isset($s['error']));
            if (empty($validSnapshots)) {
                $errMsg = $primarySnapshot['error'] ?? 'Semua halaman gagal diakses.';
                $this->handleError($monitor, $errMsg);
                return;
            }

            // 2. Dapatkan atau buat baseline awal
            $baseline = $monitor->currentBaseline;

            if (!$baseline) {
                $baseSnap = isset($primarySnapshot['error']) ? reset($validSnapshots) : $primarySnapshot;
                $this->createBaseline($monitor, $baseSnap, $validSnapshots, $integrityService);
                $monitor->update([
                    'status'             => 'active',
                    'consecutive_errors' => 0,
                    'error_message'      => null,
                ]);
                $monitor->scheduleNextCheck();
                Log::info("MonitoringJob: baseline awal multi-halaman dibuat untuk monitor #{$monitor->id}");
                return;
            }

            // 3. Pastikan setiap sub-halaman yang baru ditambahkan punya baseline awal di sub_baselines
            $subBaselines    = is_array($baseline->sub_baselines) ? $baseline->sub_baselines : [];
            $subBaselineDirty = false;
            foreach ($validSnapshots as $pageUrl => $snap) {
                $normUrl = rtrim($pageUrl, '/');
                if ($normUrl === rtrim($monitor->target_url, '/')) {
                    if (!isset($subBaselines[$normUrl])) {
                        $subBaselines[$normUrl] = [
                            'content_hash'        => $baseline->content_hash,
                            'text_sample'         => null,
                            'title'               => $baseline->title,
                            'h1_texts'            => $baseline->h1_texts ?? [],
                            'canonical_url'       => $baseline->canonical_url,
                            'meta_description'    => $baseline->meta_description,
                            'link_hash'           => $baseline->link_hash,
                            'external_scripts'    => $baseline->external_scripts ?? [],
                            'external_iframes'    => $baseline->external_iframes ?? [],
                            'inline_scripts_hash' => $baseline->inline_scripts_hash ?? [],
                            'html_length'         => $snap['html_length'] ?? 0,
                        ];
                        $subBaselineDirty = true;
                    }
                } elseif (!isset($subBaselines[$normUrl])) {
                    $subBaselines[$normUrl] = $integrityService->stripRawHtml($snap);
                    $subBaselineDirty = true;
                }
            }
            if ($subBaselineDirty) {
                $baseline->update(['sub_baselines' => $subBaselines]);
            }

            // 4. Bandingkan setiap halaman dengan baseline masing-masing
            $allChanges         = [];
            $affectedPages      = [];
            $maxDiffScore       = 0;
            $highestSeverity    = 'info';
            $dominantAlertType  = 'content_change';
            $combinedSignatures = [];
            $combinedDefaced    = false;
            $fingerprintParts   = [];
            $isMultiPage        = count($monitoredUrls) > 1;

            $severityRank = ['info' => 1, 'warning' => 2, 'high' => 3, 'critical' => 4];
            $typePriority = ['defacement' => 5, 'script_inject' => 4, 'iframe_inject' => 4, 'redirect_change' => 3, 'content_change' => 2];

            foreach ($validSnapshots as $pageUrl => $snap) {
                $normUrl      = rtrim($pageUrl, '/');
                $pagePath     = $integrityService->extractPathLabel($normUrl);
                $pageBaseline = $subBaselines[$normUrl] ?? $baseline->toArray();

                $defacementResult = $defacementService->detect($snap['raw_html'] ?? '', $normUrl);
                $pageDiff         = $integrityService->compareWithBaseline($snap, $pageBaseline, $monitor->is_dynamic_content);

                if ($defacementResult['is_defaced']) {
                    $pageDiff['has_changes'] = true;
                    $pageDiff['diff_score']  = max($pageDiff['diff_score'], 70);
                    $pageDiff['severity']    = 'critical';
                    $pageDiff['alert_type']  = 'defacement';
                    $pageDiff['changes'][]   = [
                        'type'     => 'defacement',
                        'severity' => 'critical',
                        'label'    => 'Keyword Defacement Terdeteksi: ' . $defacementResult['summary'],
                        'keywords' => $defacementResult['detected_signatures'],
                    ];
                }

                if ($pageDiff['has_changes'] && $pageDiff['diff_score'] >= $monitor->threshold_pct) {
                    $affectedPages[] = [
                        'url'        => $normUrl,
                        'path'       => $pagePath,
                        'diff_score' => $pageDiff['diff_score'],
                        'severity'   => $pageDiff['severity'],
                    ];

                    $maxDiffScore = max($maxDiffScore, $pageDiff['diff_score']);
                    if (($severityRank[$pageDiff['severity']] ?? 1) > ($severityRank[$highestSeverity] ?? 1)) {
                        $highestSeverity = $pageDiff['severity'];
                    }
                    if (($typePriority[$pageDiff['alert_type']] ?? 1) > ($typePriority[$dominantAlertType] ?? 1)) {
                        $dominantAlertType = $pageDiff['alert_type'];
                    }

                    if ($defacementResult['is_defaced']) {
                        $combinedDefaced    = true;
                        $combinedSignatures = array_merge($combinedSignatures, $defacementResult['detected_signatures'] ?? []);
                    }

                    foreach ($pageDiff['changes'] as $ch) {
                        if ($isMultiPage || $pagePath !== '/') {
                            $ch['label'] = "[{$pagePath}] " . ($ch['label'] ?? '');
                        }
                        $ch['page_url']  = $normUrl;
                        $ch['page_path'] = $pagePath;
                        $allChanges[]    = $ch;
                    }

                    // Bangun fingerprint deterministik untuk status perubahan halaman ini
                    $sigWords = array_map(
                        fn($s) => is_array($s) ? ($s['kata'] ?? '') : (string) $s,
                        $defacementResult['detected_signatures'] ?? []
                    );
                    sort($sigWords);
                    $fingerprintParts[$normUrl] = [
                        'content_hash' => $snap['content_hash'] ?? '',
                        'title'        => $snap['title'] ?? '',
                        'h1'           => $snap['h1_texts'] ?? [],
                        'scripts'      => array_column($snap['external_scripts'] ?? [], 'src'),
                        'iframes'      => array_column($snap['external_iframes'] ?? [], 'src'),
                        'sigs'         => $sigWords,
                    ];
                }
            }

            // 5. Evaluasi hasil & Anti-Spam Deduplikasi
            $latestAlert = WebsiteIntegrityAlert::where('monitor_id', $monitor->id)
                ->orderByDesc('detected_at')
                ->first();

            if (!empty($affectedPages) && $maxDiffScore >= $monitor->threshold_pct) {
                ksort($fingerprintParts);
                $stateFingerprint = hash('sha256', json_encode($fingerprintParts));

                // Cek apakah kondisi perubahan saat ini SAMA PERSIS dengan alert aktif terakhir
                $isDuplicateState = false;
                if ($latestAlert) {
                    $latestEvidence    = is_array($latestAlert->evidence) ? $latestAlert->evidence : [];
                    $lastFingerprint   = $latestEvidence['state_fingerprint'] ?? null;
                    $hasRecoveredSince = !empty($latestEvidence['recovered_at']);
                    $isAfterBaseline   = !$baseline->snapshot_at || !$latestAlert->detected_at || $latestAlert->detected_at->gte($baseline->snapshot_at);

                    if ($isAfterBaseline && !$hasRecoveredSince && $lastFingerprint === $stateFingerprint) {
                        $isDuplicateState = true;
                        $latestEvidence['last_still_active_at'] = now()->toIso8601String();
                        $latestEvidence['repeat_check_count']   = (int) ($latestEvidence['repeat_check_count'] ?? 1) + 1;
                        $latestAlert->update(['evidence' => $latestEvidence]);

                        Log::info("MonitoringJob: perubahan pada [{$monitor->target_url}] masih identik dengan alert #{$latestAlert->id} (check ke-{$latestEvidence['repeat_check_count']}, anti-spam WA aktif).");
                    }
                }

                if (!$isDuplicateState) {
                    $aggregatedDiff = [
                        'has_changes'    => true,
                        'diff_score'     => $maxDiffScore,
                        'alert_type'     => $dominantAlertType,
                        'severity'       => $highestSeverity,
                        'changes'        => $allChanges,
                        'affected_pages' => $affectedPages,
                        'fingerprint'    => $stateFingerprint,
                    ];

                    $aggregatedDefacement = [
                        'is_defaced'          => $combinedDefaced,
                        'detected_signatures' => $combinedSignatures,
                        'summary'             => $combinedDefaced
                            ? count($combinedSignatures) . ' indikator defacement ditemukan'
                            : 'Tidak ada keyword defacement',
                    ];

                    $repSnap = isset($primarySnapshot['error']) ? reset($validSnapshots) : $primarySnapshot;
                    $this->createAlert($monitor, $aggregatedDiff, $repSnap, $aggregatedDefacement, $latestAlert, $geminiService, $waService);
                }
            } else {
                // Semua halaman bersih sesuai baseline — tandai alert sebelumnya sudah pulih (recovered)
                if ($latestAlert) {
                    $latestEvidence = is_array($latestAlert->evidence) ? $latestAlert->evidence : [];
                    if (empty($latestEvidence['recovered_at'])) {
                        $latestEvidence['recovered_at'] = now()->toIso8601String();
                        $latestAlert->update(['evidence' => $latestEvidence]);
                    }
                }
            }

            // 6. Reset error counter, pastikan status active, & jadwalkan pemeriksaan berikutnya
            $monitor->update([
                'status'             => 'active',
                'consecutive_errors' => 0,
                'error_message'      => null,
            ]);
            $monitor->scheduleNextCheck();

            Log::info("MonitoringJob: selesai [{$monitor->target_url}] diff_score={$maxDiffScore}");

        } catch (\Throwable $e) {
            $this->handleError($monitor, $e->getMessage());
            Log::error("MonitoringJob error [{$monitor->target_url}]: " . $e->getMessage());
        }
    }

    /**
     * Buat baseline awal dari snapshot pertama beserta sub-halaman.
     */
    protected function createBaseline(
        WebsiteMonitor $monitor,
        array $primarySnapshot,
        array $allValidSnapshots,
        WebsiteIntegrityService $integrityService
    ): void {
        $screenshotPath = $integrityService->captureScreenshot($monitor->target_url);

        $subBaselines = [];
        foreach ($allValidSnapshots as $pageUrl => $snap) {
            $subBaselines[rtrim($pageUrl, '/')] = $integrityService->stripRawHtml($snap);
        }

        WebsiteBaseline::create([
            'monitor_id'          => $monitor->id,
            'snapshot_at'         => now(),
            'content_hash'        => $primarySnapshot['content_hash'],
            'title'               => $primarySnapshot['title'],
            'h1_texts'            => $primarySnapshot['h1_texts'],
            'canonical_url'       => $primarySnapshot['canonical_url'],
            'meta_description'    => $primarySnapshot['meta_description'],
            'link_hash'           => $primarySnapshot['link_hash'],
            'external_scripts'    => $primarySnapshot['external_scripts'],
            'external_iframes'    => $primarySnapshot['external_iframes'],
            'inline_scripts_hash' => $primarySnapshot['inline_scripts_hash'],
            'screenshot_path'     => $screenshotPath,
            'sub_baselines'       => $subBaselines,
            'is_current'          => true,
            'created_at'          => now(),
        ]);
    }

    /**
     * Buat alert dan kirim notifikasi WhatsApp (dengan proteksi anti-spam).
     */
    protected function createAlert(
        WebsiteMonitor $monitor,
        array $diff,
        array $snapshot,
        array $defacementResult,
        ?WebsiteIntegrityAlert $previousAlert,
        GeminiService $geminiService,
        WhatsappService $waService
    ): void {
        $aiAnalysis  = null;
        $aiRiskScore = null;

        if (in_array($diff['severity'], ['high', 'critical'], true)) {
            try {
                $aiResult    = $this->analyzeWithAI($diff, $defacementResult, $monitor, $geminiService);
                $aiAnalysis  = $aiResult['analysis'] ?? null;
                $aiRiskScore = $aiResult['risk_score'] ?? null;
            } catch (\Throwable $e) {
                Log::warning("MonitoringJob: AI analysis gagal: " . $e->getMessage());
            }
        }

        $affectedPaths = array_values(array_unique(array_map(
            fn($p) => $p['path'] ?? '/',
            $diff['affected_pages'] ?? []
        )));

        $alert = WebsiteIntegrityAlert::create([
            'monitor_id'    => $monitor->id,
            'user_id'       => $monitor->user_id,
            'check_type'    => 'scheduled',
            'target_url'    => $monitor->target_url,
            'detected_at'   => now(),
            'alert_type'    => $diff['alert_type'],
            'severity'      => $diff['severity'],
            'diff_score'    => $diff['diff_score'],
            'evidence'      => [
                'changes'            => $diff['changes'],
                'defacement'         => $defacementResult,
                'snapshot_title'     => $snapshot['title'] ?? '',
                'new_scripts'        => collect($snapshot['external_scripts'] ?? [])->pluck('src')->toArray(),
                'new_iframes'        => collect($snapshot['external_iframes'] ?? [])->pluck('src')->toArray(),
                'affected_pages'     => $diff['affected_pages'] ?? [],
                'affected_paths'     => $affectedPaths,
                'state_fingerprint'  => $diff['fingerprint'] ?? null,
                'repeat_check_count' => 1,
            ],
            'ai_analysis'   => $aiAnalysis,
            'ai_risk_score' => $aiRiskScore,
            'is_read'       => false,
            'created_at'    => now(),
        ]);

        // Kirim WhatsApp jika diaktifkan dan memenuhi aturan anti-spam
        if ($monitor->alert_wa && $monitor->user?->phone) {
            $shouldSendWa = true;

            // Cek apakah baru saja mengirim WA untuk monitor ini dalam 15 menit terakhir tanpa eskalasi severity
            $lastWaAlert = WebsiteIntegrityAlert::where('monitor_id', $monitor->id)
                ->where('id', '!=', $alert->id)
                ->whereNotNull('notif_wa_sent_at')
                ->orderByDesc('notif_wa_sent_at')
                ->first();

            if ($lastWaAlert && $lastWaAlert->notif_wa_sent_at) {
                $severityRank = ['info' => 1, 'warning' => 2, 'high' => 3, 'critical' => 4];
                $currRank     = $severityRank[$diff['severity']] ?? 1;
                $prevRank     = $severityRank[$lastWaAlert->severity] ?? 1;
                $prevEvidence = is_array($lastWaAlert->evidence) ? $lastWaAlert->evidence : [];
                $prevRecovered = !empty($prevEvidence['recovered_at']);

                // Jika belum pulih sejak WA terakhir, severity tidak naik, dan WA terakhir < 30 menit lalu → tahan agar tidak spam
                if (!$prevRecovered && $currRank <= $prevRank && $lastWaAlert->notif_wa_sent_at->gt(now()->subMinutes(30))) {
                    $shouldSendWa = false;
                    Log::info("MonitoringJob: WA ditahan (cooldown anti-spam 30m) untuk monitor #{$monitor->id}");
                }
            }

            if ($shouldSendWa) {
                $sent = $waService->sendIntegrityAlert($monitor->user->phone, [
                    'monitor_name'   => $monitor->nama ?? $monitor->clean_url,
                    'target_url'     => $monitor->target_url,
                    'affected_paths' => $affectedPaths,
                    'alert_type'     => $alert->alert_type_label,
                    'severity'       => $diff['severity'],
                    'diff_score'     => $diff['diff_score'],
                    'ai_summary'     => $aiAnalysis ? mb_substr($aiAnalysis, 0, 300) : null,
                    'alert_id'       => $alert->id,
                ]);

                if ($sent) {
                    $alert->update(['notif_wa_sent_at' => now()]);
                }
            }
        }
    }

    /**
     * Analisis perubahan menggunakan Gemini AI.
     */
    protected function analyzeWithAI(
        array $diff,
        array $defacementResult,
        WebsiteMonitor $monitor,
        GeminiService $geminiService
    ): array {
        $changesText = collect($diff['changes'])->map(fn($c) => "- [{$c['severity']}] {$c['label']}")->implode("\n");

        $prompt = <<<PROMPT
Kamu adalah analis keamanan web. Analisis perubahan yang terdeteksi pada website berikut:

**Target:** {$monitor->target_url}
**Tipe Monitoring:** Website Integrity Check
**Diff Score:** {$diff['diff_score']}/100

**Perubahan yang Terdeteksi:**
{$changesText}

**Deteksi Defacement Keywords:** {$defacementResult['summary']}

Berikan analisis singkat dalam format JSON dengan struktur:
{
  "analysis": "Penjelasan singkat (max 400 karakter) apa yang berubah, halaman mana yang terdampak, apakah mencurigakan, dan kemungkinan dampaknya",
  "risk_score": 0-100,
  "kemungkinan_penyebab": "Kemungkinan penyebab perubahan",
  "rekomendasi": "Tindakan yang disarankan (1-2 kalimat)"
}

PENTING: Jangan klaim bahwa website PASTI diretas. Gunakan bahasa kehati-hatian ("terindikasi", "perlu diverifikasi", "perlu investigasi").
PROMPT;

        $raw = $geminiService->generate($prompt, null, true, $monitor->user_id);

        $decoded = json_decode($raw, true);
        if (!is_array($decoded)) {
            if (preg_match('/\{.*\}/s', $raw, $m)) {
                $decoded = json_decode($m[0], true);
            }
        }

        return [
            'analysis'   => $decoded['analysis']  ?? $raw,
            'risk_score' => $decoded['risk_score'] ?? null,
        ];
    }

    /**
     * Tangani error saat fetch/check.
     * PENTING: Jangan pernah mematikan monitor secara permanen ('error' / 'paused') agar
     * fitur monitoring tidak berhenti sendiri ketika koneksi ke target sempat gangguan.
     */
    protected function handleError(WebsiteMonitor $monitor, string $errorMessage): void
    {
        $newErrorCount = $monitor->consecutive_errors + 1;

        $monitor->update([
            'consecutive_errors' => $newErrorCount,
            'error_message'      => $errorMessage,
            'status'             => 'active',
            'next_check_at'      => now()->addMinutes($monitor->interval_menit),
            'last_checked_at'    => now(),
        ]);

        // Kirim pemberitahuan 1x saja tepat saat error mencapai 5x berturut-turut (tidak spam & tetap lanjut cek)
        if ($newErrorCount === 5 && $monitor->alert_wa && $monitor->user?->phone) {
            try {
                app(WhatsappService::class)->sendText(
                    $monitor->user->phone,
                    "⚠️ *Peringatan Akses Monitor RedSim*\n\nMonitor *{$monitor->nama}* ({$monitor->clean_url}) " .
                    "mengalami kendala koneksi 5x berturut-turut.\n\n" .
                    "Detail: {$errorMessage}\n\n" .
                    "Monitoring *tetap aktif* dan akan terus mencoba memeriksa secara berkala setiap {$monitor->interval_menit} menit."
                );
            } catch (\Throwable $e) {
                // Abaikan error notifikasi
            }
        }
    }
}
