<?php

namespace App\Services;

use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;

/**
 * NvdApiService
 *
 * Client terpusat untuk mengambil detail CVE secara real-time dari NVD API v2.0 (NIST)
 * beserta metadata CVSS, CWE, referensi, dan CPE affected products.
 */
class NvdApiService
{
    private const NVD_API_BASE = 'https://services.nvd.nist.gov/rest/json/cves/2.0';

    /**
     * Ambil detail satu CVE dari NVD NIST API v2.0 (cached 1 jam).
     */
    public function fetchCve(string $cveId): ?array
    {
        $normalizedId = strtoupper(trim($cveId));
        if (!preg_match('/^CVE-\d{4}-\d{4,}$/', $normalizedId)) {
            return null;
        }

        $cacheKey = "nvd_cve_v2_{$normalizedId}";
        $cached = Cache::get($cacheKey);
        if (is_array($cached)) {
            return $cached;
        }

        try {
            $headers = ['Accept' => 'application/json'];
            $nvdKey = config('services.nvd.api_key');
            if (!empty($nvdKey)) {
                $headers['apiKey'] = $nvdKey;
            }

            $response = Http::timeout(12)
                ->withHeaders($headers)
                ->get(self::NVD_API_BASE, [
                    'cveId' => $normalizedId,
                ]);

            if (!$response->successful()) {
                Log::warning("[NvdApiService] HTTP {$response->status()} saat fetch {$normalizedId}");
                return null;
            }

            $vuln = data_get($response->json(), 'vulnerabilities.0.cve');
            if (!is_array($vuln)) {
                return null;
            }

            $parsed = $this->parseVulnerability($vuln);
            Cache::put($cacheKey, $parsed, 3600);

            return $parsed;
        } catch (\Throwable $e) {
            Log::warning("[NvdApiService] Gagal fetch {$normalizedId}: {$e->getMessage()}");
            return null;
        }
    }

    /**
     * Parsing payload mentah `cve` dari NVD API v2.0 ke struktur standar RedSim.
     */
    public function parseVulnerability(array $vuln): array
    {
        $cvssV40 = data_get($vuln, 'metrics.cvssMetricV40.0.cvssData');
        $cvssV31 = data_get($vuln, 'metrics.cvssMetricV31.0.cvssData');
        $cvssV30 = data_get($vuln, 'metrics.cvssMetricV30.0.cvssData');
        $cvssV2  = data_get($vuln, 'metrics.cvssMetricV2.0.cvssData');
        $cvss    = $cvssV31 ?? $cvssV40 ?? $cvssV30 ?? $cvssV2;

        $baseSeverity = $cvss['baseSeverity']
            ?? data_get($vuln, 'metrics.cvssMetricV2.0.baseSeverity')
            ?? null;

        // Pilih deskripsi berbahasa Inggris jika tersedia
        $description = '-';
        foreach ($vuln['descriptions'] ?? [] as $descItem) {
            if (($descItem['lang'] ?? '') === 'en' && !empty($descItem['value'])) {
                $description = trim((string) $descItem['value']);
                break;
            }
        }
        if ($description === '-') {
            $description = trim((string) data_get($vuln, 'descriptions.0.value', '-'));
        }

        // Kumpulkan semua CWE ID valid
        $cwes = [];
        foreach ($vuln['weaknesses'] ?? [] as $weakness) {
            foreach ($weakness['description'] ?? [] as $d) {
                $val = trim((string) ($d['value'] ?? ''));
                if (str_starts_with(strtoupper($val), 'CWE-')) {
                    $cwes[] = strtoupper($val);
                }
            }
        }
        $cwes = array_values(array_unique($cwes));

        $affectedProducts = $this->extractAffectedProducts($vuln['configurations'] ?? []);

        $hasNvdKev = !empty($vuln['cisaExploitAdd']);
        $cisaKev = $hasNvdKev ? [
            'is_kev'             => true,
            'date_added'         => $vuln['cisaExploitAdd'] ?? null,
            'due_date'           => $vuln['cisaActionDue'] ?? null,
            'required_action'    => $vuln['cisaRequiredAction'] ?? null,
            'vulnerability_name' => $vuln['cisaVulnerabilityName'] ?? null,
            'ransomware_use'     => null,
            'source'             => 'nvd_api',
        ] : null;

        return [
            'id'                  => $vuln['id'] ?? '',
            'description'         => $description,
            'published'           => substr((string) ($vuln['published'] ?? ''), 0, 10),
            'modified'            => substr((string) ($vuln['lastModified'] ?? ''), 0, 10),
            'status'              => $vuln['vulnStatus'] ?? '-',
            'cvss_score'          => isset($cvss['baseScore']) ? (float) $cvss['baseScore'] : null,
            'cvss_severity'       => $baseSeverity ? strtoupper((string) $baseSeverity) : null,
            'cvss_vector'         => $cvss['vectorString'] ?? null,
            'attack_vector'       => $cvss['attackVector'] ?? ($cvss['accessVector'] ?? null),
            'attack_complexity'   => $cvss['attackComplexity'] ?? ($cvss['accessComplexity'] ?? null),
            'privileges_required' => $cvss['privilegesRequired'] ?? null,
            'user_interaction'    => $cvss['userInteraction'] ?? null,
            'scope'               => $cvss['scope'] ?? null,
            'conf_impact'         => $cvss['confidentialityImpact'] ?? null,
            'integ_impact'        => $cvss['integrityImpact'] ?? null,
            'avail_impact'        => $cvss['availabilityImpact'] ?? null,
            'cwe'                 => $cwes[0] ?? data_get($vuln, 'weaknesses.0.description.0.value'),
            'cwes'                => $cwes,
            'affected_products'   => $affectedProducts,
            'cisa_kev'            => $cisaKev,
            'references'          => collect($vuln['references'] ?? [])->take(5)->pluck('url')->filter()->values()->toArray(),
        ];
    }

