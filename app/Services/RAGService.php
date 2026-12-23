<?php

namespace App\Services;

use Illuminate\Http\Client\Pool;
use Illuminate\Http\Client\Response;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;

class RAGService
{
    protected RetrievalService $retrievalService;
    protected GeminiService $geminiService;
    protected InformationControlService $infoControlService;
    protected NVDRAGService $nvdRagService;

    public function __construct(
        RetrievalService $retrievalService,
        GeminiService $geminiService,
        InformationControlService $infoControlService,
        NVDRAGService $nvdRagService
    ) {
        $this->retrievalService   = $retrievalService;
        $this->geminiService      = $geminiService;
        $this->infoControlService = $infoControlService;
        $this->nvdRagService      = $nvdRagService;
    }

    public function getKonteks(
        string $query,
        int $topK = 3,
        ?string $src = null,
        bool $includeNvd = true,
        bool $includeAppDocs = false,
        bool $includeGeneral = true,
        int $maxGeneralChars = 14000,
        int $maxNvdChars = 0,
        int $appDocTopK = 4,
        int $candidateMultiplier = 4
    ): array {
        $chunks       = [];
        $nvdChunks    = [];
        $nvdKonteks   = '';
        $appDocChunks = [];
        $appDocKonteks = '';

        /** @var RedSimKnowledgeService|null $appDocsService */
        $appDocsService = $includeAppDocs ? app(RedSimKnowledgeService::class) : null;

        // 1. Siapkan seluruh spesifikasi request RAG yang diaktifkan (cek cache dulu)
        $generalSpec = $includeGeneral
            ? $this->retrievalService->preparePineconeSearch($query, $topK, $src, $candidateMultiplier)
            : ['status' => 'disabled', 'matches' => []];

        $nvdSpec = ['status' => 'disabled', 'matches' => []];
        if ($includeNvd) {
            try {
                $nvdSpec = $this->nvdRagService->prepareCveSearch($query, topK: min($topK, 5));
            } catch (\Throwable $e) {
                Log::warning('[Dual RAG] NVD prepare gagal: ' . $e->getMessage());
            }
        }

        $appDocSpec = ['status' => 'disabled', 'matches' => []];
        if ($includeAppDocs && $appDocsService) {
            try {
                $appDocSpec = $appDocsService->prepareConcurrentSearch($query, topK: $appDocTopK);
            } catch (\Throwable $e) {
                Log::warning('[Triple RAG] RedSimKnowledge prepare gagal: ' . $e->getMessage());
            }
        }

        // 2. Jalankan SEMUA query Pinecone yang perlu jaringan secara PARALEL (menghemat ~1.3s - 2.7s!)
        $pending = [];
        if (($generalSpec['status'] ?? '') === 'ready') {
            $pending['general'] = $generalSpec;
        }
        if (($nvdSpec['status'] ?? '') === 'ready') {
            $pending['nvd'] = $nvdSpec;
        }
        if (($appDocSpec['status'] ?? '') === 'ready') {
            $pending['app_docs'] = $appDocSpec;
        }

        $poolResponses = [];
        if (count($pending) > 1) {
            $poolResponses = Http::pool(function (Pool $pool) use ($pending) {
                foreach ($pending as $key => $spec) {
                    $pool->as($key)
                        ->connectTimeout(8)
                        ->timeout(14)
                        ->withHeaders($spec['headers'])
                        ->post($spec['url'], $spec['payload']);
                }
            });
        } elseif (count($pending) === 1) {
            $key  = array_key_first($pending);
            $spec = $pending[$key];
            try {
                $poolResponses[$key] = Http::connectTimeout(8)
                    ->timeout(14)
                    ->withHeaders($spec['headers'])
                    ->post($spec['url'], $spec['payload']);
            } catch (\Throwable $e) {
                $poolResponses[$key] = $e;
            }
        }

        // 3. Proses hasil RAG #1 (General Knowledge)
        if ($includeGeneral) {
            $rawMatches = $generalSpec['matches'] ?? [];
            if (isset($pending['general'])) {
                $resp = $poolResponses['general'] ?? null;
                if ($resp instanceof Response) {
                    $rawMatches = $this->retrievalService->getPineconeService()->resolveSearchResult(
                        $generalSpec,
                        $resp->status(),
                        $resp->successful() ? $resp->json() : null,
                        $resp->body()
                    );
                } elseif ($resp instanceof \Throwable) {
                    Log::warning('[RAG #1] Pool error: ' . $resp->getMessage());
                }
            }
            $chunks = $this->retrievalService->processMatches($query, $rawMatches, $topK);
        }

        $evaluasi = $this->retrievalService->evaluasiKualitas($chunks);

        $konteks     = '';
        $maxChars    = max(1000, $maxGeneralChars);
        $charCount   = 0;
        $finalChunks = [];

        foreach ($chunks as $chunk) {
            $chunkLength = strlen($chunk['content'] ?? '');
            if ($charCount + $chunkLength > $maxChars) {
                $sisaChars = $maxChars - $charCount;
                if ($sisaChars > 100) {
                    $konteks .= mb_substr($chunk['content'], 0, $sisaChars) . "...(truncated)";
                    $finalChunks[] = $chunk;
                }
                break;
            }
            $konteks .= ($chunk['content'] ?? '') . "\n\n---\n\n";
            $charCount += $chunkLength;
            $finalChunks[] = $chunk;
        }

        // 4. Proses hasil RAG #2 (NVD CVE)
        if ($includeNvd) {
            try {
                $rawNvdMatches = $nvdSpec['matches'] ?? [];
                if (isset($pending['nvd'])) {
                    $resp = $poolResponses['nvd'] ?? null;
                    if ($resp instanceof Response) {
                        $rawNvdMatches = $this->nvdRagService->getPinecone()->resolvePoolSearchResult(
                            $nvdSpec,
                            $resp->status(),
                            $resp->successful() ? $resp->json() : null,
                            $resp->body()
                        );
                    } elseif ($resp instanceof \Throwable) {
                        Log::warning('[RAG #2] Pool error: ' . $resp->getMessage());
                    }
                }
                $nvdResult = $this->nvdRagService->processMatches($query, $rawNvdMatches, topK: min($topK, 5));
                if (!empty($nvdResult['chunks'])) {
                    $nvdChunks  = $nvdResult['chunks'];
                    $nvdKonteks = (string) ($nvdResult['konteks'] ?? '');
                    if ($maxNvdChars > 0 && mb_strlen($nvdKonteks) > $maxNvdChars) {
                        $nvdKonteks = mb_substr($nvdKonteks, 0, $maxNvdChars) . "\n...(ringkas)";
                    }
                    $konteks .= "\n\n=== REFERENSI CVE NVD TERBARU (2024–2026) ===\n" . $nvdKonteks;
                    $finalChunks = array_merge($finalChunks, $nvdChunks);
                }
            } catch (\Throwable $e) {
                Log::warning('[Dual RAG] NVD RAG retrieval gagal di getKonteks: ' . $e->getMessage());
            }
        }

        // 5. RAG #3: Basis Pengetahuan & Panduan Aplikasi RedSim
        // HANYA diaktifkan eksplisit untuk Chat AI / Tanya AI ($includeAppDocs === true),
        // TIDAK PERNAH masuk ke analisis keamanan URL maupun Kode!
        if ($includeAppDocs && $appDocsService) {
            try {
                $rawDocMatches = $appDocSpec['matches'] ?? [];
                if (isset($pending['app_docs'])) {
                    $resp = $poolResponses['app_docs'] ?? null;
                    if ($resp instanceof Response) {
                        $rawDocMatches = $appDocsService->resolvePoolSearchResult(
                            $appDocSpec,
                            $resp->status(),
                            $resp->successful() ? $resp->json() : null
                        );
                    } elseif ($resp instanceof \Throwable) {
                        Log::warning('[RAG #3] Pool error: ' . $resp->getMessage());
                    }
                }
                $appDocResult = $appDocsService->finalizeRetrieveResults($query, $rawDocMatches, topK: $appDocTopK);
                if (!empty($appDocResult['chunks'])) {
                    $appDocChunks  = $appDocResult['chunks'];
                    $appDocKonteks = $appDocResult['konteks'];
                    $konteks       = $appDocKonteks . "\n\n" . $konteks;
                    $finalChunks   = array_merge($appDocChunks, $finalChunks);
                }
            } catch (\Throwable $e) {
                Log::warning('[Triple RAG] RedSimKnowledgeService retrieval gagal: ' . $e->getMessage());
            }
        }

        $estimatedTokens = ceil(strlen($konteks) / 4);

        Log::info('RAG Debug', [
            'AppDoc_Chunks' => count($appDocChunks),
            'General_Chunks' => count($chunks),
            'NVD_Chunks' => count($nvdChunks),
            'Total_Chunks' => count($finalChunks),
            'Context_Length' => strlen($konteks),
            'Estimated_Tokens' => $estimatedTokens,
            'Query' => $query
        ]);

        // Hitung rata-rata similarity score dari semua chunks yang digunakan
        $avgSimilarity = null;
        $allScores = array_values(array_filter(
            array_map(fn($c) => $c['final_score'] ?? $c['sem_score'] ?? $c['score'] ?? null, $finalChunks),
            fn($s) => is_numeric($s) && (float) $s > 0
        ));
        if (!empty($allScores)) {
            $avgSimilarity = round(array_sum($allScores) / count($allScores), 3);
        }

        return [
            'konteks'          => $konteks,
            'chunks'           => $finalChunks,
            'general_chunks'   => $chunks,
            'nvd_chunks'       => $nvdChunks,
            'app_doc_chunks'   => $appDocChunks,
            'cukup'            => $evaluasi['cukup'] || !empty($nvdChunks) || !empty($appDocChunks),
            'kualitas'         => (!empty($nvdChunks) || !empty($appDocChunks)) ? 'tinggi' : $evaluasi['kualitas'],
            'peringatan'       => $evaluasi['peringatan'],
            'estimasi_token'   => $estimatedTokens,
            // Metadata eksperimen — untuk logging ke tabel scans
            'chunks_used'      => count($finalChunks),
            'avg_similarity'   => $avgSimilarity,
        ];
    }

