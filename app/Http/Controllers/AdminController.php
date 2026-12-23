<?php

namespace App\Http\Controllers;

use App\Models\AuditLog;
use App\Models\Scan;
use App\Models\User;
use App\Models\UserAiConfig;
use App\Services\MaintenanceService;
use App\Services\SystemHealthService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;

class AdminController extends Controller
{
    public function index(MaintenanceService $maintenanceService)
    {
        $stats = [
            'total_users'    => User::count(),
            'total_scans'    => Scan::count(),
            'scans_hari_ini' => Scan::whereDate('created_at', today())->count(),
            'users_with_ai'  => UserAiConfig::where('is_active', true)->distinct('user_id')->count('user_id'),
        ];

        $recentUserAiConfigs = UserAiConfig::with('user')
            ->where('is_active', true)
            ->latest('updated_at')
            ->limit(6)
            ->get();

        $maintenance = $maintenanceService->getState();

        return view('admin.index', compact('stats', 'recentUserAiConfigs', 'maintenance'));
    }

    public function kesehatanSistem(SystemHealthService $healthService, MaintenanceService $maintenanceService)
    {
        // Dianggap online jika last_seen_at dalam 15 menit terakhir
        $onlineThreshold = now()->subMinutes(15);

        $usersOnline = User::where('last_seen_at', '>=', $onlineThreshold)->count();
        $usersOffline = User::where(function ($query) use ($onlineThreshold) {
            $query->where('last_seen_at', '<', $onlineThreshold)
                  ->orWhereNull('last_seen_at');
        })->count();

        // Cek status API dan layanan inti
        $healthStatus = $healthService->checkAll();
        $maintenance = $maintenanceService->getState();

        return view('admin.kesehatan', compact('healthStatus', 'usersOnline', 'usersOffline', 'maintenance'));
    }

    public function updatePemeliharaan(Request $request, MaintenanceService $maintenanceService)
    {
        $validated = $request->validate([
            'action'   => 'required|in:enable,disable,save',
            'title'    => 'nullable|string|max:120',
            'message'  => 'nullable|string|max:600',
            'estimate' => 'nullable|string|max:80',
        ], [
            'title.max'    => 'Judul pemeliharaan maksimal 120 karakter.',
            'message.max'  => 'Pesan pemeliharaan maksimal 600 karakter.',
            'estimate.max' => 'Estimasi selesai maksimal 80 karakter.',
        ]);

        $actorName = Auth::user()?->nama_lengkap ?: (Auth::user()?->name ?? 'Admin');
        $action = $validated['action'];

        if ($action === 'enable') {
            $state = $maintenanceService->enable(
                $validated['title'] ?? null,
                $validated['message'] ?? null,
                $validated['estimate'] ?? null,
                $actorName
            );

            AuditLog::create([
                'user_id'     => Auth::id(),
                'action'      => 'maintenance_enabled',
                'description' => "Admin mengaktifkan mode pemeliharaan: \"{$state['title']}\"" . ($state['estimate'] !== '' ? " (Estimasi: {$state['estimate']})" : ''),
            ]);

            return back()->with('warning', 'Mode pemeliharaan diaktifkan. Landing page dan seluruh fitur pengguna biasa sementara ditutup, sedangkan akun Admin tetap dapat mengakses sistem.');
        }

        if ($action === 'disable') {
            $maintenanceService->disable($actorName);

            AuditLog::create([
                'user_id'     => Auth::id(),
                'action'      => 'maintenance_disabled',
                'description' => 'Admin menonaktifkan mode pemeliharaan dan membuka kembali akses web.',
            ]);

            return back()->with('success', 'Mode pemeliharaan dinonaktifkan. Seluruh halaman RedSim kini dapat diakses kembali oleh pengguna.');
        }

        $state = $maintenanceService->updateContent(
            $validated['title'] ?? MaintenanceService::DEFAULT_TITLE,
            $validated['message'] ?? MaintenanceService::DEFAULT_MESSAGE,
            $validated['estimate'] ?? '',
            $actorName
        );

        AuditLog::create([
            'user_id'     => Auth::id(),
            'action'      => 'maintenance_updated',
            'description' => "Admin memperbarui pesan halaman pemeliharaan: \"{$state['title']}\".",
        ]);

        return back()->with('success', 'Informasi halaman pemeliharaan berhasil diperbarui.');
    }

    public function pratinjauPemeliharaan(MaintenanceService $maintenanceService)
    {
        return view('maintenance', [
            'maintenance' => $maintenanceService->getState(),
            'isPreview'   => true,
        ]);
    }

    public function auditLog(Request $request)
    {
        $query = AuditLog::with('user')->latest();

        // Filter berdasar tindakan
        if ($request->filled('action')) {
            $query->where('action', $request->action);
        }

        // Filter berdasar user (nama atau email)
        if ($request->filled('search')) {
            $search = $request->search;
            $query->whereHas('user', function ($q) use ($search) {
                $q->where('name', 'like', "%{$search}%")
                  ->orWhere('email', 'like', "%{$search}%");
            });
        }

        $logs = $query->paginate(15)->withQueryString();

        // Ambil unique actions untuk dropdown filter
        $actions = AuditLog::select('action')->distinct()->pluck('action');

        return view('admin.audit-log', compact('logs', 'actions'));
    }
}
