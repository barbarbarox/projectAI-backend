<?php

namespace App\Services;

use App\Models\Scan;
use App\Models\SimulasiSerangan;
use App\Models\Temuan;
use Illuminate\Support\Str;

class SimulasiStepEngineService
{
    /**
     * Build baseline Burp Suite Workbench state seeded directly from real scan data and finding details.
     */
    public function buildInitialBurpSeed(Scan $scan, SimulasiSerangan $simulasi): array
    {
        $temuan = $simulasi->temuan;
        $dataMentah = is_array($scan->data_mentah) ? $scan->data_mentah : [];
        $target = (string) ($scan->target ?: ($scan->nama_file ?: 'https://target.redsim.local'));

        $parsed = @parse_url(str_contains($target, '://') ? $target : ('https://' . $target)) ?: [];
        $host = $parsed['host'] ?? ($scan->tipe_scan === 'kode' ? 'app-source.local' : $target);
        $scheme = $parsed['scheme'] ?? 'https';
        $port = $parsed['port'] ?? ($scheme === 'http' ? 80 : 443);
        $basePath = $parsed['path'] ?? '/';
        if (!str_starts_with($basePath, '/')) {
            $basePath = '/' . $basePath;
        }

        // Extract vulnerable path from temuan lokasi if it is a URL or path
        $vulnPath = $basePath;
        if ($temuan && !empty($temuan->lokasi)) {
            $loc = trim((string) $temuan->lokasi);
            if (preg_match('/^https?:\/\/[^\/]+(\/.*)$/i', $loc, $m)) {
                $vulnPath = $m[1];
            } elseif (str_starts_with($loc, '/')) {
                $vulnPath = Str::before($loc, ' ');
            }
        }

        // Collect real response headers from scan data
        $rawHeaders = $dataMentah['security_headers']['semua_headers'] ?? ($dataMentah['headers'] ?? []);
        $headerLines = [];
        foreach (array_slice((array) $rawHeaders, 0, 14) as $k => $v) {
            $val = is_array($v) ? implode('; ', $v) : (string) $v;
            if (trim($k) !== '') {
                $headerLines[] = ucfirst((string) $k) . ': ' . mb_substr($val, 0, 180);
            }
        }
        if (empty($headerLines)) {
            $headerLines = [
                'Content-Type: text/html; charset=utf-8',
                'Cache-Control: no-store',
                'X-RedSim-Scan-Source: Data Scan Terverifikasi',
            ];
        }

        $baselineReq = "GET {$vulnPath} HTTP/2\nHost: {$host}\nUser-Agent: Mozilla/5.0 (RedSim Security Auditor)\nAccept: text/html,application/json;q=0.9,*/*;q=0.8\nConnection: close";
        $baselineRes = "HTTP/2 200 OK\n" . implode("\n", $headerLines) . "\n\n<!-- Baseline respons hasil pemindaian {$target} -->";

        // Build Sitemap nodes grounded on scan data
        $sitemap = [
            [
                'id'     => 'sm-root',
                'path'   => '/',
                'method' => 'GET',
                'status' => 200,
                'length' => 2408,
                'mime'   => 'HTML',
                'time'   => now()->format('H:i:s'),
                'note'   => 'Halaman utama target',
            ],
        ];

        if ($vulnPath !== '/') {
            $sitemap[] = [
                'id'     => 'sm-vuln',
                'path'   => $vulnPath,
                'method' => 'GET',
                'status' => 200,
                'length' => 1480,
                'mime'   => 'HTML/JSON',
                'time'   => now()->format('H:i:s'),
                'note'   => $temuan ? ('Titik fokus temuan: ' . $temuan->judul) : 'Endpoint target skenario',
            ];
        }

        foreach (array_slice($dataMentah['common_files'] ?? [], 0, 6) as $i => $f) {
            if (!($f['terekspos'] ?? false)) {
                continue;
            }
            $fPath = (string) ($f['path'] ?? '/sensitive');
            if (!str_starts_with($fPath, '/')) {
                $fPath = '/' . $fPath;
            }
            $sitemap[] = [
                'id'     => 'sm-file-' . $i,
                'path'   => $fPath,
                'method' => 'GET',
                'status' => (int) ($f['status_code'] ?? 200),
                'length' => 512,
                'mime'   => str_contains($fPath, 'json') ? 'JSON' : 'Text',
                'time'   => now()->format('H:i:s'),
                'note'   => 'File sensitif terdeteksi scan (' . ($f['risiko'] ?? 'info') . ')',
            ];
        }

        foreach (array_slice($dataMentah['login_audit']['portals'] ?? [], 0, 4) as $i => $p) {
            if (!($p['terbuka'] ?? false)) {
                continue;
            }
            $pPath = (string) ($p['path'] ?? '/login');
            $sitemap[] = [
                'id'     => 'sm-portal-' . $i,
                'path'   => $pPath,
                'method' => 'GET',
                'status' => (int) ($p['status_http'] ?? 200),
                'length' => 1820,
                'mime'   => 'HTML',
                'time'   => now()->format('H:i:s'),
                'note'   => 'Portal autentikasi terdeteksi (' . ($p['risiko'] ?? 'info') . ')',
            ];
        }

        $cookieSample = '';
        if (!empty($dataMentah['cookie_security']['cookies'][0])) {
            $ck = $dataMentah['cookie_security']['cookies'][0];
            $cookieSample = ($ck['name'] ?? 'session') . '=' . ($ck['value'] ?? 'eyJhbGciOiJIUzI1NiJ9');
        }
        $decoderSample = $cookieSample ?: ('target=' . rawurlencode($target) . '&issue=' . rawurlencode($temuan?->cwe_id ?: 'CWE-200'));

        $initialEntry = [
            'id'           => 1,
            'time'         => now()->format('H:i:s'),
            'tool'         => 'Proxy',
            'host'         => $host,
            'method'       => 'GET',
            'url'          => $vulnPath,
            'status'       => 200,
            'length'       => strlen($baselineRes),
            'mime'         => 'HTML',
            'duration_ms'  => 92,
            'in_scope'     => true,
            'note'         => 'Baseline capture dari data scan awal',
            'request_raw'  => $baselineReq,
            'response_raw' => $baselineRes,
        ];

        $issueDef = [
            'judul'       => $temuan?->judul ?? $simulasi->nama_skenario,
            'severity'    => strtoupper((string) ($temuan?->tingkat_keparahan ?? 'sedang')),
            'cwe'         => $temuan?->cwe_id ?? '-',
            'cve'         => $temuan?->cve_id ?? '-',
            'attck'       => $temuan?->teknik_attck ?? ($simulasi->fase_attck[0] ?? '-'),
            'deskripsi'   => $temuan?->deskripsi ?? $simulasi->narasi_eksekutif,
            'remediasi'   => $temuan?->remediasi ?? 'Terapkan hardening konfigurasi sesuai standar OWASP.',
        ];

        return [
            'host'       => $host,
            'port'       => $port,
            'scheme'     => $scheme,
            'target_url' => $target,
            'sitemap'    => $sitemap,
            'scope'      => [
                [
                    'protocol' => strtoupper($scheme),
                    'host'     => $host,
                    'port'     => (string) $port,
                    'file'     => '.*',
                    'enabled'  => true,
                    'status'   => 'Included in scope (Simulasi RedSim)',
                ],
            ],
            'issue_definition' => $issueDef,
            'proxy_history'    => [$initialEntry],
            'intercept'        => [
                'enabled'      => true,
                'status_label' => 'Permintaan menunggu peninjauan analis (Simulasi)',
                'request_raw'  => $baselineReq,
                'response_raw' => $baselineRes,
            ],
            'websockets'       => [],
            'match_replace'    => [
                [
                    'enabled' => true,
                    'type'    => 'Request header',
                    'match'   => '^User-Agent:.*$',
                    'replace' => 'User-Agent: Mozilla/5.0 (RedSim Security Lab)',
                    'comment' => 'Identifikasi agen simulasi edukatif RedSim',
                ],
            ],
            'repeater_tabs' => [
                [
                    'id'          => 1,
                    'title'       => '1  ' . Str::limit($vulnPath, 26),
                    'target_host' => "{$host}:{$port}",
                    'status_text' => '200 OK',
                    'duration_ms' => 92,
                    'bytes'       => strlen($baselineRes),
                    'request_raw' => $baselineReq,
                    'response_raw'=> $baselineRes,
                    'note'        => 'Baseline siap dimodifikasi di Repeater',
                ],
            ],
            'intruder' => [
                'attack_name' => 'Belum dijalankan — klik Tahap Uji Payload atau Eksploitasi',
                'target_url'  => $vulnPath,
                'status'      => 'Siap',
                'cases'       => [],
            ],
            'decoder' => [
                'input'         => $decoderSample,
                'encoding_hint' => 'PLAIN / URL',
                'decoded'       => urldecode($decoderSample),
                'note'          => 'Siap untuk encode, decode Base64/URL/Hex/HTML, atau hash SHA-256 secara langsung.',
            ],
            'comparer' => [
                'pair_a' => [
                    'label'       => 'A · Baseline',
                    'source'      => 'Proxy #1',
                    'description' => "GET {$vulnPath} · Baseline",
                    'captured'    => now()->format('H:i:s'),
                    'raw'         => $baselineRes,
                ],
                'pair_b' => [
                    'label'       => 'B · Follow-up',
                    'source'      => 'Menunggu Tahap Uji',
                    'description' => "GET {$vulnPath} · Menunggu uji payload",
                    'captured'    => now()->format('H:i:s'),
                    'raw'         => $baselineRes,
                ],
            ],
            'logger'    => [$initialEntry],
            'organizer' => [
                [
                    'id'            => 1,
                    'source'        => 'Proxy',
                    'method'        => 'GET',
                    'url'           => $vulnPath,
                    'status'        => 200,
                    'review_status' => 'Follow-up',
                    'comment'       => 'Baseline awal untuk skenario: ' . Str::limit($simulasi->nama_skenario, 70),
                    'note'          => $temuan?->judul ?? $simulasi->narasi_eksekutif,
                    'time'          => now()->format('H:i:s'),
                    'request_raw'   => $baselineReq,
                    'response_raw'  => $baselineRes,
                ],
            ],
        ];
    }

