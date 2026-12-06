<?php

namespace App\Services;

use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;
use RuntimeException;

class PineconeService
{
    protected string $apiKey;
    protected string $indexName;
    protected string $baseUrl;

    public function __construct()
    {
        $this->apiKey = config('services.pinecone.api_key') ?: env('PINECONE_API_KEY', '');
        $this->indexName = config('services.pinecone.index') ?: env('PINECONE_INDEX', 'redsim-rag');

        // Pinecone Serverless URL format
        // Akan di-resolve saat pertama kali digunakan
        $this->baseUrl = '';
    }

    /**
     * Cek apakah API key dan nama index tersedia.
     */
    public function isConfigured(): bool
    {
        return trim($this->apiKey) !== '' && trim($this->indexName) !== '';
    }

    /**
     * Public accessor untuk host URL Pinecone yang sudah di-cache.
     */
    public function resolveBaseUrl(): string
    {
        return $this->getBaseUrl();
    }

    /**
     * Resolve Pinecone host URL dari API.
     */
    protected function getBaseUrl(): string
    {
        $cacheKey = "pinecone_rag_host_{$this->indexName}";

        if (!empty($this->baseUrl)) {
            return $this->baseUrl;
        }

        $cached = Cache::get($cacheKey);
        if ($cached) {
            $this->baseUrl = $cached;
            return $this->baseUrl;
        }

        try {
            $response = Http::connectTimeout(8)
                ->timeout(12)
                ->withHeaders(['Api-Key' => $this->apiKey])
                ->get("https://api.pinecone.io/indexes/{$this->indexName}");

            if ($response->successful()) {
                $host = $response->json('host');
                if ($host) {
                    $this->baseUrl = "https://{$host}";
                    Cache::put($cacheKey, $this->baseUrl, now()->addHours(24));
                    Log::info("Pinecone host resolved & cached: {$this->baseUrl}");
                    return $this->baseUrl;
                }
            }

            Log::error("Pinecone index info error: {$response->status()} - {$response->body()}");
        } catch (\Exception $e) {
            Log::error("Pinecone host resolve failed: " . $e->getMessage());
        }

        throw new RuntimeException(
            "Tidak dapat terhubung ke Pinecone. Pastikan PINECONE_API_KEY dan PINECONE_INDEX valid di .env. " .
            "Pastikan index '{$this->indexName}' aktif dan siap digunakan di dashboard Pinecone."
        );
    }

    /**
     * Upsert vectors ke Pinecone.
     *
     * @param array $vectors Array of ['id' => string, 'values' => array, 'metadata' => array]
     * @return bool
     */
    public function upsert(array $vectors): bool
    {
        $baseUrl = $this->getBaseUrl();

        try {
            $response = Http::timeout(30)
                ->withHeaders([
                    'Api-Key' => $this->apiKey,
                    'Content-Type' => 'application/json',
                ])
                ->post("{$baseUrl}/vectors/upsert", [
                    'vectors' => $vectors,
                ]);

            if ($response->successful()) {
                return true;
            }

            Log::error("Pinecone upsert error: {$response->status()} - {$response->body()}");
            return false;
        } catch (\Exception $e) {
            Log::error("Pinecone upsert failed: " . $e->getMessage());
            return false;
        }
    }

    /**
     * Batch upsert dengan chunking (Pinecone limit 100 vectors per request).
     *
     * @param array $vectors
     * @param int $batchSize
     * @return array ['berhasil' => int, 'gagal' => int]
     */
    public function batchUpsert(array $vectors, int $batchSize = 100): array
    {
        $stats = ['berhasil' => 0, 'gagal' => 0];

        foreach (array_chunk($vectors, $batchSize) as $batch) {
            if ($this->upsert($batch)) {
                $stats['berhasil'] += count($batch);
            } else {
                $stats['gagal'] += count($batch);
            }

            // Rate limiting antar batch
            usleep(100000); // 100ms
        }

        return $stats;
    }

