<?php

namespace App\Http\Controllers;

use App\Models\UserAiConfig;
use Illuminate\Http\JsonResponse;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;

class AiHealthController extends Controller
{
    /**
     * Quick check if the authenticated user has configured their personal AI model.
     * Returns JSON with status & details.
     */
    public function check(): JsonResponse
    {
        try {
            $userId = Auth::id();
            $userConfig = $userId ? UserAiConfig::getActiveForUser($userId) : null;

            $geminiService = app(\App\Services\GeminiService::class);
            $availableModels = $geminiService->getAvailableModels($userId);

            if (!$userConfig || empty($userConfig->getActiveKey())) {
                return response()->json([
                    'status' => 'unconfigured',
                    'configured' => false,
                    'message' => 'Model AI pribadi belum diatur. Silakan hubungkan API Key atau Google OAuth Anda terlebih dahulu.',
                    'provider' => null,
                    'model' => null,
                    'setup_url' => route('profile.ai'),
                    'available_models' => [],
                ]);
            }

            $provider = $userConfig->provider;
            $model = $userConfig->selected_model;

            return response()->json([
                'status' => 'available',
                'configured' => true,
                'message' => "AI terhubung: {$provider} ({$model})",
                'provider' => $provider,
                'model' => $model,
                'setup_url' => route('profile.ai'),
                'available_models' => $availableModels,
            ]);
        } catch (\Exception $e) {
            Log::error('AI Health Check gagal: ' . $e->getMessage());
            return response()->json([
                'status' => 'error',
                'configured' => false,
                'message' => 'Gagal memeriksa koneksi AI: ' . $e->getMessage(),
                'provider' => null,
                'model' => null,
                'setup_url' => route('profile.ai'),
                'available_models' => [],
            ]);
        }
    }

    /**
     * Check status NVD CVE Pinecone index (redsim-nvd-cve).
     * Returns vector count, index status, dan ingest progress.
     */
    public function nvdHealth(): JsonResponse
    {
        try {
            /** @var \App\Services\NVDPineconeService */
            $nvdPinecone = app(\App\Services\NVDPineconeService::class);

            $health = $nvdPinecone->healthCheck();
            $stats  = $nvdPinecone->describeIndexStats();

            $vectorCount = $stats['totalVectorCount'] ?? 0;
            $indexFullness = $stats['indexFullness'] ?? 0;

            // Target total CVE: 2024 (~38K) + 2025 (~40K) + 2026 (~16K) = ~94K
            $targetTotal = 94000;
            $pct = $vectorCount > 0 ? min(100, round($vectorCount / $targetTotal * 100, 1)) : 0;

            return response()->json([
                'status'        => $health['status'],
                'index_name'    => config('services.pinecone.nvd_index') ?: 'redsim-nvd-cve',
                'index_type'    => 'NVD CVE Knowledge Base (2024–2026)',
                'model'         => 'intfloat/multilingual-e5-base (768-dim)',
                'vector_count'  => $vectorCount,
                'index_fullness'=> $indexFullness,
                'ingest_pct'    => $pct,
                'target_total'  => $targetTotal,
                'message'       => $health['message'],
                'ready'         => $health['ready'] ?? false,
                'namespaces'    => $stats['namespaces'] ?? [],
            ]);
        } catch (\Exception $e) {
            return response()->json([
                'status'  => 'error',
                'message' => 'Gagal cek NVD index: ' . $e->getMessage(),
            ], 500);
        }
    }

    /**
     * Check status ML service Python (FastAPI :5001).
     */
    public function mlHealth(): JsonResponse
    {
        $mlUrl = config('services.ml_service.url') ?: 'http://127.0.0.1:5001';

        try {
            $start    = microtime(true);
            $response = \Illuminate\Support\Facades\Http::timeout(5)->get("{$mlUrl}/health");
            $ms       = round((microtime(true) - $start) * 1000);

            if ($response->successful()) {
                $data = $response->json();
                return response()->json(array_merge($data, [
                    'response_ms' => $ms,
                    'url'         => $mlUrl,
                ]));
            }

            return response()->json([
                'status'  => 'error',
                'message' => "ML Service HTTP {$response->status()}",
                'url'     => $mlUrl,
            ], 503);
        } catch (\Exception $e) {
            return response()->json([
                'status'  => 'error',
                'message' => 'ML Service tidak berjalan.',
                'url'     => $mlUrl,
                'hint'    => 'cd backend/ml_service && .venv/bin/uvicorn main:app --host 127.0.0.1 --port 5001',
            ], 503);
        }
    }

    /**
     * Full system health check — memanggil SystemHealthService->checkAll().
     * Digunakan oleh halaman admin kesehatan sistem via AJAX (refresh live).
     */
    public function systemHealth(\App\Services\SystemHealthService $healthService): JsonResponse
    {
        try {
            $status = $healthService->checkAll();
            return response()->json([
                'ok'     => true,
                'status' => $status,
                'checked_at' => now()->toDateTimeString(),
            ]);
        } catch (\Exception $e) {
            Log::error('System health check gagal: ' . $e->getMessage());
            return response()->json(['ok' => false, 'error' => $e->getMessage()], 500);
        }
    }
}