    /**
     * Ambil konteks khusus dokumentasi internal RedSim (RAG #3) secara eksplisit.
     */
    public function getRedSimDocsKonteks(string $query, int $topK = 4): string
    {
        try {
            $res = app(RedSimKnowledgeService::class)->retrieve($query, $topK);
            return $res['konteks'] ?? '';
        } catch (\Throwable $e) {
            Log::warning('[RAGService] getRedSimDocsKonteks gagal: ' . $e->getMessage());
            return '';
        }
    }

    public function analisis(
        string $query,
        string $tugas,
        bool $useRag = true,
        ?string $modelOverride = null,
        ?int $userId = null,
        ?string $customKonteks = null,
        ?array $customChunks = null
    ): array
    {
        $modelOverride  = !empty($modelOverride) ? trim($modelOverride) : null;
        $konteks        = '';
        $nvdKonteks     = '';
        $peringatan     = "Knowledge base tidak digunakan (Analisis berdasarkan AI dasar).";
        $allChunks      = [];
        $ragChunksUsed  = null;   // untuk logging eksperimen
        $ragAvgSimilarity = null; // untuk logging eksperimen

        if ($useRag) {
            if ($customKonteks !== null) {
                $konteks    = $customKonteks;
                $peringatan = "Knowledge base terarah dan korelasi NVD CVE digunakan.";
                $allChunks  = $customChunks ?? [];
            } else {
                // RAG #1 + RAG #2 dijalankan paralel (TANPA RAG #3 aplikasi RedSim)
                $ragQuery   = mb_substr($query, 0, 1200);
                $ragData    = $this->getKonteks($ragQuery, topK: 5, includeNvd: true, includeAppDocs: false);
                $konteks    = $ragData['konteks'];
                $peringatan = $ragData['peringatan'] ?? "Knowledge base memiliki data yang cukup untuk analisis ini.";
                $allChunks  = $ragData['chunks'] ?? [];
            }

            // Hitung metadata eksperimen setelah semua chunks terkumpul
            $ragChunksUsed = count($allChunks);
            $allScores = array_values(array_filter(
                array_map(fn($c) => $c['final_score'] ?? $c['sem_score'] ?? $c['score'] ?? null, $allChunks),
                fn($s) => is_numeric($s) && (float) $s > 0
            ));
            if (!empty($allScores)) {
                $ragAvgSimilarity = round(array_sum($allScores) / count($allScores), 3);
            }
        }

        $prompt = $this->buildPrompt($konteks . $nvdKonteks, $tugas, $peringatan);
        try {
            $responseRaw = $this->geminiService->generate($prompt, $modelOverride, true, $userId);

            // Bersihkan markdown code blocks jika ada (```json ... ``` atau ``` ... ```)
            $cleaned = trim($responseRaw);
            if (preg_match('/```(?:json)?\s*([\s\S]+?)\s*```/i', $cleaned, $m)) {
                $cleaned = trim($m[1]);
            }

            $hasil = json_decode($cleaned, true, 512, JSON_INVALID_UTF8_IGNORE);

            // Fallback: cari objek JSON pertama dalam teks jika parse gagal
            if (!is_array($hasil)) {
                $start = strpos($cleaned, '{');
                $end   = strrpos($cleaned, '}');
                if ($start !== false && $end !== false && $end > $start) {
                    $hasil = json_decode(substr($cleaned, $start, $end - $start + 1), true, 512, JSON_INVALID_UTF8_IGNORE);
                }
            }

            // Fallback 2: Pulihkan JSON yang terpotong (finishReason MAX_TOKENS) agar temuan yang sudah lengkap tetap tersimpan
            if (!is_array($hasil)) {
                $hasil = $this->repairTruncatedJson($cleaned);
                if (is_array($hasil)) {
                    Log::warning('JSON AI terpotong namun berhasil dipulihkan via repairTruncatedJson.', [
                        'temuan_count' => count($hasil['temuan'] ?? []),
                    ]);
                }
            }

            $hasExpectedSchema = static fn($arr): bool => is_array($arr)
                && !array_is_list($arr)
                && (
                    array_key_exists('temuan', $arr)
                    || array_key_exists('skor_keamanan', $arr)
                    || array_key_exists('ringkasan_eksekutif', $arr)
                    || array_key_exists('skor_kualitas', $arr)
                    || array_key_exists('is_defaced', $arr)
                );

            if (!$hasExpectedSchema($hasil)) {
                Log::error('Gagal parse response AI setelah semua strategi. Raw (500 char): ' . substr($responseRaw, 0, 500));
                $hasil = [
                    'skor_keamanan' => 50, 'verdict' => 'perhatian',
                    'ringkasan_eksekutif' => 'Analisis tidak dapat diproses. Response AI tidak valid.',
                    'ringkasan_teknis' => 'Response AI tidak berformat JSON.',
                    'confidence_score' => 0.0, 'temuan' => [], 'simulasi_serangan' => [],
                ];
            }
        } catch (\Exception $e) {
            Log::error('AI Error di RAGService: ' . $e->getMessage());
            
            $pesanError = 'Gagal terhubung ke penyedia AI.';
            if (str_contains($e->getMessage(), '429')) {
                $pesanError = 'Limit API AI telah tercapai (Rate Limit / Quota Exceeded). Mohon tunggu beberapa saat atau ganti API key.';
            } elseif (str_contains($e->getMessage(), '401') || str_contains($e->getMessage(), '403')) {
                $pesanError = 'API key AI tidak valid atau ditolak.';
            }

            $hasil = [
                'skor_keamanan' => 50, 'verdict' => 'perhatian',
                'ringkasan_eksekutif' => "⚠️ Sistem gagal melakukan analisis AI: $pesanError",
                'ringkasan_teknis' => "Error Detail: " . $e->getMessage(),
                'confidence_score' => 0.0, 'temuan' => [], 'simulasi_serangan' => [],
            ];
        }

        if ($useRag && !empty($allChunks)) {
            $hasil['rag_references'] = $allChunks;
        }

        // Sertakan metadata eksperimen di return value
        // agar Job bisa menyimpannya ke kolom scans.rag_chunks_used / rag_avg_similarity
        $hasil['_experiment_meta'] = [
            'rag_chunks_used'    => $ragChunksUsed,
            'rag_avg_similarity' => $ragAvgSimilarity,
        ];

        return $this->infoControlService->filter($hasil);
    }