    /**
     * Query vectors (similarity search).
     *
     * @param array $queryVector Array 768 float
     * @param int $topK Jumlah hasil teratas
     * @param array $filter Filter metadata (optional)
     * @param bool $includeMetadata
     * @return array
     */
    public function query(array $queryVector, int $topK = 10, array $filter = [], bool $includeMetadata = true): array
    {
        $cacheKey = 'pinecone_qv_' . md5($this->indexName . '|' . $topK . '|' . (int) $includeMetadata . '|' . json_encode($filter) . '|' . json_encode($queryVector));
        $cached = Cache::get($cacheKey);
        if (is_array($cached)) {
            return $cached;
        }

        $baseUrl = $this->getBaseUrl();

        $payload = [
            'vector' => $queryVector,
            'topK' => $topK,
            'includeMetadata' => $includeMetadata,
        ];

        if (!empty($filter)) {
            $payload['filter'] = $filter;
        }

        try {
            $response = Http::connectTimeout(8)
                ->timeout(14)
                ->withHeaders([
                    'Api-Key' => $this->apiKey,
                    'Content-Type' => 'application/json',
                ])
                ->post("{$baseUrl}/query", $payload);

            if ($response->successful()) {
                $matches = $response->json('matches') ?? [];
                Cache::put($cacheKey, $matches, 300);
                return $matches;
            }

            Log::error("Pinecone query error: {$response->status()} - {$response->body()}");
            return [];
        } catch (\Exception $e) {
            Log::error("Pinecone query failed: " . $e->getMessage());
            return [];
        }
    }

    /**
     * Upsert teks langsung ke Pinecone (Integrated Embeddings).
     *
     * @param array $records Array of ['id' => string, 'text' => string, 'metadata' => array]
     * @param string $namespace
     * @return bool
     */
    public function upsertText(array $records, string $namespace = 'default'): bool
    {
        $baseUrl = $this->getBaseUrl();

        // Format NDJSON (Newline Delimited JSON)
        $ndjson = '';
        foreach ($records as $record) {
            $row = [
                '_id' => $record['id'],
                'text' => $record['text'] // Pinecone akan melakukan embed pada field text
            ];
            if (!empty($record['metadata'])) {
                $row = array_merge($row, $record['metadata']);
            }
            $ndjson .= json_encode($row) . "\n";
        }

        try {
            $response = Http::timeout(30)
                ->withHeaders([
                    'Api-Key' => $this->apiKey,
                    'Content-Type' => 'application/x-ndjson',
                    'X-Pinecone-Api-Version' => '2024-10', // Versi API yang mendukung Integrated Inference
                ])
                ->withBody($ndjson, 'application/x-ndjson')
                ->post("{$baseUrl}/records/namespaces/{$namespace}/upsert");

            if ($response->successful()) {
                return true;
            }

            Log::error("Pinecone text upsert error: {$response->status()} - {$response->body()}");
            return false;
        } catch (\Exception $e) {
            Log::error("Pinecone text upsert failed: " . $e->getMessage());
            return false;
        }
    }

    /**
     * Siapkan spesifikasi request HTTP queryText agar dapat dijalankan baik sinkron maupun paralel via Http::pool().
     */
    public function prepareSearchRequest(string $queryText, int $topK = 10, array $filter = [], string $namespace = 'default'): array
    {
        $queryText = trim($queryText);
        if ($queryText === '' || !$this->isConfigured()) {
            return ['status' => 'cached', 'matches' => []];
        }

        $qCacheKey = 'pinecone_qt_v2_' . md5($this->indexName . '|' . $namespace . '|' . $topK . '|' . json_encode($filter) . '|' . $queryText);
        $cached = Cache::get($qCacheKey);
        if (is_array($cached)) {
            return ['status' => 'cached', 'matches' => $cached];
        }

        try {
            $baseUrl = $this->getBaseUrl();
        } catch (\Throwable $e) {
            return ['status' => 'unavailable', 'matches' => []];
        }

        $modeCacheKey  = "pinecone_rag_query_mode_{$this->indexName}";
        $preferredMode = Cache::get($modeCacheKey);
        $defaultMode   = str_contains(strtolower($this->indexName), 'v2') ? 'documents_2026_07' : 'records_2025_01';
        $mode          = in_array($preferredMode, ['documents_2026_07', 'records_2025_01'], true)
            ? $preferredMode
            : $defaultMode;

        $req = $this->buildEndpointRequest($mode, $baseUrl, $queryText, $topK, $filter, $namespace);

        return [
            'status'         => 'ready',
            'mode'           => $mode,
            'mode_cache_key' => $modeCacheKey,
            'cache_key'      => $qCacheKey,
            'url'            => $req['url'],
            'headers'        => $req['headers'],
            'payload'        => $req['payload'],
            'base_url'       => $baseUrl,
            'query_text'     => $queryText,
            'top_k'          => $topK,
            'filter'         => $filter,
            'namespace'      => $namespace,
        ];
    }

