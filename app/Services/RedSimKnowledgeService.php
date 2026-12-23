<?php

namespace App\Services;

use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;

class RedSimKnowledgeService
{
    /**
     * Ambil konteks panduan & dokumentasi sistem RedSim yang relevan dengan pertanyaan user.
     * Menggabungkan query ke Pinecone index khusus (jika dikonfigurasi) dan pencarian hybrid lokal.
     *
     * @return array{konteks: string, chunks: array<int, array>}
     */
    public function retrieve(string $query, int $topK = 4): array
    {
        $query  = trim($query);
        if ($query === '') {
            return ['konteks' => '', 'chunks' => []];
        }

        $pineconeMatches = [];

        // 1. Query ke Pinecone index khusus pengetahuan RedSim (jika API key / index tersedia)
        $apiKey      = $this->getConfiguredApiKey();
        $customIndex = $this->getConfiguredIndexName();

        if ($apiKey !== '' && $customIndex !== '') {
            try {
                $pineconeMatches = $this->queryPineconeDocsIndex($customIndex, $apiKey, $query, $topK);
            } catch (\Throwable $e) {
                Log::debug('RedSimKnowledgeService Pinecone query fallback ke lokal: ' . $e->getMessage());
            }
        }

        return $this->finalizeRetrieveResults($query, $pineconeMatches, $topK);
    }

    /**
     * Gabungkan hasil Pinecone (jika ada) dengan hybrid local knowledge matching dan susun string konteks.
     *
     * @return array{konteks: string, chunks: array<int, array>}
     */
    public function finalizeRetrieveResults(string $query, array $pineconeMatches, int $topK = 4): array
    {
        $query = trim($query);
        if ($query === '') {
            return ['konteks' => '', 'chunks' => []];
        }

        $matchedChunks = [];
        foreach ($pineconeMatches as $pm) {
            $id = $pm['id'] ?? uniqid('rs_doc_');
            $matchedChunks[$id] = $pm;
        }

        // 2. Hybrid keyword & intent matching dari Knowledge Base resmi RedSim
        $localMatches = $this->searchLocalKnowledge($query, $topK);
        foreach ($localMatches as $lm) {
            $id = $lm['id'];
            if (!isset($matchedChunks[$id])) {
                $matchedChunks[$id] = $lm;
            }
        }

        $finalChunks = array_slice(array_values($matchedChunks), 0, $topK);
        if (empty($finalChunks)) {
            return ['konteks' => '', 'chunks' => []];
        }

        $konteks = "=== PANDUAN & DOKUMENTASI SISTEM REDSIM ===\n";
        foreach ($finalChunks as $c) {
            $konteks .= "[{$c['title']}]\n{$c['content']}\n\n---\n";
        }

        return [
            'konteks' => trim($konteks),
            'chunks'  => $finalChunks,
        ];
    }

    /**
     * Upsert seluruh chunk pengetahuan RedSim ke index Pinecone (mendukung field 'text' maupun 'chunk_text').
     */
    public function ingestToPinecone(?string $indexName = null, string $namespace = 'default'): array
    {
        $apiKey = $this->getConfiguredApiKey();

        if (empty($apiKey)) {
            throw new \RuntimeException('PINECONE_REDSIM_API_KEY / PINECONE_API_KEY belum diatur di file .env.');
        }

        $resolved  = $this->resolveIndexInfo($indexName, $apiKey);
        $baseUrl   = $resolved['host'];
        $indexName = $resolved['name'];
        $fieldMap  = $resolved['text_field'] ?? null;
        $chunks    = $this->getKnowledgeChunks();

        // Kirim field 'text' dan 'chunk_text' sekaligus agar cocok baik jika user memilih 'chunk_text' maupun 'text' di Pinecone UI
        $ndjson = '';
        foreach ($chunks as $chunk) {
            $fullText = $chunk['title'] . "\n\n" . $chunk['content'];
            $row = [
                '_id'        => $chunk['id'],
                'text'       => $fullText,
                'chunk_text' => $fullText,
                'title'      => $chunk['title'],
                'source'     => 'redsim_docs',
                'category'   => $chunk['category'],
            ];
            if ($fieldMap && !isset($row[$fieldMap])) {
                $row[$fieldMap] = $fullText;
            }
            $ndjson .= json_encode($row, JSON_UNESCAPED_UNICODE) . "\n";
        }

        // Coba Records Upsert API (2025-01 / 2025-04)
        $response = Http::timeout(30)
            ->withHeaders([
                'Api-Key'                => $apiKey,
                'Content-Type'           => 'application/x-ndjson',
                'X-Pinecone-Api-Version' => '2025-01',
            ])
            ->withBody($ndjson, 'application/x-ndjson')
            ->post("{$baseUrl}/records/namespaces/{$namespace}/upsert");

        if (!$response->successful()) {
            // Fallback ke Documents Upsert API (2026-07 schema index)
            $docsPayload = [];
            foreach ($chunks as $chunk) {
                $fullText = $chunk['title'] . "\n\n" . $chunk['content'];
                $docsPayload[] = [
                    '_id'        => $chunk['id'],
                    'text'       => $fullText,
                    'chunk_text' => $fullText,
                    'title'      => $chunk['title'],
                    'source'     => 'redsim_docs',
                    'category'   => $chunk['category'],
                ];
            }
            $docResp = Http::timeout(30)
                ->withHeaders([
                    'Api-Key'                => $apiKey,
                    'Content-Type'           => 'application/json',
                    'X-Pinecone-Api-Version' => '2026-07',
                ])
                ->post("{$baseUrl}/namespaces/{$namespace}/documents/upsert", ['documents' => $docsPayload]);

            if (!$docResp->successful()) {
                throw new \RuntimeException("Gagal upsert ke Pinecone index '{$indexName}': HTTP {$response->status()} - {$response->body()}");
            }
        }

        // Invalidate cache query saat dokumen baru di-ingest
        $genKey = 'pinecone_redsim_qgen_' . md5($indexName);
        Cache::put($genKey, ((int) Cache::get($genKey, 1)) + 1, now()->addDays(7));

        return [
            'index'     => $indexName,
            'namespace' => $namespace,
            'host'      => $baseUrl,
            'count'     => count($chunks),
        ];
    }

    /**
     * Ambil API key, nama index, dan namespace secara aman (kompatibel dengan php artisan config:cache).
     */
    public function getConfiguredApiKey(): string
    {
        return trim((string) (
            config('services.pinecone.redsim_api_key')
            ?: env('PINECONE_REDSIM_API_KEY')
            ?: config('services.pinecone.api_key')
            ?: env('PINECONE_API_KEY', '')
        ));
    }

    public function getConfiguredIndexName(): string
    {
        return trim((string) (
            config('services.pinecone.redsim_index')
            ?: env('PINECONE_REDSIM_INDEX', 'redsim-self-knowlage')
        ));
    }

    public function getConfiguredNamespace(): string
    {
        return trim((string) (
            config('services.pinecone.redsim_namespace')
            ?: env('PINECONE_REDSIM_NAMESPACE', 'default')
        )) ?: 'default';
    }

