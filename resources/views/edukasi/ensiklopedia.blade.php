@extends('layouts.app')
@section('title', 'Ensiklopedia Keamanan Siber — RedSim')
@section('breadcrumb', 'Edukasi / Ensiklopedia Keamanan')
@section('page_feature', 'edukasi')

@section('content')
<div x-data="ensiklopediaReader()" class="space-y-6">

    {{-- ══════════════ HEADER HALAMAN ══════════════ --}}
    <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-4 pb-4"
         style="border-bottom: 1px solid var(--rs-border-subtle);">
        <div>
            <h1 class="page-title">Ensiklopedia Keamanan Siber</h1>
            <p class="page-subtitle">Basis pengetahuan kerentanan web, standar industri (OWASP, CWE, CVE, MITRE ATT&CK), contoh kode aman, dan panduan mitigasi berbasis dataset RAG</p>
        </div>

        <div class="flex flex-wrap items-center gap-2">
            @auth
                @if(auth()->user()->tier === 'admin')
                <a href="{{ route('admin.ensiklopedia.index') }}" class="btn-secondary" style="height: 36px; font-size: 13px;">
                    <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.75" d="M10.325 4.317c.426-1.756 2.924-1.756 3.35 0a1.724 1.724 0 002.573 1.066c1.543-.94 3.31.826 2.37 2.37a1.724 1.724 0 001.065 2.572c1.756.426 1.756 2.924 0 3.35a1.724 1.724 0 00-1.066 2.573c.94 1.543-.826 3.31-2.37 2.37a1.724 1.724 0 00-2.572 1.065c-.426 1.756-2.924 1.756-3.35 0a1.724 1.724 0 00-2.573-1.066c-1.543.94-3.31-.826-2.37-2.37a1.724 1.724 0 00-1.065-2.572c-1.756-.426-1.756-2.924 0-3.35a1.724 1.724 0 001.066-2.573c-.94-1.543.826-3.31 2.37-2.37.996.608 2.296.07 2.572-1.065z"/>
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.75" d="M15 12a3 3 0 11-6 0 3 3 0 016 0z"/>
                    </svg>
                    Kelola Materi (Admin)
                </a>
                <a href="{{ route('admin.ensiklopedia.create') }}" class="btn-primary" style="height: 36px; font-size: 13px;">
                    <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M13 10V3L4 14h7v7l9-11h-7z"/>
                    </svg>
                    Generate Materi AI
                </a>
                @endif
            @endauth
        </div>
    </div>

    {{-- ══════════════ SUB-NAVIGASI MODUL EDUKASI ══════════════ --}}
    <div class="flex items-center gap-1 overflow-x-auto"
         style="border-bottom: 1px solid var(--rs-border-subtle);">
        <a href="/edukasi"
           class="px-3.5 py-2.5 text-sm whitespace-nowrap transition-colors"
           style="color: var(--rs-text-3); border-bottom: 2px solid transparent; text-decoration: none;"
           onmouseover="this.style.color='var(--rs-text)'"
           onmouseout="this.style.color='var(--rs-text-3)'">
            Hub Edukasi
        </a>
        <a href="/edukasi/tantangan"
           class="px-3.5 py-2.5 text-sm whitespace-nowrap transition-colors"
           style="color: var(--rs-text-3); border-bottom: 2px solid transparent; text-decoration: none;"
           onmouseover="this.style.color='var(--rs-text)'"
           onmouseout="this.style.color='var(--rs-text-3)'">
            Tantangan Keamanan
        </a>
        <a href="/edukasi/ensiklopedia"
           @click.prevent="closeReader()"
           class="px-3.5 py-2.5 text-sm font-semibold whitespace-nowrap transition-colors flex items-center gap-2"
           style="color: var(--rs-text); border-bottom: 2px solid var(--rs-text); text-decoration: none;">
            <span>Ensiklopedia Keamanan</span>
            <span class="px-1.5 py-0.5 text-[11px] font-mono rounded"
                  style="background: var(--rs-surface-3); color: var(--rs-text-2);"
                  x-text="articles.length"></span>
        </a>
        <a href="/edukasi/leaderboard"
           class="px-3.5 py-2.5 text-sm whitespace-nowrap transition-colors"
           style="color: var(--rs-text-3); border-bottom: 2px solid transparent; text-decoration: none;"
           onmouseover="this.style.color='var(--rs-text)'"
           onmouseout="this.style.color='var(--rs-text-3)'">
            Papan Peringkat
        </a>
    </div>

    {{-- ══════════════════════════════════════════════════════════════════════════
         MODE 1: KATALOG ENSIKLOPEDIA (Saat belum memilih artikel)
         ══════════════════════════════════════════════════════════════════════════ --}}
    <div x-show="!activeArticle" x-cloak class="space-y-5">

        {{-- Bar Pencarian & Filter Tingkat --}}
        <div class="rs-panel p-4 space-y-4">
            <div class="flex flex-col md:flex-row items-stretch md:items-center gap-3">
                <div class="relative flex-1 min-w-0">
                    <svg class="w-4 h-4 absolute left-3.5 top-1/2 -translate-y-1/2 pointer-events-none"
                         style="color: var(--rs-text-3);" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.75" d="M21 21l-6-6m2-5a7 7 0 11-14 0 7 7 0 0114 0z"/>
                    </svg>
                    <input type="text" x-model="searchQuery"
                           placeholder="Cari topik, kerentanan, atau kode standar (mis. SQL Injection, XSS, SSRF, CWE-89, MITRE T1190)..."
                           class="rs-input w-full" style="padding-left: 38px; height: 40px;">
                    <button x-show="searchQuery" @click="searchQuery = ''" type="button"
                            class="absolute right-3 top-1/2 -translate-y-1/2 text-xs px-1.5 py-0.5 rounded"
                            style="color: var(--rs-text-3); background: var(--rs-surface-2);">
                        Bersihkan
                    </button>
                </div>

                {{-- Filter Tingkat Kedalaman (Netral kontras, bukan tint merah) --}}
                <div class="flex items-center gap-1.5 overflow-x-auto">
                    <button type="button" @click="selectedLevel = ''"
                            class="px-3 py-2 text-xs font-medium rounded-lg whitespace-nowrap transition-colors cursor-pointer"
                            :style="selectedLevel === ''
                                ? 'background: var(--rs-surface-3); color: var(--rs-text); border: 1.5px solid var(--rs-text); font-weight: 600;'
                                : 'background: var(--rs-surface-2); color: var(--rs-text-2); border: 1px solid var(--rs-border);'">
                        Semua Tingkat
                    </button>
                    <template x-for="(label, key) in tingkatMap" :key="key">
                        <button type="button" @click="selectedLevel = key"
                                class="px-3 py-2 text-xs font-medium rounded-lg whitespace-nowrap transition-colors cursor-pointer flex items-center gap-1.5"
                                :style="selectedLevel === key
                                    ? 'background: var(--rs-surface-3); color: var(--rs-text); border: 1.5px solid var(--rs-text); font-weight: 600;'
                                    : 'background: var(--rs-surface-2); color: var(--rs-text-2); border: 1px solid var(--rs-border);'">
                            <span class="inline-flex items-center gap-0.5">
                                <span class="w-1.5 h-1.5 rounded-full" style="background: var(--rs-text);"></span>
                                <span class="w-1.5 h-1.5 rounded-full" :style="(key === 'menengah' || key === 'lanjut') ? 'background: var(--rs-text);' : 'background: var(--rs-border-strong);'"></span>
                                <span class="w-1.5 h-1.5 rounded-full" :style="key === 'lanjut' ? 'background: var(--rs-text);' : 'background: var(--rs-border-strong);'"></span>
                            </span>
                            <span x-text="label"></span>
                        </button>
                    </template>
                </div>
            </div>

            {{-- Filter Kategori (Chips) --}}
            <div class="flex items-center gap-2 overflow-x-auto pb-1">
                <button type="button" @click="selectedCategory = ''"
                        class="px-3 py-1.5 text-xs font-medium rounded-md whitespace-nowrap transition-colors cursor-pointer flex items-center gap-1.5"
                        :style="selectedCategory === ''
                            ? 'background: var(--rs-surface-3); color: var(--rs-text); border: 1.5px solid var(--rs-text); font-weight: 600;'
                            : 'background: var(--rs-surface-2); color: var(--rs-text-3); border: 1px solid var(--rs-border-subtle);'">
                    <span>Semua Kategori</span>
                    <span class="font-mono text-[11px]" style="color: var(--rs-text-3);" x-text="articles.length"></span>
                </button>
                <template x-for="(label, key) in kategoriMap" :key="key">
                    <button type="button" @click="selectedCategory = key"
                            class="px-3 py-1.5 text-xs font-medium rounded-md whitespace-nowrap transition-colors cursor-pointer flex items-center gap-1.5"
                            :style="selectedCategory === key
                                ? 'background: var(--rs-surface-3); color: var(--rs-text); border: 1.5px solid var(--rs-text); font-weight: 600;'
                                : 'background: var(--rs-surface-2); color: var(--rs-text-3); border: 1px solid var(--rs-border-subtle);'">
                        <span x-text="label"></span>
                        <span class="font-mono text-[11px]" style="color: var(--rs-text-3);" x-text="countByCategory(key)"></span>
                    </button>
                </template>
            </div>
        </div>

        {{-- Info Hasil Pencarian --}}
        <div class="flex items-center justify-between text-xs" style="color: var(--rs-text-3);">
            <span>Menampilkan <strong class="font-mono" style="color: var(--rs-text);" x-text="filteredArticles.length"></strong> dari <span class="font-mono" x-text="articles.length"></span> materi ensiklopedia</span>
            <button x-show="searchQuery || selectedCategory || selectedLevel"
                    @click="searchQuery = ''; selectedCategory = ''; selectedLevel = ''"
                    type="button" class="hover:underline" style="color: var(--rs-text);">
                Reset filter pencarian
            </button>
        </div>

        {{-- Grid Kartu Materi Ensiklopedia --}}
        <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
            <template x-for="item in filteredArticles" :key="item.id">
                <article @click="openArticle(item)"
                         class="rs-panel p-5 flex flex-col justify-between cursor-pointer transition-colors"
                         style="border: 1px solid var(--rs-border);"
                         onmouseover="this.style.borderColor='var(--rs-border-strong)'; this.style.background='var(--rs-surface-2)'"
                         onmouseout="this.style.borderColor='var(--rs-border)'; this.style.background='var(--rs-surface-1)'">
                    <div>
                        {{-- Baris Meta Atas: Kategori, Tingkat Kesulitan (1-3 Titik + Kata), Waktu Baca --}}
                        <div class="flex flex-wrap items-center justify-between gap-2 mb-3">
                            <span class="px-2.5 py-0.5 text-xs font-medium rounded"
                                  style="background: var(--rs-surface-3); border: 1px solid var(--rs-border); color: var(--rs-text-2);"
                                  x-text="kategoriMap[item.kategori] || item.kategori"></span>

                            <div class="flex items-center gap-3 text-xs" style="color: var(--rs-text-3);">
                                <span class="inline-flex items-center gap-1.5" style="color: var(--rs-text-2);">
                                    <span class="inline-flex items-center gap-0.5" aria-hidden="true">
                                        <span class="w-1.5 h-1.5 rounded-full" style="background: var(--rs-text);"></span>
                                        <span class="w-1.5 h-1.5 rounded-full" :style="(item.tingkat === 'menengah' || item.tingkat === 'lanjut') ? 'background: var(--rs-text);' : 'background: var(--rs-border-strong);'"></span>
                                        <span class="w-1.5 h-1.5 rounded-full" :style="item.tingkat === 'lanjut' ? 'background: var(--rs-text);' : 'background: var(--rs-border-strong);'"></span>
                                    </span>
                                    <span x-text="tingkatMap[item.tingkat] || item.tingkat"></span>
                                </span>
                                <span>•</span>
                                <span class="font-mono" x-text="(item.estimasi_baca || 5) + ' mnt baca'"></span>
                            </div>
                        </div>

                        {{-- Judul Materi --}}
                        <h2 class="text-base font-semibold leading-snug mb-2"
                            style="color: var(--rs-text);"
                            x-text="item.judul"></h2>

                        {{-- Ringkasan Materi --}}
                        <p class="text-sm line-clamp-2 leading-relaxed"
                           style="color: var(--rs-text-2);"
                           x-text="item.ringkasan"></p>
                    </div>

                    {{-- Baris Bawah: Chip Standar (CWE/OWASP/MITRE) & Tombol Baca --}}
                    <div class="mt-4 pt-3 flex items-center justify-between gap-2"
                         style="border-top: 1px solid var(--rs-border-subtle);">
                        <div class="flex flex-wrap items-center gap-1.5 min-w-0">
                            <template x-for="ref in (item.referensi_standar || []).slice(0, 3)" :key="ref">
                                <span class="px-2 py-0.5 text-[11px] font-mono rounded"
                                      style="background: var(--rs-surface-3); border: 1px solid var(--rs-border); color: var(--rs-text-2);"
                                      x-text="ref"></span>
                            </template>
                            <template x-if="item.contoh_kode_rentan || item.contoh_kode_aman">
                                <span class="px-2 py-0.5 text-[11px] rounded"
                                      style="background: var(--rs-surface-3); color: var(--rs-text-3);">
                                    Contoh Kode
                                </span>
                            </template>
                        </div>

                        <span class="text-xs font-semibold whitespace-nowrap flex-shrink-0"
                              style="color: var(--rs-text);">
                            Baca materi
                        </span>
                    </div>
                </article>
            </template>
        </div>

        {{-- State Kosong Pencarian --}}
        <div x-show="filteredArticles.length === 0" class="rs-panel p-10 text-center space-y-3">
            <p class="text-sm font-semibold" style="color: var(--rs-text);">Tidak ada materi yang cocok dengan filter Anda</p>
            <p class="text-xs max-w-md mx-auto" style="color: var(--rs-text-3);">
                Coba gunakan kata kunci yang lebih umum atau tanyakan topik tersebut secara langsung kepada AI Assistant RedSim.
            </p>
            <div class="flex items-center justify-center gap-2 pt-1">
                <button type="button" @click="searchQuery = ''; selectedCategory = ''; selectedLevel = ''"
                        class="btn-secondary" style="height: 36px; font-size: 13px;">
                    Tampilkan Semua Materi
                </button>
                <button type="button" @click="askAiAboutTopic(searchQuery || 'keamanan siber')"
                        class="btn-primary" style="height: 36px; font-size: 13px;">
                    Tanya AI Assistant
                </button>
            </div>
        </div>
    </div>

    {{-- ══════════════════════════════════════════════════════════════════════════
         MODE 2: RUANG BACA MATERI (Kolom Baca <= 72ch + Daftar Isi Sticky di Kanan)
         ══════════════════════════════════════════════════════════════════════════ --}}
    <template x-if="activeArticle">
        <div class="space-y-5">

            {{-- Bar Navigasi Atas Ruang Baca --}}
            <div class="flex flex-wrap items-center justify-between gap-3 pb-3"
                 style="border-bottom: 1px solid var(--rs-border-subtle);">
                <button type="button" @click="closeReader()"
                        class="btn-secondary" style="height: 36px; font-size: 13px;">
                    <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.75" d="M10 19l-7-7m0 0l7-7m-7 7h18"/>
                    </svg>
                    Kembali ke Katalog Ensiklopedia
                </button>

                <div class="flex items-center gap-2">
                    <button type="button" @click="askAiAboutTopic(activeArticle.judul)"
                            class="btn-secondary" style="height: 36px; font-size: 12px;">
                        <svg class="w-4 h-4" style="color: var(--rs-text);" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.75" d="M8 10h.01M12 10h.01M16 10h.01M9 16H5a2 2 0 01-2-2V6a2 2 0 012-2h14a2 2 0 012 2v8a2 2 0 01-2 2h-5l-5 5v-5z"/>
                        </svg>
                        Diskusikan Materi Ini dengan AI
                    </button>

                    @auth
                        @if(auth()->user()->tier === 'admin')
                        <a :href="'/admin/ensiklopedia/' + activeArticle.id + '/edit'"
                           class="btn-ghost" style="height: 36px; font-size: 12px;">
                            Edit Materi (Admin)
                        </a>
                        @endif
                    @endauth
                </div>
            </div>

            {{-- Grid 12 Kolom: Kolom Baca Utama (8) + Rail Daftar Isi Sticky (4) --}}
            <div class="grid grid-cols-1 lg:grid-cols-12 gap-6 items-start">

                {{-- ── KOLOM BACA UTAMA (max-width: 72ch sesuai 06-pages-ops-edu-ai.md) ── --}}
                <div class="lg:col-span-8 space-y-6">

                    {{-- Panel Header & Konten Artikel --}}
                    <div class="rs-panel p-6 sm: overflow-hidden">
                        <div class="max-w-[72ch] space-y-6">

                            {{-- Meta Header --}}
                            <div class="space-y-3 pb-5" style="border-bottom: 1px solid var(--rs-border-subtle);">
                                <div class="flex flex-wrap items-center gap-2.5 text-xs">
                                    <span class="px-2.5 py-1 font-medium rounded"
                                          style="background: var(--rs-surface-3); border: 1px solid var(--rs-border); color: var(--rs-text-2);"
                                          x-text="kategoriMap[activeArticle.kategori] || activeArticle.kategori"></span>

                                    <span class="inline-flex items-center gap-1.5 px-2.5 py-1 rounded"
                                          style="background: var(--rs-surface-2); border: 1px solid var(--rs-border-subtle); color: var(--rs-text-2);">
                                        <span class="inline-flex items-center gap-0.5">
                                            <span class="w-1.5 h-1.5 rounded-full" style="background: var(--rs-text);"></span>
                                            <span class="w-1.5 h-1.5 rounded-full" :style="(activeArticle.tingkat === 'menengah' || activeArticle.tingkat === 'lanjut') ? 'background: var(--rs-text);' : 'background: var(--rs-border-strong);'"></span>
                                            <span class="w-1.5 h-1.5 rounded-full" :style="activeArticle.tingkat === 'lanjut' ? 'background: var(--rs-text);' : 'background: var(--rs-border-strong);'"></span>
                                        </span>
                                        <span x-text="'Tingkat ' + (tingkatMap[activeArticle.tingkat] || activeArticle.tingkat)"></span>
                                    </span>

                                    <span class="font-mono" style="color: var(--rs-text-3);"
                                          x-text="'Estimasi baca ' + (activeArticle.estimasi_baca || 5) + ' menit'"></span>
                                </div>

                                <h2 class="text-xl sm:text-2xl font-bold leading-tight"
                                    style="color: var(--rs-text);"
                                    x-text="activeArticle.judul"></h2>

                                <p class="text-sm sm:text-base leading-relaxed"
                                   style="color: var(--rs-text-2);"
                                   x-text="activeArticle.ringkasan"></p>

                                {{-- Chip Referensi Standar --}}
                                <template x-if="(activeArticle.referensi_standar || []).length > 0">
                                    <div class="flex flex-wrap items-center gap-1.5 pt-1">
                                        <span class="text-xs mr-1" style="color: var(--rs-text-3);">Standar terkait:</span>
                                        <template x-for="ref in activeArticle.referensi_standar" :key="ref">
                                            <span class="px-2 py-0.5 text-xs font-mono rounded"
                                                  style="background: var(--rs-surface-3); border: 1px solid var(--rs-border); color: var(--rs-text);"
                                                  x-text="ref"></span>
                                        </template>
                                    </div>
                                </template>
                            </div>

                            {{-- Kotak Poin Kunci (Key Takeaways) --}}
                            <template x-if="(activeArticle.poin_kunci || []).length > 0">
                                <div id="sec-poin-kunci" class="p-4 rounded-lg space-y-2"
                                     style="background: var(--rs-surface-2); border: 1px solid var(--rs-border); border-left: 3px solid var(--rs-border-strong);">
                                    <h3 class="text-xs font-semibold" style="color: var(--rs-text);">Intisari & Poin Kunci</h3>
                                    <ul class="space-y-1.5">
                                        <template x-for="(poin, pIdx) in activeArticle.poin_kunci" :key="pIdx">
                                            <li class="flex items-start gap-2.5 text-sm leading-relaxed" style="color: var(--rs-text-2);">
                                                <span class="w-1.5 h-1.5 rounded-full mt-2 flex-shrink-0" style="background: var(--rs-text);"></span>
                                                <span x-text="poin"></span>
                                            </li>
                                        </template>
                                    </ul>
                                </div>
                            </template>

                            {{-- Bagian-Bagian Penjelasan Mendalam --}}
                            <div class="space-y-6">
                                <template x-for="(sec, sIdx) in parsedSections" :key="sIdx">
                                    <section :id="'sec-content-' + sIdx" class="space-y-2.5 scroll-mt-20">
                                        <h3 x-show="sec.title"
                                            class="text-base sm:text-lg font-semibold pt-2"
                                            style="color: var(--rs-text);"
                                            x-text="sec.title"></h3>
                                        <div class="text-sm sm:text-[15px] leading-relaxed space-y-3"
                                             style="color: var(--rs-text-2);"
                                             x-html="sec.html"></div>
                                    </section>
                                </template>
                            </div>

                            {{-- Perbandingan Kode: Kode Rentan vs Kode Aman --}}
                            <template x-if="activeArticle.contoh_kode_rentan || activeArticle.contoh_kode_aman">
                                <section id="sec-perbandingan-kode" class="space-y-4 pt-4 scroll-mt-20"
                                         style="border-top: 1px solid var(--rs-border-subtle);">
                                    <div class="flex flex-wrap items-center justify-between gap-2">
                                        <div>
                                            <h3 class="text-base sm:text-lg font-semibold" style="color: var(--rs-text);">
                                                Perbandingan Kode: Pola Rentan vs Implementasi Aman
                                            </h3>
                                            <p class="text-xs mt-0.5" style="color: var(--rs-text-3);">
                                                Pelajari perbedaan antara kode yang memiliki celah keamanan dan kode yang telah diamankan
                                            </p>
                                        </div>
                                        <span class="px-2 py-0.5 text-xs font-mono uppercase rounded"
                                              style="background: var(--rs-surface-3); border: 1px solid var(--rs-border); color: var(--rs-text-2);"
                                              x-text="activeArticle.bahasa_kode || 'code'"></span>
                                    </div>

                                    {{-- Blok Kode Rentan --}}
                                    <template x-if="activeArticle.contoh_kode_rentan">
                                        <div class="rounded-lg overflow-hidden" style="background: var(--rs-bg); border: 1px solid color-mix(in srgb, var(--rs-sev-high) 40%, var(--rs-border));">
                                            <div class="px-4 py-2 flex items-center justify-between"
                                                 style="background: var(--rs-sev-high-bg); border-bottom: 1px solid color-mix(in srgb, var(--rs-sev-high) 30%, var(--rs-border));">
                                                <span class="text-xs font-semibold flex items-center gap-1.5" style="color: var(--rs-sev-high);">
                                                    <svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 9v2m0 4h.01m-6.938 4h13.856c1.54 0 2.502-1.667 1.732-3L13.732 4c-.77-1.333-2.694-1.333-3.464 0L3.34 16c-.77 1.333.192 3 1.732 3z"/></svg>
                                                    Pola Rentan / Eksploitasi (Jangan Digunakan di Produksi)
                                                </span>
                                                <button type="button"
                                                        @click="copyCode(activeArticle.contoh_kode_rentan, 'rentan')"
                                                        class="text-xs px-2 py-0.5 rounded cursor-pointer"
                                                        style="background: var(--rs-surface-2); color: var(--rs-text-2); border: 1px solid var(--rs-border);"
                                                        x-text="copiedKey === 'rentan' ? 'Tersalin' : 'Salin'">
                                                </button>
                                            </div>
                                            <pre class="p-4 text-xs font-mono overflow-x-auto leading-relaxed"
                                                 style="color: var(--rs-text); margin: 0;"><code x-text="activeArticle.contoh_kode_rentan"></code></pre>
                                        </div>
                                    </template>

                                    {{-- Blok Kode Aman --}}
                                    <template x-if="activeArticle.contoh_kode_aman">
                                        <div class="rounded-lg overflow-hidden" style="background: var(--rs-bg); border: 1px solid color-mix(in srgb, var(--rs-success) 40%, var(--rs-border));">
                                            <div class="px-4 py-2 flex items-center justify-between"
                                                 style="background: var(--rs-success-bg); border-bottom: 1px solid color-mix(in srgb, var(--rs-success) 30%, var(--rs-border));">
                                                <span class="text-xs font-semibold flex items-center gap-1.5" style="color: var(--rs-success);">
                                                    <svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 12l2 2 4-4m6 2a9 9 0 11-18 0 9 9 0 0118 0z"/></svg>
                                                    Implementasi Aman / Remediasi yang Direkomendasikan
                                                </span>
                                                <button type="button"
                                                        @click="copyCode(activeArticle.contoh_kode_aman, 'aman')"
                                                        class="text-xs px-2 py-0.5 rounded cursor-pointer"
                                                        style="background: var(--rs-surface-2); color: var(--rs-text-2); border: 1px solid var(--rs-border);"
                                                        x-text="copiedKey === 'aman' ? 'Tersalin' : 'Salin'">
                                                </button>
                                            </div>
                                            <pre class="p-4 text-xs font-mono overflow-x-auto leading-relaxed"
                                                 style="color: var(--rs-text); margin: 0;"><code x-text="activeArticle.contoh_kode_aman"></code></pre>
                                        </div>
                                    </template>
                                </section>
                            </template>

                            {{-- Checklist Langkah Mitigasi & Pencegahan --}}
                            <template x-if="(activeArticle.langkah_mitigasi || []).length > 0">
                                <section id="sec-mitigasi" class="space-y-3 pt-4 scroll-mt-20"
                                         style="border-top: 1px solid var(--rs-border-subtle);">
                                    <h3 class="text-base sm:text-lg font-semibold" style="color: var(--rs-text);">
                                        Langkah Mitigasi & Pencegahan
                                    </h3>
                                    <div class="space-y-2.5">
                                        <template x-for="(step, mIdx) in activeArticle.langkah_mitigasi" :key="mIdx">
                                            <div class="p-3.5 rounded-lg flex items-start gap-3"
                                                 style="background: var(--rs-surface-2); border: 1px solid var(--rs-border-subtle);">
                                                <span class="w-6 h-6 rounded-full flex items-center justify-center text-xs font-mono font-semibold flex-shrink-0"
                                                      style="background: var(--rs-surface-3); color: var(--rs-text); border: 1px solid var(--rs-border);"
                                                      x-text="mIdx + 1"></span>
                                                <p class="text-sm leading-relaxed" style="color: var(--rs-text-2);" x-text="step"></p>
                                            </div>
                                        </template>
                                    </div>
                                </section>
                            </template>

                        </div>
                    </div>

                    {{-- Navigasi Artikel Sebelumnya / Selanjutnya --}}
                    <div class="grid grid-cols-1 sm:grid-cols-2 gap-3">
                        <template x-if="prevArticle">
                            <button type="button" @click="openArticle(prevArticle)"
                                    class="rs-panel p-4 text-left transition-colors cursor-pointer"
                                    onmouseover="this.style.background='var(--rs-surface-2)'"
                                    onmouseout="this.style.background='var(--rs-surface-1)'">
                                <span class="text-xs block" style="color: var(--rs-text-3);">Materi Sebelumnya</span>
                                <span class="text-sm font-semibold mt-1 block truncate" style="color: var(--rs-text);" x-text="prevArticle.judul"></span>
                            </button>
                        </template>
                        <template x-if="nextArticle">
                            <button type="button" @click="openArticle(nextArticle)"
                                    class="rs-panel p-4 text-left sm:text-right transition-colors cursor-pointer"
                                    onmouseover="this.style.background='var(--rs-surface-2)'"
                                    onmouseout="this.style.background='var(--rs-surface-1)'">
                                <span class="text-xs block" style="color: var(--rs-text-3);">Materi Selanjutnya</span>
                                <span class="text-sm font-semibold mt-1 block truncate" style="color: var(--rs-text);" x-text="nextArticle.judul"></span>
                            </button>
                        </template>
                    </div>
                </div>

                {{-- ── RAIL KANAN STICKY: Daftar Isi, Sumber RAG & Bantuan AI ── --}}
                <aside class="lg:col-span-4 lg:sticky lg:top-20 space-y-4">

                    {{-- 1. Daftar Isi (Table of Contents) --}}
                    <div class="rs-panel p-5 space-y-3">
                        <h3 class="text-xs font-semibold" style="color: var(--rs-text);">Daftar Isi Materi</h3>
                        <nav class="space-y-1 text-xs">
                            <template x-if="(activeArticle.poin_kunci || []).length > 0">
                                <a href="#sec-poin-kunci"
                                   class="block py-1.5 px-2.5 rounded transition-colors"
                                   style="color: var(--rs-text-2); text-decoration: none;"
                                   onmouseover="this.style.background='var(--rs-surface-2)'; this.style.color='var(--rs-text)'"
                                   onmouseout="this.style.background='transparent'; this.style.color='var(--rs-text-2)'">
                                    Intisari & Poin Kunci
                                </a>
                            </template>
                            <template x-for="(sec, sIdx) in parsedSections" :key="sIdx">
                                <a x-show="sec.title"
                                   :href="'#sec-content-' + sIdx"
                                   class="block py-1.5 px-2.5 rounded transition-colors"
                                   style="color: var(--rs-text-2); text-decoration: none;"
                                   onmouseover="this.style.background='var(--rs-surface-2)'; this.style.color='var(--rs-text)'"
                                   onmouseout="this.style.background='transparent'; this.style.color='var(--rs-text-2)'"
                                   x-text="sec.title"></a>
                            </template>
                            <template x-if="activeArticle.contoh_kode_rentan || activeArticle.contoh_kode_aman">
                                <a href="#sec-perbandingan-kode"
                                   class="block py-1.5 px-2.5 rounded transition-colors"
                                   style="color: var(--rs-text-2); text-decoration: none;"
                                   onmouseover="this.style.background='var(--rs-surface-2)'; this.style.color='var(--rs-text)'"
                                   onmouseout="this.style.background='transparent'; this.style.color='var(--rs-text-2)'">
                                    Perbandingan Kode Rentan vs Aman
                                </a>
                            </template>
                            <template x-if="(activeArticle.langkah_mitigasi || []).length > 0">
                                <a href="#sec-mitigasi"
                                   class="block py-1.5 px-2.5 rounded transition-colors"
                                   style="color: var(--rs-text-2); text-decoration: none;"
                                   onmouseover="this.style.background='var(--rs-surface-2)'; this.style.color='var(--rs-text)'"
                                   onmouseout="this.style.background='transparent'; this.style.color='var(--rs-text-2)'">
                                    Langkah Mitigasi & Pencegahan
                                </a>
                            </template>
                        </nav>
                    </div>

                    {{-- 2. Sumber Rujukan Dataset RAG --}}
                    <template x-if="(activeArticle.rag_sources || []).length > 0">
                        <div class="rs-panel p-5 space-y-2.5">
                            <div class="flex items-center justify-between">
                                <h3 class="text-xs font-semibold" style="color: var(--rs-text);">Rujukan Dataset RAG</h3>
                                <span class="px-1.5 py-0.5 text-[10px] rounded"
                                      style="background: var(--rs-info-bg); color: var(--rs-info);">
                                    Terverifikasi
                                </span>
                            </div>
                            <ul class="space-y-1.5 text-xs" style="color: var(--rs-text-2);">
                                <template x-for="(src, rIdx) in activeArticle.rag_sources" :key="rIdx">
                                    <li class="flex items-start gap-2">
                                        <span class="font-mono text-[11px]" style="color: var(--rs-text-3);" x-text="'[' + (rIdx + 1) + ']'"></span>
                                        <span x-text="src"></span>
                                    </li>
                                </template>
                            </ul>
                        </div>
                    </template>

                    {{-- 3. Tanya AI Assistant & Uji Pemahaman --}}
                    <div class="rs-panel p-5 space-y-3">
                        <h3 class="text-xs font-semibold" style="color: var(--rs-text);">Pendalaman Interaktif</h3>
                        <p class="text-xs leading-relaxed" style="color: var(--rs-text-2);">
                            Ingin bertanya studi kasus spesifik, simulasi payload, atau langkah konfigurasi pada proyek Anda?
                        </p>
                        <button type="button"
                                @click="askAiAboutTopic(activeArticle.judul)"
                                class="btn-primary w-full justify-center" style="height: 36px; font-size: 12px;">
                            Tanya AI Assistant tentang Materi Ini
                        </button>
                        <a href="/edukasi/tantangan"
                           class="btn-secondary w-full justify-center" style="height: 36px; font-size: 12px;">
                            Uji Pemahaman di Tantangan CTF
                        </a>
                    </div>

                    {{-- 4. Materi Terkait --}}
                    <template x-if="relatedArticles.length > 0">
                        <div class="rs-panel p-5 space-y-2.5">
                            <h3 class="text-xs font-semibold" style="color: var(--rs-text);">Materi Terkait Lainnya</h3>
                            <div class="space-y-2">
                                <template x-for="rel in relatedArticles" :key="rel.id">
                                    <button type="button" @click="openArticle(rel)"
                                            class="w-full text-left p-2.5 rounded-lg transition-colors cursor-pointer block"
                                            style="background: var(--rs-surface-2); border: 1px solid var(--rs-border-subtle);"
                                            onmouseover="this.style.borderColor='var(--rs-border-strong)'"
                                            onmouseout="this.style.borderColor='var(--rs-border-subtle)'">
                                        <p class="text-xs font-medium line-clamp-2" style="color: var(--rs-text);" x-text="rel.judul"></p>
                                        <span class="text-[11px] font-mono mt-1 block" style="color: var(--rs-text-3);" x-text="(rel.estimasi_baca || 5) + ' mnt baca'"></span>
                                    </button>
                                </template>
                            </div>
                        </div>
                    </template>

                </aside>
            </div>
        </div>
    </template>

