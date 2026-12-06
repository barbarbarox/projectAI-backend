<?php

namespace App\Services;

use App\Models\Scan;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Log;

/**
 * ThreatHuntService
 *
 * Mesin Threat Hunting berbasis NVD NIST API v2.0, Pinecone NVD RAG, dan Ensemble ML.
 * Menghubungkan intelijen kerentanan CVE resmi (real-time NVD API + CPE + ML fallback)
 * dengan tech stack, port, dan temuan aset digital milik pengguna.
 */
class ThreatHuntService
{
    protected NVDRAGService $nvdRag;
    protected NvdApiService $nvdApi;
    protected MLPredictionService $mlService;
    protected GeminiService $geminiService;

    /**
     * Database CVE Populer / Trending untuk Quick Hunt Preset.
     */
    public const TRENDING_CVES = [
        [
            'cve_id'      => 'CVE-2024-4577',
            'title'       => 'PHP CGI Argument Injection RCE',
            'severity'    => 'CRITICAL',
            'cvss'        => 9.8,
            'component'   => 'PHP (CGI/Windows/Apache)',
            'description' => 'Kerentanan bypass validasi karakter pada PHP-CGI memungkinkan remote attacker mengeksekusi kode perintah sistem (RCE).',
            'keywords'    => ['php', 'apache', 'cgi'],
            'ports'       => [80, 443, 8080],
        ],
        [
            'cve_id'      => 'CVE-2024-6387',
            'title'       => 'OpenSSH regreSSHion Pre-Auth RCE',
            'severity'    => 'HIGH',
            'cvss'        => 8.1,
            'component'   => 'OpenSSH (Linux/glibc)',
            'description' => 'Signal handler race condition pada OpenSSH server memungkinkan penyerang tanpa autentikasi memperoleh akses root pada sistem berbasis glibc.',
            'keywords'    => ['openssh', 'ssh', 'ubuntu', 'debian', 'linux'],
            'ports'       => [22, 2222],
        ],
        [
            'cve_id'      => 'CVE-2024-34351',
            'title'       => 'Next.js Server Actions SSRF',
            'severity'    => 'HIGH',
            'cvss'        => 7.5,
            'component'   => 'Next.js / Node.js',
            'description' => 'Server Actions pada Next.js rentan terhadap Server-Side Request Forgery saat memproses header Host pada redirect internal.',
            'keywords'    => ['next.js', 'nextjs', 'node.js', 'react'],
            'ports'       => [80, 443, 3000],
        ],
        [
            'cve_id'      => 'CVE-2023-29357',
            'title'       => 'Microsoft SharePoint Pre-Auth Admin Bypass',
            'severity'    => 'CRITICAL',
            'cvss'        => 9.8,
            'component'   => 'Microsoft SharePoint / IIS',
            'description' => 'Penyerang dapat memalsukan token JWT dan melakukan bypass autentikasi menjadi Administrator pada server Microsoft SharePoint.',
            'keywords'    => ['sharepoint', 'microsoft-iis', 'iis', 'asp.net'],
            'ports'       => [80, 443, 8080],
        ],
        [
            'cve_id'      => 'CVE-2021-41773',
            'title'       => 'Apache HTTP Server Path Traversal & RCE',
            'severity'    => 'CRITICAL',
            'cvss'        => 9.8,
            'component'   => 'Apache 2.4.49 / 2.4.50',
            'description' => 'Kelemahan normalisasi path URL memungkinkan penyerang membaca file di luar web root (path traversal) atau eksekusi CGI script.',
            'keywords'    => ['apache', 'httpd'],
            'ports'       => [80, 443],
        ],
        [
            'cve_id'      => 'CVE-2024-21892',
            'title'       => 'Node.js Permission Model Bypass & Code Execution',
            'severity'    => 'HIGH',
            'cvss'        => 7.8,
            'component'   => 'Node.js',
            'description' => 'Kelemahan Permission Model pada runtime Node.js memungkinkan penyerang mengeksekusi kode tak diotorisasi via manipulasi path.',
            'keywords'    => ['node.js', 'nodejs', 'express'],
            'ports'       => [80, 443, 3000, 5000],
        ],
    ];

    /**
     * Port web generik yang hanya memperkuat skor bila komponen sudah cocok,
     * bukan menjadi indikator kerentanan tunggal.
     */
    private const GENERIC_WEB_PORTS = [80, 443, 8080, 8443];

    /**
     * Nama produk CPE yang terlalu generik bila berdiri sendiri tanpa vendor.
     */
    private const GENERIC_CPE_TOKENS = [
        'core', 'server', 'client', 'plugin', 'module', 'framework',
        'web', 'app', 'api', 'sdk', 'platform', 'system', 'enterprise',
        'software', 'edition', 'standard', 'cloud', 'service', 'tools',
    ];

    /**
     * Alias CPE product -> token teknologi yang sering muncul pada tech stack web.
     */
    private const CPE_PRODUCT_ALIASES = [
        'http_server'                  => ['apache'],
        'httpd'                        => ['apache'],
        'internet_information_services'=> ['iis', 'microsoft-iis'],
        'sharepoint_server'            => ['sharepoint'],
        'sharepoint_foundation'        => ['sharepoint'],
        'node.js'                      => ['node.js', 'nodejs'],
        'nodejs'                       => ['node.js', 'nodejs'],
        'next.js'                      => ['next.js', 'nextjs'],
        'nextjs'                       => ['next.js', 'nextjs'],
        'nuxt.js'                      => ['nuxt', 'nuxt.js'],
        'vue.js'                       => ['vue', 'vue.js'],
        'angular'                      => ['angular'],
        'spring_boot'                  => ['spring', 'spring boot'],
        'spring_framework'             => ['spring'],
        'ruby_on_rails'                => ['rails', 'ruby on rails'],
        'asp.net'                      => ['asp.net', '.net'],
        'mariadb'                      => ['mariadb', 'mysql'],
        'postgresql'                   => ['postgres', 'postgresql'],
        'openssh'                      => ['openssh', 'ssh'],
    ];

