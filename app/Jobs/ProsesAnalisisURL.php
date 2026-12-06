<?php

namespace App\Jobs;

use App\Models\AuditLog;
use App\Models\Scan;
use App\Models\Temuan;
use App\Models\TemuanEvidence;
use App\Models\SimulasiSerangan;
use App\Models\AssetSubdomain;
use App\Jobs\GenerateAiFixTemuan;
use App\Services\ScanBiasaService;
use App\Services\ScanIntensService;
use App\Services\AnalisisURLService;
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

class ProsesAnalisisURL implements ShouldQueue
{
    use Dispatchable, InteractsWithQueue, Queueable, SerializesModels, NotifyScanComplete;

    public int $tries = 1;       // 1 try saja — retry menyebabkan status 'gagal' overwrite hasil sukses
    public int $timeout = 720;    // 12 menit — cukup untuk scan intens (port 23 port + HTTP methods + SSL + subdomain)

    public function __construct(
        protected Scan $scan,
        protected string $url,
        protected string $modeScan = 'biasa'
    ) {
        $this->onQueue('default');
    }

    public function handle(
        ScanBiasaService $scanBiasa,
        ScanIntensService $scanIntens,
        \App\Services\RAGService $ragService
    ): void {
        try {
            $this->scan->update(['progress_step' => 'Memulai Pemindaian...', 'progress_persen' => 5, 'pipeline_stage' => 1]);

            // === AUDIT LOG: Scan dimulai ===
            AuditLog::create([
                'user_id'     => $this->scan->user_id,
                'action'      => 'scan_started',
                'description' => "[Scan #{$this->scan->id}] Mode: {$this->modeScan} | Target: {$this->url}",
                'ip_address'  => null,
                'user_agent'  => 'Queue Worker',
            ]);

            $dataMentah = [];
            
            if ($this->modeScan === 'intens') {
                // Stage 1: Rekon & Aset
                $this->scan->update(['progress_step' => 'Rekon & Aset — WHOIS, DNS, IP Geolocation...', 'progress_persen' => 10, 'pipeline_stage' => 1]);
                $dataMentah = $scanIntens->scan($this->url, function (string $step, int $persen) {
                    // Map progress persen ke pipeline stages:
                    // 0-25 → stage 1 (Rekon), 25-40 → stage 2 (Fingerprint),
                    // 40-55 → stage 3 (Keamanan), 55-62 → stage 4 (SSL)
                    $stage = match(true) {
                        $persen < 25 => 1,
                        $persen < 40 => 2,
                        $persen < 55 => 3,
                        $persen < 62 => 4,
                        default      => 4,
                    };
                    $this->scan->update([
                        'progress_step'   => $step,
                        'progress_persen' => $persen,
                        'pipeline_stage'  => $stage,
                        'updated_at'      => now(),
                    ]);
                });
                $this->scan->update(['progress_step' => 'Pemindaian Selesai — Mengolah Data...', 'progress_persen' => 62, 'pipeline_stage' => 4]);
            } else {
                // Scan biasa: stage 1→3 saja (tidak ada intens)
                $this->scan->update(['progress_step' => 'Pemindaian Biasa Berjalan...', 'progress_persen' => 35, 'pipeline_stage' => 2]);
                $dataMentah = $scanBiasa->scan($this->url);
                $this->scan->update(['progress_persen' => 55, 'pipeline_stage' => 3]);
            }

            $useAi = $this->scan->mode_ai !== 'tanpa_ai';
            $useRag = $this->scan->mode_rag === 'dengan_rag';

            if (!$useAi) {
                // Stage 6: Finalisasi (tanpa AI) — simpan seluruh temuan dulu SEBELUM status = 'selesai'
                $this->scan->update(['progress_step' => 'Finalisasi Laporan (Tanpa AI)...', 'progress_persen' => 92, 'pipeline_stage' => 6]);
                $this->persistSubdomainsAndTakeoverRisks($dataMentah);
                $this->persistDefacementAndLoginFindings($dataMentah);

                $this->scan->update([
                    'status' => 'selesai',
                    'data_mentah' => $dataMentah,
                    'skor_keamanan' => $dataMentah['skor_reputasi'] ?? 50,
                    'teknologi_terdeteksi' => $dataMentah['teknologi'] ?? [],
                    'tech_stack' => $dataMentah['tech_stack_structured'] ?? null,
                    'screenshot_path' => $dataMentah['screenshot_url'] ?? null,
                    'progress_step' => 'Selesai!',
                    'progress_persen' => 100,
                    'pipeline_stage' => 6,
                    'selesai_at' => now(),
                ]);
                $this->notifyScanCompleteViaWa($this->scan);
                return;
            }

            // Stage 5: Threat Intelligence
            $this->scan->update(['progress_step' => 'Threat Intelligence — Korelasi CVE & ML Prediction...', 'progress_persen' => 68, 'pipeline_stage' => 5]);

            // Ekstraksi Fingerprint Layanan & Korelasi CVE NVD
            $correlator    = app(\App\Services\UrlVulnerabilityCorrelator::class);
            $nvdRagService = app(\App\Services\NVDRAGService::class);

            $fingerprint   = $correlator->extractFingerprint($dataMentah);
            $candidateCves = $correlator->getSpecificCandidateCveIds($fingerprint);
            $targetedQuery = $correlator->buildTargetedQuery($this->url, $dataMentah, $fingerprint);
            $threatGuide   = $correlator->formatThreatAnalysisGuide($fingerprint, $candidateCves);

            $customKonteks = null;
            $customChunks  = null;

            if ($useRag) {
                $this->scan->update(['progress_step' => 'Korelasi Layanan & Dataset NVD CVE...', 'progress_persen' => 78, 'pipeline_stage' => 5]);
                $correlatedResult = $correlator->retrieveCorrelatedContext(
                    $targetedQuery,
                    $candidateCves,
                    $ragService,
                    $nvdRagService,
                    $fingerprint
                );
                $customKonteks = $correlatedResult['konteks'];
                $customChunks  = $correlatedResult['chunks'];
            }
            
            $tugas = <<<TUGAS
Kamu adalah Senior Penetration Tester dan Red Team Specialist berpengalaman 15+ tahun, spesialis dalam Web Application Security Assessment.
Lakukan analisis keamanan mendalam, komprehensif, dan setara laporan penetration testing profesional untuk target berikut.

TARGET: {$this->url}

{$threatGuide}

DATA MENTAH HASIL PEMINDAIAN (LENGKAP — termasuk nilai header HTTP aktual):
{$this->formatDataMentahRingkas($dataMentah)}

═══════════════════════════════════════════════════════════════════
INSTRUKSI ANALISIS (WAJIB DIPATUHI SEPENUHNYA):
═══════════════════════════════════════════════════════════════════

1. ANALISIS KOMPREHENSIF:
   - Analisis SEMUA aspek keamanan berdasarkan data di atas secara mendalam
   - Setiap temuan WAJIB dikaitkan dengan nilai header/konfigurasi/versi AKTUAL dari data scan
   - Jangan melewatkan temuan karena dianggap "minor" — informasi dan rendah tetap harus dilaporkan
   - Prioritaskan temuan yang memiliki bukti nyata (nilai header aktual, port terbuka, file terekspos)

2. ATURAN KEBENARAN DATA & ANTI-HALUSINASI (WAJIB MUTLAK):
   - DILARANG KERAS mengklaim port jaringan terbuka (seperti FTP/21, SSH/22, Telnet/23, SMB/445, MySQL/3306) KECUALI nomor port tersebut tertulis eksplisit pada bagian "Port Terbuka". Port yang berstatus tertutup TIDAK BOLEH disebut terbuka di ringkasan maupun simulasi serangan!
   - Jika target berada di balik Cloudflare/CDN dan port 8080/8443 terbuka, catat bahwa itu adalah port proxy tepi Cloudflare (bukan layanan internal).
   - Evaluasi CVE HANYA jika versi komponen yang terdeteksi benar-benar berada dalam rentang versi rentan (jangan menuduh versi yang sudah ditambal, dan jangan menyebut produk seperti WordPress/SharePoint/Microsoft Edge jika tidak terdeteksi).
   - Laporkan juga temuan faktual dari data scan seperti: ketiadaan Security Headers kritis (CSP, HSTS, X-Frame-Options, X-Content-Type-Options), eksposur versi server/PHP pada header (X-Powered-By), ketiadaan proteksi anti-spoofing email (SPF/DKIM/DMARC), cookie tanpa flag aman, serta endpoint login/dashboard sensitif yang terekspos (kecuali file standar publik seperti robots.txt/sitemap.xml).

3. FIELD "lokasi" — WAJIB SPESIFIK:
   - Gunakan nilai AKTUAL dari data scan: URL lengkap, nama header persis, nilai cookie, nomor port
   - Contoh BENAR: "https://target.com/wp-admin/", "Header: X-Powered-By: PHP/7.4.3", "Cookie: PHPSESSID (tanpa HttpOnly)"
   - Contoh SALAH: "header HTTP", "cookie sesi", "halaman admin"

4. FIELD "evidence" — KUTIP DATA MENTAH:
   - Kutip nilai eksak dari response headers, HTTP status code, versi software, banner port
   - Contoh: "Server: Apache/2.4.49 terdeteksi dari HTTP response header", "Port 22 terbuka, banner: OpenSSH_8.2p1"
   - Jika tidak ada bukti langsung: isi string kosong ""

5. KUALITAS DESKRIPSI & PENILAIAN CVSS v3.1 WAJIB:
   - Minimal 4-5 kalimat per temuan: (a) apa kerentanannya, (b) mekanisme eksploitasi, (c) tools/teknik penyerang, (d) dampak bisnis nyata
   - Untuk SETIAP temuan, WAJIB tentukan vektor CVSS v3.1 realistis dalam format standar resmi FIRST:
     "CVSS:3.1/AV:<N|A|L|P>/AC:<L|H>/PR:<N|L|H>/UI:<N|R>/S:<U|C>/C:<N|L|H>/I:<N|L|H>/A:<N|L|H>"
     (contoh: "CVSS:3.1/AV:N/AC:H/PR:L/UI:R/S:U/C:L/I:N/A:L"), hitung "cvss_score" (0.0-10.0), dan isi "cvss_penjelasan" (2-3 kalimat Bahasa Indonesia yang menjelaskan alasan pemilihan metrik vektor CVSS dan dampaknya terhadap target).
   - remediasi: minimal 3 langkah konkret dengan konfigurasi/perintah spesifik (bukan hanya "perbarui software")
   - Contoh remediasi baik: "Tambahkan header 'Content-Security-Policy: default-src https:; frame-ancestors none;' ke konfigurasi Nginx/Apache di blok server/vhost"

6. RINGKASAN EKSEKUTIF: minimal 4 kalimat — postur keamanan keseluruhan, risiko tertinggi, dan rekomendasi prioritas
7. RINGKASAN TEKNIS: minimal 6 kalimat — semua dimensi kerentanan teknis yang ditemukan

KALIBRASI SKOR (WAJIB DIIKUTI):
- skor_keamanan 85-100: hanya jika semua header lengkap, SSL valid, tidak ada temuan kritis/tinggi
- skor_keamanan 65-84: temuan rendah/informasi saja, header sebagian hilang
- skor_keamanan 45-64: ada temuan sedang atau beberapa header missing kritis
- skor_keamanan 25-44: ada temuan tinggi atau CORS/Cookie tidak aman
- skor_keamanan 0-24: ada temuan kritis atau terdeteksi malware/backdoor
- verdict "aman": skor >= 75, TIDAK ada temuan tinggi/kritis
- verdict "perhatian": skor 45-74, atau ada temuan sedang
- verdict "berbahaya": skor < 45, atau ada temuan tinggi/kritis

KALIBRASI CONFIDENCE:
- tingkat_kepercayaan "tinggi": kerentanan terdeteksi langsung dari nilai header/cookie/banner/port aktual
- tingkat_kepercayaan "sedang": kerentanan logis dari teknologi terdeteksi tapi tidak dikonfirmasi nilai aktual
- tingkat_kepercayaan "rendah": inferensi berdasarkan pola umum tanpa bukti konkret

KALIBRASI SIMULASI SERANGAN:
- skor_kemungkinan dan skor_dampak HARUS proporsional dengan severity temuan tertinggi
- Jika semua LOW/INFO: max kemungkinan 3, max dampak 3
- Jika ada MEDIUM: max kemungkinan 6, max dampak 6
- Jika ada HIGH: max kemungkinan 8, max dampak 8
- Hanya CRITICAL: bisa 9-10

FORMAT OUTPUT JSON (hanya JSON murni, tanpa markdown, tanpa komentar):
{
  "skor_keamanan": <0-100, dikalibrasi sesuai panduan>,
  "verdict": "<aman|perhatian|berbahaya>",
  "ringkasan_eksekutif": "<min 4 kalimat: postur keamanan, risiko bisnis tertinggi, komponen paling rentan, rekomendasi prioritas>",
  "ringkasan_teknis": "<min 6 kalimat: semua dimensi kerentanan teknis, teknologi stack, header yang hilang, konfigurasi salah, implikasi serangan>",
  "confidence_score": <0.0-1.0, proporsi temuan berbasis bukti nyata>,
  "temuan": [
    {
      "tipe": "<tipe kerentanan: missing_security_header|ssl_weakness|cors_misconfiguration|exposed_sensitive_file|rce|sqli|xss|dll>",
      "tingkat_keparahan": "<kritis|tinggi|sedang|rendah|informasi>",
      "judul": "<judul singkat dan deskriptif, bahasa Indonesia>",
      "deskripsi": "<min 4-5 kalimat: (a) apa kerentanannya, (b) mekanisme eksploitasi konkret, (c) tools/teknik penyerang, (d) dampak bisnis>",
      "lokasi": "<URL lengkap/nama header/nama cookie/port AKTUAL dari data scan — wajib spesifik>",
      "evidence": "<kutipan nilai aktual dari response: header, status code, banner, versi — atau string kosong jika tidak ada bukti langsung>",
      "nomor_baris": null,
      "kode_rentan": null,
      "kode_aman": null,
      "cve_id": "<CVE-xxxx-xxxxx atau null>",
      "cwe_id": "<CWE-xxx>",
      "cvss_score": <0.0-10.0 sesuai rumus FIRST CVSS v3.1 dari cvss_vector>,
      "cvss_vector": "<CVSS:3.1/AV:N/AC:H/PR:L/UI:R/S:U/C:L/I:N/A:L>",
      "cvss_penjelasan": "<2-3 kalimat Bahasa Indonesia menjelaskan alasan tiap metrik utama pada vektor CVSS dan tingkat risikonya>",
      "teknik_attck": "<MITRE ATT&CK ID dan nama teknik>",
      "remediasi": "<min 3 langkah konkret dengan konfigurasi/perintah spesifik, bahasa Indonesia>",
      "estimasi_usaha": "<mudah|sedang|sulit>",
      "tingkat_kepercayaan": "<rendah|sedang|tinggi>"
    }
  ],
  "simulasi_serangan": [
    {
      "temuan_index": 0,
      "nama_skenario": "<nama skenario spesifik untuk temuan ke-0, bahasa Indonesia>",
      "profil_penyerang": "<script_kiddie|penyerang_oportunistik|penyerang_tertarget|ancaman_internal>",
      "narasi_eksekutif": "<2-3 kalimat dampak bisnis potensial khusus temuan ini, bahasa Indonesia>",
      "narasi_teknis": "<step-by-step detail: tools spesifik (Burp Suite/Terminal/Browser), payload, teknik evasion, post-exploitation — min 5-6 kalimat, bahasa Indonesia>",
      "skor_kemungkinan": <1-10 dikalibrasi>,
      "skor_dampak": <1-10 dikalibrasi>,
      "rantai_serangan": [
        "Langkah 1: Pengintaian — deskripsi aktivitas rekon spesifik terhadap target ini",
        "Langkah 2: Inspeksi HTTP — identifikasi header/parameter rentan melalui Proxy/Terminal",
        "Langkah 3: Eksploitasi — uji payload terkontrol menggunakan Repeater/Browser/CLI",
        "Langkah 4: Dampak & Mitigasi — evaluasi dampak potensial dan perbaikan"
      ],
      "fase_attck": [
        "TA0001 - Initial Access: T1190 Exploit Public-Facing Application",
        "TA0007 - Discovery: T1046 Network Service Scanning"
      ]
    }
  ]
}
CATATAN SIMULASI WAJIB: Buat tepat 1 objek pada array "simulasi_serangan" untuk SETIAP temuan pada array "temuan" di atas, dengan "temuan_index" mulai dari 0, 1, 2, dst!
TUGAS;

            // Stage 6: Analisis AI
            $this->scan->update(['progress_step' => 'AI Sedang Mensintesis Laporan...', 'progress_persen' => 85, 'pipeline_stage' => 6]);

            $selectedModel = !empty($this->scan->model_ai) ? trim($this->scan->model_ai) : null;
            $hasilAi = $ragService->analisis(
                $targetedQuery,
                $tugas,
                $useRag,
                $selectedModel,
                $this->scan->user_id,
                $customKonteks,
                $customChunks
            );

            $this->scan->update(['progress_step' => 'Menyimpan Temuan & Prediksi ML...', 'progress_persen' => 95, 'pipeline_stage' => 6]);

            $eksekutif = $hasilAi['ringkasan_eksekutif'] ?? null;
            $teknis = $hasilAi['ringkasan_teknis'] ?? null;
            if (is_array($eksekutif)) {
                $eksekutif = implode("\n", array_map(fn($e) => is_array($e) ? json_encode($e) : (string)$e, $eksekutif));
            }
            if (is_array($teknis)) {
                $teknis = implode("\n", array_map(fn($t) => is_array($t) ? json_encode($t) : (string)$t, $teknis));
            }

            // Validasi & bersihkan halusinasi temuan SEBELUM disimpan ke database
            $validatedTemuan = $this->validateAndReconcileFindings($hasilAi['temuan'] ?? [], $dataMentah);

            // PENTING: Simpan SELURUH Temuan, Evidence, Simulasi, & Subdomain TERLEBIH DAHULU
            // sebelum status diubah ke 'selesai', agar halaman hasil & PDF langsung lengkap tanpa perlu refresh!
            $mlService = app(MLPredictionService::class);
            $createdTemuanIds = [];
            $createdTemuanModels = [];

            foreach ($validatedTemuan as $t) {
                foreach (['deskripsi', 'remediasi', 'lokasi', 'judul', 'teknik_attck', 'cvss_penjelasan'] as $strField) {
                    if (isset($t[$strField]) && is_array($t[$strField])) {
                        $t[$strField] = implode("\n", array_map(fn($x) => is_array($x) ? json_encode($x) : (string) $x, $t[$strField]));
                    }
                }

                $mlResult = $mlService->predict($t);
                $cvssData = CvssCalculatorService::resolveFromRawFinding($t);

                $temuan = Temuan::create(array_merge(
                    ['scan_id' => $this->scan->id],
                    array_intersect_key($t, array_flip([
                        'tipe','tingkat_keparahan','judul','deskripsi','lokasi','nomor_baris',
                        'kode_rentan','kode_aman','cve_id','cwe_id','teknik_attck',
                        'remediasi','estimasi_usaha','tingkat_kepercayaan',
                    ])),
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

                $evidenceText = trim($t['evidence'] ?? '');
                if (!empty($evidenceText)) {
                    TemuanEvidence::create([
                        'temuan_id'   => $temuan->id,
                        'scan_id'     => $this->scan->id,
                        'tipe'        => 'http_response',
                        'label'       => 'Bukti Otomatis dari Scan AI',
                        'is_verified' => false,
                        'meta'        => ['content' => $evidenceText],
                    ]);
                }
            }

            $this->persistSubdomainsAndTakeoverRisks($dataMentah);
            $this->persistDefacementAndLoginFindings($dataMentah);

            SimulasiScenarioEnsureService::persistFromAiAndEnsure(
                $this->scan,
                $createdTemuanModels,
                $hasilAi['simulasi_serangan'] ?? [],
                $useAi
            );

            // Setelah seluruh baris temuan & simulasi tersimpan di DB, baru tandai 'selesai'
            $this->scan->update([
                'status'              => 'selesai',
                'data_mentah'         => $dataMentah,
                'skor_keamanan'       => $hasilAi['skor_keamanan'] ?? ($dataMentah['skor_reputasi'] ?? 50),
                'verdict'             => $hasilAi['verdict'] ?? null,
                'ringkasan_eksekutif' => $eksekutif,
                'ringkasan_teknis'    => $teknis,
                'confidence_score'    => $hasilAi['confidence_score'] ?? null,
                'rag_references'      => $hasilAi['rag_references'] ?? null,
                'rag_chunks_used'     => $hasilAi['_experiment_meta']['rag_chunks_used'] ?? null,
                'rag_avg_similarity'  => $hasilAi['_experiment_meta']['rag_avg_similarity'] ?? null,
                'teknologi_terdeteksi'=> $dataMentah['teknologi'] ?? [],
                'tech_stack'          => $dataMentah['tech_stack_structured'] ?? null,
                'screenshot_path'     => $dataMentah['screenshot_url'] ?? null,
                'progress_step'       => 'Selesai!',
                'progress_persen'     => 100,
                'pipeline_stage'      => 6,
                'selesai_at'          => now(),
            ]);

            // Dispatch job AI Fix (panduan perbaikan per temuan) di latar belakang
            foreach ($createdTemuanIds as $idx => $temuanId) {
                GenerateAiFixTemuan::dispatch($temuanId, $this->scan->user_id)
                    ->delay(now()->addSeconds(1 + $idx))
                    ->onQueue('default');
            }

            // === AUDIT LOG: Scan selesai ===
            $jumlahTemuan = $this->scan->temuan()->count();
            $skorAkhir    = $hasilAi['skor_keamanan'] ?? ($dataMentah['skor_reputasi'] ?? 50);
            AuditLog::create([
                'user_id'     => $this->scan->user_id,
                'action'      => 'scan_completed',
                'description' => "[Scan #{$this->scan->id}] Target: {$this->url} | Skor: {$skorAkhir}/100 | Temuan: {$jumlahTemuan} | Mode: {$this->modeScan}",
                'ip_address'  => null,
                'user_agent'  => 'Queue Worker',
            ]);

            $this->notifyScanCompleteViaWa($this->scan);

        } catch (\Throwable $e) {
            Log::error("Analisis URL gagal: " . $e->getMessage());
            try {
                // Detect AI quota exhaustion error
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
                // === AUDIT LOG: Scan gagal ===
                AuditLog::create([
                    'user_id'     => $this->scan->user_id,
                    'action'      => 'scan_failed',
                    'description' => "[Scan #{$this->scan->id}] Target: {$this->url} | Error: " . substr($e->getMessage(), 0, 300),
                    'ip_address'  => null,
                    'user_agent'  => 'Queue Worker',
                ]);
            } catch (\Throwable $t) {
                Log::error("Gagal update status scan ke gagal: " . $t->getMessage());
            }
        }
    }

    /**
     * Handle a job failure.
     */
    public function failed(?\Throwable $exception): void
    {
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
        } catch (\Throwable $t) {
            // Abaikan jika DB gagal agar tidak menyamarkan error utama
        }

        try {
            Log::error("Job ProsesAnalisisURL failed(): " . ($exception ? $exception->getMessage() : 'No exception'));
        } catch (\Throwable $t) {
            // Abaikan jika log file tidak bisa dibuka (permission denied)
        }
    }

    /**
     * Format ringkasan data mentah scan untuk dikirim ke AI (menghindari token limit).
     */
    protected function formatDataMentahRingkas(array $data): string
    {
        $parts = [];

        // Reputasi & VirusTotal
        if (!empty($data['virustotal'])) {
            $vt = $data['virustotal'];
            $parts[] = "=== VIRUSTOTAL ===";
            $parts[] = "Malicious: " . ($vt['malicious_count'] ?? 0) . " engines";
            $parts[] = "Stats: " . json_encode($vt['stats'] ?? []);
            if (!empty($vt['categories'])) {
                $parts[] = "Kategori: " . implode(', ', array_slice((array)$vt['categories'], 0, 5));
            }
        }

        // ── RAW HTTP RESPONSE HEADERS (BARU — bukti langsung untuk AI) ──────
        if (!empty($data['security_headers']['semua_headers']) || !empty($data['headers'])) {
            $rawHeaders = $data['security_headers']['semua_headers'] ?? $data['headers'] ?? [];
            if (!empty($rawHeaders)) {
                $parts[] = "\n=== RAW HTTP RESPONSE HEADERS (NILAI AKTUAL) ===";
                $keysOfInterest = [
                    'server','x-powered-by','x-aspnet-version','x-aspnetmvc-version',
                    'content-security-policy','x-frame-options','x-xss-protection',
                    'strict-transport-security','x-content-type-options','referrer-policy',
                    'permissions-policy','access-control-allow-origin','access-control-allow-credentials',
                    'set-cookie','via','x-varnish','x-cache','x-forwarded-for',
                    'cf-ray','x-envoy-upstream-service-time','x-request-id',
                ];
                foreach ($keysOfInterest as $key) {
                    $val = $rawHeaders[strtolower($key)] ?? $rawHeaders[$key] ?? null;
                    if ($val !== null) {
                        $valStr = is_array($val) ? implode(' | ', $val) : (string)$val;
                        $parts[] = "  {$key}: " . mb_substr($valStr, 0, 200);
                    }
                }
                // Header keamanan yang HILANG — penting untuk temuan
                $secHeaders = [
                    'content-security-policy','x-frame-options','x-content-type-options',
                    'strict-transport-security','permissions-policy','referrer-policy',
                ];
                $missing = [];
                foreach ($secHeaders as $h) {
                    if (empty($rawHeaders[strtolower($h)]) && empty($rawHeaders[$h])) {
                        $missing[] = $h;
                    }
                }
                if (!empty($missing)) {
                    $parts[] = "  ⚠ HEADER KEAMANAN TIDAK ADA: " . implode(', ', $missing);
                }
            }
        }

        // Security Headers (scoring)
        if (!empty($data['security_headers'])) {
            $headers = $data['security_headers'];
            $parts[] = "\n=== SECURITY HEADERS ANALYSIS ===";
            $parts[] = "Skor: " . ($headers['skor'] ?? 0) . "/100";
            if (!empty($headers['missing'])) {
                $parts[] = "Header Hilang (Kritis): " . implode(', ', array_slice($headers['missing'], 0, 10));
            }
            if (!empty($headers['headers_sensitif'])) {
                $parts[] = "Header Berbahaya (Mengekspos Info): ";
                foreach (array_slice($headers['headers_sensitif'], 0, 5) as $h => $info) {
                    $val = is_array($info) ? ($info['value'] ?? '') : $info;
                    $parts[] = "  - {$h}: {$val}";
                }
            }
        }

        // SSL
        if (!empty($data['ssl'])) {
            $ssl = $data['ssl'];
            $parts[] = "\n=== SSL/TLS ===";
            $parts[] = "Valid: " . ($ssl['valid'] ? 'Ya' : 'Tidak');
            $parts[] = "Status: " . ($ssl['status'] ?? 'unknown');
            if (!empty($ssl['issuer'])) $parts[] = "Issuer: " . $ssl['issuer'];
            if (!empty($ssl['protocol'])) $parts[] = "Protokol: " . $ssl['protocol'];
            if (!empty($ssl['cipher'])) $parts[] = "Cipher: " . $ssl['cipher'];
            if (!empty($ssl['weak_protocol'])) $parts[] = "⚠ Protokol Lemah Terdeteksi: " . (is_array($ssl['weak_protocol']) ? implode(', ', $ssl['weak_protocol']) : $ssl['weak_protocol']);
            if (!empty($ssl['weak_cipher'])) $parts[] = "⚠ Cipher Suite Lemah Terdeteksi: " . (is_array($ssl['weak_cipher']) ? implode(', ', $ssl['weak_cipher']) : $ssl['weak_cipher']);
            $parts[] = "Kadaluarsa: " . ($ssl['expires_at'] ?? 'N/A') . " (Sisa: " . ($ssl['days_until_expiry'] ?? '?') . " hari)";
            if (!empty($ssl['subject_alt_names'])) {
                $parts[] = "SAN: " . implode(', ', array_slice($ssl['subject_alt_names'], 0, 5));
            }
        }

        // Port Scan (HANYA tampilkan port yang BENAR-BENAR TERBUKA agar AI tidak halusinasi FTP/Telnet/SMB!)
        if (!empty($data['port_scan'])) {
            $ports = $data['port_scan'];
            $openPortNums = array_map('intval', $ports['open_ports'] ?? []);
            $parts[] = "\n=== PORT SCAN ===";
            if (!empty($openPortNums)) {
                $parts[] = "Port Terbuka (HANYA port ini yang terbuka): " . implode(', ', array_slice($openPortNums, 0, 25));
            } else {
                $parts[] = "Port Terbuka: Tidak ada port tambahan yang terbuka";
            }
            if (!empty($ports['critical_open'])) {
                $parts[] = "⚠ Port Kritis Terbuka: " . implode(', ', $ports['critical_open']);
            }
            if (!empty($ports['ports']) && is_array($ports['ports'])) {
                $openDetails   = [];
                $closedSummary = [];
                foreach ($ports['ports'] as $p) {
                    $pNum   = (int) ($p['port'] ?? 0);
                    $isOpen = (bool) ($p['open'] ?? (($p['status'] ?? '') === 'open')) || in_array($pNum, $openPortNums, true);
                    if ($isOpen) {
                        $desc = !empty($p['deskripsi']) ? " ({$p['deskripsi']})" : '';
                        $openDetails[] = "Port {$pNum}/" . ($p['protocol'] ?? 'tcp') . ": " . ($p['service'] ?? '') . " " . trim(($p['banner'] ?? '') . $desc);
                    } elseif ($pNum > 0) {
                        $closedSummary[] = "{$pNum} (" . ($p['service'] ?? 'tcp') . ")";
                    }
                }
                if (!empty($openDetails)) {
                    $parts[] = "Detail Port Terbuka:";
                    foreach (array_slice($openDetails, 0, 15) as $od) {
                        $parts[] = "  - " . trim($od);
                    }
                }
                if (!empty($closedSummary)) {
                    $parts[] = "Port TERTUTUP / AMAN (JANGAN dilaporkan terbuka): " . implode(', ', array_slice($closedSummary, 0, 20));
                }
            }
        }

        // Common Files
        $exposed = [];
        foreach ($data['common_files'] ?? [] as $f) {
            if ($f['terekspos'] ?? false) {
                $url   = $f['url'] ?? $f['path'] ?? '';
                $risk  = $f['risiko'] ?? 'unknown';
                $status = isset($f['status_code']) ? " [HTTP {$f['status_code']}]" : '';
                $exposed[] = "{$url} [{$risk}]{$status}";
            }
        }
        if (!empty($exposed)) {
            $parts[] = "\n=== FILE SENSITIF TEREKSPOS ===";
            foreach (array_slice($exposed, 0, 20) as $ex) $parts[] = "  " . $ex;
        }

        // DNS & Subdomain & Email Anti-Spoofing
        if (!empty($data['dns_recon'])) {
            $dns = $data['dns_recon'];
            $parts[] = "\n=== DNS RECON & EMAIL SECURITY ===";
            if (!empty($dns['ip_addresses'])) $parts[] = "IP: " . implode(', ', $dns['ip_addresses']);
            if (!empty($dns['cdn_waf'])) $parts[] = "CDN/WAF: " . implode(', ', $dns['cdn_waf']);
            if (!empty($dns['mx'])) $parts[] = "MX: " . implode(', ', array_slice($dns['mx'], 0, 3));
            if (!empty($dns['txt'])) $parts[] = "TXT: " . implode(', ', array_slice($dns['txt'], 0, 3));
            if (!empty($dns['ns'])) $parts[] = "NS: " . implode(', ', array_slice($dns['ns'], 0, 3));

            $emailSec = $dns['email_security'] ?? ($data['email_security'] ?? []);
            if (!empty($emailSec)) {
                $spf    = !empty($emailSec['spf']['ada']) ? 'ADA' : 'TIDAK ADA';
                $dkim   = !empty($emailSec['dkim']['ada']) ? 'ADA' : 'TIDAK ADA';
                $dmarc  = !empty($emailSec['dmarc']['ada']) ? 'ADA' : 'TIDAK ADA';
                $dnssec = !empty($emailSec['dnssec']) ? 'AKTIF' : 'NONAKTIF';
                $parts[] = "Postur Email Anti-Spoofing: SPF={$spf}, DKIM={$dkim}, DMARC={$dmarc}, DNSSEC={$dnssec}";
            }
        }
        if (!empty($data['subdomains']['interesting'])) {
            $parts[] = "Subdomain Menarik: " . implode(', ', array_slice($data['subdomains']['interesting'], 0, 10));
        }

        // CORS
        if (!empty($data['cors_config'])) {
            $cors = $data['cors_config'];
            if ($cors['vulnerable'] ?? false) {
                $parts[] = "\n⚠ CORS MISCONFIGURATION TERDETEKSI";
                $parts[] = "Masalah: " . implode(', ', $cors['masalah'] ?? []);
                if (!empty($cors['allow_origin'])) $parts[] = "Access-Control-Allow-Origin: " . $cors['allow_origin'];
                if (!empty($cors['allow_credentials'])) $parts[] = "Access-Control-Allow-Credentials: " . $cors['allow_credentials'];
            }
        }

        // Cookie Security
        if (!empty($data['cookie_security'])) {
            $cookie = $data['cookie_security'];
            $parts[] = "\n=== COOKIE SECURITY ===";
            $parts[] = "Skor: " . ($cookie['skor'] ?? 100) . "/100";
            if (!empty($cookie['masalah'])) {
                $parts[] = "Masalah: " . implode(', ', array_slice($cookie['masalah'], 0, 8));
            }
            if (!empty($cookie['cookies'])) {
                $parts[] = "Detail Cookie:";
                foreach (array_slice($cookie['cookies'], 0, 5) as $c) {
                    $nama   = $c['name'] ?? '?';
                    $flags  = [];
                    if (!($c['httponly'] ?? true)) $flags[] = 'NO HttpOnly';
                    if (!($c['secure'] ?? true)) $flags[] = 'NO Secure';
                    if (empty($c['samesite'])) $flags[] = 'NO SameSite';
                    if (!empty($flags)) $parts[] = "  - {$nama}: " . implode(', ', $flags);
                }
            }
        }

        // HTTP Methods
        if (!empty($data['http_methods'])) {
            $methods = $data['http_methods'];
            if (!empty($methods['berbahaya'])) {
                $parts[] = "\n⚠ HTTP METHOD BERBAHAYA: " . implode(', ', $methods['berbahaya']);
            }
            if (!empty($methods['allowed'])) {
                $parts[] = "Method yang Diizinkan: " . implode(', ', $methods['allowed']);
            }
        }

        // Server Info
        if (!empty($data['server_info'])) {
            $server = $data['server_info'];
            $parts[] = "\n=== SERVER INFO ===";
            if (!empty($server['ip'])) $parts[] = "IP: " . $server['ip'];
            if (!empty($server['server'])) $parts[] = "Server Header: " . $server['server'];
            if (!empty($server['country'])) $parts[] = "Negara: " . $server['country'];
            if (!empty($server['asn'])) $parts[] = "ASN: " . $server['asn'];
            if (!empty($server['org'])) $parts[] = "Organisasi: " . $server['org'];
        }

        // Teknologi & Tech Stack (DIPERLUAS)
        if (!empty($data['teknologi'])) {
            $parts[] = "\n=== TEKNOLOGI TERDETEKSI ===";
            $parts[] = implode(', ', array_slice($data['teknologi'], 0, 30));
        }
        if (!empty($data['tech_stack_structured'])) {
            $stack = $data['tech_stack_structured'];
            $parts[] = "\n=== TECH STACK TERSTRUKTUR ===";
            foreach ($stack as $kategori => $items) {
                if (!empty($items)) {
                    $vals = is_array($items) ? implode(', ', (array)$items) : $items;
                    $parts[] = "  {$kategori}: {$vals}";
                }
            }
        }

        // Login Audit (portal admin terbuka)
        if (!empty($data['login_audit']['portals'])) {
            $critPortals = array_filter($data['login_audit']['portals'], fn($p) => ($p['risiko'] ?? '') === 'kritis' && ($p['terbuka'] ?? false));
            if (!empty($critPortals)) {
                $parts[] = "\n⚠ PORTAL ADMIN TERBUKA (KRITIS):";
                foreach (array_slice($critPortals, 0, 5) as $p) {
                    $parts[] = "  - " . ($p['url'] ?? $p['path'] ?? '?') . " — " . ($p['deskripsi'] ?? '') . " [HTTP " . ($p['status_http'] ?? '?') . "]";
                }
            }
        }

        // Redirect Chain
        if (!empty($data['redirect_chain'])) {
            $chain = $data['redirect_chain'];
            if (count($chain) > 1) {
                $parts[] = "\n=== REDIRECT CHAIN (" . count($chain) . " langkah) ===";
                foreach (array_slice($chain, 0, 5) as $step) {
                    $parts[] = "  " . ($step['url'] ?? '') . " [HTTP " . ($step['status'] ?? '?') . "]";
                }
            }
        }

        // Defacement
        if (!empty($data['defacement_data']['is_defaced'])) {
            $def = $data['defacement_data'];
            $parts[] = "\n⚠ DEFACEMENT / KONTEN ILEGAL TERDETEKSI";
            $parts[] = "Tipe: " . ($def['type'] ?? 'unknown');
            $parts[] = "Confidence: " . ($def['confidence'] ?? 'unknown');
            $parts[] = "Ringkasan: " . ($def['summary'] ?? '');
        }

        // Skor Breakdown
        if (!empty($data['skor_breakdown'])) {
            $parts[] = "\n=== SKOR BREAKDOWN ===";
            foreach ($data['skor_breakdown'] as $key => $val) {
                $skor   = $val['skor'] ?? ($val['bonus'] ?? ($val['penalty'] ?? '?'));
                $bobot  = $val['bobot'] ?? '';
                $status = $val['status'] ?? '';
                $parts[] = "  {$key}: {$skor}" . ($bobot ? " (bobot {$bobot})" : '') . ($status ? " — {$status}" : '');
            }
        }

        return implode("\n", $parts);
    }

    /**
     * Saring temuan halusinasi AI sebelum disimpan (misal klaim port tertutup sebagai terbuka,
     * klaim header hilang padahal ada, atau robots.txt dianggap kritis).
     */
    protected function validateAndReconcileFindings(array $temuanList, array $dataMentah): array
    {
        $headersData = $dataMentah['security_headers']['headers_keamanan'] ?? [];
        $openPorts   = array_map('intval', $dataMentah['port_scan']['open_ports'] ?? []);
        $reconciled  = [];

        $portKeywordMap = [
            21   => ['port 21', 'layanan ftp', 'ftp terbuka'],
            22   => ['port 22', 'ssh terbuka'],
            23   => ['port 23', 'telnet terbuka', 'layanan telnet'],
            445  => ['port 445', 'smb terbuka', 'layanan smb'],
            3306 => ['port 3306', 'mysql terbuka'],
            5432 => ['port 5432', 'postgres terbuka', 'postgresql terbuka'],
            6379 => ['port 6379', 'redis terbuka'],
            27017=> ['port 27017', 'mongodb terbuka'],
        ];

        foreach ($temuanList as $t) {
            if (!is_array($t) || empty($t['judul'])) {
                continue;
            }
            $judul     = strtolower((string) ($t['judul'] ?? ''));
            $deskripsi = strtolower((string) ($t['deskripsi'] ?? ''));
            $lokasi    = strtolower((string) ($t['lokasi'] ?? ''));
            $combined  = "{$judul} {$lokasi} {$deskripsi}";

            // 1. Buang halusinasi missing header jika header sebenarnya ada dan baik
            $isFalseMissingHeader = false;
            foreach ($headersData as $headerName => $info) {
                $hLower = strtolower((string) $headerName);
                if (
                    str_contains($combined, $hLower) &&
                    (str_contains($judul, 'tidak ditemukan') || str_contains($judul, 'missing') || str_contains($judul, 'ketiadaan') || str_contains($judul, 'tidak diterapkan')) &&
                    str_contains($judul, $hLower)
                ) {
                    if (!empty($info['ada']) && ($info['status'] ?? '') === 'baik') {
                        $isFalseMissingHeader = true;
                        break;
                    }
                }
            }
            if ($isFalseMissingHeader) {
                continue;
            }

            // 2. Buang halusinasi port terbuka padahal port tersebut tertutup
            $isFalseOpenPort = false;
            foreach ($portKeywordMap as $pNum => $kws) {
                if (!in_array($pNum, $openPorts, true)) {
                    foreach ($kws as $kw) {
                        if (str_contains($judul, $kw) || str_contains($lokasi, "port {$pNum}") || str_contains($lokasi, ":{$pNum}")) {
                            $isFalseOpenPort = true;
                            break 2;
                        }
                    }
                }
            }
            if ($isFalseOpenPort) {
                continue;
            }

            // 3. Kalibrasi robots.txt / sitemap.xml agar tidak menjadi kritis/tinggi
            if (
                (str_contains($judul, 'robots.txt') || str_contains($lokasi, 'robots.txt') || str_contains($judul, 'sitemap.xml')) &&
                in_array(strtolower((string) ($t['tingkat_keparahan'] ?? '')), ['kritis', 'tinggi'], true)
            ) {
                $t['tingkat_keparahan'] = 'rendah';
                $t['judul'] = str_replace(['Kritis', 'Tinggi'], 'Informasi', (string) $t['judul']);
            }

            if (empty($t['tingkat_kepercayaan'])) {
                $t['tingkat_kepercayaan'] = 'sedang';
            }

            $reconciled[] = $t;
        }

        return $reconciled;
    }

    /**
     * Persist discovered subdomains to database and create findings for any detected takeover risks.
     */
    protected function persistSubdomainsAndTakeoverRisks(array $dataMentah): void
    {
        try {
            $subData = $dataMentah['subdomains'] ?? [];
            $subList = $subData['subdomains'] ?? [];
            $baseDomain = $subData['base_domain'] ?? (parse_url($this->url, PHP_URL_HOST) ?: $this->url);

            if (is_array($subList) && !empty($subList)) {
                foreach ($subList as $sub) {
                    $subdomainName = $sub['subdomain'] ?? ($sub['name'] ?? null);
                    if (empty($subdomainName)) continue;

                    AssetSubdomain::updateOrCreate(
                        [
                            'scan_id'   => $this->scan->id,
                            'subdomain' => $subdomainName,
                        ],
                        [
                            'user_id'           => $this->scan->user_id,
                            'root_domain'       => $baseDomain,
                            'ip_address'        => $sub['ip_address'] ?? null,
                            'cname'             => $sub['cname'] ?? null,
                            'status_http'       => $sub['status_http'] ?? null,
                            'is_alive'          => (bool) ($sub['is_alive'] ?? false),
                            'takeover_risk'     => (bool) ($sub['takeover_risk'] ?? false),
                            'takeover_service'  => $sub['takeover_service'] ?? null,
                            'takeover_evidence' => $sub['takeover_evidence'] ?? null,
                            'is_interesting'    => (bool) ($sub['is_interesting'] ?? ($sub['menarik'] ?? false)),
                            'server_header'     => $sub['server_header'] ?? null,
                            'page_title'        => $sub['page_title'] ?? null,
                        ]
                    );
                }
            }

            // Ciptakan temuan kritis otomatis untuk setiap takeover risk yang terkonfirmasi
            $takeoverRisks = $subData['takeover_risks'] ?? [];
            if (is_array($takeoverRisks) && !empty($takeoverRisks)) {
                foreach ($takeoverRisks as $tr) {
                    $subName = $tr['subdomain'] ?? ($tr['name'] ?? '-');
                    $svc = $tr['takeover_service'] ?? 'Cloud Provider';
                    $cname = $tr['cname'] ?? '-';
                    $evidence = $tr['takeover_evidence'] ?? '';

                    $takeoverPayload = [
                        'tipe'                => 'subdomain_takeover',
                        'tingkat_keparahan'   => 'kritis',
                        'judul'               => "Kerentanan Subdomain Takeover ({$svc}) pada {$subName}",
                        'deskripsi'           => "Subdomain {$subName} memiliki record CNAME yang menunjuk ke {$cname} ({$svc}), namun resource di target service tidak terdaftar atau telah dihapus (dangling CNAME). Penyerang dapat mendaftarkan resource tersebut di {$svc} untuk mengontrol penuh konten subdomain ini. Bukti: {$evidence}",
                        'lokasi'              => "DNS CNAME: {$subName} -> {$cname}",
                        'cwe_id'              => 'CWE-284',
                        'teknik_attck'        => 'T1584.001 - Compromise Infrastructure: Domains',
                        'remediasi'           => "1. Segera hapus DNS CNAME record dari DNS Manager untuk subdomain {$subName} jika tidak lagi digunakan.\n2. Jika subdomain masih diperlukan, daftarkan kembali nama project/bucket/app tersebut di akun {$svc} organisasi Anda sebelum diklaim oleh pihak luar.",
                        'prioritas_perbaikan' => 1,
                        'estimasi_usaha'      => 'mudah',
                        'tingkat_kepercayaan' => 'tinggi',
                    ];
                    $takeoverCvss = CvssCalculatorService::resolveFromRawFinding($takeoverPayload);

                    Temuan::firstOrCreate(
                        [
                            'scan_id' => $this->scan->id,
                            'judul'   => $takeoverPayload['judul'],
                        ],
                        array_merge($takeoverPayload, $takeoverCvss)
                    );
                }
            }
        } catch (\Throwable $e) {
            Log::warning("Gagal menyimpan asset_subdomains: " . $e->getMessage());
        }
    }

    /**
     * Simpan temuan keamanan otomatis untuk Defacement/Judol dan Eksposur Portal Administratif.
     */
    protected function persistDefacementAndLoginFindings(array $dataMentah): void
    {
        try {
            $defacement = $dataMentah['defacement_data'] ?? [];
            if (!empty($defacement['is_defaced'])) {
                $type = $defacement['type'] ?? 'classic_defacement';
                $isClassic = $type === 'classic_defacement';
                $judul = $isClassic 
                    ? "Indikasi Web Defacement & Modifikasi Konten Ilegal pada {$this->url}" 
                    : "Injeksi Konten Perjudian Ilegal / SEO-Spam (Slot Gacor) pada {$this->url}";
                
                $severity = $isClassic ? 'kritis' : 'tinggi';
                $summary = $defacement['summary'] ?? '';
                $snippets = implode("\n", $defacement['evidence_snippets'] ?? []);

                $defPayload = [
                    'tipe'                => 'defacement_or_seo_spam',
                    'tingkat_keparahan'   => $severity,
                    'judul'               => $judul,
                    'deskripsi'           => "{$summary}\n\nBukti Potongan Kode Terdeteksi:\n{$snippets}",
                    'lokasi'              => $this->url,
                    'cwe_id'              => 'CWE-73',
                    'teknik_attck'        => 'T1491.001 - Defacement: Internal Defacement',
                    'remediasi'           => "1. Lakukan audit integritas file (file integrity monitoring) dan periksa access log web server pada saat modifikasi terjadi.\n2. Bersihkan file tema, plugin, atau script database yang disusupi kata kunci judi atau defacement.\n3. Perbarui seluruh CMS, plugin, serta ganti seluruh password akun administrator dan database.",
                    'prioritas_perbaikan' => 1,
                    'estimasi_usaha'      => 'sedang',
                    'tingkat_kepercayaan' => $defacement['confidence'] ?? 'tinggi',
                ];
                $defCvss = CvssCalculatorService::resolveFromRawFinding($defPayload);

                Temuan::firstOrCreate(
                    [
                        'scan_id' => $this->scan->id,
                        'judul'   => $judul,
                    ],
                    array_merge($defPayload, $defCvss)
                );
            }

            $loginAudit = $dataMentah['login_audit'] ?? [];
            foreach ($loginAudit['portals'] ?? [] as $portal) {
                if (($portal['risiko'] ?? '') === 'kritis' && ($portal['terbuka'] ?? false)) {
                    $path = $portal['path'] ?? '/admin';
                    $portalPayload = [
                        'tipe'                => 'exposed_admin_interface',
                        'tingkat_keparahan'   => 'kritis',
                        'judul'               => "Eksposur Terbuka Antarmuka Manajemen Kritis ({$path})",
                        'deskripsi'           => "Antarmuka manajemen administratif {$portal['deskripsi']} di {$portal['url']} dapat diakses langsung oleh publik tanpa proteksi IP Whitelist atau autentikasi tingkat jaringan (HTTP {$portal['status_http']}).",
                        'lokasi'              => $portal['url'],
                        'cwe_id'              => 'CWE-284',
                        'teknik_attck'        => 'T1190 - Exploit Public-Facing Application',
                        'remediasi'           => "1. Batasi akses path {$path} hanya untuk IP address internal/VPN tim IT melalui konfigurasi Web Server (Nginx/Apache) atau WAF.\n2. Nonaktifkan atau hapus antarmuka manajemen jika tidak diperlukan di lingkungan production.",
                        'prioritas_perbaikan' => 1,
                        'estimasi_usaha'      => 'mudah',
                        'tingkat_kepercayaan' => 'tinggi',
                    ];
                    $portalCvss = CvssCalculatorService::resolveFromRawFinding($portalPayload);

                    Temuan::firstOrCreate(
                        [
                            'scan_id' => $this->scan->id,
                            'judul'   => $portalPayload['judul'],
                        ],
                        array_merge($portalPayload, $portalCvss)
                    );
                }
            }
        } catch (\Throwable $e) {
            Log::warning("Gagal menyimpan temuan defacement/login: " . $e->getMessage());
        }
    }
}

