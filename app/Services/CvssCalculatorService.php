<?php

namespace App\Services;

use App\Models\Temuan;
use App\Support\RsUi;
use Illuminate\Support\Collection;

/**
 * CVSSv3.1 Base Score Calculator & Finding Resolver
 *
 * Mengimplementasikan formula resmi FIRST CVSSv3.1
 * Ref: https://www.first.org/cvss/specification-document
 */
class CvssCalculatorService
{
    // ── Attack Vector ───────────────────────────────────────────────
    const AV = [
        'N' => ['label' => 'Network',          'label_id' => 'Jaringan (Jarak Jauh)', 'val' => 0.85, 'level' => 'high',   'desc' => 'Dapat dieksploitasi dari jarak jauh melalui jaringan publik/internet tanpa perlu akses fisik maupun lokal.'],
        'A' => ['label' => 'Adjacent Network', 'label_id' => 'Jaringan Lokal',        'val' => 0.62, 'level' => 'medium', 'desc' => 'Memerlukan akses ke segmen jaringan lokal/LAN atau Wi-Fi yang sama dengan target.'],
        'L' => ['label' => 'Local',            'label_id' => 'Akses Lokal',           'val' => 0.55, 'level' => 'low',    'desc' => 'Penyerang harus sudah memiliki akses lokal (shell/sesi sistem) pada mesin target.'],
        'P' => ['label' => 'Physical',         'label_id' => 'Akses Fisik',           'val' => 0.20, 'level' => 'low',    'desc' => 'Memerlukan sentuhan atau interaksi fisik langsung terhadap perangkat target.'],
    ];

    // ── Attack Complexity ────────────────────────────────────────────
    const AC = [
        'L' => ['label' => 'Low',  'label_id' => 'Rendah (Mudah)',    'val' => 0.77, 'level' => 'high',   'desc' => 'Tidak memerlukan kondisi khusus; eksploitasi dapat diulang dengan tingkat keberhasilan tinggi.'],
        'H' => ['label' => 'High', 'label_id' => 'Tinggi (Kompleks)', 'val' => 0.44, 'level' => 'medium', 'desc' => 'Memerlukan kondisi khusus, persiapan ekstra, atau konfigurasi tertentu agar serangan berhasil.'],
    ];

    // ── Privileges Required ──────────────────────────────────────────
    // Note: nilai PR berubah jika Scope = Changed
    const PR = [
        'N' => ['label' => 'None', 'label_id' => 'Tidak Perlu (Tanpa Login)', 'val_u' => 0.85, 'val_c' => 0.85, 'level' => 'high',   'desc' => 'Penyerang tidak membutuhkan akun atau hak akses apa pun sebelum melakukan serangan.'],
        'L' => ['label' => 'Low',  'label_id' => 'Rendah (Akun Dasar)',       'val_u' => 0.62, 'val_c' => 0.68, 'level' => 'medium', 'desc' => 'Penyerang memerlukan hak akses pengguna biasa/terautentikasi dasar pada sistem.'],
        'H' => ['label' => 'High', 'label_id' => 'Tinggi (Admin/Root)',       'val_u' => 0.27, 'val_c' => 0.50, 'level' => 'low',    'desc' => 'Penyerang sudah harus memiliki hak akses administratif atau level sistem tinggi.'],
    ];

    // ── User Interaction ─────────────────────────────────────────────
    const UI = [
        'N' => ['label' => 'None',     'label_id' => 'Tidak Diperlukan', 'val' => 0.85, 'level' => 'high',   'desc' => 'Eksploitasi berjalan otomatis tanpa memerlukan tindakan atau klik dari pengguna lain.'],
        'R' => ['label' => 'Required', 'label_id' => 'Diperlukan',       'val' => 0.62, 'level' => 'medium', 'desc' => 'Serangan baru berhasil jika korban melakukan aksi tertentu (mis. membuka tautan atau halaman).'],
    ];

    // ── Scope ────────────────────────────────────────────────────────
    const SCOPE = [
        'U' => ['label' => 'Unchanged', 'label_id' => 'Tidak Berubah', 'level' => 'low',  'desc' => 'Dampak kerentanan hanya terbatas pada komponen/otoritas aplikasi yang diserang.'],
        'C' => ['label' => 'Changed',   'label_id' => 'Berubah (Meluas)', 'level' => 'high', 'desc' => 'Kerentanan dapat memengaruhi sumber daya di luar cakupan komponen awal (mis. browser korban atau layanan lain).'],
    ];

    // ── CIA Impact ───────────────────────────────────────────────────
    const CIA = [
        'N' => ['label' => 'None', 'label_id' => 'Tidak Ada', 'val' => 0.00, 'level' => 'none',   'desc' => 'Tidak menimbulkan dampak pada aspek keamanan ini.'],
        'L' => ['label' => 'Low',  'label_id' => 'Terbatas',  'val' => 0.22, 'level' => 'medium', 'desc' => 'Menimbulkan dampak parsial atau terbatas, penyerang tidak menguasai sumber daya secara penuh.'],
        'H' => ['label' => 'High', 'label_id' => 'Tinggi',    'val' => 0.56, 'level' => 'high',   'desc' => 'Menimbulkan kompromi total atau dampak kritis pada aspek keamanan ini.'],
    ];

