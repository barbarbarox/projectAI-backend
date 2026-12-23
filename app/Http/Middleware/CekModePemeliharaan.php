<?php

namespace App\Http\Middleware;

use App\Services\MaintenanceService;
use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Symfony\Component\HttpFoundation\Response;

class CekModePemeliharaan
{
    public function __construct(
        protected MaintenanceService $maintenance
    ) {}

    public function handle(Request $request, Closure $next): Response
    {
        if (!$this->maintenance->isEnabled()) {
            return $next($request);
        }

        // Akun admin tidak dibatasi sama sekali saat mode pemeliharaan aktif.
        if (Auth::check() && Auth::user()->tier === 'admin') {
            return $next($request);
        }

        // Route esensial yang tetap diizinkan:
        // - Google OAuth agar admin tetap dapat masuk ketika sesi habis (anti-lockout)
        // - Logout agar pengguna biasa yang sudah masuk tetap bisa keluar akun
        // - Health check & security.txt standar
        if ($this->shouldBypass($request)) {
            return $next($request);
        }

        $state = $this->maintenance->getState();

        if ($request->expectsJson() || $request->is('api/*')) {
            return response()->json([
                'maintenance' => true,
                'title'       => $state['title'],
                'message'     => $state['message'],
                'estimate'    => $state['estimate'],
                'started_at'  => $state['started_at'],
            ], 503)
                ->header('Retry-After', '300')
                ->header('Cache-Control', 'no-store, no-cache, must-revalidate');
        }

        return response()
            ->view('maintenance', [
                'maintenance' => $state,
                'isPreview'   => false,
            ], 503)
            ->header('Retry-After', '300')
            ->header('Cache-Control', 'no-store, no-cache, must-revalidate');
    }

    protected function shouldBypass(Request $request): bool
    {
        return $request->is(
            'up',
            'oauth/google',
            'oauth/google/callback',
            'keluar',
            '.well-known/security.txt',
            'security.txt'
        );
    }
}
