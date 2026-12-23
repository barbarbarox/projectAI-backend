<?php

namespace App\Traits;

use App\Models\AppSetting;
use App\Models\Scan;
use App\Services\WhatsappService;
use Illuminate\Support\Facades\Cache;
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
            $phone = $user->phone ?? AppSetting::getValue('wa_sender_number');
            if (empty($phone)) {
                return;
            }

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

    /**
     * Kirim alert WhatsApp otomatis apabila pemindaian menemukan kerentanan
     * berstatus Kritis atau memiliki skor CVSS v3.1 >= 9.0.
     */
    protected function notifyCriticalFindingsViaWa(Scan $scan, iterable $temuans): void
    {
        try {
            $criticalFindings = [];
            foreach ($temuans as $t) {
                $sev  = strtolower(trim((string) ($t->tingkat_keparahan ?? '')));
                $cvss = (float) ($t->cvss_score ?? 0);
                if (in_array($sev, ['kritis', 'critical'], true) || $cvss >= 9.0) {
                    $criticalFindings[] = $t;
                }
            }

            if (empty($criticalFindings)) {
                return;
            }

            // Throttle per scan selama 10 menit agar tidak mengirim alert ganda
            $cacheKey = 'wa_critical_alert_scan_' . $scan->id;
            if (Cache::has($cacheKey)) {
                return;
            }
            Cache::put($cacheKey, true, 600);

            $recipients = [];
            $userPhone  = trim((string) ($scan->user->phone ?? ''));
            $adminPhone = trim((string) (AppSetting::getValue('wa_sender_number') ?: env('OPENWA_SENDER_NUMBER', '')));

            if ($userPhone !== '') {
                $recipients[] = $userPhone;
            }
            if ($adminPhone !== '' && !in_array($adminPhone, $recipients, true)) {
                $recipients[] = $adminPhone;
            }

            if (empty($recipients)) {
                return;
            }

            $wa     = app(WhatsappService::class);
            $target = $scan->target ?? $scan->nama_file ?? 'Unknown';
            $tipe   = $scan->tipe_scan ?? 'scan';

            foreach ($recipients as $phone) {
                $wa->sendCriticalFindingAlert($phone, $target, $tipe, $criticalFindings);
            }

            Log::info('[WhatsappService] Alert temuan kritis terkirim', [
                'scan_id'        => $scan->id,
                'critical_count' => count($criticalFindings),
                'recipients'     => count($recipients),
            ]);
        } catch (\Throwable $e) {
            Log::warning('Gagal kirim alert kritis WA: ' . $e->getMessage());
        }
    }
}
