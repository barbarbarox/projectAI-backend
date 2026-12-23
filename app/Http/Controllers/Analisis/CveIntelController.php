<?php

namespace App\Http\Controllers\Analisis;

use App\Http\Controllers\Controller;
use App\Models\UserAiConfig;
use App\Services\CveTriageService;
use App\Services\NvdApiService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;

/**
 * CveIntelController — CVE Intelligence (AI + RAG CVE Triage)
 *
 * Menggabungkan data live NVD NIST API v2.0, status eksploitasi aktif CISA KEV,
 * basis pengetahuan Dual-RAG (CWE, CAPEC, OWASP, MITRE ATT&CK, NVD CVE),
 * analisis bedah teknis AI, serta perhitungan deterministik FIRST CVSS v3.1.
 */
class CveIntelController extends Controller
{
    public function __construct(
        protected NvdApiService $nvdApi,
        protected CveTriageService $cveTriage
    ) {}

    /** Tampilkan halaman CVE Intelligence */
    public function form()
    {
        $userId       = Auth::id();
        $aiConfig     = $userId ? UserAiConfig::getActiveForUser($userId) : null;
        $aiConfigured = $aiConfig !== null && !empty($aiConfig->getActiveKey());
        $aiModelLabel = $aiConfigured
            ? trim($aiConfig->provider_label . ($aiConfig->selected_model ? ' · ' . $aiConfig->selected_model : ''))
            : null;

        return view('analisis.cve-intel', compact('aiConfigured', 'aiModelLabel'));
    }

    /**
     * Jalankan AI + RAG CVE Triage (mode CVE ID live NVD atau analisis manual).
     * Returns JSON untuk dikonsumsi oleh Alpine.js di front-end.
     */
    public function analisis(Request $request)
    {
        $request->validate([
            'mode'        => 'required|in:cve_id,manual',
            'cve_id'      => 'required_if:mode,cve_id|nullable|string|max:30',
            'tipe'        => 'required_if:mode,manual|nullable|string|max:50',
            'tingkat'     => 'required_if:mode,manual|nullable|string|max:20',
            'cwe_id'      => 'nullable|string|max:25',
            'cvss_vector' => 'nullable|string|max:120',
            'deskripsi'   => 'nullable|string|max:2000',
        ]);

        $mode   = $request->input('mode');
        $userId = Auth::id();

        // ── Mode 1: CVE ID Live NVD + CISA KEV + AI & RAG Triage ───────────
        if ($mode === 'cve_id') {
            $cveId = strtoupper(trim((string) $request->input('cve_id')));

            if (!preg_match('/^CVE-\d{4}-\d{4,}$/', $cveId)) {
                return response()->json([
                    'success' => false,
                    'message' => "Format CVE ID tidak valid ('{$cveId}'). Gunakan format standar seperti CVE-2024-4577.",
                ], 422);
            }

            $nvdData = $this->nvdApi->fetchCve($cveId);

            if (!$nvdData) {
                return response()->json([
                    'success' => false,
                    'message' => "CVE ID '{$cveId}' tidak ditemukan di NVD NIST API. Periksa kembali nomor CVE atau coba lagi beberapa saat.",
                ], 404);
            }

            $result = $this->cveTriage->triageCve($nvdData, $userId);

            return response()->json([
                'success'        => true,
                'mode'           => 'cve_id',
                'cve_id'         => $cveId,
                'nvd'            => $nvdData,
                'cvss'           => $result['cvss'],
                'cisa_kev'       => $result['cisa_kev'],
                'triage'         => $result['triage'],
                'rag_sources'    => $result['rag_sources'],
                'rag_meta'       => $result['rag_meta'],
                'patch_deadline' => $result['patch_deadline'],
            ]);
        }

        // ── Mode 2: Analisis Manual (CWE / Deskripsi / Vektor CVSS Opsional) ─
        $manualInput = [
            'tipe'        => $request->input('tipe', 'kerentanan'),
            'tingkat'     => $request->input('tingkat', 'sedang'),
            'cwe_id'      => $request->input('cwe_id', ''),
            'cvss_vector' => $request->input('cvss_vector', ''),
            'deskripsi'   => $request->input('deskripsi', ''),
        ];

        $result = $this->cveTriage->triageManual($manualInput, $userId);

        return response()->json([
            'success'        => true,
            'mode'           => 'manual',
            'input'          => $manualInput,
            'cvss'           => $result['cvss'],
            'cisa_kev'       => $result['cisa_kev'],
            'triage'         => $result['triage'],
            'rag_sources'    => $result['rag_sources'],
            'rag_meta'       => $result['rag_meta'],
            'patch_deadline' => $result['patch_deadline'],
        ]);
    }
}
