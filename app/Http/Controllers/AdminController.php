<?php

namespace App\Http\Controllers;

use App\Models\AuditLog;
use App\Models\Scan;
use App\Models\User;
use App\Models\UserAiConfig;
use App\Services\SystemHealthService;
use Illuminate\Http\Request;

class AdminController extends Controller
{
    public function index()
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

        return view('admin.index', compact('stats', 'recentUserAiConfigs'));
    }

    public function kesehatanSistem(SystemHealthService $healthService)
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

        return view('admin.kesehatan', compact('healthStatus', 'usersOnline', 'usersOffline'));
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