    /**
     * Execute 1 single AI request for a specific stage ($stepNumber) and persist cumulative artifacts.
     */
    public function generateAndPersistStep(
        Scan $scan,
        SimulasiSerangan $simulasi,
        int $stepNumber,
        int $userId,
        bool $regenerate = false
    ): array {
        $stagePlan = SimulasiScenarioEnsureService::buildStagePlan($simulasi, $scan);
        $totalSteps = count($stagePlan);

        $stageMeta = collect($stagePlan)->firstWhere('nomor', $stepNumber);
        if (!$stageMeta) {
            throw new \InvalidArgumentException("Tahap {$stepNumber} tidak valid.");
        }

        $state = is_array($simulasi->tahapan_state) ? $simulasi->tahapan_state : [];
        if (empty($state['burp_state'])) {
            $state['burp_state'] = $this->buildInitialBurpSeed($scan, $simulasi);
        }
        $stepsMap = is_array($state['steps'] ?? null) ? $state['steps'] : [];

        // Build prior steps digest so stage N+1 naturally builds upon stage 1..N
        $prevContextLines = [];
        ksort($stepsMap);
        foreach ($stepsMap as $num => $prevStep) {
            if ((int) $num >= $stepNumber) {
                continue;
            }
            $prevContextLines[] = sprintf(
                "Tahap %d (%s): %s | Temuan kunci: %s",
                (int) $num,
                $prevStep['judul'] ?? '-',
                Str::limit((string) ($prevStep['narasi_tahap'] ?? ''), 240),
                $prevStep['temuan_kunci'] ?? '-'
            );
        }
        $prevContext = !empty($prevContextLines)
            ? implode("\n", $prevContextLines)
            : 'Ini adalah tahap pertama simulasi (belum ada tahap sebelumnya).';

        $scanDigest = $this->buildScanContextDigest($scan, $simulasi);
        $prompt = $this->buildStepPrompt($scan, $simulasi, $stageMeta, $scanDigest, $prevContext, $totalSteps);

        $geminiService = app(GeminiService::class);
        $raw = $geminiService->generate($prompt, $scan->model_ai ?? null, true, $userId);
        $parsed = $this->parseJson($raw);

        if (!is_array($parsed) || (empty($parsed['narasi_tahap']) && empty($parsed['baris_terminal']) && empty($parsed['burp_artifacts']))) {
            throw new \RuntimeException('AI tidak menghasilkan data tahap simulasi yang valid. Silakan coba ulang tahap ini.');
        }

        $hydratedStep = $this->hydrateStepResult($parsed, $stageMeta, $scan, $simulasi, $state['burp_state']);

        // Store step result & merge cumulative Burp Workbench state
        $stepsMap[(string) $stepNumber] = $hydratedStep;
        $state['steps'] = $stepsMap;
        $state['burp_state'] = $this->mergeBurpArtifacts($state['burp_state'], $hydratedStep['burp_artifacts'] ?? [], $stepNumber);

        // Update completed steps sorted
        $completed = array_map('intval', array_keys($stepsMap));
        sort($completed);
        $state['completed_steps'] = array_values(array_unique($completed));

        // Merge final / running analysis summary
        if (!empty($parsed['analisis_akhir']) && is_array($parsed['analisis_akhir'])) {
            $state['summary'] = $this->normalizeSummary($parsed['analisis_akhir'], $simulasi, $stepsMap);
        } elseif (empty($state['summary']) || $stepNumber === $totalSteps) {
            $state['summary'] = $this->buildRunningSummary($simulasi, $stepsMap);
        }

        $state['updated_at'] = now()->toIso8601String();
        $simulasi->update(['tahapan_state' => $state]);

        return [
            'stage'           => $hydratedStep,
            'burp_state'      => $state['burp_state'],
            'summary'         => $state['summary'],
            'completed_steps' => $state['completed_steps'],
        ];
    }

