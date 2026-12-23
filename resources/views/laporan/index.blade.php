@extends('layouts.app')

@section('title', 'Riwayat Scan — RedSim')
@section('breadcrumb', 'Riwayat Scan')

@section('content')
@php
    $totalRiwayat = $scans->total();
    $selesai  = $scans->getCollection()->where('status', 'selesai')->count();
    $gagal    = $scans->getCollection()->where('status', 'gagal')->count();
    $avgSkor  = $scans->getCollection()->whereNotNull('skor_keamanan')->avg('skor_keamanan');
    $avgTone  = \App\Support\RsUi::getScoreTone($avgSkor !== null ? round($avgSkor) : null);
    $gagalTone = \App\Support\RsUi::getCountTone($gagal, 'danger');
@endphp

<div class="space-y-5" x-data="scanHistory()">

    {{-- ── Sub-navigasi ──────────────────────────────────── --}}
    <div class="flex items-center justify-between gap-4 flex-wrap pb-3"
         style="border-bottom:1px solid var(--rs-border-subtle);">
        <nav class="flex items-center gap-1 overflow-x-auto max-w-full" aria-label="Sub-navigasi">
            <a href="{{ route('laporan.index') }}"
               class="rs-tab rs-tab-active px-4 py-1.5">Riwayat</a>
            <a href="{{ route('insiden.index') }}"
               class="rs-tab px-4 py-1.5">Insiden</a>
            <a href="{{ route('red-team-lab') }}"
               class="rs-tab px-4 py-1.5">Red Team Lab</a>
        </nav>
        <button onclick="window.dispatchEvent(new CustomEvent('open-help', { detail: { feature: 'laporan' } }))"
                class="btn-ghost flex items-center gap-1.5 text-xs">
            <svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true">
                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                      d="M13 16h-1v-4h-1m1-4h.01M21 12a9 9 0 11-18 0 9 9 0 0118 0z"/>
            </svg>
            Panduan fitur
        </button>
    </div>

    {{-- ── Strip statistik (Warna mengikuti nilai via RsUi) ───────────────────────────────── --}}
    <div class="grid grid-cols-2 sm:grid-cols-4 gap-3">
        <div class="rs-panel p-4">
            <p class="text-xs mb-1" style="color:var(--rs-text-3);">Total riwayat</p>
            <p class="rs-tabular text-2xl font-semibold" style="color:var(--rs-text);">{{ $totalRiwayat }}</p>
        </div>
        <div class="rs-panel p-4">
            <p class="text-xs mb-1" style="color:var(--rs-text-3);">Rata-rata skor</p>
            <div class="flex items-baseline gap-2 flex-wrap">
                <p class="rs-tabular text-2xl font-semibold" style="color:{{ $avgTone['color'] }};">
                    {{ $avgSkor !== null ? round($avgSkor) : '—' }}
                </p>
                @if($avgSkor !== null)
                <span class="inline-flex items-center gap-1 px-1.5 py-0.5 text-[11px] font-medium rounded"
                      style="background:{{ $avgTone['bg'] }};color:{{ $avgTone['color'] }};border:1px solid {{ $avgTone['border'] }};">
                    {!! \App\Support\RsUi::renderIcon($avgTone['icon'], 11) !!}
                    <span>{{ $avgTone['label'] }}</span>
                </span>
                @endif
            </div>
        </div>
        <div class="rs-panel p-4">
            <p class="text-xs mb-1" style="color:var(--rs-text-3);">Selesai</p>
            <div class="flex items-baseline justify-between">
                <p class="rs-tabular text-2xl font-semibold" style="color:var(--rs-success);">{{ $selesai }}</p>
                <span class="text-[11px] inline-flex items-center gap-1" style="color:var(--rs-success);">
                    {!! \App\Support\RsUi::renderIcon('check-circle', 11) !!} Berhasil
                </span>
            </div>
        </div>
        <div class="rs-panel p-4" style="background:{{ $gagalTone['bg'] }};border-color:{{ $gagalTone['border'] }};">
            <p class="text-xs mb-1" style="color:var(--rs-text-3);">Gagal</p>
            <div class="flex items-baseline justify-between">
                <p class="rs-tabular text-2xl font-semibold" style="color:{{ $gagalTone['color'] }};">{{ $gagal }}</p>
                <span class="text-[11px] inline-flex items-center gap-1" style="color:{{ $gagalTone['subColor'] }};">
                    {!! \App\Support\RsUi::renderIcon($gagalTone['icon'], 11) !!}
                    <span>{{ $gagalTone['label'] }}</span>
                </span>
            </div>
        </div>
    </div>

    {{-- ── Toolbar: bulk-delete + filter ────────────────── --}}
    <div class="rs-panel flex flex-wrap items-center justify-between gap-3 py-3 px-4">
        <div class="flex items-center gap-2 flex-wrap">
            {{-- Tombol hapus bulk --}}
            <button x-show="selected.length > 0" x-cloak
                    @click="confirmBulkDelete()"
                    class="btn-secondary flex items-center gap-2 text-sm"
                    style="border-color:var(--rs-danger);color:var(--rs-danger);">
                <svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.5"
                          d="M19 7l-.867 12.142A2 2 0 0116.138 21H7.862a2 2 0 01-1.995-1.858L5 7m5 4v6m4-6v6m1-10V4a1 1 0 00-1-1h-4a1 1 0 00-1 1v3M4 7h16"/>
                </svg>
                Hapus (<span x-text="selected.length"></span>)
            </button>

            {{-- Pilih semua --}}
            <button x-show="deletableScanIds.length > 0" x-cloak
                    @click="toggleSelectAll()"
                    class="btn-ghost text-xs">
                <span x-text="selected.length === deletableScanIds.length && deletableScanIds.length > 0
                    ? 'Batalkan semua' : 'Pilih semua'"></span>
            </button>
        </div>

        {{-- Search & filter --}}
        <form method="GET" action="{{ route('laporan.index') }}"
              class="flex flex-col sm:flex-row sm:items-center gap-2 w-full sm:w-auto flex-1 sm:flex-initial min-w-0">
            <div class="relative w-full sm:w-52 min-w-0">
                <svg class="w-3.5 h-3.5 absolute left-2.5 top-1/2 -translate-y-1/2 pointer-events-none"
                     fill="none" stroke="currentColor" viewBox="0 0 24 24"
                     style="color:var(--rs-text-disabled);" aria-hidden="true">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                          d="M21 21l-6-6m2-5a7 7 0 11-14 0 7 7 0 0114 0z"/>
                </svg>
                <input type="text" name="q" value="{{ request('q') }}"
                       placeholder="Cari target…"
                       class="rs-input pl-8 py-1.5 text-sm w-full"
                       aria-label="Cari target">
            </div>

            <select name="status" onchange="this.form.submit()" class="rs-input py-1.5 text-sm w-full sm:w-auto"
                    aria-label="Filter status">
                <option value="">Semua status</option>
                <option value="selesai"   {{ request('status')==='selesai'   ? 'selected':'' }}>Selesai</option>
                <option value="gagal"     {{ request('status')==='gagal'     ? 'selected':'' }}>Gagal</option>
                <option value="memproses" {{ request('status')==='memproses' ? 'selected':'' }}>Memproses</option>
            </select>

            @if(request()->anyFilled(['q','status']))
            <a href="{{ route('laporan.index') }}"
               class="text-xs hover:underline" style="color:var(--rs-text-3);">Reset</a>
            @endif
        </form>

        <span class="text-xs" style="color:var(--rs-text-disabled);">{{ $scans->total() }} riwayat</span>
    </div>

    {{-- ── Tabel riwayat ─────────────────────────────────── --}}
    <div class="rs-panel overflow-hidden p-0">
        <div class="overflow-x-auto">
            <table class="rs-table w-full">
                <thead>
                    <tr>
                        <th class="w-10">
                            <input type="checkbox"
                                   class="w-4 h-4 rounded cursor-pointer"
                                   style="accent-color:var(--rs-red-500);"
                                   @change="toggleSelectAll()"
                                   :checked="selected.length > 0 && selected.length === deletableScanIds.length"
                                   :indeterminate.prop="selected.length > 0 && selected.length < deletableScanIds.length"
                                   aria-label="Pilih semua">
                        </th>
                        <th>Target / file</th>
                        <th>Tipe</th>
                        <th>Tanggal</th>
                        <th class="text-right">Skor</th>
                        <th>Status</th>
                        <th>Aksi</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse($scans as $scan)
                    @php $isDeletable = !in_array($scan->status, ['memproses', 'antri']); @endphp
                    <tr :class="selected.includes('{{ $scan->id }}')
                            ? 'bg-[color:var(--rs-surface-2)]' : ''">
                        {{-- Checkbox --}}
                        <td>
                            @if($isDeletable)
                            <input type="checkbox"
                                   class="w-4 h-4 rounded cursor-pointer"
                                   style="accent-color:var(--rs-red-500);"
                                   value="{{ $scan->id }}"
                                   @change="toggleSelect('{{ $scan->id }}')"
                                   :checked="selected.includes('{{ $scan->id }}')"
                                   aria-label="Pilih baris">
                            @else
                            <span class="flex items-center justify-center opacity-40"
                                  title="Sedang diproses">
                                <svg class="w-3.5 h-3.5 animate-spin"
                                     style="color:var(--rs-info);"
                                     fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true">
                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                                          d="M4 4v5h.582m15.356 2A8.001 8.001 0 004.582 9m0 0H9m11 11v-5h-.581m0 0a8.003 8.003 0 01-15.357-2m15.357 2H15"/>
                                </svg>
                            </span>
                            @endif
                        </td>

                        {{-- Target --}}
                        <td>
                            <div class="flex items-center gap-2 min-w-0">
                                <svg class="w-3.5 h-3.5 shrink-0" fill="none" stroke="currentColor"
                                     viewBox="0 0 24 24" style="color:var(--rs-text-3);" aria-hidden="true">
                                    @if(in_array($scan->tipe_scan, ['kode','zip']))
                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.5"
                                          d="M10 20l4-16m4 4l4 4-4 4M6 16l-4-4 4-4"/>
                                    @else
                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.5"
                                          d="M21 12a9 9 0 01-9 9m9-9a9 9 0 00-9-9m9 9H3"/>
                                    @endif
                                </svg>
                                <span class="rs-mono text-sm truncate max-w-xs"
                                      style="color:var(--rs-text);"
                                      title="{{ $scan->target ?? $scan->nama_file ?? '' }}">
                                    {{ Str::limit($scan->target ?? $scan->nama_file ?? 'Scan #' . substr($scan->id, 0, 8), 55) }}
                                </span>
                            </div>
                        </td>

                        {{-- Tipe --}}
                        <td><span class="rs-tag uppercase text-[10px]">{{ $scan->tipe_scan }}</span></td>

                        {{-- Tanggal --}}
                        <td class="rs-mono text-xs whitespace-nowrap" style="color:var(--rs-text-3);">
                            {{ $scan->created_at->format('d M Y H:i') }}
                        </td>

                        {{-- Skor (Menggunakan util tunggal <x-rs-score-badge>) --}}
                        <td class="text-right">
                            <x-rs-score-badge :skor="$scan->skor_keamanan" size="sm" />
                        </td>

                        {{-- Status --}}
                        <td><x-rs-status-chip :status="$scan->status" /></td>

                        {{-- Aksi --}}
                        <td>
                            <div class="flex items-center gap-3">
                                @if($scan->status === 'selesai')
                                <a href="{{ route('laporan.detail', $scan) }}"
                                   class="text-xs font-medium hover:underline"
                                   style="color:var(--rs-text);">Detail</a>
                                <a href="{{ route('laporan.bandingkan', $scan) }}"
                                   class="btn-ghost p-1" title="Bandingkan" aria-label="Bandingkan">
                                    <svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true">
                                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                                              d="M8 7h12m0 0l-4-4m4 4l-4 4m0 6H4m0 0l4 4m-4-4l4-4"/>
                                    </svg>
                                </a>
                                @endif
                                @if($isDeletable)
                                <button @click="confirmDelete('{{ $scan->id }}', '{{ addslashes(Str::limit($scan->target ?? $scan->nama_file ?? 'Scan #' . substr($scan->id, 0, 8), 40)) }}')"
                                        class="btn-ghost p-1" title="Hapus riwayat" aria-label="Hapus riwayat">
                                    <svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" viewBox="0 0 24 24"
                                         style="color:var(--rs-text-disabled);" aria-hidden="true">
                                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.5"
                                              d="M19 7l-.867 12.142A2 2 0 0116.138 21H7.862a2 2 0 01-1.995-1.858L5 7m5 4v6m4-6v6m1-10V4a1 1 0 00-1-1h-4a1 1 0 00-1 1v3M4 7h16"/>
                                    </svg>
                                </button>
                                @endif
                            </div>
                        </td>
                    </tr>
                    @empty
                    <tr>
                        <td colspan="7" class="py-12 text-center">
                            <div class="rs-empty-state">
                                <svg class="w-6 h-6 mx-auto mb-2" fill="none" stroke="currentColor"
                                     viewBox="0 0 24 24" style="color:var(--rs-text-disabled);" aria-hidden="true">
                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.5"
                                          d="M9 5H7a2 2 0 00-2 2v12a2 2 0 002 2h10a2 2 0 002-2V7a2 2 0 00-2-2h-2M9 5a2 2 0 002 2h2a2 2 0 002-2M9 5a2 2 0 012-2h2a2 2 0 012 2"/>
                                </svg>
                                <h3>Belum ada riwayat pemindaian</h3>
                                <p>Semua hasil scan akan tersimpan di sini.</p>
                                <a href="{{ route('analisis.url') }}" class="btn-primary mt-3 inline-flex">
                                    Pindai URL pertama
                                </a>
                            </div>
                        </td>
                    </tr>
                    @endforelse
                </tbody>
            </table>
        </div>

        @if($scans->hasPages())
        <div class="px-5 py-3" style="border-top:1px solid var(--rs-border-subtle);">
            {{ $scans->links() }}
        </div>
        @endif
    </div>

    {{-- ── Modal hapus ───────────────────────────────────── --}}
    <div x-show="showModal" x-cloak
         x-transition:enter="transition ease-out duration-200"
         x-transition:enter-start="opacity-0"
         x-transition:enter-end="opacity-100"
         x-transition:leave="transition ease-in duration-150"
         x-transition:leave-start="opacity-100"
         x-transition:leave-end="opacity-0"
         class="fixed inset-0 z-[200] flex items-end sm:items-center justify-center p-4"
         style="background:rgba(0,0,0,0.6);"
         @keydown.escape.window="showModal = false"
         role="dialog" aria-modal="true" aria-labelledby="modal-title">

        <div x-show="showModal"
             x-transition:enter="transition ease-out duration-200"
             x-transition:enter-start="opacity-0 translate-y-4 sm:scale-95"
             x-transition:enter-end="opacity-100 translate-y-0 sm:scale-100"
             @click.outside="showModal = false"
             class="w-full max-w-sm rounded-xl p-6"
             style="background:var(--rs-surface-1);border:1px solid var(--rs-border);">

            <div class="flex items-start gap-4 mb-5">
                <span class="shrink-0 mt-0.5" aria-hidden="true">
                    <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24"
                         style="color:var(--rs-danger);">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.5"
                              d="M19 7l-.867 12.142A2 2 0 0116.138 21H7.862a2 2 0 01-1.995-1.858L5 7m5 4v6m4-6v6m1-10V4a1 1 0 00-1-1h-4a1 1 0 00-1 1v3M4 7h16"/>
                    </svg>
                </span>
                <div>
                    <h3 id="modal-title" class="font-semibold text-sm mb-1" style="color:var(--rs-text);">
                        Hapus riwayat scan
                    </h3>
                    <p class="text-sm" style="color:var(--rs-text-2);">
                        Tindakan ini tidak dapat dibatalkan. Data scan, temuan, dan simulasi terkait akan dihapus permanen.
                    </p>
                    <p x-show="deleteTarget" x-cloak
                       class="rs-mono mt-2 text-xs px-2 py-1 rounded"
                       style="background:var(--rs-surface-3);color:var(--rs-danger);"
                       x-text="`Target: ${deleteTarget}`"></p>
                    <p x-show="bulkCount > 1" x-cloak
                       class="mt-2 text-xs"
                       style="color:var(--rs-danger);"
                       x-text="`Akan menghapus ${bulkCount} riwayat scan.`"></p>
                </div>
            </div>

            <div class="flex gap-3">
                <button @click="showModal = false"
                        class="btn-secondary flex-1">Batal</button>
                <button @click="executeDelete()"
                        :disabled="deleting"
                        class="btn-primary flex-1 disabled:opacity-60">
                    <span x-show="!deleting">Hapus riwayat</span>
                    <span x-show="deleting" class="flex items-center justify-center gap-2">
                        <svg class="w-4 h-4 animate-spin" fill="none" viewBox="0 0 24 24" aria-hidden="true">
                            <circle class="opacity-25" cx="12" cy="12" r="10" stroke="currentColor" stroke-width="4"/>
                            <path class="opacity-75" fill="currentColor"
                                  d="M4 12a8 8 0 018-8V0C5.373 0 0 5.373 0 12h4z"/>
                        </svg>
                        Menghapus…
                    </span>
                </button>
            </div>
        </div>
    </div>

