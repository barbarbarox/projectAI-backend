{{-- Tab Browser Website Simulasi Berskala Penuh (Jelas & Responsif) --}}
<div class="rounded-xl overflow-hidden border flex flex-col"
     style="border-color:var(--rs-border-strong);background:var(--rs-surface-1);min-height:460px;">

    {{-- Tab Bar --}}
    <div class="px-3 pt-2 flex items-end justify-between gap-2 border-b"
         style="background:var(--rs-surface-3);border-color:var(--rs-border);">
        <div class="flex items-end gap-1 min-w-0">
            <div class="px-3.5 py-2 rounded-t-lg text-xs font-medium flex items-center gap-2 max-w-xs border-t border-l border-r"
                 style="background:var(--rs-surface-1);border-color:var(--rs-border);color:var(--rs-text);">
                <span class="w-2 h-2 rounded-full shrink-0"
                      :style="activeBrowser()?.alert_triggered ? 'background:var(--rs-danger);' : 'background:var(--rs-info);'"></span>
                <span class="truncate" x-text="activeBrowser()?.tab_title || 'Tab Simulasi Website Target'"></span>
            </div>
        </div>
        <div class="pb-1.5 flex items-center gap-2">
            <span class="px-2 py-0.5 rounded text-[10.5px] font-semibold"
                  style="background:var(--rs-warning-bg);color:var(--rs-warning);border:1px solid var(--rs-warning-border);">
                Pratinjau Render Simulasi
            </span>
        </div>
    </div>

    {{-- Address Bar --}}
    <div class="px-3 py-2 border-b flex flex-wrap items-center gap-2"
         style="background:var(--rs-surface-2);border-color:var(--rs-border-subtle);">
        <div class="flex items-center gap-1 shrink-0" style="color:var(--rs-text-3)">
            <span class="w-7 h-7 rounded flex items-center justify-center border text-xs" style="border-color:var(--rs-border)">←</span>
            <span class="w-7 h-7 rounded flex items-center justify-center border text-xs opacity-50" style="border-color:var(--rs-border)">→</span>
            <span class="w-7 h-7 rounded flex items-center justify-center border text-xs" style="border-color:var(--rs-border)">↻</span>
        </div>
        <div class="flex-1 min-w-0 sm:min-w-[180px] px-3 py-1.5 rounded-full border flex items-center gap-2 font-mono text-xs"
             style="background:var(--rs-surface-1);border-color:var(--rs-border);color:var(--rs-text);">
            <svg class="w-3.5 h-3.5 shrink-0" style="color:var(--rs-warning)" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 15v2m-6 4h12a2 2 0 002-2v-6a2 2 0 00-2-2H6a2 2 0 00-2 2v6a2 2 0 002 2zm10-10V7a4 4 0 00-8 0v4h8z"/>
            </svg>
            <span class="truncate" x-text="activeBrowser()?.url || targetUrl"></span>
        </div>
    </div>

    {{-- Viewport Simulasi Website (Luas & Jelas) --}}
    <div class="flex-1 p-5 sm:p-7 relative flex flex-col justify-between gap-5"
         style="background:#ffffff;color:#1c1718;min-height:360px;">

        {{-- Mock Website Top Navigation --}}
        <div class="pb-4 border-b flex flex-wrap items-center justify-between gap-3" style="border-color:#e5e7eb;">
            <div class="flex items-center gap-2.5">
                <div class="w-7 h-7 rounded-md flex items-center justify-center text-xs font-bold"
                     style="background:#1c1718;color:#ffffff;">W</div>
                <div>
                    <div class="text-sm font-bold" x-text="burp.host || targetHost"></div>
                    <div class="text-[11px]" style="color:#6b7280;" x-text="activeBrowser()?.status_label || 'Halaman Target (Simulasi Visual)'"></div>
                </div>
            </div>
            <div class="flex gap-2 text-xs font-mono" style="color:#4b5563;">
                <span class="px-2 py-0.5 rounded bg-gray-100">Beranda</span>
                <span class="px-2 py-0.5 rounded bg-gray-100">Portal</span>
                <span class="px-2 py-0.5 rounded bg-gray-100">API</span>
            </div>
        </div>

        {{-- Main Simulated Content Body --}}
        <div class="grid grid-cols-1 lg:grid-cols-12 gap-5 items-start flex-1">
            <div class="lg:col-span-7 space-y-3">
                <h3 class="text-lg font-bold m-0" style="color:#111827;"
                    x-text="activeBrowser()?.page_heading || 'Tampilan Sisi Klien / Halaman Target'"></h3>
                <p class="text-sm leading-relaxed whitespace-pre-line m-0" style="color:#374151;"
                   x-text="activeBrowser()?.page_html_summary || 'Menunggu simulasi tahap dijalankan untuk merender konteks halaman target pada peramban.'"></p>

                <template x-if="activeBrowser()?.injected_payload">
                    <div class="p-3.5 rounded-lg border" style="background:#fff7ed;border-color:#fdba74;">
                        <div class="text-xs font-bold mb-1" style="color:#9a3412;">Input / Parameter Uji pada Permintaan Browser:</div>
                        <code class="text-xs font-mono break-all" style="color:#7c2d12;" x-text="activeBrowser().injected_payload"></code>
                    </div>
                </template>
            </div>

            {{-- Visual Dialog / Behavioral Observation Box --}}
            <div class="lg:col-span-5 space-y-3">
                <template x-if="activeBrowser()?.alert_triggered">
                    <div class="rounded-xl border-2 shadow-lg overflow-hidden" style="border-color:#dc2626;background:#ffffff;">
                        <div class="px-3.5 py-2 border-b flex items-center justify-between text-xs font-medium"
                             style="background:#fef2f2;border-color:#fecaca;color:#991b1b;">
                            <span>Dialog JavaScript Simulasi</span>
                            <span class="font-mono text-[10px]" x-text="burp.host || targetHost"></span>
                        </div>
                        <div class="p-4 text-center space-y-3">
                            <div class="text-xs font-bold" style="color:#dc2626;">⚠ Efek Eksekusi Simulasi Terdeteksi</div>
                            <p class="text-xs font-mono p-2 rounded bg-gray-100 m-0 break-all" style="color:#111827;"
                               x-text="activeBrowser().alert_text || 'Payload PoC terpicu di konteks DOM simulasi'"></p>
                            <span class="inline-block px-4 py-1 rounded text-xs font-semibold bg-gray-900 text-white">OK (Simulasi)</span>
                        </div>
                    </div>
                </template>

                <div class="p-4 rounded-xl border space-y-1.5" style="background:#f8fafc;border-color:#e2e8f0;">
                    <div class="text-xs font-bold" style="color:#1e293b;">Observasi Perilaku Browser</div>
                    <p class="text-xs leading-relaxed m-0" style="color:#475569;"
                       x-text="activeBrowser()?.response_note || 'Belum ada observasi browser untuk tahap ini.'"></p>
                </div>
            </div>
        </div>

        {{-- Footer Note --}}
        <div class="pt-3 border-t flex flex-wrap items-center justify-between gap-2 text-[11px]"
             style="border-color:#e5e7eb;color:#6b7280;">
            <span>Konten di atas adalah ilustrasi render sisi klien dalam sandbox RedSim (bukan iframe live ke target eksternal).</span>
            <span class="font-mono" x-text="'Tahap ' + activeStep"></span>
        </div>
    </div>
</div>