    /**
     * Cek kesehatan RAG #3 (Pinecone index pengetahuan sistem RedSim + basis pengetahuan lokal).
     */
    public function healthCheck(): array
    {
        $apiKey      = $this->getConfiguredApiKey();
        $indexName   = $this->getConfiguredIndexName();
        $namespace   = $this->getConfiguredNamespace();
        $localChunks = count($this->getKnowledgeChunks());

        if ($apiKey === '') {
            return [
                'status'             => 'warning',
                'index_name'         => $indexName ?: 'redsim-self-knowlage',
                'index_type'         => 'RedSim Self-Knowledge Base',
                'embed_model'        => 'Integrated Embedding (Pinecone)',
                'namespace'          => $namespace,
                'vector_count'       => 0,
                'local_chunks_count' => $localChunks,
                'message'            => "PINECONE_REDSIM_API_KEY belum diatur. Fallback pencarian lokal aktif ({$localChunks} dokumen resmi RedSim).",
            ];
        }

        try {
            $metaResp = Http::timeout(10)
                ->withHeaders(['Api-Key' => $apiKey])
                ->get("https://api.pinecone.io/indexes/{$indexName}");

            if ($metaResp->status() === 404) {
                return [
                    'status'             => 'error',
                    'index_name'         => $indexName,
                    'index_type'         => 'RedSim Self-Knowledge Base',
                    'embed_model'        => 'Integrated Embedding (Pinecone)',
                    'namespace'          => $namespace,
                    'vector_count'       => 0,
                    'local_chunks_count' => $localChunks,
                    'message'            => "Index '{$indexName}' tidak ditemukan di Pinecone. Fallback lokal ({$localChunks} dokumen) masih aktif.",
                ];
            }

            if (!$metaResp->successful()) {
                return [
                    'status'             => 'error',
                    'index_name'         => $indexName,
                    'index_type'         => 'RedSim Self-Knowledge Base',
                    'embed_model'        => 'Integrated Embedding (Pinecone)',
                    'namespace'          => $namespace,
                    'vector_count'       => 0,
                    'local_chunks_count' => $localChunks,
                    'message'            => "Pinecone API error: HTTP {$metaResp->status()}. Fallback lokal ({$localChunks} dokumen) masih aktif.",
                ];
            }

            $data       = $metaResp->json() ?? [];
            $host       = !empty($data['host']) ? 'https://' . $data['host'] : trim((string) (config('services.pinecone.redsim_host') ?: env('PINECONE_REDSIM_HOST', '')));
            $ready      = (bool) ($data['status']['ready'] ?? false);
            $dimension  = $data['dimension'] ?? null;
            $metric     = $data['metric'] ?? 'cosine';
            $embedModel = $data['embed']['model'] ?? 'Pinecone Integrated Embedding';

            // Ambil statistik jumlah vektor/dokumen aktual pada index
            $vectorCount = null;
            $namespaces  = [];
            if ($host !== '') {
                $stats = $this->describeIndexStats($host, $apiKey);
                if (!isset($stats['error'])) {
                    $namespaces  = $stats['namespaces'] ?? [];
                    $vectorCount = $stats['totalVectorCount']
                        ?? ($namespaces[$namespace]['vectorCount'] ?? ($namespaces['']['vectorCount'] ?? 0));
                }
            }

            $dimLabel = $dimension ? "Dimensi: {$dimension}" : 'Integrated Inference';
            $msg = "RedSim Self-Knowledge Index '{$indexName}' aktif | {$dimLabel} | Metric: {$metric} | Status: " . ($ready ? 'Ready' : 'Not Ready');
            if ($vectorCount !== null) {
                $msg .= ' | Vektor: ' . number_format((int) $vectorCount);
            }

            if (!$ready) {
                return [
                    'status'             => 'warning',
                    'index_name'         => $indexName,
                    'index_type'         => 'RedSim Self-Knowledge Base',
                    'embed_model'        => $embedModel,
                    'dimension'          => $dimension,
                    'metric'             => $metric,
                    'namespace'          => $namespace,
                    'vector_count'       => $vectorCount ?? 0,
                    'local_chunks_count' => $localChunks,
                    'namespaces'         => $namespaces,
                    'message'            => $msg . ' (sedang inisialisasi)',
                ];
            }

            if ($vectorCount !== null && (int) $vectorCount === 0) {
                return [
                    'status'             => 'warning',
                    'index_name'         => $indexName,
                    'index_type'         => 'RedSim Self-Knowledge Base',
                    'embed_model'        => $embedModel,
                    'dimension'          => $dimension,
                    'metric'             => $metric,
                    'namespace'          => $namespace,
                    'vector_count'       => 0,
                    'local_chunks_count' => $localChunks,
                    'namespaces'         => $namespaces,
                    'message'            => "Index '{$indexName}' siap tetapi masih 0 vektor. Jalankan: php artisan redsim:ingest-docs",
                ];
            }

            return [
                'status'             => 'ok',
                'index_name'         => $indexName,
                'index_type'         => 'RedSim Self-Knowledge Base',
                'embed_model'        => $embedModel,
                'dimension'          => $dimension,
                'metric'             => $metric,
                'namespace'          => $namespace,
                'vector_count'       => $vectorCount,
                'local_chunks_count' => $localChunks,
                'namespaces'         => $namespaces,
                'message'            => $msg,
            ];
        } catch (\Throwable $e) {
            return [
                'status'             => 'error',
                'index_name'         => $indexName,
                'index_type'         => 'RedSim Self-Knowledge Base',
                'embed_model'        => 'Integrated Embedding (Pinecone)',
                'namespace'          => $namespace,
                'vector_count'       => 0,
                'local_chunks_count' => $localChunks,
                'message'            => 'Gagal terhubung ke Pinecone RedSim Knowledge: ' . $e->getMessage(),
            ];
        }
    }

    /**
     * Ambil statistik jumlah vektor dari index RedSim Self-Knowledge.
     */
    public function describeIndexStats(?string $host = null, ?string $apiKey = null): array
    {
        $apiKey = $apiKey ?: $this->getConfiguredApiKey();
        if ($apiKey === '') {
            return ['error' => 'API key belum diatur'];
        }

        try {
            if (empty($host)) {
                $resolved = $this->resolveIndexInfo($this->getConfiguredIndexName(), $apiKey);
                $host     = $resolved['host'];
            }

            $response = Http::timeout(10)
                ->withHeaders([
                    'Api-Key'      => $apiKey,
                    'Content-Type' => 'application/json',
                ])
                ->get("{$host}/describe_index_stats");

            if ($response->successful()) {
                return $response->json() ?? [];
            }

            $response = Http::timeout(10)
                ->withHeaders([
                    'Api-Key'      => $apiKey,
                    'Content-Type' => 'application/json',
                ])
                ->post("{$host}/describe_index_stats", new \stdClass());

            if ($response->successful()) {
                return $response->json() ?? [];
            }

            return ['error' => "HTTP {$response->status()}"];
        } catch (\Throwable $e) {
            return ['error' => $e->getMessage()];
        }
    }

    /**
     * Resolve nama index, host URL, dan field embedding dari Pinecone API.
     * Jika $indexName kosong, otomatis mengambil index pertama yang tersedia pada API Key tersebut.
     *
     * @return array{name: string, host: string, text_field: ?string}
     */
    public function resolveIndexInfo(?string $indexName, string $apiKey): array
    {
        $indexName = trim((string) ($indexName ?: $this->getConfiguredIndexName()));
        $cacheKey  = 'pinecone_redsim_info_' . md5($apiKey . '_' . $indexName);

        $cached = Cache::get($cacheKey);
        if (is_array($cached) && !empty($cached['host'])) {
            return $cached;
        }

        // Gunakan PINECONE_REDSIM_HOST langsung jika sudah dikonfigurasi (hemat 1 roundtrip API pada cold cache)
        $configuredHost = trim((string) (config('services.pinecone.redsim_host') ?: env('PINECONE_REDSIM_HOST', '')));
        if ($configuredHost !== '' && ($indexName === '' || $indexName === $this->getConfiguredIndexName())) {
            $normalizedHost = str_starts_with($configuredHost, 'http')
                ? rtrim($configuredHost, '/')
                : 'https://' . rtrim($configuredHost, '/');
            $info = [
                'name'       => $indexName ?: $this->getConfiguredIndexName(),
                'host'       => $normalizedHost,
                'text_field' => 'chunk_text',
            ];
            Cache::put($cacheKey, $info, now()->addHours(24));
            return $info;
        }

        if ($indexName !== '') {
            $resp = Http::connectTimeout(8)
                ->timeout(12)
                ->withHeaders(['Api-Key' => $apiKey])
                ->get("https://api.pinecone.io/indexes/{$indexName}");

            if ($resp->successful() && $resp->json('host')) {
                $textField = $resp->json('embed.field_map.text') ?? null;
                $info = [
                    'name'       => $indexName,
                    'host'       => 'https://' . $resp->json('host'),
                    'text_field' => $textField,
                ];
                Cache::put($cacheKey, $info, now()->addHours(24));
                return $info;
            }
        }

        // Auto-discover dari daftar index pada API key ini
        $listResp = Http::connectTimeout(8)
            ->timeout(12)
            ->withHeaders(['Api-Key' => $apiKey])
            ->get('https://api.pinecone.io/indexes');

        if ($listResp->successful()) {
            $indexes = $listResp->json('indexes') ?? [];
            if (!empty($indexes[0]['host'])) {
                $first     = $indexes[0];
                $textField = $first['embed']['field_map']['text'] ?? null;
                $info = [
                    'name'       => $first['name'],
                    'host'       => 'https://' . $first['host'],
                    'text_field' => $textField,
                ];
                Cache::put($cacheKey, $info, now()->addHours(24));
                return $info;
            }
        }

        throw new \RuntimeException('Belum ada index Pinecone yang aktif pada API Key ini. Silakan selesaikan pembuatan index di dashboard Pinecone terlebih dahulu.');
    }

