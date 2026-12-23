@extends('layouts.app')
@section('title', 'Laporan #' . substr($scan->id, 0, 8) . ' — RedSim')
@section('header', 'Laporan Analisis')
@section('subheader', 'Hasil pemindaian ' . ucfirst($scan->tipe_scan) . ' — ' . $scan->created_at->format('d M Y H:i'))
@section('page_feature', 'laporan')

@section('content')
@php
    $sevColor = fn($s) => match(strtolower($s ?? '')) {
        'kritis','critical' => 'var(--rs-sev-critical)',
        'tinggi','high'     => 'var(--rs-sev-high)',
        'sedang','medium'   => 'var(--rs-sev-medium)',
        'rendah','low'      => 'var(--rs-sev-low)',
        default             => 'var(--rs-sev-info)',
    };
    $verdictColor = match($scan->verdict ?? '') {
        'aman'      => 'var(--rs-success)',
        'perhatian' => 'var(--rs-warning)',
        default     => 'var(--rs-sev-high)',
    };
    $isQuotaError = $scan->status === 'gagal' && str_contains($scan->error_message ?? '', '[AI_QUOTA]');
    $isUrlScan    = $scan->tipe_scan === 'url';

    // Hitung temuan yang belum punya AI Fix untuk badge tombol PDF
    $jumlahTemuan       = $scan->temuan->count();
    $jumlahBelumAiFix   = $scan->temuan->filter(fn($t) =>
        !$t->ai_remediasi || empty($t->ai_remediasi['langkah_perbaikan'])
    )->count();
    $semuaSudahAiFix    = $jumlahTemuan > 0 && $jumlahBelumAiFix === 0;