    public function __construct(
        NVDRAGService $nvdRag,
        ?NvdApiService $nvdApi = null,
        ?MLPredictionService $mlService = null,
        ?GeminiService $geminiService = null
    ) {
        $this->nvdRag        = $nvdRag;
        $this->nvdApi        = $nvdApi ?? app(NvdApiService::class);
        $this->mlService     = $mlService ?? app(MLPredictionService::class);
        $this->geminiService = $geminiService ?? app(GeminiService::class);
    }

    /**
     * Jalankan Threat Hunt mencari paparan CVE ke seluruh aset pengguna.
     */
    public function hunt(string $query, int $userId, ?string $scanId = null): array
    {
        $startTime  = microtime(true);
        $cleanQuery = trim($query);

        // 1. Resolusi intelijen ancaman (Preset / NVD API / Pinecone RAG / Tech Keyword)
        $cveInfo = $this->resolveCveIntelligence($cleanQuery);
        $cveInfo = $this->enrichWithIndonesianTranslation($cveInfo, $userId);

        // 2. Kumpulkan seluruh scan selesai milik user
        $scanQuery = Scan::where('user_id', $userId)
            ->where('status', 'selesai')
            ->latest('selesai_at');

        if ($scanId) {
            $scanQuery->where('id', $scanId);
        }

        $scans = $scanQuery->with(['subdomains', 'temuan'])->get();

        $affectedAssets = [];
        $cleanAssets    = [];
        $totalTargets   = 0;

        foreach ($scans as $scan) {
            $totalTargets++;
            $evaluation = $this->evaluateAssetAgainstCve($scan, $cveInfo);

            if ($evaluation['is_affected']) {
                $affectedAssets[] = [
                    'scan_id'           => $scan->id,
                    'target'            => $scan->target ?? $scan->nama_file,
                    'scan_date'         => $scan->selesai_at?->format('d M Y H:i'),
                    'confidence'        => $evaluation['confidence'],
                    'confidence_score'  => $evaluation['confidence_score'],
                    'matched_component' => $evaluation['matched_component'],
                    'evidence'          => $evaluation['evidence'],
                    'indicators'        => $evaluation['indicators'],
                    'subdomains_count'  => $scan->subdomains->count(),
                    'skor_keamanan'     => $scan->skor_keamanan,
                ];
            } else {
                $cleanAssets[] = [
                    'scan_id'   => $scan->id,
                    'target'    => $scan->target ?? $scan->nama_file,
                    'scan_date' => $scan->selesai_at?->format('d M Y H:i'),
                    'status'    => 'Tidak Terpengaruh',
                ];
            }
        }

        usort($affectedAssets, fn($a, $b) => $b['confidence_score'] <=> $a['confidence_score']);

        $duration = round((microtime(true) - $startTime) * 1000, 2);

        return [
            'query'           => $cleanQuery,
            'cve_info'        => $cveInfo,
            'total_scanned'   => $totalTargets,
            'affected_count'  => count($affectedAssets),
            'clean_count'     => count($cleanAssets),
            'affected_assets' => $affectedAssets,
            'clean_assets'    => $cleanAssets,
            'hunting_time_ms' => $duration,
        ];
    }

