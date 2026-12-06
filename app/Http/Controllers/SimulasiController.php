<?php

namespace App\Http\Controllers;

use App\Models\Scan;
use App\Models\SimulasiSerangan;
use App\Models\UserAiConfig;
use App\Services\SimulasiScenarioEnsureService;
use App\Services\SimulasiStepEngineService;
use Barryvdh\DomPDF\Facade\Pdf;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Log;

class SimulasiController extends Controller
{
    public function __construct(protected SimulasiStepEngineService $stepEngine)
    {
    }

    /**
     * Tampilkan daftar skenario simulasi serangan untuk suatu scan.
     * Memastikan setiap temuan memiliki simulasinya masing-masing.
     */
    public function index(Scan $scan)
    {
        abort_if($scan->user_id !== Auth::id(), 403);

        SimulasiScenarioEnsureService::ensureForScan($scan);
        $scan->load(['simulasiSerangan.temuan', 'temuan']);

        return view('simulasi.index', compact('scan'));
    }

    /**
     * Tampilkan workspace simulasi serangan interaktif bertahap (kiri -> kanan).
     */
    public function show(Scan $scan, SimulasiSerangan $simulasi)
    {
        abort_if($scan->user_id !== Auth::id(), 403);
        abort_if($simulasi->scan_id !== $scan->id, 404);

        $simulasi->load(['temuan.evidence']);
        $stagePlan = SimulasiScenarioEnsureService::buildStagePlan($simulasi, $scan);

        $savedState = is_array($simulasi->tahapan_state) ? $simulasi->tahapan_state : [];
        $initialBurpState = !empty($savedState['burp_state'])
            ? $savedState['burp_state']
            : $this->stepEngine->buildInitialBurpSeed($scan, $simulasi);

        return view('simulasi.show', compact(
            'scan',
            'simulasi',
            'stagePlan',
            'initialBurpState',
            'savedState'
        ));
    }

    /**
     * Jalankan SATU tahap simulasi (1 tahap = 1 request AI khusus agar detail & realistis).
     */
    public function runStep(Request $request, Scan $scan, SimulasiSerangan $simulasi)
    {
        abort_if($scan->user_id !== Auth::id(), 403);
        abort_if($simulasi->scan_id !== $scan->id, 404);

        if ($guard = $this->ensureUserHasAiConfig()) {
            return $guard;
        }

        $validated = $request->validate([
            'step'       => 'required|integer|min:1|max:6',
            'regenerate' => 'nullable|boolean',
        ]);

        try {
            $simulasi->load('temuan.evidence');
            $result = $this->stepEngine->generateAndPersistStep(
                $scan,
                $simulasi,
                (int) $validated['step'],
                (int) Auth::id(),
                (bool) ($validated['regenerate'] ?? false)
            );

            return response()->json([
                'sukses'          => true,
                'stage'           => $result['stage'],
                'burp_state'      => $result['burp_state'],
                'summary'         => $result['summary'],
                'completed_steps' => $result['completed_steps'],
            ]);
        } catch (\Throwable $e) {
            return $this->handleAiException($e, 'Gagal menjalankan tahap simulasi AI.');
        }
    }

    /**
     * Simulasi pengiriman HTTP Request dari panel Burp Suite Repeater (sandbox AI).
     */
    public function repeaterSend(Request $request, Scan $scan, SimulasiSerangan $simulasi)
    {
        abort_if($scan->user_id !== Auth::id(), 403);
        abort_if($simulasi->scan_id !== $scan->id, 404);

        if ($guard = $this->ensureUserHasAiConfig()) {
            return $guard;
        }

        $validated = $request->validate([
            'request_raw' => 'required|string|max:8000',
            'target_host' => 'nullable|string|max:255',
        ]);

        try {
            $simulasi->load('temuan.evidence');
            $host = $validated['target_host'] ?: (parse_url((string) $scan->target, PHP_URL_HOST) ?: 'target.local');
            $res = $this->stepEngine->simulateRepeaterSend(
                $scan,
                $simulasi,
                (string) $validated['request_raw'],
                $host,
                (int) Auth::id()
            );

            return response()->json(array_merge(['sukses' => true], $res));
        } catch (\Throwable $e) {
            return $this->handleAiException($e, 'Gagal memproses permintaan Repeater.');
        }
    }

    /**
     * Reset seluruh progres tahap simulasi agar pengguna dapat mengulang dari Tahap 1.
     */
    public function reset(Scan $scan, SimulasiSerangan $simulasi)
    {
        abort_if($scan->user_id !== Auth::id(), 403);
        abort_if($simulasi->scan_id !== $scan->id, 404);

        $simulasi->load('temuan.evidence');
        $simulasi->update(['tahapan_state' => null]);

        return response()->json([
            'sukses'     => true,
            'burp_state' => $this->stepEngine->buildInitialBurpSeed($scan, $simulasi),
        ]);
    }

