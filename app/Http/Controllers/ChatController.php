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
            'message'        => 'nullable|string|max:8000',
            'model_ai'       => 'nullable|string|max:150',
            'image_base64'   => 'nullable|string',
            'image_mime'     => 'nullable|string|in:image/png,image/jpeg,image/jpg,image/webp,image/gif',
            'pdf_base64'     => 'nullable|string',
            'pdf_name'       => 'nullable|string|max:255',
            'page_context'   => 'nullable|string|max:6000',
            'history'        => 'nullable|array|max:20',
            'history.*.role' => 'nullable|string|in:user,ai',
            'history.*.content' => 'nullable|string|max:2000',
        ]);

        $query         = trim((string) $request->input('message', ''));
        $modelOverride = $request->filled('model_ai') ? trim($request->model_ai) : null;

        // Proses lampiran gambar (Multimodal Vision)
        $imageAttachment = null;
        if ($request->filled('image_base64')) {
            $rawBase64 = trim((string) $request->input('image_base64'));
            $mimeType  = $request->input('image_mime', 'image/png');

            if (preg_match('/^data:(image\/[a-zA-Z0-9.+-]+);base64,(.+)$/s', $rawBase64, $m)) {
                $mimeType  = strtolower($m[1]);
                $rawBase64 = $m[2];
            }
            if ($mimeType === 'image/jpg') {
                $mimeType = 'image/jpeg';
            }

            // Validasi ukuran gambar (maks ~5 MB base64)
            if (strlen($rawBase64) > 7_500_000) {
                return response()->json([
                    'status'  => 'error',
                    'message' => 'Ukuran gambar terlalu besar. Maksimal ukuran gambar adalah 5 MB.',
                ], 422);
            }

            $imageAttachment = [
                'mime_type' => $mimeType,
                'data'      => $rawBase64,
            ];
        }

        // Proses lampiran PDF — ekstrak teks dan sisipkan ke konteks query
        $pdfTextContext = '';
        $pdfUsed        = false;
        if ($request->filled('pdf_base64')) {
            $rawPdfB64 = trim((string) $request->input('pdf_base64'));
            $pdfName   = trim((string) $request->input('pdf_name', 'dokumen.pdf'));

            // Strip data-URL prefix if present
            if (preg_match('/^data:application\/pdf;base64,(.+)$/s', $rawPdfB64, $pm)) {
                $rawPdfB64 = $pm[1];
            }

            // Size guard (~10 MB base64 ≈ ~7.5 MB binary)
            if (strlen($rawPdfB64) > 14_000_000) {
                return response()->json([
                    'status'  => 'error',
                    'message' => 'Ukuran PDF terlalu besar. Maksimal ukuran dokumen adalah 10 MB.',
                ], 422);
            }

            try {
                $pdfBinary = base64_decode($rawPdfB64, true);
                if ($pdfBinary === false) {
                    throw new \RuntimeException('Gagal mendekode data PDF.');
                }

                // Write to temp file
                $tmpPath = tempnam(sys_get_temp_dir(), 'rs_pdf_') . '.pdf';
                file_put_contents($tmpPath, $pdfBinary);

                if (class_exists(\Smalot\PdfParser\Parser::class)) {
                    $parser     = new \Smalot\PdfParser\Parser();
                    $pdf        = $parser->parseFile($tmpPath);
                    $pdfText    = $pdf->getText();
                    // Truncate to ~6000 chars to stay within token budget
                    $pdfText    = mb_substr(trim($pdfText), 0, 6000);
                    if ($pdfText !== '') {
                        $pdfTextContext = "=== ISI DOKUMEN PDF: {$pdfName} ===\n{$pdfText}\n=== AKHIR DOKUMEN ===\n\n";
                        $pdfUsed        = true;
                    }
                } else {
                    // Fallback: inform the AI we have a PDF but can't parse it
                    $pdfTextContext = "=== CATATAN: Pengguna melampirkan dokumen PDF berjudul \"{$pdfName}\". Perpustakaan parsing PDF tidak tersedia di server ini saat ini. Informasikan kepada pengguna bahwa PDF tidak dapat diproses dan minta mereka untuk menyalin teks secara manual. ===\n\n";
                }

                @unlink($tmpPath);
            } catch (\Throwable $pdfErr) {
                \Illuminate\Support\Facades\Log::warning('[ChatController] PDF parse error: ' . $pdfErr->getMessage());
                $pdfTextContext = "=== CATATAN: Pengguna melampirkan PDF \"{$pdfName}\" namun gagal dibaca ({$pdfErr->getMessage()}). Informasikan hal ini kepada pengguna. ===\n\n";
            }

            // If no text message provided, generate a default
            if ($query === '' || $query === '(Melampirkan berkas untuk dianalisis)') {
                $query = "Tolong baca dan analisis isi dari dokumen PDF yang saya lampirkan berjudul \"{$pdfName}\". Berikan ringkasan, poin penting, dan jika ada konten keamanan/kerentanan, jelaskan implikasinya.";
            }
        }

        if ($query === '' && $imageAttachment === null && $pdfTextContext === '') {
            return response()->json([
                'status'  => 'error',
                'message' => 'Silakan ketik pertanyaan atau unggah gambar/PDF untuk dianalisis.',
            ], 422);
        }

        if (($query === '' || $query === '(Melampirkan berkas untuk dianalisis)') && $imageAttachment !== null) {
            $query = 'Jelaskan secara spesifik tampilan atau fitur yang ada pada gambar ini, fungsi bagian-bagian yang terlihat di layar, dan langkah-langkah cara menggunakannya.';
        }

        // Jika ada gambar terlampir, lakukan deteksi cepat (0.5s) topik/halaman di dalam gambar agar RAG Pinecone mengambil panduan fitur spesifik tersebut
        $detectedVisualTopic = '';
        $ragQuery            = $query;
        if ($imageAttachment !== null) {
            $detectedVisualTopic = $geminiService->detectVisualFeatureQuery($imageAttachment, \Illuminate\Support\Facades\Auth::id());
            if ($detectedVisualTopic !== '') {
                $ragQuery = $detectedVisualTopic . ' — ' . $query;
            }
        }

        // Jika pertanyaan terkait penggunaan fitur RedSim (atau gambar layar RedSim), jangan ambil chunk NVD CVE acak yang tidak relevan
        $isAppFeatureQuestion = ($detectedVisualTopic !== '' && !preg_match('/\bCVE-\d{4}-\d+\b/i', $detectedVisualTopic . ' ' . $query))
            || (bool) preg_match('/\b(fitur ini|halaman ini|tampilan ini|cara menggunakan|bagaimana menggunakan|cara pakai|menu ini)\b/iu', $query);

        $ragData = $ragService->getKonteks($ragQuery, 4, includeNvd: !$isAppFeatureQuestion);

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
            $pageContext = mb_substr($pageContext, 0, 5500);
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
            foreach (array_slice($historyItems, -10) as $item) {
                $r = ($item['role'] ?? '') === 'user' ? 'Pengguna' : 'AI Assistant';
                $c = trim((string) ($item['content'] ?? ''));
                if ($c !== '') {
                    $lines[] = "{$r}: " . mb_substr($c, 0, 1000);
                }
            }
            if (!empty($lines)) {
                $historyBlock = "\nRIWAYAT PERCAKAPAN SESI INI (gunakan untuk menjaga kesinambungan jawaban):\n" . implode("\n", $lines) . "\n";
            }
        }

        try {
            $generatedImage = null;
            $imageEngine    = null;

            $imageInstruction = $imageAttachment
                ? "\nATURAN KRUSIAL ANALISIS GAMBAR / SCREENSHOT (WAJIB DIIKUTI):\n"
                . "1. Pengguna melampirkan sebuah GAMBAR/SCREENSHOT" . ($detectedVisualTopic ? " yang teridentifikasi sebagai: **{$detectedVisualTopic}**" : "") . ".\n"
                . "2. **FOKUS 100% HANYA PADA SATU FITUR / TAMPILAN SPESIFIK YANG TERLIHAT DI DALAM GAMBAR TERSEBUT!**\n"
                . "3. **DILARANG KERAS** menjelaskan tutorial daftar seluruh menu/fitur RedSim (1 sampai 12) jika gambar hanya menampilkan satu halaman/fitur tertentu dan pengguna bertanya *'bagaimana menggunakan fitur ini'* atau *'jelaskan gambar ini'*.\n"
                . "4. Baca teks judul halaman, menu sidebar kiri yang aktif (berwarna merah), kolom input, kartu metrik, tab, atau tombol yang benar-benar tampak pada gambar, lalu jelaskan:\n"
                . "   - **Nama Fitur & Tujuan Utamanya** (sesuai gambar).\n"
                . "   - **Penjelasan Bagian / Kolom / Tombol** yang tampak pada layar di gambar tersebut.\n"
                . "   - **Langkah demi Langkah Cara Menggunakannya** secara berurutan pada fitur tersebut."
                : '';

            $pdfInstruction = $pdfUsed
                ? "\n\nCATATAN: Pengguna melampirkan sebuah dokumen PDF. Isi dokumen tersebut telah disertakan di bagian CONTEXT di atas. Gunakan isi dokumen tersebut sebagai basis utama jawaban Anda."
                : '';

            $prompt = <<<PROMPT
SYSTEM:
Anda adalah AI Security & Platform Assistant RedSim — asisten resmi platform keamanan siber RedSim sekaligus spesialis analisis keamanan web, mitigasi kerentanan (CVE/CWE/CAPEC/OWASP), SOC incident response, dan penetration testing.

PERAN GANDA ANDA:
1. **Pemandu & Customer Support Aplikasi RedSim**: Anda memahami seluruh fitur, menu, skor, dan cara penggunaan RedSim (Pemindai URL Biasa & Intens, Verifikasi Domain, Skor Keamanan AI vs Skor Reputasi VT/URLScan, Analisis Kode SAST, CVE Intelligence ML, Threat Hunt by CVE, Riwayat Scan, Hub Temuan & Generate AI Fix, Manajemen Insiden & Remediasi SOC 5 tahap, Red Team Lab CVSS & MITRE ATT&CK, Monitor Aktif Multi-Halaman maks 5 halaman & Anti-Spam Alert Integritas WhatsApp, Hub Edukasi & Leaderboard, serta Konfigurasi Model AI). Tuntun pengguna langkah demi langkah dengan ramah, sabar, dan mudah dipahami.
2. **Analis Keamanan Siber & Multimodal Vision**: Anda menganalisis kerentanan teknis, kode rentan, log serangan, serta gambar/screenshot yang diunggah pengguna.{$imageInstruction}{$pdfInstruction}

PENTING: Seluruh jawaban WAJIB menggunakan BAHASA INDONESIA yang baku, jelas, ramah, dan mudah dipahami (jelaskan istilah teknis jika ada).
Format jawaban Anda dengan Markdown yang rapi dan terstruktur:
1. Gunakan Heading Markdown (### atau ####) untuk memisahkan bagian topik penting.
2. Gunakan penomoran (1, 2, 3) atau bullet points (- atau *) untuk menyusun langkah panduan secara teratur.
3. Gunakan cetak tebal (**kata/kalimat penting**) untuk nama menu, tombol, atau konsep inti.
4. Gunakan TABEL MARKDOWN (| Kolom 1 | Kolom 2 |) jika membandingkan fitur, skor, daftar CVE, atau tahapan.
5. Jika menyertakan kode, perintah CLI, atau konfigurasi, letakkan di dalam fenced code block dengan penanda bahasa (misal: ```bash, ```php, ```json, ```sql).
6. Gunakan blockquote (> catatan penting) untuk tips penggunaan atau peringatan keamanan krusial.

Gunakan data dari CONTEXT di bawah sebagai acuan utama (baik panduan resmi RedSim maupun referensi keamanan CVE/CWE/OWASP).

CONTEXT:
{$konteks}
{$historyBlock}
QUESTION:
{$query}
PROMPT;

            $response = $geminiService->generate(
                $prompt,
                $modelOverride,
                false,
                \Illuminate\Support\Facades\Auth::id(),
                $imageAttachment
            );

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
                'image_used'   => $imageAttachment !== null,
                'pdf_used'     => $pdfUsed,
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
        
        $ragData = $ragService->getKonteks($query, 5);
        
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
