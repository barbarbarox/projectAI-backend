<?php

namespace App\Console\Commands;

use App\Services\MaintenanceService;
use Illuminate\Console\Command;

class ToggleMaintenanceMode extends Command
{
    protected $signature = 'redsim:maintenance
        {action=status : Aksi yang dijalankan: on, off, atau status}
        {--title= : Judul halaman pemeliharaan (khusus saat on)}
        {--message= : Pesan pemeliharaan (khusus saat on)}
        {--estimate= : Estimasi selesai (mis. "± 30 menit")}';

    protected $description = 'Aktifkan, nonaktifkan, atau periksa status mode pemeliharaan RedSim (khusus non-admin & tamu).';

    public function handle(MaintenanceService $maintenance): int
    {
        $action = strtolower(trim((string) $this->argument('action')));

        return match ($action) {
            'on', 'enable', 'aktif' => $this->enable($maintenance),
            'off', 'disable', 'nonaktif' => $this->disable($maintenance),
            'status' => $this->showStatus($maintenance),
            default => $this->invalidAction($action),
        };
    }

    protected function enable(MaintenanceService $maintenance): int
    {
        $state = $maintenance->enable(
            $this->option('title') ?: null,
            $this->option('message') ?: null,
            $this->option('estimate') !== null ? (string) $this->option('estimate') : null,
            'Artisan CLI'
        );

        $this->warn('Mode pemeliharaan RedSim AKTIF.');
        $this->line('Judul   : ' . $state['title']);
        $this->line('Pesan   : ' . $state['message']);
        $this->line('Estimasi: ' . ($state['estimate'] !== '' ? $state['estimate'] : '-'));
        $this->info('Akses ditutup untuk tamu & pengguna biasa. Akun admin tetap bebas mengakses seluruh sistem.');

        return self::SUCCESS;
    }

    protected function disable(MaintenanceService $maintenance): int
    {
        $maintenance->disable('Artisan CLI');
        $this->info('Mode pemeliharaan RedSim NONAKTIF. Seluruh web telah dibuka kembali.');

        return self::SUCCESS;
    }

    protected function showStatus(MaintenanceService $maintenance): int
    {
        $state = $maintenance->getState();

        $this->line('Status  : ' . ($state['enabled'] ? 'AKTIF (Pemeliharaan)' : 'NONAKTIF (Normal)'));
        $this->line('Judul   : ' . $state['title']);
        $this->line('Pesan   : ' . $state['message']);
        $this->line('Estimasi: ' . ($state['estimate'] !== '' ? $state['estimate'] : '-'));
        $this->line('Mulai   : ' . ($state['started_at'] ?? '-'));
        $this->line('Diubah  : ' . ($state['updated_by'] ?? '-'));

        return self::SUCCESS;
    }

    protected function invalidAction(string $action): int
    {
        $this->error("Aksi '{$action}' tidak dikenali. Gunakan: on, off, atau status.");
        return self::INVALID;
    }
}
