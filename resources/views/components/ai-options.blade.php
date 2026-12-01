{{--
    ai-options.blade.php
    Komponen pilihan mode AI & RAG untuk form analisis.
    Menggunakan Combobox Opaque dengan pencarian, keyboard navigation, ikon centang, dan bottom-sheet di ponsel.
--}}
<div class="rs-panel" x-data="aiOptions()" x-init="checkAiHealth()">
    <p class="text-sm font-semibold mb-4" style="color:var(--rs-text);">Opsi analisis AI</p>

    {{-- Status AI (Hijau saat tersedia, Merah-bahaya saat gagal) ── --}}
    <div class="flex items-center gap-3 mb-4 p-3 rounded-md text-xs"
         :style="aiStatus === 'available'
             ? 'background:var(--rs-success-bg);border:1px solid var(--rs-success-border);'
             : (aiStatus === 'checking'
                 ? 'background:var(--rs-surface-2);border:1px solid var(--rs-border);'
                 : 'background:var(--rs-danger-bg);border:1px solid var(--rs-danger-border);')">

        <template x-if="aiStatus === 'checking'">
            <span class="w-4 h-4 rounded-full border-2 border-t-transparent animate-spin shrink-0"
                  style="border-color:var(--rs-border-strong);border-top-color:var(--rs-info);"
                  aria-label="Memeriksa AI"></span>
        </template>
        <template x-if="aiStatus === 'available'">
            <span class="rs-status-dot shrink-0" style="background:var(--rs-success);" aria-hidden="true"></span>
        </template>
        <template x-if="aiStatus === 'unavailable' || aiStatus === 'error'">
            <span class="rs-status-dot shrink-0" style="background:var(--rs-danger);" aria-hidden="true"></span>
        </template>

        <div class="min-w-0">
            <span class="font-medium"
                  :style="aiStatus === 'available'
                      ? 'color:var(--rs-success);'
                      : (aiStatus === 'checking'
                          ? 'color:var(--rs-text-2);'
                          : 'color:var(--rs-danger);')"
                  x-text="aiMessage"></span>
            <span x-show="aiProvider"
                  class="block mt-0.5" style="color:var(--rs-text-3);"
                  x-text="aiProvider + ' · ' + aiModel"></span>
        </div>
    </div>

    {{-- Mode Analisis ─────────────────────────────────── --}}
    <div class="grid grid-cols-1 md:grid-cols-2 gap-3 mb-4">
        {{-- Dengan AI --}}
        <label class="relative cursor-pointer"
               :class="aiStatus !== 'available' ? 'opacity-50 pointer-events-none' : ''">
            <input type="radio" name="mode_ai" value="dengan_ai"
                   class="peer sr-only" x-model="modeAi"
                   :disabled="aiStatus !== 'available'">
            <div class="rs-choice-card h-full" :class="modeAi === 'dengan_ai' ? 'selected' : ''">
                <div class="flex items-center gap-2 mb-1.5">
                    <svg class="w-4 h-4 shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24"
                         style="color:var(--rs-text-2);" aria-hidden="true">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.75"
                              d="M9.75 17L9 20l-1 1h8l-1-1-.75-3M3 13h18M5 17h14a2 2 0 002-2V5a2 2 0 00-2-2H5a2 2 0 00-2 2v10a2 2 0 002 2z"/>
                    </svg>
                    <h4 class="text-sm font-semibold" style="color:var(--rs-text);">Scan + AI</h4>
                </div>
                <p class="text-xs leading-relaxed" style="color:var(--rs-text-3);">
                    Analisis menggunakan RAG + AI untuk hasil yang lebih mendalam.
                </p>
            </div>
        </label>

        {{-- Tanpa AI --}}
        <label class="relative cursor-pointer">
            <input type="radio" name="mode_ai" value="tanpa_ai"
                   class="peer sr-only" x-model="modeAi">
            <div class="rs-choice-card h-full" :class="modeAi === 'tanpa_ai' ? 'selected' : ''">
                <div class="flex items-center gap-2 mb-1.5">
                    <svg class="w-4 h-4 shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24"
                         style="color:var(--rs-text-2);" aria-hidden="true">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.75"
                              d="M13 10V3L4 14h7v7l9-11h-7z"/>
                    </svg>
                    <h4 class="text-sm font-semibold" style="color:var(--rs-text);">Scan tanpa AI</h4>
                </div>
                <p class="text-xs leading-relaxed" style="color:var(--rs-text-3);">
                    Parsing dan pemeriksaan teknis cepat tanpa analisis AI.
                </p>
            </div>
        </label>
    </div>

    {{-- Opsi RAG & Combobox Model AI ─────────────── --}}
    <div x-show="modeAi === 'dengan_ai'" x-transition class="space-y-4">

        {{-- Combobox Model AI (Opaque, Pencarian, Keyboard Nav, Centang, Bottom Sheet di Mobile) --}}
        <template x-if="availableModels.length > 0">
            <div class="relative"
                 @keydown.escape.window="if (comboOpen) { comboOpen = false; $refs.modelTrigger && $refs.modelTrigger.focus(); }">
                <label class="block text-xs font-medium mb-1.5" style="color:var(--rs-text-2);">
                    Model AI yang digunakan
                </label>
                <input type="hidden" name="model_ai" :value="selectedModel">

                <button x-ref="modelTrigger"
                        type="button"
                        @click="toggleCombo()"
                        @keydown.arrow-down.prevent="openAndMove(1)"
                        @keydown.arrow-up.prevent="openAndMove(-1)"
                        class="rs-input w-full flex items-center justify-between text-left cursor-pointer"
                        aria-haspopup="listbox"
                        :aria-expanded="comboOpen">
                    <span class="truncate text-sm" style="color: var(--rs-text);" x-text="selectedModelLabel()"></span>
                    <svg class="w-4 h-4 flex-shrink-0 transition-transform duration-150"
                         :class="comboOpen ? 'rotate-180' : ''"
                         style="color: var(--rs-text-3);" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.75" d="m6 9 6 6 6-6"/>
                    </svg>
                </button>

                {{-- Backdrop untuk Bottom Sheet di Ponsel (< 768px) --}}
                <div x-show="comboOpen"
                     @click="comboOpen = false"
                     class="md:hidden fixed inset-0"
                     style="background: rgba(0,0,0,0.55); z-index: calc(var(--rs-z-modal) - 1);"
                     x-cloak></div>

                {{-- Panel Opaque Combobox (Desktop Dropdown / Mobile Bottom Sheet) --}}
                <div x-show="comboOpen"
                     @click.outside="comboOpen = false"
                     class="rs-dropdown-panel fixed md:absolute left-0 right-0 bottom-0 md:bottom-auto md:top-full md:mt-1.5 w-full"
                     style="z-index: var(--rs-z-modal);"
                     role="listbox"
                     aria-label="Daftar model AI"
                     x-cloak>

                    {{-- Handle Bottom Sheet Mobile --}}
                    <div class="md:hidden pt-2 pb-1 flex flex-col items-center">
                        <span class="w-10 h-1 rounded-full" style="background: var(--rs-border-strong);"></span>
                        <span class="text-xs font-semibold mt-2" style="color: var(--rs-text);">Pilih Model AI</span>
                    </div>

                    {{-- Pencarian Model (tampil bila > 5 model) --}}
                    <div x-show="availableModels.length > 5" class="p-2" style="border-bottom: 1px solid var(--rs-border-subtle);">
                        <input x-ref="modelSearchInput"
                               type="text"
                               x-model="modelQuery"
                               @keydown.arrow-down.prevent="moveActive(1)"
                               @keydown.arrow-up.prevent="moveActive(-1)"
                               @keydown.enter.prevent="selectActive()"
                               placeholder="Cari nama model atau provider..."
                               class="rs-input w-full text-xs"
                               style="height: 34px; background: var(--rs-surface-2);">
                    </div>

                    {{-- Daftar Opsi --}}
                    <div class="max-h-60 overflow-y-auto p-1 space-y-0.5">
                        <template x-for="(m, idx) in filteredModels" :key="m.id">
                            <button type="button"
                                    role="option"
                                    :aria-selected="m.id === selectedModel"
                                    :data-active="idx === activeIndex"
                                    @click="chooseModel(m.id)"
                                    @mouseenter="activeIndex = idx"
                                    class="rs-dropdown-item">
                                <div class="min-w-0 flex-1 pr-2">
                                    <p class="text-xs font-medium truncate" style="color: var(--rs-text);" x-text="m.name"></p>
                                    <p class="text-[11px] truncate" style="color: var(--rs-text-3);" x-text="m.provider"></p>
                                </div>
                                <svg x-show="m.id === selectedModel" class="w-4 h-4 flex-shrink-0" style="color: var(--rs-text);" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true">
                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M5 13l4 4L19 7"/>
                                </svg>
                            </button>
                        </template>
                        <div x-show="filteredModels.length === 0" class="px-3 py-4 text-center text-xs" style="color: var(--rs-text-3);">
                            Tidak ada model yang cocok dengan pencarian.
                        </div>
                    </div>
                </div>
            </div>
        </template>

        {{-- Sumber Knowledge Base --}}
        <div>
            <p class="text-xs font-medium mb-2" style="color:var(--rs-text-2);">Sumber knowledge base (RAG)</p>
            <div class="grid grid-cols-1 md:grid-cols-2 gap-3">
                <label class="relative cursor-pointer">
                    <input type="radio" name="mode_rag" value="dengan_rag"
                           class="peer sr-only" x-model="modeRag" checked>
                    <div class="rs-choice-card" :class="modeRag === 'dengan_rag' ? 'selected' : ''">
                        <h4 class="text-xs font-semibold mb-1" style="color:var(--rs-text);">Dengan RAG</h4>
                        <p class="text-[11px] leading-relaxed mb-1.5" style="color:var(--rs-text-3);">Menggunakan dataset terpercaya:</p>
                        <div class="flex flex-wrap gap-1">
                            <span class="rs-tag">NVD CVE</span>
                            <span class="rs-tag">MITRE ATT&amp;CK</span>
                            <span class="rs-tag">CAPEC</span>
                            <span class="rs-tag">CWE</span>
                            <span class="rs-tag">OWASP</span>
                        </div>
                    </div>
                </label>
                <label class="relative cursor-pointer">
                    <input type="radio" name="mode_rag" value="tanpa_rag"
                           class="peer sr-only" x-model="modeRag">
                    <div class="rs-choice-card" :class="modeRag === 'tanpa_rag' ? 'selected' : ''">
                        <h4 class="text-xs font-semibold mb-1" style="color:var(--rs-text);">Tanpa RAG</h4>
                        <p class="text-[11px] leading-relaxed" style="color:var(--rs-text-3);">
                            Analisis berdasarkan pengetahuan model AI saja tanpa mengacu dataset RAG.
                        </p>
                    </div>
                </label>
            </div>
        </div>
    </div>
