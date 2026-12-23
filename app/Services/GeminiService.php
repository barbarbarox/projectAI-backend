<?php

namespace App\Services;

use App\Models\UserAiConfig;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;

class GeminiService
{
    protected AIProviderService $aiProviderService;

    public function __construct(AIProviderService $aiProviderService)
    {
        $this->aiProviderService = $aiProviderService;
    }

    /**
     * Generate response menggunakan AI provider milik pengguna (mendukung teks & gambar multimodal).
     * Setiap pengguna wajib mengatur Model AI pribadi di /profil/ai (tanpa model bawaan admin).
     *
     * @param  array{mime_type: string, data: string}|null $image
     */
    public function generate(string $prompt, ?string $modelOverride = null, bool $isJson = true, ?int $userId = null, ?array $image = null, array $options = []): string
    {
        $modelOverride = !empty($modelOverride) ? trim($modelOverride) : null;

        if (!$userId) {
            throw new \RuntimeException('Model AI belum dikonfigurasi. Silakan atur Model AI pribadi Anda di menu Model AI (/profil/ai).');
        }

        $userConfig = UserAiConfig::getActiveForUser($userId);

        if (!$userConfig) {
            throw new \RuntimeException('Anda belum mengatur Model AI pribadi. Silakan hubungkan API Key atau akun Google AI Anda di halaman Model AI (/profil/ai).');
        }

        // Refresh OAuth token kalau expired
        if ($userConfig->method === 'oauth_google' && $userConfig->isTokenExpired()) {
            $userConfig = $this->refreshGoogleToken($userConfig);
        } elseif ($userConfig->method === 'oauth_openai' && $userConfig->isTokenExpired()) {
            $userConfig = $this->refreshOpenAIToken($userConfig);
        }

        $apiKey = $userConfig->getActiveKey();
        if (empty($apiKey)) {
            throw new \RuntimeException('Kunci API atau token Model AI pribadi Anda tidak valid. Silakan perbarui di halaman Model AI (/profil/ai).');
        }

        $provider = $userConfig->provider;
        $rawModel = !empty($modelOverride) ? trim($modelOverride) : (trim($userConfig->selected_model ?? '') ?: null);
        $model = $rawModel ?: (($provider === 'google') ? 'gemini-3.5-flash' : 'openai/gpt-oss-120b');

        // Track usage
        $userConfig->increment('total_requests');
        $userConfig->update(['last_used_at' => now()]);

        Log::info('AI Request via User Config', [
            'user_id' => $userId,
            'provider' => $provider,
            'model' => $model,
            'method' => $userConfig->method,
            'has_image' => !empty($image),
        ]);

        return $this->aiProviderService->generate($provider, $apiKey, $model, $prompt, $isJson, $image, $options);
    }

    /**
     * Deteksi cepat (0.5 detik) nama halaman/fitur RedSim atau topik utama yang terlihat di dalam gambar screenshot
     * agar pencarian RAG ke Pinecone redsim-self-knowlage mengambil dokumen fitur yang tepat (bukan daftar seluruh menu).
     *
     * @param  array{mime_type: string, data: string} $image
     */
    public function detectVisualFeatureQuery(array $image, ?int $userId = null): string
    {
        $detectPrompt = <<<'PROMPT'
Perhatikan screenshot ini. Identifikasi secara spesifik SATU halaman/fitur atau objek utama yang tampil di gambar ini.
Jika ini adalah layar aplikasi RedSim, perhatikan judul di bagian atas halaman atau menu sidebar kiri yang aktif (menyala merah), lalu sebutkan nama fiturnya yang paling tepat dari daftar berikut:
- Beranda / Dashboard
- Pemindai URL (Mode Biasa / Mode Intens / Verifikasi Domain)
- Hasil Pemindaian URL (Skor Keamanan, Breakdown Skor, SSL/TLS, Security Headers)
- CVE Intelligence (AI + RAG CVE Triage, NVD Live, CISA KEV, CVSS v3.1)
- Threat Hunt by CVE (ASM)
- Analisis Kode (SAST)
- Riwayat Scan / Perbandingan Pemindaian
- Hub Temuan / Generate AI Fix
- Manajemen Insiden & Remediasi (SOC)
- Red Team Lab (Kalkulator CVSS / Simulasi Serangan MITRE ATT&CK)
- Monitor Aktif Multi-Halaman
- Alert Integritas Website
- Hub Edukasi / Tantangan Keamanan / Ensiklopedia
- Leaderboard / Papan Peringkat
- Model AI (Pengaturan Model AI Pribadi)
- Area Admin (Panel Admin / Benchmark / Manajemen Pengguna / Konfigurasi WhatsApp / Kesehatan Sistem / Audit Log)

Jawab HANYA dalam 1 baris singkat berisi: nama fitur yang terlihat + elemen utama yang tampak di layar (maksimal 20 kata).
PROMPT;

        try {
            $detected = trim($this->generate($detectPrompt, 'gemini-3.1-flash-lite', false, $userId, $image, [
                'thinking_budget'  => 0,
                'max_tokens'       => 80,
                'timeout'          => 8,
                'fallback_timeout' => 8,
            ]));
            Log::info('[Vision Pre-Detect] Layar terdeteksi dari gambar: ' . $detected);
            return $detected;
        } catch (\Throwable $e) {
            Log::warning('[Vision Pre-Detect] Gagal deteksi awal gambar: ' . $e->getMessage());
            return '';
        }
    }

