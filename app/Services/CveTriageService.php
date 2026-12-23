<?php

namespace App\Services;

use App\Models\UserAiConfig;
use App\Support\RsUi;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Log;

/**
 * CveTriageService
 *
 * Layanan AI + RAG CVE Triage:
 * - Menggabungkan data live NVD API v2.0 + status eksploitasi aktif CISA KEV
 * - Mengambil konteks CWE, CAPEC, OWASP, MITRE ATT&CK, & NVD dari Dual-RAG RedSim
 * - Membedah mekanisme celah, dampak nyata, prioritas patching, & langkah mitigasi lewat AI
 * - Menghitung skor CVSS v3.1 secara deterministik melalui CvssCalculatorService (rumus resmi FIRST)
 */
class CveTriageService
{
    public function __construct(
        protected RAGService $ragService,
        protected GeminiService $geminiService,
        protected CisaKevService $cisaKevService
    ) {}

    /**
     * Jalankan triage lengkap untuk sebuah CVE dari NVD NIST API v2.0.
     */
    public function triageCve(array $nvdData, ?int $userId = null): array
    {
        $cveId = strtoupper(trim((string) ($nvdData['id'] ?? '')));
        $kev   = $this->cisaKevService->lookup($cveId, $nvdData['cisa_kev'] ?? null);

        // 1. Ambil konteks keamanan dari Dual-RAG (CWE, CAPEC, ATT&CK, OWASP, NVD, CISA KEV)
        $ragQuery   = $this->buildRagQueryFromNvd($nvdData);
        $ragContext = $this->retrieveRagContext($ragQuery);

        // 2. Cek apakah NVD sudah memiliki vektor CVSS v3.1/3.0 resmi
        $officialCvss = CvssCalculatorService::parseVector($nvdData['cvss_vector'] ?? null);

        // 3. Jalankan analisis mendalam berbasis AI + RAG (jika pengguna memiliki Model AI aktif)
        $aiResult = $this->runAiTriage($nvdData, $kev, $ragContext['konteks'], $officialCvss, $userId);

        // 4. Selesaikan CVSS v3.1 secara deterministik (prioritas: NVD resmi -> AI vector -> fallback)
        $cvssDetail = $this->resolveCvssDetail($nvdData, $officialCvss, $aiResult['data'] ?? null);

        // 5. Bangun hasil triage final (AI jika tersedia, atau fallback deterministik terstruktur)
        $triage = $this->normalizeTriageOutput(
            $aiResult['data'],
            $aiResult['ai_powered'],
            $aiResult['ai_note'],
            $nvdData,
            $kev,
            $cvssDetail
        );

        $patchDeadline = $this->computePatchDeadline(
            $cvssDetail['severity'],
            (float) $cvssDetail['score'],
            (bool) ($kev['is_kev'] ?? false),
            $triage['prioritas_patching']['alasan'] ?? null
        );

        return [
            'cvss'           => $cvssDetail,
            'cisa_kev'       => $kev,
            'triage'         => $triage,
            'rag_sources'    => $this->formatRagSources($ragContext['chunks']),
            'rag_meta'       => [
                'chunks_used'    => $ragContext['chunks_used'],
                'avg_similarity' => $ragContext['avg_similarity'],
            ],
            'patch_deadline' => $patchDeadline,
        ];
    }

