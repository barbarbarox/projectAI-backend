<?php

namespace App\Services;

use App\Models\Scan;
use App\Models\SimulasiSerangan;
use App\Models\Temuan;
use Illuminate\Support\Str;

class SimulasiScenarioEnsureService
{
    /**
     * Persist AI-returned simulations and guarantee 1-to-1 coverage
     * so every finding produced by AI has its own dedicated simulation.
     *
     * @param array<int, Temuan> $createdTemuans Indexed in order of creation
     * @param array<int, array<string, mixed>> $rawSimulasis
     */
    public static function persistFromAiAndEnsure(
        Scan $scan,
        array $createdTemuans,
        array $rawSimulasis,
        bool $onlyIfAi = true
    ): void {
        $assignedTemuanIds = [];

        foreach ($rawSimulasis as $s) {
            if (!is_array($s) || empty($s['nama_skenario'])) {
                continue;
            }

            $matchedTemuan = null;

            // 1. Direct index match if AI provided temuan_index
            if (isset($s['temuan_index']) && is_numeric($s['temuan_index'])) {
                $idx = (int) $s['temuan_index'];
                if (isset($createdTemuans[$idx]) && !in_array($createdTemuans[$idx]->id, $assignedTemuanIds, true)) {
                    $matchedTemuan = $createdTemuans[$idx];
                }
            }

            // 2. Fuzzy similarity match on unassigned findings
            $namaSkenario    = self::flattenText($s['nama_skenario'] ?? 'Skenario Serangan', ' ');
            $narasiEksekutif = self::flattenText($s['narasi_eksekutif'] ?? '', "\n");
            $narasiTeknis    = self::flattenText($s['narasi_teknis'] ?? '', "\n");

            if (!$matchedTemuan && !empty($createdTemuans)) {
                $matchedTemuan = self::findBestMatchingTemuan(
                    trim($namaSkenario . ' ' . $narasiEksekutif . ' ' . $narasiTeknis),
                    $createdTemuans,
                    $assignedTemuanIds
                );
            }

            $payload = [
                'scan_id'          => $scan->id,
                'nama_skenario'    => Str::limit($namaSkenario ?: 'Skenario Serangan', 245, ''),
                'profil_penyerang' => self::flattenText($s['profil_penyerang'] ?? 'penyerang_oportunistik', ' '),
                'narasi_teknis'    => $narasiTeknis,
                'narasi_eksekutif' => $narasiEksekutif,
                'skor_kemungkinan' => is_numeric($s['skor_kemungkinan'] ?? null) ? (float) $s['skor_kemungkinan'] : 5.0,
                'skor_dampak'      => is_numeric($s['skor_dampak'] ?? null) ? (float) $s['skor_dampak'] : 5.0,
                'rantai_serangan'  => is_array($s['rantai_serangan'] ?? null)
                    ? array_values($s['rantai_serangan'])
                    : (!empty($s['rantai_serangan']) ? [(string) $s['rantai_serangan']] : []),
                'fase_attck'       => is_array($s['fase_attck'] ?? null)
                    ? array_values($s['fase_attck'])
                    : (!empty($s['fase_attck']) ? [(string) $s['fase_attck']] : []),
            ];

            if ($matchedTemuan) {
                $payload['temuan_id'] = $matchedTemuan->id;
                $assignedTemuanIds[] = $matchedTemuan->id;
            }

            SimulasiSerangan::create($payload);
        }

        self::ensureForScan($scan, $onlyIfAi);
    }

    protected static function flattenText(mixed $val, string $sep = "\n"): string
    {
        if (is_string($val)) {
            return $val;
        }
        if (is_numeric($val)) {
            return (string) $val;
        }
        if (is_array($val)) {
            $out = [];
            foreach ($val as $item) {
                $s = trim(self::flattenText($item, $sep));
                if ($s !== '') {
                    $out[] = $s;
                }
            }
            return implode($sep, $out);
        }
        return '';
    }

