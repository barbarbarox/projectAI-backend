<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use App\Services\RAGService;
use App\Services\GeminiService;

class ChatController extends Controller
{
    public function index(GeminiService $geminiService)
    {
        $userId = \Illuminate\Support\Facades\Auth::id();
        $availableModels = $geminiService->getAvailableModels($userId);

        $userConfig = \App\Models\UserAiConfig::getActiveForUser($userId);
        $defaultModelId = $userConfig ? ($userConfig->selected_model ?? '') : '';
        $defaultModelName = $userConfig ? 'Model AI Pribadi' : 'Belum diatur';

        foreach ($availableModels as $m) {
            if ($m['id'] === $defaultModelId) {
                $defaultModelName = 'Aktif: ' . $m['name'];
                break;
            }
        }

        return view('admin.chat-test', compact('availableModels', 'defaultModelName'));
    }

    public function indexPublic(GeminiService $geminiService)
    {
        $userId = \Illuminate\Support\Facades\Auth::id();
        $availableModels = $geminiService->getAvailableModels($userId);

        $userConfig = \App\Models\UserAiConfig::getActiveForUser($userId);
        $defaultModelId = $userConfig ? ($userConfig->selected_model ?? '') : '';
        $defaultModelName = $userConfig ? 'Model AI Pribadi' : 'Belum diatur';

        foreach ($availableModels as $m) {
            if ($m['id'] === $defaultModelId) {
                $defaultModelName = 'Aktif: ' . $m['name'];
                break;
            }
        }

        return view('chat-ai', compact('availableModels', 'defaultModelName'));
    }

