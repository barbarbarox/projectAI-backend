<?php

namespace App\Services;

use App\Models\AppSetting;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;

class WhatsappService
{
    protected string $baseUrl;
    protected string $apiKey;
    protected string $sessionId;
    protected string $senderNumber;

    public function __construct()
    {
        // Semua konfigurasi bisa diatur dari admin panel (tabel app_settings), fallback ke .env
        $this->baseUrl = rtrim($this->getSettingValue('openwa_base_url', env('OPENWA_BASE_URL', 'http://localhost:3000')), '/');
        $this->apiKey = $this->getSettingValue('openwa_api_key', env('OPENWA_API_KEY', ''));
        $this->sessionId = $this->getSettingValue('openwa_session_id', env('OPENWA_SESSION_ID', 'default'));
        $this->senderNumber = $this->getSettingValue('wa_sender_number', env('OPENWA_SENDER_NUMBER', ''));
    }

    /**
     * Ambil nilai setting dari database, fallback ke default.
     */
    protected function getSettingValue(string $key, mixed $default = null): string
    {
        try {
            return AppSetting::getValue($key, $default) ?? $default;
        } catch (\Exception $e) {
            return $default ?? '';
        }
    }


    /**
     * Alias method untuk sendText agar kompatibel dengan pemanggil service.
     */
    public function sendText(string $phone, string $message): bool
    {
        return $this->sendMessage($phone, $message);
    }

    /**
     * Kirim pesan WhatsApp via OpenWA API Gateway.
     *
     * @param string $phone Nomor telepon tujuan (format: 628xxxxxxxxx)
     * @param string $message Isi pesan
     * @return bool
     */
    public function sendMessage(string $phone, string $message): bool
    {
        if (empty($this->apiKey)) {
            Log::error('OpenWA API key belum dikonfigurasi.');
            return false;
        }

        // Pastikan format nomor menggunakan @c.us suffix untuk OpenWA
        $chatId = $this->formatChatId($phone);

        try {
            $response = Http::timeout(10)->withHeaders([
                'X-Api-Key' => $this->apiKey,
                'Content-Type' => 'application/json',
            ])->post($this->getApiUrl("/sessions/{$this->sessionId}/messages/send-text"), [
                'chatId' => $chatId,
                'text' => $message,
            ]);

            if ($response->successful()) {
                $data = $response->json();
                Log::info("OpenWA pesan terkirim ke: {$phone}", ['response' => $data]);
                return true;
            }

            // Self-healing: jika sesi OpenWA mati/belum start, coba hidupkan sesi otomatis lalu retry 1x
            if (in_array($response->status(), [400, 404, 422, 500, 503], true)) {
                Log::warning("OpenWA send gagal (HTTP {$response->status()}), mencoba auto-start session '{$this->sessionId}'...");
                $this->ensureSessionActive(true);
                usleep(1500000); // tunggu 1.5 detik

                $retryResp = Http::timeout(10)->withHeaders([
                    'X-Api-Key' => $this->apiKey,
                    'Content-Type' => 'application/json',
                ])->post($this->getApiUrl("/sessions/{$this->sessionId}/messages/send-text"), [
                    'chatId' => $chatId,
                    'text' => $message,
                ]);

                if ($retryResp->successful()) {
                    Log::info("OpenWA pesan berhasil terkirim setelah auto-recovery ke: {$phone}");
                    return true;
                }
            }

            Log::error("OpenWA HTTP error: {$response->status()} - {$response->body()}");
            return false;
        } catch (\Exception $e) {
            Log::error("OpenWA send failed: " . $e->getMessage());
            return false;
        }
    }

    /**
     * Format nomor telepon ke chatId OpenWA (628xxx → 628xxx@c.us)
     */
    protected function formatChatId(string $phone): string
    {
        // Hapus karakter non-numerik
        $phone = preg_replace('/[^0-9]/', '', $phone);

        // Konversi 08xx → 628xx
        if (str_starts_with($phone, '0')) {
            $phone = '62' . substr($phone, 1);
        }

        // Konversi +62 → 62 (jika masih ada prefix +)
        if (str_starts_with($phone, '+')) {
            $phone = substr($phone, 1);
        }

        return $phone . '@c.us';
    }