    /**
     * Dapatkan detail intelijen CVE secara presisi:
     * - Jika query berbentuk CVE ID: Preset -> NVD NIST API v2.0 (live) -> Exact Pinecone lookup -> Not Found.
     * - Jika query bebas (nama teknologi): Preset (judul spesifik) -> Pinecone NVD RAG -> Komponen langsung.
     */
    protected function resolveCveIntelligence(string $query): array
    {
        $upperQuery    = strtoupper(trim($query));
        $isExplicitCve = (bool) preg_match('/^CVE-\d{4}-\d{4,}$/', $upperQuery);

        // 1. Cek preset trending
        foreach (self::TRENDING_CVES as $preset) {
            if ($preset['cve_id'] === $upperQuery) {
                return array_merge($preset, [
                    'found'             => true,
                    'is_explicit_cve'   => true,
                    'source'            => 'preset',
                    'source_label'      => 'Preset Trending CVE',
                    'affected_products' => [],
                ]);
            }

            if (!$isExplicitCve && mb_strlen(trim($query)) >= 4 && str_contains(strtolower($preset['title']), strtolower($query))) {
                return array_merge($preset, [
                    'found'             => true,
                    'is_explicit_cve'   => true,
                    'source'            => 'preset',
                    'source_label'      => 'Preset Trending CVE',
                    'affected_products' => [],
                ]);
            }
        }

        // 2. Jalur khusus CVE ID: utamakan NVD NIST API v2.0 agar CVE terbaru langsung ditemukan akurat
        if ($isExplicitCve) {
            $nvdData = $this->nvdApi->fetchCve($upperQuery);
            if ($nvdData) {
                return $this->buildCveInfoFromNvdApi($nvdData);
            }

            // Fallback: exact lookup di Pinecone (wajib cve_id sama persis, tolak neighbor lain)
            $exactChunk = $this->findExactCveInPinecone($upperQuery);
            if ($exactChunk) {
                return $this->buildCveInfoFromPineconeChunk($exactChunk, $upperQuery, true);
            }

            // Tidak ditemukan di NVD API maupun Pinecone — jangan kembalikan CVE lain yang mirip
            return [
                'cve_id'            => $upperQuery,
                'title'             => "{$upperQuery} — Tidak Ditemukan di NVD",
                'severity'          => 'UNKNOWN',
                'cvss'              => null,
                'component'         => 'Tidak teridentifikasi',
                'description'       => "Data resmi {$upperQuery} belum tersedia di NVD NIST API maupun indeks lokal. Pencocokan hanya memeriksa temuan scan yang mencatat {$upperQuery} secara eksplisit.",
                'keywords'          => [],
                'affected_products' => [],
                'ports'             => [],
                'found'             => false,
                'is_explicit_cve'   => true,
                'source'            => 'not_found',
                'source_label'      => 'Tidak Ditemukan di NVD',
            ];
        }

        // 3. Query bebas (nama software/teknologi/topik) → gunakan Pinecone NVD RAG + tech extraction aman
        $queryKeywords = $this->extractTechKeywordsFromText($query, allowRawTokens: true);

        try {
            $ragResult = $this->nvdRag->searchCVE($query, 3);
            foreach ($ragResult['chunks'] ?? [] as $chunk) {
                $contentLower = strtolower((string) ($chunk['content'] ?? ''));
                $score        = (float) ($chunk['sem_score'] ?? 0);

                // Terima chunk RAG jika relevan dengan kata kunci teknologi yang dicari atau skornya sangat tinggi
                $matchesQueryTech = empty($queryKeywords);
                foreach ($queryKeywords as $qk) {
                    if ($this->matchKeywordBoundary($contentLower, $qk)) {
                        $matchesQueryTech = true;
                        break;
                    }
                }

                if ($matchesQueryTech || $score >= 0.75) {
                    $info = $this->buildCveInfoFromPineconeChunk($chunk, $query, false);
                    $info['keywords'] = array_values(array_unique(array_merge($queryKeywords, $info['keywords'])));
                    $info['ports']    = $this->inferPortsFromKeywords($info['keywords']);
                    return $info;
                }
            }
        } catch (\Throwable $e) {
            Log::warning("[ThreatHunt] NVD RAG lookup warning: " . $e->getMessage());
        }

        // Fallback pencarian komponen langsung berdasarkan kata kunci bersih
        return [
            'cve_id'            => 'KOMPONEN-HUNT',
            'title'             => "Pencarian Paparan Komponen: {$query}",
            'severity'          => 'MEDIUM',
            'cvss'              => null,
            'component'         => !empty($queryKeywords) ? implode(', ', $queryKeywords) : $query,
            'description'       => "Pencarian proaktif keberadaan komponen '{$query}' pada tech stack, port terbuka, dan laporan scan seluruh aset Anda.",
            'keywords'          => $queryKeywords,
            'affected_products' => [],
            'ports'             => $this->inferPortsFromKeywords($queryKeywords),
            'found'             => true,
            'is_explicit_cve'   => false,
            'source'            => 'keyword_fallback',
            'source_label'      => 'Pencarian Komponen Lokal',
        ];
    }

    /**
     * Exact lookup CVE ID di Pinecone NVD index tanpa mengambil tetangga semantik yang berbeda ID.
     */
    protected function findExactCveInPinecone(string $cveId): ?array
    {
        try {
            $lookup = $this->nvdRag->lookupCVEIds([$cveId]);
            foreach ($lookup['chunks'] ?? [] as $chunk) {
                $chunkCve = strtoupper((string) ($chunk['source_id'] ?? ($chunk['metadata']['cve_id'] ?? '')));
                if ($chunkCve === $cveId) {
                    return $chunk;
                }
            }
        } catch (\Throwable $e) {
            Log::warning("[ThreatHunt] Pinecone exact lookup warning [{$cveId}]: " . $e->getMessage());
        }

        return null;
    }