    /**
     * Jalankan triage untuk temuan/skenario kerentanan manual (tanpa CVE ID resmi).
     */
    public function triageManual(array $input, ?int $userId = null): array
    {
        $tipe      = trim((string) ($input['tipe'] ?? 'kerentanan'));
        $tingkat   = trim((string) ($input['tingkat'] ?? 'sedang'));
        $cweId     = strtoupper(trim((string) ($input['cwe_id'] ?? '')));
        $deskripsi = trim((string) ($input['deskripsi'] ?? ''));
        $rawVector = trim((string) ($input['cvss_vector'] ?? ''));

        $syntheticNvd = [
            'id'                => $cweId !== '' ? "ANALISIS-{$cweId}" : 'ANALISIS-MANUAL',
            'description'       => $deskripsi !== '' ? $deskripsi : "Analisis kerentanan tipe {$tipe} dengan perkiraan tingkat keparahan {$tingkat}.",
            'status'            => 'Analisis Manual',
            'cwe'               => $cweId !== '' ? $cweId : null,
            'cwes'              => $cweId !== '' ? [$cweId] : [],
            'cvss_vector'       => $rawVector !== '' ? $rawVector : null,
            'cvss_score'        => null,
            'cvss_severity'     => null,
            'affected_products' => [],
            'references'        => [],
            'tipe'              => $tipe,
            'tingkat_awal'      => $tingkat,
        ];

        $kev        = $this->cisaKevService->lookup('');
        $ragQuery   = trim(implode(' ', array_filter([$tipe, $cweId, mb_substr($deskripsi, 0, 500)])));
        $ragContext = $this->retrieveRagContext($ragQuery !== '' ? $ragQuery : 'OWASP web vulnerability CWE CAPEC');

        $manualVectorCalc = CvssCalculatorService::parseVector($rawVector);
        $aiResult         = $this->runAiTriage($syntheticNvd, $kev, $ragContext['konteks'], $manualVectorCalc, $userId);
        $cvssDetail       = $this->resolveCvssDetail($syntheticNvd, $manualVectorCalc, $aiResult['data'] ?? null, true);

        $triage = $this->normalizeTriageOutput(
            $aiResult['data'],
            $aiResult['ai_powered'],
            $aiResult['ai_note'],
            $syntheticNvd,
            $kev,
            $cvssDetail
        );

        $patchDeadline = $this->computePatchDeadline(
            $cvssDetail['severity'],
            (float) $cvssDetail['score'],
            false,
            $triage['prioritas_patching']['alasan'] ?? null
        );

        return [
            'cvss'           => $cvssDetail,
            'cisa_kev'       => $kev,
            'triage'         => $triage,
            'rag_sources'    => $this->formatRagSources($ragContext['chunks']),
            'rag_meta'       => [
                'chunks_used'    => $ragContext['chunks_used'],
                'avg_similarity' => $ragContext['avg_similarity'],
            ],
            'patch_deadline' => $patchDeadline,
        ];
    }

