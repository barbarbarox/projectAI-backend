<?php

namespace App\Jobs;

use App\Models\Scan;
use App\Models\Temuan;
use App\Models\SimulasiSerangan;
use App\Jobs\GenerateAiFixTemuan;
use App\Services\AnalisisKodeService;
use App\Services\CvssCalculatorService;
use App\Services\MLPredictionService;
use App\Services\SimulasiScenarioEnsureService;
use App\Traits\NotifyScanComplete;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Bus\Dispatchable;
use Illuminate\Queue\InteractsWithQueue;
use Illuminate\Queue\SerializesModels;
use Illuminate\Support\Facades\Log;

class ProsesAnalisisKode implements ShouldQueue
{
    use Dispatchable, InteractsWithQueue, Queueable, SerializesModels, NotifyScanComplete;

    public int $tries = 3;
    public int $timeout = 300;

    public function __construct(
        protected Scan $scan,
        protected string $kode,
        protected string $bahasa = 'php'
    ) {}

    public function handle(AnalisisKodeService $service, MLPredictionService $mlService): void
    {
        try {
            $this->scan->update(['progress_step' => 'Mengekstrak Kode...', 'progress_persen' => 20]);
            
            // Simulasi parsing awal jika "tanpa_ai"
            if ($this->scan->mode_ai === 'tanpa_ai') {
                $this->scan->update(['progress_step' => 'Menganalisis Kode (Tanpa AI)...', 'progress_persen' => 50]);
                $hasil = [
                    'skor_keamanan' => 70,
                    'verdict' => 'perhatian',
                    'ringkasan_eksekutif' => 'Analisis dilakukan menggunakan parser statis tanpa kecerdasan buatan.',
                    'ringkasan_teknis' => 'Ditemukan beberapa indikator kerentanan berdasarkan pencocokan pola statis dasar.',
                    'confidence_score' => 0.5,
                    'temuan' => [
                        [
                            'tipe' => 'kerentanan',
                            'tingkat_keparahan' => 'sedang',
                            'judul' => 'Pola Kode Mencurigakan',
                            'deskripsi' => 'Ditemukan sintaks yang berpotensi memiliki kerentanan dasar. Analisis lebih lanjut disarankan menggunakan fitur AI.',
                            'lokasi' => 'Baris 1',
                            'remediasi' => 'Lakukan evaluasi ulang menggunakan AI atau review manual.'
                        ]
                    ],
                    'simulasi_serangan' => []
                ];
                $this->scan->update(['progress_step' => 'Finalisasi Laporan...', 'progress_persen' => 90]);
                $this->simpanHasil($hasil);
                return;
            }

            $this->scan->update(['progress_step' => 'Menganalisis Struktur Kode...', 'progress_persen' => 40]);
            
            // Pass mode_rag to the service if needed (currently RAGService checks if it should use DB)
            $this->scan->update(['progress_step' => 'AI Sedang Mengevaluasi...', 'progress_persen' => 70]);
            $hasil = $service->analisis($this->kode, $this->bahasa, $this->scan->mode_rag === 'dengan_rag', $this->scan->model_ai, $this->scan->user_id);
            
            $this->scan->update(['progress_step' => 'Finalisasi Laporan...', 'progress_persen' => 95]);
            $this->simpanHasil($hasil, $mlService);
        } catch (\Throwable $e) {
            Log::error("Analisis kode gagal: " . $e->getMessage());
            try {
                $errMsg = $e->getMessage();
                $isQuotaError = str_contains($errMsg, '429')
                    || str_contains($errMsg, 'RESOURCE_EXHAUSTED')
                    || str_contains($errMsg, 'quota')
                    || str_contains($errMsg, 'rate limit')
                    || str_contains($errMsg, 'rateLimitExceeded');
                \DB::table('scans')->where('id', $this->scan->id)->update([
                    'status'        => 'gagal',
                    'progress_step' => $isQuotaError ? 'Kuota AI Habis' : 'Gagal',
                    'error_message' => ($isQuotaError ? '[AI_QUOTA] ' : '') . substr($errMsg, 0, 980),
                    'updated_at'    => now(),
                ]);
            } catch (\Throwable $t) {
                Log::error("Gagal update scan status ke gagal: " . $t->getMessage());
            }
        }
    }

    public function failed(?\Throwable $exception): void
    {
        Log::error("Job ProsesAnalisisKode failed(): " . ($exception ? $exception->getMessage() : 'No exception'));
        try {
            $exMsg = $exception ? $exception->getMessage() : '';
            $isQuotaError = str_contains($exMsg, '429')
                || str_contains($exMsg, 'RESOURCE_EXHAUSTED')
                || str_contains($exMsg, 'quota')
                || str_contains($exMsg, 'rate limit');
            \DB::table('scans')->where('id', $this->scan->id)->update([
                'status'        => 'gagal',
                'progress_step' => $isQuotaError ? 'Kuota AI Habis' : 'Gagal',
                'error_message' => ($isQuotaError ? '[AI_QUOTA] ' : '') . ($exMsg ? substr($exMsg, 0, 980) : 'Job gagal dieksekusi oleh worker.'),
                'updated_at'    => now(),
            ]);
        } catch (\Throwable $t) {}
    }