</div>

<script>
function ensiklopediaReader() {
    const allArticles = @json($materiList);
    const initialActive = @json($activeMateri);
    const kategoriMap = @json($kategoriList);
    const tingkatMap = @json($tingkatList);

    return {
        articles: allArticles,
        activeArticle: initialActive,
        kategoriMap: kategoriMap,
        tingkatMap: tingkatMap,
        searchQuery: '',
        selectedCategory: '',
        selectedLevel: '',
        copiedKey: '',

        get filteredArticles() {
            const q = this.searchQuery.trim().toLowerCase();
            return this.articles.filter(item => {
                if (this.selectedCategory && item.kategori !== this.selectedCategory) {
                    return false;
                }
                if (this.selectedLevel && item.tingkat !== this.selectedLevel) {
                    return false;
                }
                if (!q) return true;

                const hayJudul = (item.judul || '').toLowerCase();
                const hayRingkasan = (item.ringkasan || '').toLowerCase();
                const hayKonten = (item.konten_penjelasan || '').toLowerCase();
                const hayRefs = (item.referensi_standar || []).join(' ').toLowerCase();

                return hayJudul.includes(q)
                    || hayRingkasan.includes(q)
                    || hayRefs.includes(q)
                    || hayKonten.includes(q);
            });
        },

        get parsedSections() {
            if (!this.activeArticle || !this.activeArticle.konten_penjelasan) {
                return [];
            }
            const raw = String(this.activeArticle.konten_penjelasan);
            const blocks = raw.split(/\n(?=###\s+)/);

            return blocks.map(block => {
                let title = '';
                let body = block.trim();
                const match = body.match(/^###\s+([^\n]+)\n?([\s\S]*)$/);
                if (match) {
                    title = match[1].trim();
                    body = (match[2] || '').trim();
                }
                return {
                    title: title,
                    html: this.renderSimpleMarkdown(body),
                };
            });
        },

        get relatedArticles() {
            if (!this.activeArticle) return [];
            return this.articles
                .filter(a => a.id !== this.activeArticle.id && a.kategori === this.activeArticle.kategori)
                .slice(0, 3);
        },

        get prevArticle() {
            if (!this.activeArticle) return null;
            const idx = this.articles.findIndex(a => a.id === this.activeArticle.id);
            return idx > 0 ? this.articles[idx - 1] : null;
        },

        get nextArticle() {
            if (!this.activeArticle) return null;
            const idx = this.articles.findIndex(a => a.id === this.activeArticle.id);
            return (idx >= 0 && idx < this.articles.length - 1) ? this.articles[idx + 1] : null;
        },

        countByCategory(key) {
            return this.articles.filter(a => a.kategori === key).length;
        },

        openArticle(item) {
            this.activeArticle = item;
            window.scrollTo({ top: 0, behavior: 'smooth' });
            if (window.history && window.history.pushState) {
                window.history.pushState({ slug: item.slug }, item.judul, '/edukasi/ensiklopedia/' + item.slug);
            }
        },

        closeReader() {
            this.activeArticle = null;
            if (window.history && window.history.pushState) {
                window.history.pushState({}, 'Ensiklopedia Keamanan Siber', '/edukasi/ensiklopedia');
            }
        },

        async copyCode(text, key) {
            try {
                await navigator.clipboard.writeText(text);
                this.copiedKey = key;
                setTimeout(() => { this.copiedKey = ''; }, 1800);
            } catch (e) {}
        },

        askAiAboutTopic(judul) {
            // Build context from active article content
            let contextContent = '';
            if (this.activeArticle) {
                const art = this.activeArticle;
                const lines = [];
                if (art.ringkasan) lines.push('Ringkasan: ' + art.ringkasan);
                if ((art.poin_kunci || []).length > 0) {
                    lines.push('\nPoin Kunci:');
                    art.poin_kunci.forEach((p, i) => lines.push((i + 1) + '. ' + p));
                }
                if ((art.konten_sections || []).length > 0) {
                    art.konten_sections.forEach(s => {
                        if (s.judul) lines.push('\n## ' + s.judul);
                        if (s.isi) lines.push(s.isi.substring(0, 800));
                    });
                }
                if (art.contoh_kode_rentan) lines.push('\nContoh Kode Rentan:\n' + art.contoh_kode_rentan.substring(0, 400));
                if (art.contoh_kode_aman) lines.push('\nContoh Kode Aman:\n' + art.contoh_kode_aman.substring(0, 400));
                if ((art.langkah_mitigasi || []).length > 0) {
                    lines.push('\nLangkah Mitigasi:');
                    art.langkah_mitigasi.forEach((s, i) => lines.push((i + 1) + '. ' + s));
                }
                contextContent = lines.join('\n').substring(0, 3000);
            }

            window.dispatchEvent(new CustomEvent('open-ai-chat', {
                detail: {
                    source: 'encyclopedia',
                    title: judul,
                    content: contextContent
                        ? '=== MATERI ENSIKLOPEDIA: ' + judul + ' ===\n' + contextContent + '\n=== AKHIR MATERI ==='
                        : '',
                    preQuestion: 'Jelaskan lebih dalam dan berikan contoh studi kasus praktis mengenai topik Ensiklopedia: "' + judul + '"'
                }
            }));
        },

        escapeHtml(str) {
            return String(str)
                .replace(/&/g, '&amp;')
                .replace(/</g, '&lt;')
                .replace(/>/g, '&gt;')
                .replace(/"/g, '&quot;');
        },

        formatInline(text) {
            let s = this.escapeHtml(text);
            s = s.replace(/\*\*([^*]+)\*\*/g, '<strong style="color: var(--rs-text); font-weight: 600;">$1</strong>');
            s = s.replace(/\*([^*]+)\*/g, '<em>$1</em>');
            s = s.replace(/`([^`]+)`/g, '<code class="px-1.5 py-0.5 text-xs font-mono rounded" style="background: var(--rs-surface-3); color: var(--rs-text); border: 1px solid var(--rs-border);">$1</code>');
            return s;
        },

        renderSimpleMarkdown(md) {
            if (!md) return '';
            const lines = md.split(/\r?\n/);
            let html = '';
            let inUl = false;
            let inOl = false;

            const closeLists = () => {
                if (inUl) { html += '</ul>'; inUl = false; }
                if (inOl) { html += '</ol>'; inOl = false; }
            };

            for (let rawLine of lines) {
                const line = rawLine.trim();
                if (!line) {
                    closeLists();
                    continue;
                }

                const ulMatch = line.match(/^[-*]\s+(.+)$/);
                if (ulMatch) {
                    if (inOl) { html += '</ol>'; inOl = false; }
                    if (!inUl) { html += '<ul class="list-disc pl-5 space-y-1.5">'; inUl = true; }
                    html += '<li>' + this.formatInline(ulMatch[1]) + '</li>';
                    continue;
                }

                const olMatch = line.match(/^\d+\.\s+(.+)$/);
                if (olMatch) {
                    if (inUl) { html += '</ul>'; inUl = false; }
                    if (!inOl) { html += '<ol class="list-decimal pl-5 space-y-1.5">'; inOl = true; }
                    html += '<li>' + this.formatInline(olMatch[1]) + '</li>';
                    continue;
                }

                closeLists();
                html += '<p>' + this.formatInline(line) + '</p>';
            }

            closeLists();
            return html;
        }
    };
}
</script>
@endsection
