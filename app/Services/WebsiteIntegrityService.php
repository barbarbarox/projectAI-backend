<?php

namespace App\Services;

use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Storage;

class WebsiteIntegrityService
{
    /**
     * Fetch URL dan buat snapshot elemen penting.
     * Untuk target dinamis (is_dynamic = true), hanya ekstrak elemen statis.
     */
    public function fetchSnapshot(string $url, bool $isDynamic = false): array
    {
        try {
            $response = Http::withHeaders([
                'User-Agent' => 'RedSim-IntegrityBot/1.0 (Security Monitoring)',
                'Accept'     => 'text/html,application/xhtml+xml,application/xml;q=0.9,*/*;q=0.8',
            ])->timeout(20)->get($url);

            if (!$response->successful()) {
                return ['error' => "HTTP {$response->status()} saat mengakses URL."];
            }

            $html = $response->body();
            if (empty($html)) {
                return ['error' => 'Respons HTML kosong.'];
            }

            return $this->extractElements($html, $url, $isDynamic);
        } catch (\Throwable $e) {
            Log::warning("WebsiteIntegrityService::fetchSnapshot gagal [{$url}]: " . $e->getMessage());
            return ['error' => $e->getMessage()];
        }
    }

    /**
     * Ekstrak elemen kunci dari HTML.
     */
    public function extractElements(string $html, string $url, bool $isDynamic = false): array
    {
        $lowerHtml = strtolower($html);

        // --- Title ---
        $title = '';
        if (preg_match('#<title[^>]*>(.*?)</title>#is', $html, $m)) {
            $title = trim(strip_tags($m[1]));
        }

        // --- H1 texts ---
        $h1Texts = [];
        if (preg_match_all('#<h1[^>]*>(.*?)</h1>#is', $html, $m)) {
            foreach ($m[1] as $h) {
                $text = trim(strip_tags($h));
                if ($text) $h1Texts[] = $text;
            }
        }

        // --- Canonical URL ---
        $canonical = '';
        if (preg_match('#<link[^>]+rel=["\']canonical["\'][^>]+href=["\']([^"\']+)["\']#i', $html, $m)) {
            $canonical = trim($m[1]);
        }

        // --- Meta description ---
        $metaDesc = '';
        if (preg_match('#<meta[^>]+name=["\']description["\'][^>]+content=["\']([^"\']*)["\']#i', $html, $m)) {
            $metaDesc = trim($m[1]);
        }

        // --- External scripts ---
        $externalScripts = [];
        $baseHost = parse_url($url, PHP_URL_HOST) ?? '';
        if (preg_match_all('#<script[^>]+src=["\']([^"\']+)["\'][^>]*>#i', $html, $m)) {
            foreach ($m[1] as $src) {
                $srcHost = parse_url($src, PHP_URL_HOST) ?? '';
                if ($srcHost && $srcHost !== $baseHost) {
                    $externalScripts[] = [
                        'src'  => $src,
                        'host' => $srcHost,
                        'hash' => hash('sha256', $src),
                    ];
                }
            }
        }

        // --- Inline scripts hash ---
        $inlineScriptsHash = [];
        if (preg_match_all('#<script(?![^>]+src=)[^>]*>(.*?)</script>#is', $html, $m)) {
            foreach ($m[1] as $inlineCode) {
                $code = trim($inlineCode);
                if (strlen($code) > 20) { // Abaikan script sangat pendek
                    $inlineScriptsHash[] = hash('sha256', $code);
                }
            }
        }

        // --- External iframes ---
        $externalIframes = [];
        if (preg_match_all('#<iframe[^>]+src=["\']([^"\']+)["\'][^>]*>#i', $html, $m)) {
            foreach ($m[1] as $src) {
                $srcHost = parse_url($src, PHP_URL_HOST) ?? '';
                if ($srcHost && $srcHost !== $baseHost) {
                    $externalIframes[] = [
                        'src'  => $src,
                        'host' => $srcHost,
                    ];
                }
            }
        }

        // --- External links hash (hanya untuk konten non-dinamis) ---
        $linkHash = null;
        if (!$isDynamic) {
            $externalLinks = [];
            if (preg_match_all('#<a[^>]+href=["\']([^"\']+)["\'][^>]*>#i', $html, $m)) {
                foreach ($m[1] as $href) {
                    $hrefHost = parse_url($href, PHP_URL_HOST) ?? '';
                    if ($hrefHost && $hrefHost !== $baseHost) {
                        $externalLinks[] = $hrefHost; // Hanya host, abaikan query params
                    }
                }
                sort($externalLinks);
                $linkHash = hash('sha256', implode('|', array_unique($externalLinks)));
            }
        }

        // --- Meta refresh (tanda redirect mencurigakan) ---
        $hasMetaRefresh = (bool) preg_match('#<meta[^>]+http-equiv=["\']refresh["\']#i', $html);

        // --- Content hash (full body, hanya non-dinamis) ---
        $contentHash = null;
        $textSample  = null;
        if (!$isDynamic) {
            // Hapus tag script & style agar perubahan teks terlihat akurat
            $cleanHtml  = preg_replace('#<(script|style)\b[^>]*>.*?</\1>#is', ' ', $html) ?? $html;
            $normalized = trim(preg_replace('/\s+/', ' ', strip_tags($cleanHtml)) ?? '');
            $contentHash = hash('sha256', $normalized);
            $textSample  = mb_substr($normalized, 0, 2000);
        }

        return [
            'content_hash'        => $contentHash,
            'text_sample'         => $textSample,
            'title'               => $title,
            'h1_texts'            => $h1Texts,
            'canonical_url'       => $canonical,
            'meta_description'    => $metaDesc,
            'link_hash'           => $linkHash,
            'external_scripts'    => $externalScripts,
            'external_iframes'    => $externalIframes,
            'inline_scripts_hash' => $inlineScriptsHash,
            'has_meta_refresh'    => $hasMetaRefresh,
            'html_length'         => strlen($html),
            'raw_html'            => $html, // Untuk defacement keyword detection
        ];
    }