    /**
     * Simulate interactive Repeater "Send" request inside RedSim sandbox using user AI.
     */
    public function simulateRepeaterSend(
        Scan $scan,
        SimulasiSerangan $simulasi,
        string $requestRaw,
        string $targetHost,
        int $userId
    ): array {
        $digest = $this->buildScanContextDigest($scan, $simulasi);

        $prompt = <<<PROMPT
Kamu adalah HTTP Target Simulator dalam lingkungan edukatif RedSim (aman, terisolasi, tidak menyerang server asli).
Seorang analis mengubah permintaan HTTP di Burp Suite Repeater untuk menguji skenario: "{$simulasi->nama_skenario}".

FAKTA SCAN ASLI TARGET (jadikan acuan realistis, JANGAN mengarang port terbuka atau teknologi yang tidak ada):
{$digest}

PERMINTAAN HTTP DARI REPEATER PENGGUNA:
```http
{$requestRaw}
```

TUGAS:
Simulasikan HTTP Response mentah yang realistis terhadap target {$targetHost} berdasarkan permintaan di atas dan bukti scan asli.
- Jika payload mencoba eksploitasi pada kerentanan yang terkonfirmasi tinggi/kritis di scan, tunjukkan indikasi respons realistis + header "[X-RedSim-Simulation: Sandbox-Response]".
- Jika target tampak menolak/menampilkan halaman standar atau kerentanan bersifat header/config/rendah, tunjukkan respons HTTP yang realistis dan edukatif.
- Jawab HANYA JSON valid (tanpa markdown):
{
  "status_text": "200 OK",
  "duration_ms": 114,
  "response_raw": "HTTP/2 200 OK\nContent-Type: ...\nX-RedSim-Simulation: Sandboxed-Repeater\n\n...",
  "catatan_analis": "1-2 kalimat penjelasan singkat dalam Bahasa Indonesia mengenai apa yang terjadi pada respons simulasi ini."
}
PROMPT;

        $geminiService = app(GeminiService::class);
        $raw = $geminiService->generate($prompt, $scan->model_ai ?? null, true, $userId);
        $parsed = $this->parseJson($raw);

        if (!is_array($parsed) || empty($parsed['response_raw'])) {
            throw new \RuntimeException('Simulator Repeater gagal menyusun respons HTTP. Silakan coba lagi.');
        }

        $responseRaw = str_replace("\r\n", "\n", (string) $parsed['response_raw']);
        $statusText = (string) ($parsed['status_text'] ?? '200 OK');
        $durationMs = max(25, (int) ($parsed['duration_ms'] ?? 118));
        $bytes = strlen($responseRaw);
        $note = (string) ($parsed['catatan_analis'] ?? 'Respons simulasi Repeater selesai dievaluasi.');

        // Log Repeater send into persistent state
        $state = is_array($simulasi->tahapan_state) ? $simulasi->tahapan_state : [];
        if (empty($state['burp_state'])) {
            $state['burp_state'] = $this->buildInitialBurpSeed($scan, $simulasi);
        }

        preg_match('/^([A-Z]+)\s+(\S+)/', trim($requestRaw), $reqLine);
        $method = $reqLine[1] ?? 'GET';
        $urlPath = $reqLine[2] ?? '/';
        $statusCode = (int) (preg_match('/\b(\d{3})\b/', $statusText, $sm) ? $sm[1] : 200);

        $loggerList = $state['burp_state']['logger'] ?? [];
        $nextId = count($loggerList) + 1;
        $newEntry = [
            'id'           => $nextId,
            'time'         => now()->format('H:i:s'),
            'tool'         => 'Repeater',
            'host'         => $state['burp_state']['host'] ?? $targetHost,
            'method'       => $method,
            'url'          => $urlPath,
            'status'       => $statusCode,
            'length'       => $bytes,
            'mime'         => str_contains(strtolower($responseRaw), 'application/json') ? 'JSON' : 'HTML',
            'duration_ms'  => $durationMs,
            'in_scope'     => true,
            'note'         => $note,
            'request_raw'  => $requestRaw,
            'response_raw' => $responseRaw,
        ];
        array_unshift($loggerList, $newEntry);
        $state['burp_state']['logger'] = array_slice($loggerList, 0, 50);

        if (!empty($state['burp_state']['repeater_tabs'][0])) {
            $state['burp_state']['repeater_tabs'][0]['request_raw'] = $requestRaw;
            $state['burp_state']['repeater_tabs'][0]['response_raw'] = $responseRaw;
            $state['burp_state']['repeater_tabs'][0]['status_text'] = $statusText;
            $state['burp_state']['repeater_tabs'][0]['duration_ms'] = $durationMs;
            $state['burp_state']['repeater_tabs'][0]['bytes'] = $bytes;
            $state['burp_state']['repeater_tabs'][0]['note'] = $note;
        }

        $simulasi->update(['tahapan_state' => $state]);

        return [
            'status_text'  => $statusText,
            'duration_ms'  => $durationMs,
            'bytes'        => $bytes,
            'response_raw' => $responseRaw,
            'note'         => $note,
            'log_entry'    => $newEntry,
        ];
    }

