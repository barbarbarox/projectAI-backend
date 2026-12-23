<?php

namespace App\Services;

use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;

/**
 * CisaKevService
 *
 * Memeriksa status eksploitasi aktif suatu CVE pada katalog resmi
 * CISA Known Exploited Vulnerabilities (KEV) dengan cache 6 jam dan
 * fallback aman ke metadata KEV bawaan NVD API v2.0.
 */
class CisaKevService
{
    private const KEV_FEED_URL = 'https://www.cisa.gov/sites/default/files/feeds/known_exploited_vulnerabilities.json';
    private const CACHE_KEY    = 'redsim_cisa_kev_catalog_v1';
    private const FAIL_KEY     = 'redsim_cisa_kev_fetch_failed_v1';

    /**
     * Periksa apakah CVE terdaftar di katalog CISA KEV (eksploitasi aktif di lapangan).
     *
     * @param  string      $cveId   CVE ID (mis. CVE-2024-4577)
     * @param  array|null  $nvdKev  Metadata KEV opsional dari respons NVD API v2.0
     * @return array{
     *     is_kev: bool,
     *     date_added: ?string,
     *     due_date: ?string,
     *     required_action: ?string,
     *     ransomware_use: ?string,
     *     vulnerability_name: ?string,
     *     vendor_project: ?string,
     *     product: ?string,
     *     source: string
     * }
     */
    public function lookup(string $cveId, ?array $nvdKev = null): array
    {
        $normalized = strtoupper(trim($cveId));

        if ($normalized !== '' && preg_match('/^CVE-\d{4}-\d{4,}$/', $normalized)) {
            $catalog = $this->getCatalogMap();
            if (isset($catalog[$normalized])) {
                $entry = $catalog[$normalized];
                return [
                    'is_kev'             => true,
                    'date_added'         => $entry['date_added'] ?? ($nvdKev['date_added'] ?? null),
                    'due_date'           => $entry['due_date'] ?? ($nvdKev['due_date'] ?? null),
                    'required_action'    => $entry['required_action'] ?? ($nvdKev['required_action'] ?? null),
                    'ransomware_use'     => $entry['ransomware_use'] ?? null,
                    'vulnerability_name' => $entry['vulnerability_name'] ?? ($nvdKev['vulnerability_name'] ?? null),
                    'vendor_project'     => $entry['vendor_project'] ?? null,
                    'product'            => $entry['product'] ?? null,
                    'source'             => 'cisa_feed',
                ];
            }
        }

        if (!empty($nvdKev['is_kev'])) {
            return [
                'is_kev'             => true,
                'date_added'         => $nvdKev['date_added'] ?? null,
                'due_date'           => $nvdKev['due_date'] ?? null,
                'required_action'    => $nvdKev['required_action'] ?? null,
                'ransomware_use'     => $nvdKev['ransomware_use'] ?? null,
                'vulnerability_name' => $nvdKev['vulnerability_name'] ?? null,
                'vendor_project'     => null,
                'product'            => null,
                'source'             => 'nvd_api',
            ];
        }

        return [
            'is_kev'             => false,
            'date_added'         => null,
            'due_date'           => null,
            'required_action'    => null,
            'ransomware_use'     => null,
            'vulnerability_name' => null,
            'vendor_project'     => null,
            'product'            => null,
            'source'             => 'none',
        ];
    }

    /**
     * Ambil map [CVE-ID => metadata] dari feed resmi CISA KEV (di-cache 6 jam).
     *
     * @return array<string, array<string, mixed>>
     */
    protected function getCatalogMap(): array
    {
        $cached = Cache::get(self::CACHE_KEY);
        if (is_array($cached)) {
            return $cached;
        }

        if (Cache::get(self::FAIL_KEY)) {
            return [];
        }

        try {
            $response = Http::connectTimeout(5)
                ->timeout(10)
                ->acceptJson()
                ->get(self::KEV_FEED_URL);

            if (!$response->successful()) {
                Cache::put(self::FAIL_KEY, true, 600);
                Log::warning("[CisaKevService] Gagal mengunduh katalog KEV: HTTP {$response->status()}");
                return [];
            }

            $vulns = $response->json('vulnerabilities');
            if (!is_array($vulns)) {
                Cache::put(self::FAIL_KEY, true, 600);
                return [];
            }

            $map = [];
            foreach ($vulns as $item) {
                $id = strtoupper(trim((string) ($item['cveID'] ?? '')));
                if ($id === '') {
                    continue;
                }
                $map[$id] = [
                    'date_added'         => $item['dateAdded'] ?? null,
                    'due_date'           => $item['dueDate'] ?? null,
                    'required_action'    => $item['requiredAction'] ?? null,
                    'ransomware_use'     => $item['knownRansomwareCampaignUse'] ?? null,
                    'vulnerability_name' => $item['vulnerabilityName'] ?? null,
                    'vendor_project'     => $item['vendorProject'] ?? null,
                    'product'            => $item['product'] ?? null,
                ];
            }

            Cache::put(self::CACHE_KEY, $map, now()->addHours(6));
            return $map;
        } catch (\Throwable $e) {
            Cache::put(self::FAIL_KEY, true, 600);
            Log::warning('[CisaKevService] Feed CISA KEV tidak dapat dijangkau: ' . $e->getMessage());
            return [];
        }
    }
}
