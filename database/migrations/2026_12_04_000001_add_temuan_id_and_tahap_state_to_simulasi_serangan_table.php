<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('simulasi_serangan', function (Blueprint $table) {
            if (!Schema::hasColumn('simulasi_serangan', 'temuan_id')) {
                $table->char('temuan_id', 36)->nullable()->after('scan_id');
                $table->foreign('temuan_id')
                    ->references('id')
                    ->on('temuan')
                    ->nullOnDelete();
            }

            if (!Schema::hasColumn('simulasi_serangan', 'tahapan_state')) {
                $table->json('tahapan_state')->nullable()->after('fase_attck');
            }
        });
    }

    public function down(): void
    {
        Schema::table('simulasi_serangan', function (Blueprint $table) {
            if (Schema::hasColumn('simulasi_serangan', 'temuan_id')) {
                $table->dropForeign(['temuan_id']);
                $table->dropColumn('temuan_id');
            }
            if (Schema::hasColumn('simulasi_serangan', 'tahapan_state')) {
                $table->dropColumn('tahapan_state');
            }
        });
    }
};