    /**
     * Bandingkan snapshot terkini dengan baseline.
     * Kembalikan diff score (0-100) dan detail perubahan.
     */
    public function compareWithBaseline(array $current, array $baseline, bool $isDynamic = false): array
    {
        $changes    = [];
        $diffPoints = 0;
        $maxPoints  = 0;

        // 1. Cek title (bobot tinggi, 20 poin)
        $maxPoints += 20;
        if ($current['title'] !== ($baseline['title'] ?? '')) {
            $changes[] = [
                'type'      => 'title_changed',
                'severity'  => 'high',
                'label'     => 'Judul Halaman Berubah',
                'before'    => $baseline['title'] ?? '(kosong)',
                'after'     => $current['title'],
            ];
            $diffPoints += 20;
        }

        // 2. Cek H1 (15 poin)
        $maxPoints += 15;
        $baseH1 = $baseline['h1_texts'] ?? [];
        $currH1 = $current['h1_texts'] ?? [];
        if ($baseH1 !== $currH1) {
            $newH1     = array_diff($currH1, $baseH1);
            $removedH1 = array_diff($baseH1, $currH1);
            if ($newH1 || $removedH1) {
                $changes[] = [
                    'type'     => 'h1_changed',
                    'severity' => 'warning',
                    'label'    => 'Heading Utama (H1) Berubah',
                    'added'    => array_values($newH1),
                    'removed'  => array_values($removedH1),
                ];
                $diffPoints += 15;
            }
        }

        // 3. Cek script eksternal baru (bobot tertinggi, 30 poin)
        $maxPoints += 30;
        $baseScripts = collect($baseline['external_scripts'] ?? [])->pluck('src')->toArray();
        $currScripts = collect($current['external_scripts'] ?? [])->pluck('src')->toArray();
        $newScripts  = array_diff($currScripts, $baseScripts);
        if ($newScripts) {
            $changes[] = [
                'type'     => 'script_inject',
                'severity' => 'critical',
                'label'    => 'Script Eksternal Baru Terdeteksi',
                'srcs'     => array_values($newScripts),
            ];
            $diffPoints += min(30, count($newScripts) * 15);
        }

        // 4. Cek iframe eksternal baru (25 poin)
        $maxPoints += 25;
        $baseIframes = collect($baseline['external_iframes'] ?? [])->pluck('src')->toArray();
        $currIframes = collect($current['external_iframes'] ?? [])->pluck('src')->toArray();
        $newIframes  = array_diff($currIframes, $baseIframes);
        if ($newIframes) {
            $changes[] = [
                'type'     => 'iframe_inject',
                'severity' => 'critical',
                'label'    => 'Iframe Asing Baru Terdeteksi',
                'srcs'     => array_values($newIframes),
            ];
            $diffPoints += min(25, count($newIframes) * 15);
        }

        // 5. Cek meta refresh baru (15 poin)
        $maxPoints += 15;
        if ($current['has_meta_refresh'] && !($baseline['has_meta_refresh'] ?? false)) {
            $changes[] = [
                'type'     => 'meta_refresh',
                'severity' => 'high',
                'label'    => 'Meta Refresh Baru Terdeteksi (Potensi Redirect Paksa)',
            ];
            $diffPoints += 15;
        }

        // 6. Cek content hash (hanya non-dinamis, 35 poin)
        if (!$isDynamic) {
            $maxPoints += 35;
            if ($current['content_hash'] && ($baseline['content_hash'] ?? null) &&
                $current['content_hash'] !== $baseline['content_hash']) {
                // Hitung estimasi % perubahan dari panjang HTML dan kemiripan teks
                $lengthDiff = abs(($current['html_length'] ?? 0) - ($baseline['html_length'] ?? 0));
                $lengthPct  = ($baseline['html_length'] ?? 0) > 0
                    ? min(100, (int) round($lengthDiff / $baseline['html_length'] * 100))
                    : 0;

                $textDiffPct = $lengthPct;
                if (!empty($current['text_sample']) && !empty($baseline['text_sample'])) {
                    similar_text((string) $baseline['text_sample'], (string) $current['text_sample'], $simPct);
                    $textDiffPct = max($lengthPct, (int) round(100 - $simPct));
                }

                // Pada mode statis, setiap perubahan content_hash adalah perubahan nyata minimal 6%
                $effectivePct = max($textDiffPct, 6);

                $changes[] = [
                    'type'          => 'content_change',
                    'severity'      => $effectivePct >= 30 ? 'high' : 'warning',
                    'label'         => "Konten Halaman Berubah (~{$effectivePct}%)",
                    'length_before' => $baseline['html_length'] ?? 0,
                    'length_after'  => $current['html_length'] ?? 0,
                    'change_pct'    => $effectivePct,
                ];
                $diffPoints += max(15, min(35, (int) round($effectivePct * 0.7)));
            }
        }

        // Hitung diff score 0-100
        $diffScore = $maxPoints > 0 ? min(100, (int) round(($diffPoints / $maxPoints) * 100)) : 0;

        // Tentukan tipe alert dominan
        $alertType = $this->determineAlertType($changes);

        // Tentukan severity tertinggi
        $severity = $this->determineSeverity($changes, $diffScore);

        return [
            'has_changes' => count($changes) > 0,
            'diff_score'  => $diffScore,
            'alert_type'  => $alertType,
            'severity'    => $severity,
            'changes'     => $changes,
        ];
    }

