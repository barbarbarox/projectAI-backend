<?php

namespace App\Console\Commands;

use App\Jobs\WebsiteMonitoringCheckJob;
use App\Models\WebsiteMonitor;
use App\Services\WhatsappService;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Log;

class MonitoringDispatchCommand extends Command
{
    protected $signature   = 'monitor:dispatch';
    protected $description = 'Dispatch monitoring check jobs untuk semua monitor yang sudah jatuh tempo & jaga sesi OpenWA tetap aktif.';

    public function handle(): void
    {
        // 1. Self-healing OpenWA session keep-alive setiap 5 menit
        try {
            if (!Cache::has('redsim_openwa_keepalive_lock')) {
                Cache::put('redsim_openwa_keepalive_lock', true, now()->addMinutes(5));
                app(WhatsappService::class)->ensureSessionActive();
            }
        } catch (\Throwable $e) {
            Log::debug('monitor:dispatch OpenWA keep-alive skip: ' . $e->getMessage());
        }

        // 2. Pulihkan monitor yang sempat berstatus 'error' agar tidak pernah berhenti sendiri
        WebsiteMonitor::where('status', 'error')->update(['status' => 'active']);

        // 3. Ambil semua monitor aktif yang sudah jatuh tempo
        $due = WebsiteMonitor::where('status', 'active')
            ->where(function ($q) {
                $q->whereNull('next_check_at')
                  ->orWhere('next_check_at', '<=', now());
            })
            ->get();

        if ($due->isEmpty()) {
            return;
        }

        $this->info("Mendispatch {$due->count()} monitoring job...");

        foreach ($due as $monitor) {
            // Majukan next_check_at terlebih dahulu agar tidak ter-dispatch ganda pada menit berikutnya
            $monitor->update([
                'next_check_at' => now()->addMinutes(max(15, (int) $monitor->interval_menit)),
            ]);
            WebsiteMonitoringCheckJob::dispatch($monitor->id);
            Log::info("monitor:dispatch → job dispatched untuk monitor #{$monitor->id} [{$monitor->target_url}]");
        }

        $this->info("Selesai.");
    }
}