    const METRIC_META = [
        'AV' => ['name' => 'Attack Vector',        'name_id' => 'Vektor Serangan',      'group' => 'exploitability'],
        'AC' => ['name' => 'Attack Complexity',    'name_id' => 'Kompleksitas Serangan','group' => 'exploitability'],
        'PR' => ['name' => 'Privileges Required',  'name_id' => 'Hak Akses Diperlukan', 'group' => 'exploitability'],
        'UI' => ['name' => 'User Interaction',     'name_id' => 'Interaksi Pengguna',   'group' => 'exploitability'],
        'S'  => ['name' => 'Scope',                'name_id' => 'Cakupan Dampak',       'group' => 'scope'],
        'C'  => ['name' => 'Confidentiality',      'name_id' => 'Kerahasiaan (C)',      'group' => 'impact'],
        'I'  => ['name' => 'Integrity',            'name_id' => 'Integritas (I)',       'group' => 'impact'],
        'A'  => ['name' => 'Availability',         'name_id' => 'Ketersediaan (A)',     'group' => 'impact'],
    ];

    const CIA_DESC = [
        'C' => [
            'N' => 'Tidak ada kebocoran data sensitif.',
            'L' => 'Sebagian data terbatas dapat terbaca, namun tidak seluruh sistem.',
            'H' => 'Seluruh data rahasia/kredensial sensitif berisiko bocor total.',
        ],
        'I' => [
            'N' => 'Tidak ada perubahan atau manipulasi data pada target.',
            'L' => 'Sebagian data/tampilan dapat dimodifikasi secara terbatas.',
            'H' => 'Penyerang dapat memodifikasi data, konten, atau konfigurasi secara penuh.',
        ],
        'A' => [
            'N' => 'Tidak mengganggu ketersediaan atau operasional layanan.',
            'L' => 'Dapat menurunkan performa atau memicu gangguan layanan ringan.',
            'H' => 'Layanan berpotensi lumpuh total atau tidak dapat diakses pengguna.',
        ],
    ];

    /**
     * Pembulatan resmi FIRST CVSS v3.1 (Appendix A: Roundup) tanpa drift floating-point.
     */
    protected static function roundup(float $input): float
    {
        $intInput = (int) round($input * 100000);
        if (($intInput % 10000) === 0) {
            return $intInput / 100000.0;
        }

        return (floor($intInput / 10000) + 1) / 10.0;
    }