    /**
     * Ekstrak daftar vendor/produk/batasan versi dari blok CPE `configurations` NVD.
     *
     * @return array<int, array<string, string|null>>
     */
    protected function extractAffectedProducts(array $configurations): array
    {
        $products = [];
        $seen     = [];

        foreach ($configurations as $config) {
            foreach ($config['nodes'] ?? [] as $node) {
                foreach ($node['cpeMatch'] ?? [] as $cpe) {
                    if (!($cpe['vulnerable'] ?? false)) {
                        continue;
                    }

                    $criteria = (string) ($cpe['criteria'] ?? '');
                    $parts    = explode(':', $criteria);
                    if (count($parts) < 5) {
                        continue;
                    }

                    $part    = strtolower($parts[2] ?? ''); // a = application, o = os, h = hardware
                    $vendor  = strtolower($parts[3] ?? '');
                    $product = strtolower($parts[4] ?? '');
                    $version = $parts[5] ?? '*';

                    if ($product === '' || $product === '*') {
                        continue;
                    }

                    $entry = [
                        'part'                    => $part,
                        'vendor'                  => $vendor,
                        'product'                 => $product,
                        'version'                 => ($version !== '*' && $version !== '-' && $version !== '') ? $version : null,
                        'version_start_including' => $cpe['versionStartIncluding'] ?? null,
                        'version_start_excluding' => $cpe['versionStartExcluding'] ?? null,
                        'version_end_including'   => $cpe['versionEndIncluding'] ?? null,
                        'version_end_excluding'   => $cpe['versionEndExcluding'] ?? null,
                    ];

                    $sig = implode('|', [
                        $entry['vendor'],
                        $entry['product'],
                        $entry['version'] ?? '',
                        $entry['version_start_including'] ?? '',
                        $entry['version_start_excluding'] ?? '',
                        $entry['version_end_including'] ?? '',
                        $entry['version_end_excluding'] ?? '',
                    ]);

                    if (!isset($seen[$sig])) {
                        $seen[$sig] = true;
                        $products[] = $entry;
                    }

                    if (count($products) >= 25) {
                        return $products;
                    }
                }
            }
        }

        return $products;
    }
}