    /**
     * Siapkan spesifikasi request HTTP untuk RAG #3 agar dapat dieksekusi sinkron ataupun paralel via Http::pool().
     */
    public function prepareConcurrentSearch(string $queryText, int $topK = 4): array
    {
        $queryText   = trim($queryText);
        $apiKey      = $this->getConfiguredApiKey();
        $customIndex = $this->getConfiguredIndexName();

        if ($queryText === '' || $apiKey === '' || $customIndex === '') {
            return ['status' => 'cached', 'matches' => []];
        }

        $gen = (int) Cache::get('pinecone_redsim_qgen_' . md5($customIndex), 1);
        $namespace = $this->getConfiguredNamespace();
        $qCacheKey = 'pinecone_redsim_q_v2_' . md5($customIndex . '|' . $gen . '|' . $namespace . '|' . $topK . '|' . $queryText);
        $cached = Cache::get($qCacheKey);
        if (is_array($cached)) {
            return ['status' => 'cached', 'matches' => $cached];
        }

        try {
            $resolved = $this->resolveIndexInfo($customIndex, $apiKey);
        } catch (\Throwable $e) {
            return ['status' => 'unavailable', 'matches' => []];
        }

        $baseUrl      = $resolved['host'];
        $modeCacheKey = 'pinecone_redsim_mode_' . md5($apiKey . '_' . ($resolved['name'] ?? $customIndex));
        $cachedMode   = Cache::get($modeCacheKey);

        if (in_array($cachedMode, ['doc_chunk_text', 'doc_text', 'records_2025'], true)) {
            $mode = $cachedMode;
        } elseif (($resolved['text_field'] ?? null) === 'text') {
            $mode = 'doc_text';
        } else {
            $mode = 'doc_chunk_text';
        }

        $req = $this->buildDocsSearchRequest($mode, $baseUrl, $namespace, $apiKey, $queryText, $topK);

        return [
            'status'         => 'ready',
            'mode'           => $mode,
            'mode_cache_key' => $modeCacheKey,
            'cache_key'      => $qCacheKey,
            'url'            => $req['url'],
            'headers'        => $req['headers'],
            'payload'        => $req['payload'],
            'base_url'       => $baseUrl,
            'namespace'      => $namespace,
            'api_key'        => $apiKey,
            'query_text'     => $queryText,
            'top_k'          => $topK,
        ];
    }

    protected function buildDocsSearchRequest(string $mode, string $baseUrl, string $namespace, string $apiKey, string $queryText, int $topK): array
    {
        if ($mode === 'doc_chunk_text' || $mode === 'doc_text') {
            $embedField = $mode === 'doc_text' ? 'text' : 'chunk_text';
            return [
                'url'     => "{$baseUrl}/namespaces/{$namespace}/documents/search",
                'headers' => [
                    'Api-Key'                => $apiKey,
                    'Content-Type'           => 'application/json',
                    'X-Pinecone-Api-Version' => '2026-07',
                ],
                'payload' => [
                    'top_k' => $topK,
                    'score_by' => [
                        [
                            'type'   => 'embed',
                            'fields' => [$embedField],
                            'query'  => $queryText,
                        ],
                    ],
                    'include_fields' => ['*'],
                ],
            ];
        }

        return [
            'url'     => "{$baseUrl}/records/namespaces/{$namespace}/search",
            'headers' => [
                'Api-Key'                => $apiKey,
                'Content-Type'           => 'application/json',
                'X-Pinecone-Api-Version' => '2025-01',
            ],
            'payload' => [
                'query' => [
                    'inputs' => ['text' => $queryText],
                    'top_k'  => $topK,
                ],
                'fields' => ['*'],
            ],
        ];
    }

    protected function parseDocsSearchResponse(string $mode, ?array $json): array
    {
        if (!is_array($json)) {
            return [];
        }

        $results = [];
        if ($mode === 'doc_chunk_text' || $mode === 'doc_text') {
            foreach ($json['matches'] ?? [] as $hit) {
                $score = (float) ($hit['_score'] ?? ($hit['score'] ?? 0));
                if ($score < 0.35) {
                    continue;
                }
                $results[] = [
                    'id'       => $hit['_id'] ?? ($hit['id'] ?? ''),
                    'title'    => $hit['title'] ?? 'Panduan RedSim',
                    'category' => $hit['category'] ?? 'panduan',
                    'source'   => 'redsim_docs',
                    'score'    => round($score, 3),
                    'content'  => $hit['chunk_text'] ?? ($hit['text'] ?? ($hit['content'] ?? '')),
                ];
            }
            return $results;
        }

        foreach ($json['result']['hits'] ?? [] as $hit) {
            $score = (float) ($hit['_score'] ?? 0);
            if ($score < 0.35) {
                continue;
            }
            $fields = $hit['fields'] ?? [];
            $results[] = [
                'id'       => $hit['_id'] ?? '',
                'title'    => $fields['title'] ?? 'Panduan RedSim',
                'category' => $fields['category'] ?? 'panduan',
                'source'   => 'redsim_docs',
                'score'    => round($score, 3),
                'content'  => $fields['chunk_text'] ?? ($fields['text'] ?? ($fields['content'] ?? '')),
            ];
        }

        return $results;
    }

    /**
     * Evaluasi respons HTTP dari pencarian RAG #3; hanya fallback bila HTTP status non-2xx!
     */
    public function resolvePoolSearchResult(array $spec, int $status, ?array $json): array
    {
        if ($status >= 200 && $status < 300) {
            $results = $this->parseDocsSearchResponse($spec['mode'], $json);
            Cache::put($spec['mode_cache_key'], $spec['mode'], now()->addHours(24));
            Cache::put($spec['cache_key'], $results, 300);
            return $results;
        }

        // Hanya jika HTTP non-2xx (400/404), hapus cache mode lama dan probe mode lain
        Cache::forget($spec['mode_cache_key']);
        $allModes = ['doc_chunk_text', 'doc_text', 'records_2025'];
        foreach ($allModes as $altMode) {
            if ($altMode === $spec['mode']) {
                continue;
            }
            $req = $this->buildDocsSearchRequest(
                $altMode,
                $spec['base_url'],
                $spec['namespace'],
                $spec['api_key'],
                $spec['query_text'],
                $spec['top_k']
            );
            $resp = Http::connectTimeout(8)
                ->timeout(14)
                ->withHeaders($req['headers'])
                ->post($req['url'], $req['payload']);

            if ($resp->successful()) {
                $results = $this->parseDocsSearchResponse($altMode, $resp->json());
                Cache::put($spec['mode_cache_key'], $altMode, now()->addHours(24));
                Cache::put($spec['cache_key'], $results, 300);
                return $results;
            }
        }

        return [];
    }

