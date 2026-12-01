@extends('layouts.app')
@section('title', 'Manajemen Ensiklopedia — Admin RedSim')
@section('breadcrumb', 'Administrasi / Soal Edukasi & Ensiklopedia')

@section('content')
<div class="space-y-6">

    {{-- Sub-navigasi Modul Edukasi Admin --}}
    <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-4 pb-4"
         style="border-bottom: 1px solid var(--rs-border-subtle);">
        <div>
            <h1 class="page-title">Manajemen Edukasi & Ensiklopedia</h1>
            <p class="page-subtitle">Kelola materi pengetahuan keamanan siber dan generate artikel ensiklopedia otomatis berbasis dataset RAG</p>
        </div>
        <div class="flex flex-wrap items-center gap-2">
            <a href="{{ route('edukasi.ensiklopedia') }}" class="btn-secondary" style="height: 36px; font-size: 13px;">
                <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.75" d="M15 12a3 3 0 11-6 0 3 3 0 016 0z"/>
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.75" d="M2.458 12C3.732 7.943 7.523 5 12 5c4.478 0 8.268 2.943 9.542 7-1.274 4.057-5.064 7-9.542 7-4.477 0-8.268-2.943-9.542-7z"/>
                </svg>
                Lihat Halaman User
            </a>
            <a href="{{ route('admin.ensiklopedia.create') }}" class="btn-primary" style="height: 36px; font-size: 13px;">
                <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M13 10V3L4 14h7v7l9-11h-7z"/>
                </svg>
                Buat & Generate Materi (AI)
            </a>
        </div>
    </div>

    {{-- Tab Switcher: Soal CTF vs Materi Ensiklopedia --}}
    <div class="flex items-center gap-1 overflow-x-auto"
         style="border-bottom: 1px solid var(--rs-border-subtle);">
        <a href="{{ route('admin.tantangan.index') }}"
           class="px-4 py-2.5 text-sm whitespace-nowrap transition-colors flex items-center gap-2"
           style="color: var(--rs-text-3); border-bottom: 2px solid transparent; text-decoration: none;"
           onmouseover="this.style.color='var(--rs-text)'"
           onmouseout="this.style.color='var(--rs-text-3)'">
            <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.75" d="M9 12l2 2 4-4m5.618-4.016A11.955 11.955 0 0112 2.944a11.955 11.955 0 01-8.618 3.04A12.02 12.02 0 003 9c0 5.591 3.824 10.29 9 11.622 5.176-1.332 9-6.03 9-11.622 0-1.042-.133-2.052-.382-3.016z"/></svg>
            Soal & Tantangan CTF
        </a>
        <a href="{{ route('admin.ensiklopedia.index') }}"
           class="px-4 py-2.5 text-sm font-medium whitespace-nowrap transition-colors flex items-center gap-2"
           style="color: var(--rs-text); border-bottom: 2px solid var(--rs-text); text-decoration: none;">
            <svg class="w-4 h-4" style="color: var(--rs-text);" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.75" d="M12 6.253v13m0-13C10.832 5.477 9.246 5 7.5 5S4.168 5.477 3 6.253v13C4.168 18.477 5.754 18 7.5 18s3.332.477 4.5 1.253m0-13C13.168 5.477 14.754 5 16.5 5c1.747 0 3.332.477 4.5 1.253v13C19.832 18.477 18.247 18 16.5 18c-1.746 0-3.332.477-4.5 1.253"/></svg>
            Materi Ensiklopedia (AI & RAG)
            <span class="px-1.5 py-0.5 text-[11px] font-mono rounded"
                  style="background: var(--rs-surface-3); color: var(--rs-text-2);">
                {{ $stats['total'] }}
            </span>
        </a>
    </div>

    {{-- Flash Notifications --}}
    @if(session('success'))
    <div class="px-4 py-3 rounded-lg text-sm flex items-center justify-between"
         style="background: var(--rs-success-bg); border: 1px solid color-mix(in srgb, var(--rs-success) 30%, transparent); color: var(--rs-success);">
        <span>{{ session('success') }}</span>
    </div>
    @endif

    {{-- Ringkasan Metrik --}}
    <div class="grid grid-cols-2 lg:grid-cols-4 gap-3">
        <div class="rs-panel p-4">
            <p class="text-xs" style="color: var(--rs-text-3);">Total Materi</p>
            <p class="text-2xl font-bold font-mono mt-1" style="color: var(--rs-text);">{{ $stats['total'] }}</p>
            <p class="text-xs mt-1" style="color: var(--rs-text-3);">Artikel pengetahuan tersimpan</p>
        </div>
        <div class="rs-panel p-4">
            <p class="text-xs" style="color: var(--rs-text-3);">Status Publikasi</p>
            <p class="text-2xl font-bold font-mono mt-1" style="color: var(--rs-success);">{{ $stats['aktif'] }}</p>
            <p class="text-xs mt-1" style="color: var(--rs-text-3);">Aktif ditampilkan ke pengguna</p>
        </div>
        <div class="rs-panel p-4">
            <p class="text-xs" style="color: var(--rs-text-3);">Terhubung Dataset RAG</p>
            <p class="text-2xl font-bold font-mono mt-1" style="color: var(--rs-text);">{{ $stats['rag'] }}</p>
            <p class="text-xs mt-1" style="color: var(--rs-text-3);">Dilengkapi rujukan OWASP/CWE/NVD</p>
        </div>
        <div class="rs-panel p-4">
            <p class="text-xs" style="color: var(--rs-text-3);">Cakupan Kategori</p>
            <p class="text-2xl font-bold font-mono mt-1" style="color: var(--rs-text);">{{ $stats['kategori'] }} / {{ count(\App\Models\EnsiklopediaMateri::KATEGORI_LIST) }}</p>
            <p class="text-xs mt-1" style="color: var(--rs-text-3);">Domain materi keamanan siber</p>
        </div>
    </div>

    {{-- Filter & Pencarian --}}
    <form method="GET" action="{{ route('admin.ensiklopedia.index') }}"
          class="rs-panel p-4 flex flex-col md:flex-row items-stretch md:items-center gap-3">
        <div class="relative flex-1 min-w-0">
            <svg class="w-4 h-4 absolute left-3 top-1/2 -translate-y-1/2 pointer-events-none"
                 style="color: var(--rs-text-3);" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.75" d="M21 21l-6-6m2-5a7 7 0 11-14 0 7 7 0 0114 0z"/>
            </svg>
            <input type="text" name="q" value="{{ request('q') }}"
                   placeholder="Cari judul materi, ringkasan, kode CWE/OWASP..."
                   class="rs-input w-full" style="padding-left: 36px; height: 38px;">
        </div>
        <div class="flex flex-wrap sm:flex-nowrap items-center gap-2">
            <select name="kategori" class="rs-input" style="height: 38px; min-width: 190px;" onchange="this.form.submit()">
                <option value="">Semua Kategori</option>
                @foreach(\App\Models\EnsiklopediaMateri::KATEGORI_LIST as $key => $label)
                <option value="{{ $key }}" {{ request('kategori') === $key ? 'selected' : '' }}>{{ $label }}</option>
                @endforeach
            </select>
            <select name="tingkat" class="rs-input" style="height: 38px; min-width: 135px;" onchange="this.form.submit()">
                <option value="">Semua Tingkat</option>
                @foreach(\App\Models\EnsiklopediaMateri::TINGKAT_LIST as $key => $label)
                <option value="{{ $key }}" {{ request('tingkat') === $key ? 'selected' : '' }}>{{ $label }}</option>
                @endforeach
            </select>
            <button type="submit" class="btn-secondary" style="height: 38px;">Cari</button>
            @if(request()->hasAny(['q', 'kategori', 'tingkat']))
            <a href="{{ route('admin.ensiklopedia.index') }}" class="btn-ghost" style="height: 38px;">Reset</a>
            @endif
        </div>
    </form>

    {{-- Daftar Materi (Tabel di Desktop, Kartu di Ponsel) --}}
    <div class="rs-panel overflow-hidden">
        <div class="hidden md:block overflow-x-auto">
            <table class="w-full text-left border-collapse">
                <thead>
                    <tr style="background: var(--rs-surface-2); border-bottom: 1px solid var(--rs-border);">
                        <th class="px-4 py-3 text-xs font-medium" style="color: var(--rs-text-3);">Judul & Ringkasan Materi</th>
                        <th class="px-4 py-3 text-xs font-medium" style="color: var(--rs-text-3);">Kategori</th>
                        <th class="px-4 py-3 text-xs font-medium" style="color: var(--rs-text-3);">Tingkat</th>
                        <th class="px-4 py-3 text-xs font-medium" style="color: var(--rs-text-3);">Referensi & RAG</th>
                        <th class="px-4 py-3 text-xs font-medium text-center" style="color: var(--rs-text-3);">Status</th>
                        <th class="px-4 py-3 text-xs font-medium text-right" style="color: var(--rs-text-3);">Aksi</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse($materiList as $item)
                    <tr style="border-bottom: 1px solid var(--rs-border-subtle); transition: background var(--rs-dur-fast);"
                        onmouseover="this.style.background='var(--rs-surface-2)'"
                        onmouseout="this.style.background='transparent'">
                        <td class="px-4 py-3.5 max-w-md">
                            <a href="{{ route('edukasi.ensiklopedia.show', $item->slug) }}"
                               class="text-sm font-semibold hover:underline block"
                               style="color: var(--rs-text);">
                                {{ $item->judul }}
                            </a>
                            <p class="text-xs mt-1 line-clamp-2" style="color: var(--rs-text-2);">{{ $item->ringkasan }}</p>
                            <div class="flex items-center gap-3 mt-1.5 text-[11px]" style="color: var(--rs-text-3);">
                                <span>{{ $item->estimasi_baca }} mnt baca</span>
                                @if($item->contoh_kode_rentan || $item->contoh_kode_aman)
                                <span>• Dilengkapi contoh kode ({{ strtoupper($item->bahasa_kode ?: 'PHP') }})</span>
                                @endif
                            </div>
                        </td>
                        <td class="px-4 py-3.5 whitespace-nowrap">
                            <span class="px-2.5 py-1 text-xs rounded"
                                  style="background: var(--rs-surface-3); border: 1px solid var(--rs-border); color: var(--rs-text-2);">
                                {{ $item->kategori_label }}
                            </span>
                        </td>
                        <td class="px-4 py-3.5 whitespace-nowrap">
                            @php
                                $lvlDots = match($item->tingkat) {
                                    'lanjut' => 3,
                                    'menengah' => 2,
                                    default => 1,
                                };
                            @endphp
                            <div class="inline-flex items-center gap-1.5 text-xs" style="color: var(--rs-text-2);">
                                <span class="inline-flex items-center gap-0.5" aria-hidden="true">
                                    @for($i = 1; $i <= 3; $i++)
                                    <span class="w-1.5 h-1.5 rounded-full"
                                          style="background: {{ $i <= $lvlDots ? 'var(--rs-text)' : 'var(--rs-border-strong)' }};"></span>
                                    @endfor
                                </span>
                                <span>{{ $item->tingkat_label }}</span>
                            </div>
                        </td>
                        <td class="px-4 py-3.5">
                            <div class="flex flex-wrap gap-1 max-w-xs">
                                @foreach(array_slice($item->referensi_standar ?? [], 0, 3) as $ref)
                                <span class="px-1.5 py-0.5 text-[11px] font-mono rounded"
                                      style="background: var(--rs-surface-3); border: 1px solid var(--rs-border); color: var(--rs-text-2);">
                                    {{ $ref }}
                                </span>
                                @endforeach
                                @if(!empty($item->rag_sources))
                                <span class="px-1.5 py-0.5 text-[11px] rounded"
                                      style="background: var(--rs-info-bg); color: var(--rs-info);"
                                      title="Sumber Dataset RAG: {{ implode(', ', $item->rag_sources) }}">
                                    RAG ({{ count($item->rag_sources) }})
                                </span>
                                @endif
                            </div>
                        </td>
                        <td class="px-4 py-3.5 text-center whitespace-nowrap">
                            <form method="POST" action="{{ route('admin.ensiklopedia.toggle', $item) }}" class="inline">
                                @csrf
                                @method('PATCH')
                                <button type="submit"
                                        class="px-2.5 py-1 text-xs font-medium rounded cursor-pointer transition-colors"
                                        style="background: {{ $item->is_aktif ? 'var(--rs-success-bg)' : 'var(--rs-surface-3)' }}; color: {{ $item->is_aktif ? 'var(--rs-success)' : 'var(--rs-text-3)' }}; border: 1px solid {{ $item->is_aktif ? 'color-mix(in srgb, var(--rs-success) 30%, transparent)' : 'var(--rs-border)' }};"
                                        title="Klik untuk mengubah status publikasi">
                                    {{ $item->is_aktif ? 'Aktif' : 'Draft' }}
                                </button>
                            </form>
                        </td>
                        <td class="px-4 py-3.5 text-right whitespace-nowrap">
                            <div class="inline-flex items-center gap-1.5">
                                <a href="{{ route('edukasi.ensiklopedia.show', $item->slug) }}"
                                   class="btn-ghost" style="height: 32px; padding: 0 10px; font-size: 12px;"
                                   title="Baca tampilan artikel">
                                    Baca
                                </a>
                                <a href="{{ route('admin.ensiklopedia.edit', $item) }}"
                                   class="btn-secondary" style="height: 32px; padding: 0 10px; font-size: 12px;">
                                    Edit
                                </a>
                                <form method="POST" action="{{ route('admin.ensiklopedia.destroy', $item) }}"
                                      onsubmit="return confirm('Hapus materi ensiklopedia ini?')" class="inline">
                                    @csrf
                                    @method('DELETE')
                                    <button type="submit" class="btn-ghost"
                                            style="height: 32px; padding: 0 10px; font-size: 12px; color: var(--rs-red-400);">
                                        Hapus
                                    </button>
                                </form>
                            </div>
                        </td>
                    </tr>
                    @empty
                    <tr>
                        <td colspan="6" class="px-6 py-12 text-center">
                            <p class="text-sm font-medium" style="color: var(--rs-text);">Belum ada materi ensiklopedia yang cocok.</p>
                            <p class="text-xs mt-1" style="color: var(--rs-text-3);">Gunakan fitur Generate Materi dengan AI berbasis dataset RAG untuk membuat materi baru secara instan.</p>
                            <a href="{{ route('admin.ensiklopedia.create') }}" class="btn-primary mt-4 inline-flex" style="height: 36px; font-size: 13px;">
                                + Buat & Generate Materi (AI)
                            </a>
                        </td>
                    </tr>
                    @endforelse
                </tbody>
            </table>
        </div>

        {{-- Daftar Kartu untuk Layar Ponsel (< 768px) --}}
        <div class="md:hidden divide-y" style="border-color: var(--rs-border-subtle);">
            @forelse($materiList as $item)
            <div class="p-4 space-y-3">
                <div class="flex items-start justify-between gap-2">
                    <a href="{{ route('edukasi.ensiklopedia.show', $item->slug) }}"
                       class="text-sm font-semibold" style="color: var(--rs-text);">
                        {{ $item->judul }}
                    </a>
                    <span class="px-2 py-0.5 text-[11px] rounded flex-shrink-0"
                          style="background: {{ $item->is_aktif ? 'var(--rs-success-bg)' : 'var(--rs-surface-3)' }}; color: {{ $item->is_aktif ? 'var(--rs-success)' : 'var(--rs-text-3)' }};">
                        {{ $item->is_aktif ? 'Aktif' : 'Draft' }}
                    </span>
                </div>
                <p class="text-xs line-clamp-2" style="color: var(--rs-text-2);">{{ $item->ringkasan }}</p>
                <div class="flex flex-wrap items-center gap-1.5 text-xs" style="color: var(--rs-text-3);">
                    <span class="px-2 py-0.5 rounded" style="background: var(--rs-surface-3); color: var(--rs-text-2);">{{ $item->kategori_label }}</span>
                    <span>• {{ $item->tingkat_label }}</span>
                    <span>• {{ $item->estimasi_baca }} mnt</span>
                </div>
                <div class="flex items-center justify-end gap-2 pt-1">
                    <a href="{{ route('edukasi.ensiklopedia.show', $item->slug) }}" class="btn-ghost" style="height: 34px; font-size: 12px;">Baca</a>
                    <a href="{{ route('admin.ensiklopedia.edit', $item) }}" class="btn-secondary" style="height: 34px; font-size: 12px;">Edit</a>
                    <form method="POST" action="{{ route('admin.ensiklopedia.destroy', $item) }}"
                          onsubmit="return confirm('Hapus materi ini?')">
                        @csrf
                        @method('DELETE')
                        <button type="submit" class="btn-ghost" style="height: 34px; font-size: 12px; color: var(--rs-red-400);">Hapus</button>
                    </form>
                </div>
            </div>
            @empty
            <div class="p-8 text-center">
                <p class="text-sm" style="color: var(--rs-text-2);">Belum ada materi ensiklopedia.</p>
            </div>
            @endforelse
        </div>
    </div>

    <div>
        {{ $materiList->links() }}
    </div>
</div>
@endsection
