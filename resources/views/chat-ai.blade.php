@extends('layouts.app')
@section('title', 'Tanya AI — RedSim')
@section('header', 'Tanya AI')
@section('subheader', 'Asisten keamanan siber dan panduan interaktif platform RedSim (Triple RAG + Multimodal)')
@section('page_feature', 'chat-ai')

@section('content')
<div class="flex flex-col h-[calc(100dvh-12.5rem)] md:h-[calc(100dvh-10.5rem)] min-h-[420px] rounded-xl overflow-hidden min-w-0"
     style="background:var(--rs-surface-1);border:1px solid var(--rs-border);"
     x-data="chatApp()"
     x-init="init()"
     @paste.window="handlePaste($event)"
     @dragover.prevent="isDragging = true"
     @dragleave.prevent="isDragging = false"
     @drop.prevent="handleDrop($event)">

    {{-- Status Banner --}}
    <div class="px-4 sm:px-5 py-3 flex items-center justify-between flex-wrap gap-2"
         style="background:var(--rs-surface-2);border-bottom:1px solid var(--rs-border);">
        <div class="flex items-center gap-2.5 flex-wrap">
            <span class="w-2 h-2 rounded-full shrink-0" style="background:var(--rs-success);"></span>
            <span class="text-sm font-semibold" style="color:var(--rs-text);">Asisten Keamanan &amp; Panduan RedSim</span>
            <span class="badge-ai">Triple RAG Aktif</span>
            <span class="text-[11px] px-2 py-0.5 rounded-md font-medium"
                  style="background:var(--rs-surface-3);color:var(--rs-text-2);border:1px solid var(--rs-border);">
                Gambar &amp; PDF
            </span>
        </div>
        <div class="flex items-center gap-3 flex-wrap">
            <div class="text-xs hidden md:flex items-center gap-1.5" style="color:var(--rs-text-3);">
                <svg class="w-3.5 h-3.5 shrink-0" style="color:var(--rs-success);" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.75" d="M9 12l2 2 4-4m5.618-4.016A11.955 11.955 0 0112 2.944a11.955 11.955 0 01-8.618 3.04A12.02 12.02 0 003 9c0 5.591 3.824 10.29 9 11.622 5.176-1.332 9-6.03 9-11.622 0-1.042-.133-2.052-.382-3.016z"/>
                </svg>
                <span>Pengetahuan Sistem RedSim, NVD CVE, CWE/CAPEC/OWASP</span>
            </div>
            <button type="button"
                    x-show="messages.length > 0"
                    style="display:none;background:var(--rs-surface-1);border:1px solid var(--rs-border);color:var(--rs-text-2);"
                    @click="clearHistory()"
                    class="inline-flex items-center gap-1.5 px-2.5 py-1.5 rounded-lg text-xs font-medium transition-colors hover:opacity-90">
                <svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.75" d="M19 7l-.867 12.142A2 2 0 0116.138 21H7.862a2 2 0 01-1.995-1.858L5 7m5 4v6m4-6v6m1-10V4a1 1 0 00-1-1h-4a1 1 0 00-1 1v3M4 7h16"/>
                </svg>
                <span>Bersihkan</span>
            </button>
        </div>
    </div>

    {{-- Chat History --}}
    <div class="flex-1 overflow-y-auto p-4 sm:p-6 space-y-5" id="chat-container">
        {{-- Welcome Message --}}
        <div class="flex gap-3 sm:gap-4 min-w-0">
            <div class="w-9 h-9 sm:w-10 sm:h-10 rounded-xl flex items-center justify-center shrink-0"
                 style="background:var(--rs-surface-3);border:1px solid var(--rs-border-strong);color:var(--rs-text);">
                <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.75" d="M9 12l2 2 4-4m5.618-4.016A11.955 11.955 0 0112 2.944a11.955 11.955 0 01-8.618 3.04A12.02 12.02 0 003 9c0 5.591 3.824 10.29 9 11.622 5.176-1.332 9-6.03 9-11.622 0-1.042-.133-2.052-.382-3.016z"/>
                </svg>
            </div>
            <div class="rounded-2xl rounded-tl-sm px-4 sm:px-5 py-4 max-w-[92%] sm:max-w-[88%] min-w-0"
                 style="background:var(--rs-surface-2);border:1px solid var(--rs-border);">
                <div class="flex items-center gap-2 mb-2 flex-wrap">
                    <span class="text-xs font-semibold" style="color:var(--rs-text);">RedSim AI Assistant</span>
                    <span class="badge-ai">Panduan Aplikasi &amp; Analisis Siber</span>
                </div>
                <p class="text-sm leading-relaxed" style="color:var(--rs-text-2);">
                    Halo! Saya memahami seluruh fitur dan alur kerja RedSim sekaligus terhubung dengan basis pengetahuan keamanan siber (NVD CVE, CWE, CAPEC, OWASP). Anda dapat mengunggah <strong>gambar</strong> atau <strong>dokumen PDF</strong> (atau tempel tangkapan layar dengan <code class="px-1.5 py-0.5 rounded text-xs font-mono" style="background:var(--rs-surface-3);color:var(--rs-text);">Ctrl+V</code>) untuk meminta penjelasan temuan scan, log error, maupun potongan kode.
                </p>
                {{-- Quick Suggestion Chips --}}
                <div class="mt-3 pt-3 flex flex-wrap gap-2" style="border-top:1px solid var(--rs-border);">
                    <button type="button" @click="quickAsk('Bagaimana cara memantau hingga 5 halaman sekaligus di fitur Monitor Aktif RedSim?')"
                            class="text-xs px-3 py-2 rounded-lg border transition-colors text-left min-h-[36px]"
                            style="background:var(--rs-surface-1);border-color:var(--rs-border);color:var(--rs-text-2);">
                        Cara memantau 5 halaman di Monitor Aktif?
                    </button>
                    <button type="button" @click="quickAsk('Mengapa Skor Keamanan AI pada laporan berbeda dengan Skor Reputasi VirusTotal/URLScan?')"
                            class="text-xs px-3 py-2 rounded-lg border transition-colors text-left min-h-[36px]"
                            style="background:var(--rs-surface-1);border-color:var(--rs-border);color:var(--rs-text-2);">
                        Beda Skor Keamanan AI vs Skor Reputasi?
                    </button>
                    <button type="button" @click="quickAsk('Jelaskan cara menggunakan fitur Insiden & Remediasi (SOC) di RedSim beserta tahapannya.')"
                            class="text-xs px-3 py-2 rounded-lg border transition-colors text-left min-h-[36px]"
                            style="background:var(--rs-surface-1);border-color:var(--rs-border);color:var(--rs-text-2);">
                        Panduan Insiden &amp; Remediasi?
                    </button>
                    <button type="button" @click="quickAsk('Apa perbedaan mode Scan Biasa vs Scan Intens di RedSim?')"
                            class="text-xs px-3 py-2 rounded-lg border transition-colors text-left min-h-[36px]"
                            style="background:var(--rs-surface-1);border-color:var(--rs-border);color:var(--rs-text-2);">
                        Scan Biasa vs Intens?
                    </button>
                </div>
            </div>
        </div>

        {{-- Dynamic Messages --}}
        <template x-for="(msg, index) in visibleMessages" :key="index">
            <div class="flex gap-3 sm:gap-4 min-w-0" :class="msg.role === 'user' ? 'flex-row-reverse' : ''">
                <div class="w-9 h-9 sm:w-10 sm:h-10 rounded-xl flex items-center justify-center shrink-0"
                     :style="msg.role === 'user'
                        ? 'background:var(--rs-surface-2);border:1px solid var(--rs-border);color:var(--rs-text-2);'
                        : 'background:var(--rs-surface-3);border:1px solid var(--rs-border-strong);color:var(--rs-text);'">
                    <template x-if="msg.role === 'user'">
                        <span class="text-xs font-bold">{{ strtoupper(substr(Auth::user()->name, 0, 1)) }}</span>
                    </template>
                    <template x-if="msg.role === 'ai'">
                        <svg class="w-4 h-4 sm:w-5 sm:h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.75" d="M13 10V3L4 14h7v7l9-11h-7z"/>
                        </svg>
                    </template>
                </div>

                <div class="rounded-2xl px-4 sm:px-5 py-3.5 sm:py-4 max-w-[92%] sm:max-w-[85%] min-w-0 overflow-hidden break-words"
                     :style="msg.role === 'user'
                        ? 'background:var(--rs-surface-3);border:1px solid var(--rs-border-strong);color:var(--rs-text);border-top-right-radius:0.25rem;'
                        : 'background:var(--rs-surface-2);border:1px solid var(--rs-border);color:var(--rs-text);border-top-left-radius:0.25rem;'">

                    {{-- Multi-Image Attachment Grid in User Bubble --}}
                    <template x-if="(msg.imagePreviews && msg.imagePreviews.length > 0) || msg.imagePreview">
                        <div class="mb-3 grid gap-2"
                             :class="((msg.imagePreviews && msg.imagePreviews.length > 1) ? 'grid-cols-2 sm:grid-cols-3' : 'grid-cols-1')">
                            <template x-for="(imgSrc, imgIdx) in (msg.imagePreviews && msg.imagePreviews.length > 0 ? msg.imagePreviews : [msg.imagePreview])" :key="imgIdx">
                                <img :src="imgSrc" :alt="'Lampiran gambar ' + (imgIdx + 1)"
                                     class="max-h-56 w-full rounded-xl border object-cover"
                                     style="border-color:var(--rs-border-strong);background:var(--rs-surface-1);">
                            </template>
                        </div>
                    </template>

                    {{-- Multi-PDF chips in user bubble --}}
                    <template x-if="(msg.pdfNames && msg.pdfNames.length > 0) || msg.pdfName">
                        <div class="mb-2 flex flex-wrap gap-1.5">
                            <template x-for="(pName, pIdx) in (msg.pdfNames && msg.pdfNames.length > 0 ? msg.pdfNames : [msg.pdfName])" :key="pIdx">
                                <span class="inline-flex items-center gap-1.5 px-2.5 py-1 rounded-md text-[11px] font-medium max-w-full"
                                      style="background:var(--rs-info-bg);color:var(--rs-info);border:1px solid var(--rs-info-border);">
                                    <svg class="w-3.5 h-3.5 shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.75" d="M7 21h10a2 2 0 002-2V9.414a1 1 0 00-.293-.707l-5.414-5.414A1 1 0 0012.586 3H7a2 2 0 00-2 2v14a2 2 0 002 2z"/>
                                    </svg>
                                    <span class="truncate max-w-[220px]" x-text="pName"></span>
                                </span>
                            </template>
                        </div>
                    </template>

                    <div class="text-sm leading-relaxed"
                         :class="msg.role === 'ai' ? 'rs-md-content' : ''"
                         :data-raw-md="msg.role === 'ai' ? msg.content : null"
                         x-html="formatMessage(msg.content, msg.role)"></div>

                    <template x-if="msg.role === 'ai' && (msg.ragUsed || msg.imageUsed || msg.pdfUsed || msg.contextUsed)">
                        <div class="mt-3 pt-2.5 flex flex-wrap items-center gap-1.5" style="border-top:1px solid var(--rs-border);">
                            <div class="flex items-center gap-1 text-[11px] font-semibold" style="color:var(--rs-text-2)">
                                <svg class="w-3.5 h-3.5 shrink-0" style="color:var(--rs-success);" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 12l2 2 4-4m5.618-4.016A11.955 11.955 0 0112 2.944a11.955 11.955 0 01-8.618 3.04A12.02 12.02 0 003 9c0 5.591 3.824 10.29 9 11.622 5.176-1.332 9-6.03 9-11.622 0-1.042-.133-2.052-.382-3.016z"/>
                                </svg>
                                <span>Sumber Konteks:</span>
                            </div>

                            <template x-if="msg.pdfUsed">
                                <span class="inline-flex items-center gap-1 px-2 py-0.5 rounded-md text-[10px] font-medium"
                                      style="background:var(--rs-warning-bg);color:var(--rs-warning);border:1px solid var(--rs-warning-border);">
                                    <span>Dokumen PDF</span>
                                </span>
                            </template>

                            <template x-if="msg.imageUsed">
                                <span class="inline-flex items-center gap-1 px-2 py-0.5 rounded-md text-[10px] font-medium"
                                      style="background:var(--rs-success-bg);color:var(--rs-success);border:1px solid var(--rs-success-border);">
                                    <span>Analisis Visual</span>
                                </span>
                            </template>

                            <template x-if="msg.contextUsed">
                                <span class="inline-flex items-center gap-1 px-2 py-0.5 rounded-md text-[10px] font-medium"
                                      style="background:var(--rs-info-bg);color:var(--rs-info);border:1px solid var(--rs-info-border);">
                                    <span>Konteks Halaman</span>
                                </span>
                            </template>

                            <template x-if="msg.ragDetails && msg.ragDetails.app_doc_count > 0">
                                <span class="inline-flex items-center gap-1 px-2 py-0.5 rounded-md text-[10px] font-medium"
                                      style="background:var(--rs-surface-3);color:var(--rs-text-2);border:1px solid var(--rs-border);">
                                    <span>Panduan RedSim (<span x-text="msg.ragDetails.app_doc_count"></span>)</span>
                                </span>
                            </template>

                            <template x-if="msg.ragDetails && msg.ragDetails.general_count > 0">
                                <span class="inline-flex items-center gap-1 px-2 py-0.5 rounded-md text-[10px] font-medium"
                                      style="background:var(--rs-success-bg);color:var(--rs-success);border:1px solid var(--rs-success-border);">
                                    <span>RAG Keamanan (<span x-text="msg.ragDetails.general_count"></span>)</span>
                                </span>
                            </template>

                            <template x-if="msg.ragDetails && msg.ragDetails.nvd_count > 0 && msg.ragDetails.nvd_cves">
                                <span class="inline-flex items-center gap-1 px-2 py-0.5 rounded-md text-[10px] font-medium font-mono"
                                      style="background:var(--rs-info-bg);color:var(--rs-info);border:1px solid var(--rs-info-border);">
                                    <span>NVD: <span x-text="msg.ragDetails.nvd_cves.join(', ')"></span></span>
                                </span>
                            </template>

                            <template x-if="!msg.ragDetails && msg.ragUsed">
                                <span class="text-[10px] font-semibold" style="color:var(--rs-success);">Referensi RAG</span>
                            </template>
                        </div>
                    </template>
                </div>
            </div>
        </template>

        {{-- Loading indicator --}}
        <div class="flex gap-3 sm:gap-4" x-show="isLoading" style="display: none;">
            <div class="w-9 h-9 sm:w-10 sm:h-10 rounded-xl flex items-center justify-center shrink-0"
                 style="background:var(--rs-surface-3);border:1px solid var(--rs-border-strong);color:var(--rs-text);">
                <svg class="w-4 h-4 sm:w-5 sm:h-5 animate-spin" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.75" d="M4 4v5h.582m15.356 2A8.001 8.001 0 004.582 9m0 0H9m11 11v-5h-.581m0 0a8.003 8.003 0 01-15.357-2m15.357 2H15"/>
                </svg>
            </div>
            <div class="rounded-2xl rounded-tl-sm px-5 py-4" style="background:var(--rs-surface-2);border:1px solid var(--rs-border);">
                <div class="typing-dots">
                    <span></span>
                    <span></span>
                    <span></span>
                </div>
            </div>
        </div>
    </div>

    {{-- Input Area (Multi-Attachment Preview maks 3 & Upload Button) --}}
    <div class="p-3.5 sm:p-4" style="background:var(--rs-surface-2);border-top:1px solid var(--rs-border);">
        {{-- Attached Files Preview Bar (maks 3 gambar/PDF) --}}
        <div x-show="attachments.length > 0" style="display:none;background:var(--rs-surface-1);border-color:var(--rs-border-strong);"
             class="mb-3 p-2.5 rounded-xl border space-y-2">
            <div class="flex items-center justify-between gap-2">
                <span class="text-xs font-semibold" style="color:var(--rs-text-2)">
                    Lampiran (<span x-text="attachments.length"></span>/3)
                </span>
                <button type="button" @click="clearAttachment()"
                        class="text-xs font-semibold px-2 py-0.5 rounded"
                        style="color:var(--rs-danger);background:transparent;">
                    Hapus semua
                </button>
            </div>
            <div class="grid grid-cols-1 sm:grid-cols-3 gap-2">
                <template x-for="(att, attIdx) in attachments" :key="att.id">
                    <div class="p-2 rounded-lg border flex items-center justify-between gap-2 min-w-0"
                         style="background:var(--rs-surface-2);border-color:var(--rs-border);">
                        <div class="flex items-center gap-2.5 min-w-0 flex-1">
                            <template x-if="att.type === 'image'">
                                <img :src="att.data" :alt="att.name" class="w-10 h-10 rounded-md object-cover border shrink-0" style="border-color:var(--rs-border);">
                            </template>
                            <template x-if="att.type === 'pdf'">
                                <div class="w-10 h-10 rounded-md flex items-center justify-center shrink-0 text-[11px] font-bold font-mono"
                                     style="background:var(--rs-info-bg);color:var(--rs-info);border:1px solid var(--rs-info-border);">
                                    PDF
                                </div>
                            </template>
                            <div class="min-w-0 flex-1">
                                <p class="text-xs font-semibold truncate" style="color:var(--rs-text)" x-text="att.name"></p>
                                <p class="text-[10px]" style="color:var(--rs-text-3)" x-text="att.type === 'pdf' ? 'Dokumen PDF' : 'Gambar siap dianalisis'"></p>
                            </div>
                        </div>
                        <button type="button" @click="removeAttachment(attIdx)"
                                :aria-label="'Hapus ' + att.name"
                                class="w-7 h-7 rounded-md text-sm font-bold border shrink-0 inline-flex items-center justify-center"
                                style="color:var(--rs-danger);border-color:var(--rs-danger-border);background:var(--rs-danger-bg);">
                            &times;
                        </button>
                    </div>
                </template>
            </div>
        </div>

        <p x-show="imageError" x-text="imageError" style="display:none;color:var(--rs-warning);" class="mb-2 text-xs font-medium"></p>

        <form @submit.prevent="sendMessage" class="relative flex items-center gap-2">
            {{-- Hidden Multi-File Input (maks 3 gambar/PDF) --}}
            <input type="file" multiple x-ref="imageInput" accept="image/png,image/jpeg,image/webp,image/gif,application/pdf"
                   class="hidden" @change="handleFileSelect($event)">

            {{-- Upload Image / PDF Button --}}
            <button type="button" @click="$refs.imageInput.click()" :disabled="isLoading || attachments.length >= 3"
                    title="Unggah hingga 3 Gambar atau Dokumen PDF (atau tekan Ctrl+V untuk tempel gambar)"
                    class="relative w-11 h-11 rounded-xl border transition-colors shrink-0 inline-flex items-center justify-center disabled:opacity-50"
                    :style="attachments.length > 0
                        ? 'background:var(--rs-info-bg);border-color:var(--rs-info-border);color:var(--rs-info);'
                        : 'background:var(--rs-surface-1);border-color:var(--rs-border);color:var(--rs-text-2);'">
                <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.8" d="M4 16l4.586-4.586a2 2 0 012.828 0L16 16m-2-2l1.586-1.586a2 2 0 012.828 0L20 14m-6-6h.01M6 20h12a2 2 0 002-2V6a2 2 0 00-2-2H6a2 2 0 00-2 2v12a2 2 0 002 2z"/>
                </svg>
                <span x-show="attachments.length > 0" x-text="attachments.length" style="display:none;background:var(--rs-info);color:#fff;"
                      class="absolute -top-1.5 -right-1.5 w-4 h-4 rounded-full text-[10px] font-bold inline-flex items-center justify-center"></span>
            </button>

            <div class="relative flex-1 min-w-0">
                <input type="text" x-model="input"
                       placeholder="Tanyakan panduan RedSim, analisis CVE, atau unggah hingga 3 gambar/PDF..."
                       :disabled="isLoading"
                       class="w-full pl-3.5 pr-12 py-3 text-base sm:text-sm rounded-xl transition-colors disabled:opacity-50"
                       style="background:var(--rs-surface-1);border:1px solid var(--rs-border);color:var(--rs-text);outline:none;">
                <button type="submit" :disabled="(!input.trim() && attachments.length === 0) || isLoading"
                        aria-label="Kirim pesan"
                        class="absolute right-1.5 top-1/2 -translate-y-1/2 w-9 h-9 rounded-lg text-white inline-flex items-center justify-center transition-opacity disabled:opacity-40 disabled:cursor-not-allowed"
                        style="background:var(--rs-red-500);">
                    <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 19l9 2-9-18-9 18 9-2zm0 0v-8"/>
                    </svg>
                </button>
            </div>
        </form>

        <div class="mt-2.5 flex flex-col sm:flex-row items-stretch sm:items-center justify-between gap-2.5">
            <select x-model="selectedModel"
                    class="px-3 py-2 rounded-lg text-base sm:text-xs font-mono transition-colors max-w-full sm:max-w-[340px] w-full sm:w-auto"
                    style="background:var(--rs-surface-1);border:1px solid var(--rs-border);color:var(--rs-text);outline:none;">
                <option value="">{{ $defaultModelName ?? 'Gunakan Model Default' }}</option>
                @foreach($availableModels as $m)
                    <option value="{{ $m['id'] }}">{{ $m['name'] }} ({{ $m['provider'] }})</option>
                @endforeach
            </select>
            <span class="text-[11px]" style="color:var(--rs-text-3);">
                Hingga 3 lampiran sekaligus: gambar (maks 5 MB/file), PDF (maks 10 MB/file), atau tempel (Ctrl+V).
            </span>
        </div>
    </div>