    protected function buildEndpointRequest(string $mode, string $baseUrl, string $queryText, int $topK, array $filter, string $namespace): array
    {
        if ($mode === 'documents_2026_07') {
            $payload = [
                'top_k' => $topK,
                'score_by' => [
                    [
                        'type'   => 'embed',
                        'fields' => ['text'],
                        'query'  => $queryText,
                    ],
                ],
                'include_fields' => ['*'],
            ];
            if (!empty($filter)) {
                $payload['filter'] = $filter;
            }

            return [
                'url'     => "{$baseUrl}/namespaces/{$namespace}/documents/search",
                'headers' => [
                    'Api-Key'                => $this->apiKey,
                    'Content-Type'           => 'application/json',
                    'X-Pinecone-Api-Version' => '2026-07',
                ],
                'payload' => $payload,
            ];
        }

        $payload = [
            'query' => [
                'inputs' => ['text' => $queryText],
                'top_k'  => $topK,
            ],
            'fields' => ['*'],
        ];
        if (!empty($filter)) {
            $payload['query']['filter'] = $filter;
        }

        return [
            'url'     => "{$baseUrl}/records/namespaces/{$namespace}/search",
            'headers' => [
                'Api-Key'                => $this->apiKey,
                'Content-Type'           => 'application/json',
                'X-Pinecone-Api-Version' => '2025-01',
            ],
            'payload' => $payload,
        ];
    }

    protected function parseSearchResponse(string $mode, ?array $data): array
    {
        if (!is_array($data)) {
            return [];
        }

        $matches = [];
        if ($mode === 'documents_2026_07') {
            foreach ($data['matches'] ?? [] as $hit) {
                $matches[] = [
                    'id'       => $hit['_id'] ?? ($hit['id'] ?? ''),
                    'score'    => (float) ($hit['_score'] ?? ($hit['score'] ?? 0)),
                    'metadata' => array_merge(
                        $hit,
                        ['content' => $hit['text'] ?? ($hit['content'] ?? '')]
                    ),
                ];
            }
            return $matches;
        }

        foreach ($data['result']['hits'] ?? [] as $hit) {
            $fields = $hit['fields'] ?? [];
            $matches[] = [
                'id'       => $hit['_id'] ?? '',
                'score'    => (float) ($hit['_score'] ?? 0),
                'metadata' => array_merge(
                    $fields,
                    ['content' => $fields['text'] ?? '']
                ),
            ];
        }

        return $matches;
    }

    /**
     * Proses respons pencarian Pinecone, cache mode API yang aktif (24 jam) & fallback sekali jika schema berbeda.
     */
    public function resolveSearchResult(array $spec, int $status, ?array $json, string $body = ''): array
    {
        if ($status >= 200 && $status < 300) {
            $matches = $this->parseSearchResponse($spec['mode'], $json);
            Cache::put($spec['mode_cache_key'], $spec['mode'], now()->addHours(24));
            Cache::put($spec['cache_key'], $matches, 300);
            return $matches;
        }

        // Hapus cache mode lama bila gagal, lalu coba mode alternatif tepat 1 kali tanpa retry
        Cache::forget($spec['mode_cache_key']);
        $altMode = $spec['mode'] === 'documents_2026_07' ? 'records_2025_01' : 'documents_2026_07';
        $altReq  = $this->buildEndpointRequest(
            $altMode,
            $spec['base_url'],
            $spec['query_text'],
            $spec['top_k'],
            $spec['filter'],
            $spec['namespace']
        );

        try {
            $altResp = Http::connectTimeout(8)
                ->timeout(14)
                ->withHeaders($altReq['headers'])
                ->post($altReq['url'], $altReq['payload']);

            if ($altResp->successful()) {
                $matches = $this->parseSearchResponse($altMode, $altResp->json());
                Cache::put($spec['mode_cache_key'], $altMode, now()->addHours(24));
                Cache::put($spec['cache_key'], $matches, 300);
                return $matches;
            }

            Log::error("Pinecone text query error: {$status} / alt {$altResp->status()} - " . substr($body ?: $altResp->body(), 0, 300));
        } catch (\Exception $e) {
            Log::error("Pinecone text query fallback failed: " . $e->getMessage());
        }

        return [];
    }