    /**
     * Pulihkan JSON terpotong dengan menutup string yang menggantung, membersihkan kunci/koma akhir tak lengkap,
     * dan menutup kurung siku/kurawal sesuai urutan tumpukan.
     */
    protected function repairTruncatedJson(string $raw): ?array
    {
        $start = strpos($raw, '{');
        if ($start === false) {
            return null;
        }
        $s = substr($raw, $start);
        $len = strlen($s);
        $inString = false;
        $escape = false;
        $stack = [];

        for ($i = 0; $i < $len; $i++) {
            $ch = $s[$i];
            if ($escape) {
                $escape = false;
                continue;
            }
            if ($inString) {
                if ($ch === '\\') {
                    $escape = true;
                } elseif ($ch === '"') {
                    $inString = false;
                }
                continue;
            }
            if ($ch === '"') {
                $inString = true;
            } elseif ($ch === '{' || $ch === '[') {
                $stack[] = $ch;
            } elseif ($ch === '}' && !empty($stack) && end($stack) === '{') {
                array_pop($stack);
            } elseif ($ch === ']' && !empty($stack) && end($stack) === '[') {
                array_pop($stack);
            }
        }

        if ($inString) {
            // Hindari backslash menggantung di ujung string agar kutip penutup valid
            if ($escape || str_ends_with($s, '\\')) {
                $s = rtrim($s, '\\');
            }
            $s .= '"';
        }

        // Hapus sisa koma atau pasangan key tanpa nilai di akhir sebelum menutup container
        $rawBeforeClose = rtrim($s);
        $rawBeforeClose = preg_replace('/,\s*"[^"]*"\s*:\s*$/', '', $rawBeforeClose) ?? $rawBeforeClose;
        $rawBeforeClose = preg_replace('/,\s*"[^"]*"\s*$/', '', $rawBeforeClose) ?? $rawBeforeClose;
        $rawBeforeClose = preg_replace('/^{\s*"[^"]*"\s*:\s*$/', '{', $rawBeforeClose) ?? $rawBeforeClose;
        $rawBeforeClose = rtrim($rawBeforeClose, ", \t\r\n");

        // Tutup seluruh bracket terbuka dari dalam ke luar
        $closed = $rawBeforeClose;
        while (!empty($stack)) {
            $open = array_pop($stack);
            $closed .= ($open === '{') ? '}' : ']';
        }

        $decoded = json_decode($closed, true, 512, JSON_INVALID_UTF8_IGNORE);
        if (is_array($decoded)) {
            return $decoded;
        }

        // Fallback kedua: potong mundur ke objek lengkap terakhir sebelum elemen parsial yang rusak
        $lastObjEnd = strrpos($rawBeforeClose, '},');
        if ($lastObjEnd !== false && $lastObjEnd > 0) {
            return $this->repairTruncatedJson(substr($rawBeforeClose, 0, $lastObjEnd + 1));
        }

        return null;
    }