    /**
     * Estimasi CVSS v3.1 & tingkat keparahan via AI + RAG saat CVE dari NVD berstatus
     * "Awaiting Analysis" (belum memiliki skor CVSS resmi). Digunakan oleh ThreatHuntService.
     */
    public function estimateCvssWithAiAndRag(string $cveId, array $nvdData, ?int $userId = null): array
    {
        $cacheKey = 'cve_cvss_ai_rag_v1_' . md5(strtoupper($cveId) . '|' . ($nvdData['description'] ?? ''));
        $cached   = Cache::get($cacheKey);
        if (is_array($cached)) {
            return $cached;
        }

        // Jika sudah ada vektor resmi di NVD, langsung hitung deterministik
        $official = CvssCalculatorService::parseVector($nvdData['cvss_vector'] ?? null);
        if ($official !== null) {
            return [
                'score'         => $official['score'],
                'severity'      => $official['severity'],
                'severity_id'   => $official['severity_id'],
                'vector_string' => $official['vector_string'],
                'source'        => 'nvd_official',
                'source_label'  => 'Resmi NVD CVSS v3.1',
                'explanation'   => CvssCalculatorService::buildIndonesianExplanation($official),
            ];
        }

        $ragQuery   = $this->buildRagQueryFromNvd($nvdData);
        $ragContext = $this->retrieveRagContext($ragQuery, topK: 3);

        $vectorFromAi = null;
        $reasonFromAi = null;
        $source       = 'deterministic_cvss';
        $sourceLabel  = 'Estimasi Deterministik CVSS v3.1';

        if ($this->hasActiveAiConfig($userId)) {
            try {
                $cweStr = !empty($nvdData['cwes']) ? implode(', ', $nvdData['cwes']) : ($nvdData['cwe'] ?? 'Tidak tercatat');
                $desc   = mb_substr((string) ($nvdData['description'] ?? ''), 0, 1200);
                $ctx    = mb_substr($ragContext['konteks'], 0, 3500);

                $prompt = <<<PROMPT
Anda adalah analis keamanan siber profesional. CVE berikut belum memiliki skor CVSS v3.1 resmi dari NVD ("Awaiting Analysis").
Tentukan vektor CVSS v3.1 paling realistis berdasarkan deskripsi resmi NVD dan konteks RAG berikut.

CVE ID: {$cveId}
CWE: {$cweStr}
Deskripsi NVD: {$desc}

KONTEKS RAG (CWE / CAPEC / NVD):
{$ctx}

Balas HANYA dalam JSON murni tanpa markdown:
{
  "cvss_vector": "CVSS:3.1/AV:<N|A|L|P>/AC:<L|H>/PR:<N|L|H>/UI:<N|R>/S:<U|C>/C:<N|L|H>/I:<N|L|H>/A:<N|L|H>",
  "alasan": "<1-2 kalimat Bahasa Indonesia yang menjelaskan alasan pemilihan vektor CVSS>"
}
PROMPT;

                $raw    = $this->geminiService->generate($prompt, null, true, $userId);
                $parsed = $this->parseJsonObject($raw);
                if (is_array($parsed) && !empty($parsed['cvss_vector'])) {
                    $calc = CvssCalculatorService::parseVector((string) $parsed['cvss_vector']);
                    if ($calc !== null) {
                        $vectorFromAi = $calc;
                        $reasonFromAi = trim((string) ($parsed['alasan'] ?? ''));
                        $source       = 'ai_rag_cvss';
                        $sourceLabel  = 'Analisis AI + RAG · CVSS v3.1';
                    }
                }
            } catch (\Throwable $e) {
                Log::warning("[CveTriageService] AI CVSS estimation fallback [{$cveId}]: " . $e->getMessage());
            }
        }

        if ($vectorFromAi === null) {
            $inferred     = CvssCalculatorService::inferVectorForFinding([
                'tipe'              => 'kerentanan',
                'tingkat_keparahan' => 'sedang',
                'judul'             => $cveId,
                'deskripsi'         => (string) ($nvdData['description'] ?? ''),
                'cwe_id'            => (string) ($nvdData['cwe'] ?? ''),
            ]);
            $vectorFromAi = CvssCalculatorService::calculate($inferred);
        }

        $result = [
            'score'         => $vectorFromAi['score'],
            'severity'      => $vectorFromAi['severity'],
            'severity_id'   => $vectorFromAi['severity_id'],
            'vector_string' => $vectorFromAi['vector_string'],
            'source'        => $source,
            'source_label'  => $sourceLabel,
            'explanation'   => $reasonFromAi ?: CvssCalculatorService::buildIndonesianExplanation($vectorFromAi),
        ];

        Cache::put($cacheKey, $result, now()->addHours(2));
        return $result;
    }

    /**
     * Cek apakah user memiliki konfigurasi AI aktif (BYOK).
     */
    public function hasActiveAiConfig(?int $userId): bool
    {
        if (!$userId) {
            return false;
        }

        $cfg = UserAiConfig::getActiveForUser($userId);
        return $cfg !== null && !empty($cfg->getActiveKey());
    }

    protected function buildRagQueryFromNvd(array $nvd): string
    {
        $parts = [];
        if (!empty($nvd['id'])) {
            $parts[] = $nvd['id'];
        }
        if (!empty($nvd['cwes']) && is_array($nvd['cwes'])) {
            $parts[] = implode(' ', array_slice($nvd['cwes'], 0, 3));
        } elseif (!empty($nvd['cwe'])) {
            $parts[] = (string) $nvd['cwe'];
        }

        $products = [];
        foreach (array_slice($nvd['affected_products'] ?? [], 0, 4) as $p) {
            if (!empty($p['product'])) {
                $products[] = trim(($p['vendor'] ?? '') . ' ' . $p['product']);
            }
        }
        if (!empty($products)) {
            $parts[] = implode(' ', array_unique($products));
        }

        if (!empty($nvd['description'])) {
            $parts[] = mb_substr((string) $nvd['description'], 0, 500);
        }

        return trim(implode(' ', $parts)) ?: 'vulnerability CWE CAPEC MITRE ATT&CK mitigation';
    }