    /**
     * Pastikan Base URL selalu diakhiri dengan /api jika belum ada
     */
    protected function getApiUrl(string $endpoint): string
    {
        $base = rtrim($this->baseUrl, '/');
        if (!str_ends_with($base, '/api')) {
            $base .= '/api';
        }
        return $base . $endpoint;
    }

    /**
     * Cek status koneksi sesi WhatsApp di OpenWA.
     */
    public function checkSessionStatus(): array
    {
        try {
            $response = Http::timeout(5)->withHeaders([
                'X-Api-Key' => $this->apiKey,
            ])->get($this->getApiUrl("/sessions/{$this->sessionId}"));

            if ($response->successful()) {
                $json = $response->json();
                if (is_array($json)) {
                    return $json;
                }
                return ['status' => 'error', 'message' => 'Response bukan JSON. Pastikan Base URL sudah benar dan mengarah ke API.'];
            }

            return ['status' => 'error', 'message' => $response->body()];
        } catch (\Exception $e) {
            return ['status' => 'error', 'message' => $e->getMessage()];
        }
    }

    /**
     * Start / inisialisasi sesi WhatsApp (membuat QR Code).
     */
    public function startSession(): array
    {
        try {
            $response = Http::timeout(10)->withHeaders([
                'X-Api-Key' => $this->apiKey,
            ])->post($this->getApiUrl("/sessions/{$this->sessionId}/start"));

            return $response->json() ?? ['status' => 'error', 'message' => $response->body()];
        } catch (\Exception $e) {
            return ['status' => 'error', 'message' => $e->getMessage()];
        }
    }

    /**
     * Logout / putuskan tautan sesi WhatsApp.
     */
    public function logoutSession(): array
    {
        try {
            $response = Http::timeout(10)->withHeaders([
                'X-Api-Key' => $this->apiKey,
            ])->post($this->getApiUrl("/sessions/{$this->sessionId}/logout"));

            return $response->json() ?? ['status' => 'error', 'message' => $response->body()];
        } catch (\Exception $e) {
            return ['status' => 'error', 'message' => $e->getMessage()];
        }
    }

    /**
     * Ambil data QR Code sesi WhatsApp jika dalam status qr_ready.
     */
    public function getQrCode(): ?string
    {
        try {
            $response = Http::timeout(5)->withHeaders([
                'X-Api-Key' => $this->apiKey,
            ])->get($this->getApiUrl("/sessions/{$this->sessionId}/qr"));

            if ($response->successful()) {
                $json = $response->json();
                return $json['qrCode'] ?? null;
            }
            return null;
        } catch (\Exception $e) {
            return null;
        }
    }

    /**
     * Kirim kode OTP via WhatsApp.
     */
    public function sendOtp(string $phone, string $otpCode): bool
    {
        $message = "🔐 *Kode OTP RedSim*\n\n"
            . "Kode verifikasi Anda: *{$otpCode}*\n\n"
            . "Kode ini berlaku selama 5 menit.\n"
            . "Jangan bagikan kode ini kepada siapapun.\n\n"
            . "— Tim RedSim";

        return $this->sendMessage($phone, $message);
    }

    /**
     * Kirim notifikasi login berhasil via WhatsApp.
     */
    public function sendLoginNotification(string $phone, string $userName, string $method = 'email'): bool
    {
        $waktu = now()->setTimezone('Asia/Jakarta')->format('d M Y, H:i:s') . ' WIB';

        $message = "🔔 *Notifikasi Login RedSim*\n\n"
            . "Halo *{$userName}*,\n\n"
            . "Akun Anda baru saja berhasil login ke sistem RedSim.\n\n"
            . "📅 Waktu: {$waktu}\n"
            . "🔑 Metode: {$method}\n\n"
            . "Jika ini bukan Anda, segera amankan akun Anda.\n\n"
            . "— Tim RedSim";

        return $this->sendMessage($phone, $message);
    }

