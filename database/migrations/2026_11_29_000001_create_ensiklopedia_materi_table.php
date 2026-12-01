<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (!Schema::hasTable('ensiklopedia_materi')) {
            Schema::create('ensiklopedia_materi', function (Blueprint $table) {
                $table->id();
                $table->string('slug', 200)->unique();
                $table->string('judul', 255);
                $table->string('kategori', 80)->default('kerentanan_web');
                $table->string('tingkat', 40)->default('dasar'); // dasar, menengah, lanjut
                $table->text('ringkasan');
                $table->longText('konten_penjelasan');
                $table->text('contoh_kode_rentan')->nullable();
                $table->text('contoh_kode_aman')->nullable();
                $table->string('bahasa_kode', 40)->nullable()->default('php');
                $table->json('langkah_mitigasi')->nullable();
                $table->json('referensi_standar')->nullable();
                $table->json('poin_kunci')->nullable();
                $table->smallInteger('estimasi_baca')->default(5);
                $table->json('rag_sources')->nullable();
                $table->boolean('is_aktif')->default(true);
                $table->foreignId('created_by')->nullable()->constrained('users')->nullOnDelete();
                $table->timestamps();

                $table->index(['kategori', 'is_aktif']);
                $table->index('tingkat');
            });
        }
    }

    public function down(): void
    {
        Schema::dropIfExists('ensiklopedia_materi');
    }
};
