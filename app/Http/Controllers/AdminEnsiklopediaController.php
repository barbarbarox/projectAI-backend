<?php

namespace App\Http\Controllers;

use App\Models\EnsiklopediaMateri;
use App\Services\GeminiService;
use App\Services\RAGService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Http;

class AdminEnsiklopediaController extends Controller
{
    public function index(Request $request)
    {
        EnsiklopediaMateri::seedDefaultsIfEmpty();

        $query = EnsiklopediaMateri::query();

        if ($request->filled('q')) {
            $q = trim($request->q);
            $query->where(function ($sub) use ($q) {
                $sub->where('judul', 'ilike', "%{$q}%")
                    ->orWhere('ringkasan', 'ilike', "%{$q}%")
                    ->orWhere('konten_penjelasan', 'ilike', "%{$q}%");
            });
        }

        if ($request->filled('kategori') && array_key_exists($request->kategori, EnsiklopediaMateri::KATEGORI_LIST)) {
            $query->where('kategori', $request->kategori);
        }

        if ($request->filled('tingkat') && array_key_exists($request->tingkat, EnsiklopediaMateri::TINGKAT_LIST)) {
            $query->where('tingkat', $request->tingkat);
        }

        $materiList = $query->orderByDesc('created_at')->paginate(15)->withQueryString();

        $allStats = EnsiklopediaMateri::select('id', 'kategori', 'is_aktif', 'rag_sources')->get();
        $stats = [
            'total'    => $allStats->count(),
            'aktif'    => $allStats->where('is_aktif', true)->count(),
            'rag'      => $allStats->filter(fn($m) => !empty($m->rag_sources))->count(),
            'kategori' => $allStats->pluck('kategori')->unique()->count(),
        ];

        return view('admin.ensiklopedia.index', compact('materiList', 'stats'));
    }

    public function create()
    {
        EnsiklopediaMateri::seedDefaultsIfEmpty();
        return view('admin.ensiklopedia.create');
    }

    public function store(Request $request)
    {
        $validated = $this->validatePayload($request);
        $validated['slug'] = EnsiklopediaMateri::generateUniqueSlug($validated['judul']);
        $validated['created_by'] = auth()->id();

        $materi = EnsiklopediaMateri::create($validated);

        if ($request->wantsJson()) {
            return response()->json([
                'status'   => 'success',
                'message'  => 'Materi ensiklopedia berhasil disimpan dan dipublikasikan.',
                'redirect' => route('admin.ensiklopedia.index'),
                'materi'   => $materi,
            ]);
        }

        return redirect()->route('admin.ensiklopedia.index')
            ->with('success', 'Materi "' . $materi->judul . '" berhasil ditambahkan ke Ensiklopedia.');
    }

    public function edit(EnsiklopediaMateri $materi)
    {
        return view('admin.ensiklopedia.edit', compact('materi'));
    }

    public function update(Request $request, EnsiklopediaMateri $materi)
    {
        $validated = $this->validatePayload($request);

        if ($materi->judul !== $validated['judul']) {
            $validated['slug'] = EnsiklopediaMateri::generateUniqueSlug($validated['judul'], $materi->id);
        }

        $materi->update($validated);

        return redirect()->route('admin.ensiklopedia.index')
            ->with('success', 'Materi "' . $materi->judul . '" berhasil diperbarui.');
    }

    public function toggleStatus(EnsiklopediaMateri $materi)
    {
        $materi->update(['is_aktif' => !$materi->is_aktif]);

        $statusLabel = $materi->is_aktif ? 'diaktifkan' : 'dinonaktifkan';
        return back()->with('success', "Materi \"{$materi->judul}\" berhasil {$statusLabel}.");
    }

    public function destroy(EnsiklopediaMateri $materi)
    {
        $judul = $materi->judul;
        $materi->delete();

        return redirect()->route('admin.ensiklopedia.index')
            ->with('success', "Materi \"{$judul}\" berhasil dihapus.");
    }

