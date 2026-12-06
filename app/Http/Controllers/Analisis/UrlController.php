<?php

namespace App\Http\Controllers\Analisis;

use App\Http\Controllers\Controller;
use App\Jobs\ProsesAIAnalisisURL;
use App\Jobs\ProsesAnalisisURL;
use App\Models\DomainVerification;
use App\Models\Scan;
use App\Models\UserAiConfig;
use App\Services\DomainVerificationService;
use App\Services\SSRFProtectionService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;

class UrlController extends Controller
{
    public function form()
    {
        return view('analisis.url');
    }

    /**
     * Proses submit URL — Mode Biasa atau Intens.
     */
    public function proses(Request $request)
    {
        $request->validate([
            'url'              => 'required|url',
            'mode_scan'        => 'required|in:biasa,intens',
            'mode_ai'          => 'nullable|in:dengan_ai,tanpa_ai',
            'mode_rag'         => 'nullable|in:dengan_rag,tanpa_rag',
            'disclaimer_check' => 'accepted',
        ], [
            'url.required'              => 'URL wajib diisi.',
            'url.url'                   => 'Format URL tidak valid.',
            'disclaimer_check.accepted' => 'Anda harus menyetujui pernyataan otorisasi sebelum melakukan pemindaian.',
        ]);

        $user     = Auth::user();
        $modeScan = $request->mode_scan;
        $url      = $request->url;
        $modeAi   = $request->input('mode_ai', 'dengan_ai');
        $modeRag  = $request->input('mode_rag', 'dengan_rag');
        $modelAi  = $request->filled('model_ai') ? trim($request->input('model_ai')) : null;

        // Wajib atur Model AI pribadi jika memilih pemindaian berbasis AI
        if ($modeAi !== 'tanpa_ai' && !$this->hasActiveUserAi($user->id)) {
            return redirect()->route('profile.ai')
                ->with('warning', 'Anda belum mengatur Model AI pribadi. Silakan hubungkan API Key atau akun Google AI Anda terlebih dahulu sebelum memulai pemindaian URL.');
        }

        // SSRF Protection — cegah scan ke IP internal/private
        $ssrf = app(SSRFProtectionService::class)->validate($url);
        if (!$ssrf['valid']) {
            return back()
                ->withInput()
                ->withErrors(['url' => 'URL tidak diizinkan: ' . $ssrf['reason']]);
        }

        // Jika intens, redirect ke flow verifikasi
        if ($modeScan === 'intens') {
            $domain    = DomainVerificationService::extractDomain($url);
            $dvService = app(DomainVerificationService::class);

            // Cek apakah domain sudah terverifikasi
            if ($dvService->isVerified($domain, $user->id)) {
                // Langsung scan intens
                $scan = Scan::create([
                    'user_id'           => $user->id,
                    'tipe_scan'         => 'url',
                    'mode_scan'         => 'intens',
                    'mode_ai'           => $modeAi,
                    'mode_rag'          => $modeRag,
                    'model_ai'          => $modelAi,
                    'is_verified_domain'=> true,
                    'target'            => $url,
                    'status'            => 'memproses',
                    'progress_step'     => 'Inisialisasi...',
                    'progress_persen'   => 5,
                ]);
                $user->increment('scan_count_today');
                ProsesAnalisisURL::dispatch($scan, $url, 'intens');
                return redirect()->route('analisis.status', $scan->id);
            }

            // Belum terverifikasi — ke halaman pilih metode verifikasi
            return redirect()->route('analisis.url.pilih-metode-verifikasi', ['url' => $url]);
        }

        // Mode Biasa
        $scan = Scan::create([
            'user_id'         => $user->id,
            'tipe_scan'       => 'url',
            'mode_scan'       => 'biasa',
            'mode_ai'         => $modeAi,
            'mode_rag'        => $modeRag,
            'model_ai'        => $modelAi,
            'target'          => $url,
            'status'          => 'memproses',
            'progress_step'   => 'Inisialisasi...',
            'progress_persen' => 5,
        ]);

        $user->increment('scan_count_today');
        ProsesAnalisisURL::dispatch($scan, $url, 'biasa');

        return redirect()->route('analisis.status', $scan->id);
    }