    protected function retrieveRagContext(string $query, int $topK = 5): array
    {
        try {
            $res = $this->ragService->getKonteks(
                query: $query,
                topK: $topK,
                src: null,
                includeNvd: true,
                includeAppDocs: false,
                includeGeneral: true,
                maxGeneralChars: 6500,
                maxNvdChars: 3500
            );

            return [
                'konteks'        => (string) ($res['konteks'] ?? ''),
                'chunks'         => is_array($res['chunks'] ?? null) ? $res['chunks'] : [],
                'chunks_used'    => (int) ($res['chunks_used'] ?? 0),
                'avg_similarity' => $res['avg_similarity'] ?? null,
            ];
        } catch (\Throwable $e) {
            Log::warning('[CveTriageService] RAG retrieval warning: ' . $e->getMessage());
            return [
                'konteks'        => '',
                'chunks'         => [],
                'chunks_used'    => 0,
                'avg_similarity' => null,
            ];
        }
    }

    protected function runAiTriage(
        array $nvdData,
        array $kev,
        string $ragKonteks,
        ?array $officialCvss,
        ?int $userId
    ): array {
        if (!$this->hasActiveAiConfig($userId)) {
            return [
                'ai_powered' => false,
                'ai_note'    => 'Model AI pribadi belum dihubungkan. Menampilkan data resmi NVD, status CISA KEV, rujukan RAG, dan perhitungan CVSS v3.1 deterministik. Hubungkan Model AI di menu Model AI untuk mengaktifkan bedah teknis mendalam.',
                'data'       => null,
            ];
        }

        $cveId    = $nvdData['id'] ?? 'ANALISIS-MANUAL';
        $desc     = mb_substr((string) ($nvdData['description'] ?? '-'), 0, 1800);
        $cwes     = !empty($nvdData['cwes']) ? implode(', ', $nvdData['cwes']) : ($nvdData['cwe'] ?? 'Tidak tercatat');
        $status   = $nvdData['status'] ?? '-';
        $cvssLine = $officialCvss
            ? "{$officialCvss['score_formatted']}/10 ({$officialCvss['severity']}) — {$officialCvss['vector_string']}"
            : 'Belum tersedia di NVD (Awaiting Analysis — wajib tentukan vektor CVSS:3.1 realistis)';

        $kevLine = !empty($kev['is_kev'])
            ? 'TERKONFIRMASI DIEKSPLOITASI AKTIF (CISA KEV)'
                . (!empty($kev['date_added']) ? " | Ditambahkan: {$kev['date_added']}" : '')
                . (!empty($kev['due_date']) ? " | Tenggat CISA: {$kev['due_date']}" : '')
                . (!empty($kev['ransomware_use']) ? " | Ransomware: {$kev['ransomware_use']}" : '')
                . (!empty($kev['required_action']) ? " | Aksi Wajib CISA: {$kev['required_action']}" : '')
            : 'Tidak tercatat pada katalog CISA KEV saat ini.';

        $productsText = 'Tidak dirinci pada CPE.';
        if (!empty($nvdData['affected_products'])) {
            $labels = [];
            foreach (array_slice($nvdData['affected_products'], 0, 8) as $p) {
                $vendor  = $p['vendor'] ?? '';
                $product = $p['product'] ?? '';
                $ver     = $p['version'] ?? ($p['version_end_excluding'] ? '< ' . $p['version_end_excluding'] : ($p['version_end_including'] ? '<= ' . $p['version_end_including'] : '*'));
                $labels[] = trim("{$vendor} {$product} ({$ver})");
            }
            $productsText = implode('; ', array_unique($labels));
        }

        $ragBlock = trim($ragKonteks) !== ''
            ? "KONTEKS BASIS PENGETAHUAN RAG (CWE / CAPEC / MITRE ATT&CK / OWASP / NVD):\n" . mb_substr($ragKonteks, 0, 7500)
            : 'CATATAN: Tidak ada chunk RAG tambahan yang cocok di atas ambang relevansi.';

        $prompt = <<<PROMPT
Anda adalah Principal Vulnerability Analyst dan Incident Response Specialist pada platform RedSim.
Lakukan CVE Triage mendalam berbasis bukti faktual dari data NVD, status CISA KEV, dan konteks RAG di bawah ini.

DATA KERENTANAN:
- Pengenal: {$cveId}
- Status NVD: {$status}
- CVSS v3.1 Resmi: {$cvssLine}
- CWE Terkait: {$cwes}
- Produk Terdampak (CPE): {$productsText}
- Status Eksploitasi Aktif (CISA KEV): {$kevLine}
- Deskripsi Resmi: {$desc}

{$ragBlock}

ATURAN WAJIB:
1. Tulis SELURUH penjelasan dalam Bahasa Indonesia yang baku, tenang, presisi, dan mudah dipahami tim keamanan/developer.
2. JANGAN mengarang fakta atau produk yang tidak terkait dengan data di atas.
3. Jika CVE termasuk CISA KEV atau CVSS >= 9.0, prioritas patching WAJIB "DARURAT" dengan batas waktu "24 jam".
4. Sertakan vektor CVSS v3.1 valid pada field "cvss_vector" (gunakan vektor resmi jika sudah tersedia di atas, atau turunkan vektor CVSS:3.1 realistis sesuai bukti jika belum tersedia di NVD).
5. Berikan 3 sampai 5 langkah mitigasi konkret dan dapat langsung diterapkan (versi patch, konfigurasi WAF/hardening, kompensasi sementara, verifikasi).

Balas HANYA dengan JSON murni tanpa markdown atau teks tambahan:
{
  "ringkasan_indonesia": "<2-3 kalimat ringkasan celah dalam Bahasa Indonesia yang jelas>",
  "mekanisme_celah": "<3-4 kalimat menjelaskan akar masalah (root cause) dan cara kerja teknis kerentanan>",
  "dampak_nyata": "<2-3 kalimat menjelaskan dampak keamanan (kerahasiaan, integritas, ketersediaan) serta dampak operasional bila dieksploitasi>",
  "skenario_eksploitasi": "<2-3 kalimat menjelaskan bagaimana penyerang biasanya memicu celah ini di lapangan (hubungannya dengan CAPEC / MITRE ATT&CK)>",
  "prioritas_patching": {
    "level": "<DARURAT|TINGGI|SEDANG|RENDAH>",
    "batas_waktu": "<24 jam|72 jam|7 hari|30 hari>",
    "alasan": "<1-2 kalimat alasan penetapan prioritas berdasarkan CVSS, eksposur, dan status CISA KEV>"
  },
  "langkah_mitigasi": [
    "<Langkah 1 konkret>",
    "<Langkah 2 konkret>",
    "<Langkah 3 konkret>"
  ],
  "mitre_attck": ["<contoh: T1190 - Exploit Public-Facing Application>"],
  "capec_ids": ["<contoh: CAPEC-66 - SQL Injection>"],
  "cvss_vector": "CVSS:3.1/AV:<N|A|L|P>/AC:<L|H>/PR:<N|L|H>/UI:<N|R>/S:<U|C>/C:<N|L|H>/I:<N|L|H>/A:<N|L|H>"
}
PROMPT;

        try {
            $raw    = $this->geminiService->generate($prompt, null, true, $userId);
            $parsed = $this->parseJsonObject($raw);

            if (is_array($parsed) && !empty($parsed['ringkasan_indonesia'])) {
                return [
                    'ai_powered' => true,
                    'ai_note'    => null,
                    'data'       => $parsed,
                ];
            }

            Log::warning("[CveTriageService] Respons AI tidak berformat JSON valid untuk {$cveId}.");
            return [
                'ai_powered' => false,
                'ai_note'    => 'Respons AI tidak dapat diuraikan. Menampilkan triage deterministik dari NVD, CISA KEV, RAG, dan rumus CVSS v3.1.',
                'data'       => null,
            ];
        } catch (\Throwable $e) {
            $msg = $e->getMessage();
            $note = (str_contains($msg, '429') || str_contains($msg, 'quota') || str_contains($msg, 'RESOURCE_EXHAUSTED'))
                ? 'Kuota Model AI sedang penuh (429). Menampilkan data resmi NVD, status CISA KEV, rujukan RAG, dan perhitungan CVSS v3.1.'
                : 'Layanan AI sementara tidak merespons. Menampilkan data resmi NVD, status CISA KEV, rujukan RAG, dan perhitungan CVSS v3.1.';

            Log::warning("[CveTriageService] AI triage gagal [{$cveId}]: {$msg}");
            return [
                'ai_powered' => false,
                'ai_note'    => $note,
                'data'       => null,
            ];
        }
    }