</div>

<script>
function aiOptions() {
    return {
        aiStatus: 'checking',
        aiMessage: 'Memeriksa koneksi AI…',
        aiProvider: '',
        aiModel: '',
        modeAi: 'dengan_ai',
        modeRag: 'dengan_rag',
        availableModels: [],
        selectedModel: '',
        comboOpen: false,
        modelQuery: '',
        activeIndex: 0,

        get filteredModels() {
            const q = this.modelQuery.trim().toLowerCase();
            if (!q) return this.availableModels;
            return this.availableModels.filter(m =>
                (m.name && m.name.toLowerCase().includes(q)) ||
                (m.provider && m.provider.toLowerCase().includes(q)) ||
                (m.id && m.id.toLowerCase().includes(q))
            );
        },

        selectedModelLabel() {
            const found = this.availableModels.find(m => m.id === this.selectedModel);
            if (found) return found.name + ' (' + found.provider + ')';
            return this.selectedModel || 'Pilih model AI';
        },

        toggleCombo() {
            this.comboOpen = !this.comboOpen;
            if (this.comboOpen) {
                this.modelQuery = '';
                const idx = this.filteredModels.findIndex(m => m.id === this.selectedModel);
                this.activeIndex = idx >= 0 ? idx : 0;
                this.$nextTick(() => {
                    if (this.$refs.modelSearchInput && window.innerWidth >= 768) {
                        this.$refs.modelSearchInput.focus();
                    }
                });
            }
        },

        openAndMove(step) {
            if (!this.comboOpen) {
                this.toggleCombo();
            } else {
                this.moveActive(step);
            }
        },

        moveActive(step) {
            const len = this.filteredModels.length;
            if (len === 0) return;
            this.activeIndex = (this.activeIndex + step + len) % len;
        },

        selectActive() {
            const item = this.filteredModels[this.activeIndex];
            if (item) this.chooseModel(item.id);
        },

        chooseModel(id) {
            this.selectedModel = id;
            this.comboOpen = false;
            this.$nextTick(() => {
                if (this.$refs.modelTrigger) this.$refs.modelTrigger.focus();
            });
        },

        async checkAiHealth() {
            try {
                const r = await fetch('{{ route("api.ai-health") }}', {
                    headers: { 'Accept': 'application/json', 'X-Requested-With': 'XMLHttpRequest' }
                });
                const d = await r.json();
                this.aiStatus = d.status;
                this.aiMessage = d.message;
                this.aiProvider = d.provider || '';
                this.aiModel = d.model || '';
                this.availableModels = d.available_models || [];
                this.selectedModel = d.model || '';
                if (d.status !== 'available') this.modeAi = 'tanpa_ai';
            } catch (e) {
                this.aiStatus = 'error';
                this.aiMessage = 'Gagal memeriksa koneksi AI.';
                this.modeAi = 'tanpa_ai';
            }
        }
    }
}
</script>