    /**
     * Guarantee every Temuan on this Scan has its own dedicated SimulasiSerangan row.
     */
    public static function ensureForScan(Scan $scan, bool $onlyIfAi = true): void
    {
        if ($onlyIfAi && $scan->mode_ai === 'tanpa_ai') {
            return;
        }

        $scan->load(['temuan', 'simulasiSerangan']);

        if ($scan->temuan->isEmpty()) {
            return;
        }

        $coveredTemuanIds = $scan->simulasiSerangan
            ->pluck('temuan_id')
            ->filter()
            ->values()
            ->all();

        $temuanAll = $scan->temuan->all();

        // Bind any unlinked existing SimulasiSerangan rows to remaining uncovered findings
        foreach ($scan->simulasiSerangan as $sim) {
            if (!empty($sim->temuan_id)) {
                continue;
            }

            $best = self::findBestMatchingTemuan(
                (string) ($sim->nama_skenario . ' ' . $sim->narasi_eksekutif . ' ' . $sim->narasi_teknis),
                $temuanAll,
                $coveredTemuanIds
            );

            if ($best) {
                $sim->update(['temuan_id' => $best->id]);
                $coveredTemuanIds[] = $best->id;
            }
        }

        // Create dedicated simulation for any remaining finding without its own simulation
        foreach ($scan->temuan as $temuan) {
            if (in_array($temuan->id, $coveredTemuanIds, true)) {
                continue;
            }

            self::createForTemuan($scan, $temuan);
            $coveredTemuanIds[] = $temuan->id;
        }
    }

    /**
     * Create a contextual SimulasiSerangan specifically tailored to a single Temuan.
     */
    public static function createForTemuan(Scan $scan, Temuan $temuan): SimulasiSerangan
    {
        $sev = strtolower((string) ($temuan->tingkat_keparahan ?? 'sedang'));
        [$kemungkinan, $dampak, $profil] = match ($sev) {
            'kritis', 'critical' => [8.5, 9.5, 'penyerang_tertarget'],
            'tinggi', 'high'     => [7.5, 8.0, 'penyerang_tertarget'],
            'sedang', 'medium'   => [5.5, 5.5, 'penyerang_oportunistik'],
            'rendah', 'low'      => [3.5, 3.0, 'script_kiddie'],
            default              => [2.5, 2.0, 'script_kiddie'],
        };

        $targetLabel = $scan->target ?: ($scan->nama_file ?: 'target');
        $lokasi = $temuan->lokasi ?: $targetLabel;
        $namaSkenario = Str::limit('Simulasi Serangan: ' . $temuan->judul, 245, '...');

        $attck = [];
        if (!empty($temuan->teknik_attck)) {
            $attck[] = trim((string) $temuan->teknik_attck);
        }
        $attck[] = 'TA0043 - Reconnaissance: T1595 Active Scanning';
        $attck[] = 'TA0001 - Initial Access: T1190 Exploit Public-Facing Application';
        if (in_array($sev, ['kritis', 'critical', 'tinggi', 'high'], true)) {
            $attck[] = 'TA0040 - Impact: Pengambilalihan atau Kebocoran Data';
        }
        $attck = array_values(array_unique(array_slice($attck, 0, 4)));

        $profile = self::classifyFindingProfile($temuan, $scan);
        $stages = self::buildDefaultStagesForProfile($temuan, $scan, $profile);
        $rantai = array_map(
            fn(array $st) => "Tahap {$st['nomor']}: {$st['judul']} — {$st['ringkasan_rencana']}",
            $stages
        );

        $narasiEksekutif = sprintf(
            'Skenario simulasi edukatif ini memetakan bagaimana kelemahan "%s" (%s) pada %s berpotensi dimanfaatkan penyerang. Langkah dianalisis bertahap menggunakan alat standar industri (Burp Suite, Terminal CLI, dan peramban uji) berdasarkan bukti hasil pemindaian.',
            $temuan->judul,
            strtoupper($sev),
            $lokasi
        );

        $narasiTeknis = sprintf(
            "Vektor target: %s\nKlasifikasi: %s%s\n%s\nAlur pengujian meliputi pengintaian permukaan serang, inspeksi transaksi HTTP/konfigurasi, pengujian payload PoC terkontrol di lingkungan simulasi RedSim, serta komparasi dampak dan mitigasi.",
            $lokasi,
            $temuan->cwe_id ?: ($temuan->tipe ?: 'Kerentanan Web'),
            $temuan->cve_id ? " ({$temuan->cve_id})" : '',
            Str::limit((string) $temuan->deskripsi, 380)
        );

        return SimulasiSerangan::create([
            'scan_id'          => $scan->id,
            'temuan_id'        => $temuan->id,
            'nama_skenario'    => $namaSkenario,
            'profil_penyerang' => $profil,
            'narasi_eksekutif' => $narasiEksekutif,
            'narasi_teknis'    => $narasiTeknis,
            'skor_kemungkinan' => $kemungkinan,
            'skor_dampak'      => $dampak,
            'rantai_serangan'  => $rantai,
            'fase_attck'       => $attck,
        ]);
    }