    /**
     * Hitung CVSSv3.1 Base Score dari vector components.
     *
     * @param array $v ['AV'=>'N','AC'=>'L','PR'=>'N','UI'=>'N','S'=>'U','C'=>'H','I'=>'H','A'=>'H']
     * @return array  ['score'=>float, 'severity'=>string, 'vector_string'=>string, 'iss'=>float, 'esc'=>float, 'breakdown'=>array]
     */
    public static function calculate(array $v): array
    {
        // Validasi input
        $required = ['AV', 'AC', 'PR', 'UI', 'S', 'C', 'I', 'A'];
        foreach ($required as $k) {
            if (!isset($v[$k])) {
                throw new \InvalidArgumentException("Missing CVSS component: $k");
            }
        }

        $scopeChanged = $v['S'] === 'C';

        // Nilai numerik
        $avVal  = self::AV[$v['AV']]['val']  ?? 0;
        $acVal  = self::AC[$v['AC']]['val']  ?? 0;
        $prKey  = $scopeChanged ? 'val_c' : 'val_u';
        $prVal  = self::PR[$v['PR']][$prKey] ?? 0;
        $uiVal  = self::UI[$v['UI']]['val']  ?? 0;
        $cVal   = self::CIA[$v['C']]['val']  ?? 0;
        $iVal   = self::CIA[$v['I']]['val']  ?? 0;
        $aVal   = self::CIA[$v['A']]['val']  ?? 0;

        // ISS — Impact Sub-Score
        $iss = 1 - (1 - $cVal) * (1 - $iVal) * (1 - $aVal);

        // ESS — Exploitability Sub-Score
        $ess = 8.22 * $avVal * $acVal * $prVal * $uiVal;

        // Impact Score
        if ($scopeChanged) {
            $impact = 7.52 * ($iss - 0.029) - 3.25 * pow($iss - 0.02, 15);
        } else {
            $impact = 6.42 * $iss;
        }

        // Base Score
        if ($impact <= 0) {
            $baseScore = 0.0;
        } else {
            if ($scopeChanged) {
                $raw = min(1.08 * ($impact + $ess), 10.0);
            } else {
                $raw = min($impact + $ess, 10.0);
            }
            $baseScore = self::roundup($raw);
        }

        // Severity rating
        $severity = match(true) {
            $baseScore <= 0.0 => 'NONE',
            $baseScore <= 3.9 => 'LOW',
            $baseScore <= 6.9 => 'MEDIUM',
            $baseScore <= 8.9 => 'HIGH',
            default           => 'CRITICAL',
        };

        $severityId = match ($severity) {
            'CRITICAL' => 'Kritis',
            'HIGH'     => 'Tinggi',
            'MEDIUM'   => 'Sedang',
            'LOW'      => 'Rendah',
            default    => 'Info',
        };

        // Vector string
        $vectorString = "CVSS:3.1/AV:{$v['AV']}/AC:{$v['AC']}/PR:{$v['PR']}/UI:{$v['UI']}/S:{$v['S']}/C:{$v['C']}/I:{$v['I']}/A:{$v['A']}";

        return [
            'score'           => $baseScore,
            'score_formatted' => number_format($baseScore, 1, '.', ''),
            'severity'        => $severity,
            'severity_id'     => $severityId,
            'vector_string'   => $vectorString,
            'iss'             => round($iss, 3),
            'esc'             => round($ess, 3),
            'impact_score'    => round(max(0.0, $impact), 3),
            'components'      => [
                'AV' => [
                    'code'     => 'AV',
                    'key'      => $v['AV'],
                    'name'     => self::METRIC_META['AV']['name'],
                    'name_id'  => self::METRIC_META['AV']['name_id'],
                    'group'    => 'exploitability',
                    'label'    => self::AV[$v['AV']]['label'] ?? $v['AV'],
                    'label_id' => self::AV[$v['AV']]['label_id'] ?? $v['AV'],
                    'level'    => self::AV[$v['AV']]['level'] ?? 'low',
                    'val'      => $avVal,
                    'desc'     => self::AV[$v['AV']]['desc'] ?? '',
                ],
                'AC' => [
                    'code'     => 'AC',
                    'key'      => $v['AC'],
                    'name'     => self::METRIC_META['AC']['name'],
                    'name_id'  => self::METRIC_META['AC']['name_id'],
                    'group'    => 'exploitability',
                    'label'    => self::AC[$v['AC']]['label'] ?? $v['AC'],
                    'label_id' => self::AC[$v['AC']]['label_id'] ?? $v['AC'],
                    'level'    => self::AC[$v['AC']]['level'] ?? 'low',
                    'val'      => $acVal,
                    'desc'     => self::AC[$v['AC']]['desc'] ?? '',
                ],
                'PR' => [
                    'code'     => 'PR',
                    'key'      => $v['PR'],
                    'name'     => self::METRIC_META['PR']['name'],
                    'name_id'  => self::METRIC_META['PR']['name_id'],
                    'group'    => 'exploitability',
                    'label'    => self::PR[$v['PR']]['label'] ?? $v['PR'],
                    'label_id' => self::PR[$v['PR']]['label_id'] ?? $v['PR'],
                    'level'    => self::PR[$v['PR']]['level'] ?? 'low',
                    'val'      => $prVal,
                    'desc'     => self::PR[$v['PR']]['desc'] ?? '',
                ],
                'UI' => [
                    'code'     => 'UI',
                    'key'      => $v['UI'],
                    'name'     => self::METRIC_META['UI']['name'],
                    'name_id'  => self::METRIC_META['UI']['name_id'],
                    'group'    => 'exploitability',
                    'label'    => self::UI[$v['UI']]['label'] ?? $v['UI'],
                    'label_id' => self::UI[$v['UI']]['label_id'] ?? $v['UI'],
                    'level'    => self::UI[$v['UI']]['level'] ?? 'low',
                    'val'      => $uiVal,
                    'desc'     => self::UI[$v['UI']]['desc'] ?? '',
                ],
                'S'  => [
                    'code'     => 'S',
                    'key'      => $v['S'],
                    'name'     => self::METRIC_META['S']['name'],
                    'name_id'  => self::METRIC_META['S']['name_id'],
                    'group'    => 'scope',
                    'label'    => self::SCOPE[$v['S']]['label'] ?? $v['S'],
                    'label_id' => self::SCOPE[$v['S']]['label_id'] ?? $v['S'],
                    'level'    => self::SCOPE[$v['S']]['level'] ?? 'low',
                    'val'      => null,
                    'desc'     => self::SCOPE[$v['S']]['desc'] ?? '',
                ],
                'C'  => [
                    'code'     => 'C',
                    'key'      => $v['C'],
                    'name'     => self::METRIC_META['C']['name'],
                    'name_id'  => self::METRIC_META['C']['name_id'],
                    'group'    => 'impact',
                    'label'    => self::CIA[$v['C']]['label'] ?? $v['C'],
                    'label_id' => self::CIA[$v['C']]['label_id'] ?? $v['C'],
                    'level'    => self::CIA[$v['C']]['level'] ?? 'none',
                    'val'      => $cVal,
                    'desc'     => self::CIA_DESC['C'][$v['C']] ?? (self::CIA[$v['C']]['desc'] ?? ''),
                ],
                'I'  => [
                    'code'     => 'I',
                    'key'      => $v['I'],
                    'name'     => self::METRIC_META['I']['name'],
                    'name_id'  => self::METRIC_META['I']['name_id'],
                    'group'    => 'impact',
                    'label'    => self::CIA[$v['I']]['label'] ?? $v['I'],
                    'label_id' => self::CIA[$v['I']]['label_id'] ?? $v['I'],
                    'level'    => self::CIA[$v['I']]['level'] ?? 'none',
                    'val'      => $iVal,
                    'desc'     => self::CIA_DESC['I'][$v['I']] ?? (self::CIA[$v['I']]['desc'] ?? ''),
                ],
                'A'  => [
                    'code'     => 'A',
                    'key'      => $v['A'],
                    'name'     => self::METRIC_META['A']['name'],
                    'name_id'  => self::METRIC_META['A']['name_id'],
                    'group'    => 'impact',
                    'label'    => self::CIA[$v['A']]['label'] ?? $v['A'],
                    'label_id' => self::CIA[$v['A']]['label_id'] ?? $v['A'],
                    'level'    => self::CIA[$v['A']]['level'] ?? 'none',
                    'val'      => $aVal,
                    'desc'     => self::CIA_DESC['A'][$v['A']] ?? (self::CIA[$v['A']]['desc'] ?? ''),
                ],
            ],
        ];
    }