    protected function resolveCvssDetail(
        array $nvdData,
        ?array $officialCvss,
        ?array $aiData,
        bool $isManual = false
    ): array {
        $calc        = $officialCvss;
        $source      = $isManual ? 'manual_vector' : 'nvd_official';
        $sourceLabel = $isManual ? 'Vektor CVSS v3.1 Input Manual (Rumus FIRST)' : 'Resmi NVD · Terverifikasi Rumus FIRST CVSS v3.1';

        if ($calc === null && !empty($aiData['cvss_vector'])) {
            $parsedAi = CvssCalculatorService::parseVector((string) $aiData['cvss_vector']);
            if ($parsedAi !== null) {
                $calc        = $parsedAi;
                $source      = 'ai_cvss_calculated';
                $sourceLabel = 'Ekstraksi Vektor AI + RAG · Dihitung Rumus FIRST CVSS v3.1';
            }
        }

        if ($calc === null) {
            $inferred    = CvssCalculatorService::inferVectorForFinding([
                'tipe'              => $nvdData['tipe'] ?? 'kerentanan',
                'tingkat_keparahan' => $nvdData['tingkat_awal'] ?? ($nvdData['cvss_severity'] ?? 'sedang'),
                'judul'             => $nvdData['id'] ?? '',
                'deskripsi'         => (string) ($nvdData['description'] ?? ''),
                'cwe_id'            => (string) ($nvdData['cwe'] ?? ''),
            ]);
            $calc        = CvssCalculatorService::calculate($inferred);
            $source      = 'deterministic_fallback';
            $sourceLabel = 'Estimasi Deterministik Rumus FIRST CVSS v3.1';
        }

        $sevForTone = match ($calc['severity']) {
            'CRITICAL' => 'kritis',
            'HIGH'     => 'tinggi',
            'MEDIUM'   => 'sedang',
            'LOW'      => 'rendah',
            default    => 'info',
        };

        return array_merge($calc, [
            'source'       => $source,
            'source_label' => $sourceLabel,
            'explanation'  => CvssCalculatorService::buildIndonesianExplanation($calc),
            'tone'         => RsUi::getSeverityTone($sevForTone),
        ]);
    }