    /**
     * Tentukan tipe alert paling dominan dari daftar perubahan.
     */
    protected function determineAlertType(array $changes): string
    {
        $priority = ['defacement', 'script_inject', 'iframe_inject', 'meta_refresh',
                     'redirect_change', 'title_changed', 'h1_changed', 'content_change'];

        $types = array_column($changes, 'type');

        foreach ($priority as $p) {
            if (in_array($p, $types)) {
                return match ($p) {
                    'title_changed', 'h1_changed', 'content_change' => 'content_change',
                    'meta_refresh'                                    => 'redirect_change',
                    default                                           => $p,
                };
            }
        }

        return 'content_change';
    }

    /**
     * Tentukan severity tertinggi.
     */
    protected function determineSeverity(array $changes, int $diffScore): string
    {
        $severities = array_column($changes, 'severity');

        if (in_array('critical', $severities) || $diffScore >= 70) return 'critical';
        if (in_array('high', $severities)     || $diffScore >= 40) return 'high';
        if (in_array('warning', $severities)  || $diffScore >= 15) return 'warning';
        return 'info';
    }

    /**
     * Download dan simpan screenshot ke storage lokal.
     * Menggunakan VisualEvidenceService yang sudah ada.
     */
    public function captureScreenshot(string $url, string $folder = 'monitoring'): ?string
    {
        try {
            $response = Http::withHeaders([
                'User-Agent' => 'RedSim-IntegrityBot/1.0',
            ])->timeout(15)->get(
                "https://image.thum.io/get/width/1280/crop/720/noanimate/" . $url
            );

            if ($response->successful() && strlen($response->body()) > 2048) {
                $filename = "{$folder}/" . md5($url) . '_' . time() . '.jpg';
                Storage::disk('public')->put($filename, $response->body());
                return $filename;
            }
        } catch (\Throwable $e) {
            Log::info("WebsiteIntegrityService::captureScreenshot gagal: " . $e->getMessage());
        }

        return null;
    }