    protected function buildPrompt(string $konteks, string $tugas, string $peringatan): string
    {
        $konteksBlock = !empty(trim($konteks))
            ? "DATABASE PENGETAHUAN & REFERENSI KERENTANAN (RAG/CVE):\n{$konteks}\n"
            : "CATATAN: Knowledge base eksternal tidak aktif atau tidak ada referensi khusus.\n";

        $tglAnalisis = now()->format('d F Y, H:i T');

        return <<<PROMPT
SYSTEM:
Anda adalah Senior Penetration Tester, Red Team Specialist, dan Analis Keamanan Siber RedSim — platform analisis keamanan web berbasis AI.
Tanggal analisis: {$tglAnalisis}

PERAN & STANDAR ANALISIS:
- Gunakan metodologi OWASP Testing Guide (OTG) v4.2, PTES (Penetration Testing Execution Standard), dan MITRE ATT&CK for Enterprise.
- Setiap temuan WAJIB dikaitkan dengan: (1) bukti nyata dari data scan, (2) referensi standar CVE/CWE/CAPEC, (3) dampak bisnis konkret, (4) langkah mitigasi spesifik.
- Tingkat detail: setara laporan penetration testing profesional untuk enterprise client.
- PENTING: Seluruh jawaban, ringkasan, nama kerentanan, dan narasi WAJIB ditulis dalam Bahasa Indonesia yang baku dan profesional.
- Jangan berikan disclaimer generik — berikan analisis substantif dan spesifik terhadap data yang diberikan.
- Output HARUS mencakup semua field JSON yang diminta, dengan isi yang kaya dan detail — bukan placeholder atau string kosong.

{$konteksBlock}

PANDUAN PEMANFAATAN REFERENSI & ANTI-HALUSINASI (WAJIB DIPATUHI):
- DILARANG KERAS mengarang fakta yang bertentangan dengan data input scan/kode.
- DILARANG menyebutkan port jaringan terbuka (misal FTP/21, SSH/22, Telnet/23, SMB/445, MySQL/3306) KECUALI port tersebut benar-benar tertulis di dalam daftar "Port Terbuka".
- Cocokkan teknologi dan VERSI eksak yang terdeteksi dengan CVE dalam referensi. JANGAN melaporkan CVE jika versi pada target sudah lebih baru dari batas versi rentan, atau jika produk pada referensi RAG (misal WordPress, Microsoft Edge, Chromium, SharePoint) TIDAK terdeteksi pada target!
- Abaikan chunk referensi RAG yang membahas produk/browser yang tidak ada pada target.
- Gunakan CWE untuk klasifikasi kelemahan mendasar (root cause), bukan hanya gejala permukaan.
- Gunakan CAPEC dan MITRE ATT&CK untuk memetakan pola serangan yang realistis sesuai bukti nyata pada target.

STANDAR KUALITAS OUTPUT:
- ringkasan_eksekutif: minimal 3-4 kalimat, menjelaskan postur keamanan keseluruhan dan risiko bisnis tertinggi.
- ringkasan_teknis: minimal 5-7 kalimat, mencakup semua dimensi kerentanan yang ditemukan secara teknis mendalam.
- Setiap temuan: deskripsi minimal 3-4 kalimat yang menjelaskan mekanisme kerentanan, bagaimana penyerang mengeksploitasinya, dan dampak nyata.
- remediasi: minimal 3 langkah konkret dan actionable (bukan generik seperti "perbarui software"), sertakan konfigurasi spesifik atau potongan kode jika relevan.
- Simulasi serangan: narasi_teknis harus step-by-step, menyebut tools spesifik (Burp Suite, Metasploit, sqlmap, dsb) dan payload/teknik nyata.

QUESTION / TUGAS ANALISIS:
{$tugas}
PROMPT;
    }
}