    /**
     * Query teks langsung ke Pinecone (Integrated Embeddings).
     *
     * @param string $queryText Teks pencarian
     * @param int $topK Jumlah hasil teratas
     * @param array $filter Filter metadata (optional)
     * @param string $namespace
     * @return array
     */
    public function queryText(string $queryText, int $topK = 10, array $filter = [], string $namespace = 'default'): array
    {
        $spec = $this->prepareSearchRequest($queryText, $topK, $filter, $namespace);
        if (($spec['status'] ?? '') !== 'ready') {
            return $spec['matches'] ?? [];
        }

        try {
            $response = Http::connectTimeout(8)
                ->timeout(14)
                ->withHeaders($spec['headers'])
                ->post($spec['url'], $spec['payload']);

            return $this->resolveSearchResult(
                $spec,
                $response->status(),
                $response->successful() ? $response->json() : null,
                $response->body()
            );
        } catch (\Exception $e) {
            Log::error("Pinecone text query failed: " . $e->getMessage());
            return [];
        }
    }

    /**
     * Delete vectors by IDs.
     *
     * @param array $ids Array of vector IDs
     * @return bool
     */
    public function delete(array $ids): bool
    {
        $baseUrl = $this->getBaseUrl();

        try {
            $response = Http::timeout(15)
                ->withHeaders([
                    'Api-Key' => $this->apiKey,
                    'Content-Type' => 'application/json',
                ])
                ->post("{$baseUrl}/vectors/delete", [
                    'ids' => $ids,
                ]);

            return $response->successful();
        } catch (\Exception $e) {
            Log::error("Pinecone delete failed: " . $e->getMessage());
            return false;
        }
    }

    /**
     * Delete semua vectors di index (HATI-HATI!).
     *
     * @return bool
     */
    public function deleteAll(): bool
    {
        $baseUrl = $this->getBaseUrl();

        try {
            $response = Http::timeout(30)
                ->withHeaders([
                    'Api-Key' => $this->apiKey,
                    'Content-Type' => 'application/json',
                ])
                ->post("{$baseUrl}/vectors/delete", [
                    'deleteAll' => true,
                ]);

            return $response->successful();
        } catch (\Exception $e) {
            Log::error("Pinecone deleteAll failed: " . $e->getMessage());
            return false;
        }
    }

    /**
     * Cek status koneksi Pinecone.
     *
     * @return array ['status' => string, 'message' => string]
     */
    public function healthCheck(): array
    {
        try {
            $response = Http::timeout(10)
                ->withHeaders(['Api-Key' => $this->apiKey])
                ->get("https://api.pinecone.io/indexes/{$this->indexName}");

            if ($response->successful()) {
                $data = $response->json();
                return [
                    'status' => 'ok',
                    'message' => "Pinecone Index '{$this->indexName}' aktif | " .
                                 "Dimensi: {$data['dimension']} | " .
                                 "Metric: {$data['metric']} | " .
                                 "Status: " . ($data['status']['ready'] ?? false ? 'Ready' : 'Not Ready'),
                    'total_vectors' => $data['status']['ready'] ?? false ? 'Ready' : 'Initializing',
                ];
            }

            if ($response->status() === 404) {
                return [
                    'status' => 'error',
                    'message' => "Index '{$this->indexName}' tidak ditemukan. Buat index dengan dimensi 768 di dashboard Pinecone.",
                ];
            }

            return [
                'status' => 'error',
                'message' => "Pinecone API error: HTTP {$response->status()}",
            ];
        } catch (\Exception $e) {
            return [
                'status' => 'error',
                'message' => "Gagal terhubung ke Pinecone: " . $e->getMessage(),
            ];
        }
    }

    /**
     * Cek statistik index.
     */
    public function describeIndexStats(): array
    {
        $baseUrl = $this->getBaseUrl();

        try {
            // Pinecone Serverless: GET /describe_index_stats
            $response = Http::timeout(10)
                ->withHeaders([
                    'Api-Key'      => $this->apiKey,
                    'Content-Type' => 'application/json',
                ])
                ->get("{$baseUrl}/describe_index_stats");

            if ($response->successful()) {
                return $response->json();
            }

            // Fallback ke POST
            $response = Http::timeout(10)
                ->withHeaders([
                    'Api-Key'      => $this->apiKey,
                    'Content-Type' => 'application/json',
                ])
                ->post("{$baseUrl}/describe_index_stats", new \stdClass());

            if ($response->successful()) {
                return $response->json();
            }

            return ['error' => "HTTP {$response->status()}"];
        } catch (\Exception $e) {
            return ['error' => $e->getMessage()];
        }
    }
}
