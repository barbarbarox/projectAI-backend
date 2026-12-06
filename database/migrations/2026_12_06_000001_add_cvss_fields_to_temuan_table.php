<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('temuan', function (Blueprint $table) {
            if (!Schema::hasColumn('temuan', 'cvss_score')) {
                $table->decimal('cvss_score', 3, 1)->nullable()->after('tingkat_keparahan');
            }
            if (!Schema::hasColumn('temuan', 'cvss_vector')) {
                $table->string('cvss_vector', 120)->nullable()->after('cvss_score');
            }
            if (!Schema::hasColumn('temuan', 'cvss_penjelasan')) {
                $table->text('cvss_penjelasan')->nullable()->after('cvss_vector');
            }
        });
    }

    public function down(): void
    {
        Schema::table('temuan', function (Blueprint $table) {
            $cols = array_values(array_filter(
                ['cvss_penjelasan', 'cvss_vector', 'cvss_score'],
                fn (string $col) => Schema::hasColumn('temuan', $col)
            ));
            if (!empty($cols)) {
                $table->dropColumn($cols);
            }
        });
    }
};