    protected function normalizeTriageOutput(
        ?array $aiData,
        bool $aiPowered,
        ?string $aiNote,
        array $nvdData,
        array $kev,
        array $cvssDetail
    ): array {
        $isKev = (bool) ($kev['is_kev'] ?? false);

        if ($aiPowered && is_array($aiData)) {
            $mitigasi = $aiData['langkah_mitigasi'] ?? [];
            if (!is_array($mitigasi)) {
                $mitigasi = array_filter([trim((string) $mitigasi)]);
            }
            $mitigasi = array_values(array_filter(array_map(fn($s) => trim((string) $s), $mitigasi)));

            $attck = is_array($aiData['mitre_attck'] ?? null)
                ? array_values(array_filter(array_map(fn($s) => trim((string) $s), $aiData['mitre_attck'])))
                : [];
            $capec = is_array($aiData['capec_ids'] ?? null)
                ? array_values(array_filter(array_map(fn($s) => trim((string) $s), $aiData['capec_ids'])))
                : [];

            $prio = is_array($aiData['prioritas_patching'] ?? null) ? $aiData['prioritas_patching'] : [];

            return [
                'ai_powered'          => true,
                'ai_note'             => null,
                'ringkasan_indonesia' => trim((string) ($aiData['ringkasan_indonesia'] ?? '')),
                'mekanisme_celah'     => trim((string) ($aiData['mekanisme_celah'] ?? '')),
                'dampak_nyata'        => trim((string) ($aiData['dampak_nyata'] ?? '')),
                'skenario_eksploitasi'=> trim((string) ($aiData['skenario_eksploitasi'] ?? '')),
                'prioritas_patching'  => [
                    'level'       => strtoupper(trim((string) ($prio['level'] ?? ''))),
                    'batas_waktu' => trim((string) ($prio['batas_waktu'] ?? '')),
                    'alasan'      => trim((string) ($prio['alasan'] ?? '')),
                ],
                'langkah_mitigasi'    => !empty($mitigasi) ? $mitigasi : $this->defaultMitigationSteps($nvdData, $kev),
                'mitre_attck'         => $attck,
                'capec_ids'           => $capec,
            ];
        }

        // Fallback deterministik tetap informatif tanpa mengarang
        $alasan = $isKev
            ? 'Tercatat dalam katalog CISA KEV (terbukti dieksploitasi aktif di lapangan) sehingga memerlukan patching darurat.'
            : "Berdasarkan skor CVSS v3.1 {$cvssDetail['score_formatted']}/10 ({$cvssDetail['severity_id']}) dari rumus resmi FIRST.";

        return [
            'ai_powered'          => false,
            'ai_note'             => $aiNote,
            'ringkasan_indonesia' => $cvssDetail['explanation'],
            'mekanisme_celah'     => 'Detail teknis mengacu pada deskripsi resmi NVD dan kategori kelemahan ' . ($nvdData['cwe'] ?: 'standar CWE terkait') . '. Hubungkan Model AI untuk memperoleh bedah mekanisme celah dalam Bahasa Indonesia.',
            'dampak_nyata'        => $cvssDetail['explanation'],
            'skenario_eksploitasi'=> $isKev
                ? 'CISA mencatat kerentanan ini telah dimanfaatkan dalam kampanye serangan aktif. Segera audit seluruh aset yang menjalankan komponen terdampak.'
                : 'Evaluasi keterpaparan komponen terkait menggunakan menu Threat Hunt (ASM) untuk memastikan tidak ada aset publik yang rentan.',
            'prioritas_patching'  => [
                'level'       => ($isKev || $cvssDetail['score'] >= 9.0) ? 'DARURAT' : ($cvssDetail['score'] >= 7.0 ? 'TINGGI' : ($cvssDetail['score'] >= 4.0 ? 'SEDANG' : 'RENDAH')),
                'batas_waktu' => ($isKev || $cvssDetail['score'] >= 9.0) ? '24 jam' : ($cvssDetail['score'] >= 7.0 ? '72 jam' : ($cvssDetail['score'] >= 4.0 ? '7 hari' : '30 hari')),
                'alasan'      => $alasan,
            ],
            'langkah_mitigasi'    => $this->defaultMitigationSteps($nvdData, $kev),
            'mitre_attck'         => [],
            'capec_ids'           => [],
        ];
    }

