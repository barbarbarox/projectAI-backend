<?php

namespace App\Traits;

use App\Models\Scan;
use App\Services\WhatsappService;
use Illuminate\Support\Facades\Log;

trait NotifyScanComplete
{
    /**
     * Kirim notifikasi scan selesai via WhatsApp.
     */
    protected function notifyScanCompleteViaWa(Scan $scan): void
    {
        try {
            $user = $scan->user;
            $phone = $user->phone ?? \App\Models\AppSetting::getValue('wa_sender_number');
            if (empty($phone)) return;

            $userName = $user->name ?? 'Admin';
            $wa = app(WhatsappService::class);
            $wa->sendScanComplete(
                $phone,
                $userName,
                $scan->target ?? 'Unknown',
                ucfirst($scan->tipe_scan ?? 'scan'),
                $scan->skor_keamanan
            );
        } catch (\Exception $e) {
            Log::warning("Gagal kirim notifikasi scan WA: " . $e->getMessage());
        }
    }
}
