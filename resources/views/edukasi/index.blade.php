@extends('layouts.app')
@section('title', 'Hub Edukasi — RedSim')
@section('header', 'Hub Edukasi')
@section('subheader', 'Pelajari keamanan siber melalui tantangan interaktif dan ensiklopedia')

@section('content')
<div class="grid md:grid-cols-3 gap-5">

    {{-- Tantangan Keamanan --}}
    <a href="/edukasi/tantangan"
       class="rs-panel p-6 flex flex-col gap-4 group cursor-pointer no-underline transition-colors">
        <div class="w-10 h-10 rounded-lg flex items-center justify-center"
             style="background:var(--rs-surface-2);border:1px solid var(--rs-border);color:var(--rs-text-2);">
            <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.75" d="M9 12l2 2 4-4M7.835 4.697a3.42 3.42 0 001.946-.806 3.42 3.42 0 014.438 0 3.42 3.42 0 001.946.806 3.42 3.42 0 013.138 3.138 3.42 3.42 0 00.806 1.946 3.42 3.42 0 010 4.438 3.42 3.42 0 00-.806 1.946 3.42 3.42 0 01-3.138 3.138 3.42 3.42 0 00-1.946.806 3.42 3.42 0 01-4.438 0 3.42 3.42 0 00-1.946-.806 3.42 3.42 0 01-3.138-3.138 3.42 3.42 0 00-.806-1.946 3.42 3.42 0 010-4.438 3.42 3.42 0 00.806-1.946 3.42 3.42 0 013.138-3.138z"/></svg>
        </div>
        <div>
            <div class="flex items-center gap-2 mb-2">
                <h3 class="text-base font-semibold" style="color:var(--rs-text);">Tantangan Keamanan</h3>
                <span class="rs-tag">CTF</span>
            </div>
            <p class="text-sm leading-relaxed" style="color:var(--rs-text-2);">
                Temukan bug dan perbaiki kode yang rentan. Dapatkan poin dan naik peringkat.
            </p>
        </div>
        <div class="flex items-center gap-1 text-xs font-medium mt-auto" style="color:var(--rs-text);">
            Mulai tantangan
        </div>
    </a>

    {{-- Ensiklopedia --}}
    <a href="/edukasi/ensiklopedia"
       class="rs-panel p-6 flex flex-col gap-4 group cursor-pointer no-underline transition-colors">
        <div class="w-10 h-10 rounded-lg flex items-center justify-center"
             style="background:var(--rs-surface-2);border:1px solid var(--rs-border);color:var(--rs-text-2);">
            <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.75" d="M12 6.253v13m0-13C10.832 5.477 9.246 5 7.5 5S4.168 5.477 3 6.253v13C4.168 18.477 5.754 18 7.5 18s3.332.477 4.5 1.253m0-13C13.168 5.477 14.754 5 16.5 5c1.747 0 3.332.477 4.5 1.253v13C19.832 18.477 18.247 18 16.5 18c-1.746 0-3.332.477-4.5 1.253"/></svg>
        </div>
        <div>
            <div class="flex items-center gap-2 mb-2">
                <h3 class="text-base font-semibold" style="color:var(--rs-text);">Ensiklopedia</h3>
                <span class="rs-tag">RAG &amp; AI</span>
            </div>
            <p class="text-sm leading-relaxed" style="color:var(--rs-text-2);">
                Basis pengetahuan lengkap kerentanan, contoh kode aman, dan panduan mitigasi.
            </p>
        </div>
        <div class="flex items-center gap-1 text-xs font-medium mt-auto" style="color:var(--rs-text);">
            Jelajahi materi
        </div>
    </a>

    {{-- Leaderboard --}}
    <a href="/edukasi/leaderboard"
       class="rs-panel p-6 flex flex-col gap-4 group cursor-pointer no-underline transition-colors">
        <div class="w-10 h-10 rounded-lg flex items-center justify-center"
             style="background:var(--rs-surface-2);border:1px solid var(--rs-border);color:var(--rs-text-2);">
            <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.75" d="M5 3v4M3 5h4M6 17v4m-2-2h4m5-16l2.286 6.857L21 12l-5.714 2.143L13 21l-2.286-6.857L5 12l5.714-2.143L13 3z"/></svg>
        </div>
        <div>
            <div class="flex items-center gap-2 mb-2">
                <h3 class="text-base font-semibold" style="color:var(--rs-text);">Papan Peringkat</h3>
                <span class="rs-tag">Peringkat</span>
            </div>
            <p class="text-sm leading-relaxed" style="color:var(--rs-text-2);">
                Lihat peringkat pengguna berdasarkan poin tantangan keamanan.
            </p>
        </div>
        <div class="flex items-center gap-1 text-xs font-medium mt-auto" style="color:var(--rs-text);">
            Lihat peringkat
        </div>
    </a>
</div>
@endsection