    /**
     * Build a structured 4-stage horizontal plan tailored to the scenario & linked finding.
     *
     * @return array<int, array<string, mixed>>
     */
    public static function buildStagePlan(SimulasiSerangan $simulasi, Scan $scan): array
    {
        $temuan = $simulasi->temuan;
        $profile = self::classifyFindingProfile($temuan, $scan, $simulasi);
        $stages = self::buildDefaultStagesForProfile($temuan, $scan, $profile);

        // Preserve meaningful stage names from existing rantai_serangan if available
        $rantai = is_array($simulasi->rantai_serangan) ? array_values($simulasi->rantai_serangan) : [];
        if (count($rantai) >= 3) {
            foreach ($stages as $i => &$stage) {
                if (!isset($rantai[$i])) {
                    continue;
                }
                $line = trim((string) $rantai[$i]);
                if ($line === '') {
                    continue;
                }
                // Extract clean short title before dash if present
                $cleaned = preg_replace('/^(Langkah|Tahap)\s*\d+\s*[:.-]\s*/iu', '', $line) ?? $line;
                $parts = preg_split('/\s*[—–\-]\s*/u', $cleaned, 2);
                if (!empty($parts[0]) && mb_strlen(trim($parts[0])) >= 4) {
                    $stage['judul'] = Str::limit(trim($parts[0]), 48);
                }
                if (!empty($parts[1])) {
                    $stage['ringkasan_rencana'] = Str::limit(trim($parts[1]), 140);
                } else {
                    $stage['ringkasan_rencana'] = Str::limit($cleaned, 140);
                }
            }
            unset($stage);
        }

        return $stages;
    }

    /**
     * Classify finding into 'browser_web', 'infra_cli', 'code_sast', or 'http_burp'
     * so each stage picks the most realistic primary tool + Burp Suite sub-menu.
     */
    public static function classifyFindingProfile(?Temuan $temuan, Scan $scan, ?SimulasiSerangan $simulasi = null): string
    {
        if ($scan->tipe_scan === 'kode') {
            return 'code_sast';
        }

        $haystack = strtolower(implode(' ', array_filter([
            $temuan?->tipe,
            $temuan?->judul,
            $temuan?->lokasi,
            $temuan?->deskripsi,
            $simulasi?->nama_skenario,
            $simulasi?->narasi_teknis,
        ])));

        foreach (['xss', 'csrf', 'clickjack', 'open redirect', 'redirect', 'defacement', 'phishing', 'frame-ancestors', 'x-frame-options', 'content-security-policy', 'csp'] as $kw) {
            if (str_contains($haystack, $kw)) {
                return 'browser_web';
            }
        }

        foreach (['ssl', 'tls', 'port', 'dns', 'spf', 'dkim', 'dmarc', 'subdomain', 'takeover', 'nmap', 'cipher', 'hsts', 'certificate', 'ssh', 'ftp'] as $kw) {
            if (str_contains($haystack, $kw)) {
                return 'infra_cli';
            }
        }

        return 'http_burp';
    }

