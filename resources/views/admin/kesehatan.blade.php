@extends('layouts.app')
@section('title', 'Kesehatan Sistem — Admin RedSim')
@section('breadcrumb', 'Admin / Kesehatan Sistem')
@section('header', 'Kesehatan Sistem')
@section('subheader', 'Pantau status seluruh komponen sistem RedSim secara real-time')

@section('content')
<div class="w-full max-w-7xl mx-auto space-y-6 min-w-0" x-data="healthMonitor()" x-init="init()">

    {{-- Header actions --}}
    <div class="flex items-center justify-between flex-wrap gap-3">
        <div class="flex items-center gap-2 text-xs" style="color:var(--rs-text-3)">
            <svg class="w-4 h-4 shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 8v4l3 3m6-3a9 9 0 11-18 0 9 9 0 0118 0z"/></svg>
            <span x-text="'Terakhir dicek: ' + checkedAt"></span>
        </div>
        <button @click="refresh()" :disabled="loading"
            class="flex items-center gap-2 px-4 py-2 text-xs font-semibold rounded-lg bg-[var(--rs-surface-3)] border border-[var(--rs-border)] hover:bg-[var(--rs-surface-2)] transition disabled:opacity-50" style="color:var(--rs-text);min-height:38px;">
            <svg class="w-4 h-4" :class="loading ? 'animate-spin' : ''" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4 4v5h.582m15.356 2A8.001 8.001 0 004.582 9m0 0H9m11 11v-5h-.581m0 0a8.003 8.003 0 01-15.357-2m15.357 2H15"/></svg>
            <span x-text="loading ? 'Memeriksa...' : 'Refresh Status'"></span>
        </button>
    </div>

    {{-- Status Pengguna --}}
    <div class="grid grid-cols-2 gap-3.5 sm:gap-4">
        <div class="rs-panel p-4 sm:p-6 flex items-center justify-between gap-3 min-w-0">
            <div class="min-w-0">
                <p class="text-xs sm:text-sm mb-1" style="color:var(--rs-text-2)">Pengguna Online <span class="text-xs" style="color:var(--rs-text-3)">(15m)</span></p>
                <div class="text-2xl sm:text-3xl font-bold font-mono rs-tabular" style="color:var(--rs-success)">{{ $usersOnline }}</div>
            </div>
            <div class="w-10 h-10 sm:w-12 sm:h-12 rounded-full shrink-0 flex items-center justify-center" style="background:var(--rs-success-bg);border:1px solid var(--rs-success-border);color:var(--rs-success);">
                <svg class="w-5 h-5 sm:w-6 sm:h-6" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M16 7a4 4 0 11-8 0 4 4 0 018 0zM12 14a7 7 0 00-7 7h14a7 7 0 00-7-7z"/></svg>
            </div>
        </div>
        <div class="rs-panel p-4 sm:p-6 flex items-center justify-between gap-3 min-w-0">
            <div class="min-w-0">
                <p class="text-xs sm:text-sm mb-1" style="color:var(--rs-text-2)">Pengguna Offline</p>
                <div class="text-2xl sm:text-3xl font-bold font-mono rs-tabular" style="color:var(--rs-text-3)">{{ $usersOffline }}</div>
            </div>
            <div class="w-10 h-10 sm:w-12 sm:h-12 rounded-full shrink-0 flex items-center justify-center" style="background:var(--rs-surface-2);border:1px solid var(--rs-border);color:var(--rs-text-2)">
                <svg class="w-5 h-5 sm:w-6 sm:h-6" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M20.354 15.354A9 9 0 018.646 3.646 9.003 9.003 0 0012 21a9.003 9.003 0 008.354-5.646z"/></svg>
            </div>
        </div>
    </div>

    @php
        $statusStyle = fn($s) => match($s) {
            'ok'      => 'color:var(--rs-success);background:var(--rs-success-bg);border-color:var(--rs-success-border);',
            'warning' => 'color:var(--rs-warning);background:var(--rs-warning-bg);border-color:var(--rs-warning-border);',
            default   => 'color:var(--rs-danger);background:var(--rs-danger-bg);border-color:var(--rs-danger-border);',
        };
        $statusBadge = fn($s) => match($s) {
            'ok'      => '<span class="text-[11px] font-semibold px-2 py-0.5 rounded-full" style="background:var(--rs-success-bg);border:1px solid var(--rs-success-border);color:var(--rs-success);">AKTIF</span>',
            'warning' => '<span class="text-[11px] font-semibold px-2 py-0.5 rounded-full" style="background:var(--rs-warning-bg);border:1px solid var(--rs-warning-border);color:var(--rs-warning);">PERINGATAN</span>',
            default   => '<span class="text-[11px] font-semibold px-2 py-0.5 rounded-full" style="background:var(--rs-danger-bg);border:1px solid var(--rs-danger-border);color:var(--rs-danger);">ERROR</span>',
        };
        $statusIcon = fn($s) => match($s) {
            'ok'      => '<svg class="w-5 h-5 shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M5 13l4 4L19 7"/></svg>',
            'warning' => '<svg class="w-5 h-5 shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 9v2m0 4h.01m-6.938 4h13.856c1.54 0 2.502-1.667 1.732-3L13.732 4c-.77-1.333-2.694-1.333-3.464 0L3.34 16c-.77 1.333.192 3 1.732 3z"/></svg>',
            default   => '<svg class="w-5 h-5 shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12"/></svg>',
        };
        $redsimRag = $healthStatus['redsim_vector_database'] ?? [
            'status'             => 'warning',
            'index_name'         => config('services.pinecone.redsim_index', 'redsim-self-knowlage'),
            'embed_model'        => 'Pinecone Integrated Embedding',
            'vector_count'       => 0,
            'local_chunks_count' => 0,
            'message'            => 'Status RAG Pengetahuan RedSim belum diperiksa.',
        ];
    @endphp

    {{-- ─── RAG & Vector Database Section (Triple RAG) ─────────────────────── --}}
    <div class="rs-panel p-5 sm:p-6">
        <div class="flex items-center justify-between flex-wrap gap-2 mb-5">
            <h3 class="text-sm font-semibold flex items-center gap-2" style="color:var(--rs-text)">
                <svg class="w-4 h-4 shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4 7v10c0 2.21 3.582 4 8 4s8-1.79 8-4V7M4 7c0 2.21 3.582 4 8 4s8-1.79 8-4M4 7c0-2.21 3.582 4 8 4m0 0s8-1.79 8-4"/></svg>
                Vector Database &amp; RAG (3 Knowledge Base)
            </h3>
            <span class="text-xs px-2.5 py-1 rounded-md" style="background:var(--rs-surface-2);border:1px solid var(--rs-border);color:var(--rs-text-3);">
                Triple RAG Architecture
            </span>
        </div>
        <div class="space-y-3">

            {{-- RAG #1: General KB Pinecone --}}
            <div class="p-4 rounded-xl border" style="{{ $statusStyle($healthStatus['vector_database']['status']) }}">
                <div class="flex items-start justify-between gap-3">
                    <div class="flex-1 min-w-0">
                        <div class="flex items-center flex-wrap gap-2 mb-1">
                            <h4 class="font-semibold text-sm">RAG #1: Pinecone — General Knowledge Base</h4>
                            {!! $statusBadge($healthStatus['vector_database']['status']) !!}
                        </div>
                        <p class="text-xs mb-1 break-words" style="color:var(--rs-text-2)">Index: <code class="font-mono">{{ $healthStatus['vector_database']['index_name'] ?? config('services.pinecone.index', 'redsim-rag') }}</code> · Integrated Embedding (OWASP, CWE, CAPEC, MITRE)</p>
                        <p class="text-xs break-words opacity-90">{{ $healthStatus['vector_database']['message'] }}</p>
                        @if(isset($healthStatus['vector_database']['vector_count']))
                            <div class="mt-2 text-xs flex items-center gap-1.5" style="color:var(--rs-text-2)">
                                <svg class="w-3.5 h-3.5 shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4 7v10c0 2 1.5 3 3.5 3h9c2 0 3.5-1 3.5-3V7M4 7c0-2 1.5-3 3.5-3h9c2 0 3.5 1 3.5 3M4 7h16m-16 5h16"/></svg>
                                <span><strong class="font-mono">{{ number_format($healthStatus['vector_database']['vector_count']) }}</strong> vektor tersimpan</span>
                            </div>
                        @endif
                    </div>
                    <div>{!! $statusIcon($healthStatus['vector_database']['status']) !!}</div>
                </div>
            </div>

            {{-- RAG #2: NVD CVE Pinecone — dengan progress bar ingest --}}
            <div class="p-4 rounded-xl border" style="{{ $statusStyle($healthStatus['nvd_vector_database']['status']) }}">
                <div class="flex items-start justify-between gap-3">
                    <div class="flex-1 min-w-0">
                        <div class="flex items-center flex-wrap gap-2 mb-1">
                            <h4 class="font-semibold text-sm">RAG #2: Pinecone — NVD CVE Knowledge Base <span class="text-xs font-normal opacity-80">(2024–2026)</span></h4>
                            {!! $statusBadge($healthStatus['nvd_vector_database']['status']) !!}
                        </div>
                        <p class="text-xs mb-1 break-words" style="color:var(--rs-text-2)">Index: <code class="font-mono">{{ $healthStatus['nvd_vector_database']['index_name'] ?? config('services.pinecone.nvd_index', 'redsim-nvd-cve') }}</code> · multilingual-e5-base (768-dim via Embedding Service lokal)</p>
                        <p class="text-xs mb-2 break-words opacity-90">{{ $healthStatus['nvd_vector_database']['message'] }}</p>

                        @php
                            $nvdCount  = $healthStatus['nvd_vector_database']['vector_count'] ?? 0;
                            $nvdTarget = 94000;
                            $nvdPct    = $nvdCount > 0 ? min(100, round($nvdCount / $nvdTarget * 100, 1)) : 0;
                        @endphp

                        {{-- Ingest Progress Bar --}}
                        <div class="mt-1">
                            <div class="flex justify-between text-xs mb-1" style="color:var(--rs-text-2)">
                                <span class="flex items-center gap-1.5">
                                    <svg class="w-3.5 h-3.5 shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4 16v1a3 3 0 003 3h10a3 3 0 003-3v-1m-4-4l-4 4m0 0l-4-4m4 4V4"/></svg>
                                    Ingest Progress: {{ number_format($nvdCount) }} / ~{{ number_format($nvdTarget) }} CVE
                                </span>
                                <span class="font-bold font-mono">{{ $nvdPct }}%</span>
                            </div>
                            <div class="w-full rounded-full h-2 overflow-hidden" style="background:var(--rs-surface-3);">
                                <div class="h-full rounded-full transition-all duration-500"
                                     style="width: {{ $nvdPct }}%; background: {{ $nvdPct >= 80 ? 'var(--rs-success)' : ($nvdPct >= 30 ? 'var(--rs-warning)' : 'var(--rs-red-500)') }};"></div>
                            </div>
                            <div class="flex justify-between text-xs mt-1" style="color:var(--rs-text-3)">
                                <span>2024</span>
                                <span>2025</span>
                                <span>2026</span>
                            </div>
                        </div>

                        {{-- Live counter via AJAX --}}
                        <div class="mt-2 text-xs flex items-center gap-2" style="color:var(--rs-text-2)">
                            <span class="inline-flex items-center gap-1">
                                <svg class="w-3 h-3" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4 4v5h.582m15.356 2A8.001 8.001 0 004.582 9m0 0H9m11 11v-5h-.581m0 0a8.003 8.003 0 01-15.357-2m15.357 2H15"/></svg>
                                <span>Live:</span>
                            </span>
                            <span class="font-mono font-bold" x-text="nvdVectorCount ?? '{{ number_format($nvdCount) }}'"></span>
                            <span>vektor</span>
                            <span x-show="nvdLoading" class="animate-pulse" style="color:var(--rs-text)">memuat...</span>
                        </div>
                    </div>
                    <div>{!! $statusIcon($healthStatus['nvd_vector_database']['status']) !!}</div>
                </div>
            </div>

            {{-- RAG #3: RedSim Self-Knowledge Base (Pengetahuan Sistem RedSim) --}}
            <div class="p-4 rounded-xl border" style="{{ $statusStyle($redsimRag['status']) }}">
                <div class="flex items-start justify-between gap-3">
                    <div class="flex-1 min-w-0">
                        <div class="flex items-center flex-wrap gap-2 mb-1">
                            <h4 class="font-semibold text-sm">RAG #3: Pinecone — Pengetahuan Sistem RedSim <span class="text-xs font-normal opacity-80">(Self-Knowledge)</span></h4>
                            {!! $statusBadge($redsimRag['status']) !!}
                        </div>
                        <p class="text-xs mb-1 break-words" style="color:var(--rs-text-2)">
                            Index: <code class="font-mono">{{ $redsimRag['index_name'] ?? config('services.pinecone.redsim_index', 'redsim-self-knowlage') }}</code>
                            · {{ $redsimRag['embed_model'] ?? 'Pinecone Integrated Embedding' }} (Chat AI &amp; Panduan Fitur)
                        </p>
                        <p class="text-xs break-words opacity-90">{{ $redsimRag['message'] }}</p>

                        <div class="mt-2 flex flex-wrap items-center gap-x-4 gap-y-1 text-xs" style="color:var(--rs-text-2)">
                            @if(isset($redsimRag['vector_count']) && $redsimRag['vector_count'] !== null)
                            <span class="inline-flex items-center gap-1.5">
                                <svg class="w-3.5 h-3.5 shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4 7v10c0 2 1.5 3 3.5 3h9c2 0 3.5-1 3.5-3V7M4 7c0-2 1.5-3 3.5-3h9c2 0 3.5 1 3.5 3M4 7h16m-16 5h16"/></svg>
                                <span><strong class="font-mono">{{ number_format((int) $redsimRag['vector_count']) }}</strong> vektor di Pinecone</span>
                            </span>
                            @endif
                            @if(!empty($redsimRag['local_chunks_count']))
                            <span class="inline-flex items-center gap-1.5">
                                <svg class="w-3.5 h-3.5 shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 6.253v13m0-13C10.832 5.477 9.246 5 7.5 5S4.168 5.477 3 6.253v13C4.168 18.477 5.754 18 7.5 18s3.332.477 4.5 1.253m0-13C13.168 5.477 14.754 5 16.5 5c1.747 0 3.332.477 4.5 1.253v13C19.832 18.477 18.247 18 16.5 18c-1.746 0-3.332.477-4.5 1.253"/></svg>
                                <span><strong class="font-mono">{{ $redsimRag['local_chunks_count'] }}</strong> dokumen lokal (hybrid fallback)</span>
                            </span>
                            @endif
                            <span class="inline-flex items-center gap-1" style="color:var(--rs-text-3);">
                                Namespace: <code class="font-mono">{{ $redsimRag['namespace'] ?? 'default' }}</code>
                            </span>
                        </div>
                    </div>
                    <div>{!! $statusIcon($redsimRag['status']) !!}</div>
                </div>
            </div>

        </div>
    </div>

    {{-- ─── ML Service & Embedding ──────────────────────────────────────────── --}}
    <div class="rs-panel p-5 sm:p-6">
        <h3 class="text-sm font-semibold mb-5 flex items-center gap-2" style="color:var(--rs-text)">
            <svg class="w-4 h-4 shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9.663 17h4.673M12 3v1m6.364 1.636l-.707.707M21 12h-1M4 12H3m3.343-5.657l-.707-.707m2.828 9.9a5 5 0 117.072 0l-.548.547A3.374 3.374 0 0014 18.469V19a2 2 0 11-4 0v-.531c0-.895-.356-1.754-.988-2.386l-.548-.547z"/></svg>
            ML Service &amp; Embedding
        </h3>
        <div class="space-y-3">

            {{-- ML Service Python --}}
            <div class="p-4 rounded-xl border" style="{{ $statusStyle($healthStatus['ml_service']['status']) }}">
                <div class="flex items-start justify-between gap-3">
                    <div class="flex-1 min-w-0">
                        <div class="flex items-center flex-wrap gap-2 mb-1">
                            <h4 class="font-semibold text-sm">ML Prediction Service (Python FastAPI)</h4>
                            {!! $statusBadge($healthStatus['ml_service']['status']) !!}
                        </div>
                        <p class="text-xs mb-1 break-words" style="color:var(--rs-text-2)">Ensemble: Random Forest + XGBoost · Port :5001</p>
                        <p class="text-xs break-words opacity-90">{{ $healthStatus['ml_service']['message'] }}</p>
                        @if(isset($healthStatus['ml_service']['detail']['models']))
                            <div class="mt-2 flex flex-wrap gap-x-4 gap-y-1 text-xs" style="color:var(--rs-text-2)">
                                @foreach($healthStatus['ml_service']['detail']['models'] as $name => $m)
                                    <span>{{ ucwords(str_replace('_', ' ', $name)) }}: {{ $m['n_estimators'] ?? '?' }} estimators (W={{ $m['weight'] ?? '?' }})</span>
                                @endforeach
                            </div>
                        @endif
                    </div>
                    <div>{!! $statusIcon($healthStatus['ml_service']['status']) !!}</div>
                </div>
            </div>

            {{-- Embedding Service --}}
            <div class="p-4 rounded-xl border" style="{{ $statusStyle($healthStatus['embedding_service']['status']) }}">
                <div class="flex items-start justify-between gap-3">
                    <div class="flex-1 min-w-0">
                        <div class="flex items-center flex-wrap gap-2 mb-1">
                            <h4 class="font-semibold text-sm">Embedding Service (multilingual-e5-base)</h4>
                            {!! $statusBadge($healthStatus['embedding_service']['status']) !!}
                        </div>
                        <p class="text-xs mb-1 break-words" style="color:var(--rs-text-2)">Model: intfloat/multilingual-e5-base · Dimensi: 768 (digunakan oleh RAG #2 NVD CVE)</p>
                        <p class="text-xs break-words opacity-90">{{ $healthStatus['embedding_service']['message'] }}</p>
                    </div>
                    <div>{!! $statusIcon($healthStatus['embedding_service']['status']) !!}</div>
                </div>
            </div>

        </div>
    </div>

    {{-- ─── API Eksternal ────────────────────────────────────────────────────── --}}
    <div class="rs-panel p-5 sm:p-6">
        <h3 class="text-sm font-semibold mb-5 flex items-center gap-2" style="color:var(--rs-text)">
            <svg class="w-4 h-4 shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M13 10V3L4 14h7v7l9-11h-7z"/></svg>
            API &amp; Layanan Eksternal
        </h3>
        <div class="space-y-3">

            {{-- AI Provider --}}
            <div class="flex items-start sm:items-center justify-between gap-3 p-4 rounded-xl border" style="{{ $statusStyle($healthStatus['ai_provider']['status']) }}">
                <div class="min-w-0">
                    <h4 class="font-semibold text-sm mb-1">Model AI Utama (LLM)</h4>
                    <p class="text-xs break-words opacity-90">{{ $healthStatus['ai_provider']['message'] }}</p>
                </div>
                <div>{!! $statusIcon($healthStatus['ai_provider']['status']) !!}</div>
            </div>

            {{-- VirusTotal --}}
            <div class="flex items-start sm:items-center justify-between gap-3 p-4 rounded-xl border" style="{{ $statusStyle($healthStatus['virustotal']['status']) }}">
                <div class="min-w-0">
                    <h4 class="font-semibold text-sm mb-1">VirusTotal API</h4>
                    <p class="text-xs break-words opacity-90">{{ $healthStatus['virustotal']['message'] }}</p>
                </div>
                <div>{!! $statusIcon($healthStatus['virustotal']['status']) !!}</div>
            </div>

            {{-- URLScan --}}
            <div class="flex items-start sm:items-center justify-between gap-3 p-4 rounded-xl border" style="{{ $statusStyle($healthStatus['urlscan']['status']) }}">
                <div class="min-w-0">
                    <h4 class="font-semibold text-sm mb-1">URLScan.io API</h4>
                    <p class="text-xs break-words opacity-90">{{ $healthStatus['urlscan']['message'] }}</p>
                </div>
                <div>{!! $statusIcon($healthStatus['urlscan']['status']) !!}</div>
            </div>

        </div>
    </div>

</div>

@push('scripts')
<script>
function healthMonitor() {
    return {
        loading: false,
        nvdLoading: false,
        nvdVectorCount: null,
        checkedAt: '{{ now()->format("H:i:s") }}',

        init() {
            // Auto-refresh NVD vector count setiap 30 detik saat ingest berjalan
            this.fetchNVDCount();
            setInterval(() => this.fetchNVDCount(), 30000);
        },

        async fetchNVDCount() {
            this.nvdLoading = true;
            try {
                const res = await fetch('{{ route("api.nvd-health") }}');
                if (res.ok) {
                    const data = await res.json();
                    if (data.vector_count !== undefined) {
                        this.nvdVectorCount = new Intl.NumberFormat('id-ID').format(data.vector_count);
                    }
                }
            } catch(e) {}
            this.nvdLoading = false;
        },

        async refresh() {
            this.loading = true;
            try {
                await this.fetchNVDCount();
                // Reload halaman untuk refresh semua status
                setTimeout(() => window.location.reload(), 500);
            } catch(e) {
                this.loading = false;
            }
        }
    }
}
</script>
@endpush
@endsection