    /**
     * Kompatibilitas endpoint lama (/run-ai): menjalankan Tahap 1.
     */
    public function runAI(Request $request, Scan $scan, SimulasiSerangan $simulasi)
    {
        $request->merge(['step' => 1]);
        return $this->runStep($request, $scan, $simulasi);
    }

    /**
     * Export laporan simulasi berbasis teks murni ke PDF (tanpa UI alat grafis).
     */
    public function exportPDF(Request $request, Scan $scan, SimulasiSerangan $simulasi)
    {
        abort_if($scan->user_id !== Auth::id(), 403);
        abort_if($simulasi->scan_id !== $scan->id, 404);

        $simulasi->load('temuan');
        $stagePlan = SimulasiScenarioEnsureService::buildStagePlan($simulasi, $scan);

        $rawPayload = $request->input('hasilAI');
        $decoded = is_string($rawPayload) && $rawPayload !== '' ? json_decode($rawPayload, true) : null;

        $savedState = is_array($simulasi->tahapan_state) ? $simulasi->tahapan_state : [];
        $stepsMap = is_array($savedState['steps'] ?? null) ? $savedState['steps'] : [];

        if (is_array($decoded) && !empty($decoded['langkah_simulasi'])) {
            $langkahList = array_values($decoded['langkah_simulasi']);
            $summary = [
                'ringkasan_simulasi'    => $decoded['ringkasan_simulasi'] ?? ($savedState['summary']['ringkasan_simulasi'] ?? null),
                'analisis_dampak'       => $decoded['analisis_dampak'] ?? ($savedState['summary']['analisis_dampak'] ?? null),
                'vektor_serangan_utama' => $decoded['vektor_serangan_utama'] ?? ($savedState['summary']['vektor_serangan_utama'] ?? null),
                'tingkat_kesulitan'     => $decoded['tingkat_kesulitan'] ?? ($savedState['summary']['tingkat_kesulitan'] ?? 'sedang'),
                'rekomendasi_mitigasi'  => $decoded['rekomendasi_mitigasi'] ?? ($savedState['summary']['rekomendasi_mitigasi'] ?? []),
            ];
        } else {
            ksort($stepsMap);
            $langkahList = array_values($stepsMap);
            $summary = $savedState['summary'] ?? $this->stepEngine->buildRunningSummary($simulasi, $stepsMap);
        }

        if (empty($langkahList)) {
            return back()->with('error', 'Jalankan minimal 1 tahap simulasi terlebih dahulu sebelum mengunduh PDF.');
        }

        $pdf = Pdf::loadView('simulasi.pdf', [
            'scan'        => $scan,
            'simulasi'    => $simulasi,
            'stagePlan'   => $stagePlan,
            'langkahList' => $langkahList,
            'summary'     => $summary,
        ]);
        $pdf->setPaper('a4', 'portrait');

        return $pdf->download('RedSim-Simulasi-' . substr((string) $simulasi->id, 0, 8) . '.pdf');
    }

    /**
     * Ensure user has active personal AI configuration before calling AI simulation endpoints.
     */
    protected function ensureUserHasAiConfig()
    {
        $cfg = UserAiConfig::getActiveForUser((int) Auth::id());
        if (!$cfg || empty($cfg->getActiveKey())) {
            return response()->json([
                'sukses'    => false,
                'code'      => 'AI_NOT_CONFIGURED',
                'setup_url' => route('profile.ai'),
                'pesan'     => 'Anda belum mengatur Model AI pribadi. Silakan hubungkan API Key atau akun Google AI Anda terlebih dahulu di halaman Model AI (/profil/ai).',
            ], 422);
        }

        return null;
    }

    protected function handleAiException(\Throwable $e, string $fallback)
    {
        Log::error('Simulasi AI error: ' . $e->getMessage());
        $msg = $e->getMessage();

        if (str_contains($msg, 'belum mengatur Model AI') || str_contains($msg, 'belum dikonfigurasi')) {
            return response()->json([
                'sukses'    => false,
                'code'      => 'AI_NOT_CONFIGURED',
                'setup_url' => route('profile.ai'),
                'pesan'     => 'Anda belum mengatur Model AI pribadi. Silakan hubungkan API Key atau akun Google AI Anda terlebih dahulu di halaman Model AI (/profil/ai).',
            ], 422);
        }

        $status = 500;
        $pesan = $fallback;

        if (str_contains($msg, '429') || str_contains($msg, 'RESOURCE_EXHAUSTED') || str_contains($msg, 'quota')) {
            $pesan = 'Batas kuota API AI tercapai (Rate Limit). Silakan tunggu sebentar sebelum melanjutkan tahap berikutnya.';
            $status = 429;
        } elseif (str_contains($msg, '401') || str_contains($msg, '403')) {
            $pesan = 'API Key atau token AI tidak valid / kedaluwarsa. Periksa pengaturan di halaman Model AI.';
            $status = 401;
        } elseif (str_contains($msg, 'tidak menghasilkan data')) {
            $pesan = $msg;
            $status = 422;
        }

        return response()->json(['sukses' => false, 'pesan' => $pesan], $status);
    }
}