    /**
     * Ekstrak dan hitung CVSS v3.1 dari string vektor (mendukung CVSS:3.1/... maupun CVSS:3.0/...).
     */
    public static function parseVector(?string $text): ?array
    {
        if (empty($text)) {
            return null;
        }

        if (!preg_match('/CVSS:3\.[01]\/AV:([NALP])\/AC:([LH])\/PR:([NLH])\/UI:([NR])\/S:([UC])\/C:([NLH])\/I:([NLH])\/A:([NLH])/i', $text, $m)) {
            return null;
        }

        return self::calculate([
            'AV' => strtoupper($m[1]),
            'AC' => strtoupper($m[2]),
            'PR' => strtoupper($m[3]),
            'UI' => strtoupper($m[4]),
            'S'  => strtoupper($m[5]),
            'C'  => strtoupper($m[6]),
            'I'  => strtoupper($m[7]),
            'A'  => strtoupper($m[8]),
        ]);
    }

    /**
     * Bentuk ringkasan naratif Bahasa Indonesia yang menjelaskan makna kombinasi 8 metrik CVSS v3.1.
     */
    public static function buildIndonesianExplanation(array $calc, ?string $judul = null): string
    {
        $c = $calc['components'] ?? [];
        $avKey = $c['AV']['key'] ?? 'N';
        $acKey = $c['AC']['key'] ?? 'L';
        $prKey = $c['PR']['key'] ?? 'N';
        $uiKey = $c['UI']['key'] ?? 'N';
        $sKey  = $c['S']['key']  ?? 'U';
        $cKey  = $c['C']['key']  ?? 'N';
        $iKey  = $c['I']['key']  ?? 'N';
        $aKey  = $c['A']['key']  ?? 'N';

        $avText = match ($avKey) {
            'N' => 'dapat diakses dari jarak jauh lewat jaringan internet (AV:N)',
            'A' => 'memerlukan akses dari jaringan lokal yang sama (AV:A)',
            'L' => 'membutuhkan akses lokal pada sistem target (AV:L)',
            default => 'memerlukan akses fisik langsung ke perangkat (AV:P)',
        };
        $acText = $acKey === 'L'
            ? 'dengan kompleksitas serangan rendah tanpa syarat konfigurasi khusus (AC:L)'
            : 'dengan kompleksitas serangan tinggi yang membutuhkan kondisi tertentu (AC:H)';
        $prText = match ($prKey) {
            'N' => 'tanpa perlu login/hak akses sebelumnya (PR:N)',
            'L' => 'memerlukan akun pengguna dengan hak akses dasar (PR:L)',
            default => 'memerlukan hak akses tingkat administrator (PR:H)',
        };
        $uiText = $uiKey === 'N'
            ? 'serta tanpa interaksi pengguna korban (UI:N)'
            : 'dan memerlukan interaksi/tindakan dari pengguna korban (UI:R)';

        $impactParts = [];
        if ($cKey !== 'N') {
            $impactParts[] = 'Kerahasiaan ' . ($cKey === 'H' ? 'Tinggi (C:H)' : 'Terbatas (C:L)');
        }
        if ($iKey !== 'N') {
            $impactParts[] = 'Integritas ' . ($iKey === 'H' ? 'Tinggi (I:H)' : 'Terbatas (I:L)');
        }
        if ($aKey !== 'N') {
            $impactParts[] = 'Ketersediaan ' . ($aKey === 'H' ? 'Tinggi (A:H)' : 'Terbatas (A:L)');
        }

        $impactSummary = empty($impactParts)
            ? 'tidak menimbulkan dampak langsung pada Kerahasiaan, Integritas, maupun Ketersediaan (C:N/I:N/A:N), sehingga bersifat informasional'
            : 'berdampak pada ' . implode(', ', $impactParts);

        $scopeText = $sKey === 'C'
            ? 'Cakupan dampak meluas melampaui komponen awal (S:C)'
            : 'Cakupan dampak terbatas pada komponen target (S:U)';

        $prefix = $judul
            ? "Skor CVSS v3.1 sebesar {$calc['score_formatted']}/10 ({$calc['severity_id']}) pada temuan ini mencerminkan celah yang "
            : "Skor CVSS v3.1 sebesar {$calc['score_formatted']}/10 ({$calc['severity_id']}) menunjukkan celah yang ";

        return "{$prefix}{$avText}, {$acText}, {$prText}, {$uiText}. {$scopeText} dan {$impactSummary}.";
    }