    /**
     * Susun cve_info dari respons NVD NIST API v2.0 + prediksi ML jika CVSS resmi belum terbit.
     */
    protected function buildCveInfoFromNvdApi(array $nvd): array
    {
        $cveId            = strtoupper((string) ($nvd['id'] ?? ''));
        $description      = (string) ($nvd['description'] ?? '-');
        $affectedProducts = $nvd['affected_products'] ?? [];

        // Ekstrak keyword bersih dari CPE + deskripsi + referensi (tanpa memecah nomor CVE)
        $cpeKeywords  = $this->extractKeywordsFromCpeProducts($affectedProducts);
        $descKeywords = $this->extractTechKeywordsFromText($description, allowRawTokens: false);
        $keywords     = array_values(array_unique(array_merge($cpeKeywords, $descKeywords)));

        $componentLabels = $this->formatAffectedProductLabels($affectedProducts);
        if (empty($componentLabels) && !empty($keywords)) {
            $componentLabels = array_map(fn($k) => ucfirst($k), array_slice($keywords, 0, 4));
        }

        $severity = $nvd['cvss_severity'] ?? null;
        $cvss     = $nvd['cvss_score'] ?? null;
        $mlPred   = null;

        // Jika CVE masih baru ('Awaiting Analysis') dan belum punya skor CVSS resmi di NVD,
        // gunakan Ensemble ML (RF + XGBoost) untuk memprediksi tingkat keparahannya.
        if (empty($severity) || $cvss === null) {
            $mlPred = $this->predictSeverityWithMl($cveId, $nvd);
            if ($mlPred && empty($severity)) {
                $severity = $mlPred['ensemble_severity'] ?? 'MEDIUM';
            }
        }

        $severity = strtoupper((string) ($severity ?: 'MEDIUM'));

        return [
            'cve_id'            => $cveId,
            'title'             => "{$cveId}" . (!empty($componentLabels) ? ' — ' . implode(', ', array_slice($componentLabels, 0, 2)) : ' Vulnerability'),
            'severity'          => $severity,
            'cvss'              => $cvss,
            'component'         => !empty($componentLabels) ? implode(', ', $componentLabels) : 'Lihat detail deskripsi NVD',
            'description'       => $description,
            'keywords'          => $keywords,
            'affected_products' => $affectedProducts,
            'ports'             => $this->inferPortsFromKeywords($keywords),
            'found'             => true,
            'is_explicit_cve'   => true,
            'source'            => 'nvd_api',
            'source_label'      => 'NVD NIST API v2.0 (Live)',
            'published'         => $nvd['published'] ?? null,
            'vuln_status'       => $nvd['status'] ?? null,
            'cwe'               => $nvd['cwe'] ?? null,
            'ml_prediction'     => $mlPred ? [
                'severity'     => $mlPred['ensemble_severity'] ?? null,
                'confidence'   => $mlPred['ensemble_confidence'] ?? null,
                'models_agree' => $mlPred['models_agree'] ?? null,
            ] : null,
        ];
    }

    /**
     * Susun cve_info dari chunk Pinecone RAG #2 (membaca field `content` dan `metadata.cvss_score` dengan benar).
     */
    protected function buildCveInfoFromPineconeChunk(array $chunk, string $fallbackQuery, bool $isExplicitCve): array
    {
        $meta    = $chunk['metadata'] ?? [];
        $content = (string) ($chunk['content'] ?? '');
        $cveId   = strtoupper((string) ($chunk['source_id'] ?? ($meta['cve_id'] ?? $fallbackQuery)));

        $parsedDesc     = $this->parseLineFromRagContent($content, 'Description') ?: ($meta['description'] ?? $content);
        $parsedAffected = $this->parseLineFromRagContent($content, 'Affected');

        $keywords = $this->extractTechKeywordsFromText($parsedDesc . ' ' . $parsedAffected, allowRawTokens: false);
        $products = $this->parseAffectedStringsToProducts($parsedAffected);

        $cvss     = $meta['cvss_score'] ?? ($meta['cvss_v3_score'] ?? null);
        $severity = strtoupper((string) ($meta['severity'] ?? 'HIGH'));

        return [
            'cve_id'            => $cveId,
            'title'             => "{$cveId} Vulnerability",
            'severity'          => $severity !== '' && $severity !== 'N/A' ? $severity : 'HIGH',
            'cvss'              => $cvss !== null ? (float) $cvss : null,
            'component'         => $parsedAffected ?: (!empty($keywords) ? implode(', ', $keywords) : 'Komponen Teridentifikasi'),
            'description'       => $parsedDesc ?: "Analisis kerentanan berbasis Pinecone NVD RAG untuk {$fallbackQuery}.",
            'keywords'          => $keywords,
            'affected_products' => $products,
            'ports'             => $this->inferPortsFromKeywords($keywords),
            'found'             => true,
            'is_explicit_cve'   => $isExplicitCve,
            'source'            => 'pinecone_rag',
            'source_label'      => 'Pinecone NVD RAG',
            'published'         => $meta['published'] ?? null,
            'cwe'               => $meta['cwe_id'] ?? null,
        ];
    }

    /**
     * Panggil Ensemble ML (RF + XGBoost) saat CVE baru dari NVD API belum memiliki skor CVSS resmi.
     */
    protected function predictSeverityWithMl(string $cveId, array $nvd): ?array
    {
        try {
            if (!$this->mlService->isAvailable()) {
                return null;
            }

            return $this->mlService->predict([
                'tipe'              => 'kerentanan',
                'tingkat_keparahan' => 'sedang',
                'cwe_id'            => (string) ($nvd['cwe'] ?? ''),
                'cve_id'            => $cveId,
                'deskripsi'         => (string) ($nvd['description'] ?? ''),
                'tautan_referensi'  => implode(' ', $nvd['references'] ?? []),
            ]);
        } catch (\Throwable $e) {
            Log::warning("[ThreatHunt] ML prediction fallback gagal [{$cveId}]: " . $e->getMessage());
            return null;
        }
    }