    /**
     * Kirim notifikasi scan selesai via WhatsApp.
     */
    public function sendScanComplete(string $phone, string $userName, string $target, string $tipeScan, ?int $skorKeamanan = null): bool
    {
        $waktu = now()->setTimezone('Asia/Jakarta')->format('d M Y, H:i:s') . ' WIB';
        $skorText = $skorKeamanan !== null ? "{$skorKeamanan}/100" : 'N/A';

        $message = "✅ *Hasil Scan RedSim*\n\n"
            . "Halo *{$userName}*,\n\n"
            . "Scan Anda telah selesai diproses!\n\n"
            . "📌 Target: {$target}\n"
            . "🔍 Tipe: {$tipeScan}\n"
            . "🛡️ Skor Keamanan: {$skorText}\n"
            . "📅 Waktu: {$waktu}\n\n"
            . "Silakan cek dashboard RedSim untuk melihat hasil lengkap.\n\n"
            . "— Tim RedSim";

        return $this->sendMessage($phone, $message);
    }

    /**
     * Kirim link verifikasi akun via WhatsApp.
     */
    public function sendVerificationLink(string $phone, string $userName, string $verificationUrl): bool
    {
        $message = "🔐 *Verifikasi Akun RedSim*\n\n"
            . "Halo *{$userName}*,\n\n"
            . "Terima kasih telah mendaftar di platform RedSim.\n"
            . "Klik link berikut untuk memverifikasi akun Anda:\n\n"
            . "{$verificationUrl}\n\n"
            . "⏰ Link ini berlaku selama *30 menit*.\n"
            . "Jika Anda tidak merasa mendaftar di RedSim, abaikan pesan ini.\n\n"
            . "— Tim RedSim";

        return $this->sendMessage($phone, $message);
    }

    /**
     * Kirim link reset password via WhatsApp.
     */
    public function sendPasswordResetLink(string $phone, string $resetUrl): bool
    {
        $message = "🔐 *Reset Password RedSim*\n\n"
            . "Anda meminta untuk mereset kata sandi akun RedSim Anda.\n\n"
            . "Klik link berikut untuk mengatur kata sandi baru:\n"
            . "{$resetUrl}\n\n"
            . "⏰ Link ini berlaku selama *5 menit*.\n"
            . "Jika Anda tidak meminta reset password, abaikan pesan ini.\n\n"
            . "— Tim RedSim";

        return $this->sendMessage($phone, $message);
    }

    /**
     * Kirim notifikasi alert integritas website via WhatsApp.
     *
     * @param string $phone     Nomor tujuan
     * @param array  $alertData ['monitor_name','target_url','alert_type','severity','diff_score','ai_summary','alert_id']
     */
    public function sendIntegrityAlert(string $phone, array $alertData): bool
    {
        $icon = match ($alertData['severity'] ?? 'info') {
            'critical' => '🚨',
            'high'     => '⚠️',
            'warning'  => '⚡',
            default    => 'ℹ️',
        };

        $severityLabel = match ($alertData['severity'] ?? 'info') {
            'critical' => 'KRITIS',
            'high'     => 'TINGGI',
            'warning'  => 'PERINGATAN',
            default    => 'INFO',
        };

        $waktu     = now()->setTimezone('Asia/Jakarta')->format('d M Y, H:i:s') . ' WIB';
        $diffScore = $alertData['diff_score'] ?? 0;
        $name      = $alertData['monitor_name'] ?? $alertData['target_url'] ?? '-';
        $alertType = $alertData['alert_type'] ?? 'Perubahan Terdeteksi';
        $paths     = !empty($alertData['affected_paths']) && is_array($alertData['affected_paths'])
            ? implode(', ', $alertData['affected_paths'])
            : '/';

        $message = "{$icon} *ALERT INTEGRITAS WEBSITE — RedSim*\n\n"
            . "Monitor : *{$name}*\n"
            . "Target  : {$alertData['target_url']}\n"
            . "Halaman : `{$paths}`\n"
            . "Waktu   : {$waktu}\n"
            . "Tipe    : {$alertType}\n"
            . "Risiko  : *{$severityLabel}* (Skor Perubahan: {$diffScore}/100)\n";

        if (!empty($alertData['ai_summary'])) {
            $message .= "\n📋 *Ringkasan AI:*\n{$alertData['ai_summary']}\n";
        }

        $message .= "\nℹ️ _Notifikasi berikutnya untuk perubahan yang sama ditahan otomatis agar tidak spam, namun pemeriksaan berkala tetap berjalan._\n"
            . "🔗 Lihat detail di dashboard RedSim untuk mengambil tindakan.\n\n— Tim RedSim";

        return $this->sendMessage($phone, $message);
    }

