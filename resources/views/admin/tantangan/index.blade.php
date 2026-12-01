@extends('layouts.app')
@section('title', 'Manajemen Edukasi — Admin RedSim')
@section('header', 'Manajemen Soal Edukasi')
@section('subheader', 'Kelola daftar tantangan pilihan ganda untuk pengguna')

@section('content')
<div class="space-y-6">
    {{-- Sub-navigasi Modul Edukasi Admin --}}
    <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-4 pb-4"
         style="border-bottom: 1px solid var(--rs-border-subtle);">
        <div>
            <h1 class="page-title">Manajemen Edukasi & Ensiklopedia</h1>
            <p class="page-subtitle">Kelola tantangan CTF, kuis keamanan, serta materi Ensiklopedia berbasis AI & dataset RAG</p>
        </div>
        <div class="flex flex-wrap items-center gap-2">
            <a href="{{ route('admin.ensiklopedia.create') }}" class="btn-secondary" style="height: 36px; font-size: 13px;">
                <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M13 10V3L4 14h7v7l9-11h-7z"/></svg>
                Generate Materi Ensiklopedia (AI)
            </a>
            <a href="{{ route('admin.tantangan.create') }}" class="btn-primary" style="height: 36px; font-size: 13px;">
                + Tambah Soal CTF / Kuis
            </a>
        </div>
    </div>

    {{-- Tab Switcher: Soal CTF vs Materi Ensiklopedia --}}
    <div class="flex items-center gap-1 overflow-x-auto"
         style="border-bottom: 1px solid var(--rs-border-subtle);">
        <a href="{{ route('admin.tantangan.index') }}"
           class="px-4 py-2.5 text-sm font-medium whitespace-nowrap transition-colors flex items-center gap-2"
           style="color: var(--rs-text); border-bottom: 2px solid var(--rs-text); text-decoration: none;">
            <svg class="w-4 h-4" style="color: var(--rs-text);" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.75" d="M9 12l2 2 4-4m5.618-4.016A11.955 11.955 0 0112 2.944a11.955 11.955 0 01-8.618 3.04A12.02 12.02 0 003 9c0 5.591 3.824 10.29 9 11.622 5.176-1.332 9-6.03 9-11.622 0-1.042-.133-2.052-.382-3.016z"/></svg>
            Soal & Tantangan CTF
        </a>
        <a href="{{ route('admin.ensiklopedia.index') }}"
           class="px-4 py-2.5 text-sm whitespace-nowrap transition-colors flex items-center gap-2"
           style="color: var(--rs-text-3); border-bottom: 2px solid transparent; text-decoration: none;"
           onmouseover="this.style.color='var(--rs-text)'"
           onmouseout="this.style.color='var(--rs-text-3)'">
            <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.75" d="M12 6.253v13m0-13C10.832 5.477 9.246 5 7.5 5S4.168 5.477 3 6.253v13C4.168 18.477 5.754 18 7.5 18s3.332.477 4.5 1.253m0-13C13.168 5.477 14.754 5 16.5 5c1.747 0 3.332.477 4.5 1.253v13C19.832 18.477 18.247 18 16.5 18c-1.746 0-3.332.477-4.5 1.253"/></svg>
            Materi Ensiklopedia (AI & RAG)
        </a>
    </div>

    @if(session('success'))
    <div class="px-4 py-3 rounded-lg bg-green-500/10 border border-green-500/30 text-green-400 text-sm">
        {{ session('success') }}
    </div>
    @endif

    <div class="overflow-x-auto">
        <table class="w-full text-left text-sm">
            <thead class="text-xs" style="background:var(--rs-surface-2);color:var(--rs-text-2)">
                <tr>
                    <th class="px-6 py-4 rounded-tl-xl">ID</th>
                    <th class="px-6 py-4">Judul</th>
                    <th class="px-6 py-4">Poin</th>
                    <th class="px-6 py-4">Tingkat Kesulitan</th>
                    <th class="px-6 py-4">Jawaban Benar</th>
                    <th class="px-6 py-4 text-center rounded-tr-xl">Aksi</th>
                </tr>
            </thead>
            <tbody class="divide-y divide-[var(--rs-border)]">
                @foreach($tantangan as $t)
                <tr style="background:var(--rs-surface-1)">
                    <td class="px-6 py-4 font-medium">{{ $t->id }}</td>
                    <td class="px-6 py-4">{{ $t->judul }}</td>
                    <td class="px-6 py-4"><span class="px-2 py-1 bg-[var(--rs-red-400)]/10rounded text-xs font-bold" style="color:var(--rs-text)">{{ $t->poin }}</span></td>
                    <td class="px-6 py-4">{{ ucfirst($t->tingkat_kesulitan) }}</td>
                    <td class="px-6 py-4 font-bold text-green-400">{{ $t->jawaban_benar }}</td>
                    <td class="px-6 py-4 flex gap-2 justify-center">
                        <a href="{{ route('admin.tantangan.edit', $t) }}" class="px-3 py-1.5 bg-yellow-500/10 text-yellow-500 hover:bg-yellow-500/20 rounded text-xs font-semibold transition-colors">Edit</a>
                        <form action="{{ route('admin.tantangan.destroy', $t) }}" method="POST"
                              data-confirm="Soal ini akan dihapus secara permanen dan tidak bisa dipulihkan."
                              data-confirm-title="Hapus Soal"
                              data-confirm-text="Ya, hapus soal">
                            @csrf @method('DELETE')
                            <button type="submit" class="px-3 py-1.5 bg-red-500/10 text-red-500 hover:bg-red-500/20 rounded text-xs font-semibold transition-colors">Hapus</button>
                        </form>
                    </td>
                </tr>
                @endforeach
            </tbody>
        </table>
    </div>
</div>
@endsection