    /**
     * Pick a curated cybersecurity topic not yet covered in the encyclopedia.
     */
    public function randomTopik(Request $request)
    {
        $pool = [
            'kerentanan_web' => [
                'Insecure Direct Object References (IDOR) & Broken Object Level Authorization (BOLA)',
                'Local File Inclusion (LFI) & Path Traversal Attack (CWE-22)',
                'XML External Entity (XXE) Injection pada Parser XML',
                'OS Command Injection & Remote Code Execution (CWE-78)',
                'Cross-Site Request Forgery (CSRF) & Mitigasi SameSite Cookie + Anti-CSRF Token',
                'Insecure Deserialization pada Aplikasi PHP, Python, dan Java',
                'Server-Side Template Injection (SSTI) pada Engine Blade, Twig, dan Jinja2',
                'Race Condition & Time-of-Check to Time-of-Use (TOCTOU) pada Transaksi Web',
                'Open Redirect & Penyalahgunaan Flow OAuth 2.0 / SSO',
                'Mass Assignment & Over-Posting Vulnerability pada Framework MVC',
                'GraphQL Security: Introspection Exposure, Batching Brute-Force & Deep Query DoS',
                'Unrestricted File Upload: Bypass MIME Type, Polyglot File & Eksekusi Webshell',
            ],
            'standar_framework' => [
                'CVSS v3.1 vs CVSS v4.0: Cara Menghitung Skor Keparahan Kerentanan secara Presisi',
                'NIST Cybersecurity Framework (CSF 2.0): Govern, Identify, Protect, Detect, Respond, Recover',
                'OWASP API Security Top 10 (2023): Panduan Mengamankan Endpoint REST & GraphQL',
                'ISO/IEC 27001 & Kontrol Keamanan Informasi untuk Aplikasi Web Pemerintah/Enterprise',
                'Zero Trust Architecture (NIST SP 800-207): Prinsip Never Trust, Always Verify',
                'Siklus Hidup SSDLC (Secure Software Development Lifecycle) & DevSecOps Pipeline',
            ],
            'kriptografi' => [
                'Enkripsi Simetris vs Asimetris: AES-256-GCM, RSA, dan Elliptic Curve Cryptography (ECC)',
                'Transport Layer Security (TLS 1.3): Handshake, Perfect Forward Secrecy & HSTS Preload',
                'OAuth 2.0, PKCE & OpenID Connect (OIDC): Arsitektur Single Sign-On yang Aman',
                'Padding Oracle Attack & Bahaya Mode Enkripsi AES-ECB / AES-CBC Tanpa HMAC',
                'Manajemen Rahasia Aplikasi (Secrets Management): Rotasi API Key, KMS & Proteksi File .env',
                'Multi-Factor Authentication (MFA), TOTP & Passkeys (WebAuthn / FIDO2)',
            ],
            'mitre_redteam' => [
                'Attack Surface Management (ASM): Subdomain Enumeration, Certificate Transparency & OSINT',
                'Subdomain Takeover & Dangling DNS Record: Deteksi dan Mitigasi Aset Cloud',
                'Privilege Escalation di Linux: SUID Binary, Cronjob Misconfiguration & Kernel Exploit',
                'Lateral Movement & Credential Dumping dalam Matriks MITRE ATT&CK',
                'Web Shell Persistence (MITRE T1505.003): Cara Kerja, Obfuskasi & Teknik Deteksi',
                'Command and Control (C2) & DNS Tunneling: Bagaimana Malware Berkomunikasi Keluar',
            ],
            'jaringan_protokol' => [
                'Keamanan DNS: DNS Spoofing, Cache Poisoning, DNSSEC & Konfigurasi SPF/DKIM/DMARC',
                'Web Application Firewall (WAF): Aturan OWASP Core Rule Set (CRS) & Teknik Bypass',
                'DDoS Mitigation: SYN Flood, HTTP Layer-7 Flood & Strategi Rate Limiting',
                'Keamanan Container & Docker: Rootless Container, Socket Exposure & Image Hardening',
                'CORS (Cross-Origin Resource Sharing) Misconfiguration: Bahaya Access-Control-Allow-Origin Wildcard',
                'Reverse Proxy Hardening: HTTP Request Smuggling & Hop-by-Hop Header Abuse',
            ],
            'dfir_soc' => [
                'Digital Forensics & Incident Response (DFIR): 6 Tahap Penanganan Insiden Siber (PICERL)',
                'Analisis Log Web Server (Nginx/Apache): Mendeteksi Pola Scanning, SQLi, dan Brute Force',
                'Ransomware Readiness & Strategi Backup 3-2-1-1-0 untuk Pemulihan Bencana',
                'Threat Intelligence & Indicators of Compromise (IoC): Pyramid of Pain (Hash, IP, Domain, TTP)',
                'Deteksi Phishing & Typosquatting Domain: Analisis Homograph, Whois & Reputasi Threat Feed',
                'Manajemen Tiket Insiden SOC: Triage, Eskalasi Severity, SLA Remediasi & Post-Mortem',
            ],
        ];

        $kategori = $request->query('kategori');
        if ($kategori && isset($pool[$kategori])) {
            $candidates = $pool[$kategori];
        } else {
            $candidates = array_merge(...array_values($pool));
        }

        $existingTitles = EnsiklopediaMateri::pluck('judul')
            ->map(fn($t) => mb_strtolower($t))
            ->toArray();

        $available = array_values(array_filter($candidates, function ($topic) use ($existingTitles) {
            $prefix = mb_strtolower( trim(explode(':', $topic)[0]) );
            foreach ($existingTitles as $existing) {
                if (str_contains($existing, $prefix)) {
                    return false;
                }
            }
            return true;
        }));

        $list = !empty($available) ? $available : $candidates;
        $picked = $list[array_rand($list)];

        return response()->json([
            'status' => 'success',
            'topik'  => $picked,
        ]);
    }

