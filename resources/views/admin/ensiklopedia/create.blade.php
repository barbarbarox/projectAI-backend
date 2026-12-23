@extends('layouts.app')
@section('title', isset($materi) ? 'Edit Materi Ensiklopedia — Admin RedSim' : 'Buat & Generate Materi Ensiklopedia — Admin RedSim')
@section('breadcrumb', isset($materi) ? 'Administrasi / Ensiklopedia / Edit Materi' : 'Administrasi / Ensiklopedia / Buat & Generate Materi (AI)')

@section('content')
<div x-data="ensiklopediaCreator()" class="max-w-4xl mx-auto space-y-6">

    {{-- Header Halaman --}}
    <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-3 pb-4"
         style="border-bottom: 1px solid var(--rs-border-subtle);">
        <div>
            <h1 class="page-title">{{ isset($materi) ? 'Edit Materi Ensiklopedia' : 'Buat & Generate Materi Ensiklopedia' }}</h1>
            <p class="page-subtitle">Gunakan AI berbasis dataset RAG (OWASP, CWE, CAPEC, NVD CVE, MITRE ATT&CK) untuk menyusun materi lengkap atau tulis secara manual</p>
        </div>
        <a href="{{ route('admin.ensiklopedia.index') }}" class="btn-secondary self-start sm:self-auto" style="height: 36px; font-size: 13px;">
            Kembali ke Daftar Materi
        </a>
    </div>

    {{-- Validation Errors --}}
    @if($errors->any())
    <div class="p-4 rounded-lg text-sm"
         style="background: var(--rs-danger-bg); border: 1px solid color-mix(in srgb, var(--rs-danger) 30%, transparent); color: var(--rs-red-400);">
        <p class="font-semibold mb-1">Periksa kembali isian formulir:</p>
        <ul class="list-disc pl-5 space-y-0.5 text-xs">
            @foreach($errors->all() as $error)
            <li>{{ $error }}</li>
            @endforeach
        </ul>
    </div>
    @endif

    {{-- ══════════════ PANEL AI GENERATOR BERBASIS DATASET RAG (Netral, status RAG hijau) ══════════════ --}}
    <div class="rs-panel overflow-hidden" style="border-color: var(--rs-border);">
        <div class="px-5 py-4 flex items-center justify-between cursor-pointer"
             style="background: var(--rs-surface-2);"
             @click="showAiPanel = !showAiPanel">
            <div class="flex items-center gap-3">
                <div class="w-9 h-9 rounded-lg flex items-center justify-center flex-shrink-0"
                     style="background: var(--rs-surface-3); border: 1px solid var(--rs-border);">
                    <svg class="w-5 h-5" style="color: var(--rs-text-2);" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.75" d="M13 10V3L4 14h7v7l9-11h-7z"/>
                    </svg>
                </div>
                <div>
                    <div class="flex items-center gap-2 flex-wrap">
                        <h2 class="text-sm font-semibold" style="color: var(--rs-text);">Generator Materi AI Berbasis Dataset RAG</h2>
                        <span class="px-2 py-0.5 text-[11px] font-medium rounded"
                              style="background: var(--rs-success-bg); border: 1px solid var(--rs-success-border); color: var(--rs-success);">
                            Pinecone RAG Terhubung
                        </span>
                    </div>
                    <p class="text-xs mt-0.5" style="color: var(--rs-text-2);">
                        Masukkan topik atau pilih topik rekomendasi — AI akan mengambil referensi dataset keamanan dan menyusun penjelasan, contoh kode rentan vs aman, serta langkah mitigasi.
                    </p>
                </div>
            </div>
            <svg class="w-5 h-5 transition-transform duration-150 flex-shrink-0"
                 style="color: var(--rs-text-3);"
                 :class="showAiPanel ? 'rotate-180' : ''"
                 fill="none" stroke="currentColor" viewBox="0 0 24 24">
                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.75" d="M19 9l-7 7-7-7"/>
            </svg>
        </div>

        <div x-show="showAiPanel" x-collapse class="p-5 space-y-4" style="border-top: 1px solid var(--rs-border);">
            {{-- Baris 1: Topik Materi + Tombol Rekomendasi Topik --}}
            <div>
                <label class="block text-xs font-medium mb-1.5" style="color: var(--rs-text-2);">Topik / Judul Materi yang Ingin Dibuat</label>
                <div class="flex flex-col sm:flex-row gap-2">
                    <input type="text" x-model="aiTopik"
                           placeholder="Contoh: Server-Side Request Forgery (SSRF), Insecure Direct Object References (IDOR), Subdomain Takeover..."
                           class="rs-input flex-1" style="height: 38px;">
                    <button type="button" @click="pickRandomTopik()" :disabled="isPickingTopik"
                            class="btn-secondary whitespace-nowrap" style="height: 38px; font-size: 12px;">
                        <svg x-show="!isPickingTopik" class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.75" d="M4 4v5h.582m15.356 2A8.001 8.001 0 004.582 9m0 0H9m11 11v-5h-.581m0 0a8.003 8.003 0 01-15.357-2m15.357 2H15"/>
                        </svg>
                        <span x-show="isPickingTopik" class="w-3.5 h-3.5 border-2 border-current border-t-transparent rounded-full animate-spin"></span>
                        <span>Rekomendasi Topik AI</span>
                    </button>
                </div>

                {{-- Chip Topik Cepat --}}
                <div class="flex flex-wrap items-center gap-1.5 mt-2">
                    <span class="text-[11px]" style="color: var(--rs-text-3);">Ide cepat:</span>
                    @foreach([
                        'IDOR & Broken Access Control (OWASP A01)',
                        'Local File Inclusion (LFI) & Path Traversal',
                        'OS Command Injection (CWE-78)',
                        'Cross-Site Request Forgery (CSRF)',
                        'Subdomain Takeover & Dangling DNS',
                        'Digital Forensics & 6 Tahap Incident Response (SOC)',
                    ] as $quickTopic)
                    <button type="button"
                            @click="aiTopik = '{{ $quickTopic }}'"
                            class="px-2 py-0.5 text-[11px] rounded transition-colors cursor-pointer"
                            style="background: var(--rs-surface-3); border: 1px solid var(--rs-border); color: var(--rs-text-2);"
                            onmouseover="this.style.borderColor='var(--rs-red-500)'; this.style.color='var(--rs-text)'"
                            onmouseout="this.style.borderColor='var(--rs-border)'; this.style.color='var(--rs-text-2)'">
                        {{ $quickTopic }}
                    </button>
                    @endforeach
                </div>
            </div>

            {{-- Baris 2: Kategori, Tingkat Kedalaman, Bahasa Contoh Kode --}}
            <div class="grid grid-cols-1 sm:grid-cols-3 gap-3">
                <div>
                    <label class="block text-xs font-medium mb-1.5" style="color: var(--rs-text-2);">Kategori Materi</label>
                    <select x-model="aiKategori" @change="form.kategori = aiKategori" class="rs-input w-full" style="height: 38px;">
                        @foreach(\App\Models\EnsiklopediaMateri::KATEGORI_LIST as $key => $label)
                        <option value="{{ $key }}">{{ $label }}</option>
                        @endforeach
                    </select>
                </div>
                <div>
                    <label class="block text-xs font-medium mb-1.5" style="color: var(--rs-text-2);">Tingkat Kedalaman</label>
                    <select x-model="aiTingkat" @change="form.tingkat = aiTingkat" class="rs-input w-full" style="height: 38px;">
                        <option value="dasar">Dasar (Konsep & Pemula)</option>
                        <option value="menengah">Menengah (Teknis & Remediasi)</option>
                        <option value="lanjut">Lanjut (Eksploitasi & Deteksi SOC)</option>
                    </select>
                </div>
                <div>
                    <label class="block text-xs font-medium mb-1.5" style="color: var(--rs-text-2);">Contoh Kode Rentan vs Aman</label>
                    <div class="flex gap-2">
                        <select x-model="aiSertakanKode" class="rs-input flex-1" style="height: 38px;">
                            <option value="ya">Sertakan Kode</option>
                            <option value="tidak">Tanpa Kode</option>
                        </select>
                        <select x-show="aiSertakanKode === 'ya'" x-model="aiBahasaKode" @change="form.bahasa_kode = aiBahasaKode"
                                class="rs-input w-28" style="height: 38px;">
                            <option value="php">PHP / Laravel</option>
                            <option value="javascript">JavaScript</option>
                            <option value="python">Python</option>
                            <option value="sql">SQL</option>
                            <option value="bash">Bash / Linux</option>
                            <option value="nginx">Nginx / Config</option>
                            <option value="html">HTML / Blade</option>
                        </select>
                    </div>
                </div>
            </div>

            {{-- Baris 3: Pilihan Sumber Pengetahuan (RAG Dataset vs AI Default) --}}
            <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-3 pt-2"
                 style="border-top: 1px solid var(--rs-border-subtle);">
                <div class="flex flex-wrap items-center gap-4">
                    <label class="inline-flex items-center gap-2 text-xs cursor-pointer" style="color: var(--rs-text);">
                        <input type="radio" x-model="aiUseRag" value="ya" style="accent-color: var(--rs-red-500);">
                        <span>Gunakan Dataset RAG (OWASP, CWE, CAPEC, NVD CVE)</span>
                        <span class="px-1.5 py-0.5 text-[10px] rounded"
                              style="background: var(--rs-success-bg); color: var(--rs-success);">Disarankan</span>
                    </label>
                    <label class="inline-flex items-center gap-2 text-xs cursor-pointer" style="color: var(--rs-text-2);">
                        <input type="radio" x-model="aiUseRag" value="tidak" style="accent-color: var(--rs-red-500);">
                        <span>Tanpa RAG (Pengetahuan Model AI)</span>
                    </label>
                </div>

                <button type="button" @click="generateMateri()" :disabled="isGenerating"
                        class="btn-primary whitespace-nowrap" style="height: 38px;">
                    <span x-show="isGenerating" class="w-4 h-4 border-2 border-white/30 border-t-white rounded-full animate-spin"></span>
                    <svg x-show="!isGenerating" class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M13 10V3L4 14h7v7l9-11h-7z"/>
                    </svg>
                    <span x-text="isGenerating ? 'Menyusun Materi dari Dataset RAG...' : 'Generate Materi dengan AI'"></span>
                </button>
            </div>

            {{-- Pesan Error / Sukses AI --}}
            <template x-if="aiError">
                <div class="px-3.5 py-2.5 rounded-lg text-xs"
                     style="background: var(--rs-danger-bg); border: 1px solid color-mix(in srgb, var(--rs-danger) 30%, transparent); color: var(--rs-red-400);"
                     x-text="aiError"></div>
            </template>

            <template x-if="aiSuccess">
                <div class="px-4 py-3 rounded-lg text-xs flex flex-col sm:flex-row sm:items-center sm:justify-between gap-3"
                     style="background: var(--rs-success-bg); border: 1px solid color-mix(in srgb, var(--rs-success) 30%, transparent); color: var(--rs-success);">
                    <div>
                        <p class="font-semibold" x-text="aiSuccess"></p>
                        <p class="mt-0.5" style="color: var(--rs-text-2);">Seluruh kolom di bawah telah terisi otomatis. Anda dapat menyuntingnya atau langsung menyimpan.</p>
                    </div>
                    <button type="button" @click="submitForm()"
                            class="btn-primary flex-shrink-0" style="height: 34px; font-size: 12px;">
                        Simpan & Publikasikan Sekarang
                    </button>
                </div>
            </template>
        </div>
    </div>

    {{-- ══════════════ FORMULIR MATERI ENSIKLOPEDIA ══════════════ --}}
    <form method="POST"
          action="{{ isset($materi) ? route('admin.ensiklopedia.update', $materi) : route('admin.ensiklopedia.store') }}"
          id="formEnsiklopedia"
          @submit="prepareSubmit()"
          class="rs-panel p-6 space-y-6">
        @csrf
        @if(isset($materi))
            @method('PUT')
        @endif

        {{-- Hidden JSON arrays --}}
        <input type="hidden" name="langkah_mitigasi" :value="JSON.stringify(form.langkah_mitigasi)">
        <input type="hidden" name="referensi_standar" :value="JSON.stringify(form.referensi_standar)">
        <input type="hidden" name="poin_kunci" :value="JSON.stringify(form.poin_kunci)">
        <input type="hidden" name="rag_sources" :value="JSON.stringify(form.rag_sources)">

        {{-- 1. Informasi Utama --}}
        <div class="space-y-4">
            <div class="flex items-center justify-between">
                <h3 class="text-sm font-semibold" style="color: var(--rs-text);">Informasi Utama Materi</h3>
                <label class="inline-flex items-center gap-2 text-xs cursor-pointer" style="color: var(--rs-text-2);">
                    <input type="checkbox" name="is_aktif" value="1" x-model="form.is_aktif" style="accent-color: var(--rs-red-500);">
                    <span>Tampilkan di Ensiklopedia User (Aktif)</span>
                </label>
            </div>

            <div>
                <label class="block text-xs font-medium mb-1.5" style="color: var(--rs-text-2);">Judul Materi <span style="color: var(--rs-red-400);">*</span></label>
                <input type="text" name="judul" x-model="form.judul" required
                       placeholder="Contoh: SQL Injection (SQLi): Mekanisme Injeksi Query & Mitigasi Prepared Statement"
                       class="rs-input w-full" style="height: 40px;">
            </div>

            <div class="grid grid-cols-1 sm:grid-cols-3 gap-4">
                <div>
                    <label class="block text-xs font-medium mb-1.5" style="color: var(--rs-text-2);">Kategori <span style="color: var(--rs-red-400);">*</span></label>
                    <select name="kategori" x-model="form.kategori" class="rs-input w-full" style="height: 38px;">
                        @foreach(\App\Models\EnsiklopediaMateri::KATEGORI_LIST as $key => $label)
                        <option value="{{ $key }}">{{ $label }}</option>
                        @endforeach
                    </select>
                </div>
                <div>
                    <label class="block text-xs font-medium mb-1.5" style="color: var(--rs-text-2);">Tingkat Kedalaman <span style="color: var(--rs-red-400);">*</span></label>
                    <select name="tingkat" x-model="form.tingkat" class="rs-input w-full" style="height: 38px;">
                        @foreach(\App\Models\EnsiklopediaMateri::TINGKAT_LIST as $key => $label)
                        <option value="{{ $key }}">{{ $label }}</option>
                        @endforeach
                    </select>
                </div>
                <div>
                    <label class="block text-xs font-medium mb-1.5" style="color: var(--rs-text-2);">Estimasi Waktu Baca (Menit)</label>
                    <input type="number" name="estimasi_baca" x-model="form.estimasi_baca" min="1" max="60"
                           class="rs-input w-full" style="height: 38px;">
                </div>
            </div>

            <div>
                <label class="block text-xs font-medium mb-1.5" style="color: var(--rs-text-2);">Ringkasan Singkat (Ditampilkan pada Kartu Katalog) <span style="color: var(--rs-red-400);">*</span></label>
                <textarea name="ringkasan" x-model="form.ringkasan" rows="2" required
                          placeholder="Ringkasan 1-2 kalimat padat mengenai konsep atau kerentanan ini..."
                          class="rs-input w-full py-2"></textarea>
            </div>
        </div>

        {{-- 2. Penjelasan Mendalam (Markdown) --}}
        <div class="space-y-2 pt-4" style="border-top: 1px solid var(--rs-border-subtle);">
            <div class="flex items-center justify-between">
                <label class="block text-xs font-medium" style="color: var(--rs-text-2);">
                    Isi Penjelasan Materi (Mendukung sub-judul Markdown <code class="font-mono">### Judul Bagian</code>) <span style="color: var(--rs-red-400);">*</span>
                </label>
                <span class="text-[11px]" style="color: var(--rs-text-3);">Sub-judul ### otomatis menjadi Daftar Isi di ruang baca</span>
            </div>
            <textarea name="konten_penjelasan" x-model="form.konten_penjelasan" rows="12" required
                      placeholder="### Konsep Dasar&#10;Tuliskan penjelasan lengkap di sini...&#10;&#10;### Mekanisme Teknis & Cara Kerja&#10;..."
                      class="rs-input w-full py-3 font-sans text-sm leading-relaxed"></textarea>
        </div>

        {{-- 3. Perbandingan Kode: Kode Rentan vs Kode Aman --}}
        <div class="space-y-4 pt-4" style="border-top: 1px solid var(--rs-border-subtle);">
            <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-2">
                <div>
                    <h3 class="text-sm font-semibold" style="color: var(--rs-text);">Perbandingan Kode: Pola Rentan vs Implementasi Aman (Opsional)</h3>
                    <p class="text-xs" style="color: var(--rs-text-3);">Membantu pengguna melihat langsung letak celah pada kode dan cara memperbaikinya</p>
                </div>
                <div class="flex items-center gap-2">
                    <label class="text-xs" style="color: var(--rs-text-3);">Bahasa:</label>
                    <select name="bahasa_kode" x-model="form.bahasa_kode" class="rs-input" style="height: 34px; font-size: 12px;">
                        <option value="php">PHP / Laravel</option>
                        <option value="javascript">JavaScript</option>
                        <option value="python">Python</option>
                        <option value="sql">SQL</option>
                        <option value="bash">Bash / CLI</option>
                        <option value="nginx">Nginx / Server Config</option>
                        <option value="html">HTML / Blade</option>
                        <option value="json">JSON / HTTP</option>
                    </select>
                </div>
            </div>

            <div class="grid grid-cols-1 lg:grid-cols-2 gap-4">
                <div>
                    <label class="block text-xs font-medium mb-1.5" style="color: var(--rs-sev-high);">
                        Contoh Kode Rentan / Pola Eksploitasi
                    </label>
                    <textarea name="contoh_kode_rentan" x-model="form.contoh_kode_rentan" rows="7"
                              placeholder="// Contoh kode yang memiliki celah keamanan atau payload serangan..."
                              class="rs-input w-full py-2.5 font-mono text-xs"
                              style="background: var(--rs-bg);"></textarea>
                </div>
                <div>
                    <label class="block text-xs font-medium mb-1.5" style="color: var(--rs-success);">
                        Contoh Kode Aman / Konfigurasi Mitigasi
                    </label>
                    <textarea name="contoh_kode_aman" x-model="form.contoh_kode_aman" rows="7"
                              placeholder="// Contoh kode yang sudah diamankan (remediasi)..."
                              class="rs-input w-full py-2.5 font-mono text-xs"
                              style="background: var(--rs-bg);"></textarea>
                </div>
            </div>
        </div>

        {{-- 4. Langkah Mitigasi, Poin Kunci, dan Tag Referensi Standar --}}
        <div class="grid grid-cols-1 lg:grid-cols-2 gap-6 pt-4" style="border-top: 1px solid var(--rs-border-subtle);">
            {{-- Langkah Mitigasi --}}
            <div class="space-y-2.5">
                <div class="flex items-center justify-between">
                    <label class="text-xs font-semibold" style="color: var(--rs-text);">Checklist Langkah Mitigasi & Pencegahan</label>
                    <button type="button" @click="form.langkah_mitigasi.push('')"
                            class="text-xs font-medium cursor-pointer" style="color: var(--rs-red-400);">
                        + Tambah Langkah
                    </button>
                </div>
                <template x-for="(step, idx) in form.langkah_mitigasi" :key="idx">
                    <div class="flex items-center gap-2">
                        <span class="text-xs font-mono w-5 text-center" style="color: var(--rs-text-3);" x-text="idx + 1"></span>
                        <input type="text" x-model="form.langkah_mitigasi[idx]"
                               placeholder="Langkah mitigasi teknis..."
                               class="rs-input flex-1" style="height: 36px; font-size: 13px;">
                        <button type="button" @click="form.langkah_mitigasi.splice(idx, 1)"
                                class="p-1.5 rounded cursor-pointer" style="color: var(--rs-text-3);"
                                title="Hapus baris">
                            &times;
                        </button>
                    </div>
                </template>
            </div>

            {{-- Poin Kunci (Key Takeaways) --}}
            <div class="space-y-2.5">
                <div class="flex items-center justify-between">
                    <label class="text-xs font-semibold" style="color: var(--rs-text);">Poin Kunci (Rangkuman Cepat)</label>
                    <button type="button" @click="form.poin_kunci.push('')"
                            class="text-xs font-medium cursor-pointer" style="color: var(--rs-red-400);">
                        + Tambah Poin
                    </button>
                </div>
                <template x-for="(poin, idx) in form.poin_kunci" :key="idx">
                    <div class="flex items-center gap-2">
                        <span class="w-1.5 h-1.5 rounded-full flex-shrink-0" style="background: var(--rs-red-500);"></span>
                        <input type="text" x-model="form.poin_kunci[idx]"
                               placeholder="Intisari penting yang wajib diingat..."
                               class="rs-input flex-1" style="height: 36px; font-size: 13px;">
                        <button type="button" @click="form.poin_kunci.splice(idx, 1)"
                                class="p-1.5 rounded cursor-pointer" style="color: var(--rs-text-3);"
                                title="Hapus baris">
                            &times;
                        </button>
                    </div>
                </template>
            </div>
        </div>

        {{-- 5. Referensi Standar (CWE / OWASP / CAPEC / MITRE) & Sumber RAG --}}
        <div class="grid grid-cols-1 lg:grid-cols-2 gap-6 pt-4" style="border-top: 1px solid var(--rs-border-subtle);">
            <div>
                <label class="block text-xs font-medium mb-1.5" style="color: var(--rs-text-2);">
                    Kode Referensi Standar (Pisahkan dengan koma, misal: <code class="font-mono">CWE-89, OWASP A03:2021, MITRE T1190</code>)
                </label>
                <input type="text" x-model="referensiInput" @input="syncReferensi()"
                       placeholder="CWE-89, OWASP A03:2021, CAPEC-66, MITRE T1190"
                       class="rs-input w-full" style="height: 38px;">
                <div class="flex flex-wrap gap-1.5 mt-2">
                    <template x-for="(tag, idx) in form.referensi_standar" :key="idx">
                        <span class="px-2 py-0.5 text-xs font-mono rounded"
                              style="background: var(--rs-surface-3); border: 1px solid var(--rs-border); color: var(--rs-text-2);"
                              x-text="tag"></span>
                    </template>
                </div>
            </div>

            <div>
                <label class="block text-xs font-medium mb-1.5" style="color: var(--rs-text-2);">
                    Sumber Dataset RAG yang Digunakan
                </label>
                <div class="p-3 rounded-lg min-h-[38px] flex flex-wrap items-center gap-1.5"
                     style="background: var(--rs-surface-2); border: 1px solid var(--rs-border);">
                    <template x-if="form.rag_sources.length === 0">
                        <span class="text-xs" style="color: var(--rs-text-3);">Otomatis terisi ketika materi di-generate menggunakan Dataset RAG</span>
                    </template>
                    <template x-for="(src, idx) in form.rag_sources" :key="idx">
                        <span class="px-2 py-0.5 text-xs rounded inline-flex items-center gap-1.5"
                              style="background: var(--rs-info-bg); color: var(--rs-info);">
                            <span x-text="src"></span>
                            <button type="button" @click="form.rag_sources.splice(idx, 1)" class="hover:opacity-75">&times;</button>
                        </span>
                    </template>
                </div>
            </div>
        </div>

        {{-- Footer Aksi Simpan --}}
        <div class="flex items-center justify-end gap-3 pt-4" style="border-top: 1px solid var(--rs-border);">
            <a href="{{ route('admin.ensiklopedia.index') }}" class="btn-secondary" style="height: 40px;">Batal</a>
            <button type="submit" class="btn-primary" style="height: 40px;">
                <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M5 13l4 4L19 7"/>
                </svg>
                {{ isset($materi) ? 'Simpan Perubahan Materi' : 'Simpan & Publikasikan Materi' }}
            </button>
        </div>
    </form>
</div>

<script>
function ensiklopediaCreator() {
    const initialReferensi = @json(old('referensi_standar', isset($materi) ? ($materi->referensi_standar ?? []) : ['CWE-89', 'OWASP Top 10']));
    const parsedReferensi = Array.isArray(initialReferensi)
        ? initialReferensi
        : (typeof initialReferensi === 'string' ? JSON.parse(initialReferensi || '[]') : []);

    const initialMitigasi = @json(old('langkah_mitigasi', isset($materi) ? ($materi->langkah_mitigasi ?? []) : ['']));
    const parsedMitigasi = Array.isArray(initialMitigasi)
        ? initialMitigasi
        : (typeof initialMitigasi === 'string' ? JSON.parse(initialMitigasi || '[""]') : ['']);

    const initialPoin = @json(old('poin_kunci', isset($materi) ? ($materi->poin_kunci ?? []) : ['']));
    const parsedPoin = Array.isArray(initialPoin)
        ? initialPoin
        : (typeof initialPoin === 'string' ? JSON.parse(initialPoin || '[""]') : ['']);

    const initialRag = @json(old('rag_sources', isset($materi) ? ($materi->rag_sources ?? []) : []));
    const parsedRag = Array.isArray(initialRag)
        ? initialRag
        : (typeof initialRag === 'string' ? JSON.parse(initialRag || '[]') : []);

    return {
        showAiPanel: true,
        aiTopik: @json(isset($materi) ? $materi->judul : ''),
        aiKategori: @json(old('kategori', isset($materi) ? $materi->kategori : 'kerentanan_web')),
        aiTingkat: @json(old('tingkat', isset($materi) ? $materi->tingkat : 'menengah')),
        aiUseRag: 'ya',
        aiSertakanKode: 'ya',
        aiBahasaKode: @json(old('bahasa_kode', isset($materi) ? ($materi->bahasa_kode ?: 'php') : 'php')),
        isPickingTopik: false,
        isGenerating: false,
        aiError: '',
        aiSuccess: '',

        referensiInput: parsedReferensi.join(', '),

        form: {
            judul: @json(old('judul', isset($materi) ? $materi->judul : '')),
            kategori: @json(old('kategori', isset($materi) ? $materi->kategori : 'kerentanan_web')),
            tingkat: @json(old('tingkat', isset($materi) ? $materi->tingkat : 'menengah')),
            estimasi_baca: @json(old('estimasi_baca', isset($materi) ? $materi->estimasi_baca : 6)),
            ringkasan: @json(old('ringkasan', isset($materi) ? $materi->ringkasan : '')),
            konten_penjelasan: @json(old('konten_penjelasan', isset($materi) ? $materi->konten_penjelasan : '')),
            contoh_kode_rentan: @json(old('contoh_kode_rentan', isset($materi) ? $materi->contoh_kode_rentan : '')),
            contoh_kode_aman: @json(old('contoh_kode_aman', isset($materi) ? $materi->contoh_kode_aman : '')),
            bahasa_kode: @json(old('bahasa_kode', isset($materi) ? ($materi->bahasa_kode ?: 'php') : 'php')),
            langkah_mitigasi: parsedMitigasi.length ? parsedMitigasi : [''],
            referensi_standar: parsedReferensi,
            poin_kunci: parsedPoin.length ? parsedPoin : [''],
            rag_sources: parsedRag,
            is_aktif: @json((bool) old('is_aktif', isset($materi) ? $materi->is_aktif : true)),
        },

        syncReferensi() {
            this.form.referensi_standar = this.referensiInput
                .split(',')
                .map(s => s.trim())
                .filter(s => s.length > 0);
        },

        async pickRandomTopik() {
            this.isPickingTopik = true;
            this.aiError = '';
            try {
                const url = '{{ route('admin.ensiklopedia.random-topik') }}?kategori=' + encodeURIComponent(this.aiKategori);
                const resp = await fetch(url, {
                    headers: { 'Accept': 'application/json' }
                });
                const data = await resp.json();
                if (data.topik) {
                    this.aiTopik = data.topik;
                }
            } catch (e) {
                this.aiError = 'Gagal mengambil rekomendasi topik.';
            } finally {
                this.isPickingTopik = false;
            }
        },

        async generateMateri() {
            if (window.rsRequireAiConfig && !window.rsRequireAiConfig('Generator Materi Ensiklopedia AI')) {
                return;
            }
            if (!this.aiTopik || !this.aiTopik.trim()) {
                this.aiError = 'Masukkan topik materi terlebih dahulu atau klik tombol "Rekomendasi Topik AI".';
                return;
            }
            this.isGenerating = true;
            this.aiError = '';
            this.aiSuccess = '';

            try {
                const resp = await fetch('{{ route('admin.ensiklopedia.generate-ai') }}', {
                    method: 'POST',
                    headers: {
                        'Content-Type': 'application/json',
                        'Accept': 'application/json',
                        'X-CSRF-TOKEN': '{{ csrf_token() }}'
                    },
                    body: JSON.stringify({
                        topik: this.aiTopik,
                        kategori: this.aiKategori,
                        tingkat: this.aiTingkat,
                        use_rag: this.aiUseRag,
                        sertakan_kode: this.aiSertakanKode,
                        bahasa_kode: this.aiBahasaKode,
                    })
                });

                const res = await resp.json();
                if (!resp.ok || res.status !== 'success') {
                    this.aiError = res.message || 'Gagal men-generate materi dengan AI.';
                    return;
                }

                const d = res.data;
                this.form.judul = d.judul || this.aiTopik;
                this.form.kategori = d.kategori || this.aiKategori;
                this.form.tingkat = d.tingkat || this.aiTingkat;
                this.form.estimasi_baca = d.estimasi_baca || 6;
                this.form.ringkasan = d.ringkasan || '';
                this.form.konten_penjelasan = d.konten_penjelasan || '';
                this.form.contoh_kode_rentan = d.contoh_kode_rentan || '';
                this.form.contoh_kode_aman = d.contoh_kode_aman || '';
                this.form.bahasa_kode = d.bahasa_kode || this.aiBahasaKode;
                this.form.langkah_mitigasi = Array.isArray(d.langkah_mitigasi) && d.langkah_mitigasi.length ? d.langkah_mitigasi : [''];
                this.form.poin_kunci = Array.isArray(d.poin_kunci) && d.poin_kunci.length ? d.poin_kunci : [''];
                this.form.referensi_standar = Array.isArray(d.referensi_standar) ? d.referensi_standar : [];
                this.referensiInput = this.form.referensi_standar.join(', ');
                this.form.rag_sources = Array.isArray(d.rag_sources) ? d.rag_sources : [];

                this.aiSuccess = res.rag_used
                    ? 'Materi berhasil disusun oleh AI berdasarkan referensi Dataset RAG Keamanan Siber!'
                    : 'Materi berhasil disusun oleh AI!';
            } catch (e) {
                this.aiError = 'Terjadi kesalahan jaringan saat menghubungi generator AI.';
            } finally {
                this.isGenerating = false;
            }
        },

        prepareSubmit() {
            this.syncReferensi();
        },

        submitForm() {
            this.prepareSubmit();
            document.getElementById('formEnsiklopedia').submit();
        }
    };
}
</script>
@endsection