    /**
     * Build rich, strictly grounded prompt for ONE single stage.
     */
    protected function buildStepPrompt(
        Scan $scan,
        SimulasiSerangan $simulasi,
        array $stageMeta,
        string $scanDigest,
        string $prevContext,
        int $totalSteps
    ): string {
        $stepNum = (int) $stageMeta['nomor'];
        $stageJudul = (string) $stageMeta['judul'];
        $toolUtama = (string) $stageMeta['tool_utama'];
        $burpTab = (string) $stageMeta['burp_tab'];
        $isLastStep = ($stepNum === $totalSteps);
        $temuan = $simulasi->temuan;
        $target = (string) ($scan->target ?: ($scan->nama_file ?: 'target'));

        $temuanDetail = $temuan
            ? "- Judul Temuan Terkait: {$temuan->judul}\n- Keparahan: {$temuan->tingkat_keparahan}\n- Lokasi: {$temuan->lokasi}\n- CWE/CVE: " . ($temuan->cwe_id ?: '-') . ' / ' . ($temuan->cve_id ?: '-') . "\n- Deskripsi: " . Str::limit((string) $temuan->deskripsi, 500)
            : "- Skenario Umum: {$simulasi->narasi_eksekutif}";

        $stageSpecificGuidance = match ($stepNum) {
            1 => "FOKUS TAHAP 1 (Pengintaian & Pemetaan): Isi 'burp_artifacts.sitemap_nodes' (3-5 endpoint nyata/relevan dari scan), 1-2 transaksi baseline di 'http_items', dan 5-8 baris Terminal CLI rekon (dig/curl/whatweb/nmap sesuai port yang benar-benar terbuka).",
            2 => "FOKUS TAHAP 2 (Inspeksi Lalu Lintas & Analisis Celah): Isi 'burp_artifacts.http_items' (2-4 permintaan & respons HTTP aktual dari scan yang menunjukkan celah/header/cookie), 'burp_artifacts.decoder_sample' (token/header/parameter untuk di-decode/analisis), dan baris terminal analisis header/respons.",
            3 => "FOKUS TAHAP 3 (Pengujian Eksploitasi & Manipulasi Payload PoC): Wajib isi LENGKAP 'burp_artifacts.repeater_item' (HTTP Request yang dimodifikasi + HTTP Response uji lengkap & realistis), 'burp_artifacts.intruder_attack' (5-6 kasus payload uji di tabel Intruder dengan status, panjang byte, dan observasi), DAN 'browser_preview' (URL, judul halaman, isi DOM simulasi, alert_triggered true/false sesuai tingkat bahaya temuan) serta 'kode_poc' jika relevan!",
            default => "FOKUS TAHAP 4 (Komparasi Dampak, Organizer & Mitigasi Final): Wajib isi 'burp_artifacts.comparer_pair' (perbandingan Baseline A vs Hasil Uji B beserta selisih barisnya), 'burp_artifacts.organizer_items' (1-2 bukti temuan tersimpan dengan catatan analis), dan isi 'analisis_akhir' secara mendalam & lengkap dalam Bahasa Indonesia.",
        };

        $finalBlockSchema = $isLastStep
            ? <<<FINAL
,
  "analisis_akhir": {
    "ringkasan_simulasi": "Ringkasan edukatif lengkap seluruh alur simulasi (3 kalimat Bahasa Indonesia, tegaskan mana data scan nyata & mana skenario hipotetis).",
    "analisis_dampak": "Analisis dampak potensial bisnis & teknis secara rinci dalam Bahasa Indonesia.",
    "vektor_serangan_utama": "Vektor serangan paling relevan berdasarkan temuan nyata.",
    "tingkat_kesulitan": "mudah|sedang|sulit|sangat_sulit",
    "rekomendasi_mitigasi": [
      "Langkah mitigasi teknis spesifik 1 (dengan header/kode/perintah nyata)",
      "Langkah mitigasi teknis spesifik 2",
      "Langkah mitigasi teknis spesifik 3"
    ]
  }
FINAL
            : '';

        return <<<PROMPT
Kamu adalah Red Team Specialist & Security Educator RedSim yang membuat SIMULASI EDUKATIF TAHAP {$stepNum} dari {$totalSteps}.
Seluruh simulasi berjalan AMAN di lingkungan RedSim berdasarkan data pemindaian nyata — hanya memproses 1 TAHAP INI agar hasilnya sangat rinci, akurat, dan realistis.

KONTEKS SKENARIO:
- Nama Skenario: {$simulasi->nama_skenario}
- Target: {$target}
- Profil Penyerang: {$simulasi->profil_penyerang}
- Skor Kemungkinan/Dampak: {$simulasi->skor_kemungkinan}/10 & {$simulasi->skor_dampak}/10
{$temuanDetail}

TAHAP SAAT INI:
- Nomor: {$stepNum} / {$totalSteps}
- Judul Rencana: {$stageJudul}
- Alat Utama Disarankan: {$toolUtama} (Tab Burp utama: {$burpTab})
- Arah Tahap Ini: {$stageSpecificGuidance}

RINGKASAN TAHAP SEBELUMNYA:
{$prevContext}

DATA PEMINDAIAN AKTUAL TARGET (FAKTA — JANGAN HALUSINASI PORT TERTUTUP ATAU PRODUK YANG TIDAK ADA):
{$scanDigest}

ATURAN WAJIB:
1. Semua narasi & penjelasan dalam BAHASA INDONESIA yang jelas, teknis, dan mudah dipelajari.
2. Wajib sertakan "evidence_type":
   - "verified_raw" jika bukti pada tahap ini merujuk data scan aktual (DNS/header/cookie/port/file asli yang terdeteksi).
   - "generated_scenario" jika tahap ini memodelkan pengujian/skenario hipotetis oleh AI (dan awali komentar_operator dengan "[SKENARIO HIPOTETIS] ").
3. JANGAN mengklaim "cookie dicuri" atau "sistem berhasil diambil alih" jika severity temuan adalah RENDAH atau INFORMASI; gunakan kalimat potensi risiko yang jujur.
4. {$stageSpecificGuidance}

KEMBALIKAN HANYA JSON VALID MURNI (tanpa ```json atau markdown di luar JSON):
{
  "nomor": {$stepNum},
  "judul": "{$stageJudul}",
  "fase_attck": "{$stageMeta['fase_attck']}",
  "tipe": "{$stageMeta['tipe']}",
  "tool_utama": "burpsuite|terminal|browser",
  "burp_tab_utama": "{$burpTab}",
  "evidence_type": "verified_raw|generated_scenario",
  "komentar_operator": "Catatan singkat analis Red Team (awali dengan [SKENARIO HIPOTETIS] jika generated_scenario)",
  "narasi_tahap": "Penjelasan teknis rinci 4-5 kalimat dalam Bahasa Indonesia: apa yang dilakukan pada tahap ini, mengapa penting, bagaimana membaca hasil alat, dan dampaknya.",
  "temuan_kunci": "Kesimpulan/temuan kunci dari tahap ini (2 kalimat Bahasa Indonesia).",
  "mitigasi_tahap": "1 poin pencegahan terkait tahap ini (Bahasa Indonesia).",
  "baris_terminal": [
    { "tipe": "command|output|info|warning|success|error", "teks": "isi baris terminal" }
  ],
  "browser_preview": {
    "url": "https://...",
    "tab_title": "Judul Halaman Simulasi",
    "status_label": "Simulasi Render Browser / PoC",
    "page_heading": "Judul atau status halaman web simulasi",
    "page_html_summary": "Deskripsi atau cuplikan konten halaman yang tampil di browser uji (3-4 baris).",
    "injected_payload": "<payload atau string uji jika relevan, atau kosong>",
    "alert_triggered": false,
    "alert_text": "",
    "response_note": "Catatan efek yang tampak di sisi browser"
  },
  "kode_poc": {
    "filename": "poc_tahap_{$stepNum}.py",
    "language": "python|http|bash|php|javascript",
    "code": "# Potongan kode / PoC uji jika relevan pada tahap ini"
  },
  "burp_artifacts": {
    "sitemap_nodes": [
      { "path": "/endpoint", "method": "GET", "status": 200, "length": 1420, "mime": "HTML", "note": "Keterangan endpoint" }
    ],
    "http_items": [
      {
        "time": "14:32:18",
        "tool": "Proxy",
        "host": "host.target",
        "method": "GET",
        "url": "/path",
        "status": 200,
        "length": 420,
        "mime": "HTML",
        "duration_ms": 98,
        "note": "Keterangan transaksi",
        "request_raw": "GET /path HTTP/2\nHost: host.target\nUser-Agent: Mozilla/5.0\nAccept: */*",
        "response_raw": "HTTP/2 200 OK\nContent-Type: text/html; charset=utf-8\n\n<html>...</html>"
      }
    ],
    "repeater_item": {
      "tab_title": "1  /endpoint",
      "target_host": "host.target:443",
      "status_text": "200 OK",
      "duration_ms": 115,
      "bytes": 460,
      "note": "Penjelasan perubahan request di Repeater",
      "request_raw": "GET /path?test=1 HTTP/2\nHost: host.target\nAccept: */*",
      "response_raw": "HTTP/2 200 OK\nContent-Type: application/json\n\n{\"status\":\"simulated\"}"
    },
    "intruder_attack": {
      "attack_name": "Nama pengujian Intruder",
      "target_url": "/path",
      "status": "Completed",
      "cases": [
        {
          "idx": 0,
          "payload": "payload-1",
          "status": 200,
          "length": 412,
          "duration_ms": 94,
          "observation": "Respons normal (baseline)",
          "request_raw": "GET /path?q=payload-1 HTTP/2\nHost: host.target",
          "response_raw": "HTTP/2 200 OK\nContent-Length: 412\n\n..."
        }
      ]
    },
    "decoder_sample": {
      "input": "nilai atau token/parameter relevan",
      "encoding_hint": "URL|BASE64|JWT|PLAIN",
      "decoded_preview": "hasil pembacaan atau penjelasan isi nilai",
      "note": "Konteks nilai yang didekode"
    },
    "comparer_pair": {
      "label_a": "A · Baseline",
      "source_a": "Proxy",
      "raw_a": "HTTP/2 200 OK\n...",
      "label_b": "B · Uji / Follow-up",
      "source_b": "Repeater",
      "raw_b": "HTTP/2 200 OK\n...",
      "summary": "Ringkasan perbedaan antara baseline dan hasil uji"
    },
    "organizer_items": [
      {
        "source": "Repeater",
        "method": "GET",
        "url": "/path",
        "status": 200,
        "review_status": "Reviewed",
        "comment": "Bukti penting tahap {$stepNum}",
        "note": "Penjelasan alasan bukti disimpan",
        "request_raw": "GET /path HTTP/2\nHost: host.target",
        "response_raw": "HTTP/2 200 OK\n..."
      }
    ]
  }{$finalBlockSchema}
}
PROMPT;
    }

    /**
     * Summarize factual scan evidence concisely for the AI prompt.
     */
    protected function buildScanContextDigest(Scan $scan, SimulasiSerangan $simulasi): string
    {
        $dm = is_array($scan->data_mentah) ? $scan->data_mentah : [];
        $parts = [];
        $parts[] = "Target: {$scan->target} | Tipe: {$scan->tipe_scan} | Mode: {$scan->mode_scan}";

        if (!empty($dm['server_info']['ip'])) {
            $parts[] = 'IP: ' . $dm['server_info']['ip'] . ' | Server: ' . ($dm['server_info']['server'] ?? '-');
        }
        if (!empty($dm['teknologi'])) {
            $parts[] = 'Teknologi Terdeteksi: ' . implode(', ', array_slice((array) $dm['teknologi'], 0, 10));
        }

        // Open ports only
        if (!empty($dm['port_scan']['open_ports'])) {
            $parts[] = 'Port Terbuka Nyata: ' . implode(', ', array_slice((array) $dm['port_scan']['open_ports'], 0, 15));
        }

        // Actual headers
        $rawHeaders = $dm['security_headers']['semua_headers'] ?? ($dm['headers'] ?? []);
        if (!empty($rawHeaders)) {
            $hdrStrings = [];
            foreach (array_slice((array) $rawHeaders, 0, 12) as $k => $v) {
                $val = is_array($v) ? implode('|', $v) : (string) $v;
                $hdrStrings[] = "{$k}: " . mb_substr($val, 0, 100);
            }
            $parts[] = 'HTTP Headers Aktual: ' . implode('; ', $hdrStrings);
        }

        if (!empty($dm['security_headers']['missing'])) {
            $parts[] = 'Header Keamanan Hilang: ' . implode(', ', array_slice((array) $dm['security_headers']['missing'], 0, 8));
        }

        if (!empty($dm['cookie_security']['masalah'])) {
            $parts[] = 'Masalah Cookie: ' . implode('; ', array_slice((array) $dm['cookie_security']['masalah'], 0, 5));
        }

        if (!empty($dm['ssl'])) {
            $parts[] = 'SSL: valid=' . (($dm['ssl']['valid'] ?? false) ? 'ya' : 'tidak') . ', proto=' . ($dm['ssl']['protocol'] ?? '-');
        }

        $temuan = $simulasi->temuan;
        if ($temuan) {
            if (!empty($temuan->kode_rentan)) {
                $parts[] = "Potongan Kode Rentan:\n" . Str::limit((string) $temuan->kode_rentan, 600);
            }
            if ($temuan->evidence && $temuan->evidence->isNotEmpty()) {
                $evText = $temuan->evidence->take(2)->map(fn($e) => $e->meta['content'] ?? ($e->nilai ?? ''))->filter()->implode(' | ');
                if ($evText !== '') {
                    $parts[] = 'Evidence Terkait: ' . Str::limit($evText, 400);
                }
            }
        }

        return implode("\n", $parts);
    }

    /**
     * Guarantee all expected keys exist neatly after AI JSON parsing.
     */
    protected function hydrateStepResult(
        array $parsed,
        array $stageMeta,
        Scan $scan,
        SimulasiSerangan $simulasi,
        array $burpSeed
    ): array {
        $evType = in_array(($parsed['evidence_type'] ?? ''), ['verified_raw', 'generated_scenario'], true)
            ? $parsed['evidence_type']
            : ((int) $stageMeta['nomor'] <= 2 ? 'verified_raw' : 'generated_scenario');

        $komentar = trim((string) ($parsed['komentar_operator'] ?? ''));
        if ($evType === 'generated_scenario' && !str_contains($komentar, 'HIPOTETIS')) {
            $komentar = '[SKENARIO HIPOTETIS] ' . ($komentar ?: $stageMeta['ringkasan_rencana']);
        } elseif ($komentar === '') {
            $komentar = $stageMeta['ringkasan_rencana'];
        }

        $toolUtama = in_array(($parsed['tool_utama'] ?? ''), ['burpsuite', 'terminal', 'browser'], true)
            ? $parsed['tool_utama']
            : $stageMeta['tool_utama'];

        $burpTab = in_array(($parsed['burp_tab_utama'] ?? ''), ['target', 'proxy', 'intruder', 'repeater', 'decoder', 'comparer', 'logger', 'organizer'], true)
            ? $parsed['burp_tab_utama']
            : $stageMeta['burp_tab'];

        // Ensure terminal lines always present for CLI mode and PDF
        $baris = [];
        foreach ((array) ($parsed['baris_terminal'] ?? []) as $b) {
            if (is_array($b) && isset($b['teks'])) {
                $baris[] = [
                    'tipe' => $b['tipe'] ?? 'output',
                    'teks' => (string) $b['teks'],
                ];
            }
        }
        if (empty($baris)) {
            $host = $burpSeed['host'] ?? 'target';
            $baris = [
                ['tipe' => 'command', 'teks' => "curl -sI https://{$host} | head -n 12"],
                ['tipe' => 'output', 'teks' => "HTTP/2 200 OK (Host: {$host})"],
                ['tipe' => 'info', 'teks' => $parsed['temuan_kunci'] ?? $stageMeta['ringkasan_rencana']],
            ];
        }

        // Normalize browser preview
        $bpRaw = is_array($parsed['browser_preview'] ?? null) ? $parsed['browser_preview'] : [];
        $browserPreview = [
            'url'               => (string) ($bpRaw['url'] ?? ($burpSeed['target_url'] ?? 'https://target.local')),
            'tab_title'         => (string) ($bpRaw['tab_title'] ?? $stageMeta['judul']),
            'status_label'      => (string) ($bpRaw['status_label'] ?? 'Simulasi Tab Browser (RedSim)'),
            'page_heading'      => (string) ($bpRaw['page_heading'] ?? ($simulasi->temuan?->judul ?? $stageMeta['judul'])),
            'page_html_summary' => (string) ($bpRaw['page_html_summary'] ?? ($parsed['narasi_tahap'] ?? $stageMeta['ringkasan_rencana'])),
            'injected_payload'  => (string) ($bpRaw['injected_payload'] ?? ''),
            'alert_triggered'   => (bool) ($bpRaw['alert_triggered'] ?? false),
            'alert_text'        => (string) ($bpRaw['alert_text'] ?? ''),
            'response_note'     => (string) ($bpRaw['response_note'] ?? ($parsed['temuan_kunci'] ?? '')),
        ];

        // Normalize PoC code snippet if present
        $kodePoc = null;
        if (!empty($parsed['kode_poc']['code'])) {
            $kodePoc = [
                'filename' => (string) ($parsed['kode_poc']['filename'] ?? 'poc_simulasi.py'),
                'language' => (string) ($parsed['kode_poc']['language'] ?? 'python'),
                'code'     => (string) $parsed['kode_poc']['code'],
            ];
        }

        $burpArt = is_array($parsed['burp_artifacts'] ?? null) ? $parsed['burp_artifacts'] : [];

        return [
            'nomor'             => (int) $stageMeta['nomor'],
            'judul'             => (string) ($parsed['judul'] ?? $stageMeta['judul']),
            'fase_attck'        => (string) ($parsed['fase_attck'] ?? $stageMeta['fase_attck']),
            'tipe'              => (string) ($parsed['tipe'] ?? $stageMeta['tipe']),
            'tool_utama'        => $toolUtama,
            'burp_tab_utama'    => $burpTab,
            'evidence_type'     => $evType,
            'komentar_operator' => $komentar,
            'narasi_tahap'      => (string) ($parsed['narasi_tahap'] ?? $stageMeta['ringkasan_rencana']),
            'temuan_kunci'      => (string) ($parsed['temuan_kunci'] ?? 'Tahap berhasil dianalisis berdasarkan konteks scan.'),
            'mitigasi_tahap'    => (string) ($parsed['mitigasi_tahap'] ?? ($simulasi->temuan?->remediasi ?? '')),
            'baris_terminal'    => $baris,
            'browser_preview'   => $browserPreview,
            'kode_poc'          => $kodePoc,
            'burp_artifacts'    => $burpArt,
            'executed_at'       => now()->format('d M Y, H:i:s') . ' WIB',
        ];
    }

    /**
     * Merge a completed stage's Burp artifacts into cumulative Burp Workbench state.
     */
    protected function mergeBurpArtifacts(array $burpState, array $art, int $stepNumber): array
    {
        $host = $burpState['host'] ?? 'target.local';
        $port = $burpState['port'] ?? 443;

        // 1. Sitemap nodes
        if (!empty($art['sitemap_nodes']) && is_array($art['sitemap_nodes'])) {
            $existingPaths = collect($burpState['sitemap'] ?? [])->pluck('path')->all();
            foreach ($art['sitemap_nodes'] as $idx => $node) {
                if (!is_array($node) || empty($node['path'])) {
                    continue;
                }
                if (!in_array($node['path'], $existingPaths, true)) {
                    $burpState['sitemap'][] = [
                        'id'     => "sm-s{$stepNumber}-{$idx}",
                        'path'   => (string) $node['path'],
                        'method' => (string) ($node['method'] ?? 'GET'),
                        'status' => (int) ($node['status'] ?? 200),
                        'length' => (int) ($node['length'] ?? 1024),
                        'mime'   => (string) ($node['mime'] ?? 'HTML'),
                        'time'   => (string) ($node['time'] ?? now()->format('H:i:s')),
                        'note'   => (string) ($node['note'] ?? "Dipetakan pada Tahap {$stepNumber}"),
                    ];
                    $existingPaths[] = $node['path'];
                }
            }
        }

        // 2. HTTP history items -> Proxy + Logger
        if (!empty($art['http_items']) && is_array($art['http_items'])) {
            $nextNum = count($burpState['logger'] ?? []) + 1;
            foreach ($art['http_items'] as $item) {
                if (!is_array($item) || empty($item['url'])) {
                    continue;
                }
                $entry = [
                    'id'           => $nextNum++,
                    'time'         => (string) ($item['time'] ?? now()->format('H:i:s')),
                    'tool'         => (string) ($item['tool'] ?? 'Proxy'),
                    'host'         => (string) ($item['host'] ?? $host),
                    'method'       => (string) ($item['method'] ?? 'GET'),
                    'url'          => (string) $item['url'],
                    'status'       => (int) ($item['status'] ?? 200),
                    'length'       => (int) ($item['length'] ?? strlen((string) ($item['response_raw'] ?? ''))),
                    'mime'         => (string) ($item['mime'] ?? 'HTML'),
                    'duration_ms'  => (int) ($item['duration_ms'] ?? 95),
                    'in_scope'     => true,
                    'note'         => (string) ($item['note'] ?? "Tahap {$stepNumber}"),
                    'request_raw'  => str_replace("\r\n", "\n", (string) ($item['request_raw'] ?? '')),
                    'response_raw' => str_replace("\r\n", "\n", (string) ($item['response_raw'] ?? '')),
                ];
                array_unshift($burpState['proxy_history'], $entry);
                array_unshift($burpState['logger'], $entry);
            }
            $burpState['proxy_history'] = array_slice($burpState['proxy_history'], 0, 40);
            $burpState['logger'] = array_slice($burpState['logger'], 0, 60);

            if (!empty($burpState['proxy_history'][0])) {
                $burpState['intercept'] = [
                    'enabled'      => true,
                    'status_label' => "Transaksi terbaru ditangkap (Tahap {$stepNumber})",
                    'request_raw'  => $burpState['proxy_history'][0]['request_raw'],
                    'response_raw' => $burpState['proxy_history'][0]['response_raw'],
                ];
            }
        }

        // 3. Repeater item
        if (!empty($art['repeater_item']) && is_array($art['repeater_item']) && !empty($art['repeater_item']['request_raw'])) {
            $rep = $art['repeater_item'];
            $tabs = $burpState['repeater_tabs'] ?? [];
            $newTab = [
                'id'          => count($tabs) + 1,
                'title'       => (string) ($rep['tab_title'] ?? ((count($tabs) + 1) . '  Tahap ' . $stepNumber)),
                'target_host' => (string) ($rep['target_host'] ?? "{$host}:{$port}"),
                'status_text' => (string) ($rep['status_text'] ?? '200 OK'),
                'duration_ms' => (int) ($rep['duration_ms'] ?? 112),
                'bytes'       => (int) ($rep['bytes'] ?? strlen((string) ($rep['response_raw'] ?? ''))),
                'request_raw' => str_replace("\r\n", "\n", (string) $rep['request_raw']),
                'response_raw'=> str_replace("\r\n", "\n", (string) ($rep['response_raw'] ?? '')),
                'note'        => (string) ($rep['note'] ?? "Request uji Tahap {$stepNumber}"),
            ];
            array_unshift($tabs, $newTab);
            $burpState['repeater_tabs'] = array_slice($tabs, 0, 6);

            // Also append to Logger
            $burpState['logger'] = array_slice(array_merge([[
                'id'           => count($burpState['logger'] ?? []) + 1,
                'time'         => now()->format('H:i:s'),
                'tool'         => 'Repeater',
                'host'         => $host,
                'method'       => preg_match('/^([A-Z]+)\s+/', $newTab['request_raw'], $m) ? $m[1] : 'GET',
                'url'          => preg_match('/^[A-Z]+\s+(\S+)/', $newTab['request_raw'], $m) ? $m[1] : '/',
                'status'       => preg_match('/(\d{3})/', $newTab['status_text'], $sm) ? (int) $sm[1] : 200,
                'length'       => $newTab['bytes'],
                'mime'         => str_contains(strtolower($newTab['response_raw']), 'json') ? 'JSON' : 'HTML',
                'duration_ms'  => $newTab['duration_ms'],
                'in_scope'     => true,
                'note'         => $newTab['note'],
                'request_raw'  => $newTab['request_raw'],
                'response_raw' => $newTab['response_raw'],
            ]], $burpState['logger'] ?? []), 0, 60);
        }

        // 4. Intruder attack cases
        if (!empty($art['intruder_attack']['cases']) && is_array($art['intruder_attack']['cases'])) {
            $cases = [];
            foreach ($art['intruder_attack']['cases'] as $i => $c) {
                if (!is_array($c)) {
                    continue;
                }
                $cases[] = [
                    'idx'          => (int) ($c['idx'] ?? $i),
                    'payload'      => (string) ($c['payload'] ?? "payload-{$i}"),
                    'status'       => (int) ($c['status'] ?? 200),
                    'length'       => (int) ($c['length'] ?? 240),
                    'duration_ms'  => (int) ($c['duration_ms'] ?? 95),
                    'observation'  => (string) ($c['observation'] ?? '-'),
                    'request_raw'  => str_replace("\r\n", "\n", (string) ($c['request_raw'] ?? "GET /?payload=" . ($c['payload'] ?? '') . " HTTP/2\nHost: {$host}")),
                    'response_raw' => str_replace("\r\n", "\n", (string) ($c['response_raw'] ?? "HTTP/2 " . ($c['status'] ?? 200) . " OK\n\n...")),
                ];
            }
            if (!empty($cases)) {
                $burpState['intruder'] = [
                    'attack_name' => (string) ($art['intruder_attack']['attack_name'] ?? "Fuzzing Payload Tahap {$stepNumber}"),
                    'target_url'  => (string) ($art['intruder_attack']['target_url'] ?? '/'),
                    'status'      => (string) ($art['intruder_attack']['status'] ?? 'Completed'),
                    'cases'       => $cases,
                ];
            }
        }

        // 5. Decoder sample
        if (!empty($art['decoder_sample']['input'])) {
            $burpState['decoder'] = [
                'input'         => (string) $art['decoder_sample']['input'],
                'encoding_hint' => (string) ($art['decoder_sample']['encoding_hint'] ?? 'TEXT'),
                'decoded'       => (string) ($art['decoder_sample']['decoded_preview'] ?? ''),
                'note'          => (string) ($art['decoder_sample']['note'] ?? ''),
            ];
        }

        // 6. Comparer pair
        if (!empty($art['comparer_pair']['raw_a']) || !empty($art['comparer_pair']['raw_b'])) {
            $cp = $art['comparer_pair'];
            $burpState['comparer'] = [
                'pair_a' => [
                    'label'       => (string) ($cp['label_a'] ?? 'A · Baseline'),
                    'source'      => (string) ($cp['source_a'] ?? 'Proxy'),
                    'description' => (string) ($cp['summary'] ?? 'Respons sebelum modifikasi'),
                    'captured'    => now()->format('H:i:s'),
                    'raw'         => str_replace("\r\n", "\n", (string) ($cp['raw_a'] ?? ($burpState['comparer']['pair_a']['raw'] ?? ''))),
                ],
                'pair_b' => [
                    'label'       => (string) ($cp['label_b'] ?? 'B · Follow-up / Uji'),
                    'source'      => (string) ($cp['source_b'] ?? 'Repeater'),
                    'description' => (string) ($cp['summary'] ?? 'Respons setelah uji skenario'),
                    'captured'    => now()->format('H:i:s'),
                    'raw'         => str_replace("\r\n", "\n", (string) ($cp['raw_b'] ?? '')),
                ],
            ];
        }

        // 7. Organizer saved items
        if (!empty($art['organizer_items']) && is_array($art['organizer_items'])) {
            $orgList = $burpState['organizer'] ?? [];
            $nextOrgId = count($orgList) + 1;
            foreach ($art['organizer_items'] as $item) {
                if (!is_array($item) || empty($item['url'])) {
                    continue;
                }
                array_unshift($orgList, [
                    'id'            => $nextOrgId++,
                    'source'        => (string) ($item['source'] ?? 'Repeater'),
                    'method'        => (string) ($item['method'] ?? 'GET'),
                    'url'           => (string) $item['url'],
                    'status'        => (int) ($item['status'] ?? 200),
                    'review_status' => (string) ($item['review_status'] ?? 'Reviewed'),
                    'comment'       => (string) ($item['comment'] ?? "Bukti Tahap {$stepNumber}"),
                    'note'          => (string) ($item['note'] ?? ''),
                    'time'          => now()->format('H:i:s'),
                    'request_raw'   => str_replace("\r\n", "\n", (string) ($item['request_raw'] ?? '')),
                    'response_raw'  => str_replace("\r\n", "\n", (string) ($item['response_raw'] ?? '')),
                ]);
            }
            $burpState['organizer'] = array_slice($orgList, 0, 25);
        }

        return $burpState;
    }

    /**
     * Normalize final summary returned by AI.
     */
    protected function normalizeSummary(array $raw, SimulasiSerangan $simulasi, array $stepsMap): array
    {
        $diff = strtolower((string) ($raw['tingkat_kesulitan'] ?? 'sedang'));
        if (!in_array($diff, ['mudah', 'sedang', 'sulit', 'sangat_sulit'], true)) {
            $diff = 'sedang';
        }

        $mitigasi = array_values(array_filter(array_map('strval', (array) ($raw['rekomendasi_mitigasi'] ?? []))));
        if (empty($mitigasi) && !empty($simulasi->temuan?->remediasi)) {
            $mitigasi = [(string) $simulasi->temuan->remediasi];
        }

        return [
            'ringkasan_simulasi'    => (string) ($raw['ringkasan_simulasi'] ?? $simulasi->narasi_eksekutif),
            'analisis_dampak'       => (string) ($raw['analisis_dampak'] ?? 'Celah ini berpotensi mengganggu kerahasiaan, integritas, maupun keamanan konfigurasi sistem target jika dibiarkan tanpa mitigasi.'),
            'vektor_serangan_utama' => (string) ($raw['vektor_serangan_utama'] ?? ($simulasi->temuan?->judul ?? $simulasi->nama_skenario)),
            'tingkat_kesulitan'     => $diff,
            'rekomendasi_mitigasi'  => $mitigasi,
            'is_partial'            => count($stepsMap) < 4,
        ];
    }

    /**
     * Build progressive running summary after intermediate steps so PDF export works anytime.
     */
    public function buildRunningSummary(SimulasiSerangan $simulasi, array $stepsMap): array
    {
        $temuan = $simulasi->temuan;
        $mitigasi = [];
        foreach ($stepsMap as $st) {
            if (!empty($st['mitigasi_tahap'])) {
                $mitigasi[] = $st['mitigasi_tahap'];
            }
        }
        if ($temuan && !empty($temuan->remediasi)) {
            $mitigasi[] = (string) $temuan->remediasi;
        }
        $mitigasi = array_values(array_unique(array_filter($mitigasi)));

        $sev = strtolower((string) ($temuan?->tingkat_keparahan ?? 'sedang'));
        $diff = match ($sev) {
            'kritis', 'critical' => 'mudah',
            'tinggi', 'high'     => 'sedang',
            default              => 'sulit',
        };

        return [
            'ringkasan_simulasi'    => sprintf(
                'Telah dijalankan %d tahap simulasi untuk skenario "%s". Langkah bertipe Skenario Ilustratif disusun oleh AI berdasarkan bukti pemindaian target untuk keperluan edukasi pertahanan.',
                count($stepsMap),
                $simulasi->nama_skenario
            ),
            'analisis_dampak'       => (string) ($simulasi->narasi_eksekutif ?: 'Temuan ini berpotensi dimanfaatkan untuk melemahkan kontrol keamanan apabila tidak dilakukan perbaikan.'),
            'vektor_serangan_utama' => (string) ($temuan?->judul ?? $simulasi->nama_skenario),
            'tingkat_kesulitan'     => $diff,
            'rekomendasi_mitigasi'  => !empty($mitigasi) ? $mitigasi : ['Terapkan hardening konfigurasi sesuai rekomendasi RedSim.'],
            'is_partial'            => count($stepsMap) < 4,
        ];
    }

    protected function parseJson(string $raw): ?array
    {
        $clean = trim($raw);
        if (preg_match('/```(?:json)?\s*([\s\S]*?)\s*```/i', $clean, $m)) {
            $clean = trim($m[1]);
        }
        $decoded = json_decode($clean, true);
        if (!is_array($decoded)) {
            $s = strpos($clean, '{');
            $e = strrpos($clean, '}');
            if ($s !== false && $e !== false && $e > $s) {
                $decoded = json_decode(substr($clean, $s, $e - $s + 1), true);
            }
        }
        return is_array($decoded) ? $decoded : null;
    }
}