    /**
     * Generate rich encyclopedia material grounded on the Pinecone RAG dataset.
     */
    public function generateAi(Request $request, RAGService $rag, GeminiService $gemini)
    {
        $request->validate([
            'topik'         => 'required|string|max:255',
            'kategori'      => 'required|string',
            'tingkat'       => 'required|in:dasar,menengah,lanjut',
            'use_rag'       => 'nullable|in:ya,tidak',
            'sertakan_kode' => 'nullable|in:ya,tidak',
            'bahasa_kode'   => 'nullable|string|max:40',
        ]);

        $topik        = trim($request->input('topik'));
        $kategori     = $request->input('kategori', 'kerentanan_web');
        $kategoriNama = EnsiklopediaMateri::KATEGORI_LIST[$kategori] ?? $kategori;
        $tingkat      = $request->input('tingkat', 'menengah');
        $useRag       = $request->input('use_rag', 'ya') === 'ya';
        $sertakanKode = $request->input('sertakan_kode', 'ya') === 'ya';
        $bahasaKode   = $request->input('bahasa_kode', 'php');

        $konteksRag = '';
        $ragSourceList = [];

        if ($useRag) {
            try {
                $includeNvd = (bool) preg_match('/\b(cve|nvd|kev|cvss|exploit|patch)\b/i', $topik);
                $queryRag   = "cybersecurity encyclopedia {$topik} {$kategoriNama} CWE OWASP CAPEC MITRE vulnerability mechanism mitigation";
                $ragRes     = $rag->getKonteks($queryRag, 6, null, $includeNvd, false);
                $konteksRag = $ragRes['konteks'] ?? '';

                // Jika topik berkaitan dengan fitur internal RedSim, tambahkan juga dari index redsim-self-knowlage
                if (preg_match('/\b(redsim|monitor aktif|defacement|pemindai url|hub temuan|red team lab|threat hunt|cve intelligence)\b/i', $topik)) {
                    $redsimCtx = $rag->getRedSimDocsKonteks($topik, 4);
                    if ($redsimCtx !== '') {
                        $konteksRag = trim($konteksRag . "\n\n" . $redsimCtx);
                    }
                }

                // Extract readable RAG source labels from the context header lines
                if ($konteksRag !== '') {
                    preg_match_all('/\[Referensi #\d+[^\]]*\]\n([^\n]+)/u', $konteksRag, $matches);
                    if (!empty($matches[1])) {
                        foreach ($matches[1] as $line) {
                            $clean = trim(preg_replace('/^(Sumber|Judul|Topik|ID)\s*:\s*/iu', '', $line));
                            if ($clean !== '' && mb_strlen($clean) <= 110) {
                                $ragSourceList[] = $clean;
                            }
                        }
                    }
                    if (empty($ragSourceList)) {
                        $ragSourceList[] = 'Pinecone RAG Cybersecurity Dataset (OWASP / CWE / CAPEC)';
                    }
                    $ragSourceList = array_values(array_unique(array_slice($ragSourceList, 0, 5)));
                }
            } catch (\Throwable $e) {
                $konteksRag = '';
            }
        }

        $ragInstruction = '';
        if ($useRag && $konteksRag !== '') {
            $ragInstruction = "\n=== REFERENSI DATASET RAG REDSIM (GUNAKAN SEBAGAI DASAR FAKTA & STANDAR TEKNIS) ===\n"
                . substr($konteksRag, 0, 4500)
                . "\n=== AKHIR REFERENSI DATASET RAG ===\n";
        }

        $tingkatDesc = match ($tingkat) {
            'dasar'  => 'Tingkat Dasar (ramah pemula/mahasiswa: jelaskan istilah teknis dengan bahasa yang mudah dipahami, disertai analogi singkat dan contoh nyata).',
            'lanjut' => 'Tingkat Lanjut (mendalam untuk pentester & analis SOC: bahas mekanisme internal, teknik bypass umum, indikator deteksi log/SIEM, dan hardening tingkat arsitektur).',
            default  => 'Tingkat Menengah (seimbang antara konsep fundamental, mekanisme eksploitasi teknis, dampak keamanan, dan langkah remediasi praktis).',
        };

        $kodeInstruction = $sertakanKode
            ? "Sertakan contoh kode yang realistis dan edukatif dalam bahasa `{$bahasaKode}` pada field `contoh_kode_rentan` (menunjukkan letak kesalahan/celah atau pola serangan) dan `contoh_kode_aman` (menunjukkan implementasi perbaikan/remediasi yang benar dan aman)."
            : "Kosongkan field `contoh_kode_rentan` dan `contoh_kode_aman` dengan nilai null.";

        $prompt = <<<PROMPT
Anda adalah Penulis Utama Ensiklopedia Keamanan Siber pada platform RedSim.
Tugas Anda adalah menyusun 1 artikel materi ensiklopedia keamanan siber yang akurat, komprehensif, terstruktur rapi, dan mudah dipelajari dalam Bahasa Indonesia.

Topik Materi: "{$topik}"
Kategori: "{$kategoriNama}" (kode: "{$kategori}")
Kedalaman Materi: {$tingkatDesc}
{$ragInstruction}
{$kodeInstruction}

ATURAN FORMAT KONTEN:
1. Field `konten_penjelasan` WAJIB menggunakan sub-judul Markdown `### ` yang terdiri dari minimal 3 bagian:
   - `### Konsep Dasar & Pengertian`
   - `### Mekanisme Teknis & Cara Kerja`
   - `### Dampak Risiko & Skenario di Dunia Nyata`
   Gunakan poin bullet (`- `) atau penomoran (`1. `), serta **teks tebal** untuk istilah penting agar nyaman dibaca.
2. Field `langkah_mitigasi` berupa array berisi 4 hingga 5 langkah pencegahan/remediasi konkret yang dapat langsung diterapkan developer atau tim keamanan.
3. Field `referensi_standar` berupa array berisi 3 hingga 5 kode standar terkait (contoh: `["CWE-89", "OWASP A03:2021", "CAPEC-66", "MITRE T1190"]`).
4. Field `poin_kunci` berupa array berisi 3 hingga 4 rangkuman inti (key takeaways) yang padat dan mudah diingat.

Kembalikan HANYA format JSON valid (tanpa markdown ```json dan tanpa teks pengantar) dengan struktur persis berikut:
{
  "judul": "Judul Materi yang Jelas, Teknis, dan Informatif",
  "kategori": "{$kategori}",
  "tingkat": "{$tingkat}",
  "ringkasan": "Ringkasan 1-2 kalimat padat yang menjelaskan inti materi dan signifikansi keamanannya.",
  "konten_penjelasan": "### Konsep Dasar & Pengertian\\nPenjelasan lengkap...\\n\\n### Mekanisme Teknis & Cara Kerja\\nPenjelasan teknis...\\n\\n### Dampak Risiko & Skenario di Dunia Nyata\\nPenjelasan dampak...",
  "contoh_kode_rentan": "Contoh kode/konfigurasi rentan atau null",
  "contoh_kode_aman": "Contoh kode/konfigurasi aman atau null",
  "bahasa_kode": "{$bahasaKode}",
  "langkah_mitigasi": [
    "Langkah mitigasi 1...",
    "Langkah mitigasi 2...",
    "Langkah mitigasi 3...",
    "Langkah mitigasi 4..."
  ],
  "referensi_standar": ["CWE-XXX", "OWASP AXX:2021", "MITRE TXXXX"],
  "poin_kunci": [
    "Poin kunci 1...",
    "Poin kunci 2...",
    "Poin kunci 3..."
  ],
  "estimasi_baca": 6
}
PROMPT;

        $userConfig = \App\Models\UserAiConfig::getActiveForUser(auth()->id());
        if (!$userConfig || empty($userConfig->getActiveKey())) {
            return response()->json([
                'status'    => 'error',
                'setup_url' => route('profile.ai'),
                'message'   => 'Model AI pribadi Anda belum diatur. Silakan atur API Key atau akun AI Anda di halaman Model AI (/profil/ai) terlebih dahulu.',
            ], 422);
        }

        try {
            $rawText = $gemini->generate($prompt, null, false, auth()->id());

            if (empty($rawText)) {
                return response()->json([
                    'status'  => 'error',
                    'message' => 'Layanan AI tidak mengembalikan respons. Periksa konfigurasi Model AI Anda di halaman Model AI (/profil/ai).',
                ], 500);
            }

            $parsed = $this->extractJsonObject($rawText);
            if (!$parsed || empty($parsed['judul']) || empty($parsed['konten_penjelasan'])) {
                return response()->json([
                    'status'  => 'error',
                    'message' => 'Format respons AI tidak valid. Silakan klik Generate sekali lagi.',
                ], 422);
            }

            if ($useRag && empty($ragSourceList)) {
                $ragSourceList = ['Dataset RAG Keamanan Siber RedSim (OWASP / CWE / MITRE)'];
            }

            $parsed['kategori']          = $kategori;
            $parsed['tingkat']           = $tingkat;
            $parsed['bahasa_kode']       = $parsed['bahasa_kode'] ?? $bahasaKode;
            $parsed['estimasi_baca']     = max(2, min(25, (int) ($parsed['estimasi_baca'] ?? 6)));
            $parsed['langkah_mitigasi']  = is_array($parsed['langkah_mitigasi'] ?? null) ? array_values($parsed['langkah_mitigasi']) : [];
            $parsed['referensi_standar'] = is_array($parsed['referensi_standar'] ?? null) ? array_values($parsed['referensi_standar']) : [];
            $parsed['poin_kunci']        = is_array($parsed['poin_kunci'] ?? null) ? array_values($parsed['poin_kunci']) : [];
            $parsed['rag_sources']       = $useRag ? $ragSourceList : [];

            return response()->json([
                'status'   => 'success',
                'data'     => $parsed,
                'rag_used' => $useRag && !empty($ragSourceList),
            ]);
        } catch (\Throwable $e) {
            return response()->json([
                'status'  => 'error',
                'message' => 'Gagal men-generate materi: ' . $e->getMessage(),
            ], 500);
        }
    }

    private function validatePayload(Request $request): array
    {
        $data = $request->validate([
            'judul'              => 'required|string|max:255',
            'kategori'           => 'required|string|max:80',
            'tingkat'            => 'required|in:dasar,menengah,lanjut',
            'ringkasan'          => 'required|string|max:1000',
            'konten_penjelasan'  => 'required|string',
            'contoh_kode_rentan' => 'nullable|string',
            'contoh_kode_aman'   => 'nullable|string',
            'bahasa_kode'        => 'nullable|string|max:40',
            'langkah_mitigasi'   => 'nullable',
            'referensi_standar'  => 'nullable',
            'poin_kunci'         => 'nullable',
            'estimasi_baca'      => 'nullable|integer|min:1|max:60',
            'rag_sources'        => 'nullable',
            'is_aktif'           => 'nullable',
        ]);

        $data['langkah_mitigasi']  = $this->normalizeJsonArrayField($request->input('langkah_mitigasi'));
        $data['referensi_standar'] = $this->normalizeJsonArrayField($request->input('referensi_standar'));
        $data['poin_kunci']        = $this->normalizeJsonArrayField($request->input('poin_kunci'));
        $data['rag_sources']       = $this->normalizeJsonArrayField($request->input('rag_sources'));
        $data['estimasi_baca']     = (int) ($data['estimasi_baca'] ?? 5);
        $data['is_aktif']          = $request->boolean('is_aktif', true);

        return $data;
    }

    private function normalizeJsonArrayField(mixed $value): array
    {
        if (is_array($value)) {
            return array_values(array_filter(array_map('trim', $value), fn($v) => $v !== ''));
        }

        if (is_string($value) && trim($value) !== '') {
            $decoded = json_decode($value, true);
            if (is_array($decoded)) {
                return array_values(array_filter(array_map('trim', $decoded), fn($v) => $v !== ''));
            }
            // Fallback: newline or comma separated
            $lines = preg_split('/\r\n|\r|\n/', $value);
            return array_values(array_filter(array_map('trim', $lines), fn($v) => $v !== ''));
        }

        return [];
    }

    private function extractJsonObject(string $raw): ?array
    {
        $clean = trim(preg_replace('/```json\s*|```/i', '', $raw));
        $decoded = json_decode($clean, true);
        if (is_array($decoded)) {
            return $decoded;
        }

        $firstBrace = strpos($clean, '{');
        $lastBrace  = strrpos($clean, '}');
        if ($firstBrace !== false && $lastBrace !== false && $lastBrace > $firstBrace) {
            $sub = substr($clean, $firstBrace, $lastBrace - $firstBrace + 1);
            $decoded = json_decode($sub, true);
            if (is_array($decoded)) {
                return $decoded;
            }
        }

        return null;
    }
}