    /**
     * Turunkan vektor CVSS v3.1 secara deterministik berdasarkan karakteristik teknis temuan web/URL.
     */
    public static function inferVectorForFinding(array $finding): array
    {
        $tipe      = strtolower(trim((string) ($finding['tipe'] ?? '')));
        $cwe       = strtoupper(trim((string) ($finding['cwe_id'] ?? '')));
        $sev       = strtolower(trim((string) ($finding['tingkat_keparahan'] ?? 'sedang')));
        $titleText = strtolower(
            ($finding['judul'] ?? '') . ' ' .
            ($finding['lokasi'] ?? '')
        );
        $haystack  = strtolower(
            $titleText . ' ' .
            $tipe . ' ' .
            mb_substr((string) ($finding['deskripsi'] ?? ''), 0, 400)
        );

        // 0. Prioritas spesifik berbasis judul/CWE untuk mencegah false match dari deskripsi sekunder
        // 0a. Information / Version Disclosure (X-Powered-By, Server Header, CWE-200)
        if (
            $cwe === 'CWE-200'
            || str_contains($titleText, 'x-powered-by')
            || str_contains($titleText, 'versi server')
            || str_contains($titleText, 'banner')
            || str_contains($titleText, 'eksposur versi')
            || str_contains($titleText, 'eksposur informasi versi')
            || str_contains($titleText, 'version disclosure')
            || str_contains($titleText, 'information disclosure')
        ) {
            return in_array($sev, ['sedang', 'medium'], true)
                ? ['AV' => 'N', 'AC' => 'L', 'PR' => 'N', 'UI' => 'N', 'S' => 'U', 'C' => 'L', 'I' => 'N', 'A' => 'N']
                : ['AV' => 'N', 'AC' => 'H', 'PR' => 'N', 'UI' => 'N', 'S' => 'U', 'C' => 'L', 'I' => 'N', 'A' => 'N'];
        }

        // 0b. Email Anti-Spoofing (SPF / DKIM / DMARC)
        if (
            $cwe === 'CWE-290'
            || str_contains($titleText, 'spf')
            || str_contains($titleText, 'dkim')
            || str_contains($titleText, 'dmarc')
            || str_contains($titleText, 'anti-spoofing')
        ) {
            return in_array($sev, ['sedang', 'medium'], true)
                ? ['AV' => 'N', 'AC' => 'L', 'PR' => 'N', 'UI' => 'R', 'S' => 'U', 'C' => 'N', 'I' => 'L', 'A' => 'N']
                : ['AV' => 'N', 'AC' => 'H', 'PR' => 'N', 'UI' => 'R', 'S' => 'U', 'C' => 'N', 'I' => 'L', 'A' => 'N'];
        }

        // 0c. Missing Security Headers umum (termasuk CSP/X-Frame-Options/HSTS bundle)
        if (
            $tipe === 'missing_security_header'
            || $cwe === 'CWE-693'
            || str_contains($titleText, 'header keamanan')
            || str_contains($titleText, 'security header')
            || str_contains($titleText, 'x-content-type-options')
            || str_contains($titleText, 'referrer-policy')
            || str_contains($titleText, 'permissions-policy')
        ) {
            if (str_contains($titleText, 'clickjacking') || str_contains($titleText, 'x-frame-options')) {
                return ['AV' => 'N', 'AC' => 'L', 'PR' => 'N', 'UI' => 'R', 'S' => 'U', 'C' => 'N', 'I' => 'L', 'A' => 'N'];
            }
            if (str_contains($titleText, 'strict-transport-security') || str_contains($titleText, 'hsts')) {
                return ['AV' => 'N', 'AC' => 'H', 'PR' => 'N', 'UI' => 'N', 'S' => 'U', 'C' => 'H', 'I' => 'N', 'A' => 'N'];
            }
            if (str_contains($titleText, 'content-security-policy') || preg_match('/\bcsp\b/i', $titleText)) {
                return ['AV' => 'N', 'AC' => 'H', 'PR' => 'N', 'UI' => 'R', 'S' => 'C', 'C' => 'L', 'I' => 'L', 'A' => 'N'];
            }

            return in_array($sev, ['sedang', 'medium'], true)
                ? ['AV' => 'N', 'AC' => 'H', 'PR' => 'N', 'UI' => 'R', 'S' => 'U', 'C' => 'L', 'I' => 'L', 'A' => 'N']
                : ['AV' => 'N', 'AC' => 'H', 'PR' => 'N', 'UI' => 'R', 'S' => 'U', 'C' => 'L', 'I' => 'N', 'A' => 'N'];
        }

        // 1. RCE / Command Injection / Deserialization
        if (
            in_array($tipe, ['rce', 'command_injection', 'deserialization'], true)
            || in_array($cwe, ['CWE-78', 'CWE-94', 'CWE-502'], true)
            || str_contains($titleText, 'remote code execution')
            || str_contains($titleText, 'command injection')
            || str_contains($haystack, 'php2shell')
            || str_contains($haystack, 'toolshell')
        ) {
            return ['AV' => 'N', 'AC' => 'L', 'PR' => 'N', 'UI' => 'N', 'S' => 'U', 'C' => 'H', 'I' => 'H', 'A' => 'H'];
        }

        // 2. SQL Injection
        if (
            in_array($tipe, ['sqli', 'sql_injection'], true)
            || $cwe === 'CWE-89'
            || str_contains($titleText, 'sql injection')
        ) {
            return in_array($sev, ['kritis', 'critical'], true)
                ? ['AV' => 'N', 'AC' => 'L', 'PR' => 'N', 'UI' => 'N', 'S' => 'U', 'C' => 'H', 'I' => 'H', 'A' => 'H']
                : ['AV' => 'N', 'AC' => 'L', 'PR' => 'L', 'UI' => 'N', 'S' => 'U', 'C' => 'H', 'I' => 'H', 'A' => 'N'];
        }

        // 3. Subdomain Takeover
        if ($tipe === 'subdomain_takeover' || str_contains($haystack, 'subdomain takeover') || str_contains($haystack, 'dangling cname')) {
            return ['AV' => 'N', 'AC' => 'L', 'PR' => 'N', 'UI' => 'N', 'S' => 'C', 'C' => 'L', 'I' => 'H', 'A' => 'L'];
        }

        // 4. Web Defacement / Judol / Backdoor
        if ($tipe === 'defacement_or_seo_spam' || str_contains($haystack, 'defacement') || str_contains($haystack, 'perjudian') || str_contains($haystack, 'seo-spam')) {
            return in_array($sev, ['kritis', 'critical'], true)
                ? ['AV' => 'N', 'AC' => 'L', 'PR' => 'N', 'UI' => 'N', 'S' => 'U', 'C' => 'H', 'I' => 'H', 'A' => 'H']
                : ['AV' => 'N', 'AC' => 'L', 'PR' => 'N', 'UI' => 'N', 'S' => 'U', 'C' => 'L', 'I' => 'H', 'A' => 'L'];
        }

        // 5. Exposed Admin / Management Portal
        if ($tipe === 'exposed_admin_interface' || str_contains($titleText, 'portal admin') || str_contains($titleText, 'antarmuka manajemen') || str_contains($titleText, 'phpmyadmin')) {
            if (in_array($sev, ['kritis', 'critical'], true)) {
                return ['AV' => 'N', 'AC' => 'L', 'PR' => 'N', 'UI' => 'N', 'S' => 'U', 'C' => 'H', 'I' => 'H', 'A' => 'H'];
            }
            if (in_array($sev, ['tinggi', 'high'], true)) {
                return ['AV' => 'N', 'AC' => 'L', 'PR' => 'N', 'UI' => 'N', 'S' => 'U', 'C' => 'H', 'I' => 'L', 'A' => 'N'];
            }
            return ['AV' => 'N', 'AC' => 'H', 'PR' => 'N', 'UI' => 'N', 'S' => 'U', 'C' => 'L', 'I' => 'L', 'A' => 'N'];
        }

        // 6. Exposed Sensitive File (.env, .git, backup, sql dump)
        if ($tipe === 'exposed_sensitive_file' || str_contains($titleText, '.env') || str_contains($titleText, '.git') || str_contains($titleText, 'file sensitif')) {
            if (in_array($sev, ['kritis', 'critical'], true)) {
                return ['AV' => 'N', 'AC' => 'L', 'PR' => 'N', 'UI' => 'N', 'S' => 'U', 'C' => 'H', 'I' => 'H', 'A' => 'N'];
            }
            if (in_array($sev, ['tinggi', 'high'], true)) {
                return ['AV' => 'N', 'AC' => 'L', 'PR' => 'N', 'UI' => 'N', 'S' => 'U', 'C' => 'H', 'I' => 'N', 'A' => 'N'];
            }
            if (in_array($sev, ['rendah', 'low'], true)) {
                return ['AV' => 'N', 'AC' => 'H', 'PR' => 'N', 'UI' => 'N', 'S' => 'U', 'C' => 'L', 'I' => 'N', 'A' => 'N'];
            }
            return ['AV' => 'N', 'AC' => 'L', 'PR' => 'N', 'UI' => 'N', 'S' => 'U', 'C' => 'L', 'I' => 'N', 'A' => 'N'];
        }

        // 7. Cross-Site Scripting (XSS)
        if ($tipe === 'xss' || $cwe === 'CWE-79' || str_contains($titleText, 'cross-site scripting') || preg_match('/\bxss\b/i', $titleText)) {
            return ['AV' => 'N', 'AC' => 'L', 'PR' => 'N', 'UI' => 'R', 'S' => 'C', 'C' => 'L', 'I' => 'L', 'A' => 'N'];
        }

        // 8. CORS Misconfiguration
        if ($tipe === 'cors_misconfiguration' || $cwe === 'CWE-942' || str_contains($titleText, 'cors')) {
            return in_array($sev, ['tinggi', 'high', 'kritis', 'critical'], true)
                ? ['AV' => 'N', 'AC' => 'L', 'PR' => 'N', 'UI' => 'R', 'S' => 'U', 'C' => 'H', 'I' => 'H', 'A' => 'N']
                : ['AV' => 'N', 'AC' => 'H', 'PR' => 'N', 'UI' => 'R', 'S' => 'U', 'C' => 'H', 'I' => 'N', 'A' => 'N'];
        }

        // 9. CSRF
        if ($tipe === 'csrf' || $cwe === 'CWE-352' || str_contains($titleText, 'csrf')) {
            return ['AV' => 'N', 'AC' => 'L', 'PR' => 'N', 'UI' => 'R', 'S' => 'U', 'C' => 'N', 'I' => 'H', 'A' => 'N'];
        }

        // 10. SSRF
        if ($tipe === 'ssrf' || $cwe === 'CWE-918' || str_contains($titleText, 'ssrf')) {
            return ['AV' => 'N', 'AC' => 'L', 'PR' => 'N', 'UI' => 'N', 'S' => 'C', 'C' => 'H', 'I' => 'L', 'A' => 'N'];
        }

        // 11. Clickjacking / Missing X-Frame-Options
        if ($cwe === 'CWE-1021' || str_contains($haystack, 'clickjacking') || str_contains($haystack, 'x-frame-options')) {
            return ['AV' => 'N', 'AC' => 'L', 'PR' => 'N', 'UI' => 'R', 'S' => 'U', 'C' => 'N', 'I' => 'L', 'A' => 'N'];
        }

        // 12. HSTS / SSL / TLS Weakness
        if (
            $tipe === 'ssl_weakness'
            || in_array($cwe, ['CWE-319', 'CWE-295', 'CWE-326', 'CWE-327'], true)
            || str_contains($titleText, 'strict-transport-security')
            || str_contains($titleText, 'hsts')
            || str_contains($titleText, 'ssl')
            || str_contains($titleText, 'tls')
        ) {
            return in_array($sev, ['tinggi', 'high', 'kritis', 'critical'], true)
                ? ['AV' => 'N', 'AC' => 'H', 'PR' => 'N', 'UI' => 'N', 'S' => 'U', 'C' => 'H', 'I' => 'H', 'A' => 'N']
                : ['AV' => 'N', 'AC' => 'H', 'PR' => 'N', 'UI' => 'N', 'S' => 'U', 'C' => 'H', 'I' => 'N', 'A' => 'N'];
        }

        // 13. Cookie Security (HttpOnly / Secure / SameSite)
        if (in_array($cwe, ['CWE-614', 'CWE-1004', 'CWE-1275'], true) || str_contains($titleText, 'cookie') || str_contains($titleText, 'httponly') || str_contains($titleText, 'samesite')) {
            return in_array($sev, ['rendah', 'low'], true)
                ? ['AV' => 'N', 'AC' => 'H', 'PR' => 'N', 'UI' => 'R', 'S' => 'U', 'C' => 'L', 'I' => 'N', 'A' => 'N']
                : ['AV' => 'N', 'AC' => 'H', 'PR' => 'N', 'UI' => 'R', 'S' => 'U', 'C' => 'H', 'I' => 'N', 'A' => 'N'];
        }

        // 14. Dangerous HTTP Methods (PUT / DELETE / TRACE)
        if (str_contains($titleText, 'http method') || str_contains($titleText, 'trace') || str_contains($titleText, 'put/delete')) {
            return in_array($sev, ['tinggi', 'high'], true)
                ? ['AV' => 'N', 'AC' => 'L', 'PR' => 'N', 'UI' => 'N', 'S' => 'U', 'C' => 'N', 'I' => 'H', 'A' => 'L']
                : ['AV' => 'N', 'AC' => 'H', 'PR' => 'N', 'UI' => 'N', 'S' => 'U', 'C' => 'L', 'I' => 'L', 'A' => 'N'];
        }

        // 15. Open Port berisiko
        if (str_contains($titleText, 'port ') || $tipe === 'open_port') {
            if (in_array($sev, ['kritis', 'critical'], true)) {
                return ['AV' => 'N', 'AC' => 'L', 'PR' => 'N', 'UI' => 'N', 'S' => 'U', 'C' => 'H', 'I' => 'H', 'A' => 'H'];
            }
            if (in_array($sev, ['tinggi', 'high'], true)) {
                return ['AV' => 'N', 'AC' => 'L', 'PR' => 'N', 'UI' => 'N', 'S' => 'U', 'C' => 'H', 'I' => 'L', 'A' => 'L'];
            }
            return ['AV' => 'N', 'AC' => 'H', 'PR' => 'N', 'UI' => 'N', 'S' => 'U', 'C' => 'L', 'I' => 'L', 'A' => 'N'];
        }

        // Fallback terkalibrasi sesuai tingkat_keparahan
        return match ($sev) {
            'kritis', 'critical' => ['AV' => 'N', 'AC' => 'L', 'PR' => 'N', 'UI' => 'N', 'S' => 'U', 'C' => 'H', 'I' => 'H', 'A' => 'H'],
            'tinggi', 'high'     => ['AV' => 'N', 'AC' => 'L', 'PR' => 'N', 'UI' => 'N', 'S' => 'U', 'C' => 'H', 'I' => 'L', 'A' => 'N'],
            'sedang', 'medium'   => ['AV' => 'N', 'AC' => 'H', 'PR' => 'N', 'UI' => 'R', 'S' => 'U', 'C' => 'L', 'I' => 'L', 'A' => 'N'],
            'rendah', 'low'      => ['AV' => 'N', 'AC' => 'H', 'PR' => 'N', 'UI' => 'R', 'S' => 'U', 'C' => 'L', 'I' => 'N', 'A' => 'N'],
            default              => ['AV' => 'N', 'AC' => 'H', 'PR' => 'N', 'UI' => 'R', 'S' => 'U', 'C' => 'N', 'I' => 'N', 'A' => 'N'],
        };
    }