    /**
     * Deteksi apakah halaman kemungkinan berisi konten dinamis tinggi.
     */
    public function looksLikeDynamic(string $html): bool
    {
        $indicators = [
            'last updated', 'last modified', 'posted on', 'published',
            'breaking news', 'live updates', 'just now', 'minutes ago',
            'tanggal artikel', 'diperbarui', 'diterbitkan',
        ];
        $lower = strtolower($html);
        $count = 0;
        foreach ($indicators as $ind) {
            if (str_contains($lower, $ind)) $count++;
        }
        return $count >= 2;
    }

    /**
     * Fetch beberapa URL sekaligus secara paralel (maksimal 5 halaman per monitor).
     *
     * @param  array<int, string> $urls
     * @return array<string, array>
     */
    public function fetchMultiSnapshots(array $urls, bool $isDynamic = false): array
    {
        $urls = array_values(array_slice(array_unique($urls), 0, 5));
        if (empty($urls)) {
            return [];
        }

        if (count($urls) === 1) {
            return [$urls[0] => $this->fetchSnapshot($urls[0], $isDynamic)];
        }

        $results = [];
        try {
            $responses = Http::pool(function (\Illuminate\Http\Client\Pool $pool) use ($urls) {
                foreach ($urls as $u) {
                    $pool->as($u)->withHeaders([
                        'User-Agent' => 'RedSim-IntegrityBot/1.0 (Security Monitoring)',
                        'Accept'     => 'text/html,application/xhtml+xml,application/xml;q=0.9,*/*;q=0.8',
                    ])->timeout(20)->get($u);
                }
            });

            foreach ($urls as $u) {
                $resp = $responses[$u] ?? null;
                if ($resp instanceof \Illuminate\Http\Client\Response) {
                    if (!$resp->successful()) {
                        $results[$u] = ['error' => "HTTP {$resp->status()} saat mengakses URL."];
                        continue;
                    }
                    $html = $resp->body();
                    if (empty($html)) {
                        $results[$u] = ['error' => 'Respons HTML kosong.'];
                        continue;
                    }
                    $results[$u] = $this->extractElements($html, $u, $isDynamic);
                } elseif ($resp instanceof \Throwable) {
                    $results[$u] = ['error' => $resp->getMessage()];
                } else {
                    $results[$u] = $this->fetchSnapshot($u, $isDynamic);
                }
            }
        } catch (\Throwable $e) {
            foreach ($urls as $u) {
                $results[$u] = $this->fetchSnapshot($u, $isDynamic);
            }
        }

        return $results;
    }

    /**
     * Hapus raw_html dari snapshot sebelum disimpan ke JSON database (sub_baselines).
     */
    public function stripRawHtml(array $snapshot): array
    {
        unset($snapshot['raw_html']);
        return $snapshot;
    }