    /**
     * Evaluasi satu aset/scan terhadap kriteria CVE atau komponen.
     */
    protected function evaluateAssetAgainstCve(Scan $scan, array $cveInfo): array
    {
        $techStack = is_array($scan->tech_stack) ? $scan->tech_stack : [];
        $raw       = is_array($scan->data_mentah) ? $scan->data_mentah : [];
        $teknologi = is_array($scan->teknologi_terdeteksi) ? $scan->teknologi_terdeteksi : [];

        $targetCveId      = strtoupper((string) ($cveInfo['cve_id'] ?? ''));
        $isExplicitCve    = (bool) ($cveInfo['is_explicit_cve'] ?? false);
        $cveFound         = (bool) ($cveInfo['found'] ?? true);
        $affectedProducts = $cveInfo['affected_products'] ?? [];
        $keywords         = array_values(array_filter(array_map('strtolower', $cveInfo['keywords'] ?? [])));
        $targetPorts      = $cveInfo['ports'] ?? [];

        $matchedIndicators = [];
        $score             = 0;

        // 1. Cek Temuan pada laporan scan sebelumnya (cocokkan CVE ID secara eksak, bukan LIKE '%cve%')
        $findings = $scan->relationLoaded('temuan')
            ? $scan->temuan
            : $scan->temuan()->get(['judul', 'tipe', 'cve_id']);

        if ($isExplicitCve && preg_match('/^CVE-\d{4}-\d{4,}$/', $targetCveId)) {
            foreach ($findings as $f) {
                $fCve   = strtoupper((string) ($f->cve_id ?? ''));
                $fTitle = strtoupper((string) ($f->judul ?? ''));
                if ($this->matchKeywordBoundary($fCve, $targetCveId) || $this->matchKeywordBoundary($fTitle, $targetCveId)) {
                    $matchedIndicators[] = "Temuan {$targetCveId} terkonfirmasi eksplisit pada laporan scan: '{$f->judul}'";
                    $score += 95;
                    break;
                }
            }
        } elseif (!$isExplicitCve && !empty($keywords)) {
            foreach ($findings as $f) {
                $hay = strtolower(($f->judul ?? '') . ' ' . ($f->tipe ?? ''));
                foreach ($keywords as $kw) {
                    if ($this->matchKeywordBoundary($hay, $kw)) {
                        $matchedIndicators[] = "Temuan terkait '{$kw}' tercatat di laporan scan: '{$f->judul}'";
                        $score += 35;
                        break 2;
                    }
                }
            }
        }

        // Jika CVE tidak ditemukan sama sekali di NVD maupun Pinecone, hentikan di pencocokan CVE eksak
        if (!$cveFound) {
            return $this->formatEvaluationResult($matchedIndicators, $score, $cveInfo['component'] ?? null);
        }

        // Kumpulkan lapisan tech stack target
        $layers = $this->collectScanTechLayers($techStack, $raw, $teknologi);

        // 2. Pencocokan CPE NVD (paling presisi karena memverifikasi nama produk + rentang versi)
        $matchedCpeProducts = [];
        $patchedOutProducts = [];

        if (!empty($affectedProducts)) {
            foreach ($affectedProducts as $cpe) {
                $product = strtolower((string) ($cpe['product'] ?? ''));
                $vendor  = strtolower((string) ($cpe['vendor'] ?? ''));
                if ($product === '' || isset($matchedCpeProducts[$product])) {
                    continue;
                }

                $productTokens = $this->expandCpeProductTokens($vendor, $product);
                $layerMatch    = $this->findFirstLayerMatch($layers, $productTokens);

                if (!$layerMatch) {
                    continue;
                }

                $targetVersion = $this->extractVersionFromText($layerMatch['value']);
                $hasCpeVersion = $this->cpeHasVersionConstraint($cpe);

                if ($targetVersion !== null && $hasCpeVersion) {
                    if ($this->isVersionInCpeRange($targetVersion, $cpe)) {
                        $matchedCpeProducts[$product] = true;
                        $rangeText = $this->formatCpeRange($cpe);
                        $matchedIndicators[] = "Produk & versi rentan terdeteksi ({$layerMatch['layer']}): '{$layerMatch['value']}' cocok dengan {$vendor}/{$product} ({$rangeText})";
                        $score = max($score, 85);
                    } else {
                        $patchedOutProducts[$product] = [
                            'detected' => $layerMatch['value'],
                            'version'  => $targetVersion,
                            'range'    => $this->formatCpeRange($cpe),
                        ];
                    }
                } else {
                    $matchedCpeProducts[$product] = true;
                    $matchedIndicators[] = "Komponen cocok dengan NVD CPE ({$layerMatch['layer']}): '{$layerMatch['value']}' → {$vendor}/{$product} (versi perlu verifikasi manual)";
                    $score += 45;
                }
            }
        }

        // 3. Pencocokan Keyword Teknologi (hanya jika belum tertangani CPE untuk produk yang sama,
        //    dan tidak memicu false positive jika versi sudah terbukti aman/patched oleh CPE)
        $hasPatchedExclusion = empty($matchedCpeProducts) && !empty($patchedOutProducts);
        if (!$hasPatchedExclusion && !empty($keywords)) {
            $componentMatched = !empty($matchedCpeProducts);

            foreach ($keywords as $kw) {
                if (in_array($kw, self::GENERIC_CPE_TOKENS, true)) {
                    continue;
                }
                // Hindari dobel skor bila keyword sama dengan produk CPE yang sudah cocok
                if (isset($matchedCpeProducts[$kw])) {
                    continue;
                }

                $layerMatch = $this->findFirstLayerMatch($layers, [$kw]);
                if ($layerMatch) {
                    $matchedIndicators[] = "Komponen '{$kw}' terdeteksi pada {$layerMatch['layer']}: '{$layerMatch['value']}'";
                    $score += $componentMatched ? 15 : 45;
                    $componentMatched = true;
                }
            }
        }

        // 4. Cek Open Ports dari hasil scan intens
        $openPorts = array_values(array_filter(array_map(
            fn($p) => is_array($p) ? (int) ($p['port'] ?? 0) : (int) $p,
            $raw['port_scan']['ports'] ?? []
        )));

        if (!empty($targetPorts) && !empty($openPorts)) {
            $commonPorts = array_values(array_intersect($targetPorts, $openPorts));
            if (!empty($commonPorts)) {
                $servicePorts = array_values(array_diff($commonPorts, self::GENERIC_WEB_PORTS));

                if (!empty($servicePorts)) {
                    // Port non-HTTP spesifik (mis. 22 SSH, 3306 MySQL, 5432 PostgreSQL, 6379 Redis)
                    $matchedIndicators[] = "Port layanan terkait CVE terbuka pada target: " . implode(', ', $servicePorts);
                    $score += 30;
                } elseif (!empty($matchedIndicators)) {
                    // Port web umum (80/443/8080/8443) hanya menambah bobot jika komponennya memang cocok
                    $matchedIndicators[] = "Port layanan web terkait terbuka: " . implode(', ', $commonPorts);
                    $score += 10;
                }
            }
        }

        return $this->formatEvaluationResult($matchedIndicators, $score, $cveInfo['component'] ?? null);
    }

