{{--
    ai-options.blade.php
    Komponen pilihan mode AI & RAG untuk form analisis.
    Alpine data: aiOptions() di bawah.
--}}
<div class="rs-panel" x-data="aiOptions()" x-init="checkAiHealth()">
    <p class="text-sm font-semibold mb-4" style="color:var(--rs-text);">Opsi analisis AI</p>

    {{-- Status AI ──────────────────────────────────────── --}}
    <div class="flex items-center gap-3 mb-4 p-3 rounded-md text-xs"
         :class="aiStatus === 'available'
             ? 'rs-status'
             : (aiStatus === 'checking' ? '' : '')"
         style="background:var(--rs-surface-2);border:1px solid var(--rs-border);">

        {{-- Spinner / dot --}}
        <template x-if="aiStatus === 'checking'">
            <span class="w-4 h-4 rounded-full border-2 border-t-transparent animate-spin shrink-0"
                  style="border-color:var(--rs-border-strong);border-top-color:var(--rs-red-400);"
                  aria-label="Memeriksa AI"></span>
        </template>
        <template x-if="aiStatus === 'available'">
            <span class="rs-status-dot shrink-0" style="background:var(--rs-success);" aria-hidden="true"></span>
        </template>
        <template x-if="aiStatus === 'unavailable' || aiStatus === 'error'">
            <span class="rs-status-dot shrink-0" style="background:var(--rs-danger);" aria-hidden="true"></span>
        </template>

        <div class="min-w-0">
            <span :class="aiStatus === 'available' ? '' : ''"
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
            <div class="rs-choice-card peer-checked:rs-choice-card-selected h-full">
                <div class="flex items-center gap-2 mb-1.5">
                    <svg class="w-4 h-4 shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24"
                         style="color:var(--rs-text-2);" aria-hidden="true">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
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
            <div class="rs-choice-card peer-checked:rs-choice-card-selected h-full">
                <div class="flex items-center gap-2 mb-1.5">
                    <svg class="w-4 h-4 shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24"
                         style="color:var(--rs-text-2);" aria-hidden="true">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                              d="M13 10V3L4 14h7v7l9-11h-7z"/>
                    </svg>
                    <h4 class="text-sm font-semibold" style="color:var(--rs-text);">Scan tanpa AI</h4>
                </div>
                <p class="text-xs leading-relaxed" style="color:var(--rs-text-3);">
                    Parsing dan eksploitasi script saja. Lebih cepat, tanpa analisis AI.
                </p>
            </div>
        </label>
    </div>

    {{-- Opsi RAG (hanya saat AI dipilih) ─────────────── --}}
    <div x-show="modeAi === 'dengan_ai'" x-transition class="space-y-4">

        {{-- Pilihan Model --}}
        <template x-if="availableModels.length > 0">
            <div>
                <label class="block text-xs font-medium mb-1.5" style="color:var(--rs-text-2);"
                       for="select-model-ai">Model AI yang digunakan</label>
                <select id="select-model-ai" name="model_ai" x-model="selectedModel" class="rs-input w-full">
                    <template x-for="m in availableModels" :key="m.id">
                        <option :value="m.id"
                                x-text="m.name + ' (' + m.provider + ')'"
                                :selected="m.id === selectedModel"></option>
                    </template>
                </select>
            </div>
        </template>

        {{-- Sumber Knowledge Base --}}
        <div>
            <p class="text-xs font-medium mb-2" style="color:var(--rs-text-2);">Sumber knowledge base (RAG)</p>
            <div class="grid grid-cols-1 md:grid-cols-2 gap-3">
                <label class="relative cursor-pointer">
                    <input type="radio" name="mode_rag" value="dengan_rag"
                           class="peer sr-only" x-model="modeRag" checked>
                    <div class="rs-choice-card peer-checked:rs-choice-card-selected">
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
                    <div class="rs-choice-card peer-checked:rs-choice-card-selected">
                        <h4 class="text-xs font-semibold mb-1" style="color:var(--rs-text);">Tanpa RAG</h4>
                        <p class="text-[11px] leading-relaxed" style="color:var(--rs-text-3);">
                            Analisis berdasarkan pengetahuan AI saja tanpa mengacu dataset lokal.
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
