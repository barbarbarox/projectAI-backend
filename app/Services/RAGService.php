<?php

namespace App\Services;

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

    public function getKonteks(string $query, int $topK = 3, ?string $src = null, bool $includeNvd = true): array
    {
        $chunks = $this->retrievalService->retrieve($query, $topK, $src);
        $evaluasi = $this->retrievalService->evaluasiKualitas($chunks);

        $konteks = '';
        $maxChars = 32000; // ~8000 token — lebih banyak referensi CVE/CWE/CAPEC per analisis
        $charCount = 0;
        $finalChunks = [];

        foreach ($chunks as $chunk) {
            $chunkLength = strlen($chunk['content'] ?? '');
            if ($charCount + $chunkLength > $maxChars) {
                // Jika sudah melewati batas, truncate sisa teks dan hentikan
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

        $nvdChunks = [];
        if ($includeNvd) {
            try {
                $nvdResult = $this->nvdRagService->searchCVE($query, topK: $topK);
                if (!empty($nvdResult['chunks'])) {
                    $nvdChunks = $nvdResult['chunks'];
                    $konteks .= "\n\n=== REFERENSI CVE NVD TERBARU (2024–2026) ===\n" . ($nvdResult['konteks'] ?? '');
                    $finalChunks = array_merge($finalChunks, $nvdChunks);
                }
            } catch (\Exception $e) {
                Log::warning('[Dual RAG] NVD RAG retrieval gagal di getKonteks: ' . $e->getMessage());
            }
        }

        // RAG #3: Basis Pengetahuan & Panduan Aplikasi RedSim
        $appDocChunks = [];
        try {
            $appDocResult = app(RedSimKnowledgeService::class)->retrieve($query, topK: 4);
            if (!empty($appDocResult['chunks'])) {
                $appDocChunks = $appDocResult['chunks'];
                $konteks = $appDocResult['konteks'] . "\n\n" . $konteks;
                $finalChunks = array_merge($appDocChunks, $finalChunks);
            }
        } catch (\Throwable $e) {
            Log::warning('[Triple RAG] RedSimKnowledgeService retrieval gagal: ' . $e->getMessage());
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
        $allScores = array_filter(array_map(fn($c) => $c['score'] ?? null, $finalChunks));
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
                // RAG #1: General knowledge base — naikkan topK untuk referensi lebih kaya
                $ragData    = $this->getKonteks($query, topK: 7, includeNvd: false);
                $konteks    = $ragData['konteks'];
                $peringatan = $ragData['peringatan'] ?? "Knowledge base memiliki data yang cukup untuk analisis ini.";
                $allChunks  = $ragData['chunks'] ?? [];

                // RAG #2: NVD CVE database — ambil lebih banyak chunk CVE relevan
                try {
                    $nvdRagData = $this->nvdRagService->searchCVE($query, topK: 8);
                    if (!empty($nvdRagData['konteks'])) {
                        $nvdKonteks = "\n\n=== REFERENSI CVE NVD (" . $nvdRagData['total'] . " entri relevan) ===\n" . $nvdRagData['konteks'];
                        $allChunks  = array_merge($allChunks, $nvdRagData['chunks'] ?? []);
                    }
                } catch (\Exception $e) {
                    Log::warning('[Dual RAG] NVD RAG gagal di RAGService: ' . $e->getMessage());
                }
            }

            // Hitung metadata eksperimen setelah semua chunks terkumpul
            $ragChunksUsed = count($allChunks);
            $allScores = array_filter(array_map(fn($c) => $c['score'] ?? null, $allChunks));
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

            $hasil = json_decode($cleaned, true);

            // Fallback: cari objek JSON pertama dalam teks jika parse gagal
            if (!is_array($hasil)) {
                $start = strpos($cleaned, '{');
                $end   = strrpos($cleaned, '}');
                if ($start !== false && $end !== false && $end > $start) {
                    $hasil = json_decode(substr($cleaned, $start, $end - $start + 1), true);
                }
            }

            if (!is_array($hasil)) {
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

PANDUAN PEMANFAATAN REFERENSI:
- Cocokkan teknologi/software yang terdeteksi dengan CVE dalam database di atas. Jika ada kecocokan versi, cantumkan CVE ID secara eksplisit dalam temuan.
- Gunakan CWE untuk klasifikasi kelemahan mendasar (root cause), bukan hanya gejala permukaan.
- Gunakan CAPEC untuk menggambarkan pola serangan yang realistis.
- Jika referensi NVD menyebut CVSS score, gunakan itu sebagai acuan kalibrasi severity temuan.
- Hubungkan setiap skenario serangan dengan teknik ATT&CK yang relevan dan spesifik.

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