    /**
     * Terjemahkan deskripsi CVE berbahasa Inggris (dari NVD API / Pinecone RAG) ke Bahasa Indonesia
     * menggunakan Model AI aktif pengguna dan simpan di cache 7 hari.
     */
    protected function enrichWithIndonesianTranslation(array $cveInfo, ?int $userId): array
    {
        $source = (string) ($cveInfo['source'] ?? '');
        $desc   = trim((string) ($cveInfo['description'] ?? ''));

        if (!in_array($source, ['nvd_api', 'pinecone_rag'], true) || $desc === '' || $desc === '-') {
            $cveInfo['description_id'] = null;
            return $cveInfo;
        }

        $cacheKey = 'threat_hunt_desc_id_' . md5(($cveInfo['cve_id'] ?? '') . '|' . $desc);
        $cached   = Cache::get($cacheKey);
        if (is_string($cached) && trim($cached) !== '') {
            $cveInfo['description_id'] = $cached;
            return $cveInfo;
        }

        if (!$userId) {
            $cveInfo['description_id'] = null;
            return $cveInfo;
        }

        try {
            $prompt = <<<PROMPT
Terjemahkan deskripsi kerentanan CVE berikut ke Bahasa Indonesia yang jelas, akurat secara teknis, dan mudah dipahami.
Aturan:
- Tulis hanya hasil terjemahannya saja (tanpa pengantar, tanpa judul, tanpa tanda kutip, tanpa format markdown).
- Pertahankan nama produk, nomor versi, dan istilah teknis penting (misalnya Remote Code Execution, Cross-Site Scripting, unserialization, gadget chain).

Teks asli:
{$desc}
PROMPT;

            $raw = $this->geminiService->generate($prompt, null, false, $userId, null, [
                'thinking_budget'  => 0,
                'max_tokens'       => 600,
                'timeout'          => 10,
                'fallback_timeout' => 10,
            ]);

            $translated = trim((string) preg_replace('/^```[a-z]*\s*|\s*```$/i', '', trim($raw)));
            $translated = trim($translated, "\"' \t\n\r");

            if ($translated !== '') {
                Cache::put($cacheKey, $translated, now()->addDays(7));
                $cveInfo['description_id'] = $translated;
                return $cveInfo;
            }
        } catch (\Throwable $e) {
            Log::warning("[ThreatHunt] Terjemahan AI gagal [{$cveInfo['cve_id']}]: " . $e->getMessage());
        }

        $cveInfo['description_id'] = null;
        return $cveInfo;
    }

    protected function formatEvaluationResult(array $matchedIndicators, int $score, ?string $component): array
    {
        $matchedIndicators = array_values(array_unique($matchedIndicators));
        $isAffected        = !empty($matchedIndicators);
        $cappedScore       = min($score, 100);

        $confidence = match (true) {
            $cappedScore >= 70 => 'Tinggi',
            $cappedScore >= 30 => 'Sedang',
            default            => 'Rendah',
        };

        return [
            'is_affected'       => $isAffected,
            'confidence'        => $confidence,
            'confidence_score'  => $cappedScore,
            'matched_component' => $isAffected ? ($component ?? 'Komponen Target') : null,
            'evidence'          => implode('; ', $matchedIndicators),
            'indicators'        => $matchedIndicators,
        ];
    }

    /**
     * Kumpulkan sinyal tech stack dari struktur hasil scan.
     *
     * @return array<int, array{layer: string, value: string}>
     */
    protected function collectScanTechLayers(array $techStack, array $raw, array $teknologi): array
    {
        $layers = [];

        $server = trim((string) ($techStack['server'] ?? ($raw['server_info']['server'] ?? '')));
        if ($server !== '') {
            $layers[] = ['layer' => 'Web Server Banner', 'value' => $server];
        }

        foreach ((array) ($techStack['framework'] ?? []) as $fw) {
            if (is_string($fw) && trim($fw) !== '') {
                $layers[] = ['layer' => 'Framework', 'value' => trim($fw)];
            }
        }

        foreach ((array) ($techStack['language'] ?? []) as $lang) {
            if (is_string($lang) && trim($lang) !== '') {
                $layers[] = ['layer' => 'Runtime / Bahasa', 'value' => trim($lang)];
            }
        }

        $cms = trim((string) ($techStack['cms'] ?? ''));
        if ($cms !== '') {
            $layers[] = ['layer' => 'CMS', 'value' => $cms];
        }

        $os = trim((string) ($techStack['os'] ?? ($raw['server_info']['os'] ?? '')));
        if ($os !== '') {
            $layers[] = ['layer' => 'Sistem Operasi', 'value' => $os];
        }

        $db = trim((string) ($techStack['database'] ?? ''));
        if ($db !== '') {
            $layers[] = ['layer' => 'Database', 'value' => $db];
        }

        foreach ((array) ($techStack['js_libs'] ?? []) as $lib) {
            if (is_string($lib) && trim($lib) !== '') {
                $layers[] = ['layer' => 'Library JS', 'value' => trim($lib)];
            }
        }

        foreach ($teknologi as $t) {
            if (is_string($t) && trim($t) !== '') {
                $layers[] = ['layer' => 'Tech Fingerprint', 'value' => trim($t)];
            }
        }

        return $layers;
    }

