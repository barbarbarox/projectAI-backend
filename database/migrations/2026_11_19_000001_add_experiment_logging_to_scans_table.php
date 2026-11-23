<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Migration: Tambah kolom logging eksperimen ke tabel scans.
 *
 * Kolom yang ditambahkan untuk mendukung eksperimen skripsi DSR:
 *   rag_chunks_used   — Jumlah chunk RAG yang benar-benar dipakai saat analisis
 *   rag_avg_similarity — Rata-rata similarity score dari chunks yang diambil (0.00–1.00)
 *
 * Kolom `mode_rag` sudah ada (dengan_rag / tanpa_rag) sejak migration sebelumnya.
 * Dua kolom ini melengkapi logging agar analisis korelasi retrieval quality vs akurasi
 * LLM bisa dilakukan pasca-eksperimen.
 *
 * @author  Akbar Maulana (6404240019) — Skripsi DSR RedSim
 * @created 2026-11-19
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('scans', function (Blueprint $table) {
            // Jumlah chunk RAG yang digunakan — null jika mode_rag = 'tanpa_rag'
            $table->unsignedTinyInteger('rag_chunks_used')
                ->nullable()
                ->after('rag_references')
                ->comment('Jumlah chunk RAG yang dipakai saat analisis (null = tanpa RAG)');

            // Rata-rata similarity score — null jika mode_rag = 'tanpa_rag'
            $table->decimal('rag_avg_similarity', 4, 3)
                ->nullable()
                ->after('rag_chunks_used')
                ->comment('Rata-rata cosine similarity score dari chunk RAG (0.000–1.000)');
        });
    }

    public function down(): void
    {
        Schema::table('scans', function (Blueprint $table) {
            $table->dropColumn(['rag_chunks_used', 'rag_avg_similarity']);
        });
    }
};