    /**
     * Selesaikan & verifikasi data CVSS v3.1 dari raw finding AI sebelum disimpan ke database.
     * Skor SELALU dihitung ulang memakai formula FIRST v3.1 agar 100% sinkron dengan vector string.
     *
     * @return array{cvss_score: float, cvss_vector: string, cvss_penjelasan: string}
     */
    public static function resolveFromRawFinding(array $raw): array
    {
        $rawVector = is_string($raw['cvss_vector'] ?? null) ? trim($raw['cvss_vector']) : '';
        $parsed    = self::parseVector($rawVector);

        if (!$parsed && is_string($raw['deskripsi'] ?? null)) {
            $parsed = self::parseVector($raw['deskripsi']);
        }

        if (!$parsed) {
            $parsed = self::calculate(self::inferVectorForFinding($raw));
        }

        $penjelasan = is_string($raw['cvss_penjelasan'] ?? null) ? trim($raw['cvss_penjelasan']) : '';
        if ($penjelasan === '') {
            $penjelasan = self::buildIndonesianExplanation($parsed, is_string($raw['judul'] ?? null) ? $raw['judul'] : null);
        }

        return [
            'cvss_score'      => $parsed['score'],
            'cvss_vector'     => $parsed['vector_string'],
            'cvss_penjelasan' => $penjelasan,
        ];
    }