    /**
     * Cari kecocokan pertama pada lapisan tech stack menggunakan batas kata yang aman.
     *
     * @param array<int, array{layer: string, value: string}> $layers
     * @param array<int, string> $tokens
     */
    protected function findFirstLayerMatch(array $layers, array $tokens): ?array
    {
        foreach ($layers as $entry) {
            foreach ($tokens as $token) {
                if ($this->matchKeywordBoundary($entry['value'], $token)) {
                    return $entry;
                }
            }
        }

        return null;
    }

    /**
     * Pencocokan kata kunci dengan boundary agar 'java' tidak cocok ke 'javascript'
     * atau 'go' tidak cocok ke 'google'.
     */
    protected function matchKeywordBoundary(string $haystack, string $needle): bool
    {
        $needle = trim($needle);
        if ($needle === '' || mb_strlen($needle) < 2) {
            return false;
        }

        $pattern = '/(?:^|[^a-z0-9])' . preg_quote($needle, '/') . '(?:[^a-z0-9]|$)/i';
        return (bool) preg_match($pattern, $haystack);
    }

    /**
     * Ekstrak token produk dari daftar CPE NVD untuk pencocokan tech stack.
     */
    protected function extractKeywordsFromCpeProducts(array $affectedProducts): array
    {
        $tokens = [];
        foreach ($affectedProducts as $cpe) {
            $vendor  = strtolower((string) ($cpe['vendor'] ?? ''));
            $product = strtolower((string) ($cpe['product'] ?? ''));
            foreach ($this->expandCpeProductTokens($vendor, $product) as $tok) {
                $tokens[] = $tok;
            }
        }

        return array_values(array_unique($tokens));
    }

    /**
     * Ubah pasangan vendor/product CPE NVD menjadi token pencocokan yang bersih.
     */
    protected function expandCpeProductTokens(string $vendor, string $product): array
    {
        $tokens = [];

        if (isset(self::CPE_PRODUCT_ALIASES[$product])) {
            foreach (self::CPE_PRODUCT_ALIASES[$product] as $alias) {
                $tokens[] = $alias;
            }
        }

        $humanProduct = trim(str_replace(['_', '-'], ' ', $product));
        if (!in_array($product, self::GENERIC_CPE_TOKENS, true) && mb_strlen($product) >= 2) {
            $tokens[] = $product;
            if ($humanProduct !== $product && mb_strlen($humanProduct) >= 3) {
                $tokens[] = $humanProduct;
            }
        }

        if ($vendor !== '' && $vendor !== '*' && mb_strlen($vendor) >= 3) {
            $humanVendor = trim(str_replace(['_', '-'], ' ', $vendor));
            if ($humanProduct !== '') {
                $tokens[] = "{$humanVendor} {$humanProduct}";
            }
            if (in_array($product, self::GENERIC_CPE_TOKENS, true) || $vendor === $product) {
                $tokens[] = $humanVendor;
            }
        }

        return array_values(array_unique(array_filter($tokens)));
    }

    protected function formatAffectedProductLabels(array $affectedProducts): array
    {
        $labels = [];
        foreach (array_slice($affectedProducts, 0, 5) as $cpe) {
            $vendor  = str_replace('_', ' ', (string) ($cpe['vendor'] ?? ''));
            $product = str_replace('_', ' ', (string) ($cpe['product'] ?? ''));
            if ($product === '') {
                continue;
            }
            $label = ($vendor !== '' && $vendor !== $product)
                ? ucwords($vendor) . ' ' . ucwords($product)
                : ucwords($product);
            $labels[] = $label;
        }

        return array_values(array_unique($labels));
    }

    protected function extractVersionFromText(string $text): ?string
    {
        if (preg_match('/(?:\/|\s|v)(\d+(?:\.\d+){1,3})/', $text, $m)) {
            return $m[1];
        }
        if (preg_match('/^\s*(\d+(?:\.\d+){1,3})\s*$/', $text, $m)) {
            return $m[1];
        }
        return null;
    }

    protected function cpeHasVersionConstraint(array $cpe): bool
    {
        return !empty($cpe['version'])
            || !empty($cpe['version_start_including'])
            || !empty($cpe['version_start_excluding'])
            || !empty($cpe['version_end_including'])
            || !empty($cpe['version_end_excluding']);
    }

    protected function isVersionInCpeRange(string $version, array $cpe): bool
    {
        if (!empty($cpe['version'])) {
            return version_compare($version, (string) $cpe['version'], '==');
        }
        if (!empty($cpe['version_start_including']) && version_compare($version, (string) $cpe['version_start_including'], '<')) {
            return false;
        }
        if (!empty($cpe['version_start_excluding']) && version_compare($version, (string) $cpe['version_start_excluding'], '<=')) {
            return false;
        }
        if (!empty($cpe['version_end_including']) && version_compare($version, (string) $cpe['version_end_including'], '>')) {
            return false;
        }
        if (!empty($cpe['version_end_excluding']) && version_compare($version, (string) $cpe['version_end_excluding'], '>=')) {
            return false;
        }

        return true;
    }