    /**
     * Buat gambar (Image Generation) + penjelasan teks Bahasa Indonesia untuk Chat AI.
     * Prioritas:
     *  1. Native Gemini Image Generation (gemini-2.5-flash-image / gemini-3.1-flash-image) atau OpenAI DALL-E
     *  2. Hybrid Gemini Visual Prompt Director + Raster Image Synthesis (ketika akun Gemini Free Tier terkena limit model image)
     *  3. Fallback High-Resolution Vector SVG Data URI
     *
     * @param  array{mime_type: string, data: string}|null $referenceImage
     * @return array{text: string, generated_image: string, engine: string}
     */
    public function generateImage(
        string $userPrompt,
        string $ragKonteks = '',
        ?string $modelOverride = null,
        ?int $userId = null,
        ?array $referenceImage = null
    ): array {
        // 1. Coba Native Gemini Image Generation terlebih dahulu jika Google API Key tersedia
        $googleKey = null;
        if ($userId) {
            $uConf = UserAiConfig::getActiveForUser($userId);
            if ($uConf && $uConf->provider === 'google' && $uConf->method !== 'oauth_google') {
                $googleKey = $uConf->getActiveKey();
            }
        }
        if (!$googleKey) {
            $googleKey = $this->aiProviderService->getGoogleAdminApiKeyPublic();
        }

        if ($googleKey) {
            $nativeResult = $this->aiProviderService->tryGenerateGoogleNativeImage($googleKey, $userPrompt, $referenceImage);
            if ($nativeResult !== null) {
                return $nativeResult;
            }
        }

        // 2. Gunakan LLM aktif (Gemini / Provider aktif) untuk menyusun prompt visual + penjelasan Bahasa Indonesia + SVG cadangan
        $konteksTrim = mb_substr($ragKonteks, 0, 4000);
        $directorPrompt = <<<PROMPT
Anda adalah AI Visual & Security Director RedSim. Pengguna meminta pembuatan gambar dengan instruksi:
"{$userPrompt}"

Konteks referensi RedSim (jika relevan):
{$konteksTrim}

Kembalikan HANYA format JSON valid dengan 3 field berikut:
{
  "visual_prompt": "Detailed English image generation prompt (60-90 words), cinematic modern cybersecurity / digital tech / clean illustration style, high contrast, ultra-detailed, 8k quality, matching the user request",
  "explanation": "Penjelasan lengkap dalam Bahasa Indonesia dengan format Markdown (gunakan heading ### dan bullet points) yang menjelaskan gambar yang dibuat beserta konsep keamanan atau fitur RedSim terkait",
  "svg_diagram": "<svg xmlns='http://www.w3.org/2000/svg' viewBox='0 0 800 450' width='800' height='450'>...buat ilustrasi/diagram SVG bertema gelap (#0b0f19 background, aksen merah #ef4444, sian #22d3ee, teks putih bersih) yang merepresentasikan permintaan pengguna secara visual...</svg>"
}
PROMPT;

        $visualPrompt = "cybersecurity red team command center digital illustration, dark futuristic UI, glowing red and cyan shield, high detail, 8k, {$userPrompt}";
        $explanation  = "Berikut adalah gambar ilustrasi yang dibuat berdasarkan permintaan Anda: **{$userPrompt}**.";
        $svgDiagram   = null;

        try {
            $rawJson = $this->generate($directorPrompt, $modelOverride, true, $userId, $referenceImage);
            $cleaned = trim($rawJson);
            if (preg_match('/```(?:json)?\s*([\s\S]+?)\s*```/i', $cleaned, $m)) {
                $cleaned = trim($m[1]);
            }
            $decoded = json_decode($cleaned, true);
            if (!is_array($decoded)) {
                $s = strpos($cleaned, '{');
                $e = strrpos($cleaned, '}');
                if ($s !== false && $e !== false && $e > $s) {
                    $decoded = json_decode(substr($cleaned, $s, $e - $s + 1), true);
                }
            }
            if (is_array($decoded)) {
                if (!empty($decoded['visual_prompt'])) {
                    $visualPrompt = trim((string) $decoded['visual_prompt']);
                }
                if (!empty($decoded['explanation'])) {
                    $explanation = trim((string) $decoded['explanation']);
                }
                if (!empty($decoded['svg_diagram']) && str_contains((string) $decoded['svg_diagram'], '<svg')) {
                    $svgDiagram = trim((string) $decoded['svg_diagram']);
                }
            }
        } catch (\Throwable $e) {
            Log::warning('[GeminiService::generateImage] Director prompt fallback: ' . $e->getMessage());
        }

        // 3. Sintesis gambar raster resolusi tinggi (mengunduh dari engine sintesis ke base64 agar langsung tampil & bisa diunduh)
        try {
            $seed     = random_int(1000, 999999);
            $encodedP = rawurlencode(mb_substr($visualPrompt, 0, 450));
            $imgUrl   = "https://image.pollinations.ai/prompt/{$encodedP}?width=896&height=560&nologo=true&seed={$seed}";

            $imgResp = Http::timeout(18)
                ->withHeaders(['User-Agent' => 'RedSim-AI-Assistant/2.0'])
                ->get($imgUrl);

            if ($imgResp->successful() && strlen($imgResp->body()) > 2048) {
                $mime = $imgResp->header('Content-Type') ?: 'image/jpeg';
                if (!str_starts_with($mime, 'image/')) {
                    $mime = 'image/jpeg';
                }
                $b64 = base64_encode($imgResp->body());
                return [
                    'text'            => $explanation,
                    'generated_image' => "data:{$mime};base64,{$b64}",
                    'engine'          => 'Gemini Visual Director + Flux Synthesis',
                ];
            }
        } catch (\Throwable $e) {
            Log::info('[GeminiService::generateImage] Raster synthesis fallback ke SVG: ' . $e->getMessage());
        }

        // 4. Fallback ke SVG Vector Artwork jika koneksi eksternal lambat
        if (!$svgDiagram) {
            $safeTitle = htmlspecialchars(mb_substr($userPrompt, 0, 60), ENT_QUOTES, 'UTF-8');
            $svgDiagram = <<<SVG
<svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 800 450" width="800" height="450">
  <defs>
    <linearGradient id="bg" x1="0" y1="0" x2="1" y2="1">
      <stop offset="0%" stop-color="#090d16"/>
      <stop offset="100%" stop-color="#151c2c"/>
    </linearGradient>
    <radialGradient id="glow" cx="50%" cy="50%" r="50%">
      <stop offset="0%" stop-color="#ef4444" stop-opacity="0.35"/>
      <stop offset="100%" stop-color="#ef4444" stop-opacity="0"/>
    </radialGradient>
  </defs>
  <rect width="800" height="450" fill="url(#bg)"/>
  <circle cx="400" cy="210" r="190" fill="url(#glow)"/>
  <path d="M400 75 L510 120 L510 220 C510 295 400 345 400 345 C400 345 290 295 290 220 L290 120 Z" fill="#111827" stroke="#ef4444" stroke-width="4"/>
  <path d="M365 210 L390 235 L445 180" fill="none" stroke="#22c55e" stroke-width="8" stroke-linecap="round" stroke-linejoin="round"/>
  <text x="400" y="395" text-anchor="middle" fill="#f8fafc" font-family="monospace" font-size="18" font-weight="bold">REDSIM AI VISUALIZATION</text>
  <text x="400" y="422" text-anchor="middle" fill="#94a3b8" font-family="sans-serif" font-size="14">{$safeTitle}</text>
</svg>
SVG;
        }

        return [
            'text'            => $explanation,
            'generated_image' => 'data:image/svg+xml;base64,' . base64_encode($svgDiagram),
            'engine'          => 'Gemini Vector Graphic Engine',
        ];
    }


