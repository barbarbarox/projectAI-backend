<?php

namespace App\Jobs;

use App\Models\Temuan;
use App\Services\GeminiService;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Bus\Dispatchable;
use Illuminate\Queue\InteractsWithQueue;
use Illuminate\Queue\SerializesModels;
use Illuminate\Support\Facades\Log;

/**
 * Job terpisah untuk auto-generate AI Fix (panduan perbaikan/mitigasi) per temuan.
 * Berjalan independen dari analisis kerentanan utama — token tidak berbagi.
 * Dijalankan setelah setiap Temuan disimpan saat scan selesai.
 */
class GenerateAiFixTemuan implements ShouldQueue
{
    use Dispatchable, InteractsWithQueue, Queueable, SerializesModels;

    public int $tries    = 2;
    public int $timeout  = 60;
    public int $backoff  = 15;

    public function __construct(
        public readonly string $temuanId,
        public readonly ?int   $userId = null,
    ) {}

    public function handle(): void
    {
        $temuan = Temuan::with('scan')->find($this->temuanId);

        if (!$temuan) {
            Log::warning("[GenerateAiFixTemuan] Temuan {$this->temuanId} tidak ditemukan.");
            return;
        }

        // Jangan generate ulang jika sudah ada (kecuali dipanggil manual dengan force)
        if (!empty($temuan->ai_remediasi)) {
            return;
        }

        $prompt = $this->buildPrompt($temuan);

        try {
            /** @var GeminiService $gemini */
            $gemini  = app(GeminiService::class);
            $rawJson = $gemini->generate($prompt, null, true, $this->userId);

            $data = $this->parseJson($rawJson);

            if (!$data || empty($data['langkah_perbaikan'])) {
                Log::warning("[GenerateAiFixTemuan] JSON tidak valid untuk temuan {$this->temuanId}", [
                    'raw' => substr($rawJson, 0, 300),
                ]);
                return;
            }

            $temuan->update(['ai_remediasi' => $data]);

            Log::info("[GenerateAiFixTemuan] AI Fix berhasil di-generate untuk temuan {$this->temuanId}");

        } catch (\Throwable $e) {
            $isQuota = str_contains($e->getMessage(), '429')
                || str_contains($e->getMessage(), 'RESOURCE_EXHAUSTED')
                || str_contains($e->getMessage(), 'quota')
                || str_contains($e->getMessage(), 'rate limit')
                || str_contains($e->getMessage(), 'rateLimitExceeded');

            if ($isQuota) {
                // Jangan retry — tandai temuan dengan marker quota agar UI bisa menampilkan opsi retry manual
                $temuan->update([
                    'ai_remediasi' => [
                        '_error'   => 'quota',
                        '_message' => 'Kuota AI habis saat generate panduan perbaikan. Klik tombol "Generate AI Fix" untuk mencoba lagi.',
                    ],
                ]);
                Log::warning("[GenerateAiFixTemuan] Kuota AI habis untuk temuan {$this->temuanId}");
                return; // Jangan lempar — cegah retry loop tak terbatas
            }

            Log::error("[GenerateAiFixTemuan] Gagal generate AI Fix untuk temuan {$this->temuanId}: " . $e->getMessage());
            // Lempar ulang agar job dicoba lagi (backoff 15 detik) untuk error non-quota
            throw $e;
        }
    }

    // ─────────────────────────────────────────────
    // Helpers
    // ─────────────────────────────────────────────