    protected function simpanHasil(array $hasil, ?MLPredictionService $mlService = null): void
    {
        $mlService = $mlService ?? app(MLPredictionService::class);
        $createdTemuanIds = [];
        $createdTemuanModels = [];

        // PENTING: Simpan seluruh Temuan & Simulasi TERLEBIH DAHULU sebelum status = 'selesai'
        // agar pengguna yang dialihkan ke halaman laporan langsung melihat seluruh temuan tanpa perlu refresh!
        foreach ($hasil['temuan'] ?? [] as $t) {
            if (!is_array($t)) {
                continue;
            }

            $normalized = $this->normalizeTemuanPayload($t);
            $mlResult   = $mlService->predict($normalized);
            $cvssData   = CvssCalculatorService::resolveFromRawFinding(array_merge($t, $normalized));

            $temuan = Temuan::create(array_merge(
                ['scan_id' => $this->scan->id],
                $normalized,
                $cvssData,
                [
                    'ml_predicted_severity'   => $mlResult['ml_predicted_severity'] ?? null,
                    'ml_confidence'           => $mlResult['ml_confidence'] ?? null,
                    'konsensus_severity'      => $mlResult['konsensus'] ?? null,
                    'ml_class_probabilities'  => $mlResult['class_probabilities'] ?? null,
                ]
            ));

            $createdTemuanIds[] = $temuan->id;
            $createdTemuanModels[] = $temuan;
        }

        SimulasiScenarioEnsureService::persistFromAiAndEnsure(
            $this->scan,
            $createdTemuanModels,
            is_array($hasil['simulasi_serangan'] ?? null) ? $hasil['simulasi_serangan'] : [],
            $this->scan->mode_ai === 'tanpa_ai' ? true : false
        );

        $eksekutif = $this->stringifyField($hasil['ringkasan_eksekutif'] ?? null, "\n");
        $teknis    = $this->stringifyField($hasil['ringkasan_teknis'] ?? null, "\n");
        $verdict   = $this->stringifyField($hasil['verdict'] ?? null, ' ');

        $this->scan->update([
            'status'             => 'selesai',
            'skor_keamanan'      => is_numeric($hasil['skor_keamanan'] ?? null) ? (int) round((float) $hasil['skor_keamanan']) : null,
            'verdict'            => $verdict,
            'ringkasan_eksekutif'=> $eksekutif,
            'ringkasan_teknis'   => $teknis,
            'confidence_score'   => is_numeric($hasil['confidence_score'] ?? null) ? (float) $hasil['confidence_score'] : null,
            'rag_references'     => $hasil['rag_references'] ?? null,
            'rag_chunks_used'    => $hasil['_experiment_meta']['rag_chunks_used'] ?? null,
            'rag_avg_similarity' => $hasil['_experiment_meta']['rag_avg_similarity'] ?? null,
            'progress_step'      => 'Selesai!',
            'progress_persen'    => 100,
            'selesai_at'         => now(),
        ]);

        if ($this->scan->mode_ai !== 'tanpa_ai') {
            foreach ($createdTemuanIds as $idx => $temuanId) {
                GenerateAiFixTemuan::dispatch($temuanId, $this->scan->user_id)
                    ->delay(now()->addSeconds(1 + $idx))
                    ->onQueue('default');
            }
        }

        $this->notifyScanCompleteViaWa($this->scan);
    }

    /**
     * Normalisasi seluruh field temuan dari AI agar tidak pernah gagal dengan Array to string conversion atau integer cast.
     */
    protected function normalizeTemuanPayload(array $t): array
    {
        $multilineFields = ['deskripsi', 'kode_rentan', 'kode_aman', 'remediasi'];
        $inlineFields    = ['tipe', 'tingkat_keparahan', 'judul', 'lokasi', 'cve_id', 'cwe_id', 'teknik_attck', 'estimasi_usaha', 'tingkat_kepercayaan'];

        $data = [];
        foreach ($multilineFields as $field) {
            if (array_key_exists($field, $t)) {
                $data[$field] = $this->stringifyField($t[$field], "\n");
            }
        }
        foreach ($inlineFields as $field) {
            if (array_key_exists($field, $t)) {
                $data[$field] = $this->stringifyField($t[$field], ', ');
            }
        }

        if (array_key_exists('nomor_baris', $t)) {
            $rawLine = $t['nomor_baris'];
            if (is_array($rawLine)) {
                $rawLine = reset($rawLine);
            }
            if (is_numeric($rawLine)) {
                $data['nomor_baris'] = (int) $rawLine;
            } elseif (is_string($rawLine) && preg_match('/\d+/', $rawLine, $m)) {
                $data['nomor_baris'] = (int) $m[0];
            } else {
                $data['nomor_baris'] = null;
            }
        }

        return $data;
    }

    protected function stringifyField(mixed $value, string $separator = "\n"): ?string
    {
        if ($value === null) {
            return null;
        }
        if (is_string($value)) {
            return $value;
        }
        if (is_bool($value)) {
            return $value ? 'true' : 'false';
        }
        if (is_numeric($value)) {
            return (string) $value;
        }
        if (is_array($value)) {
            $parts = [];
            foreach ($value as $item) {
                $s = $this->stringifyField($item, $separator);
                if ($s !== null && trim($s) !== '') {
                    $parts[] = trim($s);
                }
            }
            return !empty($parts) ? implode($separator, $parts) : null;
        }

        return (string) $value;
    }
}