    protected function defaultMitigationSteps(array $nvdData, array $kev): array
    {
        $steps = [];
        if (!empty($kev['required_action'])) {
            $steps[] = 'Tindakan wajib CISA KEV: ' . $kev['required_action'];
        }
        $steps[] = 'Inventarisasi seluruh layanan dan dependensi yang menggunakan produk/versi terdampak (gunakan Threat Hunt untuk pengecekan aset otomatis).';
        $steps[] = 'Terapkan pembaruan keamanan (patch) resmi dari vendor ke versi yang sudah diperbaiki sesegera mungkin.';
        $steps[] = 'Jika pembaruan belum dapat diterapkan segera, terapkan aturan WAF, pembatasan akses jaringan, dan pemantauan log untuk mendeteksi upaya eksploitasi.';

        return $steps;
    }

    protected function computePatchDeadline(
        string $severity,
        float $cvssScore,
        bool $isKev,
        ?string $customReason = null
    ): array {
        if ($isKev || strtoupper($severity) === 'CRITICAL' || $cvssScore >= 9.0) {
            return [
                'jam'      => 24,
                'label'    => '24 jam',
                'urgency'  => 'DARURAT',
                'severity' => 'kritis',
                'tone'     => RsUi::getSeverityTone('kritis'),
                'alasan'   => $customReason ?: ($isKev
                    ? 'Kerentanan terbukti dieksploitasi aktif di katalog CISA KEV.'
                    : 'Skor CVSS v3.1 mencapai kategori Kritis (≥ 9.0).'),
            ];
        }

        if (strtoupper($severity) === 'HIGH' || $cvssScore >= 7.0) {
            return [
                'jam'      => 72,
                'label'    => '72 jam',
                'urgency'  => 'PRIORITAS TINGGI',
                'severity' => 'tinggi',
                'tone'     => RsUi::getSeverityTone('tinggi'),
                'alasan'   => $customReason ?: 'Skor CVSS v3.1 berada pada kategori Tinggi (7.0–8.9).',
            ];
        }

        if (strtoupper($severity) === 'MEDIUM' || $cvssScore >= 4.0) {
            return [
                'jam'      => 168,
                'label'    => '7 hari',
                'urgency'  => 'TERENCANA',
                'severity' => 'sedang',
                'tone'     => RsUi::getSeverityTone('sedang'),
                'alasan'   => $customReason ?: 'Skor CVSS v3.1 berada pada kategori Sedang (4.0–6.9).',
            ];
        }

        if (strtoupper($severity) === 'LOW' || $cvssScore > 0.0) {
            return [
                'jam'      => 720,
                'label'    => '30 hari',
                'urgency'  => 'RUTIN',
                'severity' => 'rendah',
                'tone'     => RsUi::getSeverityTone('rendah'),
                'alasan'   => $customReason ?: 'Skor CVSS v3.1 berada pada kategori Rendah (0.1–3.9).',
            ];
        }

        return [
            'jam'      => 0,
            'label'    => 'Pemantauan',
            'urgency'  => 'INFORMASI',
            'severity' => 'info',
            'tone'     => RsUi::getSeverityTone('info'),
            'alasan'   => $customReason ?: 'Bersifat informasional tanpa dampak CIA langsung.',
        ];
    }