    /**
     * Opsi 2 + Opsi 1 Helper: Deteksi halaman internal otomatis dari sitemap.xml
     * dan shallow crawler pada landing page.
     *
     * @return array<int, array{url: string, path: string, source: string}>
     */
    public function discoverPages(string $targetUrl, int $maxCandidates = 12): array
    {
        $targetUrl = trim($targetUrl);
        $parsed    = parse_url($targetUrl);
        if (empty($parsed['host'])) {
            return [];
        }

        $scheme   = $parsed['scheme'] ?? 'https';
        $host     = strtolower($parsed['host']);
        $port     = isset($parsed['port']) ? ':' . $parsed['port'] : '';
        $origin   = "{$scheme}://{$host}{$port}";
        $rootUrl  = rtrim($targetUrl, '/');

        $discovered = [
            $rootUrl => [
                'url'    => $rootUrl,
                'path'   => $this->extractPathLabel($rootUrl),
                'source' => 'utama',
            ],
        ];

        $ignoredExt = '#\.(jpg|jpeg|png|gif|svg|webp|ico|pdf|zip|rar|7z|tar|gz|css|js|map|xml|json|mp4|mp3|wav|woff|woff2|ttf|eot|doc|docx|xls|xlsx|ppt|pptx)$#i';

        // 1. Coba baca sitemap.xml terlebih dahulu
        try {
            $sitemapResp = Http::withHeaders([
                'User-Agent' => 'RedSim-IntegrityBot/1.0 (Page Discovery)',
            ])->timeout(5)->get("{$origin}/sitemap.xml");

            if ($sitemapResp->successful() && str_contains($sitemapResp->body(), '<loc>')) {
                if (preg_match_all('#<loc>\s*(https?://[^<\s]+)\s*</loc>#i', $sitemapResp->body(), $m)) {
                    foreach ($m[1] as $locUrl) {
                        $locUrl = html_entity_decode(trim($locUrl));
                        $norm   = $this->normalizeSingleSameOriginUrl($origin, $host, $locUrl);
                        if ($norm && !preg_match($ignoredExt, parse_url($norm, PHP_URL_PATH) ?? '')) {
                            if (!isset($discovered[$norm])) {
                                $discovered[$norm] = [
                                    'url'    => $norm,
                                    'path'   => $this->extractPathLabel($norm),
                                    'source' => 'sitemap',
                                ];
                            }
                        }
                        if (count($discovered) >= $maxCandidates) {
                            break;
                        }
                    }
                }
            }
        } catch (\Throwable $e) {
            // Lanjut ke shallow link crawler
        }

        // 2. Shallow Internal Link Crawler pada halaman utama
        try {
            $pageResp = Http::withHeaders([
                'User-Agent' => 'RedSim-IntegrityBot/1.0 (Page Discovery)',
                'Accept'     => 'text/html,application/xhtml+xml',
            ])->timeout(8)->get($targetUrl);

            if ($pageResp->successful()) {
                $html = $pageResp->body();
                if (preg_match_all('#<a\b[^>]+href=["\']([^"\'\#]+)["\']#i', $html, $matches)) {
                    $candidates = [];
                    foreach ($matches[1] as $href) {
                        $href = html_entity_decode(trim($href));
                        if ($href === '' || preg_match('#^(javascript:|mailto:|tel:|whatsapp:|data:)#i', $href)) {
                            continue;
                        }
                        $norm = $this->normalizeSingleSameOriginUrl($origin, $host, $href, $rootUrl);
                        if (!$norm) {
                            continue;
                        }
                        $pathPart = parse_url($norm, PHP_URL_PATH) ?? '';
                        if (preg_match($ignoredExt, $pathPart)) {
                            continue;
                        }
                        $candidates[] = $norm;
                    }

                    // Urutkan agar halaman penting (tentang, profil, kontak, login, layanan) diprioritaskan
                    usort($candidates, function (string $a, string $b) {
                        return $this->scorePagePriority($b) <=> $this->scorePagePriority($a);
                    });

                    foreach ($candidates as $norm) {
                        if (!isset($discovered[$norm])) {
                            $discovered[$norm] = [
                                'url'    => $norm,
                                'path'   => $this->extractPathLabel($norm),
                                'source' => 'link_internal',
                            ];
                        }
                        if (count($discovered) >= $maxCandidates) {
                            break;
                        }
                    }
                }
            }
        } catch (\Throwable $e) {
            Log::info("WebsiteIntegrityService::discoverPages crawl warning: " . $e->getMessage());
        }

        return array_values($discovered);
    }

