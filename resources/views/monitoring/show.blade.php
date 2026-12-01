@extends('layouts.app')

@section('title', 'Detail Monitor — ' . ($monitor->nama ?? $monitor->clean_url))
@section('header', $monitor->nama ?? $monitor->clean_url)
@section('subheader', 'History pemeriksaan & alert integritas')
@section('page_feature', 'monitoring')

@section('content')
<div class="space-y-6">

    {{-- Flash Messages --}}
    @if(session('success'))
        <div class="flex items-center gap-3 px-4 py-3 rounded-xl text-sm text-emerald-300 border border-emerald-500/25" style="background:rgba(16,185,129,0.08);">
            <svg class="w-4 h-4 shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M5 13l4 4L19 7"/></svg>
            {{ session('success') }}
        </div>
    @endif

    {{-- ── Monitor Info Card ──────────────────────────────────────────────── --}}
    <div class="grid grid-cols-1 lg:grid-cols-3 gap-5">

        {{-- Main info --}}
        <div class="lg:col-span-2 rounded-2xl border p-5" style="background:rgba(15,23,42,0.6); border-color:var(--rs-surface-2);">
            <div class="flex items-start justify-between mb-4">
                <div>
                    <h2 class="text-lg font-semibold text-white">{{ $monitor->nama ?? $monitor->clean_url }}</h2>
                    <a href="{{ $monitor->target_url }}" target="_blank" rel="noopener noreferrer"
                       class="text-sm text-[--rs-text-3] hover:text-[--rs-text] transition-colors flex items-center gap-1 mt-0.5">
                        {{ $monitor->clean_url }}
                        <svg class="w-3 h-3" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M10 6H6a2 2 0 00-2 2v10a2 2 0 002 2h10a2 2 0 002-2v-4M14 4h6m0 0v6m0-6L10 14"/></svg>
                    </a>
                </div>
                <span class="text-xs px-2.5 py-1 rounded-lg border font-medium {{ $monitor->status_badge['class'] }}">
                    {{ $monitor->status_badge['label'] }}
                </span>
            </div>

            <div class="grid grid-cols-2 sm:grid-cols-4 gap-3 mb-4">
                <div class="px-3 py-2.5 rounded-xl text-center" style="background:rgba(255,255,255,0.02); border:1px solid var(--rs-surface-2);">
                    <p class="text-xs text-[--rs-text-4] mb-1">Interval</p>
                    <p class="text-sm font-bold text-white">{{ $monitor->interval_menit }}m</p>
                </div>
                <div class="px-3 py-2.5 rounded-xl text-center" style="background:rgba(255,255,255,0.02); border:1px solid var(--rs-surface-2);">
                    <p class="text-xs text-[--rs-text-4] mb-1">Threshold</p>
                    <p class="text-sm font-bold text-white">{{ $monitor->threshold_pct }}%</p>
                </div>
                <div class="px-3 py-2.5 rounded-xl text-center" style="background:rgba(255,255,255,0.02); border:1px solid var(--rs-surface-2);">
                    <p class="text-xs text-[--rs-text-4] mb-1">Konten</p>
                    <p class="text-sm font-bold text-white">{{ $monitor->is_dynamic_content ? 'Dinamis' : 'Statis' }}</p>
                </div>
                <div class="px-3 py-2.5 rounded-xl text-center" style="background:rgba(255,255,255,0.02); border:1px solid var(--rs-surface-2);">
                    <p class="text-xs text-[--rs-text-4] mb-1">Notif WA</p>
                    <p class="text-sm font-bold {{ $monitor->alert_wa ? 'text-emerald-400' : 'text-[--rs-text-3]' }}">
                        {{ $monitor->alert_wa ? 'Aktif' : 'Nonaktif' }}
                    </p>
                </div>
            </div>

            {{-- Timestamps --}}
            <div class="text-xs text-[--rs-text-4] space-y-1">
                <p>Terakhir diperiksa: <span style="color:var(--rs-text-2)">{{ $monitor->last_checked_at ? $monitor->last_checked_at->format('d M Y, H:i') . ' WIB' : 'Belum diperiksa' }}</span></p>
                <p>Pemeriksaan berikutnya: <span style="color:var(--rs-text-2)">{{ $monitor->next_check_at ? $monitor->next_check_at->format('d M Y, H:i') . ' WIB (' . $monitor->next_check_at->diffForHumans() . ')' : '-' }}</span></p>
                <p>Monitor dibuat: <span style="color:var(--rs-text-2)">{{ $monitor->created_at->format('d M Y, H:i') }} WIB</span></p>
            </div>

            {{-- ── Daftar Halaman yang Dipantau (Hybrid Opsi 1 & Opsi 2, Maks 5 Halaman) ── --}}
            @php
                $monitoredUrls = $monitor->monitored_urls_list;
                $subBaselines  = $monitor->currentBaseline?->sub_baselines ?? [];
            @endphp
            <div class="mt-5 pt-4 border-t space-y-3" style="border-color:var(--rs-border)"
                 x-data="{
                    editingPages: false,
                    discovering: false,
                    discoverError: '',
                    discoveredPages: [],
                    urls: @js($monitoredUrls),
                    primaryUrl: @js(rtrim($monitor->target_url, '/')),
                    manualInput: '',
                    addManual() {
                        let val = this.manualInput.trim();
                        if (!val) return;
                        if (this.urls.length >= 5) {
                            this.discoverError = 'Maksimal 5 halaman yang dapat dipantau per monitor.';
                            return;
                        }
                        if (!val.startsWith('http://') && !val.startsWith('https://')) {
                            val = this.primaryUrl + '/' + val.replace(/^\/+/, '');
                        }
                        val = val.replace(/\/+$/, '');
                        if (!this.urls.includes(val)) {
                            this.urls.push(val);
                        }
                        this.manualInput = '';
                        this.discoverError = '';
                    },
                    removeUrl(u) {
                        if (u === this.primaryUrl) return;
                        this.urls = this.urls.filter(x => x !== u);
                    },
                    async discoverNow() {
                        this.discovering = true;
                        this.discoverError = '';
                        try {
                            const res = await fetch('{{ route('monitoring.discover-pages') }}', {
                                method: 'POST',
                                headers: {
                                    'Content-Type': 'application/json',
                                    'X-CSRF-TOKEN': document.querySelector('meta[name=csrf-token]').content,
                                    'Accept': 'application/json'
                                },
                                body: JSON.stringify({ target_url: this.primaryUrl })
                            });
                            const data = await res.json();
                            if (data.status === 'success') {
                                this.discoveredPages = data.pages || [];
                                this.discoveredPages.forEach(p => {
                                    const clean = p.url.replace(/\/+$/, '');
                                    if (this.urls.length < 5 && !this.urls.includes(clean)) {
                                        this.urls.push(clean);
                                    }
                                });
                            } else {
                                this.discoverError = data.message || 'Gagal mendeteksi halaman.';
                            }
                        } catch (e) {
                            this.discoverError = 'Gagal menghubungi server.';
                        } finally {
                            this.discovering = false;
                        }
                    }
                 }">
                <div class="flex items-center justify-between gap-2 flex-wrap">
                    <div>
                        <h3 class="text-xs font-semibold text-white">Halaman yang Dipantau ({{ count($monitoredUrls) }}/5 Halaman)</h3>
                        <p class="text-[11px]" style="color:var(--rs-text-4)">Setiap halaman memiliki baseline masing-masing dan diperiksa setiap {{ $monitor->interval_menit }} menit.</p>
                    </div>
                    <button type="button" @click="editingPages = !editingPages"
                            class="px-3 py-1.5 rounded-lg text-xs font-medium border transition-all"
                            style="background:var(--rs-surface-2);border-color:var(--rs-border-strong);color:var(--rs-text);">
                        <span x-text="editingPages ? 'Tutup Editor' : 'Kelola Halaman (Opsi 1 & 2)'"></span>
                    </button>
                </div>

                {{-- Daftar Halaman Saat Ini --}}
                <div class="grid grid-cols-1 sm:grid-cols-2 gap-2">
                    @foreach($monitoredUrls as $idx => $pUrl)
                        @php
                            $normP   = rtrim($pUrl, '/');
                            $pPath   = parse_url($normP, PHP_URL_PATH) ?: '/';
                            $hasBase = isset($subBaselines[$normP]) || ($idx === 0 && $monitor->currentBaseline);
                        @endphp
                        <div class="flex items-center justify-between gap-2 px-3 py-2 rounded-xl border text-xs"
                             style="background:rgba(255,255,255,0.02);border-color:var(--rs-surface-2);">
                            <div class="min-w-0 flex-1">
                                <a href="{{ $pUrl }}" target="_blank" class="font-mono text-white hover:underline block truncate" title="{{ $pUrl }}">
                                    {{ $pPath }}
                                </a>
                                <span class="text-[10px] block truncate" style="color:var(--rs-text-4)">{{ $pUrl }}</span>
                            </div>
                            <span class="text-[10px] px-2 py-0.5 rounded border shrink-0 {{ $hasBase ? 'bg-emerald-500/10 text-emerald-400 border-emerald-500/25' : 'bg-amber-500/10 text-amber-400 border-amber-500/25' }}">
                                {{ $hasBase ? 'Baseline Aktif' : 'Menunggu' }}
                            </span>
                        </div>
                    @endforeach
                </div>

                {{-- Panel Editor Halaman (Hybrid Opsi 1 Manual + Opsi 2 Sitemap/Crawler) --}}
                <form x-show="editingPages" style="display:none;" action="{{ route('monitoring.update-pages', $monitor->id) }}" method="POST"
                      class="p-4 rounded-xl border space-y-3" style="background:rgba(15,23,42,0.85);border-color:var(--rs-border-strong);">
                    @csrf @method('PATCH')
                    <div class="flex items-center justify-between gap-2 flex-wrap">
                        <span class="text-xs font-semibold text-white">Atur Cakupan Halaman (<span x-text="urls.length"></span>/5)</span>
                        <button type="button" @click="discoverNow()" :disabled="discovering"
                                class="px-3 py-1.5 rounded-lg text-xs font-semibold border transition-all flex items-center gap-1.5"
                                style="background:var(--rs-surface-2);border-color:var(--rs-border-strong);color:var(--rs-text);">
                            <svg x-show="!discovering" class="w-3.5 h-3.5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M21 21l-6-6m2-5a7 7 0 11-14 0 7 7 0 0114 0z"/></svg>
                            <svg x-show="discovering" class="w-3.5 h-3.5 animate-spin" fill="none" viewBox="0 0 24 24"><circle class="opacity-25" cx="12" cy="12" r="10" stroke="currentColor" stroke-width="4"></circle><path class="opacity-75" fill="currentColor" d="M4 12a8 8 0 018-8V0C5.373 0 0 5.373 0 12h4z"></path></svg>
                            <span x-text="discovering ? 'Memindai Sitemap & Link...' : 'Deteksi Otomatis Sub-Halaman (Opsi 2)'"></span>
                        </button>
                    </div>

                    <div class="flex gap-2">
                        <input type="text" x-model="manualInput" @keydown.enter.prevent="addManual()"
                               placeholder="Ketik path/URL manual (Opsi 1), misal: /tentang atau /login"
                               class="flex-1 px-3 py-2 rounded-lg text-xs text-white border placeholder-slate-500 focus:outline-none"
                               style="background:var(--rs-surface-1);border-color:var(--rs-border);">
                        <button type="button" @click="addManual()"
                                class="px-3 py-2 rounded-lg text-xs font-semibold border"
                                style="background:var(--rs-surface-2);border-color:var(--rs-border-strong);color:var(--rs-text);">
                            + Tambah
                        </button>
                    </div>

                    <p x-show="discoverError" x-text="discoverError" class="text-xs text-amber-400"></p>

                    <div class="flex flex-wrap gap-1.5">
                        <template x-for="u in urls" :key="u">
                            <span class="px-2.5 py-1 rounded-lg text-xs font-mono border flex items-center gap-1.5"
                                  style="background:var(--rs-surface-1);border-color:var(--rs-border-strong);color:var(--rs-text);">
                                <input type="hidden" name="monitored_urls[]" :value="u">
                                <span x-text="u.replace(primaryUrl, '') || '/'"></span>
                                <button type="button" x-show="u !== primaryUrl" @click="removeUrl(u)" class="text-red-400 hover:text-red-300 font-bold">×</button>
                            </span>
                        </template>
                    </div>

                    <div class="flex justify-end gap-2 pt-1">
                        <button type="submit" class="px-4 py-2 rounded-lg text-xs font-semibold text-white"
                                style="background:var(--rs-red-500);">
                            Simpan Daftar Halaman
                        </button>
                    </div>
                </form>
            </div>

            @if($monitor->status === 'error' && $monitor->error_message)
                <div class="flex items-start gap-2 mt-4 px-3 py-2.5 rounded-xl text-xs text-red-300" style="background:rgba(220,38,38,0.08); border:1px solid rgba(220,38,38,0.2);">
                    <svg class="w-3.5 h-3.5 text-red-400 shrink-0 mt-0.5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 9v2m0 4h.01m-6.938 4h13.856c1.54 0 2.502-1.667 1.732-3L13.732 4c-.77-1.333-2.694-1.333-3.464 0L3.34 16c-.77 1.333.192 3 1.732 3z"/></svg>
                    <span>Error: {{ $monitor->error_message }}</span>
                </div>
            @endif
        </div>

        {{-- Actions --}}
        <div class="space-y-3">
            {{-- Baseline screenshot --}}
            @if($monitor->currentBaseline && $monitor->currentBaseline->screenshot_path)
                <div class="rounded-2xl border overflow-hidden" style="border-color:var(--rs-surface-2);">
                    <img src="{{ asset('storage/' . $monitor->currentBaseline->screenshot_path) }}"
                         alt="Baseline screenshot" class="w-full h-36 object-cover object-top">
                    <p class="text-xs text-[--rs-text-4] px-3 py-2">Screenshot baseline · {{ $monitor->currentBaseline->snapshot_at->diffForHumans() }}</p>
                </div>
            @else
                <div class="rounded-2xl border p-4 text-center" style="background:rgba(15,23,42,0.4); border-color:var(--rs-surface-2);">
                    <p class="text-xs text-[--rs-text-4]">Screenshot baseline belum tersedia</p>
                </div>
            @endif

            <form action="{{ route('monitoring.check-now', $monitor->id) }}" method="POST">
                @csrf
                <button type="submit" class="w-full flex items-center justify-center gap-2 px-4 py-2.5 rounded-xl text-sm font-semibold text-white border transition-all"
                        style="background:var(--rs-red-500);border-color:var(--rs-red-500);">
                    🔍 Periksa Sekarang ({{ count($monitor->monitored_urls_list) }} Halaman)
                </button>
            </form>

            <form action="{{ route('monitoring.toggle-pause', $monitor->id) }}" method="POST">
                @csrf @method('PATCH')
                <button type="submit" class="w-full flex items-center justify-center gap-2 px-4 py-2.5 rounded-xl text-sm font-medium border transition-all
                    {{ $monitor->status === 'active' ? 'text-amber-400 border-amber-500/30 hover:bg-amber-500/10' : 'text-emerald-400 border-emerald-500/30 hover:bg-emerald-500/10' }}">
                    {{ $monitor->status === 'active' ? '⏸ Jeda Monitor' : '▶ Aktifkan Monitor' }}
                </button>
            </form>

            <form action="{{ route('monitoring.update-baseline', $monitor->id) }}" method="POST">
                @csrf
                <button type="submit" class="w-full flex items-center justify-center gap-2 px-4 py-2.5 rounded-xl text-sm font-medium text-[--rs-text-3] border border-[--rs-border] hover:bg-[--rs-surface-2]/30 transition-all">
                    🔄 Perbarui Baseline
                </button>
            </form>

            <form action="{{ route('monitoring.destroy', $monitor->id) }}" method="POST"
                  data-confirm="Monitor ini beserta semua data terkait (baseline, alert, riwayat) akan dihapus permanen."
                  data-confirm-title="Hapus Monitor"
                  data-confirm-text="Ya, hapus monitor">
                @csrf @method('DELETE')
                <button type="submit" class="w-full flex items-center justify-center gap-2 px-4 py-2.5 rounded-xl text-sm font-medium text-red-400 border border-red-500/20 hover:bg-red-500/10 transition-all">
                    🗑 Hapus Monitor
                </button>
            </form>

            <a href="{{ route('monitoring.index') }}" class="flex items-center justify-center gap-2 px-4 py-2.5 rounded-xl text-sm hover:text-white border hover:border-[--rs-border] transition-all" style="color:var(--rs-text-2);border-color:var(--rs-border)">
                ← Kembali ke Dashboard
            </a>
        </div>
    </div>

    {{-- ── Alert History ────────────────────────────────────────────────────── --}}
    <div class="rounded-2xl border" style="background:rgba(15,23,42,0.6); border-color:var(--rs-surface-2);">
        <div class="px-5 py-4 border-b/50" style="border-color:var(--rs-border)">
            <h3 class="text-base font-semibold text-white">History Alert</h3>
            <p class="text-xs text-[--rs-text-4] mt-0.5">{{ $alerts->total() }} total alert</p>
        </div>

        @if($alerts->isEmpty())
            <div class="px-5 py-12 text-center">
                <div class="text-4xl mb-3">✅</div>
                <p class="text-white font-medium text-sm">Tidak Ada Alert</p>
                <p class="text-xs text-[--rs-text-4] mt-1">Website tampak bersih. Belum ada perubahan mencurigakan yang terdeteksi.</p>
            </div>
        @else
            <div class="divide-y divide-slate-800">
                @foreach($alerts as $alert)
                    <a href="{{ route('monitoring.alert.show', $alert->id) }}"
                       class="flex items-center gap-4 px-5 py-4 hover:bg-[--rs-surface-1]/30 transition-all group">
                        {{-- Severity icon --}}
                        <div class="w-8 h-8 rounded-lg flex items-center justify-center shrink-0 text-base">
                            {{ $alert->severity_badge['icon'] }}
                        </div>
                        <div class="flex-1 min-w-0">
                            <div class="flex items-center gap-2 mb-0.5">
                                <span class="text-sm font-medium {{ $alert->alert_type === 'clean' ? 'text-[--rs-text-3]' : 'text-white' }}">
                                    {{ $alert->alert_type_label }}
                                </span>
                                <span class="text-xs px-1.5 py-0.5 rounded border {{ $alert->severity_badge['class'] }}">
                                    {{ $alert->severity_badge['label'] }}
                                </span>
                                @if(!$alert->is_acknowledged && $alert->alert_type !== 'clean')
                                    <span class="w-1.5 h-1.5 rounded-full bg-amber-400"></span>
                                @endif
                            </div>
                            <p class="text-xs text-[--rs-text-4]">
                                {{ $alert->detected_at->format('d M Y, H:i') }} WIB
                                @if($alert->diff_score > 0)
                                    · Skor Perubahan: <span class="font-medium" style="color:var(--rs-text-3)">{{ $alert->diff_score }}/100</span>
                                @endif
                            </p>
                        </div>
                        <svg class="w-4 h-4 text-[--rs-text-4] group- transition-colors shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 5l7 7-7 7"/></svg>
                    </a>
                @endforeach
            </div>
            @if($alerts->hasPages())
                <div class="px-5 py-4 border-t/50" style="border-color:var(--rs-border)">
                    {{ $alerts->links() }}
                </div>
            @endif
        @endif
    </div>
</div>
@endsection