    /**
     * Default 4-stage plan matching left-to-right operational workflow & Burp Suite tabs.
     *
     * @return array<int, array<string, mixed>>
     */
    protected static function buildDefaultStagesForProfile(?Temuan $temuan, Scan $scan, string $profile): array
    {
        $target = $temuan?->lokasi ?: $scan->target ?: ($scan->nama_file ?: 'target');
        $fokusJudul = $temuan?->judul ?: 'celah keamanan utama';

        return match ($profile) {
            'browser_web' => [
                [
                    'nomor'             => 1,
                    'judul'             => 'Pengintaian & Peta Situs',
                    'tipe'              => 'recon',
                    'fase_attck'        => 'TA0043 - Reconnaissance: T1595 Active Scanning',
                    'tool_utama'        => 'burpsuite',
                    'burp_tab'          => 'target',
                    'burp_subtab'       => 'sitemap',
                    'ringkasan_rencana' => "Memetakan endpoint dan form input di {$target} melalui Burp Target Site Map & Scope.",
                ],
                [
                    'nomor'             => 2,
                    'judul'             => 'Inspeksi HTTP & Header Kebijakan',
                    'tipe'              => 'scan',
                    'fase_attck'        => 'TA0007 - Discovery: Identifikasi Kelemahan Kontrol Web',
                    'tool_utama'        => 'burpsuite',
                    'burp_tab'          => 'proxy',
                    'burp_subtab'       => 'http_history',
                    'ringkasan_rencana' => "Menangkap transaksi HTTP & menganalisis header/parameter terkait {$fokusJudul} di Proxy & Decoder.",
                ],
                [
                    'nomor'             => 3,
                    'judul'             => 'Uji Payload di Browser & Repeater',
                    'tipe'              => 'exploit',
                    'fase_attck'        => $temuan?->teknik_attck ?: 'TA0001 - Initial Access: T1190 Exploit Web Application',
                    'tool_utama'        => 'browser',
                    'burp_tab'          => 'repeater',
                    'burp_subtab'       => 'repeater',
                    'ringkasan_rencana' => 'Mengirim payload simulasi lewat Burp Repeater & memverifikasi perilaku render di Tab Website.',
                ],
                [
                    'nomor'             => 4,
                    'judul'             => 'Komparasi Dampak & Mitigasi',
                    'tipe'              => 'post_exploit',
                    'fase_attck'        => 'TA0040 - Impact: Evaluasi Risiko & Hardening',
                    'tool_utama'        => 'burpsuite',
                    'burp_tab'          => 'comparer',
                    'burp_subtab'       => 'comparer',
                    'ringkasan_rencana' => 'Membandingkan respons baseline vs hasil uji di Comparer & menyimpan bukti ke Organizer beserta mitigasi.',
                ],
            ],
            'infra_cli' => [
                [
                    'nomor'             => 1,
                    'judul'             => 'Pengintaian DNS, Port & Layanan',
                    'tipe'              => 'recon',
                    'fase_attck'        => 'TA0043 - Reconnaissance: T1590 Gather Victim Network Info',
                    'tool_utama'        => 'terminal',
                    'burp_tab'          => 'target',
                    'burp_subtab'       => 'sitemap',
                    'ringkasan_rencana' => "Verifikasi ulang data DNS, port terbuka, atau sertifikat pada {$target} melalui Terminal CLI & Target.",
                ],
                [
                    'nomor'             => 2,
                    'judul'             => 'Audit Konfigurasi & Sidik Jari',
                    'tipe'              => 'scan',
                    'fase_attck'        => 'TA0007 - Discovery: T1046 Network Service Discovery',
                    'tool_utama'        => 'burpsuite',
                    'burp_tab'          => 'proxy',
                    'burp_subtab'       => 'http_history',
                    'ringkasan_rencana' => "Memeriksa respons layanan & header aktual untuk mengonfirmasi {$fokusJudul}.",
                ],
                [
                    'nomor'             => 3,
                    'judul'             => 'Simulasi Verifikasi Celah Infrastruktur',
                    'tipe'              => 'exploit',
                    'fase_attck'        => $temuan?->teknik_attck ?: 'TA0001 - Initial Access: Service Misconfiguration',
                    'tool_utama'        => 'terminal',
                    'burp_tab'          => 'repeater',
                    'burp_subtab'       => 'repeater',
                    'ringkasan_rencana' => 'Menyusun skenario pembuktian PoC berbasis CLI & pengujian request di Repeater (simulasi aman).',
                ],
                [
                    'nomor'             => 4,
                    'judul'             => 'Komparasi Bukti, Dampak & Mitigasi',
                    'tipe'              => 'post_exploit',
                    'fase_attck'        => 'TA0040 - Impact: Penilaian Risiko & Rekomendasi Hardening',
                    'tool_utama'        => 'burpsuite',
                    'burp_tab'          => 'comparer',
                    'burp_subtab'       => 'comparer',
                    'ringkasan_rencana' => 'Membandingkan postur rentan vs konfigurasi aman di Comparer dan merangkum langkah perbaikan.',
                ],
            ],
            'code_sast' => [
                [
                    'nomor'             => 1,
                    'judul'             => 'Pemetaan Entrypoint & Alur Taint',
                    'tipe'              => 'recon',
                    'fase_attck'        => 'TA0043 - Reconnaissance: Source-to-Sink Mapping',
                    'tool_utama'        => 'burpsuite',
                    'burp_tab'          => 'target',
                    'burp_subtab'       => 'sitemap',
                    'ringkasan_rencana' => "Memetakan rute/fungsi rentan pada {$target} ke dalam Site Map & Issue Definitions.",
                ],
                [
                    'nomor'             => 2,
                    'judul'             => 'Konstruksi Request & Inspeksi Parameter',
                    'tipe'              => 'scan',
                    'fase_attck'        => 'TA0007 - Discovery: Analisis Parameter & Sink',
                    'tool_utama'        => 'burpsuite',
                    'burp_tab'          => 'proxy',
                    'burp_subtab'       => 'http_history',
                    'ringkasan_rencana' => "Menyusun struktur request HTTP & decoding input/token yang masuk ke {$fokusJudul}.",
                ],
                [
                    'nomor'             => 3,
                    'judul'             => 'Uji Payload Repeater & Intruder',
                    'tipe'              => 'exploit',
                    'fase_attck'        => $temuan?->teknik_attck ?: 'TA0002 - Execution: T1059 Exploitation PoC',
                    'tool_utama'        => 'burpsuite',
                    'burp_tab'          => 'repeater',
                    'burp_subtab'       => 'repeater',
                    'ringkasan_rencana' => 'Menguji payload PoC di Burp Repeater/Intruder dan menyusun skrip/request uji untuk memvalidasi celah.',
                ],
                [
                    'nomor'             => 4,
                    'judul'             => 'Komparasi Respons & Kode Perbaikan',
                    'tipe'              => 'post_exploit',
                    'fase_attck'        => 'TA0040 - Impact: Evaluasi Dampak & Patch Verifikasi',
                    'tool_utama'        => 'burpsuite',
                    'burp_tab'          => 'comparer',
                    'burp_subtab'       => 'comparer',
                    'ringkasan_rencana' => 'Membandingkan respons sebelum & sesudah eksploitasi di Comparer serta merumuskan kode mitigasi aman.',
                ],
            ],
            default => [ // http_burp
                [
                    'nomor'             => 1,
                    'judul'             => 'Pemetaan Target & Endpoint',
                    'tipe'              => 'recon',
                    'fase_attck'        => 'TA0043 - Reconnaissance: T1595 Active Scanning',
                    'tool_utama'        => 'burpsuite',
                    'burp_tab'          => 'target',
                    'burp_subtab'       => 'sitemap',
                    'ringkasan_rencana' => "Menginventarisasi host, path, dan definisi isu {$fokusJudul} pada Target Site Map.",
                ],
                [
                    'nomor'             => 2,
                    'judul'             => 'Intersep & Analisis HTTP History',
                    'tipe'              => 'scan',
                    'fase_attck'        => 'TA0007 - Discovery: Inspeksi Request, Header & Cookie',
                    'tool_utama'        => 'burpsuite',
                    'burp_tab'          => 'proxy',
                    'burp_subtab'       => 'http_history',
                    'ringkasan_rencana' => 'Meninjau baseline HTTP request/response di Proxy HTTP history serta decode token/header di Decoder.',
                ],
                [
                    'nomor'             => 3,
                    'judul'             => 'Manipulasi Repeater & Fuzzing Intruder',
                    'tipe'              => 'exploit',
                    'fase_attck'        => $temuan?->teknik_attck ?: 'TA0001 - Initial Access: T1190 Exploit Public-Facing App',
                    'tool_utama'        => 'burpsuite',
                    'burp_tab'          => 'repeater',
                    'burp_subtab'       => 'repeater',
                    'ringkasan_rencana' => 'Mengubah parameter/header di Repeater dan menjalankan daftar payload uji di Intruder · Results.',
                ],
                [
                    'nomor'             => 4,
                    'judul'             => 'Komparasi Diff, Organizer & Mitigasi',
                    'tipe'              => 'post_exploit',
                    'fase_attck'        => 'TA0040 - Impact: Analisis Dampak & Remediasi',
                    'tool_utama'        => 'burpsuite',
                    'burp_tab'          => 'comparer',
                    'burp_subtab'       => 'comparer',
                    'ringkasan_rencana' => 'Membandingkan respons baseline vs tampered di Comparer, mendokumentasikan bukti di Organizer, & mitigasi.',
                ],
            ],
        };
    }

    /**
     * Match an AI simulation text against uncovered findings using keyword overlap.
     *
     * @param array<int, Temuan> $temuans
     * @param array<int, string> $excludedIds
     */
    protected static function findBestMatchingTemuan(string $simText, array $temuans, array $excludedIds): ?Temuan
    {
        $simWords = array_values(array_unique(array_filter(
            preg_split('/[^a-z0-9]+/', strtolower($simText)) ?: [],
            fn($w) => strlen($w) >= 3
        )));

        $best = null;
        $bestScore = -1;

        foreach ($temuans as $t) {
            if (in_array($t->id, $excludedIds, true)) {
                continue;
            }
            $tWords = array_unique(array_filter(
                preg_split('/[^a-z0-9]+/', strtolower($t->judul . ' ' . $t->tipe . ' ' . $t->lokasi . ' ' . $t->cwe_id)) ?: [],
                fn($w) => strlen($w) >= 3
            ));
            $overlap = count(array_intersect($simWords, $tWords));
            if ($overlap > $bestScore) {
                $bestScore = $overlap;
                $best = $t;
            }
        }

        return $best;
    }
}