    /**
     * Tampilkan halaman pemilihan metode verifikasi.
     */
    public function pilihMetodeVerifikasi(Request $request)
    {
        $request->validate(['url' => 'required|url']);

        return view('analisis.pilih-metode-verifikasi', [
            'url'    => $request->url,
            'domain' => DomainVerificationService::extractDomain($request->url),
            'from'   => $request->input('from', ''),
        ]);
    }

    /**
     * Proses pemilihan metode → generate token → redirect ke instruksi.
     */
    public function generateVerifikasi(Request $request)
    {
        $request->validate([
            'url'    => 'required|url',
            'metode' => 'required|in:file_upload,dns_txt,meta_tag,email_domain',
        ]);

        $user   = Auth::user();
        $url    = $request->url;
        $domain = DomainVerificationService::extractDomain($url);
        $metode = $request->metode;
        $from   = $request->input('from', '');

        $dvService = app(DomainVerificationService::class);

        // Cek apakah sudah ada pending verification dengan metode yang sama
        $existing = DomainVerification::where('user_id', $user->id)
            ->where('domain', $domain)
            ->where('metode_verifikasi', $metode)
            ->where('status', 'pending')
            ->where('expires_at', '>', now())
            ->first();

        if ($existing) {
            // Simpan konteks from di session agar bisa dipakai di prosesVerifikasi
            if ($from) {
                session(['dv_from_' . $existing->id => $from]);
            }
            return redirect()->route('analisis.url.verifikasi', $existing->id);
        }

        $dv = $dvService->generateVerification($user, $domain, $metode);

        // Simpan konteks from di session agar bisa dipakai di prosesVerifikasi
        if ($from) {
            session(['dv_from_' . $dv->id => $from]);
        }

        return redirect()->route('analisis.url.verifikasi', $dv->id);
    }

    /**
     * Tampilkan halaman instruksi verifikasi (disesuaikan dengan metode).
     */
    public function formVerifikasi(DomainVerification $domainVerification)
    {
        abort_if($domainVerification->user_id !== Auth::id(), 403);

        $dvService   = app(DomainVerificationService::class);
        $htmlContent = $dvService->generateHtmlContent($domainVerification->token);

        return view('analisis.verifikasi-domain', [
            'dv'          => $domainVerification,
            'htmlContent' => $htmlContent,
        ]);
    }

    /**
     * Kirim email verifikasi ke alamat yang diberikan (khusus metode email_domain).
     */
    public function kirimEmailVerifikasi(Request $request, DomainVerification $domainVerification)
    {
        abort_if($domainVerification->user_id !== Auth::id(), 403);
        abort_if($domainVerification->metode_verifikasi !== 'email_domain', 422);

        $request->validate([
            'email_tujuan' => 'required|email',
        ], [
            'email_tujuan.required' => 'Alamat email wajib diisi.',
            'email_tujuan.email'    => 'Format email tidak valid.',
        ]);

        $dvService = app(DomainVerificationService::class);
        $result    = $dvService->kirimEmailVerifikasi($domainVerification, $request->email_tujuan);

        if ($result['berhasil']) {
            return back()->with('success', $result['pesan']);
        }

        return back()->with('error', $result['pesan']);
    }