    /**
     * Kirim peringatan otomatis WhatsApp ketika hasil pemindaian menemukan kerentanan
     * berstatus Kritis atau memiliki skor CVSS v3.1 >= 9.0.
     *
     * @param  string  $phone             Nomor tujuan (user / admin)
     * @param  string  $target            Target URL atau nama file
     * @param  string  $tipeScan          url / kode
     * @param  array   $criticalFindings  Daftar temuan kritis (array of array/Temuan)
     */
    public function sendCriticalFindingAlert(
        string $phone,
        string $target,
        string $tipeScan,
        array $criticalFindings
    ): bool {
        if (empty($phone) || empty($criticalFindings)) {
            return false;
        }

        $count   = count($criticalFindings);
        $waktu   = now()->setTimezone('Asia/Jakarta')->format('d M Y, H:i') . ' WIB';
        $maxCvss = 0.0;
        $lines   = [];

        foreach (array_slice($criticalFindings, 0, 5) as $idx => $item) {
            $judul  = is_array($item) ? ($item['judul'] ?? 'Temuan Kritis') : ($item->judul ?? 'Temuan Kritis');
            $cvss   = is_array($item) ? (float) ($item['cvss_score'] ?? 0) : (float) ($item->cvss_score ?? 0);
            $vector = is_array($item) ? ($item['cvss_vector'] ?? '') : ($item->cvss_vector ?? '');
            $cve    = is_array($item) ? ($item['cve_id'] ?? '') : ($item->cve_id ?? '');
            $cwe    = is_array($item) ? ($item['cwe_id'] ?? '') : ($item->cwe_id ?? '');

            if ($cvss > $maxCvss) {
                $maxCvss = $cvss;
            }

            $refs   = implode(', ', array_filter([$cve, $cwe]));
            $refStr = $refs !== '' ? " [{$refs}]" : '';
            $scoreStr = $cvss > 0 ? 'CVSS ' . number_format($cvss, 1) : 'Kritis';
            $lines[] = ($idx + 1) . ". *{$judul}* ({$scoreStr}){$refStr}" . ($vector ? "\n   `{$vector}`" : '');
        }

        $extraNote = $count > 5 ? "\n_...dan " . ($count - 5) . " temuan kritis lainnya._\n" : '';
        $maxCvssText = $maxCvss > 0 ? number_format($maxCvss, 1) . '/10.0' : 'Kritis';

        $message = "🚨 *PERINGATAN KERENTANAN KRITIS — RedSim*\n\n"
            . "Pemindaian mendeteksi *{$count} temuan kritis* (skor CVSS v3.1 tertinggi: *{$maxCvssText}*).\n\n"
            . "📌 Target : {$target}\n"
            . "🔍 Tipe   : " . ucfirst($tipeScan) . "\n"
            . "📅 Waktu  : {$waktu}\n\n"
            . "📋 *Ringkasan Temuan Kritis:*\n"
            . implode("\n", $lines) . "\n"
            . $extraNote
            . "\n⚡ *Rekomendasi:* Segera lakukan investigasi & patching prioritas dalam 24 jam.\n"
            . "🔗 Buka dashboard RedSim untuk detail remediasi lengkap.\n\n— Tim RedSim";

        return $this->sendMessage($phone, $message);
    }

    /**
     * Pastikan sesi OpenWA tetap hidup (Self-Healing Keep-Alive).
     */
    public function ensureSessionActive(bool $forceStart = false): void
    {
        if (empty($this->apiKey)) {
            return;
        }

        try {
            if (!$forceStart) {
                $status = $this->checkSessionStatus();
                $state  = strtoupper((string) ($status['status'] ?? $status['state'] ?? ''));
                // Jika sudah connected/working/starting/qr, tidak perlu di-start ulang
                if (in_array($state, ['CONNECTED', 'WORKING', 'READY', 'STARTING', 'SCAN_QR_CODE', 'QR_READY'], true)) {
                    return;
                }
            }
            $this->startSession();
        } catch (\Throwable $e) {
            Log::debug('WhatsappService::ensureSessionActive warning: ' . $e->getMessage());
        }
    }
}

