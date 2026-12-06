<?php

namespace App\Http\Controllers\Analisis;

use App\Http\Controllers\Controller;
use App\Services\MLPredictionService;
use App\Services\NvdApiService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Log;

/**
 * CveIntelController — CVE Intelligence Dashboard
 *
 * Fase 2 RedSim Enhancement: Halaman analisis CVE instan menggunakan
 * Ensemble ML (RF + XGBoost) tanpa menunggu skor NIST manual.
 */
class CveIntelController extends Controller
{
    public function __construct(
        protected MLPredictionService $ml,
        protected NvdApiService $nvdApi
    ) {}

    /** Tampilkan form CVE Intelligence */
    public function form()
    {
        $mlStatus = $this->ml->isAvailable();
        return view('analisis.cve-intel', compact('mlStatus'));
    }

    /**
     * Analisis CVE ID atau CVSS vector via AJAX.
     * Returns JSON — dikonsumsi oleh Alpine.js di front-end.
     */
    public function analisis(Request $request)
    {
        $request->validate([
            'mode'    => 'required|in:cve_id,manual',
            'cve_id'  => 'required_if:mode,cve_id|nullable|string|max:30',
            'tipe'    => 'required_if:mode,manual|nullable|string|max:50',
            'tingkat' => 'required_if:mode,manual|nullable|string|max:20',
            'cwe_id'  => 'nullable|string|max:20',
            'deskripsi' => 'nullable|string|max:2000',
        ]);

        $mode = $request->input('mode');

        // ── Mode: CVE ID lookup ──────────────────────────────────────────────
        if ($mode === 'cve_id') {
            $cveId  = strtoupper(trim($request->input('cve_id')));
            $nvdData = $this->fetchNvdData($cveId);

            if (! $nvdData) {
                return response()->json([
                    'success' => false,
                    'message' => "CVE ID '{$cveId}' tidak ditemukan di NVD. Cek kembali formatnya (contoh: CVE-2024-12345).",
                ], 404);
            }

            $temuan = $this->nvdToTemuan($nvdData, $cveId);
            $prediction = $this->ml->predict($temuan);

            return response()->json([
                'success'    => true,
                'mode'       => 'cve_id',
                'cve_id'     => $cveId,
                'nvd'        => $nvdData,
                'temuan'     => $temuan,
                'prediction' => $prediction,
                'patch_deadline' => $this->patchDeadline($prediction['ensemble_severity'] ?? 'MEDIUM'),
            ]);
        }

        // ── Mode: Manual CVSS input ──────────────────────────────────────────
        $temuan = [
            'tipe'              => $request->input('tipe', 'lainnya'),
            'tingkat_keparahan' => $request->input('tingkat', 'sedang'),
            'cwe_id'            => $request->input('cwe_id', ''),
            'cve_id'            => '',
            'deskripsi'         => $request->input('deskripsi', ''),
            'tautan_referensi'  => '',
        ];

        $prediction = $this->ml->predict($temuan);

        return response()->json([
            'success'        => true,
            'mode'           => 'manual',
            'temuan'         => $temuan,
            'prediction'     => $prediction,
            'patch_deadline' => $this->patchDeadline($prediction['ensemble_severity'] ?? 'MEDIUM'),
        ]);
    }

    /** Fetch data CVE dari NVD API (delegasi ke NvdApiService) */
    private function fetchNvdData(string $cveId): ?array
    {
        return $this->nvdApi->fetchCve($cveId);
    }

    /** Konversi data NVD → format temuan untuk MLPredictionService */
    private function nvdToTemuan(array $nvd, string $cveId): array
    {
        // Map CVSS severity ke tingkat_keparahan Indonesia
        $sevMap = [
            'CRITICAL' => 'kritis',
            'HIGH'     => 'tinggi',
            'MEDIUM'   => 'sedang',
            'LOW'      => 'rendah',
            'NONE'     => 'info',
        ];

        return [
            'tipe'              => 'kerentanan',
            'tingkat_keparahan' => $sevMap[strtoupper($nvd['cvss_severity'] ?? 'MEDIUM')] ?? 'sedang',
            'cwe_id'            => $nvd['cwe'] ?? '',
            'cve_id'            => $cveId,
            'deskripsi'         => $nvd['description'] ?? '',
            'tautan_referensi'  => implode(' ', $nvd['references'] ?? []),
        ];
    }

    /** Deadline patching berdasarkan severity */
    private function patchDeadline(string $severity): array
    {
        return match(strtoupper($severity)) {
            'CRITICAL' => ['hari' => 24,  'label' => '24 jam',   'color' => '#ff4444', 'urgency' => 'SEGERA'],
            'HIGH'     => ['hari' => 72,  'label' => '72 jam',   'color' => '#ff8800', 'urgency' => 'PRIORITAS'],
            'MEDIUM'   => ['hari' => 168, 'label' => '7 hari',   'color' => '#ffc107', 'urgency' => 'TERENCANA'],
            'LOW'      => ['hari' => 720, 'label' => '30 hari',  'color' => '#28a745', 'urgency' => 'RUTIN'],
            default    => ['hari' => 0,   'label' => 'Opsional', 'color' => '#6c757d', 'urgency' => 'RENDAH'],
        };
    }
}