    /**
     * Refresh Google OAuth token yang expired.
     */
    public function refreshGoogleToken(UserAiConfig $config): UserAiConfig
    {
        if (!$config->oauth_refresh_token) {
            throw new \RuntimeException('Tidak ada refresh token untuk Google OAuth.');
        }

        $clientId = config('services.google.client_id') ?: env('GOOGLE_CLIENT_ID');
        $clientSecret = config('services.google.client_secret') ?: env('GOOGLE_CLIENT_SECRET');

        $response = Http::asForm()->post('https://oauth2.googleapis.com/token', [
            'client_id' => $clientId,
            'client_secret' => $clientSecret,
            'refresh_token' => $config->oauth_refresh_token,
            'grant_type' => 'refresh_token',
        ]);

        if (!$response->successful()) {
            Log::error('Google OAuth refresh gagal: ' . $response->body());
            throw new \RuntimeException('Gagal refresh Google OAuth token.');
        }

        $data = $response->json();

        $config->update([
            'oauth_access_token' => $data['access_token'],
            'oauth_expires_at' => now()->addSeconds($data['expires_in'] ?? 3600),
            'last_verified_at' => now(),
        ]);

        return $config->fresh();
    }

    /**
     * Refresh OpenAI OAuth token yang expired.
     */
    protected function refreshOpenAIToken(UserAiConfig $config): UserAiConfig
    {
        if (!$config->oauth_refresh_token) {
            throw new \RuntimeException('Tidak ada refresh token untuk OpenAI OAuth.');
        }

        $response = Http::asForm()->post('https://auth.openai.com/oauth/token', [
            'client_id' => config('services.openai_oauth.client_id') ?: env('OPENAI_OAUTH_CLIENT_ID'),
            'client_secret' => config('services.openai_oauth.client_secret') ?: env('OPENAI_OAUTH_CLIENT_SECRET'),
            'refresh_token' => $config->oauth_refresh_token,
            'grant_type' => 'refresh_token',
        ]);

        if (!$response->successful()) {
            Log::error('OpenAI OAuth refresh gagal: ' . $response->body());
            throw new \RuntimeException('Gagal refresh OpenAI OAuth token.');
        }

        $data = $response->json();

        $config->update([
            'oauth_access_token' => $data['access_token'],
            'oauth_refresh_token' => $data['refresh_token'] ?? $config->oauth_refresh_token,
            'oauth_expires_at' => now()->addSeconds($data['expires_in'] ?? 3600),
            'last_verified_at' => now(),
        ]);

        return $config->fresh();
    }