    public function chat(Request $request, RAGService $ragService, GeminiService $geminiService)
    {
        $chatStartAt = microtime(true);
        $userId = \Illuminate\Support\Facades\Auth::id();
        $userConfig = $userId ? \App\Models\UserAiConfig::getActiveForUser($userId) : null;
        if (!$userConfig || empty($userConfig->getActiveKey())) {
            return response()->json([
                'status'    => 'error',
                'code'      => 'AI_NOT_CONFIGURED',
                'setup_url' => route('profile.ai'),
                'message'   => 'Model AI pribadi Anda belum diatur. Silakan hubungkan API Key atau Google OAuth terlebih dahulu di halaman Model AI (' . route('profile.ai') . ').',
            ], 422);
        }

        $request->validate([
            'message'            => 'nullable|string|max:8000',
            'model_ai'           => 'nullable|string|max:150',
            'image_base64'       => 'nullable|string',
            'image_mime'         => 'nullable|string|in:image/png,image/jpeg,image/jpg,image/webp,image/gif',
            'pdf_base64'         => 'nullable|string',
            'pdf_name'           => 'nullable|string|max:255',
            'attachments'        => 'nullable|array|max:3',
            'attachments.*.type' => 'required_with:attachments|string|in:image,pdf',
            'attachments.*.data' => 'required_with:attachments|string',
            'attachments.*.mime' => 'nullable|string|max:80',
            'attachments.*.name' => 'nullable|string|max:255',
            'page_context'       => 'nullable|string|max:6000',
            'history'            => 'nullable|array|max:20',
            'history.*.role'     => 'nullable|string|in:user,ai,assistant',
            'history.*.content'  => 'nullable|string|max:2000',
        ], [
            'attachments.max' => 'Maksimal 3 gambar/berkas per pesan.',
        ]);

        $query         = trim((string) $request->input('message', ''));
        $modelOverride = $request->filled('model_ai') ? trim($request->model_ai) : null;

        // Gabungkan lampiran dari format array baru (`attachments`, maks 3) dan format tunggal lama
        $rawAttachments = [];
        if (is_array($request->input('attachments')) && !empty($request->input('attachments'))) {
            $rawAttachments = array_slice($request->input('attachments'), 0, 3);
        } else {
            if ($request->filled('image_base64')) {
                $rawAttachments[] = [
                    'type' => 'image',
                    'data' => (string) $request->input('image_base64'),
                    'mime' => (string) $request->input('image_mime', 'image/png'),
                    'name' => 'gambar.png',
                ];
            }
            if ($request->filled('pdf_base64')) {
                $rawAttachments[] = [
                    'type' => 'pdf',
                    'data' => (string) $request->input('pdf_base64'),
                    'mime' => 'application/pdf',
                    'name' => (string) $request->input('pdf_name', 'dokumen.pdf'),
                ];
            }
        }

        // Proses seluruh lampiran gambar (maks 3) dan PDF (maks 3 total)
        $imageAttachments = [];
        $pdfEntries       = [];
        $allowedImageMimes = ['image/png', 'image/jpeg', 'image/jpg', 'image/webp', 'image/gif'];

        foreach ($rawAttachments as $att) {
            $attType = $att['type'] ?? '';
            $attData = trim((string) ($att['data'] ?? ''));
            $attName = trim((string) ($att['name'] ?? 'berkas'));
            if ($attData === '') {
                continue;
            }

            if ($attType === 'image') {
                $mimeType  = strtolower((string) ($att['mime'] ?? 'image/png'));
                $rawBase64 = $attData;
                if (preg_match('/^data:(image\/[a-zA-Z0-9.+-]+);base64,(.+)$/s', $rawBase64, $m)) {
                    $mimeType  = strtolower($m[1]);
                    $rawBase64 = $m[2];
                }
                if ($mimeType === 'image/jpg') {
                    $mimeType = 'image/jpeg';
                }
                if (!in_array($mimeType, $allowedImageMimes, true)) {
                    return response()->json([
                        'status'  => 'error',
                        'message' => "Format gambar \"{$attName}\" tidak didukung. Gunakan PNG, JPG, WEBP, atau GIF.",
                    ], 422);
                }
                if (strlen($rawBase64) > 7_500_000) {
                    return response()->json([
                        'status'  => 'error',
                        'message' => "Ukuran gambar \"{$attName}\" terlalu besar (maksimal 5 MB per gambar).",
                    ], 422);
                }
                $imageAttachments[] = [
                    'mime_type' => $mimeType,
                    'data'      => $rawBase64,
                    'name'      => $attName,
                ];
            } elseif ($attType === 'pdf') {
                $rawPdfB64 = $attData;
                if (preg_match('/^data:application\/pdf;base64,(.+)$/s', $rawPdfB64, $pm)) {
                    $rawPdfB64 = $pm[1];
                }
                if (strlen($rawPdfB64) > 14_000_000) {
                    return response()->json([
                        'status'  => 'error',
                        'message' => "Ukuran PDF \"{$attName}\" terlalu besar (maksimal 10 MB per berkas).",
                    ], 422);
                }
                $pdfEntries[] = [
                    'base64' => $rawPdfB64,
                    'name'   => $attName ?: 'dokumen.pdf',
                ];
            }
        }

        // Ekstrak teks dari seluruh lampiran PDF dengan alokasi kuota karakter adaptif
        $pdfTextContext = '';
        $pdfUsed        = false;
        $pdfCount       = count($pdfEntries);
        if ($pdfCount > 0) {
            $perPdfCharBudget = $pdfCount === 1 ? 6500 : ($pdfCount === 2 ? 4200 : 3000);
            foreach ($pdfEntries as $idx => $pdfItem) {
                $pdfNum  = $idx + 1;
                $pdfName = $pdfItem['name'];
                try {
                    $pdfBinary = base64_decode($pdfItem['base64'], true);
                    if ($pdfBinary === false) {
                        throw new \RuntimeException('Gagal mendekode data PDF.');
                    }

                    $tmpPath = tempnam(sys_get_temp_dir(), 'rs_pdf_') . '.pdf';
                    file_put_contents($tmpPath, $pdfBinary);

                    if (class_exists(\Smalot\PdfParser\Parser::class)) {
                        $parser  = new \Smalot\PdfParser\Parser();
                        $pdf     = $parser->parseFile($tmpPath);
                        $pdfText = mb_substr(trim((string) $pdf->getText()), 0, $perPdfCharBudget);
                        if ($pdfText !== '') {
                            $pdfTextContext .= "=== ISI DOKUMEN PDF #{$pdfNum}: {$pdfName} ===\n{$pdfText}\n=== AKHIR DOKUMEN #{$pdfNum} ===\n\n";
                            $pdfUsed = true;
                        }
                    } else {
                        $pdfTextContext .= "=== CATATAN: Pengguna melampirkan dokumen PDF \"{$pdfName}\" namun pustaka pembaca PDF belum tersedia di server. ===\n\n";
                    }

                    @unlink($tmpPath);
                } catch (\Throwable $pdfErr) {
                    \Illuminate\Support\Facades\Log::warning("[ChatController] PDF #{$pdfNum} parse error: " . $pdfErr->getMessage());
                    $pdfTextContext .= "=== CATATAN: Dokumen PDF \"{$pdfName}\" gagal dibaca ({$pdfErr->getMessage()}). ===\n\n";
                }
            }
        }

        $imageCount = count($imageAttachments);

        if ($query === '' && $imageCount === 0 && $pdfTextContext === '') {
            return response()->json([
                'status'  => 'error',
                'message' => 'Silakan ketik pertanyaan atau unggah gambar/PDF untuk dianalisis.',
            ], 422);
        }

        if ($query === '' || $query === '(Melampirkan berkas untuk dianalisis)') {
            if ($imageCount > 0 && $pdfCount > 0) {
                $query = "Tolong analisis seluruh lampiran yang saya kirim ({$imageCount} gambar dan {$pdfCount} dokumen PDF). Jelaskan isi, temuan penting, keterkaitannya, serta rekomendasi teknis yang paling relevan.";
            } elseif ($pdfCount > 1) {
                $names = implode(', ', array_map(fn($p) => "\"{$p['name']}\"", $pdfEntries));
                $query = "Tolong baca, analisis, dan bandingkan/rangkum isi dari {$pdfCount} dokumen PDF yang saya lampirkan ({$names}). Jelaskan poin penting, temuan keamanan/kerentanan jika ada, serta rekomendasinya.";
            } elseif ($pdfCount === 1) {
                $query = "Tolong baca dan analisis isi dari dokumen PDF yang saya lampirkan berjudul \"{$pdfEntries[0]['name']}\". Berikan ringkasan, poin penting, dan jika ada konten keamanan/kerentanan, jelaskan implikasinya secara detail.";
            } elseif ($imageCount > 1) {
                $query = "Tolong analisis semua {$imageCount} gambar yang saya lampirkan secara berurutan (Gambar 1 hingga Gambar {$imageCount}). Jelaskan isi tiap gambar, keterkaitan atau perbedaannya, dan langkah rekomendasi yang tepat.";
            } else {
                $query = 'Jelaskan secara spesifik tampilan atau fitur yang ada pada gambar ini, fungsi bagian-bagian yang terlihat di layar, dan langkah-langkah cara menggunakannya.';
            }
        }

        // Jika ada gambar terlampir, lakukan deteksi cepat topik/halaman pada gambar pertama agar RAG Pinecone mengambil panduan fitur spesifik
        $tVisionStart        = microtime(true);
        $detectedVisualTopic = '';
        $ragQuery            = $query;
        if ($imageCount > 0) {
            $detectedVisualTopic = $geminiService->detectVisualFeatureQuery($imageAttachments[0], \Illuminate\Support\Facades\Auth::id());
            if ($detectedVisualTopic !== '') {
                $ragQuery = $detectedVisualTopic . ' — ' . $query;
            }
        }
        $visionMs = round((microtime(true) - $tVisionStart) * 1000, 1);

        // Bedakan pertanyaan panduan UI RedSim murni vs pertanyaan keamanan/teknis/hybrid.
        // Jika pertanyaan menyinggung kerentanan/CVE/kode/remediasi, TETAP aktifkan ketiga RAG agar konteks lengkap & akurat.
        $hasSecurityTechTerms = (bool) preg_match(
            '/\b(cve-\d{4}-\d+|cwe-\d+|capec|owasp|mitre|att&ck|cvss|xss|sqli|sql\s*injection|csrf|ssrf|rce|lfi|rfi|idor|xxe|ssti|jwt|ssl|tls|https|hsts|csp|cors|cookie|port|firewall|waf|spf|dkim|dmarc|dns|kerentanan|celah|eksploit|exploit|remediasi|mitigasi|serangan|payload|patch|temuan|kode|script|nginx|apache|php|laravel|mysql|postgres|docker)\b/iu',
            $detectedVisualTopic . ' ' . $query
        );
        $isPureAppGuideQuestion = !$hasSecurityTechTerms && (
            $detectedVisualTopic !== ''
            || (bool) preg_match('/\b(redsim|fitur ini|halaman ini|tampilan ini|cara menggunakan|bagaimana menggunakan|cara pakai|menu ini|monitor aktif|hub temuan|skor reputasi|scan intens|scan biasa|leaderboard|hub edukasi|model ai)\b/iu', $query)
        );

        $tRagStart = microtime(true);
        $ragData   = $ragService->getKonteks(
            $ragQuery,
            4,
            includeNvd: !$isPureAppGuideQuestion,
            includeAppDocs: true,
            includeGeneral: !$isPureAppGuideQuestion,
            maxGeneralChars: 5500,
            maxNvdChars: 3000,
            appDocTopK: 3,
            candidateMultiplier: 2
        );
        $ragMs = round((microtime(true) - $tRagStart) * 1000, 1);

        // Jika sudah terdeteksi satu fitur spesifik dari gambar, buang chunk redsim-doc-01 (daftar umum 12 menu) agar AI fokus 100% pada fitur di gambar
        if ($detectedVisualTopic !== '' && !empty($ragData['app_doc_chunks']) && count($ragData['app_doc_chunks']) > 1) {
            $filteredDocs = array_values(array_filter(
                $ragData['app_doc_chunks'],
                fn($c) => ($c['id'] ?? '') !== 'redsim-doc-01'
            ));
            if (!empty($filteredDocs)) {
                $ragData['app_doc_chunks'] = $filteredDocs;
                $rebuiltKonteks = "=== PANDUAN SPESIFIK FITUR REDSIM YANG TERLIHAT DI GAMBAR ===\n";
                foreach ($filteredDocs as $fc) {
                    $rebuiltKonteks .= "[{$fc['title']}]\n{$fc['content']}\n\n---\n";
                }
                $ragData['konteks'] = $rebuiltKonteks;
            }
        }

        $konteks = $ragData['konteks'];

        // Sisipkan konteks halaman aktif (Ensiklopedia / Laporan Hasil Pemindaian) jika ada
        $pageContext = trim((string) $request->input('page_context', ''));
        $contextUsed = false;
        if ($pageContext !== '') {
            $pageContext = mb_substr($pageContext, 0, 4000);
            $konteks = "=== KONTEKS HALAMAN AKTIF PENGGUNA ===\n{$pageContext}\n=== AKHIR KONTEKS HALAMAN ===\n\n" . $konteks;
            $contextUsed = true;
        }

        // Prepend PDF text context if available (PDF content precedes RAG context)
        if ($pdfTextContext !== '') {
            $konteks = $pdfTextContext . $konteks;
        }

        // Susun riwayat percakapan sesi agar AI tidak mudah lupa konteks sebelumnya
        $historyBlock = '';
        $historyItems = $request->input('history', []);
        if (is_array($historyItems) && !empty($historyItems)) {
            $lines = [];
            foreach (array_slice($historyItems, -6) as $item) {
                $r = ($item['role'] ?? '') === 'user' ? 'Pengguna' : 'AI Assistant';
                $c = trim((string) ($item['content'] ?? ''));
                if ($c !== '') {
                    $lines[] = "{$r}: " . mb_substr($c, 0, 800);
                }
            }
            if (!empty($lines)) {
                $historyBlock = "\nRIWAYAT PERCAKAPAN SESI INI (gunakan untuk menjaga kesinambungan jawaban):\n" . implode("\n", $lines) . "\n";
            }
        }

        try {
            $generatedImage = null;
            $imageEngine    = null;

            $imageInstruction = $imageCount > 0
                ? ($imageCount > 1
                    ? "\nATURAN KRUSIAL ANALISIS MULTI-GAMBAR ({$imageCount} GAMBAR TERLAMPIR — WAJIB DIIKUTI):\n"
                      . "1. Pengguna melampirkan **{$imageCount} gambar sekaligus**. Analisis **SEMUA {$imageCount} gambar** secara berurutan (Gambar 1 sampai Gambar {$imageCount}), jangan melewatkan satu pun.\n"
                      . "2. Jelaskan temuan, tampilan layar, kode, atau error pada masing-masing gambar, lalu sintesiskan keterkaitan atau perbedaannya secara jelas.\n"
                      . "3. Berikan langkah tindakan/mitigasi yang konkret sesuai seluruh bukti visual tersebut."
                    : "\nATURAN KRUSIAL ANALISIS GAMBAR / SCREENSHOT (WAJIB DIIKUTI):\n"
                      . "1. Pengguna melampirkan sebuah GAMBAR/SCREENSHOT" . ($detectedVisualTopic ? " yang teridentifikasi sebagai: **{$detectedVisualTopic}**" : "") . ".\n"
                      . "2. **FOKUS 100% HANYA PADA SATU FITUR / TAMPILAN SPESIFIK YANG TERLIHAT DI DALAM GAMBAR TERSEBUT!**\n"
                      . "3. **DILARANG KERAS** menjelaskan tutorial daftar seluruh menu/fitur RedSim (1 sampai 12) jika gambar hanya menampilkan satu halaman/fitur tertentu dan pengguna bertanya *'bagaimana menggunakan fitur ini'* atau *'jelaskan gambar ini'*.\n"
                      . "4. Baca teks judul halaman, menu sidebar kiri yang aktif (berwarna merah), kolom input, kartu metrik, tab, atau tombol yang benar-benar tampak pada gambar, lalu jelaskan:\n"
                      . "   - **Nama Fitur & Tujuan Utamanya** (sesuai gambar).\n"
                      . "   - **Penjelasan Bagian / Kolom / Tombol** yang tampak pada layar di gambar tersebut.\n"
                      . "   - **Langkah demi Langkah Cara Menggunakannya** secara berurutan pada fitur tersebut.")
                : '';

            $pdfInstruction = $pdfUsed
                ? "\n\nCATATAN: Pengguna melampirkan {$pdfCount} dokumen PDF. Isi seluruh dokumen tersebut telah disertakan di bagian CONTEXT di atas (ditandai DOKUMEN PDF #1" . ($pdfCount > 1 ? " hingga #{$pdfCount}" : '') . "). Analisis seluruh dokumen tersebut sebagai basis utama jawaban Anda."
                : '';

            $prompt = <<<PROMPT
SYSTEM:
Anda adalah AI Security & Platform Assistant RedSim — pemandu resmi aplikasi RedSim sekaligus analis keamanan siber (CVE/CWE/CAPEC/OWASP, SOC, pentesting, dan Multimodal Vision).{$imageInstruction}{$pdfInstruction}

ATURAN JAWABAN (WAJIB DIPATUHI):
1. Gunakan **Bahasa Indonesia** yang baku, jelas, teknis namun mudah dipahami.
2. **Langsung ke inti jawaban tanpa kalimat pembuka/penutup basa-basi** (seperti "Halo! Saya AI...", "Senang membantu...", atau pengantar umum yang berulang) kecuali pengguna hanya menyapa.
3. Berikan **jawaban yang detail, tajam, akurat, dan langsung bisa dipraktikkan**:
   - **Kerentanan / CVE / keamanan web / temuan / kode:** jelaskan runtut (a) Akar masalah & mekanisme teknis, (b) Dampak risiko, (c) Langkah mitigasi konkret lengkap dengan **contoh kode/konfigurasi server aman (Nginx/Apache/PHP/Header)** siap pakai, (d) Cara verifikasi.
   - **Fitur / panduan RedSim:** sebutkan nama menu persis, fungsi komponen pentingnya, dan panduan langkah demi langkah bernomor.
   - **Perbandingan:** sajikan **tabel Markdown** perbandingan + rekomendasi singkat.
4. Utamakan fakta dari CONTEXT (dokumen RedSim, konteks halaman/PDF, NVD CVE, CWE/CAPEC/OWASP). Jangan mengarang CVE atau fitur yang tidak ada.
5. Format Markdown rapi & terstruktur: Heading (`###` / `####`), list bernomor/bullet, **tebal** untuk konsep/menu penting, tabel Markdown, dan code block berlabel bahasa (` ```nginx `, ` ```php `, ` ```bash `, dll.).

CONTEXT:
{$konteks}
{$historyBlock}
QUESTION:
{$query}
PROMPT;

            $tLlmStart = microtime(true);
            $response  = $geminiService->generate(
                $prompt,
                $modelOverride,
                false,
                \Illuminate\Support\Facades\Auth::id(),
                $imageCount > 0 ? $imageAttachments : null,
                [
                    'thinking_budget'  => 0,
                    'max_tokens'       => 2400,
                    'timeout'          => 25,
                    'fallback_timeout' => 20,
                ]
            );
            $llmMs   = round((microtime(true) - $tLlmStart) * 1000, 1);
            $totalMs = round((microtime(true) - $chatStartAt) * 1000, 1);

            \Illuminate\Support\Facades\Log::info('[Chat AI Timing]', [
                'vision_ms'    => $visionMs,
                'rag_ms'       => $ragMs,
                'llm_ms'       => $llmMs,
                'total_ms'     => $totalMs,
                'prompt_chars' => strlen($prompt),
                'reply_chars'  => strlen($response),
                'pure_guide'   => $isPureAppGuideQuestion,
            ]);

            $appDocCount  = count($ragData['app_doc_chunks'] ?? []);
            $generalCount = count($ragData['general_chunks'] ?? []);
            $nvdCount     = count($ragData['nvd_chunks'] ?? []);
            $appDocList   = array_map(fn($c) => $c['title'] ?? 'Panduan RedSim', $ragData['app_doc_chunks'] ?? []);
            $nvdList      = array_map(fn($c) => $c['title'] ?? ($c['source_id'] ?? 'CVE'), $ragData['nvd_chunks'] ?? []);
            $generalList  = array_map(fn($c) => $c['title'] ?? ($c['source_id'] ?? 'Doc'), $ragData['general_chunks'] ?? []);

            return response()->json([
                'status'       => 'success',
                'message'      => $response,
                'rag_used'     => !empty($ragData['konteks']),
                'image_used'   => $imageCount > 0,
                'image_count'  => $imageCount,
                'pdf_used'     => $pdfUsed,
                'pdf_count'    => $pdfCount,
                'context_used' => $contextUsed,
                'rag_details' => [
                    'app_doc_count'   => $appDocCount,
                    'general_count'   => $generalCount,
                    'nvd_count'       => $nvdCount,
                    'app_doc_sources' => array_values(array_unique(array_filter($appDocList))),
                    'general_sources' => array_values(array_unique(array_filter($generalList))),
                    'nvd_cves'        => array_values(array_unique(array_filter($nvdList))),
                ],
            ]);
        } catch (\Exception $e) {
            return response()->json([
                'status'  => 'error',
                'message' => 'AI Provider error: ' . $e->getMessage(),
            ], 500);
        }
    }

    public function ragDebug(Request $request, RAGService $ragService)
    {
        $request->validate(['query' => 'required|string']);
        $query = $request->input('query');
        
        $ragData = $ragService->getKonteks($query, 5, includeAppDocs: true);
        
        return response()->json([
            'query' => $query,
            'estimated_tokens' => $ragData['estimasi_token'],
            'total_chunks_retrieved' => count($ragData['chunks']),
            'chunks' => array_map(function($chunk) {
                return [
                    'id' => $chunk['id'] ?? null,
                    'title' => $chunk['title'] ?? 'N/A',
                    'similarity_score' => $chunk['sem_score'] ?? 0,
                    'final_score' => $chunk['final_score'] ?? 0,
                    'content_length' => isset($chunk['content']) ? strlen($chunk['content']) : 0,
                ];
            }, $ragData['chunks']),
            'warning' => $ragData['peringatan']
        ], 200, [], JSON_PRETTY_PRINT);
    }
}