    protected function formatRagSources(array $chunks): array
    {
        $sourceLabels = [
            'cisa-kev'         => 'CISA KEV',
            'attck'            => 'MITRE ATT&CK',
            'cwe'              => 'CWE',
            'capec'            => 'CAPEC',
            'owasp-cheatsheet' => 'OWASP',
            'nvd-cve'          => 'NVD CVE',
        ];

        $out  = [];
        $seen = [];
        foreach ($chunks as $chunk) {
            $rawSrc = str_replace('hf:', '', (string) ($chunk['source'] ?? 'rag'));
            $sid    = (string) ($chunk['source_id'] ?? ($chunk['id'] ?? ''));
            $title  = trim((string) ($chunk['title'] ?? ($sid ?: 'Referensi RAG')));
            $key    = $rawSrc . '|' . ($sid ?: $title);

            if (isset($seen[$key])) {
                continue;
            }
            $seen[$key] = true;

            $score = $chunk['final_score'] ?? $chunk['sem_score'] ?? $chunk['score'] ?? null;

            $out[] = [
                'source'       => $rawSrc,
                'source_label' => $sourceLabels[$rawSrc] ?? strtoupper($rawSrc),
                'source_id'    => $sid !== '' ? $sid : null,
                'title'        => $title,
                'score_pct'    => is_numeric($score) ? (int) round((float) $score * 100) : null,
                'excerpt'      => mb_substr(trim((string) ($chunk['content'] ?? '')), 0, 320),
            ];

            if (count($out) >= 8) {
                break;
            }
        }

        return $out;
    }

    protected function parseJsonObject(string $raw): ?array
    {
        $clean = trim($raw);
        if (preg_match('/```(?:json)?\s*([\s\S]+?)\s*```/i', $clean, $m)) {
            $clean = trim($m[1]);
        }

        $decoded = json_decode($clean, true, 512, JSON_INVALID_UTF8_IGNORE);
        if (is_array($decoded)) {
            return $decoded;
        }

        $start = strpos($clean, '{');
        $end   = strrpos($clean, '}');
        if ($start !== false && $end !== false && $end > $start) {
            $decoded = json_decode(substr($clean, $start, $end - $start + 1), true, 512, JSON_INVALID_UTF8_IGNORE);
            if (is_array($decoded)) {
                return $decoded;
            }
        }

        return null;
    }
}