    protected function queryPineconeDocsIndex(string $indexName, string $apiKey, string $queryText, int $topK): array
    {
        $spec = $this->prepareConcurrentSearch($queryText, $topK);
        if (($spec['status'] ?? '') !== 'ready') {
            return $spec['matches'] ?? [];
        }

        $resp = Http::connectTimeout(8)
            ->timeout(14)
            ->withHeaders($spec['headers'])
            ->post($spec['url'], $spec['payload']);

        return $this->resolvePoolSearchResult(
            $spec,
            $resp->status(),
            $resp->successful() ? $resp->json() : null
        );
    }

    protected function searchLocalKnowledge(string $query, int $topK = 4): array
    {
        $lower   = mb_strtolower($query);
        $tokens  = array_values(array_filter(
            preg_split('/[^a-z0-9_]+/u', $lower) ?: [],
            fn($t) => mb_strlen($t) >= 2
        ));

        $isRedSimRelated = (bool) preg_match(
            '/\b(redsim|cara|fitur|menu|halaman|bagaimana|kenapa|mengapa|skor|reputasi|monitor|monitoring|baseline|alert|integritas|deface|defacement|whatsapp|wa|openwa|insiden|remediasi|soc|temuan|ai fix|pdf|laporan|scan|pemindai|url|kode|sast|cve|threat hunt|aset|asm|red team|lab|cvss|edukasi|tantangan|leaderboard|model|api key|oauth|gemini|groq|gambar|screenshot|upload|unggah)\b/iu',
            $lower
        );

        $chunks = $this->getKnowledgeChunks();
        $scored = [];

        foreach ($chunks as $chunk) {
            $score       = 0.0;
            $titleLower  = mb_strtolower($chunk['title']);
            $kwList      = $chunk['keywords'] ?? [];
            $contentLow  = mb_strtolower($chunk['content']);

            foreach ($kwList as $kw) {
                if (str_contains($lower, mb_strtolower($kw))) {
                    $score += 3.5;
                }
            }

            foreach ($tokens as $tok) {
                if (str_contains($titleLower, $tok)) {
                    $score += 2.0;
                }
                if (str_contains($contentLow, $tok)) {
                    $score += 0.8;
                }
            }

            if ($score >= 1.8) {
                $scored[] = array_merge($chunk, [
                    'source' => 'redsim_docs',
                    'score'  => round(min(0.99, $score / 12), 3),
                    '_raw'   => $score,
                ]);
            }
        }

        usort($scored, fn($a, $b) => $b['_raw'] <=> $a['_raw']);

        // Jika sudah ada chunk fitur spesifik dengan skor tinggi, jangan sertakan redsim-doc-01 (daftar 12 menu umum) kecuali user memang menanyakan daftar semua menu/fitur
        $asksAllMenus = (bool) preg_match('/\b(apa itu redsim|semua fitur|seluruh fitur|daftar menu|daftar fitur|menu apa saja)\b/iu', $lower);
        if (!$asksAllMenus && count($scored) > 1 && ($scored[0]['id'] ?? '') !== 'redsim-doc-01') {
            $scored = array_values(array_filter($scored, fn($c) => ($c['id'] ?? '') !== 'redsim-doc-01'));
        }

        return array_slice($scored, 0, $topK);
    }