    /**
     * Normalisasi dan validasi daftar URL yang dipantau (maksimal 5 halaman, wajib 1 domain yang sama).
     *
     * @param  array<int, mixed> $extraInputs
     * @return array<int, string>
     */
    public function normalizeMonitoredUrls(string $primaryUrl, array $extraInputs = [], int $maxPages = 5): array
    {
        $primaryUrl = rtrim(trim($primaryUrl), '/');
        $parsed     = parse_url($primaryUrl);
        if (empty($parsed['host'])) {
            return [$primaryUrl];
        }

        $scheme = $parsed['scheme'] ?? 'https';
        $host   = strtolower($parsed['host']);
        $port   = isset($parsed['port']) ? ':' . $parsed['port'] : '';
        $origin = "{$scheme}://{$host}{$port}";

        $result = [$primaryUrl];

        foreach ($extraInputs as $raw) {
            if (!is_string($raw) || trim($raw) === '') {
                continue;
            }
            $norm = $this->normalizeSingleSameOriginUrl($origin, $host, trim($raw), $primaryUrl);
            if ($norm && !in_array($norm, $result, true)) {
                $result[] = $norm;
            }
            if (count($result) >= $maxPages) {
                break;
            }
        }

        return array_slice($result, 0, $maxPages);
    }

    /**
     * Ambil label path ringkas untuk tampilan UI & notifikasi (misal "/" atau "/tentang").
     */
    public function extractPathLabel(string $url): string
    {
        $path  = parse_url($url, PHP_URL_PATH);
        $query = parse_url($url, PHP_URL_QUERY);
        $label = ($path === null || $path === '') ? '/' : $path;
        if (!empty($query)) {
            $label .= '?' . $query;
        }
        return $label;
    }

    protected function normalizeSingleSameOriginUrl(string $origin, string $baseHost, string $input, ?string $baseUrl = null): ?string
    {
        $input = trim($input);
        if ($input === '' || str_starts_with($input, '#')) {
            return null;
        }

        // Hapus fragment #...
        $input = explode('#', $input)[0];
        if ($input === '') {
            return null;
        }

        if (preg_match('#^https?://#i', $input)) {
            $p = parse_url($input);
            if (empty($p['host']) || strtolower($p['host']) !== $baseHost) {
                return null;
            }
            $path  = isset($p['path']) ? '/' . ltrim($p['path'], '/') : '';
            $query = isset($p['query']) ? '?' . $p['query'] : '';
            return rtrim($origin . $path, '/') . $query;
        }

        if (str_starts_with($input, '//')) {
            return null;
        }

        if (str_starts_with($input, '/')) {
            return rtrim($origin . '/' . ltrim($input, '/'), '/');
        }

        $basePrefix = $baseUrl ? rtrim($baseUrl, '/') : $origin;
        return rtrim($basePrefix . '/' . ltrim($input, '/'), '/');
    }

    protected function scorePagePriority(string $url): int
    {
        $path = strtolower(parse_url($url, PHP_URL_PATH) ?? '/');
        $highPriority = ['tentang', 'about', 'profil', 'profile', 'kontak', 'contact', 'login', 'masuk', 'admin', 'layanan', 'service', 'produk', 'berita', 'news'];
        foreach ($highPriority as $idx => $kw) {
            if (str_contains($path, $kw)) {
                return 100 - $idx;
            }
        }
        // Lebih pendek path-nya (top-level page) lebih tinggi prioritasnya
        $depth = substr_count(trim($path, '/'), '/');
        return max(1, 30 - ($depth * 10));
    }
}