</div>

@push('scripts')
<script>
function chatApp() {
    const modelProviderMap = {};
    @if(isset($availableModels))
        @foreach($availableModels as $m)
            modelProviderMap['{{ $m['id'] }}'] = '{{ $m['provider'] ?? 'google' }}';
        @endforeach
    @endif
    const noVisionProviders = ['groq', 'nvidia'];

    return {
        MAX_ATTACHMENTS: 3,
        messages: [],
        input: '',
        isLoading: false,
        selectedModel: '',
        attachments: [],
        imageError: '',
        isDragging: false,

        get visibleMessages() {
            return this.messages.filter(m => m && (m.role === 'user' || m.role === 'ai'));
        },

        init() {
            this.loadSessionHistory();
            window.addEventListener('rs-chat-updated', () => {
                this.loadSessionHistory();
            });
            this.$nextTick(() => {
                if (window.MarkdownRenderer && typeof window.MarkdownRenderer.rehydrateAll === 'function') {
                    window.MarkdownRenderer.rehydrateAll();
                }
                this.scrollToBottom();
                if (window.rsRequireAiConfig && !window.RS_HAS_AI_CONFIG) {
                    setTimeout(() => window.rsShowAiConfigModal('Chat AI / Tanya AI'), 150);
                }
            });
        },

        loadSessionHistory() {
            try {
                const raw = sessionStorage.getItem('rs_chat_history');
                if (!raw) {
                    this.messages = [];
                    return;
                }
                const parsed = JSON.parse(raw);
                if (Array.isArray(parsed)) {
                    this.messages = parsed;
                }
            } catch (e) {
                this.messages = [];
            }
        },

        saveSessionHistory() {
            try {
                const toStore = this.messages.slice(-30).map(m => {
                    const clone = Object.assign({}, m);
                    // Avoid exceeding sessionStorage quota with large base64 previews
                    if (clone.imagePreview && clone.imagePreview.length > 100000) {
                        delete clone.imagePreview;
                    }
                    if (Array.isArray(clone.imagePreviews)) {
                        const kept = clone.imagePreviews.filter(src => typeof src === 'string' && src.length <= 80000);
                        if (kept.length > 0) {
                            clone.imagePreviews = kept;
                        } else {
                            delete clone.imagePreviews;
                        }
                    }
                    return clone;
                });
                sessionStorage.setItem('rs_chat_history', JSON.stringify(toStore));
                window.dispatchEvent(new CustomEvent('rs-chat-page-updated'));
            } catch (e) {}
        },

        clearHistory() {
            this.messages = [];
            try {
                sessionStorage.removeItem('rs_chat_history');
                sessionStorage.removeItem('rs_chat_context');
                window.dispatchEvent(new CustomEvent('rs-chat-page-updated'));
            } catch (e) {}
        },

        formatMessage(text, role) {
            if (role === 'user') return this.escapeHtml(text);
            if (window.MarkdownRenderer && typeof window.MarkdownRenderer.parse === 'function') {
                return window.MarkdownRenderer.parse(text);
            }
            return this.escapeHtml(text);
        },

        escapeHtml(str) {
            if (!str) return '';
            return String(str)
                .replace(/&/g, '&amp;')
                .replace(/</g, '&lt;')
                .replace(/>/g, '&gt;')
                .replace(/"/g, '&quot;')
                .replace(/\n/g, '<br>');
        },

        scrollToBottom() {
            setTimeout(() => {
                const container = document.getElementById('chat-container');
                if (container) container.scrollTop = container.scrollHeight;
            }, 50);
        },

        addFiles(fileList) {
            if (!fileList || fileList.length === 0) return;
            this.imageError = '';
            const files = Array.from(fileList);
            for (const file of files) {
                if (this.attachments.length >= this.MAX_ATTACHMENTS) {
                    this.imageError = 'Maksimal 3 gambar/berkas per pesan. Hapus salah satu lampiran terlebih dahulu untuk menambahkan yang baru.';
                    break;
                }
                if (file.type === 'application/pdf') {
                    this.processPdfFile(file);
                } else if (file.type.startsWith('image/')) {
                    this.processImageFile(file);
                } else {
                    this.imageError = 'Format berkas "' + (file.name || 'file') + '" tidak didukung. Gunakan PNG, JPG, WEBP, GIF, atau PDF.';
                }
            }
        },

        handleFileSelect(event) {
            if (event.target.files && event.target.files.length > 0) {
                this.addFiles(event.target.files);
            }
            event.target.value = '';
        },

        handleDrop(event) {
            this.isDragging = false;
            if (event.dataTransfer && event.dataTransfer.files && event.dataTransfer.files.length > 0) {
                this.addFiles(event.dataTransfer.files);
            }
        },

        handlePaste(event) {
            // Defer to right-hand Tanya AI drawer if it is currently open
            const drawer = document.getElementById('ai-sidebar');
            if (drawer && drawer.classList.contains('is-open')) return;

            const items = (event.clipboardData || window.clipboardData)?.items;
            if (!items) return;
            const pastedFiles = [];
            for (let i = 0; i < items.length; i++) {
                if (items[i].type.indexOf('image') !== -1) {
                    const file = items[i].getAsFile();
                    if (file) pastedFiles.push(file);
                }
            }
            if (pastedFiles.length > 0) {
                this.addFiles(pastedFiles);
                event.preventDefault();
            }
        },

        processImageFile(file) {
            if (this.attachments.length >= this.MAX_ATTACHMENTS) {
                this.imageError = 'Maksimal 3 gambar/berkas per pesan.';
                return;
            }
            const provider = modelProviderMap[this.selectedModel] || 'google';
            if (noVisionProviders.includes(provider)) {
                this.imageError = 'Model AI yang dipilih (' + (this.selectedModel || provider) + ') tidak mendukung analisis gambar. Silakan pilih model multimodal seperti Gemini atau GPT-4o.';
                return;
            }
            const allowed = ['image/png', 'image/jpeg', 'image/jpg', 'image/webp', 'image/gif'];
            if (!allowed.includes(file.type)) {
                this.imageError = 'Format gambar tidak didukung. Gunakan PNG, JPG, WEBP, atau GIF.';
                return;
            }
            if (file.size > 5 * 1024 * 1024) {
                this.imageError = 'Ukuran gambar "' + (file.name || 'gambar') + '" terlalu besar (maksimal 5 MB).';
                return;
            }
            const reader = new FileReader();
            reader.onload = (e) => {
                if (this.attachments.length >= this.MAX_ATTACHMENTS) {
                    this.imageError = 'Maksimal 3 gambar/berkas per pesan.';
                    return;
                }
                this.attachments.push({
                    id: Date.now() + '-' + Math.random().toString(36).slice(2, 7),
                    type: 'image',
                    data: e.target.result,
                    mime: file.type === 'image/jpg' ? 'image/jpeg' : file.type,
                    name: file.name || ('tangkapan-layar-' + (this.attachments.length + 1) + '.png'),
                });
            };
            reader.readAsDataURL(file);
        },

        processPdfFile(file) {
            if (this.attachments.length >= this.MAX_ATTACHMENTS) {
                this.imageError = 'Maksimal 3 gambar/berkas per pesan.';
                return;
            }
            if (file.type !== 'application/pdf') {
                this.imageError = 'Hanya berkas PDF yang didukung.';
                return;
            }
            if (file.size > 10 * 1024 * 1024) {
                this.imageError = 'Ukuran PDF "' + file.name + '" terlalu besar (maksimal 10 MB).';
                return;
            }
            const reader = new FileReader();
            reader.onload = (e) => {
                if (this.attachments.length >= this.MAX_ATTACHMENTS) {
                    this.imageError = 'Maksimal 3 gambar/berkas per pesan.';
                    return;
                }
                this.attachments.push({
                    id: Date.now() + '-' + Math.random().toString(36).slice(2, 7),
                    type: 'pdf',
                    data: e.target.result,
                    mime: 'application/pdf',
                    name: file.name || ('dokumen-' + (this.attachments.length + 1) + '.pdf'),
                });
            };
            reader.readAsDataURL(file);
        },

        removeAttachment(index) {
            this.attachments.splice(index, 1);
            this.imageError = '';
        },

        clearAttachment() {
            this.attachments = [];
            this.imageError  = '';
        },

        clearImage() { this.clearAttachment(); },

        quickAsk(question) {
            if (this.isLoading) return;
            this.input = question;
            this.sendMessage();
        },

        async sendMessage() {
            if (window.rsRequireAiConfig && !window.rsRequireAiConfig('Chat AI / Tanya AI')) return;
            if ((!this.input.trim() && this.attachments.length === 0) || this.isLoading) return;

            const currentAttachments = this.attachments.slice(0, this.MAX_ATTACHMENTS);
            const imageItems = currentAttachments.filter(a => a.type === 'image');
            const pdfItems   = currentAttachments.filter(a => a.type === 'pdf');

            if (imageItems.length > 0) {
                const provider = modelProviderMap[this.selectedModel] || 'google';
                if (noVisionProviders.includes(provider)) {
                    this.messages.push({
                        role: 'ai',
                        content: 'Model AI yang Anda pilih belum mendukung analisis gambar. Silakan pilih model multimodal (misalnya Gemini atau GPT-4o) atau hapus lampiran gambar.',
                        ragUsed: false
                    });
                    this.scrollToBottom();
                    return;
                }
            }

            const userMsg       = this.input.trim() || '(Melampirkan berkas untuk dianalisis)';
            const imagePreviews = imageItems.map(a => a.data);
            const pdfNames      = pdfItems.map(a => a.name);

            const historyPayload = this.visibleMessages
                .slice(-8)
                .map(m => ({
                    role: m.role === 'ai' ? 'ai' : 'user',
                    content: String(m.content || '').slice(0, 1800)
                }));

            this.messages.push({
                role: 'user',
                content: userMsg,
                imagePreviews: imagePreviews,
                imagePreview: imagePreviews[0] || null,
                imageUsed: imageItems.length > 0,
                pdfUsed: pdfItems.length > 0,
                pdfNames: pdfNames,
                pdfName: pdfNames[0] || null
            });
            this.saveSessionHistory();
            this.input = '';
            this.clearAttachment();
            this.isLoading = true;
            this.scrollToBottom();

            try {
                const payload = {
                    message: userMsg,
                    model_ai: this.selectedModel,
                    history: historyPayload
                };
                if (currentAttachments.length > 0) {
                    payload.attachments = currentAttachments.map(a => ({
                        type: a.type,
                        data: a.data,
                        mime: a.mime,
                        name: a.name
                    }));
                }

                const response = await fetch('{{ route('chat-ai.send') }}', {
                    method: 'POST',
                    headers: {
                        'Content-Type': 'application/json',
                        'X-CSRF-TOKEN': document.querySelector('meta[name="csrf-token"]').content,
                        'Accept': 'application/json'
                    },
                    body: JSON.stringify(payload)
                });
                const data = await response.json();
                if (data.status === 'success') {
                    this.messages.push({
                        role: 'ai',
                        content: data.message,
                        ragUsed: data.rag_used || false,
                        imageUsed: data.image_used || false,
                        pdfUsed: data.pdf_used || false,
                        contextUsed: data.context_used || false,
                        ragDetails: data.rag_details || null
                    });
                    this.saveSessionHistory();
                    this.$nextTick(() => {
                        if (window.MarkdownRenderer && typeof window.MarkdownRenderer.rehydrateAll === 'function') {
                            window.MarkdownRenderer.rehydrateAll();
                        }
                    });
                } else {
                    this.messages.push({
                        role: 'ai',
                        content: 'Maaf, terjadi kesalahan: ' + (data.message || 'Gagal memproses permintaan.'),
                        ragUsed: false
                    });
                }
            } catch (error) {
                this.messages.push({
                    role: 'ai',
                    content: 'Gagal terhubung ke server. Periksa koneksi jaringan Anda.',
                    ragUsed: false
                });
            } finally {
                this.isLoading = false;
                this.scrollToBottom();
            }
        }
    };
}
</script>
@endpush
@endsection