    /**
     * Daftar 16 chunk pengetahuan resmi platform RedSim.
     */
    public function getKnowledgeChunks(): array
    {
        return [
            [
                'id'       => 'redsim-doc-01',
                'title'    => 'Gambaran Umum & Navigasi Menu Platform RedSim',
                'category' => 'overview',
                'keywords' => ['redsim', 'apa itu redsim', 'menu', 'fitur', 'navigasi', 'beranda', 'fungsi', 'panduan'],
                'content'  => "RedSim adalah platform analisis keamanan web berbasis AI yang dilengkapi Dual-RAG (basis pengetahuan keamanan CWE, CAPEC, OWASP, MITRE ATT&CK, CISA KEV, dan NVD CVE) serta kalkulasi standar FIRST CVSS v3.1, dirancang untuk pelajar keamanan, analis SOC, pentester, dan administrator.\n"
                    . "Daftar Menu Utama RedSim:\n"
                    . "1. Beranda (Dashboard): Ringkasan postur keamanan, statistik scan, rata-rata skor keamanan, dan pintasan fitur.\n"
                    . "2. Pemindai URL: Memindai keamanan website (Mode Biasa untuk pemeriksaan pasif cepat, dan Mode Intens untuk audit mendalam 15+ security headers, SSL/TLS, port, file sensitif, subdomain, dan analisis AI).\n"
                    . "3. CVE Intelligence (RAG): Triage kerentanan CVE secara live dari NVD API v2.0 + status eksploitasi aktif CISA KEV + konteks CWE/CAPEC/ATT&CK dari RAG + perhitungan deterministik CVSS v3.1.\n"
                    . "4. Threat Hunt by CVE (ASM): Memetakan permukaan serangan (Attack Surface Management) dan mencari apakah aset organisasi yang pernah dipindai terdampak CVE tertentu.\n"
                    . "5. Analisis Kode (SAST): Memeriksa celah keamanan pada file kode sumber (PHP, JS, Python, SQL, dll.) beserta letak baris kode rentan dan rekomendasi kode aman.\n"
                    . "6. Riwayat Scan: Daftar seluruh hasil pemindaian, fitur Bandingkan Scan antar-waktu, dan unduh laporan PDF.\n"
                    . "7. Hub Temuan: Pusat seluruh kerentanan yang ditemukan lengkap dengan tombol Generate AI Fix dan filter tingkat keparahan.\n"
                    . "8. Insiden & Remediasi (SOC): Sistem tiket penanganan insiden keamanan melalui 5 tahap (Open, Investigating, Patching, Resolved, Closed) yang tersinkronisasi otomatis dengan Hub Temuan.\n"
                    . "9. Red Team Lab (LAB): Simulasi skenario serangan MITRE ATT&CK dan kalkulator skor CVSS v3.1 interaktif.\n"
                    . "10. Monitor Aktif & Alert Integritas: Pemantauan perubahan website & deteksi defacement/judol secara berkala (mendukung multi-halaman hingga 5 halaman per domain dengan proteksi anti-spam WhatsApp).\n"
                    . "11. Hub Edukasi & Leaderboard: Materi pembelajaran keamanan siber, tantangan kuis/CTF, dan papan peringkat poin pengguna.\n"
                    . "12. Model AI & AI Security Assistant (Chat AI): Pengaturan provider AI (Google Gemini OAuth/API Key, Groq, OpenAI, NVIDIA, OpenRouter) dan asisten chat interaktif yang mendukung upload/paste gambar (Multimodal Vision).",
            ],
            [
                'id'       => 'redsim-doc-02',
                'title'    => 'Cara Menggunakan Pemindai URL & Verifikasi Kepemilikan Domain',
                'category' => 'pemindai-url',
                'keywords' => ['pemindai url', 'scan url', 'mode biasa', 'mode intens', 'verifikasi domain', 'dns txt', 'meta tag', 'file html'],
                'content'  => "Panduan Menggunakan Fitur Pemindai URL di RedSim:\n"
                    . "1. Buka menu 'Pemindai URL' di sidebar kiri.\n"
                    . "2. Masukkan alamat URL target lengkap dengan skema (contoh: https://example.com).\n"
                    . "3. Pilih Mode Pemindaian:\n"
                    . "   - Mode Biasa (Cepat & Pasif): Memeriksa reputasi VirusTotal, URLScan.io, sertifikat SSL/TLS dasar, dan security headers utama tanpa memerlukan verifikasi kepemilikan domain.\n"
                    . "   - Mode Intens (Mendalam + AI): Memeriksa 15+ HTTP Security Headers, konfigurasi Cookie & CORS, HTTP Methods berbahaya, direktori/file sensitif (.env, .git), port terbuka, enumerasi subdomain (risiko Subdomain Takeover), deteksi portal login & defacement, serta korelasi RAG CVE/CWE/CAPEC oleh AI.\n"
                    . "4. Verifikasi Domain (Wajib untuk Mode Intens dan Monitor Aktif demi etika & kepatuhan hukum): Pilih salah satu dari 3 metode verifikasi:\n"
                    . "   - Metode File HTML: Unduh file verifikasi dari RedSim lalu unggah ke root folder website target.\n"
                    . "   - Metode Meta Tag: Salin tag <meta name=\"redsim-verification\" content=\"...\"> ke bagian <head> halaman utama website.\n"
                    . "   - Metode DNS TXT: Tambahkan record TXT pada pengaturan DNS domain Anda.\n"
                    . "5. Centang pernyataan otorisasi lalu klik 'Mulai Pemindaian'. Setelah selesai, Anda akan diarahkan ke halaman Detail Laporan dan menerima notifikasi WhatsApp.",
            ],
            [
                'id'       => 'redsim-doc-03',
                'title'    => 'Penjelasan Skor Keamanan AI vs Skor Reputasi (VT/URLScan) & Skor Headers',
                'category' => 'skor-keamanan',
                'keywords' => ['skor keamanan', 'skor reputasi', 'beda skor', 'perhitungan skor', 'skor headers', 'virustotal', '58', '75'],
                'content'  => "Mengapa terdapat beberapa jenis skor pada laporan RedSim?\n"
                    . "1. Skor Keamanan (Analisis AI, skala 0–100): Ini adalah SKOR UTAMA yang tampil di tabel Riwayat Scan, kartu KPI pertama Detail Laporan, laporan cetak PDF, dan notifikasi WhatsApp. Skor ini dihitung secara komprehensif oleh AI RedSim dengan mempertimbangkan seluruh temuan kerentanan nyata (Kritis, Tinggi, Sedang, Rendah), kelengkapan Security Headers, konfigurasi SSL/TLS, eksposur file/port sensitif, dan risiko aplikasi.\n"
                    . "2. Skor Reputasi (VirusTotal / URLScan, skala 0–100): Ini adalah skor teknis deterministik berdasarkan reputasi domain di mesin antivirus VirusTotal (apakah domain masuk daftar hitam phishing/malware) dan bobot teknis awal. Sebuah website bisa saja memiliki Skor Reputasi 75 (karena domainnya bersih dari blacklist malware di VirusTotal), tetapi Skor Keamanan AI-nya 58 karena belum memasang header keamanan kritis seperti Content-Security-Policy (CSP) dan HSTS.\n"
                    . "3. Skor Headers (0–100): Mengukur persentase kelengkapan 15 HTTP Security Headers standar (seperti CSP, HSTS, X-Frame-Options, X-Content-Type-Options, Referrer-Policy, Permissions-Policy).\n"
                    . "Rentang Kategori Skor Keamanan:\n"
                    . "- 75–100 (Hijau / Aman): Postur keamanan baik, hanya temuan informasi/rendah.\n"
                    . "- 50–74 (Kuning / Perlu Perhatian): Terdapat celah tingkat sedang atau konfigurasi header yang belum lengkap.\n"
                    . "- 0–49 (Merah / Berbahaya): Terdapat kerentanan tingkat Tinggi atau Kritis yang wajib segera ditambal.",
            ],
            [
                'id'       => 'redsim-doc-04',
                'title'    => 'Cara Menggunakan Monitor Aktif Multi-Halaman (Hybrid Opsi 1 & Opsi 2, Maksimal 5 Halaman)',
                'category' => 'monitoring',
                'keywords' => ['monitor aktif', 'monitoring', 'multi halaman', '5 halaman', 'sitemap', 'tentang', 'sub halaman', 'baseline', 'periksa sekarang', 'interval'],
                'content'  => "Fitur Monitor Aktif di RedSim berfungsi memantau integritas website secara berkala (setiap 15 menit hingga 24 jam) untuk mendeteksi perubahan konten ilegal, injeksi script/iframe asing, atau serangan web defacement & judi online (judol).\n"
                    . "Keunggulan Multi-Halaman Hybrid (Maksimal 5 Halaman per Monitor):\n"
                    . "Satu monitor domain kini dapat memantau hingga 5 halaman sekaligus (Halaman Utama '/' ditambah maksimal 4 sub-halaman seperti '/tentang', '/login', '/kontak', '/layanan') melalui gabungan 2 metode:\n"
                    . "- Opsi 1 (Input Path/URL Manual - Critical Watchlist): Anda dapat mengetik langsung path spesifik (misal '/tentang' atau '/login') lalu klik '+ Tambah'.\n"
                    . "- Opsi 2 (Deteksi Sub-Halaman Otomatis): Klik tombol 'Deteksi Sub-Halaman'. Bot RedSim otomatis membaca file sitemap.xml milik target, dan jika website tidak punya sitemap.xml, bot otomatis melakukan shallow crawl pada tautan internal (<a href>) di halaman utama untuk menemukan sub-halaman yang tersedia.\n"
                    . "Cara Menambah Halaman pada Monitor yang Sudah Ada:\n"
                    . "1. Buka menu 'Monitor Aktif', lalu klik monitor Anda untuk masuk ke halaman 'Detail Monitor'.\n"
                    . "2. Pada bagian 'Halaman yang Dipantau (X/5 Halaman)', klik tombol 'Kelola Halaman (Opsi 1 & 2)'.\n"
                    . "3. Klik 'Deteksi Otomatis Sub-Halaman (Opsi 2)' atau ketik path manual seperti '/tentang' lalu klik '+ Tambah', kemudian klik 'Simpan Daftar Halaman'.\n"
                    . "4. Anda juga dapat menekan tombol 'Periksa Sekarang' di sisi kanan halaman Detail Monitor untuk langsung menjalankan pengecekan seluruh halaman tanpa harus menunggu jadwal interval berikutnya.",
            ],
            [
                'id'       => 'redsim-doc-05',
                'title'    => 'Alert Integritas, Anti-Spam WhatsApp, & Self-Healing Monitoring',
                'category' => 'alert-integritas',
                'keywords' => ['alert integritas', 'spam', 'whatsapp terus menerus', 'anti spam', 'berhenti sendiri', 'perbarui baseline', 'konfirmasi perubahan wajar'],
                'content'  => "Cara Kerja Alert Integritas & Proteksi Anti-Spam WhatsApp di RedSim:\n"
                    . "1. Deteksi Perubahan: Setiap 15 menit (atau sesuai interval yang dipilih), RedSim membandingkan kondisi terbaru setiap halaman yang dipantau terhadap baseline-nya (judul halaman, heading H1, perubahan isi teks, injeksi script/iframe eksternal, dan kata kunci defacement/SEO spam).\n"
                    . "2. Sistem Anti-Spam & Deduplikasi Cerdas (State Fingerprint):\n"
                    . "   - Ketika terjadi perubahan/defacement pada suatu halaman (misal di '/tentang'), RedSim langsung membuat 1 Alert Integritas (mencantumkan badge 'Halaman Terdampak: /tentang') dan mengirimkan 1 pesan notifikasi WhatsApp.\n"
                    . "   - Pada pemeriksaan 15 menit berikutnya, jika kode HTML halaman tersebut MASIH berada dalam kondisi perubahan yang sama persis (belum diperbaiki), RedSim TETAP melakukan pemeriksaan berkala dan memperbarui waktu 'Terakhir diperiksa', TETAPI menahan pembuatan alert duplikat dan TIDAK mengirim ulang pesan WhatsApp yang sama terus-menerus.\n"
                    . "   - Notifikasi WhatsApp baru akan dikirim kembali apabila terjadi perubahan/eskalasi baru yang berbeda, atau jika website sempat pulih kembali normal lalu terdeteksi diubah lagi di kemudian hari.\n"
                    . "3. Kapan Harus Klik 'Perbarui Baseline' vs 'Konfirmasi Perubahan Wajar'?\n"
                    . "   - Jika perubahan HTML tersebut adalah pembaruan resmi dari Anda sendiri (bukan serangan), klik tombol 'Perbarui Baseline' di Detail Monitor agar kondisi halaman saat ini dijadikan acuan normal yang baru.\n"
                    . "4. Self-Healing Monitoring & OpenWA: Monitor Aktif dilengkapi mekanisme self-healing sehingga tidak akan mati/berhenti permanen meskipun website target sempat mengalami gangguan koneksi sementara, dan sesi OpenWA memiliki auto-recovery otomatis.",
            ],
            [
                'id'       => 'redsim-doc-06',
                'title'    => 'Cara Menggunakan Manajemen Insiden & Remediasi (SOC)',
                'category' => 'insiden',
                'keywords' => ['insiden', 'remediasi', 'soc', 'tiket', 'open', 'investigating', 'patching', 'resolved', 'closed', 'pic', 'sla'],
                'content'  => "Fitur Manajemen Insiden & Remediasi (menu 'Insiden & Remediasi [SOC]') adalah pusat pelacakan perbaikan celah keamanan dari awal ditemukan hingga tuntas diverifikasi.\n"
                    . "Tiga Cara Membuat Tiket Insiden:\n"
                    . "1. 1-Klik dari Temuan Scan (di halaman Detail Laporan atau Hub Temuan): Klik tombol eskalasi ke insiden pada kartu temuan. Judul, tingkat keparahan, target, kode rentan, dan saran perbaikan otomatis disalin ke tiket.\n"
                    . "2. 1-Klik dari Risiko Subdomain Takeover / Defacement Alert.\n"
                    . "3. Buat Manual: Klik tombol 'Buat Insiden Baru' di halaman Insiden.\n"
                    . "Lima Tahap Siklus Penanganan Insiden (Incident Response Lifecycle):\n"
                    . "1. Open (Baru): Tiket baru dibuat dan dipilah prioritasnya (triase).\n"
                    . "2. Investigating (Investigasi): Tim menyelidiki akar masalah (root cause) dan dampak teknis.\n"
                    . "3. Patching (Perbaikan): Pengembang sedang menambal kode program atau memperbarui konfigurasi server.\n"
                    . "4. Resolved (Terselesaikan): Perbaikan selesai dipasang dan sudah diuji ulang (re-scan). Sistem otomatis mencatat waktu selesai.\n"
                    . "5. Closed (Ditutup): Tiket resmi ditutup sebagai arsip audit.\n"
                    . "Sinkronisasi Otomatis Dua Arah: Saat tiket insiden diubah menjadi Resolved atau Closed, status temuan terkait di Hub Temuan otomatis berubah menjadi 'Selesai'.",
            ],
            [
                'id'       => 'redsim-doc-07',
                'title'    => 'Hub Temuan, Generate AI Fix, & Cetak Laporan PDF Lengkap',
                'category' => 'temuan',
                'keywords' => ['hub temuan', 'ai fix', 'generate ai fix', 'pdf', 'unduh pdf', 'remediasi ai', 'langkah perbaikan'],
                'content'  => "Panduan Hub Temuan & Fitur Generate AI Fix:\n"
                    . "1. Setiap celah keamanan dari Pemindai URL maupun Analisis Kode dikumpulkan di halaman Detail Laporan dan menu 'Hub Temuan'.\n"
                    . "2. Pada setiap kartu temuan, terdapat tombol 'Generate AI Fix'. Ketika diklik, AI RedSim menyusun panduan perbaikan teknis mendalam yang berisi: langkah-langkah perbaikan berurutan, contoh potongan kode konfigurasi yang aman, cara verifikasi perbaikan, serta rekomendasi tools.\n"
                    . "3. Tips Sebelum Mengunduh Laporan PDF: Pada halaman Detail Laporan, tombol 'Unduh PDF' menampilkan indikator apakah seluruh temuan sudah memiliki AI Fix. Disarankan menekan 'Generate AI Fix' pada temuan-temuan penting terlebih dahulu sebelum mengunduh PDF agar dokumen PDF yang dicetak memuat panduan perbaikan teknis yang lengkap.",
            ],
            [
                'id'       => 'redsim-doc-08',
                'title'    => 'Cara Menggunakan Analisis Kode Sumber (SAST)',
                'category' => 'analisis-kode',
                'keywords' => ['analisis kode', 'sast', 'upload kode', 'source code', 'celah kode', 'sql injection', 'xss'],
                'content'  => "Panduan Fitur Analisis Kode (Static Application Security Testing / SAST):\n"
                    . "1. Buka menu 'Analisis Kode' di sidebar.\n"
                    . "2. Unggah file kode sumber atau tempelkan potongan kode program (mendukung PHP, JavaScript, TypeScript, Python, Java, Go, SQL, HTML, dll.).\n"
                    . "3. AI RedSim bersama basis pengetahuan RAG (CWE & OWASP Top 10) akan memindai pola sink berbahaya seperti SQL Injection, Cross-Site Scripting (XSS), Command Injection, Insecure Deserialization, Hardcoded Credentials, dan Path Traversal.\n"
                    . "4. Hasil analisis menampilkan Skor Keamanan Kode, daftar temuan lengkap dengan nomor baris, potongan Kode Rentan, dan rekomendasi Kode Aman penggantinya.",
            ],
            [
                'id'       => 'redsim-doc-09',
                'title'    => 'Cara Menggunakan Fitur CVE Intelligence (AI + RAG CVE Triage)',
                'category' => 'cve-intel',
                'keywords' => ['cve intelligence', 'cve intel', 'cve triage', 'nvd', 'cisa kev', 'cvss', 'cari cve', 'mitigasi cve'],
                'content'  => "Panduan Lengkap Menggunakan Fitur CVE Intelligence di RedSim:\n"
                    . "Fungsi Utama: Menarik data live dari NVD NIST API v2.0, memeriksa status eksploitasi aktif di katalog CISA KEV, memadukannya dengan konteks CWE/CAPEC/OWASP/ATT&CK dari Dual-RAG, lalu membedah mekanisme celah, dampak nyata, prioritas patching, dan langkah mitigasi spesifik menggunakan AI serta perhitungan deterministik FIRST CVSS v3.1.\n"
                    . "Langkah-Langkah Cara Menggunakan:\n"
                    . "1. Buka menu 'CVE Intelligence [RAG]' di sidebar kiri (di bawah kategori Analisis).\n"
                    . "2. Pilih mode 'CVE ID (NVD)' lalu masukkan nomor CVE (contoh: CVE-2024-4577, CVE-2024-6387) ATAU pilih mode 'Triage Manual' untuk menganalisis temuan tanpa ID CVE.\n"
                    . "3. Klik tombol 'Mulai Triage AI + RAG'. Sistem akan menampilkan:\n"
                    . "   - Kartu informasi resmi NVD beserta produk terdampak (CPE) dan status eksploitasi aktif CISA KEV.\n"
                    . "   - Skor & 8 metrik vektor CVSS v3.1 deterministik (jika CVE belum punya skor resmi di NVD, vektor diturunkan lewat AI + RAG lalu dihitung rumus FIRST).\n"
                    . "   - Bedah teknis AI + RAG (ringkasan, mekanisme celah, dampak nyata, skenario serangan, dan langkah patching konkret) beserta rujukan dokumen RAG.",
            ],
            [
                'id'       => 'redsim-doc-19',
                'title'    => 'Cara Menggunakan Fitur Threat Hunt by CVE (ASM)',
                'category' => 'threat-hunt',
                'keywords' => ['threat hunt', 'threat hunting', 'threat hunt by cve', 'paparan cve', 'buruan ancaman'],
                'content'  => "Panduan Lengkap Menggunakan Fitur Threat Hunt by CVE (ASM) di RedSim:\n"
                    . "Fungsi Utama: Mendeteksi secara proaktif apakah aset, domain, atau subdomain yang Anda miliki terdampak oleh suatu kerentanan CVE tertentu.\n"
                    . "Langkah-Langkah Cara Menggunakan:\n"
                    . "1. Buka menu 'Threat Hunt by CVE [ASM]' di sidebar kiri.\n"
                    . "2. Masukkan ID CVE (contoh: CVE-2024-xxxx) atau nama teknologi/komponen yang ingin diburu (contoh: Nginx, PHP, WordPress, jQuery) pada kolom pencarian Threat Hunt.\n"
                    . "3. Sistem akan memeriksa seluruh aset & riwayat tech-stack hasil scan Anda.\n"
                    . "4. Klik tombol 'Mulai Threat Hunt'.\n"
                    . "5. Sistem akan mencocokkan fingerprint teknologi (Tech Stack), header server, dan subdomain dari aset Anda terhadap spesifikasi CVE tersebut, lalu menampilkan daftar aset mana yang Aman dan mana yang Terindikasi Rentan beserta rekomendasi mitigasinya.",
            ],
            [
                'id'       => 'redsim-doc-10',
                'title'    => 'Red Team Lab (Simulasi Serangan MITRE ATT&CK & Kalkulator CVSS v3.1)',
                'category' => 'red-team-lab',
                'keywords' => ['red team lab', 'simulasi serangan', 'mitre att&ck', 'kalkulator cvss', 'cvss', 'skenario serangan'],
                'content'  => "Panduan Fitur Red Team Lab:\n"
                    . "1. Kalkulator CVSS v3.1 Interaktif: Hitung skor keparahan kerentanan (0.0–10.0) berdasarkan metrik Base Score (Attack Vector, Attack Complexity, Privileges Required, User Interaction, Scope, Confidentiality, Integrity, Availability).\n"
                    . "2. Simulasi Serangan (Attack Path & MITRE ATT&CK): Dari hasil pemindaian, RedSim memetakan bagaimana penyerang dapat merangkai temuan yang ada menjadi tahapan serangan nyata sesuai kerangka MITRE ATT&CK (Reconnaissance, Initial Access, Execution, Persistence, Exfiltration) beserta narasi teknis untuk latihan pertahanan (Blue Team).",
            ],
            [
                'id'       => 'redsim-doc-11',
                'title'    => 'Konfigurasi Model AI, Notifikasi WhatsApp, & Fitur Kirim/Buat Gambar di Chat AI',
                'category' => 'konfigurasi-ai-chat',
                'keywords' => ['model ai', 'konfigurasi ai', 'api key', 'oauth', 'google', 'gemini', 'groq', 'nvidia', 'chat ai', 'upload gambar', 'buat gambar', 'generate gambar', 'screenshot', 'whatsapp', 'profil'],
                'content'  => "Panduan Konfigurasi Model AI, Profil WhatsApp, serta Fitur Kirim & Buat Gambar di Chat AI:\n"
                    . "1. Mengatur Model AI (menu 'Model AI'):\n"
                    . "   - Pengguna dapat menghubungkan akun Google Gemini melalui OAuth atau memasukkan API Key pribadi (Google AI Studio / Gemini, Groq, OpenAI, NVIDIA NIM, OpenRouter).\n"
                    . "   - Pilih model default yang diinginkan. Jika tidak diatur, sistem otomatis menggunakan konfigurasi AI dari server.\n"
                    . "2. Mengatur Nomor WhatsApp Notifikasi (menu 'Edit Profil'):\n"
                    . "   - Klik nama pengguna di pojok kiri bawah -> Edit Profil -> masukkan nomor WhatsApp aktif (format 08xx atau 628xx) agar menerima OTP, notifikasi hasil scan selesai, dan Alert Integritas Monitor Aktif.\n"
                    . "3. Mengirim / Upload Gambar ke AI Security Assistant (Multimodal Vision Input):\n"
                    . "   - Di halaman Chat AI, klik tombol ikon gambar (Unggah Gambar) di kiri kolom ketik pesan, tarik-lepas (drag & drop) file gambar, atau tekan Ctrl+V (paste screenshot langsung dari clipboard).\n"
                    . "   - Anda dapat mengirim screenshot halaman RedSim untuk meminta panduan penggunaan fitur, atau mengirim screenshot potongan kode, log error terminal, dan hasil temuan kerentanan untuk dianalisis secara visual.\n"
                    . "4. Meminta AI Membuat Gambar (Image Generation Output):\n"
                    . "   - Anda dapat mengaktifkan tombol mode 'Buat Gambar' di area input Chat AI, atau langsung mengetik perintah seperti 'Buatkan gambar...', 'Gambarkan ilustrasi...', atau 'Generate image...'.\n"
                    . "   - AI RedSim akan membuat gambar sesuai deskripsi Anda lengkap dengan penjelasan Bahasa Indonesia dan tombol 'Unduh Gambar'.",
            ],
            [
                'id'       => 'redsim-doc-12',
                'title'    => 'Riwayat Scan, Bandingkan Hasil Scan (Diff Antar-Waktu), & Cetak PDF',
                'category' => 'riwayat-scan',
                'keywords' => ['riwayat scan', 'bandingkan', 'compare', 'perbandingan scan', 'hapus riwayat', 'cetak laporan', 'filter status'],
                'content'  => "Panduan Fitur Riwayat Scan & Bandingkan Hasil Scan:\n"
                    . "1. Menu 'Riwayat Scan' menyimpan seluruh histori pemindaian URL maupun Analisis Kode beserta Skor Keamanan AI, tipe scan, tanggal, dan statusnya.\n"
                    . "2. Fitur Bandingkan Scan (Diff Antar-Waktu): Pada baris riwayat scan URL yang pernah dipindai lebih dari satu kali, klik ikon 'Bandingkan' untuk melihat perubahan postur keamanan antara pemindaian lama dan pemindaian terbaru (apakah Skor Keamanan naik/turun, celah mana yang sudah berhasil diperbaiki, dan apakah ada celah baru yang muncul).\n"
                    . "3. Unduh Laporan PDF: Masuk ke 'Detail' laporan lalu klik tombol 'Unduh PDF' untuk mencetak dokumen laporan resmi yang mencantumkan Skor Keamanan AI, Skor Reputasi VirusTotal/URLScan, Ringkasan Eksekutif, Ringkasan Teknis, daftar Temuan, dan Panduan Perbaikan AI Fix.",
            ],
            [
                'id'       => 'redsim-doc-13',
                'title'    => 'Hub Edukasi, Tantangan Keamanan (CTF/Kuis), Ensiklopedia, & Leaderboard',
                'category' => 'edukasi',
                'keywords' => ['hub edukasi', 'edukasi', 'belajar', 'tantangan', 'soal', 'ctf', 'kuis', 'poin', 'leaderboard', 'peringkat', 'ensiklopedia'],
                'content'  => "Panduan Fitur Hub Edukasi & Leaderboard di RedSim:\n"
                    . "1. Hub Edukasi (menu 'Hub Edukasi'): Dirancang untuk pelajar dan mahasiswa keamanan siber guna mempelajari konsep kerentanan web (SQL Injection, XSS, CSRF, SSRF, Broken Authentication, Security Misconfiguration) secara interaktif.\n"
                    . "2. Tantangan Keamanan: Pengguna dapat mengerjakan soal dan tantangan analisis keamanan berdasarkan tingkat kesulitan (Mudah, Sedang, Sulit). Setiap tantangan yang berhasil dijawab dengan benar akan memberikan poin.\n"
                    . "3. Ensiklopedia Keamanan: Kamus referensi istilah keamanan siber, teknik serangan, dan standar pertahanan aplikasi web.\n"
                    . "4. Leaderboard (Papan Peringkat): Menampilkan peringkat pengguna berdasarkan akumulasi poin penyelesaian tantangan edukasi.",
            ],
            [
                'id'       => 'redsim-doc-14',
                'title'    => 'Arsitektur Dual-RAG (Retrieval-Augmented Generation) & Kalkulasi CVSS v3.1 RedSim',
                'category' => 'arsitektur-rag',
                'keywords' => ['rag', 'triple rag', 'dual rag', 'pinecone', 'nvd', 'cwe', 'capec', 'owasp', 'cara kerja ai', 'hybrid search', 'bm25', 'cvss'],
                'content'  => "Cara Kerja Arsitektur RAG & Penilaian CVSS v3.1 di RedSim:\n"
                    . "RedSim menggabungkan sumber basis pengetahuan vektor di Pinecone untuk memastikan jawaban AI akurat, bebas halusinasi, dan kontekstual:\n"
                    . "1. Basis Pengetahuan Keamanan Umum (index 'redsim-rag'): Menyimpan ribuan dokumen standar keamanan siber (OWASP Top 10, CWE, CAPEC, MITRE ATT&CK, CISA KEV, dan best practices pentesting) menggunakan pencarian Hybrid (Semantic Dense Vector + BM25 Keyword Re-ranking).\n"
                    . "2. Database NVD CVE Terbaru (index 'redsim-nvd-cve'): Menyimpan data kerentanan CVE resmi tahun 2024–2026 lengkap dengan skor CVSS dan komponen terdampak.\n"
                    . "3. Basis Pengetahuan Aplikasi RedSim (index 'redsim-self-knowlage'): Khusus Chat AI untuk dokumentasi fitur dan panduan penggunaan RedSim.\n"
                    . "Setiap temuan keamanan dinilai secara deterministik dengan rumus standar industri FIRST CVSS v3.1 dan dikaitkan langsung dengan rujukan CWE, CAPEC, OWASP, atau CVE.",
            ],
            [
                'id'       => 'redsim-doc-15',
                'title'    => 'Panduan Area Admin: Dashboard Admin, Manajemen Pengguna, & Soal Edukasi',
                'category' => 'admin',
                'keywords' => ['admin', 'dashboard admin', 'manajemen pengguna', 'user', 'tier', 'soal edukasi', 'tambah tantangan'],
                'content'  => "Panduan Fitur Area Administrasi (Khusus Akun Admin RedSim):\n"
                    . "1. Dashboard Admin: Menampilkan metrik keseluruhan sistem (total pengguna, total pemindaian, distribusi tingkat keparahan temuan seluruh pengguna, dan aktivitas terbaru).\n"
                    . "2. Manajemen Pengguna: Admin dapat melihat daftar pengguna terdaftar, mengubah peran/tier pengguna (Pengguna biasa atau Admin), memverifikasi status akun, atau mengatur ulang akses pengguna.\n"
                    . "3. Soal Edukasi (Manajemen Tantangan): Admin dapat membuat, mengedit, atau menghapus soal tantangan keamanan baru untuk Hub Edukasi lengkap dengan kategori, bobot poin, petunjuk (hint), dan kunci jawaban.",
            ],
            [
                'id'       => 'redsim-doc-16',
                'title'    => 'Panduan Area Admin: WhatsApp Gateway, Benchmark, Kesehatan Sistem, & Audit Log',
                'category' => 'admin-ops',
                'keywords' => ['whatsapp admin', 'qr code wa', 'kesehatan sistem', 'audit log', 'benchmark rag', 'model ai pribadi'],
                'content'  => "Panduan Operasional & Pemantauan Sistem untuk Admin RedSim:\n"
                    . "1. Model AI Pribadi (BYOK): Admin tidak lagi menyediakan API Key AI bersama untuk seluruh pengguna. Setiap pengguna (termasuk admin) mengatur API Key atau Google OAuth pribadinya masing-masing di halaman Model AI (/profil/ai) sebelum menjalankan pemindaian berbasis AI.\n"
                    . "2. Pengaturan WhatsApp (OpenWA Gateway): Memantau status koneksi sesi WhatsApp Gateway, memindai QR Code WhatsApp jika belum tertaut, serta menguji pengiriman pesan notifikasi WA.\n"
                    . "3. Benchmark Riset: Menguji dan membandingkan performa akurasi retrieval RAG dan prediksi ML.\n"
                    . "4. Kesehatan Sistem (System Health): Memantau status koneksi Database PostgreSQL, Pinecone Vector DB, Layanan ML Python (:5001), Queue Worker, dan ruang penyimpanan server secara real-time.\n"
                    . "5. Audit Log: Mencatat seluruh jejak aktivitas penting di sistem (login, pemindaian, pengunduhan laporan PDF, perubahan konfigurasi admin) untuk kepatuhan audit keamanan.",
            ],
            [
                'id'       => 'redsim-doc-17',
                'title'    => 'Troubleshooting & Pertanyaan Umum (FAQ) Penggunaan RedSim',
                'category' => 'faq',
                'keywords' => ['faq', 'masalah', 'error', 'kuota ai habis', 'tidak muncul', 'lambat', 'queue worker', 'bantuan', 'cara mengatasi'],
                'content'  => "Solusi Masalah Umum (Troubleshooting FAQ) di RedSim:\n"
                    . "1. Muncul Pesan 'Kuota AI Habis (HTTP 429)': Terjadi jika batas request per menit API key gratis tercapai. Tunggu 1–2 menit lalu klik tombol 'Analisis Ulang AI' pada halaman laporan, atau tambahkan API Key pribadi di menu 'Model AI'.\n"
                    . "2. Pemindaian URL atau Monitor Aktif Berstatus 'Menunggu': Pastikan proses antrean latar belakang berjalan (`php artisan queue:work --queue=monitoring,default`).\n"
                    . "3. Mengapa Perubahan di Sub-Halaman (misal /tentang) Tidak Terdeteksi? Pastikan sub-halaman tersebut sudah terdaftar pada daftar 'Halaman yang Dipantau (X/5 Halaman)' di Detail Monitor. Klik 'Kelola Halaman (Opsi 1 & 2)' -> klik 'Deteksi Otomatis Sub-Halaman' atau tambahkan '/tentang' -> klik 'Simpan Daftar Halaman'.\n"
                    . "4. Mengapa Laporan PDF Belum Memuat Langkah Perbaikan Kode Lengkap? Buka halaman Detail Laporan, klik tombol 'Generate AI Fix' pada kartu temuan yang diinginkan hingga berstatus lengkap, lalu klik 'Unduh PDF' kembali.",
            ],
            [
                'id'       => 'redsim-doc-18',
                'title'    => 'Cara Membaca Hasil Pemindaian URL (SSL/TLS, Security Headers, Port, Subdomain, & Tech Stack)',
                'category' => 'interpretasi-hasil',
                'keywords' => ['ssl', 'tls', 'security headers', 'csp', 'hsts', 'port terbuka', 'file sensitif', 'tech stack', 'subdomain takeover', 'cara baca laporan'],
                'content'  => "Panduan Membaca Bagian-Bagian Teknis pada Halaman Hasil Pemindaian URL:\n"
                    . "1. Kartu KPI Utama (4 Kartu Teratas): Menampilkan Skor Keamanan AI (0–100) beserta Skor Reputasi (VT/URLScan), Status Keamanan (Aman / Mencurigakan / Berbahaya), jumlah Vendor VirusTotal yang menandai bahaya, dan Skor Security Headers.\n"
                    . "2. Breakdown Skor Keamanan (Mode Intens): Merinci kontribusi nilai dari setiap komponen (VirusTotal, Headers, SSL/TLS, Cookies, CORS, HTTP Methods, Redirects, serta bonus Email Security atau penalti File Sensitif & Port Terbuka).\n"
                    . "3. Status SSL/TLS: Menampilkan validitas sertifikat HTTPS, penerbit (Issuer), sisa hari sebelum kedaluwarsa, versi protokol (misal TLSv1.3), dan Cipher Suite.\n"
                    . "4. Security Headers (15 Diperiksa): Menampilkan header mana yang sudah terpasang (hijau) dan mana yang belum ada (merah) seperti Content-Security-Policy (mencegah XSS) dan Strict-Transport-Security (memaksa HTTPS).\n"
                    . "5. Subdomain Discovery & Takeover Risk: Menampilkan daftar subdomain yang ditemukan beserta peringatan jika ada Dangling CNAME yang berisiko dibajak (bisa langsung dieskalasi menjadi tiket Insiden dalam 1 klik).",
            ],
        ];
    }
}
