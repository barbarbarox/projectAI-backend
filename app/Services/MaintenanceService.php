<?php

namespace App\Services;

use App\Models\AppSetting;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Schema;

class MaintenanceService
{
    public const CACHE_KEY = 'redsim_maintenance_state_v1';
    public const CACHE_TTL_SECONDS = 60;

    public const DEFAULT_TITLE = 'Sistem sedang dalam pemeliharaan';
    public const DEFAULT_MESSAGE = 'Kami sedang melakukan pembaruan dan peningkatan stabilitas platform RedSim. Seluruh layanan sementara ditutup dan akan segera kembali normal.';

    /**
     * Check whether maintenance mode is currently enabled.
     */
    public function isEnabled(): bool
    {
        return (bool) ($this->getState()['enabled'] ?? false);
    }

    /**
     * Retrieve the full maintenance mode configuration from cache/database.
     *
     * @return array{
     *     enabled: bool,
     *     title: string,
     *     message: string,
     *     estimate: string,
     *     started_at: ?string,
     *     updated_by: ?string
     * }
     */
    public function getState(): array
    {
        try {
            return Cache::remember(self::CACHE_KEY, self::CACHE_TTL_SECONDS, function () {
                if (!Schema::hasTable('app_settings')) {
                    return $this->defaultState();
                }

                $rows = AppSetting::whereIn('key', [
                    'maintenance_mode',
                    'maintenance_title',
                    'maintenance_message',
                    'maintenance_estimate',
                    'maintenance_started_at',
                    'maintenance_updated_by',
                ])->pluck('value', 'key');

                $enabled = in_array(strtolower((string) ($rows['maintenance_mode'] ?? '0')), ['1', 'true', 'on', 'yes'], true);
                $title = trim((string) ($rows['maintenance_title'] ?? ''));
                $message = trim((string) ($rows['maintenance_message'] ?? ''));
                $estimate = trim((string) ($rows['maintenance_estimate'] ?? ''));
                $startedAt = trim((string) ($rows['maintenance_started_at'] ?? ''));
                $updatedBy = trim((string) ($rows['maintenance_updated_by'] ?? ''));

                return [
                    'enabled'    => $enabled,
                    'title'      => $title !== '' ? $title : self::DEFAULT_TITLE,
                    'message'    => $message !== '' ? $message : self::DEFAULT_MESSAGE,
                    'estimate'   => $estimate,
                    'started_at' => $startedAt !== '' ? $startedAt : null,
                    'updated_by' => $updatedBy !== '' ? $updatedBy : null,
                ];
            });
        } catch (\Throwable $e) {
            Log::warning('[MaintenanceService] Gagal membaca status pemeliharaan: ' . $e->getMessage());
            return $this->defaultState();
        }
    }

    /**
     * Enable maintenance mode with custom title, message, and optional estimate.
     */
    public function enable(?string $title = null, ?string $message = null, ?string $estimate = null, ?string $updatedBy = null): array
    {
        $current = $this->getState();

        $finalTitle = trim((string) ($title ?? $current['title'])) ?: self::DEFAULT_TITLE;
        $finalMessage = trim((string) ($message ?? $current['message'])) ?: self::DEFAULT_MESSAGE;
        $finalEstimate = trim((string) ($estimate ?? $current['estimate']));
        $startedAt = $current['enabled'] && $current['started_at']
            ? $current['started_at']
            : now()->toIso8601String();

        AppSetting::setValue('maintenance_mode', '1', 'Status mode pemeliharaan sistem (1=aktif, 0=nonaktif)');
        AppSetting::setValue('maintenance_title', $finalTitle, 'Judul halaman mode pemeliharaan');
        AppSetting::setValue('maintenance_message', $finalMessage, 'Pesan informasi halaman mode pemeliharaan');
        AppSetting::setValue('maintenance_estimate', $finalEstimate, 'Estimasi waktu selesai pemeliharaan');
        AppSetting::setValue('maintenance_started_at', $startedAt, 'Waktu dimulainya mode pemeliharaan');
        AppSetting::setValue('maintenance_updated_by', trim((string) $updatedBy), 'Admin terakhir yang mengubah mode pemeliharaan');

        $this->clearCache();

        return $this->getState();
    }

    /**
     * Disable maintenance mode and reopen the platform for all visitors and users.
     */
    public function disable(?string $updatedBy = null): array
    {
        AppSetting::setValue('maintenance_mode', '0', 'Status mode pemeliharaan sistem (1=aktif, 0=nonaktif)');
        AppSetting::setValue('maintenance_started_at', '', 'Waktu dimulainya mode pemeliharaan');
        AppSetting::setValue('maintenance_updated_by', trim((string) $updatedBy), 'Admin terakhir yang mengubah mode pemeliharaan');

        $this->clearCache();

        return $this->getState();
    }

    /**
     * Update maintenance display text without changing the active toggle state.
     */
    public function updateContent(string $title, string $message, ?string $estimate = null, ?string $updatedBy = null): array
    {
        $finalTitle = trim($title) ?: self::DEFAULT_TITLE;
        $finalMessage = trim($message) ?: self::DEFAULT_MESSAGE;
        $finalEstimate = trim((string) $estimate);

        AppSetting::setValue('maintenance_title', $finalTitle, 'Judul halaman mode pemeliharaan');
        AppSetting::setValue('maintenance_message', $finalMessage, 'Pesan informasi halaman mode pemeliharaan');
        AppSetting::setValue('maintenance_estimate', $finalEstimate, 'Estimasi waktu selesai pemeliharaan');
        if ($updatedBy !== null) {
            AppSetting::setValue('maintenance_updated_by', trim($updatedBy), 'Admin terakhir yang mengubah mode pemeliharaan');
        }

        $this->clearCache();

        return $this->getState();
    }

    public function clearCache(): void
    {
        Cache::forget(self::CACHE_KEY);
    }

    protected function defaultState(): array
    {
        return [
            'enabled'    => false,
            'title'      => self::DEFAULT_TITLE,
            'message'    => self::DEFAULT_MESSAGE,
            'estimate'   => '',
            'started_at' => null,
            'updated_by' => null,
        ];
    }
}