    protected function formatCpeRange(array $cpe): string
    {
        if (!empty($cpe['version'])) {
            return "= {$cpe['version']}";
        }
        $parts = [];
        if (!empty($cpe['version_start_including'])) {
            $parts[] = ">= {$cpe['version_start_including']}";
        }
        if (!empty($cpe['version_start_excluding'])) {
            $parts[] = "> {$cpe['version_start_excluding']}";
        }
        if (!empty($cpe['version_end_including'])) {
            $parts[] = "<= {$cpe['version_end_including']}";
        }
        if (!empty($cpe['version_end_excluding'])) {
            $parts[] = "< {$cpe['version_end_excluding']}";
        }
        return implode(' & ', $parts) ?: 'semua versi';
    }

    protected function parseLineFromRagContent(string $content, string $prefix): string
    {
        if (preg_match('/^' . preg_quote($prefix, '/') . '\s*:\s*(.+)$/im', $content, $m)) {
            return trim($m[1]);
        }
        return '';
    }

    protected function parseAffectedStringsToProducts(string $affectedText): array
    {
        if (trim($affectedText) === '') {
            return [];
        }

        $products = [];
        foreach (explode(';', $affectedText) as $item) {
            $item = trim($item);
            if ($item === '') {
                continue;
            }
            if (preg_match('/^([^\/\s]+)\/([^\s]+)(?:\s+(\S+))?/', $item, $m)) {
                $products[] = [
                    'vendor'  => strtolower($m[1]),
                    'product' => strtolower($m[2]),
                    'version' => $m[3] ?? null,
                ];
            }
        }
        return $products;
    }

    /**
     * Ekstrak kata kunci teknologi yang relevan dari teks deskripsi/query.
     * Tidak pernah memuntahkan kata generik seperti 'cve' atau angka tahun/ID CVE.
     */
    protected function extractTechKeywordsFromText(string $text, bool $allowRawTokens = false): array
    {
        $known = [
            'php', 'nginx', 'apache', 'litespeed', 'caddy', 'openresty', 'tomcat',
            'openssh', 'ssh', 'laravel', 'symfony', 'codeigniter', 'wordpress',
            'woocommerce', 'elementor', 'drupal', 'joomla', 'magento', 'shopify',
            'sharepoint', 'next.js', 'nextjs', 'nuxt', 'node.js', 'nodejs',
            'express', 'react', 'vue', 'angular', 'svelte', 'jquery', 'bootstrap',
            'tailwind', 'brotli', 'iis', 'microsoft-iis', 'asp.net', 'django',
            'flask', 'fastapi', 'spring', 'rails', 'mysql', 'mariadb', 'postgres',
            'postgresql', 'redis', 'mongodb', 'sqlite', 'phpmyadmin', 'docker',
            'kubernetes', 'grafana', 'kibana', 'elasticsearch', 'jenkins', 'gitlab',
            'cpanel', 'plesk', 'openssl', 'curl', 'exim', 'postfix', 'dovecot',
            'roundcube', 'zimbra', 'fortinet', 'fortigate', 'fortios', 'cisco',
            'mikrotik', 'vmware', 'citrix', 'ivanti', 'palo alto', 'ubuntu',
            'debian', 'centos', 'alpine', 'windows', 'cloudflare', 'varnish',
        ];

        $lower = strtolower($text);
        $found = [];

        foreach ($known as $k) {
            if ($this->matchKeywordBoundary($lower, $k)) {
                $found[] = $k;
            }
        }

        if (!empty($found) || !$allowRawTokens) {
            return array_values(array_unique($found));
        }

        // Hanya untuk query bebas non-CVE: ambil token produk dari input user (buang stopword & angka murni)
        $stopwords = [
            'cve', 'vulnerability', 'kerentanan', 'celah', 'keamanan', 'exploit',
            'rce', 'xss', 'sqli', 'ssrf', 'csrf', 'bug', 'patch', 'update',
            'dan', 'atau', 'untuk', 'pada', 'dengan', 'the', 'and', 'for', 'with',
        ];
        $tokens = preg_split('/\s+/', preg_replace('/[^a-z0-9.\-_]/', ' ', $lower), -1, PREG_SPLIT_NO_EMPTY);
        $clean  = [];
        foreach ($tokens as $tok) {
            if (mb_strlen($tok) < 3) {
                continue;
            }
            if (ctype_digit($tok) || in_array($tok, $stopwords, true)) {
                continue;
            }
            $clean[] = $tok;
        }

        return array_slice(array_values(array_unique($clean)), 0, 3);
    }

    /**
     * Simpulkan port standar berdasarkan kata kunci teknologi.
     */
    protected function inferPortsFromKeywords(array $keywords): array
    {
        $ports = [];
        foreach ($keywords as $kw) {
            if (in_array($kw, ['ssh', 'openssh'], true)) {
                $ports[] = 22;
            }
            if (in_array($kw, ['apache', 'nginx', 'iis', 'microsoft-iis', 'php', 'http', 'litespeed', 'wordpress', 'laravel', 'next.js', 'nextjs'], true)) {
                $ports[] = 80;
                $ports[] = 443;
            }
            if (in_array($kw, ['mysql', 'mariadb'], true)) {
                $ports[] = 3306;
            }
            if (in_array($kw, ['postgres', 'postgresql'], true)) {
                $ports[] = 5432;
            }
            if ($kw === 'redis') {
                $ports[] = 6379;
            }
        }
        return array_values(array_unique($ports));
    }
}