    /**
     * Ambil daftar model yang tersedia dari konfigurasi AI pribadi pengguna.
     * Tidak lagi mengambil model bersama dari admin maupun .env.
     */
    public function getAvailableModels(?int $userId = null): array
    {
        if (!$userId) {
            return [];
        }

        $userConfig = UserAiConfig::getActiveForUser($userId);
        if (!$userConfig || empty($userConfig->getActiveKey())) {
            return [];
        }

        $models = [];
        $providerLabel = $userConfig->provider_label ?? ucfirst($userConfig->provider);

        if (!empty($userConfig->available_models) && is_array($userConfig->available_models)) {
            foreach ($userConfig->available_models as $m) {
                if (empty($m['id'])) {
                    continue;
                }
                $models[] = [
                    'id' => $m['id'],
                    'name' => $providerLabel . ' — ' . ($m['name'] ?? $m['id']),
                    'provider' => $userConfig->provider,
                    'source' => 'user',
                ];
            }
        }

        if (empty($models) && !empty($userConfig->selected_model)) {
            $models[] = [
                'id' => $userConfig->selected_model,
                'name' => $providerLabel . ' — ' . $userConfig->selected_model,
                'provider' => $userConfig->provider,
                'source' => 'user',
            ];
        }

        return $models;
    }
}