    /**
     * Selesaikan detail CVSS v3.1 lengkap untuk satu record Temuan (mendukung scan baru maupun lama di DB).
     */
    public static function resolveForTemuan(Temuan $temuan): array
    {
        $source = 'estimated';
        $calc   = null;

        if (!empty($temuan->cvss_vector)) {
            $calc = self::parseVector($temuan->cvss_vector);
            if ($calc !== null) {
                $source = 'ai_verified';
            }
        }

        if ($calc === null && !empty($temuan->deskripsi)) {
            $calc = self::parseVector($temuan->deskripsi);
            if ($calc !== null) {
                $source = 'ai_verified';
            }
        }

        if ($calc === null) {
            $calc = self::calculate(self::inferVectorForFinding([
                'tipe'              => $temuan->tipe,
                'tingkat_keparahan' => $temuan->tingkat_keparahan,
                'judul'             => $temuan->judul,
                'deskripsi'         => $temuan->deskripsi,
                'lokasi'            => $temuan->lokasi,
                'cwe_id'            => $temuan->cwe_id,
            ]));
            $source = 'estimated';
        }

        $summaryId  = self::buildIndonesianExplanation($calc, $temuan->judul);
        $penjelasan = trim((string) ($temuan->cvss_penjelasan ?? ''));
        if ($penjelasan === '') {
            $penjelasan = $summaryId;
        }

        $sevForTone = match ($calc['severity']) {
            'CRITICAL' => 'kritis',
            'HIGH'     => 'tinggi',
            'MEDIUM'   => 'sedang',
            'LOW'      => 'rendah',
            default    => 'info',
        };

        return array_merge($calc, [
            'penjelasan'   => $penjelasan,
            'summary_id'   => $summaryId,
            'source'       => $source,
            'source_label' => $source === 'ai_verified'
                ? 'Terverifikasi rumus FIRST CVSS v3.1'
                : 'Dihitung otomatis via rumus FIRST CVSS v3.1',
            'tone'         => RsUi::getSeverityTone($sevForTone),
        ]);
    }