    private function buildPrompt(Temuan $temuan): string
    {
        $scan       = $temuan->scan;
        $tipe       = $scan?->tipe_scan      ?? 'tidak diketahui';
        $target     = $scan?->target         ?? $scan?->nama_file ?? 'tidak diketahui';
        $keparahan  = strtoupper($temuan->tingkat_keparahan ?? 'TIDAK DIKETAHUI');
        $cve        = $temuan->cve_id  ? "CVE: {$temuan->cve_id}"   : '';
        $cwe        = $temuan->cwe_id  ? "CWE: {$temuan->cwe_id}"   : '';
        $capec      = $temuan->capec_id ? "CAPEC: {$temuan->capec_id}" : '';
        $attck      = $temuan->teknik_attck ?? '';
        $lokasi     = $temuan->lokasi       ?? '';
        $deskripsi  = $temuan->deskripsi    ?? '';
        $evidence   = $temuan->evidence->pluck('evidence_text')->filter()->implode("\n") ?? '';
        $kodeRentan = $temuan->kode_rentan
            ? "\n\nKode Rentan:\n```\n{$temuan->kode_rentan}\n```"
            : '';
        $cvssDetail = $temuan->cvss_detail;
        $cvssLine   = "{$cvssDetail['score_formatted']}/10.0 ({$cvssDetail['severity_id']}) — {$cvssDetail['vector_string']}";
        $refs       = implode(' | ', array_filter([$cve, $cwe, $capec]));
        $evidenceBlock = $evidence !== '' ? "\n- Bukti/Evidence: {$evidence}" : '';

        // Konteks scan tambahan untuk panduan yang lebih spesifik
        $techStack = '';
        if ($scan?->data_mentah && is_array($scan->data_mentah)) {
            $tek = $scan->data_mentah['teknologi'] ?? [];
            if (!empty($tek)) {
                $techStack = "\n- Teknologi Target: " . implode(', ', array_slice($tek, 0, 10));
            }
        }

        return <<<PROMPT
Kamu adalah Security Engineer senior dan Penetration Tester berpengalaman 15+ tahun yang ahli dalam membuat panduan perbaikan kelemahan keamanan yang ACTIONABLE, SPESIFIK, dan LANGSUNG BISA DITERAPKAN.

KONTEKS TEMUAN (dari hasil pemindaian otomatis RedSim):
- Judul: {$temuan->judul}
- Tingkat Keparahan: {$keparahan}
- Skor & Vektor CVSS v3.1: {$cvssLine}
- Tipe Scan: {$tipe}
- Target/Sumber: {$target}{$techStack}
- Lokasi Rentan: {$lokasi}
- Referensi: {$refs}
- Teknik ATT&CK: {$attck}
- Deskripsi Teknis: {$deskripsi}{$kodeRentan}{$evidenceBlock}

INSTRUKSI PANDUAN PERBAIKAN (WAJIB DIPATUHI):
1. Panduan HARUS SPESIFIK terhadap konteks di atas — BUKAN panduan generik yang bisa berlaku untuk siapa saja
2. Hubungkan setiap langkah dengan lokasi rentan dan teknologi yang terdeteksi
3. Jika ada kode rentan di atas, buat kode PERBAIKAN LENGKAP yang siap pakai (bukan hanya deskripsi)
4. Setiap langkah perbaikan harus mencakup: APA yang diubah, BAGAIMANA caranya, MENGAPA itu lebih aman
5. Sertakan contoh konfigurasi/kode spesifik yang bisa langsung di-copy-paste
6. Prioritaskan langkah dari yang PALING MENDESAK ke yang PALING JANGKA PANJANG
7. Estimasi waktu yang REALISTIS (bukan "beberapa menit" tapi "30 menit untuk developer mid-level")
8. Seluruh respons dalam BAHASA INDONESIA yang baku dan profesional
9. Buat 3-6 langkah perbaikan, urutkan dari yang paling kritis terlebih dahulu
10. Jangan ulangi isi dari "Deskripsi Teknis" — fokus pada langkah aksi nyata yang berbeda

STANDAR KUALITAS:
- ringkasan: 2-3 kalimat menjelaskan kelemahan dalam bahasa yang bisa dipahami manajer teknis
- dampak_jika_tidak_diperbaiki: 2-3 kalimat dengan contoh skenario konkret (bukan generik)
- Setiap langkah perbaikan: detail field minimal 4-5 kalimat + kode contoh jika relevan
- referensi: sertakan standar internasional (OWASP, NIST, CIS) yang relevan

FORMAT OUTPUT JSON (hanya JSON murni, tanpa markdown, tanpa komentar):
{
  "ringkasan": "<penjelasan singkat kelemahan dalam bahasa awam teknis, 2-3 kalimat — spesifik untuk lokasi/teknologi ini>",
  "dampak_jika_tidak_diperbaiki": "<risiko konkret dengan skenario nyata jika dibiarkan — 2-3 kalimat, sebutkan data/aset yang bisa terdampak>",
  "langkah_perbaikan": [
    {
      "urutan": 1,
      "judul": "<judul langkah singkat dan actionable>",
      "detail": "<penjelasan lengkap: APA yang diubah, BAGAIMANA caranya step-by-step, MENGAPA lebih aman — min 4-5 kalimat>",
      "kode_contoh": "<kode fix yang siap pakai, atau konfigurasi server/framework — string kosong jika tidak relevan>",
      "bahasa": "<php|javascript|python|nginx|apache|bash|yaml|json|atau kosong>"
    }
  ],
  "referensi": ["OWASP A03:2021 - Injection", "CWE-79", "NIST SP 800-53 SI-10"],
  "estimasi_waktu": "<contoh: '45 menit untuk developer dengan akses server', '2 jam termasuk testing dan deployment'>",
  "tingkat_kesulitan": "<mudah|sedang|sulit>",
  "tools_disarankan": ["<nama tool spesifik yang membantu perbaikan, misal: 'ESLint dengan plugin security', 'php-cs-fixer', atau array kosong []>"],
  "verifikasi_perbaikan": "<cara memverifikasi bahwa perbaikan berhasil diterapkan — perintah, test case, atau tools yang bisa dipakai>"
}
PROMPT;
    }

    private function parseJson(string $raw): ?array
    {
        // Hapus markdown code fence jika ada
        $clean = preg_replace('/```(?:json)?\s*([\s\S]*?)```/i', '$1', $raw);
        $clean = trim($clean ?? $raw);

        // Ambil substring JSON paling luar
        $start = strpos($clean, '{');
        $end   = strrpos($clean, '}');
        if ($start === false || $end === false) {
            return null;
        }
        $jsonStr = substr($clean, $start, $end - $start + 1);

        try {
            $decoded = json_decode($jsonStr, true, 512, JSON_THROW_ON_ERROR);
            return is_array($decoded) ? $decoded : null;
        } catch (\JsonException) {
            return null;
        }
    }
}