@endphp
<div class="space-y-6">

    {{-- ═══════════════════════════════════════════════════════════
         BANNER KUOTA AI HABIS — tampil hanya ketika error quota
    ═══════════════════════════════════════════════════════════ --}}
    @if($isQuotaError)
    <div style="border-radius:var(--rs-r-lg);border:1px solid color-mix(in srgb,var(--rs-warning) 35%,transparent);background:color-mix(in srgb,var(--rs-warning) 7%,transparent);padding:1rem 1.25rem;display:flex;flex-direction:column;gap:0.75rem;"
         x-data="{ retrying: false, done: false, errMsg: '' }">

        {{-- Header --}}
        <div style="display:flex;align-items:flex-start;gap:0.75rem;">
            <svg style="width:1.25rem;height:1.25rem;flex-shrink:0;margin-top:0.125rem;color:var(--rs-warning);" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 9v2m0 4h.01m-6.938 4h13.856c1.54 0 2.502-1.667 1.732-3L13.732 4c-.77-1.333-2.694-1.333-3.464 0L3.34 16c-.77 1.333.192 3 1.732 3z"/>
            </svg>
            <div style="flex:1;">
                <div style="font-size:0.8125rem;font-weight:700;color:var(--rs-warning);margin-bottom:0.25rem;">
                    Kuota AI Habis — Analisis AI Tidak Selesai
                </div>
                <p style="font-size:0.75rem;line-height:1.6;color:var(--rs-text-2);">
                    Pemindaian teknis selesai, namun analisis AI tidak dapat diselesaikan karena kuota model AI
                    sementara habis (HTTP 429 / RESOURCE_EXHAUSTED). Data teknis tetap tersimpan dan tersedia
                    di halaman ini. Kuota Gemini OAuth biasanya tersedia kembali dalam beberapa menit
                    (batas per menit) atau esok hari (batas harian).
                </p>
            </div>
        </div>

        {{-- Tombol Retry (URL scan) atau pesan kode scan --}}
        @if($isUrlScan)
        <div style="display:flex;align-items:center;gap:0.75rem;flex-wrap:wrap;">
            <button @click="
                    if (window.rsRequireAiConfig && !window.rsRequireAiConfig('Analisis Ulang AI')) { return; }
                    retrying = true; errMsg = '';
                    fetch('{{ route('laporan.retry-ai', $scan->id) }}', {
                        method: 'POST',
                        headers: {
                            'X-CSRF-TOKEN': document.querySelector(\'meta[name=csrf-token]\')?.content,
                            'Accept': 'application/json',
                            'Content-Type': 'application/json',
                        }
                    })
                    .then(r => r.json())
                    .then(d => {
                        if(d.success) { done = true; setTimeout(() => location.reload(), 1500); }
                        else { errMsg = d.error || 'Terjadi kesalahan.'; retrying = false; }
                    })
                    .catch(() => { errMsg = 'Gagal terhubung ke server.'; retrying = false; })
                "
                :disabled="retrying || done"
                style="display:inline-flex;align-items:center;gap:0.5rem;padding:0.5rem 1rem;border-radius:var(--rs-r-md);font-size:0.75rem;font-weight:600;cursor:pointer;transition:opacity 0.15s;border:none;background:var(--rs-warning);color:#000;"
                :style="(retrying || done) ? 'opacity:0.6;cursor:not-allowed;' : ''">
                <svg x-show="!retrying && !done" style="width:0.875rem;height:0.875rem;" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4 4v5h.582m15.356 2A8.001 8.001 0 004.582 9m0 0H9m11 11v-5h-.581m0 0a8.003 8.003 0 01-15.357-2m15.357 2H15"/>
                </svg>
                <svg x-show="retrying" class="animate-spin" style="width:0.875rem;height:0.875rem;" fill="none" viewBox="0 0 24 24">
                    <circle class="opacity-25" cx="12" cy="12" r="10" stroke="currentColor" stroke-width="4"></circle>
                    <path class="opacity-75" fill="currentColor" d="M4 12a8 8 0 018-8V0C5.373 0 0 5.373 0 12h4z"></path>
                </svg>
                <svg x-show="done" style="width:0.875rem;height:0.875rem;" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M5 13l4 4L19 7"/>
                </svg>
                <span x-text="done ? 'Dijadwalkan ulang, memuat...' : (retrying ? 'Menjadwalkan ulang...' : 'Analisis Ulang AI')"></span>
            </button>
            <span x-show="errMsg" x-text="errMsg"
                  style="font-size:0.6875rem;color:var(--rs-danger);"></span>
            <span x-show="done && !errMsg"
                  style="font-size:0.6875rem;color:var(--rs-success);">
                ✓ Berhasil — halaman akan diperbarui...
            </span>
            <span style="font-size:0.6875rem;color:var(--rs-text-3);">
                Pastikan queue worker berjalan:
                <code style="font-family:var(--rs-font-mono);font-size:0.625rem;padding:0.1rem 0.3rem;border-radius:3px;background:var(--rs-surface-3);">php artisan queue:work</code>
            </span>
        </div>
        @else
        <div style="font-size:0.75rem;color:var(--rs-text-2);">
            Analisis kode memerlukan upload file baru.
            <a href="{{ route('analisis.kode') }}" style="color:var(--rs-warning);text-decoration:underline;margin-left:0.25rem;">Buat scan kode baru →</a>
        </div>
        @endif
    </div>
    @endif

    {{-- Summary --}}
    <div class="grid grid-cols-1 md:grid-cols-3 gap-4 sm:gap-6 min-w-0">
        <div class="md:col-span-1 rs-panel text-center min-w-0">
            <x-security-gauge :skor="$scan->skor_keamanan ?? 0" />
            <p class="mt-3 text-sm font-semibold" style="color:{{ $verdictColor }}">
                {{ $scan->verdict_label }}
            </p>
            <p class="text-xs mt-0.5" style="color:var(--rs-text-3)">Skor Keamanan AI</p>
            @if($scan->confidence_score)
            <p class="text-xs mt-1" style="color:var(--rs-text-3)">Kepercayaan: {{ round($scan->confidence_score * 100) }}%</p>
            @endif
            @php $skorRep = $scan->data_mentah['skor_reputasi'] ?? null; @endphp
            @if($skorRep !== null && $skorRep != ($scan->skor_keamanan ?? null))
            <div class="mt-3 pt-3" style="border-top:1px solid var(--rs-border)">
                <p class="text-xl font-bold" style="color:{{ $skorRep >= 75 ? 'var(--rs-success)' : ($skorRep >= 50 ? 'var(--rs-warning)' : 'var(--rs-red-400)') }}">
                    {{ $skorRep }}
                </p>
                <p class="text-xs" style="color:var(--rs-text-3)">Skor Reputasi</p>
                <p class="text-[10px] mt-0.5" style="color:var(--rs-text-4)">VirusTotal / URLScan</p>
            </div>
            @endif
            <a href="{{ route('laporan.pdf', $scan) }}"
               class="btn-secondary inline-flex flex-wrap items-center justify-center gap-1.5 mt-4 px-3.5 py-2.5 sm:py-2 min-h-[44px] sm:min-h-0 text-xs rounded-lg max-w-full"
               title="{{ $jumlahBelumAiFix > 0 ? ($jumlahBelumAiFix . ' temuan belum memiliki AI Fix — PDF akan dicetak tanpa panduan perbaikan lengkap untuk temuan tersebut') : 'Semua temuan sudah memiliki AI Fix — PDF akan memuat panduan perbaikan lengkap' }}">
                <svg class="w-3.5 h-3.5 shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4 16v1a3 3 0 003 3h10a3 3 0 003-3v-1m-4-4l-4 4m0 0l-4-4m4 4V4"/></svg>
                <span>Unduh PDF</span>
                @if($jumlahBelumAiFix > 0)
                <span style="padding:0.0625rem 0.375rem;border-radius:var(--rs-r-xs);font-size:0.5625rem;font-weight:bold;background:color-mix(in srgb,var(--rs-warning) 20%,transparent);color:var(--rs-warning);border:1px solid color-mix(in srgb,var(--rs-warning) 35%,transparent);">
                    {{ $jumlahBelumAiFix }} tanpa AI Fix
                </span>
                @elseif($semuaSudahAiFix)
                <span style="padding:0.0625rem 0.375rem;border-radius:var(--rs-r-xs);font-size:0.5625rem;font-weight:bold;background:color-mix(in srgb,var(--rs-success) 15%,transparent);color:var(--rs-success);border:1px solid color-mix(in srgb,var(--rs-success) 30%,transparent);">
                    Lengkap
                </span>
                @endif
            </a>
            {{-- Hint saat ada temuan tanpa AI Fix --}}
            @if($jumlahBelumAiFix > 0 && $jumlahTemuan > 0)
            <div style="margin-top:0.5rem;padding:0.5rem 0.625rem;border-radius:var(--rs-r-sm);background:color-mix(in srgb,var(--rs-warning) 6%,transparent);border:1px solid color-mix(in srgb,var(--rs-warning) 20%,transparent);display:flex;align-items:flex-start;gap:0.375rem;text-align:left;">
                <svg style="width:0.75rem;height:0.75rem;flex-shrink:0;margin-top:0.125rem;color:var(--rs-warning);" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M13 16h-1v-4h-1m1-4h.01M21 12a9 9 0 11-18 0 9 9 0 0118 0z"/></svg>
                <p style="font-size:0.625rem;color:var(--rs-text-2);line-height:1.5;margin:0;">
                    <strong style="color:var(--rs-warning);">PDF belum lengkap:</strong>
                    {{ $jumlahBelumAiFix }} dari {{ $jumlahTemuan }} temuan belum di-generate AI Fix. Generate terlebih dahulu agar laporan PDF memuat panduan perbaikan teknis yang lengkap.
                </p>
            </div>
            @endif
        </div>
        <div class="md:col-span-2 space-y-4 min-w-0">
            @if($scan->ringkasan_eksekutif)
            <div class="rs-panel rs-ai-block min-w-0">
                <h3 class="text-sm font-semibold mb-3" style="color:var(--rs-text)">Ringkasan Eksekutif</h3>
                <p class="text-sm leading-relaxed whitespace-pre-line break-words" style="color:var(--rs-text-2);overflow-wrap:anywhere;">{{ $scan->ringkasan_eksekutif }}</p>
            </div>
            @endif
            @if($scan->ringkasan_teknis)
            <div class="rs-panel rs-ai-block min-w-0">
                <h3 class="text-sm font-semibold mb-3" style="color:var(--rs-text)">Ringkasan Teknis</h3>
                <p class="text-sm leading-relaxed whitespace-pre-line break-words" style="color:var(--rs-text-2);overflow-wrap:anywhere;">{{ $scan->ringkasan_teknis }}</p>
            </div>
            @endif
        </div>
    </div>

    {{-- Temuan --}}
    @if($scan->temuan->count())
    <div class="min-w-0">
        <h3 class="text-lg font-semibold mb-4">Temuan ({{ $scan->temuan->count() }})</h3>
        <div class="space-y-3">
            @foreach($scan->temuan->sortByDesc(fn($t) => ['kritis'=>5,'tinggi'=>4,'sedang'=>3,'rendah'=>2,'info'=>1][$t->tingkat_keparahan] ?? 0) as $temuan)
                <x-finding-card :temuan="$temuan" />
            @endforeach
        </div>
    </div>
    @else
    <div class="rs-panel p-4 text-center">
        <p class="text-xs" style="color:var(--rs-text-3)">Tidak ada temuan kerentanan yang terdeteksi untuk target ini.</p>
    </div>
    @endif

    {{-- Simulasi Serangan --}}
    @if($scan->simulasiSerangan->count())
    <div class="min-w-0">
        <div class="flex flex-wrap items-center justify-between gap-2 mb-4">
            <h3 class="text-lg font-semibold">Simulasi Serangan (Red Team)</h3>
            <a href="{{ route('simulasi.index', $scan->id) }}" class="btn-primary inline-flex items-center justify-center gap-2 px-4 py-2.5 sm:py-2 min-h-[44px] sm:min-h-0 text-sm">
                <svg class="w-4 h-4 shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M14.752 11.168l-3.197-2.132A1 1 0 0010 9.87v4.263a1 1 0 001.555.832l3.197-2.132a1 1 0 000-1.664z"/><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M21 12a9 9 0 11-18 0 9 9 0 0118 0z"/></svg>
                Jalankan Simulasi
            </a>
        </div>
        <div class="space-y-4">
            @foreach($scan->simulasiSerangan as $sim)
            <div class="rs-panel min-w-0">
                <div class="flex flex-wrap items-center justify-between gap-2 mb-4">
                    <h4 class="font-semibold break-words min-w-0" style="color:var(--rs-sev-high)">{{ $sim->nama_skenario }}</h4>
                    @if($sim->profil_penyerang)
                    <span class="rs-tag shrink-0" style="color:var(--rs-sev-high);border-color:color-mix(in srgb,var(--rs-sev-high) 30%,transparent)">
                        {{ str_replace('_', ' ', ucfirst($sim->profil_penyerang)) }}
                    </span>
                    @endif
                </div>
                @if($sim->fase_attck)
                <x-attack-timeline :aktif="$sim->fase_attck ?? []" />
                @endif
                @if($sim->narasi_teknis)
                <div class="mt-4 p-4 rounded-lg" style="background:var(--rs-surface-3);border:1px solid var(--rs-border);">
                    <p class="text-sm break-words leading-relaxed" style="color:var(--rs-text-2);overflow-wrap:anywhere;">{{ $sim->narasi_teknis }}</p>
                </div>
                @endif
                <div class="flex flex-wrap gap-4 mt-3 text-xs" style="color:var(--rs-text-3)">
                    @if($sim->skor_kemungkinan)<span>Kemungkinan: <b style="color:var(--rs-warning)">{{ round($sim->skor_kemungkinan * 100) }}%</b></span>@endif
                    @if($sim->skor_dampak)<span>Dampak: <b style="color:var(--rs-sev-high)">{{ round($sim->skor_dampak * 100) }}%</b></span>@endif
                </div>
            </div>
            @endforeach
        </div>
    </div>
    @else
    <div class="rs-panel p-4 flex items-center justify-between flex-wrap gap-3">
        <div>
            <h3 class="text-sm font-semibold" style="color:var(--rs-text)">Simulasi Serangan (Red Team)</h3>
            <p class="text-xs mt-0.5" style="color:var(--rs-text-3)">Jalankan simulasi skenario serangan berbasis temuan dan data target.</p>
        </div>
        <a href="{{ route('simulasi.index', $scan->id) }}" class="btn-primary flex items-center gap-2 px-4 py-2 text-sm">
            <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M14.752 11.168l-3.197-2.132A1 1 0 0010 9.87v4.263a1 1 0 001.555.832l3.197-2.132a1 1 0 000-1.664z"/><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M21 12a9 9 0 11-18 0 9 9 0 0118 0z"/></svg>
            Buka Ruang Simulasi
        </a>
    </div>
    @endif

    {{-- RAG Source Info Box --}}
    <x-rag-source-info :scan="$scan" />

    {{-- Disclaimer --}}
    <div class="rs-panel flex items-start gap-3" style="background:color-mix(in srgb,var(--rs-warning) 6%,transparent);border-color:color-mix(in srgb,var(--rs-warning) 25%,transparent);">
        <svg class="w-4 h-4 shrink-0 mt-0.5" fill="none" stroke="currentColor" viewBox="0 0 24 24" style="color:var(--rs-warning)"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 9v2m0 4h.01m-6.938 4h13.856c1.54 0 2.502-1.667 1.732-3L13.732 4c-.77-1.333-2.694-1.333-3.464 0L3.34 16c-.77 1.333.192 3 1.732 3z"/></svg>
        <p class="text-xs leading-relaxed" style="color:color-mix(in srgb,var(--rs-warning) 85%,var(--rs-text))">Penilaian ini dihasilkan AI berbasis knowledge base keamanan publik (NVD, MITRE ATT&CK, OWASP, CWE, CISA KEV). Tidak menggantikan penetration testing profesional. Gunakan sebagai panduan awal, bukan keputusan final.</p>
    </div>
</div>
@endsection