    /**
     * Ringkasan statistik CVSS v3.1 untuk kumpulan temuan pada satu hasil pemindaian URL.
     */
    public static function summarizeForFindings(Collection $temuans): array
    {
        if ($temuans->isEmpty()) {
            return [
                'count'        => 0,
                'max_score'    => null,
                'avg_score'    => null,
                'max_severity' => 'NONE',
                'max_tone'     => RsUi::getSeverityTone('info'),
                'counts'       => ['critical' => 0, 'high' => 0, 'medium' => 0, 'low' => 0, 'none' => 0],
            ];
        }

        $scores = [];
        $counts = ['critical' => 0, 'high' => 0, 'medium' => 0, 'low' => 0, 'none' => 0];

        foreach ($temuans as $t) {
            $detail   = self::resolveForTemuan($t);
            $scores[] = (float) $detail['score'];
            $key      = strtolower($detail['severity']);
            if (isset($counts[$key])) {
                $counts[$key]++;
            } else {
                $counts['none']++;
            }
        }

        $maxScore = max($scores);
        $avgScore = round(array_sum($scores) / count($scores), 1);

        $maxSev = match (true) {
            $maxScore >= 9.0 => 'kritis',
            $maxScore >= 7.0 => 'tinggi',
            $maxScore >= 4.0 => 'sedang',
            $maxScore > 0.0  => 'rendah',
            default          => 'info',
        };

        return [
            'count'        => count($scores),
            'max_score'    => number_format($maxScore, 1, '.', ''),
            'avg_score'    => number_format($avgScore, 1, '.', ''),
            'max_severity' => $maxSev,
            'max_tone'     => RsUi::getSeverityTone($maxSev),
            'counts'       => $counts,
        ];
    }

    /**
     * Hitung RedSim Composite Risk Score (formula transparan).
     *
     * Risk Score = (CVSS × 0.4) + (Exploitability × 0.3) + (Asset Value × 0.3)
     */
    public static function calculateRiskScore(float $cvssScore, float $exploitability, float $assetValue): array
    {
        // Normalisasi ke 0-1
        $cvssNorm  = $cvssScore / 10;
        $exploitN  = min(max($exploitability, 0), 1);
        $assetN    = min(max($assetValue, 0), 1);

        $riskRaw   = ($cvssNorm * 0.4) + ($exploitN * 0.3) + ($assetN * 0.3);
        $riskScore = round(min($riskRaw * 5, 5), 2);  // scale ke 0-5

        $riskLevel = match(true) {
            $riskScore >= 4.5  => 'EXTREME',
            $riskScore >= 3.5  => 'HIGH',
            $riskScore >= 2.0  => 'MODERATE',
            $riskScore >= 1.0  => 'LOW',
            default            => 'MINIMAL',
        };

        return [
            'risk_score'       => $riskScore,
            'risk_level'       => $riskLevel,
            'formula'          => [
                'cvss_contrib'        => round($cvssNorm * 0.4, 3),
                'exploit_contrib'     => round($exploitN * 0.3, 3),
                'asset_contrib'       => round($assetN * 0.3, 3),
            ],
            'inputs' => [
                'cvss_score'     => $cvssScore,
                'exploitability' => $exploitN,
                'asset_value'    => $assetN,
            ],
        ];
    }

    /**
     * Definisi metric yang bisa digunakan oleh front-end.
     */
    public static function getMetrics(): array
    {
        return [
            'AV' => ['label' => 'Attack Vector',          'options' => self::AV],
            'AC' => ['label' => 'Attack Complexity',       'options' => self::AC],
            'PR' => ['label' => 'Privileges Required',     'options' => array_map(fn($v) => [...$v, 'val' => $v['val_u']], self::PR)],
            'UI' => ['label' => 'User Interaction',        'options' => self::UI],
            'S'  => ['label' => 'Scope',                   'options' => self::SCOPE],
            'C'  => ['label' => 'Confidentiality Impact',  'options' => self::CIA],
            'I'  => ['label' => 'Integrity Impact',        'options' => self::CIA],
            'A'  => ['label' => 'Availability Impact',     'options' => self::CIA],
        ];
    }
}
