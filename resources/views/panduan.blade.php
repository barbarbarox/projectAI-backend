@extends('layouts.app')

@section('title', 'Panduan — RedSim')
@section('breadcrumb', 'Panduan')

@section('content')
<div
    x-data="panduanDocs()"
    x-init="init()"
    class="panduan-root"
>
    {{-- ── Layout utama: konten + TOC ─────────────────────── --}}
    <div class="panduan-layout">

        {{-- ── TOC mobile (dropdown) ───────────────────────── --}}
        <div class="panduan-toc-mobile" x-data="{ open: false }">
            <button
                @click="open = !open"
                class="panduan-toc-toggle"
                :aria-expanded="open"
                aria-controls="toc-mobile-list"
            >
                <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.6"
                          d="M4 6h16M4 12h16M4 18h16"/>
                </svg>
                <span>Daftar Isi</span>
                <svg class="w-4 h-4 ml-auto transition-transform duration-200" :class="open ? 'rotate-180' : ''"
                     fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.6" d="M19 9l-7 7-7-7"/>
                </svg>
            </button>
            <div id="toc-mobile-list" x-show="open" x-transition x-cloak class="panduan-toc-mobile__list">
                <template x-for="(item, idx) in toc" :key="idx">
                    <a
                        :href="'#' + item.id"
                        @click="open = false; scrollTo(item.id)"
                        class="panduan-toc-mobile__link"
                        :class="{ 'active': activeId === item.id }"
                        x-text="item.label"
                    ></a>
                </template>
            </div>
        </div>

        {{-- ── Konten utama ────────────────────────────────── --}}
        <article class="panduan-content" id="panduan-article">

            {{-- ══════════════════════════════════════════════
                 SECTION 1: Pengantar
            ══════════════════════════════════════════════ --}}
            <section id="pengantar" class="panduan-section">
                <div class="panduan-hero">
                    <div class="panduan-hero__badge">Platform Analisis Keamanan Web</div>
                    <h1 class="panduan-hero__title">RedSim</h1>
                    <p class="panduan-hero__desc">
                        RedSim adalah platform analisis keamanan web berbasis kecerdasan buatan yang menggabungkan
                        tiga lapisan teknologi: <strong>Large Language Model (LLM)</strong> untuk pemahaman konteks,
                        <strong>Dual-RAG</strong> (Retrieval-Augmented Generation) dari dataset CVE/NVD dan CAPEC/CWE,
                        serta <strong>Ensemble Machine Learning</strong> (Random Forest + XGBoost) untuk prediksi
                        tingkat keparahan kerentanan.
                    </p>
                    <div class="panduan-hero__pillars">
                        <div class="panduan-pillar">
                            <div class="panduan-pillar__icon">
                                <svg fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true">
                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.6"
                                          d="M9.75 17L9 20l-1 1h8l-1-1-.75-3M3 13h18M5 17h14a2 2 0 002-2V5a2 2 0 00-2-2H5a2 2 0 00-2 2v10a2 2 0 002 2z"/>
                                </svg>
                            </div>
                            <div class="panduan-pillar__body">
                                <span class="panduan-pillar__name">LLM</span>
                                <span class="panduan-pillar__desc">Analisis konteks & rekomendasi mitigasi</span>
                            </div>
                        </div>
                        <div class="panduan-pillar">
                            <div class="panduan-pillar__icon">
                                <svg fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true">
                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.6"
                                          d="M4 7v10c0 2.21 3.582 4 8 4s8-1.79 8-4V7M4 7c0 2.21 3.582 4 8 4s8-1.79 8-4M4 7c0-2.21 3.582-4 8-4s8 1.79 8 4"/>
                                </svg>
                            </div>
                            <div class="panduan-pillar__body">
                                <span class="panduan-pillar__name">Dual-RAG</span>
                                <span class="panduan-pillar__desc">Knowledge base NVD CVE, CAPEC, CWE</span>
                            </div>
                        </div>
                        <div class="panduan-pillar">
                            <div class="panduan-pillar__icon">
                                <svg fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true">
                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.6"
                                          d="M9 3H5a2 2 0 00-2 2v4m6-6h10a2 2 0 012 2v4M9 3v18m0 0h10a2 2 0 002-2V9M9 21H5a2 2 0 01-2-2V9m0 0h18"/>
                                </svg>
                            </div>
                            <div class="panduan-pillar__body">
                                <span class="panduan-pillar__name">Ensemble ML</span>
                                <span class="panduan-pillar__desc">RF + XGBoost, 150.444 sampel NVD</span>
                            </div>
                        </div>
                    </div>
                </div>
            </section>

            {{-- ══════════════════════════════════════════════
                 SECTION 2: Konfigurasi Awal
            ══════════════════════════════════════════════ --}}
            <section id="konfigurasi-awal" class="panduan-section">
                <h2 class="panduan-h2">Konfigurasi Awal</h2>
                <p class="panduan-lead">
                    Langkah pertama setelah login adalah mengonfigurasi model AI yang digunakan RedSim.
                    Tanpa model AI yang terhubung, fitur analisis LLM tidak akan berfungsi.
                </p>

                <div class="panduan-callout panduan-callout--red">
                    <svg class="w-4 h-4 shrink-0 mt-0.5" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.6"
                              d="M13 16h-1v-4h-1m1-4h.01M21 12a9 9 0 11-18 0 9 9 0 0118 0z"/>
                    </svg>
                    <div>
                        <strong>Wajib dilakukan sebelum analisis pertama.</strong>
                        Buka <a href="{{ route('profile.ai') }}" class="panduan-link">Model AI</a> dari sidebar
                        (AI Tools &rsaquo; Model AI) untuk menghubungkan akun AI Anda.
                    </div>
                </div>

                <h3 class="panduan-h3" id="oauth-google">Rekomendasi: OAuth Google (Gemini)</h3>
                <p>Cara termudah dan gratis untuk mulai menggunakan RedSim adalah menghubungkan akun Google Anda.
                Ini memberikan akses ke model Gemini tanpa perlu membuat API key manual.</p>

                <ol class="panduan-steps">
                    <li>
                        <span class="panduan-steps__num">1</span>
                        <div>
                            Buka halaman <a href="{{ route('profile.ai') }}" class="panduan-link">Model AI</a>
                            dari menu sidebar kiri.
                        </div>
                    </li>
                    <li>
                        <span class="panduan-steps__num">2</span>
                        <div>
                            Klik tombol <strong>Hubungkan dengan Google</strong>. Anda akan diarahkan ke
                            halaman persetujuan OAuth Google.
                        </div>
                    </li>
                    <li>
                        <span class="panduan-steps__num">3</span>
                        <div>
                            Pilih akun Google Anda dan izinkan akses. Setelah berhasil, Anda akan diarahkan
                            kembali ke RedSim dan model Gemini siap digunakan.
                        </div>
                    </li>
                    <li>
                        <span class="panduan-steps__num">4</span>
                        <div>
                            Verifikasi koneksi dengan menekan tombol <strong>Uji Koneksi</strong>.
                            Status harus berubah menjadi <span style="color:var(--rs-success);">Terhubung</span>.
                        </div>
                    </li>
                </ol>

                <h3 class="panduan-h3">Alternatif: API Key Manual</h3>
                <p>Jika Anda ingin menggunakan provider lain atau memasukkan key secara manual:</p>

                <div class="panduan-table-wrap">
                    <table class="panduan-table">
                        <thead>
                            <tr>
                                <th>Provider</th>
                                <th>Cara terhubung</th>
                                <th>Catatan</th>
                            </tr>
                        </thead>
                        <tbody>
                            <tr>
                                <td><strong>Google Gemini</strong></td>
                                <td>OAuth Google <em>atau</em> API key dari Google AI Studio</td>
                                <td>Direkomendasikan — gratis via OAuth</td>
                            </tr>
                            <tr>
                                <td><strong>OpenAI</strong></td>
                                <td>OAuth OpenAI <em>atau</em> API key</td>
                                <td>GPT-4o, GPT-4o-mini</td>
                            </tr>
                            <tr>
                                <td><strong>NVIDIA NIM</strong></td>
                                <td>API key dari build.nvidia.com</td>
                                <td>Llama 3.1, Mistral (tersedia gratis dengan kuota)</td>
                            </tr>
                        </tbody>
                    </table>
                </div>

                <div class="panduan-callout panduan-callout--neutral">
                    <svg class="w-4 h-4 shrink-0 mt-0.5" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.6"
                              d="M9.663 17h4.673M12 3v1m6.364 1.636l-.707.707M21 12h-1M4 12H3m3.343-5.657l-.707-.707m2.828 9.9a5 5 0 117.072 0l-.548.547A3.374 3.374 0 0014 18.469V19a2 2 0 11-4 0v-.531c0-.895-.356-1.754-.988-2.386l-.548-.547z"/>
                    </svg>
                    <div>
                        RedSim menyimpan kredensial Anda secara terenkripsi. API key tidak pernah dikirimkan
                        ke server pihak ketiga selain provider AI yang bersangkutan.
                    </div>
                </div>
            </section>

            {{-- ══════════════════════════════════════════════
                 SECTION 3: Fitur — Pemindai URL
            ══════════════════════════════════════════════ --}}
            <section id="pemindai-url" class="panduan-section">
                <h2 class="panduan-h2">Pemindai URL</h2>
                <p class="panduan-lead">
                    Fitur utama RedSim. Melakukan analisis keamanan mendalam terhadap sebuah URL
                    melalui pipeline enam tahap yang dikombinasikan dengan analisis LLM + RAG.
                </p>

                <h3 class="panduan-h3">Pipeline 6 Tahap</h3>
                <div class="panduan-pipeline">
                    @php
                    $stages = [
                        ['num'=>'1','name'=>'Rekon','desc'=>'Pengumpulan informasi awal: DNS lookup, Whois, header HTTP, teknologi yang terdeteksi.'],
                        ['num'=>'2','name'=>'Fingerprint','desc'=>'Identifikasi CMS, framework, server web, versi software, dan komponen yang terpasang.'],
                        ['num'=>'3','name'=>'Keamanan','desc'=>'Pemeriksaan header keamanan (CSP, HSTS, X-Frame-Options), cookie flags, dan konfigurasi server.'],
                        ['num'=>'4','name'=>'SSL/TLS','desc'=>'Validasi sertifikat, versi protokol, cipher suite, dan tanggal kedaluwarsa.'],
                        ['num'=>'5','name'=>'Threat Intel','desc'=>'Pengecekan reputasi IP/domain terhadap daftar ancaman yang diketahui.'],
                        ['num'=>'6','name'=>'AI + RAG','desc'=>'Analisis kontekstual oleh LLM yang diperkaya data CVE/NVD dan CAPEC/CWE dari knowledge base.'],
                    ];
                    @endphp
                    @foreach($stages as $s)
                    <div class="panduan-pipeline__step">
                        <div class="panduan-pipeline__num">{{ $s['num'] }}</div>
                        <div class="panduan-pipeline__body">
                            <strong>{{ $s['name'] }}</strong>
                            <span>{{ $s['desc'] }}</span>
                        </div>
                    </div>
                    @endforeach
                </div>

                <h3 class="panduan-h3">Mode Analisis</h3>
                <div class="panduan-mode-grid">
                    <div class="panduan-mode-card panduan-mode-card--active">
                        <div class="panduan-mode-card__header">
                            <span class="panduan-mode-card__title">LLM + RAG</span>
                            <span class="panduan-tag panduan-tag--red">Direkomendasikan</span>
                        </div>
                        <p class="panduan-mode-card__desc">
                            Analisis LLM diperkaya dengan konteks dari knowledge base CVE/NVD dan CAPEC/CWE.
                            Menghasilkan rekomendasi yang lebih spesifik dan akurat terhadap kerentanan yang terdeteksi.
                        </p>
                    </div>
                    <div class="panduan-mode-card">
                        <div class="panduan-mode-card__header">
                            <span class="panduan-mode-card__title">LLM Only</span>
                        </div>
                        <p class="panduan-mode-card__desc">
                            Analisis murni dari model bahasa tanpa konteks tambahan. Lebih cepat, cocok untuk
                            pemindaian awal atau ketika target tidak memiliki CVE yang diketahui.
                        </p>
                    </div>
                </div>

                <h3 class="panduan-h3">Cara Penggunaan</h3>
                <ol class="panduan-steps">
                    <li><span class="panduan-steps__num">1</span><div>Buka <a href="{{ route('analisis.url') }}" class="panduan-link">Pemindai URL</a> dari sidebar.</div></li>
                    <li><span class="panduan-steps__num">2</span><div>Masukkan URL target (contoh: <code class="panduan-code">https://example.com</code>).</div></li>
                    <li><span class="panduan-steps__num">3</span><div>Pilih mode analisis: <em>LLM + RAG</em> atau <em>LLM Only</em>.</div></li>
                    <li><span class="panduan-steps__num">4</span><div>Centang kotak persetujuan bahwa Anda memiliki izin untuk memindai target tersebut.</div></li>
                    <li><span class="panduan-steps__num">5</span><div>Klik <strong>Mulai Pemindaian</strong>. Proses berlangsung di background — Anda bisa menutup halaman.</div></li>
                    <li><span class="panduan-steps__num">6</span><div>Hasil tersedia di <a href="{{ route('laporan.index') }}" class="panduan-link">Riwayat Scan</a> saat selesai.</div></li>
                </ol>
            </section>

            {{-- ══════════════════════════════════════════════
                 SECTION 4: Analisis Kode
            ══════════════════════════════════════════════ --}}
            <section id="analisis-kode" class="panduan-section">
                <h2 class="panduan-h2">Analisis Kode</h2>
                <p class="panduan-lead">
                    Periksa file kode sumber untuk menemukan kerentanan keamanan (SAST — Static Application
                    Security Testing) menggunakan LLM yang diperkaya RAG.
                </p>

                <div class="panduan-info-grid">
                    <div class="panduan-info-block">
                        <h4 class="panduan-info-block__title">Bahasa yang Didukung</h4>
                        <ul class="panduan-list">
                            <li>PHP</li>
                            <li>JavaScript / TypeScript</li>
                            <li>Python</li>
                            <li>HTML (dengan skrip inline)</li>
                        </ul>
                    </div>
                    <div class="panduan-info-block">
                        <h4 class="panduan-info-block__title">Cara Input Kode</h4>
                        <ul class="panduan-list">
                            <li>Unggah file langsung</li>
                            <li>Tempel (paste) teks kode</li>
                        </ul>
                    </div>
                    <div class="panduan-info-block">
                        <h4 class="panduan-info-block__title">Yang Diperiksa</h4>
                        <ul class="panduan-list">
                            <li>Injeksi SQL, XSS, CSRF</li>
                            <li>Hardcoded credential</li>
                            <li>Fungsi berbahaya</li>
                            <li>Kerentanan logika</li>
                        </ul>
                    </div>
                </div>

                <div class="panduan-callout panduan-callout--neutral">
                    <svg class="w-4 h-4 shrink-0 mt-0.5" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.6"
                              d="M12 9v2m0 4h.01m-6.938 4h13.856c1.54 0 2.502-1.667 1.732-3L13.732 4c-.77-1.333-2.694-1.333-3.464 0L3.34 16c-.77 1.333.192 3 1.732 3z"/>
                    </svg>
                    <div>
                        <strong>Privasi:</strong> Kode yang Anda unggah dikirimkan ke provider AI yang Anda
                        konfigurasi (Google, OpenAI, dll.). Jangan unggah kode yang mengandung credential
                        produksi atau data sensitif pengguna.
                    </div>
                </div>
            </section>

            {{-- ══════════════════════════════════════════════
                 SECTION 5: CVE Intelligence
            ══════════════════════════════════════════════ --}}
            <section id="cve-intelligence" class="panduan-section">
                <h2 class="panduan-h2">CVE Intelligence</h2>
                <p class="panduan-lead">
                    Cari dan analisis kerentanan dari database NVD (National Vulnerability Database) secara
                    langsung, dilengkapi prediksi tingkat keparahan dari Ensemble ML RedSim.
                </p>

                <h3 class="panduan-h3">Cara Pencarian</h3>
                <div class="panduan-mode-grid">
                    <div class="panduan-mode-card">
                        <div class="panduan-mode-card__header">
                            <span class="panduan-mode-card__title">Cari via CVE ID</span>
                        </div>
                        <p class="panduan-mode-card__desc">
                            Masukkan ID CVE secara langsung, misalnya <code class="panduan-code">CVE-2024-1234</code>.
                            Data ditarik langsung dari NVD secara real-time.
                        </p>
                    </div>
                    <div class="panduan-mode-card">
                        <div class="panduan-mode-card__header">
                            <span class="panduan-mode-card__title">Cari Manual</span>
                        </div>
                        <p class="panduan-mode-card__desc">
                            Deskripsikan kerentanan secara bebas menggunakan bahasa alami. RedSim akan
                            mencari entri CVE yang relevan dari knowledge base.
                        </p>
                    </div>
                </div>

                <h3 class="panduan-h3">Ensemble ML — Prediksi Severity</h3>
                <p>
                    Setelah CVE ditemukan, sistem Ensemble ML RedSim memberikan prediksi independent terhadap
                    tingkat keparahan berdasarkan karakteristik teknis CVE tersebut.
                </p>
                <div class="panduan-ml-info">
                    <div class="panduan-ml-row">
                        <span class="panduan-ml-label">Random Forest</span>
                        <div class="panduan-ml-bar-wrap">
                            <div class="panduan-ml-bar" style="width:40%"></div>
                        </div>
                        <span class="panduan-ml-weight">Bobot 40%</span>
                        <span class="panduan-ml-score">F1 0.9320</span>
                    </div>
                    <div class="panduan-ml-row">
                        <span class="panduan-ml-label">XGBoost</span>
                        <div class="panduan-ml-bar-wrap">
                            <div class="panduan-ml-bar panduan-ml-bar--xgb" style="width:60%"></div>
                        </div>
                        <span class="panduan-ml-weight">Bobot 60%</span>
                        <span class="panduan-ml-score" style="color:var(--rs-success);">F1 0.9595</span>
                    </div>
                    <p class="panduan-ml-note">
                        Metode: Soft Voting &mdash; probabilitas dari kedua model dijumlahkan berbobot,
                        kelas dengan probabilitas tertinggi dipilih sebagai prediksi akhir.
                    </p>
                </div>

                <div class="panduan-callout panduan-callout--neutral">
                    <svg class="w-4 h-4 shrink-0 mt-0.5" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.6"
                              d="M13 16h-1v-4h-1m1-4h.01M21 12a9 9 0 11-18 0 9 9 0 0118 0z"/>
                    </svg>
                    <div>
                        Jika muncul banner <em>"ML Service Offline"</em>, klik <strong>Cek Ulang</strong>
                        atau jalankan <code class="panduan-code">bash ml_service/run.sh</code> di terminal
                        dari direktori backend. ML service berjalan di port 5001.
                    </div>
                </div>
            </section>

            {{-- ══════════════════════════════════════════════
                 SECTION 6: Threat Hunt (ASM)
            ══════════════════════════════════════════════ --}}
            <section id="threat-hunt" class="panduan-section">
                <h2 class="panduan-h2">Threat Hunt (ASM)</h2>
                <p class="panduan-lead">
                    Attack Surface Management berbasis CVE. Lacak apakah aset-aset Anda berpotensi terdampak
                    kerentanan yang diketahui berdasarkan teknologi yang terdeteksi.
                </p>
                <ul class="panduan-list panduan-list--spaced">
                    <li>Hubungkan Grup Aset ke daftar CVE yang relevan.</li>
                    <li>Pantau status exposure aset dari waktu ke waktu.</li>
                    <li>Prioritaskan remediasi berdasarkan severity prediksi ML.</li>
                    <li>Ekspor laporan threat hunt ke PDF.</li>
                </ul>
            </section>

            {{-- ══════════════════════════════════════════════
                 SECTION 7: Grup Aset (ASM)
            ══════════════════════════════════════════════ --}}
            <section id="grup-aset" class="panduan-section">
                <h2 class="panduan-h2">Grup Aset</h2>
                <p class="panduan-lead">
                    Kelompokkan URL/domain yang Anda kelola ke dalam grup untuk memudahkan pemantauan dan
                    pelaporan. Setiap grup memiliki skor keamanan agregat.
                </p>
                <ul class="panduan-list panduan-list--spaced">
                    <li>Buat grup (mis. "Aplikasi Produksi", "Staging", "Klien A").</li>
                    <li>Tambahkan beberapa target ke satu grup.</li>
                    <li>Pantau skor keamanan rata-rata per grup.</li>
                    <li>Jalankan Threat Hunt terhadap seluruh grup sekaligus.</li>
                </ul>
            </section>

            {{-- ══════════════════════════════════════════════
                 SECTION 8: Riwayat Scan
            ══════════════════════════════════════════════ --}}
            <section id="riwayat-scan" class="panduan-section">
                <h2 class="panduan-h2">Riwayat Scan</h2>
                <p class="panduan-lead">
                    Log semua pemindaian yang pernah dilakukan, lengkap dengan status, hasil, dan metadata
                    eksperimen (jumlah chunk RAG, similarity score).
                </p>
                <div class="panduan-info-grid">
                    <div class="panduan-info-block">
                        <h4 class="panduan-info-block__title">Status Scan</h4>
                        <ul class="panduan-list">
                            <li><span style="color:var(--rs-sev-low);">Selesai</span> — analisis berhasil</li>
                            <li><span style="color:var(--rs-text-2);">Menunggu</span> — antri di queue</li>
                            <li><span style="color:var(--rs-sev-medium);">Diproses</span> — sedang berjalan</li>
                            <li><span style="color:var(--rs-sev-critical);">Gagal</span> — terjadi error</li>
                        </ul>
                    </div>
                    <div class="panduan-info-block">
                        <h4 class="panduan-info-block__title">Yang Tersedia</h4>
                        <ul class="panduan-list">
                            <li>Filter berdasarkan status, tipe, tanggal</li>
                            <li>Unduh laporan PDF per scan</li>
                            <li>Bandingkan dua scan (diff)</li>
                            <li>Lihat metadata eksperimen RAG</li>
                        </ul>
                    </div>
                </div>
            </section>

            {{-- ══════════════════════════════════════════════
                 SECTION 9: Hub Temuan
            ══════════════════════════════════════════════ --}}
            <section id="hub-temuan" class="panduan-section">
                <h2 class="panduan-h2">Hub Temuan</h2>
                <p class="panduan-lead">
                    Agregasi semua kerentanan yang ditemukan dari seluruh scan ke dalam satu tampilan terpusat.
                    Filter, urutkan, dan kelola status remediasi.
                </p>
                <ul class="panduan-list panduan-list--spaced">
                    <li>Lihat semua temuan lintas scan dan target dalam satu halaman.</li>
                    <li>Filter berdasarkan severity (Critical, High, Medium, Low, Info).</li>
                    <li>Tandai temuan sebagai "Sedang diperbaiki" atau "Selesai".</li>
                    <li>Hubungkan temuan ke insiden yang ada.</li>
                </ul>
            </section>

            {{-- ══════════════════════════════════════════════
                 SECTION 10: Insiden & Respons (SOC)
            ══════════════════════════════════════════════ --}}
            <section id="insiden" class="panduan-section">
                <h2 class="panduan-h2">Insiden &amp; Respons</h2>
                <p class="panduan-lead">
                    Modul SOC (Security Operations Center) untuk mengelola insiden keamanan dari deteksi
                    hingga resolusi.
                </p>
                <ul class="panduan-list panduan-list--spaced">
                    <li>Buat insiden secara manual atau dari temuan yang ada.</li>
                    <li>Lacak status insiden: Baru, Investigasi, Mitigasi, Selesai.</li>
                    <li>Tambahkan catatan, timeline, dan langkah respons.</li>
                    <li>Hubungkan insiden ke scan dan temuan yang relevan.</li>
                </ul>
            </section>

            {{-- ══════════════════════════════════════════════
                 SECTION 11: Red Team Lab
            ══════════════════════════════════════════════ --}}
            <section id="red-team-lab" class="panduan-section">
                <h2 class="panduan-h2">Red Team Lab</h2>
                <p class="panduan-lead">
                    Lingkungan latihan untuk simulasi skenario serangan dan pengujian kemampuan deteksi.
                    Dirancang untuk pelajar, mahasiswa, dan pentester.
                </p>
                <div class="panduan-callout panduan-callout--neutral">
                    <svg class="w-4 h-4 shrink-0 mt-0.5" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.6"
                              d="M12 9v2m0 4h.01m-6.938 4h13.856c1.54 0 2.502-1.667 1.732-3L13.732 4c-.77-1.333-2.694-1.333-3.464 0L3.34 16c-.77 1.333.192 3 1.732 3z"/>
                    </svg>
                    <div>
                        Hanya gunakan Red Team Lab terhadap sistem yang Anda miliki atau memiliki izin tertulis
                        untuk diuji. Penyalahgunaan dapat melanggar hukum.
                    </div>
                </div>
            </section>

            {{-- ══════════════════════════════════════════════
                 SECTION 12: Monitor Aktif
            ══════════════════════════════════════════════ --}}
            <section id="monitor-aktif" class="panduan-section">
                <h2 class="panduan-h2">Monitor Aktif</h2>
                <p class="panduan-lead">
                    Pantau ketersediaan dan perubahan pada website secara berkala tanpa harus memindai manual
                    setiap saat.
                </p>
                <ul class="panduan-list panduan-list--spaced">
                    <li>Tambahkan URL untuk dipantau secara otomatis.</li>
                    <li>Terima notifikasi jika website tidak dapat diakses.</li>
                    <li>Deteksi perubahan halaman (defacement detection).</li>
                    <li>Jeda atau hentikan monitoring kapan saja.</li>
                    <li>Lihat riwayat status per monitor.</li>
                </ul>
            </section>

            {{-- ══════════════════════════════════════════════
                 SECTION 13: Alert Integritas
            ══════════════════════════════════════════════ --}}
            <section id="alert-integritas" class="panduan-section">
                <h2 class="panduan-h2">Alert Integritas</h2>
                <p class="panduan-lead">
                    Peringatan otomatis saat sistem mendeteksi perubahan yang mencurigakan pada konten
                    website yang dipantau.
                </p>
                <ul class="panduan-list panduan-list--spaced">
                    <li>Lihat semua alert yang belum ditindaklanjuti.</li>
                    <li>Acknowledge alert untuk menandai sudah diketahui.</li>
                    <li>Bandingkan konten sebelum dan sesudah perubahan.</li>
                    <li>Hubungkan alert ke insiden keamanan.</li>
                </ul>
            </section>

            {{-- ══════════════════════════════════════════════
                 SECTION 14: Hub Edukasi & Leaderboard
            ══════════════════════════════════════════════ --}}
            <section id="edukasi" class="panduan-section">
                <h2 class="panduan-h2">Hub Edukasi &amp; Leaderboard</h2>
                <p class="panduan-lead">
                    Platform pembelajaran keamanan siber terintegrasi dengan sistem poin dan peringkat untuk
                    mendorong keterlibatan aktif.
                </p>
                <div class="panduan-info-grid">
                    <div class="panduan-info-block">
                        <h4 class="panduan-info-block__title">Hub Edukasi</h4>
                        <ul class="panduan-list">
                            <li>Materi dan artikel keamanan</li>
                            <li>Soal latihan interaktif</li>
                            <li>Poin per soal yang dijawab benar</li>
                            <li>Riwayat jawaban</li>
                        </ul>
                    </div>
                    <div class="panduan-info-block">
                        <h4 class="panduan-info-block__title">Leaderboard</h4>
                        <ul class="panduan-list">
                            <li>Peringkat seluruh pengguna</li>
                            <li>Total poin edukasi</li>
                            <li>Posisi Anda saat ini</li>
                        </ul>
                    </div>
                </div>
            </section>

            {{-- ══════════════════════════════════════════════
                 SECTION 15: Model AI
            ══════════════════════════════════════════════ --}}
            <section id="model-ai" class="panduan-section">
                <h2 class="panduan-h2">Model AI</h2>
                <p class="panduan-lead">
                    Kelola konfigurasi model AI yang digunakan RedSim. Anda dapat mengganti provider,
                    menghubungkan akun baru, atau mencabut akses kapan saja.
                </p>
                <ul class="panduan-list panduan-list--spaced">
                    <li>Hubungkan atau putuskan koneksi OAuth Google / OpenAI.</li>
                    <li>Tambah, ubah, atau hapus API key manual.</li>
                    <li>Pilih model default yang digunakan untuk semua analisis.</li>
                    <li>Uji koneksi model sebelum mulai memindai.</li>
                </ul>
                <div class="panduan-callout panduan-callout--red">
                    <svg class="w-4 h-4 shrink-0 mt-0.5" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.6"
                              d="M13 16h-1v-4h-1m1-4h.01M21 12a9 9 0 11-18 0 9 9 0 0118 0z"/>
                    </svg>
                    <div>
                        Jika tidak ada model AI yang terhubung, semua fitur analisis (Pemindai URL, Analisis Kode)
                        tidak akan dapat memproses permintaan.
                    </div>
                </div>
            </section>

            {{-- ══════════════════════════════════════════════
                 SECTION 16: Cara Membaca Hasil
            ══════════════════════════════════════════════ --}}
            <section id="membaca-hasil" class="panduan-section">
                <h2 class="panduan-h2">Cara Membaca Hasil Analisis</h2>

                <h3 class="panduan-h3">Skor Keamanan (0&ndash;100)</h3>
                <p>Setiap scan menghasilkan skor keamanan keseluruhan. Semakin tinggi skor, semakin baik postur keamanan target.</p>
                <div class="panduan-score-legend">
                    <div class="panduan-score-row">
                        <div class="panduan-score-bar" style="width:90%;background:var(--rs-success);"></div>
                        <span>90&ndash;100 &mdash; Sangat baik</span>
                    </div>
                    <div class="panduan-score-row">
                        <div class="panduan-score-bar" style="width:75%;background:var(--rs-sev-low);"></div>
                        <span>75&ndash;89 &mdash; Baik, perhatian minor</span>
                    </div>
                    <div class="panduan-score-row">
                        <div class="panduan-score-bar" style="width:50%;background:var(--rs-sev-medium);"></div>
                        <span>50&ndash;74 &mdash; Perlu perbaikan</span>
                    </div>
                    <div class="panduan-score-row">
                        <div class="panduan-score-bar" style="width:30%;background:var(--rs-sev-high);"></div>
                        <span>25&ndash;49 &mdash; Risiko tinggi</span>
                    </div>
                    <div class="panduan-score-row">
                        <div class="panduan-score-bar" style="width:15%;background:var(--rs-sev-critical);"></div>
                        <span>0&ndash;24 &mdash; Kritis, tindakan segera</span>
                    </div>
                </div>

                <h3 class="panduan-h3">Level Severity Temuan</h3>
                <div class="panduan-table-wrap">
                    <table class="panduan-table">
                        <thead>
                            <tr><th>Level</th><th>Arti</th><th>Contoh</th></tr>
                        </thead>
                        <tbody>
                            <tr>
                                <td><span class="panduan-sev panduan-sev--critical">Critical</span></td>
                                <td>Eksploitasi langsung, dampak sistemik</td>
                                <td>RCE, SQL Injection tanpa proteksi</td>
                            </tr>
                            <tr>
                                <td><span class="panduan-sev panduan-sev--high">High</span></td>
                                <td>Risiko serius, mudah dieksploitasi</td>
                                <td>XSS tersimpan, SSRF</td>
                            </tr>
                            <tr>
                                <td><span class="panduan-sev panduan-sev--medium">Medium</span></td>
                                <td>Risiko sedang, butuh kondisi tertentu</td>
                                <td>CSRF, header keamanan hilang</td>
                            </tr>
                            <tr>
                                <td><span class="panduan-sev panduan-sev--low">Low</span></td>
                                <td>Risiko rendah, perlu diperhatikan</td>
                                <td>Cookie tanpa HttpOnly, versi terekspos</td>
                            </tr>
                            <tr>
                                <td><span class="panduan-sev panduan-sev--info">Info</span></td>
                                <td>Informasi, bukan kerentanan langsung</td>
                                <td>Teknologi yang terdeteksi, metadata</td>
                            </tr>
                        </tbody>
                    </table>
                </div>

                <div class="panduan-callout panduan-callout--neutral" style="margin-top:1rem;">
                    <svg class="w-4 h-4 shrink-0 mt-0.5" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.6"
                              d="M13 16h-1v-4h-1m1-4h.01M21 12a9 9 0 11-18 0 9 9 0 0118 0z"/>
                    </svg>
                    <div>
                        Level severity selalu ditampilkan bersama label teks, bukan hanya warna, untuk
                        mendukung aksesibilitas dan pengguna dengan buta warna.
                    </div>
                </div>
            </section>

            {{-- ══════════════════════════════════════════════
                 SECTION 17: FAQ
            ══════════════════════════════════════════════ --}}
            <section id="faq" class="panduan-section">
                <h2 class="panduan-h2">Pertanyaan Umum</h2>

                <div class="panduan-faq" x-data="{ open: null }">
                    @php
                    $faqs = [
                        [
                            'q' => 'Apakah pemindaian aman dan legal?',
                            'a' => 'RedSim hanya boleh digunakan untuk memindai sistem yang Anda miliki atau memiliki izin tertulis untuk diuji. Memindai sistem milik orang lain tanpa izin adalah tindakan ilegal dan melanggar ketentuan penggunaan.',
                        ],
                        [
                            'q' => 'Berapa lama proses pemindaian URL?',
                            'a' => 'Rata-rata antara 1 hingga 5 menit tergantung kompleksitas target dan kecepatan respons server. Proses berjalan di background — Anda bisa menutup halaman dan kembali nanti.',
                        ],
                        [
                            'q' => 'Kenapa hasil analisis berbeda antara scan pertama dan kedua pada URL yang sama?',
                            'a' => 'Model LLM bersifat probabilistik — dapat menghasilkan variasi kecil pada output. Gunakan mode LLM+RAG untuk hasil yang lebih konsisten karena RAG menyediakan konteks yang deterministik dari knowledge base.',
                        ],
                        [
                            'q' => 'Apakah data saya disimpan di server RedSim?',
                            'a' => 'Hasil scan dan metadata disimpan di database untuk keperluan riwayat dan laporan. Konten kode yang dianalisis dikirim ke provider AI (Google, OpenAI, dll.) sesuai kebijakan privasi masing-masing.',
                        ],
                        [
                            'q' => 'ML Service menampilkan "Offline" — apa yang harus dilakukan?',
                            'a' => 'Jalankan ML service secara manual dengan perintah bash ml_service/run.sh dari direktori backend. Service berjalan di port 5001. Setelah dijalankan, klik "Cek Ulang" pada banner atau tunggu auto-refresh setiap 10 detik.',
                        ],
                        [
                            'q' => 'Bagaimana cara mendapatkan lebih banyak kuota scan harian?',
                            'a' => 'Kuota scan harian ditentukan oleh tier akun Anda. Hubungi administrator untuk peningkatan kuota.',
                        ],
                        [
                            'q' => 'Apa perbedaan RAG dan LLM-only?',
                            'a' => 'Mode LLM+RAG mengambil konteks relevan dari knowledge base (CVE/NVD, CAPEC, CWE) sebelum menganalisis, sehingga hasilnya lebih spesifik dan faktual. Mode LLM-only bergantung sepenuhnya pada pengetahuan model — lebih cepat tapi kurang presisi untuk kerentanan spesifik.',
                        ],
                    ];
                    @endphp

                    @foreach($faqs as $i => $faq)
                    <div class="panduan-faq__item" :class="{ 'active': open === {{ $i }} }">
                        <button
                            class="panduan-faq__q"
                            @click="open = open === {{ $i }} ? null : {{ $i }}"
                            :aria-expanded="open === {{ $i }}"
                        >
                            <span>{{ $faq['q'] }}</span>
                            <svg class="w-4 h-4 shrink-0 transition-transform duration-200"
                                 :class="open === {{ $i }} ? 'rotate-180' : ''"
                                 fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.6" d="M19 9l-7 7-7-7"/>
                            </svg>
                        </button>
                        <div
                            class="panduan-faq__a"
                            x-show="open === {{ $i }}"
                            x-transition:enter="transition ease-out duration-150"
                            x-transition:enter-start="opacity-0 -translate-y-1"
                            x-transition:enter-end="opacity-100 translate-y-0"
                            x-cloak
                        >
                            <p>{{ $faq['a'] }}</p>
                        </div>
                    </div>
                    @endforeach
                </div>
            </section>

            {{-- ── Footer nav (prev/next) ───────────────────── --}}
            <div class="panduan-footnav">
                @auth
                <a href="{{ route('dashboard') }}" class="panduan-footnav__link">
                    <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.6" d="M15 19l-7-7 7-7"/>
                    </svg>
                    Ke Dashboard
                </a>
                <a href="{{ route('profile.ai') }}" class="panduan-footnav__link panduan-footnav__link--right">
                    Konfigurasi Model AI
                    <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.6" d="M9 5l7 7-7 7"/>
                    </svg>
                </a>
                @else
                <a href="{{ route('beranda') }}" class="panduan-footnav__link">
                    <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.6" d="M15 19l-7-7 7-7"/>
                    </svg>
                    Kembali ke Beranda
                </a>
                <a href="{{ route('daftar') }}" class="panduan-footnav__link panduan-footnav__link--right">
                    Daftar &amp; Mulai Analisis
                    <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.6" d="M9 5l7 7-7 7"/>
                    </svg>
                </a>
                @endauth
            </div>

        </article>

        {{-- ── TOC desktop (sticky kanan) ──────────────────── --}}
        <aside class="panduan-toc-desktop" aria-label="Daftar isi">
            <p class="panduan-toc-desktop__title">Di halaman ini</p>
            <nav>
                <template x-for="(item, idx) in toc" :key="idx">
                    <a
                        :href="'#' + item.id"
                        @click.prevent="scrollTo(item.id)"
                        class="panduan-toc-desktop__link"
                        :class="{ 'active': activeId === item.id }"
                        x-text="item.label"
                    ></a>
                </template>
            </nav>
            <div class="panduan-toc-desktop__divider"></div>
            @auth
            <a href="{{ route('profile.ai') }}" class="btn-primary w-full text-center text-sm mt-1">
                Konfigurasi Model AI
            </a>
            @else
            <a href="{{ route('daftar') }}" class="btn-primary w-full text-center text-sm mt-1">
                Daftar &amp; Mulai Gratis
            </a>
            @endauth
        </aside>

    </div>
</div>
@endsection

@push('styles')
<style>
/* ── Panduan Layout ─────────────────────────────────── */
.panduan-root {
    container-type: inline-size;
}
.panduan-layout {
    display: grid;
    grid-template-columns: 1fr;
    gap: 0;
    align-items: start;
}
@media (min-width: 1024px) {
    .panduan-layout {
        grid-template-columns: 1fr 220px;
        gap: 2.5rem;
    }
}
@media (min-width: 1280px) {
    .panduan-layout {
        grid-template-columns: 1fr 240px;
    }
}

/* ── TOC Mobile ─────────────────────────────────────── */
.panduan-toc-mobile {
    display: block;
    margin-bottom: 1.5rem;
    border-radius: 8px;
    border: 1px solid var(--rs-border-subtle);
    background: var(--rs-surface-1);
    overflow: hidden;
}
@media (min-width: 1024px) {
    .panduan-toc-mobile { display: none; }
}
.panduan-toc-toggle {
    display: flex;
    align-items: center;
    gap: 0.625rem;
    width: 100%;
    padding: 0.75rem 1rem;
    background: transparent;
    border: none;
    color: var(--rs-text);
    font-size: 0.875rem;
    font-weight: 500;
    cursor: pointer;
    min-height: 44px;
}
.panduan-toc-toggle:hover { background: var(--rs-surface-2); }
.panduan-toc-mobile__list {
    border-top: 1px solid var(--rs-border-subtle);
    padding: 0.5rem 0;
}
.panduan-toc-mobile__link {
    display: block;
    padding: 0.5rem 1rem;
    font-size: 0.875rem;
    color: var(--rs-text-2);
    text-decoration: none;
    transition: color 0.15s;
    min-height: 44px;
    display: flex;
    align-items: center;
}
.panduan-toc-mobile__link:hover,
.panduan-toc-mobile__link.active {
    color: var(--rs-red-400);
}

/* ── TOC Desktop ────────────────────────────────────── */
.panduan-toc-desktop {
    display: none;
    position: sticky;
    top: 1.5rem;
    padding: 1.25rem;
    border-radius: 10px;
    border: 1px solid var(--rs-border-subtle);
    background: var(--rs-surface-1);
}
@media (min-width: 1024px) {
    .panduan-toc-desktop { display: block; }
}
.panduan-toc-desktop__title {
    font-size: 0.75rem;
    font-weight: 600;
    letter-spacing: 0.04em;
    color: var(--rs-text-3);
    margin-bottom: 0.75rem;
    text-transform: uppercase;
}
.panduan-toc-desktop__link {
    display: block;
    padding: 0.3125rem 0.5rem;
    font-size: 0.8125rem;
    color: var(--rs-text-2);
    text-decoration: none;
    border-radius: 4px;
    border-left: 2px solid transparent;
    transition: color 0.15s, border-color 0.15s, background 0.15s;
    min-height: 36px;
    display: flex;
    align-items: center;
}
.panduan-toc-desktop__link:hover {
    color: var(--rs-text);
    background: var(--rs-surface-2);
}
.panduan-toc-desktop__link.active {
    color: var(--rs-red-400);
    border-left-color: var(--rs-red-400);
    background: var(--rs-surface-2);
}
.panduan-toc-desktop__divider {
    height: 1px;
    background: var(--rs-border-subtle);
    margin: 1rem 0;
}

/* ── Panduan Content ────────────────────────────────── */
.panduan-content {
    min-width: 0;
}
.panduan-section {
    padding-bottom: 3rem;
    border-bottom: 1px solid var(--rs-border-subtle);
    margin-bottom: 3rem;
    scroll-margin-top: 5rem;
}
.panduan-section:last-of-type {
    border-bottom: none;
}

/* ── Tipografi ──────────────────────────────────────── */
.panduan-h2 {
    font-size: clamp(1.25rem, 1rem + 1vw, 1.5rem);
    font-weight: 600;
    color: var(--rs-text);
    margin-bottom: 0.75rem;
    padding-top: 0.25rem;
}
.panduan-h3 {
    font-size: 1rem;
    font-weight: 600;
    color: var(--rs-text);
    margin-top: 1.75rem;
    margin-bottom: 0.625rem;
}
.panduan-lead {
    font-size: 0.9375rem;
    color: var(--rs-text-2);
    line-height: 1.65;
    margin-bottom: 1.25rem;
}
p {
    color: var(--rs-text-2);
    line-height: 1.65;
    margin-bottom: 0.875rem;
    font-size: 0.9375rem;
}

/* ── Hero ───────────────────────────────────────────── */
.panduan-hero {
    padding: 2rem;
    border-radius: 12px;
    background: var(--rs-surface-1);
    border: 1px solid var(--rs-border-subtle);
}
.panduan-hero__badge {
    display: inline-block;
    font-size: 0.75rem;
    font-weight: 500;
    color: var(--rs-red-400);
    background: color-mix(in srgb, var(--rs-red-500) 12%, transparent);
    border: 1px solid color-mix(in srgb, var(--rs-red-500) 25%, transparent);
    padding: 0.25rem 0.625rem;
    border-radius: 999px;
    margin-bottom: 0.875rem;
}
.panduan-hero__title {
    font-size: clamp(1.75rem, 1.2rem + 2vw, 2.25rem);
    font-weight: 700;
    color: var(--rs-text);
    margin-bottom: 0.75rem;
    letter-spacing: -0.02em;
}
.panduan-hero__desc {
    font-size: 0.9375rem;
    color: var(--rs-text-2);
    line-height: 1.65;
    margin-bottom: 1.5rem;
}
.panduan-hero__pillars {
    display: grid;
    grid-template-columns: repeat(auto-fit, minmax(180px, 1fr));
    gap: 0.75rem;
}
.panduan-pillar {
    display: flex;
    align-items: flex-start;
    gap: 0.75rem;
    padding: 0.875rem;
    border-radius: 8px;
    background: var(--rs-surface-2);
    border: 1px solid var(--rs-border-subtle);
}
.panduan-pillar__icon {
    width: 2rem;
    height: 2rem;
    display: flex;
    align-items: center;
    justify-content: center;
    color: var(--rs-red-400);
    shrink: 0;
    flex-shrink: 0;
}
.panduan-pillar__body {
    display: flex;
    flex-direction: column;
    gap: 0.125rem;
    min-width: 0;
}
.panduan-pillar__name {
    font-size: 0.875rem;
    font-weight: 600;
    color: var(--rs-text);
}
.panduan-pillar__desc {
    font-size: 0.75rem;
    color: var(--rs-text-3);
    line-height: 1.4;
}

/* ── Callout ────────────────────────────────────────── */
.panduan-callout {
    display: flex;
    align-items: flex-start;
    gap: 0.75rem;
    padding: 0.875rem 1rem;
    border-radius: 8px;
    font-size: 0.875rem;
    line-height: 1.6;
    margin-bottom: 1.25rem;
}
.panduan-callout--red {
    background: color-mix(in srgb, var(--rs-red-500) 10%, transparent);
    border: 1px solid color-mix(in srgb, var(--rs-red-500) 25%, transparent);
    color: var(--rs-text-2);
}
.panduan-callout--red svg { color: var(--rs-red-400); }
.panduan-callout--neutral {
    background: var(--rs-surface-2);
    border: 1px solid var(--rs-border-subtle);
    color: var(--rs-text-2);
}
.panduan-callout--neutral svg { color: var(--rs-text-3); }
.panduan-callout p { margin: 0; }

/* ── Steps ──────────────────────────────────────────── */
.panduan-steps {
    list-style: none;
    padding: 0;
    margin: 0 0 1.25rem;
    display: flex;
    flex-direction: column;
    gap: 0.75rem;
}
.panduan-steps li {
    display: flex;
    align-items: flex-start;
    gap: 0.875rem;
    padding: 0.875rem;
    background: var(--rs-surface-1);
    border: 1px solid var(--rs-border-subtle);
    border-radius: 8px;
    font-size: 0.9rem;
    color: var(--rs-text-2);
    line-height: 1.6;
}
.panduan-steps__num {
    display: flex;
    align-items: center;
    justify-content: center;
    width: 1.5rem;
    height: 1.5rem;
    min-width: 1.5rem;
    border-radius: 999px;
    background: var(--rs-red-500);
    color: #fff;
    font-size: 0.75rem;
    font-weight: 700;
    margin-top: 0.1rem;
}

/* ── Info Grid ──────────────────────────────────────── */
.panduan-info-grid {
    display: grid;
    grid-template-columns: repeat(auto-fit, minmax(180px, 1fr));
    gap: 0.75rem;
    margin-bottom: 1.25rem;
}
.panduan-info-block {
    padding: 1rem;
    background: var(--rs-surface-1);
    border: 1px solid var(--rs-border-subtle);
    border-radius: 8px;
}
.panduan-info-block__title {
    font-size: 0.8125rem;
    font-weight: 600;
    color: var(--rs-text);
    margin-bottom: 0.625rem;
}

/* ── List ───────────────────────────────────────────── */
.panduan-list {
    list-style: none;
    padding: 0;
    margin: 0;
    display: flex;
    flex-direction: column;
    gap: 0.25rem;
}
.panduan-list li {
    font-size: 0.875rem;
    color: var(--rs-text-2);
    padding-left: 1rem;
    position: relative;
}
.panduan-list li::before {
    content: '–';
    position: absolute;
    left: 0;
    color: var(--rs-text-3);
}
.panduan-list--spaced li {
    padding: 0.375rem 0 0.375rem 1.25rem;
    border-bottom: 1px solid var(--rs-border-subtle);
    font-size: 0.9rem;
}
.panduan-list--spaced li:last-child { border-bottom: none; }

/* ── Pipeline ───────────────────────────────────────── */
.panduan-pipeline {
    display: flex;
    flex-direction: column;
    gap: 0;
    border: 1px solid var(--rs-border-subtle);
    border-radius: 10px;
    overflow: hidden;
    margin-bottom: 1.5rem;
}
.panduan-pipeline__step {
    display: flex;
    align-items: flex-start;
    gap: 0.875rem;
    padding: 0.875rem 1rem;
    border-bottom: 1px solid var(--rs-border-subtle);
    background: var(--rs-surface-1);
}
.panduan-pipeline__step:last-child { border-bottom: none; }
.panduan-pipeline__step:nth-child(even) { background: var(--rs-surface-2); }
.panduan-pipeline__num {
    width: 1.75rem;
    height: 1.75rem;
    min-width: 1.75rem;
    display: flex;
    align-items: center;
    justify-content: center;
    border-radius: 6px;
    background: var(--rs-surface-3);
    color: var(--rs-red-400);
    font-size: 0.8rem;
    font-weight: 700;
    margin-top: 0.1rem;
}
.panduan-pipeline__body {
    display: flex;
    flex-direction: column;
    gap: 0.125rem;
    font-size: 0.875rem;
}
.panduan-pipeline__body strong {
    color: var(--rs-text);
    font-weight: 600;
}
.panduan-pipeline__body span { color: var(--rs-text-2); }

/* ── Mode cards ─────────────────────────────────────── */
.panduan-mode-grid {
    display: grid;
    grid-template-columns: repeat(auto-fit, minmax(220px, 1fr));
    gap: 0.75rem;
    margin-bottom: 1.5rem;
}
.panduan-mode-card {
    padding: 1rem;
    border-radius: 8px;
    background: var(--rs-surface-1);
    border: 1px solid var(--rs-border-subtle);
}
.panduan-mode-card--active {
    border-color: color-mix(in srgb, var(--rs-red-500) 40%, transparent);
    background: color-mix(in srgb, var(--rs-red-500) 6%, var(--rs-surface-1));
}
.panduan-mode-card__header {
    display: flex;
    align-items: center;
    gap: 0.5rem;
    margin-bottom: 0.5rem;
    flex-wrap: wrap;
}
.panduan-mode-card__title {
    font-size: 0.9375rem;
    font-weight: 600;
    color: var(--rs-text);
}
.panduan-mode-card__desc {
    font-size: 0.875rem;
    color: var(--rs-text-2);
    line-height: 1.55;
    margin: 0;
}

/* ── Tag/Badge ──────────────────────────────────────── */
.panduan-tag {
    display: inline-block;
    font-size: 0.6875rem;
    font-weight: 600;
    padding: 0.1875rem 0.5rem;
    border-radius: 999px;
}
.panduan-tag--red {
    background: color-mix(in srgb, var(--rs-red-500) 15%, transparent);
    color: var(--rs-red-400);
    border: 1px solid color-mix(in srgb, var(--rs-red-500) 30%, transparent);
}

/* ── ML Info ────────────────────────────────────────── */
.panduan-ml-info {
    background: var(--rs-surface-1);
    border: 1px solid var(--rs-border-subtle);
    border-radius: 10px;
    padding: 1rem;
    margin-bottom: 1.25rem;
}
.panduan-ml-row {
    display: flex;
    align-items: center;
    gap: 0.75rem;
    margin-bottom: 0.75rem;
    flex-wrap: wrap;
}
.panduan-ml-label {
    font-size: 0.875rem;
    font-weight: 500;
    color: var(--rs-text);
    width: 100px;
    min-width: 100px;
}
.panduan-ml-bar-wrap {
    flex: 1;
    min-width: 80px;
    height: 6px;
    background: var(--rs-surface-3);
    border-radius: 3px;
    overflow: hidden;
}
.panduan-ml-bar {
    height: 100%;
    background: var(--rs-text-3);
    border-radius: 3px;
    transition: width 0.6s ease;
}
.panduan-ml-bar--xgb { background: var(--rs-success); }
.panduan-ml-weight {
    font-size: 0.8125rem;
    color: var(--rs-text-2);
    min-width: 60px;
}
.panduan-ml-score {
    font-size: 0.8125rem;
    font-weight: 600;
    color: var(--rs-text);
    min-width: 70px;
}
.panduan-ml-note {
    font-size: 0.8125rem;
    color: var(--rs-text-3);
    margin: 0;
    padding-top: 0.75rem;
    border-top: 1px solid var(--rs-border-subtle);
    line-height: 1.5;
}

/* ── Tabel ──────────────────────────────────────────── */
.panduan-table-wrap {
    overflow-x: auto;
    border-radius: 8px;
    border: 1px solid var(--rs-border-subtle);
    margin-bottom: 1.25rem;
}
.panduan-table {
    width: 100%;
    border-collapse: collapse;
    font-size: 0.875rem;
}
.panduan-table th {
    text-align: left;
    padding: 0.625rem 0.875rem;
    background: var(--rs-surface-2);
    color: var(--rs-text-3);
    font-size: 0.75rem;
    font-weight: 600;
    text-transform: uppercase;
    letter-spacing: 0.03em;
    border-bottom: 1px solid var(--rs-border-subtle);
}
.panduan-table td {
    padding: 0.625rem 0.875rem;
    color: var(--rs-text-2);
    border-bottom: 1px solid var(--rs-border-subtle);
    vertical-align: top;
    line-height: 1.5;
}
.panduan-table tr:last-child td { border-bottom: none; }
.panduan-table tr:hover td { background: var(--rs-surface-1); }

/* ── Score Legend ───────────────────────────────────── */
.panduan-score-legend {
    display: flex;
    flex-direction: column;
    gap: 0.5rem;
    margin-bottom: 1.5rem;
}
.panduan-score-row {
    display: flex;
    align-items: center;
    gap: 0.75rem;
}
.panduan-score-bar {
    height: 8px;
    border-radius: 4px;
    min-width: 32px;
}
.panduan-score-row span {
    font-size: 0.875rem;
    color: var(--rs-text-2);
}

/* ── Severity chips ─────────────────────────────────── */
.panduan-sev {
    display: inline-flex;
    align-items: center;
    padding: 0.1875rem 0.5rem;
    border-radius: 4px;
    font-size: 0.75rem;
    font-weight: 600;
}
.panduan-sev--critical { background: color-mix(in srgb, var(--rs-sev-critical) 15%, transparent); color: var(--rs-sev-critical); }
.panduan-sev--high     { background: color-mix(in srgb, var(--rs-sev-high) 15%, transparent);     color: var(--rs-sev-high); }
.panduan-sev--medium   { background: color-mix(in srgb, var(--rs-sev-medium) 15%, transparent);   color: var(--rs-sev-medium); }
.panduan-sev--low      { background: color-mix(in srgb, var(--rs-sev-low) 15%, transparent);      color: var(--rs-sev-low); }
.panduan-sev--info     { background: var(--rs-surface-2); color: var(--rs-text-2); border: 1px solid var(--rs-border-subtle); }

/* ── FAQ ────────────────────────────────────────────── */
.panduan-faq {
    display: flex;
    flex-direction: column;
    border: 1px solid var(--rs-border-subtle);
    border-radius: 10px;
    overflow: hidden;
}
.panduan-faq__item {
    border-bottom: 1px solid var(--rs-border-subtle);
}
.panduan-faq__item:last-child { border-bottom: none; }
.panduan-faq__q {
    display: flex;
    align-items: center;
    justify-content: space-between;
    gap: 0.75rem;
    width: 100%;
    text-align: left;
    padding: 0.875rem 1rem;
    background: var(--rs-surface-1);
    border: none;
    color: var(--rs-text);
    font-size: 0.9rem;
    font-weight: 500;
    cursor: pointer;
    min-height: 44px;
    transition: background 0.15s;
}
.panduan-faq__q:hover { background: var(--rs-surface-2); }
.panduan-faq__item.active .panduan-faq__q {
    background: var(--rs-surface-2);
    color: var(--rs-red-400);
}
.panduan-faq__a {
    padding: 0.875rem 1rem;
    background: var(--rs-surface-2);
    border-top: 1px solid var(--rs-border-subtle);
}
.panduan-faq__a p {
    margin: 0;
    font-size: 0.875rem;
    color: var(--rs-text-2);
    line-height: 1.65;
}

/* ── Link & Code ────────────────────────────────────── */
.panduan-link {
    color: var(--rs-red-400);
    text-decoration: underline;
    text-underline-offset: 2px;
}
.panduan-link:hover { color: var(--rs-red-500); }
.panduan-code {
    font-family: 'Fira Code', 'Fira Mono', monospace;
    font-size: 0.8125rem;
    padding: 0.1875rem 0.375rem;
    background: var(--rs-surface-3);
    border-radius: 4px;
    color: var(--rs-text);
    overflow-wrap: anywhere;
}

/* ── Footnav ────────────────────────────────────────── */
.panduan-footnav {
    display: flex;
    justify-content: space-between;
    gap: 1rem;
    padding-top: 1.5rem;
    flex-wrap: wrap;
}
.panduan-footnav__link {
    display: inline-flex;
    align-items: center;
    gap: 0.375rem;
    font-size: 0.875rem;
    color: var(--rs-text-2);
    text-decoration: none;
    padding: 0.5rem 0.875rem;
    border-radius: 6px;
    border: 1px solid var(--rs-border-subtle);
    background: var(--rs-surface-1);
    transition: color 0.15s, border-color 0.15s;
    min-height: 44px;
}
.panduan-footnav__link:hover {
    color: var(--rs-text);
    border-color: var(--rs-text-3);
}
.panduan-footnav__link--right { margin-left: auto; }

/* ── Responsive adjustments ─────────────────────────── */
@media (max-width: 479px) {
    .panduan-hero { padding: 1.25rem; }
    .panduan-pipeline__step { flex-direction: row; }
    .panduan-footnav__link--right { margin-left: 0; }
    .panduan-ml-label { width: 80px; min-width: 80px; }
}
</style>
@endpush

@push('scripts')
<script>
function panduanDocs() {
    return {
        toc: [
            { id: 'pengantar',       label: 'Pengantar' },
            { id: 'konfigurasi-awal', label: 'Konfigurasi Awal' },
            { id: 'pemindai-url',    label: 'Pemindai URL' },
            { id: 'analisis-kode',   label: 'Analisis Kode' },
            { id: 'cve-intelligence', label: 'CVE Intelligence' },
            { id: 'threat-hunt',     label: 'Threat Hunt (ASM)' },
            { id: 'grup-aset',       label: 'Grup Aset' },
            { id: 'riwayat-scan',    label: 'Riwayat Scan' },
            { id: 'hub-temuan',      label: 'Hub Temuan' },
            { id: 'insiden',         label: 'Insiden & Respons' },
            { id: 'red-team-lab',    label: 'Red Team Lab' },
            { id: 'monitor-aktif',   label: 'Monitor Aktif' },
            { id: 'alert-integritas', label: 'Alert Integritas' },
            { id: 'edukasi',         label: 'Hub Edukasi' },
            { id: 'model-ai',        label: 'Model AI' },
            { id: 'membaca-hasil',   label: 'Membaca Hasil' },
            { id: 'faq',             label: 'FAQ' },
        ],
        activeId: 'pengantar',
        _observer: null,

        init() {
            this.$nextTick(() => {
                this.setupObserver();
            });
        },

        setupObserver() {
            if (this._observer) this._observer.disconnect();
            const sections = document.querySelectorAll('.panduan-section[id]');
            this._observer = new IntersectionObserver(
                (entries) => {
                    entries.forEach(e => {
                        if (e.isIntersecting) this.activeId = e.target.id;
                    });
                },
                { rootMargin: '-15% 0px -75% 0px', threshold: 0 }
            );
            sections.forEach(s => this._observer.observe(s));
        },

        scrollTo(id) {
            const el = document.getElementById(id);
            if (!el) return;
            const offset = 80;
            const top = el.getBoundingClientRect().top + window.scrollY - offset;
            window.scrollTo({ top, behavior: 'smooth' });
            this.activeId = id;
            history.replaceState(null, '', '#' + id);
        }
    };
}
</script>
@endpush

