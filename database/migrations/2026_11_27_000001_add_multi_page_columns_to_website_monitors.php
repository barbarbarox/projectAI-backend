<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (Schema::hasTable('website_monitors') && !Schema::hasColumn('website_monitors', 'monitored_urls')) {
            Schema::table('website_monitors', function (Blueprint $table) {
                $table->json('monitored_urls')->nullable()->after('target_url');
            });
        }

        if (Schema::hasTable('website_baselines') && !Schema::hasColumn('website_baselines', 'sub_baselines')) {
            Schema::table('website_baselines', function (Blueprint $table) {
                $table->json('sub_baselines')->nullable()->after('screenshot_path');
            });
        }
    }

    public function down(): void
    {
        if (Schema::hasTable('website_monitors') && Schema::hasColumn('website_monitors', 'monitored_urls')) {
            Schema::table('website_monitors', function (Blueprint $table) {
                $table->dropColumn('monitored_urls');
            });
        }

        if (Schema::hasTable('website_baselines') && Schema::hasColumn('website_baselines', 'sub_baselines')) {
            Schema::table('website_baselines', function (Blueprint $table) {
                $table->dropColumn('sub_baselines');
            });
        }
    }
};