</div>

@push('scripts')
<script>
function scanHistory() {
    return {
        selected: [],
        showModal: false,
        deleteId: null,
        deleteTarget: '',
        bulkCount: 0,
        deleting: false,
        deletableScanIds: @json($scans->filter(fn($s) => !in_array($s->status, ['memproses', 'antri']))->pluck('id')->values()),

        toggleSelect(id) {
            if (this.selected.includes(id)) {
                this.selected = this.selected.filter(s => s !== id);
            } else {
                this.selected.push(id);
            }
        },

        toggleSelectAll() {
            if (this.selected.length === this.deletableScanIds.length && this.deletableScanIds.length > 0) {
                this.selected = [];
            } else {
                this.selected = [...this.deletableScanIds];
            }
        },

        confirmDelete(id, target) {
            this.deleteId = id;
            this.deleteTarget = target;
            this.bulkCount = 1;
            this.showModal = true;
        },

        confirmBulkDelete() {
            this.deleteId = null;
            this.deleteTarget = '';
            this.bulkCount = this.selected.length;
            this.showModal = true;
        },

        async executeDelete() {
            this.deleting = true;
            const ids = this.deleteId ? [this.deleteId] : [...this.selected];
            const csrfToken = document.querySelector('meta[name="csrf-token"]')?.content;
            try {
                for (const id of ids) {
                    await fetch(`/laporan/${id}`, {
                        method: 'DELETE',
                        headers: { 'X-CSRF-TOKEN': csrfToken, 'Accept': 'application/json' }
                    });
                }
                window.location.reload();
            } catch (e) {
                this.deleting = false;
                this.showModal = false;
                alert('Gagal menghapus. Silakan coba lagi.');
            }
        }
    }
}
</script>
@endpush
@endsection
