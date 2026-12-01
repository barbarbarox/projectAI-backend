<?php

namespace App\Console\Commands;

use App\Services\RedSimKnowledgeService;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\Storage;

class IngestRedSimDocsCommand extends Command
{
    protected $signature = 'redsim:ingest-docs
                            {--index= : Nama index Pinecone tujuan (default dari PINECONE_REDSIM_INDEX atau PINECONE_INDEX)}
                            {--namespace=default : Namespace Pinecone tujuan}
                            {--export-only : Hanya ekspor file JSON/Markdown lokal tanpa upload ke Pinecone}';

    protected $description = 'Ekspor dan upload basis pengetahuan aplikasi RedSim ke index Pinecone untuk RAG Chat AI.';

    public function handle(RedSimKnowledgeService $knowledgeService): int
    {
        $chunks = $knowledgeService->getKnowledgeChunks();

        // 1. Simpan salinan JSON & Markdown di storage/app/knowledge
        Storage::disk('local')->put(
            'knowledge/redsim_knowledge_chunks.json',
            json_encode($chunks, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE)
        );

        $md = "# Dokumentasi & Basis Pengetahuan Resmi Aplikasi RedSim\n\n";
        foreach ($chunks as $c) {
            $md .= "## {$c['title']} (`{$c['id']}`)\n\n{$c['content']}\n\n---\n\n";
        }
        Storage::disk('local')->put('knowledge/redsim_panduan_lengkap.md', $md);

        $this->info('File dataset lokal berhasil diekspor ke:');
        $this->line(' - storage/app/private/knowledge/redsim_knowledge_chunks.json (' . count($chunks) . ' chunks)');
        $this->line(' - storage/app/private/knowledge/redsim_panduan_lengkap.md');

        if ($this->option('export-only')) {
            return self::SUCCESS;
        }

        $indexName = $this->option('index') ?: env('PINECONE_REDSIM_INDEX');
        $namespace = (string) ($this->option('namespace') ?: 'default');

        $this->info('Mengunggah ' . count($chunks) . ' chunk pengetahuan RedSim ke Pinecone (namespace: \'' . $namespace . '\')...');

        try {
            $res = $knowledgeService->ingestToPinecone($indexName ?: null, $namespace);
            $this->info("Berhasil mengunggah {$res['count']} chunk ke index '{$res['index']}' ({$res['host']})!");
            return self::SUCCESS;
        } catch (\Throwable $e) {
            $this->error('Gagal upload ke Pinecone: ' . $e->getMessage());
            return self::FAILURE;
        }
    }
}