    /**
     * Proses verifikasi kepemilikan domain.
     */
    public function prosesVerifikasi(Request $request, DomainVerification $domainVerification)
    {
        abort_if($domainVerification->user_id !== Auth::id(), 403);

        // Untuk metode email, kode wajib diisi
        if ($domainVerification->metode_verifikasi === 'email_domain') {
            $request->validate([
                'kode_verifikasi' => 'required|string',
            ], [
                'kode_verifikasi.required' => 'Kode verifikasi wajib diisi.',
            ]);
        }

        $dvService = app(DomainVerificationService::class);
        $result    = $dvService->verify($domainVerification, $request->input('kode_verifikasi'));

        if ($result['berhasil']) {
            $url  = $request->input('url', 'https://' . $domainVerification->domain);
            $user = Auth::user();

            // Ambil konteks from: cek session terlebih dahulu, fallback ke request input
            $from = session('dv_from_' . $domainVerification->id, $request->input('from', ''));

            // Hapus session setelah digunakan
            session()->forget('dv_from_' . $domainVerification->id);

            // Jika datang dari alur monitoring, kembalikan ke monitoring
            if ($from === 'monitoring') {
                return redirect()->route('monitoring.create')
                    ->with('success', $result['pesan'] . ' Domain terverifikasi. Silakan lanjutkan membuat monitor.')
                    ->with('verified_url', $url);
            }

            // Alur URL Scanner biasa — wajib punya Model AI pribadi sebelum scan intens
            if (!$this->hasActiveUserAi($user->id)) {
                return redirect()->route('profile.ai')
                    ->with('warning', 'Domain berhasil diverifikasi, tetapi Model AI pribadi Anda belum diatur. Silakan hubungkan API Key atau akun Google AI Anda terlebih dahulu sebelum memulai pemindaian intens.');
            }

            // Alur URL Scanner biasa — SSRF Protection pada URL post-verifikasi
            $ssrf = app(SSRFProtectionService::class)->validate($url);
            if (!$ssrf['valid']) {
                return back()->withErrors(['url' => 'URL tidak diizinkan: ' . $ssrf['reason']]);
            }

            $scan = Scan::create([
                'user_id'            => $user->id,
                'tipe_scan'          => 'url',
                'mode_scan'          => 'intens',
                'is_verified_domain' => true,
                'target'             => $url,
                'status'             => 'memproses',
            ]);
            $user->increment('scan_count_today');

            ProsesAnalisisURL::dispatch($scan, $url, 'intens');

            return redirect()->route('analisis.status', $scan->id)
                ->with('success', $result['pesan']);
        }

        return back()->with('error', $result['pesan']);
    }

    /**
     * Download file HTML verifikasi.
     */
    public function downloadVerifikasi(DomainVerification $domainVerification)
    {
        abort_if($domainVerification->user_id !== Auth::id(), 403);

        $dvService   = app(DomainVerificationService::class);
        $htmlContent = $dvService->generateHtmlContent($domainVerification->token);

        return response($htmlContent)
            ->header('Content-Type', 'text/html')
            ->header('Content-Disposition', 'attachment; filename="' . $domainVerification->nama_file . '"');
    }

    /**
     * Trigger AI analysis pada scan yang sudah selesai.
     */
    public function aiAnalisis(Scan $scan)
    {
        abort_if($scan->user_id !== Auth::id(), 403);
        abort_if($scan->status !== 'selesai', 422, 'Scan belum selesai.');
        abort_if(empty($scan->data_mentah), 422, 'Data mentah scan tidak tersedia.');

        if (!$this->hasActiveUserAi(Auth::id())) {
            return redirect()->route('profile.ai')
                ->with('warning', 'Anda belum mengatur Model AI pribadi. Silakan hubungkan API Key atau akun Google AI Anda terlebih dahulu untuk menjalankan analisis AI.');
        }

        $scan->update([
            'status'          => 'memproses',
            'progress_step'   => 'Menyiapkan Analisis AI & Korelasi RAG...',
            'progress_persen' => 70,
            'pipeline_stage'  => 5,
            'error_message'   => null,
        ]);

        ProsesAIAnalisisURL::dispatch($scan);

        return redirect()->route('analisis.status', $scan->id);
    }

    /**
     * Cek apakah pengguna sudah memiliki konfigurasi Model AI pribadi yang aktif dan valid.
     */
    private function hasActiveUserAi(int $userId): bool
    {
        $config = UserAiConfig::getActiveForUser($userId);

        return (bool) ($config && !empty($config->getActiveKey()));
    }

    /**
     * Tampilkan halaman hasil URL scan (Mode 1 & 2).
     */
    public function hasilUrl(Scan $scan)
    {
        abort_if($scan->user_id !== Auth::id(), 403);

        \App\Services\SimulasiScenarioEnsureService::ensureForScan($scan);
        $scan->load(['temuan.evidence', 'temuan.simulasiSerangan', 'simulasiSerangan.temuan']);

        return view('analisis.hasil-url', compact('scan'));
    }
}
